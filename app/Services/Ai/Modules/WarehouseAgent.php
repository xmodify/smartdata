<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;

class WarehouseAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'warehouse';
    }

    protected function defaultName(): string
    {
        return 'ระบบคลังและเบิกจ่าย';
    }

    protected function defaultShortName(): string
    {
        return 'ระบบคลัง';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'backoffice.warehouse.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#ea580c';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-warehouse';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'backoffice';
    }

    public function allowedTables(): array
    {
        return [
            'warehouse_store', 'warehouse_treasury', 'warehouse_request', 'warehouse_request_sub',
            'warehouse_treasury_pay', 'warehouse_check_receive',
            'medicine_drug', 'medicine_warehouse_items', 'medicine_warehouse_request',
            'medicine_warehouse_request_list', 'medicine_warehouse_receive', 'medicine_warehouse_export',
            'medicine_purchase_order',
            'supplies', 'supplies_type', 'supplies_con', 'supplies_con_list', 'supplies_vendor',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลระบบคลังและเบิกจ่ายของโรงพยาบาล เชี่ยวชาญด้านคลังพัสดุ คลังยาและเวชภัณฑ์ การขอเบิก-ตัดจ่าย สัญญาจัดซื้อจัดจ้าง Reorder Point และมาตรฐานการส่งออกข้อมูล MOPH F5';
    }

    protected function uiSubtitle(): string
    {
        return 'คลังพัสดุ & คลังยา • เบิก-จ่าย • จัดซื้อ • MOPH F5';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบคลังและเบิกจ่าย พร้อมช่วยตรวจสอบยอดเบิกพัสดุ/คลังยา, มูลค่ารับเข้า-จ่ายออก, สัญญาจัดซื้อจัดจ้าง และตอบคำถามมาตรฐานข้อมูล MOPH F5 ครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามยอดเบิกพัสดุ, คลังยา, สัญญาจัดซื้อ หรือมาตรฐาน MOPH F5...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '📦',
                'label' => '10 อันดับวัสดุที่เบิกมากที่สุดเดือนนี้',
                'prompt' => 'ขอ 10 อันดับรายการวัสดุพัสดุที่มีการขอเบิกมากที่สุดเดือนนี้ พร้อมมูลค่ารวม',
                'mode' => 'smart',
            ],
            [
                'icon' => '💊',
                'label' => 'สรุปมูลค่าการเบิกจ่ายคลังยาย้อนหลัง 30 วัน',
                'prompt' => 'สรุปจำนวนใบขอเบิกและมูลค่ารวมการเบิกยาจากคลังยาย้อนหลัง 30 วัน',
                'mode' => 'smart',
            ],
            [
                'icon' => '🗂️',
                'label' => 'จำนวนรายการวัสดุแยกตามหมวดหมู่พัสดุ',
                'prompt' => 'สรุปจำนวนรายการวัสดุในทะเบียนพัสดุ แยกตามหมวดหมู่วัสดุ',
                'mode' => 'smart',
            ],
            [
                'icon' => '🧾',
                'label' => 'สรุปสัญญาจัดซื้อจัดจ้างปีงบประมาณนี้',
                'prompt' => 'สรุปจำนวนสัญญาจัดซื้อจัดจ้างในปีงบประมาณนี้ แยกตามฝ่ายที่ขอซื้อ',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'คลังพัสดุ' => 5,
            'คลังยา' => 5,
            'คลังย่อย' => 4,
            'คลังหลัก' => 4,
            'เบิกพัสดุ' => 5,
            'เบิกยา' => 4,
            'ใบเบิก' => 4,
            'ใบขอเบิก' => 4,
            'ตัดจ่าย' => 4,
            'ตรวจรับเข้าคลัง' => 4,
            'วัสดุ' => 3,
            'พัสดุ' => 4,
            'สต็อก' => 4,
            'คงคลัง' => 4,
            'moph f5' => 5,
            'จัดซื้อ' => 4,
            'จัดจ้าง' => 4,
            'สัญญาจัดซื้อ' => 5,
            'reorder point' => 4,
            'จุดสั่งซื้อ' => 4,
            'warehouse' => 4,
            'supplies' => 4,
            'medicine_warehouse' => 5,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'คลัง', 'พัสดุ', 'วัสดุ', 'เบิก', 'ใบเบิก', 'ตัดจ่าย', 'รับเข้า', 'สต็อก', 'คงคลัง',
            'คลังยา', 'จัดซื้อ', 'จัดจ้าง', 'สัญญา', 'บริษัทคู่ค้า', 'มูลค่า',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตรวจสอบใบขอเบิกพัสดุ, การตัดจ่ายคลังย่อย และการตรวจรับพัสดุเข้าคลัง (`warehouse_*`)\n"
            . "- ตรวจสอบข้อมูลคลังยาและเวชภัณฑ์ การรับเข้า-เบิกจ่าย และการสั่งซื้อยา (`medicine_warehouse_*`)\n"
            . "- ค้นหาทะเบียนวัสดุพัสดุ, หมวดหมู่วัสดุ และสัญญาจัดซื้อจัดจ้าง (`supplies*`)\n"
            . "- ให้คำแนะนำเกี่ยวกับโครงสร้างข้อมูลและการส่งออก MOPH F5";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(BackofficeContextService::class)->getSchemaForDomain('warehouse', $question);
    }

    public function liveContext(string $question): ?array
    {
        return app(BackofficeContextService::class)->getContextForDomain('warehouse', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => '10 อันดับวัสดุพัสดุที่มีมูลค่าเบิกจ่ายสูงสุดในเดือนนี้',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(s.SUP_NAME, 'ไม่ระบุพัสดุ') AS 'รายการพัสดุ', SUM(sub.WAREHOUSE_REQUEST_SUB_AMOUNT) AS 'จำนวนเบิก', ROUND(SUM(sub.WAREHOUSE_REQUEST_SUB_SUM_PRICE), 2) AS 'มูลค่ารวม' FROM warehouse_request r INNER JOIN warehouse_request_sub sub ON sub.WAREHOUSE_REQUEST_ID = r.WAREHOUSE_ID LEFT JOIN supplies s ON s.ID = sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID WHERE r.WAREHOUSE_DATE_WANT BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) GROUP BY sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID, s.SUP_NAME ORDER BY SUM(sub.WAREHOUSE_REQUEST_SUB_SUM_PRICE) DESC LIMIT 10",
            ],
            [
                'question' => 'สรุปจำนวนใบขอเบิกยาและมูลค่ารวมในเดือนนี้ แยกตามสถานะ',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(status, 'ไม่ระบุ') AS 'สถานะใบเบิกยา', COUNT(*) AS 'จำนวนใบเบิก', ROUND(SUM(value), 2) AS 'มูลค่ารวม' FROM medicine_warehouse_request WHERE request_date BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) GROUP BY status ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สรุปจำนวนรายการวัสดุในทะเบียนแยกตามหมวดหมู่วัสดุ',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(t.SUP_TYPE_NAME, 'ไม่ระบุหมวด') AS 'หมวดหมู่วัสดุ', COUNT(*) AS 'จำนวนรายการ' FROM supplies s LEFT JOIN supplies_type t ON t.SUP_TYPE_ID = s.SUP_TYPE_ID GROUP BY s.SUP_TYPE_ID, t.SUP_TYPE_NAME ORDER BY COUNT(*) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'ขอยอดการเบิกจ่ายพัสดุย้อนหลัง 30 วัน แยกตามหน่วยงาน',
            '10 อันดับวัสดุที่มีมูลค่าเบิกใช้สูงสุดในเดือนนี้',
            'รายการรับยาเข้าคลังล่าสุด 20 รายการ',
        ];
    }
}
