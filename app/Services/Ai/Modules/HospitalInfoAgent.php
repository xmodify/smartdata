<?php

namespace App\Services\Ai\Modules;

/**
 * Knowledge-only Donkey Agent for Hospital-wide Information ("ข้อมูล รพ.").
 *
 * Strictly RAG + general conversation only (`allowedTables() = []`, no SQL access),
 * reading shared hospital documents (`module_code = 'global'` in `ai_knowledge_docs`).
 * Accessible to all hospital staff who have `allow_copilot = 'Y'`.
 */
class HospitalInfoAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'hospital_info';
    }

    protected function defaultName(): string
    {
        return 'ข้อมูล รพ.';
    }

    protected function defaultShortName(): string
    {
        return 'ข้อมูล รพ.';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'hub.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#0ea5e9';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-hospital';
    }

    protected function defaultTargetDb(): ?string
    {
        return null;
    }

    public function allowedTables(): array
    {
        return [];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยตอบคำถามด้านข้อมูลทั่วไปของโรงพยาบาล วิสัยทัศน์ พันธกิจ ค่านิยม โครงสร้างองค์กร นโยบาย ระเบียบและคู่มือกลางของโรงพยาบาล โดยอ้างอิงจากเอกสารคลังความรู้กลางของโรงพยาบาลเท่านั้น ไม่สืบค้นฐานข้อมูลเฉพาะโมดูล';
    }

    protected function uiSubtitle(): string
    {
        return 'วิสัยทัศน์ • พันธกิจ • นโยบาย & ระเบียบกลางของ รพ.';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI สำหรับสอบถามข้อมูลกลางของโรงพยาบาล เช่น วิสัยทัศน์ พันธกิจ ค่านิยม โครงสร้างองค์กร นโยบาย ระเบียบ และคู่มือปฏิบัติงานกลางครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามวิสัยทัศน์ พันธกิจ โครงสร้างองค์กร นโยบาย หรือระเบียบกลางของ รพ....';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '🏥',
                'label' => 'วิสัยทัศน์ พันธกิจ และค่านิยม รพ.',
                'prompt' => 'วิสัยทัศน์ พันธกิจ และค่านิยมของโรงพยาบาลคืออะไร',
                'mode' => 'rag',
            ],
            [
                'icon' => '🏛️',
                'label' => 'โครงสร้างองค์กรและยุทธศาสตร์ รพ.',
                'prompt' => 'สรุปโครงสร้างองค์กรและแผนยุทธศาสตร์ของโรงพยาบาล',
                'mode' => 'rag',
            ],
            [
                'icon' => '📘',
                'label' => 'ระเบียบและคู่มือปฏิบัติงานกลาง',
                'prompt' => 'มีระเบียบหรือคู่มือปฏิบัติงานกลางของโรงพยาบาลเรื่องอะไรบ้าง',
                'mode' => 'rag',
            ],
            [
                'icon' => '❓',
                'label' => 'ดองกี้ข้อมูล รพ. ช่วยอะไรได้บ้าง',
                'prompt' => 'ดองกี้ข้อมูล รพ. ช่วยตอบคำถามเรื่องอะไรได้บ้าง',
                'mode' => 'general',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        // Keep empty so organization questions ("วิสัยทัศน์", "พันธกิจ") stay answered via RAG
        // inside any module instead of redirecting away from the user's active module.
        return [];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตอบคำถามจากคลังความรู้ **ข้อมูล รพ.** (วิสัยทัศน์ พันธกิจ ค่านิยม ยุทธศาสตร์ โครงสร้างองค์กร ระเบียบ และคู่มือกลาง)\n"
            . "- แนะนำโมดูลที่เกี่ยวข้องหากเป็นคำถามเชิงสถิติหรือข้อมูลเฉพาะด้าน (เช่น HOSxP, คลังพัสดุ, บุคลากร, ข้อร้องเรียน)";
    }

    public function schemaContext(string $question = ''): string
    {
        return '';
    }
}
