# โครงสร้างตาราง Backoffice ที่ SmartData ใช้

> **สร้างอัตโนมัติ — ห้ามแก้ด้วยมือ** · `php artisan schema:docs --connection=backoffice` · ตั้งค่า `config/schema_docs.php`
> ฐาน `backoffice` (connection `backoffice`) · สร้างเมื่อ 31 ธ.ค. 2569 23:53 · 92 จาก 1234 ตาราง
> **ที่มาของรายการ:** 💻 โค้ดใน app/ · 🫏 ดองกี้ (allowedTables / Context Service) · ➕ extra_tables ใน config
> 🔒 = ข้อมูลส่วนบุคคล **ห้าม SELECT ออกมาแสดง** (ใช้ JOIN/WHERE ได้ เช่น `HR_CID`; คัดกรองแบบเผื่อไว้ จึงรวมเบอร์หน่วยงาน/ผู้ขายด้วย) · จำนวนแถวเป็นค่าประมาณจาก information_schema · "ข้อมูลล่าสุด" = MAX ของคอลัมน์วันที่ที่มี index
> ⚠ = ไม่มีข้อมูล หรือข้อมูลล่าสุดเก่ากว่า 6 เดือน · ความสัมพันธ์ระหว่างตารางดูที่ `backoffice_relations.md`
> คอลัมน์ต่างกันตามเวอร์ชัน — ติดตั้งที่ รพ. อื่นให้รันคำสั่งนี้ใหม่แล้วเทียบ `git diff`

## สารบัญ

