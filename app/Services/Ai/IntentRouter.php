<?php

namespace App\Services\Ai;

use App\Models\AiChatSession;
use App\Services\Ai\Contracts\ModuleAgentInterface;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use Illuminate\Support\Collection;

class IntentRouter
{
    public function __construct(protected ModuleAgentRegistry $registry)
    {
    }

    /**
     * Route a user message to one of: 'out_of_scope', 'rag', 'sql', 'general'.
     *
     * @return array{intent: string, target_agent?: ModuleAgentInterface}
     */
    public function route(
        string $text,
        ModuleAgentInterface $agent,
        ?AiChatSession $session = null,
        ?Collection $recentMessages = null,
        string $requestedMode = 'smart',
        string $requestedTargetDb = 'auto'
    ): array {
        $q = mb_strtolower(trim($text));

        // 1. Greeting / meta questions about what Donkey can do -> always answer in current module's scope
        if ($this->isMetaOrGreeting($q)) {
            return ['intent' => 'general'];
        }

        // 2. Cross-module Scope Guard (when inside a concrete module, check if the question belongs elsewhere)
        if (!$agent->isGlobal()) {
            $isShortFollowUp = $this->isSqlFollowUp($q, $recentMessages);
            $crossTarget = $this->registry->detectCrossModuleTarget($text, $agent);

            if ($crossTarget !== null && !$isShortFollowUp) {
                return [
                    'intent' => 'out_of_scope',
                    'target_agent' => $crossTarget['agent'],
                ];
            }
        }

        // 3. Explicit mode override from UI
        if (in_array($requestedMode, ['sql', 'rag', 'general'], true)) {
            if ($requestedMode === 'sql' && !($agent->capabilities()['sql'] ?? false)) {
                return ['intent' => 'general'];
            }
            return ['intent' => $requestedMode];
        }

        // 4. Drafting / instructional questions -> general conversation (avoid false SQL triggers)
        if ($this->isDraftingOrConceptualQuestion($q)) {
            return ['intent' => 'general'];
        }

        // 5. RAG Intent keywords (guidelines, manuals, CPG, policies)
        $ragKeywords = [
            'คู่มือ', 'ระเบียบ', 'แนวทาง', 'ขั้นตอน', 'cpg', 'เอกสาร', 'นโยบาย',
            'มาตรฐาน', 'วิธีปฏิบัติ', 'คำสั่ง', 'ข้อกำหนด', 'นิยาม', 'หนังสือสั่งการ',
        ];
        foreach ($ragKeywords as $kw) {
            if (mb_strpos($q, $kw) !== false) {
                return ['intent' => 'rag'];
            }
        }

        // 6. SQL Intent detection (only if module supports SQL)
        if ($agent->capabilities()['sql'] ?? false) {
            // In global mode, explicit DB selection defaults to SQL
            if ($agent->isGlobal() && !empty($requestedTargetDb) && $requestedTargetDb !== 'auto') {
                return ['intent' => 'sql'];
            }

            // Module-specific SQL keywords
            foreach ($agent->sqlKeywords() as $kw) {
                if ($kw !== '' && mb_strpos($q, mb_strtolower($kw)) !== false) {
                    return ['intent' => 'sql'];
                }
            }

            // General analytical / statistical SQL keywords
            $analyticalKeywords = [
                'กราฟ', 'chart', 'แผนภูมิ', 'พล็อต', 'plot', 'สัดส่วน', 'เปรียบเทียบ', 'แนวโน้ม',
                'กี่', 'จำนวน', 'สถิติ', 'ยอด', 'เท่าไหร่', 'เท่าใด', 'เท่าไร', 'มีเท่า', 'มีกี่',
                'รายชื่อ', 'อันดับ', 'สูงสุด', 'ต่ำสุด', 'มากที่สุด', 'น้อยที่สุด', 'เฉลี่ย', 'รวมทั้งสิ้น',
                'แยกตาม', 'แยกประเภท', 'แบ่งตาม', 'ตามแผนก', 'ตามตำแหน่ง', 'ตามกลุ่มงาน', 'ตามวอร์ด', 'ตามสถานะ',
                'วันนี้', 'เดือนนี้', 'ปีนี้', 'ปีงบ', 'ย้อนหลัง', 'ล่าสุด',
                'มีใครบ้าง', 'มีอะไรบ้าง', 'ใครบ้าง', 'อะไรบ้าง', 'ไหนบ้าง',
            ];
            foreach ($analyticalKeywords as $kw) {
                if (mb_strpos($q, $kw) !== false) {
                    return ['intent' => 'sql'];
                }
            }

            // Global mode broad entity keywords
            if ($agent->isGlobal()) {
                foreach ($this->registry->allModuleAgents() as $modAgent) {
                    if ($modAgent->matchScore($text) >= 3) {
                        return ['intent' => 'sql'];
                    }
                }
            }

            // Multi-turn SQL follow-up inheritance
            if ($this->isSqlFollowUp($q, $recentMessages)) {
                return ['intent' => 'sql'];
            }
        }

        return ['intent' => 'general'];
    }

