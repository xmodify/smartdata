# แผนผังความสัมพันธ์ตาราง Backoffice

> **ฐานข้อมูล:** ระบบ Backoffice ของโรงพยาบาล (connection `backoffice`) · ใช้ใน 11 ไฟล์ · ตรวจกับฐานจริงบนเครื่องพัฒนาเมื่อ 4 ธ.ค. 2569
> **การเขียนข้อมูล:** โค้ดปัจจุบันอ่านอย่างเดียว — ข้อมูลที่ SmartData สร้างเอง (เช่น RCA, สวัสดิการ) เก็บในฐาน `smartdata` แล้วอ้างอิงกลับด้วยรหัส
> **ชื่อคอลัมน์:** ฐานนี้ใช้ตัวพิมพ์ใหญ่ เช่น `HR_CID`, `RISKREP_ID` (MySQL ไม่แยกตัวพิมพ์ในชื่อคอลัมน์ เอกสารนี้เขียนเป็นตัวเล็ก)

## การเชื่อมกับฐานอื่น

* `hrd_person.HR_CID` (เลขบัตรประชาชน) = `smartdata.users.username` — ผู้ใช้ SmartData ผูกกับบุคลากรด้วย CID
* `hrd_person.HR_CID` = `smartdata.welfare_*.{borrower_cid, requester_cid, recipient_cid, cid}` — สวัสดิการอ้างอิงบุคลากรด้วย CID
* `risk_rep.RISKREP_ID` = `smartdata.root_cause_analyses.incident_id` — การวิเคราะห์ RCA ของอุบัติการณ์
* `budget_year` มีทั้งใน backoffice และ smartdata (smartdata ซิงก์จาก `budget_year_seeds.json`) — `IncidentController` อ่านจาก backoffice ส่วนหน้าอื่นอ่านจาก smartdata

## ⚠ จุดที่โค้ดตีความไม่ตรงกัน (ควรตรวจก่อนใช้)

* `risk_rep.riskrep_department_sub` — `IncidentController` JOIN กับ `hrd_department_sub_sub.hr_department_sub_sub_id` แต่ `BackofficeContextService` JOIN กับ `hrd_department_sub.hr_department_sub_id` และ `risk_rep_department_sub.risk_rep_department_subid`
* ตำแหน่งที่เกิดเหตุ — `IncidentController` ใช้ `risk_rep.riskrep_local` แต่ `BackofficeContextService` ใช้ `risk_rep.riskrep_location_id` (ทั้งสองคอลัมน์มีอยู่จริง) JOIN กับ `risk_rep_location.risk_location_id`

---

## 1. บุคลากร (HRD)
ข้อมูลบุคลากร โครงสร้างหน่วยงาน ตำแหน่ง — ใช้ร่วมกับการค้นหาเจ้าหน้าที่ (`StaffSearchService`) และผูกผู้ใช้ SmartData ผ่าน `HR_CID`

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `hrd_department` | กลุ่มงาน | `BackofficeContextService`, `HrdController`, `SalaryController`, `StaffSearchService` |
| `hrd_department_sub` | หน่วยงาน/ฝ่าย | `BackofficeContextService`, `HrdAlertController`, `HrdController`, `SalaryController` |
| `hrd_department_sub_sub` | ข้อมูลหน่วยงานซึ่งจะใช้เป็นหน่วยเบิกของงานพัสดุด้วย | `AssetController`, `HrdAlertController`, `HrdController`, `IncidentController`, `SalaryController` +3 |
| `hrd_person` | ข้อมูลบุคลากร | `AssetController`, `HrdAlertController`, `HrdController`, `RegisterController`, `SalaryController` +4 |
| `hrd_person_type` | ประเภทบุคลากร ลูกจ้าง ข้าราชการ | `HrdController`, `SalaryController` |
| `hrd_position` | เก็บข้อมูลตำแหน่งบุคลากร | `HrdController` |
| `hrd_prefix` | เก็บข้อมูลคำนำหน้าชื่อ | `HrdAlertController`, `HrdController`, `SalaryController`, `StaffSearchService`, `StructureController` +2 |
| `hrd_status` | สถานะการทำงาน | `HrdController` |

