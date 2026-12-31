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
                'mra_audit_codes', 'mra_sections', 'mra_criteria', 'mra_queue',
            ],
            'hosxp' => [
                'ovst', 'vn_stat', 'opdscreen', 'opdscreen_audit', 'ovstdiag', 'kskdepartment',
                'doctor_operation', 'er_regist', 'er_regist_oper', 'er_oper_code', 'clinicmember', 'clinic', 'oapp',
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
            'ความสมบูรณ์' => 4,
            'audit ชาร์ต' => 4,
            'ชาร์ตผู้ป่วยใน' => 5,
            'ชาร์ต ipd' => 5,
            'ชาร์ต opd' => 5,
            'สรุปชาร์ต' => 5,
            'รอแพทย์สรุป' => 5,
            'สรุปแล้วรอ audit' => 5,
            'รอ audit' => 4,
            'audit' => 3,
            'discharge summary' => 4,
            'medical record audit' => 5,
            'เกณฑ์ สปสช' => 5,
            'เกณฑ์คะแนน' => 6,
            'คะแนนเต็ม' => 6,
            'คะแนนขั้นต่ำ' => 6,
            'คะแนน' => 3,
            'เกณฑ์' => 3,
            'สปสช' => 3,
            'missing' => 5,
            'ห้ามระบุ na' => 5,
            'ระบุ na' => 5,
            'หัวข้อประเมิน' => 5,
            'overall finding' => 5,
            'coding audit' => 5,
            'ส่งคืนแก้ไข' => 5,
            'ใบตรวจ' => 5,
            'ประเมินเวชระเบียน' => 4,
            'audit_ok' => 4,
            'ipt_doctor_diag' => 3,
            'general / chronic' => 5,
            'chronic case' => 4,
            'general case' => 4,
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
                'question' => 'เกณฑ์ประเมินของหัวข้อ Discharge summary: Diagnosis มีข้อไหนบ้าง',
                'db' => 'mysql',
                'sql' => "SELECT item_no AS 'ข้อ', item_label AS 'เกณฑ์', IF(allow_na = 1, 'ระบุ NA ได้', '') AS 'หมายเหตุ NA', max_score AS 'คะแนนเต็ม' FROM mra_criteria WHERE audit_type = 'ipd' AND section_code = 'DS_DX' AND active = 'Y' ORDER BY item_no LIMIT 50",
            ],
            [
                'question' => 'มาตรฐานหัวข้อประเมินเวชระเบียน IPD มีกี่หัวข้อ อะไรบ้าง และมีกี่เกณฑ์ย่อย',
                'db' => 'mysql',
                'sql' => "SELECT s.section_order AS 'ลำดับ', s.section_name AS 'หัวข้อ', IF(s.is_required_all = 1, 'ต้องมีทุกราย', 'เฉพาะบางราย') AS 'การบังคับ', COUNT(c.id) AS 'จำนวนเกณฑ์ย่อย' FROM mra_sections s LEFT JOIN mra_criteria c ON c.audit_type = s.audit_type AND c.section_code = s.section_code AND c.active = 'Y' WHERE s.audit_type = 'ipd' AND s.active = 'Y' GROUP BY s.id, s.section_order, s.section_name, s.is_required_all ORDER BY s.section_order LIMIT 30",
            ],
            [
                'question' => 'มาตรฐานหัวข้อประเมินเวชระเบียน OPD มีกี่หัวข้อ อะไรบ้าง และมีกี่เกณฑ์ย่อย',
                'db' => 'mysql',
                'sql' => "SELECT s.section_order AS 'ลำดับ', s.section_name AS 'หัวข้อ', IF(s.is_required_all = 1, 'ต้องมีทุกราย', 'เมื่อมีบริการ') AS 'การบังคับ', s.max_bonus AS 'เพิ่มคะแนนได้', COUNT(c.id) AS 'จำนวนเกณฑ์ย่อย' FROM mra_sections s LEFT JOIN mra_criteria c ON c.audit_type = s.audit_type AND c.section_code = s.section_code AND c.active = 'Y' WHERE s.audit_type = 'opd' AND s.active = 'Y' GROUP BY s.id, s.section_order, s.section_name, s.is_required_all, s.max_bonus ORDER BY s.section_order LIMIT 30",
            ],
            [
                'question' => 'คะแนนความสมบูรณ์เวชระเบียนผู้ป่วยนอก (OPD) เฉลี่ยแยกตามประเภท General / Chronic ปีงบนี้',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(NULLIF(case_type, ''), 'general') AS 'ประเภทผู้ป่วยนอก', COUNT(*) AS 'จำนวนใบตรวจ', ROUND(AVG(percent_score), 2) AS 'ร้อยละความสมบูรณ์เฉลี่ย', ROUND(AVG(code_percent), 2) AS 'ร้อยละความถูกต้องรหัสเฉลี่ย' FROM mra_audits WHERE audit_type = 'opd' AND audit_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND audit_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01') GROUP BY case_type ORDER BY 1 LIMIT 10",
            ],
            [
                'question' => 'เกณฑ์ย่อยที่ถูกประเมินไม่ผ่าน (fail) บ่อยที่สุด 10 อันดับ ปีงบนี้',
                'db' => 'mysql',
                'sql' => "SELECT c.section_name AS 'หัวข้อ', c.item_no AS 'ข้อ', c.item_label AS 'เกณฑ์', COUNT(*) AS 'จำนวนที่ไม่ผ่าน' FROM mra_audit_details d JOIN mra_audits a ON a.id = d.audit_id JOIN mra_criteria c ON c.id = d.criteria_id WHERE d.result = 'fail' AND a.audit_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND a.audit_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01') GROUP BY c.id, c.section_name, c.item_no, c.item_label ORDER BY COUNT(*) DESC LIMIT 10",
            ],
            [
                'question' => 'คะแนนความสมบูรณ์เฉลี่ยแยกตามแพทย์ผู้สรุป ปีงบนี้ (เรียงจากต่ำสุด)',
                'db' => 'mysql',
                'sql' => "SELECT doctor_name AS 'แพทย์ผู้สรุป', COUNT(*) AS 'จำนวนชาร์ต', ROUND(AVG(percent_score), 2) AS 'ร้อยละความสมบูรณ์เฉลี่ย' FROM mra_audits WHERE audit_type = 'ipd' AND audit_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND audit_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01') GROUP BY doctor_code, doctor_name ORDER BY AVG(percent_score) ASC LIMIT 20",
            ],
            [
                'question' => 'คะแนนความสมบูรณ์เฉลี่ยแยกตามหอผู้ป่วย',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(NULLIF(ward_name, ''), ward) AS 'หอผู้ป่วย', COUNT(*) AS 'จำนวนชาร์ต', ROUND(AVG(percent_score), 2) AS 'ร้อยละความสมบูรณ์เฉลี่ย', SUM(filing_nonstandard) AS 'จัดเรียงไม่มาตรฐาน' FROM mra_audits GROUP BY ward, ward_name ORDER BY AVG(percent_score) ASC LIMIT 30",
            ],
            [
                'question' => 'แนวโน้มคะแนน MRA รายเดือนในปีงบนี้',
                'db' => 'mysql',
                'sql' => "SELECT DATE_FORMAT(audit_date, '%Y-%m') AS 'เดือน', COUNT(*) AS 'จำนวนใบตรวจ', ROUND(AVG(percent_score), 2) AS 'ร้อยละความสมบูรณ์เฉลี่ย' FROM mra_audits WHERE audit_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND audit_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01') GROUP BY DATE_FORMAT(audit_date, '%Y-%m') ORDER BY 1 LIMIT 12",
            ],
            [
                'question' => 'ผลตรวจความถูกต้องของรหัสโรค/หัตถการ (Coding Audit) แยกตามประเภทรหัสและผล',
                'db' => 'mysql',
                'sql' => "SELECT CASE code_type WHEN 'pdx' THEN 'โรคหลัก' WHEN 'sdx' THEN 'โรคร่วม/แทรก' ELSE 'หัตถการ' END AS 'ประเภทรหัส', CASE result WHEN 'correct' THEN 'ถูกต้อง' WHEN 'wrong' THEN 'รหัสผิด' WHEN 'under' THEN 'ให้รหัสขาด' ELSE 'ให้รหัสเกิน' END AS 'ผล', COUNT(*) AS 'จำนวน' FROM mra_audit_codes GROUP BY code_type, result ORDER BY code_type, result LIMIT 20",
            ],
            [
                'question' => 'เปรียบเทียบคะแนนความสมบูรณ์ MRA ก่อนและหลังแก้ไข (Pre vs Post Audit) แยกตามประเภท OPD/IPD',
                'db' => 'mysql',
                'sql' => "SELECT UPPER(p.audit_type) AS 'ประเภท', COUNT(*) AS 'จำนวนเคสตรวจซ้ำ', ROUND(AVG(pre.percent_score), 2) AS 'MRA เฉลี่ย (Pre)', ROUND(AVG(p.percent_score), 2) AS 'MRA เฉลี่ย (Post)', ROUND(AVG(p.percent_score - pre.percent_score), 2) AS 'คะแนนเพิ่มขึ้นเฉลี่ย', ROUND(SUM(COALESCE(p.adjrw, 0) - COALESCE(pre.adjrw, 0)), 4) AS 'ผลต่าง AdjRW รวม' FROM mra_audits p JOIN mra_audits pre ON pre.id = p.parent_audit_id WHERE p.audit_stage = 'post' GROUP BY p.audit_type ORDER BY 1 LIMIT 10",
            ],
            [
                'question' => 'เคสที่ AdjRW เปลี่ยนหลังแก้รหัส (Pre/Post Audit) 20 รายการล่าสุด',
                'db' => 'mysql',
                'sql' => "SELECT an AS 'AN', hn AS 'HN', patient_name AS 'ชื่อผู้ป่วย', pdx AS 'โรคหลัก', adjrw AS 'AdjRW เดิม', adjrw_after AS 'AdjRW หลังแก้', ROUND(adjrw_after - adjrw, 4) AS 'ผลต่าง', audit_stage AS 'ระยะ' FROM mra_audits WHERE adjrw_after IS NOT NULL AND adjrw_after <> adjrw ORDER BY audit_date DESC LIMIT 20",
            ],
            [
                'question' => 'ใบตรวจที่ยังรอแก้ไข (ส่งคืนแล้วยังไม่แก้) เรียงตามวันที่ส่งคืนเก่าสุด',
                'db' => 'mysql',
                'sql' => "SELECT an AS 'AN', hn AS 'HN', patient_name AS 'ชื่อผู้ป่วย', returned_to AS 'ส่งคืนให้', returned_at AS 'วันที่ส่งคืน', DATEDIFF(CURDATE(), returned_at) AS 'ค้างกี่วัน', returned_note AS 'หมายเหตุ' FROM mra_audits WHERE correction_status = 'returned' ORDER BY returned_at ASC LIMIT 30",
            ],
            [
                'question' => 'ผู้ตรวจแต่ละคนตรวจไปกี่ใบ และ Overall finding เป็นอย่างไร',
                'db' => 'mysql',
                'sql' => "SELECT auditor_name AS 'ผู้ตรวจ', COUNT(*) AS 'จำนวนใบตรวจ', SUM(overall_finding = 'no_issue') AS 'ไม่พบปัญหา', SUM(overall_finding = 'issue') AS 'พบปัญหา', SUM(overall_finding = 'inadequate') AS 'ไม่เพียงพอ' FROM mra_audits GROUP BY auditor_name ORDER BY COUNT(*) DESC LIMIT 20",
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
