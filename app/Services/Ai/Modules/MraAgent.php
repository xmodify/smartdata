<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\HosxpContextService;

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
        return [
            'ovst', 'vn_stat', 'opdscreen', 'ovstdiag', 'kskdepartment',
            'ipt', 'an_stat', 'iptdiag', 'ipt_doctor_diag', 'iptoprt', 'ward',
            'patient', 'doctor', 'icd101', 'icd9cm1', 'pttype', 'dchtype', 'dchstts',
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
                'icon' => '📑',
                'label' => 'ยอดชาร์ต IPD รอแพทย์สรุป และรอ Audit เดือนนี้',
                'prompt' => 'สรุปจำนวนชาร์ตผู้ป่วยใน (IPD) ที่จำหน่ายเดือนนี้ แยกเป็นรอแพทย์สรุป และสรุปแล้วรอ Audit',
                'mode' => 'smart',
            ],
            [
                'icon' => '🏥',
                'label' => 'ยอดชาร์ต IPD รอ Audit แยกตามหอผู้ป่วย',
                'prompt' => 'จำนวนชาร์ตผู้ป่วยในที่สรุปแล้วแต่ยังรอ Audit เดือนนี้ แยกตามหอผู้ป่วย',
                'mode' => 'smart',
            ],
            [
                'icon' => '✅',
                'label' => 'เกณฑ์ประเมินความสมบูรณ์เวชระเบียน OPD (สปสช.)',
                'prompt' => 'สรุปเกณฑ์ประเมินคุณภาพความสมบูรณ์เวชระเบียนผู้ป่วยนอก (MRA OPD) ของ สปสช. มีหัวข้ออะไรบ้าง',
                'mode' => 'general',
            ],
            [
                'icon' => '📋',
                'label' => 'เกณฑ์ประเมินเวชระเบียนผู้ป่วยใน IPD (MRA)',
                'prompt' => 'สรุปองค์ประกอบสำคัญ 12 ข้อ ในการ Audit เวชระเบียนผู้ป่วยใน (MRA IPD) ตามเกณฑ์ สปสช.',
                'mode' => 'general',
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
        return ['รอ audit', 'ชาร์ต', 'chart', 'สรุปชาร์ต', 'audit_ok', 'ipt_doctor_diag', 'จำนวน', 'ยอด', 'แยกตาม'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตรวจสอบยอดและสถานะชาร์ตผู้ป่วยใน (รอแพทย์สรุป / สรุปแล้วรอ Audit / Audit แล้ว)\n"
            . "- ให้คำแนะนำเกณฑ์ประเมินคุณภาพความสมบูรณ์เวชระเบียน OPD และ IPD ตามมาตรฐาน สปสช. และ HA\n"
            . "- สืบค้นคู่มือและแนวทางการ Audit เวชระเบียนจากคลังความรู้ RAG";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(HosxpContextService::class)->getSchemaForDomain('mra', $question);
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
