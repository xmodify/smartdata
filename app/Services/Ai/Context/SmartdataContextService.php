<?php

namespace App\Services\Ai\Context;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SmartdataContextService
{
    /**
     * Check if Smartdata (MySQL) connection is accessible.
     */
    public function isSmartdataConnected(): bool
    {
        try {
            DB::connection('mysql')->getPdo();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Get live Smartdata context based on user query.
     */
    public function getContext(string $query): ?array
    {
        try {
            if (!$this->isSmartdataConnected()) {
                return null;
            }

            $contextBlocks = [];
            $sources = [];

            if (preg_match('/(คลังความรู้|หมวดหมู่ความรู้|หมวดหมู่เอกสาร)/iu', $query)) {
                $categories = DB::connection('mysql')->table('ai_knowledge_docs')
                    ->distinct()
                    ->pluck('category')
                    ->filter()
                    ->toArray();

                if (!empty($categories)) {
                    $contextBlocks[] = '-- หมวดหมู่เอกสารคลังความรู้ที่มีในระบบ: ' . implode(', ', $categories);
                    $sources[] = 'ตาราง ai_knowledge_docs (SmartData)';
                }
            }

            if (empty($contextBlocks)) {
                return null;
            }

            return [
                'text' => implode("\n\n", $contextBlocks),
                'sources' => $sources,
            ];
        } catch (\Throwable $e) {
            Log::warning('SmartdataContextService getContext error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get domain-scoped SmartData schema for each operational module.
     */
    public function getSchemaForDomain(string $domain, string $query = ''): string
    {
        return match ($domain) {
            'skpcard' => "
-- ฐานข้อมูล SmartData [Connection: mysql] (ขอบเขตเฉพาะโมดูลระบบบัตรสังฆะประชาร่วมใจ)
- skpcards: ทะเบียนบัตรสังฆะประชาร่วมใจ 1 แถว = บัตร 1 ใบ/1 ครั้งที่ซื้อ (ต่ออายุ = แถวใหม่ของคนเดิม) (
    id [PK],
    name [ชื่อผู้ถือบัตร],
    birthday [วันเกิด YYYY-MM-DD — ใช้คำนวณช่วงอายุได้ ห้ามแสดงรายบุคคลคู่กับข้อมูลระบุตัวตนอื่น],
    buy_date [วันที่ซื้อบัตร YYYY-MM-DD],
    ex_date [วันหมดอายุบัตร YYYY-MM-DD — ปกติ buy_date + 1 ปี],
    price [ราคาบัตร/รายได้ต่อใบ — คอลัมน์เป็น varchar: ส่วนใหญ่ '1000' หรือ '1500' (บางแถว '1500.00'), ที่เหลือเป็นข้อความ 'บริจาค' / 'ฟรี 5 ปี' / ว่าง ซึ่งไม่ใช่รายได้],
    rcpt [เลขที่ใบเสร็จ],
    created_at, updated_at
  )
กฎสำคัญ:
- ห้าม SELECT คอลัมน์ข้อมูลส่วนบุคคล (cid, address, phone) เด็ดขาด (PDPA) — GROUP BY cid เพื่อนับจำนวนคนได้ แต่ห้ามแสดงค่า cid
- รายได้ = `SUM(CAST(price AS DECIMAL(10,2)))` เสมอ (ข้อความอย่าง 'บริจาค' จะกลายเป็น 0); ตัวเลขราคาเทียบด้วย `CAST(price AS DECIMAL(10,2)) = 1500` (ใน varchar มี '1500' และ '1500.00' ปนกัน)
- จำนวนคนที่ถือบัตร = `COUNT(DISTINCT cid)`; จำนวนบัตร/ครั้งที่ซื้อ = `COUNT(*)`; ต่ออายุ = คนที่ cid มีมากกว่า 1 แถว
- ปีงบประมาณ (ต.ค.–ก.ย.) คือค่าเริ่มต้นของโมดูลนี้ (หน้าจอสรุปตามปีงบ): `buy_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND buy_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01')`; ปีงบ พ.ศ. = YEAR(DATE_ADD(buy_date, INTERVAL 3 MONTH)) + 543
- ปีปฏิทิน ใช้เฉพาะเมื่อผู้ใช้พูดว่า 'ปีปฏิทิน' หรือ 'ปี 2568' แบบชัดเจน (ปี พ.ศ. 2568 = ค.ศ. 2025)
- บัตรที่ยังใช้งานได้: `ex_date >= CURDATE()`; หมดอายุแล้ว: `ex_date < CURDATE()`; ใกล้หมดอายุใน 30 วัน: `ex_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)`
- ข้อมูลเก่ามีวันที่ผิดปกติเล็กน้อย (เช่น buy_date ปี 1941/1954/2028) — ตัดออกเมื่อทำแนวโน้มด้วย `buy_date >= '2017-01-01' AND buy_date <= CURDATE()`
",
            'lend' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบศูนย์ยืม-คืนอุปกรณ์การแพทย์)
- lend_items: ทะเบียนรายการอุปกรณ์ให้ยืม (
    id [PK],
    name [ชื่ออุปกรณ์ เช่น เครื่องผลิตออกซิเจน, รถเข็น],
    category [หมวดหมู่อุปกรณ์],
    description [รายละเอียด],
    total_qty [จำนวนทั้งหมดที่มี],
    active ['Y'=เปิดใช้งาน, 'N'=ปิด — เป็นตัวอักษร ไม่ใช่ 1/0],
    sort_order, created_at, updated_at
  )
  * ข้อมูลจริง: 6 รายการ (ชุดถังออกซิเจนพร้อมหัว, เครื่องผลิตออกซิเจน, เตียงผู้ป่วย, ที่นอนลม, เครื่องดูดเสมหะ, เครื่องเจาะระดับน้ำตาล) category = 'equipment'
- lend_transactions: รายการยืม-คืนอุปกรณ์ (
    id [PK],
    lend_item_id [FK เชื่อม lend_items.id],
    hn [รหัส HN ผู้ป่วย],
    borrower_name [ชื่อผู้ยืม],
    patient_name [ชื่อผู้ป่วย],
    borrow_date [วันที่ยืม YYYY-MM-DD],
    due_date [วันกำหนดคืน YYYY-MM-DD],
    return_date [วันที่รับคืนจริง YYYY-MM-DD],
    qty [จำนวนที่ยืม],
    deposit_amount [เงินมัดจำ บาท],
    deposit_receipt_no [เลขใบเสร็จมัดจำ],
    note [หมายเหตุ],
    status ['borrowed'=กำลังยืม, 'returned'=คืนแล้ว, 'cancelled'=ยกเลิก],
    returner_name [ชื่อผู้นำมาคืน], returned_note [หมายเหตุตอนคืน], return_time,
    cancelled_at, cancelled_reason [เหตุผลที่ยกเลิก],
    created_by, returned_by, cancelled_by [รหัสผู้ใช้ระบบ — ไม่มีชื่อ ไม่ต้องแสดง],
    created_at, updated_at
  )
กฎสำคัญ:
- JOIN `lend_items li ON li.id = lt.lend_item_id` เพื่อแสดงชื่ออุปกรณ์ `li.name` เสมอ
- รายการกำลังยืมอยู่: `(lt.status = 'borrowed' OR (lt.return_date IS NULL AND lt.status <> 'cancelled'))`
- รายการเกินกำหนดคืน: `lt.return_date IS NULL AND lt.status <> 'cancelled' AND lt.due_date < CURDATE()`
- อุปกรณ์คงเหลือพร้อมให้ยืม = `li.total_qty - COALESCE(SUM(CASE WHEN lt.status = 'borrowed' THEN lt.qty END), 0)` (LEFT JOIN lend_transactions แล้ว GROUP BY li.id)
- ปีงบประมาณ (ต.ค.–ก.ย.): `borrow_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND borrow_date < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01')`
- ระยะเวลายืม (วัน) = `DATEDIFF(COALESCE(return_date, CURDATE()), borrow_date)`; ค้างเกินกำหนด (วัน) = `DATEDIFF(CURDATE(), due_date)`
- เงินมัดจำที่ถืออยู่ = `SUM(deposit_amount)` ของ status = 'borrowed'; ระบุตัวผู้ป่วยด้วย `hn` + `patient_name` (บางรายการไม่มี hn)
- ข้อมูลเริ่มตั้งแต่ มิ.ย. 2568 — ถ้าถามช่วงก่อนหน้านั้น ให้ตอบว่ายังไม่มีข้อมูล
- ห้าม SELECT เบอร์โทรหรือที่อยู่ส่วนบุคคลเด็ดขาด (patient_address, patient_phone, borrower_address, borrower_phone, returner_address, returner_phone — PDPA ไม่มีข้อยกเว้น)
",
            'welfare' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบสวัสดิการโรงพยาบาล)
- welfare_accounts: ทะเบียนสมุดบัญชีสวัสดิการ (
    id [PK],
    bank_name [ชื่อธนาคาร],
    account_name [ชื่อบัญชีสวัสดิการ],
    account_scope ['general'=สมุดบัญชีรับ-จ่าย, 'loan'=สมุดบัญชีเงินยืม, 'cash'=สมุดบัญชีเงินสด],
    opening_balance [ยอดยกมาตั้งต้น บาท],
    opening_date [วันที่ยอดยกมา],
    is_default [บัญชีหลัก 1/0],
    active ['Y'=ใช้งาน, 'N'=ปิด]
  )
- welfare_categories: หมวดหมู่รายรับ-รายจ่ายสวัสดิการ (
    id [PK],
    name [ชื่อหมวดหมู่],
    type ['income'=รายรับ, 'expense'=รายจ่าย],
    system_code [รหัสหมวดที่ระบบสร้างอัตโนมัติ: 'loan_repayment'=รับคืนเงินยืม, 'loan_interest'=ดอกเบี้ยเงินยืม, 'loan_disburse'=จ่ายเงินยืม, 'claim_disburse'=จ่ายเบิกสวัสดิการ, 'claim_refundable_out'/'claim_refundable_in'=เบิกแบบต้องคืน (จ่าย/รับคืน), 'transfer_in'/'transfer_out'=โอนระหว่างบัญชี; หมวดที่ผู้ใช้สร้างเอง = NULL],
    sort_order, active ['Y'/'N']
  )
- welfare_transactions: รายการเดินบัญชีรับ-จ่ายสวัสดิการ (
    id [PK],
    account_id [FK เชื่อม welfare_accounts.id],
    category_id [FK เชื่อม welfare_categories.id],
    loan_id [เชื่อม welfare_loans.id ถ้ามี],
    claim_id [เชื่อม welfare_claims.id ถ้ามี],
    tx_date [วันที่ทำรายการ YYYY-MM-DD — มี index], tx_time,
    transfer_group [รหัสคู่รายการโอนระหว่างบัญชี], counterpart_account_id [บัญชีปลายทาง/ต้นทางของการโอน], repayment_batch [รหัสชุดการรับชำระหลายงวด],
    tx_type ['income'=รายรับ, 'expense'=รายจ่าย],
    amount [จำนวนเงิน บาท],
    principal_amount [ส่วนเงินต้น],
    interest_part [ส่วนดอกเบี้ย],
    installment_no [งวดที่],
    title [รายการ],
    ref_no [เลขที่ใบสำคัญ/อ้างอิง],
    deleted_at [Soft delete — ต้องกรอง deleted_at IS NULL เสมอ!]
  )
- welfare_claims: คำขอเบิกสวัสดิการเจ้าหน้าที่ (
    id [PK],
    claim_no [เลขที่ใบเบิก],
    account_id [FK welfare_accounts.id],
    category_id [FK welfare_categories.id],
    requester_name [ชื่อ-สกุลผู้ขอเบิก],
    requester_position [ตำแหน่ง],
    requester_department [กลุ่มงาน/แผนก],
    requested_amount [จำนวนเงินที่ขอเบิก],
    approved_amount [จำนวนเงินที่อนุมัติจริง],
    claim_date [วันที่ยื่นขอเบิก YYYY-MM-DD],
    paid_date [วันที่จ่ายเงินจริง],
    purpose [เหตุผลการขอเบิก],
    claim_type ['outright'=เบิกจ่ายขาด, 'refundable'=เบิกแบบต้องคืน],
    returned_amount [ยอดที่รับคืนแล้ว],
    approved_at [วันที่อนุมัติ], approval_note, returned_at [วันที่รับคืน], cancelled_at, cancelled_reason,
    status ['pending'=รออนุมัติ, 'approved'=อนุมัติแล้ว, 'paid'=จ่ายแล้ว, 'rejected'=ไม่อนุมัติ, 'cancelled'=ยกเลิก]
  )
- welfare_loans: สัญญายืม-คืนเงินสวัสดิการ (
    id [PK],
    loan_no [เลขที่ใบยืม],
    account_id [FK welfare_accounts.id],
    borrower_name [ชื่อ-สกุลผู้ยืม],
    borrower_position [ตำแหน่งผู้ยืม],
    borrower_department [กลุ่มงาน/แผนก],
    requested_amount [ยอดขอยืม],
    approved_amount [ยอดอนุมัติ],
    has_interest [คิดดอกเบี้ย 1/0],
    interest_type ['none'/'flat_per_month'/'flat_per_year'/'flat_fixed'], interest_rate [อัตราดอกเบี้ย %], interest_discount [ส่วนลดดอกเบี้ย],
    installments [จำนวนงวด], installment_amount [ยอดต่องวด], first_due_date [วันครบกำหนดงวดแรก], closed_early [ปิดสัญญาก่อนกำหนด 1/0], returned_at [วันที่คืนครบ], guarantor_name [ผู้ค้ำประกัน],
    interest_amount [ดอกเบี้ยรวม],
    total_payable [ยอดต้องคืนรวม ต้น+ดอก],
    returned_amount [ยอดที่รับคืนสะสม],
    loan_date [วันที่ยื่นยืม],
    disbursed_date [วันที่จ่ายเงินจริง],
    due_date [วันครบกำหนดงวดสุดท้าย],
    purpose [วัตถุประสงค์], approved_at, cancelled_at, cancelled_reason,
    status ['pending'=รออนุมัติ, 'approved'=อนุมัติแล้ว, 'borrowed'=กำลังยืม, 'partial'=คืนบางส่วน, 'returned'=คืนครบแล้ว, 'rejected'=ไม่อนุมัติ, 'cancelled'=ยกเลิก]
  )
- welfare_loan_installments: ตารางงวดผ่อนชำระเงินยืม (
    id [PK],
    loan_id [FK เชื่อม welfare_loans.id],
    installment_no [งวดที่],
    due_date [วันครบกำหนดงวด YYYY-MM-DD],
    principal_due [เงินต้นของงวด],
    interest_due [ดอกเบี้ยของงวด],
    total_due [ยอดรวมของงวด],
    paid_amount [ยอดที่ชำระแล้ว],
    paid_date [วันที่ชำระครบ],
    status ['pending'=รอชำระ, 'partial'=ชำระบางส่วน, 'paid'=ชำระแล้ว, 'closed'=ปิดงวด]
  )
กฎสำคัญ:
- ห้าม SELECT คอลัมน์ข้อมูลส่วนบุคคล (cid, requester_cid, borrower_cid, phone, requester_phone, borrower_phone) และเลขบัญชีธนาคาร (`account_no`) เด็ดขาด (PDPA)
- ทุกคิวรีบน `welfare_transactions` ต้องกรอง `deleted_at IS NULL` เสมอ!
- ยอดคงเหลือบัญชี = `a.opening_balance + COALESCE(SUM(CASE WHEN t.tx_type = 'income' THEN t.amount ELSE -t.amount END), 0)`
- การโอนระหว่างบัญชี (system_code 'transfer_in'/'transfer_out') ไม่ใช่รายรับ-รายจ่ายจริง: เมื่อสรุป 'รายรับรวม/รายจ่ายรวม' ต้อง LEFT JOIN welfare_categories c ON c.id = t.category_id แล้วกรอง `(c.system_code IS NULL OR c.system_code NOT IN ('transfer_in','transfer_out'))`; ยอดคงเหลือบัญชีต้องรวมรายการโอนเสมอ
- เงินต้น/ดอกเบี้ยที่รับคืน = `SUM(principal_amount)` / `SUM(interest_part)` ของรายการ income ที่ `system_code = 'loan_repayment'`
- ยอดค้างชำระ (งวด) = `total_due - paid_amount`; ยอดคงค้างทั้งสัญญา = `total_payable - returned_amount`
- สมุดบัญชี 3 เล่ม: account_scope 'general' (รับ-จ่าย ธ.ก.ส.), 'loan' (เงินยืม ธ.กรุงไทย), 'cash' (เงินสดในมือ)
- ปีงบประมาณ (ต.ค.–ก.ย.): `tx_date/claim_date/loan_date >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01')`
- ระบุตัวบุคคลด้วยชื่อ (requester_name / borrower_name) + ตำแหน่ง/กลุ่มงาน เท่านั้น
- งวดผ่อนเกินกำหนด = `i.status IN ('pending', 'partial') AND i.due_date < CURDATE()` JOIN `welfare_loans l ON l.id = i.loan_id AND l.status IN ('borrowed', 'partial')`
",
            'kpi' => "
-- ฐานข้อมูล SmartData [Connection: mysql] (ขอบเขตเฉพาะโมดูลระบบตัวชี้วัด Smart KPI และแผนยุทธศาสตร์ รพ.)
⚠ กฎสำคัญที่สุดของ Smart KPI (อ่านก่อนเขียน SQL ทุกครั้ง):
1. **ตัวชี้วัดองค์กร / KPI องค์กร** = `i.show_org = 1` (รวมทั้งที่เจ้าของเป็นองค์กร `owner_type='org'` และตัวของทีม/หน่วยงานที่ติ๊กขึ้นหน้า KPI องค์กร) — **ห้ามใช้ `owner_type = 'org'` อย่างเดียวเมื่อถามจำนวน KPI องค์กร!**
2. **PCT, IC, RM, ENV คือ 'ทีมนำ' (`kpi_teams`) ไม่ใช่หมวด (`kpi_categories`)!**
   - เมื่อถามถึงทีมนำ เช่น 'PCT ล่ะ', 'KPI ทีม PCT มีกี่ตัว', 'IC มีกี่ตัว' → กรอง `i.owner_type = 'team' AND i.owner_code = 'PCT'` (หรือ JOIN `kpi_teams tm ON tm.code = i.owner_code`)
   - เมื่อผู้ใช้ถามสั้นๆ ต่อจากคำถาม KPI องค์กร เช่น 'PCT ล่ะ', 'IC ล่ะ', 'S1 ล่ะ' ให้เปลี่ยนไปนับตัวชี้วัดทั้งหมดของทีม/ยุทธศาสตร์นั้น (ไม่ต้องติดเงื่อนไข `show_org = 1` หรือ `owner_type = 'org'` จากคำถามเดิม เว้นแต่ผู้ใช้ระบุชัดว่า 'ของ PCT ที่ขึ้นหน้า KPI องค์กร')
3. **ปีงบประมาณปัจจุบัน** = `YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) + 543` (1 ต.ค.–30 ก.ย. เช่น ต.ค.–ธ.ค. 2569 คือปีงบ 2570) · **ห้ามกรอง `created_at` หรือ `CURDATE()`** เมื่อนับตัวชี้วัด
4. นับตัวชี้วัดเฉพาะ `i.deleted_at IS NULL AND i.active = 'Y'`
5. ผลสะสมของอัตราคิดจาก `SUM(a_value)/SUM(b_value)*multiplier` ห้ามใช้ `AVG(value)`; ดัชนี/ระดับ (`aggregation='latest'` หรือ `multiplier=1`) ใช้ค่าล่าสุดตาม `period` · ไม่มีแถวใน `kpi_results` = ยังไม่ส่งผล ห้ามตอบว่าผลเป็น 0

- kpi_templates: นิยามตัวชี้วัด (code, name, definition, numerator, denominator, multiplier [0=นับจำนวน, 1=ค่าตัวเลข/ดัชนี/ระดับ, 100=ร้อยละ, 1000=ต่อพัน, 100000=ต่อแสน], unit_label, aggregation ['auto'/'sum'/'latest'/'avg'], allow_negative [1=ติดลบได้], scale_labels [JSON ป้ายระดับ/เกรด], frequency [รอบการส่งเป็นเดือน 1/3/6/12], source_name, note, deleted_at)
- kpi_items: ตัวชี้วัดประจำปีงบ (id, budget_year [พ.ศ.], template_code [FK kpi_templates.code], owner_type ['org'=องค์กรโดยตรง/'team'=ทีมนำ/'unit'=หน่วยงาน], owner_code [ORG / kpi_teams.code เช่น PCT,IC,RM,ENV / kpi_units.code], owner_name [ชื่อเจ้าของ/หน่วยงาน], category_code [FK kpi_categories.code], target_op ['>=','>','<=','<','=' หรือ NULL=ไม่กำหนดเป้า], target_value, baseline_year, baseline_value, baseline_note, show_org [1=แสดงในหน้า KPI องค์กร], active ['Y'/'N'], deleted_at)
- kpi_results: ผลที่ยืนยันแล้ว 1 แถว = 1 ตัวชี้วัด 1 รอบ (item_id [FK kpi_items.id], period [วันแรกของรอบ], a_value, b_value, value, no_case [1=ไม่มีเคส], target_op, target_value, analysis [สาเหตุและแนวทางพัฒนา], source_note, data_as_of, confirmed_at)
- kpi_teams: ทีมนำ (code [เช่น PCT, IC, RM, ENV], name, full_name, deleted_at)
- kpi_units: หน่วยงาน (code, name, deleted_at)
- kpi_categories: หมวดตัวชี้วัด (code, name, deleted_at — เป็นหมวดโรค/ด้านคุณภาพ ไม่ใช่ชื่อทีมนำ)
- kpi_strategic_plans: แผนยุทธศาสตร์ 5 ปี (id, code, name, start_year, end_year, vision, long_focus, motto, sp_code [เช่น SP0.0.01], target_score [เช่น 80.00], scoring_mode ['pass_fail'/'proportional'], active ['Y'/'N'], deleted_at)
- kpi_strategic_plan_years: Roadmap รายปีของแผน (plan_id, budget_year, roadmap_title, roadmap_detail, target_score)
- kpi_strategic_nodes: โครงสร้างแผน 4 ชั้นในตารางเดียว (id, plan_id, parent_id, node_type ['mission'/'strategy'/'goal'/'tactic'], code [M1/S1/G1/1.1], tag [ST/WO1/WT/SO/PCT], name, description, weight [น้ำหนัก % สำหรับ strategy], color, sort_order, deleted_at)
- kpi_annual_focuses: เข็มมุ่งประจำปีงบ (id, plan_id, budget_year, title, description, sort_order, deleted_at)
- kpi_strategy_links: ผูก KPI ประจำปีเข้ากลยุทธ์และเข็มมุ่ง (id, tactic_id [FK kpi_strategic_nodes.id], item_id [FK kpi_items.id], annual_focus_id [FK kpi_annual_focuses.id หรือ NULL], sp_code [เช่น SP1.2.01], source_tag, weight, is_primary [1=KPI หลักคิดคะแนนยุทธศาสตร์], sort_order)
",
            'complain' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบรับเรื่องร้องเรียน/ความคิดเห็น)
- customer_complains: รายการความคิดเห็นและข้อร้องเรียนผู้รับบริการ (
    id [PK],
    type [ประเภทเรื่อง ค่าจริงมี 4 ค่า: 'คำชมเชย', 'ข้อเสนอแนะ', 'ข้อร้องเรียน', 'อื่น ๆ' — สะกด 'คำชมเชย' ไม่ใช่ 'คำชม'],
    name [ชื่อผู้แจ้ง],
    detail [รายละเอียดความคิดเห็น/ข้อร้องเรียน],
    call_back [ขอให้ติดต่อกลับหรือไม่ — ค่าเป็นข้อความ เช่น 'ไม่ต้องการ'; ถ้าต้องการติดต่อกลับจะเป็นค่าอื่น (ใช้ `call_back <> 'ไม่ต้องการ'`)],
    status [สถานะการดำเนินการ: ค่าเริ่มต้น 'รอดำเนินการ' เมื่อรับเรื่องใหม่; เมื่อมีผู้ตอบกลับ responded_at จะไม่ว่าง],
    responded_by [ผู้ตอบกลับ/ดำเนินการ],
    response_note [บันทึกการตอบกลับ],
    responded_at [วันเวลาที่ตอบกลับ],
    created_at, updated_at
  )
กฎสำคัญ:
- ห้าม SELECT ข้อมูลติดต่อส่วนบุคคล (เบอร์โทร, อีเมล) เด็ดขาด (PDPA ไม่มีข้อยกเว้น)
- สรุปตามประเภทให้ GROUP BY `type` และสรุปตามสถานะให้ GROUP BY `status`
- เรื่องที่ยังไม่ได้ตอบกลับ = `responded_at IS NULL`; ตอบแล้ว = `responded_at IS NOT NULL`; เวลาที่ใช้ตอบ = `TIMESTAMPDIFF(HOUR, created_at, responded_at)`; ค้างมานาน = `DATEDIFF(CURDATE(), created_at)`
- ปีงบประมาณ (ต.ค.–ก.ย.): `created_at >= CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) - 1, '-10-01') AND created_at < CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)), '-10-01')`; ข้อมูลเริ่มตั้งแต่ ส.ค. 2569
- 'ล่าสุด' ไม่ระบุจำนวน = 1 รายการ; ถามเรื่อง/คำสำคัญ (เช่น ห้องยา, ที่จอดรถ) ใช้ `detail LIKE '%คำ%'`
- ชื่อผู้แจ้ง (name) แสดงได้ แต่หากผู้แจ้งไม่ประสงค์ออกนามจะเว้นว่าง; ห้ามแสดง phone/email
",
            'incident' => "
-- ฐานข้อมูล SmartData (db=mysql) — การวิเคราะห์สาเหตุรากเหง้า RCA ของโมดูลอุบัติการณ์
- root_cause_analyses: 1 แถว = 1 เรื่องที่ทำ RCA (id, incident_id [= risk_rep.RISKREP_ID ใน Backoffice], rca_type [เช่น 'RCA โดยคณะกรรมการ'], rca_subject [หัวข้อเรื่อง], severity [ระดับความรุนแรง A–I], error_status, department [ชื่อหน่วยงาน], incident_date [วันที่เกิดเหตุ], shift [เวร], an [AN/HN ผู้ป่วย — ห้ามนำมาแสดงในสรุป], main_risk_topic [หัวข้อความเสี่ยงหลัก], critical_point [จุดวิกฤตที่พบ (ข้อความ)], impact_details [ผลกระทบ], potential_changes [JSON], related_systems [JSON array ระบบที่เกี่ยวข้อง], recorder_name, recorder_position, record_date [วันที่บันทึก RCA], rca_status ['completed'=เสร็จสมบูรณ์, 'pending'=อยู่ระหว่างดำเนินการ])
  • คอลัมน์ JSON/ข้อความยาว (timeline, team_members, flowchart_details, staff_voice_1-4, swiss_cheese, creative_solutions) ห้ามดึงมาสรุปทั้งก้อน ให้เลือกเฉพาะคอลัมน์ที่ระบุข้างต้น และตัดข้อความด้วย LEFT(col, 300)
  • ข้อมูล RCA ยังมีจำนวนน้อย (เริ่มใช้งาน ต.ค. 2569)
กฎสำคัญ:
- RCA เป็นข้อมูลของ SmartData ส่วนอุบัติการณ์ต้นเรื่องอยู่ Backoffice — ถามว่า 'อุบัติการณ์ E-I ที่ยังไม่ทำ RCA' ระบบเตรียมรายการไว้ให้ในบริบทสด ให้ตอบตามนั้น
- ห้ามแสดงชื่อสมาชิกทีม RCA/ชื่อผู้ป่วย
",
            'warehouse' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะระบบคลัง: คลังยา)
⚠ คำถามเรื่อง 'ยา' (ชื่อยา ล็อตยา ยาหมดอายุ ยาคงคลัง ซื้อ/รับยาจากบริษัท จ่ายยา) ใช้ตาราง moph_f5_* ด้านล่าง (db=mysql) เท่านั้น — ห้ามใช้ medicine_* ของ Backoffice ซึ่งเป็นคลังวัสดุ ไม่ใช่ยา
คลังยา — SmartData (db=mysql) hosp_code มีค่าเดียว (รพ.ตนเอง)
วันที่ใน moph_f5_* เป็น varchar รูปแบบ YYYYMMDD (ค.ศ.) เช่น '20261203' → แสดงผลด้วย STR_TO_DATE(col,'%Y%m%d'), เปรียบเทียบช่วงด้วย BETWEEN บนสตริงตรงๆ; period_rpt = 'YYYYMM' (ค.ศ.)
- moph_f5_inventory: ยาคงคลังแบบ snapshot รายวัน (working_code [รหัสยา], trade_name, vendor_name [บริษัท], vendor_tax_id, qty_onhand, pack_size, base_unit, pack_cost, value_onhand, lot_no, expire_date, date_onhand) — 1 แถว = 1 ล็อต ณ วัน date_onhand; ยอดคงคลังปัจจุบัน = แถวที่ date_onhand = MAX(date_onhand) เท่านั้น ห้าม SUM ข้ามวัน
- moph_f5_receipt: รับยาเข้าคลัง (working_code, trade_name, vendor_name, vendor_tax_id, qty_rcv, base_unit, pack_cost, total_value, lot_no, expire_date, rcv_no [เลขที่ใบรับ], po_no, date_rcv, period_rpt, buy_method_id, rcv_flag [1=รับปกติ])
- moph_f5_distribution: จ่ายยาออกรายเดือน (working_code, trade_name, qty_dis, base_unit, value, dis_dept_group, period_rpt) — dis_dept_group: 1=OPD+IPD, 2=OPD, 3=IPD, 4=หน่วยอื่นใน รพ., 5=รพ.สต.ในเครือข่าย, 6=รพ.สต.ถ่ายโอน, 9=อื่นนอก รพ.
- moph_f5_druglist: ทะเบียนยา (working_code, generic_name, nlem [E=ยาในบัญชียาหลัก, N=นอกบัญชี], product_cat, base_unit, status)
- เชื่อมตารางด้วย working_code; ราย 'บริษัท' ใช้ vendor_name ในตาราง inventory/receipt (ไม่มีตารางบริษัทแยก)
- ปีงบประมาณไทย (เริ่ม 1 ต.ค.): ใช้ date_rcv BETWEEN CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH))-1,'1001') AND CONCAT(YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)),'0930')
- ข้อมูลเริ่ม ต.ค. 2568 (snapshot เริ่ม 31 ต.ค. 2568)

