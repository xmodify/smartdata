<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\HosxpContextService;

class HosxpAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'hosxp';
    }

    protected function defaultName(): string
    {
        return 'รายงานข้อมูลบริการ HOSxP';
    }

    protected function defaultShortName(): string
    {
        return 'HOSxP';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'hosxp.overview';
    }

    protected function defaultAccentColor(): string
    {
        return '#0268c7';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-hospital-user';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'hosxp';
    }

    public function allowedTables(): array
    {
        return [
            'patient', 'hospcode', 'ovst', 'vn_stat', 'opdscreen', 'ovstdiag', 'kskdepartment',
            'ipt', 'an_stat', 'iptadm', 'iptbedmove', 'iptdiag', 'ipt_doctor_diag', 'iptoprt',
            'doctor_operation', 'ward', 'dchstts', 'dchtype',
            'operation_list', 'operation_team', 'operation_detail', 'operation_item', 'operation_room',
            'dtmain', 'physic_list', 'health_med_service', 'ipt_pregnancy', 'person_anc_service',
            'clinic', 'clinicmember', 'clinic_member_status',
            'er_regist', 'er_emergency_type',
            'drugitems', 'opitemrece', 'opd_allergy', 'allergy_seriousness', 'allergy_result',
            'nondrugitems', 'income', 'xray_items', 'xray_head',
            'lab_head', 'lab_order', 'lab_items',
            'oapp', 'opd_qs_slot', 'referout', 'referin', 'death', 'surveil_member', 'name506',
            'pttype', 'pttype_price_group', 'pttype_items_price', 'visit_pttype', 'ipt_pttype',
            'icd101', 'icd9cm1', 'doctor', 'spclty', 'opduser',
            'provis_instype', 'provis_typedis',
            'person', 'person_chronic', 'person_vaccine', 'village', 'house',
            // ระยะเวลารอคอย, คิว, และสถานะบริการ (ovst_service_time / rx_stat / opd_dep_queue)
            'ovst_service_time', 'rx_stat', 'opd_dep_queue', 'opd_qs_room_sub_queue', 'ovstist', 'ovstost',
            'ovst_doctor_diag',
            // คัดกรอง, ประวัติ, และบันทึกตรวจเพิ่มเติม
            'opd_ill_history', 'opdscreen_advice', 'opdscreen_advice_item', 'opdscreen_bp', 'opdscreen_doctor_pe',
            'patient_history', 'patient_history_hpi', 'patient_relation_type', 'patient_visit_doctor_note',
            'assessment_head', 'development_screen_type', 'vaccine_screen_type',
            // อุบัติเหตุ, ER, และหัตถการ ER
            'er_accident_type', 'er_nursing_detail', 'er_oper_code', 'er_pt_type', 'er_regist_oper',
            'accident_alcohol_type', 'accident_belt_type', 'accident_helmet_type', 'accident_place_type', 'accident_transport_type',
            // IPD, เตียง/ห้อง, การพยาบาล, และห้องคลอด
            'bedno', 'roomno', 'ipd_do_nurse_plan', 'ipd_doctor_order', 'ipd_doctor_order_summary',
            'ipd_nurse_diagnosis', 'ipd_nurse_note', 'ipt_discharge', 'ipt_doctor_list',
            'ipt_labour', 'ipt_order_no', 'ipt_pregnancy_deliver_type',
            // ห้องผ่าตัดและวิสัญญี
            'operation_anes', 'operation_anes_oper', 'operation_anes_oper_list', 'operation_anes_physical_status',
            'operation_anes_technique', 'operation_anes_type', 'operation_emergency', 'operation_list_anes_type',
            'operation_room_procedure', 'operation_status', 'operation_type',
            // ยา, ความคลาดเคลื่อนทางยา, แพ้ยา, รังสี, กายภาพ, แผนไทย
            'drugitems_property', 'drugitems_property_list', 'drugitems_ref_code', 'drugusage', 's_drugitems', 'sp_use',
            'found_allergy_type', 'med_error', 'med_error_process_type', 'med_error_risk_type',
            'xray_report', 'physic_register',
            'health_med_operation_item', 'health_med_provider', 'health_med_service_operation',
            // รายงานกลุ่มโรคและตาราง Lookup มาตรฐาน
            'rpt_504_code', 'rpt_504_name', 'rpt_505_code', 'rpt_505_name',
            'doctor_position', 'drinking_type', 'holiday', 'marrystatus', 'nationality',
            'occupation', 'religion', 'sex', 'smoking_type', 'thaiaddress',
            // การเงิน ใบเสร็จรับเงิน และลูกหนี้
            'rcpt_print', 'rcpt_print_detail', 'rcpt_debt', 'rcpt_arrear', 'paidst',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลรายงานข้อมูลบริการ HOSxP เชี่ยวชาญด้านข้อมูลผู้ป่วยนอก (OPD), ผู้ป่วยใน (IPD), ฉุกเฉิน (ER), ICU, ห้องคลอด (LR), ห้องผ่าตัด (OR), คลินิก NCD, เภสัชกรรม, Lab, X-ray/CT Scan, Refer, 43 แฟ้ม, รหัสโรค ICD-10 และมาตรฐาน CPG';
    }

    protected function uiSubtitle(): string
    {
        return 'วิเคราะห์ข้อมูล HOSxP • OPD/IPD/ER/Lab/ยา • คู่มือ CPG';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำโมดูล HOSxP พร้อมเขียนคำสั่ง SQL วิเคราะห์สถิติผู้ป่วย OPD/IPD/ER/OR/NCD, สิทธิการรักษา, โรค 506, Refer, ยา/แล็บ, 43 แฟ้ม และตอบแนวทาง CPG ครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามสถิติผู้ป่วย OPD/IPD, อันดับโรค, สิทธิ, Lab, ยา หรือ CPG...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '📊',
                'label' => 'กราฟ 10 อันดับโรคผู้ป่วยนอกเดือนนี้',
                'prompt' => 'ขอกราฟสรุป 10 อันดับโรคผู้ป่วยนอก (OPD) ที่มารับบริการมากที่สุดเดือนนี้',
                'mode' => 'smart',
            ],
            [
                'icon' => '📌',
                'label' => 'ยอดผู้ป่วยนอก (OPD) แยกตามสิทธิ 30 วัน',
                'prompt' => 'ขอยอดผู้ป่วยนอก (OPD) ย้อนหลัง 30 วัน แยกตามสิทธิการรักษา',
                'mode' => 'smart',
            ],
            [
                'icon' => '🛏️',
                'label' => 'ผู้ป่วยใน IPD กำลัง Admit รายวอร์ด',
                'prompt' => 'จำนวนผู้ป่วยใน (IPD) กำลัง Admit แยกตามหอผู้ป่วยและอัตราครองเตียง',
                'mode' => 'smart',
            ],
            [
                'icon' => '🚑',
                'label' => 'สรุปผู้ป่วยฉุกเฉิน ER แยกตามระดับ Triage เดือนนี้',
                'prompt' => 'สรุปจำนวนผู้ป่วยฉุกเฉิน (ER) เดือนนี้ แยกตามระดับความเร่งด่วน Triage',
                'mode' => 'smart',
            ],
            [
                'icon' => '📋',
                'label' => 'แนวทางเวชปฏิบัติ CPG Stroke / STEMI',
                'prompt' => 'แนวทางการดูแลรักษาผู้ป่วย Stroke หรือ STEMI มีขั้นตอนอย่างไร',
                'mode' => 'rag',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'hosxp' => 4,
            'opd' => 3,
            'ipd' => 3,
            'ผู้ป่วยนอก' => 4,
            'ผู้ป่วยใน' => 4,
            'ผู้ป่วย' => 2,
            'คนไข้' => 2,
            'ฉุกเฉิน' => 3,
            'er' => 3,
            'icu' => 3,
            'ห้องคลอด' => 3,
            'ห้องผ่าตัด' => 3,
            'admit' => 3,
            'ครองเตียง' => 3,
            'หอผู้ป่วย' => 3,
            'วอร์ด' => 3,
            'icd10' => 3,
            'icd-10' => 3,
            'อันดับโรค' => 4,
            'โรคหลัก' => 3,
            'refer' => 3,
            'รีเฟอร์' => 3,
            'ส่งต่อ' => 2,
            'สิทธิการรักษา' => 3,
            'pttype' => 4,
            'บัตรทอง' => 3,
            'lab' => 3,
            'แล็บ' => 3,
            'ct scan' => 3,
            'xray' => 3,
            'ทันตกรรม' => 3,
            'กายภาพ' => 3,
            'แพทย์แผนไทย' => 3,
            'ncd' => 3,
            'เบาหวาน' => 2,
            'ความดัน' => 2,
            'แพ้ยา' => 3,
            '43 แฟ้ม' => 4,
            '43แฟ้ม' => 4,
            'provis' => 4,
            'cmi' => 3,
            'adjrw' => 3,
            'revisit' => 3,
            'readmit' => 3,
            'เสียชีวิต' => 2,
            'cpg' => 3,
            'vn' => 2,
            'hn' => 2,
            'an' => 2,
            'ราคายา' => 3,
            'drugitems' => 4,
            'รอสรุปชาร์ต' => 5,
            'รอสรุป chart' => 5,
            'สรุป chart' => 4,
            'dchsummary' => 5,
            'ตารางนัดหมาย' => 4,
            'นัดหมายผู้ป่วย' => 4,
            'ใบนัด' => 3,
            'oapp' => 4,
            'ovst' => 4,
            'vn_stat' => 4,
            'an_stat' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'opd', 'ipd', 'er', 'icu', 'ncd', 'hn', 'vn', 'an', 'ผู้ป่วย', 'คนไข้', 'โรค', 'icd',
            'สิทธิ', 'pttype', 'admit', 'เตียง', 'วอร์ด', 'คลินิก', 'refer', 'ยา', 'แล็บ', 'lab',
            'ชาร์ต', 'chart', 'สรุปชาร์ต', 'นัด', 'ใบนัด', 'นัดหมาย', 'oapp',
            'รอคอย', 'ระยะเวลารอ', 'ovst_service_time', 'คิว',
            'xray', 'ct scan', 'ผ่าตัด', 'คลอด', 'ทันตกรรม', 'กายภาพ', 'แผนไทย', 'เสียชีวิต',
            '43 แฟ้ม', 'provis', 'cmi', 'adjrw', 'revisit', 'readmit', 'แพ้ยา', 'ค่ารักษา',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- วิเคราะห์สถิติผู้ป่วยนอก (OPD), ผู้ป่วยใน (IPD), ฉุกเฉิน (ER), ICU, ห้องคลอด (LR), ห้องผ่าตัด (OR) และคลินิกโรคเรื้อรัง (NCD)\n"
            . "- ตรวจสอบอันดับโรค ICD-10, กลุ่มโรค 506, การส่งต่อ Refer, อัตราครองเตียง, CMI, AdjRW, Re-visit/Re-admit\n"
            . "- ค้นหาข้อมูลยา, ประวัติแพ้ยา, ผลแล็บ, X-ray/CT Scan, สิทธิการรักษา/กลุ่มราคา และโครงสร้าง 43 แฟ้ม (provis_*)\n"
            . "- ติดตามผู้ป่วยในที่จำหน่ายแล้วแต่ยังรอแพทย์สรุป Chart (`ipt_doctor_diag`) และตารางนัดหมายผู้ป่วย (`oapp`) แยกตามคลินิก/แพทย์\n"
            . "- สืบค้นแนวทางเวชปฏิบัติ CPG และคู่มือทางการแพทย์จากคลังความรู้ RAG";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(HosxpContextService::class)->getSchemaContext($question);
    }

    public function liveContext(string $question): ?array
    {
        return app(HosxpContextService::class)->getContext($question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'ขอกราฟสรุป 10 อันดับโรคผู้ป่วยนอก (OPD) ที่มารับบริการมากที่สุดเดือนนี้',
                'db' => 'hosxp',
                'sql' => "SELECT CONCAT(v.pdx, ' - ', COALESCE(NULLIF(icd.tname, ''), icd.name)) AS 'โรคหลัก', COUNT(*) AS 'จำนวนครั้ง' FROM vn_stat v LEFT JOIN icd101 icd ON icd.code = v.pdx WHERE v.vstdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) AND v.pdx IS NOT NULL AND v.pdx <> '' GROUP BY v.pdx, icd.tname, icd.name ORDER BY COUNT(*) DESC LIMIT 10",
            ],
            [
                'question' => 'ยอดผู้ป่วยนอก (OPD) ย้อนหลัง 30 วัน แยกตามสิทธิการรักษา',
                'db' => 'hosxp',
                'sql' => "SELECT COALESCE(pt.name, v.pttype) AS 'สิทธิการรักษา', COUNT(DISTINCT v.vn) AS 'จำนวนครั้ง', COUNT(DISTINCT v.hn) AS 'จำนวนคน' FROM vn_stat v LEFT JOIN pttype pt ON pt.pttype = v.pttype WHERE v.vstdate BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE() GROUP BY v.pttype, pt.name ORDER BY COUNT(DISTINCT v.vn) DESC LIMIT 20",
            ],
            [
                'question' => 'ผู้ป่วยกายภาพบำบัดวันนี้',
                'db' => 'hosxp',
                'note' => 'ถามภาพรวมต้องสรุปสถิติแยกตามกลุ่มโรคพร้อมชื่อโรค ไม่ดึงรายชื่อรายบุคคล',
                'sql' => "SELECT CONCAT(COALESCE(NULLIF(v.pdx, ''), '-'), ' - ', COALESCE(NULLIF(icd.tname, ''), icd.name, 'ไม่ระบุโรค')) AS 'กลุ่มโรคหลัก', COUNT(DISTINCT o.vn) AS 'จำนวนครั้ง' FROM ovst o INNER JOIN vn_stat v ON v.vn = o.vn LEFT JOIN icd101 icd ON icd.code = v.pdx WHERE o.vstdate = CURDATE() AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn) GROUP BY v.pdx, icd.tname, icd.name ORDER BY COUNT(DISTINCT o.vn) DESC LIMIT 20",
            ],
            [
                'question' => 'จำนวนผู้ป่วยในกำลังครองเตียงแยกตามหอผู้ป่วยในขณะนี้',
                'db' => 'hosxp',
                'sql' => "SELECT COALESCE(w.name, i.ward) AS 'หอผู้ป่วย', COUNT(DISTINCT i.an) AS 'จำนวนผู้ป่วยครองเตียง' FROM ipt i LEFT JOIN ward w ON w.ward = i.ward WHERE (i.confirm_discharge = 'N' OR i.dchdate IS NULL) GROUP BY i.ward, w.name ORDER BY COUNT(DISTINCT i.an) DESC LIMIT 20",
            ],
            [
                'question' => 'ค่า CMI และค่าเฉลี่ยวันนอน (LOS) ผู้ป่วยในที่จำหน่ายเดือนนี้ แยกตามหอผู้ป่วย',
                'db' => 'hosxp',
                'note' => 'adjrw อยู่ในตาราง ipt (ไม่ใช่ an_stat)',
                'sql' => "SELECT COALESCE(w.name, i.ward) AS 'หอผู้ป่วย', COUNT(DISTINCT i.an) AS 'จำนวนจำหน่าย', ROUND(AVG(a.los), 2) AS 'วันนอนเฉลี่ย', ROUND(SUM(i.adjrw) / NULLIF(COUNT(DISTINCT i.an), 0), 2) AS 'ค่า CMI' FROM ipt i INNER JOIN an_stat a ON a.an = i.an LEFT JOIN ward w ON w.ward = i.ward WHERE i.dchdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) GROUP BY i.ward, w.name ORDER BY COUNT(DISTINCT i.an) DESC LIMIT 20",
            ],
            [
                'question' => 'ยอดผู้ป่วยนัดหมายวันนี้ แยกตามคลินิก',
                'db' => 'hosxp',
                'sql' => "SELECT COALESCE(c.name, o.clinic, 'ไม่ระบุคลินิก') AS 'คลินิก', COUNT(*) AS 'จำนวนผู้นัดหมาย' FROM oapp o LEFT JOIN clinic c ON c.clinic = o.clinic WHERE o.nextdate = CURDATE() GROUP BY o.clinic, c.name ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'จำนวนชาร์ตผู้ป่วยในที่รอแพทย์สรุปในเดือนนี้ แยกตามหอผู้ป่วย',
                'db' => 'hosxp',
                'sql' => "SELECT COALESCE(w.name, i.ward) AS 'หอผู้ป่วย', COUNT(DISTINCT i.an) AS 'จำนวนชาร์ตรอสรุป' FROM ipt i LEFT JOIN ward w ON w.ward = i.ward WHERE i.dchdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) AND NOT EXISTS (SELECT 1 FROM ipt_doctor_diag idd WHERE idd.an = i.an AND idd.diag_text <> '') GROUP BY i.ward, w.name ORDER BY COUNT(DISTINCT i.an) DESC LIMIT 20",
            ],
            [
                'question' => 'ระยะเวลารอคอยผู้ป่วยนอก (OPD ทั่วไป) เฉลี่ยเดือนนี้ แยกตามขั้นตอน',
                'db' => 'hosxp',
                'note' => 'ใช้ ovst_service_time (service_date BETWEEN) + ovst + rx_stat; OPD-SCREEN กับ OPD-DOCTOR อาจอยู่คนละ depcode จึงต้อง GROUP BY vn',
                'sql' => "SELECT COUNT(*) AS 'จำนวนครั้ง (OPD)', ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(o.vstdate, ' ', o.vsttime), s.begin_screen))), 1) AS 'รอคัดกรอง (นาที)', ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(MINUTE, s.end_screen, s.begin_doctor))), 1) AS 'รอพบแพทย์ (นาที)', ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(MINUTE, s.begin_doctor, s.end_doctor))), 1) AS 'ตรวจแพทย์ (นาที)', ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(MINUTE, s.end_doctor, COALESCE(r.end_rx, s.end_rx, s.end_doctor)))), 1) AS 'รอ/รับยา (นาที)', ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(o.vstdate, ' ', o.vsttime), COALESCE(r.end_rx, s.end_rx, s.end_doctor)))), 1) AS 'รวมทั้งหมด (นาที)' FROM ovst o INNER JOIN (SELECT vn, MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS begin_screen, MAX(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_end_datetime END) AS end_screen, MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS begin_doctor, MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_end_datetime END) AS end_doctor, MAX(CASE WHEN ovst_service_time_type_code = 'OPD-RX-DISPENSE' THEN service_end_datetime END) AS end_rx FROM ovst_service_time WHERE service_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) AND ovst_service_time_type_code IN ('OPD-SCREEN', 'OPD-DOCTOR', 'OPD-RX-DISPENSE') GROUP BY vn) s ON s.vn = o.vn LEFT JOIN (SELECT vn, MAX(review_finish_datetime) AS end_rx FROM rx_stat WHERE review_finish_datetime BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND CONCAT(LAST_DAY(CURDATE()), ' 23:59:59') GROUP BY vn) r ON r.vn = o.vn WHERE o.vstdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) AND o.main_dep = '002' AND NOT EXISTS (SELECT 1 FROM er_regist er WHERE er.vn = o.vn) AND s.begin_screen IS NOT NULL AND s.end_screen IS NOT NULL AND s.begin_doctor IS NOT NULL AND s.end_doctor IS NOT NULL LIMIT 10",
            ],
            [
                'question' => 'ระยะเวลารอคอยผู้ป่วยนอก (OPD) เฉลี่ยเดือนนี้ แยกตามแผนก',
                'db' => 'hosxp',
                'note' => 'ใช้ depcode ของแถว OPD-DOCTOR ภายใน subquery ที่ GROUP BY vn',
                'sql' => "SELECT COALESCE(d.department, s.doc_dep) AS 'แผนก', COUNT(*) AS 'จำนวนครั้ง', ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(MINUTE, s.begin_screen, s.end_doctor))), 1) AS 'เฉลี่ยคัดกรอง-จบตรวจ (นาที)' FROM (SELECT vn, MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN depcode END) AS doc_dep, MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS begin_screen, MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_end_datetime END) AS end_doctor FROM ovst_service_time WHERE service_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) AND ovst_service_time_type_code IN ('OPD-SCREEN', 'OPD-DOCTOR') GROUP BY vn) s LEFT JOIN kskdepartment d ON d.depcode = s.doc_dep WHERE s.doc_dep IS NOT NULL AND s.begin_screen IS NOT NULL AND s.end_doctor IS NOT NULL AND s.end_doctor >= s.begin_screen AND TIMESTAMPDIFF(MINUTE, s.begin_screen, s.end_doctor) < 720 GROUP BY s.doc_dep, d.department ORDER BY COUNT(*) DESC LIMIT 10",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        $sqlLower = mb_strtolower($sql);
        if (str_contains($sqlLower, 'ipt') || str_contains($sqlLower, 'an_stat')) {
            return [
                'จำนวนผู้ป่วยในกำลังครองเตียงแยกตามหอผู้ป่วย',
                'ยอดผู้ป่วยใน Refer ส่งต่อไป รพ. อื่นเดือนนี้',
                'ค่าเฉลี่ยวันนอน (LOS) และค่า CMI เดือนนี้',
            ];
        }

        return [
            'ขอยอดผู้ป่วยนอกแยกตามสิทธิการรักษา',
            '5 อันดับโรคหลักที่มีผู้มารับบริการมากที่สุดเดือนนี้',
            'สรุปผู้ป่วยฉุกเฉิน ER แยกตามระดับความเร่งด่วน',
        ];
    }
}
