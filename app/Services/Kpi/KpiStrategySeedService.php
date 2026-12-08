<?php

namespace App\Services\Kpi;

use App\Models\KpiAnnualFocus;
use App\Models\KpiItem;
use App\Models\KpiStrategicNode;
use App\Models\KpiStrategicPlan;
use App\Models\KpiStrategicPlanYear;
use App\Models\KpiStrategyLink;
use App\Models\KpiTeam;
use App\Models\KpiTemplate;
use Illuminate\Support\Facades\DB;

/**
 * นำเข้าโครงสร้างแผนยุทธศาสตร์ รพ.หัวตะพาน พ.ศ. 2570–2574 (อ้างอิง docs/kpi/mindmap.html)
 * ทำงานแบบ Idempotent — กดซ้ำไม่สร้างข้อมูลซ้ำ และเชื่อมโยงกับ KPI ของทีม PCT ที่มีอยู่แล้วโดยไม่ซ้ำซ้อน
 */
class KpiStrategySeedService
{
    public static function importHuataphan2570(int $budgetYear = 2570): array
    {
        $stats = ['plan_created' => false, 'nodes' => 0, 'kpis_created' => 0, 'kpis_linked_existing' => 0, 'links_created' => 0];

        DB::transaction(function () use ($budgetYear, &$stats) {
            $plan = KpiStrategicPlan::withTrashed()->where('code', 'PLAN2570')->first();
            if ($plan && $plan->trashed()) {
                $plan->restore();
            }

            $planAttributes = [
                'name' => 'แผนยุทธศาสตร์ โรงพยาบาลหัวตะพาน พ.ศ. 2570–2574',
                'start_year' => 2570,
                'end_year' => 2574,
                'vision' => 'โรงพยาบาลชุมชนที่บริการคุณค่าสูง เครือข่ายเข้มแข็ง องค์กรมั่นคง',
                'long_focus' => 'พ้นภาวะวิกฤต สู่โรงพยาบาลชุมชนที่มั่นคง ให้บริการปลอดภัยและมีคุณค่า เชื่อมโยงเครือข่ายดูแลประชาชนอย่างต่อเนื่อง',
                'motto' => 'บริหารโปร่งใส ร่วมใจพัฒนา เพิ่มคุณค่าบริการ',
                'values_json' => [
                    ['letter' => 'V', 'title' => 'Value Care', 'desc' => 'ผลลัพธ์ • ความปลอดภัย • ประสบการณ์ผู้ป่วย • ความคุ้มค่า', 'color' => '#23845e'],
                    ['letter' => 'A', 'title' => 'Accountability', 'desc' => 'รับผิดชอบผลงานและข้อมูล ครบ • ถูกต้อง • ทันเวลา • ตรวจสอบได้', 'color' => '#3478b5'],
                    ['letter' => 'L', 'title' => 'Lean & Learning', 'desc' => 'ลดความสูญเปล่า • เรียนรู้ความเสี่ยง • ปรับปรุงต่อเนื่อง', 'color' => '#e8892b'],
                    ['letter' => 'U', 'title' => 'Unity', 'desc' => 'ข้ามวิชาชีพ • ข้ามหน่วยงาน • ร่วมพลังกับเครือข่าย', 'color' => '#7559a8'],
                    ['letter' => 'E', 'title' => 'Ethics', 'desc' => 'โปร่งใส • เป็นธรรม • เคารพสิทธิ • รักษามาตรฐานวิชาชีพ', 'color' => '#c94a4a'],
                ],
                'core_competencies_json' => [
                    'slogan' => 'ดูแลไร้รอยต่อร่วมกับเครือข่าย ขับเคลื่อนด้วยข้อมูล',
                    'items' => [
                        ['no' => 1, 'title' => 'การควบคุมเบาหวานอย่างไร้รอยต่อร่วมกับเครือข่าย', 'desc' => 'Seamless Diabetes Care · เป้า HbA1c < 7% มากกว่า 45% · หนุน S1 + S3'],
                        ['no' => 2, 'title' => 'การบริหารด้วยข้อมูล', 'desc' => 'Data–Driven Management · หนุน S2 + S4'],
                    ],
                ],
                'investment_gates_json' => ['คนพร้อม', 'คุณภาพผ่าน', 'ความต้องการชัด', 'รายได้/ต้นทุนคุ้ม', 'มีระบบติดตามผล'],
                'sp_code' => 'SP0.0.01',
                'target_score' => 80.00,
                'scoring_mode' => 'pass_fail',
                'active' => 'Y',
            ];

            if (!$plan) {
                $plan = KpiStrategicPlan::create(['code' => 'PLAN2570'] + $planAttributes);
                $stats['plan_created'] = true;
            } else {
                $plan->fill($planAttributes)->save();
            }

            // Roadmap 5 ปี (2570–2574)
            $roadmaps = [
                2570 => ['สร้างฐานราก', 'ข้อมูลตรง หยุดรายได้รั่ว · บุคลากรมีสมรรถนะตาม JD · เบาหวานคุม HbA1c < 7% ได้มากกว่า 45%'],
                2571 => ['สร้างเสถียรภาพ', 'การเงินดีขึ้น · คนสมดุล · Pathway ทำงาน'],
                2572 => ['มาตรฐานคุณภาพ', 'Outcome ดีขึ้น · พร้อมรับรอง · คุณภาพเป็นงานประจำ'],
                2573 => ['เครือข่ายเข้มแข็ง', 'Care Plan ร่วม · Refer ไร้รอยต่อ · ชุมชนเชิงรุก'],
                2574 => ['มั่นคงและเติบโต', 'ลงทุนที่คุ้มค่า · พึ่งพาตนเอง · เติบโตยั่งยืน'],
            ];
            foreach ($roadmaps as $yr => [$rTitle, $rDetail]) {
                KpiStrategicPlanYear::updateOrCreate(
                    ['plan_id' => $plan->id, 'budget_year' => $yr],
                    ['roadmap_title' => $rTitle, 'roadmap_detail' => $rDetail]
                );
            }

            // เข็มมุ่งประจำปี (เริ่มต้นที่ปีงบที่ระบุ)
            $focusDefinitions = [
                1 => ['ผู้ป่วยเบาหวานควบคุมระดับน้ำตาลได้ดี (HbA1c < 7%) มากกว่า 45%', 'เชื่อมต่อระบบบริการคลินิกเบาหวาน รพ. และเครือข่าย รพ.สต.–อสม.'],
                2 => ['เพิ่มสมรรถนะบุคลากรตาม JD', 'ประเมินและพัฒนาสมรรถนะบุคลากรตามสายงานให้ผ่านเกณฑ์ ≥ 80%'],
            ];
            $focusMap = [];
            foreach ($focusDefinitions as $order => [$fTitle, $fDesc]) {
                $focus = KpiAnnualFocus::firstOrCreate(
                    ['plan_id' => $plan->id, 'budget_year' => $budgetYear, 'title' => $fTitle],
                    ['description' => $fDesc, 'sort_order' => $order]
                );
                $focusMap[$order] = $focus->id;
            }

            self::applyRevisions($plan->id);

            // โครงสร้าง 4 ชั้น: พันธกิจ → ยุทธศาสตร์ → เป้าประสงค์ → กลยุทธ์
            $tree = self::planBlueprint();
            $pctTeam = KpiTeam::where('code', 'PCT')->first();
            $pctOwnerName = $pctTeam?->name ?? 'PCT';

            foreach ($tree as $mIdx => $mDef) {
                $mission = self::upsertNode($plan->id, null, 'mission', $mDef['code'], [
                    'name' => $mDef['name'],
                    'description' => $mDef['desc'],
                    'sort_order' => $mIdx + 1,
                ], $stats);

                $sDef = $mDef['strategy'];
                $strategy = self::upsertNode($plan->id, $mission->id, 'strategy', $sDef['code'], [
                    'name' => $sDef['name'],
                    'description' => $sDef['desc'] ?? null,
                    'weight' => $sDef['weight'],
                    'color' => $sDef['color'],
                    'sort_order' => $mIdx + 1,
                ], $stats);

                $gDef = $sDef['goal'];
                $goal = self::upsertNode($plan->id, $strategy->id, 'goal', $gDef['code'], [
                    'name' => $gDef['name'],
                    'description' => $gDef['desc'],
                    'sort_order' => 1,
                ], $stats);

                foreach ($gDef['tactics'] as $tIdx => $tDef) {
                    $tactic = self::upsertNode($plan->id, $goal->id, 'tactic', $tDef['code'], [
                        'tag' => $tDef['tag'],
                        'name' => $tDef['name'],
                        'description' => $tDef['desc'],
                        'sort_order' => $tIdx + 1,
                    ], $stats);

                    foreach ($tDef['kpis'] as $kIdx => $kDef) {
                        $item = self::resolveOrCreateItem($kDef, $budgetYear, $pctTeam ? 'team' : 'org', $pctTeam ? 'PCT' : 'ORG', $pctTeam ? $pctOwnerName : 'องค์กร', $stats);
                        if (!$item->show_org) {
                            $item->update(['show_org' => true]);
                        }

                        $focusId = isset($kDef['focus']) ? ($focusMap[$kDef['focus']] ?? null) : null;
                        $link = KpiStrategyLink::where('tactic_id', $tactic->id)->where('item_id', $item->id)->first();
                        if (!$link) {
                            KpiStrategyLink::create([
                                'tactic_id' => $tactic->id,
                                'item_id' => $item->id,
                                'annual_focus_id' => $focusId,
                                'sp_code' => $kDef['sp'],
                                'source_tag' => $kDef['src'] ?? null,
                                'is_primary' => true,
                                'sort_order' => $kIdx + 1,
                            ]);
                            $stats['links_created']++;
                        }
                    }
                }
            }
        });

        return $stats;
    }

