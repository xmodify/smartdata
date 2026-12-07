<?php

namespace App\Services\Ai\Context;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackofficeContextService
{
    /**
     * Check if Backoffice connection is accessible
     */
    public function isBackofficeConnected(): bool
    {
        try {
            DB::connection('backoffice')->getPdo();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Get live Backoffice context / lookups based on user query
     *
     * @param string $query User's question
     * @return array|null ['text' => string, 'sources' => array]
     */
    public function getContext(string $query): ?array
    {
        try {
            if (!$this->isBackofficeConnected()) {
                return null;
            }

            $contextBlocks = [];
            $sources = [];

            // 1. Check for Risk management / severity level lookup
            $riskData = $this->getRiskContext($query);
            if ($riskData) {
                $contextBlocks[] = $riskData['text'];
                $sources[] = $riskData['source'];
            }

            // 2. Check for HR / Departments
            $hrData = $this->getDepartmentContext($query);
            if ($hrData) {
                $contextBlocks[] = $hrData['text'];
                $sources[] = $hrData['source'];
            }

            // 3. Check for Asset categories & status
            $assetData = $this->getAssetContext($query);
            if ($assetData) {
                $contextBlocks[] = $assetData['text'];
                $sources[] = $assetData['source'];
            }

            // 4. Check for Supplies types
            $suppliesData = $this->getSuppliesContext($query);
            if ($suppliesData) {
                $contextBlocks[] = $suppliesData['text'];
                $sources[] = $suppliesData['source'];
            }

            if (empty($contextBlocks)) {
                return null;
            }

            return [
                'text' => implode("\n\n", $contextBlocks),
                'sources' => $sources,
            ];
        } catch (\Throwable $e) {
            Log::warning("BackofficeContextService getContext error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Lookup Risk Severity Levels & Programs
     */
    protected function getRiskContext(string $query): ?array
    {
        if (!preg_match('/(ความเสี่ยง|อุบัติการณ์|ระดับความรุนแรง|risk|โปรแกรมความเสี่ยง|รุนแรง|risk_rep)/iu', $query)) {
            return null;
        }

        try {
            $lines = ["-- ข้อมูลระดับความรุนแรงของอุบัติการณ์ความเสี่ยง (Lookup จาก risk_rep_level ใน Backoffice):"];
            $levels = DB::connection('backoffice')->table('risk_rep_level')
                ->select(['RISK_REP_LEVEL_ID', 'RISK_REP_LEVEL_NAME', 'RISK_REP_LEVEL_DETAIL'])
                ->orderBy('RISK_REP_LEVEL_NAME', 'asc')
                ->get();

            if ($levels->isNotEmpty()) {
                foreach ($levels as $lvl) {
                    $lines[] = "  * ID `{$lvl->RISK_REP_LEVEL_ID}`: ระดับ {$lvl->RISK_REP_LEVEL_NAME} ({$lvl->RISK_REP_LEVEL_DETAIL})";
                }
            }

            $programs = DB::connection('backoffice')->table('risk_rep_program')
                ->select(['RISK_REPPROGRAM_ID', 'RISK_REPPROGRAM_NAME'])
                ->limit(6)
                ->get();

            if ($programs->isNotEmpty()) {
                $lines[] = "-- โปรแกรมความเสี่ยงหลัก (risk_rep_program):";
                foreach ($programs as $p) {
                    $lines[] = "  * ID `{$p->RISK_REPPROGRAM_ID}`: {$p->RISK_REPPROGRAM_NAME}";
                }
            }

            return [
                'text' => implode("\n", $lines),
                'source' => 'ตาราง risk_rep_level / risk_rep_program (Backoffice)'
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Lookup HR Departments
     */
    protected function getDepartmentContext(string $query): ?array
    {
        if (!preg_match('/(กลุ่มงาน|ฝ่าย|แผนก|หน่วยงาน|บุคลากร|เจ้าหน้าที่|hrd)/iu', $query)) {
            return null;
        }

        return $this->getOrgContext();
    }

    /** ชื่อที่ผู้ใช้เรียกจริง → จับคู่กับชื่อหน่วยงานในฐาน (regex บนชื่อ จึงไม่ผูกกับรหัสของ รพ. ใด) */
    private const UNIT_ALIASES = [
        '/ผู้ป่วยหนัก/u' => 'ICU, ไอซียู',
        '/อุบัติเหตุ|ฉุกเฉิน/u' => 'ER, อีอาร์, ห้องฉุกเฉิน',
        '/^งานผู้ป่วยนอก/u' => 'OPD',
        '/^งานผู้ป่วยใน.*สามัญ/u' => 'IPD, วอร์ดสามัญ, ตึกผู้ป่วยใน',
        '/^งานผู้ป่วยใน.*VIP/iu' => 'IPD, วอร์ดพิเศษ, ตึกพิเศษ',
        '/ผ่าตัด/u' => 'OR, วิสัญญี',
        '/คลอด/u' => 'LR',
        '/จ่ายกลาง/u' => 'CSSD, ซักฟอก',
        '/ดิจิทัล|สารสนเทศ/u' => 'IT, ไอที, คอมพิวเตอร์',
        '/เทคนิคการแพทย์/u' => 'LAB, แล็บ, ชันสูตร',
        '/รังสี/u' => 'X-ray, เอกซเรย์',
        '/^ห้องยา/u' => 'เภสัชกรรม',
        '/ไตเรื้อรัง/u' => 'ไตเทียม, ฟอกไต, HD',
        '/กายภาพ/u' => 'PT',
        '/ยานพาหนะ/u' => 'คนขับรถ',
        '/ศูนย์เปล/u' => 'เวรเปล',
    ];

    /**
     * ผังหน่วยงานจริงทั้งหมด (กลุ่มงาน + หน่วยงานย่อย + จำนวนคน) — ไม่มีข้อมูลรายบุคคล
     */
    protected function getOrgContext(): ?array
    {
        try {
            $departments = DB::connection('backoffice')->table('hrd_department')
                ->select(['HR_DEPARTMENT_ID', 'HR_DEPARTMENT_NAME'])
                ->orderBy('HR_DEPARTMENT_ID')
                ->get();

            $units = DB::connection('backoffice')->select(
                'SELECT u.HR_DEPARTMENT_SUB_SUB_ID AS id, u.HR_DEPARTMENT_SUB_SUB_NAME AS name, u.ACTIVE AS active, COUNT(p.ID) AS staff
                 FROM hrd_department_sub_sub u
                 LEFT JOIN hrd_person p ON p.HR_DEPARTMENT_SUB_SUB_ID = u.HR_DEPARTMENT_SUB_SUB_ID AND p.HR_STATUS_ID = 1
                 GROUP BY u.HR_DEPARTMENT_SUB_SUB_ID, u.HR_DEPARTMENT_SUB_SUB_NAME, u.ACTIVE
                 ORDER BY u.HR_DEPARTMENT_SUB_SUB_ID'
            );

            if (empty($units)) {
                return null;
            }

            $lines = [
                '-- ผังหน่วยงานจริงของ รพ. — เมื่อผู้ใช้เอ่ยชื่อหน่วยงานหรือชื่อย่อ ให้หาแถวที่ตรงแล้วกรองด้วย ID นั้น ห้ามใช้ LIKE กับชื่อย่อ (เช่น ICU ไม่มีในชื่อหน่วยงาน)',
                'กลุ่มงาน (hrd_person.HR_DEPARTMENT_ID): '
                    . $departments->map(fn ($d) => "{$d->HR_DEPARTMENT_ID}={$d->HR_DEPARTMENT_NAME}")->implode('; '),
                'หน่วยงานย่อย (hrd_person.HR_DEPARTMENT_SUB_SUB_ID = ชื่อ [จำนวนคนปัจจุบัน] | คำที่ใช้เรียก):',
            ];
            foreach ($units as $unit) {
                $aliases = [];
                foreach (self::UNIT_ALIASES as $pattern => $alias) {
                    if (preg_match($pattern, (string) $unit->name)) {
                        $aliases[] = $alias;
                    }
                }
                $lines[] = "  {$unit->id}={$unit->name} [{$unit->staff}]" . ($unit->active === 'False' ? ' (ปิดใช้งาน)' : '') . ($aliases ? ' | ' . implode(', ', $aliases) : '');
            }

            return [
                'text' => implode("\n", $lines),
                'source' => 'ตาราง hrd_department / hrd_department_sub_sub (Backoffice)'
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Lookup Asset categories & status
     */
    protected function getAssetContext(string $query): ?array
    {
        if (!preg_match('/(ครุภัณฑ์|คอมพิวเตอร์|สินทรัพย์|แทงจำหน่าย|asset)/iu', $query)) {
            return null;
        }

        try {
            $statuses = DB::connection('backoffice')->table('asset_status')
                ->select(['STATUS_ID', 'STATUS_NAME'])
                ->get();

            $declines = DB::connection('backoffice')->table('supplies_decline')
                ->select(['DECLINE_ID', 'DECLINE_NAME'])
                ->limit(6)
                ->get();

            $lines = ["-- ข้อมูลสถานะและประเภทครุภัณฑ์ (Backoffice):"];
            if ($statuses->isNotEmpty()) {
                $lines[] = "สถานะครุภัณฑ์ (asset_status): " . $statuses->map(fn($s) => "{$s->STATUS_ID}={$s->STATUS_NAME}")->implode(', ');
            }
            if ($declines->isNotEmpty()) {
                $lines[] = "ประเภทครุภัณฑ์ (supplies_decline): " . $declines->map(fn($d) => "{$d->DECLINE_ID}={$d->DECLINE_NAME}")->implode(', ');
            }

            return [
                'text' => implode("\n", $lines),
                'source' => 'ตาราง asset_status / supplies_decline (Backoffice)'
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Lookup Supplies types
     */
    protected function getSuppliesContext(string $query): ?array
    {
        if (!preg_match('/(พัสดุ|วัสดุ|จัดซื้อ|เบิกพัสดุ|supplies)/iu', $query)) {
            return null;
        }

        try {
            $types = DB::connection('backoffice')->table('supplies_type')
                ->select(['SUP_TYPE_ID', 'SUP_TYPE_NAME'])
                ->limit(8)
                ->get();

            if ($types->isEmpty()) {
                return null;
            }

            $lines = ["-- หมวดหมู่วัสดุพัสดุ (supplies_type ใน Backoffice):"];
            foreach ($types as $t) {
                $lines[] = "  * ID `{$t->SUP_TYPE_ID}`: {$t->SUP_TYPE_NAME}";
            }

            return [
                'text' => implode("\n", $lines),
                'source' => 'ตาราง supplies_type (Backoffice)'
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Get live Backoffice context strictly scoped to one module domain.
     */
    public function getContextForDomain(string $domain, string $query): ?array
    {
        try {
            if (!$this->isBackofficeConnected()) {
                return null;
            }

            $data = match ($domain) {
                'incident' => $this->getRiskContext($query),
                'hr_payroll' => $this->getOrgContext(),
                'asset' => $this->getAssetContext($query),
                'warehouse' => $this->getSuppliesContext($query),
                default => null,
            };

            if (!$data) {
                return null;
            }

            return [
                'text' => $data['text'],
                'sources' => [$data['source']],
            ];
        } catch (\Throwable $e) {
            Log::warning("BackofficeContextService getContextForDomain error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get domain-scoped Backoffice schema so each module only sees its own tables.
     */
    public function getSchemaForDomain(string $domain, string $query = ''): string
    {
        return match ($domain) {
            'hr_payroll' => "
-- ฐานข้อมูล Backoffice (ขอบเขตเฉพาะโมดูลบุคลากรและการเงิน HR & Payroll)
1. ทะเบียนบุคลากร:
- hrd_person: บุคลากร (ID [PK, ใช้เชื่อมตารางอื่นเป็น person_id/PERSON_ID/USER_ID], HR_PREFIX_ID, HR_FNAME, HR_LNAME, HR_DEPARTMENT_ID [กลุ่มงาน], HR_DEPARTMENT_SUB_ID [งาน], HR_DEPARTMENT_SUB_SUB_ID [หน่วยงานย่อย], HR_POSITION_ID, HR_PERSON_TYPE_ID, HR_STATUS_ID, SEX, HR_BIRTHDAY [ค.ศ.], HR_STARTWORK_DATE [วันบรรจุ/เริ่มงาน], HR_WORK_END_DATE)
  * HR_STATUS_ID: 1=ทำงานปกติ, 2=ลาศึกษาต่อ, 3=ช่วยราชการ, 4=พักราชการ, 5=ลาออก, 6=ให้ออก, 7=ย้าย, 8=เกษียณ — นับกำลังคนปัจจุบันให้กรอง `HR_STATUS_ID = 1`
  * ห้าม SELECT เลขบัตรประชาชน เบอร์โทร ที่อยู่ อีเมล บัญชีธนาคาร ลายนิ้วมือ รหัสผ่าน/โทเคน และเงินเดือนรายบุคคล (PDPA) — ระบบจะบล็อกให้ แม้ผู้ใช้ขอ
- hrd_person_type: ประเภทบุคลากร (HR_PERSON_TYPE_ID, HR_PERSON_TYPE_NAME: 1=ข้าราชการ, 2=ลูกจ้างประจำ, 3=พนักงานราชการ, 4=พนักงานกระทรวงสาธารณสุข, 5=ลูกจ้างรายเดือน, 6=ลูกจ้างรายวัน, 7=ผู้พิเศษ)
- hrd_position: ตำแหน่งสายงาน (HR_POSITION_ID, HR_POSITION_NAME)
- hrd_department: กลุ่มงาน (HR_DEPARTMENT_ID, HR_DEPARTMENT_NAME) · hrd_department_sub: งาน (HR_DEPARTMENT_SUB_ID, HR_DEPARTMENT_SUB_NAME, HR_DEPARTMENT_ID) · hrd_department_sub_sub: หน่วยงานย่อย (HR_DEPARTMENT_SUB_SUB_ID, HR_DEPARTMENT_SUB_SUB_NAME, HR_DEPARTMENT_SUB_ID, ACTIVE ['True'=เปิดใช้งาน, 'False'=ปิดใช้งาน])
- hrd_status: สถานะ (HR_STATUS_ID, HR_STATUS_NAME) · hrd_prefix: คำนำหน้า (HR_PREFIX_ID)
- hrd_tr_train_spacial: ประวัติอบรมพิเศษ (PERSON_ID [varchar, เชื่อม hrd_person.ID ด้วย CAST(PERSON_ID AS UNSIGNED)], DATE_BEGIN, DATE_END, TRAIN_NAME, SCHOOL_NAME)

2. ตารางเวร (shift_schedule_summary = เวรที่อนุมัติแล้ว รวมการแลกเวร · ตารางที่ยังรออนุมัติยังไม่เข้า summary ต้องอ่านจาก shift_schedule_allocate):
- shift_schedule_allocate: เวรตามแผนของทุกตาราง (schedule_id [เชื่อม shift_schedule.id], person_id [เชื่อม hrd_person.ID], shift_id, shift_date)
  * ถามว่าใครอยู่เวร ให้รวม summary กับ allocate ที่ shift_schedule.status IN ('Pending','Verify','Approve','Inform') และแสดงคอลัมน์สถานะตารางเวรเสมอ (ดูตัวอย่าง)
- shift_schedule_summary: เวรรายวันของแต่ละคน (person_id [เชื่อม hrd_person.ID], shift_date, shift_id [เชื่อม operate_job.OPERATE_JOB_ID], type ['Original'=ตามตารางเดิม, 'Transfer'=ได้มาจากการแลกเวร], exchanging)
- operate_job: ชนิดเวร (OPERATE_JOB_ID, OPERATE_JOB_NAME [ช=เช้า, บ=บ่าย, ด=ดึก ฯลฯ ชื่อซ้ำได้หลายรหัส ให้จัดกลุ่มด้วยชื่อ+เวลา], OPERATE_JOB_TIMEBIGEN, OPERATE_JOB_TIMEEND, OPERATE_JOB_TYPE_ID, is_active)
- shift_schedule: ตารางเวรรายเดือนของหน่วยงาน (id, schedule_year [ค.ศ.], schedule_month, name, group_name, section_id, status ['Draft'=ร่าง, 'Pending'=รอตรวจ, 'Verify'=ตรวจแล้ว, 'Allow'=อนุมัติ, 'Disallow'/'Disverify'=ไม่อนุมัติ/ไม่ผ่านตรวจ, 'Cancel'=ยกเลิก])
- shift_schedule_exchange: คำขอแลกเวร (id, status, from_person_id, from_shift_date, from_shift_id, to_person_id, to_shift_date, to_shift_id, reason, created_at)
- shift_schedule_exchange_status: คำแปลสถานะ (status, status_th เช่น APPROVED=อนุมัติ, PENDING=รอตอบรับ, ACCEPTED=รออนุมัติ, REJECTED=ไม่ตอบรับ, CANCEL=ยกเลิก)

3. การลงเวลา:
- checkin_shift_summary: สรุปสแกนเข้า-ออกตามเวร (USER_ID [เชื่อม hrd_person.ID], DEPARTMENT_SUB_SUB_ID, SHIFT_ID [เชื่อม operate_job], SHIFT_DATE, SCAN_START_DATETIME [สแกนเข้า, NULL=ไม่มีสแกน], SCAN_END_DATETIME [สแกนออก])
- checkin_device_time_attendance: การสแกนดิบจากเครื่อง (user_id [รหัสในเครื่องสแกน ไม่ใช่ hrd_person.ID โดยตรง], time_attendance) — มีวันที่ผิดปกติปะปน ให้จำกัดช่วงวันที่เสมอ ใช้ถามภาพรวมจำนวนสแกนเท่านั้น

4. การลา:
- gleave_register: ใบลา (ID, LEAVE_PERSON_ID [เชื่อม hrd_person.ID], LEAVE_YEAR_ID [ปีงบ พ.ศ. เช่น 2569], LEAVE_TYPE_CODE [รหัส 2 หลัก เช่น '04' → เชื่อม gleave_type.LEAVE_TYPE_ID ด้วย CAST(LEAVE_TYPE_CODE AS UNSIGNED)], LEAVE_DATE_BEGIN, LEAVE_DATE_END, LEAVE_DATE_SUM [จำนวนวันลา], LEAVE_STATUS_CODE ['Allow'=อนุมัติแล้ว, 'Approve'=เห็นชอบ, 'Pending'=รอ, 'Cancel'=ยกเลิก])
  * นับ/รวมวันลา ให้กรอง `LEAVE_STATUS_CODE = 'Allow'` เว้นแต่ผู้ใช้ถามเรื่องใบลาที่รอหรือยกเลิก
- gleave_type: ประเภทการลา (LEAVE_TYPE_ID: 1=ลาป่วย, 2=ลาคลอดบุตร, 3=ลากิจ, 4=ลาพักผ่อน, 5=ลาประกอบพิธีทางศาสนา, 8=ลาศึกษา/ฝึกอบรม ฯลฯ, LEAVE_TYPE_NAME)
- gleave_over: วันลาสะสม/คงเหลือ (PERSON_ID, OVER_YEAR_ID [ปีงบ พ.ศ.], DAY_LEAVE_OVER, DAY_LEAVE_BALANCE [คงเหลือ], DAY_LEAVE_COLLECT, HR_PERSON_TYPE_ID)
- gleave_status: คำแปลสถานะใบลา (STATUS_CODE, STATUS_NAME)

5. เงินเดือน/ค่าตอบแทน (ตอบเฉพาะภาพรวม ไม่ระบุรายบุคคล):
- salary_all: รายการเบิกจ่ายต่อเดือน (SALARYALL_ID, SALARYALL_YEAR_ID [ปีงบ พ.ศ. เช่น 2570], year [ปี ค.ศ. ของเดือนนั้น], SALARYALL_MONTH_ID [1-12 เป็นข้อความ], SALARYALL_TYPE [เช่น 'compen'], SALARYALL_TOTAL [ยอดเงิน เป็น varchar → ต้อง CAST(... AS DECIMAL(14,2)) ก่อน SUM])
- salary_all_receive: รายการรับ (SALARYALL_ID, SALARYALL_RECEIVE_LISTNAME [ชื่อรายการ เช่น เงินเดือน, OT, ค่าจ้างรายวัน], SALARYALL_RECEIVE_AMOUNT [varchar → CAST], year, SALARYALL_RECEIVE_MONTH, is_tax)
- salary_all_pay: รายการหัก (SALARYALL_ID, SALARYALL_PAY_LISTNAME, SALARYALL_PAY_AMOUNT [varchar → CAST], year, SALARYALL_PAY_MONTH)

กฎสำคัญ:
1. ปีงบประมาณไทยเริ่ม 1 ต.ค. — ปีงบ พ.ศ. = (ปี ค.ศ. ของวันที่ + 3 เดือน) + 543 เช่น 6 ธ.ค. 2026 อยู่ปีงบ 2570
2. ถามรายชื่อ \"ใครอยู่เวร...\" ให้แสดงชื่อ-นามสกุล + ชื่อเวร + หน่วยงาน ได้ แต่ห้ามแสดงข้อมูลส่วนบุคคลอื่น
3. ถามเงินเดือนรายบุคคล ให้ปฏิเสธและเสนอสรุปยอดรวมต่อเดือน/ต่อประเภทแทน
4. ข้อมูลแพทย์ (ใบอนุญาต/สาขา) อยู่ในโมดูล HOSxP ให้แนะนำให้ถามที่นั่น
",
            'warehouse' => "
-- ระบบคลัง: 6 คลัง เก็บใน 2 ฐานข้อมูล (ใช้ชื่อตารางตามที่ระบุเท่านั้น ห้ามเดาตาราง/คอลัมน์)
   • คลังยา → SmartData (ตาราง moph_f5_* — ข้อมูลที่ส่งมาตรฐาน MOPH F5 ทุกวัน)
   • คลังพัสดุ (STORE_TYPE 5) → Backoffice ตาราง warehouse_* / supplies*
   • คลังวัสดุเทคนิคการแพทย์ (warehouse_id 3 / STORE_TYPE 2), คลังวัสดุทันตกรรม (2 / 3), คลังวัสดุกายภาพบำบัด (4 / 4), คลังวัสดุการแพทย์ (5 / 7) → Backoffice ตาราง medicine_* (ชื่อคลังอยู่ใน medicine_warehouse.name)

(ข้อมูลคลังยา moph_f5_* อยู่ในฐาน SmartData — ดูบริบท SmartData ด้านบน/ด้านล่าง)

### B) คลังพัสดุ — Backoffice (db=backoffice, STORE_TYPE=5; รายการพัสดุ = warehouse_store 1 แถว/รายการ)
- warehouse_store: รายการในคลัง (STORE_ID, STORE_CODE [รหัสพัสดุ], STORE_NAME, STORE_TYPE [2=เทคนิคการแพทย์,3=ทันตกรรม,4=กายภาพ,5=พัสดุ,7=วัสดุการแพทย์], STORE_TYPE_NAME, STORE_UNIT, STORE_SUP_ID [= supplies.ID], active 'Y'/'N')
- warehouse_check_receive: ใบตรวจรับ (RECEIVE_ID, RECEIVE_CODE, RECEIVE_NUMBER, RECEIVE_PO, RECEIVE_STORE [= STORE_TYPE เป็นข้อความ], RECEIVE_VALUE [varchar→CAST DECIMAL], RECEIVE_CHECK_DATE, RECEIVE_ACCEPT_FROM [ชื่อบริษัท/ร้านค้า ข้อความอิสระ], RECEIVE_BUDGET_YEAR [พ.ศ.], RECEIVE_PERSON_NAME) — มี RECEIVE_CHECK_DATE ผิดปกติ (ปี 2265) 2 แถว ให้กรอง <= CURDATE()
- warehouse_check_receive_sub: รายการในใบตรวจรับ (RECEIVE_ID, RECEIVE_SUB_NAME, RECEIVE_SUB_AMOUNT, RECEIVE_SUB_PICE_UNIT, RECEIVE_SUB_VALUE, RECEIVE_SUB_LOT, RECEIVE_SUB_EXP_DATE — AMOUNT/PICE/VALUE เป็น varchar ต้อง CAST)
- warehouse_store_receive_sub: ล็อตที่รับเข้าคลังจริง (RECEIVE_SUB_ID, RECEIVE_ID, STORE_ID, RECEIVE_SUB_AMOUNT, RECEIVE_SUB_VALUE, RECEIVE_SUB_LOT, RECEIVE_SUB_EXP_DATE, created_at)
- warehouse_store_export_sub: ล็อตที่จ่ายออก (EXPORT_SUB_ID, RECEIVE_SUB_ID, STORE_ID, EXPORT_SUB_AMOUNT, EXPORT_SUB_VALUE, WAREHOUSE_REQUEST_CODE, EXPORT_SUB_TREASURY_ID, created_at)
- คงเหลือรายตัว (พัสดุ) = SUM(RECEIVE_SUB_AMOUNT) ของ warehouse_store_receive_sub − SUM(EXPORT_SUB_AMOUNT) ของ warehouse_store_export_sub (จัดกลุ่มตาม STORE_ID แยก subquery ก่อน JOIN เพื่อไม่ให้ยอดซ้ำ)
- warehouse_request: ใบขอเบิก (WAREHOUSE_ID, WAREHOUSE_REQUEST_CODE, WAREHOUSE_DATE_WANT, WAREHOUSE_SAVE_HR_NAME, WAREHOUSE_SAVE_HR_DEP_SUB_NAME [หน่วยงานผู้ขอ], WAREHOUSE_STATUS [Pending=รอเห็นชอบ, Approve=เห็นชอบ, Verify=ตรวจสอบผ่าน, Allow=อนุมัติ, Cancel=ยกเลิก, Disapprove/Disverify/Disallow=ไม่ผ่าน])
- warehouse_request_sub: รายการในใบเบิก (WAREHOUSE_REQUEST_ID = warehouse_request.WAREHOUSE_ID, WAREHOUSE_REQUEST_SUB_DETAIL_ID [varchar = supplies.ID → JOIN ด้วย CAST(... AS UNSIGNED)], WAREHOUSE_REQUEST_SUB_AMOUNT, WAREHOUSE_REQUEST_SUB_AMOUNT_PAY — ราคา/มูลค่า SUB_PRICE, SUB_SUM_PRICE มักเป็น NULL จึงไม่ใช้สรุปมูลค่า)
- warehouse_treasury: คลังย่อยหน่วยงาน (TREASURY_ID, TREASURY_CODE, TREASURY_NAME, TREASURY_TYPE_NAME [ชื่อหน่วยงาน])
- supplies: ทะเบียนพัสดุ (ID, SUP_NAME, SUP_FSN_NUM, SUP_TYPE_ID, PRICE_LAST, MIN, MAX, ACTIVE), supplies_type: หมวด (SUP_TYPE_ID, SUP_TYPE_NAME), supplies_unit: หน่วยนับ (SUP_UNIT_ID, SUP_UNIT_NAME)
- supplies_vendor: ทะเบียนบริษัทคู่ค้า (VENDOR_ID, VENDOR_NAME, VENDOR_NUM, VENDOR_TAX_NUM, ACTIVE 'True'/'False' — ห้ามดึงเบอร์โทร ที่อยู่ อีเมล บัญชีธนาคาร)
- supplies_con / supplies_con_list: สัญญาจัดซื้อจัดจ้าง (CON_NUM, CON_YEAR_ID [พ.ศ.], CON_PROJECT_NAME, DEP_REQUEST_NAME / CON_ID, SUP_NAME, SUP_TOTAL, PRICE_PER_UNIT, PRICE_SUM)

### C) คลังวัสดุ 4 คลัง (เทคนิคการแพทย์/ทันตกรรม/กายภาพบำบัด/วัสดุการแพทย์) — Backoffice ตาราง medicine_*
- medicine_warehouse: คลัง (id: 2=คลังทันตกรรม, 3=คลังวัสดุเทคนิคการแพทย์, 4=คลังวัสดุกายภาพบำบัด, 5=คลังวัสดุการแพทย์; name; id 1 ปิดใช้งาน)
- medicine_drug: ทะเบียนรายการ (id, drug_code, generic_name, trade_name, thai_name, med_warehouse_id, price, min_num, max_num, active 'Y'/'N')
  ⚠ ชื่อวัสดุส่วนใหญ่เป็นภาษาอังกฤษ (เช่น Disposable Glove size. M) และ thai_name ว่างเกือบทั้งหมด — เมื่อผู้ใช้ค้นด้วยชื่อไทย ต้องค้น generic_name/trade_name ด้วยคำอังกฤษที่เทียบเคียง (OR กับคำไทย) เช่น ถุงมือ→glove, เข็ม→needle, กระบอกฉีดยา→syringe, หน้ากาก→mask, ผ้าก๊อซ→gauze, สำลี→cotton
- medicine_distributor: ทะเบียนบริษัท (id, name, short_name, vat_number, contact_name, active 'Y'/'N' — ห้ามดึงเบอร์โทร ที่อยู่ อีเมล บัญชีธนาคาร)
- medicine_warehouse_receive: ใบรับเข้า (id, code, warehouse_id, po_code, invoice_code, distributor_id [= medicine_distributor.id], receive_datetime, value, status [3=รับเข้าคลังแล้ว — ใช้ status = 3 เสมอ])
- medicine_warehouse_receive_list: รายการรับเข้า (id, receive_id, medicine_id [= medicine_drug.id], quantity, price, value, lot_no, mfg, exp)
- medicine_warehouse_items: ล็อตในคลัง (id, ref_id [= medicine_warehouse_receive_list.id], warehouse_id, distributor_id)
- medicine_warehouse_export: จ่ายออกรายล็อต (id, items_id [= medicine_warehouse_items.id], req_id, treasury_id, medicine_id, quantity, price, created_at)
- คงเหลือรายล็อต = receive_list.quantity − SUM(export.quantity) (JOIN items.ref_id = receive_list.id, LEFT JOIN subquery export GROUP BY items_id); คงเหลือรายตัว = SUM ของรายล็อตจัดกลุ่มตาม medicine_id; มูลค่า = คงเหลือ × receive_list.price
- medicine_warehouse_request: ใบขอเบิก (id, code, status ['Pending','Approve','Verify','Allow' = อนุมัติ, 'Disapprove','Disverify','Disallow'], request_date, warehouse_id, treasury_id, value)
- medicine_warehouse_request_list: รายการขอเบิก (request_id, medicine_id, req_qty, pay_qty, unit_price, value)
- medicine_purchase_order / medicine_purchase_order_list: ใบสั่งซื้อ (id, po_code, distributor_id, order_date, status [draft/ordered/received/verified/cancel], value / purchase_order_id, medicine_id, amount, price, total)

กฎสำคัญ:
0. ชื่อตาราง medicine_* ไม่ใช่คลังยา — เป็นคลังวัสดุ 4 คลัง (เทคนิคการแพทย์/ทันตกรรม/กายภาพ/วัสดุการแพทย์) เท่านั้น; คำถามเรื่อง 'ยา' (ชื่อยา ล็อตยา ยาหมดอายุ ซื้อยา รับยา) ต้องใช้ moph_f5_* ใน SmartData (db=mysql) เสมอ
1. ถาม 'ทุกคลัง/ภาพรวมคลัง' ให้ตอบแยกเป็น 6 คลัง: คลังยา (SmartData), คลังพัสดุ, เทคนิคการแพทย์, ทันตกรรม, กายภาพบำบัด, วัสดุการแพทย์ (Backoffice) — เขียน SQL แยกต่อฐานข้อมูล ห้าม JOIN ข้ามฐานข้อมูล
2. ถามระดับ 'รายตัว' (ยา/วัสดุ/พัสดุรายการใดรายการหนึ่ง) ค้นด้วย LIKE ชื่อ (trade_name/generic_name/STORE_NAME) แล้วแสดงล็อต วันหมดอายุ คงเหลือ บริษัท ราคา; ถามระดับ 'รายบริษัท' ให้สรุปมูลค่า/จำนวนครั้ง/รายการที่ส่ง จัดกลุ่มตามชื่อบริษัท
3. ห้ามแสดงเบอร์โทร ที่อยู่ อีเมล เลขบัญชีธนาคาร ของบริษัท (ระบบบล็อกคอลัมน์เหล่านี้อยู่แล้ว) — ถ้าถามให้ปฏิเสธ
4. ปีงบประมาณไทยเริ่ม 1 ต.ค.; RECEIVE_BUDGET_YEAR / CON_YEAR_ID เป็น พ.ศ.
",
            'asset' => "
-- ฐานข้อมูล Backoffice (ขอบเขตเฉพาะงานทรัพย์สิน/ครุภัณฑ์: ทะเบียน ค่าเสื่อม จำหน่าย ซอฟต์แวร์ แจ้งซ่อม)
- asset_article: ทะเบียนครุภัณฑ์ 1 แถว = 1 ชิ้น (ARTICLE_ID [PK], ARTICLE_NUM [เลขครุภัณฑ์ เช่น 6530-001-0021/15], ARTICLE_NAME, SERIAL_NO, BRAND_ID/MODEL_ID/VENDOR_ID/BUDGET_ID/BUY_ID/DECLINE_ID/STATUS_ID/DEP_ID/LOCATION_ID [ทั้งหมดเป็น varchar เก็บรหัส → JOIN ด้วย CAST(col AS UNSIGNED) หรือเทียบเป็นข้อความ เช่น STATUS_ID = '1'], RECEIVE_DATE [วันที่ได้รับ], PRICE_PER_UNIT [ราคาซื้อ], YEAR_ID [ปีงบ พ.ศ. ที่ได้รับ], OLD_USE [อายุใช้งานตามเกณฑ์ (ปี)], INS_START_DATE/INS_END_DATE [ประกัน], STATUS_DELETE ['false'=ใช้ข้อมูล, 'true'=ลบแล้ว])
  • ต้องใส่ STATUS_DELETE = 'false' ทุกครั้ง
  • STATUS_ID: 1=ปกติ, 2=จำหน่ายแล้ว, 3=รอจำหน่าย, 4=ถูกยืม, 5=ตรวจสอบข้อมูล, 6=ส่งคืนคลัง สภาพชำรุด, 7=ส่งคืนคลัง สภาพใช้งานได้, 8=อื่นๆ (asset_status)
  • DECLINE_ID (หมวดครุภัณฑ์ ตาราง supplies_decline: DECLINE_ID, DECLINE_NAME, OLD_YEAR [อายุใช้งานตามเกณฑ์], DECLINE_PERSEN [อัตราค่าเสื่อม %]): 5=สำนักงาน, 6=ยานพาหนะ, 7=ไฟฟ้าและวิทยุ, 8=เครื่องกำเนิดไฟฟ้า, 9=โฆษณาและเผยแพร่, 10/11=การเกษตร, 12/13=โรงงาน, 14/15=ก่อสร้าง, 16=สำรวจ, 17=วิทยาศาสตร์และการแพทย์, 18=คอมพิวเตอร์, 19=การศึกษา, 20=งานบ้านงานครัว, 21=กีฬา/กายภาพ, 25=อื่น
  • หน่วยงาน: JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = a.DEP_ID (ds.HR_DEPARTMENT_SUB_SUB_NAME) — ครุภัณฑ์ราว 40% ไม่มี DEP_ID (ข้อมูลยังไม่ระบุหน่วยงาน) ให้แสดงเป็น 'ไม่ระบุหน่วยงาน' และแจ้งผู้ใช้ถ้าเกี่ยวข้อง
  • สถานที่ตั้ง: LEFT JOIN supplies_location l ON l.LOCATION_ID = CAST(a.LOCATION_ID AS UNSIGNED) (l.LOCATION_NAME)
  • RECEIVE_DATE มีค่าผิดปกติบางแถว (เช่นปี 2110) — ถ้าเรียงตามวันที่ล่าสุดให้กรอง RECEIVE_DATE <= CURDATE()
- ตารางอ้างอิง: supplies_brand (BRAND_ID, BRAND_NAME), supplies_model (MODEL_ID, MODEL_NAME), supplies_vendor (VENDOR_ID, VENDOR_NAME — ห้ามดึงเบอร์โทร/ที่อยู่/อีเมล/บัญชีธนาคาร), supplies_budget (BUDGET_ID, BUDGET_NAME [แหล่งงบ เช่น งบลงทุน(ค่าเสื่อม)]), supplies_buy (BUY_ID, BUY_NAME [วิธีจัดหา])
- asset_depreciate: ค่าเสื่อมรายเดือนของครุภัณฑ์ (DEP_ASSET_ID = asset_article.ARTICLE_ID, DEP_YEAR [ปี พ.ศ. เป็นข้อความ], DEP_MONTH ['01'-'12'], DEP_PRICE [ราคาทุน], DEP_DEPRECIATE [ค่าเสื่อมของเดือนนั้น], DEP_CUMULATIVE [ค่าเสื่อมสะสม], DEP_VALUE [มูลค่าสุทธิตามบัญชี], STATUS_DELETE) — ทุกค่าเป็น varchar ต้อง CAST(... AS DECIMAL(14,2)); ตารางเป็นตารางผ่อนค่าเสื่อมล่วงหน้าตลอดอายุ ครุภัณฑ์ละหลายร้อยแถว: มูลค่า ณ เดือนปัจจุบัน = แถวที่ DEP_YEAR = YEAR(CURDATE())+543 AND DEP_MONTH = DATE_FORMAT(CURDATE(),'%m') AND STATUS_DELETE = 'false' ห้ามรวมทุกแถวของครุภัณฑ์
- asset_dispose: ทะเบียนแทงจำหน่าย (asset_id = ARTICLE_ID, asset_num, asset_name, dispose_type ['dispose'=จำหน่าย, 'wait_sold'=รอขาย/ขายทอดตลาด, 'sold'=ขายแล้ว], dispose_status ['disposed'=จำหน่ายแล้ว, 'wait_disposed'=รอจำหน่าย], dispose_date)
- asset_care_list: ซอฟต์แวร์/รายการตรวจของครุภัณฑ์คอมพิวเตอร์ (ARTICLE_ID [varchar = ARTICLE_ID], CARE_LIST_NAME เช่น 'OS_Windows11', 'Office_MS Office2021', 'Antivirus_Eset Endpoint Security', 'Hos_Hosxp')
- asset_care_repair: แจ้งซ่อมเครื่องมือแพทย์ (ID, REPAIR_ID, ARTICLE_NUM, REPAIR_NAME, SYMPTOM, DATE_TIME_REQUEST, REPAIR_STATUS, YEAR_ID [ปีงบ พ.ศ.], TECH_REPAIR_NAME, SUCCESS_DATE)
- informrepair_index: แจ้งซ่อมทั่วไป (ID, REPAIR_ID [เช่น R70-00103], YEAR_ID [ปีงบ พ.ศ. int], REPAIR_NAME [รายการที่ซ่อม], ARTICLE_ID, USRE_REQUEST_NAME [ชื่อผู้แจ้ง], DATE_TIME_REQUEST, SYMPTOM, REPAIR_STATUS, REPAIR_STATUS_SUB, TECH_REPAIR_NAME [ช่าง], TECH_SUCCESS_DATE) — ข้อมูลล่าสุดถึงพ.ย. 2569
- informrepair_status: ชื่อสถานะ (STATUS_NAME [รหัส เช่น SUCCESS] → STATUS_NAME_TH): REQUEST=ร้องขอ, RECEIVE=รับงาน, PENDING=ดำเนินการซ่อม, SUCCESS=ซ่อมเสร็จ, OUTSIDE=ส่งซ่อมนอก, CANCEL=ยกเลิกแจ้งซ่อม, DEAL=ยกเลิกใช้งาน, REPAIR_OUT=แจ้งยกเลิก — งานค้าง = REPAIR_STATUS IN ('REQUEST','RECEIVE','PENDING','OUTSIDE') และ REPAIR_STATUS_SUB <> 'SUCCESS'
- informrepair_service: ค่าซ่อมต่อใบ (REPAIR_INDEX_ID = informrepair_index.ID, REPAIR_SUM_PRICE) — แทบไม่มีข้อมูลราคา (3 จาก 1,418) จึงสรุปค่าใช้จ่ายซ่อมไม่ได้
- informcom_repair: แจ้งซ่อมคอมพิวเตอร์/IT (ID, REPAIR_ID, YEAR_ID [varchar ปีงบ พ.ศ.], ARTICLE_ID, REPAIR_NAME, SYMPTOM, USRE_REQUEST_NAME, DATE_TIME_REQUEST, REPAIR_STATUS [รหัสเดียวกับ informrepair_status], TECH_REPAIR_NAME); informcom_service: งานบริการ IT (ID, REPAIR_INDEX_ID, REPAIR_SERVICE_NAME, REPAIR_SUM_PRICE)
- ปีงบประมาณไทยเริ่ม 1 ต.ค.: ปีงบ พ.ศ. = YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) + 543 (ใช้กับ YEAR_ID ของตารางแจ้งซ่อม); ช่วงวันที่ของปีงบใช้ BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,'-10-01') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),'-09-30')

กฎสำคัญ:
1. ถามจำนวน/มูลค่าครุภัณฑ์ 'ที่ใช้งานอยู่' = STATUS_ID = '1' AND STATUS_DELETE = 'false'; มูลค่า 'ตามราคาซื้อ' = SUM(PRICE_PER_UNIT), มูลค่า 'ตามบัญชี/สุทธิ' = DEP_VALUE ของ asset_depreciate เดือนปัจจุบัน
2. ถามระดับรายชิ้น (เลขครุภัณฑ์/ชื่อ/ยี่ห้อ/รุ่น/Serial/หน่วยงาน/วันที่ได้รับ/ราคา) ค้นด้วย ARTICLE_NUM หรือ ARTICLE_NAME LIKE แล้วแสดงครบ; ถามระดับบริษัทผู้ขาย JOIN supplies_vendor
3. ห้ามแสดงเบอร์โทรผู้แจ้งซ่อม/ผู้ขาย ที่อยู่ อีเมล บัญชีธนาคาร และคอลัมน์รูปภาพ (IMG, IMAGES, *_IMG, QRCODE)
4. ครุภัณฑ์รายตัวที่ถืออยู่โดยบุคคล (PERSON_ID) ไม่แสดงเป็นรายชื่อบุคคล ให้สรุปที่ระดับหน่วยงาน
",
            'incident' => "
-- ฐานข้อมูล Backoffice (บริหารความเสี่ยง/อุบัติการณ์ RM) — ใช้ตารางและคอลัมน์ตามนี้เท่านั้น
- risk_rep: รายงานอุบัติการณ์ 1 แถว = 1 เหตุการณ์ (RISKREP_ID [PK], RISKREP_NO [เลขที่ เช่น R70-00041], RISKREP_DATESAVE [วันที่รายงาน], RISKREP_STARTDATE [วันที่เกิดเหตุ], RISKREP_TIME, RISKREP_DETAILRISK [รายละเอียดเหตุการณ์ (ข้อความอิสระ อาจมี HN/AN)], RISKREP_BASICMANAGE [การแก้ไขเบื้องต้น], RISKREP_LEVEL, RISKREP_DEPARTMENT_SUB, RISKREP_LOCAL, RISK_REPPROGRAM_ID, RISK_REPPROGRAMSUB_ID, RISK_REPPROGRAMSUBSUB_ID, RISK_REPTYPERESON_ID, RISK_REPTYPERESONSYS_ID, RISKREP_STATUS, BUDGET_YEAR [ปีงบ พ.ศ. varchar], LEADER_PERSON_NAME [หัวหน้าผู้รับผิดชอบ], RISKREP_TYPE) — คอลัมน์รหัสทั้งหมดเป็น varchar → JOIN ด้วย CAST(col AS UNSIGNED)
  • ต้องกรอง RISKREP_STATUS <> 'CANCEL' (ยกเลิก; มีค่า 'CANCELED' อีก 1 แถว) ทุกครั้งที่นับอุบัติการณ์
  • ช่วงเวลา: ใช้ RISKREP_DATESAVE BETWEEN วันเริ่ม–สิ้นสุดปีงบ (ห้ามครอบ YEAR()/MONTH()); ปีงบ พ.ศ. = BUDGET_YEAR
  • ระดับ: LEFT JOIN risk_rep_level l ON l.RISK_REP_LEVEL_ID = CAST(r.RISKREP_LEVEL AS UNSIGNED) → l.RISK_REP_LEVEL_NAME: A–I = อุบัติการณ์ทางคลินิก (A,B=ยังไม่ถึงผู้ป่วย, C,D=ถึงผู้ป่วยไม่เป็นอันตราย, E–I = เป็นอันตราย/รุนแรง), 1–5 = ความเสี่ยงทั่วไป (ตามมูลค่าความเสียหาย) — 'รุนแรง' ในความหมายเริ่มต้น = E,F,G,H,I; ไม่มีระดับ (NULL) ประมาณ 3%
  • หน่วยงาน: LEFT JOIN hrd_department_sub_sub ds ON ds.HR_DEPARTMENT_SUB_SUB_ID = CAST(r.RISKREP_DEPARTMENT_SUB AS UNSIGNED) → ds.HR_DEPARTMENT_SUB_SUB_NAME (ใช้ตารางนี้เท่านั้น ไม่ใช่ hrd_department_sub)
  • สถานที่เกิดเหตุ: LEFT JOIN risk_rep_location loc ON loc.RISK_LOCATION_ID = CAST(r.RISKREP_LOCAL AS UNSIGNED) (RISKREP_LOCATION_ID เป็นอีกชุดรหัส ห้ามใช้ JOIN กับ risk_rep_location)
  • สถานะ: RISKREP_STATUS = REPORT (รายงาน) → CHECK (ตรวจสอบ) → CONFIRM (ยืนยันความเสี่ยง) → SUCCESS (สรุปรายงาน) | CANCEL; ชื่อไทยใน risk_status (RISK_STATUS_NAME = รหัส, RISK_STATUS_NAME_TH); 'ยังไม่ปิด' = REPORT/CHECK/CONFIRM
- risk_rep_level (RISK_REP_LEVEL_ID, RISK_REP_LEVEL_NAME, RISK_REP_LEVEL_DETAIL), risk_rep_program: โปรแกรมความเสี่ยง (RISK_REPPROGRAM_ID, RISK_REPPROGRAM_NAME): 1=ด้านคลินิก, 2=ความคลาดเคลื่อนทางยา (Med Error), 3=ควบคุมป้องกันการติดเชื้อ, 4=สิ่งแวดล้อม/ความปลอดภัย/สาธารณูปโภค, 5=เครื่องมือ/อุปกรณ์การแพทย์, 6=บุคลากรและการสื่อสาร, 7=ข้อมูลและสารสนเทศ, 8=สิทธิผู้ป่วย/จริยธรรม/ข้อร้องเรียน, 9=การเงินและพัสดุ
- risk_rep_program_sub: หัวข้อย่อย (RISK_REPPROGRAMSUB_ID, RISK_REPPROGRAMSUB_NAME, RISK_REPPROGRAM_ID) — ของโปรแกรม 2 คือขั้นตอน Med Error: Prescribing, Transcribing, Pre-Dispensing, Dispensing, Administration; risk_rep_program_subsub: (RISK_REPPROGRAMSUBSUB_ID, RISK_REPPROGRAMSUBSUB_NAME, RISK_REPPROGRAMSUB_ID)
- risk_rep_typereason: กลุ่มสาเหตุ (RISK_REPTYPERESON_ID, RISK_REPTYPERESON_NAME: ผู้ป่วย/เจ้าหน้าที่/ทีมงาน/กระบวนการทำงาน/เครื่องมือ/สิ่งแวดล้อม/ปัจจัยภายนอก/อื่นๆ); risk_rep_typereason_sys: สาเหตุเชิงระบบ (RISK_REPTYPERESONSYS_ID, RISK_REPTYPERESONSYS_NAME)
- risk_rep_location: สถานที่เกิดเหตุ (RISK_LOCATION_ID, RISK_LOCATION_NAME เช่น OPD, IPD, อุบัติเหตุ-ฉุกเฉิน, ห้องคลอด, ห้องผ่าตัด)
- risk_recheck: บันทึกการทบทวน/ติดตามอุบัติการณ์ (RISK_RECHECK_ID, RISK_RECHECK_RISKID = risk_rep.RISKREP_ID, RISK_RECHECK_DATE, RISK_RECHECK_HEAD, RISK_RECHECK_DETAIL)
- budget_year: ปีงบประมาณ (LEAVE_YEAR_ID [พ.ศ.], LEAVE_YEAR_NAME, DATE_BEGIN, DATE_END)

กฎสำคัญ:
1. ห้ามแสดงระดับ/โปรแกรม/หน่วยงานเป็นรหัสดิบ ต้อง JOIN แสดงชื่อ; ถ้าไม่มีให้ COALESCE เป็น 'ไม่ระบุ...'
2. ห้ามแสดงชื่อผู้ป่วย/ผู้ได้รับผลกระทบ (คอลัมน์ RISKREP_USEREFFECT_FULLNAME ถูกบล็อก) — รายละเอียดเหตุการณ์ให้ตัดสั้น LEFT(RISKREP_DETAILRISK, 150) และสรุปเป็นสถิติเมื่อถามภาพรวม
3. ปีงบประมาณไทยเริ่ม 1 ต.ค.: ช่วงวันที่ BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,'-10-01') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),'-09-30')
4. Med Error จากระบบ HOSxP (ตาราง med_error ละเอียดถึงรายยา) ใช้ db=hosxp; Med Error ที่รายงานเข้าระบบ RM ใช้ risk_rep โปรแกรม 2 (db=backoffice) — สองแหล่งนี้คนละชุดข้อมูล ห้าม JOIN ข้ามฐาน
5. RCA (การวิเคราะห์สาเหตุรากเหง้า) เก็บใน SmartData (db=mysql ตาราง root_cause_analyses) เชื่อมกับ risk_rep ด้วย incident_id = RISKREP_ID แต่ JOIN ข้ามฐานข้อมูลไม่ได้
",
            default => $this->getSchemaContext($query),
        };
    }

    /**
     * Get Complete Backoffice Schema Dictionary & Domain Rules
     */
    public function getSchemaContext(string $query = ''): string
    {
        return "
-- ฐานข้อมูล Backoffice (ระบบบริหารงานโรงพยาบาล v5.6.1.1)

1. คลังพัสดุ และการเบิกจ่ายพัสดุ (Warehouse & Inventory):
- warehouse_store: คลังพัสดุหลัก (STORE_ID, STORE_NAME, STORE_TYPE_ID)
- warehouse_treasury: คลังย่อย/คลังประจำหน่วยงาน (TREASURY_ID, TREASURY_NAME, HR_DEPARTMENT_SUB_SUB_ID)
- warehouse_request: ใบขอเบิกพัสดุ (WAREHOUSE_ID, WAREHOUSE_REQUEST_CODE [เลขที่ใบเบิก เช่น 'RE-690441'], WAREHOUSE_DATE_WANT [วันที่ต้องการ YYYY-MM-DD], WAREHOUSE_DATE_TIME_SAVE [วันเวลาบันทึก], WAREHOUSE_SAVE_HR_NAME [ชื่อผู้บันทึก/ขอเบิก], WAREHOUSE_STATUS [สถานะใบเบิก เช่น 'Approve','Pending'], INVEN_ID [คลังย่อย])
- warehouse_request_sub: รายการพัสดุในใบขอเบิก (WAREHOUSE_REQUEST_SUB_ID, WAREHOUSE_REQUEST_ID [เชื่อม warehouse_request.WAREHOUSE_ID], WAREHOUSE_REQUEST_SUB_DETAIL_ID [รหัสพัสดุเชื่อม supplies.ID], WAREHOUSE_REQUEST_SUB_AMOUNT [จำนวนที่ขอเบิก], WAREHOUSE_REQUEST_SUB_PRICE [ราคาต่อหน่วย], WAREHOUSE_REQUEST_SUB_SUM_PRICE [ราคารวม])
- warehouse_treasury_pay: การตัดจ่ายพัสดุจากคลังย่อย (TREASURT_PAY_ID, TREASURT_PAY_NAME [หน่วยงาน], TREASURT_PAY_REQUEST_HR_NAME [ผู้เบิก], objective_text [วัตถุประสงค์], created_at)
- warehouse_check_receive: การตรวจรับพัสดุเข้าคลัง (RECEIVE_CHECK_ID, RECEIVE_CHECK_CODE [เลขที่รับเข้า], RECEIVE_CHECK_DATE [วันที่รับ], SUPPLIER_NAME [ผู้จำหน่าย], TOTAL_PRICE [มูลค่ารวม])

2. คลังยาและเวชภัณฑ์ (Medicine & Pharmacy Stock):
- medicine_drug: ทะเบียนยาและเวชภัณฑ์ (id, generic_name [ชื่อสามัญ], trade_name [ชื่อทางการค้า], thai_name [ชื่อไทย], tpu_number [รหัส TPU], icode [รหัสเชื่อม HOSxP], med_warehouse_id [คลังยาหลัก])
- medicine_warehouse_items: รายการยาคงคลัง (id, warehouse_id [คลัง], distributor_id [ผู้จัดจำหน่าย], created_at)
- medicine_warehouse_request: ใบขอเบิกยาและเวชภัณฑ์ (id, code [เลขที่ใบเบิก เช่น 'RE-6901002'], status ['Approve','Pending'], reason [เหตุผล], request_date [วันที่ขอ], pay_date [วันที่จ่าย], warehouse_id [คลังหลัก], treasury_id [คลังย่อย], value [มูลค่ารวม], created_at)
- medicine_warehouse_request_list: รายการยาที่ขอเบิก (id, request_id [เชื่อม medicine_warehouse_request], medicine_id [รหัสยาเชื่อม medicine_drug.id], req_qty [จำนวนขอเบิก], pay_qty [จำนวนจ่ายจริง], unit_price [ราคาต่อหน่วย], value [มูลค่า])
- medicine_warehouse_receive: การรับยาเข้าคลัง (id, code [เลขที่รับเข้า], warehouse_id, po_code [เลขที่ PO], invoice_code [ใบส่งของ], distributor_id, receive_datetime [วันที่รับ], value [มูลค่า])
- medicine_warehouse_export: การจ่ายยาออกจากคลังไปยังคลังย่อย/ตึก (id, req_id, treasury_id [คลังย่อย], medicine_id [รหัสยา], quantity [จำนวนจ่าย], price [ราคา], created_at)
- medicine_purchase_order: การสั่งซื้อยาและเวชภัณฑ์ (id, po_code, order_date, vendor_id, total_price, delivery_date)

3. พัสดุและการจัดซื้อจัดจ้าง (Supplies & Procurement):
- supplies: ทะเบียนวัสดุ/พัสดุโรงพยาบาล (ID, SUP_FSN_NUM [รหัส FSN], SUP_NAME [ชื่อวัสดุพัสดุ], SUP_TYPE_ID [รหัสหมวด เชื่อม supplies_type.SUP_TYPE_ID], PRICE_LAST [ราคาซื้อล่าสุด], PRICE_CENTER [ราคากลาง])
- supplies_type: หมวดหมู่ประเภทพัสดุ/วัสดุ (SUP_TYPE_ID [PK], SUP_TYPE_NAME เช่น 'วัสดุการแพทย์ทั่วไป', 'วัสดุทันตกรรม', 'วัสดุวิทยาศาสตร์หรือการแพทย์', 'วัสดุงานบ้านงานครัว', 'วัสดุบริโภค', 'วัสดุคอมพิวเตอร์', 'วัสดุสำนักงาน', 'ครุภัณฑ์การแพทย์', 'ครุภัณฑ์สำนักงาน', 'ครุภัณฑ์คอมพิวเตอร์')
- supplies_con: สัญญาจัดซื้อจัดจ้าง/โครงการ (ID, CON_NUM [เลขที่สัญญา/ข้อตกลง], CON_YEAR_ID [ปีงบประมาณ พ.ศ. เช่น '2569'], DATE_REGIS [วันที่ลงทะเบียน], DEP_REQUEST_NAME [ฝ่ายที่ขอซื้อ], PERSON_REQUEST_NAME [ผู้ขอซื้อ], CON_PROJECT_NAME [ชื่อโครงการ], EGP_PLAN_NAME)
- supplies_con_list: รายการสิ่งของในสัญญาจัดซื้อ (ID, CON_ID [เชื่อม supplies_con.ID], SUP_NAME [ชื่อรายการสินค้า], SUP_TOTAL [จำนวน], PRICE_PER_UNIT [ราคาต่อหน่วย], PRICE_SUM [ราคารวม])
- supplies_vendor: ทะเบียนบริษัทคู่ค้า/ผู้จัดจำหน่ายพัสดุ (VENDOR_ID, VENDOR_NAME)

4. งานทรัพย์สินและครุภัณฑ์ (Assets & Articles):
- asset_article: ทะเบียนครุภัณฑ์โรงพยาบาล (รายชิ้น มีเลขครุภัณฑ์และสถานที่ตั้งชัดเจน) (
    ARTICLE_ID [รหัสครุภัณฑ์ PK],
    ARTICLE_NUM [เลขครุภัณฑ์ เช่น '7440-001-0006/11'],
    ARTICLE_NAME [ชื่อครุภัณฑ์ เช่น 'เครื่องคอมพิวเตอร์ All In One สำหรับงานประมวลผล', 'เครื่องคอมพิวเตอร์ สําหรับงานประมวลผล แบบที่ 1', 'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', 'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานประมวลผล', 'เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 1'],
    DECLINE_ID [รหัสประเภทครุภัณฑ์ เชื่อม supplies_decline.DECLINE_ID: โดย 18='ครุภัณฑ์คอมพิวเตอร์', 5='ครุภัณฑ์สำนักงาน', 6='ครุภัณฑ์ยานพาหนะและขนส่ง', 17='ครุภัณฑ์วิทยาศาสตร์และการแพทย์'],
    STATUS_ID [สถานะครุภัณฑ์ เชื่อม asset_status.STATUS_ID: โดย 1='ปกติ', 2='จำหน่ายแล้ว' (แทงจำหน่าย), 3='รอจำหน่าย', 4='ถูกยืม'],
    PRICE_PER_UNIT [ราคาต่อหน่วย/มูลค่า],
    RECEIVE_DATE [วันที่ได้มา/ตรวจรับ],
    DEP_SUB_SUB_NAME [ชื่อหน่วยงาน/งานย่อยที่ครอบครองหรือสถานที่ตั้ง เช่น 'กลุ่มงานการพยาบาล', 'ศูนย์คอมพิวเตอร์', 'ห้องฉุกเฉิน', 'งานเทคนิคการแพทย์'],
    SERIAL_NO [หมายเลขซีเรียลเครื่อง]
  )
- supplies_decline: ประเภทหมวดหมู่ครุภัณฑ์ (DECLINE_ID [PK], DECLINE_NAME เช่น 18='ครุภัณฑ์คอมพิวเตอร์', 5='ครุภัณฑ์สำนักงาน', 6='ครุภัณฑ์ยานพาหนะ', 17='ครุภัณฑ์วิทยาศาสตร์และการแพทย์')
- asset_status: สถานะครุภัณฑ์ (STATUS_ID [PK], STATUS_NAME เช่น 1='ปกติ', 2='จำหน่ายแล้ว', 3='รอจำหน่าย', 4='ถูกยืม')
- asset_depreciate: ค่าเสื่อมราคาครุภัณฑ์ (DEP_ID, DEP_ASSET_ID, DEP_YEAR [ปีงบ], DEP_PRICE, DEP_VALUE [มูลค่าคงเหลือ])
- asset_dispose: ทะเบียนครุภัณฑ์ที่แทงจำหน่าย (DISPOSE_ID, ARTICLE_ID, DISPOSE_DATE, DISPOSE_REASON)

5. งานซ่อมบำรุง / ศูนย์คอมพิวเตอร์ / ศูนย์เครื่องมือแพทย์ (Maintenance & Repairs):
- informrepair_index: การแจ้งซ่อมบำรุงทั่วไปและอาคารสถานที่ (ID, REPAIR_ID [เลขที่แจ้งซ่อม เช่น 'R69-00530'], YEAR_ID [ปีงบประมาณ], REPAIR_NAME [ชื่อเรื่อง/สิ่งที่ชำรุด], SYMPTOM [อาการชำรุด], USRE_REQUEST_NAME [ผู้แจ้งซ่อม], DATE_TIME_REQUEST [วันเวลาแจ้ง], REPAIR_STATUS [สถานะการซ่อม เช่น 'REQUEST','SUCCESS'], STATUS)
- informcom_repair: การแจ้งซ่อมคอมพิวเตอร์และอุปกรณ์ไอที (ID, REPAIR_ID [เลขที่แจ้งซ่อมคอม เช่น 'C69-00009'], YEAR_ID, ARTICLE_ID [รหัสครุภัณฑ์ที่ซ่อม], USRE_REQUEST_NAME [ผู้แจ้ง], REPAIR_NAME [เรื่องที่แจ้ง], SYMPTOM [อาการเสีย], DATE_TIME_REQUEST [วันเวลาแจ้ง], REPAIR_STATUS [สถานะการซ่อม เช่น 'REQUEST','RECEIVE','SUCCESS'], REPAIR_STATUS_SUB)
- informcom_service: งานบริการศูนย์คอมพิวเตอร์ (ID, SERVICE_NAME, USER_REQUEST_NAME, DATE_TIME_REQUEST)

6. งานยานพาหนะ (Vehicle & Ambulance Refer):
- vehicle_car_reserve: การขอใช้รถยนต์ส่วนกลาง/รถตู้ (RESERVE_ID, RESERVE_PERSON_NAME [ผู้ขอใช้รถ], RESERVE_LOCATION [สถานที่ไป], DATE_TIME_REQUEST, DATE_BEGIN, DATE_END, STATUS)
- vehicle_car_refer: การใช้รถพยาบาลส่งต่อผู้ป่วยฉุกเฉิน Refer (REFER_ID, REFER_LOCATION [รพ.ปลายทาง], DRIVER_NAME [พนักงานขับรถ], NURSE_NAME [พยาบาลเวร], USER_CREATED_NAME, DATE_TIME_REQUEST)

7. งานจองห้องประชุม (Meeting Room):
- meetingroom_service: การจองห้องประชุม (ID, ROOM_ID [รหัสห้องประชุม], PERSON_REQUEST_NAME [ผู้ขอใช้], SERVICE_STORY [หัวข้อ/วาระประชุม], DATE_BEGIN [วันที่เริ่ม], DATE_END [วันที่สิ้นสุด], TIME_BEGIN [เวลาเริ่ม], TIME_END [เวลาสิ้นสุด], TOTAL_PEOPLE [จำนวนผู้เข้าประชุม])

8. บุคลากร, เงินเดือน, ลงเวลา, ตารางเวร และการลา (HR, Payroll, Shift & Attendance):
1. ทะเบียนบุคลากร:
- hrd_person: บุคลากร (ID [PK, ใช้เชื่อมตารางอื่นเป็น person_id/PERSON_ID/USER_ID], HR_PREFIX_ID, HR_FNAME, HR_LNAME, HR_DEPARTMENT_ID [กลุ่มงาน], HR_DEPARTMENT_SUB_ID [งาน], HR_DEPARTMENT_SUB_SUB_ID [หน่วยงานย่อย], HR_POSITION_ID, HR_PERSON_TYPE_ID, HR_STATUS_ID, SEX, HR_BIRTHDAY [ค.ศ.], HR_STARTWORK_DATE [วันบรรจุ/เริ่มงาน], HR_WORK_END_DATE)
  * HR_STATUS_ID: 1=ทำงานปกติ, 2=ลาศึกษาต่อ, 3=ช่วยราชการ, 4=พักราชการ, 5=ลาออก, 6=ให้ออก, 7=ย้าย, 8=เกษียณ — นับกำลังคนปัจจุบันให้กรอง `HR_STATUS_ID = 1`
  * ห้าม SELECT เลขบัตรประชาชน เบอร์โทร ที่อยู่ อีเมล บัญชีธนาคาร ลายนิ้วมือ รหัสผ่าน/โทเคน และเงินเดือนรายบุคคล (PDPA) — ระบบจะบล็อกให้ แม้ผู้ใช้ขอ
- hrd_person_type: ประเภทบุคลากร (HR_PERSON_TYPE_ID, HR_PERSON_TYPE_NAME: 1=ข้าราชการ, 2=ลูกจ้างประจำ, 3=พนักงานราชการ, 4=พนักงานกระทรวงสาธารณสุข, 5=ลูกจ้างรายเดือน, 6=ลูกจ้างรายวัน, 7=ผู้พิเศษ)
- hrd_position: ตำแหน่งสายงาน (HR_POSITION_ID, HR_POSITION_NAME)
- hrd_department: กลุ่มงาน (HR_DEPARTMENT_ID, HR_DEPARTMENT_NAME) · hrd_department_sub: งาน (HR_DEPARTMENT_SUB_ID, HR_DEPARTMENT_SUB_NAME, HR_DEPARTMENT_ID) · hrd_department_sub_sub: หน่วยงานย่อย (HR_DEPARTMENT_SUB_SUB_ID, HR_DEPARTMENT_SUB_SUB_NAME, HR_DEPARTMENT_SUB_ID, ACTIVE ['True'=เปิดใช้งาน, 'False'=ปิดใช้งาน])
- hrd_status: สถานะ (HR_STATUS_ID, HR_STATUS_NAME) · hrd_prefix: คำนำหน้า (HR_PREFIX_ID)
- hrd_tr_train_spacial: ประวัติอบรมพิเศษ (PERSON_ID [varchar, เชื่อม hrd_person.ID ด้วย CAST(PERSON_ID AS UNSIGNED)], DATE_BEGIN, DATE_END, TRAIN_NAME, SCHOOL_NAME)

2. ตารางเวร (shift_schedule_summary = เวรที่อนุมัติแล้ว รวมการแลกเวร · ตารางที่ยังรออนุมัติยังไม่เข้า summary ต้องอ่านจาก shift_schedule_allocate):
- shift_schedule_allocate: เวรตามแผนของทุกตาราง (schedule_id [เชื่อม shift_schedule.id], person_id [เชื่อม hrd_person.ID], shift_id, shift_date)
  * ถามว่าใครอยู่เวร ให้รวม summary กับ allocate ที่ shift_schedule.status IN ('Pending','Verify','Approve','Inform') และแสดงคอลัมน์สถานะตารางเวรเสมอ (ดูตัวอย่าง)
- shift_schedule_summary: เวรรายวันของแต่ละคน (person_id [เชื่อม hrd_person.ID], shift_date, shift_id [เชื่อม operate_job.OPERATE_JOB_ID], type ['Original'=ตามตารางเดิม, 'Transfer'=ได้มาจากการแลกเวร], exchanging)
- operate_job: ชนิดเวร (OPERATE_JOB_ID, OPERATE_JOB_NAME [ช=เช้า, บ=บ่าย, ด=ดึก ฯลฯ ชื่อซ้ำได้หลายรหัส ให้จัดกลุ่มด้วยชื่อ+เวลา], OPERATE_JOB_TIMEBIGEN, OPERATE_JOB_TIMEEND, OPERATE_JOB_TYPE_ID, is_active)
- shift_schedule: ตารางเวรรายเดือนของหน่วยงาน (id, schedule_year [ค.ศ.], schedule_month, name, group_name, section_id, status ['Draft'=ร่าง, 'Pending'=รอตรวจ, 'Verify'=ตรวจแล้ว, 'Allow'=อนุมัติ, 'Disallow'/'Disverify'=ไม่อนุมัติ/ไม่ผ่านตรวจ, 'Cancel'=ยกเลิก])
- shift_schedule_exchange: คำขอแลกเวร (id, status, from_person_id, from_shift_date, from_shift_id, to_person_id, to_shift_date, to_shift_id, reason, created_at)
- shift_schedule_exchange_status: คำแปลสถานะ (status, status_th เช่น APPROVED=อนุมัติ, PENDING=รอตอบรับ, ACCEPTED=รออนุมัติ, REJECTED=ไม่ตอบรับ, CANCEL=ยกเลิก)

3. การลงเวลา:
- checkin_shift_summary: สรุปสแกนเข้า-ออกตามเวร (USER_ID [เชื่อม hrd_person.ID], DEPARTMENT_SUB_SUB_ID, SHIFT_ID [เชื่อม operate_job], SHIFT_DATE, SCAN_START_DATETIME [สแกนเข้า, NULL=ไม่มีสแกน], SCAN_END_DATETIME [สแกนออก])
- checkin_device_time_attendance: การสแกนดิบจากเครื่อง (user_id [รหัสในเครื่องสแกน ไม่ใช่ hrd_person.ID โดยตรง], time_attendance) — มีวันที่ผิดปกติปะปน ให้จำกัดช่วงวันที่เสมอ ใช้ถามภาพรวมจำนวนสแกนเท่านั้น

4. การลา:
- gleave_register: ใบลา (ID, LEAVE_PERSON_ID [เชื่อม hrd_person.ID], LEAVE_YEAR_ID [ปีงบ พ.ศ. เช่น 2569], LEAVE_TYPE_CODE [รหัส 2 หลัก เช่น '04' → เชื่อม gleave_type.LEAVE_TYPE_ID ด้วย CAST(LEAVE_TYPE_CODE AS UNSIGNED)], LEAVE_DATE_BEGIN, LEAVE_DATE_END, LEAVE_DATE_SUM [จำนวนวันลา], LEAVE_STATUS_CODE ['Allow'=อนุมัติแล้ว, 'Approve'=เห็นชอบ, 'Pending'=รอ, 'Cancel'=ยกเลิก])
  * นับ/รวมวันลา ให้กรอง `LEAVE_STATUS_CODE = 'Allow'` เว้นแต่ผู้ใช้ถามเรื่องใบลาที่รอหรือยกเลิก
- gleave_type: ประเภทการลา (LEAVE_TYPE_ID: 1=ลาป่วย, 2=ลาคลอดบุตร, 3=ลากิจ, 4=ลาพักผ่อน, 5=ลาประกอบพิธีทางศาสนา, 8=ลาศึกษา/ฝึกอบรม ฯลฯ, LEAVE_TYPE_NAME)
- gleave_over: วันลาสะสม/คงเหลือ (PERSON_ID, OVER_YEAR_ID [ปีงบ พ.ศ.], DAY_LEAVE_OVER, DAY_LEAVE_BALANCE [คงเหลือ], DAY_LEAVE_COLLECT, HR_PERSON_TYPE_ID)
- gleave_status: คำแปลสถานะใบลา (STATUS_CODE, STATUS_NAME)

5. เงินเดือน/ค่าตอบแทน (ตอบเฉพาะภาพรวม ไม่ระบุรายบุคคล):
- salary_all: รายการเบิกจ่ายต่อเดือน (SALARYALL_ID, SALARYALL_YEAR_ID [ปีงบ พ.ศ. เช่น 2570], year [ปี ค.ศ. ของเดือนนั้น], SALARYALL_MONTH_ID [1-12 เป็นข้อความ], SALARYALL_TYPE [เช่น 'compen'], SALARYALL_TOTAL [ยอดเงิน เป็น varchar → ต้อง CAST(... AS DECIMAL(14,2)) ก่อน SUM])
- salary_all_receive: รายการรับ (SALARYALL_ID, SALARYALL_RECEIVE_LISTNAME [ชื่อรายการ เช่น เงินเดือน, OT, ค่าจ้างรายวัน], SALARYALL_RECEIVE_AMOUNT [varchar → CAST], year, SALARYALL_RECEIVE_MONTH, is_tax)
- salary_all_pay: รายการหัก (SALARYALL_ID, SALARYALL_PAY_LISTNAME, SALARYALL_PAY_AMOUNT [varchar → CAST], year, SALARYALL_PAY_MONTH)

กฎสำคัญ:
1. ปีงบประมาณไทยเริ่ม 1 ต.ค. — ปีงบ พ.ศ. = (ปี ค.ศ. ของวันที่ + 3 เดือน) + 543 เช่น 6 ธ.ค. 2026 อยู่ปีงบ 2570
2. ถามรายชื่อ \"ใครอยู่เวร...\" ให้แสดงชื่อ-นามสกุล + ชื่อเวร + หน่วยงาน ได้ แต่ห้ามแสดงข้อมูลส่วนบุคคลอื่น
3. ถามเงินเดือนรายบุคคล ให้ปฏิเสธและเสนอสรุปยอดรวมต่อเดือน/ต่อประเภทแทน
4. ข้อมูลแพทย์ (ใบอนุญาต/สาขา) อยู่ในโมดูล HOSxP ให้แนะนำให้ถามที่นั่น

9. ระบบรายงานอุบัติการณ์และความเสี่ยงโรงพยาบาล (Hospital Risk Management System):
- risk_rep: รายงานอุบัติการณ์ความเสี่ยง (
    RISKREP_ID [รหัสอุบัติการณ์ PK],
    RISKREP_NO [เลขที่รายงาน เช่น 'R69-00270'],
    RISKREP_DATESAVE [วันที่บันทึกรายงาน YYYY-MM-DD เช่น '2026-08-15'],
    RISKREP_STARTDATE [วันที่เกิดอุบัติการณ์],
    RISKREP_TIME [เวลาเกิดเหตุ เช่น '10:00:00'],
    RISKREP_DETAILRISK [รายละเอียดเหตุการณ์ความเสี่ยง],
    RISKREP_BASICMANAGE [การแก้ไขปัญหาเบื้องต้น],
    RISKREP_LEVEL [รหัสระดับความรุนแรง เชื่อม risk_rep_level.RISK_REP_LEVEL_ID],
    RISK_REPPROGRAM_ID [รหัสโปรแกรมความเสี่ยงหลัก เชื่อม risk_rep_program.RISK_REPPROGRAM_ID],
    RISK_REPPROGRAMSUB_ID [รหัสโปรแกรมความเสี่ยงย่อย เชื่อม risk_rep_program_sub.RISK_REPPROGRAMSUB_ID],
    RISK_REPPROGRAMSUBSUB_ID [รหัสโปรแกรมความเสี่ยงย่อยเฉพาะ เชื่อม risk_rep_program_subsub.RISK_REPPROGRAMSUBSUB_ID],
    RISKREP_DEPARTMENT_SUB [รหัสหน่วยงานที่เกิดเหตุ/รายงาน เชื่อม risk_rep_department_sub หรือ hrd_department_sub],
    RISKREP_LOCATION_ID [รหัสสถานที่เกิดเหตุ เชื่อม risk_rep_location.RISK_LOCATION_ID],
    RISK_REPTYPERESON_ID [รหัสสาเหตุความเสี่ยง เชื่อม risk_rep_typereason.RISK_REPTYPERESON_ID],
    RISK_REPTYPERESONSYS_ID [รหัสระบบสาเหตุความเสี่ยง เชื่อม risk_rep_typereason_sys.RISK_REPTYPERESONSYS_ID],
    RISKREP_STATUS [สถานะความเสี่ยง เช่น 'REPORT', 'SUCCESS'],
    LEADER_PERSON_NAME [ชื่อหัวหน้า/ผู้รับผิดชอบ],
    RISKREP_USEREFFECT_FULLNAME [ชื่อผู้ได้รับผลกระทบ],
    BUDGET_YEAR [ปีงบประมาณ พ.ศ. เช่น 2569]
  )
- risk_rep_level: ตารางระดับความรุนแรงของอุบัติการณ์ความเสี่ยง (Lookup ระดับความรุนแรง):
  * RISK_REP_LEVEL_ID [รหัสระดับ PK ใช้เชื่อมกับ risk_rep.RISKREP_LEVEL]
  * RISK_REP_LEVEL_CODE [เช่น '00001', '00002']
  * RISK_REP_LEVEL_NAME [ชื่อระดับตัวอักษรหรือตัวเลข เช่น 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', '1', '2', '3', '4', '5']
  * RISK_REP_LEVEL_DETAIL [คำอธิบายความหมายระดับความรุนแรงภาษาไทย]:
    - A = '(เกิดที่นี่) เกิดเหตุการณ์ขึ้นจากตัวเองและค้นพบได้ด้วยตัวเอง สามารถปรับแก้ไขได้ ไม่ส่งผลกระทบถึงผู้อื่น'
    - B = '(เกิดที่ไกล) เกิดเหตุการณ์ส่งต่อไปที่ผู้อื่น แต่ตรวจพบแก้ไขได้ ยังไม่มีผลกระทบถึงผู้ป่วยหรือบุคลากร'
    - C = '(เกิดกับใคร) เกิดเหตุการณ์มีผลกระทบถึงผู้ป่วยหรือบุคลากร แต่ไม่เกิดอันตรายหรือเสียหาย'
    - D = '(ให้ระวัง) มีผลกระทบถึงผู้ป่วยหรือบุคลากร ต้องให้การดูแลเฝ้าระวังเป็นพิเศษ'
    - E = '(ต้องรักษา) เกิดอันตรายชั่วคราวที่ต้องแก้ไข/รักษาเพิ่มมากขึ้น'
    - F = '(เยียวยานาน) ต้องรักษาหรือนอนโรงพยาบาลนานขึ้น'
    - G = '(ต้องพิการ) ทำให้เกิดความพิการถาวรหรือเสียชื่อเสียง/มีเรื่องร้องเรียน'
    - H = '(ต้องการปั๊ม) มีผลทำให้ต้องทำการช่วยชีวิต CPR'
    - I = '(จำใจลา) เป็นสาเหตุทำให้เสียชีวิต'
    - 1 = 'ผลกระทบมูลค่าความเสียหาย 0-1,000 บาท'
    - 2 = 'ผลกระทบมูลค่าความเสียหาย 1,001-10,000 บาท'
- risk_rep_program: ตารางโปรแกรมความเสี่ยงหลัก (RISK_REPPROGRAM_ID [PK], RISK_REPPROGRAM_NAME เช่น '1.โปรแกรมด้านคลินิก', '2.โปรแกรมความคลาดเคลื่อนทางยา', '3.โปรแกรมการควบคุมและป้องกันการติดเชื้อในโรงพยาบาล', '4.โปรแกรมสิ่งแวดล้อม ความปลอดภัย สาธารณูปโภค', '5.โปรแกรมด้านเครื่องมือ อุปกรณ์การแพทย์')
- risk_rep_program_sub: ตารางโปรแกรมความเสี่ยงย่อย (RISK_REPPROGRAMSUB_ID [PK], RISK_REPPROGRAMSUB_NAME, RISK_REPPROGRAM_ID)
- risk_rep_department_sub: ตารางหน่วยงานความเสี่ยง (RISK_REP_DEPARTMENT_SUBID [PK], RISK_REP_DEPARTMENT_SUBNAME เช่น 'งานการพยาบาลผู้ป่วยใน', 'งานเทคนิคการแพทย์', 'งานป้องกันและควบคุมโรค', 'องค์กรแพทย์')
- risk_rep_location: ตารางสถานที่เกิดเหตุ (RISK_LOCATION_ID [PK], RISK_LOCATION_NAME เช่น 'OPD', 'IPD', 'ห้องคลอด', 'ห้องฉุกเฉิน')
- risk_rep_typereason: ตารางสาเหตุความเสี่ยง (RISK_REPTYPERESON_ID [PK], RISK_REPTYPERESON_NAME เช่น 'ผู้ป่วย', 'บุคลากร', 'เครื่องมือ')
- risk_rep_typereason_sys: ตารางระบบสาเหตุความเสี่ยง (RISK_REPTYPERESONSYS_ID [PK], RISK_REPTYPERESONSYS_NAME)
- risk_status: ตารางสถานะความเสี่ยง (RISK_STATUS_ID, RISK_STATUS_NAME, RISK_STATUS_NAME_TH เช่น 'รายงาน', 'ดำเนินการ', 'เสร็จสิ้น')

* กฎสำคัญ Backoffice & Lookup Tables:
1. การสอบถามระดับความรุนแรงความเสี่ยง (Risk Severity Level):
   - ห้ามแสดงค่า RISKREP_LEVEL เป็นตัวเลข ID ดิบๆ เด็ดขาด!
   - ต้อง LEFT JOIN risk_rep_level lvl ON lvl.RISK_REP_LEVEL_ID = r.RISKREP_LEVEL
   - ให้แสดงผลชื่อระดับและคำอธิบายภาษาไทยเสมอ เช่น:
     COALESCE(CONCAT('ระดับ ', lvl.RISK_REP_LEVEL_NAME, ' : ', lvl.RISK_REP_LEVEL_DETAIL), 'ไม่ระบุระดับความรุนแรง') AS 'ระดับความรุนแรง'
   - ตัวอย่างคำสั่งเมื่อถาม 'บันทึกความเสี่ยงแยกตามระดับความรุนแรง':
     SELECT 
       COALESCE(CONCAT('ระดับ ', lvl.RISK_REP_LEVEL_NAME, ' : ', lvl.RISK_REP_LEVEL_DETAIL), 'ไม่ระบุระดับความรุนแรง') AS 'ระดับความรุนแรง',
       COUNT(*) AS 'จำนวนอุบัติการณ์'
     FROM risk_rep r
     LEFT JOIN risk_rep_level lvl ON lvl.RISK_REP_LEVEL_ID = r.RISKREP_LEVEL
     WHERE r.RISKREP_DATESAVE BETWEEN ? AND ?
     GROUP BY r.RISKREP_LEVEL, lvl.RISK_REP_LEVEL_NAME, lvl.RISK_REP_LEVEL_DETAIL
     ORDER BY COUNT(*) DESC
2. การสอบถามโปรแกรมความเสี่ยง / เรื่องความเสี่ยง:
   - ต้อง LEFT JOIN risk_rep_program prog ON prog.RISK_REPPROGRAM_ID = r.RISK_REPPROGRAM_ID แล้วดึง prog.RISK_REPPROGRAM_NAME
3. การสอบถามหน่วยงานที่เกิดเหตุ/รายงานในระบบความเสี่ยง:
   - ให้ LEFT JOIN risk_rep_department_sub rdep ON rdep.RISK_REP_DEPARTMENT_SUBID = r.RISKREP_DEPARTMENT_SUB
     LEFT JOIN hrd_department_sub hrd ON hrd.HR_DEPARTMENT_SUB_ID = r.RISKREP_DEPARTMENT_SUB
     แล้วใช้ COALESCE(rdep.RISK_REP_DEPARTMENT_SUBNAME, hrd.HR_DEPARTMENT_SUB_NAME, 'ไม่ระบุ') AS 'หน่วยงาน'
4. การสอบถามสถานที่เกิดเหตุความเสี่ยง:
   - ต้อง LEFT JOIN risk_rep_location loc ON loc.RISK_LOCATION_ID = r.RISKREP_LOCATION_ID แล้วดึง loc.RISK_LOCATION_NAME
5. คลังพัสดุทั่วไปใช้ตารางตระกูล warehouse_* ส่วนคลังยาและเวชภัณฑ์ใช้ตารางตระกูล medicine_warehouse_*
   - เบิกพัสดุ: warehouse_request_sub ต้อง JOIN supplies s ON s.ID = sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID เพื่อดึงชื่อพัสดุ s.SUP_NAME (ห้ามแสดงแค่ ID)
6. เจ้าหน้าที่ไอทีหรือสารสนเทศ สังกัดกลุ่มงานชื่อ 'กลุ่มงานสุขภาพดิจิทัล' ใน hrd_department
7. ปีงบประมาณใน Backoffice ส่วนใหญ่ใช้ พ.ศ. เช่น 2568, 2569 ในคอลัมน์ YEAR_ID, CON_YEAR_ID, BUDGET_YEAR
8. การสอบถามเครื่องคอมพิวเตอร์และครุภัณฑ์ (Assets & Equipment) ใน Backoffice:
   - ตารางหลักคือ `asset_article`
   - หากถามเกี่ยวกับเครื่องคอมพิวเตอร์ ให้กรองด้วย `(a.ARTICLE_NAME LIKE '%คอมพิวเตอร์%' OR a.DECLINE_ID = 18)`
   - สรุปภาพรวมแบบฉลาด (Smart Executive View): ให้แสดงทั้ง 'ประเภทครุภัณฑ์', 'จำนวนทั้งหมด', 'ใช้งานปกติ', 'จำหน่ายแล้ว' เสมอ เพื่อให้เห็นภาพรวมสถานะทันที:
     SELECT 
       a.ARTICLE_NAME AS 'ประเภทครุภัณฑ์',
       COUNT(a.ARTICLE_ID) AS 'จำนวนทั้งหมด',
       SUM(CASE WHEN a.STATUS_ID = 1 THEN 1 ELSE 0 END) AS 'ใช้งานปกติ',
       SUM(CASE WHEN a.STATUS_ID = 2 THEN 1 ELSE 0 END) AS 'จำหน่ายแล้ว'
     FROM asset_article a
     WHERE a.ARTICLE_NAME LIKE '%คอมพิวเตอร์%' OR a.DECLINE_ID = 18
     GROUP BY a.ARTICLE_NAME
     ORDER BY COUNT(a.ARTICLE_ID) DESC;
9. การสอบถามพัสดุและวัสดุสิ้นเปลือง (Supplies & Materials) ใน Backoffice:
   - ตารางหลักของวัสดุคือ `supplies` และเชื่อมหมวดหมู่วัสดุด้วย `supplies_type` (`s.SUP_TYPE_ID = t.SUP_TYPE_ID`)
   - หากถาม 'วัสดุมีกี่หมวด' หรือ 'แยกตามหมวดหมู่วัสดุ':
     SELECT 
       COALESCE(t.SUP_TYPE_NAME, 'ไม่ระบุหมวด') AS 'หมวดหมู่วัสดุ',
       COUNT(s.ID) AS 'จำนวนรายการพัสดุ'
     FROM supplies s
     LEFT JOIN supplies_type t ON t.SUP_TYPE_ID = s.SUP_TYPE_ID
     GROUP BY s.SUP_TYPE_ID, t.SUP_TYPE_NAME
     ORDER BY COUNT(s.ID) DESC;
10. การขอเบิกพัสดุ/ตัดจ่ายพัสดุคลัง (Warehouse Requisition & Disbursement):
    - เชื่อมต่อระหว่างใบขอเบิก `warehouse_request` กับรายการพัสดุ `warehouse_request_sub` และชื่อวัสดุ `supplies`:
      SELECT 
        w.WAREHOUSE_REQUEST_CODE AS 'เลขที่ใบเบิก',
        w.WAREHOUSE_DATE_TIME_SAVE AS 'วันที่ขอเบิก',
        w.WAREHOUSE_SAVE_HR_NAME AS 'ผู้ขอเบิก',
        w.WAREHOUSE_DEP_SUB_SUB_NAME AS 'หน่วยงานที่เบิก',
        s.SUP_NAME AS 'รายการวัสดุ',
        sub.WAREHOUSE_REQUEST_SUB_AMOUNT AS 'จำนวนขอเบิก',
        sub.WAREHOUSE_REQUEST_SUB_PRICE AS 'ราคาต่อหน่วย',
        sub.WAREHOUSE_REQUEST_SUB_SUM_PRICE AS 'ราคารวม'
      FROM warehouse_request_sub sub
      JOIN warehouse_request w ON w.WAREHOUSE_ID = sub.WAREHOUSE_REQUEST_ID
      JOIN supplies s ON s.ID = sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID
      ORDER BY w.WAREHOUSE_DATE_TIME_SAVE DESC
      LIMIT 50;
";
    }
}
