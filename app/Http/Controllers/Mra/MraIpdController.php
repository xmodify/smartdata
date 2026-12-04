<?php

namespace App\Http\Controllers\Mra;

use App\Http\Controllers\Controller;
use App\Models\MraAudit;
use App\Models\MraCriteria;
use App\Models\MraSection;
use App\Services\Mra\MraHosxpService;
use App\Services\Mra\MraScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Internal Audit เวชระเบียนผู้ป่วยใน (IPD)
 * ส่วน A: ความสมบูรณ์การบันทึก (MRA Guideline) | ส่วน B: Coding Audit (สนย.)
 */
class MraIpdController extends Controller
{
    public function __construct(
        private MraHosxpService $hosxp,
        private MraScoringService $scoring,
    ) {
    }

    public function index(Request $request)
    {
        // ช่วงวันที่ตรวจ (มาตรฐาน date_picker_standard.md: ปีงบประมาณ + ช่วงวันที่อิสระ)
        [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
            'budget_year_select' => $budget_year_select,
        ] = $this->resolveDateRange($request);

        $audits = MraAudit::ipd()
            ->whereBetween(DB::raw('DATE(audit_date)'), [$start_date, $end_date])
            ->orderByDesc('audit_date')
            ->get();

        $returned = MraAudit::ipd()
            ->where('correction_status', 'returned')
            ->orderBy('returned_at')
            ->get();

        $summary = [
            'count'         => $audits->count(),
            'avg_percent'   => round((float) $audits->avg('percent_score'), 2),
            'avg_code'      => $audits->whereNotNull('code_percent')->count()
                ? round((float) $audits->whereNotNull('code_percent')->avg('code_percent'), 2)
                : null,
            'returned'      => $returned->count(),
        ];

        // เรื่องที่ตกบ่อย: สัดส่วนคะแนนที่เสีย (รวม Missing/No และการหักคะแนน) ต่อคะแนนเต็มของเรื่อง
        $topFail = collect();
        if ($audits->isNotEmpty()) {
            $topFail = DB::table('mra_audit_sections as s')
                ->leftJoin('mra_sections as m', function ($j) {
                    $j->on('m.section_code', '=', 's.section_code')->where('m.audit_type', '=', 'ipd');
                })
                ->whereIn('s.audit_id', $audits->pluck('id'))
                ->where('s.full_score', '>', 0)
                ->groupBy('s.section_code', 'm.section_name')
                ->selectRaw('COALESCE(m.section_name, s.section_code) AS section_name,
                    SUM(s.full_score - s.score) AS fail_count,
                    SUM(s.full_score) AS total_count')
                ->get()
                ->map(function ($r) {
                    $r->fail_rate = $r->total_count ? round($r->fail_count / $r->total_count * 100, 1) : 0;
                    return $r;
                })
                ->filter(fn ($r) => $r->fail_count > 0)
                ->sortByDesc('fail_rate')
                ->take(5)
                ->values();
        }

        $wards = [];
        try {
            $wards = $this->hosxp->wards();
        } catch (\Throwable $e) {
            Log::warning('MRA: cannot load HOSxP wards: ' . $e->getMessage());
        }

        return view('smartdata.mra.ipd.index', compact(
            'audits', 'returned', 'summary', 'topFail', 'wards', 'start_date', 'end_date',
            'budget_year', 'budget_year_select'
        ));
    }

    private function resolveDateRange(Request $request): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('budget_year')) {
            // สำรอง: คำนวณปีงบประมาณเอง (ต.ค. - ก.ย.)
            $budget_year = (int) ($request->budget_year ?: (date('n') >= 10 ? date('Y') + 544 : date('Y') + 543));
            $budget_year_select = collect(range(0, 6))->map(fn ($i) => (object) [
                'LEAVE_YEAR_ID' => $budget_year - $i, 'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . ($budget_year - $i),
            ]);
            $useCustom = $request->start_date && $request->end_date && !$request->has('budget_year_changed');
            return [
                'start_date' => $useCustom ? $request->start_date : ($budget_year - 544) . '-10-01',
                'end_date' => $useCustom ? $request->end_date : ($budget_year - 543) . '-09-30',
                'budget_year' => $budget_year,
                'budget_year_select' => $budget_year_select,
            ];
        }

        $budget_year_select = DB::table('budget_year')
            ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
            ->orderByDesc('LEAVE_YEAR_ID')
            ->limit(7)
            ->get();