    /**
     * ปรับข้อมูลที่นำเข้าไว้ก่อนแผนฉบับแก้ไข (ต้องทำก่อนจับคู่ด้วยรหัส SP) — กดนำเข้าซ้ำได้
     * SP4.4.02 เดิมแยกเป็น 2 ตัว (ภัยไซเบอร์ / PDPA) ทำให้ KPI นวัตกรรมเลื่อนจาก SP4.4.03 เป็น SP4.4.04
     */
    private static function applyRevisions(int $planId): void
    {
        $nodeIds = KpiStrategicNode::where('plan_id', $planId)->pluck('id');

        KpiStrategyLink::whereIn('tactic_id', $nodeIds)
            ->where('sp_code', 'SP4.4.03')
            ->whereHas('item', fn ($q) => $q->where('template_code', 'SP4_4_03'))
            ->update(['sp_code' => 'SP4.4.04', 'sort_order' => 4]);

        // เปลี่ยนชื่อเฉพาะตัวที่ยังเป็นชื่อเดิม ไม่ทับชื่อที่ผู้ใช้แก้เอง
        KpiTemplate::where('code', 'SP4_4_02')
            ->where('name', 'อุบัติการณ์ข้อมูลรั่วไหล/ระบบหยุดชะงักจากภัยไซเบอร์ = 0 และผ่าน PDPA 100%')
            ->update(['name' => 'อุบัติการณ์ข้อมูลรั่วไหล/ระบบหยุดชะงักจากภัยไซเบอร์']);
    }

