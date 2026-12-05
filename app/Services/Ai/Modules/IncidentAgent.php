<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;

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
        return [
            'risk_rep', 'risk_rep_level', 'risk_rep_program', 'risk_rep_program_sub',
            'risk_rep_program_subsub', 'risk_rep_department_sub', 'risk_rep_location',
            'risk_rep_typereason', 'risk_rep_typereason_sys', 'risk_status', 'hrd_department_sub',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลบริหารความเสี่ยงและอุบัติการณ์ (RM) ของโรงพยาบาล เชี่ยวชาญระดับความรุนแรง A–I / 1–5, Med Error, การส่งออก NRLS และการวิเคราะห์สาเหตุรากเหง้า (RCA) ตามมาตรฐาน HA';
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
            [
                'icon' => '⚠️',
                'label' => 'กราฟอุบัติการณ์แยกตามระดับความรุนแรง (A–I) ปีงบนี้',
                'prompt' => 'ขอกราฟสรุปจำนวนอุบัติการณ์ความเสี่ยงในปีงบประมาณนี้ แยกตามระดับความรุนแรง (A-I)',
                'mode' => 'smart',
            ],
            [
                'icon' => '🚨',
                'label' => 'อุบัติการณ์ระดับรุนแรง (E ถึง I) เดือนนี้',
                'prompt' => 'สรุปอุบัติการณ์ความเสี่ยงระดับรุนแรง (ระดับ E, F, G, H, I) ในเดือนนี้ แยกตามโปรแกรมความเสี่ยงและระดับความรุนแรง',
                'mode' => 'smart',
            ],
            [
                'icon' => '💊',
                'label' => 'สรุปรายงาน Med Error แยกตามหน่วยงานปีงบนี้',
                'prompt' => 'สรุปจำนวนอุบัติการณ์โปรแกรมความคลาดเคลื่อนทางยา (Med Error) ในปีงบประมาณนี้ แยกตามหน่วยงานที่รายงาน',
                'mode' => 'smart',
            ],
            [
                'icon' => '🔍',
                'label' => 'แนวทางทำ RCA (Root Cause Analysis) ตามมาตรฐาน HA',
                'prompt' => 'ช่วยอธิบายขั้นตอนการวิเคราะห์สาเหตุรากเหง้า (RCA) สำหรับอุบัติการณ์ระดับ E ขึ้นไป พร้อมโครงสร้างการเขียนรายงาน RCA',
                'mode' => 'general',
            ],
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
        return "- วิเคราะห์และสรุปรายงานอุบัติการณ์ความเสี่ยง (`risk_rep`) แยกตามระดับความรุนแรง A–I / 1–5\n"
            . "- สรุปสถิติตามโปรแกรมความเสี่ยงหลัก (คลินิก, Med Error, IC, สิ่งแวดล้อม, เครื่องมือ), หน่วยงาน และสถานที่เกิดเหตุ\n"
            . "- ช่วยให้คำปรึกษาและร่างกรอบการวิเคราะห์สาเหตุรากเหง้า (RCA) และแนวทางการส่งออกข้อมูล NRLS";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(BackofficeContextService::class)->getSchemaForDomain('incident', $question);
    }

    public function liveContext(string $question): ?array
    {
        return app(BackofficeContextService::class)->getContextForDomain('incident', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปอุบัติการณ์ความเสี่ยงปีนี้ แยกตามระดับความรุนแรง',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(CONCAT('ระดับ ', lvl.RISK_REP_LEVEL_NAME, ' : ', lvl.RISK_REP_LEVEL_DETAIL), 'ไม่ระบุระดับ') AS 'ระดับความรุนแรง', COUNT(*) AS 'จำนวนครั้ง' FROM risk_rep r LEFT JOIN risk_rep_level lvl ON lvl.RISK_REP_LEVEL_ID = r.RISKREP_LEVEL WHERE r.RISKREP_STARTDATE BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01') AND DATE_FORMAT(CURDATE(), '%Y-12-31') GROUP BY lvl.RISK_REP_LEVEL_ID, lvl.RISK_REP_LEVEL_NAME, lvl.RISK_REP_LEVEL_DETAIL ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปอุบัติการณ์ความเสี่ยงแยกตามโปรแกรมความเสี่ยงหลัก 10 อันดับในเดือนนี้',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(p.RISK_REPPROGRAM_NAME, 'ไม่ระบุโปรแกรม') AS 'โปรแกรมความเสี่ยง', COUNT(*) AS 'จำนวนครั้ง' FROM risk_rep r LEFT JOIN risk_rep_program p ON p.RISK_REPPROGRAM_ID = r.RISK_REPPROGRAM_ID WHERE r.RISKREP_STARTDATE BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) GROUP BY p.RISK_REPPROGRAM_ID, p.RISK_REPPROGRAM_NAME ORDER BY COUNT(*) DESC LIMIT 10",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'ขอดูอุบัติการณ์ความเสี่ยงระดับรุนแรง (ระดับ E ถึง I)',
            'สรุปอุบัติการณ์แยกตามโปรแกรมความเสี่ยงหลัก 5 ด้าน',
            'สรุปความเสี่ยงแยกตามสถานที่เกิดเหตุ',
        ];
    }
}
