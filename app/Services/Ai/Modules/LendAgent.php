<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

class LendAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'lend';
    }

    protected function defaultName(): string
    {
        return 'ระบบศูนย์ยืม-คืนอุปกรณ์';
    }

    protected function defaultShortName(): string
    {
        return 'ศูนย์ยืม-คืน';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'lend.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#0284c7';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-hand-holding-medical';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        return ['lend_items', 'lend_transactions'];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำศูนย์ยืม-คืนอุปกรณ์การแพทย์ เชี่ยวชาญด้านข้อมูลรายการอุปกรณ์ ยอดกำลังถูกยืม รายการเกินกำหนดคืน เงินมัดจำ และระเบียบปฏิบัติการยืม-คืนอุปกรณ์';
    }

    protected function uiSubtitle(): string
    {
        return 'ยืม-คืนอุปกรณ์การแพทย์ • รายการค้างส่ง • สต็อกอุปกรณ์';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำศูนย์ยืม-คืนอุปกรณ์การแพทย์ พร้อมตรวจสอบจำนวนอุปกรณ์ที่กำลังถูกยืม, รายการเกินกำหนดคืน, สต็อกคงเหลือ และยอดเงินมัดจำครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามรายการอุปกรณ์ค้างคืน, ยอดกำลังยืม, สต็อกอุปกรณ์ หรือระเบียบยืม-คืน...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '🩺',
                'label' => 'สรุปยอดอุปกรณ์ที่กำลังถูกยืมแยกตามรายการ',
                'prompt' => 'สรุปจำนวนอุปกรณ์ที่กำลังถูกยืมอยู่ในขณะนี้ แยกตามชื่อรายการอุปกรณ์',
                'mode' => 'smart',
            ],
            [
                'icon' => '⏰',
                'label' => 'ตรวจสอบรายการยืมอุปกรณ์ที่เกินกำหนดคืน',
                'prompt' => 'สรุปรายการยืมอุปกรณ์ที่เลยวันกำหนดคืนแล้วแต่ยังไม่ได้รับคืน แสดงชื่ออุปกรณ์ วันที่ยืม กำหนดคืน และจำนวน',
                'mode' => 'smart',
            ],
            [
                'icon' => '📊',
                'label' => 'กราฟยอดการยืมอุปกรณ์สูงสุด 10 อันดับปีนี้',
                'prompt' => 'ขอกราฟ 10 อันดับอุปกรณ์การแพทย์ที่ถูกยืมมากที่สุดในปีนี้',
                'mode' => 'smart',
            ],
            [
                'icon' => '💰',
                'label' => 'สรุปยอดเงินมัดจำอุปกรณ์ที่กำลังยืมอยู่',
                'prompt' => 'สรุปจำนวนรายการและยอดเงินมัดจำรวมของอุปกรณ์ที่กำลังถูกยืมอยู่ในขณะนี้',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'ศูนย์ยืม-คืน' => 5,
            'ศูนย์ยืมคืน' => 5,
            'ยืม-คืน' => 5,
            'ยืมคืน' => 5,
            'ยืมอุปกรณ์' => 5,
            'คืนอุปกรณ์' => 5,
            'อุปกรณ์การแพทย์' => 4,
            'ค้างส่ง' => 4,
            'ค้างคืน' => 4,
            'เกินกำหนดคืน' => 5,
            'เงินมัดจำ' => 4,
            'lend_items' => 5,
            'lend_transactions' => 5,
            'ถังออกซิเจน' => 4,
            'เครื่องผลิตออกซิเจน' => 4,
            'รถเข็น' => 3,
            'เตียงผู้ป่วยที่บ้าน' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'ยืม', 'คืน', 'ค้างส่ง', 'ค้างคืน', 'เกินกำหนด', 'อุปกรณ์', 'มัดจำ', 'สต็อก', 'คงเหลือ', 'จำนวน', 'กราฟ',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตรวจสอบรายการและจำนวนอุปกรณ์ในศูนย์ยืม-คืน (`lend_items`)\n"
            . "- ติดตามรายการที่กำลังถูกยืม, รายการเกินกำหนดคืน (`due_date`) และประวัติการรับคืน (`lend_transactions`)\n"
            . "- สรุปยอดเงินมัดจำและสถิติอุปกรณ์ที่ถูกยืมสูงสุด รวมถึงระเบียบการยืม-คืนจากคลังความรู้ RAG";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(SmartdataContextService::class)->getSchemaForDomain('lend', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนอุปกรณ์ที่กำลังถูกยืมอยู่ในขณะนี้ แยกตามชื่อรายการอุปกรณ์',
                'db' => 'mysql',
                'sql' => "SELECT li.name AS 'ชื่ออุปกรณ์', SUM(lt.qty) AS 'จำนวนที่กำลังยืม', ROUND(SUM(COALESCE(lt.deposit_amount, 0)), 2) AS 'ยอดเงินมัดจำรวม' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE (lt.status = 'borrowed' OR (lt.return_date IS NULL AND lt.status <> 'cancelled')) GROUP BY li.id, li.name ORDER BY SUM(lt.qty) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปรายการยืมอุปกรณ์ที่เลยวันกำหนดคืนแล้วแต่ยังไม่ได้รับคืน',
                'db' => 'mysql',
                'sql' => "SELECT li.name AS 'ชื่ออุปกรณ์', COUNT(*) AS 'จำนวนรายการเกินกำหนด', SUM(lt.qty) AS 'จำนวนชิ้น' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.return_date IS NULL AND lt.status <> 'cancelled' AND lt.due_date < CURDATE() GROUP BY li.id, li.name ORDER BY COUNT(*) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'รายการอุปกรณ์ที่เกินกำหนดคืนในขณะนี้',
            'สรุปจำนวนอุปกรณ์คงเหลือพร้อมให้ยืมทุกรายการ',
            'สถิติการยืมอุปกรณ์รายเดือนในปีนี้',
        ];
    }
}
