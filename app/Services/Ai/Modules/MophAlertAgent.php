<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\SmartdataContextService;

class MophAlertAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'moph_alert';
    }

    protected function defaultName(): string
    {
        return 'ระบบแจ้งเตือนบุคลากร (MOPH Alert)';
    }

    protected function defaultShortName(): string
    {
        return 'MOPH Alert';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'mophalert.hrd.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#16a34a';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-bell';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'mysql';
    }

    public function allowedTables(): array
    {
        // Only the notification send history table — never expose moph_alert credentials/secrets!
        return ['moph_alert_detail'];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบแจ้งเตือนบุคลากร (MOPH Alert) เชี่ยวชาญการช่วยร่างข้อความประกาศ/แจ้งเตือนถึงบุคลากรให้กระชับ ชัดเจน เป็นทางการ อ่านง่ายบนมือถือ และช่วยตรวจสอบสถิติประวัติการส่งแจ้งเตือน';
    }

    protected function uiSubtitle(): string
    {
        return 'ร่างข้อความประกาศ MOPH Alert • ประวัติการส่งแจ้งเตือน';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำระบบ MOPH Alert พร้อมช่วยร่างข้อความประกาศ/แจ้งเตือนบุคลากรให้กระชับ อ่านง่ายบนมือถือ และช่วยสรุปประวัติการส่งแจ้งเตือนย้อนหลังครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ให้ดองกี้ช่วยร่างข้อความประกาศ หรือถามสถิติประวัติการส่ง MOPH Alert...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '✍️',
                'label' => 'ช่วยร่างข้อความแจ้งเตือนประชุมประจำเดือน',
                'prompt' => 'ช่วยร่างข้อความแจ้งเตือนบุคลากรผ่าน MOPH Alert เรื่อง ขอเชิญประชุมประจำเดือนโรงพยาบาล ให้กระชับ ชัดเจน อ่านง่ายบนมือถือ',
                'mode' => 'general',
            ],
            [
                'icon' => '🚨',
                'label' => 'ช่วยร่างประกาศแจ้งเตือนด่วน / ซ้อมแผนอัคคีภัย',
                'prompt' => 'ช่วยร่างข้อความประกาศแจ้งเตือนด่วนสำหรับบุคลากรโรงพยาบาล เรื่อง การซ้อมแผนอัคคีภัยและการอพยพเคลื่อนย้ายผู้ป่วย',
                'mode' => 'general',
            ],
            [
                'icon' => '📊',
                'label' => 'สรุปสถิติการส่งแจ้งเตือน MOPH Alert เดือนนี้',
                'prompt' => 'สรุปจำนวนครั้งการส่งแจ้งเตือน MOPH Alert และจำนวนผู้รับรวมทั้งหมดในเดือนนี้ แยกตามสถานะการส่ง',
                'mode' => 'smart',
            ],
            [
                'icon' => '🕒',
                'label' => 'ดูประวัติการส่งแจ้งเตือนล่าสุด 10 รายการ',
                'prompt' => 'ขอดูประวัติการส่งแจ้งเตือน MOPH Alert ล่าสุด 10 รายการ แสดงหัวข้อ จำนวนผู้รับ สถานะ และวันเวลาส่ง',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'moph alert' => 5,
            'mophalert' => 5,
            'แจ้งเตือนบุคลากร' => 5,
            'ส่งแจ้งเตือน' => 5,
            'ประวัติการส่งแจ้งเตือน' => 5,
            'ประวัติการส่ง' => 3,
            'ร่างข้อความ' => 5,
            'ร่างประกาศ' => 5,
            'ข้อความประกาศ' => 4,
            'moph_alert_detail' => 5,
            'ผู้รับแจ้งเตือน' => 4,
        ];
    }

    public function sqlKeywords(): array
    {
        return ['ประวัติการส่ง', 'ประวัติส่ง', 'ส่งแจ้งเตือน', 'สถิติการส่ง', 'กี่ครั้ง', 'จำนวนผู้รับ', 'ล่าสุด', 'สถานะการส่ง'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ช่วยร่างและเกลาข้อความประกาศ/แจ้งเตือนบุคลากรผ่าน MOPH Alert (เช่น นัดประชุม, แจ้งเวียนด่วน, ปิดปรับปรุงระบบ, กิจกรรม รพ.)\n"
            . "- สรุปสถิติและตรวจสอบประวัติการส่งแจ้งเตือน (`moph_alert_detail`) ย้อนหลัง แยกตามสถานะและจำนวนผู้รับ\n"
            . "- สืบค้นแนวทาง/ระเบียบการสื่อสารภายในองค์กรจากคลังความรู้ RAG";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(SmartdataContextService::class)->getSchemaForDomain('moph_alert', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนครั้งการส่งแจ้งเตือน MOPH Alert และจำนวนผู้รับรวมในเดือนนี้ แยกตามสถานะ',
                'db' => 'mysql',
                'sql' => "SELECT COALESCE(status, 'unknown') AS 'สถานะการส่ง', COUNT(*) AS 'จำนวนครั้งที่ส่ง', SUM(COALESCE(recipient_count, 0)) AS 'ผู้รับรวม' FROM moph_alert_detail WHERE created_at BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01 00:00:00') AND CONCAT(LAST_DAY(CURDATE()), ' 23:59:59') GROUP BY status ORDER BY COUNT(*) DESC LIMIT 10",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'สรุปจำนวนการส่งแจ้งเตือน MOPH Alert รายเดือนในปีนี้',
            'รายการแจ้งเตือนที่ส่งไม่สำเร็จล่าสุด (ถ้ามี)',
            'ช่วยร่างข้อความแจ้งเตือนการอบรม/ประชุมให้กระชับขึ้น',
        ];
    }
}
