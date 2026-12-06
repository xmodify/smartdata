<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

class ComplainAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'complain';
    }

    protected function defaultName(): string
    {
        return 'ระบบรับเรื่องร้องเรียน/ความคิดเห็น';
    }

    protected function defaultShortName(): string
    {
        return 'ข้อร้องเรียน';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'customer_complain.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#0d9488';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-comment-dots';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        return ['customer_complains'];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบรับฟังความคิดเห็นและข้อร้องเรียนผู้รับบริการ เชี่ยวชาญการสรุปสถิติคำชม/ข้อเสนอแนะ/ข้อร้องเรียน ติดตามรายการรอดำเนินการ และช่วยร่างข้อความตอบกลับผู้รับบริการอย่างสุภาพและเป็นมืออาชีพ';
    }

    protected function uiSubtitle(): string
    {
        return 'ข้อร้องเรียน • คำชม & ข้อเสนอแนะ • ร่างคำตอบผู้รับบริการ';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบรับเรื่องร้องเรียนและความคิดเห็น พร้อมสรุปสถิติคำชม/ข้อเสนอแนะ/ข้อร้องเรียน, ติดตามเรื่องที่รอตอบกลับ และช่วยร่างข้อความชี้แจงผู้รับบริการอย่างสุภาพครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามสรุปข้อร้องเรียน, เรื่องรอตอบกลับ, หรือให้ช่วยร่างข้อความตอบกลับ...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '📊',
                'label' => 'กราฟสรุปข้อร้องเรียน/คำชม/ข้อเสนอแนะ ปีนี้',
                'prompt' => 'ขอกราฟสรุปจำนวนเรื่องในระบบรับฟังความคิดเห็นปีนี้ แยกตามประเภท',
                'mode' => 'smart',
            ],
            [
                'icon' => '⏳',
                'label' => 'สรุปจำนวนเรื่องที่ยังรอดำเนินการ/รอตอบกลับ',
                'prompt' => 'สรุปจำนวนข้อร้องเรียนและความคิดเห็นทั้งหมด แยกตามสถานะการดำเนินการ',
                'mode' => 'smart',
            ],
            [
                'icon' => '📝',
                'label' => 'ดูรายการข้อร้องเรียนล่าสุด 10 รายการ',
                'prompt' => 'ขอดูรายการข้อร้องเรียนและข้อเสนอแนะล่าสุด 10 รายการ แสดงวันที่ ประเภท รายละเอียด และสถานะ',
                'mode' => 'smart',
            ],
            [
                'icon' => '💬',
                'label' => 'ช่วยร่างข้อความตอบกลับข้อร้องเรียนเรื่องเวลารอคอย',
                'prompt' => 'ช่วยร่างข้อความตอบกลับผู้รับบริการอย่างสุภาพและเห็นอกเห็นใจ กรณีร้องเรียนเรื่องเวลารอคอยตรวจนานที่แผนก OPD',
                'mode' => 'general',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'ข้อร้องเรียน' => 5,
            'ร้องเรียน' => 5,
            'ความคิดเห็นผู้รับบริการ' => 5,
            'ข้อเสนอแนะ' => 4,
            'คำชมเชย' => 4,
            'คำชม' => 3,
            'customer_complains' => 5,
            'complain' => 5,
            'ความพึงพอใจ' => 4,
            'ตอบกลับผู้รับบริการ' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return ['ร้องเรียน', 'ข้อร้องเรียน', 'คำชม', 'ข้อเสนอแนะ', 'ความคิดเห็น', 'สถานะ', 'จำนวน', 'กราฟ', 'ล่าสุด'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปสถิติคำชม, ข้อเสนอแนะ และข้อร้องเรียน (`customer_complains`) แยกตามประเภท, สถานะ และช่วงเวลา\n"
            . "- ตรวจสอบรายการที่รอการดำเนินการหรือขอให้ติดต่อกลับ (`call_back`)\n"
            . "- ช่วยร่างข้อความตอบกลับและแนวทางบริหารจัดการข้อร้องเรียนอย่างสุภาพตามมาตรฐานโรงพยาบาล\n"
            . "- ถามว่า \"เรื่องล่าสุด\" โดยไม่ระบุจำนวน ให้ดึงเพียง 1 รายการล่าสุด (ORDER BY created_at DESC LIMIT 1) แสดงรายละเอียดเต็ม แล้วบอกท้ายคำตอบว่าพิมพ์ \"ล่าสุด 5 เรื่อง\" เพื่อดูเพิ่ม · ถ้าระบุจำนวน/พูดว่า \"รายการล่าสุด\" ให้ดึงตามจำนวนนั้น (ไม่ระบุ = 5)";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(SmartdataContextService::class)->getSchemaForDomain('complain', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนคำชม ข้อเสนอแนะ และข้อร้องเรียนในปีนี้ แยกตามประเภท',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(type, 'ไม่ระบุประเภท') AS 'ประเภทเรื่อง', COUNT(*) AS 'จำนวนเรื่อง' FROM customer_complains WHERE created_at BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01 00:00:00') AND DATE_FORMAT(CURDATE(), '%Y-12-31 23:59:59') GROUP BY type ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนข้อร้องเรียนแยกตามสถานะการดำเนินการ',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(status, 'รอดำเนินการ') AS 'สถานะ', COUNT(*) AS 'จำนวนเรื่อง' FROM customer_complains GROUP BY status ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            // "ล่าสุด" ไม่ระบุจำนวน (เอกพจน์) = 1 รายการ · ระบุจำนวนหรือพูดว่า "รายการล่าสุด" = ตามจำนวนนั้น (ไม่ระบุ = 5)
            [
                'question' => 'เรื่องร้องเรียนล่าสุด / ข้อร้องเรียนล่าสุดคืออะไร (ไม่ระบุจำนวน = 1 รายการ)',
                'db' => 'mysql',
                'sql' => "SELECT created_at AS 'วันเวลาที่แจ้ง', type AS 'ประเภท', detail AS 'รายละเอียด', COALESCE(status, 'รอดำเนินการ') AS 'สถานะ' FROM customer_complains WHERE type = 'ข้อร้องเรียน' ORDER BY created_at DESC LIMIT 1",
            ],
            [
                'question' => 'ความคิดเห็น/เรื่องล่าสุดทุกประเภท (ไม่ระบุว่าเป็นร้องเรียน คำชม หรือข้อเสนอแนะ) — กรองประเภทเฉพาะเมื่อผู้ใช้ระบุ',
                'db' => 'mysql',
                'sql' => "SELECT created_at AS 'วันเวลาที่แจ้ง', type AS 'ประเภท', detail AS 'รายละเอียด', COALESCE(status, 'รอดำเนินการ') AS 'สถานะ' FROM customer_complains ORDER BY created_at DESC LIMIT 1",
            ],
            [
                'question' => 'ขอดูข้อร้องเรียนล่าสุด 5 เรื่อง / รายการล่าสุด',
                'db' => 'mysql',
                'sql' => "SELECT created_at AS 'วันเวลาที่แจ้ง', type AS 'ประเภท', detail AS 'รายละเอียด', COALESCE(status, 'รอดำเนินการ') AS 'สถานะ' FROM customer_complains WHERE type = 'ข้อร้องเรียน' ORDER BY created_at DESC LIMIT 5",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'สรุปจำนวนข้อร้องเรียนรายเดือนในปีนี้',
            'รายการเรื่องที่ผู้รับบริการขอให้ติดต่อกลับและยังรอตอบ',
            'ช่วยร่างข้อความตอบกลับข้อร้องเรียนอย่างสุภาพ',
        ];
    }
}
