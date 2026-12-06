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
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบบัตรสังฆะประชาร่วมใจ)
- skpcards: ทะเบียนบัตรสังฆะประชาร่วมใจ (
    id [PK],
    name [ชื่อผู้ถือบัตร],
    birthday [วันเกิด YYYY-MM-DD],
    buy_date [วันที่ซื้อบัตร YYYY-MM-DD],
    ex_date [วันหมดอายุบัตร YYYY-MM-DD],
    price [ราคาบัตร/รายได้ต่อใบ บาท],
    rcpt [เลขที่ใบเสร็จ],
    created_at, updated_at
  )
กฎสำคัญ:
- ห้าม SELECT คอลัมน์ข้อมูลส่วนบุคคล (cid, address, phone) เด็ดขาด (PDPA)
- บัตรที่ยังใช้งานได้: `ex_date >= CURDATE()`
- บัตรใกล้หมดอายุใน 30 วัน: `ex_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)`
- คำนวณรายได้รวมใช้ `SUM(price)`
",
            'lend' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบศูนย์ยืม-คืนอุปกรณ์การแพทย์)
- lend_items: ทะเบียนรายการอุปกรณ์ให้ยืม (
    id [PK],
    name [ชื่ออุปกรณ์ เช่น เครื่องผลิตออกซิเจน, รถเข็น],
    category [หมวดหมู่อุปกรณ์],
    description [รายละเอียด],
    total_qty [จำนวนทั้งหมดที่มี],
    active [สถานะเปิดใช้งาน 1/0],
    sort_order, created_at, updated_at
  )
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
    status [สถานะ เช่น 'borrowed'=กำลังยืม, 'returned'=คืนแล้ว, 'cancelled'=ยกเลิก],
    created_at, updated_at
  )
กฎสำคัญ:
- JOIN `lend_items li ON li.id = lt.lend_item_id` เพื่อแสดงชื่ออุปกรณ์ `li.name` เสมอ
- รายการกำลังยืมอยู่: `(lt.status = 'borrowed' OR (lt.return_date IS NULL AND lt.status <> 'cancelled'))`
- รายการเกินกำหนดคืน: `lt.return_date IS NULL AND lt.status <> 'cancelled' AND lt.due_date < CURDATE()`
- ห้าม SELECT เบอร์โทรหรือที่อยู่ส่วนบุคคลเด็ดขาด (PDPA ไม่มีข้อยกเว้น)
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
    active ['Y'/'N']
  )
- welfare_transactions: รายการเดินบัญชีรับ-จ่ายสวัสดิการ (
    id [PK],
    account_id [FK เชื่อม welfare_accounts.id],
    category_id [FK เชื่อม welfare_categories.id],
    loan_id [เชื่อม welfare_loans.id ถ้ามี],
    claim_id [เชื่อม welfare_claims.id ถ้ามี],
    tx_date [วันที่ทำรายการ YYYY-MM-DD — มี index],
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
    interest_rate [อัตราดอกเบี้ย %],
    installments [จำนวนงวด],
    interest_amount [ดอกเบี้ยรวม],
    total_payable [ยอดต้องคืนรวม ต้น+ดอก],
    returned_amount [ยอดที่รับคืนสะสม],
    loan_date [วันที่ยื่นยืม],
    disbursed_date [วันที่จ่ายเงินจริง],
    due_date [วันครบกำหนดงวดสุดท้าย],
    purpose [วัตถุประสงค์],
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
- งวดผ่อนเกินกำหนด = `i.status IN ('pending', 'partial') AND i.due_date < CURDATE()` JOIN `welfare_loans l ON l.id = i.loan_id AND l.status IN ('borrowed', 'partial')`
",
            'complain' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบรับเรื่องร้องเรียน/ความคิดเห็น)
- customer_complains: รายการความคิดเห็นและข้อร้องเรียนผู้รับบริการ (
    id [PK],
    type [ประเภทเรื่อง เช่น คำชม, ข้อเสนอแนะ, ข้อร้องเรียน],
    name [ชื่อผู้แจ้ง],
    detail [รายละเอียดความคิดเห็น/ข้อร้องเรียน],
    call_back [ขอให้ติดต่อกลับหรือไม่],
    status [สถานะการดำเนินการ],
    responded_by [ผู้ตอบกลับ/ดำเนินการ],
    response_note [บันทึกการตอบกลับ],
    responded_at [วันเวลาที่ตอบกลับ],
    created_at, updated_at
  )
กฎสำคัญ:
- ห้าม SELECT ข้อมูลติดต่อส่วนบุคคล (เบอร์โทร, อีเมล) เด็ดขาด (PDPA ไม่มีข้อยกเว้น)
- สรุปตามประเภทให้ GROUP BY `type` และสรุปตามสถานะให้ GROUP BY `status`
",
            'moph_alert' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลระบบแจ้งเตือนบุคลากร MOPH Alert)
- moph_alert_detail: ประวัติการส่งข้อความแจ้งเตือนบุคลากรผ่าน MOPH Alert (
    id [PK],
    moph_alert_id [รหัสตั้งค่าช่องทาง],
    user_id [รหัสผู้ส่ง],
    title [หัวข้อแจ้งเตือน],
    message_text [ข้อความแจ้งเตือนที่ส่ง],
    recipient_count [จำนวนผู้รับทั้งหมด (คน)],
    status [สถานะการส่ง เช่น success / failed],
    response_message [ข้อความตอบกลับจาก API],
    created_at [วันเวลาที่ส่งแจ้งเตือน],
    updated_at
  )
