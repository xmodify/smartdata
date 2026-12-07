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

    /** เอกสารกลางมีไม่มาก จึงให้อ่านได้เกือบทั้งเล่มและให้ความเห็นเชิงวิเคราะห์ได้ */
    public function ragOptions(): array
    {
        return ['top_k' => 60, 'min_score' => 0.01, 'advisory' => true];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยตอบคำถามด้านข้อมูลทั่วไปของโรงพยาบาล วิสัยทัศน์ พันธกิจ ค่านิยม โครงสร้างองค์กร นโยบาย ระเบียบและคู่มือกลางของโรงพยาบาล โดยข้อเท็จจริงต้องมาจากเอกสารคลังความรู้กลางของโรงพยาบาล วิเคราะห์และเสนอข้อสังเกตได้โดยบอกชัดว่าเป็นความเห็น ไม่สืบค้นฐานข้อมูลเฉพาะโมดูล';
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
                'label' => 'วิสัยทัศน์ พันธกิจ',
                'prompt' => 'วิสัยทัศน์ พันธกิจ และค่านิยมของโรงพยาบาลคืออะไร',
                'mode' => 'rag',
            ],
            [
                'icon' => '🎯',
                'label' => 'เข็มมุ่ง',
                'prompt' => 'เข็มมุ่งและสมรรถนะหลักของโรงพยาบาลคืออะไร',
                'mode' => 'rag',
            ],
            [
                'icon' => '📊',
                'label' => 'ยุทธศาสตร์ & KPI',
                'prompt' => 'สรุปยุทธศาสตร์ของโรงพยาบาลพร้อมตัวชี้วัดของแต่ละยุทธศาสตร์',
                'mode' => 'rag',
            ],
            [
                'icon' => '🧭',
                'label' => 'วิเคราะห์ทิศทาง',
                'prompt' => 'วิเคราะห์ทิศทางองค์กรจากแผนยุทธศาสตร์ จุดแข็ง ความเสี่ยง และข้อเสนอแนะ',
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
            . "- วิเคราะห์ความเชื่อมโยง จุดที่ควรระวัง และข้อเสนอแนะต่อแผน (เป็นความเห็น ไม่ใช่ผลการดำเนินงานจริง)\n"
            . "- แนะนำโมดูลที่เกี่ยวข้องหากเป็นคำถามเชิงสถิติหรือข้อมูลเฉพาะด้าน (เช่น HOSxP, คลังพัสดุ, บุคลากร, ข้อร้องเรียน)";
    }

    public function schemaContext(string $question = ''): string
    {
        return '';
    }
}
