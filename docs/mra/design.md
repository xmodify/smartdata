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
3. **Post-Audit (ดึงข้อมูลล่าสุดจาก HOSxP → ตรวจซ้ำและบันทึกที่ SmartData)**
   - เมื่อหน้างานแก้ไขใน HOSxP เสร็จแล้ว (ระบบขึ้นแจ้งเตือน **HOSxP อัปเดตแล้ว**) ผู้ตรวจกด **ตรวจซ้ำ (Post)** จากแท็บ รอแก้ไข หรือ เคสที่ตรวจแล้ว
   - ระบบดึงข้อมูลล่าสุดจาก HOSxP + **คัดลอกคำตอบทั้งหมดจาก Pre-Audit มาเติมล่วงหน้า** พร้อมไฮไลต์เฉพาะเรื่องและข้อที่เคยไม่ผ่าน/Missing/No ให้ปรับเฉพาะข้อที่แก้ไขแล้ว และบันทึกเป็นแถวใหม่ `audit_stage = 'post'` ที่ผูก `parent_audit_id` กลับไปยัง Pre-Audit เดิม พร้อมปิดสถานะรอแก้ไขของ Pre อัตโนมัติ
   - ระบบคำนวณเปรียบเทียบ **Pre vs Post Score** และ **ΔAdjRW** อัตโนมัติทั้งในการ์ดสรุปและตารางรายการ (รองรับทั้งกรณีทำรอบเดียวจบ หรือทำครบ Pre + Post)

---

## 2. เกณฑ์มาตรฐานและการคิดคะแนน

### 2.1 เวชระเบียนผู้ป่วยนอก / ฉุกเฉิน (OPD / ER) — ตามคู่มือ MRA สปสช. 2563 (`docs/mra/nhso_mra_guideline_2563.pdf` หน้า 15–30)
แบ่งเป็น 2 ประเภท (`case_type`): **General case** (ผู้ป่วยนอกทั่วไป/ฉุกเฉิน) และ **Chronic case** (ผู้ป่วยนอกโรคเรื้อรัง) — 7 Content หลัก (โดย Follow up รองรับสูงสุด 3 ครั้ง = 9 ส่วนในระบบ, ส่วนละ 7 ข้อ):

| # | Content | ข้อ | ประเภท | เพิ่มคะแนน (+1) |
|---|---|---|---|---|
| 1 | Patient's Profile | 7 | บังคับ | - |
| 2 | History (1st visit) | 7 | บังคับ | บันทึก PI ครบ 5W, 2H |
| 3 | Physical examination/Diagnosis | 7 | บังคับ | - |
| 4 | Treatment/Investigation | 7 | บังคับ | สั่งยานอกบัญชียาหลักฯ และระบุเหตุผล (ภาคผนวก ค.) |
| 5–7 | Follow up ครั้งที่ 1 / 2 / 3 | 7 × 3 | เมื่อมีบริการ (Chronic บังคับ ≥ 1 ครั้ง) | สั่งยานอกบัญชียาหลักฯ และระบุเหตุผล (ภาคผนวก ค.) |
| 8 | Operative note | 7 | เมื่อมีบริการ (NA ได้) | - |
| 9 | Informed consent | 7 | เมื่อมีบริการ (NA ได้) | - |

**การให้คะแนน OPD/ER (คู่มือ ส่วนที่ 2 หน้า 28):**
- สถานะรายเรื่อง: `assessed` (ประเมินรายข้อ) / `na` (ไม่มีบริการ — เฉพาะ Follow up, Operative note, Informed consent) / `missing` (ไม่มีเอกสารให้ตรวจ — ได้ 0 แต่นับคะแนนเต็ม) *(OPD ไม่มีสถานะ `no`)*
- รายข้อ: `pass = 1`, `fail = 0`, `na` = ไม่นับคะแนนเต็ม **เฉพาะข้อที่คู่มือระบุ** (`mra_criteria.allow_na`): HISTORY 3–7 · PE_DX 2–6 · TX_INV 1,3,5,6 · FOLLOWUP 3,5,6
- เพิ่มคะแนนรายเรื่อง (`mra_sections.max_bonus`): History, Treatment/Investigation, Follow up ครั้งละ +1
- **Full score ขั้นต่ำ:** General case **ไม่น้อยกว่า 14** (28 − 14 NA) · Chronic case **ไม่น้อยกว่า 18** (ต้องมี Follow up อย่างน้อย 1 ครั้ง) · **Percent** = `sum_score / full_score × 100`
- Overall finding (เลือก 1): inadequate / no_issue / issue (ระบุปัญหา)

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

