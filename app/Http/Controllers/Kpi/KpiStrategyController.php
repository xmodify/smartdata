<?php

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Models\KpiAnnualFocus;
use App\Models\KpiItem;
use App\Models\KpiStrategicNode;
use App\Models\KpiStrategicPlan;
use App\Models\KpiStrategicPlanYear;
use App\Models\KpiStrategyLink;
use App\Services\Kpi\KpiService;
use App\Services\Kpi\KpiStrategySeedService;
use App\Services\Kpi\KpiStrategyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KpiStrategyController extends Controller
{
    /** หน้าศึกษาแผนยุทธศาสตร์ รพ. และแผนผัง Mind Map สำหรับเจ้าหน้าที่ทุกคน */
    public function index(Request $request)
    {
        $plans = KpiStrategicPlan::where('active', 'Y')->orderByDesc('start_year')->get();
        $defaultYear = $this->defaultYear($plans);
        $year = (int) ($request->query('year') ?: $defaultYear);
        $plan = KpiStrategicPlan::forYear($year) ?? $plans->first();
        if ($plan && ($year < $plan->start_year || $year > $plan->end_year) && !$request->filled('year')) {
            $year = max($plan->start_year, min($plan->end_year, KpiService::currentYear()));
        }

        $dash = $plan ? KpiStrategyService::buildDashboard($year, $plan) : null;
        $tab = in_array($request->query('tab'), ['overview', 'mindmap'], true) ? $request->query('tab') : 'overview';
        $liveMode = $request->query('mode') === 'live';

        return view('smartdata.kpi.strategy', [
            'plans' => $plans,
            'plan' => $plan,
            'dash' => $dash,
            'year' => $year,
            'years' => $this->availableYears($plans),
            'tab' => $tab,
            'liveMode' => $liveMode,
        ]);
    }

    /** บันทึก/แก้ไขแผนยุทธศาสตร์ 5 ปี */
    public function savePlan(Request $request, ?KpiStrategicPlan $plan = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'start_year' => 'required|integer|between:2560,2700',
            'end_year' => 'required|integer|gte:start_year|between:2560,2700',
            'vision' => 'required|string|max:2000',
            'long_focus' => 'nullable|string|max:2000',
            'motto' => 'nullable|string|max:255',
            'sp_code' => 'nullable|string|max:30',
            'target_score' => 'required|numeric|between:0,100',
            'scoring_mode' => ['required', Rule::in(array_keys(KpiStrategyService::SCORING_MODES))],
            'values_text' => 'nullable|string|max:5000',
            'core_slogan' => 'nullable|string|max:500',
            'core_items_text' => 'nullable|string|max:5000',
            'investment_gates_text' => 'nullable|string|max:2000',
            'roadmap' => 'nullable|array',
            'roadmap.*.title' => 'nullable|string|max:150',
            'roadmap.*.detail' => 'nullable|string|max:1000',
        ]);

        $payload = [
            'name' => $data['name'],
            'start_year' => (int) $data['start_year'],
            'end_year' => (int) $data['end_year'],
            'vision' => $data['vision'],
            'long_focus' => $data['long_focus'] ?? null,
            'motto' => $data['motto'] ?? null,
            'sp_code' => $data['sp_code'] ?: 'SP0.0.01',
            'target_score' => (float) $data['target_score'],
            'scoring_mode' => $data['scoring_mode'],
            'active' => 'Y',
        ];

        if ($request->has('values_text')) {
            $payload['values_json'] = $this->parseValuesText((string) $request->input('values_text'));
        }
        if ($request->has('core_slogan') || $request->has('core_items_text')) {
            $payload['core_competencies_json'] = [
                'slogan' => trim((string) $request->input('core_slogan')),
                'items' => $this->parseCoreItemsText((string) $request->input('core_items_text')),
            ];
        }
        if ($request->has('investment_gates_text')) {
            $gates = array_values(array_filter(array_map('trim', preg_split('/[\r\n,•]+/', (string) $request->input('investment_gates_text')))));
            $payload['investment_gates_json'] = $gates;
        }

        $savedPlan = DB::transaction(function () use ($plan, $payload, $data) {
            if ($plan) {
                $plan->update($payload);
            } else {
                $plan = KpiStrategicPlan::create($payload + ['code' => 'PLAN' . $payload['start_year'] . '_' . strtoupper(Str::random(4))]);
            }

            if (!empty($data['roadmap'])) {
                foreach ($data['roadmap'] as $yr => $rm) {
                    $yr = (int) $yr;
                    if ($yr < $plan->start_year || $yr > $plan->end_year) {
                        continue;
                    }
                    KpiStrategicPlanYear::updateOrCreate(
                        ['plan_id' => $plan->id, 'budget_year' => $yr],
                        ['roadmap_title' => $rm['title'] ?? null, 'roadmap_detail' => $rm['detail'] ?? null]
                    );
                }
            }

            return $plan;
        });

        return redirect()->route('kpi.settings', ['tab' => 'strategy', 'year' => max($savedPlan->start_year, (int) $request->input('redirect_year', $savedPlan->start_year)), 'plan' => $savedPlan->id])
            ->with('success', 'บันทึกแผนยุทธศาสตร์เรียบร้อยแล้ว');
    }

    /** บันทึก/แก้ไขโหนดยุทธศาสตร์ (พันธกิจ / ยุทธศาสตร์ / เป้าประสงค์ / กลยุทธ์) */
    public function saveNode(Request $request, ?KpiStrategicNode $node = null)
    {
        $data = $request->validate([
            'plan_id' => 'required|integer|exists:kpi_strategic_plans,id',
            'parent_id' => 'nullable|integer|exists:kpi_strategic_nodes,id',
            'node_type' => ['required', Rule::in(array_keys(KpiStrategicNode::TYPES))],
            'code' => 'required|string|max:30',
            'tag' => 'nullable|string|max:30',
            'name' => 'required|string|max:500',
            'description' => 'nullable|string|max:2000',
            'weight' => 'nullable|numeric|between:0,100',
            'color' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['sort_order'] ??= 0;

        if ($node) {
            $node->update($data);
        } else {
            KpiStrategicNode::create($data);
        }

        return back()->with('success', 'บันทึก' . (KpiStrategicNode::TYPES[$data['node_type']] ?? 'ข้อมูล') . 'แล้ว');
    }

    public function destroyNode(KpiStrategicNode $node)
    {
        if ($node->children()->exists()) {
            return back()->with('error', 'ลบไม่ได้ เพราะมีรายการย่อยอยู่ภายใต้หัวข้อนี้');
        }
        if ($node->links()->exists()) {
            return back()->with('error', 'ลบไม่ได้ เพราะมีตัวชี้วัดผูกอยู่กับกลยุทธ์นี้ (กรุณายกเลิกการผูกก่อน)');
        }
        $node->delete();

        return back()->with('success', 'ลบรายการเรียบร้อยแล้ว');
    }

    /** บันทึก/แก้ไขเข็มมุ่งประจำปี */
    public function saveFocus(Request $request, ?KpiAnnualFocus $focus = null)
    {
        $data = $request->validate([
            'plan_id' => 'required|integer|exists:kpi_strategic_plans,id',
            'budget_year' => 'required|integer|between:2560,2700',
            'title' => 'required|string|max:500',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['sort_order'] ??= 0;

        $focus ? $focus->update($data) : KpiAnnualFocus::create($data);

        return back()->with('success', 'บันทึกเข็มมุ่งประจำปีแล้ว');
    }

    public function destroyFocus(KpiAnnualFocus $focus)
    {
        KpiStrategyLink::where('annual_focus_id', $focus->id)->update(['annual_focus_id' => null]);
        $focus->delete();

        return back()->with('success', 'ลบเข็มมุ่งประจำปีแล้ว');
    }

    /** ผูก KPI ประจำปีเข้ากลยุทธ์ (+ รันรหัส SP อัตโนมัติ) */
    public function saveLink(Request $request, ?KpiStrategyLink $link = null)
    {
        $data = $request->validate([
            'tactic_id' => 'required|integer|exists:kpi_strategic_nodes,id',
            'item_id' => 'required|integer|exists:kpi_items,id',
            'annual_focus_id' => 'nullable|integer|exists:kpi_annual_focuses,id',
            'sp_code' => 'nullable|string|max:30',
            'source_tag' => 'nullable|string|max:60',
            'weight' => 'nullable|numeric|min:0|max:1000',
            'is_primary' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $tactic = KpiStrategicNode::where('node_type', 'tactic')->findOrFail($data['tactic_id']);
        $item = KpiItem::findOrFail($data['item_id']);
        $spCode = trim((string) ($data['sp_code'] ?? ''));
        if ($spCode === '') {
            $spCode = KpiStrategyService::nextSpCode($tactic, $item->budget_year);
        }

        $isPrimary = $request->has('is_primary') ? $request->boolean('is_primary') : true;

        DB::transaction(function () use ($link, $data, $item, $spCode, $isPrimary) {
            $payload = [
                'tactic_id' => $data['tactic_id'],
                'item_id' => $data['item_id'],
                'annual_focus_id' => $data['annual_focus_id'] ?: null,
                'sp_code' => $spCode,
                'source_tag' => $data['source_tag'] ?? null,
                'weight' => $data['weight'] ?? null,
                'is_primary' => $isPrimary,
                'sort_order' => $data['sort_order'] ?? 0,
            ];

            if ($link) {
                $link->update($payload);
            } else {
                KpiStrategyLink::updateOrCreate(
                    ['tactic_id' => $data['tactic_id'], 'item_id' => $data['item_id']],
                    $payload
                );
            }

            if ($isPrimary && !$item->show_org) {
                $item->update(['show_org' => true]);
            }
        });

        return back()->with('success', "ผูกตัวชี้วัดเข้ากลยุทธ์ ({$spCode}) เรียบร้อยแล้ว");
    }

    public function destroyLink(KpiStrategyLink $link)
    {
        $link->delete();

        return back()->with('success', 'ยกเลิกการผูกตัวชี้วัดกับกลยุทธ์แล้ว');
    }

    /** นำเข้าโครงแผนยุทธศาสตร์ รพ.หัวตะพาน 2570–2574 (Idempotent) */
    public function importHuataphan(Request $request)
    {
        $year = (int) ($request->input('budget_year') ?: 2570);
        if ($year < 2570 || $year > 2574) {
            $year = 2570;
        }
        $stats = KpiStrategySeedService::importHuataphan2570($year);

        return redirect()->route('kpi.settings', ['tab' => 'strategy', 'year' => $year])
            ->with('success', "นำเข้าโครงแผนยุทธศาสตร์ รพ.หัวตะพาน ปีงบ {$year} เรียบร้อย (สร้าง KPI ใหม่ {$stats['kpis_created']} ตัว, ผูก KPI เดิม {$stats['kpis_linked_existing']} ตัว, ผูกกลยุทธ์ใหม่ {$stats['links_created']} รายการ)");
    }

    private function defaultYear($plans): int
    {
        $cur = KpiService::currentYear();
        if (KpiStrategicPlan::forYear($cur)) {
            return $cur;
        }
        $latestPlan = $plans->first();

        return $latestPlan ? $latestPlan->start_year : $cur;
    }

    private function availableYears($plans): array
    {
        $years = KpiItem::distinct()->pluck('budget_year')->push(KpiService::currentYear());
        foreach ($plans as $plan) {
            for ($y = $plan->start_year; $y <= $plan->end_year; $y++) {
                $years->push($y);
            }
        }

        return $years->map(fn ($y) => (int) $y)->unique()->sortDesc()->values()->all();
    }

    private function parseValuesText(string $text): array
    {
        $palette = ['#23845e', '#3478b5', '#e8892b', '#7559a8', '#c94a4a', '#0e7490'];
        $rows = [];
        foreach (preg_split('/\r?\n/', trim($text)) as $idx => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $rows[] = [
                'letter' => $parts[0] ?? mb_substr($line, 0, 1),
                'title' => $parts[1] ?? $parts[0] ?? $line,
                'desc' => $parts[2] ?? '',
                'color' => $parts[3] ?? $palette[$idx % count($palette)],
            ];
        }

        return $rows;
    }

    private function parseCoreItemsText(string $text): array
    {
        $rows = [];
        foreach (preg_split('/\r?\n/', trim($text)) as $idx => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $rows[] = [
                'no' => $idx + 1,
                'title' => $parts[0],
                'desc' => $parts[1] ?? '',
            ];
        }

        return $rows;
    }
}