        $budget_year_now = DB::table('budget_year')
            ->whereDate('DATE_END', '>=', date('Y-m-d'))
            ->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))
            ->value('LEAVE_YEAR_ID') ?: (date('n') >= 10 ? date('Y') + 544 : date('Y') + 543);

        $budget_year = $request->budget_year ?: $budget_year_now;

        if ($request->start_date && $request->end_date && !$request->has('budget_year_changed')) {
            $start_date = $request->start_date;
            $end_date = $request->end_date;

            $matched_year = DB::table('budget_year')
                ->where('DATE_BEGIN', '<=', $start_date)
                ->where('DATE_END', '>=', $start_date)
                ->value('LEAVE_YEAR_ID');
            if ($matched_year) {
                $budget_year = $matched_year;
            }
        } else {
            $year_data = DB::table('budget_year')->where('LEAVE_YEAR_ID', $budget_year)->first();
            if ($year_data) {
                $start_date = $year_data->DATE_BEGIN;
                $end_date = $year_data->DATE_END;
            } else {
                $start_date = ($budget_year - 544) . '-10-01';
                $end_date = ($budget_year - 543) . '-09-30';
            }
        }

        return compact('start_date', 'end_date', 'budget_year', 'budget_year_select');
    }

    public function search(Request $request)
    {
        $filters = $this->filters($request);

        try {
            return response()->json(['data' => $this->hosxp->searchIpd($filters)]);
        } catch (\Throwable $e) {
            Log::error('MRA search failed: ' . $e->getMessage());
            return response()->json(['message' => 'ไม่สามารถดึงข้อมูลจาก HOSxP ได้'], 500);
        }
    }

    public function random(Request $request)
    {
        $filters = $this->filters($request);
        $n = (int) $request->input('n', 10);

        try {
            return response()->json(['data' => $this->hosxp->randomIpd($filters, $n)]);
        } catch (\Throwable $e) {
            Log::error('MRA random failed: ' . $e->getMessage());
            return response()->json(['message' => 'ไม่สามารถดึงข้อมูลจาก HOSxP ได้'], 500);
        }
    }

    public function form(string $an)
    {
        $data = $this->hosxp->getIpdCase($an);
        abort_if(!$data, 404, 'ไม่พบ AN นี้ใน HOSxP');

        $audit = MraAudit::ipd()->where('an', $an)->with(['details', 'sections', 'codes'])->latest('id')->first();
        $criteria = MraCriteria::type('ipd')->active()->ordered()->get();
        abort_if($criteria->isEmpty(), 500, 'ยังไม่มีเกณฑ์ IPD — รัน php artisan db:seed --class=MraCriteriaSeeder');

        $existing = $audit ? $audit->details->keyBy('criteria_id') : collect();
        $existingSections = $audit ? $audit->sections->keyBy('section_code') : collect();

        // รหัสเริ่มต้นสำหรับ Coding Audit (จากผลเดิม หรือจาก HOSxP)
        if ($audit && $audit->codes->isNotEmpty()) {
            $codes = $audit->codes->map->only(['code_type', 'original_code', 'expected_code', 'result', 'remark'])->values();
        } else {
            $codes = collect($data['diags'])->map(fn ($d) => [
                'code_type'     => (string) $d->diagtype === '1' ? 'pdx' : 'sdx',
                'original_code' => $d->icd10,
                'expected_code' => '',
                'result'        => '',
                'remark'        => '',
            ])->merge(collect($data['procs'])->map(fn ($p) => [
                'code_type'     => 'proc',
                'original_code' => $p->icd9,
                'expected_code' => '',
                'result'        => '',
                'remark'        => '',
            ]))->values();
        }

        return view('smartdata.mra.ipd.form', [
            'case'     => $data['case'],
            'diags'    => $data['diags'],
            'procs'    => $data['procs'],
            'precheck' => $data['precheck'],
            'sections' => $criteria->groupBy('section_code'),
            'sectionMeta' => $this->sectionMeta(),
            'existing' => $existing,
            'existingSections' => $existingSections,
            'codes'    => $codes,
            'audit'    => $audit,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['an' => 'required|string|max:20']);

        $data = $this->hosxp->getIpdCase($request->an);
        abort_if(!$data, 404, 'ไม่พบ AN นี้ใน HOSxP');

        $c = $data['case'];
        $audit = new MraAudit([
            'audit_type'   => 'ipd',
            'audit_stage'  => 'pre',
            'an'           => $c->an,
            'hn'           => $c->hn,
            'patient_name' => $c->patient_name,
            'regdate'      => $c->regdate,
            'dchdate'      => $c->dchdate,
            'ward'         => $c->ward,
            'ward_name'    => $c->ward_name,
            'los'          => $c->los,
            'doctor_code'  => $c->doctor_code,
            'doctor_name'  => $c->doctor_name,
            'pttype'       => $c->pttype,
            'pdx'          => $c->pdx,
            'drg'          => $c->drg,
            'adjrw'        => $c->adjrw,
            'audit_date'   => now(),
            'auditor_id'   => auth()->id(),
            'auditor_name' => auth()->user()->name ?? null,
        ]);

        $this->saveAudit($audit, $request);

        return redirect()->route('mra.ipd')->with('success', "บันทึกผล Audit AN {$c->an} เรียบร้อย");
    }

    public function update(Request $request, MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'ipd', 404);

        $this->saveAudit($audit, $request);

        return redirect()->route('mra.ipd')->with('success', "แก้ไขผล Audit AN {$audit->an} เรียบร้อย");
    }

    public function markCorrected(MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'ipd', 404);

        $audit->update(['correction_status' => 'corrected', 'corrected_at' => now()]);

        return back()->with('success', "AN {$audit->an} แก้ไขแล้ว");
    }

    public function destroy(MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'ipd', 404);

        $audit->delete();

        return back()->with('success', "ลบผล Audit AN {$audit->an} แล้ว");
    }

    private function saveAudit(MraAudit $audit, Request $request): void
    {
        $request->validate([
            'results'       => 'nullable|array',
            'sections'      => 'nullable|array',
            'filing_nonstandard' => 'nullable|boolean',
            'sheet_unidentified' => 'nullable|boolean',
            'overall_finding' => 'required|in:' . implode(',', array_keys(MraAudit::OVERALL_LABELS)),
            'overall_note'  => 'nullable|required_if:overall_finding,issue|string|max:500',
            'codes'         => 'nullable|array',
            'adjrw_after'   => 'nullable|numeric|min:0',
            'remark'        => 'nullable|string|max:2000',
            'return'        => 'nullable|boolean',
            'returned_to'   => 'nullable|required_if:return,1|string|max:255',
            'returned_note' => 'nullable|required_if:return,1|string|max:2000',
        ], [
            'returned_to.required_if'   => 'กรุณาระบุผู้รับการส่งคืน',
            'returned_note.required_if' => 'กรุณาระบุข้อความแจ้งแก้ไข',
            'overall_finding.required'  => 'กรุณาเลือกผลการประเมินในภาพรวม (Overall finding)',
            'overall_note.required_if'  => 'กรุณาระบุปัญหาที่ต้องค้นต่อ',
        ]);

        $criteria = MraCriteria::type('ipd')->active()->ordered()->get();
        $score = $this->scoring->scoreCompleteness(
            $criteria,
            $request->input('results', []),
            $request->input('sections', []),
            $this->sectionMeta(),
        );
        $coding = $this->scoring->scoreCoding(array_values($request->input('codes', [])));

        $isReturn = $request->boolean('return');

        DB::transaction(function () use ($audit, $request, $score, $coding, $isReturn) {
            $audit->fill([
                'full_score'    => $score['full_score'],
                'sum_score'     => $score['sum_score'],
                'percent_score' => $score['percent_score'],
                'code_total'    => $coding['code_total'],
                'code_correct'  => $coding['code_correct'],
                'code_percent'  => $coding['code_percent'],
                'adjrw_after'   => $request->input('adjrw_after'),
                'remark'        => $request->input('remark'),
                'filing_nonstandard' => $request->boolean('filing_nonstandard'),
                'sheet_unidentified' => $request->boolean('sheet_unidentified'),
                'overall_finding' => $request->input('overall_finding'),
                'overall_note'  => $request->input('overall_finding') === 'issue' ? $request->input('overall_note') : null,
            ]);

            if ($isReturn) {
                $audit->fill([
                    'correction_status' => 'returned',
                    'returned_to'       => $request->input('returned_to'),
                    'returned_note'     => $request->input('returned_note'),
                    'returned_at'       => $audit->correction_status === 'returned' && $audit->returned_at
                        ? $audit->returned_at : now(),
                    'corrected_at'      => null,
                ]);
            } elseif ($audit->correction_status === 'returned') {
                // ยกเลิกการส่งคืน
                $audit->fill([
                    'correction_status' => 'none',
                    'returned_to' => null, 'returned_note' => null, 'returned_at' => null,
                ]);
            }

            $audit->save();

            $audit->details()->delete();
            $audit->details()->createMany($score['details']);

            $audit->sections()->delete();
            $audit->sections()->createMany($score['sections']);

            $audit->codes()->delete();
            $audit->codes()->createMany($coding['codes']);
        });
    }

    private function sectionMeta()
    {
        return MraSection::type('ipd')->active()->ordered()->get()->keyBy('section_code');
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date',
            'n'          => 'nullable|integer|min:1|max:200',
        ]);

        return [
            'keyword'    => $request->input('keyword'),
            'start_date' => $request->input('start_date', date('Y-m-01')),
            'end_date'   => $request->input('end_date', date('Y-m-d')),
            'ward'       => $request->input('ward'),
            'doctor'     => $request->input('doctor'),
            'pttype'     => $request->input('pttype'),
        ];
    }
}
