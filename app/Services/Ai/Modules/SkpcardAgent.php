<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

class SkpcardAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'skpcard';
    }

    protected function defaultName(): string
    {
        return 'ระบบบัตรสังฆะประชาร่วมใจ';
    }

    protected function defaultShortName(): string
    {
        return 'บัตรสังฆะฯ';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'skpcard.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#d97706';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-address-card';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        return ['skpcards'];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบบัตรสังฆะประชาร่วมใจ เชี่ยวชาญด้านข้อมูลทะเบียนผู้ถือบัตร ยอดการจำหน่ายบัตร สรุปรายได้รายเดือน/รายปีงบประมาณ และตรวจสอบรายการบัตรที่กำลังจะหมดอายุหรือหมดอายุแล้ว';
    }

    protected function uiSubtitle(): string
    {
        return 'ทะเบียนบัตรสังฆะฯ • ยอดขาย & รายได้ • วันหมดอายุบัตร';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบบัตรสังฆะประชาร่วมใจ พร้อมสรุปยอดจำนวนบัตรที่ออกจำหน่าย, รายได้รวมรายเดือน/ปีงบประมาณ และตรวจสอบบัตรใกล้หมดอายุครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามยอดขายบัตรสังฆะฯ, รายได้เดือนนี้, หรือบัตรใกล้หมดอายุ...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '💳',
                'label' => 'สรุปยอดจำหน่ายและรายได้บัตรสังฆะฯ เดือนนี้',
                'prompt' => 'สรุปจำนวนบัตรสังฆะประชาร่วมใจที่ขายได้และรายได้รวมในเดือนนี้',
                'mode' => 'smart',
            ],
            [
                'icon' => '📈',
                'label' => 'กราฟรายได้บัตรสังฆะฯ รายเดือนปีงบประมาณนี้',
                'prompt' => 'ขอกราฟสรุปจำนวนบัตรและรายได้รวมบัตรสังฆะประชาร่วมใจในปีงบประมาณนี้ แยกตามเดือน',
                'mode' => 'smart',
            ],
            [
                'icon' => '⏳',
                'label' => 'ตรวจสอบจำนวนบัตรที่กำลังจะหมดอายุใน 30 วัน',
                'prompt' => 'สรุปจำนวนบัตรสังฆะประชาร่วมใจที่กำลังจะหมดอายุภายใน 30 วันข้างหน้า และบัตรที่ยังใช้งานได้ทั้งหมด',
                'mode' => 'smart',
            ],
            [
                'icon' => '🧾',
                'label' => 'สรุปยอดบัตรแยกตามอัตราค่าบัตร',
                'prompt' => 'สรุปจำนวนบัตรสังฆะฯ และรายได้รวมในปีงบประมาณนี้ แยกตามราคาบัตร',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'บัตรสังฆะ' => 5,
            'สังฆะประชาร่วมใจ' => 5,
            'skpcard' => 5,
            'skpcards' => 5,
            'รายได้บัตร' => 4,
            'หมดอายุบัตร' => 4,
            'ทะเบียนบัตร' => 4,
            'ซื้อบัตร' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return ['บัตร', 'สังฆะ', 'skpcard', 'รายได้', 'ยอดขาย', 'หมดอายุ', 'ใบเสร็จ', 'จำนวน', 'กราฟ', 'สรุป'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปจำนวนบัตรที่จำหน่ายและรายได้รวมบัตรสังฆะประชาร่วมใจ (`skpcards`) รายวัน/รายเดือน/ปีงบประมาณ\n"
            . "- ตรวจสอบจำนวนบัตรที่ยังใช้งานได้ บัตรใกล้หมดอายุ และบัตรหมดอายุแล้ว\n"
            . "- สืบค้นระเบียบ/สิทธิประโยชน์บัตรสังฆะประชาร่วมใจจากคลังความรู้ RAG";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(SmartdataContextService::class)->getSchemaForDomain('skpcard', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนบัตรและรายได้บัตรสังฆะฯ ปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT COUNT(*) AS \'จำนวนบัตรที่จำหน่าย\', COUNT(DISTINCT cid) AS \'จำนวนผู้ถือบัตร (คน)\', ROUND(SUM(CAST(price AS DECIMAL(10,2))), 2) AS \'รายได้รวม (บาท)\' FROM skpcards WHERE buy_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND buy_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') LIMIT 10',
            ],
            [
                'question' => 'สรุปจำนวนบัตรสังฆะฯ และรายได้ปีงบประมาณนี้ แยกตามราคาบัตร',
                'db' => 'mysql',
                'sql' => 'SELECT CASE WHEN CAST(price AS DECIMAL(10,2)) > 0 THEN CAST(CAST(price AS DECIMAL(10,2)) AS UNSIGNED) ELSE 0 END AS \'ราคาบัตร (บาท)\', COUNT(*) AS \'จำนวนบัตร\', ROUND(SUM(CAST(price AS DECIMAL(10,2))), 2) AS \'รายได้ (บาท)\' FROM skpcards WHERE buy_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND buy_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY 1 ORDER BY 1 LIMIT 20',
            ],
            [
                'question' => 'กราฟจำนวนบัตรและรายได้บัตรสังฆะฯ รายเดือนในปีงบประมาณนี้',
                'db' => 'mysql',
                'sql' => 'SELECT DATE_FORMAT(buy_date, \'%Y-%m\') AS \'เดือน\', COUNT(*) AS \'จำนวนบัตร\', ROUND(SUM(CAST(price AS DECIMAL(10,2))), 2) AS \'รายได้ (บาท)\' FROM skpcards WHERE buy_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND buy_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY DATE_FORMAT(buy_date, \'%Y-%m\') ORDER BY 1 LIMIT 12',
            ],
            [
                'question' => 'เปรียบเทียบรายได้บัตรสังฆะฯ รายปีงบประมาณ',
                'db' => 'mysql',
                'sql' => 'SELECT YEAR(DATE_ADD(buy_date, INTERVAL 3 MONTH)) + 543 AS \'ปีงบประมาณ (พ.ศ.)\', COUNT(*) AS \'จำนวนบัตร\', ROUND(SUM(CAST(price AS DECIMAL(10,2))), 2) AS \'รายได้ (บาท)\' FROM skpcards WHERE buy_date >= \'2017-01-01\' AND buy_date <= CURDATE() GROUP BY 1 ORDER BY 1 LIMIT 15',
            ],
            [
                'question' => 'สรุปจำนวนบัตรและรายได้เดือนนี้',
                'db' => 'mysql',
                'sql' => 'SELECT COUNT(*) AS \'จำนวนบัตร\', ROUND(SUM(CAST(price AS DECIMAL(10,2))), 2) AS \'รายได้ (บาท)\' FROM skpcards WHERE buy_date BETWEEN DATE_FORMAT(CURDATE(), \'%Y-%m-01\') AND LAST_DAY(CURDATE()) LIMIT 10',
            ],
            [
                'question' => 'จำนวนบัตรสังฆะฯ ที่ยังใช้งานได้ หมดอายุแล้ว และใกล้หมดอายุใน 30 วัน',
                'db' => 'mysql',
                'sql' => 'SELECT SUM(ex_date >= CURDATE()) AS \'บัตรที่ยังใช้งานได้\', SUM(ex_date < CURDATE()) AS \'บัตรหมดอายุแล้ว\', SUM(ex_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS \'ใกล้หมดอายุใน 30 วัน\' FROM skpcards LIMIT 10',
            ],
            [
                'question' => 'จำนวนผู้ถือบัตรที่ยังใช้งานได้ (นับเป็นคน ไม่ซ้ำ)',
                'db' => 'mysql',
                'sql' => 'SELECT COUNT(DISTINCT cid) AS \'ผู้ถือบัตรที่ยังใช้งานได้ (คน)\' FROM skpcards WHERE ex_date >= CURDATE() LIMIT 10',
            ],
            [
                'question' => 'รายชื่อผู้ถือบัตรที่จะหมดอายุภายใน 30 วัน เรียงตามวันหมดอายุ',
                'db' => 'mysql',
                'sql' => 'SELECT name AS \'ชื่อผู้ถือบัตร\', buy_date AS \'วันที่ซื้อ\', ex_date AS \'วันหมดอายุ\', DATEDIFF(ex_date, CURDATE()) AS \'เหลืออีก (วัน)\', rcpt AS \'เลขที่ใบเสร็จ\' FROM skpcards WHERE ex_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY ex_date ASC LIMIT 50',
            ],
            [
                'question' => 'อัตราการต่ออายุบัตร: มีกี่คนที่ซื้อบัตรมากกว่า 1 ครั้ง',
                'db' => 'mysql',
                'sql' => 'SELECT SUM(n > 1) AS \'ผู้ที่ต่ออายุแล้ว (คน)\', COUNT(*) AS \'ผู้ถือบัตรทั้งหมด (คน)\', ROUND(SUM(n > 1) * 100 / COUNT(*), 1) AS \'ร้อยละต่ออายุ\' FROM (SELECT cid, COUNT(*) AS n FROM skpcards GROUP BY cid) t LIMIT 10',
            ],
            [
                'question' => 'จำนวนผู้ถือบัตรแยกตามช่วงอายุ (ปีงบประมาณนี้)',
                'db' => 'mysql',
                'sql' => 'SELECT CASE WHEN TIMESTAMPDIFF(YEAR, birthday, CURDATE()) < 20 THEN \'ต่ำกว่า 20 ปี\' WHEN TIMESTAMPDIFF(YEAR, birthday, CURDATE()) < 40 THEN \'20-39 ปี\' WHEN TIMESTAMPDIFF(YEAR, birthday, CURDATE()) < 60 THEN \'40-59 ปี\' ELSE \'60 ปีขึ้นไป\' END AS \'ช่วงอายุ\', COUNT(DISTINCT cid) AS \'จำนวน (คน)\' FROM skpcards WHERE birthday IS NOT NULL AND buy_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, \'-10-01\') AND buy_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), \'-10-01\') GROUP BY 1 ORDER BY 1 LIMIT 10',
            ],
            [
                'question' => 'บัตรที่ไม่ใช่ค่าบัตรปกติ (บริจาค/ฟรี/ไม่ระบุราคา) มีกี่ใบ',
                'db' => 'mysql',
                'sql' => 'SELECT price AS \'ข้อความในช่องราคา\', COUNT(*) AS \'จำนวนบัตร\' FROM skpcards WHERE CAST(price AS DECIMAL(10,2)) = 0 GROUP BY price ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'บัตรที่ไม่มีเลขที่ใบเสร็จ',
                'db' => 'mysql',
                'sql' => 'SELECT name AS \'ชื่อผู้ถือบัตร\', buy_date AS \'วันที่ซื้อ\', price AS \'ราคา\' FROM skpcards WHERE rcpt IS NULL OR rcpt = \'\' ORDER BY buy_date DESC LIMIT 50',
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'กราฟเปรียบเทียบยอดรายได้บัตรสังฆะฯ รายเดือนปีนี้',
            'จำนวนบัตรสังฆะฯ ที่กำลังจะหมดอายุใน 30 วันข้างหน้า',
            'สรุปจำนวนบัตรแยกตามราคาบัตร',
        ];
    }
}
