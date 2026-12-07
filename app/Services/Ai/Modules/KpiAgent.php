<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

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
        return ['kpi_items', 'kpi_templates', 'kpi_results', 'kpi_teams', 'kpi_units', 'kpi_categories'];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบตัวชี้วัด Smart KPI ของโรงพยาบาล ช่วยสรุปผลตัวชี้วัด ตัวที่ไม่ผ่านเกณฑ์ ตัวที่ค้างส่ง และอธิบายนิยามตัวชี้วัด';
    }

    protected function uiSubtitle(): string
    {
        return 'ตัวชี้วัดองค์กร • ทีมนำ • หน่วยงาน';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบตัวชี้วัด ช่วยค้นผล KPI ที่บันทึกแล้ว ตัวที่ไม่ผ่านเกณฑ์ และอธิบายนิยามตัวชี้วัดครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามผลตัวชี้วัด นิยาม หรือตัวที่ไม่ผ่านเกณฑ์...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            ['icon' => '📋', 'label' => 'ตัวชี้วัดปีงบนี้ของแต่ละทีมมีกี่ตัว', 'prompt' => 'สรุปจำนวนตัวชี้วัดปีงบประมาณนี้ แยกตามทีมนำ', 'mode' => 'smart'],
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
            'kpi ทีม' => 5,
            'kpi หน่วยงาน' => 5,
            'ตัวชี้วัดไม่ผ่าน' => 5,
            'ส่งตัวชี้วัด' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return ['ตัวชี้วัด', 'kpi', 'ผ่านเกณฑ์', 'เป้าหมาย', 'ค้างส่ง', 'นิยาม', 'จำนวน', 'แยกตาม', 'ล่าสุด'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปผลตัวชี้วัดที่ยืนยันแล้ว (องค์กร ทีมนำ หน่วยงาน) และตัวที่ไม่ผ่านเกณฑ์\n"
            . "- อธิบายนิยาม ตัวตั้ง ตัวหาร สูตร รอบการส่ง และแหล่งข้อมูลของตัวชี้วัด";
    }

    public function schemaContext(string $question = ''): string
    {
        return trim(app(SmartdataContextService::class)->getSchemaForDomain('kpi', $question));
    }

    public function sqlExamples(): array
    {
        $year = self::CURRENT_YEAR_SQL;
        $live = "i.deleted_at IS NULL AND i.active = 'Y'";
        $join = 'kpi_items i JOIN kpi_templates t ON t.code = i.template_code';
        $fail = "((r.target_op = '>=' AND r.value < r.target_value) OR (r.target_op = '>' AND r.value <= r.target_value) OR (r.target_op = '<=' AND r.value > r.target_value) OR (r.target_op = '<' AND r.value >= r.target_value) OR (r.target_op = '=' AND r.value <> r.target_value))";

        return [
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