",
            'mra' => "
-- ฐานข้อมูล SmartData [Connection: mysql] (ผลประเมิน Audit เวชระเบียน MRA OPD/IPD)
- mra_audits: ผลประเมิน MRA รายเคส (
    id [PK],
    audit_type ['ipd'/'opd'],
    an, vn, hn, patient_name [ชื่อผู้ป่วย — ระบุตัวด้วย hn/an + ชื่อ], ward, ward_name, los,
    doctor_code, doctor_name [แพทย์ผู้สรุป],
    pttype, pdx, drg, adjrw [AdjRW เดิม], adjrw_after [AdjRW หลังแก้ไข],
    audit_stage ['pre'=ตรวจก่อนส่งเบิก (Pre-Audit), 'post'=ตรวจหลังส่งเบิก (Post-Audit)], parent_audit_id [FK mra_audits.id ชี้ไปใบ Pre-Audit ของเคสเดียวกัน],
    audit_date [วันเวลาตรวจ],
    auditor_name [ผู้ตรวจ],
    full_score [คะแนนเต็ม], sum_score [คะแนนที่ได้], percent_score [ร้อยละความสมบูรณ์ 0-100],
    code_total [จำนวนรหัสที่ประเมิน], code_correct [จำนวนรหัสที่ถูกต้อง], code_percent [ร้อยละความถูกต้องรหัส],
    filing_nonstandard [จัดเรียงไม่มาตรฐาน 1/0], sheet_unidentified [มีเอกสารไม่ระบุตัวตน 1/0],
    overall_finding ['no_issue'/'issue'/'inadequate'],
    correction_status ['none'=ปกติ, 'returned'=ส่งคืนแก้ไข, 'corrected'=แก้ไขแล้ว],
    returned_to [ส่งคืนให้ แพทย์/พยาบาล/ทีมรหัส], returned_note, returned_at [วันที่ส่งคืน], corrected_at [วันที่แก้ไขเสร็จ],
    remark, overall_note,
    regdate, dchdate [มี index]
  )
