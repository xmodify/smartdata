<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;
use App\Services\Ai\Context\HosxpContextService;
use App\Services\Ai\Context\SmartdataContextService;

class IncidentAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'incident';
    }

    protected function defaultName(): string
    {
        return 'บริหารความเสี่ยงและอุบัติการณ์';
    }

    protected function defaultShortName(): string
    {
        return 'อุบัติการณ์';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'backoffice.incident.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#dc2626';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-triangle-exclamation';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'backoffice';
    }

    public function allowedTables(): array
    {
        return array_values(array_merge(...array_values($this->allowedTablesByDb())));
    }

    public function allowedTablesByDb(): array
    {
        return [
            // รายงานอุบัติการณ์ RM
            'backoffice' => [
                'risk_rep', 'risk_rep_level', 'risk_rep_program', 'risk_rep_program_sub',
                'risk_rep_program_subsub', 'risk_rep_location', 'risk_rep_typereason',
                'risk_rep_typereason_sys', 'risk_rep_department_sub', 'risk_rep_items',
                'risk_setupincidence_usereffect', 'risk_status', 'risk_recheck',
                'hrd_department_sub_sub', 'budget_year',
            ],
            // RCA เก็บใน SmartData
            'mysql' => ['root_cause_analyses'],
            // Med Error ในระบบ HOSxP
            'hosxp' => ['med_error', 'med_error_process_type', 'med_error_risk_type', 'drugitems'],
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลบริหารความเสี่ยงและอุบัติการณ์ (RM) ของโรงพยาบาล รู้ข้อมูลอุบัติการณ์ทุกมิติ (ระดับความรุนแรง A–I / 1–5, โปรแกรมความเสี่ยง, หน่วยงาน, สถานที่, สาเหตุ, สถานะและงานค้าง), Med Error จาก HOSxP ถึงระดับรายยา, การวิเคราะห์สาเหตุรากเหง้า (RCA) ที่บันทึกในระบบ และการส่งออก NRLS ตามมาตรฐาน HA';
    }

    protected function uiSubtitle(): string
    {
        return 'อุบัติการณ์ความเสี่ยง RM • ระดับ A-I • Med Error • NRLS & RCA';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบบริหารความเสี่ยง (RM) พร้อมสรุปอุบัติการณ์แยกตามระดับความรุนแรง A–I, โปรแกรมความเสี่ยง, Med Error, สถานที่เกิดเหตุ และช่วยร่างแนวทางวิเคราะห์สาเหตุ RCA ครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามสรุปอุบัติการณ์, ระดับ E-I, Med Error, NRLS หรือช่วยวิเคราะห์ RCA...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            ['icon' => '📊', 'label' => 'อุบัติการณ์ปีงบนี้ แยกตามระดับความรุนแรง', 'prompt' => 'สรุปอุบัติการณ์ปีงบประมาณนี้ แยกตามระดับความรุนแรง', 'mode' => 'smart'],
            ['icon' => '🚨', 'label' => 'อุบัติการณ์รุนแรง E-I ปีงบนี้', 'prompt' => 'อุบัติการณ์ระดับรุนแรง E ถึง I ปีงบประมาณนี้ รายการและหน่วยงาน', 'mode' => 'smart'],
            ['icon' => '🧩', 'label' => 'E-I ที่ยังไม่ทำ RCA', 'prompt' => 'อุบัติการณ์ระดับ E ถึง I ที่ยังไม่ได้ทำ RCA มีเรื่องไหนบ้าง', 'mode' => 'smart'],
            ['icon' => '💊', 'label' => 'Med Error แยกตามขั้นตอน', 'prompt' => 'Med Error ปีงบประมาณนี้ แยกตามขั้นตอน (Prescribing Dispensing ฯลฯ)', 'mode' => 'smart'],
            ['icon' => '⏳', 'label' => 'อุบัติการณ์ที่ยังไม่ปิดเรื่อง', 'prompt' => 'อุบัติการณ์ที่ยังไม่ปิดเรื่องและค้างเกิน 30 วัน', 'mode' => 'smart'],
            ['icon' => '🔍', 'label' => 'สรุป RCA ที่ทำแล้ว', 'prompt' => 'รายการ RCA ทั้งหมด หัวข้อ ระดับความรุนแรง หน่วยงาน', 'mode' => 'smart'],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'อุบัติการณ์' => 5,
            'ความเสี่ยง' => 5,
            'med error' => 5,
            'ความคลาดเคลื่อนทางยา' => 5,
            'nrls' => 5,
            'rca' => 5,
            'root cause' => 5,
            'risk_rep' => 5,
            'ระดับความรุนแรง' => 5,
            'โปรแกรมความเสี่ยง' => 5,
            'sentinel event' => 4,
            'risk' => 3,
            'root_cause_analyses' => 5,
            'วิเคราะห์สาเหตุ' => 5,
            'รากเหง้า' => 4,
            'ไม่ปิดเรื่อง' => 4,
            'ตกเตียง' => 3,
            'เหตุการณ์ไม่พึงประสงค์' => 4,
            'swiss cheese' => 3,
            'พลัดตก' => 3,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'อุบัติการณ์', 'ความเสี่ยง', 'med error', 'ระดับความรุนแรง', 'ระดับ e', 'ระดับ a',
            'โปรแกรมความเสี่ยง', 'สถานที่เกิดเหตุ', 'risk', 'nrls', 'จำนวน', 'สรุป', 'กราฟ',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- อุบัติการณ์ RM (`risk_rep`): ระดับ A–I/1–5, โปรแกรมความเสี่ยง, หน่วยงาน, สถานที่เกิดเหตุ, กลุ่มสาเหตุ, สถานะและงานค้าง, แนวโน้มรายเดือน/รายปีงบ\n"
            . "- Med Error ในระบบ HOSxP (`med_error`): แยก OPD/IPD, ขั้นตอน, Category A–I และรายการยา\n"
            . "- RCA ที่บันทึกในระบบ (`root_cause_analyses`): หัวข้อ จุดวิกฤต หน่วยงาน สถานะ และรายการ E–I ที่ยังไม่ทำ RCA\n"
            . "- ให้คำแนะนำแนวทางทำ RCA, NRLS และมาตรฐาน HA";
    }

    public function schemaContext(string $question = ''): string
    {
        return trim(app(BackofficeContextService::class)->getSchemaForDomain('incident', $question))
            . "\n\n" . trim(app(SmartdataContextService::class)->getSchemaForDomain('incident', $question))
            . "\n\n" . trim(app(HosxpContextService::class)->getSchemaForDomain('incident', $question));
    }

    public function liveContext(string $question): ?array
    {
        if (preg_match('/rca/iu', $question) && preg_match('/(ยังไม่|ไม่ได้|ไม่มี|ค้าง|ขาด|ตกหล่น)/u', $question)) {
            $pending = $this->severeWithoutRca();
            if ($pending) {
                return $pending;
            }
        }

        return app(BackofficeContextService::class)->getContextForDomain('incident', $question);
    }

    /**
     * อุบัติการณ์ระดับ E-I (ปีงบนี้และปีงบที่แล้ว) ที่ยังไม่มี RCA — RCA อยู่ SmartData, risk_rep อยู่ Backoffice
     * JOIN ข้ามฐานไม่ได้ จึงคำนวณเตรียมไว้เป็น SELECT ค่าคงที่
     */
    private function severeWithoutRca(): ?array
    {
        try {
            $now = now();
            $fyStartYear = $now->month >= 10 ? $now->year : $now->year - 1;
            $from = ($fyStartYear - 1) . '-10-01';
            $done = \Illuminate\Support\Facades\DB::table('root_cause_analyses')->pluck('incident_id')->map(fn ($v) => (string) $v)->all();

            $rows = \Illuminate\Support\Facades\DB::connection('backoffice')->select(
                "SELECT r.RISKREP_ID, r.RISKREP_NO, r.RISKREP_DATESAVE, l.RISK_REP_LEVEL_NAME lv, p.RISK_REPPROGRAM_NAME pg, ds.HR_DEPARTMENT_SUB_SUB_NAME dp
                 FROM risk_rep r
                 JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED)
                 LEFT JOIN risk_rep_program p ON p.RISK_REPPROGRAM_ID = CAST(r.RISK_REPPROGRAM_ID AS UNSIGNED)
                 LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED)
                 WHERE r.RISKREP_STATUS <> 'CANCEL' AND l.RISK_REP_LEVEL_NAME IN ('E','F','G','H','I')
                   AND r.RISKREP_DATESAVE BETWEEN ? AND CURDATE()
                 ORDER BY r.RISKREP_DATESAVE DESC",
                [$from]
            );
            $missing = array_values(array_filter($rows, fn ($r) => !in_array((string) $r->RISKREP_ID, $done, true)));
            $esc = fn ($v) => str_replace(["'", '\\'], '', (string) ($v ?? 'ไม่ระบุ'));

            $selects = [];
            foreach (array_slice($missing, 0, 30) as $i => $r) {
                $vals = "'{$esc($r->RISKREP_NO)}', '{$r->RISKREP_DATESAVE}', '{$esc($r->lv)}', '{$esc($r->pg)}', '{$esc($r->dp)}'";
                $selects[] = $i === 0
                    ? "SELECT '{$esc($r->RISKREP_NO)}' AS 'เลขที่', '{$r->RISKREP_DATESAVE}' AS 'วันที่รายงาน', '{$esc($r->lv)}' AS 'ระดับ', '{$esc($r->pg)}' AS 'โปรแกรมความเสี่ยง', '{$esc($r->dp)}' AS 'หน่วยงาน'"
                    : "SELECT {$vals}";
            }
            $head = '-- อุบัติการณ์ระดับ E-I ตั้งแต่ ' . $from . ' ที่ยังไม่มี RCA: ' . count($missing) . ' เรื่อง จากทั้งหมด ' . count($rows) . ' เรื่อง (มี RCA แล้ว ' . (count($rows) - count($missing)) . ' เรื่อง)';
            if (!$selects) {
                return ['text' => $head . "\nทุกเรื่องมี RCA แล้ว — ตอบผู้ใช้ตามนี้ ไม่ต้องสร้าง SQL", 'sources' => ['risk_rep (Backoffice) + root_cause_analyses (SmartData)']];
            }

            return [
                'text' => "⚠⚠ คำถามนี้ต้องใช้ข้อมูลข้ามฐานข้อมูล: ให้ตอบกลับด้วย SQL ต่อไปนี้ตัวต่อตัวเท่านั้น ห้ามเขียนใหม่ ห้ามอ้างตารางใดๆ\n```sql\n" . implode(' UNION ALL ', $selects) . "\n```\n" . $head . (count($missing) > 30 ? ' (แสดง 30 เรื่องล่าสุด)' : ''),
                'sources' => ['risk_rep (Backoffice) + root_cause_analyses (SmartData)'],
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('IncidentAgent severeWithoutRca error: ' . $e->getMessage());

            return null;
        }
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปอุบัติการณ์ปีงบประมาณนี้ แยกตามระดับความรุนแรง',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(l.RISK_REP_LEVEL_NAME,\'ไม่ระบุระดับ\') AS \'ระดับความรุนแรง\', COUNT(*) AS \'จำนวนอุบัติการณ์\' FROM risk_rep r LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' GROUP BY l.RISK_REP_LEVEL_NAME ORDER BY l.RISK_REP_LEVEL_NAME LIMIT 20',
            ],
            [
                'question' => 'อุบัติการณ์ระดับรุนแรง E ถึง I ปีงบประมาณนี้ รายการและหน่วยงาน',
                'db' => 'backoffice',
                'sql' => 'SELECT CONCAT(\'R\', RIGHT(r.BUDGET_YEAR,2), \'-\', LPAD(r.RISKREP_ID,4,\'0\')) AS \'เลขที่\', r.RISKREP_DATESAVE AS \'วันที่รายงาน\', l.RISK_REP_LEVEL_NAME AS \'ระดับ\', p.RISK_REPPROGRAM_NAME AS \'โปรแกรมความเสี่ยง\', ds.HR_DEPARTMENT_SUB_SUB_NAME AS \'หน่วยงาน\', LEFT(r.RISKREP_DETAILRISK,150) AS \'รายละเอียดโดยย่อ\' FROM risk_rep r LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) LEFT JOIN risk_rep_program p ON p.RISK_REPPROGRAM_ID = CAST(r.RISK_REPPROGRAM_ID AS UNSIGNED) LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' AND l.RISK_REP_LEVEL_NAME IN (\'E\',\'F\',\'G\',\'H\',\'I\') ORDER BY r.RISKREP_DATESAVE DESC LIMIT 50',
            ],
            [
                'question' => 'อุบัติการณ์ปีงบประมาณนี้ แยกตามโปรแกรมความเสี่ยง',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(p.RISK_REPPROGRAM_NAME,\'ไม่ระบุโปรแกรม\') AS \'โปรแกรมความเสี่ยง\', COUNT(*) AS \'จำนวนอุบัติการณ์\', SUM(l.RISK_REP_LEVEL_NAME IN (\'E\',\'F\',\'G\',\'H\',\'I\')) AS \'ระดับ E-I\' FROM risk_rep r LEFT JOIN risk_rep_program p ON p.RISK_REPPROGRAM_ID = CAST(r.RISK_REPPROGRAM_ID AS UNSIGNED) LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' GROUP BY p.RISK_REPPROGRAM_ID, p.RISK_REPPROGRAM_NAME ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => '10 อันดับหน่วยงานที่รายงานอุบัติการณ์มากที่สุดปีงบประมาณนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(ds.HR_DEPARTMENT_SUB_SUB_NAME,\'ไม่ระบุหน่วยงาน\') AS \'หน่วยงาน\', COUNT(*) AS \'จำนวนอุบัติการณ์\' FROM risk_rep r LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' GROUP BY ds.HR_DEPARTMENT_SUB_SUB_NAME ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'อุบัติการณ์ความคลาดเคลื่อนทางยา (Med Error) ปีงบประมาณนี้ แยกตามขั้นตอน',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(ps.RISK_REPPROGRAMSUB_NAME,\'ไม่ระบุขั้นตอน\') AS \'ขั้นตอนที่เกิดความคลาดเคลื่อน\', COUNT(*) AS \'จำนวน\', SUM(l.RISK_REP_LEVEL_NAME IN (\'E\',\'F\',\'G\',\'H\',\'I\')) AS \'ระดับ E-I\' FROM risk_rep r LEFT JOIN risk_rep_program_sub ps ON ps.RISK_REPPROGRAMSUB_ID = CAST(r.RISK_REPPROGRAMSUB_ID AS UNSIGNED) LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' AND r.RISK_REPPROGRAM_ID = \'2\' GROUP BY ps.RISK_REPPROGRAMSUB_ID, ps.RISK_REPPROGRAMSUB_NAME ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'อุบัติการณ์ปีงบประมาณนี้ แยกตามสถานที่เกิดเหตุ',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(loc.RISK_LOCATION_NAME,\'ไม่ระบุสถานที่\') AS \'สถานที่เกิดเหตุ\', COUNT(*) AS \'จำนวนอุบัติการณ์\' FROM risk_rep r LEFT JOIN risk_rep_location loc ON loc.RISK_LOCATION_ID = CAST(r.RISKREP_LOCAL AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' GROUP BY loc.RISK_LOCATION_ID, loc.RISK_LOCATION_NAME ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'อุบัติการณ์ปีงบประมาณนี้ แยกตามสถานะการดำเนินการ',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(s.RISK_STATUS_NAME_TH, r.RISKREP_STATUS) AS \'สถานะ\', COUNT(*) AS \'จำนวน\' FROM risk_rep r LEFT JOIN risk_status s ON s.RISK_STATUS_NAME = r.RISKREP_STATUS WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') GROUP BY r.RISKREP_STATUS, s.RISK_STATUS_NAME_TH ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'สาเหตุของอุบัติการณ์ปีงบประมาณนี้ แยกตามกลุ่มสาเหตุ',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(t.RISK_REPTYPERESON_NAME,\'ไม่ระบุสาเหตุ\') AS \'กลุ่มสาเหตุ\', COUNT(*) AS \'จำนวนอุบัติการณ์\' FROM risk_rep r LEFT JOIN risk_rep_typereason t ON t.RISK_REPTYPERESON_ID = CAST(r.RISK_REPTYPERESON_ID AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' GROUP BY t.RISK_REPTYPERESON_ID, t.RISK_REPTYPERESON_NAME ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'แนวโน้มจำนวนอุบัติการณ์รายเดือน ปีงบประมาณนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT DATE_FORMAT(r.RISKREP_DATESAVE,\'%Y-%m\') AS \'เดือน\', COUNT(*) AS \'จำนวนอุบัติการณ์\', SUM(l.RISK_REP_LEVEL_NAME IN (\'E\',\'F\',\'G\',\'H\',\'I\')) AS \'ระดับ E-I\' FROM risk_rep r LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' GROUP BY DATE_FORMAT(r.RISKREP_DATESAVE,\'%Y-%m\') ORDER BY 1 LIMIT 12',
            ],
            [
                'question' => 'เปรียบเทียบจำนวนอุบัติการณ์ย้อนหลัง 4 ปีงบประมาณ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.BUDGET_YEAR AS \'ปีงบประมาณ (พ.ศ.)\', COUNT(*) AS \'จำนวนอุบัติการณ์\', SUM(l.RISK_REP_LEVEL_NAME IN (\'E\',\'F\',\'G\',\'H\',\'I\')) AS \'ระดับ E-I\' FROM risk_rep r LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) WHERE r.RISKREP_STATUS <> \'CANCEL\' GROUP BY r.BUDGET_YEAR ORDER BY r.BUDGET_YEAR DESC LIMIT 4',
            ],
            [
                'question' => 'อุบัติการณ์ที่ยังไม่ปิดเรื่องและค้างเกิน 30 วัน',
                'db' => 'backoffice',
                'sql' => 'SELECT r.RISKREP_NO AS \'เลขที่\', r.RISKREP_DATESAVE AS \'วันที่รายงาน\', DATEDIFF(CURDATE(), r.RISKREP_DATESAVE) AS \'ค้าง (วัน)\', COALESCE(s.RISK_STATUS_NAME_TH, r.RISKREP_STATUS) AS \'สถานะ\', l.RISK_REP_LEVEL_NAME AS \'ระดับ\', ds.HR_DEPARTMENT_SUB_SUB_NAME AS \'หน่วยงาน\' FROM risk_rep r LEFT JOIN risk_status s ON s.RISK_STATUS_NAME = r.RISKREP_STATUS LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED) WHERE r.RISKREP_STATUS IN (\'REPORT\',\'CHECK\',\'CONFIRM\') AND r.RISKREP_DATESAVE >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND r.RISKREP_DATESAVE < DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY r.RISKREP_DATESAVE LIMIT 50',
            ],
            [
                'question' => 'ค้นอุบัติการณ์จากคำสำคัญ เช่น ตกเตียง ในปีงบประมาณนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT r.RISKREP_NO AS \'เลขที่\', r.RISKREP_DATESAVE AS \'วันที่รายงาน\', l.RISK_REP_LEVEL_NAME AS \'ระดับ\', ds.HR_DEPARTMENT_SUB_SUB_NAME AS \'หน่วยงาน\', LEFT(r.RISKREP_DETAILRISK,150) AS \'รายละเอียดโดยย่อ\' FROM risk_rep r LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED) WHERE r.RISKREP_DATESAVE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') AND r.RISKREP_STATUS <> \'CANCEL\' AND (r.RISKREP_DETAILRISK LIKE \'%ตกเตียง%\' OR r.RISKREP_DETAILRISK LIKE \'%พลัดตก%\') ORDER BY r.RISKREP_DATESAVE DESC LIMIT 50',
            ],
            [
                'question' => 'อุบัติการณ์ล่าสุด 20 รายการ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.RISKREP_NO AS \'เลขที่\', r.RISKREP_DATESAVE AS \'วันที่รายงาน\', l.RISK_REP_LEVEL_NAME AS \'ระดับ\', p.RISK_REPPROGRAM_NAME AS \'โปรแกรมความเสี่ยง\', ds.HR_DEPARTMENT_SUB_SUB_NAME AS \'หน่วยงาน\', LEFT(r.RISKREP_DETAILRISK,120) AS \'รายละเอียดโดยย่อ\' FROM risk_rep r LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) LEFT JOIN risk_rep_program p ON p.RISK_REPPROGRAM_ID = CAST(r.RISK_REPPROGRAM_ID AS UNSIGNED) LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED) WHERE r.RISKREP_STATUS <> \'CANCEL\' AND r.RISKREP_DATESAVE <= CURDATE() ORDER BY r.RISKREP_DATESAVE DESC, r.RISKREP_ID DESC LIMIT 20',
            ],
            [
                'question' => 'สรุปการวิเคราะห์สาเหตุรากเหง้า (RCA) แยกตามสถานะ',
                'db' => 'mysql',
                'sql' => 'SELECT CASE rca_status WHEN \'completed\' THEN \'เสร็จสมบูรณ์\' WHEN \'pending\' THEN \'อยู่ระหว่างดำเนินการ\' ELSE COALESCE(rca_status,\'ไม่ระบุ\') END AS \'สถานะ RCA\', COUNT(*) AS \'จำนวน\' FROM root_cause_analyses GROUP BY rca_status ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'รายการ RCA ทั้งหมด หัวข้อ ระดับความรุนแรง หน่วยงาน',
                'db' => 'mysql',
                'sql' => 'SELECT rca_subject AS \'หัวข้อ RCA\', rca_type AS \'ประเภท RCA\', severity AS \'ระดับความรุนแรง\', department AS \'หน่วยงาน\', incident_date AS \'วันที่เกิดเหตุ\', main_risk_topic AS \'หัวข้อความเสี่ยงหลัก\', CASE rca_status WHEN \'completed\' THEN \'เสร็จสมบูรณ์\' ELSE \'อยู่ระหว่างดำเนินการ\' END AS \'สถานะ\' FROM root_cause_analyses ORDER BY incident_date DESC LIMIT 50',
            ],
            [
                'question' => 'จุดวิกฤตที่พบและข้อเสนอแนะจาก RCA แต่ละเรื่อง',
                'db' => 'mysql',
                'sql' => 'SELECT rca_subject AS \'หัวข้อ RCA\', severity AS \'ระดับ\', LEFT(critical_point,300) AS \'จุดวิกฤตที่พบ\', LEFT(impact_details,200) AS \'ผลกระทบ\' FROM root_cause_analyses ORDER BY incident_date DESC LIMIT 20',
            ],
            [
                'question' => 'RCA แยกตามหัวข้อความเสี่ยงหลักและหน่วยงาน',
                'db' => 'mysql',
                'sql' => 'SELECT COALESCE(main_risk_topic,\'ไม่ระบุ\') AS \'หัวข้อความเสี่ยงหลัก\', COALESCE(department,\'ไม่ระบุ\') AS \'หน่วยงาน\', COUNT(*) AS \'จำนวน RCA\' FROM root_cause_analyses GROUP BY main_risk_topic, department ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'Med Error รายเดือนปีงบประมาณนี้ แยก OPD IPD',
                'db' => 'hosxp',
                'sql' => 'SELECT DATE_FORMAT(m.update_datetime,\'%Y-%m\') AS \'เดือน\', SUM(m.dep_type = \'OPD\') AS \'OPD\', SUM(m.dep_type = \'IPD\') AS \'IPD\', COUNT(*) AS \'รวม\' FROM med_error m WHERE m.update_datetime BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\'),\' 23:59:59\') GROUP BY DATE_FORMAT(m.update_datetime,\'%Y-%m\') ORDER BY 1 LIMIT 12',
            ],
            [
                'question' => 'Med Error ปีงบประมาณนี้ แยกตามขั้นตอน (Prescribing Dispensing ฯลฯ)',
                'db' => 'hosxp',
                'sql' => 'SELECT COALESCE(pt.med_error_process_type_name,\'ไม่ระบุขั้นตอน\') AS \'ขั้นตอน\', COUNT(*) AS \'จำนวน\' FROM med_error m LEFT JOIN med_error_process_type pt ON pt.med_error_process_type_id = m.med_error_process_type_id WHERE m.update_datetime BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\'),\' 23:59:59\') GROUP BY m.med_error_process_type_id, pt.med_error_process_type_name ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'Med Error ปีงบประมาณนี้ แยกตามระดับความรุนแรง Category A-I',
                'db' => 'hosxp',
                'sql' => 'SELECT COALESCE(LEFT(rt.med_error_risk_type_name, 10),\'ไม่ระบุ\') AS \'ระดับความรุนแรง\', COUNT(*) AS \'จำนวน\' FROM med_error m LEFT JOIN med_error_risk_type rt ON rt.med_error_risk_type_id = m.med_error_risk_type_id WHERE m.update_datetime BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\'),\' 23:59:59\') GROUP BY m.med_error_risk_type_id, rt.med_error_risk_type_name ORDER BY m.med_error_risk_type_id LIMIT 10',
            ],
            [
                'question' => '10 อันดับยาที่เกิด Med Error มากที่สุดปีงบประมาณนี้',
                'db' => 'hosxp',
                'sql' => 'SELECT CONCAT(d.name, \' \', COALESCE(d.strength,\'\')) AS \'ยา\', COUNT(*) AS \'จำนวนครั้ง\' FROM med_error m INNER JOIN drugitems d ON d.icode = m.icode WHERE m.update_datetime BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\'),\' 23:59:59\') GROUP BY m.icode, d.name, d.strength ORDER BY COUNT(*) DESC LIMIT 10',
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'อุบัติการณ์ระดับ E ถึง I ที่ยังไม่ได้ทำ RCA',
            'อุบัติการณ์ปีงบนี้ แยกตามหน่วยงาน',
            'Med Error แยกตามขั้นตอน',
            'อุบัติการณ์ที่ยังไม่ปิดเรื่อง',
        ];
    }
}
