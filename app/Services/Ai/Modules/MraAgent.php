<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\HosxpContextService;
use App\Services\Ai\Context\SmartdataContextService;

class MraAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'mra';
    }

    protected function defaultName(): string
    {
        return 'ระบบ Audit เวชระเบียน (MRA)';
    }

    protected function defaultShortName(): string
    {
        return 'Audit MRA';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'mra.opd';
    }

    protected function defaultAccentColor(): string
    {
        return '#e11d48';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-folder-open';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'hosxp';
    }

    public function allowedTables(): array
    {
        return array_values(array_merge(...array_values($this->allowedTablesByDb())));
    }

    public function allowedTablesByDb(): array
    {
        return [
            'mysql' => [
                'mra_audits', 'mra_audit_sections', 'mra_audit_details',
                'mra_audit_codes', 'mra_sections', 'mra_criteria',
            ],
            'hosxp' => [
                'ovst', 'vn_stat', 'opdscreen', 'ovstdiag', 'kskdepartment',
                'ipt', 'an_stat', 'iptdiag', 'ipt_doctor_diag', 'iptoprt', 'ward',
                'patient', 'doctor', 'icd101', 'icd9cm1', 'pttype', 'dchtype', 'dchstts',
            ],
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบตรวจสอบคุณภาพความสมบูรณ์เวชระเบียน (Medical Record Audit - MRA) เชี่ยวชาญเกณฑ์ประเมินความสมบูรณ์เวชระเบียน OPD/IPD ของ สปสช., การลงรหัสโรค ICD-10/ICD-9-CM, การสรุป Discharge Summary และมาตรฐาน HA';
    }

    protected function uiSubtitle(): string
    {
        return 'Audit เวชระเบียน OPD/IPD • เกณฑ์ สปสช. • คุณภาพชาร์ต';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบ Audit เวชระเบียน (MRA) พร้อมช่วยตรวจสอบสถานะชาร์ตรอสรุป/รอ Audit, แนะนำเกณฑ์ประเมินความสมบูรณ์เวชระเบียน OPD/IPD สปสช. และตรวจความครบถ้วนการวินิจฉัยครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามเกณฑ์ Audit MRA OPD/IPD, ชาร์ตรอ Audit, หรือการให้รหัส ICD-10...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '📊',
                'label' => 'คะแนนเฉลี่ยความสมบูรณ์เวชระเบียน MRA แยก OPD/IPD',
                'prompt' => 'สรุปจำนวนใบตรวจและร้อยละความสมบูรณ์เฉลี่ย (MRA) ในปีงบประมาณนี้ แยกตามประเภท OPD และ IPD',
                'mode' => 'smart',
            ],
            [
                'icon' => '⚠️',
                'label' => 'หัวข้อ (Content) ที่โดน Missing / No บ่อยที่สุด',
                'prompt' => 'ขอกราฟ 10 อันดับหัวข้อ (Content) ที่ถูกประเมินเป็น Missing หรือ No บ่อยที่สุดในการตรวจ MRA',
                'mode' => 'smart',
            ],
            [
                'icon' => '📑',
                'label' => 'ยอดชาร์ต IPD รอแพทย์สรุป และรอ Audit เดือนนี้',
                'prompt' => 'สรุปจำนวนชาร์ตผู้ป่วยใน (IPD) ที่จำหน่ายเดือนนี้ แยกเป็นรอแพทย์สรุป และสรุปแล้วรอ Audit',
                'mode' => 'smart',
            ],
            [
                'icon' => '✅',
                'label' => 'สรุปยอดชาร์ตที่ส่งคืนแก้ไข (Returned) แยกตามกลุ่ม',
                'prompt' => 'สรุปจำนวนใบตรวจ MRA ที่อยู่ระหว่างส่งคืนแก้ไข (correction_status = returned) แยกตามกลุ่มที่ส่งคืน',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'mra' => 5,
            'audit เวชระเบียน' => 5,
            'ความสมบูรณ์เวชระเบียน' => 5,
            'คุณภาพเวชระเบียน' => 5,
            'audit ชาร์ต' => 4,
            'รอ audit' => 4,
            'discharge summary' => 4,
            'medical record audit' => 5,
            'เกณฑ์ สปสช' => 3,
            'ประเมินเวชระเบียน' => 4,
            'audit_ok' => 4,
            'ipt_doctor_diag' => 3,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'รอ audit', 'ชาร์ต', 'chart', 'สรุปชาร์ต', 'audit_ok', 'ipt_doctor_diag',
            'mra', 'คะแนน', 'ร้อยละ', 'ความสมบูรณ์', 'missing', 'ส่งคืนแก้ไข', 'coding', 'overall',
            'จำนวน', 'ยอด', 'แยกตาม', 'กราฟ',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- วิเคราะห์ผลคะแนนความสมบูรณ์เวชระเบียน OPD/IPD, หัวข้อ Missing/No, Overall finding, Coding Audit และการส่งคืนแก้ไขจากฐานข้อมูล SmartData (`mra_audits`, `mra_audit_sections`, `mra_audit_codes`)\n"
            . "- ตรวจสอบยอดและสถานะชาร์ตผู้ป่วยในใน HOSxP (รอแพทย์สรุป / สรุปแล้วรอ Audit / Audit แล้ว)\n"
            . "- ให้คำแนะนำเกณฑ์ประเมินความสมบูรณ์เวชระเบียน OPD/IPD ตามมาตรฐาน สปสช. และ HA";
    }

    public function schemaContext(string $question = ''): string
    {
        return trim(app(SmartdataContextService::class)->getSchemaForDomain('mra', $question))
            . "\n\n"
            . trim(app(HosxpContextService::class)->getSchemaForDomain('mra', $question));
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนใบตรวจและร้อยละความสมบูรณ์เฉลี่ย (MRA) แยกตามประเภท OPD และ IPD',
                'db' => 'mysql',
                'sql' => "SELECT UPPER(audit_type) AS 'ประเภท', COUNT(*) AS 'จำนวนใบตรวจ', ROUND(AVG(percent_score), 2) AS 'ร้อยละความสมบูรณ์เฉลี่ย', ROUND(AVG(code_percent), 2) AS 'ร้อยละความถูกต้องรหัสเฉลี่ย' FROM mra_audits GROUP BY audit_type ORDER BY audit_type LIMIT 20",
            ],
            [
                'question' => '10 อันดับหัวข้อ (Content) ที่ถูกประเมินเป็น Missing หรือ No บ่อยที่สุดในการตรวจ MRA',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(s.section_name, a.section_code) AS 'หัวข้อประเมิน', SUM(CASE WHEN a.status = 'missing' THEN 1 ELSE 0 END) AS 'จำนวน Missing', SUM(CASE WHEN a.status = 'no' THEN 1 ELSE 0 END) AS 'จำนวน No', COUNT(*) AS 'รวม Missing/No' FROM mra_audit_sections a LEFT JOIN mra_sections s ON s.section_code = a.section_code WHERE a.status IN ('missing', 'no') GROUP BY a.section_code, s.section_name ORDER BY COUNT(*) DESC LIMIT 10",
            ],
            [
                'question' => 'สรุปจำนวนใบตรวจ MRA ที่ส่งคืนแก้ไข (returned) แยกตามกลุ่มที่ส่งคืน',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(NULLIF(returned_to, ''), 'ไม่ระบุกลุ่ม') AS 'กลุ่มที่ส่งคืนแก้ไข', COUNT(*) AS 'จำนวนชาร์ต' FROM mra_audits WHERE correction_status = 'returned' GROUP BY returned_to ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนชาร์ตผู้ป่วยใน (IPD) ที่จำหน่ายเดือนนี้ แยกเป็นรอแพทย์สรุป และสรุปแล้วรอ Audit',
                'db' => 'hosxp',
                'sql' => "SELECT CASE WHEN NOT EXISTS (SELECT 1 FROM ipt_doctor_diag idd WHERE idd.an = i.an AND idd.diag_text <> '') THEN 'รอแพทย์สรุปชาร์ต' WHEN EXISTS (SELECT 1 FROM ipt_doctor_diag idd WHERE idd.an = i.an AND idd.diag_text <> '' AND (idd.audit_ok IS NULL OR idd.audit_ok <> 'Y')) THEN 'สรุปแล้วรอ Audit' ELSE 'Audit เรียบร้อยแล้ว' END AS 'สถานะชาร์ต', COUNT(*) AS 'จำนวนชาร์ต' FROM ipt i WHERE i.dchdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) GROUP BY 1 ORDER BY COUNT(*) DESC LIMIT 10",
            ],
        ];
    }

    public function liveContext(string $question): ?array
    {
        return app(HosxpContextService::class)->getContext($question);
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'จำนวนชาร์ตผู้ป่วยในรอสรุปแยกตามแพทย์เจ้าของไข้',
            'เปรียบเทียบยอดผู้ป่วยในที่มีค่า AdjRW สูงสุด 10 อันดับเดือนนี้',
            'เกณฑ์ตรวจความครบถ้วน Discharge Summary ของ สปสช.',
        ];
    }
}
