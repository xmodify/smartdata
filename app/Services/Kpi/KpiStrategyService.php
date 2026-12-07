<?php

namespace App\Services\Kpi;

use App\Models\KpiAnnualFocus;
use App\Models\KpiItem;
use App\Models\KpiStrategicNode;
use App\Models\KpiStrategicPlan;
use App\Models\KpiStrategicPlanYear;
use App\Models\KpiStrategyLink;
use Illuminate\Support\Collection;

/**
 * เครื่องยนต์คำนวณคะแนนยุทธศาสตร์ (SP0.0.01), โครงสร้าง Live Mind Map และแนวโน้มข้ามปี
 */
class KpiStrategyService
{
    public const SCORING_MODES = [
        'pass_fail' => 'ผ่าน = 100% · ไม่ผ่าน = 0% (แนะนำ)',
        'proportional' => 'คิดตามสัดส่วนเทียบเป้าหมาย (สูงสุด 100%)',
    ];

    /**
     * คิดคะแนนรายตัวชี้วัด (0–100) หรือ null ถ้ายังไม่มีผล/ไม่กำหนดเป้า
     */
    public static function scoreItem(?string $op, ?float $target, ?float $actual, string $mode = 'pass_fail'): ?float
    {
        if ($actual === null || !$op || $target === null) {
            return null;
        }

        $status = KpiService::judge($op, $target, $actual);
        if ($status === 'na') {
            return null;
        }
        if ($mode !== 'proportional') {
            return $status === 'ok' ? 100.0 : 0.0;
        }

        // โหมดสัดส่วนเทียบเป้า (cap 100%)
        if ($status === 'ok') {
            return 100.0;
        }

        if (in_array($op, ['>=', '>'], true)) {
            if ($target <= 0) {
                return $actual > $target ? 100.0 : 0.0;
            }

            return round(max(0.0, min(100.0, ($actual / $target) * 100.0)), 2);
        }

        if (in_array($op, ['<=', '<'], true)) {
            if ($target <= 0) {
                return 0.0;
            }
            $overRatio = ($actual - $target) / max(abs($target), 0.0001);

            return round(max(0.0, min(100.0, (1.0 - $overRatio) * 100.0)), 2);
        }

        return 0.0;
    }

