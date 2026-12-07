<?php

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Models\KpiCategory;
use App\Models\KpiItem;
use App\Models\KpiResult;
use App\Models\KpiStrategicPlan;
use App\Models\KpiTeam;
use App\Services\Kpi\KpiService;
use App\Services\Kpi\KpiStrategyService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KpiController extends Controller
{
    public function mine(Request $request)
    {
        $current = KpiService::currentYear();
        // รวมปีงบก่อนหน้า เพื่อให้รอบ ก.ย. ที่ยังค้างไม่หายไปตอนขึ้นปีใหม่
        $items = $this->items()
            ->whereIn('budget_year', [$current - 1, $current])
            ->whereHas('users', fn ($q) => $q->whereKey($request->user()->id))
            ->get();
        KpiService::decorate($items);
        KpiStrategyService::attachStrategyMeta($items);

        $pending = collect();
        foreach ($items as $item) {
            $done = $item->results->map(fn ($r) => $r->period->format('Y-m-d'))->all();
            foreach (KpiService::duePeriods($item->budget_year, $item->template->frequency) as $period) {
                if (!in_array($period->format('Y-m-d'), $done, true)) {
                    $pending->push(['item' => $item, 'period' => $period]);
                }
            }
        }

        return view('smartdata.kpi.mine', [
            'items' => $items->where('budget_year', $current)->values(),
            'pending' => $pending->sortBy(fn ($p) => $p['period']->format('Y-m-d'))->values(),
        ]);
    }

    public function org(Request $request)
    {
        $year = $this->year($request);
        $items = KpiService::decorate($this->items()->where('budget_year', $year)->where('show_org', true)->get());
        KpiStrategyService::attachStrategyMeta($items);
        $strategyDash = KpiStrategyService::buildDashboard($year);
        $linkedIds = $strategyDash['linked_item_ids'] ?? [];
        $otherOrgItems = $strategyDash
            ? $items->reject(fn ($i) => in_array($i->id, $linkedIds, true))->values()
            : $items;
        $multiYearTrend = ($request->query('view') === 'trend' && $strategyDash)
            ? KpiStrategyService::buildMultiYearTrend($strategyDash['plan'])
            : null;

        return view('smartdata.kpi.org', [
            'items' => $items,
            'otherOrgItems' => $otherOrgItems,
            'strategyDash' => $strategyDash,
            'multiYearTrend' => $multiYearTrend,
            'categories' => KpiCategory::orderBy('sort_order')->orderBy('id')->get(),
            'year' => $year,
            'years' => $this->years(),
        ]);
    }

    public function teams(Request $request)
    {
        $year = $this->year($request);
        $items = KpiService::decorate($this->items()->where('budget_year', $year)->where('owner_type', 'team')->get());
        KpiStrategyService::attachStrategyMeta($items);

        return view('smartdata.kpi.teams', [
            'teams' => KpiTeam::orderBy('sort_order')->orderBy('name')->get(),
            'byTeam' => $items->groupBy('owner_code'),
            'year' => $year,
            'years' => $this->years(),
        ]);
    }

    public function team(Request $request, string $code)
    {
        $team = KpiTeam::where('code', $code)->firstOrFail();

        return $this->ownerPage($request, 'team', $team->code, $team->name, $team->full_name);
    }

    public function unit(Request $request)
    {
        $units = KpiService::units();
        $year = $this->year($request);
        $code = (string) $request->query('unit', '');
        if (!isset($units[$code])) {
            // เปิดมาให้เห็นหน่วยงานของตัวเองก่อน
            $own = (string) $request->user()->department_id;
            $withKpi = KpiItem::where('owner_type', 'unit')->where('budget_year', $year)->value('owner_code');
            $code = isset($units[$own]) ? $own : (string) ($withKpi ?: array_key_first($units));
        }

        return $this->ownerPage($request, 'unit', $code, $units[$code] ?? 'หน่วยงาน', null, $units);
    }

    public function show(Request $request, KpiItem $item)
    {
        $item->load(['template', 'users', 'results.confirmer']);
        KpiService::decorate(collect([$item]));
        KpiStrategyService::attachStrategyMeta(collect([$item]));
        $freq = $item->template->frequency;

        $results = $item->results->keyBy(fn ($r) => $r->period->format('Y-m-d'));
        $logs = DB::table('kpi_result_logs')
            ->leftJoin('users', 'users.id', '=', 'kpi_result_logs.user_id')
            ->where('kpi_result_logs.item_id', $item->id)
            ->orderByDesc('kpi_result_logs.id')
            ->get(['kpi_result_logs.*', 'users.name as user_name']);

        // ?modal=1 = ผลการดำเนินงาน, ?modal=entry = ตารางกรอกผล (เนื้อหา modal)
        $modal = $request->query('modal');
        if ($modal === 'entry') {
            abort_unless($this->canEntry($request, $item), 403, 'คุณไม่ใช่ผู้รับผิดชอบตัวชี้วัดนี้');
        }
        $view = match (true) {
            $modal === 'entry' => 'smartdata.kpi.partials._entry_grid',
            (bool) $modal => 'smartdata.kpi.partials._result_modal',
            default => 'smartdata.kpi.show',
        };

        return view($view, [
            'allPeriods' => KpiService::periods($item->budget_year, $freq),
            'item' => $item,
            // แสดงรอบที่จบแล้ว (กรอกได้) และรอบที่มีผลอยู่แล้ว
            'periods' => array_filter(KpiService::periods($item->budget_year, $freq), fn (Carbon $p) => in_array($p->format('Y-m-d'), $this->closedPeriods($item), true) || $results->has($p->format('Y-m-d'))),
            'results' => $results,
            'logs' => $logs,
            'cumulative' => KpiService::cumulative($item->results, $item->template->multiplier, $item->template->aggregation ?? 'auto'),
            'multiYearHistory' => KpiStrategyService::multiYearItemHistory($item),
            'canEntry' => $this->canEntry($request, $item),
            'canManage' => $this->canManage($request),
            'category' => KpiCategory::where('code', $item->category_code)->value('name'),
            'ownerName' => $item->owner_type === 'team'
                ? KpiTeam::where('code', $item->owner_code)->value('name')
                : $item->owner_name,
        ]);
    }

    public function storeResult(Request $request, KpiItem $item)
    {
        abort_unless($this->canEntry($request, $item), 403, 'คุณไม่ใช่ผู้รับผิดชอบตัวชี้วัดนี้');
        $template = $item->template;

        $aRule = $template->allow_negative ? 'nullable|numeric' : 'nullable|numeric|min:0';
        $isRatio = KpiService::isRatio($template->multiplier);

        $data = $request->validate([
            'period' => 'required|date_format:Y-m-d',
            'a_value' => $aRule,
            'b_value' => 'nullable|numeric|min:0',
            'no_case' => 'nullable|boolean',
            'analysis' => 'nullable|string|max:5000',
            'source_note' => 'nullable|string|max:255',
            'data_as_of' => 'nullable|date',
            'reason' => 'nullable|string|max:500',
        ], [], ['a_value' => 'ตัวตั้ง', 'b_value' => 'ตัวหาร']);

        $allowed = $this->closedPeriods($item);
        if (!in_array($data['period'], $allowed, true)) {
            throw ValidationException::withMessages(['period' => 'รอบที่เลือกไม่ถูกต้องหรือยังไม่จบรอบ']);
        }

        $noCase = $request->boolean('no_case') && $isRatio;
        $a = $noCase ? null : (isset($data['a_value']) ? (float) $data['a_value'] : null);
        $b = $noCase || !$isRatio ? null : (isset($data['b_value']) ? (float) $data['b_value'] : null);
        $value = $noCase ? null : KpiService::compute($a, $b, $template->multiplier);
        if (!$noCase && $value === null) {
            throw ValidationException::withMessages(['a_value' => $isRatio ? 'กรอกตัวตั้งและตัวหาร (ตัวหารต้องมากกว่า 0) หรือเลือก "ไม่มีเคส"' : 'กรุณากรอกค่าผลลัพธ์']);
        }

        $existing = KpiResult::where('item_id', $item->id)->whereDate('period', $data['period'])->first();
        if ($existing) {
            // ยืนยันแล้ว = ล็อก แก้ได้เฉพาะผู้ดูแล KPI พร้อมเหตุผล
            abort_unless($this->canManage($request), 403, 'ผลรอบนี้ยืนยันแล้ว แก้ได้เฉพาะผู้ดูแล KPI');
            if (blank($data['reason'] ?? null)) {
                throw ValidationException::withMessages(['reason' => 'กรุณาระบุเหตุผลที่แก้ไข']);
            }
        }

        $values = [
            'a_value' => $a,
            'b_value' => $b,
            'value' => $value,
            'no_case' => $noCase,
            'analysis' => $data['analysis'] ?? null,
            'source_note' => $data['source_note'] ?? null,
            'data_as_of' => $data['data_as_of'] ?? null,
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
        ];

        DB::transaction(fn () => $this->persist($request, $item, $existing, $data['period'], $values, $data['reason'] ?? null));

        return back()->with('success', 'ยืนยันผลเรียบร้อยแล้ว');
    }

    /** บันทึกหลายรอบจากตารางกรอกผล — ผิดรอบใดรอบหนึ่งไม่บันทึกเลย */
    public function storeBatch(Request $request, KpiItem $item)
    {
        abort_unless($this->canEntry($request, $item), 403, 'คุณไม่ใช่ผู้รับผิดชอบตัวชี้วัดนี้');
        $template = $item->template;

        $aRule = $template->allow_negative ? 'nullable|numeric' : 'nullable|numeric|min:0';
        $isRatio = KpiService::isRatio($template->multiplier);

        $data = $request->validate([
            'rows' => 'required|array',
            'rows.*.a_value' => $aRule,
            'rows.*.b_value' => 'nullable|numeric|min:0',
            'rows.*.no_case' => 'nullable|boolean',
            'rows.*.analysis' => 'nullable|string|max:5000',
            'source_note' => 'nullable|string|max:255',
            'data_as_of' => 'nullable|date',
            'reason' => 'nullable|string|max:500',
        ], ['rows.required' => 'ยังไม่มีข้อมูลที่กรอก']);

        $allowed = $this->closedPeriods($item);
        $existing = KpiResult::where('item_id', $item->id)->get()->keyBy(fn ($r) => $r->period->format('Y-m-d'));
        $same = fn ($x, $y) => ($x === null) === ($y === null) && abs((float) $x - (float) $y) < 0.005;
        $changes = [];

        foreach ($data['rows'] as $period => $row) {
            if (!in_array($period, $allowed, true)) {
                throw ValidationException::withMessages(['rows' => 'รอบที่เลือกไม่ถูกต้องหรือยังไม่จบรอบ']);
            }
            $label = KpiService::periodLabel(Carbon::parse($period), $template->frequency);
            $old = $existing->get($period);
            $noCase = !empty($row['no_case']) && $isRatio;
            $a = $noCase || !isset($row['a_value']) ? null : (float) $row['a_value'];
            $b = $noCase || !$isRatio || !isset($row['b_value']) ? null : (float) $row['b_value'];
            $analysis = $row['analysis'] ?? null;

            if (!$noCase && $a === null && $b === null && !$old && blank($analysis)) {
                continue;
            }
            $value = $noCase ? null : KpiService::compute($a, $b, $template->multiplier);
            if (!$noCase && $value === null) {
                throw ValidationException::withMessages(['rows' => $label . ': ' . ($isRatio ? 'กรอกตัวตั้งและตัวหาร (ตัวหารต้องมากกว่า 0) หรือเลือก "ไม่มีเคส"' : 'กรุณากรอกค่าผลลัพธ์')]);
            }
            if ($old) {
                if ((bool) $old->no_case === $noCase && $same($old->a_value, $a) && $same($old->b_value, $b) && (string) $old->analysis === (string) $analysis) {
                    continue;
                }
                abort_unless($this->canManage($request), 403, 'ผลรอบ ' . $label . ' ยืนยันแล้ว แก้ได้เฉพาะผู้ดูแล KPI');
                if (blank($data['reason'] ?? null)) {
                    throw ValidationException::withMessages(['reason' => 'กรุณาระบุเหตุผลที่แก้ไข (' . $label . ')']);
                }
            }

            $changes[$period] = [$old, [
                'a_value' => $a,
                'b_value' => $b,
                'value' => $value,
                'no_case' => $noCase,
                'analysis' => $analysis,
                'source_note' => $data['source_note'] ?? $old?->source_note,
                'data_as_of' => $data['data_as_of'] ?? $old?->data_as_of?->format('Y-m-d'),
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
            ]];
        }

        if (!$changes) {
            throw ValidationException::withMessages(['rows' => 'ยังไม่มีข้อมูลที่กรอกหรือเปลี่ยนแปลง']);
        }

        DB::transaction(function () use ($request, $item, $changes, $data) {
            foreach ($changes as $period => [$old, $values]) {
                $this->persist($request, $item, $old, $period, $values, $data['reason'] ?? null);
            }
        });

        $message = 'ยืนยันผล ' . count($changes) . ' รอบเรียบร้อยแล้ว';
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['saved' => count($changes)]);
        }

        return back()->with('success', $message);
    }

    /** ยกเลิกผลที่กรอกผิด: เฉพาะผู้ดูแล KPI ต้องมีเหตุผล ค่าเดิมเก็บในประวัติ แล้วรอบนั้นกลับเป็นยังไม่ส่ง */
    public function destroyResult(Request $request, KpiItem $item, KpiResult $result)
    {
        abort_unless($this->canManage($request), 403, 'ยกเลิกผลได้เฉพาะผู้ดูแล KPI');
        abort_unless($result->item_id === $item->id, 404);
        $reason = $request->validate(
            ['reason' => 'required|string|max:500'],
            ['reason.required' => 'กรุณาระบุเหตุผลที่ยกเลิก']
        )['reason'];

        DB::transaction(function () use ($request, $result, $reason) {
            $this->log($request, $result, 'cancel', $reason);
            $result->delete();
        });

        $message = 'ยกเลิกผลรอบ ' . KpiService::periodLabel($result->period, $item->template->frequency) . ' แล้ว';
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['cancelled' => true]);
        }

        return back()->with('success', $message);
    }

    /** เก็บค่าก่อนแก้/ก่อนยกเลิก */
    private function log(Request $request, KpiResult $result, string $action, string $reason): void
    {
        DB::table('kpi_result_logs')->insert([
            'item_id' => $result->item_id,
            'result_id' => $result->id,
            'action' => $action,
            'user_id' => $request->user()->id,
            'old_data' => $result->toJson(JSON_UNESCAPED_UNICODE),
            'reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** รอบที่จบแล้ว = กรอกได้ (ข้อมูลครบทั้งรอบ) */
    private function closedPeriods(KpiItem $item): array
    {
        return array_map(fn (Carbon $p) => $p->format('Y-m-d'), KpiService::duePeriods($item->budget_year, $item->template->frequency));
    }

    /** แก้ผลเดิมเก็บค่าก่อนแก้ลง log / ผลใหม่จำเกณฑ์ ณ วันที่ยืนยัน */
    private function persist(Request $request, KpiItem $item, ?KpiResult $existing, string $period, array $values, ?string $reason): void
    {
        if ($existing) {
            $this->log($request, $existing, 'edit', $reason);
            $existing->update($values);

            return;
        }
        KpiResult::create($values + [
            'item_id' => $item->id,
            'period' => $period,
            'target_op' => $item->target_op,
            'target_value' => $item->target_value,
        ]);
    }

    private function ownerPage(Request $request, string $type, string $code, string $title, ?string $subtitle, array $units = [])
    {
        $year = $this->year($request);
        $items = KpiService::decorate($this->items()
            ->where('budget_year', $year)
            ->where('owner_type', $type)
            ->where('owner_code', $code)
            ->get());
        KpiStrategyService::attachStrategyMeta($items);

        return view('smartdata.kpi.owner', [
            'type' => $type,
            'code' => $code,
            'title' => $title,
            'subtitle' => $subtitle,
            'units' => $units,
            'items' => $items,
            'categories' => KpiCategory::orderBy('sort_order')->orderBy('id')->get(),
            'year' => $year,
            'years' => $this->years(),
        ]);
    }

    private function items()
    {
        return KpiItem::with(['template', 'results', 'users'])
            ->where('active', 'Y')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    private function year(Request $request): int
    {
        return (int) ($request->query('year') ?: KpiService::currentYear());
    }

    private function years(): array
    {
        $years = KpiItem::distinct()->pluck('budget_year')
            ->push(KpiService::currentYear());
        foreach (KpiStrategicPlan::where('active', 'Y')->get(['start_year', 'end_year']) as $plan) {
            for ($y = $plan->start_year; $y <= $plan->end_year; $y++) {
                $years->push($y);
            }
        }

        return $years->map(fn ($y) => (int) $y)
            ->unique()->sortDesc()->values()->all();
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->canModule('kpi.settings', 'manage');
    }

    private function canEntry(Request $request, KpiItem $item): bool
    {
        return $item->active === 'Y'
            && ($this->canManage($request) || $item->users()->whereKey($request->user()->id)->exists());
    }
}
