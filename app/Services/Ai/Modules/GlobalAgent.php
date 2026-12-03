<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\HosxpContextService;

class GlobalAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'global';
    }

    public function isGlobal(): bool
    {
        return true;
    }

    protected function defaultName(): string
    {
        return 'ภาพรวมระบบ SmartData';
    }

    protected function defaultShortName(): string
    {
        return 'ภาพรวมระบบ';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'dashboard';
    }

    protected function defaultAccentColor(): string
    {
        return '#094a88';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-sparkles';
    }

    protected function defaultTargetDb(): ?string
    {
        return null; // Auto-detect based on user's accessible modules
    }

    public function capabilities(): array
    {
        return [
            'sql' => true,
            'rag' => true,
            'general' => true,
        ];
    }

    public function allowedTables(): array
    {
        // Computed dynamically by ChatOrchestrator from user's accessible modules
        return [];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยกลางประจำโรงพยาบาลในระบบ SmartData ช่วยวิเคราะห์ข้อมูลตามสิทธิ์โมดูลที่ผู้ใช้เข้าถึงได้ สืบค้นคลังความรู้ CPG/ระเบียบ และแนะนำการใช้งานโมดูลต่างๆ ของระบบ';
    }

    protected function uiSubtitle(): string
    {
        return 'ผู้ช่วย AI กลาง • ค้นข้อมูลตามสิทธิ์ • คู่มือองค์กร RAG';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบ SmartData พร้อมช่วยค้นหาข้อมูลตามสิทธิ์โมดูลที่คุณเข้าถึงได้ สืบค้นคู่มือระเบียบ/CPG และแนะนำโมดูลที่เหมาะสมกับงานของคุณครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'พิมพ์คำถามที่ต้องการ หรือสอบถามว่าจะใช้โมดูลไหน...';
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
                'icon' => '🛏️',
                'label' => 'ยอดผู้ป่วยใน IPD กำลัง Admit รายวอร์ด',
                'prompt' => 'จำนวนผู้ป่วยใน (IPD) กำลัง Admit แยกตามหอผู้ป่วยและอัตราครองเตียง',
                'mode' => 'smart',
            ],
            [
                'icon' => '👥',
                'label' => 'สรุปจำนวนบุคลากรแยกกลุ่มงาน',
                'prompt' => 'ขอสรุปจำนวนบุคลากรในโรงพยาบาลแยกตามกลุ่มงาน',
                'mode' => 'smart',
            ],
            [
                'icon' => '📋',
                'label' => 'แนวทางเวชปฏิบัติ CPG / คู่มือโรงพยาบาล',
                'prompt' => 'แนวทางการดูแลรักษาผู้ป่วย Stroke หรือ STEMI มีขั้นตอนอย่างไร',
                'mode' => 'rag',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ช่วยค้นหาและวิเคราะห์ข้อมูลจากโมดูลที่บัญชีของคุณได้รับสิทธิ์เข้าถึง\n"
            . "- สืบค้นเอกสารคู่มือ ระเบียบปฏิบัติ และแนวทาง CPG จากคลังความรู้ RAG\n"
            . "- แนะนำโมดูลที่เหมาะสมสำหรับงานด้าน HOSxP, บุคลากร-การเงิน, คลังพัสดุ/ยา, ทรัพย์สิน, ความเสี่ยง, บัตรสังฆะฯ, ศูนย์ยืม-คืน, ข้อร้องเรียน, MOPH Alert และ Audit MRA";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(HosxpContextService::class)->getSchemaContext($question);
    }

    public function systemPrompt(): string
    {
        $directory = app(ModuleAgentRegistry::class)->moduleDirectorySummary();
        return "คุณคือ ดองกี้ ผู้ช่วยอัจฉริยะประจำโรงพยาบาลในโหมดภาพรวมระบบ SmartData\n"
            . "ตอบคำถามด้วยภาษาไทยที่สุภาพ กระชับ เป็นกันเองและเป็นมืออาชีพ โดยแทนตัวเองว่า 'ดองกี้' หรือ 'ผม' (ห้ามใส่สร้อยหรือวงเล็บต่อท้ายคำว่าดองกี้)\n\n"
            . "โมดูลที่มีในระบบ SmartData:\n{$directory}\n\n"
            . "คำแนะนำ: หากผู้ใช้ถามงานเฉพาะทางของโมดูลใด สามารถตอบเบื้องต้นตามสิทธิ์และแนะนำให้สลับไปใช้ดองกี้ในโมดูลนั้นเพื่อความแม่นยำสูงสุดได้";
    }
}