    private static function upsertNode(int $planId, ?int $parentId, string $type, string $code, array $attrs, array &$stats): KpiStrategicNode
    {
        $node = KpiStrategicNode::withTrashed()
            ->where('plan_id', $planId)
            ->where('node_type', $type)
            ->where('code', $code)
            ->first();

        if ($node) {
            if ($node->trashed()) {
                $node->restore();
            }
            $node->fill($attrs + ['parent_id' => $parentId])->save();

            return $node;
        }

        $stats['nodes']++;

        return KpiStrategicNode::create([
            'plan_id' => $planId,
            'parent_id' => $parentId,
            'node_type' => $type,
            'code' => $code,
        ] + $attrs);
    }

    private static function resolveOrCreateItem(array $kDef, int $budgetYear, string $pctOwnerType, string $pctOwnerCode, string $pctOwnerName, array &$stats): KpiItem
    {
        $isPct = !empty($kDef['pct_code']);

        // 1. ค้นหา KPI เดิมในปีงบนี้ก่อน (จับคู่จากรหัส SP, รหัส PCT หรือชื่อใกล้เคียง เพื่อไม่สร้างซ้ำ)
        $existingLink = KpiStrategyLink::where('sp_code', $kDef['sp'])
            ->whereHas('item', fn ($q) => $q->where('budget_year', $budgetYear))
            ->with('item')
            ->first();
        if ($existingLink?->item) {
            $stats['kpis_linked_existing']++;

            return $existingLink->item;
        }

        if ($isPct) {
            $pctCandidates = [$kDef['pct_code'], 'PCT-' . $kDef['pct_code']];
            $pctItem = KpiItem::where('budget_year', $budgetYear)
                ->where(function ($q) use ($pctCandidates, $kDef) {
                    $q->whereIn('template_code', $pctCandidates)
                        ->orWhereHas('template', fn ($tq) => $tq->whereIn('code', $pctCandidates)->orWhere('name', $kDef['name']));
                })
                ->first();
            if ($pctItem) {
                $stats['kpis_linked_existing']++;

                return $pctItem;
            }
        }

        $byName = KpiItem::where('budget_year', $budgetYear)
            ->whereHas('template', fn ($tq) => $tq->where('name', $kDef['name']))
            ->first();
        if ($byName) {
            $stats['kpis_linked_existing']++;

            return $byName;
        }

        // 2. สร้าง Template + Item ใหม่
        $tplCode = $kDef['tpl'] ?? str_replace('.', '_', $kDef['sp']);
        $template = KpiTemplate::withTrashed()->where('code', $tplCode)->first();
        if ($template && $template->trashed()) {
            $template->restore();
        }
        if (!$template) {
            $template = KpiTemplate::create([
                'code' => $tplCode,
                'name' => $kDef['name'],
                'multiplier' => $kDef['mult'] ?? 100,
                'unit_label' => $kDef['unit'] ?? null,
                'aggregation' => $kDef['agg'] ?? 'auto',
                'allow_negative' => !empty($kDef['neg']),
                'scale_labels' => $kDef['scale'] ?? null,
                'frequency' => $kDef['freq'] ?? 3,
                'source_name' => $kDef['source'] ?? null,
                'note' => $kDef['note'] ?? null,
            ]);
        }

        $ownerType = $isPct ? $pctOwnerType : 'org';
        $ownerCode = $isPct ? $pctOwnerCode : 'ORG';
        $ownerName = $isPct ? $pctOwnerName : 'องค์กร';

        $stats['kpis_created']++;

        return KpiItem::create([
            'budget_year' => $budgetYear,
            'template_code' => $template->code,
            'owner_type' => $ownerType,
            'owner_code' => $ownerCode,
            'owner_name' => $ownerName,
            'target_op' => $kDef['op'] ?? null,
            'target_value' => $kDef['target'] ?? null,
            'baseline_year' => $kDef['base_yr'] ?? null,
            'baseline_note' => $kDef['base_note'] ?? null,
            'show_org' => true,
            'active' => 'Y',
        ]);
    }

