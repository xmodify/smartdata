<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\HosxpContextService;

class DashboardAgent extends AbstractModuleAgent
{
    public function code(): string
    {
        return 'dashboard';
    }

    protected function defaultName(): string
    {
        return 'ศูนย์รวม Dashboard / จอแสดงผล';
    }

    protected function defaultShortName(): string
    {
        return 'Dashboards';
    }

    protected function defaultEntryRoute(): ?string
    {
        return 'dashboard.hub';
    }

    protected function defaultAccentColor(): string
    {
        return '#7c3aed';
    }

    protected function defaultIcon(): string
    {
        return 'fas fa-tv';
    }

    protected function defaultTargetDb(): ?string
    {
        return 'hosxp';
    }

    public function allowedTables(): array
    {
        return [
            'ipt', 'an_stat', 'iptadm', 'ipt_doctor_diag', 'ward', 'doctor',
            'oapp', 'clinic', 'ovst', 'vn_stat', 'kskdepartment', 'patient', 'pttype',
            'er_regist', 'er_emergency_type',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำศูนย์รวม Dashboard และจอมอนิเตอร์ของโรงพยาบาล เชี่ยวชาญการติดตามผู้ป่วยในรอสรุป Chart ตารางนัดหมายผู้ป่วย (OAPP) สถานการณ์เตียง และตัวชี้วัดหน้างานแบบเรียลไทม์';
    }

    protected function uiSubtitle(): string
    {
        return 'จอมอนิเตอร์เรียลไทม์ • รอสรุป Chart • ตารางนัดหมาย OAPP';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำศูนย์รวม Dashboard พร้อมตรวจสอบยอดผู้ป่วยในรอแพทย์สรุป Chart, ตารางนัดหมายผู้ป่วยวันนี้/สัปดาห์นี้ และสถานการณ์ครองเตียงแบบเรียลไทม์ครับ';
    }

    protected function uiPlaceholder(): string
    {
        return 'ถามยอดรอสรุป Chart, นัดหมายวันนี้, หรือสถานะเตียงรายวอร์ด...';
    }

    protected function uiQuickPrompts(): array
    {
        return [
            [
                'icon' => '📄',
                'label' => 'ยอดผู้ป่วยในรอแพทย์สรุป Chart แยกตามแพทย์',
                'prompt' => 'สรุปจำนวนชาร์ตผู้ป่วยในที่จำหน่ายแล้วและยังรอแพทย์สรุป Chart เดือนนี้ แยกตามแพทย์เจ้าของไข้',
                'mode' => 'smart',
            ],
            [
                'icon' => '📅',
                'label' => 'จำนวนผู้ป่วยนัดหมาย (OAPP) วันนี้แยกตามคลินิก',
                'prompt' => 'สรุปจำนวนผู้ป่วยนัดหมายวันนี้ แยกตามคลินิก',
                'mode' => 'smart',
            ],
            [
                'icon' => '🛏️',
                'label' => 'สถานการณ์ครองเตียง IPD ปัจจุบันรายวอร์ด',
                'prompt' => 'สรุปจำนวนผู้ป่วยในที่กำลังครองเตียงตอนนี้ แยกตามหอผู้ป่วยเทียบกับจำนวนเตียงทั้งหมด',
                'mode' => 'smart',
            ],
            [
                'icon' => '⏱️',
                'label' => 'สรุปยอดผู้มารับบริการวันนี้ (OPD/ER/IPD)',
                'prompt' => 'สรุปยอดผู้ป่วยนอก (OPD) วันนี้แยกตามแผนกตรวจ',
                'mode' => 'smart',
            ],
        ];
    }

    public function domainKeywords(): array
    {
        return [
            'dashboard' => 4,
            'จอมอนิเตอร์' => 4,
            'รอสรุปชาร์ต' => 5,
            'รอสรุป chart' => 5,
            'สรุปชาร์ต' => 4,
            'สรุป chart' => 4,
            'dchsummary' => 5,
            'ตารางนัดหมาย' => 4,
            'ใบนัด' => 3,
            'oapp' => 4,
            'นัดหมายผู้ป่วย' => 4,
            'backup hosxp' => 4,
            'สถานะ backup' => 4,
            'ครองเตียง' => 2,
            'วอร์ด' => 1,
        ];
    }

    public function sqlKeywords(): array
    {
        return ['ชาร์ต', 'chart', 'สรุปชาร์ต', 'นัด', 'ใบนัด', 'นัดหมาย', 'oapp', 'ครองเตียง', 'วอร์ด', 'เตียง', 'วันนี้'];
    }

    protected function capabilitiesSummary(): string
    {
        return "- ตรวจสอบยอดผู้ป่วยในรอแพทย์สรุป Chart (`ipt_doctor_diag`) แยกตามแพทย์/หอผู้ป่วย\n"
            . "- ตรวจสอบตารางนัดหมายผู้ป่วย (`oapp`) วันนี้หรือช่วงวันที่ระบุ แยกตามคลินิก/แพทย์\n"
            . "- ติดตามสถานการณ์ผู้ป่วยกำลังครองเตียงและผู้รับบริการหน้างานวันนี้";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(HosxpContextService::class)->getSchemaForDomain('dashboard', $question);
    }

    public function liveContext(string $question): ?array
    {
        return app(HosxpContextService::class)->getContext($question);
    }

    public function sqlExamples(): array
    {
        return [
            [
                'question' => 'ยอดผู้ป่วยนัดหมายวันนี้ แยกตามคลินิก',
                'db' => 'hosxp',
                'sql' => "SELECT COALESCE(c.name, o.clinic, 'ไม่ระบุคลินิก') AS 'คลินิก', COUNT(*) AS 'จำนวนผู้นัดหมาย' FROM oapp o LEFT JOIN clinic c ON c.clinic = o.clinic WHERE o.nextdate = CURDATE() GROUP BY o.clinic, c.name ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'จำนวนชาร์ตผู้ป่วยในที่รอแพทย์สรุปในเดือนนี้ แยกตามหอผู้ป่วย',
                'db' => 'hosxp',
                'sql' => "SELECT COALESCE(w.name, i.ward) AS 'หอผู้ป่วย', COUNT(DISTINCT i.an) AS 'จำนวนชาร์ตรอสรุป' FROM ipt i LEFT JOIN ward w ON w.ward = i.ward WHERE i.dchdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) AND NOT EXISTS (SELECT 1 FROM ipt_doctor_diag idd WHERE idd.an = i.an AND idd.diag_text <> '') GROUP BY i.ward, w.name ORDER BY COUNT(DISTINCT i.an) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        return [
            'ยอดผู้ป่วยนัดหมายพรุ่งนี้แยกตามคลินิก',
            'จำนวนชาร์ตผู้ป่วยในที่รอ Audit เดือนนี้',
            'อัตราครองเตียงปัจจุบันแยกตามหอผู้ป่วย',
        ];
    }
}