- **`mra_sections`** — 1 แถวต่อ 1 เรื่อง: `audit_type`, `section_code`, `section_order`, `section_name`, `section_desc`, `is_required_all`, `max_deduct`, `deduct_label`, `max_bonus`, `bonus_label`, `doc_guide` (เอกสารที่ใช้ประเมิน / กรณีระบุ No)
- **`mra_criteria`** — 1 แถวต่อ 1 ข้อ: `audit_type`, `section_code`, `section_name`, `section_order`, `is_required_all`, `item_no`, `item_label`, `item_note` (คำอธิบาย/ข้อยกเว้น), `allow_na`, `na_requires_item`, `max_score`, `active`
  - ข้อมูลเกณฑ์: `database/seeders/mra_criteria_seeds.json` (IPD 12 เรื่อง 106 ข้อที่ใช้งาน + DS_OTHER ข้อ 8–9 `active=N`, OPD 9 ส่วน 63 ข้อที่ใช้งาน) — `mra_sections` / `mra_criteria` อยู่ใน `$masterReferenceTables` ของ `DatabaseSeeder` จึงอัปเดตถ้อยคำบน production ผ่านปุ่มอัปเกรดโครงสร้างได้; local ใช้ `php artisan db:seed --class=MraCriteriaSeeder`
- **`mra_audits`** — หัวผลตรวจ: `audit_type`, `case_type` (`general`/`chronic` สำหรับ OPD), snapshot เคสจาก HOSxP (`an`/`vn`, `hn`, `patient_name`, `regdate`, `dchdate`, `ward`/`ward_name`, `los`, `doctor`, `pttype`, `pdx`, `drg`, `adjrw`, `adjrw_after`), `audit_stage` (`pre`/`post` — เฟสถัดไป), `parent_audit_id`, `audit_date`, `auditor_id/name`, `full_score`, `sum_score`, `percent_score`, `code_total`, `code_correct`, `code_percent`, `remark`, `filing_nonstandard`, `sheet_unidentified`, `overall_finding`, `overall_note`, `correction_status` (`none`/`returned`/`corrected`), `returned_to`, `returned_note`, `returned_at`, `corrected_at`
- **`mra_audit_sections`** — ผลรายเรื่อง: `audit_id`, `section_code`, `status` (`assessed`/`na`/`missing`/`no`), `full_score`, `raw_score`, `bonus`, `deduct`, `score`, `remark`
- **`mra_audit_details`** — ผลรายข้อ (เฉพาะเรื่องที่ `assessed`): `audit_id`, `criteria_id`, `section_code`, `result` (`pass`/`fail`/`na`), `score`, `remark`
- **`mra_audit_codes`** — ผล Coding Audit: `audit_id`, `code_type` (`pdx`/`sdx`/`proc`), `original_code`, `expected_code`, `result`, `remark`
- **`mra_card_logs`** — ประวัติการเปิดใบ OPD Card (PDPA): `vn`, `hn`, `user_id`, `user_name`, `ip_address`, `opened_at`
- **`mra_queue`** — คิวเคสรอตรวจที่สุ่ม/เลือกเก็บไว้ล่วงหน้า: `audit_type` (`opd`/`ipd`), `batch_name` (ชื่อชุด/รอบ), `an`/`vn`, `hn`, snapshot เคสจาก HOSxP (`patient_name`, `regdate`, `dchdate`, `los`, `ward`, `ward_name`, `doctor_code`, `doctor_name`, `pttype`, `pttype_name`, `pdx`, `adjrw`), `status` (`pending`/`audited`), `audit_id`, `queued_by`, `queued_by_name`, `queued_at` — บันทึกผลตรวจแล้วอัปเดตเป็น `audited` อัตโนมัติ และสุ่มเคสใหม่จะไม่สุ่มซ้ำเคสที่ยัง `pending` ในคิว

คะแนนคำนวณที่ server เสมอ (`App\Services\Mra\MraScoringService`) ตามกติกาในข้อ 2.2

---

