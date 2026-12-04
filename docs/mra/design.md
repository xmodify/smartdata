# เอกสารออกแบบระบบ Internal Audit เวชระเบียน (MRA - OPD & IPD)

เอกสารนี้สรุปโครงสร้างการออกแบบระบบ **Audit เวชระเบียน (Medical Record Audit)** สำหรับผู้ป่วยนอก (OPD) และผู้ป่วยใน (IPD) บนระบบ SmartData เพื่อเชื่อมต่อข้อมูลจาก HOSxP (Read-Only) และบันทึกผลการตรวจประเมินตามเกณฑ์มาตรฐานของ **สปสช. / สนย. / สรพ. / สภาการพยาบาล**

---

## 1. Workflow การทำงาน (Closed-Loop Audit: HOSxP ⇄ SmartData)

1. **Pre-Audit (ดึงจาก HOSxP → ตรวจและบันทึกที่ SmartData)**
   - SmartData ดึงข้อมูลเคสจากฐาน `hosxp` (Read-Only) เช่น `HN`, `VN/AN`, ประวัติการรักษา, ผลตรวจ, คำสั่งยา, สรุปชาร์ต, ICD-10 / ICD-9 และช่วยตรวจเช็กเบื้องต้นอัตโนมัติ (Pre-Check)
   - ผู้ตรวจ (Auditor) ประเมินให้คะแนนตามเกณฑ์ พร้อมระบุวันที่ตรวจ (`audit_date`) และผู้ตรวจสอบ/รับรองผล (`verifier_id`) บันทึกเป็น `audit_stage = 'pre'`
2. **ส่งคืนหน้างาน & แก้ไขต้นทางที่ HOSxP**
   - เคสที่ไม่ผ่านเกณฑ์หรือมีข้อบกพร่องจะถูกติดสถานะ `correction_status = 'returned'`
   - ระบบรองรับการแสดงหน้ารายการ **รอแก้ไข (ส่งคืนหน้างาน)**, Export CSV/Excel แยกรายวอร์ด/รายแพทย์/รายแผนก และคัดลอกข้อความแจ้งแก้ไข เพื่อให้แพทย์/พยาบาล/ทีมรหัสโรคกลับไปแก้ไขใน **HOSxP** โดยตรง
3. **Post-Audit (เฟสถัดไป) (ดึงข้อมูลล่าสุดจาก HOSxP → ตรวจซ้ำและบันทึกที่ SmartData)**
   - เมื่อหน้างานแก้ไขใน HOSxP เสร็จแล้ว ผู้ตรวจเปิดเคสเดิมใน SmartData (ระบบดึงข้อมูลล่าสุดจาก HOSxP มาแสดง)
   - สามารถกด **ดึงผลจาก Pre-Audit มาแก้ต่อ** ปรับเฉพาะข้อที่แก้ไขแล้ว และบันทึกเป็นแถวใหม่ `audit_stage = 'post'` ที่ผูก `parent_audit_id` กลับไปยัง Pre-Audit เดิม
   - ระบบคำนวณเปรียบเทียบ **Pre vs Post Score** อัตโนมัติ (รองรับทั้งกรณีทำรอบเดียวจบ หรือทำครบ Pre + Post)

---

## 2. เกณฑ์มาตรฐานและการคิดคะแนน

### 2.1 เวชระเบียนผู้ป่วยนอก / ฉุกเฉิน (OPD / ER) — 9 หมวดหลัก
1. **Patient’s profile** (ข้อมูลผู้ป่วย) — 7 ข้อ
2. **Chief complaint** (อาการสำคัญ) — 3 ข้อ
3. **History of present illness** (ประวัติเจ็บป่วยปัจจุบัน) — 7 ข้อ
4. **Past / Family / Personal history & Risk factor** — 9 ข้อ
5. **Physical examination** (การตรวจร่างกาย) — 7 ข้อ
6. **Diagnosis / Investigation / Treatment** (การวินิจฉัย ตรวจ และรักษา) — 6 ข้อ
7. **Informed consent** (ใบแสดงความยินยอม) — 7 ข้อ
8. **Operative note** (บันทึกผ่าตัด/หัตถการ) — 6 ข้อ
9. **Progress note & Physician’s order** (บันทึกความก้าวหน้าและคำสั่งการรักษา) — 9 ข้อ

