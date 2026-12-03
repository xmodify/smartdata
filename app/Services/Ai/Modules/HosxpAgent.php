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
            'drugitems', 'drugitems_price_group', 'opitemrece', 'opd_allergy', 'allergy_seriousness', 'allergy_result',
            'nondrugitems', 'nondrugitems_price_group', 'income', 'xray_items', 'xray_head',
            'lab_head', 'lab_order', 'lab_items',
            'oapp', 'opd_qs_slot', 'referout', 'referin', 'death', 'surveil_member', 'name506',
            'pttype', 'pttype_price_group', 'pttype_price_policy', 'pttype_items_price', 'visit_pttype', 'ipt_pttype',
            'icd101', 'icd9cm1', 'doctor', 'spclty', 'opduser',
            'provis_instype', 'provis_vaccine', 'provis_ncd_clinic', 'provis_lab_code', 'provis_fp_type',
            'provis_typedis', 'provis_title', 'provis_marriage', 'provis_occupation', 'provis_accident_code',
            'person', 'person_chronic', 'person_disability', 'person_vaccine', 'village', 'house',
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
            'xray', 'ct scan', 'ผ่าตัด', 'คลอด', 'ทันตกรรม', 'กายภาพ', 'แผนไทย', 'เสียชีวิต',
            '43 แฟ้ม', 'provis', 'cmi', 'adjrw', 'revisit', 'readmit', 'แพ้ยา', 'ค่ารักษา',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- วิเคราะห์สถิติผู้ป่วยนอก (OPD), ผู้ป่วยใน (IPD), ฉุกเฉิน (ER), ICU, ห้องคลอด (LR), ห้องผ่าตัด (OR) และคลินิกโรคเรื้อรัง (NCD)\n"
            . "- ตรวจสอบอันดับโรค ICD-10, กลุ่มโรค 506, การส่งต่อ Refer, อัตราครองเตียง, CMI, AdjRW, Re-visit/Re-admit\n"
            . "- ค้นหาข้อมูลยา, ประวัติแพ้ยา, ผลแล็บ, X-ray/CT Scan, สิทธิการรักษา/กลุ่มราคา และโครงสร้าง 43 แฟ้ม (provis_*)\n"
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
