<?php

namespace App\Http\Controllers\Mra;

use App\Http\Controllers\Controller;
use App\Models\MraAudit;
use App\Models\MraCriteria;
use App\Models\MraQueue;
use App\Models\MraSection;
use App\Services\Mra\MraAiAssistService;
use App\Services\Mra\MraHosxpService;
use App\Services\Mra\MraScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Internal Audit เวชระเบียนผู้ป่วยนอก / ฉุกเฉิน (OPD / ER)
 * ส่วน A: ความสมบูรณ์การบันทึก (MRA Guideline สปสช. 2563) | ส่วน B: Coding Audit (สนย.)
 */
class MraOpdController extends Controller
{
    public function __construct(
        private MraHosxpService $hosxp,
        private MraScoringService $scoring,
        private MraAiAssistService $aiAssist,
    ) {
    }

    public function index(Request $request)
    {
        [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
            'budget_year_select' => $budget_year_select,
        ] = $this->resolveDateRange($request);

        $audits = MraAudit::opd()
            ->with(['parent', 'latestPost'])
            ->whereBetween(DB::raw('DATE(audit_date)'), [$start_date, $end_date])
            ->orderByDesc('audit_date')
            ->orderByDesc('id')
            ->get();

        $returned = MraAudit::opd()
            ->where('correction_status', 'returned')
            ->orderBy('returned_at')
            ->get();

        $preAudits = $audits->where('audit_stage', 'pre');
        $postAudits = $audits->where('audit_stage', 'post');
        $baseAudits = $preAudits->isNotEmpty() ? $preAudits : $audits;

        $summary = [
            'count'            => $preAudits->count(),
            'post_count'       => $postAudits->count(),
            'avg_percent'      => $baseAudits->count() ? round((float) $baseAudits->avg('percent_score'), 2) : 0,
            'post_avg_percent' => $postAudits->count() ? round((float) $postAudits->avg('percent_score'), 2) : null,
            'avg_code'         => $baseAudits->whereNotNull('code_percent')->count()
                ? round((float) $baseAudits->whereNotNull('code_percent')->avg('code_percent'), 2)
                : null,
            'post_avg_code'    => $postAudits->whereNotNull('code_percent')->count()
                ? round((float) $postAudits->whereNotNull('code_percent')->avg('code_percent'), 2)
                : null,
            'returned'         => $returned->count(),
        ];

        // เรื่องที่ตกบ่อย: ใช้ผล Pre-Audit เป็นฐาน (สะท้อนคุณภาพจริงก่อนแก้ไข)
        $topFail = collect();
        if ($baseAudits->isNotEmpty()) {
            $topFail = DB::table('mra_audit_sections as s')
                ->leftJoin('mra_sections as m', function ($j) {
                    $j->on('m.section_code', '=', 's.section_code')->where('m.audit_type', '=', 'opd');
                })
                ->whereIn('s.audit_id', $baseAudits->pluck('id'))
                ->where('s.full_score', '>', 0)
                ->groupBy('s.section_code', 'm.section_name')
                ->selectRaw('COALESCE(m.section_name, s.section_code) AS section_name,
                    SUM(CASE WHEN s.full_score > s.score THEN s.full_score - s.score ELSE 0 END) AS fail_count,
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

        $departments = [];
        $hosxpLive = [];
        try {
            $departments = $this->hosxp->departments();
            $vns = $audits->pluck('vn')->merge($returned->pluck('vn'))->filter()->unique()->values()->all();
            if ($vns) {
                $hosxpLive = $this->hosxp->getOpdLiveStatus($vns);
            }
        } catch (\Throwable $e) {
            Log::warning('MRA OPD: cannot load HOSxP departments/live status: ' . $e->getMessage());
        }

        $hosxpAlerts = [];
        $returnedUpdatedCount = 0;
        foreach ($audits->merge($returned)->unique('id') as $a) {
            $diff = $this->buildHosxpDiff($a, $hosxpLive[$a->vn] ?? null);
            $hosxpAlerts[$a->id] = $diff;
            if ($a->correction_status === 'returned' && $diff['has_alert']) {
                $returnedUpdatedCount++;
            }
        }

        $queueItems = Schema::hasTable('mra_queue')
            ? MraQueue::opd()->with('audit')->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('queued_at')->orderByDesc('id')->get()
            : collect();
        $queueBatches = $queueItems->pluck('batch_name')->filter()->unique()->values();
        $queuePendingCount = $queueItems->where('status', 'pending')->count();
        $queueAuditedCount = $queueItems->where('status', 'audited')->count();

        return view('smartdata.mra.opd.index', compact(
            'audits', 'returned', 'summary', 'topFail', 'departments', 'start_date', 'end_date',
            'budget_year', 'budget_year_select', 'hosxpAlerts', 'returnedUpdatedCount',
            'queueItems', 'queueBatches', 'queuePendingCount', 'queueAuditedCount'
        ));
    }

    private function resolveDateRange(Request $request): array
    {
        if (!Schema::hasTable('budget_year')) {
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
            return response()->json(['data' => $this->hosxp->searchOpd($filters)]);
        } catch (\Throwable $e) {
            Log::error('MRA OPD search failed: ' . $e->getMessage());
            return response()->json(['message' => 'ไม่สามารถดึงข้อมูลจาก HOSxP ได้'], 500);
        }
    }

    public function random(Request $request)
    {
        $filters = $this->filters($request);
        $n = (int) $request->input('n', 10);

        try {
            return response()->json(['data' => $this->hosxp->randomOpd($filters, $n)]);
        } catch (\Throwable $e) {
            Log::error('MRA OPD random failed: ' . $e->getMessage());
            return response()->json(['message' => 'ไม่สามารถดึงข้อมูลจาก HOSxP ได้'], 500);
        }
    }

    public function form(Request $request, string $vn)
    {
        $data = $this->hosxp->getOpdCase($vn);
        abort_if(!$data, 404, 'ไม่พบ VN นี้ใน HOSxP');

        if ($request->filled('audit_id')) {
            $audit = MraAudit::opd()->where('vn', $vn)->where('id', (int) $request->input('audit_id'))
                ->with(['details', 'sections', 'codes', 'parent'])->first();
            abort_if(!$audit, 404, 'ไม่พบใบตรวจนี้');
        } else {
            $audit = MraAudit::opd()->where('vn', $vn)->with(['details', 'sections', 'codes', 'parent'])->latest('id')->first();
        }

        // เคสที่ยังไม่ตรวจไม่มีผลให้ดู เปิดได้เฉพาะผู้มีสิทธิ์ประเมิน
        abort_if(!$audit && !$request->user()->canModule('mra.opd', 'create'), 403, 'คุณไม่ได้รับสิทธิ์ประเมินผู้ป่วยนอก (OPD) กรุณาติดต่อผู้ดูแลระบบ');

        return $this->renderFormResponse($request, $data, $audit, null);
    }

    /**
     * แบบประเมิน Post-Audit ผู้ป่วยนอก (ดึงคำตอบจาก Pre-Audit มาเติมล่วงหน้า + ไฮไลต์ข้อที่เคยตก)
     */
    public function postForm(Request $request, MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'opd', 404);
        $parent = ($audit->audit_stage === 'post' && $audit->parent) ? $audit->parent : $audit;
        $parent->load(['details', 'sections', 'codes']);

        $data = $this->hosxp->getOpdCase($parent->vn);
        abort_if(!$data, 404, 'ไม่พบ VN นี้ใน HOSxP');

        return $this->renderFormResponse($request, $data, null, $parent);
    }

    private function renderFormResponse(Request $request, array $data, ?MraAudit $audit, ?MraAudit $postParent)
    {
        $criteria = MraCriteria::type('opd')->active()->ordered()->get();
        abort_if($criteria->isEmpty(), 500, 'ยังไม่มีเกณฑ์ OPD — รัน php artisan db:seed --class=MraCriteriaSeeder');

        $isPostCreate = $postParent !== null;
        $source = $isPostCreate ? $postParent : $audit;
        $existing = $source ? $source->details->keyBy('criteria_id') : collect();
        $existingSections = $source ? $source->sections->keyBy('section_code') : collect();

        $preFailedIds = [];
        $preDefectSections = [];
        $preCodes = collect();
        if ($isPostCreate) {
            $preFailedIds = $postParent->details->where('result', 'fail')->pluck('criteria_id')->all();
            $preDefectSections = $postParent->sections
                ->filter(fn ($s) => in_array($s->status, ['missing', 'no'], true))
                ->pluck('section_code')
                ->merge($postParent->details->where('result', 'fail')->pluck('section_code'))
                ->unique()->values()->all();
            $preCodes = $postParent->codes;
        }

        if ($audit && !$isPostCreate && $audit->codes->isNotEmpty()) {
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

        $icdNames = [];
        foreach ($data['diags'] as $d) {
            if (!empty($d->icd10)) {
                $icdNames[strtoupper(trim($d->icd10))] = $d->icd_name ?? '';
            }
        }
        foreach ($data['procs'] as $p) {
            if (!empty($p->icd9)) {
                $icdNames[strtoupper(trim($p->icd9))] = $p->icd_name ?? '';
            }
        }

        $hosxpAudits = $data['hosxpAudits'] ?? [];
        $diffRef = $isPostCreate ? $postParent : $audit;
        $hosxpDiff = null;
        if ($diffRef) {
            $hosxpDiff = $this->buildHosxpDiff($diffRef, (object) [
                'pdx'                => $data['case']->pdx ?? null,
                'hosxp_audited'      => !empty($hosxpAudits),
                'hosxp_audit_doctor' => $hosxpAudits ? ($hosxpAudits[0]->doctor_name ?: $hosxpAudits[0]->doctor_code) : null,
            ]);
        }

        $formAction = $isPostCreate
            ? route('mra.opd.post_store', $postParent)
            : ($audit ? route('mra.opd.update', $audit) : route('mra.opd.store'));
        $formMethod = (!$isPostCreate && $audit) ? 'PUT' : 'POST';

        $viewData = [
            'case'              => $data['case'],
            'diags'             => $data['diags'],
            'procs'             => $data['procs'],
            'screen'            => $data['screen'] ?? null,
            'clinics'           => $data['clinics'] ?? [],
            'oapps'             => $data['oapps'] ?? [],
            'hosxpAudits'       => $hosxpAudits,
            'icdNames'          => $icdNames,
            'hosxpDiff'         => $hosxpDiff,
            'precheck'          => $data['precheck'],
            'sections'          => $criteria->groupBy('section_code'),
            'sectionMeta'       => $this->sectionMeta(),
            'existing'          => $existing,
            'existingSections'  => $existingSections,
            'codes'             => $codes,
            'audit'             => $audit,
            'postParent'        => $isPostCreate ? $postParent : ($audit?->parent),
            'isPostCreate'      => $isPostCreate,
            'preFailedIds'      => $preFailedIds,
            'preDefectSections' => $preDefectSections,
            'preCodes'          => $preCodes,
            'formAction'        => $formAction,
            'formMethod'        => $formMethod,
            'aiAvail'           => $this->aiAssist->availability(),
            'aiSections'        => MraAiAssistService::OPD_SECTIONS,
            'aiAssistUrl'       => route('mra.opd.ai_assist', $data['case']->vn),
        ];

        if ($request->boolean('modal') || $request->ajax()) {
            $badges = [];
            if (!empty($data['case']->is_er)) {
                $badges[] = ['text' => 'ER', 'class' => 'bg-danger'];
            }
            if (!empty($data['case']->an)) {
                $badges[] = ['text' => 'Admit AN ' . $data['case']->an, 'class' => 'bg-warning text-dark'];
            }
            if ($isPostCreate) {
                $badges[] = ['text' => 'Post-Audit (ตรวจซ้ำ)', 'class' => 'bg-warning text-dark'];
            } elseif ($audit) {
                $stageTag = $audit->audit_stage === 'post' ? 'Post-Audit' : 'Pre-Audit';
                $badges[] = [
                    'text'  => "แก้ไข {$stageTag} (ตรวจเมื่อ " . DateThai($audit->audit_date->format('Y-m-d')) . ' โดย ' . $audit->auditor_name . ')',
                    'class' => 'bg-info',
                ];
            } else {
                $badges[] = ['text' => 'Pre-Audit', 'class' => 'bg-light text-dark'];
            }

            return response()->json([
                'title'    => ($isPostCreate ? 'ตรวจซ้ำ (Post-Audit) ' : 'แบบประเมิน') . "เวชระเบียนผู้ป่วยนอก VN {$data['case']->vn}",
                'badges'   => $badges,
                'full_url' => $isPostCreate
                    ? route('mra.opd.post_form', $postParent)
                    : route('mra.opd.form', array_filter([$data['case']->vn, 'audit_id' => $audit?->id])),
                'html'     => view('smartdata.mra.opd.partials._form_content', $viewData)->render(),
            ]);
        }

        return view('smartdata.mra.opd.form', $viewData);
    }

    public function aiAssist(Request $request, string $vn)
    {
        abort_unless($request->user()->canModule('mra.opd', 'manage'), 403, 'คุณไม่ได้รับสิทธิ์ประเมินผู้ป่วยนอก (OPD)');

        $section = (string) $request->input('section', 'all');

        try {
            return response()->json($this->aiAssist->assistOpd($vn, $section));
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('MRA OPD AI assist failed: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'ไม่สามารถเรียก AI ช่วยประเมินได้: ' . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $request->validate(['vn' => 'required|string|max:20']);

        $data = $this->hosxp->getOpdCase($request->vn);
        abort_if(!$data, 404, 'ไม่พบ VN นี้ใน HOSxP');

        $c = $data['case'];
        $audit = new MraAudit([
            'audit_type'   => 'opd',
            'audit_stage'  => 'pre',
            'vn'           => $c->vn,
            'an'           => $c->an ?? null,
            'hn'           => $c->hn,
            'patient_name' => $c->patient_name,
            'regdate'      => $c->regdate,
            'ward'         => $c->ward,
            'ward_name'    => $c->ward_name,
            'doctor_code'  => $c->doctor_code,
            'doctor_name'  => $c->doctor_name,
            'pttype'       => $c->pttype,
            'pdx'          => $c->pdx,
            'audit_date'   => now(),
            'auditor_id'   => auth()->id(),
            'auditor_name' => auth()->user()->name ?? null,
        ]);

        $this->saveAudit($audit, $request);

        $msg = "บันทึกผล Audit VN {$c->vn} เรียบร้อย";
        if ($request->expectsJson()) {
            return response()->json([
                'ok'                => true,
                'message'           => $msg,
                'audit_id'          => $audit->id,
                'key'               => $c->vn,
                'correction_status' => $audit->correction_status,
            ]);
        }

        return redirect()->route('mra.opd')->with('success', $msg);
    }

    /**
     * บันทึกผล Post-Audit ผู้ป่วยนอก (แถวใหม่ผูก parent_audit_id กับ Pre-Audit เดิม และปิดสถานะรอแก้ไขของ Pre อัตโนมัติ)
     */
    public function storePost(Request $request, MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'opd', 404);
        $parent = ($audit->audit_stage === 'post' && $audit->parent) ? $audit->parent : $audit;

        $data = $this->hosxp->getOpdCase($parent->vn);
        abort_if(!$data, 404, 'ไม่พบ VN นี้ใน HOSxP');

        $c = $data['case'];
        $post = new MraAudit([
            'audit_type'      => 'opd',
            'audit_stage'     => 'post',
            'parent_audit_id' => $parent->id,
            'vn'              => $c->vn,
            'an'              => $c->an ?? null,
            'hn'              => $c->hn,
            'patient_name'    => $c->patient_name,
            'regdate'         => $c->regdate,
            'ward'            => $c->ward,
            'ward_name'       => $c->ward_name,
            'doctor_code'     => $c->doctor_code,
            'doctor_name'     => $c->doctor_name,
            'pttype'          => $c->pttype,
            'pdx'             => $c->pdx,
            'audit_date'      => now(),
            'auditor_id'      => auth()->id(),
            'auditor_name'    => auth()->user()->name ?? null,
        ]);

        $this->saveAudit($post, $request);

        if ($parent->correction_status === 'returned') {
            $parent->update(['correction_status' => 'corrected', 'corrected_at' => now()]);
        }

        $msg = "บันทึกผล Post-Audit VN {$c->vn} เรียบร้อย (Pre {$parent->percent_score}% → Post {$post->percent_score}%)";
        if ($request->expectsJson()) {
            return response()->json([
                'ok'                => true,
                'message'           => $msg,
                'audit_id'          => $post->id,
                'key'               => $c->vn,
                'audit_stage'       => 'post',
                'correction_status' => $post->correction_status,
            ]);
        }

        return redirect()->route('mra.opd')->with('success', $msg);
    }

    public function update(Request $request, MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'opd', 404);

        $this->saveAudit($audit, $request);

        $msg = "แก้ไขผล Audit VN {$audit->vn} เรียบร้อย";
        if ($request->expectsJson()) {
            return response()->json([
                'ok'                => true,
                'message'           => $msg,
                'audit_id'          => $audit->id,
                'key'               => $audit->vn,
                'correction_status' => $audit->correction_status,
            ]);
        }

        return redirect()->route('mra.opd')->with('success', $msg);
    }

    public function markCorrected(MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'opd', 404);

        $audit->update(['correction_status' => 'corrected', 'corrected_at' => now()]);

        return back()->with('success', "VN {$audit->vn} แก้ไขแล้ว");
    }

    public function storeQueue(Request $request)
    {
        $data = $request->validate([
            'batch_name'           => 'nullable|string|max:120',
            'cases'                => 'required|array|min:1|max:200',
            'cases.*.vn'           => 'required|string|max:20',
            'cases.*.hn'           => 'required|string|max:20',
            'cases.*.patient_name' => 'nullable|string|max:255',
            'cases.*.regdate'      => 'nullable|date',
            'cases.*.ward'         => 'nullable|string|max:10',
            'cases.*.ward_name'    => 'nullable|string|max:255',
            'cases.*.doctor_code'  => 'nullable|string|max:20',
            'cases.*.doctor_name'  => 'nullable|string|max:255',
            'cases.*.pttype'       => 'nullable|string|max:10',
            'cases.*.pttype_name'  => 'nullable|string|max:255',
            'cases.*.pdx'          => 'nullable|string|max:10',
        ]);

        $batchName = trim((string) ($data['batch_name'] ?? '')) ?: null;
        $user = auth()->user();
        $vns = collect($data['cases'])->pluck('vn')->unique()->values()->all();
        $existingAudits = MraAudit::opd()->whereIn('vn', $vns)->pluck('id', 'vn')->all();
        $existingQueued = MraQueue::opd()->whereIn('vn', $vns)->pluck('id', 'vn')->all();

        $added = 0;
        $skipped = 0;
        $queuedVns = [];
        foreach ($data['cases'] as $c) {
            $vn = trim((string) $c['vn']);
            if ($vn === '' || isset($existingAudits[$vn]) || isset($existingQueued[$vn])) {
                $skipped++;
                continue;
            }
            MraQueue::create([
                'audit_type'     => 'opd',
                'batch_name'     => $batchName,
                'vn'             => $vn,
                'hn'             => trim((string) $c['hn']),
                'patient_name'   => $c['patient_name'] ?? null,
                'regdate'        => $c['regdate'] ?? null,
                'ward'           => $c['ward'] ?? null,
                'ward_name'      => $c['ward_name'] ?? null,
                'doctor_code'    => $c['doctor_code'] ?? null,
                'doctor_name'    => $c['doctor_name'] ?? null,
                'pttype'         => $c['pttype'] ?? null,
                'pttype_name'    => $c['pttype_name'] ?? null,
                'pdx'            => $c['pdx'] ?? null,
                'status'         => 'pending',
                'queued_by'      => $user?->id,
                'queued_by_name' => $user?->name,
                'queued_at'      => now(),
            ]);
            $existingQueued[$vn] = true;
            $queuedVns[] = $vn;
            $added++;
        }

        return response()->json([
            'ok'            => true,
            'added'         => $added,
            'skipped'       => $skipped,
            'queued_keys'   => $queuedVns,
            'pending_count' => MraQueue::opd()->pending()->count(),
            'message'       => $added > 0
                ? "เก็บเข้าคิวรอตรวจ {$added} เคสแล้ว" . ($skipped > 0 ? " (ข้ามซ้ำ/ตรวจแล้ว {$skipped} เคส)" : '')
                : 'เคสที่เลือกอยู่ในคิวหรือตรวจแล้วทั้งหมด',
        ]);
    }

    public function destroyQueue(Request $request, MraQueue $queue)
    {
        abort_if($queue->audit_type !== 'opd', 404);
        $vn = $queue->vn;
        $queue->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "นำ VN {$vn} ออกจากคิวแล้ว"]);
        }

        return redirect(route('mra.opd') . '#tab-queue')->with('success', "นำ VN {$vn} ออกจากคิวรอตรวจแล้ว");
    }

    public function clearAuditedQueue(Request $request)
    {
        $deleted = MraQueue::opd()->where('status', 'audited')->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'deleted' => $deleted]);
        }

        return redirect(route('mra.opd') . '#tab-queue')->with('success', "ล้างเคสที่ตรวจแล้วออกจากคิว {$deleted} รายการ");
    }

    public function destroy(MraAudit $audit)
    {
        abort_if($audit->audit_type !== 'opd', 404);

        if (Schema::hasTable('mra_queue')) {
            MraQueue::syncAfterAuditDeleted($audit);
        }
        $audit->delete();

        return back()->with('success', "ลบผล Audit VN {$audit->vn} แล้ว");
    }

    private function saveAudit(MraAudit $audit, Request $request): void
    {
        $request->validate([
            'case_type'          => 'required|in:' . implode(',', array_keys(MraAudit::CASE_TYPE_LABELS)),
            'results'            => 'nullable|array',
            'sections'           => 'nullable|array',
            'filing_nonstandard' => 'nullable|boolean',
            'sheet_unidentified' => 'nullable|boolean',
            'overall_finding'    => 'required|in:' . implode(',', array_keys(MraAudit::OVERALL_LABELS)),
            'overall_note'       => 'nullable|required_if:overall_finding,issue|string|max:500',
            'codes'              => 'nullable|array',
            'remark'             => 'nullable|string|max:2000',
            'return'             => 'nullable|boolean',
            'returned_to'        => 'nullable|required_if:return,1|string|max:255',
            'returned_note'      => 'nullable|required_if:return,1|string|max:2000',
        ], [
            'case_type.required'        => 'กรุณาเลือกประเภทผู้ป่วยนอก (General / Chronic case)',
            'returned_to.required_if'   => 'กรุณาระบุผู้รับการส่งคืน',
            'returned_note.required_if' => 'กรุณาระบุข้อความแจ้งแก้ไข',
            'overall_finding.required'  => 'กรุณาเลือกผลการประเมินในภาพรวม (Overall finding)',
            'overall_note.required_if'  => 'กรุณาระบุปัญหาที่ต้องค้นต่อ',
        ]);

        $caseType = $request->input('case_type', 'general');
        $criteria = MraCriteria::type('opd')->active()->ordered()->get();
        $score = $this->scoring->scoreCompleteness(
            $criteria,
            $request->input('results', []),
            $request->input('sections', []),
            $this->sectionMeta(),
            $caseType,
        );
        $coding = $this->scoring->scoreCoding(array_values($request->input('codes', [])));

        $isReturn = $request->boolean('return');

        DB::transaction(function () use ($audit, $request, $caseType, $score, $coding, $isReturn) {
            $audit->fill([
                'case_type'          => $caseType,
                'full_score'         => $score['full_score'],
                'sum_score'          => $score['sum_score'],
                'percent_score'      => $score['percent_score'],
                'code_total'         => $coding['code_total'],
                'code_correct'       => $coding['code_correct'],
                'code_percent'       => $coding['code_percent'],
                'remark'             => $request->input('remark'),
                'filing_nonstandard' => $request->boolean('filing_nonstandard'),
                'sheet_unidentified' => $request->boolean('sheet_unidentified'),
                'overall_finding'    => $request->input('overall_finding'),
                'overall_note'       => $request->input('overall_finding') === 'issue' ? $request->input('overall_note') : null,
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

            if (Schema::hasTable('mra_queue')) {
                MraQueue::markAudited($audit);
            }
        });
    }

    private function sectionMeta()
    {
        return MraSection::type('opd')->active()->ordered()->get()->keyBy('section_code');
    }

    private function buildHosxpDiff(MraAudit $audit, ?object $live): array
    {
        if (!$live) {
            return [
                'available'          => false,
                'has_alert'          => false,
                'hosxp_audited'      => false,
                'hosxp_audit_doctor' => null,
                'pdx_changed'        => false,
                'live_pdx'           => null,
            ];
        }

        $pdxChanged = (string) ($live->pdx ?? '') !== (string) ($audit->pdx ?? '');
        $hosxpAudited = (bool) ($live->hosxp_audited ?? false);

        return [
            'available'          => true,
            'has_alert'          => $pdxChanged || ($audit->correction_status === 'returned' && $hosxpAudited),
            'hosxp_audited'      => $hosxpAudited,
            'hosxp_audit_doctor' => $live->hosxp_audit_doctor ?? null,
            'pdx_changed'        => $pdxChanged,
            'live_pdx'           => $live->pdx ?? null,
        ];
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date',
            'n'          => 'nullable|integer|min:1|max:200',
        ]);

        $scope = $request->input('scope');

        return [
            'keyword'            => $request->input('keyword'),
            'start_date'         => $request->input('start_date', date('Y-m-01')),
            'end_date'           => $request->input('end_date', date('Y-m-d')),
            'depcode'            => $request->input('depcode'),
            'er_only'            => $scope === 'er',
            'chronic_only'       => $scope === 'chronic',
            'hosxp_audited_only' => $scope === 'hosxp_audited',
            'doctor'             => $request->input('doctor'),
            'pttype'             => $request->input('pttype'),
        ];
    }
}