    /**
     * เติมข้อมูลป้ายสายเชื่อมยุทธศาสตร์ให้คอลเลกชัน KpiItem (ลด N+1 สำหรับหน้า งานของฉัน/ทีมนำ/หน่วยงาน/องค์กร)
     */
    public static function attachStrategyMeta(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $links = KpiStrategyLink::with(['tactic.parent.parent.parent', 'annualFocus'])
            ->whereIn('item_id', $items->pluck('id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('item_id');

        foreach ($items as $item) {
            $itemLinks = $links->get($item->id, collect());
            $badges = [];
            foreach ($itemLinks as $link) {
                $tactic = $link->tactic;
                if (!$tactic) {
                    continue;
                }
                $goal = $tactic->parent;
                $strategy = $goal?->parent;
                $mission = $strategy?->parent;
                $badges[] = [
                    'link_id' => $link->id,
                    'sp_code' => $link->sp_code,
                    'source_tag' => $link->source_tag,
                    'is_primary' => (bool) $link->is_primary,
                    'is_focus' => $link->annual_focus_id !== null,
                    'focus_title' => $link->annualFocus?->title,
                    'tactic_code' => $tactic->code,
                    'tactic_name' => $tactic->name,
                    'tactic_tag' => $tactic->tag,
                    'goal_name' => $goal?->name,
                    'strategy_code' => $strategy?->code,
                    'strategy_name' => $strategy?->name,
                    'strategy_color' => $strategy?->color ?: '#0e7490',
                    'mission_code' => $mission?->code,
                    'mission_name' => $mission?->name,
                ];
            }
            $item->kpi_strategy_badges = $badges;
            $item->kpi_is_strategic = !empty($badges);
            $item->kpi_is_focus = collect($badges)->contains('is_focus', true);
            $item->kpi_primary_sp = $badges[0]['sp_code'] ?? null;
        }

        return $items;
    }

    /**
     * สร้างชุดข้อมูล Dashboard ยุทธศาสตร์ประจำปีงบ + Live Mind Map payload
     */
    public static function buildDashboard(int $budgetYear, ?KpiStrategicPlan $plan = null): ?array
    {
        $plan ??= KpiStrategicPlan::forYear($budgetYear);
        if (!$plan) {
            return null;
        }

        $planYears = $plan->planYears()->get()->keyBy('budget_year');
        $yearConfig = $planYears->get($budgetYear);
        $targetScore = $yearConfig?->target_score ?? $plan->target_score ?? 80.0;
        $weightOverrides = $yearConfig?->strategy_weights_json ?? [];

        $nodes = $plan->nodes()->get();
        $byParent = $nodes->groupBy('parent_id');
        $missions = $nodes->where('node_type', 'mission')->sortBy(['sort_order', 'id'])->values();
        $tacticIds = $nodes->where('node_type', 'tactic')->pluck('id');

        $focuses = $plan->focuses()->where('budget_year', $budgetYear)->get();

        $links = KpiStrategyLink::with(['item.template', 'item.users', 'item.results', 'annualFocus'])
            ->whereIn('tactic_id', $tacticIds)
            ->whereHas('item', fn ($q) => $q->where('budget_year', $budgetYear)->where('active', 'Y'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $linkedItems = $links->pluck('item')->filter()->unique('id')->values();
        KpiService::decorate($linkedItems);
        self::attachStrategyMeta($linkedItems);
        $itemsById = $linkedItems->keyBy('id');
        $linksByTactic = $links->groupBy('tactic_id');

        $scoringMode = $plan->scoring_mode ?: 'pass_fail';

        $strategySummaries = [];
        $earlyWarnings = collect();
        $totalWeightedScore = 0.0;
        $totalEvaluatedWeight = 0.0;
        $totalAllWeight = 0.0;
        $evaluatedStrategies = 0;
        $totalPrimaryKpis = 0;
        $evaluatedPrimaryKpis = 0;
        $passPrimaryKpis = 0;
        $failPrimaryKpis = 0;
        $waitPrimaryKpis = 0;

        $mindmapKids = [];
        $strategyIndex = 0;

        foreach ($missions as $mission) {
            $strategies = ($byParent->get($mission->id) ?? collect())
                ->where('node_type', 'strategy')
                ->sortBy(['sort_order', 'id'])
                ->values();

            $missionMindmapKids = [];

            foreach ($strategies as $strategy) {
                $strategyIndex++;
                $weight = isset($weightOverrides[$strategy->code])
                    ? (float) $weightOverrides[$strategy->code]
                    : (float) ($strategy->weight ?? 0);
                $color = $strategy->color ?: ['#23845e', '#d9801f', '#3478b5', '#7559a8'][($strategyIndex - 1) % 4];
                $side = $strategyIndex <= 2 ? 'r' : 'l';

                $goals = ($byParent->get($strategy->id) ?? collect())
                    ->where('node_type', 'goal')
                    ->sortBy(['sort_order', 'id'])
                    ->values();

                $stratPass = 0;
                $stratFail = 0;
                $stratWait = 0;
                $stratFuture = 0;
                $stratNa = 0;
                $stratPrimaryTotal = 0;
                $stratScoreSum = 0.0;
                $stratWeightSum = 0.0;
                $goalBlocks = [];
                $goalMindmapKids = [];

                foreach ($goals as $goal) {
                    $tactics = ($byParent->get($goal->id) ?? collect())
                        ->where('node_type', 'tactic')
                        ->sortBy(['sort_order', 'id'])
                        ->values();

                    $tacticBlocks = [];
                    $tacticMindmapKids = [];

                    foreach ($tactics as $tactic) {
                        $tacticLinks = $linksByTactic->get($tactic->id, collect());
                        $kpiRows = [];
                        $kpiMindmapKids = [];
                        $tPass = 0;
                        $tFail = 0;
                        $tWait = 0;
                        $tScoreSum = 0.0;
                        $tWeightSum = 0.0;

                        foreach ($tacticLinks as $link) {
                            $item = $itemsById->get($link->item_id);
                            if (!$item || !$item->template) {
                                continue;
                            }
                            $t = $item->template;
                            $annualVal = $item->kpi_cumulative;
                            $annualStatus = $item->kpi_annual_status;
                            $itemScore = self::scoreItem($item->target_op, $item->target_value, $annualVal, $scoringMode);
                            $itemWeight = (float) ($link->weight ?: 1);

                            if ($link->is_primary) {
                                $stratPrimaryTotal++;
                                $totalPrimaryKpis++;
                                if ($itemScore !== null) {
                                    $evaluatedPrimaryKpis++;
                                    $tScoreSum += $itemScore * $itemWeight;
                                    $tWeightSum += $itemWeight;
                                    $stratScoreSum += $itemScore * $itemWeight;
                                    $stratWeightSum += $itemWeight;
                                }
                                match ($annualStatus) {
                                    'ok' => [$stratPass++, $passPrimaryKpis++, $tPass++],
                                    'no' => [$stratFail++, $failPrimaryKpis++, $tFail++],
                                    'wait' => [$stratWait++, $waitPrimaryKpis++, $tWait++],
                                    'future' => $stratFuture++,
                                    default => $stratNa++,
                                };
                            }

                            $formattedActual = $annualVal !== null
                                ? KpiService::formatValue($annualVal, $t->multiplier, false, $t->unit_label, $t->scale_labels)
                                : ($item->kpi_no_case ? 'ไม่มีเคส' : '-');
                            $formattedTarget = KpiService::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels);

                            $row = [
                                'link' => $link,
                                'item' => $item,
                                'sp_code' => $link->sp_code,
                                'source_tag' => $link->source_tag,
                                'is_primary' => (bool) $link->is_primary,
                                'is_focus' => $link->annual_focus_id !== null,
                                'focus_title' => $link->annualFocus?->title,
                                'annual_value' => $annualVal,
                                'annual_status' => $annualStatus,
                                'latest_status' => $item->kpi_status,
                                'score' => $itemScore,
                                'formatted_actual' => $formattedActual,
                                'formatted_target' => $formattedTarget,
                                'analysis' => $item->kpi_latest?->analysis,
                                'strategy_code' => $strategy->code,
                                'strategy_color' => $color,
                                'tactic_code' => $tactic->code,
                                'tactic_name' => $tactic->name,
                            ];
                            $kpiRows[] = $row;

                            // Early warning: ไม่ผ่าน หรือ ค้างส่ง หรือ ไม่ผ่านติดกัน >= 3 รอบ
                            if ($annualStatus === 'no' || $item->kpi_status === 'no' || $item->kpi_status === 'wait' || $item->kpi_streak >= 3) {
                                $priority = ($row['is_focus'] ? 100 : 0)
                                    + (($annualStatus === 'no' || $item->kpi_status === 'no') ? 50 : 0)
                                    + ($item->kpi_streak >= 3 ? 25 : 0)
                                    + ($item->kpi_status === 'wait' ? 10 : 0);
                                $earlyWarnings->push($row + ['priority' => $priority]);
                            }

                            $kpiMindmapKids[] = [
                                'kpi' => true,
                                'item_id' => $item->id,
                                'sp_code' => $link->sp_code,
                                't' => $t->name,
                                'code' => $link->source_tag ?: ($item->owner_type === 'team' ? $item->owner_code : ''),
                                'doc' => !in_array($link->source_tag, ['เสนอ', 'ร่าง'], true),
                                'fx' => $link->annual_focus_id !== null,
                                'status' => $annualStatus,
                                'actual' => $formattedActual,
                                'target' => $formattedTarget,
                                'score' => $itemScore,
                                'url' => route('kpi.show', $item),
                            ];
                        }

                        $tacticScore = $tWeightSum > 0 ? round($tScoreSum / $tWeightSum, 1) : null;
                        $tacticBlocks[] = [
                            'node' => $tactic,
                            'score' => $tacticScore,
                            'pass' => $tPass,
                            'fail' => $tFail,
                            'wait' => $tWait,
                            'kpis' => $kpiRows,
                        ];

                        $tacticMindmapKids[] = [
                            'tag' => $tactic->tag ?: $tactic->code,
                            't' => $tactic->code . ' ' . $tactic->name,
                            'sub' => $tactic->description ?: '',
                            'score' => $tacticScore,
                            'kids' => $kpiMindmapKids,
                        ];
                    }

                    $goalBlocks[] = [
                        'node' => $goal,
                        'tactics' => $tacticBlocks,
                    ];

                    $goalMindmapKids[] = [
                        'goal' => true,
                        't' => '<b>เป้าประสงค์:</b> ' . e($goal->name),
                        'sub' => $goal->description ?: '',
                        'kids' => $tacticMindmapKids,
                    ];
                }

                $stratScore = $stratWeightSum > 0 ? round($stratScoreSum / $stratWeightSum, 1) : null;
                $totalAllWeight += $weight;
                if ($stratScore !== null && $weight > 0) {
                    $totalWeightedScore += $stratScore * $weight;
                    $totalEvaluatedWeight += $weight;
                    $evaluatedStrategies++;
                }

                $strategySummaries[] = [
                    'index' => $strategyIndex,
                    'mission' => $mission,
                    'node' => $strategy,
                    'code' => $strategy->code,
                    'name' => $strategy->name,
                    'color' => $color,
                    'weight' => $weight,
                    'score' => $stratScore,
                    'weighted_points' => ($stratScore !== null && $weight > 0) ? round($stratScore * $weight / 100, 1) : null,
                    'primary_total' => $stratPrimaryTotal,
                    'pass' => $stratPass,
                    'fail' => $stratFail,
                    'wait' => $stratWait,
                    'future' => $stratFuture,
                    'na' => $stratNa,
                    'goals' => $goalBlocks,
                ];

                $missionMindmapKids[] = [
                    's' => $strategyIndex,
                    'side' => $side,
                    't' => $strategy->code . ' ' . $strategy->name,
                    'w' => KpiService::number($weight) . '%',
                    'sub' => 'ยุทธศาสตร์ที่ ' . $strategyIndex . ($strategy->description ? ' · ' . $strategy->description : ''),
                    'color' => $color,
                    'score' => $stratScore,
                    'pass' => $stratPass,
                    'fail' => $stratFail,
                    'wait' => $stratWait,
                    'total' => $stratPrimaryTotal,
                    'kids' => $goalMindmapKids,
                ];
            }

            $mindmapKids[] = [
                'm' => $mission->code,
                's' => $missionMindmapKids[0]['s'] ?? $strategyIndex,
                'side' => $missionMindmapKids[0]['side'] ?? 'r',
                'color' => $missionMindmapKids[0]['color'] ?? '#0e7490',
                't' => $mission->name,
                'sub' => $mission->description ?: '',
                'kids' => $missionMindmapKids,
            ];
        }

        $overallScore = $totalEvaluatedWeight > 0 ? round($totalWeightedScore / $totalEvaluatedWeight, 1) : null;
        $overallStatus = $overallScore === null
            ? 'na'
            : ($overallScore >= $targetScore ? 'ok' : 'no');

        // Focus cards
        $focusCards = $focuses->map(function (KpiAnnualFocus $focus) use ($links, $itemsById, $scoringMode) {
            $fLinks = $links->where('annual_focus_id', $focus->id)->values();
            $kpis = $fLinks->map(function ($link) use ($itemsById, $scoringMode) {
                $item = $itemsById->get($link->item_id);
                if (!$item || !$item->template) {
                    return null;
                }
                $t = $item->template;

                return [
                    'link' => $link,
                    'item' => $item,
                    'sp_code' => $link->sp_code,
                    'actual' => $item->kpi_cumulative !== null
                        ? KpiService::formatValue($item->kpi_cumulative, $t->multiplier, false, $t->unit_label, $t->scale_labels)
                        : ($item->kpi_no_case ? 'ไม่มีเคส' : '-'),
                    'target' => KpiService::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels),
                    'status' => $item->kpi_annual_status,
                    'score' => self::scoreItem($item->target_op, $item->target_value, $item->kpi_cumulative, $scoringMode),
                ];
            })->filter()->values();

            return [
                'focus' => $focus,
                'kpis' => $kpis,
                'pass' => $kpis->where('status', 'ok')->count(),
                'fail' => $kpis->where('status', 'no')->count(),
                'total' => $kpis->count(),
            ];
        })->values();

        // Roadmap 5 years
        $roadmap = [];
        for ($yr = $plan->start_year; $yr <= $plan->end_year; $yr++) {
            $py = $planYears->get($yr);
            $roadmap[] = [
                'year' => $yr,
                'title' => $py?->roadmap_title ?: ('ปีงบ ' . $yr),
                'detail' => $py?->roadmap_detail ?: '',
                'is_current' => $yr === $budgetYear,
            ];
        }

        $mindmapPayload = [
            'plan_name' => $plan->name,
            'budget_year' => $budgetYear,
            'start_year' => $plan->start_year,
            'end_year' => $plan->end_year,
            'sp_code' => $plan->sp_code ?: 'SP0.0.01',
            'target_score' => $targetScore,
            'overall_score' => $overallScore,
            'overall_status' => $overallStatus,
            'data' => [
                't' => $plan->vision,
                'sub' => 'วิสัยทัศน์ พ.ศ. ' . $plan->start_year . '–' . $plan->end_year,
                'kids' => $mindmapKids,
            ],
            'long_focus' => $plan->long_focus,
            'annual_focuses' => $focuses->pluck('title')->values()->all(),
            'motto' => $plan->motto,
            'values' => $plan->values_json ?: [],
            'core_competencies' => $plan->core_competencies_json ?: [],
            'roadmap' => $roadmap,
            'investment_gates' => $plan->investment_gates_json ?: [],
        ];

        return [
            'plan' => $plan,
            'budget_year' => $budgetYear,
            'year_config' => $yearConfig,
            'overall' => [
                'sp_code' => $plan->sp_code ?: 'SP0.0.01',
                'score' => $overallScore,
                'target_score' => $targetScore,
                'status' => $overallStatus,
                'evaluated_strategies' => $evaluatedStrategies,
                'total_strategies' => count($strategySummaries),
                'total_weight' => $totalAllWeight,
                'primary_total' => $totalPrimaryKpis,
                'primary_evaluated' => $evaluatedPrimaryKpis,
                'pass' => $passPrimaryKpis,
                'fail' => $failPrimaryKpis,
                'wait' => $waitPrimaryKpis,
            ],
            'strategies' => $strategySummaries,
            'focuses' => $focusCards,
            'roadmap' => $roadmap,
            'early_warnings' => $earlyWarnings->unique(fn ($w) => $w['item']->id)->sortByDesc('priority')->values(),
            'linked_item_ids' => $linkedItems->pluck('id')->all(),
            'mindmap' => $mindmapPayload,
        ];
    }

    /**
     * เปรียบเทียบคะแนนแผน + คะแนนยุทธศาสตร์ + ผลราย KPI ข้ามปีงบตลอดแผน 5 ปี
     */
    public static function buildMultiYearTrend(KpiStrategicPlan $plan): array
    {
        $years = range($plan->start_year, $plan->end_year);
        $yearlyScores = [];
        $kpiMatrix = [];
        $strategyMeta = [];

        foreach ($years as $yr) {
            $dash = self::buildDashboard($yr, $plan);
            if (!$dash) {
                continue;
            }
            $yearlyScores[$yr] = [
                'overall' => $dash['overall']['score'],
                'target' => $dash['overall']['target_score'],
                'status' => $dash['overall']['status'],
                'strategies' => collect($dash['strategies'])->mapWithKeys(fn ($s) => [$s['code'] => $s['score']])->all(),
            ];

            foreach ($dash['strategies'] as $s) {
                $strategyMeta[$s['code']] = [
                    'code' => $s['code'],
                    'name' => $s['name'],
                    'color' => $s['color'],
                    'weight' => $s['weight'],
                ];
                foreach ($s['goals'] as $g) {
                    foreach ($g['tactics'] as $t) {
                        foreach ($t['kpis'] as $row) {
                            $item = $row['item'];
                            $key = $row['sp_code'] ?: ('T:' . $item->template_code);
                            if (!isset($kpiMatrix[$key])) {
                                $kpiMatrix[$key] = [
                                    'sp_code' => $row['sp_code'],
                                    'strategy_code' => $s['code'],
                                    'strategy_color' => $s['color'],
                                    'name' => $item->template->name,
                                    'baseline_year' => $item->baseline_year,
                                    'baseline_value' => $item->baseline_value !== null
                                        ? KpiService::formatValue($item->baseline_value, $item->template->multiplier, false, $item->template->unit_label, $item->template->scale_labels)
                                        : null,
                                    'years' => [],
                                ];
                            }
                            if ($kpiMatrix[$key]['baseline_value'] === null && $item->baseline_value !== null) {
                                $kpiMatrix[$key]['baseline_year'] = $item->baseline_year;
                                $kpiMatrix[$key]['baseline_value'] = KpiService::formatValue($item->baseline_value, $item->template->multiplier, false, $item->template->unit_label, $item->template->scale_labels);
                            }
                            $kpiMatrix[$key]['years'][$yr] = [
                                'item_id' => $item->id,
                                'actual' => $row['formatted_actual'],
                                'target' => $row['formatted_target'],
                                'status' => $row['annual_status'],
                            ];
                        }
                    }
                }
            }
        }

        ksort($kpiMatrix);

        return [
            'years' => $years,
            'strategies' => array_values($strategyMeta),
            'yearly_scores' => $yearlyScores,
            'kpi_matrix' => array_values($kpiMatrix),
        ];
    }

    /**
     * ประวัติผลสะสมข้ามปีงบของตัวชี้วัด 1 ตัว (สำหรับ Modal รายละเอียด)
     */
    public static function multiYearItemHistory(KpiItem $item): Collection
    {
        $siblings = KpiItem::with(['template', 'results'])
            ->where('template_code', $item->template_code)
            ->where('owner_type', $item->owner_type)
            ->where('owner_code', $item->owner_code)
            ->orderBy('budget_year')
            ->get();

        return $siblings->map(function (KpiItem $row) use ($item) {
            $t = $row->template;
            $cum = KpiService::cumulative($row->results, $t->multiplier, $t->aggregation ?? 'auto');
            $status = $cum !== null ? KpiService::judge($row->target_op, $row->target_value, $cum) : 'na';

            return [
                'id' => $row->id,
                'budget_year' => $row->budget_year,
                'is_current' => $row->id === $item->id,
                'value' => $cum,
                'formatted' => $cum !== null ? KpiService::formatValue($cum, $t->multiplier, false, $t->unit_label, $t->scale_labels) : '-',
                'target' => KpiService::targetText($row->target_op, $row->target_value, $t->multiplier, $t->unit_label, $t->scale_labels),
                'status' => $status,
                'rounds' => $row->results->count(),
            ];
        })->values();
    }

    /**
     * สร้างรหัสยุทธศาสตร์ถัดไปอัตโนมัติ เช่น SP1.2.05
     */
    public static function nextSpCode(KpiStrategicNode $tactic, int $budgetYear): string
    {
        $prefix = 'SP' . $tactic->code . '.';
        $existing = KpiStrategyLink::where('tactic_id', $tactic->id)
            ->whereHas('item', fn ($q) => $q->where('budget_year', $budgetYear))
            ->pluck('sp_code')
            ->filter()
            ->all();

        $max = 0;
        foreach ($existing as $code) {
            if (preg_match('/\.(\d+)$/', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }
}
