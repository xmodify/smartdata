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
                'label' => 'กราฟรายได้บัตรสังฆะฯ รายเดือนในปีนี้',
                'prompt' => 'ขอกราฟสรุปจำนวนบัตรและรายได้รวมบัตรสังฆะประชาร่วมใจในปีนี้ แยกตามเดือน',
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
                'question' => 'สรุปจำนวนบัตรสังฆะประชาร่วมใจและรายได้รวมในปีนี้',
                'db' => 'mysql',
                'sql' => "SELECT COUNT(*) AS 'จำนวนบัตรที่จำหน่าย', ROUND(SUM(price), 2) AS 'รายได้รวม' FROM skpcards WHERE buy_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01') AND DATE_FORMAT(CURDATE(), '%Y-12-31') LIMIT 10",
            ],
            [
                'question' => 'จำนวนบัตรสังฆะฯ ที่ยังใช้งานได้ และใกล้หมดอายุใน 30 วัน',
                'db' => 'mysql',
                'sql' => "SELECT SUM(CASE WHEN ex_date >= CURDATE() THEN 1 ELSE 0 END) AS 'บัตรที่ยังใช้งานได้', SUM(CASE WHEN ex_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS 'ใกล้หมดอายุใน 30 วัน' FROM skpcards LIMIT 10",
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