    protected function isMetaOrGreeting(string $q): bool
    {
        $metaKeywords = [
            'เข้าถึงตารางไหน', 'มีตารางอะไร', 'ตารางไหนได้บ้าง', 'ดึงตารางไหน', 'ดูตารางไหน',
            'สืบค้นตารางไหน', 'รายชื่อตาราง', 'ตารางทั้งหมด', 'ช่วยอะไรได้บ้าง', 'ทำอะไรได้บ้าง',
            'คุณคือใคร', 'คุณทำอะไรได้', 'สอบถามเรื่องอะไรได้บ้าง', 'ถามอะไรได้บ้าง',
        ];
        foreach ($metaKeywords as $mkw) {
            if (mb_strpos($q, $mkw) !== false) {
                return true;
            }
        }

        // Pure short greeting
        if (mb_strlen($q) <= 25 && preg_match('/^(สวัสดี|หวัดดี|ดีครับ|ดีค่ะ|hello|hi|hey|ดองกี้)/iu', $q)) {
            return true;
        }

        return false;
    }

    protected function isDraftingOrConceptualQuestion(string $q): bool
    {
        $draftPatterns = [
            'ช่วยร่าง', 'ร่างข้อความ', 'ร่างประกาศ', 'ร่างหนังสือ', 'ช่วยเขียนข้อความ',
            'ช่วยแต่งข้อความ', 'ช่วยตอบกลับ', 'ร่างคำตอบ', 'ช่วยอธิบายขั้นตอน',
            'แนะนำการเลือกโมเดล', 'เกณฑ์ประเมินคุณภาพ', 'องค์ประกอบสำคัญ',
        ];

        foreach ($draftPatterns as $pat) {
            if (mb_strpos($q, $pat) !== false) {
                return true;
            }
        }

        return false;
    }

    protected function isSqlFollowUp(string $q, ?Collection $recentMessages): bool
    {
        if (!$recentMessages || $recentMessages->isEmpty()) {
            return false;
        }

        $lastAssistant = $recentMessages->where('role', 'assistant')->last();
        if (!$lastAssistant || $lastAssistant->message_type !== 'sql_query') {
            return false;
        }

        $followUpPatterns = [
            'กี่', 'ประเภท', 'กลุ่ม', 'แผนก', 'ฝ่าย', 'ตำแหน่ง', 'ใคร', 'อะไร', 'ไหน', 'แยก',
            'ขอ', 'ดู', 'มี', 'แล้ว', 'สรุป', 'และ', 'อันดับ', 'top', 'ล่ะ', 'บ้าง', 'เท่าไร',
        ];
        foreach ($followUpPatterns as $pat) {
            if (mb_strpos($q, $pat) !== false) {
                return true;
            }
        }

        return mb_strlen($q) <= 20;
    }
}
