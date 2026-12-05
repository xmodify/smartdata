<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;

class AssetAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'asset';
    }

    protected function defaultName(): string
    {
        return 'งานทรัพย์สินและครุภัณฑ์';
    }

    protected function defaultShortName(): string
    {
        return 'ทรัพย์สิน';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'backoffice.asset.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#4f46e5';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-boxes-stacked';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'backoffice';
    }

    public function allowedTables(): array
    {
        return [
            'asset_article', 'supplies_decline', 'asset_status', 'asset_depreciate', 'asset_dispose',
            'informrepair_index', 'informcom_repair', 'informcom_service',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลงานทรัพย์สินและครุภัณฑ์ของโรงพยาบาล เชี่ยวชาญด้านทะเบียนครุภัณฑ์รายชิ้น มูลค่าและค่าเสื่อมราคา สถานะการใช้งาน/จำหน่าย ครุภัณฑ์คอมพิวเตอร์ และประวัติการแจ้งซ่อมที่เกี่ยวข้อง';
    }

    protected function uiSubtitle(): string
    {
        return 'ทะเบียนครุภัณฑ์ • ค่าเสื่อมราคา • แทงจำหน่าย • แจ้งซ่อม';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำงานทรัพย์สินและครุภัณฑ์ พร้อมตรวจสอบทะเบียนครุภัณฑ์แยกประเภท/หน่วยงาน, มูลค่าและค่าเสื่อมราคา, รายการจำหน่าย และสถิติการแจ้งซ่อมครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามทะเบียนครุภัณฑ์, คอมพิวเตอร์, มูลค่า, ค่าเสื่อม หรือประวัติแจ้งซ่อม...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '💻',
                'label' => 'สรุปครุภัณฑ์คอมพิวเตอร์ (ใช้งานปกติ vs จำหน่ายแล้ว)',
                'prompt' => 'สรุปจำนวนเครื่องคอมพิวเตอร์ในทะเบียนครุภัณฑ์ แยกตามประเภทครุภัณฑ์ พร้อมสถานะใช้งานปกติและจำหน่ายแล้ว',
                'mode' => 'smart',
            ],
            [
                'icon' => '📊',
                'label' => 'กราฟจำนวนและมูลค่าครุภัณฑ์แยกตามหมวดหมู่',
                'prompt' => 'ขอกราฟสรุปจำนวนและมูลค่ารวมครุภัณฑ์ที่ใช้งานปกติ แยกตามหมวดหมู่ประเภทครุภัณฑ์',
                'mode' => 'smart',
            ],
            [
                'icon' => '🏥',
                'label' => '10 อันดับหน่วยงานที่ครอบครองครุภัณฑ์มากที่สุด',
                'prompt' => '10 อันดับหน่วยงานที่ครอบครองครุภัณฑ์สถานะปกติมากที่สุด พร้อมมูลค่ารวม',
                'mode' => 'smart',
            ],
            [
                'icon' => '🔧',
                'label' => 'สรุปประวัติแจ้งซ่อมคอมพิวเตอร์ปีงบประมาณนี้',
                'prompt' => 'สรุปจำนวนใบแจ้งซ่อมคอมพิวเตอร์ในปีงบประมาณนี้ แยกตามสถานะการซ่อม',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'ครุภัณฑ์' => 5,
            'ทรัพย์สิน' => 5,
            'เลขครุภัณฑ์' => 5,
            'ค่าเสื่อม' => 5,
            'ค่าเสื่อมราคา' => 5,
            'แทงจำหน่าย' => 5,
            'จำหน่ายครุภัณฑ์' => 5,
            'asset_article' => 5,
            'คอมพิวเตอร์' => 3,
            'โน้ตบุ๊ก' => 3,
            'เครื่องพิมพ์' => 3,
            'แจ้งซ่อม' => 4,
            'ซ่อมบำรุง' => 4,
            'informcom' => 4,
            'informrepair' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'ครุภัณฑ์', 'ทรัพย์สิน', 'คอมพิวเตอร์', 'คอม', 'โน้ตบุ๊ก', 'เครื่องพิมพ์', 'ค่าเสื่อม',
            'จำหน่าย', 'แทงจำหน่าย', 'แจ้งซ่อม', 'ซ่อม', 'มูลค่า', 'หน่วยงาน',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตรวจสอบทะเบียนครุภัณฑ์ (`asset_article`) แยกตามประเภท, สถานะ (ปกติ/รอจำหน่าย/จำหน่ายแล้ว) และหน่วยงานที่ครอบครอง\n"
            . "- ตรวจสอบข้อมูลค่าเสื่อมราคา (`asset_depreciate`) และทะเบียนแทงจำหน่าย (`asset_dispose`)\n"
            . "- ตรวจสอบประวัติการแจ้งซ่อมครุภัณฑ์คอมพิวเตอร์และซ่อมบำรุง (`informcom_repair`, `informrepair_index`)";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(BackofficeContextService::class)->getSchemaForDomain('asset', $question);
    }

    public function liveContext(string $question): ?array
    {
        return app(BackofficeContextService::class)->getContextForDomain('asset', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนและมูลค่าครุภัณฑ์แยกตามหมวดหมู่และสถานะใช้งานปกติ/จำหน่ายแล้ว',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(d.DECLINE_NAME, 'ไม่ระบุหมวด') AS 'หมวดครุภัณฑ์', SUM(CASE WHEN a.STATUS_ID = 1 THEN 1 ELSE 0 END) AS 'ใช้งานปกติ', SUM(CASE WHEN a.STATUS_ID = 2 THEN 1 ELSE 0 END) AS 'จำหน่ายแล้ว', COUNT(*) AS 'รวมทั้งหมด', ROUND(SUM(a.PRICE_PER_UNIT), 2) AS 'มูลค่ารวม' FROM asset_article a LEFT JOIN supplies_decline d ON d.DECLINE_ID = a.DECLINE_ID GROUP BY a.DECLINE_ID, d.DECLINE_NAME ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนใบแจ้งซ่อมคอมพิวเตอร์ในปีนี้ แยกตามสถานะการซ่อม',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(REPAIR_STATUS, 'ไม่ระบุ') AS 'สถานะซ่อมคอมพิวเตอร์', COUNT(*) AS 'จำนวนรายการ' FROM informcom_repair WHERE DATE_TIME_REQUEST BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01 00:00:00') AND DATE_FORMAT(CURDATE(), '%Y-12-31 23:59:59') GROUP BY REPAIR_STATUS ORDER BY COUNT(*) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'ขอดูรายการครุภัณฑ์แยกตามหน่วยงานที่ตั้งใช้งาน',
            'ขอดูรายการครุภัณฑ์ที่มีมูลค่าสูงสุด 10 อันดับ',
            'สถิติการแจ้งซ่อมคอมพิวเตอร์ในปีงบประมาณนี้',
        ];
    }
}