### 2.2 เวชระเบียนผู้ป่วยใน (IPD) — ตามคู่มือ MRA สปสช. 2563 (`docs/mra/nhso_mra_guideline_2563.pdf` หน้า 33–58)
ลำดับตามแบบฟอร์ม Medical Record Audit Form (IPD):

| # | Content | ข้อ | ประเภท |
|---|---|---|---|
| 1 | Discharge summary: Diagnosis, Operation | 9 | บังคับ |
| 2 | Discharge summary: Others | **7** | บังคับ |
| 3 | Informed consent | 9 | บังคับ |
| 4 | History | 9 | บังคับ |
| 5 | Physical exam | 9 | บังคับ |
| 6 | Progress note (รวม Doctor's order) | 9 | บังคับ |
| 7 | Consultation record | 9 | เมื่อมีบริการ (NA ได้) |
| 8 | Anesthetic record | 9 | เมื่อมีบริการ (NA ได้) |
| 9 | Operative note | 9 | เมื่อมีบริการ (NA ได้) |
| 10 | Labour record | 9 | เมื่อมีบริการ (NA ได้) |
| 11 | Rehabilitation record | 9 | เมื่อมีบริการ (NA ได้) |
| 12 | Nurses' note | 9 | บังคับ (หัก 1 คะแนนเมื่อบันทึกไม่ต่อเนื่องทุกวันทุกเวร) |

**การให้คะแนน (คู่มือ ส่วนที่ 2):**
- สถานะรายเรื่อง: `assessed` (ประเมินรายข้อ) / `na` (ไม่มีบริการ — เฉพาะเรื่อง 7–11) / `missing` (ไม่มีเอกสารให้ตรวจ) / `no` (มีเอกสารแต่ไม่มีการบันทึก หรือใช้ประเมินไม่ได้) — Missing/No ได้ 0 แต่นับคะแนนเต็ม
- รายข้อ: `pass = 1`, `fail = 0`, `na` = ไม่นับคะแนนเต็ม **เฉพาะข้อที่คู่มือระบุ** (`mra_criteria.allow_na`): DS_DX 2,3,4,7 · PE 4 (ต้องผ่านข้อ 3 — `na_requires_item`) · ANES 7 · LABOUR 3
- หักคะแนนรายเรื่อง (`mra_sections.max_deduct`): Nurses' note หัก 1
- **Full score ต้องไม่น้อยกว่า 56** (สูงสุด 106) · **Percent** = `sum_score / full_score × 100`
- Overall finding (เลือก 1): inadequate / no_issue / issue (ระบุปัญหา) + ติ๊ก การจัดเรียงไม่ได้มาตรฐาน / เอกสารไม่มีชื่อ-HN-AN

---

## 3. Coding Audit (สนย.) — ส่วน B ของแบบประเมิน
- ตรวจรหัสเดิมจาก HOSxP ทีละรหัส (PDX / SDX / ICD-9 Proc) ผลต่อรหัส: `correct` / `wrong` (ผิดรหัส) / `under` (ขาด — ผู้ตรวจเพิ่มแถว) / `over` (ลงเกิน)
- **Coding %** = `correct / จำนวนแถวทั้งหมด × 100` (รวมรหัสที่ขาด)
- บันทึก AdjRW เดิม และ AdjRW หลังแก้ (ถ้าประเมินได้) เพื่อดูผลกระทบต่อการเบิกจ่าย

---

## 4. โครงสร้างฐานข้อมูล (SmartData `mysql`) — ใช้ตารางร่วม OPD/IPD แยกด้วย `audit_type`
Migration: `database/migrations/2026_12_05_000001_create_mra_tables.php`

- **`mra_sections`** — 1 แถวต่อ 1 เรื่อง: `section_code`, `section_order`, `section_name`, `section_desc`, `is_required_all`, `max_deduct`, `deduct_label`, `doc_guide` (เอกสารที่ใช้ประเมิน / กรณีระบุ No)
- **`mra_criteria`** — 1 แถวต่อ 1 ข้อ: `audit_type`, `section_code`, `section_name`, `section_order`, `is_required_all`, `item_no`, `item_label`, `item_note` (คำอธิบาย/ข้อยกเว้น), `allow_na`, `na_requires_item`, `max_score`, `active`
  - ข้อมูลเกณฑ์: `database/seeders/mra_criteria_seeds.json` (12 เรื่อง, 106 ข้อที่ใช้งาน + DS_OTHER ข้อ 8–9 แบบ `active=N` เพื่อปิดแถวเก่าบน production) — `mra_sections` / `mra_criteria` อยู่ใน `$masterReferenceTables` ของ `DatabaseSeeder` จึงอัปเดตถ้อยคำบน production ผ่านปุ่มอัปเกรดโครงสร้างได้; local ใช้ `php artisan db:seed --class=MraCriteriaSeeder`
- **`mra_audits`** — หัวผลตรวจ: snapshot เคสจาก HOSxP (`an`/`vn`, `hn`, `patient_name`, `regdate`, `dchdate`, `ward`, `los`, `doctor`, `pttype`, `pdx`, `drg`, `adjrw`, `adjrw_after`), `audit_stage` (`pre`/`post` — เฟสถัดไป), `parent_audit_id`, `audit_date`, `auditor_id/name`, `full_score`, `sum_score`, `percent_score`, `code_total`, `code_correct`, `code_percent`, `remark`, `filing_nonstandard`, `sheet_unidentified`, `overall_finding`, `overall_note`, `correction_status` (`none`/`returned`/`corrected`), `returned_to`, `returned_note`, `returned_at`, `corrected_at`
- **`mra_audit_sections`** — ผลรายเรื่อง: `audit_id`, `section_code`, `status` (`assessed`/`na`/`missing`/`no`), `full_score`, `raw_score`, `deduct`, `score`, `remark`
- **`mra_audit_details`** — ผลรายข้อ (เฉพาะเรื่องที่ `assessed`): `audit_id`, `criteria_id`, `section_code`, `result` (`pass`/`fail`/`na`), `score`, `remark`
- **`mra_audit_codes`** — ผล Coding Audit: `audit_id`, `code_type` (`pdx`/`sdx`/`proc`), `original_code`, `expected_code`, `result`, `remark`

คะแนนคำนวณที่ server เสมอ (`App\Services\Mra\MraScoringService`) ตามกติกาในข้อ 2.2

---

## 5. Routes / ไฟล์ (เฟส 1: IPD)
| Route | Method | หน้าที่ | สิทธิ์ |
|---|---|---|---|
| `mra.ipd` | GET `/mra/ipd` | หน้ารายการ: การ์ดสรุป, Top 5 เรื่องที่ตกบ่อย, แท็บ ตรวจแล้ว / สุ่ม-ค้นหา / รอแก้ไข | `mra.ipd,view` |
| `mra.ipd.search` / `mra.ipd.random` | GET (AJAX) | ค้นหา/สุ่มเคสจาก HOSxP (สุ่มเฉพาะเคสที่ยังไม่ตรวจ) | view |
| `mra.ipd.form` | GET `/mra/ipd/form/{an}` | แบบประเมิน (ข้อมูล HOSxP + Pre-check + ส่วน A + ส่วน B + ส่งคืน) | view |
| `mra.ipd.store` / `mra.ipd.update` | POST / PUT | บันทึก/แก้ไขผล | create / edit |
| `mra.ipd.corrected` | PUT | เปลี่ยนสถานะเป็น "แก้ไขแล้ว" | edit |
| `mra.ipd.destroy` | DELETE | ลบผล | delete |
| `mra.manual` | GET `/mra/manual` | คู่มือการใช้งาน | `mra.manual,view` |

- Controller: `app/Http/Controllers/Mra/MraIpdController.php`
- HOSxP (read-only): `app/Services/Mra/MraHosxpService.php` (ipt, an_stat, iptdiag, iptoprt, ipt_doctor_diag, ipd_nurse_note)
- Views: `resources/views/smartdata/mra/ipd/`
- Tests: `tests/Feature/MraIpdTest.php`

## 6. เฟสถัดไป
1. OPD (ใช้ตารางเดิม + เพิ่มเกณฑ์ OPD 9 หมวดใน seeder + `MraHosxpService` ฝั่ง ovst/vn_stat/opdscreen)
2. Pre/Post Audit (คอลัมน์ `audit_stage`, `parent_audit_id` รองรับแล้ว)
3. รอบการตรวจ (`mra_rounds`) และเป้าจำนวนเคส
4. ผู้รับรองผล (verifier)
5. Dashboard กราฟรายเดือน / รายวอร์ด / รายแพทย์
6. หน้าแก้ไขเกณฑ์ประเมิน