- mra_sections: มาตรฐานหัวข้อ/เรื่อง (Content) ตามแบบฟอร์ม สปสช. (
    id, audit_type ['ipd'/'opd'], section_code, section_order, section_name [ชื่อเรื่อง เช่น Discharge summary, Nurses' note], section_desc, is_required_all [1=ต้องมีทุกราย], max_deduct, deduct_label [เงื่อนไขหักคะแนน], doc_guide [เอกสารที่ใช้ประเมิน], active
    รหัส section IPD: DS_DX, DS_OTHER, CONSENT, HISTORY, PE, PROGRESS, CONSULT, ANES, OPNOTE, LABOUR, REHAB, NURSE (12 หัวข้อ, ฐานข้อมูลมีเกณฑ์ IPD ครบ 108 ข้อ; เกณฑ์ OPD ยังไม่มี)
  )
- mra_audit_sections: ผลประเมินรายหัวข้อ (Content) ของแต่ละใบตรวจ (
    id, audit_id [FK mra_audits.id], section_code,
    status ['assessed'=ประเมินได้, 'na'=ไม่เกี่ยวข้อง NA, 'missing'=ไม่พบเอกสาร Missing (0 คะแนน), 'no'=ไม่มีข้อมูล/ไม่บันทึก No (0 คะแนน)],
    full_score, raw_score, deduct, score, remark
  )
- mra_criteria: เกณฑ์ประเมินย่อยรายข้อของแต่ละหัวข้อ (id, audit_type, section_code, section_name, section_order, is_required_all, item_no, item_label [ข้อความเกณฑ์], item_note [หมายเหตุ/ตัวอย่าง], allow_na, na_requires_item, max_score, active ['Y'/'N' ตัวอักษร])
  * ถามว่า 'เกณฑ์ข้อไหน/หัวข้อ X ตรวจอะไร' → SELECT จาก mra_criteria (ไม่ต้องมีข้อมูลใบตรวจ)
- mra_audit_details: ผลประเมินรายข้อของแต่ละใบตรวจ (id, audit_id [FK mra_audits.id], criteria_id [FK mra_criteria.id], section_code, result ['pass'/'fail'/'na'], score, remark)
- mra_audit_codes: ผลตรวจความถูกต้องรหัสโรค/หัตถการ Coding Audit (id, audit_id [FK mra_audits.id], code_type ['pdx'/'sdx'/'proc'], original_code, expected_code, result ['correct'/'wrong'/'under'/'over'], remark)
กฎสำคัญ MRA (SmartData):
- คำถามเรื่องคะแนนความสมบูรณ์ MRA, ผลการ Audit, หัวข้อ Missing/No, Overall finding, การส่งคืนแก้ไข, Coding Audit → ใช้ตาราง `mra_*` ใน [Connection: mysql]
- คำถามเรื่องคิวชาร์ต IPD รอแพทย์สรุป / สรุปแล้วรอ Audit ใน HOSxP (`ipt_doctor_diag`) → ใช้ตารางใน [Connection: hosxp]
- ปีงบประมาณ/เดือน: กรองด้วย `audit_date` (วันตรวจ) หรือ `dchdate` (วันจำหน่าย) แบบ BETWEEN; ปีงบ = 1 ต.ค.–30 ก.ย.
- ผลประเมินรายข้อ: `mra_audit_details.result` = 'pass'/'fail'/'na'; ข้อที่ไม่ผ่านบ่อย → JOIN mra_criteria ด้วย criteria_id
- เปรียบเทียบ Pre/Post: `audit_stage` + `parent_audit_id`; AdjRW ที่เปลี่ยน = `adjrw_after - adjrw`
- คะแนน: ใช้ `percent_score` (0-100) ไม่ต้องคำนวณเอง; ยังไม่มีใบตรวจ → ตอบว่ายังไม่มีข้อมูล ไม่ใช่ 0
- ห้าม JOIN ตาราง `mra_*` (mysql) กับ `ipt`/`ovst` (hosxp) ในคำสั่ง SQL เดียวกัน! (ใน `mra_audits` มี `ward_name`, `doctor_name`, `pdx`, `dchdate`, `adjrw` snapshot ครบอยู่แล้ว)
",
            default => $this->getSchemaContext($query),
        };
    }

    /**
     * Get Complete SmartData Schema Dictionary (used in global mode).
     */
    public function getSchemaContext(string $query = ''): string
    {
        return "
-- ฐานข้อมูล SmartData (ระบบจัดการภายใน)
- skpcards: ทะเบียนบัตรสังฆะประชาร่วมใจ (id, name, buy_date, ex_date, price, rcpt, created_at)
- lend_items: รายการอุปกรณ์ให้ยืม (id, name, category, total_qty, active)
- lend_transactions: รายการยืม-คืนอุปกรณ์ (id, lend_item_id, hn, borrower_name, patient_name, borrow_date, due_date, return_date, qty, deposit_amount, status)
- customer_complains: ข้อร้องเรียน/ความคิดเห็น (id, type, detail, status, responded_at, created_at)
- ai_knowledge_docs: เอกสารคลังความรู้ (id, title, category, module_code, file_type, status, chunks_count, created_at)
- sys_modules: โมดูลหลักของระบบ (id, code, name, short_name, group_code, is_active)
";
    }
}
