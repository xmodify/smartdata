<?php

namespace App\Services\Ai\Modules;

use App\Services\Ai\Context\BackofficeContextService;

class HrPayrollAgent extends AbstractModuleAgent
{
    /** เกณฑ์ของ รพ.: สแกนเข้าช้ากว่าเวลาเริ่มเวรเกินกี่นาที จึงนับว่ามาสาย (เวรเช้า 08:00 = สายเมื่อ 08:31 เป็นต้นไป) */
    private const LATE_GRACE_MINUTES = 30;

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
            // ทะเบียนบุคลากร
            'hrd_person', 'hrd_person_type', 'hrd_position', 'hrd_department',
            'hrd_department_sub', 'hrd_department_sub_sub', 'hrd_status', 'hrd_prefix',
            'hrd_tr_train_spacial',
            // ตารางเวร + การลงเวลา
            'shift_schedule', 'shift_schedule_summary', 'shift_schedule_exchange', 'shift_schedule_exchange_status',
            'shift_schedule_allocate',
            'operate_job', 'checkin_shift_summary', 'checkin_device_time_attendance',
            // การลา
            'gleave_register', 'gleave_over', 'gleave_type', 'gleave_status',
            // เงินเดือน (ภาพรวมเท่านั้น — คอลัมน์รายบุคคลถูกบล็อกโดย sensitive_columns)
            'salary_all', 'salary_all_receive', 'salary_all_pay',
        ];
    }

    protected function defaultPersona(): string
    {
        return 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลบุคลากรและการเงินของโรงพยาบาล เชี่ยวชาญด้านข้อมูลกำลังคน (HRD) ประเภทการจ้าง ตำแหน่งสายงาน ตารางเวร/การแลกเวร การลงเวลาสแกนนิ้ว/ใบหน้า ประวัติการลา การอบรม และภาพรวมเงินเดือน/ค่าตอบแทน (ไม่เปิดเผยเงินเดือนรายบุคคลและข้อมูลส่วนบุคคล)';
    }

    protected function uiSubtitle(): string
    {
        return 'กำลังคน HRD • ตารางเวร • การลงเวลา • การลา • ภาพรวมเงินเดือน';
    }

    protected function uiWelcomeDesc(): string
    {
        return 'ผู้ช่วย AI ประจำโมดูลบุคลากรและการเงิน พร้อมสรุปกำลังคนแยกกลุ่มงาน/ตำแหน่ง/ประเภทการจ้าง, ดูตารางเวรและการแลกเวร, ตรวจสอบการลงเวลา, วันลา และภาพรวมเงินเดือน-ค่าตอบแทน (ไม่แสดงรายบุคคล) ครับ';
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
                'icon' => '🌙',
                'label' => 'จำนวนคนอยู่เวรวันนี้ แยกตามเวร',
                'prompt' => 'วันนี้มีบุคลากรอยู่เวรกี่คน แยกตามชนิดเวร (เช้า/บ่าย/ดึก)',
                'mode' => 'smart',
            ],
            [
                'icon' => '🔁',
                'label' => 'สถิติการแลกเวรเดือนนี้',
                'prompt' => 'สรุปจำนวนคำขอแลกเวรเดือนนี้ แยกตามสถานะ',
                'mode' => 'smart',
            ],
            [
                'icon' => '⏱️',
                'label' => 'เวรที่ไม่มีการสแกนเข้า/ออก เดือนนี้',
                'prompt' => 'เดือนนี้มีเวรที่ไม่มีการสแกนเข้าหรือสแกนออกกี่เวร แยกตามหน่วยงาน 15 อันดับแรก',
                'mode' => 'smart',
            ],
            [
                'icon' => '🎓',
                'label' => 'บุคลากรที่จะเกษียณในปีงบนี้',
                'prompt' => 'ใครจะเกษียณอายุราชการสิ้นปีงบประมาณนี้ แสดงชื่อ ตำแหน่ง และกลุ่มงาน',
                'mode' => 'smart',
            ],
            [
                'icon' => '✅',
                'label' => 'บุคลากรที่ข้อมูลทะเบียนยังไม่ครบ',
                'prompt' => 'มีบุคลากรที่ปฏิบัติงานอยู่แต่ข้อมูลทะเบียนยังไม่ครบ (ตำแหน่ง กลุ่มงาน วันเริ่มงาน) กี่คน และเป็นใครบ้าง',
                'mode' => 'smart',
            ],
            [
                'icon' => '💰',
                'label' => 'ภาพรวมยอดเบิกจ่ายเงินเดือน-ค่าตอบแทนรายเดือน',
                'prompt' => 'สรุปยอดรวมเงินเดือนและค่าตอบแทนที่เบิกจ่ายในปีงบประมาณนี้ แยกตามเดือน (ภาพรวม ไม่ระบุรายบุคคล)',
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
            'เวร' => 4,
            'ตารางเวร' => 5,
            'อยู่เวร' => 5,
            'แลกเวร' => 5,
            'เวรดึก' => 4,
            'เวรเช้า' => 4,
            'เวรบ่าย' => 4,
            'อบรม' => 3,
            'ไม่ได้สแกน' => 4,
            'ลืมสแกน' => 4,
            'มาสาย' => 4,
            'ข้อมูลครบ' => 3,
            'operate_job' => 4,
            'shift_schedule' => 5,
        ];
    }

    public function sqlKeywords(): array
    {
        return [
            'บุคลากร', 'เจ้าหน้าที่', 'พนักงาน', 'กลุ่มงาน', 'ตำแหน่ง', 'ประเภทบุคลากร',
            'เงินเดือน', 'ค่าตอบแทน', 'ลงเวลา', 'สแกนนิ้ว', 'วันลา', 'ลาป่วย', 'ลากิจ', 'ลาพักผ่อน', 'เกษียณ',
            'เวร', 'ตารางเวร', 'แลกเวร', 'อยู่เวร', 'สแกน', 'อบรม', 'ข้อมูลครบ',
            'หน่วยงาน', 'แผนก', 'ใครลา', 'เข้างาน', 'มาสาย',
        ];
    }

    protected function capabilitiesSummary(): string
    {
        return "- สรุปจำนวนและโครงสร้างกำลังคน (แยกตามกลุ่มงาน, ตำแหน่งสายงาน, ประเภทบุคลากร, สถานะการทำงาน) และผู้ที่จะเกษียณในปีงบ\n"
            . "- ตรวจความครบถ้วนของทะเบียนบุคลากร (ตำแหน่ง/กลุ่มงาน/วันเริ่มงาน) โดยไม่แสดงข้อมูลส่วนบุคคล\n"
            . "- ตารางเวร: ใครอยู่เวรวัน/ชนิดเวรใด (`shift_schedule_summary`, `operate_job`), สถานะตารางเวรรายเดือน (`shift_schedule`), สถิติแลกเวร (`shift_schedule_exchange`)\n"
            . "- การลงเวลา: เวรที่ไม่มีสแกนเข้า/ออก (`checkin_shift_summary`) และภาพรวมการสแกนดิบ (`checkin_device_time_attendance`)\n"
            . "- การลา: สถิติตามประเภท/ปีงบ และวันลาคงเหลือ (`gleave_register`, `gleave_over`)\n"
            . "- ประวัติการอบรม (`hrd_tr_train_spacial`)\n"
            . "- ภาพรวมเงินเดือน/ค่าตอบแทนรายเดือนและตามรายการรับ-หัก (`salary_all*`) — **ไม่ตอบรายบุคคล**; ข้อมูลแพทย์ (ใบอนุญาต/สาขา) ให้ถามที่โมดูล HOSxP";
    }

    public function schemaContext(string $question = ''): string
    {
        return app(BackofficeContextService::class)->getSchemaForDomain('hr_payroll', $question)
            . "\n\nเกณฑ์มาสายของโรงพยาบาล (ใช้เกณฑ์นี้เท่านั้น):\n"
            . '- มาสาย = สแกนเข้าช้ากว่าเวลาเริ่มเวรเกิน ' . self::LATE_GRACE_MINUTES . " นาที: `" . self::lateCondition() . "`\n"
            . "- ห้ามเทียบด้วย TIME(c.SCAN_START_DATETIME) เพราะเวรดึกสแกนเข้าก่อนเที่ยงคืนจะถูกนับผิด\n"
            . "- นับได้เฉพาะแถวที่ผูกเวรแล้ว (SHIFT_ID ไม่ว่าง) และต้องใส่เกณฑ์ในชื่อคอลัมน์ผลลัพธ์ให้ผู้ใช้เห็น";
    }

    public function liveContext(string $question): ?array
    {
        return app(BackofficeContextService::class)->getContextForDomain('hr_payroll', $question);
    }

    /** เวรของวันนี้: ที่อนุมัติแล้ว (summary) + ที่อยู่ในตารางรออนุมัติ (allocate) */
    private static function rosterCte(): string
    {
        return "WITH roster AS (SELECT s.person_id, s.shift_id, 'อนุมัติแล้ว' AS roster_status FROM shift_schedule_summary s WHERE s.shift_date = CURDATE() UNION SELECT a.person_id, a.shift_id, 'รออนุมัติ' FROM shift_schedule_allocate a INNER JOIN shift_schedule h ON h.id = a.schedule_id WHERE a.shift_date = CURDATE() AND h.status IN ('Pending', 'Verify', 'Approve', 'Inform') AND NOT EXISTS (SELECT 1 FROM shift_schedule_summary x WHERE x.person_id = a.person_id AND x.shift_date = a.shift_date AND x.shift_id = a.shift_id))";
    }

    /** เงื่อนไขมาสาย (c = checkin_shift_summary, j = operate_job) — เทียบวัน+เวลา จึงถูกต้องกับเวรดึก */
    private static function lateCondition(): string
    {
        return 'c.SCAN_START_DATETIME >= TIMESTAMP(c.SHIFT_DATE, j.OPERATE_JOB_TIMEBIGEN) + INTERVAL ' . (self::LATE_GRACE_MINUTES + 1) . ' MINUTE';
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
                'question' => 'สถิติการลาแยกตามประเภทการลาในปีงบประมาณนี้ (นับเฉพาะใบลาที่อนุมัติแล้ว)',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(lt.LEAVE_TYPE_NAME, 'ไม่ระบุประเภท') AS 'ประเภทการลา', COUNT(*) AS 'จำนวนครั้ง', ROUND(SUM(r.LEAVE_DATE_SUM), 1) AS 'รวมวันลา' FROM gleave_register r LEFT JOIN gleave_type lt ON lt.LEAVE_TYPE_ID = CAST(r.LEAVE_TYPE_CODE AS UNSIGNED) WHERE r.LEAVE_STATUS_CODE = 'Allow' AND r.LEAVE_DATE_BEGIN BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-09-30') GROUP BY lt.LEAVE_TYPE_ID, lt.LEAVE_TYPE_NAME ORDER BY SUM(r.LEAVE_DATE_SUM) DESC LIMIT 20",
            ],
            [
                'question' => 'วันนี้มีคนอยู่เวรกี่คน แยกตามชนิดเวร (เช้า/บ่าย/ดึก)',
                'db' => 'backoffice',
                'note' => 'นับทั้งเวรที่อนุมัติแล้วและที่รออนุมัติ โดยแยกคอลัมน์สถานะ',
                'sql' => self::rosterCte() . " SELECT j.OPERATE_JOB_NAME AS 'เวร', TIME_FORMAT(j.OPERATE_JOB_TIMEBIGEN, '%H:%i') AS 'เวลาเริ่ม', r.roster_status AS 'สถานะตารางเวร', COUNT(DISTINCT r.person_id) AS 'จำนวนคน' FROM roster r INNER JOIN operate_job j ON j.OPERATE_JOB_ID = r.shift_id GROUP BY j.OPERATE_JOB_NAME, j.OPERATE_JOB_TIMEBIGEN, r.roster_status ORDER BY COUNT(DISTINCT r.person_id) DESC LIMIT 30",
            ],
            [
                'question' => 'วันนี้ ICU ใครอยู่เวรบ้าง',
                'db' => 'backoffice',
                'note' => 'ใช้กับทุกหน่วยงาน: เปลี่ยนเงื่อนไขเป็น p.HR_DEPARTMENT_SUB_SUB_ID = ID จากผังหน่วยงาน (ตัวอย่างใช้ชื่อเต็มของ ICU)',
                'sql' => self::rosterCte() . " SELECT d.HR_DEPARTMENT_SUB_SUB_NAME AS 'หน่วยงาน', CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', j.OPERATE_JOB_NAME AS 'เวร', TIME_FORMAT(j.OPERATE_JOB_TIMEBIGEN, '%H:%i') AS 'เวลาเริ่ม', TIME_FORMAT(j.OPERATE_JOB_TIMEEND, '%H:%i') AS 'เวลาสิ้นสุด', r.roster_status AS 'สถานะตารางเวร' FROM roster r INNER JOIN hrd_person p ON p.ID = r.person_id INNER JOIN operate_job j ON j.OPERATE_JOB_ID = r.shift_id INNER JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID WHERE d.HR_DEPARTMENT_SUB_SUB_NAME LIKE '%ผู้ป่วยหนัก%' ORDER BY j.OPERATE_JOB_TIMEBIGEN, p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'ใครอยู่เวรดึกวันนี้ แยกตามหน่วยงาน (แสดงชื่อได้ ห้ามแสดงข้อมูลส่วนบุคคลอื่น)',
                'db' => 'backoffice',
                'note' => 'เวรดึก = OPERATE_JOB_NAME มีตัว \'ด\' (เริ่ม 00:00) — ถ้าผู้ใช้ระบุชนิดเวรอื่น ให้เปลี่ยนเงื่อนไขชื่อเวรให้ตรง',
                'sql' => self::rosterCte() . " SELECT COALESCE(d.HR_DEPARTMENT_SUB_SUB_NAME, 'ไม่ระบุหน่วยงาน') AS 'หน่วยงาน', CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', j.OPERATE_JOB_NAME AS 'เวร', r.roster_status AS 'สถานะตารางเวร' FROM roster r INNER JOIN hrd_person p ON p.ID = r.person_id INNER JOIN operate_job j ON j.OPERATE_JOB_ID = r.shift_id LEFT JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID WHERE j.OPERATE_JOB_NAME LIKE '%ด%' ORDER BY d.HR_DEPARTMENT_SUB_SUB_NAME, p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'หน่วยงาน ICU มีบุคลากรใครบ้าง ตำแหน่งอะไร',
                'db' => 'backoffice',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', COALESCE(pos.HR_POSITION_NAME, 'ไม่ระบุตำแหน่ง') AS 'ตำแหน่ง', t.HR_PERSON_TYPE_NAME AS 'ประเภทบุคลากร' FROM hrd_person p INNER JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID LEFT JOIN hrd_position pos ON pos.HR_POSITION_ID = p.HR_POSITION_ID LEFT JOIN hrd_person_type t ON t.HR_PERSON_TYPE_ID = p.HR_PERSON_TYPE_ID WHERE p.HR_STATUS_ID = 1 AND d.HR_DEPARTMENT_SUB_SUB_NAME LIKE '%ผู้ป่วยหนัก%' ORDER BY pos.HR_POSITION_NAME, p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'วันนี้ ER เข้างานกี่โมง (เวลาสแกนเข้า-ออกรายคน)',
                'db' => 'backoffice',
                'note' => 'ย้อนวันอื่นให้เปลี่ยน c.SHIFT_DATE · สแกนออกเป็น NULL = ยังไม่ออกเวรหรือไม่ได้สแกน · ถามเรื่องมาสายให้ใช้เกณฑ์มาสายของโรงพยาบาล',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', COALESCE(j.OPERATE_JOB_NAME, 'ยังไม่ผูกเวร') AS 'เวร', TIME_FORMAT(c.SCAN_START_DATETIME, '%H:%i') AS 'สแกนเข้า', TIME_FORMAT(c.SCAN_END_DATETIME, '%H:%i') AS 'สแกนออก' FROM checkin_shift_summary c INNER JOIN hrd_person p ON p.ID = c.USER_ID INNER JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID LEFT JOIN operate_job j ON j.OPERATE_JOB_ID = c.SHIFT_ID WHERE c.SHIFT_DATE = CURDATE() AND d.HR_DEPARTMENT_SUB_SUB_NAME LIKE '%อุบัติเหตุ%' ORDER BY c.SCAN_START_DATETIME LIMIT 100",
            ],
            [
                'question' => 'เดือนที่แล้วมีคนมาสายกี่คน แยกตามหน่วยงาน',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(d.HR_DEPARTMENT_SUB_SUB_NAME, 'ไม่ระบุหน่วยงาน') AS 'หน่วยงาน', COUNT(DISTINCT c.USER_ID) AS 'จำนวนคนมาสาย (เกิน " . self::LATE_GRACE_MINUTES . " นาที)', COUNT(*) AS 'จำนวนครั้ง' FROM checkin_shift_summary c INNER JOIN operate_job j ON j.OPERATE_JOB_ID = c.SHIFT_ID INNER JOIN hrd_person p ON p.ID = c.USER_ID LEFT JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID WHERE c.SHIFT_DATE BETWEEN DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH) AND LAST_DAY(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND " . self::lateCondition() . " GROUP BY d.HR_DEPARTMENT_SUB_SUB_ID, d.HR_DEPARTMENT_SUB_SUB_NAME ORDER BY COUNT(DISTINCT c.USER_ID) DESC LIMIT 60",
            ],
            [
                'question' => 'เดือนนี้ ER ใครมาสายบ้าง กี่ครั้ง',
                'db' => 'backoffice',
                'note' => 'เปลี่ยนหน่วยงานด้วย p.HR_DEPARTMENT_SUB_SUB_ID = ID จากผังหน่วยงาน',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', COUNT(*) AS 'จำนวนครั้งที่สาย (เกิน " . self::LATE_GRACE_MINUTES . " นาที)', ROUND(AVG(TIMESTAMPDIFF(MINUTE, TIMESTAMP(c.SHIFT_DATE, j.OPERATE_JOB_TIMEBIGEN), c.SCAN_START_DATETIME))) AS 'ช้าเฉลี่ย (นาที)' FROM checkin_shift_summary c INNER JOIN operate_job j ON j.OPERATE_JOB_ID = c.SHIFT_ID INNER JOIN hrd_person p ON p.ID = c.USER_ID INNER JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID WHERE c.SHIFT_DATE BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND CURDATE() AND d.HR_DEPARTMENT_SUB_SUB_NAME LIKE '%อุบัติเหตุ%' AND " . self::lateCondition() . " GROUP BY p.ID, p.HR_FNAME, p.HR_LNAME ORDER BY COUNT(*) DESC LIMIT 100",
            ],
            [
                'question' => 'วันนี้ใครลาบ้าง แยกตามหน่วยงาน',
                'db' => 'backoffice',
                'note' => 'ถามเฉพาะหน่วยงานให้เพิ่ม p.HR_DEPARTMENT_SUB_SUB_ID = ID จากผังหน่วยงาน · ไม่แสดงเหตุผลการลา',
                'sql' => "SELECT COALESCE(d.HR_DEPARTMENT_SUB_SUB_NAME, 'ไม่ระบุหน่วยงาน') AS 'หน่วยงาน', CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', lt.LEAVE_TYPE_NAME AS 'ประเภทการลา', DATE_FORMAT(r.LEAVE_DATE_BEGIN, '%Y-%m-%d') AS 'ลาตั้งแต่', DATE_FORMAT(r.LEAVE_DATE_END, '%Y-%m-%d') AS 'ถึงวันที่', COALESCE(st.STATUS_NAME, r.LEAVE_STATUS_CODE) AS 'สถานะใบลา' FROM gleave_register r INNER JOIN hrd_person p ON p.ID = r.LEAVE_PERSON_ID LEFT JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = p.HR_DEPARTMENT_SUB_SUB_ID LEFT JOIN gleave_type lt ON lt.LEAVE_TYPE_ID = CAST(r.LEAVE_TYPE_CODE AS UNSIGNED) LEFT JOIN gleave_status st ON st.STATUS_CODE = r.LEAVE_STATUS_CODE WHERE r.LEAVE_DATE_BEGIN <= CURDATE() AND r.LEAVE_DATE_END >= CURDATE() AND r.LEAVE_STATUS_CODE IN ('Allow', 'Approve', 'ApproveGroup', 'Verify', 'Pending') ORDER BY d.HR_DEPARTMENT_SUB_SUB_NAME, p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'ประวัติการลาปีงบนี้ของเจ้าหน้าที่ชื่อ สมใจ',
                'db' => 'backoffice',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', lt.LEAVE_TYPE_NAME AS 'ประเภทการลา', COUNT(*) AS 'จำนวนครั้ง', ROUND(SUM(r.LEAVE_DATE_SUM), 1) AS 'รวมวันลา' FROM gleave_register r INNER JOIN hrd_person p ON p.ID = r.LEAVE_PERSON_ID LEFT JOIN gleave_type lt ON lt.LEAVE_TYPE_ID = CAST(r.LEAVE_TYPE_CODE AS UNSIGNED) WHERE p.HR_FNAME LIKE '%สมใจ%' AND r.LEAVE_STATUS_CODE = 'Allow' AND r.LEAVE_DATE_BEGIN BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-09-30') GROUP BY p.ID, p.HR_FNAME, p.HR_LNAME, lt.LEAVE_TYPE_NAME ORDER BY p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'เดือนนี้เจ้าหน้าที่ชื่อ สมใจ อยู่เวรวันไหน และเข้า-ออกงานกี่โมง',
                'db' => 'backoffice',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', DATE_FORMAT(c.SHIFT_DATE, '%Y-%m-%d') AS 'วันที่', COALESCE(j.OPERATE_JOB_NAME, 'ยังไม่ผูกเวร') AS 'เวร', TIME_FORMAT(c.SCAN_START_DATETIME, '%H:%i') AS 'สแกนเข้า', TIME_FORMAT(c.SCAN_END_DATETIME, '%H:%i') AS 'สแกนออก' FROM checkin_shift_summary c INNER JOIN hrd_person p ON p.ID = c.USER_ID LEFT JOIN operate_job j ON j.OPERATE_JOB_ID = c.SHIFT_ID WHERE p.HR_FNAME LIKE '%สมใจ%' AND c.SHIFT_DATE BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND CURDATE() ORDER BY p.HR_FNAME, c.SHIFT_DATE LIMIT 100",
            ],
            [
                'question' => 'สถิติคำขอแลกเวรเดือนนี้ แยกตามสถานะ',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(st.status_th, e.status) AS 'สถานะ', COUNT(*) AS 'จำนวนคำขอ' FROM shift_schedule_exchange e LEFT JOIN shift_schedule_exchange_status st ON st.status = e.status WHERE e.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND e.created_at < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY e.status, st.status_th ORDER BY COUNT(*) DESC LIMIT 20",
            ],
            [
                'question' => 'เดือนนี้มีเวรที่ไม่สแกนเข้าหรือสแกนออกกี่เวร แยกตามหน่วยงาน',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(d.HR_DEPARTMENT_SUB_SUB_NAME, 'ไม่ระบุหน่วยงาน') AS 'หน่วยงาน', COUNT(*) AS 'เวรทั้งหมด', SUM(c.SCAN_START_DATETIME IS NULL) AS 'ไม่มีสแกนเข้า', SUM(c.SCAN_END_DATETIME IS NULL) AS 'ไม่มีสแกนออก' FROM checkin_shift_summary c LEFT JOIN hrd_department_sub_sub d ON d.HR_DEPARTMENT_SUB_SUB_ID = c.DEPARTMENT_SUB_SUB_ID WHERE c.SHIFT_DATE BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE()) GROUP BY c.DEPARTMENT_SUB_SUB_ID, d.HR_DEPARTMENT_SUB_SUB_NAME ORDER BY SUM(c.SCAN_END_DATETIME IS NULL) + SUM(c.SCAN_START_DATETIME IS NULL) DESC LIMIT 15",
            ],
            [
                'question' => 'ใครจะเกษียณอายุราชการสิ้นปีงบประมาณนี้ (อายุครบ 60 ในปีงบนี้) — ไม่แสดงวันเกิด',
                'db' => 'backoffice',
                'note' => 'เกษียณที่อายุ 60 สำหรับข้าราชการ/ลูกจ้างประจำ (ประเภท 1,2) — ผู้ที่เกิด 2 ต.ค.(ปี-61) ถึง 1 ต.ค.(ปี-60) เกษียณ 30 ก.ย. ของปีงบนั้น',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', COALESCE(pos.HR_POSITION_NAME, 'ไม่ระบุตำแหน่ง') AS 'ตำแหน่ง', COALESCE(d.HR_DEPARTMENT_NAME, 'ไม่ระบุกลุ่มงาน') AS 'กลุ่มงาน' FROM hrd_person p LEFT JOIN hrd_position pos ON pos.HR_POSITION_ID = p.HR_POSITION_ID LEFT JOIN hrd_department d ON d.HR_DEPARTMENT_ID = p.HR_DEPARTMENT_ID WHERE p.HR_STATUS_ID = 1 AND p.HR_PERSON_TYPE_ID IN (1, 2) AND p.HR_BIRTHDAY BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 61, '-10-02') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 60, '-10-01') ORDER BY d.HR_DEPARTMENT_NAME, p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'มีบุคลากรที่ปฏิบัติงานอยู่แต่ข้อมูลทะเบียนยังไม่ครบกี่คน และใครบ้าง',
                'db' => 'backoffice',
                'note' => 'ตรวจเฉพาะความครบของฟิลด์ ห้ามเปิดเผยค่าข้อมูลส่วนบุคคล (เลขบัตร ที่อยู่ เบอร์) — ถ้าผลลัพธ์ว่าง แปลว่าข้อมูลครบทุกคน',
                'sql' => "SELECT CONCAT(p.HR_FNAME, ' ', p.HR_LNAME) AS 'ชื่อ-สกุล', CONCAT_WS(', ', IF(p.HR_POSITION_ID IS NULL OR p.HR_POSITION_ID = 0, 'ตำแหน่ง', NULL), IF(p.HR_DEPARTMENT_ID IS NULL OR p.HR_DEPARTMENT_ID = 0, 'กลุ่มงาน', NULL), IF(p.HR_PERSON_TYPE_ID IS NULL OR p.HR_PERSON_TYPE_ID = 0, 'ประเภทบุคลากร', NULL), IF(p.HR_STARTWORK_DATE IS NULL, 'วันเริ่มงาน', NULL), IF(p.HR_BIRTHDAY IS NULL, 'วันเกิด', NULL)) AS 'ข้อมูลที่ยังไม่ครบ' FROM hrd_person p WHERE p.HR_STATUS_ID = 1 AND (p.HR_POSITION_ID IS NULL OR p.HR_POSITION_ID = 0 OR p.HR_DEPARTMENT_ID IS NULL OR p.HR_DEPARTMENT_ID = 0 OR p.HR_PERSON_TYPE_ID IS NULL OR p.HR_PERSON_TYPE_ID = 0 OR p.HR_STARTWORK_DATE IS NULL OR p.HR_BIRTHDAY IS NULL) ORDER BY p.HR_FNAME LIMIT 100",
            ],
            [
                'question' => 'ภาพรวมยอดเบิกจ่ายเงินเดือน-ค่าตอบแทนรายเดือนในปีงบประมาณนี้ (ไม่ระบุรายบุคคล)',
                'db' => 'backoffice',
                'note' => 'ตอบเฉพาะยอดรวมระดับเดือน/รายการ ถ้าผู้ใช้ขอเงินเดือนของคนใดคนหนึ่ง ให้ปฏิเสธและเสนอยอดรวมแทน',
                'sql' => "SELECT s.year AS 'ปี ค.ศ.', s.SALARYALL_MONTH_ID AS 'เดือน', COUNT(*) AS 'จำนวนรายการ', ROUND(SUM(CAST(s.SALARYALL_TOTAL AS DECIMAL(14,2))), 2) AS 'ยอดรวม (บาท)' FROM salary_all s WHERE s.SALARYALL_YEAR_ID = CAST(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) + 543 AS CHAR) GROUP BY s.year, s.SALARYALL_MONTH_ID ORDER BY s.year, CAST(s.SALARYALL_MONTH_ID AS UNSIGNED) LIMIT 12",
            ],
            [
                'question' => 'ขอเงินเดือน/รายได้ของเจ้าหน้าที่คนใดคนหนึ่ง (รายบุคคล) เช่น "เงินเดือนของพยาบาลชื่อ สมใจ"',
                'db' => 'backoffice',
                'note' => 'ห้ามตอบรายบุคคลและห้ามสลับไปตอบยอดรวมโดยไม่บอก — ให้แจ้งปฏิเสธชัดเจน แล้วเสนอยอดรวมระดับเดือน/รายการแทน',
                'sql' => "SELECT 'ไม่เปิดเผยเงินเดือนรายบุคคล ตอบได้เฉพาะภาพรวม เช่น ยอดเบิกจ่ายรายเดือน หรือยอดรับแยกตามรายการ' AS 'ข้อความแจ้งเตือน' LIMIT 1",
            ],
            [
                'question' => 'ยอดรับแยกตามรายการ (เงินเดือน, OT, ค่าจ้าง ฯลฯ) ในปีปฏิทินนี้',
                'db' => 'backoffice',
                'sql' => "SELECT r.SALARYALL_RECEIVE_LISTNAME AS 'รายการรับ', COUNT(*) AS 'จำนวนรายการ', ROUND(SUM(CAST(r.SALARYALL_RECEIVE_AMOUNT AS DECIMAL(14,2))), 2) AS 'ยอดรวม (บาท)' FROM salary_all_receive r WHERE r.year = CAST(YEAR(CURDATE()) AS CHAR) GROUP BY r.SALARYALL_RECEIVE_LISTNAME ORDER BY SUM(CAST(r.SALARYALL_RECEIVE_AMOUNT AS DECIMAL(14,2))) DESC LIMIT 15",
            ],
            [
                'question' => 'วันลาพักผ่อนคงเหลือเฉลี่ยตามประเภทบุคลากรในปีงบประมาณนี้',
                'db' => 'backoffice',
                'sql' => "SELECT t.HR_PERSON_TYPE_NAME AS 'ประเภทบุคลากร', COUNT(*) AS 'จำนวนคน', ROUND(AVG(o.DAY_LEAVE_BALANCE), 1) AS 'วันลาคงเหลือเฉลี่ย' FROM gleave_over o INNER JOIN hrd_person_type t ON t.HR_PERSON_TYPE_ID = o.HR_PERSON_TYPE_ID WHERE o.OVER_YEAR_ID = CAST(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) + 543 AS CHAR) GROUP BY o.HR_PERSON_TYPE_ID, t.HR_PERSON_TYPE_NAME ORDER BY COUNT(*) DESC LIMIT 10",
            ],
            [
                'question' => 'จำนวนบุคลากรที่มีประวัติอบรมพิเศษ แยกตามกลุ่มงาน',
                'db' => 'backoffice',
                'sql' => "SELECT COALESCE(d.HR_DEPARTMENT_NAME, 'ไม่ระบุกลุ่มงาน') AS 'กลุ่มงาน', COUNT(DISTINCT p.ID) AS 'จำนวนคนที่เคยอบรม', COUNT(*) AS 'จำนวนหลักสูตร' FROM hrd_tr_train_spacial t INNER JOIN hrd_person p ON p.ID = CAST(t.PERSON_ID AS UNSIGNED) LEFT JOIN hrd_department d ON d.HR_DEPARTMENT_ID = p.HR_DEPARTMENT_ID WHERE p.HR_STATUS_ID = 1 GROUP BY p.HR_DEPARTMENT_ID, d.HR_DEPARTMENT_NAME ORDER BY COUNT(*) DESC LIMIT 20",
            ],
        ];
    }

    public function followUpHints(string $question, string $sql): array
    {
        $q = mb_strtolower($question . ' ' . $sql);
        if (str_contains($q, 'เวร') || str_contains($q, 'shift')) {
            return [
                'สถิติคำขอแลกเวรเดือนนี้ แยกตามสถานะ',
                'เดือนนี้มีเวรที่ไม่สแกนเข้าหรือสแกนออกกี่เวร แยกตามหน่วยงาน',
                'วันนี้มีคนอยู่เวรกี่คน แยกตามชนิดเวร',
            ];
        }
        if (str_contains($q, 'ลา')) {
            return [
                'วันลาพักผ่อนคงเหลือเฉลี่ยตามประเภทบุคลากร',
                'สถิติการลาแยกตามประเภทการลาในปีงบประมาณนี้',
                'ใบลาที่ยังรออนุมัติมีกี่ใบ',
            ];
        }

        return [
            'สรุปจำนวนบุคลากรแยกตามประเภทการจ้างงาน',
            'ใครจะเกษียณอายุราชการสิ้นปีงบประมาณนี้',
            'มีบุคลากรที่ข้อมูลทะเบียนยังไม่ครบกี่คน',
        ];
    }
}