### ความสัมพันธ์ที่โค้ดใช้
* `hrd_person.hr_prefix_id` = `hrd_prefix.hr_prefix_id` — `HrdAlertController`, `HrdController`, `SalaryController`, `StaffSearchService` +3
* `asset_article.dep_id` = `hrd_department_sub_sub.hr_department_sub_sub_id` — `AssetController`
* `asset_article.person_id` = `hrd_person.id` — `AssetController`
* `hrd_person.hr_person_type_id` = `hrd_person_type.hr_person_type_id` — `HrdController`, `SalaryController`
* `hrd_department.hr_department_id` = `hrd_person.hr_department_id` — `HrdController`, `SalaryController`, `StaffSearchService`
* `hrd_department_sub_sub.hr_department_sub_sub_id` = `hrd_person.hr_department_sub_sub_id` — `HrdAlertController`, `HrdController`, `SalaryController`, `StaffSearchService` +2
* `hrd_department_sub.hr_department_sub_id` = `hrd_department_sub_sub.hr_department_sub_id` — `HrdAlertController`, `HrdController`, `SalaryController`
* `hrd_person.hr_status_id` = `hrd_status.hr_status_id` — `HrdController`
* `hrd_person.hr_position_id` = `hrd_position.hr_position_id` — `HrdController`
* `checkin_shift_summary.user_id` = `hrd_person.id` — `HrdController`
* `hrd_department_sub_sub.hr_department_sub_sub_id` = `risk_rep.riskrep_department_sub` — `IncidentController`
* `hrd_department_sub_sub.hr_department_sub_sub_id` = `warehouse_request.warehouse_dep_sub_sub_id` — `WarehouseController`
* `medicine_inventory.id` = `medicine_warehouse_request.treasury_id` — `WarehouseController` (ห้าม JOIN `treasury_id` กับ `hrd_department_sub_sub` เพราะ ID ชนกัน: `type='S'` → `ref_id = warehouse_smallhos.WAREHOUSE_SMALLHOS_ID`, `type='H'` → `ref_id = hrd_department_sub_sub.HR_DEPARTMENT_SUB_SUB_ID`)
* `hrd_person.id` = `medicine_warehouse_request.created_by` — `WarehouseController`
* `hrd_person.id` = `medicine_warehouse_request.request_by` — `WarehouseController`
* `medicine_inventory.id` = `medicine_warehouse_export.treasury_id` — `WarehouseController`
* `hrd_department_sub.hr_department_sub_id` = `risk_rep.riskrep_department_sub` — `BackofficeContextService`

---

## 2. ลงเวลาปฏิบัติงาน (Check-in)
เครื่องสแกนลายนิ้วมือ เวร และสรุปการลงเวลา

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `checkin_device_setting` | - | `HrdController` |
| `checkin_device_time_attendance` | - | `HrdController` |
| `checkin_shift_summary` | - | `HrdController` |
| `map_user_hr_scan` | - | `HrdController` |
| `operate_job` | - | `HrdController` |

### ความสัมพันธ์ที่โค้ดใช้
* `checkin_shift_summary.user_id` = `hrd_person.id` — `HrdController`
* `checkin_shift_summary.shift_id` = `operate_job.operate_job_id` — `HrdController`
* `checkin_device_setting.id` = `checkin_device_time_attendance.device_id` — `HrdController`
* `checkin_device_time_attendance.user_id` = `map_user_hr_scan.hr_scan_id` — `HrdController`

---

## 3. เงินเดือน (Salary)
รายการรับ-จ่ายเงินเดือนตามประเภทบุคลากร

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `salary_all` | รายการรับตามประเภทบุคลากร | `SalaryController` |
| `salary_all_pay` | รายการรับตามประเภทบุคลากร | `SalaryController` |
| `salary_all_receive` | รายการรับตามประเภทบุคลากร | `SalaryController` |

### ความสัมพันธ์ที่โค้ดใช้
* `salary_all.salaryall_id` = `salary_all_receive.salaryall_id` — `SalaryController`

---

## 4. พัสดุและครุภัณฑ์ (Asset & Supplies)
ทะเบียนครุภัณฑ์ พัสดุหลัก ยี่ห้อ รุ่น ผู้ขาย งบประมาณ ค่าเสื่อม

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `asset_article` | เก็บข้อมูลครุภัณฑ์โรงพยาบาล | `AssetController`, `BackofficeContextService` |
| `asset_care_list` | วิธีปฏิบัติต่อเครื่องแต่ละเครื่อง | `AssetController` |
| `asset_status` | สถานะ | `AssetController`, `BackofficeContextService` |
| `supplies` | ข้อมูลพัสดุหลักทั้งหมดเป็นตัวต้นหลัก | `AssetController`, `BackofficeContextService`, `WarehouseController` |
| `supplies_brand` | เก็บข้อมูลยี่ห้อ | `AssetController` |
| `supplies_budget` | งบประมาณที่ใช้ | `AssetController` |
| `supplies_buy` | ประเภทการซื้อจ้าง | `AssetController` |
| `supplies_decline` | อัตราค่าเสื่อมราคา | `AssetController`, `BackofficeContextService` |
| `supplies_model` | ข้อมูลรุ่นของครุภัณฑ์ | `AssetController` |
| `supplies_type` | ประเภทพัสดุ | `BackofficeContextService` |
| `supplies_unit` | - | `WarehouseController` |
| `supplies_vendor` | - | `AssetController` |