## 5. Routes / ไฟล์ (OPD & IPD)
**สิทธิ์:** มีโมดูล Audit = ดูได้ทุกเมนู (OPD, IPD, คู่มือ) · สิทธิ์ เพิ่ม/แก้ไข/ลบ ให้แยก OPD กับ IPD ผ่านโมดูลย่อย ซึ่งไม่ซ่อนเมนูอื่น (`PermissionService::VIEW_ALL_MODULES`) · ไม่มีสิทธิ์: ปุ่มยังแสดง (จาง) กดแล้วแจ้งว่าไม่ได้รับสิทธิ์ (`partials/_no_permission`) · เคสที่ยังไม่ตรวจเปิดแบบประเมิน/สุ่มได้เฉพาะสิทธิ์ create · ผลที่ตรวจแล้วเปิดดูได้แบบอ่านอย่างเดียว · AI ช่วยประเมินต้องมีสิทธิ์เขียน

| Route | Method | หน้าที่ | สิทธิ์ |
|---|---|---|---|
| `mra.opd` / `mra.ipd` | GET `/mra/opd`, `/mra/ipd` | หน้ารายการ: การ์ดสรุป, Top 5 เรื่องที่ตกบ่อย, แท็บ ตรวจแล้ว / รอตรวจ (คิวที่เลือกไว้) / สุ่ม-ค้นหา / รอแก้ไข | `mra.opd,view` / `mra.ipd,view` |
| `mra.opd.card` | GET `/mra/opd/card/{vn}` | ใบ OPD Card สำหรับพิมพ์ A4 (`Services/Mra/MraOpdCardService`) — แสดงเลขบัตร ที่อยู่ และที่อยู่/เบอร์ผู้ติดต่อ (ข้อยกเว้น PDPA ใน GEMINI.md ข้อ 5) · ไม่ SELECT เบอร์ผู้ป่วย อีเมล เลขที่สิทธิ · ปิดเลขบัตร/เบอร์ที่พิมพ์ปนในช่องข้อความคลินิก · มุมบนขวาเป็นบาร์โค้ด VN (Code 39) · ผลแล็บที่ HOSxP ตั้งปกปิดแสดง "(ปกปิด)" · ที่อยู่/เบอร์ผู้ติดต่อดูจาก `patient` ก่อน ไม่มีจึงดู `patient_relation_address` · PMH/FH/SH ที่ visit ไม่ได้บันทึกใช้ `patient_history` พร้อมป้าย "(ประวัติสะสม)" · บันทึกแพทย์จาก `patient_visit_doctor_note` · พรีวิวเตือนสีแดงข้อที่ไม่พบข้อมูลตามเกณฑ์ OPD (`missing()`, ไม่พิมพ์) · พิมพ์มีหัว/ท้ายกระดาษและ "หน้า X/Y" ด้วย `@page` margin boxes (Chrome/Edge 131+) · ลายน้ำชื่อผู้พิมพ์+วันเวลาทุกหน้า · เปิดใบได้เฉพาะสิทธิ์ `mra.opd` "เพิ่ม" และบันทึกลง `mra_card_logs` ทุกครั้ง · จำกัดการเปิด 20 ใบ/นาที และ 200 ใบ/วัน ต่อผู้ใช้ (throttle ใน `routes/web.php`) กันการไล่ VN ดูดข้อมูล · ปุ่มอยู่ในตารางทุกแท็บ หัว Modal และหน้าแบบประเมิน | create |
| `mra.*.search` / `mra.*.random` | GET (AJAX) | ค้นหา/สุ่มเคสจาก HOSxP รายเดือน `month=Y-m` (OPD ตาม `vstdate`, IPD ตาม `dchdate`; สุ่มเฉพาะเคสที่ยังไม่ตรวจและไม่อยู่ในคิวรอตรวจ) · สุ่ม `unit=percent` = ปัดขึ้น `n`% ของเคสทั้งหมดในเดือนตามเงื่อนไข (ฐานรวมเคสที่ตรวจแล้ว), `unit=case` = `n` เคส · สูงสุดครั้งละ `MraHosxpService::RANDOM_MAX` (2,000) | view / create |
| `mra.*.queue.store` / `destroy` / `clear_audited` | POST / DELETE `/mra/*/queue*` | เก็บเคสที่เลือกเข้าคิวรอตรวจ (ระบุชุด/รอบได้), นำออกจากคิว, ล้างเคสที่ตรวจแล้วออกจากคิว | create |
| `mra.opd.form` / `mra.ipd.form` | GET `/mra/opd/form/{vn}`, `/mra/ipd/form/{an}` | แบบประเมิน Pre-Audit / แก้ไขใบตรวจ (`?audit_id=`, รองรับหน้าเต็มและ `?modal=1`) | view |
| `mra.opd.post_form` / `mra.ipd.post_form` | GET `/mra/opd/post-form/{audit}`, `/mra/ipd/post-form/{audit}` | แบบประเมิน Post-Audit (ดึงคำตอบจาก Pre-Audit มาแก้ต่อ + ไฮไลต์ข้อที่เคยตก) | create |
| `mra.opd.post_store` / `mra.ipd.post_store` | POST `/mra/opd/{audit}/post`, `/mra/ipd/{audit}/post` | บันทึก Post-Audit แยกแถวผูก `parent_audit_id` + ปิดสถานะรอแก้ไขของ Pre อัตโนมัติ | create |
| `mra.opd.ai_assist` / `mra.ipd.ai_assist` | POST `/mra/opd/ai-assist/{vn}`, `/mra/ipd/ai-assist/{an}` | AI ช่วยประเมินเบื้องต้น (แยกเส้นทางจากดองกี้: **GB10 หลัก → สำรอง BMS AI อัตโนมัติ**, บล็อก Gemini ตาม PDPA, De-identified, Human-in-the-Loop) | view |
| `mra.*.store` / `mra.*.update` | POST / PUT | บันทึก/แก้ไขผล | create / edit |
| `mra.*.corrected` | PUT | เปลี่ยนสถานะเป็น "แก้ไขแล้ว" | edit |
| `mra.*.destroy` | DELETE | ลบผล | delete |
| `mra.manual` | GET `/mra/manual` | คู่มือการใช้งาน (OPD & IPD) | `mra.manual,view` |

