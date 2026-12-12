-- ============================================================================
-- แก้ใบยืมสวัสดิการแผน "10,000 บาท ผ่อน 6 เดือน (ดอก 200)" ที่สร้างไว้แบบ "ดอกเบี้ยชำระงวดสุดท้าย"
-- ให้เป็นแบบ "เฉลี่ยทุกงวด" (งวดละ 1,700.00 = ต้น 1,666.67 + ดอก 33.33, งวดสุดท้าย ต้น 1,666.65 + ดอก 33.35)
--
-- สมุดบัญชีตามระบบใหม่: การรับชำระ 1 ครั้ง = 1 รายการในสมุดเงินยืม (ยอดเต็ม 1,700; เก็บส่วนต้น/ดอกไว้ใน
-- principal_amount / interest_part) ดอกเบี้ยสะสมอยู่ในสมุดเงินยืมก่อน แล้วระบบโอนไปสมุดรับ-จ่ายเมื่อชำระครบงวดสุดท้าย
-- ไฟล์นี้จึง: รวมรายการ "รับดอกเบี้ย" แยกที่เคยลงสมุดรับ-จ่าย (ถ้ามี) กลับเข้ารายการรับคืนเดียวกัน (ลบแบบ soft delete)
--
-- ขอบเขต: เฉพาะใบยืมที่ interest_type='fixed_amount_last', approved_amount=10000, interest_amount=200,
--         installments=6, status IN (borrowed, partial) — ใบยืมแผน 4,000 ไม่ถูกแตะ
-- ยอดรับคืนรวมของแต่ละใบ (returned_amount) ไม่เปลี่ยน
--
-- วิธีใช้: 1) สำรองฐานข้อมูลก่อน  2) รันทั้งไฟล์ (ปิดท้ายด้วย COMMIT; ถ้าอยากทดสอบให้เปลี่ยนเป็น ROLLBACK;)
--         3) ที่หน้า ตั้งค่าระบบ สวัสดิการ ตั้งแผน 10,000 เป็น "เฉลี่ยทุกงวด" แล้วบันทึก
-- รันซ้ำได้อย่างปลอดภัย (ใบยืมที่แก้แล้วจะ interest_type เปลี่ยน จึงไม่เข้าเงื่อนไขอีก)
-- ห้ามใส่ ALTER/CREATE INDEX ในไฟล์นี้: DDL ทำให้ MySQL commit ทันที ทำให้ ROLLBACK ไม่ได้
-- ============================================================================
START TRANSACTION;

-- 0) ใบยืมเป้าหมาย
DROP TEMPORARY TABLE IF EXISTS tmp_fix_loans;
CREATE TEMPORARY TABLE tmp_fix_loans (loan_id BIGINT UNSIGNED PRIMARY KEY, ratio DECIMAL(12,8) NOT NULL);
INSERT INTO tmp_fix_loans (loan_id, ratio)
SELECT id, interest_amount / total_payable
FROM welfare_loans
WHERE interest_type = 'fixed_amount_last' AND approved_amount = 10000 AND interest_amount = 200
  AND installments = 6 AND total_payable > 0 AND status IN ('borrowed', 'partial');

-- 1) ยอดรับคืนของแต่ละครั้ง (ต้น + ดอกที่เคยแยก) และดอกเบี้ยใหม่ตามสัดส่วน 200/10,200
DROP TEMPORARY TABLE IF EXISTS tmp_fix_batches;
CREATE TEMPORARY TABLE tmp_fix_batches AS
SELECT t.loan_id, t.repayment_batch, SUM(t.amount) AS total,
       ROUND(SUM(t.amount) * MAX(f.ratio), 2) AS new_interest
FROM welfare_transactions t
JOIN tmp_fix_loans f ON f.loan_id = t.loan_id
WHERE t.tx_type = 'income' AND t.deleted_at IS NULL AND t.repayment_batch IS NOT NULL
GROUP BY t.loan_id, t.repayment_batch;

-- 2) รายการ "รับดอกเบี้ย" แยกเดิม (ที่ลงสมุดรับ-จ่าย) -> ลบแบบ soft delete แล้วรวมเข้ารายการรับคืนเดียว
UPDATE welfare_transactions t
JOIN tmp_fix_batches b ON b.loan_id = t.loan_id AND b.repayment_batch = t.repayment_batch
SET t.deleted_at = NOW(), t.updated_at = NOW()
WHERE t.tx_type = 'income' AND t.deleted_at IS NULL AND t.interest_part > 0;

