<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

class AdminAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'admin';
    }

    protected function defaultName(): string
    {
        return 'ผู้ดูแลระบบ (System Admin)';
    }

    protected function defaultShortName(): string
    {
        return 'System Admin';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'admin.monitor.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#334155';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-shield-halved';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        // Only safe metadata/audit tables — never expose users/passwords/API keys/tokens/licenses
        return [
            'sys_modules', 'sys_sub_modules', 'ai_knowledge_docs',
            'ai_knowledge_categories', 'ai_chat_sessions', 'moph_f5_upload_logs',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำผู้ดูแลระบบ SmartData เชี่ยวชาญการวิเคราะห์สถานะระบบ โครงสร้างโมดูลและสิทธิ์ RBAC การตั้งค่า AI Engine (Altos BrainSphere GB10 F1 / Google Gemini), ฐานความรู้ RAG/Vector และการแก้ปัญหาเชิงเทคนิค';
    }

    protected function uiSubtitle(): string
    {
        return 'ผู้ดูแลระบบ • ตั้งค่า AI GB10/Gemini • คลังความรู้ RAG • โครงสร้างสิทธิ์';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำผู้ดูแลระบบ SmartData พร้อมช่วยตรวจสอบเอกสารในฐานความรู้ RAG, สถิติการใช้งานแชท AI, สถานะโมดูล และให้คำแนะนำการตั้งค่าเครื่อง GB10 F1 / Gemini ครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามสถานะคลังความรู้ RAG, สถิติใช้งาน AI, ตั้งค่า GB10 F1 หรือสิทธิ์โมดูล...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '📚',
                'label' => 'สรุปเอกสารในคลังความรู้ AI (RAG) แยกตามโมดูล',
                'prompt' => 'สรุปจำนวนเอกสารในคลังความรู้ AI แยกตามโมดูลและสถานะการทำ Vector',
                'mode' => 'smart',
            ],
            [
                'icon' => '💬',
                'label' => 'สรุปสถิติการใช้งานแชทดองกี้แยกตามโมดูล',
                'prompt' => 'สรุปจำนวนเซสชันการสนทนา AI แยกตามโมดูล',
                'mode' => 'smart',
            ],
            [
                'icon' => '🖥️',
                'label' => 'แนะนำโมเดล LLM ที่เหมาะกับ Altos BrainSphere GB10 F1',
                'prompt' => 'แนะนำการเลือกโมเดล Chat และ Embedding ที่เหมาะสมสำหรับเครื่อง Acer Altos BrainSphere GB10 F1 (RAM 128GB) เพื่อใช้งาน Text-to-SQL และ RAG ภาษาไทยในโรงพยาบาล',
                'mode' => 'general',
            ],
            [
                'icon' => '📤',
                'label' => 'ดูประวัติการอัปโหลด MOPH F5 ล่าสุด 10 รายการ',
                'prompt' => 'ขอดูประวัติการอัปโหลด MOPH F5 ล่าสุด 10 รายการ แสดงงวด จำนวนไฟล์ จำนวนแถว และสถานะ',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'ผู้ดูแลระบบ' => 4,
            'system admin' => 5,
            'คลังความรู้' => 4,
            'rag' => 4,
            'vector' => 4,
            'embedding' => 4,
            'ai_knowledge_docs' => 5,
            'ตั้งค่า ai' => 5,
            'gb10' => 5,
            'brainsphere' => 5,
            'dgx' => 4,
            'สิทธิ์ผู้ใช้' => 4,
            'sys_modules' => 5,
            'license' => 4,
            'ลิขสิทธิ์' => 4,
            'system monitor' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'คลังความรู้', 'เอกสาร', 'ai_knowledge', 'ai_chat_sessions', 'โมดูล', 'sys_modules',
            'moph_f5_upload_logs', 'สถิติการใช้งาน', 'จำนวน', 'ล่าสุด',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตรวจสอบสถิติเอกสารในฐานความรู้ RAG (`ai_knowledge_docs`, `ai_knowledge_categories`) และจำนวน Chunks\n"
            . "- ตรวจสอบสถิติการใช้งานแชทดองกี้ (`ai_chat_sessions`), รายชื่อโมดูล (`sys_modules`) และ Log อัปโหลด MOPH F5\n"
            . "- ให้คำแนะนำด้านการตั้งค่า AI Engine (Acer Altos BrainSphere GB10 F1 & Google Gemini), ระบบสิทธิ์ RBAC และการดูแลเซิร์ฟเวอร์";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(SmartdataContextService::class)->getSchemaForDomain('admin', $question);
    }

    public function liveContext(string $question): ?array
    {
        return app(SmartdataContextService::class)->getContext($question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนเอกสารในคลังความรู้ AI แยกตามโมดูลและสถานะการแปลง Vector',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(NULLIF(module_code, ''), 'global') AS 'โมดูล', COUNT(*) AS 'เอกสารทั้งหมด', SUM(CASE WHEN status = 'indexed' THEN 1 ELSE 0 END) AS 'แปลง Vector แล้ว', SUM(COALESCE(chunks_count, 0)) AS 'จำนวน Chunks' FROM ai_knowledge_docs GROUP BY module_code ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนเซสชันการใช้งานดองกี้ในเดือนนี้ แยกตามโมดูล',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(NULLIF(module_code, ''), 'unknown') AS 'โมดูล', COUNT(*) AS 'จำนวนเซสชัน' FROM ai_chat_sessions WHERE created_at BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01 00:00:00') AND CONCAT(LAST_DAY(CURDATE()), ' 23:59:59') GROUP BY module_code ORDER BY COUNT(*) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'รายการเอกสารคลังความรู้ที่สถานะ failed หรือยังไม่ได้ทำ Vector',
            'สรุปจำนวนเมนูย่อยในแต่ละโมดูล (sys_sub_modules)',
            'แนวทางตั้งค่า vLLM / Ollama บนเครื่อง Altos BrainSphere GB10 F1',
        ];
    }
}
