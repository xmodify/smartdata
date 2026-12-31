<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;
use App\Services\Kpi\KpiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KpiAgent extends AbstractModuleAgent
{
    /** รอบ/ปีงบปัจจุบัน สำหรับใช้ในตัวอย่าง SQL */
    private const CURRENT_YEAR_SQL = 'YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) + 543';

    public function code(): string
    {
        return 'kpi';
    }

    protected function defaultName(): string
    {
        return 'ระบบตัวชี้วัด (Smart KPI)';
    }

    protected function defaultShortName(): string
    {
        return 'Smart KPI';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'kpi.mine';
    }

    protected function defaultAccentColor(): string
    {
        return '#0e7490';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-bullseye';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        return [
            'kpi_items',
            'kpi_item_users',
            'kpi_templates',
            'kpi_results',
            'kpi_teams',
            'kpi_units',
            'kpi_categories',
            'kpi_strategic_plans',
            'kpi_strategic_plan_years',
            'kpi_strategic_nodes',
            'kpi_annual_focuses',
            'kpi_strategy_links',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบตัวชี้วัด Smart KPI และแผนยุทธศาสตร์โรงพยาบาล ช่วยสรุปผลตัวชี้วัดยุทธศาสตร์ S1–S4 ตัวชี้วัดเข็มมุ่งประจำปี ตัวที่ไม่ผ่านเกณฑ์ ตัวที่ค้างส่ง และอธิบายนิยามตัวชี้วัด';
    }

    protected function uiSubtitle(): string
    {
        return 'แผนยุทธศาสตร์ • KPI องค์กร • ทีมนำ • หน่วยงาน';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบ Smart KPI ช่วยสรุปผลตัวชี้วัดยุทธศาสตร์ (S1–S4) เข็มมุ่งประจำปี ตัวที่ไม่ผ่านเกณฑ์ และอธิบายนิยามตัวชี้วัดครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามผลตัวชี้วัดยุทธศาสตร์ เข็มมุ่ง นิยาม หรือตัวที่ไม่ผ่านเกณฑ์...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            ['icon' => '🎯', 'label' => 'สรุปตัวชี้วัดยุทธศาสตร์แยกตาม S1–S4', 'prompt' => 'สรุปจำนวนตัวชี้วัดยุทธศาสตร์แยกตามยุทธศาสตร์ S1–S4 และน้ำหนัก', 'mode' => 'smart'],
            ['icon' => '⭐', 'label' => 'ตัวชี้วัดเข็มมุ่งประจำปีและผลล่าสุด', 'prompt' => 'แสดงรายการตัวชี้วัดเข็มมุ่งและผลล่าสุดที่บันทึกแล้ว', 'mode' => 'smart'],
            ['icon' => '📊', 'label' => 'ผลตัวชี้วัดที่บันทึกล่าสุด', 'prompt' => 'แสดงผลตัวชี้วัดที่ยืนยันล่าสุด 20 รายการ', 'mode' => 'smart'],
            ['icon' => '📖', 'label' => 'นิยามตัวชี้วัดการเกิดแผลกดทับ', 'prompt' => 'นิยาม ตัวตั้ง ตัวหาร และแหล่งข้อมูลของตัวชี้วัดแผลกดทับ', 'mode' => 'smart'],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'smart kpi' => 5,
            'ผลตัวชี้วัด' => 5,
            'นิยามตัวชี้วัด' => 5,
            'ตัวชี้วัดยุทธศาสตร์' => 5,
            'เข็มมุ่ง' => 4,
            'kpi ทีม' => 5,
            'kpi หน่วยงาน' => 5,
            'ตัวชี้วัดไม่ผ่าน' => 5,
            'ส่งตัวชี้วัด' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return ['ตัวชี้วัด', 'kpi', 'ยุทธศาสตร์', 'กลยุทธ์', 'เข็มมุ่ง', 'ผ่านเกณฑ์', 'เป้าหมาย', 'ค้างส่ง', 'นิยาม', 'จำนวน', 'แยกตาม', 'ล่าสุด'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปผลตัวชี้วัดยุทธศาสตร์ (S1–S4) เข็มมุ่งประจำปี และตัวชี้วัดองค์กร ทีมนำ หน่วยงาน\n"
            . "- ค้นหาตัวชี้วัดที่ไม่ผ่านเกณฑ์ ตัวที่ค้างส่ง พร้อมสาเหตุและแนวทางแก้ไข\n"
            . "- อธิบายนิยาม ตัวตั้ง ตัวหาร สูตร รอบการส่ง และแหล่งข้อมูลของตัวชี้วัด";
    }

    public function schemaContext(string $question = ''): string
    {
        return trim(app(SmartdataContextService::class)->getSchemaForDomain('kpi', $question));
    }

    /**
     * บริบทสดจากฐานข้อมูล Smart KPI เพื่อให้ดองกี้รู้จักทีมนำ (PCT/IC/RM/ENV), ยุทธศาสตร์ (S1–S4),
     * หมวดตัวชี้วัด และภาพรวมปีงบปัจจุบันจริง — กันสับสนทีมนำกับหมวด และกันนับ KPI องค์กรผิด
     */
    public function liveContext(string $question): ?array
    {
        try {
            if (!Schema::hasTable('kpi_items') || !Schema::hasTable('kpi_teams')) {
                return null;
            }
            $year = KpiService::currentYear();
            $lines = ["-- ข้อมูลอ้างอิงสดของ Smart KPI ปีงบประมาณ {$year}:"];

            $orgTotal = DB::table('kpi_items')->whereNull('deleted_at')->where('active', 'Y')->where('budget_year', $year)->where('show_org', 1)->count();
            $orgDirect = DB::table('kpi_items')->whereNull('deleted_at')->where('active', 'Y')->where('budget_year', $year)->where('owner_type', 'org')->count();
            $lines[] = "- KPI องค์กรทั้งหมด (show_org = 1): {$orgTotal} ตัว (เจ้าขององค์กรโดยตรง {$orgDirect} ตัว, ยกมาจากทีมนำ/หน่วยงาน " . max(0, $orgTotal - $orgDirect) . " ตัว)";

            $teamCounts = DB::table('kpi_teams as tm')
                ->leftJoin('kpi_items as i', fn ($j) => $j->on('i.owner_code', '=', 'tm.code')
                    ->where('i.owner_type', '=', 'team')
                    ->where('i.budget_year', '=', $year)
                    ->where('i.active', '=', 'Y')
                    ->whereNull('i.deleted_at'))
                ->whereNull('tm.deleted_at')
                ->groupBy('tm.code', 'tm.name', 'tm.full_name')
                ->orderBy('tm.sort_order')
                ->get(['tm.code', 'tm.name', 'tm.full_name', DB::raw('COUNT(i.id) as cnt')]);
            if ($teamCounts->isNotEmpty()) {
                $teamList = $teamCounts->map(fn ($t) => "{$t->code} ({$t->name}: {$t->cnt} ตัว)")->implode(', ');
                $lines[] = "- รายชื่อทีมนำ (owner_type='team', ใช้ owner_code ไม่ใช่หมวด!): {$teamList}";
            }

            if (Schema::hasTable('kpi_categories')) {
                $cats = DB::table('kpi_categories')->whereNull('deleted_at')->orderBy('sort_order')->pluck('name', 'code');
                if ($cats->isNotEmpty()) {
                    $lines[] = '- รายชื่อหมวด (kpi_categories): ' . $cats->map(fn ($n, $c) => "{$c}={$n}")->implode(', ');
                }
            }

            if (Schema::hasTable('kpi_strategic_nodes') && Schema::hasTable('kpi_strategy_links')) {
                $strats = DB::table('kpi_strategic_nodes')->where('node_type', 'strategy')->whereNull('deleted_at')->orderBy('sort_order')->get(['code', 'name', 'weight']);
                if ($strats->isNotEmpty()) {
                    $lines[] = '- ยุทธศาสตร์ในแผน: ' . $strats->map(fn ($s) => "{$s->code} ({$s->weight}%) {$s->name}")->implode(' | ');
                }
            }

            return [
                'text' => implode("\n", $lines),
                'sources' => ['Smart KPI (ปีงบ ' . $year . ')'],
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function sqlExamples(): array
    {
        $year = self::CURRENT_YEAR_SQL;
        $live = "i.deleted_at IS NULL AND i.active = 'Y'";
        $join = 'kpi_items i JOIN kpi_templates t ON t.code = i.template_code';
        $fail = "((r.target_op = '>=' AND r.value < r.target_value) OR (r.target_op = '>' AND r.value <= r.target_value) OR (r.target_op = '<=' AND r.value > r.target_value) OR (r.target_op = '<' AND r.value >= r.target_value) OR (r.target_op = '=' AND r.value <> r.target_value))";

        return [
            [
                'question' => 'ตัวชี้วัดองค์กรมีกี่ตัว (หรือ KPI องค์กรมีกี่ตัว)',
                'db' => 'mysql',
                'sql' => "SELECT COUNT(*) AS 'จำนวนตัวชี้วัดองค์กร', SUM(CASE WHEN i.owner_type = 'org' THEN 1 ELSE 0 END) AS 'องค์กรโดยตรง', SUM(CASE WHEN i.owner_type <> 'org' THEN 1 ELSE 0 END) AS 'ยกจากทีม/หน่วยงาน' FROM kpi_items i WHERE {$live} AND i.show_org = 1 AND i.budget_year = {$year}",
            ],
            [
                'question' => 'KPI ทีม PCT มีกี่ตัว (หรือ PCT ล่ะ)',
                'db' => 'mysql',
                'sql' => "SELECT COUNT(*) AS 'จำนวนตัวชี้วัดทีม PCT', SUM(CASE WHEN i.show_org = 1 THEN 1 ELSE 0 END) AS 'ขึ้นหน้า KPI องค์กร' FROM kpi_items i WHERE {$live} AND i.owner_type = 'team' AND i.owner_code = 'PCT' AND i.budget_year = {$year}",
            ],
            [
                'question' => 'สรุปจำนวนตัวชี้วัดยุทธศาสตร์แยกตามยุทธศาสตร์ S1–S4 และน้ำหนัก',
                'db' => 'mysql',
                'sql' => "SELECT s.code AS 'รหัสยุทธศาสตร์', s.name AS 'ยุทธศาสตร์', s.weight AS 'น้ำหนัก (%)', COUNT(DISTINCT i.id) AS 'จำนวน KPI' FROM kpi_strategic_nodes s JOIN kpi_strategic_nodes g ON g.parent_id = s.id AND g.deleted_at IS NULL JOIN kpi_strategic_nodes tc ON tc.parent_id = g.id AND tc.deleted_at IS NULL LEFT JOIN kpi_strategy_links l ON l.tactic_id = tc.id AND l.is_primary = 1 LEFT JOIN kpi_items i ON i.id = l.item_id AND {$live} AND i.budget_year = {$year} WHERE s.node_type = 'strategy' AND s.deleted_at IS NULL GROUP BY s.id, s.code, s.name, s.weight ORDER BY s.sort_order, s.id LIMIT 20",
            ],
            [
                'question' => 'แสดงรายการตัวชี้วัดเข็มมุ่งและผลล่าสุดที่บันทึกแล้ว',
                'db' => 'mysql',
                'sql' => "SELECT af.budget_year AS 'ปีงบ', af.title AS 'เข็มมุ่ง', l.sp_code AS 'รหัส SP', t.name AS 'ตัวชี้วัด', i.target_op AS 'เกณฑ์', i.target_value AS 'เป้า', (SELECT r.value FROM kpi_results r WHERE r.item_id = i.id ORDER BY r.period DESC LIMIT 1) AS 'ผลล่าสุด' FROM kpi_strategy_links l JOIN kpi_annual_focuses af ON af.id = l.annual_focus_id AND af.deleted_at IS NULL JOIN kpi_items i ON i.id = l.item_id AND {$live} JOIN kpi_templates t ON t.code = i.template_code ORDER BY af.budget_year DESC, af.sort_order, l.sp_code LIMIT 30",
            ],
            [
                'question' => 'สรุปจำนวนตัวชี้วัดปีงบประมาณนี้ แยกตามทีมนำ',
                'db' => 'mysql',
                'sql' => "SELECT tm.name AS 'ทีมนำ', COUNT(*) AS 'จำนวนตัวชี้วัด' FROM kpi_items i JOIN kpi_teams tm ON tm.code = i.owner_code WHERE i.owner_type = 'team' AND {$live} AND i.budget_year = {$year} GROUP BY tm.code, tm.name ORDER BY COUNT(*) DESC LIMIT 30",
            ],
            [
                'question' => 'แสดงผลตัวชี้วัดที่ยืนยันล่าสุด',
                'db' => 'mysql',
                'sql' => "SELECT t.name AS 'ตัวชี้วัด', r.period AS 'รอบเริ่ม', CASE WHEN r.no_case = 1 THEN 'ไม่มีเคส' ELSE CAST(r.value AS CHAR) END AS 'ผล', r.target_op AS 'เกณฑ์', r.target_value AS 'เป้า', r.confirmed_at AS 'วันที่ยืนยัน' FROM kpi_results r JOIN kpi_items i ON i.id = r.item_id JOIN kpi_templates t ON t.code = i.template_code WHERE {$live} ORDER BY r.confirmed_at DESC LIMIT 20",
            ],
            [
                'question' => 'ตัวชี้วัดที่ไม่ผ่านเกณฑ์ในปีงบนี้',
                'db' => 'mysql',
                'sql' => "SELECT t.name AS 'ตัวชี้วัด', r.period AS 'รอบเริ่ม', r.value AS 'ผล', r.target_op AS 'เกณฑ์', r.target_value AS 'เป้า', r.analysis AS 'สาเหตุและแนวทาง' FROM kpi_results r JOIN kpi_items i ON i.id = r.item_id JOIN kpi_templates t ON t.code = i.template_code WHERE {$live} AND i.budget_year = {$year} AND {$fail} ORDER BY r.period DESC LIMIT 50",
            ],
            [
                'question' => 'นิยาม ตัวตั้ง ตัวหาร และแหล่งข้อมูลของตัวชี้วัดแผลกดทับ',
                'db' => 'mysql',
                'sql' => "SELECT name AS 'ตัวชี้วัด', definition AS 'นิยาม', numerator AS 'ตัวตั้ง', denominator AS 'ตัวหาร', multiplier AS 'ตัวคูณ', source_name AS 'แหล่งข้อมูล' FROM kpi_templates WHERE deleted_at IS NULL AND name LIKE '%แผลกดทับ%' LIMIT 10",
            ],
            [
                'question' => 'ตัวชี้วัดปีงบนี้ที่ยังไม่เคยส่งผลเลย',
                'db' => 'mysql',
                'sql' => "SELECT t.name AS 'ตัวชี้วัด', t.frequency AS 'รอบ (เดือน)' FROM {$join} WHERE {$live} AND i.budget_year = {$year} AND NOT EXISTS (SELECT 1 FROM kpi_results r WHERE r.item_id = i.id) ORDER BY t.frequency, t.code LIMIT 100",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'ตัวชี้วัดที่ไม่ผ่านเกณฑ์ในปีงบนี้',
            'ตัวชี้วัดปีงบนี้ที่ยังไม่เคยส่งผลเลย',
        ];
    }
}
