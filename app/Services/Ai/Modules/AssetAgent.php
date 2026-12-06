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
            'asset_article', 'asset_status', 'asset_depreciate', 'asset_dispose',
            'asset_care_list', 'asset_care_repair',
            'supplies_decline', 'supplies_brand', 'supplies_model', 'supplies_vendor',
            'supplies_budget', 'supplies_buy', 'supplies_location',
            'hrd_department_sub_sub',
            'informrepair_index', 'informrepair_status', 'informrepair_service',
            'informcom_repair', 'informcom_service',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลงานทรัพย์สินและครุภัณฑ์ของโรงพยาบาล รู้ทะเบียนครุภัณฑ์ระดับรายชิ้น (เลขครุภัณฑ์ ยี่ห้อ รุ่น ผู้ขาย ราคา หน่วยงาน สถานที่ตั้ง ประกัน) มูลค่าตามราคาซื้อและมูลค่าสุทธิตามบัญชี ค่าเสื่อมราคารายเดือน การแทงจำหน่าย ซอฟต์แวร์บนเครื่องคอมพิวเตอร์ และประวัติแจ้งซ่อม (ทั่วไป/คอมพิวเตอร์/เครื่องมือแพทย์)';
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
            ['icon' => '📊', 'label' => 'ครุภัณฑ์แยกตามหมวด จำนวนและมูลค่า', 'prompt' => 'สรุปจำนวนและมูลค่าครุภัณฑ์แยกตามหมวดหมู่ พร้อมสถานะใช้งานปกติและจำหน่ายแล้ว', 'mode' => 'smart'],
            ['icon' => '💰', 'label' => 'มูลค่าสุทธิตามบัญชี (หลังค่าเสื่อม)', 'prompt' => 'ค่าเสื่อมราคาและมูลค่าสุทธิตามบัญชีของครุภัณฑ์แต่ละหมวด ณ เดือนนี้', 'mode' => 'smart'],
            ['icon' => '🏥', 'label' => 'หน่วยงานที่ครอบครองครุภัณฑ์มากสุด', 'prompt' => '10 อันดับหน่วยงานที่ครอบครองครุภัณฑ์สถานะปกติมากที่สุด พร้อมมูลค่ารวม', 'mode' => 'smart'],
            ['icon' => '💻', 'label' => 'คอมพิวเตอร์ที่ใช้งานเกิน 5 ปี', 'prompt' => 'ครุภัณฑ์คอมพิวเตอร์ที่ใช้งานมานานเกิน 5 ปี', 'mode' => 'smart'],
            ['icon' => '🔧', 'label' => 'ใบแจ้งซ่อมที่ยังค้าง', 'prompt' => 'ใบแจ้งซ่อมที่ยังค้างอยู่ (ยังไม่ซ่อมเสร็จ) รายละเอียด', 'mode' => 'smart'],
            ['icon' => '🗑️', 'label' => 'ครุภัณฑ์รอจำหน่าย', 'prompt' => 'ครุภัณฑ์ที่รอจำหน่าย รายการและหน่วยงาน', 'mode' => 'smart'],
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
            'มูลค่าสุทธิ' => 4,
            'ราคาตามบัญชี' => 4,
            'เลขครุภัณฑ์' => 5,
            'ประกัน' => 3,
            'ซอฟต์แวร์' => 3,
            'windows' => 3,
            'ใบแจ้งซ่อม' => 4,
            'เครื่องมือแพทย์' => 3,
            'ช่างซ่อม' => 3,
            'รอจำหน่าย' => 4,
            'ทะเบียนครุภัณฑ์' => 5,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'ครุภัณฑ์', 'ทรัพย์สิน', 'คอมพิวเตอร์', 'คอม', 'โน้ตบุ๊ก', 'เครื่องพิมพ์', 'ค่าเสื่อม',
            'จำหน่าย', 'แทงจำหน่าย', 'แจ้งซ่อม', 'ซ่อม', 'มูลค่า', 'หน่วยงาน', 'ยี่ห้อ', 'รุ่น', 'ประกัน', 'ซอฟต์แวร์', 'ผู้ขาย', 'ช่าง', 'อายุการใช้งาน', 'สถานที่ตั้ง',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ทะเบียนครุภัณฑ์รายชิ้น (`asset_article`): เลขครุภัณฑ์ ยี่ห้อ รุ่น Serial ผู้ขาย แหล่งงบ ราคา วันที่ได้รับ ประกัน หน่วยงาน สถานที่ตั้ง แยกตามหมวด/สถานะ\n"
            . "- ค่าเสื่อมราคารายเดือนและมูลค่าสุทธิตามบัญชี (`asset_depreciate`) ทะเบียนแทงจำหน่าย (`asset_dispose`)\n"
            . "- ซอฟต์แวร์ที่ติดตั้งบนเครื่องคอมพิวเตอร์ (`asset_care_list`)\n"
            . "- ประวัติแจ้งซ่อมทั่วไป คอมพิวเตอร์ และเครื่องมือแพทย์ (`informrepair_index`, `informcom_repair`, `asset_care_repair`) สถานะ ช่าง และงานค้าง";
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
                'question' => 'สรุปจำนวนและมูลค่าครุภัณฑ์แยกตามหมวดหมู่และสถานะ ปกติ/จำหน่ายแล้ว',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(d.DECLINE_NAME,\'ไม่ระบุหมวด\') AS \'หมวดครุภัณฑ์\', SUM(a.STATUS_ID = \'1\') AS \'ใช้งานปกติ\', SUM(a.STATUS_ID = \'2\') AS \'จำหน่ายแล้ว\', COUNT(*) AS \'รวมทั้งหมด\', ROUND(SUM(a.PRICE_PER_UNIT),2) AS \'มูลค่าตามราคาซื้อ\' FROM asset_article a LEFT JOIN supplies_decline d ON d.DECLINE_ID = a.DECLINE_ID WHERE a.STATUS_DELETE = \'false\' GROUP BY a.DECLINE_ID, d.DECLINE_NAME ORDER BY COUNT(*) DESC LIMIT 30',
            ],
            [
                'question' => 'ครุภัณฑ์ที่ใช้งานปกติทั้งหมดกี่ชิ้น มูลค่ารวมเท่าไร',
                'db' => 'backoffice',
                'sql' => 'SELECT COUNT(*) AS \'จำนวนชิ้น\', ROUND(SUM(a.PRICE_PER_UNIT),2) AS \'มูลค่าตามราคาซื้อ (บาท)\' FROM asset_article a WHERE a.STATUS_ID = \'1\' AND a.STATUS_DELETE = \'false\' LIMIT 1',
            ],
            [
                'question' => '10 อันดับหน่วยงานที่ครอบครองครุภัณฑ์สถานะปกติมากที่สุด พร้อมมูลค่า',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(ds.HR_DEPARTMENT_SUB_SUB_NAME, NULLIF(a.DEP_SUB_SUB_NAME,\'\'), \'ไม่ระบุหน่วยงาน\') AS \'หน่วยงาน\', COUNT(*) AS \'จำนวนชิ้น\', ROUND(SUM(a.PRICE_PER_UNIT),2) AS \'มูลค่ารวม\' FROM asset_article a LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID WHERE a.STATUS_ID = \'1\' AND a.STATUS_DELETE = \'false\' GROUP BY ds.HR_DEPARTMENT_SUB_SUB_NAME, a.DEP_SUB_SUB_NAME ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'ครุภัณฑ์คอมพิวเตอร์ของงานเทคโนโลยีสารสนเทศ รายเครื่อง ยี่ห้อ รุ่น ปีที่ได้รับ',
                'db' => 'backoffice',
                'sql' => 'SELECT a.ARTICLE_NUM AS \'เลขครุภัณฑ์\', a.ARTICLE_NAME AS \'ชื่อครุภัณฑ์\', b.BRAND_NAME AS \'ยี่ห้อ\', m.MODEL_NAME AS \'รุ่น\', a.RECEIVE_DATE AS \'วันที่ได้รับ\', a.PRICE_PER_UNIT AS \'ราคา\', ds.HR_DEPARTMENT_SUB_SUB_NAME AS \'หน่วยงาน\' FROM asset_article a LEFT JOIN supplies_brand b ON b.BRAND_ID = CAST(a.BRAND_ID AS UNSIGNED) LEFT JOIN supplies_model m ON m.MODEL_ID = CAST(a.MODEL_ID AS UNSIGNED) LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID WHERE a.DECLINE_ID = \'18\' AND a.STATUS_ID = \'1\' AND a.STATUS_DELETE = \'false\' ORDER BY a.RECEIVE_DATE DESC LIMIT 50',
            ],
            [
                'question' => 'ค้นครุภัณฑ์จากชื่อ เช่น เครื่องวัดความดัน อยู่หน่วยงานไหน ราคาเท่าไร',
                'db' => 'backoffice',
                'sql' => 'SELECT a.ARTICLE_NUM AS \'เลขครุภัณฑ์\', a.ARTICLE_NAME AS \'ชื่อครุภัณฑ์\', a.SERIAL_NO AS \'Serial\', a.RECEIVE_DATE AS \'วันที่ได้รับ\', a.PRICE_PER_UNIT AS \'ราคา\', COALESCE(s.STATUS_NAME,\'ปกติ\') AS \'สถานะ\', COALESCE(ds.HR_DEPARTMENT_SUB_SUB_NAME, NULLIF(a.DEP_SUB_SUB_NAME,\'\'), \'ไม่ระบุ\') AS \'หน่วยงาน\' FROM asset_article a LEFT JOIN asset_status s ON s.STATUS_ID = CAST(a.STATUS_ID AS UNSIGNED) LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID WHERE a.STATUS_DELETE = \'false\' AND a.ARTICLE_NAME LIKE \'%เครื่องวัดความดัน%\' ORDER BY a.RECEIVE_DATE DESC LIMIT 50',
            ],
            [
                'question' => 'ครุภัณฑ์ที่ได้รับในปีงบประมาณนี้ รายการและมูลค่า แยกตามผู้ขาย',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(v.VENDOR_NAME,\'ไม่ระบุผู้ขาย\') AS \'ผู้ขาย/บริษัท\', COUNT(*) AS \'จำนวนชิ้น\', ROUND(SUM(a.PRICE_PER_UNIT),2) AS \'มูลค่ารวม\' FROM asset_article a LEFT JOIN supplies_vendor v ON v.VENDOR_ID = CAST(a.VENDOR_ID AS UNSIGNED) WHERE a.STATUS_DELETE = \'false\' AND a.RECEIVE_DATE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') GROUP BY a.VENDOR_ID, v.VENDOR_NAME ORDER BY SUM(a.PRICE_PER_UNIT) DESC LIMIT 20',
            ],
            [
                'question' => 'ครุภัณฑ์ที่ซื้อด้วยงบประมาณแต่ละประเภท ปีงบนี้ (เงินบำรุง งบลงทุน ฯลฯ)',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(g.BUDGET_NAME,\'ไม่ระบุงบ\') AS \'แหล่งงบประมาณ\', COUNT(*) AS \'จำนวนชิ้น\', ROUND(SUM(a.PRICE_PER_UNIT),2) AS \'มูลค่ารวม\' FROM asset_article a LEFT JOIN supplies_budget g ON g.BUDGET_ID = CAST(a.BUDGET_ID AS UNSIGNED) WHERE a.STATUS_DELETE = \'false\' AND a.RECEIVE_DATE BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') GROUP BY a.BUDGET_ID, g.BUDGET_NAME ORDER BY SUM(a.PRICE_PER_UNIT) DESC LIMIT 20',
            ],
            [
                'question' => 'ครุภัณฑ์ที่หมดประกันภายใน 180 วัน',
                'db' => 'backoffice',
                'sql' => 'SELECT a.ARTICLE_NUM AS \'เลขครุภัณฑ์\', a.ARTICLE_NAME AS \'ชื่อครุภัณฑ์\', a.INS_END_DATE AS \'วันสิ้นสุดประกัน\', COALESCE(ds.HR_DEPARTMENT_SUB_SUB_NAME,\'ไม่ระบุ\') AS \'หน่วยงาน\' FROM asset_article a LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID WHERE a.STATUS_DELETE = \'false\' AND a.STATUS_ID = \'1\' AND a.INS_END_DATE BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 180 DAY) ORDER BY a.INS_END_DATE LIMIT 50',
            ],
            [
                'question' => 'ค่าเสื่อมราคาและมูลค่าตามบัญชี (ราคาสุทธิ) ของครุภัณฑ์แต่ละหมวด ณ เดือนนี้',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(c.DECLINE_NAME,\'ไม่ระบุหมวด\') AS \'หมวดครุภัณฑ์\', COUNT(*) AS \'จำนวนชิ้น\', ROUND(SUM(CAST(d.DEP_PRICE AS DECIMAL(14,2))),2) AS \'ราคาทุน\', ROUND(SUM(CAST(d.DEP_CUMULATIVE AS DECIMAL(14,2))),2) AS \'ค่าเสื่อมสะสม\', ROUND(SUM(CAST(d.DEP_VALUE AS DECIMAL(14,2))),2) AS \'มูลค่าสุทธิตามบัญชี\' FROM asset_depreciate d INNER JOIN asset_article a ON a.ARTICLE_ID = d.DEP_ASSET_ID LEFT JOIN supplies_decline c ON c.DECLINE_ID = a.DECLINE_ID WHERE d.STATUS_DELETE = \'false\' AND d.DEP_YEAR = YEAR(CURDATE()) + 543 AND d.DEP_MONTH = DATE_FORMAT(CURDATE(),\'%m\') AND a.STATUS_ID = \'1\' AND a.STATUS_DELETE = \'false\' GROUP BY a.DECLINE_ID, c.DECLINE_NAME ORDER BY SUM(CAST(d.DEP_VALUE AS DECIMAL(14,2))) DESC LIMIT 30',
            ],
            [
                'question' => 'ค่าเสื่อมราคาของครุภัณฑ์เลขครุภัณฑ์หนึ่งรายเดือน',
                'db' => 'backoffice',
                'sql' => 'SELECT d.DEP_YEAR AS \'ปี พ.ศ.\', d.DEP_MONTH AS \'เดือน\', CAST(d.DEP_DEPRECIATE AS DECIMAL(14,2)) AS \'ค่าเสื่อมเดือนนี้\', CAST(d.DEP_CUMULATIVE AS DECIMAL(14,2)) AS \'ค่าเสื่อมสะสม\', CAST(d.DEP_VALUE AS DECIMAL(14,2)) AS \'มูลค่าสุทธิ\' FROM asset_depreciate d INNER JOIN asset_article a ON a.ARTICLE_ID = d.DEP_ASSET_ID WHERE a.ARTICLE_NUM = \'6530-001-0021/15\' AND d.STATUS_DELETE = \'false\' AND d.DEP_YEAR BETWEEN YEAR(CURDATE()) + 543 AND YEAR(CURDATE()) + 544 ORDER BY d.DEP_YEAR, d.DEP_MONTH LIMIT 24',
            ],
            [
                'question' => 'ทะเบียนแทงจำหน่าย ปีงบประมาณนี้ แยกตามประเภทการจำหน่าย',
                'db' => 'backoffice',
                'sql' => 'SELECT CASE x.dispose_type WHEN \'dispose\' THEN \'จำหน่าย (ชำรุด/เสื่อมสภาพ)\' WHEN \'wait_sold\' THEN \'รอขาย/ขายทอดตลาด\' WHEN \'sold\' THEN \'ขายแล้ว\' ELSE x.dispose_type END AS \'ประเภท\', CASE x.dispose_status WHEN \'disposed\' THEN \'จำหน่ายแล้ว\' WHEN \'wait_disposed\' THEN \'รอจำหน่าย\' ELSE x.dispose_status END AS \'สถานะ\', COUNT(*) AS \'จำนวนรายการ\' FROM asset_dispose x WHERE COALESCE(x.dispose_date, DATE(x.created_at)) BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,\'-10-01\') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),\'-09-30\') GROUP BY x.dispose_type, x.dispose_status ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'ครุภัณฑ์ที่รอจำหน่าย รายการและหน่วยงาน',
                'db' => 'backoffice',
                'sql' => 'SELECT x.asset_num AS \'เลขครุภัณฑ์\', x.asset_name AS \'ชื่อครุภัณฑ์\', a.RECEIVE_DATE AS \'วันที่ได้รับ\', a.PRICE_PER_UNIT AS \'ราคา\', COALESCE(ds.HR_DEPARTMENT_SUB_SUB_NAME,\'ไม่ระบุ\') AS \'หน่วยงาน\' FROM asset_dispose x LEFT JOIN asset_article a ON a.ARTICLE_ID = x.asset_id LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID WHERE x.dispose_status = \'wait_disposed\' ORDER BY x.created_at DESC LIMIT 50',
            ],
            [
                'question' => 'ครุภัณฑ์คอมพิวเตอร์ที่ติดตั้ง Windows 11 กี่เครื่อง และมีโปรแกรมอะไรบ้าง',
                'db' => 'backoffice',
                'sql' => 'SELECT l.CARE_LIST_NAME AS \'ซอฟต์แวร์\', COUNT(DISTINCT l.ARTICLE_ID) AS \'จำนวนเครื่อง\' FROM asset_care_list l INNER JOIN asset_article a ON a.ARTICLE_ID = CAST(l.ARTICLE_ID AS UNSIGNED) WHERE a.DECLINE_ID = \'18\' AND a.STATUS_DELETE = \'false\' AND (l.CARE_LIST_NAME LIKE \'OS_%\' OR l.CARE_LIST_NAME LIKE \'Office_%\' OR l.CARE_LIST_NAME LIKE \'Antivirus_%\' OR l.CARE_LIST_NAME LIKE \'Hos_%\') GROUP BY l.CARE_LIST_NAME ORDER BY COUNT(DISTINCT l.ARTICLE_ID) DESC LIMIT 30',
            ],
            [
                'question' => 'สรุปการแจ้งซ่อมทั่วไปปีงบประมาณนี้ แยกตามสถานะ',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(s.STATUS_NAME_TH, r.REPAIR_STATUS) AS \'สถานะ\', COUNT(*) AS \'จำนวนใบแจ้งซ่อม\' FROM informrepair_index r LEFT JOIN informrepair_status s ON s.STATUS_NAME = r.REPAIR_STATUS WHERE r.YEAR_ID = (YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))+543) GROUP BY r.REPAIR_STATUS, s.STATUS_NAME_TH ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'ครุภัณฑ์/รายการที่แจ้งซ่อมบ่อยที่สุดปีงบประมาณที่แล้ว 10 อันดับ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.REPAIR_NAME AS \'รายการที่แจ้งซ่อม\', COUNT(*) AS \'จำนวนครั้ง\' FROM informrepair_index r WHERE r.YEAR_ID = (YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))+543) - 1 AND r.REPAIR_STATUS <> \'CANCEL\' GROUP BY r.REPAIR_NAME ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'ใบแจ้งซ่อมที่ยังค้างอยู่ (ยังไม่ซ่อมเสร็จ) รายละเอียด',
                'db' => 'backoffice',
                'sql' => 'SELECT r.REPAIR_ID AS \'เลขที่แจ้งซ่อม\', r.REPAIR_NAME AS \'รายการ\', r.SYMPTOM AS \'อาการ\', r.DATE_TIME_REQUEST AS \'วันที่แจ้ง\', COALESCE(s.STATUS_NAME_TH, r.REPAIR_STATUS) AS \'สถานะ\', NULLIF(r.TECH_REPAIR_NAME,\'\') AS \'ช่างผู้รับผิดชอบ\' FROM informrepair_index r LEFT JOIN informrepair_status s ON s.STATUS_NAME = r.REPAIR_STATUS WHERE r.REPAIR_STATUS IN (\'REQUEST\',\'RECEIVE\',\'PENDING\',\'OUTSIDE\') AND r.REPAIR_STATUS_SUB <> \'SUCCESS\' AND r.DATE_TIME_REQUEST <= NOW() ORDER BY r.DATE_TIME_REQUEST DESC LIMIT 50',
            ],
            [
                'question' => 'ช่างแต่ละคนรับงานซ่อมทั่วไปกี่งาน ปีงบนี้ ซ่อมเสร็จกี่งาน',
                'db' => 'backoffice',
                'sql' => 'SELECT NULLIF(r.TECH_REPAIR_NAME,\'\') AS \'ช่าง\', COUNT(*) AS \'งานที่รับ\', SUM(r.REPAIR_STATUS = \'SUCCESS\') AS \'ซ่อมเสร็จ\' FROM informrepair_index r WHERE r.YEAR_ID = (YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))+543) AND r.TECH_REPAIR_NAME <> \'\' GROUP BY r.TECH_REPAIR_NAME ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'สรุปการแจ้งซ่อมคอมพิวเตอร์ปีงบประมาณนี้ แยกตามสถานะ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.REPAIR_STATUS AS \'สถานะซ่อม (รหัส)\', COUNT(*) AS \'จำนวนใบแจ้งซ่อม\' FROM informcom_repair r WHERE r.YEAR_ID = (YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))+543) GROUP BY r.REPAIR_STATUS ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'ซ่อมเครื่องมือแพทย์ (ศูนย์เครื่องมือแพทย์) ปีงบประมาณนี้ แยกตามสถานะ',
                'db' => 'backoffice',
                'sql' => 'SELECT r.REPAIR_STATUS AS \'สถานะซ่อม (รหัส)\', COUNT(*) AS \'จำนวนใบแจ้งซ่อม\' FROM asset_care_repair r WHERE r.YEAR_ID = (YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))+543) GROUP BY r.REPAIR_STATUS ORDER BY COUNT(*) DESC LIMIT 20',
            ],
            [
                'question' => 'ครุภัณฑ์แยกตามสถานที่ตั้ง (อาคาร/ห้อง) 10 อันดับ',
                'db' => 'backoffice',
                'sql' => 'SELECT COALESCE(l.LOCATION_NAME,\'ไม่ระบุสถานที่\') AS \'สถานที่\', COUNT(*) AS \'จำนวนชิ้น\', ROUND(SUM(a.PRICE_PER_UNIT),2) AS \'มูลค่ารวม\' FROM asset_article a LEFT JOIN supplies_location l ON l.LOCATION_ID = CAST(a.LOCATION_ID AS UNSIGNED) WHERE a.STATUS_ID = \'1\' AND a.STATUS_DELETE = \'false\' GROUP BY a.LOCATION_ID, l.LOCATION_NAME ORDER BY COUNT(*) DESC LIMIT 10',
            ],
            [
                'question' => 'ครุภัณฑ์คอมพิวเตอร์ที่ใช้งานมานานเกิน 5 ปี (ควรพิจารณาเปลี่ยน)',
                'db' => 'backoffice',
                'sql' => 'SELECT a.ARTICLE_NUM AS \'เลขครุภัณฑ์\', a.ARTICLE_NAME AS \'ชื่อครุภัณฑ์\', a.RECEIVE_DATE AS \'วันที่ได้รับ\', TIMESTAMPDIFF(YEAR, a.RECEIVE_DATE, CURDATE()) AS \'อายุการใช้งาน (ปี)\', COALESCE(ds.HR_DEPARTMENT_SUB_SUB_NAME,\'ไม่ระบุ\') AS \'หน่วยงาน\' FROM asset_article a LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID WHERE a.DECLINE_ID = \'18\' AND a.STATUS_ID = \'1\' AND a.STATUS_DELETE = \'false\' AND a.RECEIVE_DATE <= DATE_SUB(CURDATE(), INTERVAL 5 YEAR) ORDER BY a.RECEIVE_DATE LIMIT 50',
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'ขอดูรายการครุภัณฑ์ของหน่วยงานนี้แบบรายชิ้น',
            'มูลค่าสุทธิตามบัญชีของครุภัณฑ์แต่ละหมวด',
            'ใบแจ้งซ่อมที่ยังค้างอยู่',
            'ครุภัณฑ์ที่หมดประกันภายใน 180 วัน',
        ];
    }
}