| ตาราง | ที่มา | แถว (ประมาณ) | ข้อมูลล่าสุด | คำอธิบาย |
|---|---|--:|---|---|
| [`asset_article`](#asset_article) | 💻🫏 | 3,404 | 17 พ.ย. 2569 | เก็บข้อมูลครุภัณฑ์โรงพยาบาล |
| [`asset_care_list`](#asset_care_list) | 💻🫏 | 1,098 | - | วิธีปฏิบัติต่อเครื่องแต่ละเครื่อง |
| [`asset_care_repair`](#asset_care_repair) | 🫏 | 107 | - | การซ่อมบำรุง |
| [`asset_depreciate`](#asset_depreciate) | 🫏 | 157,932 | - |  |
| [`asset_dispose`](#asset_dispose) | 🫏 | 355 | - |  |
| [`asset_status`](#asset_status) | 💻🫏 | 8 | - | สถานะ |
| [`budget_year`](#budget_year) | 💻🫏 | 37 | - |  |
| [`checkin_device_setting`](#checkin_device_setting) | 💻 | 4 | - |  |
| [`checkin_device_time_attendance`](#checkin_device_time_attendance) | 💻🫏 | 352,865 | - |  |
| [`checkin_shift_summary`](#checkin_shift_summary) | 💻🫏 | 262,036 | 28 ธ.ค. 2569 |  |
| [`gleave_over`](#gleave_over) | 🫏 | 1,570 | - |  |
| [`gleave_register`](#gleave_register) | 🫏 | 8,731 | - |  |
| [`gleave_status`](#gleave_status) | 🫏 | 27 | - | ผู้อำนวยการเลือกอนุมัติ |
| [`gleave_type`](#gleave_type) | 🫏 | 14 | - |  |
| [`hrd_department`](#hrd_department) | 💻🫏 | 14 | - | กลุ่มงาน |
| [`hrd_department_sub`](#hrd_department_sub) | 💻🫏 | 25 | - | หน่วยงาน/ฝ่าย |
| [`hrd_department_sub_sub`](#hrd_department_sub_sub) | 💻🫏 | 55 | - | ข้อมูลหน่วยงานซึ่งจะใช้เป็นหน่วยเบิกของงานพัสดุด้วย |
| [`hrd_person`](#hrd_person) | 💻🫏 | 332 | - | ข้อมูลบุคลากร |
| [`hrd_person_type`](#hrd_person_type) | 💻🫏 | 7 | - | ประเภทบุคลากร ลูกจ้าง ข้าราชการ |
| [`hrd_position`](#hrd_position) | 💻🫏 | 112 | - | เก็บข้อมูลตำแหน่งบุคลากร |
| [`hrd_prefix`](#hrd_prefix) | 💻🫏 | 9 | - | เก็บข้อมูลคำนำหน้าชื่อ |
| [`hrd_status`](#hrd_status) | 💻🫏 | 8 | - | สถานะการทำงาน |
| [`hrd_tr_train_spacial`](#hrd_tr_train_spacial) | 🫏 | 46 | - | ประวัติการอบรม ความสามารถพิเศษ |
| [`informcom_repair`](#informcom_repair) | 🫏 | 67 | - |  |
| [`informcom_service`](#informcom_service) | 🫏 | 71 | - |  |
| [`informrepair_index`](#informrepair_index) | 🫏 | 2,152 | - | ยี่ห้อยานพาหนะ |
| [`informrepair_service`](#informrepair_service) | 🫏 | 1,418 | - |  |
| [`informrepair_status`](#informrepair_status) | 🫏 | 8 | - |  |
| [`map_user_hr_scan`](#map_user_hr_scan) | 💻 | 331 | - |  |
| [`medicine_distributor`](#medicine_distributor) | 💻🫏 | 268 | - |  |
| [`medicine_drug`](#medicine_drug) | 💻🫏 | 1,352 | - |  |
| [`medicine_inventory`](#medicine_inventory) | 💻 | 70 | - |  |
| [`medicine_purchase_order`](#medicine_purchase_order) | 🫏 | 597 | - |  |
| [`medicine_purchase_order_list`](#medicine_purchase_order_list) | 🫏 | 1,795 | - |  |
| [`medicine_unit`](#medicine_unit) | 💻🫏 | 1,705 | - |  |
| [`medicine_unit_name`](#medicine_unit_name) | 💻🫏 | 91 | - |  |
| [`medicine_warehouse`](#medicine_warehouse) | 💻🫏 | 5 | - |  |
| [`medicine_warehouse_export`](#medicine_warehouse_export) | 💻🫏 | 11,165 | - |  |
| [`medicine_warehouse_items`](#medicine_warehouse_items) | 💻🫏 | 2,448 | - |  |
| [`medicine_warehouse_receive`](#medicine_warehouse_receive) | 💻🫏 | 786 | - |  |
| [`medicine_warehouse_receive_list`](#medicine_warehouse_receive_list) | 💻🫏 | 3,075 | - |  |
| [`medicine_warehouse_request`](#medicine_warehouse_request) | 💻🫏 | 1,708 | - |  |
| [`medicine_warehouse_request_list`](#medicine_warehouse_request_list) | 💻🫏 | 23,932 | - |  |
| [`meetingroom_service`](#meetingroom_service) | 🫏 | 1,362 | - |  |
| [`operate_job`](#operate_job) | 💻🫏 | 155 | - |  |
| [`risk_recheck`](#risk_recheck) | 💻🫏 | 417 | - |  |
| [`risk_rep`](#risk_rep) | 💻🫏 | 1,230 | - |  |
| [`risk_rep_department_sub`](#risk_rep_department_sub) | 💻🫏 | 91 | - |  |
| [`risk_rep_items`](#risk_rep_items) | 💻🫏 | 403 | - |  |
| [`risk_rep_level`](#risk_rep_level) | 💻🫏 | 14 | - |  |
| [`risk_rep_location`](#risk_rep_location) | 💻🫏 | 14 | - |  |
| [`risk_rep_program`](#risk_rep_program) | 💻🫏 | 9 | - |  |
| [`risk_rep_program_sub`](#risk_rep_program_sub) | 💻🫏 | 104 | - |  |
| [`risk_rep_program_subsub`](#risk_rep_program_subsub) | 💻🫏 | 245 | - |  |
| [`risk_rep_typereason`](#risk_rep_typereason) | 💻🫏 | 8 | - |  |
| [`risk_rep_typereason_sys`](#risk_rep_typereason_sys) | 🫏 | 10 | - |  |
| [`risk_setupincidence_usereffect`](#risk_setupincidence_usereffect) | 💻🫏 | 3 | - |  |
| [`risk_status`](#risk_status) | 💻🫏 | 5 | - |  |
| [`salary_all`](#salary_all) | 💻🫏 | 13,784 | - | รายการรับตามประเภทบุคลากร |
| [`salary_all_pay`](#salary_all_pay) | 💻🫏 | 15,337 | - | รายการรับตามประเภทบุคลากร |
| [`salary_all_receive`](#salary_all_receive) | 💻🫏 | 24,007 | - | รายการรับตามประเภทบุคลากร |
| [`shift_schedule`](#shift_schedule) | 🫏 | 1,221 | - |  |
| [`shift_schedule_allocate`](#shift_schedule_allocate) | 🫏 | 180,125 | - |  |
| [`shift_schedule_exchange`](#shift_schedule_exchange) | 🫏 | 2,227 | - |  |
| [`shift_schedule_exchange_status`](#shift_schedule_exchange_status) | 🫏 | 10 | - |  |
| [`shift_schedule_summary`](#shift_schedule_summary) | 🫏 | 184,848 | - |  |
| [`supplies`](#supplies) | 💻🫏 | 1,966 | - | ข้อมูลพัสดุหลักทั้งหมดเป็นตัวต้นหลัก |
| [`supplies_brand`](#supplies_brand) | 💻🫏 | 276 | - | เก็บข้อมูลยี่ห้อ |
| [`supplies_budget`](#supplies_budget) | 💻🫏 | 6 | - | งบประมาณที่ใช้ |
| [`supplies_buy`](#supplies_buy) | 💻🫏 | 21 | - | ประเภทการซื้อจ้าง |
| [`supplies_con`](#supplies_con) | 🫏 | 278 | - | ทะเบียนคุมพัสดุ |
| [`supplies_con_list`](#supplies_con_list) | 🫏 | 1,452 | - | รายการขอซื้อขอจ้าง |
| [`supplies_decline`](#supplies_decline) | 💻🫏 | 25 | - | อัตราค่าเสื่อมราคา |
| [`supplies_location`](#supplies_location) | 💻🫏 | 93 | - | สถานที่จัดเก็บ |
| [`supplies_model`](#supplies_model) | 💻🫏 | 385 | - | ข้อมูลรุ่นของครุภัณฑ์ |
| [`supplies_type`](#supplies_type) | 💻🫏 | 48 | - | ประเภทพัสดุ |
| [`supplies_unit`](#supplies_unit) | 💻🫏 | 91 | - |  |
| [`supplies_vendor`](#supplies_vendor) | 💻🫏 | 265 | - |  |
| [`users`](#users) | 💻 | 260 | - |  |
| [`vehicle_car_refer`](#vehicle_car_refer) | 🫏 | 8,270 | - | ยี่ห้อยานพาหนะ |
| [`vehicle_car_reserve`](#vehicle_car_reserve) | 🫏 | 7,060 | 30 ธ.ค. 2569 | การขอใช้รถ |
| [`warehouse_check_receive`](#warehouse_check_receive) | 💻🫏 | 2,186 | - |  |
| [`warehouse_check_receive_sub`](#warehouse_check_receive_sub) | 💻🫏 | 8,841 | - |  |
| [`warehouse_request`](#warehouse_request) | 💻🫏 | 5,659 | 28 ธ.ค. 2569 | การขอซื้อขอจ้างส่วนหัว |
| [`warehouse_request_sub`](#warehouse_request_sub) | 💻🫏 | 43,185 | - |  |
| [`warehouse_smallhos`](#warehouse_smallhos) | 💻🫏 | 13 | - |  |
| [`warehouse_store`](#warehouse_store) | 💻🫏 | 1,390 | - |  |
| [`warehouse_store_export_sub`](#warehouse_store_export_sub) | 💻🫏 | 41,203 | - |  |
| [`warehouse_store_receive_sub`](#warehouse_store_receive_sub) | 💻🫏 | 8,943 | - |  |
| [`warehouse_treasury`](#warehouse_treasury) | 💻🫏 | 3,655 | - |  |
| [`warehouse_treasury_pay`](#warehouse_treasury_pay) | 🫏 | 2,920 | - | การขอซื้อขอจ้างส่วนหัว |
| [`warehouse_treasury_receive_sub`](#warehouse_treasury_receive_sub) | 💻🫏 | 38,256 | - |  |

---

### asset_article

เก็บข้อมูลครุภัณฑ์โรงพยาบาล

* แถว ~3,404 · ข้อมูลล่าสุด (RECEIVE_DATE) 17 พ.ย. 2569 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`, `Services/Ai/Context/BackofficeContextService.php`
* Index: UNIQUE (ASSET_ID) · (BUDGET_ID, STATUS_ID, STATUS_DELETE, RECEIVE_DATE) · (RECEIVE_DATE, PRICE_PER_UNIT)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ARTICLE_ID` | int(10) NOT NULL | PRI AI |  |
| `ASSET_ID` | int(11) | UNI |  |
| `ARTICLE_NUM` | varchar(100) |  | รหัสครุภัณฑ์ |
| `ARTICLE_NUM_OLD` | varchar(50) |  | เลขที่ครุภัณฑ์เดิมที่มีอยู่ |
| `NUM1` | varchar(4) |  |  |
| `NUM2` | varchar(3) |  |  |
| `NUM3` | varchar(4) |  |  |
| `NUM4` | varchar(10) |  |  |
| `ARTICLE_NAME` | varchar(100) |  |  |
| `ARTICLE_NAME_EN` | varchar(100) |  |  |
| `MODEL_ID` | varchar(10) |  |  |
| `SIZE_ID` | varchar(10) |  |  |
| `DEVICE_NUM` | varchar(100) |  |  |
| `SERIAL_NO` | varchar(50) |  |  |
| `SUPPLIER_ID` | varchar(20) |  | ผู้ผลิด/ผู้ขาย |
| `SALE_ID` | varchar(20) |  |  |
| `COUNTRY_ID` | varchar(20) |  |  |
| `TYPE_ID` | varchar(20) |  |  |
| `TYPE_SUB_ID` | varchar(20) |  |  |
| `BRAND_ID` | varchar(10) |  |  |
| `SECTION_ID` | int(10) |  |  |
| `COLOR_ID` | varchar(10) |  |  |
| `RECEIVE_DATE` | date | MUL |  |
| `PRICE_PER_UNIT` | decimal(10,2) |  |  |
| `TYPE_MONEY_ID` | varchar(20) |  |  |
| `TYPE_MONEY_COMMENT` | varchar(50) |  |  |
| `METHOD_ID` | varchar(20) |  |  |
| `DOC_NO_NUM` | varchar(30) |  |  |
| `DOC_NO_FILE` | varchar(30) |  |  |
| `REMARK` | text |  |  |
| `DEPT` | varchar(100) |  |  |
| `UNIT_ID` | int(10) |  |  |
| `EXPIRED` | double |  |  |
| `DEPREC` | double |  |  |
| `NOTES` | varchar(254) |  |  |
| `LOCATEDIVISION` | varchar(254) |  |  |
| `LOCATEDEPT` | varchar(254) |  |  |
| `LOCATESECTION` | varchar(254) |  |  |
| `WAY_NAME` | varchar(254) |  |  |
| `CHANGE` | varchar(254) |  |  |
| `SALER` | varchar(254) |  |  |
| `STATUS_ID` | varchar(10) |  |  |
| `DEPARTMENT_SUB_ID` | varchar(20) |  | หน่วยงานที่รับผิดชอบ |
| `PERSON_ID` | varchar(10) |  | ผู้รับผิดชอบ |
| 🔒 `IMAGES` | longblob |  | ภาพครุภัณฑ์ |
| `EXPIRE_DOC` | varchar(100) |  | ทะเบียนรถ |
| `EXPIRE_DATE` | date |  |  |
| `EXPIRE_DATE_SUBMIT` | date |  |  |
| `DATE_DOC` | date |  |  |
| `CAR_TYPE_ID` | varchar(10) |  | ประเภทรถ |
| `CAR_REG` | varchar(100) |  |  |
| `UPDATE_PERSON_ID` | varchar(10) |  |  |
| `UPDATE_DATE_TIME` | datetime |  |  |
| `ARTICLE_MODELS` | varchar(255) |  | แบบ |
| `MODEL_REGIS` | varchar(255) |  | แบบทะเบียน |
| `GROUP_ID` | varchar(10) |  |  |
| `CLASS_ID` | varchar(10) |  |  |
| `PROPOTIES_ID` | int(11) |  |  |
| `ROOM_ID` | varchar(50) |  |  |
| `LEVEL_ID` | varchar(50) |  |  |
| `OLD_USE` | decimal(10,2) |  | อายุการใช้งาน |
| `VENDOR_ID` | varchar(20) |  | ผู้ผลิด/ผู้ขาย |
| `DEP_ID` | varchar(20) |  | ประจำอยู่หน่วยงาน |
| `LOCATION_ID` | varchar(10) |  | สถานที่จัดเก็บปัจจุบัน |
| 🔒 `IMG` | mediumblob |  | ภาพครุภัณฑ์ |
| `BUY_ID` | varchar(10) |  | วิธีการจัดซื้อ |
| `LOCATION_LEVEL_ID` | varchar(10) |  | อยู่ชั้นไหน |
| `LEVEL_ROOM_ID` | varchar(10) |  | อยู่ห้องไหน |
| `AR_REGIS_ID` | varchar(11) |  | รหัส ID การลงทะเบียน sup_regis_ar |
| `YEAR_ID` | varchar(4) |  | ปีงบประมาณ |
| `OPENS` | enum('True','False') |  |  |
| `DECLINE_ID` | varchar(10) |  | ประเภทค่าเสื่อมราคา |
| `CODE_REF` | varchar(30) |  | รหัสอ้างอิง |
| `BUDGET_ID` | varchar(10) | MUL | งบประมาณ |
| `ARTICLE_PROP` | varchar(100) |  | คุณลักษณะ |
| `SUP_FSN` | varchar(20) |  | เลข FSN |
| `SUP_ID` | varchar(11) |  | รหัสทะเบียนพัสดุ อ้างถึง |
| `AR_REGIS_COUNT` | int(11) |  | นับจำนวนต่อ |
| `TYPE_VALUE_ID` | varchar(11) |  |  |
| 🔒 `QRCODE` | tinyblob |  |  |
| `PM_TYPE_ID` | varchar(10) |  |  |
| `CAL_TYPE_ID` | varchar(10) |  |  |
| `RISK_TYPE_ID` | varchar(10) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `DEP_SUB_SUB_ID` | int(11) |  |  |
| `DEP_SUB_SUB_NAME` | varchar(255) |  |  |
| `invoice_number` | varchar(50) |  |  |
| `gfmis` | varchar(50) |  |  |
| `gf` | varchar(50) |  |  |
| `sell_date` | date |  |  |
| `STATUS_DELETE` | enum('true','false') |  |  |
| `INS_START_DATE` | date |  |  |
| `INS_END_DATE` | date |  |  |
| `INS_YEAR` | varchar(10) |  |  |
| `INS_MONTH` | varchar(10) |  |  |
| `ASSET_PENDING_IMPORT_ID` | int(10) unsigned |  | เชื่อม asset_pending_import |
| `running_current_number` | int(11) |  | สำหรับอ้างอิงการนับรหัสครุภัณฑ์ |

---

### asset_care_list

วิธีปฏิบัติต่อเครื่องแต่ละเครื่อง

* แถว ~1,098 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`
* Index: (ASSET_TYPE)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `CARE_LIST_ID` | int(11) NOT NULL | PRI AI |  |
| `CARE_LIST_NAME` | varchar(150) |  |  |
| `ARTICLE_ID` | varchar(10) |  |  |
| `ASSET_TYPE` | enum('build','article') | MUL |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### asset_care_repair

การซ่อมบำรุง

* แถว ~107 · 🫏 asset
* Index: (ARTICLE_ID) · (ASSET_TYPE)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `REPAIR_ID` | varchar(20) |  |  |
| `ARTICLE_ID` | varchar(11) | MUL |  |
| `ASSET_TYPE` | enum('build','article') | MUL |  |
| `OTHER_NAME` | varchar(255) |  |  |
| `DATE_SAVE` | date |  |  |
| `DATE_TIME_REQUEST` | datetime |  |  |
| `ARTICLE_NUM` | varchar(30) |  |  |
| `REPAIR_NAME` | varchar(255) |  |  |
| `LOCATION_SEE_ID` | varchar(11) |  |  |
| `LOCATIONLEVEL_SEE_ID` | varchar(50) |  |  |
| `LOCATIONLEVELROOM_SEE_ID` | varchar(50) |  |  |
| `SYMPTOM` | varchar(300) |  | อาการที่พบ |
| `PRIORITY_ID` | varchar(10) |  |  |
| `TECH_REPAIR_ID` | varchar(10) |  |  |
| `TECH_REPAIR_NAME` | varchar(50) |  |  |
| `TECH_REPAIR_ID_AFTER` | varchar(10) |  | สรุปช่างหลักที่ซ่อมเสร็จ |
| `TECH_REPAIR_NAME_AFTER` | varchar(255) |  | สรุปช่างหลักที่ซ่อมเสร็จ |
| `REPAIR_HR_POSITION` | varchar(50) |  |  |
| `REPAIR_HR_DEP` | varchar(50) |  |  |
| `REPAIR_STATUS` | varchar(20) |  |  |
| `REPAIR_STATUS_SUB` | enum('REQUEST','RECEIVE','PURCHASE_REQUEST','PURCHASE','WAREHOUSE','DISBURSE','PENDING','SUCCESS') |  |  |
| `RECEIVE_DATE` | date |  |  |
| `RECEIVE_DATE_TIME` | datetime |  |  |
| `RECEIVE_HR_ID` | varchar(10) |  |  |
| `RECEIVE_HR_NAME` | varchar(50) |  |  |
| `RECEIVE_COMMENT` | text |  |  |
| `SUCCESS_DATE` | date |  |  |
| `SUCCESS_TIME` | time |  |  |
| `SUCCESS_HR_ID` | varchar(10) |  |  |
| `SUCCESS_HR_NAME` | varchar(50) |  |  |
| `SUCCESS_HR_POSITION` | varchar(50) |  |  |
| `SUCCESS_SAVE` | datetime |  |  |
| `SUCCESS_COMMENT` | text |  |  |
| `DEP_ID` | varchar(10) |  | หน่วยงานที่ตั้ง |
| `APP_TYPE_SAVE` | varchar(5) |  |  |
| `FANCINESS_SCORE` | int(10) |  |  |
| `FANCINESS_REMARK` | varchar(255) |  |  |
| `FANCINESS_PERSON_ID` | int(10) |  |  |
| `FANCINESS_DATE` | datetime |  |  |
| `YEAR_ID` | varchar(10) |  |  |
| `USER_REQUEST_ID` | int(11) |  |  |
| `USRE_REQUEST_NAME` | varchar(255) |  |  |
| 🔒 `MED_IMG` | mediumblob |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `CANCEL_COMMENT` | varchar(255) |  |  |
| `CANCEL_USER_EDIT_ID` | int(11) |  |  |
| `CANCEL_USER_DATE` | date |  |  |
| `CANCEL_COMMENT_MANAGER` | text |  |  |
| `CANCEL_MANAGER_EDIT_ID` | int(10) unsigned |  |  |
| `CANCEL_MANAGER_EDIT_DATE` | date |  |  |
| `TECH_RECEIVE_DATE` | date |  |  |
| `TECH_RECEIVE_TIME` | time |  |  |
| `TECH_RECEIVE_ID` | int(11) |  |  |
| `TECH_RECEIVE_NAME` | varchar(255) |  |  |
| `TECH_RECEIVE_COMMENT` | varchar(255) |  |  |
| `TECH_REPAIR_DATE` | date |  |  |
| `TECH_REPAIR_TIME` | time |  |  |
| `TECH_SUCCESS_DATE` | date |  |  |
| `TECH_SUCCESS_TIME` | time |  |  |
| `REPAIR_DATE` | date |  |  |
| `REPAIR_TIME` | time |  |  |
| `REPAIR_COMMENT` | varchar(255) |  |  |
| `OUTSIDE_ACTIVE` | varchar(10) |  |  |
| `OUTSIDE_COMMENT` | varchar(255) |  |  |
| `OUTSIDE_TOOL` | varchar(255) |  |  |
| `OUTSIDE_SHOP` | varchar(255) |  |  |
| `OUTSIDE_EMP` | varchar(255) |  |  |
| `SUPPLIES_REQUEST_CREATE` | enum('yes','no') |  | สร้างคำขอจัดซื้อหรือไม่ |
| `REPAIR_SUCCESS_REMARK` | varchar(255) |  |  |
| `DEAL_ACTIVE` | varchar(10) |  |  |
| `DEAL_COMMENT` | varchar(255) |  |  |
| `GETBACK_ACTIVE` | varchar(10) |  |  |
| `GETBACK_DATE` | date |  |  |
| `GETBACK_PERSON` | varchar(100) |  |  |
| `REPAIR_SYSTEM` | varchar(255) |  |  |
| 🔒 `USER_REQUEST_TEL` | varchar(10) |  |  |
| `notify_send` | tinyint(1) NOT NULL |  | สถานะแจ้งเตือนประเมินความพึงพอใจ |
| `REPAIR_SUCCESS_DATE` | date |  | วันที่ซ่อมสำเร็จ |
| `REPAIR_SUCCESS_TIME` | time |  | เวลาที่ซ่อมสำเร็จ |
| `DEAL_REF` | varchar(100) |  | อ้างอิงการยกเลิกใช้งานแบบกลุ่ม (REF-(id ของ รายการซ่อม)-วันที่และเวลา) สร้างนำไปสร้างตารางแยกได้ |
| `IS_DEAL_MAIN` | tinyint(1) |  | ระบุว่ารายการนี้เป็นรายการหลักของการยกเลิกใช้งานแบบกลุ่มหรือไม่ |

---

### asset_depreciate

* แถว ~157,932 · 🫏 asset
* Index: (DEP_ASSET_ID, DEP_YEAR, DEP_MONTH, DEP_VALUE) · (DEP_YEAR, DEP_MONTH, DEP_ASSET_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `DEP_ID` | int(11) NOT NULL | PRI AI |  |
| `DEP_ASSET_ID` | int(11) | MUL |  |
| `DEP_YEAR` | varchar(255) | MUL |  |
| `DEP_MONTH` | varchar(255) |  |  |
| `DEP_PRICE` | varchar(65) |  |  |
| `DEP_FORWARD` | varchar(65) |  |  |
| `DEP_DEPRECIATE` | varchar(65) |  |  |
| `DEP_CUMULATIVE` | varchar(65) |  |  |
| `DEP_VALUE` | varchar(65) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `STATUS_DELETE` | enum('true','false') |  |  |

---

### asset_dispose

* แถว ~355 · 🫏 asset
* Index: UNIQUE (asset_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `asset_id` | int(10) unsigned NOT NULL | UNI |  |
| `asset_num` | varchar(255) |  |  |
| `asset_name` | varchar(255) |  |  |
| `dispose_type` | enum('dispose','wait_sold','tranfer','sold') NOT NULL |  |  |
| `dispose_status` | enum('wait_disposed','disposed','delete') NOT NULL |  |  |
| `dispose_date` | date |  |  |
| `dispose_by` | int(10) unsigned |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### asset_status

สถานะ

* แถว ~8 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`, `Services/Ai/Context/BackofficeContextService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `STATUS_ID` | int(20) NOT NULL | PRI AI |  |
| `STATUS_NAME` | varchar(100) |  |  |

---

### budget_year

* แถว ~37 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`
* Index: UNIQUE (id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `LEAVE_YEAR_ID` | varchar(10) NOT NULL | PRI |  |
| `id` | int(10) unsigned NOT NULL | UNI AI |  |
| `LEAVE_YEAR_NAME` | varchar(255) |  |  |
| `DATE_BEGIN` | date |  |  |
| `DATE_END` | date |  |  |
| `ACTIVE` | enum('True','False') |  |  |
| `DAY_PER_YEAR` | int(11) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### checkin_device_setting

* แถว ~4
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`
* Index: (device_sn, status)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `name` | varchar(255) NOT NULL |  |  |
| 🔒 `ip_address` | varchar(255) |  |  |
| `model_name` | varchar(255) |  |  |
| `device_sn` | varchar(255) | MUL |  |
| `port` | varchar(255) |  |  |
| `purpose` | enum('all','in','out') NOT NULL |  |  |
| `connect_status` | enum('CONNECTED','DISCONNECTED') NOT NULL |  |  |
| `connected_at` | datetime |  | Latest device connections |
| `status` | enum('ACTIVE','INACTIVE','CANCEL') NOT NULL |  |  |
| `schedule_hour` | int(11) |  |  |
| `created_id` | int(11) NOT NULL |  |  |
| `created_at` | datetime NOT NULL |  |  |
| `updated_id` | int(11) NOT NULL |  |  |
| `updated_at` | datetime NOT NULL |  |  |
| `type` | enum('ip','api','server') |  |  |

---

### checkin_device_time_attendance

* แถว ~352,865 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`
* Index: UNIQUE (device_id, user_id, time_attendance) · (sn) · UNIQUE (device_id, user_id, time_attendance) · (user_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `device_id` | int(11) | MUL | device_id = 0 คือ รายการที่มาจาก DATABASE |
| `sn` | varchar(255) | MUL | Device Serial number |
| `user_id` | varchar(20) NOT NULL | MUL |  |
| `time_attendance` | timestamp NOT NULL |  |  |
| `verify_code` | int(10) unsigned |  | รหัสอ้างอิงว่ายืนยันการเข้างานยังไง เช่น ลายนิ้วมือ หรือใบหน้า |
| `source` | enum('ip','api','server','database') |  | ip = IP Address; api = API; server = Cloud Server (Push); database = Database(from scan_connection); |
| `created_at` | datetime NOT NULL |  |  |

---

### checkin_shift_summary

* แถว ~262,036 · ข้อมูลล่าสุด (SHIFT_DATE) 28 ธ.ค. 2569 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`
* Index: (USER_ID) · (SHIFT_DATE)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `USER_ID` | int(11) NOT NULL | MUL |  |
| `DEPARTMENT_SUB_SUB_ID` | int(11) |  |  |
| `SHIFT_ID` | int(11) |  |  |
| `SHIFT_DATE` | date NOT NULL | MUL |  |
| `SCAN_START_DATETIME` | datetime |  |  |
| `SCAN_END_DATETIME` | datetime |  |  |
| `created_at` | datetime |  |  |
| `updated_at` | datetime |  |  |

---

### gleave_over

* แถว ~1,570 · 🫏 hr_payroll
* Index: UNIQUE (PERSON_ID, OVER_YEAR_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `PERSON_ID` | varchar(255) | MUL |  |
| `DAY_LEAVE_OVER` | int(10) |  |  |
| `DATE_TIME` | datetime |  |  |
| `OVER_YEAR_ID` | varchar(5) |  |  |
| `DAY_LEAVE_BALANCE` | decimal(5,1) unsigned |  | วันลาคงเหลือจากปีงบประมาณที่แล้ว |
| `OLDS` | int(11) NOT NULL |  |  |
| `months` | varchar(2) |  |  |
| `DAY_LEAVE_OVER_BEFORE` | decimal(10,2) |  | วันลาผักผ่อนคงเหลือปีที่แล้ว |
| `HR_PERSON_TYPE_ID` | varchar(10) |  | ประเภทบุคลากร ณ ปีนั้น |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `DAY_LEAVE_COLLECT` | varchar(255) |  |  |

---

### gleave_register

* แถว ~8,731 · 🫏 hr_payroll
* Index: (LEAVE_YEAR_ID, LEAVE_DATE_BEGIN)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(10) NOT NULL | PRI AI |  |
| `LEAVE_YEAR_ID` | varchar(10) | MUL |  |
| `LEAVE_NUMBER` | varchar(15) |  |  |
| `LEAVE_BECAUSE` | text |  |  |
| `LEAVE_DATE_BEGIN` | date |  |  |
| `LEAVE_DATE_END` | date |  |  |
| `LEAVE_DATE_SUM` | decimal(10,2) |  |  |
| `DAY_TYPE_ID` | varchar(10) |  |  |
| `LEAVE_CONTACT` | mediumtext |  |  |
| `LEAVE_DATETIME_REGIS` | datetime |  |  |
| `LEAVE_TYPE_CODE` | varchar(10) |  |  |
| `LEAVE_PERSON_ID` | varchar(50) |  |  |
| `LEAVE_PERSON_CODE` | varchar(20) |  |  |
| `LEAVE_PERSON_FULLNAME` | varchar(200) |  |  |
| 🔒 `LEAVE_IPADDRESS` | varchar(100) |  |  |
| `LEAVE_POSITION_ID` | varchar(10) |  |  |
| `LEAVE_DEPARTMENT_ID` | varchar(10) |  |  |
| `LEAVE_TYPE_PERSON_ID` | varchar(10) |  |  |
| `LEAVE_STATUS_CODE` | varchar(50) |  |  |
| 🔒 `LEAVE_CONTACT_PHONE` | varchar(50) |  |  |
| `LEAVE_WORK_SEND` | varchar(100) |  |  |
| `LEAVE_WORK_SEND_ID` | varchar(10) |  |  |
| `ACCEPT_COMMENT` | text |  |  |
| `LEAVE_COMMENT_BY` | varchar(150) |  |  |
| `LEAVE_COMMENT_DATETIME` | datetime |  |  |
| `LEAVE_ACCEPT_BY` | varchar(150) |  |  |
| `LEAVE_ACCEPT_DATETIME` | datetime |  |  |
| `RELAX_SUM` | decimal(10,2) |  |  |
| `RELAX_PER_YEAR` | decimal(10,2) |  |  |
| `LEAVE_ORDINATE_TEMPLE1` | varchar(200) |  |  |
| `LEAVE_ORDINATE_TEMPLE2` | varchar(200) |  |  |
| `LEAVE_ORDINATE_ADD_TEMPLE1` | varchar(300) |  |  |
| `LEAVE_ORDINATE_ADD_TEMPLE2` | varchar(300) |  |  |
| `LEAVE_ORDINATE_SETDATE` | date |  |  |
| `LEAVE_ORDINATE_STATUS` | enum('True','False') |  |  |
| `LEAVE_CANCEL_COMMENT` | varchar(200) |  |  |
| `LEAVE_CANCEL_USER` | varchar(100) |  |  |
| `LEAVE_CANCEL_STATUS` | enum('False','True') |  |  |
| `LEAVE_CANCEL_DATETIME` | datetime |  |  |
| `SAVE_BY_PERSON_ID` | varchar(10) |  |  |
| `APP_TYPE_SAVE` | enum('WIN','WEB','MOB') |  |  |
| `DATE_BEFOR_BEGIN` | date |  |  |
| `DATE_BEFOR_END` | date |  |  |
| `LEADER_PERSON_ID` | varchar(10) |  |  |
| `LEADER_PERSON_NAME` | varchar(100) |  |  |
| `DATE_BEFOR_SUM` | decimal(10,2) |  |  |
| `LEADER_PERSON_POSITION` | varchar(150) |  |  |
| `LEADER_POSITION_IN_WORK` | varchar(150) |  |  |
| `USER_CONFIRM_CHECK` | varchar(200) |  | ชื่อผู้ตรวจสอบ |
| `LEAVE_WORD_BEGIN` | varchar(100) |  | คำขึ้นต้นลาช่วยภริยาคลอด |
| `LEAVE_MARRY_NAME` | varchar(100) |  |  |
| `LEAVE_DATE_SPAWN` | date |  | วันที่คลอด |
| `EXIT_BECAUSE` | varchar(200) |  | ลาออกเพราะ |
| `EXIT_POSITION_TYPE` | varchar(100) |  | ประเภทพกส. |
| `EXIT_NUM_A` | varchar(30) |  |  |
| `EXIT_NUM_B` | varchar(30) |  |  |
| `EXIT_IN_DATE` | date |  | ลงวันที่ออก |
| `EXIT_GROUP` | varchar(100) |  | กลุ่ม |
| `EXIT_POSITION` | varchar(100) |  | ฝ่าย |
| `EXIT_WORK` | varchar(100) |  | ตำแหน่ง |
| `EXIT_DEP` | varchar(100) |  |  |
| `EXIT_SECTION` | varchar(100) |  | ส่วนราชการ |
| `EXIT_SALARY` | decimal(10,2) |  | อัตราค่าจ้างเดือนละ |
| `EXIT_YEAR` | int(11) |  |  |
| `EXIT_MONTH` | int(11) |  |  |
| `EXIT_DATE_BEGIN` | date |  |  |
| `EXIT_DATE_FINISH` | date |  |  |
| `EXIT_PERSON_VCODE` | varchar(30) |  |  |
| `ODEIN_TEMPLE` | varchar(100) |  | ลาบวช ณ วัด |
| `ODEIN_TEMPLE_ADD` | varchar(100) |  | ที่อยู่วัดที่บวช |
| 🔒 `ODEIN_TEMPLE_PHONE` | varchar(50) |  | เบอร์โทรวัด |
| `ODEIN_DATE` | date |  | กำหนดบวชวันที่ |
| `ODEN_TEMPLE_LIVE` | varchar(100) |  | จำพรรษา ณ วัด |
| `ODEN_TEMPLE_LIVE_ADD` | varchar(200) |  | ที่อยู่วัดที่จะจำพรรษา |
| `ODEN_EVER` | enum('True','False') |  | เคยบวชมาแล้วหรือไม่ |
| `ARMY_BY` | varchar(100) |  | ได้รับหมายเรียกของ |
| `ARMY_NUM` | varchar(100) |  | เลขที่หมาย |
| `ARMY_DATE` | date |  | ลงวันที่ |
| `ARMY_VISIT` | varchar(100) |  | ให้เข้ารับการ |
| `ARMY_VISIT_ADD` | varchar(100) |  | ที่ |
| `EDU_SUBJECT` | varchar(100) |  | ศึกษาวิชา |
| `EDU_BRANCH` | varchar(100) |  | สาขาวิชา ปริญญา |
| `EDU_ACADEMY` | varchar(100) |  | สถานศึกษา |
| `EDU_CONTRY_ID` | varchar(10) |  | ประเทศ |
| `EDU_TON` | varchar(100) |  | ด้วยทุน |
| `EDU_T_COURSE` | varchar(100) |  | ด้วยหลักสูตร |
| `EDU_T_LOCATION` | varchar(100) |  | ณ |
| `EDU_T_CONTRY_ID` | varchar(10) |  |  |
| `EDU_T_TON` | varchar(100) |  |  |
| `EDU_TYPE` | varchar(50) |  | ฝึกอบรม วิจัย ดูงาน |
| `EDU_T_01` | enum('True','False') |  |  |
| `EDU_T_02` | enum('True','False') |  |  |
| `EDU_T_03` | enum('True','False') |  |  |
| `LEAVE_CANCEL_REQUEST` | enum('True','False') |  | คำขอยกเลิกวันลากรณีล่วงเวลาวันลามาแล้ว |
| `LEAVE_CANCEL_REQUEST_DATE` | datetime |  |  |
| `LEAVE_PERSON_LAVEL_NAME` | varchar(50) |  | ระดับ เช่น ชำนาญการ |
| `LEAVE_PERSON_LAVEL_ID` | varchar(10) |  | รหัสระดับ เช่น ชำนาญการ |
| `LEADER_DEP_PERSON_ID` | varchar(10) |  | รหัสหัวหน้างาน หรือ ผู้เห็นชอบ |
| `LEADER_DEP_PERSON_NAME` | varchar(50) |  | ชื่อหัวหน้างาน หรือ ผู้เห็นชอบ |
| `LEADER_DEP_PERSON_POSITION` | varchar(50) |  | ตำแหน่งหัวหน้างาน หรือผู้เห็นชอบ |
| `LOCATION_ID` | varchar(10) |  |  |
| `WORK_DO` | decimal(10,2) |  |  |
| `changed_by_holiday` | enum('true','false') NOT NULL |  |  |
| `LEAVE_SUM_ALL` | decimal(10,2) |  |  |
| `LEAVE_SUM_HOLIDAY` | decimal(10,2) |  |  |
| `LEAVE_SUM_SETSUN` | decimal(10,2) |  |  |
| `ODEN_TYPE` | char(1) |  | ประเภทลาบวช 1 บวช 2 พิธีฮัจย์ |
| `EDU_KIND` | char(1) |  | ประเภทการลาศึกษาต่อ |
| `FW_MARRY` | varchar(50) |  |  |
| `FW_MARRY_POSITION` | varchar(50) |  |  |
| `FW_MARRY_LEVEL` | varchar(50) |  |  |
| `FW_MARRY_UNDER` | varchar(50) |  | สังกัดภรรยา |
| `FW_COUNTRY_ID` | varchar(10) |  |  |
| `FW_MARRY_SALARY` | varchar(50) |  |  |
| `USER_CONFIRM_CHECK_ID` | varchar(10) |  | ID ผู้ตรวจสอบ |
| `LEAVE_ACCEPT_BY_ID` | varchar(10) |  |  |
| `TOP_LEADER_AC_ID` | varchar(10) |  | ID ผู้อนุมัติ |
| `TOP_LEADER_AC_NAME` | varchar(50) |  | ชื่อผู้อนุมัติ |
| `TOP_LEADER_AC_CMD` | text |  |  |
| `USER_CONFIRM_CHECK_DATE` | datetime |  |  |
| `TOP_LEADER_AC_DATE` | date |  |  |
| `TOP_LEADER_AC_DATE_TIME` | datetime |  |  |
| `REASON_TYPE_ID` | varchar(10) |  | เงื่อนไขเหตุผลการลา |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `EXIT_PERSON_VCODE_DATE` | date |  |  |
| `DATE_OFF` | varchar(10) |  |  |
| `CONFIRM_CHECK_DATE` | datetime |  | วันที่ทำการตรวจสอบ |
| `LEAVE_POSITION_DATE` | datetime |  | วันที่ทำการเห็นชอบ |
| `LEAVE_BALANCE_DATE` | varchar(10) |  |  |
| `LEAVE_APP_H1` | varchar(50) |  |  |
| `LEAVE_APP_H2` | varchar(50) |  |  |
| `LEAVE_APP_H3` | varchar(50) |  |  |
| `LEAVE_APP_SEND` | varchar(50) |  |  |
| `h3_approver_person_id` | mediumint(8) unsigned |  |  |
| `count_leave_day` | tinyint(1) |  |  |
| `count_leave_remaining` | tinyint(1) |  |  |
| `sync_leave_id` | bigint(20) unsigned |  |  |
| `job_status` | enum('approving','allowing') |  |  |
| `destination_id` | bigint(20) |  | เก็บ id ของจังหวัด/ประเทศ ที่ไป |

---

### gleave_status

ผู้อำนวยการเลือกอนุมัติ

* แถว ~27 · 🫏 hr_payroll

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `STATUS_CODE` | varchar(20) NOT NULL | PRI |  |
| `STATUS_NAME` | varchar(50) |  |  |
| `STATUS_RANK` | varchar(255) |  |  |

---

### gleave_type

* แถว ~14 · 🫏 hr_payroll

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `LEAVE_TYPE_ID` | int(10) NOT NULL | PRI |  |
| `LEAVE_TYPE_NAME` | varchar(100) |  |  |
| `TYPE_GROUP` | varchar(2) |  |  |
| `LEAVE_COMMENT` | varchar(100) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `COUNT__DATE_ALL` | enum('True','False') |  |  |
| `sex` | enum('A','M','F') NOT NULL |  |  |
| `active` | tinyint(1) NOT NULL |  |  |
| `activation` | tinyint(4) NOT NULL |  | สถานะการเปิดใช้งานการลา |
| `pre_leave_day` | int(10) unsigned |  |  |
| `pre_leave_key` | enum('required','alert') |  |  |
| `order` | smallint(5) unsigned |  |  |
| `options` | longtext |  | Option สำหรับตั้งค่าเพิ่มเติม เช่น จำนวนวันที่ลาได้ ฯลฯ |
| `show_document_must_accept` | enum('Y','N') NOT NULL |  |  |
| `show_document_when_created` | enum('Y','N') NOT NULL |  |  |
| `show_document_when_approved` | enum('Y','N') NOT NULL |  |  |
| `show_document_when_verified` | enum('Y','N') NOT NULL |  |  |
| `show_document_when_completed` | enum('Y','N') NOT NULL |  |  |
| `show_document_split_abroad` | enum('Y','N') NOT NULL |  |  |

---

### hrd_department

กลุ่มงาน

* แถว ~14 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`, `Http/Controllers/Backoffice/SalaryController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/StaffSearchService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_DEPARTMENT_ID` | int(11) NOT NULL | PRI AI | รหัสกลุ่มงาน |
| `HR_DEPARTMENT_NAME` | varchar(100) |  | ชื่อกุล่มงาน |
| `BOOK_NUM` | varchar(255) |  | เลขที่หนังสือกลุ่มงาน |
| `ACTIVE` | enum('True','False') |  | สถานะ |
| `BOOK_HR_ID` | varchar(10) |  | สารบรรณกลุ่มงาน |
| `LEADER_HR_ID` | varchar(10) |  | หัวหน้ากลุ่มงาน |
| 🔒 `PHONE_IN` | varchar(30) |  | เบอร์โทรภายใน |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### hrd_department_sub

หน่วยงาน/ฝ่าย

* แถว ~25 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`, `Http/Controllers/Backoffice/SalaryController.php`, `Http/Controllers/MophAlert/HrdAlertController.php`, `Services/Ai/Context/BackofficeContextService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_DEPARTMENT_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `HR_DEPARTMENT_ID` | varchar(11) |  | รหัสกลุ่มงาน |
| `HR_DEPARTMENT_SUB_NAME` | varchar(100) |  | ชื่อฝ่าย/แผนก |
| `ACTIVE` | enum('True','False') |  | สถานะ |
| `BOOK_NUM` | varchar(30) |  | เลชที่หนังสือ |
| `BOOK_HR_ID` | varchar(10) |  | ธุรการฝ่าย หน่วยงาน |
| `LEADER_HR_ID` | varchar(11) |  | หัวหน้าฝ่าย/แผนก |
| `INVEN_HR_ID` | varchar(10) |  | ผู้รับผิดชอบ |
| `INVEN_LOCATION_ID` | varchar(10) |  |  |
| `INVEN_ORDER_HR_ID` | varchar(10) |  |  |
| `INVEN_WRITE_HR_ID` | varchar(10) |  |  |
| `INVEN_BUY_HR_ID` | varchar(10) |  |  |
| `INVEN_BUY_POSITION` | varchar(100) |  |  |
| `INVEN_TYPE_ID` | varchar(10) |  |  |
| 🔒 `PHONE_IN` | varchar(30) |  | เบอร์โทรภายใน |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### hrd_department_sub_sub

ข้อมูลหน่วยงานซึ่งจะใช้เป็นหน่วยเบิกของงานพัสดุด้วย

* แถว ~55 · 🫏 hr_payroll, asset, incident
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`, `Http/Controllers/Backoffice/HrdController.php`, `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Backoffice/SalaryController.php`, `Http/Controllers/Backoffice/WarehouseController.php`, `Http/Controllers/MophAlert/HrdAlertController.php`, `Http/Controllers/Smartdata/WelfareLoanController.php`, `Models/WelfareLoanQueue.php` และอีก 5 ไฟล์

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_DEPARTMENT_SUB_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `HR_DEPARTMENT_SUB_SUB_NAME` | varchar(255) |  |  |
| `BOOK_NUM` | varchar(255) |  |  |
| `LEADER_HR_ID` | varchar(10) |  |  |
| `ACTIVE` | enum('True','False') |  |  |
| `HR_DEPARTMENT_SUB_ID` | varchar(10) |  |  |
| `DEP_CODE` | varchar(10) |  |  |
| 🔒 `PHONE_IN` | varchar(50) |  | เบอร์โทรภายใน |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| 🔒 `LINE_TOKEN` | varchar(255) |  |  |
| `data` | longtext |  |  |

---

### hrd_person

ข้อมูลบุคลากร

* แถว ~332 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Admin/StructureController.php`, `Http/Controllers/Auth/RegisterController.php`, `Http/Controllers/Backoffice/AssetController.php`, `Http/Controllers/Backoffice/HrdController.php`, `Http/Controllers/Backoffice/SalaryController.php`, `Http/Controllers/Backoffice/WarehouseController.php`, `Http/Controllers/MophAlert/HrdAlertController.php`, `Http/Controllers/Smartdata/WelfareLoanController.php` และอีก 4 ไฟล์
* Index: (book_bank_id, book_bank_ot_id) · (HR_STATUS_ID, HR_POSITION_ID) · UNIQUE (ID) · (HR_CID, HR_FNAME, HR_LNAME)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| 🔒 `FINGLE_ID` | int(11) |  |  |
| 🔒 `HR_CID` | varchar(20) | MUL |  |
| `HR_PREFIX_ID` | char(11) |  |  |
| `HR_FNAME` | varchar(50) |  |  |
| `HR_LNAME` | varchar(50) |  |  |
| `HR_EN_NAME` | varchar(100) |  |  |
| `HR_EN_LNAME` | varchar(100) |  | นามสกุลภาษาอังกฤษ |
| `PAY` | enum('Y','N') |  |  |
| `SEX` | enum('F','M') |  |  |
| `HR_BLOODGROUP_ID` | char(11) |  |  |
| `HR_MARRY_STATUS_ID` | varchar(2) |  |  |
| `HR_BIRTHDAY` | date |  |  |
| 🔒 `HR_PHONE` | varchar(30) |  |  |
| 🔒 `HR_EMAIL` | varchar(50) |  |  |
| `HR_FACEBOOK` | varchar(100) |  |  |
| `HR_LINE` | varchar(100) |  |  |
| 🔒 `HR_HOME_NUMBER` | varchar(50) |  |  |
| `HR_VILLAGE_NO` | varchar(100) |  |  |
| 🔒 `HR_ROAD_NAME` | varchar(45) |  |  |
| 🔒 `HR_SOI_NAME` | varchar(45) |  |  |
| `PROVINCE_ID` | varchar(11) |  |  |
| `AMPHUR_ID` | varchar(200) |  |  |
| `TUMBON_ID` | varchar(200) |  |  |
| `HR_VILLAGE_NAME` | varchar(100) |  |  |
| 🔒 `HR_ZIPCODE` | varchar(5) |  |  |
| `HR_RELIGION_ID` | char(11) |  |  |
| `HR_NATIONALITY_ID` | varchar(3) |  |  |
| `HR_CITIZENSHIP_ID` | varchar(3) |  |  |
| `HR_DEPARTMENT_ID` | varchar(3) |  |  |
| `HR_DEPARTMENT_SUB_ID` | varchar(3) |  |  |
| `HR_POSITION_ID` | char(3) |  |  |
| 🔒 `HR_FARTHER_NAME` | varchar(100) |  |  |
| 🔒 `HR_FARTHER_CID` | varchar(20) |  |  |
| 🔒 `HR_MATHER_NAME` | varchar(100) |  |  |
| 🔒 `HR_MATHER_CID` | varchar(20) |  |  |
| `HR_STATUS_ID` | varchar(10) | MUL |  |
| `HR_STATUS_NOTE` | varchar(255) |  |  |
| `HR_LEVEL_ID` | varchar(10) |  |  |
| 🔒 `HR_IMAGE` | mediumblob |  |  |
| 🔒 `HR_USERNAME` | varchar(100) |  |  |
| 🔒 `HR_PASSWORD` | varchar(100) |  |  |
| `DATE_TIME_UPDATE` | datetime |  |  |
| `DATE_TIME_CREATE` | datetime |  |  |
| `HR_STARTWORK_DATE` | date |  |  |
| `rest_leave_available` | enum('Y','N') NOT NULL |  |  |
| `HR_DATEOFWORK` | date |  |  |
| `HR_WORK_REGISTER_DATE` | date |  |  |
| `HR_WORK_END_DATE` | date |  |  |
| 🔒 `HR_PIC` | varchar(100) |  |  |
| `HR_POSITION_NUM` | varchar(255) |  |  |
| 🔒 `HR_SALARY` | decimal(10,2) |  |  |
| 🔒 `MONEY_POSITION` | decimal(10,2) |  |  |
| `IP_INSERT` | varchar(100) |  |  |
| `IP_UPDATE` | varchar(100) |  |  |
| `PCODE` | varchar(10) |  |  |
| `PERSON_TYPE` | enum('hos','hos_mini','') |  |  |
| `PCODE_MAIN` | varchar(10) |  |  |
| `USER_TYPE` | enum('SUPER','ADMIN','USER') |  |  |
| `HR_HIGH` | double(10,0) |  |  |
| `HR_WEIGHT` | double(10,0) |  |  |
| `PERMIS_ID` | varchar(10) |  |  |
| `VCODE` | varchar(30) |  |  |
| `VCODE_DATE` | date |  |  |
| `VGROUP_ID` | varchar(10) |  |  |
| `NICKNAME` | varchar(10) |  |  |
| `HR_PERSON_TYPE_ID` | varchar(5) |  |  |
| `POSITION_IN_WORK` | varchar(150) |  |  |
| 🔒 `book_bank_id` | tinyint(4) | MUL | ธนาคารสำหรับเงินเดือน |
| 🔒 `BOOK_BANK_NUMBER` | varchar(100) |  |  |
| 🔒 `BOOK_BANK_NAME` | varchar(100) |  |  |
| 🔒 `BOOK_BANK` | varchar(100) |  |  |
| 🔒 `BOOK_BANK_BRANCH` | varchar(100) |  |  |
| `HR_DATE_PUT` | date |  |  |
| 🔒 `HR_HOME_NUMBER_1` | varchar(20) |  |  |
| 🔒 `HR_HOME_NUMBER_2` | varchar(20) |  |  |
| 🔒 `HR_ROAD_NAME_1` | varchar(50) |  |  |
| 🔒 `HR_ROAD_NAME_2` | varchar(50) |  |  |
| `HR_VILLAGE_NO_1` | varchar(50) |  |  |
| `HR_VILLAGE_NO_2` | varchar(50) |  |  |
| `HR_VILLAGE_NAME_1` | varchar(50) |  |  |
| `HR_VILLAGE_NAME_2` | varchar(50) |  |  |
| `PROVINCE_ID_1` | varchar(10) |  |  |
| `PROVINCE_ID_2` | varchar(10) |  |  |
| `AMPHUR_ID_1` | varchar(10) |  |  |
| `AMPHUR_ID_2` | varchar(10) |  |  |
| `TUMBON_ID_1` | varchar(10) |  |  |
| `TUMBON_ID_2` | varchar(10) |  |  |
| 🔒 `HR_ZIPCODE_1` | varchar(5) |  |  |
| 🔒 `HR_ZIPCODE_2` | varchar(5) |  |  |
| 🔒 `HR_HOME_PHONE_1` | varchar(30) |  |  |
| 🔒 `HR_HOME_PHONE_2` | varchar(30) |  |  |
| `SAME_ADDR_1` | enum('True','False') |  |  |
| `SAME_ADDR_2` | enum('True','False') |  |  |
| 🔒 `HR_BANK_ID` | varchar(10) |  |  |
| 🔒 `HR_FINGLE1` | blob |  |  |
| 🔒 `HR_FINGLE2` | blob |  |  |
| 🔒 `HR_FINGLE3` | blob |  |  |
| `LICEN` | blob |  |  |
| 🔒 `book_bank_ot_id` | tinyint(4) |  | ธนาคารสำหรับเงินค่าตอบแทน |
| 🔒 `BOOK_BANK_OT_NUMBER` | varchar(20) |  |  |
| 🔒 `BOOK_BANK_OT_NAME` | varchar(50) |  |  |
| 🔒 `HR_BANK_OT_ID` | varchar(10) |  |  |
| 🔒 `BOOK_BANK_OT` | varchar(100) |  |  |
| 🔒 `BOOK_BANK_OT_BRANCH` | varchar(100) |  |  |
| 🔒 `MARRY_CID` | varchar(13) |  |  |
| 🔒 `MARRY_NAME` | varchar(50) |  |  |
| `HR_DEPARTMENT_SUB_SUB_ID` | varchar(10) |  |  |
| `HOS_USE_CODE` | varchar(20) |  |  |
| `HR_KIND_ID` | varchar(10) |  |  |
| `HR_KIND_TYPE_ID` | varchar(10) |  |  |
| `LINE_NAME` | varchar(50) |  |  |
| 🔒 `LINE_TOKEN` | varchar(150) |  |  |
| 🔒 `LINE_TOKEN1` | varchar(150) |  |  |
| 🔒 `LINE_TOKEN2` | varchar(150) |  |  |
| `updated_at` | datetime |  |  |
| 🔒 `HR_IMAGE_NAME` | varchar(255) |  |  |
| `created_at` | datetime |  |  |
| `HR_AGENCY_ID` | varchar(100) |  |  |
| `LEAVEDAY_ACTIVE` | enum('True','False') |  |  |
| `USERNAME` | varchar(255) |  |  |
| 🔒 `HR_SOI_NAME_1` | varchar(45) |  |  |
| 🔒 `HR_SOI_NAME_2` | varchar(45) |  |  |
| `HR_TYPE_CREATE_USER` | enum('newly','transfer') |  | ข้อมูลประเภทการเพิ่มผู้ใช้งานใหม่ในแต่ละครั้ง |

---

### hrd_person_type

ประเภทบุคลากร ลูกจ้าง ข้าราชการ

* แถว ~7 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`, `Http/Controllers/Backoffice/SalaryController.php`, `Services/StaffProfileSyncService.php`
* Index: (HR_PERSON_TYPE_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_PERSON_TYPE_ID` | int(5) NOT NULL | PRI AI |  |
| `HR_PERSON_TYPE_NAME` | varchar(100) |  |  |
| `HR_LEAVE04_CON` | text |  | เงื่อนไขการลาพักผ่อน |
| `HR_LEAVE04_CMD` | varchar(255) |  | หมายเหตุ |
| `HR_LEAVE04_DAY` | int(10) |  | จำนวนลาพักผ่อนต่อปี |
| `max_leave_day` | mediumint(8) unsigned NOT NULL |  | วันลาพักผ่อนสะสมสูงสุดต่อปี |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### hrd_position

เก็บข้อมูลตำแหน่งบุคลากร

* แถว ~112 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`, `Services/StaffProfileSyncService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_POSITION_ID` | int(3) NOT NULL | PRI |  |
| `HR_POSITION_NAME` | varchar(100) |  |  |
| `POSITION_SP_ID` | varchar(100) |  |  |
| `HR_POSITION_CHECK_HOLIDAY` | enum('True','False') |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### hrd_prefix

เก็บข้อมูลคำนำหน้าชื่อ

* แถว ~9 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Admin/StructureController.php`, `Http/Controllers/Backoffice/HrdController.php`, `Http/Controllers/Backoffice/SalaryController.php`, `Http/Controllers/Backoffice/WarehouseController.php`, `Http/Controllers/MophAlert/HrdAlertController.php`, `Http/Controllers/Smartdata/WelfareLoanController.php`, `Services/StaffSearchService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_PREFIX_ID` | char(11) NOT NULL | PRI |  |
| `HR_PREFIX_NAME` | varchar(100) |  |  |
| `HR_EN_PREFIX_NAME` | varchar(100) |  | คำนำหน้าภาษาอังกฤษ |

---

### hrd_status

สถานะการทำงาน

* แถว ~8 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`, `Services/StaffProfileSyncService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `HR_STATUS_ID` | int(10) NOT NULL | PRI AI |  |
| `HR_STATUS_NAME` | varchar(150) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### hrd_tr_train_spacial

ประวัติการอบรม ความสามารถพิเศษ

* แถว ~46 · 🫏 hr_payroll

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `PERSON_ID` | varchar(20) |  |  |
| `DATE_BEGIN` | date |  |  |
| `DATE_END` | date |  |  |
| `TRAIN_NAME` | varchar(255) |  |  |
| `SCHOOL_NAME` | varchar(255) |  |  |
| `USER_EDIT_ID` | varchar(20) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### informcom_repair

* แถว ~67 · 🫏 asset
* Index: (ARTICLE_ID) · (ASSET_TYPE)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `REPAIR_ID` | varchar(100) |  |  |
| `YEAR_ID` | varchar(10) |  |  |
| `ARTICLE_ID` | varchar(20) | MUL |  |
| `ASSET_TYPE` | enum('build','article') | MUL |  |
| `ARTICLE_NUM` | varchar(50) |  |  |
| `OTHER_NAME` | varchar(255) |  |  |
| 🔒 `COM_IMG` | mediumblob |  |  |
| `USER_REQUEST_ID` | int(11) |  |  |
| `USRE_REQUEST_NAME` | varchar(255) |  |  |
| `REPAIR_NAME` | varchar(255) |  |  |
| `SYMPTOM` | varchar(255) |  |  |
| `PRIORITY_ID` | varchar(20) |  |  |
| `REPAIR_BY_ID` | varchar(20) |  |  |
| `DATE_TIME_REQUEST` | datetime |  |  |
| `DATE_SAVE` | date |  |  |
| `DATE_WANT_USES` | date |  |  |
| `TIME_WANT_USES` | time |  |  |
| `DATE_TIME_UPDATE` | timestamp |  |  |
| `LOCATION_SEE_ID` | varchar(11) |  |  |
| `LOCATIONLEVEL_SEE_ID` | varchar(11) |  |  |
| `LOCATIONLEVELROOM_SEE_ID` | varchar(11) |  |  |
| `TECH_REPAIR_ID` | varchar(10) |  |  |
| `TECH_REPAIR_NAME` | varchar(255) |  |  |
| `TECH_REPAIR_ID_AFTER` | varchar(10) |  | สรุปช่างหลักที่ซ่อมเสร็จ |
| `TECH_REPAIR_NAME_AFTER` | varchar(255) |  | สรุปช่างหลักที่ซ่อมเสร็จ |
| `REPAIR_STATUS` | varchar(255) |  |  |
| `REPAIR_STATUS_SUB` | enum('REQUEST','RECEIVE','PURCHASE_REQUEST','PURCHASE','WAREHOUSE','DISBURSE','PENDING','SUCCESS') |  |  |
| `stable_status_id` | int(11) NOT NULL |  | สถานะการใช้งาน |
| `COM_ID` | varchar(20) |  |  |
| 🔒 `REPAIR_IMG` | mediumblob |  |  |
| `RECEIVE_DATE_TIME` | datetime |  |  |
| `RECEIVE_BY_ID` | varchar(20) |  |  |
| `RECEIVE_BY_NAME` | varchar(255) |  |  |
| `RECEIVE_WILL_DATE` | date |  |  |
| `RECEIVE_WILL_TIME` | time |  |  |
| `RECEIVE_COMMENT` | varchar(255) |  |  |
| `RECEIVE_ADVICE` | text |  |  |
| `REPAIR_WAIT_DETAIL` | text |  |  |
| `REPAIR_WAIT_DATETIME` | datetime |  |  |
| `REPAIR_ALERT` | enum('True','False') |  |  |
| `REPAIR_ALERT_DATE_ACCEPT` | datetime |  |  |
| `REPAIR_ALERT_HR_ID` | varchar(20) |  |  |
| `REPAIR_TYPE_ID` | varchar(10) |  |  |
| `REPAIR_DEP_ID` | varchar(10) |  |  |
| `DEPAIR_DEP_SUB_ID` | varchar(10) |  |  |
| `SERVICE_LIST_ID` | varchar(10) |  |  |
| `SERVICE_REPAIR` | enum('True','False') |  |  |
| `BOOK_SUB_SUB_NUM` | varchar(100) |  |  |
| `DEPAIR_DEP_SUB_SUB_ID` | varchar(10) |  |  |
| `FANCINESS_SCORE` | int(10) |  |  |
| `FANCINESS_REMARK` | varchar(255) |  |  |
| `FANCINESS_PERSON_ID` | int(10) |  |  |
| `FANCINESS_DATE` | datetime |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |
| `CANCEL_COMMENT` | varchar(255) |  |  |
| `CANCEL_USER_EDIT_ID` | int(11) |  |  |
| `CANCEL_USER_DATE` | date |  |  |
| `CANCEL_COMMENT_MANAGER` | text |  |  |
| `CANCEL_MANAGER_EDIT_ID` | int(10) unsigned |  |  |
| `CANCEL_MANAGER_EDIT_DATE` | date |  |  |
| `TECH_RECEIVE_DATE` | date |  |  |
| `TECH_RECEIVE_TIME` | time |  |  |
| `TECH_RECEIVE_ID` | int(11) |  |  |
| `TECH_RECEIVE_NAME` | varchar(255) |  |  |
| `TECH_RECEIVE_COMMENT` | varchar(255) |  |  |
| `TECH_REPAIR_DATE` | date |  |  |
| `TECH_REPAIR_TIME` | time |  |  |
| `TECH_SUCCESS_DATE` | date |  |  |
| `TECH_SUCCESS_TIME` | time |  |  |
| `REPAIR_DATE` | date |  |  |
| `REPAIR_TIME` | time |  |  |
| `REPAIR_COMMENT` | varchar(255) |  |  |
| `OUTSIDE_ACTIVE` | varchar(10) |  |  |
| `OUTSIDE_COMMENT` | varchar(255) |  |  |
| `OUTSIDE_TOOL` | varchar(255) |  |  |
| `OUTSIDE_SHOP` | varchar(255) |  |  |
| `OUTSIDE_EMP` | varchar(255) |  |  |
| `SUPPLIES_REQUEST_CREATE` | enum('yes','no') |  | สร้างคำขอจัดซื้อหรือไม่ |
| `REPAIR_SUCCESS_REMARK` | varchar(255) |  |  |
| `DEAL_ACTIVE` | varchar(255) |  |  |
| `DEAL_COMMENT` | varchar(255) |  |  |
| `GETBACK_ACTIVE` | varchar(10) |  |  |
| `GETBACK_DATE` | date |  |  |
| `GETBACK_PERSON` | varchar(255) |  |  |
| `REPAIR_SYSTEM` | varchar(255) |  |  |
| 🔒 `USER_REQUEST_TEL` | varchar(10) |  |  |
| `notify_send` | tinyint(1) NOT NULL |  | สถานะแจ้งเตือนประเมินความพึงพอใจ |
| `REPAIR_SUCCESS_DATE` | date |  | วันที่ซ่อมสำเร็จ |
| `REPAIR_SUCCESS_TIME` | time |  | เวลาที่ซ่อมสำเร็จ |
| `DEAL_REF` | varchar(100) |  | อ้างอิงการยกเลิกใช้งานแบบกลุ่ม (REF-(id ของ รายการซ่อม)-วันที่และเวลา) สร้างนำไปสร้างตารางแยกได้ |
| `IS_DEAL_MAIN` | tinyint(1) |  | ระบุว่ารายการนี้เป็นรายการหลักของการยกเลิกใช้งานแบบกลุ่มหรือไม่ |

---

### informcom_service

* แถว ~71 · 🫏 asset

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `REPAIR_INDEX_ID` | int(11) |  |  |
| `REPAIR_ID` | varchar(50) |  |  |
| `REPAIR_TYPE_ID` | varchar(50) |  |  |
| `REPAIR_SERVICE_NAME` | varchar(150) |  |  |
| `REPAIR_TOTAL` | int(10) |  |  |
| `REPAIR_PRICE_PER_UNIT` | decimal(20,2) |  |  |
| `REPAIR_SUM_PRICE` | decimal(20,2) |  |  |
| `REPAIR_STATUS` | enum('True','False') |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### informrepair_index

ยี่ห้อยานพาหนะ

* แถว ~2,152 · 🫏 asset
* Index: (ARTICLE_ID) · (ASSET_TYPE)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `REPAIR_ID` | varchar(20) |  |  |
| `YEAR_ID` | int(11) |  | ปีงบประมาณ |
| `REPAIR_NAME` | varchar(255) |  |  |
| `ARTICLE_ID` | varchar(20) | MUL |  |
| `ASSET_TYPE` | enum('build','article') | MUL |  |
| `OTHER_ID` | varchar(20) |  |  |
| `OTHER_NAME` | varchar(255) |  |  |
| `USER_REQUEST_ID` | varchar(10) |  |  |
| `USRE_REQUEST_NAME` | varchar(100) |  |  |
| `DATE_TIME_REQUEST` | datetime |  |  |
| `SYMPTOM` | mediumtext |  | อาการ |
| `REPAIR_DATE` | date |  |  |
| `REPAIR_TIME` | time |  |  |
| `LOCATION_SEE_ID` | int(10) |  |  |
| `LOCATIONLEVEL_SEE_ID` | int(10) |  |  |
| `LOCATIONLEVELROOM_SEE_ID` | int(10) |  |  |
| `DEPARTMENT_SUB_ID` | varchar(10) |  |  |
| `DEPARTMENT_ID` | varchar(10) |  |  |
| `DATE_SAVE` | date |  |  |
| `REPAIR_STATUS` | varchar(100) |  |  |
| `REPAIR_STATUS_SUB` | enum('REQUEST','RECEIVE','PURCHASE_REQUEST','PURCHASE','WAREHOUSE','DISBURSE','PENDING','SUCCESS') |  |  |
| `STATUS` | enum('REQUEST','BETWEEN','CANCEL','SUCCESS') |  |  |
| `stable_status_id` | int(11) NOT NULL |  | สถานะการใช้งาน |
| `PRIORITY_ID` | int(10) |  |  |
| `TECH_RECEIVE_ID` | varchar(10) |  |  |
| `TECH_RECEIVE_NAME` | varchar(100) |  |  |
| `TECH_RECEIVE_DATE` | date |  |  |
| `TECH_RECEIVE_TIME` | time |  |  |
| `TECH_RECEIVE_COMMENT` | varchar(255) |  |  |
| `TECH_REPAIR_DATE` | date |  |  |
| `TECH_REPAIR_TIME` | time |  |  |
| `TECH_REPAIR_ID` | varchar(10) |  |  |
| `TECH_REPAIR_NAME` | varchar(100) |  |  |
| `TECH_REPAIR_ID_AFTER` | varchar(10) |  | สรุปช่างหลักที่ซ่อมเสร็จ |
| `TECH_REPAIR_NAME_AFTER` | varchar(255) |  | สรุปช่างหลักที่ซ่อมเสร็จ |
| `TECH_SUCCESS_DATE` | date |  |  |
| `TECH_SUCCESS_TIME` | time |  |  |
| 🔒 `REPAIR_IMG` | mediumblob |  |  |
| 🔒 `REPAIR_SUCCESS_IMG` | blob |  |  |
| `REPAIR_SUCCESS_REMARK` | varchar(255) |  |  |
| `IS_ARTICLE` | enum('True','False') |  |  |
| `REPAIR_SCORE` | varchar(10) |  |  |
| `REPAIR_ASSESSMENT` | varchar(255) |  |  |
| `REPAIR_COMMENT` | varchar(500) |  |  |
| `DEPAIR_DEP_SUB_SUB_ID` | varchar(10) |  | หน่วยงานผู้แจ้ง |
| `BOOK_SUB_SUB_NUM` | varchar(50) |  |  |
| 🔒 `IMAGES` | mediumblob |  |  |
| `APP_TYPE_SAVE` | varchar(5) |  |  |
| `TECH_WANT_ID` | int(11) |  |  |
| `TECH_WANT_NAME` | varchar(50) |  |  |
| `FANCINESS_SCORE` | int(10) |  |  |
| `FANCINESS_REMARK` | varchar(255) |  |  |
| `FANCINESS_PERSON_ID` | int(20) |  |  |
| `FANCINESS_DATE` | datetime |  |  |
| `CANCEL_COMMENT` | varchar(255) |  |  |
| `CANCEL_USER_EDIT_ID` | int(11) |  |  |
| `CANCEL_USER_DATE` | date |  |  |
| `CANCEL_COMMENT_MANAGER` | text |  |  |
| `CANCEL_MANAGER_EDIT_ID` | int(11) |  |  |
| `CANCEL_MANAGER_EDIT_DATE` | date |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `OUTSIDE_ACTIVE` | varchar(10) |  |  |
| `OUTSIDE_COMMENT` | varchar(255) |  |  |
| `OUTSIDE_TOOL` | varchar(255) |  |  |
| `OUTSIDE_SHOP` | varchar(255) |  |  |
| `OUTSIDE_EMP` | varchar(255) |  |  |
| `SUPPLIES_REQUEST_CREATE` | enum('yes','no') |  | สร้างคำขอจัดซื้อหรือไม่ |
| `DEAL_ACTIVE` | varchar(10) |  |  |
| `DEAL_COMMENT` | varchar(255) |  |  |
| `GETBACK_ACTIVE` | varchar(10) |  |  |
| `GETBACK_DATE` | date |  |  |
| `GETBACK_PERSON` | varchar(255) |  |  |
| `REPAIR_SYSTEM` | varchar(255) |  |  |
| 🔒 `USER_REQUEST_TEL` | varchar(10) |  |  |
| `notify_send` | tinyint(1) NOT NULL |  | สถานะแจ้งเตือนประเมินความพึงพอใจ |
| `REPAIR_SUCCESS_DATE` | date |  | วันที่ซ่อมสำเร็จ |
| `REPAIR_SUCCESS_TIME` | time |  | เวลาที่ซ่อมสำเร็จ |
| `DEAL_REF` | varchar(100) |  | อ้างอิงการยกเลิกใช้งานแบบกลุ่ม (REF-(id ของ รายการซ่อม)-วันที่และเวลา) สร้างนำไปสร้างตารางแยกได้ |
| `IS_DEAL_MAIN` | tinyint(1) |  | ระบุว่ารายการนี้เป็นรายการหลักของการยกเลิกใช้งานแบบกลุ่มหรือไม่ |

---

### informrepair_service

* แถว ~1,418 · 🫏 asset

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `REPAIR_INDEX_ID` | int(11) |  |  |
| `REPAIR_ID` | varchar(50) |  |  |
| `REPAIR_TYPE_ID` | varchar(50) |  |  |
| `REPAIR_SERVICE_NAME` | varchar(150) |  |  |
| `REPAIR_TOTAL` | int(10) |  |  |
| `REPAIR_PRICE_PER_UNIT` | decimal(20,2) |  |  |
| `REPAIR_SUM_PRICE` | decimal(20,2) |  |  |
| `REPAIR_STATUS` | enum('True','False') |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### informrepair_status

* แถว ~8 · 🫏 asset

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `STATUS_ID` | int(10) NOT NULL | PRI AI |  |
| `STATUS_NAME` | varchar(100) |  |  |
| `STATUS_NAME_TH` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### map_user_hr_scan

* แถว ~331
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`
* Index: UNIQUE (PERSON_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `PERSON_ID` | int(11) NOT NULL | UNI |  |
| `HR_SCAN_ID` | varchar(20) NOT NULL |  |  |
| `name` | varchar(50) |  |  |
| `pri` | int(11) |  |  |
| 🔒 `passwd` | varchar(255) |  |  |
| `card` | varchar(255) |  |  |
| `grp` | int(11) |  |  |
| `tz` | varchar(255) |  |  |
| `verify` | int(11) |  |  |
| `vicecard` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `CREATED_ID` | int(11) NOT NULL |  |  |

---

### medicine_distributor

* แถว ~268 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `name` | varchar(255) NOT NULL |  | ชื่อผู้จัดจำหน่าย |
| `short_name` | varchar(255) |  | ชื่อย่อผู้จัดจำหน่าย |
| 🔒 `email` | varchar(255) |  | อีเมล์ |
| 🔒 `phone` | varchar(255) |  | เบอร์โทรศัพท์ |
| 🔒 `address` | text |  | ที่อยู่ |
| 🔒 `postcode` | varchar(255) |  | รหัสไปรษณีย์ |
| `vat_number` | varchar(255) |  | เลขประจำตัวผู้เสียภาษี |
| `contact_name` | varchar(255) |  | ชื่อผู้ติดต่อ |
| `fax` | varchar(255) |  | เบอร์แฟกซ์ |
| 🔒 `bank_account_name` | varchar(255) |  | ชื่อบัญชีธนาคาร |
| 🔒 `bank_account_number` | varchar(255) |  | เลขที่บัญชีธนาคาร |
| 🔒 `bank_name` | text |  | ชื่อธนาคาร |
| 🔒 `bank_account_type` | varchar(255) |  | ประเภทบัญชีธนาคาร |
| `active` | enum('Y','N') NOT NULL |  | สถานะการใช้งาน |
| `ref_id` | int(10) unsigned |  | id บริษัทผู้จัดจำหน่ายในงานพัสดุ |
| `priority_id` | bigint(20) unsigned |  |  |
| `tax_type` | int(11) |  | ประเภทภาษี |

---

### medicine_drug

* แถว ~1,352 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `drug_code` | varchar(20) NOT NULL |  | รหัสยาและเวชภัณฑ์ |
| `tmt24` | varchar(24) |  | รหัสมาตรฐานยา 24 หลัก |
| `sup_code` | varchar(20) |  | รหัสวัสดุเดิม |
| `tpu_number` | varchar(20) |  | เลข TPU |
| `gpu_number` | varchar(20) |  | เลข GPU |
| `icode` | varchar(40) |  | เลข ICODE |
| `did` | varchar(40) |  | เลข DID |
| `med_warehouse_id` | int(10) unsigned NOT NULL |  | รหัสคลังหลัก |
| `med_suptype_id` | int(10) unsigned NOT NULL |  | รหัสกลุ่มวัสดุคลังหลัก |
| `med_suptype_kind_id` | int(10) unsigned NOT NULL |  | รหัสประเภทวัสดุ |
| `trade_name` | varchar(255) |  | ชื่อทางการค้า |
| `generic_name` | varchar(255) |  | ชื่อสามัญ |
| `thai_name` | varchar(255) |  | ชื่อภาษาไทย |
| `strength_num` | double |  | ความแรง |
| `strength_unit` | varchar(25) |  | หน่วยความแรง |
| `strength_deno_num` | double |  | ตัวหารความแรง |
| `strength_deno_unit` | varchar(25) |  | หน่วยตัวหาร |
| `ingredient` | longtext |  | ส่วนผสม |
| `content_value` | double |  | ปริมาตร |
| `content_unit` | varchar(25) |  | หน่วยปริมาตร |
| `necessity_id` | varchar(2) |  | ระดับความจำเป็น |
| `extension_image` | varchar(10) |  | นามสกุลไฟล์ภาพ |
| `med_typeitem_id` | int(10) unsigned NOT NULL |  | รหัสรูปแบบยา |
| `med_group_id` | int(10) unsigned NOT NULL |  | รหัสกลุ่มยา |
| `med_cate_id` | int(10) unsigned NOT NULL |  | รหัสหมวดยา |
| `med_sub_cate_id` | int(11) |  | บัญชีย่อย ED & NED |
| `dmsic_category_id` | int(10) unsigned |  |  |
| `med_distri_id` | int(10) unsigned NOT NULL |  | รหัสตัวแทนจำหน่าย |
| `med_manufac_id` | int(10) unsigned |  | รหัสผลิต |
| `price` | double |  | ราคา |
| `derivation_price_id` | varchar(2) NOT NULL |  | ราคาสืบ |
| `central_price` | double |  | ราคากลาง |
| `reference_price` | double |  | ราคาอ้างอิง |
| `min_num` | int(11) |  | จำนวนต่ำสุด |
| `max_num` | int(11) |  | จำนวนสูงสุด |
| `description` | longtext |  | คุณลักษณะเฉพาะ |
| `counsel` | longtext |  | คำแนะนำ |
| `method` | longtext |  | เงื่อนไข |
| `warning` | longtext |  | คำเตือนและข้อควรระวัง |
| `comment` | longtext |  | หมายเหตุ |
| `hrd_create_by` | text NOT NULL |  | ผู้สร้าง |
| `hrd_update_by` | text NOT NULL |  | ผู้ปรับปรุง |
| `update_stats` | enum('Y','N') NOT NULL |  | อัปเดตสถิติยา Y=ใช่,N=ไม่ใช่ |
| `active` | enum('Y','N') NOT NULL |  | สถานะการใช้งาน |
| `dmsic_status` | enum('A','I','S') NOT NULL |  | A:อยู่ในบัญชี, I=ไม่อยู่ในบัญชี, S=ยาเฉพาะราย/อื่นๆ |
| `shelf_life_notification` | enum('Y','N') NOT NULL |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_inventory

* แถว ~70
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `name` | varchar(255) NOT NULL |  |  |
| `type` | enum('H','S','O') NOT NULL |  | H=รพ, S=รพสต, O=อื่นๆ |
| `dmsic_distribution_id` | int(11) |  |  |
| `active` | enum('Y','N') NOT NULL |  | Y=ใช้งาน, N=ไม่ใช้งาน |
| `show_all` | enum('Y','N') NOT NULL |  |  |
| `ref_id` | int(10) unsigned |  | id ของตารางที่เกี่ยวข้อง |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_purchase_order

* แถว ~597 · 🫏 warehouse
* Index: (distributor_id) · (docs_code) · (supply_type_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `docs_code` | varchar(255) | MUL | เลขทะเบียนคุม |
| `docs_id` | int(10) unsigned |  | id ทะเบียนคุม |
| `distributor_id` | int(10) unsigned | MUL | id บริษัทผู้จัดจำหน่าย |
| `supply_type_id` | int(10) unsigned | MUL | id ประเภทวัสดุ |
| `po_code` | varchar(255) |  | เลขที่ใบสั่งซื้อ |
| `order_date` | date |  | ลงวันที่ของใบสั่งซื้อ |
| `sign_date` | date |  | วันที่ลงนาม |
| `receive_po_date` | date |  |  |
| `receive_po_person` | varchar(255) |  |  |
| `receive_po_position` | varchar(255) |  |  |
| `order_by` | int(10) unsigned |  | id ผู้จัดซื้อ |
| `delivery_date` | date |  |  |
| `estimate_delivery_date` | int(10) unsigned |  | กำหนดส่งมอบภายใน ... วัน |
| `status` | enum('draft','ordered','received','verified','cancel') NOT NULL |  | ใช้ตาราง medicine_purchase_status |
| `received_all` | enum('true','false') NOT NULL |  | ตรวจรับครบ |
| `vat` | enum('no','in','ex') NOT NULL |  | ภาษีมูลค่าเพิ่ม no = ไม่มี , in(including) = vat รวมในราคาสินค้า , ex(excluding) = vat ไม่รวมในราคาสินค้า |
| `vat_rate` | double(8,2) NOT NULL |  | อัตราภาษีมูลค่าเพิ่ม |
| `discount` | double unsigned |  |  |
| `warranty_year` | decimal(3,0) unsigned |  | ระยะเวลาการรับประกันหน่วยปี |
| `warranty_month` | enum('0','1','2','3','4','5','6','7','8','9','10','11') |  | ระยะเวลาประกันหน่วยเดือน |
| `value` | double unsigned |  |  |
| `in_plan` | enum('Y','N') NOT NULL |  | ในแผน |
| `created_by` | int(10) unsigned |  | id ผู้สร้างรายการ |
| `plan_id` | int(11) |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_purchase_order_list

* แถว ~1,795 · 🫏 warehouse

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `purchase_order_id` | int(10) unsigned NOT NULL |  | id การจัดซื้อ |
| `medicine_id` | int(10) unsigned NOT NULL |  | id ยา |
| `free` | enum('Y','N') NOT NULL |  | เป็นของแถมหรือไม่ |
| `unit_id` | int(10) unsigned NOT NULL |  | id หน่วยนับ |
| `price` | double unsigned NOT NULL |  | ราคา |
| `derivation_price_id` | int(10) unsigned |  |  |
| `amount` | int(10) unsigned NOT NULL |  | จำนวน |
| `total` | double unsigned NOT NULL |  | ราคารวม |
| `req_list_id` | int(10) unsigned |  | id รายการย่อยการขอซื้อ |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_unit

* แถว ~1,705 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `drug_id` | int(10) unsigned NOT NULL |  | รหัสยาและเวชภัณฑ์ |
| `unit_name_id` | int(10) unsigned NOT NULL |  | ตาราง medicine_unit_name |
| `description` | varchar(20) NOT NULL |  | ชื่อหน่วยเพิ่มเติม |
| `new_unitname` | varchar(255) NOT NULL |  | แสดงชื่อหน่วย |
| `use_calculate` | int(11) NOT NULL |  | ตัวคูณหน่วย |
| `selling_price` | double unsigned |  |  |
| `ranking` | varchar(2) NOT NULL |  | จัดอันดับ |
| `active` | enum('Y','N') NOT NULL |  | สถานะการใช้งาน |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_unit_name

* แถว ~91 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `name` | varchar(255) NOT NULL |  |  |
| `standard_name` | varchar(255) |  |  |
| `active` | enum('Y','N') NOT NULL |  |  |
| `deleted` | enum('Y','N') NOT NULL |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_warehouse

* แถว ~5 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `name` | varchar(255) NOT NULL |  | ชื่อคลัง |
| `active` | enum('Y','N') NOT NULL |  | สถานะการใช้งาน |
| `pay_sub_warehouse` | enum('Y','N') NOT NULL |  |  |

---

### medicine_warehouse_export

* แถว ~11,165 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `items_id` | int(10) unsigned NOT NULL |  | medicine_warehouse_items.id |
| `req_id` | int(10) unsigned NOT NULL |  | มี treasury_id จ่ายเข้าคลังย่อย, มี swh_id จ่ายเข้าคลังรอง |
| `sub_warehouse_id` | int(10) unsigned |  | คลังรอง |
| `treasury_id` | int(10) unsigned |  | คลังสินค้าย่อย |
| `medicine_id` | int(10) unsigned |  | รหัสยา |
| `unit_id` | int(10) unsigned |  | หน่วยนับ |
| `quantity` | double unsigned |  | จำนวน |
| `price` | double unsigned |  | ราคา |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_warehouse_items

* แถว ~2,448 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `ref_id` | int(10) unsigned NOT NULL |  | มี wh_id _receive_list , มี swh_id _export_list |
| `warehouse_id` | int(10) unsigned |  | คลังที่รับเข้า |
| `sub_warehouse_id` | int(10) unsigned |  | คลังรองที่รับเข้า |
| `distributor_id` | int(10) unsigned |  | ผู้จัดจำหน่าย |
| `inventory_id` | int(10) unsigned |  |  |
| `person_id` | int(10) unsigned NOT NULL |  | ผู้รับเข้าคลัง |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_warehouse_receive

* แถว ~786 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `code` | varchar(255) |  | รหัส |
| `warehouse_id` | int(10) unsigned |  | คลังสินค้า |
| `po_code` | varchar(255) |  | เลขที่เอกสาร PO |
| `purchase_method_id` | int(10) unsigned |  |  |
| `docs_code` | varchar(255) |  | เลขทะเบียนคุม |
| `invoice_code` | varchar(255) |  | เลขที่ใบส่งของ |
| `status` | int(10) unsigned NOT NULL |  | สถานะ (warehouse_check_status.STATUS_NUMBER) |
| `receive_type` | int(10) unsigned |  | ประเภทการรับ ตาราง warehouse_check_type |
| `supply_type_id` | int(10) unsigned NOT NULL |  | ประเภทวัสดุ ตาราง supplies_type |
| `distributor_id` | int(10) unsigned |  | ผู้จำหน่าย |
| `receive_person` | int(10) unsigned |  | ผู้รับ |
| `receive_datetime` | datetime |  | วันเวลาที่รับ |
| `value` | double |  | มูลค่า |
| `created_by` | int(10) unsigned |  | สร้างโดย |
| `purchase_receive_id` | varchar(255) |  | ใช้ json_encode ข้อมูลจากการจัดซื้อ |
| `purchase_receive_datetime` | datetime |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_warehouse_receive_list

* แถว ~3,075 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `receive_id` | int(10) unsigned |  |  |
| `receive_type` | int(10) unsigned |  | ประเภทการรับ ตาราง medicine_receive_type |
| `medicine_id` | int(10) unsigned |  |  |
| `medicine_detail_id` | bigint(20) unsigned |  |  |
| `unit_id` | int(10) unsigned |  |  |
| `quantity` | double unsigned |  |  |
| `price` | double |  |  |
| `derivation_price_id` | int(10) unsigned |  |  |
| `value` | double |  |  |
| `lot_no` | varchar(255) |  |  |
| `group_id` | int(10) unsigned |  |  |
| `mfg` | date |  |  |
| `exp` | date |  |  |
| `shelf_life_notification_active` | enum('Y','N') NOT NULL |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### medicine_warehouse_request

* แถว ~1,708 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `status` | enum('Pending','Approve','Disapprove','Verify','Disverify','Allow','Disallow') NOT NULL |  | สถานะ ตาราง warehouse_request_status |
| `code` | varchar(255) |  |  |
| `reason` | varchar(255) |  | เหตุผล |
| `request_date` | date |  | วันทีต้องการ |
| `pay_date` | date |  | วันที่จ่าย |
| `cycle_id` | int(10) unsigned |  | รอบการขอ |
| `warehouse_id` | int(10) unsigned |  | คลังหลัก |
| `sub_warehouse_id` | int(10) unsigned |  | คลังรอง |
| `treasury_id` | int(10) unsigned |  | คลังย่อย |
| `original_filename` | varchar(255) |  |  |
| `approve_by` | int(10) unsigned |  | ผู้เห็นชอบ |
| `approve_by_small_hosp_name` | varchar(150) |  |  |
| `approve_note` | varchar(255) |  | หมายเหตุการเห็นชอบ |
| `verify_by` | int(10) unsigned |  | ผู้ตรวจสอบ |
| `allow_by` | int(10) unsigned |  | ผู้อนุมัติการจ่าย |
| `allow_note` | varchar(255) |  | หมายเหตุการอนุมัติการจ่าย |
| `request_by` | int(10) unsigned |  | ผู้ขอ |
| `request_by_small_hosp_name` | varchar(150) |  |  |
| `created_by` | int(10) unsigned |  | person_id ของผู้บันทึก ,null อาจจะมาจาก รพสต ที่ไม่มี person_id |
| `value` | double NOT NULL |  | มูลค่า |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |
| `reason_id` | int(10) unsigned |  |  |
| `count_pay` | enum('Y','I','N') NOT NULL |  | Y => นับแล้วครบถ้วน, I => มีการนับแต่ยังไม่ครบ, N => ยังไม่พบการนับ |

---

### medicine_warehouse_request_list

* แถว ~23,932 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `request_id` | int(10) unsigned NOT NULL |  |  |
| `medicine_id` | int(10) unsigned NOT NULL |  |  |
| `req_qty` | double |  |  |
| `req_unit_id` | int(10) unsigned |  |  |
| `his_remain` | varchar(20) |  | คงเหลือจากระบบ HIS |
| `his_used` | varchar(20) |  | ยอดการใช้จากระบบ HIS |
| `pay_qty` | double |  |  |
| `pay_unit_id` | int(10) unsigned |  |  |
| `count_pay` | int(10) unsigned NOT NULL |  | จำนวนที่นับแล้ว |
| `unit_price` | double |  | ราคาต่อหน่วย |
| `value` | double |  | มูลค่า |
| `item_id` | int(10) unsigned |  | medicine_warehouse_items.id |
| `group_id` | int(10) unsigned |  | ใช้ในการจับกลุ่มการขอ และ จ่าย |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### meetingroom_service

* แถว ~1,362
* Index: (MEETING_INSIDE_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `MEETING_INSIDE_ID` | bigint(20) unsigned | MUL |  |
| `ROOM_ID` | varchar(100) |  |  |
| `DATE_TIME_REQUEST` | datetime |  |  |
| `YEAR_ID` | int(11) |  |  |
| `PERSON_REQUEST_ID` | varchar(10) |  |  |
| `PERSON_REQUEST_NAME` | varchar(100) |  |  |
| `PERSON_REQUEST_POSITION` | varchar(100) |  |  |
| `PERSON_REQUEST_DEP` | varchar(100) |  |  |
| 🔒 `PERSON_REQUEST_PHONE` | varchar(50) |  |  |
| `SERVICE_STORY` | text |  |  |
| `DATE_BEGIN` | date |  |  |
| `DATE_END` | date |  |  |
| `TIME_BEGIN` | time |  |  |
| `TIME_END` | time |  |  |
| `GROUP_FOCUS` | varchar(100) |  |  |
| `TOTAL_PEOPLE` | int(11) |  |  |
| `SERVICE_FOR` | varchar(10) |  |  |
| `SERVICE_FOR_DETAIL` | varchar(255) |  |  |
| `STATUS` | enum('REQUEST','SUCCESS','CANCEL','INFORM','NOTSUCCESS','LASTAPP','NOTLASTAPP') |  |  |
| `SUBMIT_COMMENT` | varchar(200) |  |  |
| `SUBMIT_PERSON_ID` | varchar(20) |  |  |
| `SUBMIT_PERSON_NAME` | varchar(100) |  |  |
| `SUBMIT_DATE_TIME` | datetime |  |  |
| `PRO_ID` | varchar(30) |  |  |
| `PRO_NAME` | varchar(200) |  |  |
| `NGOB_NAME` | varchar(200) |  | งบสนับสนุน |
| `NGOB_MONEY` | decimal(10,2) |  |  |
| `CANCEL_BY_USER` | enum('N','Y') |  |  |
| `CANCEL_PERSON_ID` | varchar(11) |  |  |
| `CANCEL_PERSON_NAME` | varchar(100) |  |  |
| `CANCEL_COMMENT` | varchar(200) |  |  |
| `CANCEL_DATE_TIME` | datetime |  |  |
| `TIME_SC_ID` | varchar(10) |  | ประเภทเวลา |
| `ROOM_COMMENT` | varchar(500) |  |  |
| `APP_TYPE_SAVE` | varchar(5) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `INFORM_COMMENT` | varchar(255) |  |  |
| `INFORM_DATE_TIME` | datetime |  |  |
| `ROOM_STYLEROOM_ID` | varchar(255) |  |  |
| `ROOM_STYLEROOM_NAME` | varchar(255) |  |  |
| `ROOM_STYLEROOM_IMAGE` | varchar(255) |  |  |
| `ROOM_STYLEROOM_DETAIL` | varchar(255) |  |  |
| `approve_person_id` | varchar(255) |  |  |
| `approve_person_name` | varchar(255) |  |  |
| `approve_date_time` | datetime |  |  |

---

### operate_job

* แถว ~155 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/HrdController.php`
* Index: (OPERATE_JOB_ID, OPERATE_JOB_TYPE_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `OPERATE_JOB_ID` | int(11) NOT NULL | PRI AI |  |
| `ref_operate_job_id` | int(11) |  | อ้างอิงรหัส operate_job_id ที่ใช้สำหรับการแลกประเภทเวร |
| `OPERATE_JOB_NAME` | varchar(50) |  |  |
| `OPERATE_JOB_TIMEBIGEN` | time |  |  |
| `OPERATE_JOB_TIMEEND` | time |  |  |
| `OPERATE_JOB_MONEY` | double(20,5) |  |  |
| `shift_counting` | double |  |  |
| `OPERATE_JOB_TYPE_ID` | int(10) |  |  |
| `OPERATE_JOB_DETAIL` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `OPERATE_DEPARTMENT_SUB_SUB_ID` | int(11) |  |  |
| `position_id` | int(11) |  |  |
| `OPERATE_JOB_COLOR` | varchar(255) |  |  |
| `is_active` | enum('Y','N') NOT NULL |  |  |
| `is_delete` | enum('Y','N') NOT NULL |  |  |

---

### risk_recheck

* แถว ~417 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_RECHECK_ID` | int(10) unsigned NOT NULL | PRI AI |  |
| `RISK_RECHECK_DATE_SAVE` | date |  |  |
| `RISK_RECHECK_DATE` | date |  |  |
| `RISK_RECHECK_RISKID` | varchar(100) |  |  |
| `RISK_RECHECK_HEAD` | varchar(255) |  |  |
| `RISK_RECHECK_DETAIL` | text |  |  |
| `RISK_RECHECK_TOTAL` | varchar(500) |  |  |
| `RISK_RECHECK_PERSON` | varchar(255) |  |  |
| `RISK_RECHECK_FILE` | varchar(50) |  |  |
| `RISK_RECHECKE_NAME` | varchar(50) |  |  |
| `RISK_RECHECK_FILE_2` | varchar(50) |  |  |
| `RISK_RECHECK_NAME_2` | varchar(50) |  |  |
| `RISK_RECHECK_NAME_OLD` | varchar(50) |  |  |
| `updated_at` | datetime NOT NULL |  |  |
| `created_at` | datetime NOT NULL |  |  |

---

### risk_rep

* แถว ~1,230 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISKREP_ID` | int(11) NOT NULL | PRI AI |  |
| `RISKREP_DEPARTMENT_SUB` | varchar(255) |  |  |
| `RISKREP_DATESAVE` | date |  |  |
| `RISKREP_LOCAL` | varchar(255) |  |  |
| `RISKREP_TYPE` | varchar(255) |  |  |
| `RISKREP_TITLE` | varchar(255) |  |  |
| `RISKREP_SUBTITLE` | varchar(255) |  |  |
| `RISKREP_INFER` | varchar(500) |  |  |
| `RISKREP_USEREFFECT` | varchar(255) |  |  |
| `RISKREP_SEX` | varchar(255) |  |  |
| `RISKREP_AGE` | varchar(255) |  |  |
| `RISKREP_STARTDATE` | date |  |  |
| `RISKREP_DIGDATE` | date |  |  |
| `RISKREP_FATE` | varchar(255) |  |  |
| `RISKREP_TIME` | time |  |  |
| `RISKREP_SEARCHLOCATE` | varchar(255) |  |  |
| `RISKREP_DETAILRISK` | text |  |  |
| 🔒 `RISKREP_DOCFILE` | longblob |  |  |
| `RISKREP_BASICMANAGE` | text |  |  |
| 🔒 `RISKREP_DOCFILE2` | longblob |  |  |
| `RISKREP_LEVEL` | varchar(255) |  |  |
| `updated_at` | timestamp |  |  |
| `created_at` | timestamp |  |  |
| `RISKREP_CODE` | varchar(255) |  |  |
| `RISKREP_STATUS` | varchar(255) |  |  |
| 🔒 `RISKREP_USEREFFECT_FULLNAME` | varchar(255) |  |  |
| `STATUS_REPEAT` | varchar(255) |  |  |
| `STATUS_ACCEPT` | varchar(255) |  |  |
| `BUDGET_YEAR` | varchar(255) |  |  |
| 🔒 `RISK_REP_IMG` | mediumblob |  |  |
| `RISKREP_NO` | varchar(15) |  |  |
| `LEADER_PERSON_ID` | varchar(11) |  |  |
| `LEADER_PERSON_NAME` | varchar(255) |  |  |
| `RISK_REPPROGRAM_ID` | varchar(255) |  |  |
| `RISK_REPPROGRAMSUB_ID` | varchar(255) |  |  |
| `RISK_REPPROGRAMSUBSUB_ID` | varchar(255) |  |  |
| `RISK_REPTYPERESON_ID` | varchar(255) |  |  |
| `RISK_REPTYPERESONSYS_ID` | varchar(255) |  |  |
| `RISKREP_DETAILRISK2` | varchar(255) |  |  |
| `RISK_REPITEMS_ID` | varchar(255) |  |  |
| `RISK_REPITEMSSUB_ID` | varchar(255) |  |  |
| `RISK_REP_EFFECT` | varchar(255) |  |  |
| `RISKREP_TYPEDEP` | varchar(255) |  |  |
| `RISKREP_TYPEDEP_NAME` | varchar(255) |  |  |
| `RISKREP_DATENOTIFY` | date |  |  |
| `RISKREP_TYPESUB` | varchar(255) |  |  |
| `RISKREP_TYPESUB_NAME` | varchar(255) |  |  |
| `RISKREP_DATECONFIRM` | date |  |  |
| `RISKREP_TYPESUBSUB_NAME` | varchar(255) |  |  |
| `RISKREP_TYPESUBSUB_ID` | varchar(255) |  |  |
| `RISKREP_TYPEDEP_ID` | varchar(255) |  |  |
| `RISKREP_TEAM_ID` | varchar(255) |  |  |
| `RISKREP_TEAM_CODE` | varchar(255) |  |  |
| `RISKREP_INFER_EDIT` | varchar(255) |  |  |
| `RISKREP_INFER_GROUPPROBLEM` | varchar(255) |  |  |
| `RISKREP_INFER_PERFORMANCE` | varchar(255) |  |  |
| `RISKREP_INFER_IMPROVE` | varchar(255) |  |  |
| `RISKREP_INFER_DAYENDPROBLEM` | date |  |  |
| `RISKREP_INFER_USERSAVE` | varchar(255) |  |  |
| `RISKREP_INFER_DAYSAVE` | date |  |  |
| `RISKREP_ACC_ID` | varchar(255) |  |  |
| `RISK_REP_FEEDBACK` | varchar(500) |  |  |
| `RISKREP_LOCALUSE` | varchar(255) |  |  |
| `RISKREP_LOCATION_ID` | varchar(250) |  |  |
| `RISKREP_LOCATION_LEVEL` | varchar(250) |  |  |
| `RISKREP_LOCATION_LEVEL_ROOM` | varchar(250) |  |  |
| `RISKREP_LOCATION_OTHER` | varchar(250) |  |  |

---

### risk_rep_department_sub

* แถว ~91 · 🫏 incident
* ใช้ใน: `Services/Ai/Context/BackofficeContextService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REP_DEPARTMENT_SUBID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REP_DEPARTMENT_SUBNAME` | varchar(255) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |
| `RISKREP_ID` | varchar(11) |  |  |
| `HR_DEPARTMENT_SUB_ID` | varchar(11) |  |  |

---

### risk_rep_items

* แถว ~403 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REPITEMS_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REPITEMS_CODE` | varchar(255) |  |  |
| `RISK_REPITEMS_NAME` | varchar(255) |  |  |
| `RISK_REPITEMS_DETAIL` | varchar(500) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |
| `RISK_GROUP_ID` | varchar(255) |  |  |
| `RISK_GROUPSUB_ID` | varchar(255) |  |  |
| `RISK_GROUPSUBSUB_ID` | varchar(255) |  |  |
| `RISK_REPDETAIL_ID` | varchar(255) |  |  |
| `RISK_REPITEMS_COMMENT` | varchar(255) |  |  |

---

### risk_rep_level

* แถว ~14 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REP_LEVEL_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REP_LEVEL_CODE` | varchar(255) |  |  |
| `RISK_REP_LEVEL_NAME` | varchar(255) |  |  |
| `RISK_REP_LEVEL_DETAIL` | varchar(255) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |

---

### risk_rep_location

* แถว ~14 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_LOCATION_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_LOCATION_CODE` | varchar(255) |  |  |
| `RISK_LOCATION_NAME` | varchar(255) |  |  |
| `RISK_LOCATION_COMMENT` | varchar(255) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |
| `SETUP_TYPELOCATION_ID` | varchar(255) |  |  |

---

### risk_rep_program

* แถว ~9 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REPPROGRAM_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REPPROGRAM_NAME` | varchar(255) |  |  |
| `RISK_REPPROGRAM_DETAIL` | varchar(500) |  |  |
| `department_sub_id` | text |  | กำกับติดตามโดย กลุ่มงาน/แผนก/ฝ่าย |
| `RISK_REPPROGRAM_CLINICTYPE_ID` | varchar(11) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |

---

### risk_rep_program_sub

* แถว ~104 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REPPROGRAMSUB_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REPPROGRAMSUB_NAME` | varchar(255) |  |  |
| `RISK_REPPROGRAMSUB_DETAIL` | varchar(500) |  |  |
| `RISK_REPPROGRAM_ID` | varchar(11) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |

---

### risk_rep_program_subsub

* แถว ~245 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REPPROGRAMSUBSUB_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REPPROGRAMSUBSUB_NAME` | varchar(255) |  |  |
| `RISK_REPPROGRAMSUBSUB_DETAIL` | varchar(500) |  |  |
| `RISK_REPPROGRAMSUB_ID` | varchar(11) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |

---

### risk_rep_typereason

* แถว ~8 · 🫏 incident
* ใช้ใน: `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REPTYPERESON_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REPTYPERESON_NAME` | varchar(255) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |

---

### risk_rep_typereason_sys

* แถว ~10 · 🫏 incident

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_REPTYPERESONSYS_ID` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `RISK_REPTYPERESONSYS_NAME` | varchar(255) |  |  |
| `updated_at` | date |  |  |
| `created_at` | date |  |  |
| `RISK_REPTYPERESONSYS_DETAIL` | varchar(250) |  |  |

---

### risk_setupincidence_usereffect

* แถว ~3 · 🫏 incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `INCEDENCE_USEREFFECT_ID` | int(11) NOT NULL | PRI AI |  |
| `INCEDENCE_USEREFFECT_NAME` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `INCEDENCE_USEREFFECT_CODE` | varchar(255) |  |  |

---

### risk_status

* แถว ~5 · 🫏 incident
* ใช้ใน: `Services/Ai/Modules/IncidentAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RISK_STATUS_ID` | int(11) NOT NULL | PRI AI |  |
| `RISK_STATUS_NAME` | varchar(255) |  |  |
| `RISK_STATUS_NAME_TH` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### salary_all

รายการรับตามประเภทบุคลากร

* แถว ~13,784 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/SalaryController.php`
* Index: (SALARYALL_HEAD_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `SALARYALL_ID` | int(11) NOT NULL | PRI AI |  |
| `SALARYALL_YEAR_ID` | varchar(10) |  |  |
| `year` | varchar(4) NOT NULL |  |  |
| `SALARYALL_MONTH_ID` | varchar(11) |  |  |
| 🔒 `SALARYALL_PERSON_ID` | varchar(50) |  |  |
| 🔒 `SALARYALL_PERSON_NAME` | varchar(100) |  |  |
| `SALARYALL_SUB_NAME` | varchar(255) |  |  |
| `SALARYALL_BOOK_NUM` | varchar(50) |  |  |
| `SALARYALL_TOTAL` | varchar(20) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `SALARYALL_HEAD_ID` | int(11) | MUL |  |
| `SALARYALL_DAY_ID` | varchar(10) |  |  |
| `SALARYALL_TYPE` | varchar(255) |  |  |

---

### salary_all_pay

รายการรับตามประเภทบุคลากร

* แถว ~15,337 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/SalaryController.php`
* Index: (SALARYALL_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `SALARYALL_PAY_ID` | int(11) NOT NULL | PRI AI |  |
| `SALARYALL_ID` | varchar(10) | MUL |  |
| `SALARYALL_PAY_YEAR` | varchar(11) |  |  |
| `year` | varchar(4) NOT NULL |  |  |
| `SALARYALL_PAY_MONTH` | varchar(11) |  |  |
| `salary_pay_id` | bigint(20) unsigned |  |  |
| `SALARYALL_PAY_LISTNAME` | varchar(200) |  |  |
| `SALARYALL_PAY_AMOUNT` | varchar(100) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `SALARYALL_PAY_DAY` | varchar(255) |  |  |
| `SALARYALL_PAY_TYPE` | varchar(255) |  |  |

---

### salary_all_receive

รายการรับตามประเภทบุคลากร

* แถว ~24,007 · 🫏 hr_payroll
* ใช้ใน: `Http/Controllers/Backoffice/SalaryController.php`
* Index: (SALARYALL_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `SALARYALL_RECEIVE_ID` | int(11) NOT NULL | PRI AI |  |
| `SALARYALL_ID` | varchar(10) | MUL |  |
| `SALARYALL_RECEIVE_YEAR` | varchar(11) |  |  |
| `year` | varchar(4) NOT NULL |  |  |
| `SALARYALL_RECEIVE_MONTH` | varchar(11) |  |  |
| `salary_receive_id` | bigint(20) unsigned |  |  |
| `SALARYALL_RECEIVE_LISTNAME` | varchar(200) |  |  |
| `SALARYALL_RECEIVE_AMOUNT` | varchar(100) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `SALARYALL_RECEIVE_DAY` | varchar(255) |  |  |
| `SALARYALL_RECEIVE_TYPE` | varchar(255) |  |  |
| `is_tax` | tinyint(4) NOT NULL |  | คำนวณภาษี |

---

### shift_schedule

* แถว ~1,221 · 🫏 hr_payroll
* Index: (schedule_year, schedule_month, status)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `schedule_year` | int(11) NOT NULL | MUL |  |
| `schedule_month` | int(11) NOT NULL |  |  |
| `name` | varchar(255) |  |  |
| `section_id` | int(11) |  | หน่วยงานที่จัดสรรเวร |
| `group_name` | varchar(255) |  | จัดกลุ่มตารางปฏิบัติงาน |
| `type_schedule` | enum('original','extra') |  | ประเภทตารางปฏิบัติงาน |
| `recheck_1_person_id` | int(11) NOT NULL |  |  |
| `recheck_2_person_id` | int(11) |  |  |
| `hospital_director_person_id` | int(11) |  |  |
| `status` | enum('Allow','Approve','Cancel','Disallow','Disapprove','Disverify','Pending','Verify','Inform','Draft','Cancel_Verify') NOT NULL |  |  |
| `created_id` | int(11) |  |  |
| `created_at` | datetime |  |  |
| `updated_id` | int(11) |  |  |
| `updated_at` | datetime |  |  |

---

### shift_schedule_allocate

* แถว ~180,125 · 🫏 hr_payroll
* Index: (schedule_id, person_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | bigint(20) unsigned NOT NULL | PRI AI |  |
| `schedule_id` | int(11) NOT NULL | MUL |  |
| `schedule_person_id` | int(11) NOT NULL |  |  |
| `person_id` | int(11) NOT NULL |  |  |
| `shift_id` | int(11) NOT NULL |  |  |
| `shift_date` | date NOT NULL |  |  |
| `created_at` | datetime |  |  |

---

### shift_schedule_exchange

* แถว ~2,227 · 🫏 hr_payroll

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `status` | enum('PENDING','ACCEPTED','REJECTED','APPROVING','APPROVED','DISAPPROVED','CANCEL','PENDING_CANCEL','ACCEPTED_CANCEL','APPROVING_CANCEL') |  |  |
| `minimum_approve` | int(11) NOT NULL |  |  |
| `exchange_type` | enum('rotate','shift_type') NOT NULL |  | ประเภทการแลกเปลี่ยนเวร |
| `from_person_id` | int(11) NOT NULL |  |  |
| `from_shift_date` | date NOT NULL |  |  |
| `from_shift_id` | int(11) NOT NULL |  |  |
| `from_shift_change_id` | int(11) |  | ผู้ขอแลกเวรเปลี่ยนเป็น shift_id นี้ |
| `from_ref_id` | int(10) unsigned |  | shift_schedule_summary_id |
| `reason` | text |  |  |
| `cancel_comment` | text |  |  |
| `to_person_id` | int(11) NOT NULL |  |  |
| `to_shift_date` | date |  |  |
| `to_shift_id` | int(11) |  |  |
| `to_shift_change_id` | int(11) |  | ผู้รับแลกเวรเปลี่ยนเป็น shift_id นี้ |
| `to_ref_id` | int(10) unsigned |  | shift_schedule_summary_id |
| `to_person_comment` | text |  |  |
| `created_id` | int(11) NOT NULL |  |  |
| `updated_id` | int(11) |  |  |
| `created_at` | timestamp |  |  |
| `updated_at` | timestamp |  |  |

---

### shift_schedule_exchange_status

* แถว ~10 · 🫏 hr_payroll

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `status` | varchar(255) NOT NULL |  |  |
| `status_th` | varchar(255) NOT NULL |  |  |

---

### shift_schedule_summary

* แถว ~184,848 · 🫏 hr_payroll
* Index: (person_id, shift_date, ref_id, exchanging, type)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `type` | enum('Original','Transfer') NOT NULL |  |  |
| `person_id` | int(11) NOT NULL | MUL |  |
| `shift_date` | date NOT NULL |  |  |
| `shift_id` | int(11) NOT NULL |  |  |
| `ref_id` | int(11) NOT NULL |  |  |
| `exchanging` | tinyint(1) NOT NULL |  |  |

---

### supplies

ข้อมูลพัสดุหลักทั้งหมดเป็นตัวต้นหลัก

* แถว ~1,966 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`, `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/WarehouseAgent.php`
* Index: (ID) · (SUP_BARCODE) · (SUP_NAME) · (SUP_TYPE_ID) · (SUP_TYPE_SUP_ID) · (SUP_UNIT_ID) · (SUP_FSN_NUM) · (SUP_TYPE_MASTER_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `SUP_FSN_NUM` | varchar(20) | MUL |  |
| `SUP_NAME` | varchar(100) | MUL |  |
| `SUP_NAME_EN` | varchar(100) |  |  |
| `SUP_TYPE_ID` | varchar(3) | MUL |  |
| `SUP_TYPE_SUP_ID` | varchar(50) | MUL |  |
| `SMALL_HOS_ID` | int(11) |  |  |
| `CONTENT` | varchar(200) |  |  |
| `PACKING` | double |  |  |
| `AVE_RATE` | double |  |  |
| `PRICE_CENTER` | decimal(12,5) |  |  |
| `PRICE_LAST` | decimal(10,5) |  | ราคาล่าสุดจะอัพเดชตอนรับสินค้า |
| `UNIT_TOTAL` | decimal(11,2) |  | จำนวนหน่วยใหญ่ |
| `SUP_UNIT_ID` | varchar(15) | MUL |  |
| `UNIT_TOTAL_SUB` | decimal(11,2) |  | จำนวนหน่วยย่อย |
| 🔒 `IMG` | longblob |  |  |
| `SUP_BARCODE` | varchar(50) | MUL |  |
| `SUP_NUM` | varchar(20) |  | รหัสอ้างอิง |
| `ACTIVE` | enum('True','False') |  |  |
| `MAX` | decimal(10,2) |  |  |
| `MIN` | decimal(10,2) |  |  |
| `DATE_TIME_REGIS` | datetime |  |  |
| `HR_REGIS_ID` | int(11) |  |  |
| `HR_REGIS_NAME` | varchar(50) |  |  |
| `SUP_TYPE_KIND_ID` | varchar(10) |  | ประเภทพัสดุ สิ้นเปลือง คงทน ครุภัณฑ์ บริการ อาคารปลูกสร้าง ที่ดิน |
| `SUP_PROP` | varchar(100) |  | คุณลักษณะ |
| `DECLINE_ID` | varchar(10) |  | ประเภทค่าเสื่อมราคา |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `CONTINUE_PRICE_ID` | int(10) |  | ราคาสืบ |
| `SUP_TYPE_MASTER_ID` | int(10) | MUL |  |
| `article_ref_code` | varchar(255) |  | รหัสอ้างอิง ( สำหรับ ครุภัณฑ์ type_master_id = 2 ) |
| `ref_source_id` | int(10) unsigned |  | table : reffference_source.id |
| `TPU_NUMBER` | varchar(255) |  | เลข TPU |
| `SUP_CODE` | varchar(255) |  | รหัสวัสดุเดิม |
| `SUP_GENUS` | varchar(255) |  |  |
| `SUP_CAT` | varchar(255) |  |  |
| `SUP_CAT_TYPE` | varchar(255) |  |  |
| `SUP_GROUP` | varchar(255) |  |  |
| `SUP_VENDOR_CODE` | varchar(255) |  |  |
| `SUP_REMARK` | varchar(255) |  | หมายเหตุ |
| `SUP_MANU` | varchar(255) |  |  |
| `SUP_SYNONYMS_01` | varchar(255) |  |  |
| `SUP_SYNONYMS_02` | varchar(255) |  |  |
| `SUP_MASH` | varchar(255) |  |  |
| `SUP_BUY` | varchar(255) |  |  |
| `DIS_ACTIVE` | enum('False','True') |  |  |
| `INNO_ACTIVE` | enum('False','True') |  |  |
| `STATUS_DELETE` | enum('true','false') |  |  |
| `ministry_item_id` | int(10) unsigned |  | ministry_item.id |

---

### supplies_brand

เก็บข้อมูลยี่ห้อ

* แถว ~276 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `BRAND_ID` | int(20) NOT NULL | PRI AI |  |
| `BRAND_NAME` | varchar(100) |  | ชื่อยี่ห้อครุภัณฑ์00 |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_budget

งบประมาณที่ใช้

* แถว ~6 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`
* Index: (BUDGET_ID) · UNIQUE (BUDGET_NUM) · (BUDGET_NAME)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `BUDGET_ID` | int(10) NOT NULL | PRI AI |  |
| `BUDGET_NAME` | varchar(50) | MUL |  |
| `BUDGET_NUM` | varchar(10) | UNI |  |
| `ACTIVE` | enum('True','False') |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_buy

ประเภทการซื้อจ้าง

* แถว ~21 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `BUY_ID` | int(10) NOT NULL | PRI AI |  |
| `sup_type_master_id` | varchar(10) |  |  |
| `BUY_NAME` | varchar(100) |  |  |
| `BUY_COMMENT` | varchar(255) |  | คำอธิบาย |
| `PRICE_MIN` | decimal(20,2) |  |  |
| `PRICE_MAX` | decimal(20,2) |  |  |
| `MAKE_BY` | varchar(255) |  | ดำเนินการโดย |
| `ACTIVE` | enum('True','False') |  |  |
| `NUM_REF` | varchar(20) |  | รหัสอ้างอิง |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_con

ทะเบียนคุมพัสดุ

* แถว ~278 · 🫏 warehouse
* Index: (CON_YEAR_ID, DATE_REGIS, REGIS_STATUS_ID) · (BUDGET_ID) · (CON_NUM) · (INVOICE_NUM) · (REQUEST_ID) · (SUP_TYPE_ID) · (vendor_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `CON_NUM` | varchar(20) | MUL | รันตามปีงบ |
| `CON_YEAR_ID` | varchar(10) | MUL |  |
| `PLAN_ID` | varchar(20) |  | รหัสแผน |
| `DATE_REGIS` | date |  | ร้าน |
| `DEP_REQUEST_NAME` | varchar(50) |  | หน่อยงานที่ร้องขอ |
| `DEP_REQUEST_ID` | varchar(10) |  | หน่วยงานที่ต้องการ |
| `DEP_REQUEST_BOOK_NUM` | varchar(30) |  | เลขที่หนังสือของหน่วยงานที่ต้องการซื้อจ้าง |
| `PERSON_REQUEST_NAME` | varchar(50) |  | ชื่อผู้ร้องขอ |
| `PERSON_REQUEST_ID` | varchar(10) |  | ผู้ร้องขอ |
| `CON_PROJECT_NUM` | varchar(30) |  | เลขที่ PROJECT |
| `CON_PROJECT_NAME` | varchar(200) |  | ชื่อโครงการ |
| `EGP_CODE` | varchar(50) |  |  |
| `EGP_PLAN_NAME` | varchar(200) |  |  |
| `EG_OPEN_TYPE_ID` | varchar(10) |  | การเบิกจ่าย |
| `BUY_ID` | varchar(10) |  | วิธีการซื้อจ้าง |
| `CONDISION_ID` | varchar(10) |  | เงื่อนไข |
| `CON_REASON` | varchar(500) |  | เหตุผลการจัดหา |
| `METHOD_ID` | varchar(10) |  | วิธีการจัดหา |
| `SUP_TYPE_ID` | varchar(10) | MUL | ประเภทการจัดหา |
| `CON_DETAIL` | varchar(500) |  |  |
| `ASPECT_ID` | varchar(10) |  | การพิจารณาคัดเลือก |
| `DATE_WANT_USE` | date |  | วันที่ต้องการใช้งาน |
| `DATE_WANT_COUNT` | int(10) |  | ประมาณกี่วัน |
| `USEFOR_ID` | varchar(10) |  | เพื่อใช้เป็น |
| `BOOK_NUM` | varchar(30) |  |  |
| `BOOK_ID` | varchar(10) |  |  |
| `BOOK_DATE` | date |  |  |
| `BOOK_NAME` | varchar(200) |  | ชื่อคำสั่ง |
| `RESON_NAME` | varchar(500) |  |  |
| `MONEY_GROUP_ID` | varchar(10) |  | หมวดเงิน |
| `BUDGET_ID` | varchar(10) | MUL | ประเภทเงิน |
| `LOCATION_SEND_ID` | varchar(10) |  | สถานที่ส่งมอบ |
| `LEADER_ID` | varchar(10) |  |  |
| `LEADER_NAME` | varchar(50) |  | ผู้อนุมัติ |
| `POSITION_NAME` | varchar(50) |  | 50 |
| `REGIS_BY_ID` | varchar(10) |  |  |
| `REGIS_BY_NAME` | varchar(50) |  |  |
| `REGIS_BY_POSITION` | varchar(50) |  |  |
| `REGIS_BY_DEP` | varchar(50) |  |  |
| `REGIS_DATE_TIME` | datetime |  |  |
| `REGIS_STATUS_ID` | varchar(10) |  |  |
| `APPROVE_CODE` | varchar(30) |  |  |
| `APPROVE_BOOK_ID` | varchar(20) |  | รหัสหนังสือคำสั่งอนุมัติจากงานสารบรรณ |
| `APPROVE_DATE` | date |  |  |
| `APPROVE_DATE_ANOUNCE` | date |  | วันที่ประกาศ |
| `APPROVE_LEADER_ID` | varchar(20) |  |  |
| `APPROVE_LEADER_NAME` | varchar(50) |  |  |
| `APPROVE_LEADER_POSITION` | varchar(50) |  |  |
| `COMMIT_HR_ID` | varchar(10) |  | เจ้าหน้าที่ |
| `COMMIT_HR_NAME` | varchar(50) |  |  |
| `COMMIT_HR_POSITION` | varchar(50) |  |  |
| `COMMIT_HR_LEADER_ID` | varchar(10) |  | หัวหน้าเจ้าหน้าที่ |
| `COMMIT_HR_LEADER_NAME` | varchar(50) |  |  |
| `COMMIT_HR_LEADER_POSITION` | varchar(50) |  |  |
| `DAY_FINISH` | int(5) |  | กำหนดแล้วเสร็จภายในกี่วันนับจากวันลงนาม |
| `WEB_ST` | varchar(10) |  | สถานะขึ้นเว็บ |
| `WEB_DATE_TIME` | datetime |  |  |
| `WEB_HR_ID` | varchar(10) |  |  |
| `WEB_HR_NAME` | varchar(50) |  |  |
| `ORG_ADD` | varchar(120) |  | ส่วนราชการ |
| `ORG_PROVINCE` | varchar(50) |  |  |
| `ORG_CMD_PROVINCE` | varchar(50) |  |  |
| `ORG_CMD_DATE` | date |  |  |
| `ORG_PROVINCE_LEADER` | varchar(50) |  |  |
| `ORG_CMD_MONEY_PROVINCE` | varchar(100) |  | คำสั่งการเงินจังหวัด |
| `ORG_CMD_MONEY_DATE` | date |  |  |
| `APPROVE_DATE_ANOUNCE_REPORT` | date |  |  |
| `REQUEST_ID` | varchar(10) | MUL | รหัสอ้างอิงขอซื้อขอจ้าง |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `COMMAND_DETAIL` | varchar(255) |  |  |
| `COMMAND_NUMBER` | varchar(255) |  |  |
| `COMMAND_DATE` | date |  |  |
| `PO_NUM` | varchar(50) |  |  |
| `SEND_DATE` | date |  |  |
| `SEND_DATE_INDEX` | int(11) |  | ค่าตัวเลขกำหนดวันส่งมอบ |
| `PO_DATE` | date |  |  |
| `INSURANCE_YEAR` | int(11) |  |  |
| `INSURANCE_MONT` | int(11) |  |  |
| `RECIPIENT_NAME` | varchar(255) |  |  |
| `RECIPIENT_POSITION` | varchar(255) |  |  |
| `BUYER_USER_ID` | int(11) |  |  |
| `BUYER_USER_NAME` | varchar(255) |  |  |
| `ORDER_DATE` | date |  |  |
| `SIGN_DATE` | date |  |  |
| `TAX_TYPE` | int(11) |  |  |
| `DISCOUNT` | varchar(255) |  |  |
| `CH_NUM` | varchar(50) |  |  |
| `INVOICE_NUM` | varchar(50) | MUL |  |
| `CHECK_DATE` | date |  |  |
| `CHECK_TIME` | time |  |  |
| `CHECK_TYPE_ID` | int(11) |  |  |
| `CHECK_USER_ID` | int(11) |  |  |
| `CHECK_USER_NAME` | varchar(255) |  |  |
| `CHECK_FINE` | varchar(255) |  |  |
| `vendor_id` | int(10) unsigned | MUL |  |
| `VENDOR_NAME` | varchar(255) |  |  |
| `control_contract_id` | int(10) unsigned |  |  |
| `BUDGET_SUM` | varchar(20) |  |  |
| `RECORD_DETAIL` | varchar(255) |  | รายละเอียดรายการ |

---

### supplies_con_list

รายการขอซื้อขอจ้าง

* แถว ~1,452 · 🫏 warehouse
* Index: (CON_ID) · (ID) · (SUP_ID) · (SUP_UNIT_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(11) NOT NULL | PRI AI |  |
| `SUP_ID` | varchar(10) | MUL | รหัสสินค้า |
| `CON_ID` | varchar(20) | MUL | รหัสแผน |
| `SUP_NAME` | varchar(250) |  | ชื่อรายการสินค้า |
| `SUP_TOTAL` | decimal(10,2) |  |  |
| `SUP_UNIT_ID` | varchar(10) | MUL |  |
| `PRICE_PER_UNIT` | decimal(60,5) |  |  |
| `PRICE_SUM` | decimal(60,5) |  |  |
| `SUP_UNIT_NAME` | varchar(20) |  |  |
| `PRICE_PER_UNIT_LAST` | decimal(20,5) |  |  |
| `SUP_PROP` | varchar(200) |  |  |
| `SUP_TYPE_ID` | int(11) |  |  |
| `SUP_TYPE_NAME` | varchar(200) |  |  |
| `SUP_DETAIL` | varchar(200) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `CON_REMARK` | varchar(255) |  |  |
| `req_sub_id` | varchar(255) |  |  |

---

### supplies_decline

อัตราค่าเสื่อมราคา

* แถว ~25 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`, `Services/Ai/Context/BackofficeContextService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `DECLINE_ID` | int(11) NOT NULL | PRI AI |  |
| `DECLINE_NAME` | varchar(100) |  |  |
| `OLD_YEAR` | int(11) |  | อายุการใช้งาน ปี |
| `DECLINE_PERSEN` | decimal(10,2) |  | อัตราค่าเสื่อมต่อปีร้อยละ |
| `CODE_REF` | varchar(10) |  | รหัสอ้างอิง |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_location

สถานที่จัดเก็บ

* แถว ~93 · 🫏 asset
* ใช้ใน: `Services/Ai/Context/BackofficeContextService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `LOCATION_ID` | int(5) NOT NULL | PRI AI |  |
| `LOCATION_NAME` | varchar(200) |  |  |
| 🔒 `LOCATION_PHONE` | varchar(100) |  |  |
| `COMMENT` | varchar(255) |  |  |
| `PERSON_CONTACT_ID` | varchar(20) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `STATUS_DELETE` | enum('true','false') |  |  |

---

### supplies_model

ข้อมูลรุ่นของครุภัณฑ์

* แถว ~385 · 🫏 asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `MODEL_ID` | int(11) NOT NULL | PRI AI |  |
| `MODEL_NAME` | varchar(100) |  | ชื่อรุ่น |
| `BRAND_ID` | varchar(10) |  | อ้างอิงยี่ห้อ |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_type

ประเภทพัสดุ

* แถว ~48 · 🫏 warehouse
* ใช้ใน: `Services/Ai/Context/BackofficeContextService.php`
* Index: (SUP_TYPE_ID) · (SUP_TYPE_NAME)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `SUP_TYPE_ID` | int(5) NOT NULL | PRI AI |  |
| `SUP_TYPE_NAME` | varchar(100) | MUL |  |
| `ACTIVE` | enum('True','False') |  |  |
| `SUP_TYPE_MASTER_ID` | varchar(10) |  | ประเภทพัสดุ |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_unit

* แถว ~91 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`
* Index: (SUP_UNIT_ID) · UNIQUE (SUP_UNIT_NAME)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `SUP_UNIT_ID` | int(10) NOT NULL | PRI AI |  |
| `SUP_UNIT_NAME` | varchar(50) | UNI |  |
| `ACTIVE` | enum('True','False') |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### supplies_vendor

* แถว ~265 · 🫏 warehouse, asset
* ใช้ใน: `Http/Controllers/Backoffice/AssetController.php`, `Services/Ai/Context/BackofficeContextService.php`
* Index: (VENDOR_ID) · (VENDOR_NAME) · (VENDOR_NUM)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `VENDOR_ID` | int(8) NOT NULL | PRI AI |  |
| `VENDOR_NAME` | varchar(255) | MUL |  |
| `cheque_name` | varchar(255) |  | ชื่อที่ใช้ออกเช็ค |
| 🔒 `VENDOR_EMAIL` | varchar(50) |  |  |
| 🔒 `VENDOR_ADDRESS` | text |  |  |
| 🔒 `VENDOR_PHONE` | varchar(80) |  |  |
| 🔒 `VENDOR_POSTCODE` | varchar(5) |  |  |
| `VENDOR_NAME_SHOT` | varchar(10) |  |  |
| `VAT_NUM` | varchar(20) |  |  |
| `VENDOR_NUM` | varchar(20) | MUL |  |
| `ACTIVE` | enum('True','False') |  |  |
| `VENDOR_CONTECT` | varchar(100) |  | ชื่อผู้ติดต่อ |
| `VENDOR_TAX_NUM` | varchar(50) |  |  |
| `VENDOR_FAX` | varchar(50) |  |  |
| 🔒 `VENDOR_BANK_NAME` | varchar(100) |  | ชื่อบัญชีธนาคาร |
| 🔒 `VENDOR_BANK_NUM` | varchar(100) |  | เลขที่บัญชีธนาคาร |
| 🔒 `VENDOR_BANK` | varchar(100) |  | ธนาคาร |
| 🔒 `VENDOR_BANK_TYPE` | varchar(100) |  | ประเภทบัญชี |
| `TAX_TYPE` | int(11) |  | ประเภทภาษี |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| 🔒 `VENDOR_ADDRESS_SEND` | varchar(255) |  |  |
| 🔒 `VENDOR_POSTCODE_SEND` | varchar(255) |  |  |
| 🔒 `VENDOR_BANK_CREDITOR` | varchar(255) |  |  |
| 🔒 `VENDOR_BANK_DEBTOR` | varchar(255) |  |  |
| 🔒 `VENDOR_BANK_BRANCH` | varchar(255) |  |  |
| `VENDOR_SET_BUY` | varchar(255) |  |  |
| `VENDOR_SET_SELL` | varchar(255) |  |  |
| `priority_id` | bigint(20) unsigned |  |  |

---

### users

* แถว ~260
* ใช้ใน: `Models/WelfareLoanQueue.php`
* Index: UNIQUE (email)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(10) unsigned NOT NULL | PRI AI |  |
| `name` | varchar(255) NOT NULL |  |  |
| 🔒 `email` | varchar(255) | UNI |  |
| 🔒 `email_verified_at` | datetime |  |  |
| 🔒 `password` | varchar(255) NOT NULL |  |  |
| 🔒 `remember_token` | varchar(100) |  |  |
| 🔒 `reset_password_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `updated_at` | datetime |  |  |
| `status` | varchar(255) |  |  |
| `PERSON_ID` | varchar(10) |  |  |
| `username` | varchar(255) NOT NULL |  |  |
| `SMALL_ID` | varchar(250) |  |  |
| `auth_2fa_secret` | varchar(255) |  | Key สำหรับตรวจสอบ 2FA |
| `auth_2fa_key` | varchar(255) |  |  |
| `auth_2fa_channel` | enum('application','notify') |  |  |
| `auth_2fa_providers` | longtext |  | บังคับให้ตรวจสอบ 2FA หลังจาก login เสร็จแล้วเฉพาะบริการที่เลือกไว้ |

---

### vehicle_car_refer

ยี่ห้อยานพาหนะ

* แถว ~8,270

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ID` | int(10) NOT NULL | PRI AI |  |
| `CAR_ID` | varchar(20) |  |  |
| `PROVINCE_ID` | int(11) |  |  |
| `OUT_DATE` | date |  |  |
| `OUT_TIME` | time |  |  |
| `REFER_TYPE_ID` | varchar(10) |  |  |
| `REFER_LOCATION_GO_ID` | varchar(10) |  |  |
| `CAR_GO_MILE` | decimal(10,2) |  |  |
| `CAR_BACK_MILE` | decimal(10,2) |  |  |
| `BACK_DATE` | date |  |  |
| `BACK_TIME` | time |  |  |
| `ADD_OIL_BATH` | decimal(10,2) |  |  |
| `ADD_OIL_LIT` | decimal(10,2) |  |  |
| `OIL_PRICE` | decimal(10,2) |  |  |
| `DRIVER_ID` | varchar(11) |  |  |
| `DRIVER_NAME` | varchar(50) |  |  |
| `ORG_ID` | varchar(30) |  |  |
| `COMMENT` | varchar(255) |  |  |
| `DATE_TIME_SAVE` | datetime |  |  |
| `DATE_TIME_UPDATE` | datetime |  |  |
| `USER_SAVE_ID` | varchar(30) |  |  |
| `USER_REQUEST_ID` | varchar(20) |  |  |
| `USER_REQUEST_NAME` | varchar(100) |  |  |
| `USER_CREATED_ID` | int(11) |  |  |
| `USER_CREATED_NAME` | varchar(200) |  |  |
| `USER_UPDATED_ID` | int(11) |  |  |
| `HOS_REFEROUT_ID` | varchar(11) |  |  |
| `HOS_REFER_NUMBER` | varchar(11) |  |  |
| 🔒 `HOS_CID` | varchar(20) |  |  |
| `HOS_HN` | varchar(10) |  |  |
| `HOS_FULLNAME` | varchar(100) |  |  |
| `HOS_AGE` | int(10) |  |  |
| `HOS_REFER_DATE` | date |  |  |
| `HOS_WITH_AMBULANCE` | varchar(2) |  |  |
| `HOS_WITH_NURSE` | varchar(2) |  |  |
| `HOS_PTTYPE_NAME` | varchar(30) |  |  |
| `HOS_HOSPNAME` | varchar(50) |  |  |
| `HOS_PDX` | varchar(30) |  |  |
| `HOS_DEPARTMENT` | varchar(50) |  |  |
| `HOS_BW` | varchar(30) |  |  |
| `HOS_OCCUPATION` | varchar(50) |  |  |
| `HOS_REFER_TO` | varchar(10) |  |  |
| `HOS_REFER_POINT` | varchar(10) |  |  |
| `HOS_REFER_TIME` | time |  |  |
| `CITIZENSHIP_ID` | varchar(5) |  |  |
| `NATIONNALITY_ID` | varchar(5) |  |  |
| `DISTANCE` | decimal(8,2) |  | ระยะทางไป กม. |
| `FUEL_RATE` | decimal(8,2) |  | ปริมาณการใช้น้ำมัน |
| `OIL_PRICE_AMOUNT` | decimal(8,2) |  | ปริมาณการค่าน้ำมัน |
| `SET_OIL_PRICE_PER_LIT` | decimal(8,2) |  | ราคาน้ำมันต่อลิตร |
| 🔒 `phone_in` | varchar(10) |  | เบอร์โทรหน่วยงาน |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `STATUS` | varchar(255) |  |  |
| `OIL_BILL` | varchar(255) |  |  |

---

### vehicle_car_reserve

การขอใช้รถ

* แถว ~7,060 · ข้อมูลล่าสุด (RESERVE_BEGIN_DATE) 30 ธ.ค. 2569
* Index: (RESERVE_BEGIN_DATE) · (RESERVE_ID) · (RESERVE_NAME)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RESERVE_ID` | int(15) NOT NULL | PRI AI |  |
| `PROVINCE_ID` | int(11) |  |  |
| `district_id` | int(10) unsigned |  |  |
| `sub_district_id` | int(10) unsigned |  |  |
| `group_id` | int(10) unsigned |  |  |
| `RESERVE_PERSON_ID` | varchar(10) |  | ผู้จอง |
| `RESERVE_PERSON_NAME` | varchar(100) |  |  |
| `RESERVE_PERSON_POSITION` | varchar(100) |  |  |
| `old_reserve_person_id` | int(11) |  | ผู้ขอใช้รถก่อนเปลี่ยนแปลง |
| `change_reserve_by_person_id` | int(11) |  | เปลี่ยนแปลงผู้ขอใช้รถ โดยใคร |
| `change_reserve_datetime` | datetime |  | วันที่เปลี่ยนแปลงผู้ขอใช้รถ |
| `USER_CREATED_ID` | int(11) |  |  |
| `USER_CREATED_NAME` | varchar(200) |  |  |
| `USER_UPDATED_ID` | int(11) |  |  |
| `BOOK_ID` | varchar(50) |  | อ้างถึงหนังสือราชการงานสารบรรณ |
| `RESERVE_NAME` | varchar(255) | MUL | ขอรถไปเพื่อ |
| `RESERVE_LOCATION_ID` | varchar(10) |  | อ้างถึงสถานที่ไป |
| `CAR_DRIVER_ID` | varchar(20) |  | อ้างถึงคนขับรถ |
| `CAR_DRIVER_NAME` | varchar(100) |  | ชื่อคนขับรถ |
| `CAR_DRIVER_SET_ID` | varchar(20) |  |  |
| `CAR_DRIVER_SET_NAME` | varchar(100) |  |  |
| `old_driver_person_id` | int(11) |  | ผู้ขับรถก่อนเปลี่ยนแปลง |
| `change_driver_by_person_id` | int(11) |  | เปลี่ยนแปลงผู้ขับรถ โดยใคร |
| `change_driver_datetime` | datetime |  | วันที่เปลี่ยนแปลงผู้ขับรถ |
| `RESERVE_BEGIN_DATE` | date | MUL |  |
| `RESERVE_BEGIN_TIME` | time |  |  |
| `RESERVE_END_DATE` | date |  |  |
| `RESERVE_END_TIME` | time |  |  |
| `CAR_NUMBER_BEGIN` | decimal(10,2) |  | เลขไมก่อนไป |
| `CAR_NUMBER_BACK` | decimal(10,2) |  | เลขไมตอนกลับ |
| `LEADER_PERSON_ID` | varchar(10) |  |  |
| `LEADER_PERSON_NAME` | varchar(100) |  |  |
| `LEADER_PERSON_POSITION` | varchar(100) |  |  |
| `approve_by_person_id` | int(11) |  | อนุมัติ โดยใคร |
| `approve_datetime` | datetime |  | วันที่อนุมัติ |
| `STATUS` | varchar(100) |  |  |
| `allocate_date` | date |  |  |
| `CAR_SET_ID` | varchar(30) |  | รถที่อนุมัติให้ไป |
| `PRIORITY_ID` | varchar(10) |  |  |
| `RESERVE_COMMENT` | varchar(255) |  |  |
| `CAR_REQUEST_ID` | varchar(10) |  | รถที่ร้องขอเบื้องต้น |
| `CAR_OWNER` | varchar(255) |  | รถส่วนตัว |
| `RESERVE_DATE_TIME` | datetime |  |  |
| `OIL_PRICE_PER_LIT` | decimal(10,2) |  |  |
| `SET_OIL_PRICE_PER_LIT` | double(8,2) |  |  |
| `OIL_IN_BATH` | decimal(10,2) |  | เติมกี่บาท |
| `OIL_IN_LIT` | decimal(10,2) |  | เติมกี่ลิตร |
| `APPOINT_DATE` | date |  |  |
| `APPOINT_TIME` | time |  |  |
| `APPOINT_LOCATE_ID` | varchar(10) |  |  |
| `APPOINT_LOCATE_NAME` | varchar(255) |  |  |
| `PRO_ID` | varchar(20) |  | อ้างถึงโครงการ |
| `PRO_NAME` | varchar(255) |  |  |
| `RESERVE_PERSON_LEVEL` | varchar(50) |  |  |
| `BOOK_NAME` | varchar(500) |  |  |
| `BOOK_NUM` | varchar(50) |  |  |
| `BOOK_DATE_REG` | date |  |  |
| `COMMENT` | mediumtext |  |  |
| 🔒 `phone_in` | varchar(10) |  | เบอร์โทรหน่วยงาน |
| `BACK_DATE` | date |  |  |
| `BACK_TIME` | time |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `DISTANCE` | varchar(100) |  |  |
| `FUEL_RATE` | decimal(8,2) |  | ปริมาณการใช้น้ำมัน |
| `OIL_PRICE_AMOUNT` | decimal(8,2) |  | ปริมาณการค่าน้ำมัน |
| `notify_send` | tinyint(1) NOT NULL |  | สถานะแจ้งเตือนประเมินความพึงพอใจ |
| `meet_refer_id` | int(10) unsigned |  | ID อ้างอิงรายการ ประชุม/อบรม/ดูงาน |

---

### warehouse_check_receive

* แถว ~2,186 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RECEIVE_ID` | int(11) NOT NULL | PRI AI |  |
| `RECEIVE_CODE` | varchar(255) |  |  |
| `RECEIVE_NUMBER` | varchar(255) |  |  |
| `RECEIVE_PERSON_ID` | varchar(11) |  |  |
| `RECEIVE_PERSON_NAME` | varchar(255) |  |  |
| `RECEIVE_STORE` | varchar(255) |  |  |
| `RECEIVE_VALUE` | varchar(255) |  |  |
| `RECEIVE_CHECK_DATE` | date |  |  |
| `RECEIVE_CHECK_TIME` | time |  |  |
| `RECEIVE_ACCEPT_FROM` | varchar(255) |  |  |
| `RECEIVE_BUDGET_YEAR` | varchar(255) |  |  |
| `RECEIVE_PO` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `RECEIVE_CHECK_TYPE` | varchar(255) |  |  |
| `RECEIVE_CHECK_STATUS` | varchar(255) |  |  |
| `RECEIVE_SUP_TYPE` | varchar(255) |  |  |
| `RECEIVE_CHECKSTOR_DATE` | date |  |  |

---

### warehouse_check_receive_sub

* แถว ~8,841 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RECEIVE_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `RECEIVE_ID` | int(11) |  |  |
| `RECEIVE_SUB_NAME` | varchar(255) |  |  |
| `RECEIVE_SUB_TYPE` | int(11) |  |  |
| `RECEIVE_SUB_UNIT` | varchar(255) |  |  |
| `RECEIVE_SUB_AMOUNT` | varchar(255) |  |  |
| `RECEIVE_SUB_PICE_UNIT` | varchar(255) |  |  |
| `RECEIVE_SUB_VALUE` | varchar(255) |  |  |
| `RECEIVE_SUB_LOT` | varchar(255) |  |  |
| `RECEIVE_SUB_GEN_DATE` | date |  |  |
| `RECEIVE_SUB_EXP_DATE` | date |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `RECEIVE_SUB_CODE` | varchar(100) |  |  |

---

### warehouse_request

การขอซื้อขอจ้างส่วนหัว

* แถว ~5,659 · ข้อมูลล่าสุด (WAREHOUSE_DATE_WANT) 28 ธ.ค. 2569 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/WarehouseAgent.php`
* Index: (WAREHOUSE_DATE_WANT) · (WAREHOUSE_STATUS, WAREHOUSE_PAYDAY) · (WAREHOUSE_PAYDAY, WAREHOUSE_STATUS) · (WAREHOUSE_REQUEST_CODE) · (WAREHOUSE_PAYDAY) · (WAREHOUSE_SMALLHOS)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `WAREHOUSE_ID` | int(11) NOT NULL | PRI AI |  |
| `WAREHOUSE_REQUEST_CODE` | varchar(100) | MUL |  |
| `WAREHOUSE_DATE_WANT` | date | MUL |  |
| `WAREHOUSE_DATE_TIME_SAVE` | datetime |  |  |
| `WAREHOUSE_SAVE_HR_ID` | int(11) |  | ผู้รายงาน |
| `WAREHOUSE_SAVE_HR_NAME` | varchar(50) |  |  |
| `WAREHOUSE_SAVE_HR_POSITION` | varchar(50) |  |  |
| `WAREHOUSE_SAVE_HR_DEP_SUB_NAME` | varchar(50) |  |  |
| `WAREHOUSE_REQUEST_HEAD` | varchar(200) |  |  |
| `WAREHOUSE_DEP_SUB_SUB_ID` | varchar(11) |  |  |
| `WAREHOUSE_DEP_SUB_SUB_NAME` | varchar(100) |  |  |
| 🔒 `WAREHOUSE_DEP_SUB_SUB_PHONE` | varchar(20) |  |  |
| `WAREHOUSE_STATUS` | varchar(20) | MUL |  |
| `count_pay` | enum('Y','I','N') NOT NULL |  |  |
| `WAREHOUSE_REQUEST_FOR_ID` | int(10) |  |  |
| `WAREHOUSE_REQUEST_FOR` | varchar(255) |  |  |
| `WAREHOUSE_REQUEST_COMMENT` | varchar(255) |  |  |
| `WAREHOUSE_REPORT_HR_ID` | varchar(10) |  | ผู้รายงาน |
| `WAREHOUSE_REPORT_HR_NAME` | varchar(50) |  |  |
| `WAREHOUSE_AGREE_HR_ID` | varchar(10) |  | ผู้เห็นชอบ |
| `WAREHOUSE_AGREE_HR_NAME` | varchar(50) |  |  |
| `WAREHOUSE_AGREE_HR_POSITION` | varchar(50) |  |  |
| `WAREHOUSE_AGREE_COMMENT` | varchar(255) |  |  |
| `WAREHOUSE_ACCEPT_COMMENT` | varchar(255) |  |  |
| `WAREHOUSE_ACCEPT_BY_ID` | varchar(10) |  | ผู้อนุมัติ |
| `WAREHOUSE_ACCEPT_BY_NAME` | varchar(50) |  |  |
| `WAREHOUSE_ACCEPT_BY_POSITION` | varchar(50) |  |  |
| `WAREHOUSE_ACCEPT_SAVE_HR_ID` | varchar(10) |  | ผู้ล็อกอินและกดบันทึก |
| `WAREHOUSE_ACCEPT_SAVE_HR_NAME` | varchar(50) |  |  |
| `WAREHOUSE_ACCEPT_SAVE_DATE_TIME` | datetime |  |  |
| `WAREHOUSE_ACCEPT_DATE` | date |  | วันที่เห็นชอบ |
| `WAREHOUSE_USER_CONFIRM_CHECK_ID` | varchar(10) |  | เจ้าหน้าที่พัสดุตรวจสอบ |
| `WAREHOUSE_USER_CONFIRM_CHECK_NAME` | varchar(50) |  |  |
| `WAREHOUSE_USER_CONFIRM_CHECK_DATE` | datetime |  |  |
| `WAREHOUSE_REQUEST_BUY_TYPE_ID` | varchar(10) |  |  |
| `WAREHOUSE_REQUEST_PLAN_TYPE_ID` | text |  |  |
| `reason_id` | int(10) unsigned |  |  |
| `WAREHOUSE_REQUEST_BUY_COMMENT` | varchar(100) |  |  |
| `WAREHOUSE_REQUEST_PLAN_COMMENT` | varchar(100) |  |  |
| `WAREHOUSE_REQUEST_ECT` | varchar(150) |  |  |
| `WAREHOUSE_USER_CONFIRM_CHECK_POSITION` | varchar(50) |  |  |
| `WAREHOUSE_TOP_LEADER_AC_DATE` | date |  | วันที่ผู้อำนวยการอนุมัติ |
| `WAREHOUSE_TOP_LEADER_AC_COMMENT` | varchar(255) |  |  |
| `WAREHOUSE_TOP_LEADER_AC_ID` | int(11) |  |  |
| `WAREHOUSE_TOP_LEADER_AC_NAME` | varchar(50) |  | ชื่อผู้อำนวยการที่อนุมัติ |
| `WAREHOUSE_TOP_LEADER_AC_DATE_TIME` | datetime |  |  |
| `WAREHOUSE_REQUEST_FROM` | varchar(20) |  |  |
| `WAREHOUSE_REPAIR_ID` | varchar(20) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `WAREHOUSE_HIRE_DETAIL` | varchar(255) |  |  |
| `WAREHOUSE_BUDGET_SUM` | int(10) |  |  |
| `WAREHOUSE_BUDGET_YEAR` | varchar(10) |  | ปีงบประมาณ |
| `WAREHOUSE_STORE_ID` | varchar(255) |  | คลังย่อยที่รับ |
| `WAREHOUSE_TYPE_CYCLE` | varchar(255) |  | ประเภทรอบ |
| `WAREHOUSE_INVEN_ID` | int(11) |  | เบิกจากคลังหลัก |
| `WAREHOUSE_SMALLHOS` | varchar(50) | MUL | ไอดีรพสต. |
| `WAREHOUSE_PAYDAY` | date | MUL | วันจ่ายของ |
| `CREATED_PERSON_ID` | varchar(255) |  |  |
| `printed` | enum('N','Y') NOT NULL |  |  |

---

### warehouse_request_sub

* แถว ~43,185 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Context/BackofficeContextService.php`, `Services/Ai/Modules/WarehouseAgent.php`
* Index: (WAREHOUSE_REQUEST_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `WAREHOUSE_REQUEST_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `WAREHOUSE_REQUEST_ID` | int(11) | MUL |  |
| `WAREHOUSE_REQUEST_SUB_DETAIL_ID` | varchar(255) |  |  |
| `WAREHOUSE_REQUEST_SUB_AMOUNT` | varchar(255) |  |  |
| `WAREHOUSE_REQUEST_SUB_UNIT` | varchar(11) |  |  |
| `WAREHOUSE_REQUEST_SUB_PRICE` | varchar(20) |  |  |
| `WAREHOUSE_REQUEST_SUB_SUM_PRICE` | varchar(20) |  |  |
| `WAREHOUSE_REQUEST_SUB_REMARK` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `WAREHOUSE_REQUEST_SUB_LOT` | varchar(255) |  |  |
| `WAREHOUSE_REQUEST_SUB_GEN_DATE` | date |  |  |
| `WAREHOUSE_REQUEST_SUB_EXP_DATE` | date |  |  |
| `WAREHOUSE_REQUEST_SUB_AMOUNT_PAY` | varchar(255) |  |  |
| `count_pay` | int(10) unsigned NOT NULL |  | จำนวนที่นับแล้ว |
| `RECEIVE_SUB_ID` | int(10) |  |  |

---

### warehouse_smallhos

* แถว ~13 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `WAREHOUSE_SMALLHOS_ID` | int(11) NOT NULL | PRI AI |  |
| `WAREHOUSE_SMALLHOS_CODE` | varchar(255) |  |  |
| `WAREHOUSE_SMALLHOS_NAME` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |

---

### warehouse_store

* แถว ~1,390 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`
* Index: (STORE_CODE) · (STORE_SUP_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `STORE_ID` | int(11) NOT NULL | PRI AI |  |
| `STORE_CODE` | varchar(100) | MUL |  |
| `STORE_NAME` | varchar(255) |  |  |
| `active` | enum('Y','N') NOT NULL |  |  |
| `STORE_TYPE` | int(11) |  |  |
| `STORE_TYPE_NAME` | varchar(255) |  |  |
| `STORE_UNIT` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `STORE_SUP_ID` | varchar(11) | MUL |  |
| `remaining_amount_notification_active` | enum('Y','N') NOT NULL |  |  |

---

### warehouse_store_export_sub

* แถว ~41,203 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`
* Index: (RECEIVE_SUB_ID) · (WAREHOUSE_REQUEST_CODE)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `EXPORT_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `RECEIVE_SUB_ID` | int(11) | MUL |  |
| `EXPORT_SUB_NAME` | varchar(255) |  |  |
| `EXPORT_SUB_TYPE` | int(11) |  |  |
| `EXPORT_SUB_UNIT` | varchar(255) |  |  |
| `EXPORT_SUB_AMOUNT` | varchar(255) |  |  |
| `EXPORT_SUB_PICE_UNIT` | varchar(255) |  |  |
| `EXPORT_SUB_VALUE` | varchar(255) |  |  |
| `EXPORT_SUB_LOT` | varchar(255) |  |  |
| `EXPORT_SUB_GEN_DATE` | date |  |  |
| `EXPORT_SUB_EXP_DATE` | date |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `STORE_ID` | varchar(100) |  |  |
| `EXPORT_SUB_TREASURY_ID` | int(10) |  |  |
| `EXPORT_SUB_TREASURY_NAME` | varchar(255) |  |  |
| `EXPORT_SUB_USER_ID` | int(10) |  |  |
| `WAREHOUSE_REQUEST_CODE` | varchar(255) | MUL |  |
| `WAREHOUSE_TYPE_CYCLE` | varchar(10) |  |  |

---

### warehouse_store_receive_sub

* แถว ~8,943 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`, `Services/Ai/Modules/WarehouseAgent.php`
* Index: (RECEIVE_ID) · (STORE_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `RECEIVE_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `RECEIVE_ID` | int(11) | MUL |  |
| `RECEIVE_SUB_NAME` | varchar(255) |  |  |
| `RECEIVE_SUB_TYPE` | int(11) |  |  |
| `RECEIVE_SUB_UNIT` | varchar(255) |  |  |
| `RECEIVE_SUB_AMOUNT` | varchar(255) |  |  |
| `RECEIVE_SUB_PICE_UNIT` | varchar(255) |  |  |
| `RECEIVE_SUB_VALUE` | varchar(255) |  |  |
| `RECEIVE_SUB_LOT` | varchar(255) |  |  |
| `RECEIVE_SUB_GEN_DATE` | date |  |  |
| `RECEIVE_SUB_EXP_DATE` | date |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `STORE_ID` | varchar(100) | MUL |  |

---

### warehouse_treasury

* แถว ~3,655 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `TREASURY_ID` | int(11) NOT NULL | PRI AI |  |
| `TREASURY_CODE` | varchar(100) |  |  |
| `TREASURY_NAME` | varchar(255) |  |  |
| `TREASURY_TYPE` | int(11) |  |  |
| `TREASURY_TYPE_NAME` | varchar(255) |  |  |
| `TREASURY_UNIT` | varchar(255) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `TREASURY_SUP_ID` | varchar(255) |  |  |

---

### warehouse_treasury_pay

การขอซื้อขอจ้างส่วนหัว

* แถว ~2,920 · 🫏 warehouse

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `TREASURT_PAY_ID` | int(11) NOT NULL | PRI AI |  |
| `TREASURT_PAY_CODE` | varchar(100) |  |  |
| `TREASURT_PAY_DATE` | date |  |  |
| `TREASURT_PAY_COMMENT` | varchar(255) |  |  |
| `TREASURT_PAY_SAVE_HR_ID` | int(11) |  | ผู้รายงาน |
| `TREASURT_PAY_SAVE_HR_NAME` | varchar(100) |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `TREASURT_PAY_REQUEST_HR_ID` | int(11) |  | ผู้เบิกวัสดุ |
| `TREASURT_PAY_REQUEST_HR_NAME` | varchar(100) |  |  |
| `TREASURT_PAY_NAME` | varchar(255) |  |  |
| `TREASURT_PAY_REQUEST_SUB_SUB_ID` | int(11) |  |  |
| `REPAIR_ID` | varchar(50) |  |  |
| `TREASURT_PAY_REQUEST_OBJ` | varchar(100) |  |  |
| `objective_text` | text |  |  |
| `TREASURE_PAYER_HR_ID` | varchar(100) |  |  |
| `TREASURE_PAYER_HR_NAME` | varchar(255) |  |  |

---

### warehouse_treasury_receive_sub

* แถว ~38,256 · 🫏 warehouse
* ใช้ใน: `Http/Controllers/Backoffice/WarehouseController.php`
* Index: (TREASURY_RECEIVE_SUB_ID) · (TREASURY_ID)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `TREASURY_RECEIVE_SUB_ID` | int(11) NOT NULL | PRI AI |  |
| `TREASURY_RECEIVE_ID` | int(11) |  |  |
| `TREASURY_RECEIVE_SUB_NAME` | varchar(255) |  |  |
| `TREASURY_RECEIVE_SUB_TYPE` | int(11) |  |  |
| `TREASURY_RECEIVE_SUB_UNIT` | varchar(255) |  |  |
| `TREASURY_RECEIVE_SUB_AMOUNT` | varchar(255) |  |  |
| `TREASURY_RECEIVE_SUB_PICE_UNIT` | varchar(255) |  |  |
| `TREASURY_RECEIVE_SUB_VALUE` | varchar(255) |  |  |
| `TREASURY_RECEIVE_SUB_LOT` | varchar(255) |  |  |
| `TREASURY_RECEIVE_SUB_GEN_DATE` | date |  |  |
| `TREASURY_RECEIVE_SUB_EXP_DATE` | date |  |  |
| `updated_at` | datetime |  |  |
| `created_at` | datetime |  |  |
| `TREASURY_ID` | varchar(100) | MUL |  |
| `WAREHOUSE_REQUEST_SUB_ID` | int(11) |  |  |