- Controllers: `app/Http/Controllers/Mra/MraOpdController.php`, `app/Http/Controllers/Mra/MraIpdController.php`
- ช่วงเวลา/ขนาดตัวอย่างใช้ร่วมกันใน `Mra/Concerns/HandlesAuditPeriod.php` — หน้ารายการกรองวันที่ตรวจด้วย `budget_year` + `month` (1–12, ว่าง = ทั้งปีงบ · เปิดหน้าโดยไม่ระบุ = เดือนปัจจุบัน)
- **วันที่ตรวจลงย้อนหลังได้** (ค่าเริ่มต้นวันนี้): ห้ามเกินวันนี้ และห้ามก่อนวันรับบริการ (OPD) / วันจำหน่าย (IPD) / วันที่ตรวจใบ Pre (สำหรับ Post) ตรวจเมื่อวันเปลี่ยนเท่านั้น · เวลาที่เก็บ snapshot จริงคือ `created_at`
- HOSxP (read-only): `app/Services/Mra/MraHosxpService.php` (OPD: `ovst`, `vn_stat`, `opdscreen`, `opdscreen_audit`, `ovstdiag`, `kskdepartment`, `doctor_operation`, `er_regist`, `er_regist_oper`, `er_oper_code`, `clinicmember`, `clinic`, `oapp` · IPD: `ipt`, `an_stat`, `iptdiag`, `iptoprt`, `ipt_doctor_diag`, `ipt_discharge`, `operation_room_procedure`, `opdscreen`, `ipd_doctor_order`, `ipd_doctor_order_summary`, `ipd_nurse_note`, `ipd_nurse_diagnosis`, `ipd_do_nurse_plan`, `assessment_head`, `ipt_labour`, `physic_register`)
  - **Read-Only HOSxP Audit Comparison & Live Alerts:** ไม่เขียนข้อมูลกลับ HOSxP แต่แสดงคอลัมน์ "สถานะ/แจ้งเตือน HOSxP" ในหน้ารายการ (ตรวจแล้ว & รอแก้ไข) แจ้งเตือนเมื่อ `ipt_doctor_diag.audit_datetime` อัปเดตใหม่ หรือ `pdx` / `adjrw` เปลี่ยนเทียบกับ snapshot ที่บันทึกไว้ใน SmartData พร้อมตารางเทียบ `diag_text` vs `audit_diag_text` (IPD) และสถานะ `opdscreen_audit` (OPD) ในหน้าแบบประเมิน
- Views: `resources/views/smartdata/mra/opd/`, `resources/views/smartdata/mra/ipd/`
- Tests: `tests/Feature/MraOpdTest.php`, `tests/Feature/MraIpdTest.php`

## 6. เฟสถัดไป
1. รอบการตรวจ (`mra_rounds`) และเป้าจำนวนเคส
2. ผู้รับรองผล (verifier)
3. Dashboard กราฟรายเดือน / รายวอร์ด / รายแผนก / รายแพทย์
4. หน้าแก้ไขเกณฑ์ประเมิน