กฎสำคัญ:
- ใช้เฉพาะตาราง `moph_alert_detail` เท่านั้น ห้ามเข้าถึงตาราง `moph_alert` (ซึ่งเก็บ API credentials)
- นับจำนวนครั้งการส่งใช้ `COUNT(*)` และจำนวนผู้รับรวมใช้ `SUM(recipient_count)`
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
    an, vn, hn, ward, ward_name, los,
    doctor_code, doctor_name [แพทย์ผู้สรุป],
    pttype, pdx, drg, adjrw [AdjRW เดิม], adjrw_after [AdjRW หลังแก้ไข],
    audit_stage ['pre'/'post'],
    audit_date [วันเวลาตรวจ],
    auditor_name [ผู้ตรวจ],
    full_score [คะแนนเต็ม], sum_score [คะแนนที่ได้], percent_score [ร้อยละความสมบูรณ์ 0-100],
    code_total [จำนวนรหัสที่ประเมิน], code_correct [จำนวนรหัสที่ถูกต้อง], code_percent [ร้อยละความถูกต้องรหัส],
    filing_nonstandard [จัดเรียงไม่มาตรฐาน 1/0], sheet_unidentified [มีเอกสารไม่ระบุตัวตน 1/0],
    overall_finding ['no_issue'/'issue'/'inadequate'],
    correction_status ['none'=ปกติ, 'returned'=ส่งคืนแก้ไข, 'corrected'=แก้ไขแล้ว],
    returned_to [ส่งคืนให้ แพทย์/พยาบาล/ทีมรหัส],
    regdate, dchdate [มี index]
  )
- mra_sections: มาตรฐานหัวข้อ/เรื่อง (Content) ตามแบบฟอร์ม สปสช. (
    id, audit_type ['ipd'/'opd'], section_code, section_order, section_name [ชื่อเรื่อง เช่น Discharge summary, Nurses' note], section_desc, is_required_all, max_deduct, active
  )
- mra_audit_sections: ผลประเมินรายหัวข้อ (Content) ของแต่ละใบตรวจ (
    id, audit_id [FK mra_audits.id], section_code,
    status ['assessed'=ประเมินได้, 'na'=ไม่เกี่ยวข้อง NA, 'missing'=ไม่พบเอกสาร Missing (0 คะแนน), 'no'=ไม่มีข้อมูล/ไม่บันทึก No (0 คะแนน)],
    full_score, raw_score, deduct, score, remark
  )
- mra_criteria: เกณฑ์ประเมินย่อยรายข้อของแต่ละหัวข้อ (id, audit_type, section_code, section_name, item_no, item_label, allow_na, max_score, active)
- mra_audit_details: ผลประเมินรายข้อของแต่ละใบตรวจ (id, audit_id [FK mra_audits.id], criteria_id [FK mra_criteria.id], section_code, result ['pass'/'fail'/'na'], score, remark)
- mra_audit_codes: ผลตรวจความถูกต้องรหัสโรค/หัตถการ Coding Audit (id, audit_id [FK mra_audits.id], code_type ['pdx'/'sdx'/'proc'], original_code, expected_code, result ['correct'/'wrong'/'under'/'over'], remark)
กฎสำคัญ MRA (SmartData):
- คำถามเรื่องคะแนนความสมบูรณ์ MRA, ผลการ Audit, หัวข้อ Missing/No, Overall finding, การส่งคืนแก้ไข, Coding Audit → ใช้ตาราง `mra_*` ใน [Connection: mysql]
- คำถามเรื่องคิวชาร์ต IPD รอแพทย์สรุป / สรุปแล้วรอ Audit ใน HOSxP (`ipt_doctor_diag`) → ใช้ตารางใน [Connection: hosxp]
- ห้าม JOIN ตาราง `mra_*` (mysql) กับ `ipt`/`ovst` (hosxp) ในคำสั่ง SQL เดียวกัน! (ใน `mra_audits` มี `ward_name`, `doctor_name`, `pdx`, `dchdate`, `adjrw` snapshot ครบอยู่แล้ว)
",
            'admin' => "
-- ฐานข้อมูล SmartData (ขอบเขตเฉพาะโมดูลผู้ดูแลระบบ System Admin)
- sys_modules: ทะเบียนโมดูลหลัก (id, code, name, short_name, group_code, ai_target_db, sort_order, is_active)
- sys_sub_modules: ทะเบียนเมนูย่อยในแต่ละโมดูล (id, module_id, code, group_label, name, route_name, has_crud, is_active)
- ai_knowledge_docs: เอกสารคลังความรู้ AI RAG (id, title, category, module_code, file_type, file_size, status [pending/indexing/indexed/failed], chunks_count, embedded_model, created_at)
- ai_knowledge_categories: หมวดหมู่คลังความรู้ (id, name, description)
- ai_chat_sessions: สถิติเซสชันการสนทนาดองกี้ (id, user_id, title, target_db, module_code, created_at, updated_at)
- moph_f5_upload_logs: ประวัติการนำเข้า/อัปโหลดข้อมูล MOPH F5 (id, hosp_code, period_rpt, source, files_count, rows_imported, status, created_at)
กฎสำคัญ:
- ห้ามเข้าถึงตารางข้อมูลบัญชีผู้ใช้ รหัสผ่าน API keys หรือลิขสิทธิ์ (`users`, `ai_settings`, `licenses`, `moph_alert`, `moph_notify`)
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
- moph_alert_detail: ประวัติการส่งแจ้งเตือน MOPH Alert (id, title, recipient_count, status, created_at)
- ai_knowledge_docs: เอกสารคลังความรู้ (id, title, category, module_code, file_type, status, chunks_count, created_at)
- sys_modules: โมดูลหลักของระบบ (id, code, name, short_name, group_code, is_active)
";
    }
}
