# แผนผังความสัมพันธ์ตาราง SmartData

> **ฐานข้อมูล:** `smartdata` (connection `mysql` — ฐานเดียวที่ระบบ**เขียนได้**) · 61 ตาราง · ตรวจกับฐานจริงบนเครื่องพัฒนาเมื่อ 4 ธ.ค. 2569
> **โครงสร้างคอลัมน์ฉบับเต็ม:** `database/extracted_schemas.json` · การแก้ตารางต้องทำตาม GEMINI.md ข้อ 1 (migration ไฟล์เดียวต่อโมดูล + `schema:extract`)
> **สัญลักษณ์:** 🔒 = Foreign key ในฐานข้อมูล · ↗ = ความสัมพันธ์ใน Eloquent Model (ไม่มี FK บังคับ)

## การเชื่อมกับฐานอื่น (อ้างด้วยค่า ไม่มี FK ข้ามฐาน)

| SmartData | ฐานอื่น | หมายเหตุ |
|---|---|---|
| `users.username` | backoffice `hrd_person.HR_CID` | ผู้ใช้ = บุคลากรตาม CID |
| `welfare_*.{*_cid}`, `welfare_officers.cid` | backoffice `hrd_person.HR_CID` | |
| `root_cause_analyses.incident_id` | backoffice `risk_rep.RISKREP_ID` | |
| `mra_audits.an` / `vn` / `hn` | HOSxP `ipt.an` / `ovst.vn` / `patient.hn` | snapshot ณ วันที่ตรวจ |
| `mra_audits.doctor_code` | HOSxP `doctor.code` | |
| `lend_transactions.hn` | HOSxP `patient.hn` | |
| `root_cause_analyses.an` | HOSxP `ipt.an` | |
| `aopod_deaths.hn`, `icd10` | HOSxP `patient.hn`, `icd101.code` | |
| `kpi_units.code` | backoffice `hrd_department_sub_sub.HR_DEPARTMENT_SUB_SUB_ID` | เฉพาะหน่วยงานที่ดึงจาก backoffice (ตัวเลขล้วน); เพิ่มเองขึ้นต้น `U` |

---

## 1. ระบบผู้ใช้ สิทธิ์ และเมนู
เมนูและสิทธิ์จัดการผ่าน `ModuleRegistrySeeder` เท่านั้น (ดู GEMINI.md ข้อ 1.4)

* **`users`** — Model `User` — ผู้ใช้ระบบ — `username` = เลขบัตรประชาชน (CID) ผูกกับ backoffice `hrd_person.HR_CID`; คอลัมน์ `allow_*` = สิทธิ์โมดูลแบบเดิม
  * คอลัมน์: `id (PK)`, `name`, `email`, `email_verified_at`, `password`, `username`, `role`, `active`, `remember_token`, `allow_hosxp_report`, `allow_asset`, `allow_personnel`, `allow_incident`, `allow_skpcard`, `allow_lend`, `allow_mra`, `allow_moph_alert`, `allow_copilot`, `allow_warehouse`
  * ↔ `sys_modules` ผ่าน `sys_user_modules` ↗ (`sysModules()`)
  * ↔ `sys_sub_modules` ผ่าน `sys_user_sub_modules` ↗ (`sysSubModules()`)
* **`sys_modules`** — Model `SysModule` — โมดูลหลัก (ไอคอนบน Hub)
  * คอลัมน์: `id (PK)`, `code`, `name`, `short_name`, `description`, `group_code`, `icon`, `color`, `entry_route`, `ai_system_prompt`, `ai_target_db`, `sort_order`, `is_active`
  * ← `sys_sub_modules`.`module_id` (hasMany) ↗ (`subModules()`)
  * ← `sys_sub_modules`.`module_id` (hasMany) ↗ (`activeSubModules()`)
* **`sys_sub_modules`** — Model `SysSubModule` — เมนูย่อยของแต่ละโมดูล (sidebar) + `has_crud`
  * คอลัมน์: `id (PK)`, `module_id`, `code`, `group_label`, `name`, `icon`, `route_name`, `route_params`, `active_pattern`, `open_new_tab`, `has_crud`, `sort_order`, `is_active`
  * `sys_sub_modules.module_id` → `sys_modules.id` 🔒
