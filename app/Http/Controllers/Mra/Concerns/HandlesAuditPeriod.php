<?php

namespace App\Http\Controllers\Mra\Concerns;

use App\Models\MraAudit;
use App\Services\Mra\MraHosxpService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * วันที่ตรวจ ช่วงเวลา และขนาดตัวอย่างของ Audit เวชระเบียน (ใช้ร่วม OPD/IPD)
 */
trait HandlesAuditPeriod
{
    /**
     * วันที่ตรวจเก่าสุดที่เลือกได้: วันรับบริการ (OPD) / วันจำหน่าย (IPD) และไม่ก่อนใบ Pre สำหรับ Post-Audit
     */
    private function minAuditDate(mixed $serviceDate, ?MraAudit $parent): ?string
    {
        $dates = array_filter([
            $serviceDate ? Carbon::parse($serviceDate)->toDateString() : null,
            $parent?->audit_date?->toDateString(),
        ]);

        return $dates ? max($dates) : null;
    }

    /**
     * ตั้งวันที่ตรวจตามที่ผู้ตรวจเลือก (ลงย้อนหลังได้) — ตรวจเงื่อนไขเฉพาะเมื่อวันเปลี่ยน เพื่อให้แก้ใบเดิมได้เสมอ
     */
    private function applyAuditDate(Request $request, MraAudit $audit): void
    {
        $request->validate(['audit_date' => 'nullable|date_format:Y-m-d']);

        $date = $request->input('audit_date');
        $current = $audit->audit_date ?? now();
        if (!$date || $date === $current->toDateString()) {
            return;
        }

        $min = $this->minAuditDate($audit->audit_type === 'ipd' ? $audit->dchdate : $audit->regdate, $audit->parent);
        $request->validate(
            ['audit_date' => array_filter(['before_or_equal:today', $min ? "after_or_equal:{$min}" : null])],
            [
                'audit_date.before_or_equal' => 'วันที่ตรวจต้องไม่เกินวันนี้',
                'audit_date.after_or_equal'  => 'วันที่ตรวจต้องไม่ก่อน ' . ($min ? DateThai($min) : '')
                    . ($audit->audit_type === 'ipd' ? ' (วันจำหน่าย' : ' (วันรับบริการ') . ($audit->parent ? ' หรือวันที่ตรวจ Pre-Audit)' : ')'),
            ],
        );

        $audit->audit_date = Carbon::parse($date)->setTimeFrom($current);
    }

    /**
     * ช่วงวันที่ตรวจของหน้ารายการ: ปีงบประมาณ + เดือน (ค่าเริ่มต้น = เดือนปัจจุบัน, ว่าง = ทั้งปีงบประมาณ)
     */
    private function resolvePeriod(Request $request): array
    {
        $today = date('Y-m-d');
        $calculatedYear = date('n') >= 10 ? date('Y') + 544 : date('Y') + 543;
        $hasTable = Schema::hasTable('budget_year');

        if ($hasTable) {
            $budget_year_select = DB::table('budget_year')
                ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
                ->orderByDesc('LEAVE_YEAR_ID')
                ->limit(7)
                ->get();
            $currentYear = DB::table('budget_year')
                ->whereDate('DATE_END', '>=', $today)
                ->whereDate('DATE_BEGIN', '<=', $today)
                ->value('LEAVE_YEAR_ID') ?: $calculatedYear;
            $budget_year = (int) ($request->budget_year ?: $currentYear);
        } else {
            $budget_year = (int) ($request->budget_year ?: $calculatedYear);
            $budget_year_select = collect(range(0, 6))->map(fn ($i) => (object) [
                'LEAVE_YEAR_ID' => $budget_year - $i, 'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . ($budget_year - $i),
            ]);
        }

        // เปิดหน้าครั้งแรก = เดือนปัจจุบัน · เลือก "ทั้งปีงบ" จะส่ง month ว่างมา
        $month = (int) ($request->has('month') || $request->has('budget_year') ? $request->input('month') : date('n'));
        $month = ($month >= 1 && $month <= 12) ? $month : null;

        if ($month) {
            $first = Carbon::create($budget_year - ($month >= 10 ? 544 : 543), $month, 1);
            $start_date = $first->toDateString();
            $end_date = $first->copy()->endOfMonth()->toDateString();
            $period_label = 'เดือน ' . preg_replace('/^\d+\s+/u', '', DateThai($start_date));
        } else {
            $year = $hasTable ? DB::table('budget_year')->where('LEAVE_YEAR_ID', $budget_year)->first() : null;
            $start_date = $year->DATE_BEGIN ?? ($budget_year - 544) . '-10-01';
            $end_date = $year->DATE_END ?? ($budget_year - 543) . '-09-30';
            $period_label = 'ปีงบประมาณ ' . $budget_year;
        }

        return compact('start_date', 'end_date', 'budget_year', 'budget_year_select', 'month', 'period_label');
    }

    /**
     * ช่วงวันที่ของการค้นหา/สุ่มเคสจาก HOSxP: เดือน (Y-m) มาก่อนช่วงวันที่
     */
    private function searchPeriod(Request $request): array
    {
        $request->validate([
            'month'      => 'nullable|date_format:Y-m',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date',
        ]);

        if ($request->filled('month')) {
            $first = Carbon::createFromFormat('!Y-m', $request->input('month'));

            return ['start_date' => $first->toDateString(), 'end_date' => $first->copy()->endOfMonth()->toDateString()];
        }

        return [
            'start_date' => $request->input('start_date', date('Y-m-01')),
            'end_date'   => $request->input('end_date', date('Y-m-d')),
        ];
    }

    /**
     * จำนวนเคสที่จะสุ่ม: ระบุเป็นจำนวนเคส หรือ % ของเคสทั้งหมดตามเงื่อนไข (ปัดขึ้น)
     *
     * @param \Closure(): int $countAll
     * @return array{0: int, 1: array|null} [จำนวนที่จะสุ่ม, รายละเอียดการคิด % สำหรับแสดงผล]
     */
    private function sampleSize(Request $request, \Closure $countAll): array
    {
        $isPercent = $request->input('unit') === 'percent';
        $request->validate(
            ['n' => 'nullable|integer|min:1|max:' . ($isPercent ? 100 : MraHosxpService::RANDOM_MAX)],
            ['n.max' => $isPercent ? 'สุ่มได้ไม่เกิน 100%' : 'สุ่มได้ครั้งละไม่เกิน ' . number_format(MraHosxpService::RANDOM_MAX) . ' เคส'],
        );
        $n = (int) $request->input('n', 10);

        if (!$isPercent) {
            return [$n, null];
        }

        $total = $countAll();
        $target = (int) ceil($total * $n / 100);
        $size = min($target, MraHosxpService::RANDOM_MAX);

        return [$size, ['total' => $total, 'percent' => $n, 'target' => $target, 'capped' => $size < $target]];
    }
}
