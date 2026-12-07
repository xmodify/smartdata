<?php

namespace App\Services\Kpi;

use App\Models\KpiUnit;
use App\Models\KpiItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * กติกากลางของ Smart KPI: รอบการส่ง การคำนวณ และสถานะ (ดู docs/kpi/design.md)
 */
class KpiService
{
    public const DUE_DAY = 10;

    public const FREQUENCIES = [1 => 'รายเดือน', 3 => 'ราย 3 เดือน', 6 => 'ราย 6 เดือน', 12 => 'รายปี'];

    public const MULTIPLIERS = [0 => 'นับจำนวน', 100 => 'ร้อยละ', 1000 => 'ต่อพัน', 100000 => 'ต่อแสน'];

    public const OPERATORS = ['>=' => 'ไม่น้อยกว่า (≥)', '>' => 'มากกว่า (>)', '<=' => 'ไม่เกิน (≤)', '<' => 'น้อยกว่า (<)', '=' => 'เท่ากับ (=)'];

    public const STATUSES = [
        'ok' => '✓ ผ่าน',
        'no' => '✕ ไม่ผ่าน',
        'wait' => '… ยังไม่ส่ง',
        'na' => '– ดูแนวโน้ม',
        'future' => '○ ยังไม่ถึงรอบ',
    ];

    private const MONTHS = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

    public static function currentYear(): int
    {
        $now = now();

        return $now->month >= 10 ? $now->year + 544 : $now->year + 543;
    }

    /** วันแรกของทุกรอบในปีงบ (ต.ค. – ก.ย.) */
    public static function periods(int $budgetYear, int $frequency): array
    {
        $start = Carbon::create($budgetYear - 544, 10, 1)->startOfDay();
        $periods = [];
        for ($i = 0; $i < 12; $i += max(1, $frequency)) {
            $periods[] = $start->copy()->addMonths($i);
        }

        return $periods;
    }

    public static function periodEnd(Carbon $period, int $frequency): Carbon
    {
        return $period->copy()->addMonths($frequency)->subDay();
    }

    /** รอบที่จบแล้ว = ถึงกำหนดต้องส่ง */
    public static function duePeriods(int $budgetYear, int $frequency): array
    {
        return array_values(array_filter(
            self::periods($budgetYear, $frequency),
            fn (Carbon $p) => self::periodEnd($p, $frequency)->lt(today())
        ));
    }

    public static function deadline(Carbon $period, int $frequency): Carbon
    {
        return self::periodEnd($period, $frequency)->addDay()->day(self::DUE_DAY);
    }

    public static function periodLabel(Carbon $period, int $frequency): string
    {
        $month = fn (Carbon $d) => self::MONTHS[$d->month] . ' ' . ($d->year + 543);
        if ($frequency === 1) {
            return $month($period);
        }
        if ($frequency === 12) {
            return 'ปีงบ ' . ($period->year + 544);
        }
        $end = self::periodEnd($period, $frequency);

        return $period->year === $end->year
            ? self::MONTHS[$period->month] . '–' . $month($end)
            : $month($period) . ' – ' . $month($end);
    }

    public static function compute(?float $a, ?float $b, int $multiplier): ?float
    {
        if ($a === null) {
            return null;
        }
        if ($multiplier === 0) {
            return $a;
        }

        return $b > 0 ? round($a / $b * $multiplier, 2) : null;
    }

    public static function judge(?string $op, ?float $target, ?float $value): string
    {
        if ($value === null || !$op || $target === null) {
            return 'na';
        }
        $pass = match ($op) {
            '>=' => $value >= $target,
            '>' => $value > $target,
            '<=' => $value <= $target,
            '<' => $value < $target,
            '=' => abs($value - $target) < 0.001,
            default => null,
        };

        return $pass === null ? 'na' : ($pass ? 'ok' : 'no');
    }

    public static function statusLabel(string $status, bool $noCase = false): string
    {
        if ($noCase && $status === 'na') {
            return '– ไม่มีเคส';
        }

        return self::STATUSES[$status] ?? $status;
    }

    public static function number(?float $value): string
    {
        return $value === null ? '-' : rtrim(rtrim(number_format($value, 2), '0'), '.');
    }