### ความสัมพันธ์ที่โค้ดใช้
* `asset_article.decline_id` = `supplies_decline.decline_id` — `AssetController`
* `asset_article.sup_fsn` = `supplies.sup_fsn_num` — `AssetController`
* `asset_article.brand_id` = `supplies_brand.brand_id` — `AssetController`
* `asset_article.model_id` = `supplies_model.model_id` — `AssetController`
* `asset_article.vendor_id` = `supplies_vendor.vendor_id` — `AssetController`
* `asset_article.buy_id` = `supplies_buy.buy_id` — `AssetController`
* `asset_article.budget_id` = `supplies_budget.budget_id` — `AssetController`
* `asset_article.dep_id` = `hrd_department_sub_sub.hr_department_sub_sub_id` — `AssetController`
* `asset_article.person_id` = `hrd_person.id` — `AssetController`
* `asset_article.status_id` = `asset_status.status_id` — `AssetController`
* `asset_article.article_id` = `asset_care_list.article_id` — `AssetController`
* `supplies.id` = `warehouse_request_sub.warehouse_request_sub_detail_id` — `BackofficeContextService`, `WarehouseController`
* `supplies.sup_unit_id` = `supplies_unit.sup_unit_id` — `WarehouseController`
* `supplies.id` = `warehouse_store.store_sup_id` — `WarehouseController`
* `supplies.sup_type_id` = `supplies_type.sup_type_id` — `BackofficeContextService`

---

## 5. คลังพัสดุ (Warehouse)
ขอเบิก/รับเข้า/จ่ายออกพัสดุของหน่วยงาน

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `warehouse_check_receive` | - | `WarehouseController` |
| `warehouse_check_receive_sub` | - | `WarehouseController` |
| `warehouse_request` | การขอซื้อขอจ้างส่วนหัว | `BackofficeContextService`, `WarehouseController` |
| `warehouse_request_sub` | - | `BackofficeContextService`, `WarehouseController` |
| `warehouse_smallhos` | - | `WarehouseController` |
| `warehouse_store` | - | `WarehouseController` |
| `warehouse_store_export_sub` | - | `WarehouseController` |
| `warehouse_store_receive_sub` | - | `WarehouseController` |
| `warehouse_treasury` | - | `WarehouseController` |
| `warehouse_treasury_receive_sub` | - | `WarehouseController` |

### ความสัมพันธ์ที่โค้ดใช้
* `warehouse_request.warehouse_id` = `warehouse_request_sub.warehouse_request_id` — `BackofficeContextService`, `WarehouseController`
* `hrd_department_sub_sub.hr_department_sub_sub_id` = `warehouse_request.warehouse_dep_sub_sub_id` — `WarehouseController`
* `warehouse_request.warehouse_smallhos` = `warehouse_smallhos.warehouse_smallhos_id` — `WarehouseController`
* `supplies.id` = `warehouse_request_sub.warehouse_request_sub_detail_id` — `BackofficeContextService`, `WarehouseController`
* `supplies.id` = `warehouse_store.store_sup_id` — `WarehouseController`
* `warehouse_treasury.treasury_id` = `warehouse_treasury_receive_sub.treasury_id` — `WarehouseController`

---

## 6. คลังยาและเวชภัณฑ์ (Medicine Warehouse)
คลังยา รับเข้า เบิกจ่าย

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `medicine_distributor` | - | `WarehouseController` |
| `medicine_drug` | - | `WarehouseController` |
| `medicine_inventory` | คลังย่อย / หน่วยเบิกเวชภัณฑ์ (`type='H'` = หน่วยงาน รพ., `type='S'` = รพ.สต./เครือข่าย) | `WarehouseController` |
| `medicine_unit_name` | - | `WarehouseController` |
| `medicine_warehouse` | - | `WarehouseController` |
| `medicine_warehouse_export` | - | `WarehouseController` |
| `medicine_warehouse_items` | - | `WarehouseController` |
| `medicine_warehouse_receive` | - | `WarehouseController` |
| `medicine_warehouse_receive_list` | - | `WarehouseController` |
| `medicine_warehouse_request` | - | `WarehouseController` |
| `medicine_warehouse_request_list` | - | `WarehouseController` |

