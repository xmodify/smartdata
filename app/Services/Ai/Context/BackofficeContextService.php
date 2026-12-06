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

        try {
            $deps = DB::connection('backoffice')->table('hrd_department')
                ->select(['HR_DEPARTMENT_ID', 'HR_DEPARTMENT_NAME'])
                ->limit(10)
                ->get();

            if ($deps->isEmpty()) {
                return null;
            }

            $lines = ["-- รายชื่อกลุ่มงาน/ฝ่ายหลัก (hrd_department ใน Backoffice):"];
            foreach ($deps as $d) {
                $lines[] = "  * ID `{$d->HR_DEPARTMENT_ID}`: {$d->HR_DEPARTMENT_NAME}";
            }

            return [
                'text' => implode("\n", $lines),
                'source' => 'ตาราง hrd_department (Backoffice)'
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
                'hr_payroll' => $this->getDepartmentContext($query),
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
- hrd_department: กลุ่มงาน (HR_DEPARTMENT_ID, HR_DEPARTMENT_NAME) · hrd_department_sub: งาน (HR_DEPARTMENT_SUB_ID, HR_DEPARTMENT_SUB_NAME, HR_DEPARTMENT_ID) · hrd_department_sub_sub: หน่วยงานย่อย (HR_DEPARTMENT_SUB_SUB_ID, HR_DEPARTMENT_SUB_SUB_NAME, HR_DEPARTMENT_SUB_ID)
- hrd_status: สถานะ (HR_STATUS_ID, HR_STATUS_NAME) · hrd_prefix: คำนำหน้า (HR_PREFIX_ID)
- hrd_tr_train_spacial: ประวัติอบรมพิเศษ (PERSON_ID [varchar, เชื่อม hrd_person.ID ด้วย CAST(PERSON_ID AS UNSIGNED)], DATE_BEGIN, DATE_END, TRAIN_NAME, SCHOOL_NAME)

2. ตารางเวร (ใช้ shift_schedule_summary เป็นเวรที่มีผลจริง รวมการแลกเวรแล้ว):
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
-- ฐานข้อมูล Backoffice (ขอบเขตเฉพาะโมดูลระบบคลังและเบิกจ่าย Warehouse & Medicine Stock)
1. คลังพัสดุและการเบิกจ่าย:
- warehouse_store: คลังพัสดุหลัก (STORE_ID, STORE_NAME, STORE_TYPE_ID)
- warehouse_treasury: คลังย่อย/คลังหน่วยงาน (TREASURY_ID, TREASURY_NAME, HR_DEPARTMENT_SUB_SUB_ID)
- warehouse_request: ใบขอเบิกพัสดุ (WAREHOUSE_ID, WAREHOUSE_REQUEST_CODE, WAREHOUSE_DATE_WANT, WAREHOUSE_DATE_TIME_SAVE, WAREHOUSE_SAVE_HR_NAME, WAREHOUSE_DEP_SUB_SUB_NAME, WAREHOUSE_STATUS, INVEN_ID)
- warehouse_request_sub: รายการพัสดุในใบขอเบิก (WAREHOUSE_REQUEST_SUB_ID, WAREHOUSE_REQUEST_ID, WAREHOUSE_REQUEST_SUB_DETAIL_ID [เชื่อม supplies.ID], WAREHOUSE_REQUEST_SUB_AMOUNT, WAREHOUSE_REQUEST_SUB_PRICE, WAREHOUSE_REQUEST_SUB_SUM_PRICE)
- warehouse_treasury_pay: การตัดจ่ายพัสดุคลังย่อย (TREASURT_PAY_ID, TREASURT_PAY_NAME, TREASURT_PAY_REQUEST_HR_NAME, objective_text, created_at)
- warehouse_check_receive: การตรวจรับพัสดุเข้าคลัง (RECEIVE_CHECK_ID, RECEIVE_CHECK_CODE, RECEIVE_CHECK_DATE, SUPPLIER_NAME, TOTAL_PRICE)

2. คลังยาและเวชภัณฑ์:
- medicine_drug: ทะเบียนยา (id, generic_name, trade_name, thai_name, tpu_number, icode, med_warehouse_id)
- medicine_warehouse_items: ยาคงคลัง (id, warehouse_id, distributor_id, created_at)
- medicine_warehouse_request: ใบขอเบิกยา (id, code, status, reason, request_date, pay_date, warehouse_id, treasury_id, value, created_at)
- medicine_warehouse_request_list: รายการยาขอเบิก (id, request_id, medicine_id, req_qty, pay_qty, unit_price, value)
- medicine_warehouse_receive: การรับยาเข้าคลัง (id, code, warehouse_id, po_code, invoice_code, distributor_id, receive_datetime, value)
- medicine_warehouse_export: การจ่ายยาออกคลัง (id, req_id, treasury_id, medicine_id, quantity, price, created_at)
- medicine_purchase_order: การสั่งซื้อยา (id, po_code, order_date, vendor_id, total_price, delivery_date)

3. ทะเบียนพัสดุและจัดซื้อจัดจ้าง:
- supplies: ทะเบียนวัสดุพัสดุ (ID, SUP_FSN_NUM, SUP_NAME, SUP_TYPE_ID, PRICE_LAST, PRICE_CENTER)
- supplies_type: หมวดหมู่วัสดุ (SUP_TYPE_ID, SUP_TYPE_NAME)
- supplies_con: สัญญาจัดซื้อจัดจ้าง (ID, CON_NUM, CON_YEAR_ID [พ.ศ.], DATE_REGIS, DEP_REQUEST_NAME, PERSON_REQUEST_NAME, CON_PROJECT_NAME)
- supplies_con_list: รายการในสัญญาจัดซื้อ (ID, CON_ID, SUP_NAME, SUP_TOTAL, PRICE_PER_UNIT, PRICE_SUM)
- supplies_vendor: บริษัทคู่ค้า (VENDOR_ID, VENDOR_NAME)

กฎสำคัญ:
1. รายการขอเบิก `warehouse_request_sub` ต้อง JOIN `supplies s ON s.ID = sub.WAREHOUSE_REQUEST_SUB_DETAIL_ID` เพื่อแสดงชื่อพัสดุ `s.SUP_NAME`
2. หมวดหมู่วัสดุใน `supplies` ต้อง LEFT JOIN `supplies_type t ON t.SUP_TYPE_ID = s.SUP_TYPE_ID`
3. ปีงบประมาณ `CON_YEAR_ID` ใช้ปี พ.ศ. (เช่น 2569)
",
            'asset' => "
-- ฐานข้อมูล Backoffice (ขอบเขตเฉพาะโมดูลงานทรัพย์สินและครุภัณฑ์ Asset & Maintenance)
- asset_article: ทะเบียนครุภัณฑ์รายชิ้น (ARTICLE_ID, ARTICLE_NUM, ARTICLE_NAME, DECLINE_ID [18=ครุภัณฑ์คอมพิวเตอร์, 5=ครุภัณฑ์สำนักงาน, 6=ยานพาหนะ, 17=วิทยาศาสตร์และการแพทย์], STATUS_ID [1=ปกติ, 2=จำหน่ายแล้ว, 3=รอจำหน่าย, 4=ถูกยืม], PRICE_PER_UNIT, RECEIVE_DATE, DEP_SUB_SUB_NAME, SERIAL_NO)
- supplies_decline: หมวดหมู่ครุภัณฑ์ (DECLINE_ID, DECLINE_NAME)
- asset_status: สถานะครุภัณฑ์ (STATUS_ID, STATUS_NAME)
- asset_depreciate: ค่าเสื่อมราคาครุภัณฑ์ (DEP_ID, DEP_ASSET_ID, DEP_YEAR [พ.ศ.], DEP_PRICE, DEP_VALUE)
- asset_dispose: ทะเบียนแทงจำหน่าย (DISPOSE_ID, ARTICLE_ID, DISPOSE_DATE, DISPOSE_REASON)
- informrepair_index: แจ้งซ่อมบำรุงทั่วไป (ID, REPAIR_ID, YEAR_ID [พ.ศ.], REPAIR_NAME, SYMPTOM, USRE_REQUEST_NAME, DATE_TIME_REQUEST, REPAIR_STATUS, STATUS)
- informcom_repair: แจ้งซ่อมคอมพิวเตอร์/ไอที (ID, REPAIR_ID, YEAR_ID [พ.ศ.], ARTICLE_ID, USRE_REQUEST_NAME, REPAIR_NAME, SYMPTOM, DATE_TIME_REQUEST, REPAIR_STATUS)
- informcom_service: บริการศูนย์คอมพิวเตอร์ (ID, SERVICE_NAME, USER_REQUEST_NAME, DATE_TIME_REQUEST)

กฎสำคัญ:
1. หากถามเครื่องคอมพิวเตอร์ ให้กรอง `(a.ARTICLE_NAME LIKE '%คอมพิวเตอร์%' OR a.DECLINE_ID = 18)` พร้อมสรุป ใช้งานปกติ (`STATUS_ID = 1`) และ จำหน่ายแล้ว (`STATUS_ID = 2`)
2. JOIN `supplies_decline` และ `asset_status` เพื่อแสดงชื่อภาษาไทยแทน ID ดิบเสมอ
",
            'incident' => "
-- ฐานข้อมูล Backoffice (ขอบเขตเฉพาะโมดูลบริหารความเสี่ยงและอุบัติการณ์ RM / NRLS)
- risk_rep: รายงานอุบัติการณ์ความเสี่ยง (RISKREP_ID, RISKREP_NO, RISKREP_DATESAVE, RISKREP_STARTDATE, RISKREP_TIME, RISKREP_DETAILRISK, RISKREP_BASICMANAGE, RISKREP_LEVEL [เชื่อม risk_rep_level.RISK_REP_LEVEL_ID], RISK_REPPROGRAM_ID [เชื่อม risk_rep_program.RISK_REPPROGRAM_ID], RISK_REPPROGRAMSUB_ID, RISKREP_DEPARTMENT_SUB [เชื่อม risk_rep_department_sub/hrd_department_sub], RISKREP_LOCATION_ID [เชื่อม risk_rep_location.RISK_LOCATION_ID], RISK_REPTYPERESON_ID, RISKREP_STATUS, LEADER_PERSON_NAME, BUDGET_YEAR [พ.ศ.])
- risk_rep_level: ระดับความรุนแรง (RISK_REP_LEVEL_ID, RISK_REP_LEVEL_CODE, RISK_REP_LEVEL_NAME [A-I, 1-5], RISK_REP_LEVEL_DETAIL)
- risk_rep_program: โปรแกรมความเสี่ยงหลัก (RISK_REPPROGRAM_ID, RISK_REPPROGRAM_NAME เช่น คลินิก, ความคลาดเคลื่อนทางยา/Med Error, IC, สิ่งแวดล้อม, เครื่องมือ)
- risk_rep_program_sub: โปรแกรมความเสี่ยงย่อย (RISK_REPPROGRAMSUB_ID, RISK_REPPROGRAMSUB_NAME, RISK_REPPROGRAM_ID)
- risk_rep_program_subsub: โปรแกรมย่อยเฉพาะ (RISK_REPPROGRAMSUBSUB_ID, RISK_REPPROGRAMSUBSUB_NAME)
- risk_rep_department_sub: หน่วยงานความเสี่ยง (RISK_REP_DEPARTMENT_SUBID, RISK_REP_DEPARTMENT_SUBNAME)
- hrd_department_sub: หน่วยงานย่อย Backoffice (HR_DEPARTMENT_SUB_ID, HR_DEPARTMENT_SUB_NAME)
- risk_rep_location: สถานที่เกิดเหตุ (RISK_LOCATION_ID, RISK_LOCATION_NAME)
- risk_rep_typereason: สาเหตุความเสี่ยง (RISK_REPTYPERESON_ID, RISK_REPTYPERESON_NAME)
- risk_rep_typereason_sys: ระบบสาเหตุ (RISK_REPTYPERESONSYS_ID, RISK_REPTYPERESONSYS_NAME)
- risk_status: สถานะความเสี่ยง (RISK_STATUS_ID, RISK_STATUS_NAME, RISK_STATUS_NAME_TH)

กฎสำคัญ:
1. ห้ามแสดง `RISKREP_LEVEL` เป็น ID ดิบ! ต้อง LEFT JOIN `risk_rep_level lvl ON lvl.RISK_REP_LEVEL_ID = r.RISKREP_LEVEL` แล้วแสดง `COALESCE(CONCAT('ระดับ ', lvl.RISK_REP_LEVEL_NAME, ' : ', lvl.RISK_REP_LEVEL_DETAIL), 'ไม่ระบุระดับความรุนแรง')`
2. ระดับรุนแรง E ถึง I กรองด้วย `lvl.RISK_REP_LEVEL_NAME IN ('E','F','G','H','I')`
3. โปรแกรมความเสี่ยงต้อง LEFT JOIN `risk_rep_program prog ON prog.RISK_REPPROGRAM_ID = r.RISK_REPPROGRAM_ID` (Med Error ให้กรอง `prog.RISK_REPPROGRAM_NAME LIKE '%ยา%' OR prog.RISK_REPPROGRAM_NAME LIKE '%Med%'`)
4. หน่วยงานให้ LEFT JOIN ทั้ง `risk_rep_department_sub` และ `hrd_department_sub` แล้วใช้ COALESCE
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
- hrd_department: กลุ่มงาน (HR_DEPARTMENT_ID, HR_DEPARTMENT_NAME) · hrd_department_sub: งาน (HR_DEPARTMENT_SUB_ID, HR_DEPARTMENT_SUB_NAME, HR_DEPARTMENT_ID) · hrd_department_sub_sub: หน่วยงานย่อย (HR_DEPARTMENT_SUB_SUB_ID, HR_DEPARTMENT_SUB_SUB_NAME, HR_DEPARTMENT_SUB_ID)
- hrd_status: สถานะ (HR_STATUS_ID, HR_STATUS_NAME) · hrd_prefix: คำนำหน้า (HR_PREFIX_ID)
- hrd_tr_train_spacial: ประวัติอบรมพิเศษ (PERSON_ID [varchar, เชื่อม hrd_person.ID ด้วย CAST(PERSON_ID AS UNSIGNED)], DATE_BEGIN, DATE_END, TRAIN_NAME, SCHOOL_NAME)

2. ตารางเวร (ใช้ shift_schedule_summary เป็นเวรที่มีผลจริง รวมการแลกเวรแล้ว):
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
