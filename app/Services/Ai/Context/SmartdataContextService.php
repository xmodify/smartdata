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
    cid [เลขบัตรประชาชน — ห้าม SELECT เว้นแต่ร้องขอโดยตรง],
    name [ชื่อผู้ถือบัตร],
    birthday [วันเกิด YYYY-MM-DD],
    address [ที่อยู่ — ห้าม SELECT เว้นแต่ร้องขอโดยตรง],
    phone [เบอร์โทร — ห้าม SELECT เว้นแต่ร้องขอโดยตรง],
    buy_date [วันที่ซื้อบัตร YYYY-MM-DD],
    ex_date [วันหมดอายุบัตร YYYY-MM-DD],
    price [ราคาบัตร/รายได้ต่อใบ บาท],
    rcpt [เลขที่ใบเสร็จ],
    created_at, updated_at
  )
กฎสำคัญ:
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
- ห้าม SELECT เบอร์โทรหรือที่อยู่ (`patient_phone`, `borrower_phone`, `patient_address`, `borrower_address`) เว้นแต่ผู้ใช้ร้องขอโดยตรง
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
- ห้าม SELECT ข้อมูลติดต่อส่วนบุคคล (`phone`, `email`) เว้นแต่ผู้ใช้ร้องขอโดยตรง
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