-- 3) รายการรับคืน (สมุดเงินยืม): ยอดเต็ม = ต้น + ดอก · principal_amount/interest_part แยกส่วน · ชื่อ "งวดที่ N/6"
UPDATE welfare_transactions t
JOIN tmp_fix_batches b ON b.loan_id = t.loan_id AND b.repayment_batch = t.repayment_batch
SET t.amount = b.total,
    t.principal_amount = b.total - b.new_interest,
    t.interest_part = b.new_interest,
    t.title = IF(t.installment_no IS NOT NULL AND t.title LIKE '% งวดที่ %',
                 CONCAT(SUBSTRING_INDEX(t.title, ' งวดที่ ', 1), ' งวดที่ ', t.installment_no, '/6'), t.title),
    t.updated_at = NOW()
WHERE t.tx_type = 'income' AND t.deleted_at IS NULL;

-- 4) ตารางงวดใหม่: งวด 1-5 = 1,666.67 + 33.33 · งวด 6 = 1,666.65 + 33.35 (รวมเป็น 1,700.00 ทุกงวด)
UPDATE welfare_loan_installments i
JOIN tmp_fix_loans f ON f.loan_id = i.loan_id
JOIN welfare_loans l ON l.id = i.loan_id
SET i.principal_due = IF(i.installment_no < 6, 1666.67, 1666.65),
    i.interest_due  = IF(i.installment_no < 6, 33.33, 33.35),
    i.total_due     = 1700.00,
    i.paid_amount   = LEAST(1700.00, GREATEST(0, l.returned_amount - 1700.00 * (i.installment_no - 1))),
    i.status        = CASE
                        WHEN l.returned_amount - 1700.00 * (i.installment_no - 1) >= 1699.995 THEN 'paid'
                        WHEN l.returned_amount - 1700.00 * (i.installment_no - 1) > 0.005 THEN 'partial'
                        ELSE 'pending' END,
    i.paid_date     = CASE
                        WHEN l.returned_amount - 1700.00 * (i.installment_no - 1) >= 1699.995
                          THEN (SELECT MAX(t.tx_date) FROM welfare_transactions t
                                WHERE t.loan_id = i.loan_id AND t.installment_no = i.installment_no
                                  AND t.tx_type = 'income' AND t.deleted_at IS NULL)
                        ELSE NULL END,
    i.updated_at    = NOW();

-- 5) ใบยืม: เปลี่ยนเป็นดอกเบี้ยเฉลี่ยทุกงวด ค่างวด 1,700 (ทำเป็นขั้นสุดท้าย เพราะเงื่อนไขเลือกจาก interest_type เดิม)
UPDATE welfare_loans l
JOIN tmp_fix_loans f ON f.loan_id = l.id
SET l.interest_type = 'fixed_amount_even', l.installment_amount = 1700.00, l.updated_at = NOW();

-- ---- ตรวจผล: ต้องไม่คืนแถวใดเลย ----
-- ยอดรับคืนรวมในสมุด = returned_amount · ผลรวมงวด = ยอดรวมต้องคืน · ต้น+ดอก ของแต่ละรายการ = ยอดรายการ
SELECT l.loan_no, l.returned_amount,
       (SELECT IFNULL(SUM(t.amount),0) FROM welfare_transactions t
         WHERE t.loan_id = l.id AND t.tx_type='income' AND t.deleted_at IS NULL) - l.returned_amount AS diff_ledger,
       (SELECT SUM(total_due) FROM welfare_loan_installments i WHERE i.loan_id = l.id) - l.total_payable AS diff_schedule,
       (SELECT COUNT(*) FROM welfare_transactions t
         WHERE t.loan_id = l.id AND t.tx_type='income' AND t.deleted_at IS NULL
           AND ROUND(t.principal_amount + t.interest_part - t.amount, 2) <> 0) AS bad_split
FROM welfare_loans l JOIN tmp_fix_loans f ON f.loan_id = l.id
HAVING diff_ledger <> 0 OR diff_schedule <> 0 OR bad_split <> 0;

DROP TEMPORARY TABLE IF EXISTS tmp_fix_batches;
DROP TEMPORARY TABLE IF EXISTS tmp_fix_loans;
COMMIT;