* **`sys_user_modules`** — ผู้ใช้ ↔ โมดูลหลักที่เข้าได้
  * คอลัมน์: `id (PK)`, `user_id`, `module_id`
  * `sys_user_modules.module_id` → `sys_modules.id` 🔒
* **`sys_user_sub_modules`** — จำกัดเมนูย่อย + สิทธิ์ create/edit/delete รายผู้ใช้
  * คอลัมน์: `id (PK)`, `user_id`, `sub_module_id`, `can_create`, `can_edit`, `can_delete`
  * `sys_user_sub_modules.sub_module_id` → `sys_sub_modules.id` 🔒
* **`sessions`** — session ของ Laravel
  * คอลัมน์: `id (PK)`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`
* **`password_reset_tokens`** — token รีเซ็ตรหัสผ่าน
  * คอลัมน์: `email (PK)`, `token`

---

## 2. ตั้งค่าระบบและการเชื่อมต่อภายนอก

* **`sys_var`** — Model `SysVar` — ตัวแปรระบบ (key/value)
  * คอลัมน์: `sys_name (PK)`, `sys_name_th`, `sys_value`
* **`telegram_notify`** — Model `TelegramNotify` — ตั้งค่า Telegram
  * คอลัมน์: `name (PK)`, `name_th`, `value`
* **`moph_notify`** — Model `MophNotify` — บัญชี MOPH Notify
  * คอลัมน์: `id (PK)`, `name`, `client_id`, `secret`, `active`
* **`moph_alert`** — Model `MophAlert` — บัญชี MOPH Alert (+ 2FA)
  * คอลัมน์: `id (PK)`, `name`, `client_id`, `secret`, `active`, `enable_2fa`
* **`moph_alert_detail`** — Model `MophAlertDetail` — ประวัติการส่ง MOPH Alert
  * คอลัมน์: `id (PK)`, `moph_alert_id`, `user_id`, `title`, `message_text`, `message_html`, `recipient_count`, `recipients`, `status`, `response_message`
  * `moph_alert_detail.user_id` → `users.id` ↗ (`user()`)
  * `moph_alert_detail.moph_alert_id` → `moph_alert.id` ↗ (`mophAlert()`)
* **`provider_id`** — Model `ProviderId` — ค่า Health ID / Provider ID
  * คอลัมน์: `id (PK)`, `health_id_client_id`, `health_id_secret`, `provider_id_client_id`, `provider_id_secret`, `active`, `name`

---

## 3. AI Copilot และฐานความรู้ (RAG)

* **`ai_settings`** — Model `AiSetting` — ตั้งค่า AI engine
  * คอลัมน์: `id (PK)`, `key_name`, `key_value`, `description`
* **`ai_chat_sessions`** — Model `AiChatSession` — ห้องสนทนา AI รายผู้ใช้/โมดูล
  * คอลัมน์: `id (PK)`, `user_id`, `session_uuid`, `title`, `target_db`, `module_code`
  * ← `ai_chat_messages`.`session_id` (hasMany) ↗ (`messages()`)
  * `ai_chat_sessions.user_id` → `users.id` ↗ (`user()`)
* **`ai_chat_messages`** — Model `AiChatMessage` — ข้อความในห้องสนทนา (เก็บ SQL ที่ AI สร้าง)
  * คอลัมน์: `id (PK)`, `session_id`, `role`, `content`, `message_type`, `generated_sql`, `query_result`, `target_db`, `sources`
  * `ai_chat_messages.session_id` → `ai_chat_sessions.id` ↗ (`session()`)
* **`ai_knowledge_categories`** — Model `AiKnowledgeCategory` — หมวดเอกสารความรู้
  * คอลัมน์: `id (PK)`, `name`, `description`, `color`, `icon`
  * ← `ai_knowledge_docs`.`category` (hasMany) ↗ (`docs()`)
* **`ai_knowledge_docs`** — Model `AiKnowledgeDoc` — เอกสารความรู้ที่อัปโหลด
  * คอลัมน์: `id (PK)`, `title`, `category`, `filename`, `file_path`, `file_size`, `file_type`, `status`, `error_message`, `chunks_count`, `embedded_model`, `uploaded_by`, `module_code`
  * ← `ai_knowledge_chunks`.`doc_id` (hasMany) ↗ (`chunks()`)
  * `ai_knowledge_docs.uploaded_by` → `users.id` ↗ (`uploader()`)
* **`ai_knowledge_chunks`** — Model `AiKnowledgeChunk` — ชิ้นข้อความ + embedding
  * คอลัมน์: `id (PK)`, `doc_id`, `chunk_index`, `content`, `embedding`, `embedding_dim`, `page_number`
  * `ai_knowledge_chunks.doc_id` → `ai_knowledge_docs.id` ↗ (`document()`)

---

## 4. Audit เวชระเบียน (MRA)
เกณฑ์ตามคู่มือ สปสช. 2563 — ดู `docs/mra/design.md`

* **`mra_sections`** — Model `MraSection` — เรื่อง (Content) ในแบบตรวจ + เอกสารที่ใช้ประเมิน + การหักคะแนน
  * คอลัมน์: `id (PK)`, `audit_type`, `section_code`, `section_order`, `section_name`, `section_desc`, `is_required_all`, `max_deduct`, `deduct_label`, `doc_guide`, `active`
* **`mra_criteria`** — Model `MraCriteria` — เกณฑ์รายข้อ (`allow_na`, `na_requires_item`)
  * คอลัมน์: `id (PK)`, `audit_type`, `section_code`, `section_name`, `section_order`, `is_required_all`, `item_no`, `item_label`, `item_note`, `allow_na`, `na_requires_item`, `max_score`, `active`
* **`mra_audits`** — Model `MraAudit` — หัวผลการตรวจ + snapshot เคสจาก HOSxP + Overall finding + การส่งคืนแก้ไข
  * คอลัมน์: `id (PK)`, `audit_type`, `an`, `vn`, `hn`, `patient_name`, `regdate`, `dchdate`, `ward`, `ward_name`, `los`, `doctor_code`, `doctor_name`, `pttype`, `pdx`, `drg`, `adjrw`, `adjrw_after`, `audit_stage`, `parent_audit_id`, `audit_date`, `auditor_id`, `auditor_name`, `full_score`, `sum_score`, `percent_score`, `code_total`, `code_correct`, `code_percent`, `remark`, `filing_nonstandard`, `sheet_unidentified`, `overall_finding`, `overall_note`, `correction_status`, `returned_to`, `returned_note`, `returned_at`, `corrected_at`
  * `mra_audits.auditor_id` → `users.id` 🔒
  * `mra_audits.parent_audit_id` → `mra_audits.id` 🔒
  * ← `mra_audit_details`.`audit_id` (hasMany) ↗ (`details()`)
  * ← `mra_audit_sections`.`audit_id` (hasMany) ↗ (`sections()`)
  * ← `mra_audit_codes`.`audit_id` (hasMany) ↗ (`codes()`)
* **`mra_audit_sections`** — Model `MraAuditSection` — ผลรายเรื่อง (ประเมิน/NA/Missing/No, คะแนน, หักคะแนน)
  * คอลัมน์: `id (PK)`, `audit_id`, `section_code`, `status`, `full_score`, `raw_score`, `deduct`, `score`, `remark`
  * `mra_audit_sections.audit_id` → `mra_audits.id` 🔒
* **`mra_audit_details`** — Model `MraAuditDetail` — ผลรายข้อ
  * คอลัมน์: `id (PK)`, `audit_id`, `criteria_id`, `section_code`, `result`, `score`, `remark`
  * `mra_audit_details.audit_id` → `mra_audits.id` 🔒
  * `mra_audit_details.criteria_id` → `mra_criteria.id` 🔒
* **`mra_audit_codes`** — Model `MraAuditCode` — ผล Coding Audit รายรหัส
  * คอลัมน์: `id (PK)`, `audit_id`, `code_type`, `original_code`, `expected_code`, `result`, `remark`
  * `mra_audit_codes.audit_id` → `mra_audits.id` 🔒
* **`mra_queue`** — Model `MraQueue` — คิวเคสรอตรวจที่สุ่ม/เลือกเก็บไว้ล่วงหน้า (รองรับจัดกลุ่มชุด/รอบ `batch_name`)
  * คอลัมน์: `id (PK)`, `audit_type`, `batch_name`, `an`, `vn`, `hn`, `patient_name`, `regdate`, `dchdate`, `los`, `ward`, `ward_name`, `doctor_code`, `doctor_name`, `pttype`, `pttype_name`, `pdx`, `adjrw`, `status`, `audit_id`, `queued_by`, `queued_by_name`, `queued_at`
  * `mra_queue.audit_id` → `mra_audits.id` 🔒
  * `mra_queue.queued_by` → `users.id` 🔒

---

## 5. ศูนย์ยืม-คืนอุปกรณ์ (Lend)

* **`lend_items`** — Model `LendItem` — รายการอุปกรณ์/เวชภัณฑ์ให้ยืม
  * คอลัมน์: `id (PK)`, `name`, `category`, `description`, `total_qty`, `active`, `sort_order`
  * ← `lend_transactions` (hasMany) ↗ (`transactions()`)
* **`lend_transactions`** — Model `LendTransaction` — รายการยืม-คืน (`hn` อ้าง HOSxP)
  * คอลัมน์: `id (PK)`, `lend_item_id`, `hn`, `borrower_name`, `patient_name`, `patient_address`, `patient_phone`, `borrower_address`, `borrower_phone`, `borrow_date`, `due_date`, `return_date`, `return_time`, `qty`, `deposit_amount`, `deposit_receipt_no`, `note`, `status`, `created_by`, `returned_by`, `returner_name`, `returner_address`, `returner_phone`, `returned_note`, `cancelled_by`, `cancelled_at`, `cancelled_reason`
  * `lend_transactions.cancelled_by` → `users.id` 🔒
  * `lend_transactions.created_by` → `users.id` 🔒
  * `lend_transactions.lend_item_id` → `lend_items.id` 🔒
  * `lend_transactions.returned_by` → `users.id` 🔒

---

## 6. สวัสดิการ (Welfare)
ผู้เกี่ยวข้องอ้างอิงด้วยทั้ง `*_user_id` (users) และ `*_cid` (backoffice `hrd_person.HR_CID`)

* **`welfare_accounts`** — Model `WelfareAccount` — บัญชี/สมุดบัญชีสวัสดิการ
  * คอลัมน์: `id (PK)`, `bank_name`, `account_name`, `account_no`, `account_scope`, `opening_balance`, `opening_date`, `is_default`, `active`, `note`
  * ← `welfare_transactions`.`account_id` (hasMany) ↗ (`transactions()`)
  * ← `welfare_loans`.`account_id` (hasMany) ↗ (`loans()`)
  * ← `welfare_claims`.`account_id` (hasMany) ↗ (`claims()`)
* **`welfare_categories`** — Model `WelfareCategory` — หมวดรายรับ-รายจ่าย
  * คอลัมน์: `id (PK)`, `name`, `type`, `system_code`, `sort_order`, `active`
  * ← `welfare_transactions`.`category_id` (hasMany) ↗ (`transactions()`)
* **`welfare_transactions`** — Model `WelfareTransaction` — รายการรับ-จ่าย (เชื่อมยืม/เบิก/โอนระหว่างบัญชี)
  * คอลัมน์: `id (PK)`, `account_id`, `category_id`, `loan_id`, `claim_id`, `transfer_group`, `counterpart_account_id`, `tx_date`, `tx_time`, `tx_type`, `amount`, `principal_amount`, `interest_part`, `installment_no`, `repayment_batch`, `title`, `ref_no`, `note`, `created_by`, `deleted_at`
  * `welfare_transactions.account_id` → `welfare_accounts.id` ↗ (`account()`)
  * `welfare_transactions.category_id` → `welfare_categories.id` ↗ (`category()`)
  * `welfare_transactions.loan_id` → `welfare_loans.id` ↗ (`loan()`)
  * `welfare_transactions.claim_id` → `welfare_claims.id` ↗ (`claim()`)
  * `welfare_transactions.counterpart_account_id` → `welfare_accounts.id` ↗ (`counterpartAccount()`)
  * ← `welfare_transaction_logs`.`transaction_id` (hasMany) ↗ (`logs()`)
  * `welfare_transactions.created_by` → `users.id` ↗ (`creator()`)
* **`welfare_transaction_logs`** — Model `WelfareTransactionLog` — ประวัติแก้ไข/ลบรายการ
  * คอลัมน์: `id (PK)`, `transaction_id`, `action`, `old_values`, `new_values`, `user_id`
  * `welfare_transaction_logs.transaction_id` → `welfare_transactions.id` ↗ (`transaction()`)
  * `welfare_transaction_logs.user_id` → `users.id` ↗ (`user()`)
* **`welfare_loans`** — Model `WelfareLoan` — สัญญายืมเงิน
  * คอลัมน์: `id (PK)`, `loan_no`, `account_id`, `borrower_user_id`, `borrower_cid`, `borrower_name`, `borrower_position`, `borrower_department`, `borrower_phone`, `guarantor_name`, `guarantor_position`, `requested_amount`, `approved_amount`, `has_interest`, `interest_type`, `interest_rate`, `installments`, `interest_amount`, `interest_discount`, `total_payable`, `installment_amount`, `returned_amount`, `loan_date`, `disbursed_date`, `first_due_date`, `due_date`, `returned_at`, `closed_early`, `purpose`, `repayment_note`, `status`, `requested_by_self`, `created_by`, `approved_by`, `approved_at`, `approval_note`, `disbursed_by`, `cancelled_by`, `cancelled_at`, `cancelled_reason`, `last_reminded_at`, `last_remind_type`, `note`
  * `welfare_loans.account_id` → `welfare_accounts.id` ↗ (`account()`)
  * `welfare_loans.borrower_user_id` → `users.id` ↗ (`borrowerUser()`)
  * `welfare_loans.created_by` → `users.id` ↗ (`creator()`)
  * `welfare_loans.approved_by` → `users.id` ↗ (`approver()`)
  * `welfare_loans.disbursed_by` → `users.id` ↗ (`disburser()`)
  * ← `welfare_transactions`.`loan_id` (hasMany) ↗ (`transactions()`)
  * ← `welfare_loan_installments`.`loan_id` (hasMany) ↗ (`installmentRows()`)
  * ← `welfare_notifications`.`loan_id` (hasMany) ↗ (`notifications()`)
* **`welfare_loan_installments`** — Model `WelfareLoanInstallment` — งวดผ่อนชำระ
  * คอลัมน์: `id (PK)`, `loan_id`, `installment_no`, `due_date`, `principal_due`, `interest_due`, `total_due`, `paid_amount`, `paid_date`, `status`, `last_reminded_at`, `last_remind_type`, `note`
  * `welfare_loan_installments.loan_id` → `welfare_loans.id` ↗ (`loan()`)
* **`welfare_claims`** — Model `WelfareClaim` — ใบเบิกสวัสดิการ
  * คอลัมน์: `id (PK)`, `claim_no`, `account_id`, `category_id`, `requester_user_id`, `requester_cid`, `requester_name`, `requester_position`, `requester_department`, `requester_phone`, `requested_amount`, `approved_amount`, `claim_date`, `paid_date`, `purpose`, `status`, `claim_type`, `returned_amount`, `returned_at`, `requested_by_self`, `created_by`, `approved_by`, `approved_at`, `approval_note`, `paid_by`, `cancelled_by`, `cancelled_at`, `cancelled_reason`, `note`
  * `welfare_claims.account_id` → `welfare_accounts.id` ↗ (`account()`)
  * `welfare_claims.category_id` → `welfare_categories.id` ↗ (`category()`)
  * `welfare_claims.requester_user_id` → `users.id` ↗ (`requesterUser()`)
  * `welfare_claims.created_by` → `users.id` ↗ (`creator()`)
  * `welfare_claims.approved_by` → `users.id` ↗ (`approver()`)
  * `welfare_claims.paid_by` → `users.id` ↗ (`payer()`)
  * ← `welfare_transactions`.`claim_id` (hasMany) ↗ (`transactions()`)
  * ← `welfare_notifications`.`claim_id` (hasMany) ↗ (`notifications()`)
* **`welfare_notifications`** — Model `WelfareNotification` — การแจ้งเตือน
  * คอลัมน์: `id (PK)`, `recipient_user_id`, `recipient_cid`, `recipient_name`, `recipient_role`, `loan_id`, `claim_id`, `event_type`, `title`, `message`, `is_read`, `read_at`, `moph_alert_status`, `moph_alert_sent_at`, `moph_alert_error`, `created_by`
  * `welfare_notifications.loan_id` → `welfare_loans.id` ↗ (`loan()`)
  * `welfare_notifications.claim_id` → `welfare_claims.id` ↗ (`claim()`)
  * `welfare_notifications.recipient_user_id` → `users.id` ↗ (`recipientUser()`)
* **`welfare_officers`** — Model `WelfareOfficer` — เจ้าหน้าที่ผู้รับผิดชอบ
  * คอลัมน์: `id (PK)`, `user_id`, `cid`, `full_name`, `position`, `phone`, `is_primary`, `notify_in_app`, `notify_moph_alert`, `active`
  * `welfare_officers.user_id` → `users.id` ↗ (`user()`)
* **`welfare_settings`** — Model `WelfareSetting` — ตั้งค่าโมดูล
  * คอลัมน์: `id (PK)`, `setting_key`, `setting_value`

---

## 7. ใบอนุญาตโปรแกรม (License)
จำกัดเฉพาะ Super Admin

* **`license_programs`** — Model `LicenseProgram` — โปรแกรม
  * คอลัมน์: `id (PK)`, `name`, `code`, `description`, `language`, `github_token`
  * ← `licenses`.`program_id` (hasMany) ↗ (`licenses()`)
  * ← `license_modules`.`program_id` (hasMany) ↗ (`modules()`)
* **`license_modules`** — Model `LicenseModule` — โมดูลของโปรแกรม
  * คอลัมน์: `id (PK)`, `program_id`, `code`, `name`, `description`
  * `license_modules.program_id` → `license_programs.id` ↗ (`program()`)
  * ← `license_module_activations`.`module_id` (hasMany) ↗ (`activations()`)
* **`licenses`** — Model `License` — ใบอนุญาตรายลูกค้า
  * คอลัมน์: `id (PK)`, `program_id`, `license_key`, `customer_name`, `hcode`, `hardware_id`, `status`, `activated_at`, `expired_at`, `notes`, `license_type`
  * `licenses.program_id` → `license_programs.id` ↗ (`program()`)
  * ← `license_module_activations`.`license_id` (hasMany) ↗ (`moduleActivations()`)
  * ↔ `license_modules` ผ่าน `license_module_activations` ↗ (`activatedModules()`)
* **`license_module_activations`** — Model `LicenseModuleActivation` — โมดูลที่เปิดใช้ต่อใบอนุญาต
  * คอลัมน์: `id (PK)`, `license_id`, `module_id`, `status`, `expired_at`
  * `license_module_activations.license_id` → `licenses.id` ↗ (`license()`)
  * `license_module_activations.module_id` → `license_modules.id` ↗ (`module()`)

---

## 8. รายงานคลังยา MOPH F5
ข้อมูลที่ รพ. ส่งตามรอบรายงาน — เชื่อมกันด้วย `hosp_code` + `working_code` + `period_rpt` (ไม่มี FK)

* **`moph_f5_druglist`** — บัญชียา
  * คอลัมน์: `id (PK)`, `hosp_code`, `working_code`, `generic_name`, `gpuid`, `nlem`, `product_cat`, `base_unit`, `status`, `date_status`, `period_rpt`, `date_send`
* **`moph_f5_inventory`** — คงคลัง
  * คอลัมน์: `id (PK)`, `hosp_code`, `working_code`, `trade_name`, `tpuid`, `vendor_name`, `vendor_tax_id`, `qty_onhand`, `pack_size`, `base_unit`, `pack_cost`, `value_onhand`, `lot_no`, `expire_date`, `date_onhand`, `date_send`
* **`moph_f5_receipt`** — รับเข้า
  * คอลัมน์: `id (PK)`, `hosp_code`, `working_code`, `trade_name`, `tpuid`, `vendor_name`, `vendor_tax_id`, `qty_rcv`, `pack_size`, `base_unit`, `pack_cost`, `total_value`, `lot_no`, `expire_date`, `rcv_no`, `po_no`, `cnt_no`, `date_rcv`, `buy_method_id`, `co_purchase_id`, `rcv_flag`, `period_rpt`, `date_send`
* **`moph_f5_distribution`** — จ่ายออก
  * คอลัมน์: `id (PK)`, `hosp_code`, `working_code`, `trade_name`, `tpuid`, `qty_dis`, `pack_size`, `base_unit`, `value`, `dis_dept_group`, `period_rpt`, `date_send`
* **`moph_f5_purchaseplan`** — แผนจัดซื้อ
  * คอลัมน์: `id (PK)`, `hosp_code`, `yearbudget`, `working_code`, `generic_name`, `gpuid`, `nlem`, `qty_use_year3`, `qty_use_year2`, `qty_use_year1`, `qty_this_year`, `pack_size`, `base_unit`, `pack_cost`, `value_this_year`, `qty_plan_trimes1`, `qty_plan_trimes2`, `qty_plan_trimes3`, `qty_plan_trimes4`, `period_rpt`, `date_send`
* **`moph_f5_upload_logs`** — ประวัติการส่งไฟล์
  * คอลัมน์: `id (PK)`, `hosp_code`, `period_rpt`, `source`, `ip_address`, `user_agent`, `files_count`, `rows_imported`, `status`, `details`

---

## 9. ข้อมูลการตาย (AOPOD)

* **`aopod_deaths`** — Model `AopodDeath` — ข้อมูลการตายที่ดึงจาก AOPOD (`hn`, `cid`, `icd10`)
  * คอลัมน์: `id (PK)`, `uid`, `cid`, `hn`, `sex`, `age`, `lccaattmm`, `hos_id`, `pname`, `fname`, `lname`, `birthday`, `death_date`, `death_time`, `death_place`, `death_cause`, `icd10`, `raw_data`, `fetched_at`
* **`aopod_fetch_logs`** — Model `AopodFetchLog` — ประวัติการดึงข้อมูล
  * คอลัมน์: `id (PK)`, `start_date`, `end_date`, `status`, `total`, `inserted`, `updated`, `message`, `fetched_by`, `fetched_at`

---

## 10. งานอื่นๆ

* **`root_cause_analyses`** — การวิเคราะห์ RCA — `incident_id` = backoffice `risk_rep.RISKREP_ID`, `an` อ้าง HOSxP
  * คอลัมน์: `id (PK)`, `incident_id`, `rca_type`, `rca_subject`, `severity`, `error_status`, `department`, `incident_date`, `shift`, `an`, `main_risk_topic`, `timeline`, `critical_point`, `team_members`, `impact_details`, `flowchart_details`, `potential_changes`, `staff_voice_1`, `staff_voice_2`, `staff_voice_3`, `staff_voice_4`, `swiss_cheese`, `related_systems`, `creative_solutions`, `recorder_name`, `recorder_position`, `record_date`, `rca_status`
* **`skpcards`** — Model `Skpcard` — บัตรสังฆะประชาร่วมใจ
  * คอลัมน์: `id (PK)`, `cid`, `name`, `birthday`, `address`, `phone`, `buy_date`, `ex_date`, `price`, `rcpt`
* **`customer_complains`** — Model `CustomerComplain` — เรื่องร้องเรียน/ข้อเสนอแนะ
  * คอลัมน์: `id (PK)`, `type`, `name`, `detail`, `call_back`, `phone`, `email`, `status`, `responded_by`, `response_note`, `responded_at`

---

## 10.5. ระบบตัวชี้วัด (Smart KPI)
ดูรายละเอียดการออกแบบที่ `docs/kpi/design.md`

* **`kpi_teams`** — Model `KpiTeam` — รายชื่อทีมนำ (soft delete)
  * คอลัมน์: `id (PK)`, `code (UNIQUE)`, `name`, `full_name`, `sort_order`, `deleted_at`
* **`kpi_units`** — Model `KpiUnit` — รายชื่อหน่วยงาน (soft delete) · รหัสตัวเลข = ดึงจาก backoffice `hrd_department_sub_sub.HR_DEPARTMENT_SUB_SUB_ID`, ขึ้นต้น `U` = เพิ่มเอง
  * คอลัมน์: `id (PK)`, `code (UNIQUE)`, `name`, `sort_order`, `deleted_at`
* **`kpi_categories`** — Model `KpiCategory` — หมวดตัวชี้วัด (soft delete)
  * คอลัมน์: `id (PK)`, `code (UNIQUE)`, `name`, `sort_order`, `deleted_at`
* **`kpi_templates`** — Model `KpiTemplate` — นิยามตัวชี้วัด (soft delete)
  * คอลัมน์: `id (PK)`, `code (UNIQUE)`, `name`, `definition`, `numerator`, `denominator`, `multiplier`, `frequency`, `source_name`, `note`, `deleted_at`
  * ← `kpi_items.template_code` (hasMany) ↗ (`items()`)
* **`kpi_items`** — Model `KpiItem` — ตัวชี้วัดประจำปีงบประมาณ (soft delete, unique `(budget_year, template_code, owner_type, owner_code)`)
  * คอลัมน์: `id (PK)`, `budget_year`, `template_code`, `owner_type` (`org`/`team`/`unit`), `owner_code`, `owner_name`, `category_code`, `target_op`, `target_value`, `show_org`, `sort_order`, `active`, `deleted_at`
  * `kpi_items.template_code` → `kpi_templates.code` ↗ (`template()`)
  * ← `kpi_results.item_id` (hasMany) ↗ (`results()`)
  * ↔ `users` ผ่าน `kpi_item_users` ↗ (`users()`)
* **`kpi_item_users`** — ผู้รับผิดชอบตัวชี้วัด (`item_id`, `user_id`)
  * คอลัมน์: `id (PK)`, `item_id`, `user_id`
* **`kpi_results`** — Model `KpiResult` — ผลรายรอบที่ยืนยันแล้ว (unique `(item_id, period)`)
  * คอลัมน์: `id (PK)`, `item_id`, `period`, `a_value`, `b_value`, `value`, `no_case`, `target_op`, `target_value`, `analysis`, `source_note`, `data_as_of`, `confirmed_by`, `confirmed_at`
  * `kpi_results.confirmed_by` → `users.id` ↗ (`confirmer()`)
* **`kpi_result_logs`** — ประวัติการแก้ไข/ยกเลิกผลที่ยืนยันแล้ว
  * คอลัมน์: `id (PK)`, `item_id`, `result_id`, `action` (`edit`/`cancel`), `user_id`, `old_data`, `reason`

---

## 11. ข้อมูลอ้างอิง (Master)
ซิงก์จาก `database/seeders/*_seeds.json` และอยู่ใน `$masterReferenceTables`

* **`budget_year`** — ปีงบประมาณ (`LEAVE_YEAR_ID` = ปี พ.ศ.) — ใช้กับตัวกรองวันที่ทุกหน้า
  * คอลัมน์: `LEAVE_YEAR_ID (PK)`, `LEAVE_YEAR_NAME`, `DATE_BEGIN`, `DATE_END`, `ACTIVE`, `DAY_PER_YEAR`
* **`lookup_hospcode`** — รหัสสถานพยาบาล
  * คอลัมน์: `hospcode (PK)`, `hospcode_name`, `hmain_ucs`, `hmain_sss`, `in_province`
* **`lookup_icd10`** — กลุ่มรหัส ICD-10 (PP)
  * คอลัมน์: `icd10 (PK)`, `pp`

---

## 12. ตารางระบบของ Laravel
ไม่ต้องอ้างอิงในรายงาน

* **`cache`**
* **`cache_locks`**
* **`jobs`**
* **`job_batches`**
* **`failed_jobs`**
* **`migrations`**