    /** โครงแผนยุทธศาสตร์ รพ.หัวตะพาน 2570–2574 ครบ 4 พันธกิจ 4 ยุทธศาสตร์ 14 กลยุทธ์ 48 KPI */
    private static function planBlueprint(): array
    {
        $tpsScale = ['1' => 'D', '2' => 'C', '3' => 'B', '4' => 'B+', '5' => 'A'];
        $smartScale = ['1' => 'ระดับเงิน', '2' => 'ระดับทอง', '3' => 'ระดับเพชร'];

        return [
            [
                'code' => 'M1',
                'name' => 'บริการคุณค่าสูง',
                'desc' => 'ให้บริการสุขภาพแบบองค์รวม ครอบคลุมการส่งเสริมสุขภาพ การป้องกันโรค และการรักษาพยาบาล อย่างปลอดภัย มีคุณค่า และสอดคล้องกับศักยภาพ F1',
                'strategy' => [
                    'code' => 'S1',
                    'name' => 'การพัฒนาระบบบริการสุขภาพให้มีคุณภาพ ปลอดภัย และมุ่งผลลัพธ์',
                    'weight' => 25,
                    'color' => '#23845e',
                    'goal' => [
                        'code' => 'G1',
                        'name' => 'ยกระดับ Clinical Governance และผลลัพธ์โรคสำคัญ',
                        'desc' => 'ผลลัพธ์ที่คาดหวัง: ลดความเสี่ยงรุนแรง ลดภาวะแทรกซ้อน คงมาตรฐาน HA',
                        'tactics' => [
                            [
                                'code' => '1.1', 'tag' => 'ST', 'name' => 'พัฒนาระบบดูแลโรคเฉียบพลันสำคัญ (Clinical Programs)', 'desc' => 'Sepsis • Stroke • STEMI ตาม Clinical Pathway',
                                'kpis' => [
                                    ['sp' => 'SP1.1.01', 'pct_code' => 'KPI13', 'src' => 'KPI13 · PCT', 'name' => 'ผู้ป่วย Sepsis เกิด Septic shock ขณะ Admit', 'mult' => 100, 'freq' => 1, 'op' => '<', 'target' => 2],
                                    ['sp' => 'SP1.1.02', 'pct_code' => 'KPI22', 'src' => 'KPI22 · PCT', 'name' => 'ผู้ป่วย Stroke เฉียบพลันเข้าระบบ Fast track', 'mult' => 100, 'freq' => 1, 'op' => '>=', 'target' => 80],
                                    ['sp' => 'SP1.1.03', 'pct_code' => 'KPI45', 'src' => 'KPI45 · PCT', 'name' => 'ผู้ป่วย STEMI ได้รับยาละลายลิ่มเลือด (SK) ภายใน 30 นาที', 'mult' => 100, 'freq' => 1, 'op' => '>=', 'target' => 80],
                                ],
                            ],
                            [
                                'code' => '1.2', 'tag' => 'ST3', 'name' => 'โรคเรื้อรังและผู้สูงอายุ', 'desc' => 'DM–HT–CKD • Aging & Palliative',
                                'kpis' => [
                                    ['sp' => 'SP1.2.01', 'pct_code' => 'KPI51', 'src' => 'KPI51 · PCT', 'focus' => 1, 'name' => 'ผู้ป่วยเบาหวานควบคุมระดับน้ำตาลได้ดี (HbA1c < 7%)', 'mult' => 100, 'freq' => 3, 'op' => '>', 'target' => 45, 'note' => 'เกณฑ์ PCT ≥ 40% · เข็มมุ่งปี 2570 > 45%'],
                                    ['sp' => 'SP1.2.02', 'pct_code' => 'KPI52', 'src' => 'KPI52 · PCT', 'name' => 'ผู้ป่วยความดันโลหิตสูงควบคุม BP < 140/90 mmHg', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 60],
                                    ['sp' => 'SP1.2.03', 'pct_code' => 'KPI53', 'src' => 'KPI53 · PCT', 'name' => 'ผู้ป่วย CKD ที่อัตราการลดลงของ eGFR < 5/ปี', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 66],
                                    ['sp' => 'SP1.2.04', 'pct_code' => 'KPI63', 'src' => 'KPI63 · PCT', 'name' => 'ผู้ป่วย Palliative ได้ทำ Family meeting และ ACP', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 50],
                                    ['sp' => 'SP1.2.05', 'pct_code' => 'KPI67', 'src' => 'KPI67 · PCT', 'name' => 'ร้อยละผู้ป่วยเบาหวาน/ความดันโลหิตสูงที่ CVD Risk ≥20% ในไตรมาส 1–2 แล้วลดเป็น <20% ในไตรมาส 3–4', 'mult' => 100, 'freq' => 12, 'op' => '>=', 'target' => 50],
                                ],
                            ],
                            [
                                'code' => '1.3', 'tag' => 'PCT', 'name' => 'ระบบความปลอดภัยผู้ป่วย', 'desc' => 'Triage • Reassessment • CPG สม่ำเสมอทุกเวร • RCA',
                                'kpis' => [
                                    ['sp' => 'SP1.3.01', 'pct_code' => 'KPI06', 'src' => 'KPI06 · PCT', 'name' => 'ผู้ป่วยเสียชีวิตเฉียบพลันในโรงพยาบาล (Unexpected Death)', 'mult' => 0, 'unit' => 'ราย', 'freq' => 1, 'op' => '=', 'target' => 0],
                                    ['sp' => 'SP1.3.02', 'pct_code' => 'KPI39', 'src' => 'KPI39 · PCT', 'name' => 'ความคลาดเคลื่อนทางยาระดับ E ขึ้นไป', 'mult' => 0, 'unit' => 'ครั้ง', 'freq' => 1, 'op' => '=', 'target' => 0],
                                    ['sp' => 'SP1.3.03', 'pct_code' => 'KPI41', 'src' => 'KPI41 · PCT', 'name' => 'การวินิจฉัยผิดพลาดระดับ E ขึ้นไป', 'mult' => 0, 'unit' => 'ครั้ง', 'freq' => 1, 'op' => '=', 'target' => 0],
                                    ['sp' => 'SP1.3.04', 'src' => 'ใหม่ (IC)', 'name' => 'อัตราการติดเชื้อในโรงพยาบาล (HAI) ต่อ 1,000 วันนอน', 'mult' => 1000, 'freq' => 3, 'note' => 'เป้าหมายกำหนดโดยคณะกรรมการ IC'],
                                    ['sp' => 'SP1.3.05', 'src' => 'เสนอ', 'name' => 'ร้อยละผู้รับบริการที่มีประสบการณ์ที่ดี (Patient Experience) OPD/IPD', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 85],
                                    ['sp' => 'SP1.3.06', 'src' => 'นโยบาย กสธ. 2570', 'name' => 'ร้อยละผู้ป่วยนอกมีนัด ใช้เวลารับบริการ OPD ไม่เกิน 120 นาที', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 80],
                                ],
                            ],
                            [
                                'code' => '1.4', 'tag' => 'ST1', 'name' => 'Safe Service Expansion', 'desc' => 'ขยายบริการเมื่อผ่านเกณฑ์คน คุณภาพ ความต้องการ ความคุ้มค่า',
                                'kpis' => [
                                    ['sp' => 'SP1.4.01', 'src' => 'จากแผน', 'name' => 'อัตราการส่งต่อที่ป้องกันได้ลดลง', 'mult' => 100, 'freq' => 3, 'base_yr' => 2569, 'base_note' => 'กำหนดเป้าลดลงจาก Baseline ปี 2569'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'M2',
                'name' => 'บริหารอย่างมั่นคง',
                'desc' => 'บริหารการเงิน คน พัสดุ เทคโนโลยี และข้อมูลตามหลักธรรมาภิบาล',
                'strategy' => [
                    'code' => 'S2',
                    'name' => 'การบริหารการเงินการคลังและทรัพยากรอย่างมีประสิทธิภาพ',
                    'weight' => 25,
                    'color' => '#d9801f',
                    'goal' => [
                        'code' => 'G2',
                        'name' => 'เพิ่มรายได้ที่พึงได้รับ ควบคุมต้นทุน และฟื้นเสถียรภาพ',
                        'desc' => 'ผลลัพธ์ที่คาดหวัง: ผลดำเนินงานดีขึ้น EBITDA เป็นบวก เจ้าหนี้อยู่ในระดับควบคุมได้',
                        'tactics' => [
                            [
                                'code' => '2.1', 'tag' => 'WO3', 'name' => 'Smart Revenue–Clinical Data', 'desc' => 'RiMS + Smart Data ปิดรอยรั่วรายได้ เชื่อมเวชระเบียน–Coding–Claim',
                                'kpis' => [
                                    ['sp' => 'SP2.1.01', 'src' => 'เสนอ', 'name' => 'ร้อยละความถูกต้องของการให้รหัสโรค (Coding audit)', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 90],
                                    ['sp' => 'SP2.1.02', 'src' => 'เสนอ', 'name' => 'ค่า CMI ผู้ป่วยใน เพิ่มขึ้นจาก Baseline ปี 2569', 'mult' => 1, 'agg' => 'latest', 'freq' => 3, 'base_yr' => 2569, 'base_note' => 'เทียบ Baseline CMI ปี 2569'],
                                    ['sp' => 'SP2.1.03', 'src' => 'เสนอ', 'name' => 'อัตราการถูกปฏิเสธการจ่ายชดเชย (Claim Deny) ลดลงจาก Baseline ปี 2569', 'mult' => 100, 'freq' => 3, 'base_yr' => 2569, 'base_note' => 'เทียบ Baseline Claim Deny ปี 2569'],
                                ],
                            ],
                            [
                                'code' => '2.2', 'tag' => 'WT', 'name' => 'ควบคุมต้นทุนและวินัยการเงิน', 'desc' => 'คุม Planfin–ต้นทุนคงที่ • จัด Tier เจ้าหนี้',
                                'kpis' => [
                                    ['sp' => 'SP2.2.01', 'src' => 'จากแผน', 'name' => 'EBITDA เป็นบวก (> 0 บาท) ทุกไตรมาส', 'mult' => 1, 'unit' => 'บาท', 'agg' => 'latest', 'neg' => true, 'freq' => 3, 'op' => '>', 'target' => 0],
                                    ['sp' => 'SP2.2.02', 'src' => 'จากแผน', 'name' => 'ระดับวิกฤตทางการเงิน (Risk Score) ลดจากระดับ 7 เหลือไม่เกินระดับ 4', 'mult' => 1, 'unit' => 'ระดับ', 'agg' => 'latest', 'freq' => 3, 'op' => '<=', 'target' => 4],
                                    ['sp' => 'SP2.2.03', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ระยะเวลาทุนหมุนเวียนหมด (NWC/ANI)', 'mult' => 1, 'unit' => 'เดือน', 'agg' => 'latest', 'freq' => 3, 'op' => '>=', 'target' => 6],
                                    ['sp' => 'SP2.2.04', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ผ่านเกณฑ์การประเมินประสิทธิภาพ TPS (เกรดไม่ต่ำกว่า B)', 'mult' => 1, 'agg' => 'latest', 'scale' => $tpsScale, 'freq' => 3, 'op' => '>=', 'target' => 3],
                                ],
                            ],
                            [
                                'code' => '2.3', 'tag' => 'SO', 'name' => 'ลงทุนแบบเลือกสรร', 'desc' => 'ขยายเฉพาะบริการที่จำเป็น มีทีมรองรับ และคุ้มค่า',
                                'kpis' => [
                                    ['sp' => 'SP2.3.01', 'src' => 'จากแผน', 'name' => 'ร้อยละโครงการลงทุนผ่านเกณฑ์ประตูลงทุน 5 ข้อก่อนอนุมัติ', 'mult' => 100, 'freq' => 6, 'op' => '=', 'target' => 100],
                                    ['sp' => 'SP2.3.02', 'src' => 'เสนอ', 'name' => 'จำนวนการส่งต่อออก (Refer out) ในกลุ่มบริการที่ลงทุนลดลง', 'mult' => 0, 'unit' => 'ราย', 'freq' => 3, 'base_yr' => 2569, 'base_note' => 'เทียบ Baseline ก่อนลงทุน'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'M3',
                'name' => 'เครือข่ายไร้รอยต่อ',
                'desc' => 'เชื่อมโยงโรงพยาบาล รพ.สต. รพ.แม่ข่าย อปท. และชุมชนให้เกิดระบบบริการไร้รอยต่อ',
                'strategy' => [
                    'code' => 'S3',
                    'name' => 'การพัฒนาเครือข่ายบริการสุขภาพแบบไร้รอยต่อ',
                    'weight' => 20,
                    'color' => '#3478b5',
                    'goal' => [
                        'code' => 'G3',
                        'name' => 'เพิ่มศักยภาพ รพ.สต. และเชื่อมการดูแลต่อเนื่อง',
                        'desc' => 'ผลลัพธ์ที่คาดหวัง: ลดความแออัด ลดการส่งต่อที่ป้องกันได้ เพิ่มการติดตามหลังจำหน่าย',
                        'tactics' => [
                            [
                                'code' => '3.1', 'tag' => 'WO2', 'name' => 'One Patient One Care Plan', 'desc' => 'เชื่อม รพ.–รพ.สต.–แม่ข่าย–บ้าน',
                                'kpis' => [
                                    ['sp' => 'SP3.1.01', 'src' => 'เสนอ', 'focus' => 1, 'name' => 'ร้อยละผู้ป่วยเบาหวานที่ HbA1c ≥ 7% มี Care Plan ร่วมกับเครือข่าย (รพ.–รพ.สต.–อสม.) ครบองค์ประกอบ', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 80],
                                    ['sp' => 'SP3.1.02', 'src' => 'จากแผน', 'name' => 'ร้อยละผู้ป่วยที่ส่งต่อดูแลต่อเนื่อง (COC) ได้รับการติดตามหลังจำหน่ายภายใน 7 วัน', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 80],
                                    ['sp' => 'SP3.1.03', 'pct_code' => 'KPI24', 'src' => 'KPI24 · PCT', 'name' => 'อัตรา Re-admission รวมใน 28 วัน', 'mult' => 100, 'freq' => 3, 'op' => '<', 'target' => 2],
                                    ['sp' => 'SP3.1.04', 'src' => 'เกณฑ์ กสธ.', 'name' => 'อัตราผู้ป่วยเบาหวานรายใหม่จากกลุ่มเสี่ยงเบาหวาน (Pre-DM)', 'mult' => 100, 'freq' => 12, 'op' => '<=', 'target' => 2.40],
                                    ['sp' => 'SP3.1.05', 'src' => 'เกณฑ์ กสธ.', 'name' => 'อัตราการฆ่าตัวตายสำเร็จต่อประชากรแสนคน', 'mult' => 100000, 'freq' => 3, 'op' => '<=', 'target' => 7.8],
                                    ['sp' => 'SP3.1.06', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ร้อยละผู้ป่วยยาเสพติดหยุดเสพต่อเนื่อง 1 ปี (1 Year Remission Rate)', 'mult' => 100, 'freq' => 12, 'note' => 'เป้าหมายตาม สสจ.'],
                                ],
                            ],
                            [
                                'code' => '3.2', 'tag' => 'ST', 'name' => 'ระบบส่งต่อไร้รอยต่อ', 'desc' => 'EMS • Fast Track • Refer • Refer Back',
                                'kpis' => [
                                    ['sp' => 'SP3.2.01', 'src' => 'เสนอ', 'name' => 'ร้อยละการรับ Refer กลับมานอนรักษาต่อในกลุ่มโรคที่โรงพยาบาลสามารถดูแลได้', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 50],
                                    ['sp' => 'SP3.2.02', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ร้อยละของผู้ป่วยวิกฤตเข้าถึงบริการการแพทย์ฉุกเฉิน (มา ER โดย EMS)', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 36],
                                ],
                            ],
                            [
                                'code' => '3.3', 'tag' => 'ST3·SO', 'name' => 'ดูแลสุขภาพทุกกลุ่มวัยในชุมชน (Child • Chronic • Aging)', 'desc' => 'รพ.สต. 11 แห่ง • อสม. • พชอ. • Telemedicine/Shared Care',
                                'kpis' => [
                                    ['sp' => 'SP3.3.01', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ผู้สูงอายุได้รับการคัดกรองสุขภาพ 9 ด้าน (และกลุ่มเสี่ยงได้รับการดูแล ≥ 70%)', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 80],
                                    ['sp' => 'SP3.3.02', 'src' => 'เสนอ', 'name' => 'ผู้ป่วย DM/HT ที่ควบคุมได้ รับยาและติดตามต่อเนื่องที่ รพ.สต. (Shared Care/Telemedicine)', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 50],
                                    ['sp' => 'SP3.3.03', 'src' => 'เสนอ', 'name' => 'อัตราการนอน รพ. ด้วยภาวะที่ป้องกันได้ (ACSC) ลดลง ≥ 5% จากปี 2569', 'mult' => 100, 'freq' => 3, 'base_yr' => 2569, 'base_note' => 'ACSC: DM, HT, COPD, Asthma, Epilepsy ลดลง ≥ 5% จากปี 2569'],
                                    ['sp' => 'SP3.3.04', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ร้อยละของเด็กอายุ 0–5 ปี มีพัฒนาการสมวัย', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 86],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'M4',
                'name' => 'คนเก่ง องค์กรเรียนรู้',
                'desc' => 'พัฒนาสมรรถนะบุคลากร นวัตกรรม และวัฒนธรรมการเรียนรู้',
                'strategy' => [
                    'code' => 'S4',
                    'name' => 'การพัฒนาทรัพยากรบุคคลและการบริหารด้วยข้อมูล สู่องค์กรสมรรถนะสูง',
                    'desc' => 'ฐานสนับสนุน S1–S3',
                    'weight' => 30,
                    'color' => '#7559a8',
                    'goal' => [
                        'code' => 'G4',
                        'name' => 'พัฒนาคน ข้อมูล เทคโนโลยี และกระบวนการทำงาน',
                        'desc' => 'ผลลัพธ์ที่คาดหวัง: ข้อมูลเชื่อถือได้ บุคลากรมีสมรรถนะ มีความสุข ใช้ Dashboard ตัดสินใจ',
                        'tactics' => [
                            [
                                'code' => '4.1', 'tag' => 'WO1', 'name' => 'One Hospital One Data', 'desc' => 'คน งาน เงิน คุณภาพ ใช้ข้อมูลฐานเดียวกัน',
                                'kpis' => [
                                    ['sp' => 'SP4.1.01', 'src' => 'จากแผน', 'name' => 'ตัวชี้วัดสำคัญของ รพ. ดึงจากฐานข้อมูลกลางชุดเดียว (Single Source)', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 90],
                                    ['sp' => 'SP4.1.02', 'src' => 'เสนอ', 'name' => 'ข้อมูล 43 แฟ้มส่ง HDC ครบถ้วน ทันเวลา และผ่านตรวจสอบคุณภาพ', 'mult' => 100, 'freq' => 1, 'op' => '>=', 'target' => 95],
                                ],
                            ],
                            [
                                'code' => '4.2', 'tag' => 'ST2', 'name' => 'Early Warning Dashboard', 'desc' => 'เฝ้าระวังผลลัพธ์คลินิกและการเงินรายเดือน',
                                'kpis' => [
                                    ['sp' => 'SP4.2.01', 'src' => 'จากแผน', 'name' => 'ใช้ Dashboard รายเดือนในที่ประชุมบริหาร', 'mult' => 0, 'unit' => 'ครั้ง', 'agg' => 'sum', 'freq' => 1, 'op' => '>=', 'target' => 12],
                                    ['sp' => 'SP4.2.02', 'src' => 'จากแผน', 'name' => 'ทบทวนยุทธศาสตร์รายไตรมาส', 'mult' => 0, 'unit' => 'ครั้ง', 'agg' => 'sum', 'freq' => 3, 'op' => '>=', 'target' => 4],
                                ],
                            ],
                            [
                                'code' => '4.3', 'tag' => 'WT', 'name' => 'กำลังคนและสมรรถนะ', 'desc' => 'แผนอัตรากำลังตำแหน่งวิกฤต • พัฒนาคนควบคู่ระบบ',
                                'kpis' => [
                                    ['sp' => 'SP4.3.01', 'src' => 'เสนอ', 'name' => 'ตำแหน่งวิกฤตตามแผนอัตรากำลังได้รับการบรรจุ/ทดแทน', 'mult' => 100, 'freq' => 3, 'op' => '>=', 'target' => 90],
                                    ['sp' => 'SP4.3.02', 'src' => 'เสนอ', 'focus' => 2, 'name' => 'บุคลากรผ่านการประเมินสมรรถนะตาม JD', 'mult' => 100, 'freq' => 6, 'op' => '>=', 'target' => 80, 'note' => 'ประเมิน 2 รอบต่อปี'],
                                    ['sp' => 'SP4.3.03', 'src' => 'เสนอ', 'name' => 'ร้อยละของบุคลากรที่มีความผูกพันต่อองค์กร (Engagement) ระดับมากขึ้นไป', 'mult' => 100, 'freq' => 12, 'op' => '>=', 'target' => 80],
                                    ['sp' => 'SP4.3.04', 'src' => 'เสนอ', 'name' => 'อัตราคงอยู่ของบุคลากร (ลาออก/โอนย้าย ≤ 5%)', 'mult' => 100, 'freq' => 12, 'op' => '>=', 'target' => 95],
                                ],
                            ],
                            [
                                'code' => '4.4', 'tag' => 'WO', 'name' => 'Digital Hospital & ความปลอดภัยข้อมูล', 'desc' => 'AI • Paperless • Telemedicine • Cybersecurity • PDPA',
                                'kpis' => [
                                    ['sp' => 'SP4.4.01', 'src' => 'เกณฑ์ กสธ.', 'name' => 'ผ่านเกณฑ์โรงพยาบาลอัจฉริยะ (Smart Hospital) ระดับเพชร', 'mult' => 1, 'agg' => 'latest', 'scale' => $smartScale, 'freq' => 12, 'op' => '>=', 'target' => 3],
                                    ['sp' => 'SP4.4.02', 'src' => 'เสนอ', 'name' => 'อุบัติการณ์ข้อมูลรั่วไหล/ระบบหยุดชะงักจากภัยไซเบอร์', 'mult' => 0, 'unit' => 'ครั้ง', 'agg' => 'sum', 'freq' => 3, 'op' => '=', 'target' => 0],
                                    ['sp' => 'SP4.4.03', 'tpl' => 'SP4_4_03_PDPA', 'src' => 'เสนอ', 'name' => 'หน่วยงานผ่านการตรวจประเมิน PDPA ภายใน', 'mult' => 100, 'freq' => 3, 'op' => '=', 'target' => 100],
                                    // tpl คงรหัสเดิมไว้ เพื่อให้ผลงานของ KPI ตัวนี้ต่อเนื่องจากตอนที่ใช้รหัส SP4.4.03
                                    ['sp' => 'SP4.4.04', 'tpl' => 'SP4_4_03', 'src' => 'เสนอ', 'name' => 'นวัตกรรม/R2R ที่นำไปใช้จริงและมีผลลัพธ์วัดได้ (อย่างน้อย 1 เรื่องต่อยุทธศาสตร์)', 'mult' => 0, 'unit' => 'เรื่อง', 'agg' => 'sum', 'freq' => 6, 'op' => '>=', 'target' => 4],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
