<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;

class HrPayrollAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'hr_payroll';
    }

    protected function defaultName(): string
    {
        return 'บุคลากรและการเงิน';
    }

    protected function defaultShortName(): string
    {
        return 'บุคลากร-การเงิน';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'backoffice.hrd.index';
    }

    protected function defaultAccentColor(): string
    {
        return '#059669';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-users-gear';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'backoffice';
    }

    public function allowedTables(): array
    {
        return [
            'hrd_person', 'hrd_person_type', 'hrd_position', 'hrd_department',
            'hrd_department_sub', 'hrd_department_sub_sub', 'hrd_status', 'hrd_prefix',
            'checkin_device_time_attendance', 'gleave_register', 'gleave_over', 'gleave_type',
            'salary_all',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลบุคลากรและการเงินของโรงพยาบาล เชี่ยวชาญด้านข้อมูลกำลังคน (HRD) ประเภทการจ้าง ตำแหน่งสายงาน การลงเวลาสแกนนิ้ว/ใบหน้า ประวัติการลา และบัญชีเงินเดือน/ค่าตอบแทน';
    }

    protected function uiSubtitle(): string
    {
        return 'กำลังคน HRD • การลงเวลา • ประวัติการลา • เงินเดือน';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำโมดูลบุคลากรและการเงิน พร้อมสรุปกำลังคนแยกกลุ่มงาน/ตำแหน่ง/ประเภทการจ้าง, ตรวจสอบสถิติการลงเวลาปฏิบัติงาน, วันลา และภาพรวมเงินเดือน-ค่าตอบแทนครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามจำนวนบุคลากรแยกกลุ่มงาน, การลงเวลา, สถิติการลา หรือเงินเดือน...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '👥',
                'label' => 'สรุปจำนวนบุคลากรแยกตามกลุ่มงาน',
                'prompt' => 'ขอสรุปจำนวนบุคลากรที่ปฏิบัติงานปกติในโรงพยาบาล แยกตามกลุ่มงาน',
                'mode' => 'smart',
            ],
            [
                'icon' => '🪪',
                'label' => 'กราฟบุคลากรแยกตามประเภทการจ้าง',
                'prompt' => 'ขอกราฟสรุปจำนวนบุคลากรที่ปฏิบัติงานปกติ แยกตามประเภทบุคลากร (ข้าราชการ/พกส./ลูกจ้าง)',
                'mode' => 'smart',
            ],
            [
                'icon' => '🩺',
                'label' => '10 อันดับตำแหน่งสายงานที่มีบุคลากรมากที่สุด',
                'prompt' => '10 อันดับตำแหน่งสายงานที่มีจำนวนบุคลากรปฏิบัติงานปกติมากที่สุด',
                'mode' => 'smart',
            ],
            [
                'icon' => '🗓️',
                'label' => 'สรุปสถิติการลาแยกตามประเภทการลาปีงบนี้',
                'prompt' => 'สรุปจำนวนครั้งและจำนวนวันลาของบุคลากรในปีงบประมาณนี้ แยกตามประเภทวันลา',
                'mode' => 'smart',
            ],
            [
                'icon' => '💰',
                'label' => 'สรุปยอดรับสุทธิเงินเดือน-ค่าตอบแทนรายเดือน',
                'prompt' => 'สรุปยอดรวมเงินเดือนและค่าตอบแทนสุทธิในปีงบประมาณนี้ แยกตามเดือน',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'บุคลากร' => 4,
            'กำลังคน' => 4,
            'เจ้าหน้าที่' => 3,
            'พนักงาน' => 3,
            'hrd' => 4,
            'hrd_person' => 5,
            'เงินเดือน' => 5,
            'ค่าตอบแทน' => 4,
            'salary' => 5,
            'ลงเวลา' => 4,
            'สแกนนิ้ว' => 4,
            'สแกนหน้า' => 4,
            'เข้างาน' => 3,
            'วันลา' => 4,
            'ใบลา' => 4,
            'ลาป่วย' => 4,
            'ลากิจ' => 4,
            'ลาพักผ่อน' => 4,
            'ประเภทบุคลากร' => 4,
            'ตำแหน่งสายงาน' => 4,
            'กลุ่มงาน' => 2,
            'เกษียณ' => 3,
            'ข้าราชการ' => 3,
            'พกส' => 3,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'บุคลากร', 'เจ้าหน้าที่', 'พนักงาน', 'กลุ่มงาน', 'ตำแหน่ง', 'ประเภทบุคลากร',
            'เงินเดือน', 'ค่าตอบแทน', 'ลงเวลา', 'สแกนนิ้ว', 'วันลา', 'ลาป่วย', 'ลากิจ', 'ลาพักผ่อน', 'เกษียณ',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปจำนวนและโครงสร้างกำลังคน (แยกตามกลุ่มงาน, ตำแหน่งสายงาน, ประเภทบุคลากร, สถานะการทำงาน)\n"
            . "- ตรวจสอบสถิติการลงเวลาปฏิบัติงาน (`checkin_device_time_attendance`)\n"
            . "- วิเคราะห์สถิติการลาแยกตามประเภทการลา (`gleave_register`, `gleave_over`)\n"
            . "- สรุปภาพรวมบัญชีเงินเดือนและค่าตอบแทน (`salary_all`)";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(BackofficeContextService::class)->getSchemaForDomain('hr_payroll', $question);
    }

    public function liveContext(string $question): ?array
    {
        return app(BackofficeContextService::class)->getContextForDomain('hr_payroll', $question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'สรุปจำนวนบุคลากรที่ปฏิบัติงานปกติ แยกตามกลุ่มงาน',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(d.HR_DEPARTMENT_NAME, 'ไม่ระบุกลุ่มงาน') AS 'กลุ่มงาน', COUNT(*) AS 'จำนวนบุคลากร' FROM hrd_person p LEFT JOIN hrd_department d ON d.HR_DEPARTMENT_ID = p.HR_DEPARTMENT_ID WHERE p.HR_STATUS_ID = 1 GROUP BY p.HR_DEPARTMENT_ID, d.HR_DEPARTMENT_NAME ORDER BY COUNT(*) DESC LIMIT 30",
            ],
            [
                'question' => 'สรุปจำนวนบุคลากรแยกตามประเภทการจ้างงาน',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(t.HR_PERSON_TYPE_NAME, 'ไม่ระบุประเภท') AS 'ประเภทบุคลากร', COUNT(*) AS 'จำนวนคน' FROM hrd_person p LEFT JOIN hrd_person_type t ON t.HR_PERSON_TYPE_ID = p.HR_PERSON_TYPE_ID WHERE p.HR_STATUS_ID = 1 GROUP BY p.HR_PERSON_TYPE_ID, t.HR_PERSON_TYPE_NAME ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'สถิติการลาแยกตามประเภทการลาในปีนี้',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(lt.LEAVE_TYPE_NAME, 'ไม่ระบุประเภท') AS 'ประเภทการลา', COUNT(*) AS 'จำนวนครั้ง', ROUND(SUM(r.LEAVE_DAYS), 1) AS 'รวมวันลา' FROM gleave_register r LEFT JOIN gleave_type lt ON lt.LEAVE_TYPE_ID = r.LEAVE_TYPE_ID WHERE r.LEAVE_DATE_BEGIN BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01') AND DATE_FORMAT(CURDATE(), '%Y-12-31') GROUP BY r.LEAVE_TYPE_ID, lt.LEAVE_TYPE_NAME ORDER BY SUM(r.LEAVE_DAYS) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'สรุปจำนวนบุคลากรแยกตามประเภทการจ้างงาน',
            'สถิติวันลาแยกตามประเภทการลาในปีงบประมาณนี้',
            'รายชื่อกลุ่มงานที่มีบุคลากรมากที่สุด 10 อันดับ',
        ];
    }
}
