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
            [
                'question' => 'อุปกรณ์แต่ละรายการมีทั้งหมดกี่ชิ้น ถูกยืมไปกี่ชิ้น และเหลือพร้อมให้ยืมเท่าไร',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', li.total_qty AS \'ทั้งหมด\', COALESCE(SUM(CASE WHEN lt.status = \'borrowed\' THEN lt.qty END), 0) AS \'กำลังถูกยืม\', li.total_qty - COALESCE(SUM(CASE WHEN lt.status = \'borrowed\' THEN lt.qty END), 0) AS \'คงเหลือพร้อมให้ยืม\' FROM lend_items li LEFT JOIN lend_transactions lt ON lt.lend_item_id = li.id WHERE li.active = \'Y\' GROUP BY li.id, li.name, li.total_qty ORDER BY li.sort_order, li.id LIMIT 30',
            ],
            [
                'question' => 'รายการยืมที่เกินกำหนดคืน เรียงตามจำนวนวันที่ค้างมากสุด',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', lt.hn AS \'HN\', lt.patient_name AS \'ชื่อผู้ป่วย\', lt.borrower_name AS \'ผู้ยืม\', lt.borrow_date AS \'วันที่ยืม\', lt.due_date AS \'กำหนดคืน\', DATEDIFF(CURDATE(), lt.due_date) AS \'เกินกำหนด (วัน)\', lt.qty AS \'จำนวน\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.status = \'borrowed\' AND lt.due_date < CURDATE() ORDER BY lt.due_date ASC LIMIT 50',
            ],
            [
                'question' => 'ใครกำลังยืมอุปกรณ์อยู่ตอนนี้ (รายตัว)',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', lt.hn AS \'HN\', lt.patient_name AS \'ชื่อผู้ป่วย\', lt.borrower_name AS \'ผู้ยืม\', lt.borrow_date AS \'วันที่ยืม\', lt.due_date AS \'กำหนดคืน\', lt.qty AS \'จำนวน\', lt.deposit_amount AS \'เงินมัดจำ\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.status = \'borrowed\' ORDER BY lt.due_date ASC LIMIT 50',
            ],
            [
                'question' => 'สถิติการยืมอุปกรณ์รายเดือนในปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT DATE_FORMAT(lt.borrow_date, \'%Y-%m\') AS \'เดือน\', COUNT(*) AS \'จำนวนรายการยืม\', SUM(lt.qty) AS \'จำนวนชิ้น\', SUM(lt.deposit_amount) AS \'เงินมัดจำรับ (บาท)\' FROM lend_transactions lt WHERE lt.status <> \'cancelled\' AND lt.borrow_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND lt.borrow_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY DATE_FORMAT(lt.borrow_date, \'%Y-%m\') ORDER BY 1 LIMIT 12',
            ],
            [
                'question' => 'อุปกรณ์ที่ถูกยืมบ่อยที่สุดในปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', COUNT(*) AS \'จำนวนครั้งที่ถูกยืม\', SUM(lt.qty) AS \'จำนวนชิ้นรวม\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.status <> \'cancelled\' AND lt.borrow_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND lt.borrow_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY li.id, li.name ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'ระยะเวลายืมเฉลี่ยของอุปกรณ์แต่ละรายการ (เฉพาะที่คืนแล้ว)',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', COUNT(*) AS \'จำนวนที่คืนแล้ว\', ROUND(AVG(DATEDIFF(lt.return_date, lt.borrow_date)), 1) AS \'ยืมเฉลี่ย (วัน)\', MAX(DATEDIFF(lt.return_date, lt.borrow_date)) AS \'นานสุด (วัน)\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.status = \'returned\' AND lt.return_date IS NOT NULL GROUP BY li.id, li.name ORDER BY AVG(DATEDIFF(lt.return_date, lt.borrow_date)) DESC LIMIT 20',
            ],
            [
                'question' => 'สรุปเงินมัดจำที่ถืออยู่ในขณะนี้และเงินมัดจำที่รับในปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT COALESCE(SUM(CASE WHEN lt.status = \'borrowed\' THEN lt.deposit_amount END), 0) AS \'มัดจำที่ถืออยู่ (บาท)\', COALESCE(SUM(CASE WHEN lt.status <> \'cancelled\' AND lt.borrow_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND lt.borrow_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') THEN lt.deposit_amount END), 0) AS \'มัดจำรับปีงบนี้ (บาท)\' FROM lend_transactions lt LIMIT 10',
            ],
            [
                'question' => 'ประวัติการยืมอุปกรณ์ของผู้ป่วย HN 000000001',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', lt.patient_name AS \'ชื่อผู้ป่วย\', lt.borrow_date AS \'วันที่ยืม\', lt.due_date AS \'กำหนดคืน\', lt.return_date AS \'วันที่คืน\', lt.status AS \'สถานะ\', lt.qty AS \'จำนวน\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.hn = \'000000001\' ORDER BY lt.borrow_date DESC LIMIT 50',
            ],
            [
                'question' => 'รายการยืมที่ถูกยกเลิก พร้อมเหตุผล',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', lt.patient_name AS \'ชื่อผู้ป่วย\', lt.borrow_date AS \'วันที่ยืม\', lt.cancelled_at AS \'วันที่ยกเลิก\', lt.cancelled_reason AS \'เหตุผล\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.status = \'cancelled\' ORDER BY lt.cancelled_at DESC LIMIT 30',
            ],
            [
                'question' => 'รายการรับคืนล่าสุด 20 รายการ พร้อมหมายเหตุตอนคืน',
                'db' => 'mysql',
                'sql' => 'SELECT li.name AS \'อุปกรณ์\', lt.patient_name AS \'ชื่อผู้ป่วย\', lt.return_date AS \'วันที่คืน\', lt.returner_name AS \'ผู้นำมาคืน\', lt.returned_note AS \'หมายเหตุตอนคืน\' FROM lend_transactions lt INNER JOIN lend_items li ON li.id = lt.lend_item_id WHERE lt.status = \'returned\' ORDER BY lt.return_date DESC, lt.id DESC LIMIT 20',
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