### ความสัมพันธ์ที่โค้ดใช้
* `medicine_warehouse_request.id` = `medicine_warehouse_request_list.request_id` — `WarehouseController`
* `medicine_drug.id` = `medicine_warehouse_request_list.medicine_id` — `WarehouseController`
* `medicine_inventory.id` = `medicine_warehouse_request.treasury_id` — `WarehouseController` (เมื่อ `type='S'`: `medicine_inventory.ref_id` = `warehouse_smallhos.WAREHOUSE_SMALLHOS_ID`; เมื่อ `type='H'`: `medicine_inventory.ref_id` = `hrd_department_sub_sub.HR_DEPARTMENT_SUB_SUB_ID`)
* `hrd_person.id` = `medicine_warehouse_request.created_by` — `WarehouseController`
* `medicine_warehouse.id` = `medicine_warehouse_request.warehouse_id` — `WarehouseController`
* `medicine_drug.med_warehouse_id` = `medicine_warehouse.id` — `WarehouseController`
* `hrd_person.id` = `medicine_warehouse_request.request_by` — `WarehouseController`
* `medicine_inventory.id` = `medicine_warehouse_export.treasury_id` — `WarehouseController`
* `medicine_warehouse_items.ref_id` = `medicine_warehouse_receive_list.id` — `WarehouseController`

---

## 7. ความเสี่ยงและอุบัติการณ์ (Risk / Incident)
รายงานอุบัติการณ์ ระดับความรุนแรง โปรแกรมความเสี่ยง การทบทวน — RCA บันทึกใน SmartData (`root_cause_analyses.incident_id` = `risk_rep.RISKREP_ID`)

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `risk_recheck` | - | `IncidentController` |
| `risk_rep` | - | `BackofficeContextService`, `IncidentController` |
| `risk_rep_department_sub` | - | `BackofficeContextService` |
| `risk_rep_items` | - | `IncidentController` |
| `risk_rep_level` | - | `BackofficeContextService`, `IncidentController` |
| `risk_rep_location` | - | `BackofficeContextService`, `IncidentController` |
| `risk_rep_program` | - | `BackofficeContextService`, `IncidentController` |
| `risk_rep_program_sub` | - | `IncidentController` |
| `risk_rep_program_subsub` | - | `IncidentController` |
| `risk_setupincidence_usereffect` | - | `IncidentController` |

### ความสัมพันธ์ที่โค้ดใช้
* `risk_rep.risk_repprogramsub_id` = `risk_rep_program_sub.risk_repprogramsub_id` — `IncidentController`
* `risk_rep.riskrep_level` = `risk_rep_level.risk_rep_level_id` — `BackofficeContextService`, `IncidentController`
* `risk_rep.risk_repprogram_id` = `risk_rep_program.risk_repprogram_id` — `BackofficeContextService`, `IncidentController`
* `risk_rep.risk_repitems_id` = `risk_rep_items.risk_repitems_id` — `IncidentController`
* `risk_rep.risk_rep_effect` = `risk_setupincidence_usereffect.incedence_usereffect_id` — `IncidentController`
* `risk_rep.riskrep_local` = `risk_rep_location.risk_location_id` — `IncidentController`
* `risk_rep.risk_repprogramsubsub_id` = `risk_rep_program_subsub.risk_repprogramsubsub_id` — `IncidentController`
* `risk_recheck.risk_recheck_riskid` = `risk_rep.riskrep_id` — `IncidentController`
* `hrd_department_sub_sub.hr_department_sub_sub_id` = `risk_rep.riskrep_department_sub` — `IncidentController`
* `risk_rep.riskrep_department_sub` = `risk_rep_department_sub.risk_rep_department_subid` — `BackofficeContextService`
* `hrd_department_sub.hr_department_sub_id` = `risk_rep.riskrep_department_sub` — `BackofficeContextService`
* `risk_rep.riskrep_location_id` = `risk_rep_location.risk_location_id` — `BackofficeContextService`

---

## 8. อื่นๆ

### ตาราง
| ตาราง | คำอธิบาย (จาก comment ในฐาน) | ไฟล์ที่ใช้ |
|---|---|---|
| `budget_year` | - | `IncidentController` |
| `users` | - | `WarehouseController` |