    public static function formatValue(?float $value, int $multiplier, bool $noCase = false): string
    {
        if ($noCase) {
            return 'ไม่มีเคส';
        }

        return $value === null ? '-' : self::number($value) . ($multiplier === 100 ? '%' : '');
    }

    public static function targetText(?string $op, ?float $target, int $multiplier): string
    {
        if (!$op || $target === null) {
            return 'ไม่กำหนด';
        }
        $symbol = ['>=' => '≥ ', '<=' => '≤ ', '=' => ''][$op] ?? $op . ' ';
        $suffix = $multiplier === 100 ? '%' : ($multiplier > 100 ? ' ต่อ ' . number_format($multiplier) : '');

        return $symbol . self::number($target) . $suffix;
    }

    /** ผลสะสมปีงบ: อัตราคิดจาก ΣA/ΣB (ห้ามเฉลี่ยร้อยละรายรอบ), จำนวนนับรวมกัน */
    public static function cumulative(Collection $results, int $multiplier): ?float
    {
        $rows = $results->reject(fn ($r) => $r->no_case);
        if ($rows->isEmpty()) {
            return null;
        }

        return self::compute((float) $rows->sum('a_value'), (float) $rows->sum('b_value'), $multiplier);
    }

    /**
     * เติมสถานะล่าสุดและประวัติ 6 รอบให้แต่ละ KPI (ประวัติข้ามปีงบ = ตัวชี้วัด+เจ้าของเดียวกัน)
     */
    public static function decorate(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $key = fn ($i) => $i->template_code . '|' . $i->owner_type . '|' . $i->owner_code;
        $related = KpiItem::with('results')
            ->whereIn('template_code', $items->pluck('template_code')->unique())
            ->get()
            ->groupBy($key);

        foreach ($items as $item) {
            $freq = $item->template->frequency;
            $history = ($related->get($key($item)) ?? collect())
                ->where('budget_year', '<=', $item->budget_year)
                ->flatMap->results
                ->sortBy(fn ($r) => $r->period->format('Y-m-d'))
                ->values();

            $own = $history->where('item_id', $item->id);
            $due = self::duePeriods($item->budget_year, $freq);
            $lastDue = end($due) ?: null;
            $current = $lastDue
                ? $own->first(fn ($r) => $r->period->isSameDay($lastDue))
                : $own->last();

            $status = $current
                ? self::judge($current->target_op, $current->target_value, $current->value)
                : ($lastDue ? 'wait' : 'future');

            $streak = 0;
            foreach ($history->reverse() as $r) {
                if (self::judge($r->target_op, $r->target_value, $r->value) !== 'no') {
                    break;
                }
                $streak++;
            }

            $latest = $current ?: $history->last();
            $item->kpi_status = $status;
            $item->kpi_no_case = (bool) ($current?->no_case);
            $item->kpi_streak = $streak;
            $item->kpi_latest = $latest;
            $item->kpi_latest_is_old = $latest && !$current;
            $item->kpi_history = $history->slice(-6)->values();
        }

        return $items;
    }

    /** หน่วยงานที่ใช้ใน Smart KPI (จัดการที่หน้าตั้งค่า) [code => name] */
    public static function units(): array
    {
        return KpiUnit::orderBy('sort_order')->orderBy('name')->pluck('name', 'code')->all();
    }

    /** รายชื่อจาก backoffice (อ่านอย่างเดียว) สำหรับปุ่ม "ดึงจาก Backoffice" — ต่อไม่ได้ให้ใช้หน่วยงานของผู้ใช้ในระบบแทน */
    public static function backofficeUnits(): array
    {
        try {
            return Cache::remember('kpi_backoffice_units', 600, fn () => DB::connection('backoffice')
                ->table('hrd_department_sub_sub')
                ->orderBy('HR_DEPARTMENT_SUB_SUB_NAME')
                ->pluck('HR_DEPARTMENT_SUB_SUB_NAME', 'HR_DEPARTMENT_SUB_SUB_ID')
                ->filter()
                ->all());
        } catch (\Throwable $e) {
            return DB::table('users')
                ->whereNotNull('department_id')
                ->orderBy('department_name')
                ->pluck('department_name', 'department_id')
                ->filter()
                ->all();
        }
    }
}
