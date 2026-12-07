<?php

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Models\KpiAnnualFocus;
use App\Models\KpiCategory;
use App\Models\KpiItem;
use App\Models\KpiStrategicNode;
use App\Models\KpiStrategicPlan;
use App\Models\KpiStrategyLink;
use App\Models\KpiTeam;
use App\Models\KpiTemplate;
use App\Models\KpiUnit;
use App\Services\Kpi\KpiAlertService;
use App\Services\Kpi\KpiExcel;
use App\Services\Kpi\KpiService;
use App\Services\Kpi\KpiStrategyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KpiSettingController extends Controller
{
    private const TABS = ['items', 'strategy', 'teams', 'units', 'categories', 'tracking'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'items';
        $year = (int) ($request->query('year') ?: KpiService::currentYear());

        $items = KpiItem::with(['template', 'users', 'results'])
            ->where('budget_year', $year)
            ->orderBy('owner_type')->orderBy('owner_code')->orderBy('sort_order')->orderBy('id')
            ->get();
        KpiStrategyService::attachStrategyMeta($items);

        $activeItems = $items->where('active', 'Y');
        $tracking = collect();
        foreach ($activeItems as $item) {
            $done = $item->results->map(fn ($r) => $r->period->format('Y-m-d'))->all();
            $missing = array_filter(
                KpiService::duePeriods($year, $item->template->frequency),
                fn ($p) => !in_array($p->format('Y-m-d'), $done, true)
            );
            if ($missing) {
                $tracking->push(['item' => $item, 'missing' => array_values($missing)]);
            }
        }
        $summary = [
            'ตัวชี้วัดที่ใช้งาน' => [$activeItems->count(), 'text-primary'],
            'ยังไม่กำหนดผู้รับผิดชอบ' => [$activeItems->filter(fn ($i) => $i->users->isEmpty())->count(), 'text-warning'],
            'ยังไม่กำหนดเป้า' => [$activeItems->whereNull('target_op')->count(), 'text-info'],
            'ค้างส่งผล' => [$tracking->count(), 'text-danger'],
        ];

        // ตัวกรองระดับ: องค์กร = ตัวชี้วัดของโรงพยาบาลเอง + ตัวที่ยกจากทีม/หน่วยงานขึ้นมา (ชุดเดียวกับหน้า KPI องค์กร)
        $level = in_array($request->query('level'), ['org', 'team', 'unit'], true) ? $request->query('level') : '';
        $owner = in_array($level, ['team', 'unit'], true) ? (string) $request->query('owner', '') : '';
        $levelCounts = [
            '' => $items->count(),
            'org' => $items->where('show_org', true)->count(),
            'team' => $items->where('owner_type', 'team')->count(),
            'unit' => $items->where('owner_type', 'unit')->count(),
        ];
        $levelItems = match ($level) {
            'org' => $items->where('show_org', true),
            'team', 'unit' => $items->where('owner_type', $level),
            default => $items,
        };
        $ownerOptions = match ($level) {
            'team' => KpiTeam::orderBy('sort_order')->orderBy('name')->pluck('name', 'code')->all(),
            'unit' => KpiService::units(),
            default => [],
        };
        if ($owner !== '') {
            $levelItems = $levelItems->where('owner_code', $owner);
        }

        $notifySummary = ['recipients' => 0, 'items_with_users' => 0, 'unassigned_items' => 0];
        if ($tab === 'tracking') {
            $pendingByUser = app(KpiAlertService::class)->pendingByUser($year);
            $notifySummary = [
                'recipients' => $pendingByUser['by_user']->count(),
                'items_with_users' => $pendingByUser['items_with_users'],
                'unassigned_items' => $pendingByUser['unassigned_items'],
            ];
        }

        $plans = KpiStrategicPlan::where('active', 'Y')->orderByDesc('start_year')->get();
        $yearsCol = KpiItem::distinct()->pluck('budget_year')
            ->push(KpiService::currentYear())
            ->push(KpiService::currentYear() + 1);
        foreach ($plans as $p) {
            for ($py = $p->start_year; $py <= $p->end_year; $py++) {
                $yearsCol->push($py);
            }
        }
        $years = $yearsCol->map(fn ($y) => (int) $y)->unique()->sortDesc()->values();

        $strategyData = [];
        if ($tab === 'strategy') {
            $selectedPlan = $request->filled('plan')
                ? $plans->firstWhere('id', (int) $request->query('plan'))
                : (KpiStrategicPlan::forYear($year) ?? $plans->first());
            $strategyData = [
                'plans' => $plans,
                'selectedPlan' => $selectedPlan,
                'strategyDash' => $selectedPlan ? KpiStrategyService::buildDashboard($year, $selectedPlan) : null,
                'planFocuses' => $selectedPlan ? $selectedPlan->focuses()->where('budget_year', $year)->get() : collect(),
                'planYearsMap' => $selectedPlan ? $selectedPlan->planYears()->get()->keyBy('budget_year') : collect(),
                'planNodes' => $selectedPlan ? $selectedPlan->nodes()->get() : collect(),
            ];
        }

        return view('smartdata.kpi.settings', [
            'level' => $level,
            'owner' => $owner,
            'levelCounts' => $levelCounts,
            'levelItems' => $levelItems->values(),
            'ownerOptions' => $ownerOptions,
            'tab' => $tab,
            'summary' => $summary,
            'notifySummary' => $notifySummary,
            'year' => $year,
            'years' => $years,
            'items' => $items,
            'teams' => KpiTeam::orderBy('sort_order')->orderBy('name')->get(),
            'categories' => KpiCategory::orderBy('sort_order')->orderBy('id')->get(),
            'tracking' => $tracking,
            'unitRows' => KpiUnit::orderBy('sort_order')->orderBy('name')->get(),
            // หน่วยงานใน backoffice ที่ยังไม่ได้นำเข้า
            'importable' => $tab === 'units' ? array_diff_key(KpiService::backofficeUnits(), KpiService::units()) : [],
        ] + $strategyData);
    }

    public function createItem(Request $request)
    {
        $item = new KpiItem([
            'budget_year' => (int) ($request->query('year') ?: KpiService::currentYear()),
            'owner_type' => 'team',
            'target_op' => '>=',
        ]);
        // ?copy=ID คัดลอกข้อความจากตัวชี้วัดเดิมมาเติมฟอร์ม บันทึกแล้วเป็นตัวใหม่แยกจากต้นฉบับ
        $source = KpiItem::with('template')->find($request->query('copy'));
        $template = $source?->template->replicate(['code']) ?? new KpiTemplate(['multiplier' => 100, 'frequency' => 1]);
        if ($source) {
            $item->fill($source->only(['category_code', 'target_op', 'target_value', 'sort_order']));
        }

        return $this->itemForm($item, $template, (string) $request->query('owner'));
    }

    public function editItem(KpiItem $item)
    {
        $item->load(['template', 'users']);

        return $this->itemForm($item, $item->template);
    }

    public function storeItem(Request $request)
    {
        $itemData = $this->validateItem($request);
        $owner = $this->validateOwner($request);
        $year = (int) $request->validate(['budget_year' => 'required|integer|between:2560,2700'])['budget_year'];

        $templateData = $this->validateTemplate($request);

        $duplicate = KpiItem::where($owner['identity'] + ['budget_year' => $year])
            ->whereHas('template', fn ($q) => $q->where('name', $templateData['name']))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['name' => 'เจ้าของนี้มีตัวชี้วัดชื่อนี้ในปีงบที่เลือกแล้ว']);
        }

        DB::transaction(function () use ($request, $itemData, $templateData, $owner, $year) {
            $template = KpiTemplate::create($templateData + ['code' => 'T' . strtoupper(Str::random(8))]);
            $item = new KpiItem($owner['identity'] + ['budget_year' => $year, 'template_code' => $template->code]);
            $item->fill($this->forOwner($itemData, $owner['identity']['owner_type']) + ['owner_name' => $owner['name'], 'active' => 'Y'])->save();
            $item->users()->sync($this->userIds($request));
            $this->syncStrategyLinkFromForm($request, $item);
        });

        return $this->saved($request, ['year' => $year, 'level' => $owner['identity']['owner_type']], 'เพิ่มตัวชี้วัดเรียบร้อยแล้ว');
    }

    public function updateItem(Request $request, KpiItem $item)
    {
        $itemData = $this->validateItem($request);
        $templateData = $this->validateTemplate($request);
        $owner = $request->filled('owner') ? $this->validateOwner($request) : null;
        $moved = $owner && $owner['identity'] !== $item->only(['owner_type', 'owner_code']);

        if (!$moved) {
            $duplicate = KpiItem::where($item->only(['budget_year', 'owner_type', 'owner_code']))
                ->whereKeyNot($item->id)
                ->whereHas('template', fn ($q) => $q->where('name', $templateData['name']))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['name' => 'เจ้าของนี้มีตัวชี้วัดชื่อนี้ในปีงบนี้แล้ว']);
            }
        }

        DB::transaction(function () use ($request, $item, $itemData, $templateData, $owner, $moved) {
            $this->applyTemplate($item->template, $templateData);
            if ($moved) {
                $this->moveOwner($item, $owner, $templateData['name']);
            }
            $item->update($this->forOwner($itemData, $item->owner_type));
            $item->users()->sync($this->userIds($request));
            $this->syncStrategyLinkFromForm($request, $item);
        });

        return $this->saved($request, ['year' => $item->budget_year, 'level' => $item->owner_type], 'บันทึกเรียบร้อยแล้ว');
    }

    /** มีผลบันทึกแล้ว = ยกเลิกใช้ (เก็บข้อมูลไว้) / ยังไม่มี = ลบ */
    public function destroyItem(KpiItem $item)
    {
        if ($item->results()->exists()) {
            $item->update(['active' => $item->active === 'Y' ? 'N' : 'Y']);

            return back()->with('success', $item->active === 'Y' ? 'เปิดใช้อีกครั้งแล้ว' : 'ยกเลิกใช้แล้ว (ผลเดิมยังอยู่)');
        }
        $item->users()->detach();
        $item->strategyLinks()->delete();
        $item->delete();
        // นิยามที่ไม่มีตัวชี้วัดใช้แล้วให้ลบตาม (soft delete)
        if ($item->template && !$item->template->items()->exists()) {
            $item->template->delete();
        }

        return back()->with('success', 'ลบตัวชี้วัดแล้ว');
    }

    public function copyYear(Request $request)
    {
        $year = (int) $request->validate(['budget_year' => 'required|integer|between:2560,2700'])['budget_year'];
        $usePrevAsBaseline = $request->boolean('use_prev_as_baseline');
        $copied = 0;

        DB::transaction(function () use ($year, $usePrevAsBaseline, &$copied) {
            $sources = KpiItem::with(['users', 'template', 'results', 'strategyLinks'])
                ->where('budget_year', $year - 1)
                ->where('active', 'Y')
                ->get();

            foreach ($sources as $source) {
                $identity = $source->only(['template_code', 'owner_type', 'owner_code']) + ['budget_year' => $year];
                if (KpiItem::withTrashed()->where($identity)->exists()) {
                    continue;
                }
                $baseline = $source->only(['baseline_year', 'baseline_value', 'baseline_note']);
                if ($usePrevAsBaseline && $source->template) {
                    $prevCum = KpiService::cumulative($source->results, $source->template->multiplier, $source->template->aggregation ?? 'auto');
                    if ($prevCum !== null) {
                        $baseline = [
                            'baseline_year' => $year - 1,
                            'baseline_value' => $prevCum,
                            'baseline_note' => 'ผลสะสมปีงบ ' . ($year - 1),
                        ];
                    }
                }

                $item = KpiItem::create(
                    $identity
                    + $source->only(['owner_name', 'category_code', 'target_op', 'target_value', 'show_org', 'sort_order'])
                    + $baseline
                );
                $item->users()->sync($source->users->pluck('id'));

                // คัดลอกสายเชื่อมกลยุทธ์และรหัส SP ข้ามปี (ไม่คัดลอกเข็มมุ่งปีเก่าเพราะเข็มมุ่งตั้งแยกตามปีงบ)
                foreach ($source->strategyLinks as $link) {
                    KpiStrategyLink::create([
                        'tactic_id' => $link->tactic_id,
                        'item_id' => $item->id,
                        'annual_focus_id' => null,
                        'sp_code' => $link->sp_code,
                        'source_tag' => $link->source_tag,
                        'weight' => $link->weight,
                        'is_primary' => $link->is_primary,
                        'sort_order' => $link->sort_order,
                    ]);
                }

                $copied++;
            }
        });

        return redirect()->route('kpi.settings', ['year' => $year])
            ->with($copied ? 'success' : 'warning', $copied ? "คัดลอกจากปีงบ " . ($year - 1) . " จำนวน {$copied} ตัว (รวมสายเชื่อมยุทธศาสตร์)" : 'ไม่มีรายการใหม่ให้คัดลอกจากปีก่อน');
    }

    /** แบบฟอร์ม Excel: ไม่ระบุเจ้าของ = แบบฟอร์มเปล่า */
    public function importTemplate(Request $request)
    {
        $items = collect();
        $name = 'แบบฟอร์มตัวชี้วัด.xlsx';
        if ($request->filled('owner')) {
            $owner = $this->validateOwner($request);
            $year = (int) ($request->query('year') ?: KpiService::currentYear());
            $items = KpiItem::with('template')->where($owner['identity'] + ['budget_year' => $year, 'active' => 'Y'])
                ->orderBy('sort_order')->orderBy('id')->get();
            $name = 'ตัวชี้วัด ' . str_replace(['/', '\\'], '-', $owner['name']) . " {$year}.xlsx";
        }

        return response()->streamDownload(fn () => print(KpiExcel::build($items)), $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** confirm=false ตรวจอย่างเดียว / true บันทึกเฉพาะแถวที่พร้อม */
    public function import(Request $request)
    {
        $data = $request->validate([
            'budget_year' => 'required|integer|between:2560,2700',
            'rows' => 'required|array|max:' . KpiExcel::MAX_ROWS,
            'confirm' => 'boolean',
        ], ['rows.required' => 'ไม่พบข้อมูลในไฟล์', 'rows.max' => 'นำเข้าได้ครั้งละไม่เกิน ' . KpiExcel::MAX_ROWS . ' แถว']);
        $owner = $this->validateOwner($request);
        $confirm = $request->boolean('confirm');

        $results = KpiExcel::import($data['rows'], $owner, (int) $data['budget_year'], $confirm);
        if (!$confirm) {
            return response()->json(['results' => $results]);
        }

        $count = count(array_filter($results, fn ($r) => $r['status'] === 'ready'));
        $level = $owner['identity']['owner_type'];

        return $this->saved(
            $request,
            ['year' => $data['budget_year'], 'level' => $level] + ($level === 'org' ? [] : ['owner' => $owner['identity']['owner_code']]),
            "นำเข้าตัวชี้วัด {$count} ตัวเรียบร้อยแล้ว"
        );
    }

    /** ส่งแจ้งเตือน MOPH Alert รายบุคคลสำหรับทุกรายการที่ค้างส่งในปีงบที่เลือก */
    public function notifyPending(Request $request, KpiAlertService $alertService)
    {
        $year = (int) $request->validate(['budget_year' => 'required|integer|between:2560,2700'])['budget_year'];
        $result = $alertService->notifyPending($year, null, 'manual', true);

        return $this->notifyResponse($result);
    }

    /** ส่งแจ้งเตือน MOPH Alert ไปยังผู้รับผิดชอบของตัวชี้วัด 1 รายการ */
    public function notifyItem(KpiItem $item, KpiAlertService $alertService)
    {
        $result = $alertService->notifyPending($item->budget_year, $item, 'manual', true);

        return $this->notifyResponse($result);
    }

    private function notifyResponse(array $result)
    {
        if ($result['recipients'] === 0) {
            return back()->with('warning', 'ไม่มีรายการค้างส่งที่มีผู้รับผิดชอบ (กรุณากำหนดผู้รับผิดชอบก่อน)');
        }

        $note = $result['skipped_no_cid'] > 0 ? " (ข้าม {$result['skipped_no_cid']} คนที่ไม่มีเลขบัตร 13 หลัก)" : '';
        if ($result['sent'] > 0 && $result['failed'] === 0) {
            return back()->with('success', "ส่งแจ้งเตือน MOPH Alert สำเร็จ {$result['sent']} คน (รวม {$result['items_count']} ตัวชี้วัด){$note}");
        }
        if ($result['sent'] > 0) {
            return back()->with('warning', "ส่งแจ้งเตือนสำเร็จ {$result['sent']} คน · ส่งไม่สำเร็จ {$result['failed']} คน{$note}");
        }

        return back()->with('error', "ส่งแจ้งเตือน MOPH Alert ไม่สำเร็จ{$note} (กรุณาตรวจสอบการตั้งค่าคีย์ MOPH Alert)");
    }

    public function saveTeam(Request $request, ?KpiTeam $team = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'full_name' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['sort_order'] ??= 0;

        DB::transaction(function () use ($team, $data) {
            if (!$team) {
                KpiTeam::create($data + ['code' => 'TM' . strtoupper(Str::random(6))]);

                return;
            }
            $team->update($data);
            KpiItem::where('owner_type', 'team')->where('owner_code', $team->code)->update(['owner_name' => $team->name]);
        });

        return back()->with('success', 'บันทึกทีมแล้ว');
    }

    public function destroyTeam(KpiTeam $team)
    {
        if (KpiItem::where('owner_type', 'team')->where('owner_code', $team->code)->exists()) {
            return back()->with('error', 'ลบไม่ได้ เพราะทีมนี้มีตัวชี้วัดอยู่');
        }
        $team->delete();

        return back()->with('success', 'ลบทีมแล้ว');
    }

    public function saveUnit(Request $request, ?KpiUnit $unit = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['sort_order'] ??= 0;

        DB::transaction(function () use ($unit, $data) {
            if (!$unit) {
                KpiUnit::create($data + ['code' => 'U' . strtoupper(Str::random(8))]);

                return;
            }
            $unit->update($data);
            KpiItem::where('owner_type', 'unit')->where('owner_code', $unit->code)->update(['owner_name' => $unit->name]);
        });

        return back()->with('success', 'บันทึกหน่วยงานแล้ว');
    }

    public function importUnits(Request $request)
    {
        $codes = $request->validate(['codes' => 'required|array', 'codes.*' => 'string'], ['codes.required' => 'กรุณาเลือกหน่วยงาน'])['codes'];
        $source = KpiService::backofficeUnits();
        $added = 0;

        foreach ($codes as $code) {
            if (!isset($source[$code])) {
                continue;
            }
            $unit = KpiUnit::withTrashed()->firstOrNew(['code' => $code]);
            if ($unit->exists && !$unit->trashed()) {
                continue;
            }
            $unit->fill(['name' => $source[$code]]);
            $unit->deleted_at = null;
            $unit->save();
            $added++;
        }

        return back()->with('success', "นำเข้าหน่วยงาน {$added} รายการ");
    }

    public function destroyUnit(KpiUnit $unit)
    {
        if (KpiItem::where('owner_type', 'unit')->where('owner_code', $unit->code)->exists()) {
            return back()->with('error', 'ลบไม่ได้ เพราะหน่วยงานนี้มีตัวชี้วัดอยู่');
        }
        $unit->delete();

        return back()->with('success', 'ลบหน่วยงานแล้ว');
    }

    public function saveCategory(Request $request, ?KpiCategory $category = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['sort_order'] ??= 0;
        $category ? $category->update($data) : KpiCategory::create($data + ['code' => 'C' . strtoupper(Str::random(8))]);

        return back()->with('success', 'บันทึกหมวดแล้ว');
    }

    public function destroyCategory(KpiCategory $category)
    {
        if (KpiItem::where('category_code', $category->code)->exists()) {
            return back()->with('error', 'ลบไม่ได้ เพราะมีตัวชี้วัดอยู่ในหมวดนี้');
        }
        $category->delete();

        return back()->with('success', 'ลบหมวดแล้ว');
    }

    private function itemForm(KpiItem $item, KpiTemplate $template, string $defaultOwner = '')
    {
        $strategyPlan = KpiStrategicPlan::forYear((int) $item->budget_year);
        $tacticGroups = [];
        $focuses = collect();
        if ($strategyPlan) {
            $nodes = $strategyPlan->nodes()->get()->keyBy('id');
            foreach ($nodes->where('node_type', 'tactic')->sortBy(['sort_order', 'id']) as $tactic) {
                $goal = $nodes->get($tactic->parent_id);
                $strategy = $goal ? $nodes->get($goal->parent_id) : null;
                $groupLabel = $strategy ? ($strategy->code . ' ' . $strategy->name) : 'กลยุทธ์';
                $tacticGroups[$groupLabel][] = $tactic;
            }
            $focuses = $strategyPlan->focuses()->where('budget_year', $item->budget_year)->get();
        }

        return view('smartdata.kpi.partials._item_modal', [
            'defaultOwner' => $defaultOwner,
            'item' => $item,
            'template' => $template,
            'locked' => $template->exists && $template->hasResults(),
            'sharedCount' => $template->exists ? $template->items()->count() : 0,
            'teams' => KpiTeam::orderBy('sort_order')->orderBy('name')->get(),
            'units' => KpiService::units(),
            'categories' => KpiCategory::orderBy('sort_order')->orderBy('id')->get(),
            'assigned' => $item->exists ? $item->users : collect(),
            'strategyPlan' => $strategyPlan,
            'tacticGroups' => $tacticGroups,
            'focuses' => $focuses,
            'currentLink' => $item->exists ? $item->strategyLinks()->orderBy('id')->first() : null,
        ]);
    }

    /** ฟอร์มใน modal ส่งแบบ AJAX: ตอบ URL ให้หน้าเว็บเปิดใหม่พร้อมข้อความแจ้งผล */
    private function saved(Request $request, array $query, string $message)
    {
        $url = route('kpi.settings', $query);
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['redirect' => $url]);
        }

        return redirect($url)->with('success', $message);
    }

    private function applyTemplate(KpiTemplate $template, array $data): void
    {
        $changed = (int) $data['multiplier'] !== $template->multiplier || (int) $data['frequency'] !== $template->frequency;
        if ($changed && $template->hasResults()) {
            throw ValidationException::withMessages(['multiplier' => 'เปลี่ยนวิธีคิดหรือรอบการส่งไม่ได้ เพราะมีผลบันทึกแล้ว ให้เพิ่มตัวชี้วัดใหม่แทน']);
        }
        $template->update($data);
    }

    private function validateTemplate(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:500',
            'definition' => 'nullable|string|max:5000',
            'numerator' => 'nullable|string|max:500',
            'denominator' => 'nullable|string|max:500',
            'multiplier' => ['required', Rule::in(array_keys(KpiService::MULTIPLIERS))],
            'unit_label' => 'nullable|string|max:50',
            'aggregation' => ['nullable', Rule::in(array_keys(KpiService::AGGREGATIONS))],
            'allow_negative' => 'nullable|boolean',
            'scale_labels_text' => 'nullable|string|max:2000',
            'frequency' => ['required', Rule::in(array_keys(KpiService::FREQUENCIES))],
            'source_name' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:5000',
        ], [], ['name' => 'ชื่อตัวชี้วัด']);

        $scaleLabels = null;
        if (!empty($data['scale_labels_text'])) {
            $parsed = [];
            foreach (preg_split('/\r?\n/', trim($data['scale_labels_text'])) as $line) {
                if (str_contains($line, '=')) {
                    [$k, $v] = array_map('trim', explode('=', $line, 2));
                    if ($k !== '' && $v !== '') {
                        $parsed[$k] = $v;
                    }
                }
            }
            $scaleLabels = $parsed ?: null;
        }

        return [
            'name' => $data['name'],
            'definition' => $data['definition'] ?? null,
            'numerator' => $data['numerator'] ?? null,
            'denominator' => $data['denominator'] ?? null,
            'multiplier' => (int) $data['multiplier'],
            'unit_label' => $data['unit_label'] ?? null,
            'aggregation' => $data['aggregation'] ?? 'auto',
            'allow_negative' => $request->boolean('allow_negative'),
            'scale_labels' => $scaleLabels,
            'frequency' => (int) $data['frequency'],
            'source_name' => $data['source_name'] ?? null,
            'note' => $data['note'] ?? null,
        ];
    }

    private function validateItem(Request $request): array
    {
        $data = $request->validate([
            'category_code' => 'nullable|string|exists:kpi_categories,code',
            'target_op' => ['nullable', Rule::in(array_keys(KpiService::OPERATORS))],
            'target_value' => 'nullable|required_with:target_op|numeric',
            'baseline_year' => 'nullable|integer|between:2550,2700',
            'baseline_value' => 'nullable|numeric',
            'baseline_note' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
        ], [], ['target_value' => 'ค่าเป้าหมาย']);

        return [
            'category_code' => $data['category_code'] ?? null,
            'target_op' => $data['target_op'] ?? null,
            'target_value' => empty($data['target_op']) ? null : $data['target_value'],
            'baseline_year' => $data['baseline_year'] ?? null,
            'baseline_value' => $data['baseline_value'] ?? null,
            'baseline_note' => $data['baseline_note'] ?? null,
            'show_org' => $request->boolean('show_org'),
            'sort_order' => $data['sort_order'] ?? 0,
        ];
    }

    /** ซิงก์การผูกกลยุทธ์จากฟอร์มเพิ่ม/แก้ไขตัวชี้วัด */
    private function syncStrategyLinkFromForm(Request $request, KpiItem $item): void
    {
        if (!$request->boolean('strategy_link_enabled')) {
            return;
        }
        $tacticId = $request->input('strategy_tactic_id');
        $existing = $item->strategyLinks()->orderBy('id')->first();

        if (blank($tacticId)) {
            $existing?->delete();

            return;
        }

        $tactic = KpiStrategicNode::where('node_type', 'tactic')->find((int) $tacticId);
        if (!$tactic) {
            return;
        }

        $spCode = trim((string) $request->input('strategy_sp_code', ''));
        if ($spCode === '') {
            $spCode = ($existing && $existing->tactic_id === $tactic->id && $existing->sp_code)
                ? $existing->sp_code
                : KpiStrategyService::nextSpCode($tactic, $item->budget_year);
        }
        $focusId = $request->filled('strategy_focus_id') ? (int) $request->input('strategy_focus_id') : null;
        $sourceTag = trim((string) $request->input('strategy_source_tag', '')) ?: null;

        if ($existing) {
            $existing->update([
                'tactic_id' => $tactic->id,
                'sp_code' => $spCode,
                'annual_focus_id' => $focusId,
                'source_tag' => $sourceTag,
            ]);
        } else {
            KpiStrategyLink::updateOrCreate(
                ['tactic_id' => $tactic->id, 'item_id' => $item->id],
                [
                    'sp_code' => $spCode,
                    'annual_focus_id' => $focusId,
                    'source_tag' => $sourceTag,
                    'is_primary' => true,
                ]
            );
        }

        if (!$item->show_org) {
            $item->update(['show_org' => true]);
        }
    }

    /** ย้ายเจ้าของ (ผลที่บันทึกแล้วผูกกับ item จึงย้ายตาม) */
    private function moveOwner(KpiItem $item, array $owner, string $name): void
    {
        $target = $owner['identity'] + ['budget_year' => $item->budget_year];
        $duplicate = KpiItem::where($target)->whereKeyNot($item->id)
            ->where(fn ($q) => $q->where('template_code', $item->template_code)->orWhereHas('template', fn ($t) => $t->where('name', $name)))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['owner' => 'เจ้าของใหม่มีตัวชี้วัดชื่อนี้ในปีงบนี้แล้ว']);
        }
        // แถวที่เคยลบไว้ (ไม่มีผลบันทึก) ยังกันค่าซ้ำใน unique index
        KpiItem::onlyTrashed()->where($target + ['template_code' => $item->template_code])->forceDelete();

        $item->fill($owner['identity'] + ['owner_name' => $owner['name']])->save();
    }

    /** ตัวชี้วัดระดับองค์กรต้องอยู่ในหน้า KPI องค์กรเสมอ */
    private function forOwner(array $itemData, string $ownerType): array
    {
        return $ownerType === 'org' ? ['show_org' => true] + $itemData : $itemData;
    }

    /** เจ้าของ = "org:ORG", "team:CODE" หรือ "unit:ID" */
    private function validateOwner(Request $request): array
    {
        [$type, $code] = array_pad(explode(':', (string) $request->input('owner'), 2), 2, '');
        $name = match ($type) {
            'org' => $code === 'ORG' ? 'องค์กร' : null,
            'team' => KpiTeam::where('code', $code)->value('name'),
            'unit' => KpiService::units()[$code] ?? null,
            default => null,
        };
        if ($name === null) {
            throw ValidationException::withMessages(['owner' => 'กรุณาเลือกเจ้าของตัวชี้วัด']);
        }

        return ['identity' => ['owner_type' => $type, 'owner_code' => $code], 'name' => $name];
    }

    private function userIds(Request $request): array
    {
        return array_values(array_unique(array_map('intval', (array) $request->input('user_ids', []))));
    }
}
