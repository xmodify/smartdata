# แผนผังความสัมพันธ์ตาราง HOSxP (Extracted from Project Queries)

> **ฐานข้อมูล:** HOSxP XE (connection `hosxp` = Slave, **อ่านอย่างเดียว**) · ตรวจคอลัมน์ทุกรายการกับฐานจริงบนเครื่องพัฒนาเมื่อ 1 ม.ค. 2570
> **ข้อควรระวัง:** คอลัมน์ต่างกันตามเวอร์ชัน HOSxP — ใช้ `SHOW COLUMNS` ก่อนใช้คอลัมน์ใหม่ · ห้าม SELECT `cid` / เบอร์โทร / ที่อยู่ผู้ป่วย
> **คอลัมน์ `vn` ที่เก็บ AN:** `referout.vn`, `lab_head.vn` ใช้เก็บ AN ในกรณีผู้ป่วยใน (JOIN `ipt.an` / `an_stat.an` ได้)
> **ตัวอย่างคิวรีพร้อมใช้:** `database/docs/hosxp_queries/`

เอกสารฉบับนี้ทำการถอดความสัมพันธ์ของตารางฐานข้อมูล HOSxP (Database Relations) จาก SQL Queries ที่เขียนใช้อยู่ใน Controller ต่างๆ ของระบบ ณ ปัจจุบัน เพื่อใช้เป็นแผนที่นำทางสำหรับ AI และนักพัฒนาในการสร้างคิวรี่และรายงานใหม่ได้อย่างแม่นยำ

---

## 1. กลุ่มระบบผู้ป่วยนอก (OPD & Diagnosis & Death)
ดึงและวิเคราะห์จาก: `OpdController`, `DiagnosisController`, `DeathController`

### ความสัมพันธ์หลัก:
* **`ovst` (ทะเบียนผู้ป่วยนอก)**
  * `ovst.hn` -> `patient.hn` (ข้อมูลทะเบียนประวัติผู้ป่วย)
  * `ovst.vn` -> `vn_stat.vn` (ข้อมูลสรุปภาพรวมราย Visit - OPD)
  * `ovst.vn` -> `opdscreen.vn` (ข้อมูลสัญญาณชีพ/ซักประวัติคัดกรอง)
  * `ovst.pttype` -> `pttype.pttype` (สิทธิการรักษาราย Visit)
  * `ovst.vn` -> `visit_pttype.vn` (สิทธิการรักษาย่อยเพิ่มเติม)
  * `ovst.vn` -> `referout.vn` (ส่งต่อผู้ป่วยนอก)
  * `ovst.ovstist` -> `ovstist.ovstist` (สถานะการมาตรวจ)

* **`vn_stat` (ตารางสรุปบริการผู้ป่วยนอก)**
  * `vn_stat.dx_doctor` -> `doctor.code` (แพทย์ผู้วินิจฉัยโรคหลัก)
  * `vn_stat.spclty` -> `spclty.spclty` (แผนกเฉพาะทางหลัก)
  * `vn_stat.vn` -> `opitemrece.vn` (รายการค่าใช้จ่าย/ยาผู้ป่วยนอก)

* **`death` (ทะเบียนผู้เสียชีวิต)**
  * `death.hn` -> `patient.hn` (ข้อมูลประวัติผู้ป่วย)
  * `death.death_cause` -> `rpt_504_name.id` (กลุ่มสาเหตุการเสียชีวิต)
  * `death.death_diag_1` -> `icd101.code` (รหัสโรคสาเหตุการตายหลัก ICD-10)

---

## 2. กลุ่มระบบผู้ป่วยใน & ICU (IPD & ICU)
ดึงและวิเคราะห์จาก: `IpdController`, `IcuController`

### ความสัมพันธ์หลัก:
* **`ipt` (ทะเบียนรับผู้ป่วยใน / Admit)**
  * `ipt.an` -> `an_stat.an` (ตารางสรุปภาพรวมผู้ป่วยใน)
  * `ipt.hn` -> `patient.hn` (ข้อมูลทะเบียนประวัติผู้ป่วย)
  * `ipt.ward` -> `ward.ward` (รหัสหอผู้ป่วยปัจจุบัน/จำหน่าย)
  * `ipt.dchstts` -> `dchstts.dchstts` (สถานะจำหน่ายจำหน่าย เช่น ดีขึ้น, ไม่ดีขึ้น)
  * `ipt.dchtype` -> `dchtype.dchtype` (ประเภทจำหน่าย เช่น แพทย์อนุญาต, ส่งต่อ)
  * `ipt.dch_doctor` -> `doctor.code` (แพทย์ผู้สั่งจำหน่ายจำหน่าย)
  * `ipt.pttype` -> `pttype.pttype` (สิทธิการรักษาราย Admit)
  * `ipt.an` -> `iptbedmove.an` (ประวัติการย้ายเตียง/วอร์ด)

* **`an_stat` (ตารางสรุปบริการผู้ป่วยใน)**
  * `an_stat.dx_doctor` -> `doctor.code` (แพทย์ผู้รักษาสรุปโรคหลัก)
  * `an_stat.an` -> `iptdiag.an` (รหัสโรคผู้ป่วยในราย AN)
  * `an_stat.an` -> `opitemrece.an` (รายการค่าใช้จ่าย/ยาผู้ป่วยใน)
  * `an_stat.an` -> `iptoprt.an` (รหัสหัตถการผู้ป่วยในราย AN / เก็บรหัส ICD-9)


---

## 3. กลุ่มระบบอุบัติเหตุ-ฉุกเฉิน (ER)
ดึงและวิเคราะห์จาก: `ErController`

### ความสัมพันธ์หลัก:
* **`er_regist` (ทะเบียนบริการฉุกเฉิน)**
  * `er_regist.vn` -> `ovst.vn` (เชื่อมโยงกับการเข้าตรวจ OPD หลัก)
  * `er_regist.er_emergency_type` -> `er_emergency_type.er_emergency_type` (ประเภทความรุนแรง 5 ระดับ)

---

## 4. กลุ่มระบบส่งต่อผู้ป่วย (Refer Out / In)
ดึงและวิเคราะห์จาก: `ReferController`

### ความสัมพันธ์หลัก:
* **`referout` (ส่งต่อผู้ป่วยไปโรงพยาบาลอื่น)**
  * `referout.hn` -> `patient.hn` (ข้อมูลทะเบียนประวัติผู้ป่วย)
  * `referout.refer_hospcode` -> `hospcode.hospcode` (รหัสสถานพยาบาลปลายทาง)
  * `referout.refer_cause` -> `refer_cause.id` (สาเหตุการส่งต่อ)
  * `referout.vn` -> `vn_stat.vn` (ข้อมูลสรุปบริการผู้ป่วยนอก)
  * `referout.spclty` -> `spclty.spclty` (แผนกเฉพาะทางที่ส่ง)

---

## 5. กลุ่มระบบยาและเวชภัณฑ์ (Pharmacy & Items)
ดึงและวิเคราะห์จาก: `PharController`, `PhysicController`, `DentController`

### ความสัมพันธ์หลัก:
* **`opitemrece` (รายการเวชภัณฑ์/ยา/ค่าบริการที่จ่าย)**
  * `opitemrece.vn` หรือ `opitemrece.an` -> เชื่อมกับ Visit / Admit
  * `opitemrece.icode` -> `drugitems.icode` (ทะเบียนยารักษา - ในกรณีเป็นยา)
  * `opitemrece.icode` -> `nondrugitems.icode` (ทะเบียนเวชภัณฑ์มิใช่ยา/ค่าบริการ/หัตถการ - ในกรณีไม่ใช่ยา)
  * `opitemrece.income` -> `income.income` (หมวดหมู่รายได้หลักทางบัญชีโรงพยาบาล)
  * `opitemrece.pttype` -> `pttype.pttype` (สิทธิการรักษาของรายการนั้น ๆ)
  * `opitemrece.drugusage` -> `drugusage.drugusage` (เชื่อมโยงเพื่อดึงวิธีใช้ยา/คำเตือนการใช้ยา)

* **`drugusage` (ตาราง lookup วิธีการใช้ยา - Drug Usage Instructions)**
  * `drugusage` (รหัสวิธีใช้ยา เช่น `0001`)
  * `name1`, `name2`, `name3` (รายละเอียดวิธีใช้ยาภาษาไทยบรรทัดที่ 1, 2, 3 เช่น "รับประทานครั้งละ 1 เม็ด", "วันละ 3 ครั้ง หลังอาหาร เช้า กลางวัน เย็น")
  * `ename1`, `ename2` (รายละเอียดวิธีใช้ยาภาษาอังกฤษ)

---

## 6. กลุ่มงานโรคเรื้อรัง (NCD / Chronic Diseases)
ดึงและวิเคราะห์จากตารางในฐานข้อมูล HOSxP:
* **`clinicmember` (สมาชิกคลินิกโรคเรื้อรัง)**
  * `clinicmember.hn` -> `patient.hn` (ประวัติทะเบียนผู้ป่วย)
  * `clinicmember.clinic` -> `clinic.clinic` (ตาราง lookup ชื่อคลินิกเรื้อรัง เช่น DM เบาหวาน, HT ความดัน)

---

## 7. กลุ่มงานนัดหมายผู้ป่วย (Appointments)
ดึงและวิเคราะห์จากตารางในฐานข้อมูล HOSxP:
* **`oapp` (ตารางการนัดตรวจผู้ป่วยนอก)**
  * `oapp.hn` -> `patient.hn` (ประวัติทะเบียนผู้ป่วย)
  * `oapp.vn` -> `ovst.vn` (รหัส Visit เดิมที่สั่งนัดตรวจครั้งถัดไป)
  * `oapp.spclty` -> `spclty.spclty` (แผนกเฉพาะทางที่สั่งนัดตรวจ)
  * `oapp.depcode` -> `kskdepartment.depcode` (ห้องตรวจ/จุดบริการที่นัดหมายตรวจ)
  * `oapp.doctor` -> `doctor.code` (รหัสแพทย์ผู้นัดตรวจ)

---

## 8. กลุ่มงานประวัติแพ้ยา (Drug Allergies)
ดึงและวิเคราะห์จากตารางในฐานข้อมูล HOSxP:
* **`opd_allergy` (ประวัติแพ้ยาผู้ป่วย)**
  * `opd_allergy.hn` -> `patient.hn` (ประวัติทะเบียนผู้ป่วย)
  * `opd_allergy.agent` -> มักใช้เชื่อมเพื่อดูชื่อสารเคมีหรือตัวยาที่แพ้กับ `drugitems` หรือระบุเป็นข้อความโดยตรง

---

## 9. กลุ่มงานรังสีและชันสูตร (Lab & X-Ray)
ดึงและวิเคราะห์จากตารางในฐานข้อมูล HOSxP:
* **`lab_head` (ตารางหัวใบสั่งแล็บ)**
  * `lab_head.vn` -> `ovst.vn` (ในกรณีตรวจ OPD)
  * `lab_head.vn` -> `ipt.an` (กรณีตรวจ IPD — `lab_head.vn` เก็บค่า AN)
  * `lab_head.hn` -> `patient.hn`
  * `lab_head.doctor_code` -> `doctor.code` (แพทย์สั่งตรวจแล็บ)
  * `lab_head.lab_order_number` -> `lab_order.lab_order_number` (เชื่อมโยงไปผลตรวจแล็บรายตัว)

* **`lab_order` (ตารางผลแล็บรายรายการ)**
  * `lab_order.lab_items_code` -> `lab_items.lab_items_code` (ตาราง Lookup รหัสรายการตรวจวิเคราะห์แล็บ)

* **`xray_report` (ตารางผลอ่านเอกซเรย์)**
  * `xray_report.vn` -> `ovst.vn` หรือ `xray_report.an` -> `ipt.an`
  * `xray_report.hn` -> `patient.hn`
  * `xray_report.xray_items_code` -> `xray_items.xray_items_code` (ตาราง Lookup รหัสรายการรังสีรักษา)

---

## 10. กลุ่มงานเวชระเบียน (Medical Record Audit & Coding)
ดึงและวิเคราะห์ตารางที่เกี่ยวข้องกับการบันทึกและตรวจสอบการรหัสโรค/รหัสหัตถการทางการแพทย์:

### ความสัมพันธ์หลัก:
* **`ovstdiag` (ตารางการให้รหัสวินิจฉัยโรคสำหรับผู้ป่วยนอก - OPD Diagnosis)**
  * `ovstdiag.vn` -> `ovst.vn` (เชื่อมโยงกับ Visit การมารับบริการผู้ป่วยนอก)
  * `ovstdiag.hn` -> `patient.hn` (เชื่อมทะเบียนประวัติผู้ป่วย)
  * `ovstdiag.icd10` -> `icd101.code` (เชื่อมตารางรหัสและชื่อโรค ICD-10)
  * `ovstdiag.diagtype` -> `diagtype.diagtype` (ประเภทการวินิจฉัย เช่น Principal Diagnosis, Comorbidity, External Cause)
  * `ovstdiag.doctor` -> `doctor.code` (รหัสแพทย์ผู้วินิจฉัย)

* **`iptdiag` (ตารางการให้รหัสวินิจฉัยโรคสำหรับผู้ป่วยใน - IPD Diagnosis)**
  * `iptdiag.an` -> `ipt.an` (เชื่อมโยงกับการครองเตียง/Admit ผู้ป่วยใน)
  * `iptdiag.hn` -> `patient.hn` (เชื่อมทะเบียนประวัติผู้ป่วย)
  * `iptdiag.icd10` -> `icd101.code` (เชื่อมตารางรหัสและชื่อโรค ICD-10)
  * `iptdiag.diagtype` -> `diagtype.diagtype` (ประเภทการวินิจฉัย เช่น Principal Diagnosis, Comorbidity)
  * `iptdiag.doctor` -> `doctor.code` (รหัสแพทย์ผู้วินิจฉัย)

* **`iptoprt` (ตารางการให้รหัสหัตถการ/ผ่าตัดสำหรับผู้ป่วยใน - IPD Procedures)**
  * `iptoprt.an` -> `ipt.an` (เชื่อมโยงกับการครองเตียง/Admit ผู้ป่วยใน)
  * `iptoprt.icd9` -> `icd9cm1.code` (เชื่อมตารางรหัสหัตถการผ่าตัด ICD-9-CM)
  * `iptoprt.doctor` -> `doctor.code` (แพทย์ผู้ทำหัตถการ)

* **`doctor_operation` (ตารางการผ่าตัด/หัตถการทั่วไปหรือผู้ป่วยนอก - General/OPD Operation)**
  * `doctor_operation.vn` -> `ovst.vn` (เชื่อมโยงกับ Visit การมารับบริการผู้ป่วยนอก)
  * `doctor_operation.icd9` -> `icd9cm1.code` (เชื่อมตารางรหัสหัตถการผ่าตัด ICD-9-CM)
  * `doctor_operation.doctor` -> `doctor.code` (แพทย์ผู้ผ่าตัด/ทำหัตถการ)

* **`er_regist_oper` (ตารางหัตถการห้องฉุกเฉิน - ER Procedures)**
  * `er_regist_oper.vn` -> `ovst.vn` หรือ `er_regist.vn` (เชื่อมโยงกับ Visit ห้องฉุกเฉิน)
  * `er_regist_oper.er_oper_code` -> `er_oper_code.er_oper_code` (เชื่อมตารางรหัสหัตถการ ER ซึ่งเก็บรหัส ICD-9 ในคอลัมน์ `icd9cm`)
  * `er_regist_oper.doctor` -> `doctor.code` (แพทย์ผู้ทำหัตถการ)

### ตาราง Lookup สำคัญด้านการให้รหัสโรคและรหัสหัตถการ (Coding Lookups):
* **`icd101` (ตารางรหัสโรคมาตรฐานสากล ICD-10)**
  * `code` (รหัสโรค เช่น `E11.9`, `I10`)
  * `name` (ชื่อโรคภาษาอังกฤษ)
  * `tname` (ชื่อโรคภาษาไทย)
  * `ipd_valid` (ใช้ตรวจสอบว่าเหมาะสำหรับการให้รหัสผู้ป่วยในหรือไม่)
  * `active_status` (สถานะการใช้งาน)

* **`icd9cm1` (ตารางรหัสหัตถการและการผ่าตัดมาตรฐานสากล ICD-9-CM)**
  * `code` (รหัสหัตถการ เช่น `38.93`, `47.09`)
  * `name` (ชื่อหัตถการภาษาอังกฤษ)
  * `active_status` (สถานะการใช้งาน)

* **`diagtype` (ตารางประเภทการวินิจฉัยโรค - Diagnosis Type)**
  * `diagtype` (รหัสประเภทการวินิจฉัย)
    * `01` = Principal Diagnosis (การวินิจฉัยโรคหลัก)
    * `02` = Secondary Diagnosis (การวินิจฉัยโรคร่วม / Comorbidity)
    * `03` = Complication (โรคแทรกซ้อน)
    * `04` = Other Diagnosis (โรคอื่น ๆ)
    * `05` = External Cause of Injury (สาเหตุภายนอกของการบาดเจ็บ เช่น อุบัติเหตุทางถนน)
  * `name` (ชื่อประเภทการวินิจฉัย)
  * `nhso_code` (รหัสสำหรับส่งออก สปสช.)

---

## 11. กลุ่มงานข้อมูลพื้นฐานและข้อมูลประชากรศาสตร์ (Demographics & Administrative Lookups)
ตารางหลักที่ใช้จัดเก็บประวัติข้อมูลประชากรศาสตร์ของผู้ป่วย และสิทธิ์การใช้งานของบุคลากรภายในโรงพยาบาล (ที่มักถูกเรียกใช้งานบ่อยในการออกรายงานเพื่อกรองหรือแสดงข้อมูลผู้ใช้):

### ความสัมพันธ์หลัก:
* **`iptadm` (ตารางบันทึกการครองเตียงและค่าเตียงรายวันของผู้ป่วยใน - IPD Admission Details)**
  * `iptadm.an` -> `ipt.an` (เชื่อมโยงกับการสั่ง Admit)
  * `iptadm.admday` (จำนวนวันนอนโรงพยาบาล)
  * `iptadm.rate` (อัตราค่าห้อง/ค่าเตียง)

* **`ptcardno` (ตารางจัดเก็บเลขที่บัตรต่าง ๆ ของผู้ป่วย - Patient Card Numbers)**
  * `ptcardno.hn` -> `patient.hn` (เชื่อมข้อมูลประวัติผู้ป่วย)
  * `ptcardno.cardtype` (ประเภทบัตร เช่น บัตรประชาชน, บัตรโรงพยาบาล)
  * `ptcardno.cardno` (หมายเลขบัตร)

### ตาราง Lookup ข้อมูลพื้นฐานผู้ป่วย (Patient Lookup Tables):
* **`sex` (ตารางรหัสเพศ - Gender)**
  * `code` (รหัสเพศ: `1` = ชาย, `2` = หญิง)
  * `name` (ชื่อเพศภาษาไทย)

* **`thaiaddress` (ตารางที่อยู่และรหัสไปรษณีย์ในประเทศไทย - Thai Address Directory)**
  * `addressid` (รหัสจังหวัด+อำเภอ+ตำบล เช่น `300101`)
  * `name` (ชื่อตำบล/อำเภอ/จังหวัด)
  * `chwpart` (รหัสจังหวัด), `amppart` (รหัสอำเภอ), `tmbpart` (รหัสตำบล)
  * `full_name` (ที่อยู่แบบเต็ม เช่น "อ.เมือง จ.นครราชสีมา")

* **`nationality` (ตารางสัญชาติ - Nationality)**
  * `nationality` (รหัสสัญชาติ)
  * `name` (ชื่อสัญชาติ เช่น ไทย, พม่า, ลาว)

* **`marrystatus` (ตารางสถานะการสมรส - Marital Status)**
  * `code` (รหัสสถานะ เช่น `1` = โสด, `2` = คู่)
  * `name` (ชื่อสถานะ เช่น โสด, สมรส, หย่าร้าง)

### ตารางเกี่ยวกับบุคลากรและสิทธิ์การใช้งาน (Hospital Staff & User Accounts):
* **`opduser` (ตารางบัญชีผู้ใช้งานระบบ HOSxP - System Users)**
  * `loginname` (ชื่อที่ใช้เข้าสู่ระบบ)
  * `name` (ชื่อ-นามสกุลจริงของผู้ใช้งาน)
  * `doctorcode` -> `doctor.code` (เชื่อมกับรหัสแพทย์ หากผู้ใช้นั้นเป็นแพทย์)
  * `department` (จุดบริการ/ห้องตรวจที่สังกัดหลัก)

* **`officer` (ตารางรายชื่อเจ้าหน้าที่และบุคลากรโรงพยาบาล - Hospital Personnel)**
  * `officer_login_name` -> `opduser.loginname` (เชื่อมข้อมูลการเข้าระบบ)
  * `officer_doctor_code` -> `doctor.code` (เชื่อมรหัสแพทย์)
  * `officer_name` (ชื่อเจ้าหน้าที่)

---

## 12. กลุ่มงานการเงินและบัญชีโรงพยาบาล (Hospital Finance & Billing)
ตารางสำคัญที่ใช้ในการจัดการค่าใช้จ่าย ออกใบเสร็จรับเงิน และบริหารจัดการหนี้สิน/ลูกหนี้ค่ารักษาพยาบาล:

### ความสัมพันธ์หลัก:
* **`rcpt_print` (ตารางบันทึกการออกใบเสร็จรับเงินค่ารักษาพยาบาล - Receipt Payment Logs)**
  * `rcpt_print.hn` -> `patient.hn` (เชื่อมข้อมูลผู้ป่วย)
  * `rcpt_print.vn` -> `ovst.vn` (กรณีผู้ป่วยนอก OPD)
  * `rcpt_print.finance_number` (เลขที่ใบเสร็จทางการเงิน)
  * `rcpt_print.bill_amount` (ยอดเงินตามใบแจ้งหนี้)
  * `rcpt_print.total_amount` (ยอดเงินรวมที่รับชำระจริง)
  * `rcpt_print.discount` (ส่วนลดค่ารักษา)
  * `rcpt_print.pttype` -> `pttype.pttype` (เชื่อมโยงสิทธิที่ใช้ชำระเงิน)
  * `rcpt_print.bill_staff` -> `opduser.name` หรือ `officer.officer_name` (รหัสเจ้าหน้าที่การเงินผู้รับเงิน/ออกใบเสร็จ)

* **`rcpt_arrear` (ตารางบันทึกข้อมูลค้างชำระ/ลูกหนี้ค่ารักษาพยาบาล - Hospital Receivables & Arrears)**
  * `rcpt_arrear.hn` -> `patient.hn` (เชื่อมข้อมูลผู้ป่วย)
  * `rcpt_arrear.vn` -> `ovst.vn` (กรณี OPD)
  * `rcpt_arrear.an` -> `ipt.an` (กรณี IPD)
  * `rcpt_arrear.amount` (จำนวนยอดเงินค้างชำระทั้งหมด)
  * `rcpt_arrear.paid` (สถานะการชำระหนี้: `Y` = ชำระแล้ว, `N` หรือว่าง = ยังค้างชำระ)
  * `rcpt_arrear.rcpno` -> `rcpt_print.rcpno` (เลขที่ใบเสร็จเมื่อมีการมาชำระเงินภายหลัง)
  * `rcpt_arrear.finance_number` -> `rcpt_print.finance_number` (เชื่อมเลขที่ใบเสร็จทางการเงิน)

---

## 13. กลุ่มงานข้อมูลหลักระดับองค์กร (Core Master Tables - Patient, Doctor & Village)
ตารางหลักที่ใช้เป็นฐานข้อมูลกลาง (Master Data) สำหรับคนไข้ แพทย์ และหมู่บ้านในเขตรับผิดชอบ:

### ตารางหลัก:
* **`patient` (ทะเบียนประวัติผู้ป่วยนอก/ข้อมูลหลักคนไข้ - Patient Master Registry)**
  * `hn` (หมายเลขประจำตัวผู้ป่วย/รหัสหลักคนไข้ - Primary Key)
  * `cid` (เลขบัตรประจำตัวประชาชน 13 หลัก)
  * `pname` (คำนำหน้าชื่อ), `fname` (ชื่อ), `lname` (นามสกุล)
  * `birthday` (วันเกิด), `sex` (เพศ: `1`=ชาย, `2`=หญิง)
  * `bloodgrp` (กลุ่มเลือด เช่น A, B, O, AB)
  * `addrpart` (บ้านเลขที่), `moopart` (หมู่ที่), `tmbpart` (รหัสตำบล), `amppart` (รหัสอำเภอ), `chwpart` (รหัสจังหวัด)
  * `addressid` -> `thaiaddress.addressid` (เชื่อมโยงที่อยู่เต็ม)
  * `nationality` -> `nationality.nationality` (สัญชาติ)
  * `marrystatus` -> `marrystatus.code` (สถานะการสมรส)
  * `pttype` -> `pttype.pttype` (สิทธิการรักษาพยาบาลหลักเริ่มต้น)
  * `death` (สถานะการเสียชีวิต: `Y` = เสียชีวิตแล้ว)

* **`doctor` (ทะเบียนข้อมูลและรหัสผู้ตรวจรักษา/แพทย์ - Doctor Registry)**
  * `code` (รหัสประจำตัวแพทย์ - Primary Key)
  * `cid` (เลขบัตรประชาชนแพทย์)
  * `pname` (คำนำหน้า), `fname` (ชื่อ), `lname` (นามสกุล)
  * `licenseno` (เลขที่ใบอนุญาตประกอบวิชาชีพเวชกรรม)
  * `spclty` -> `spclty.spclty` (แผนกเฉพาะทางหลักของแพทย์)
  * `active` (สถานะการทำงาน: `Y` = ยังปฏิบัติงานอยู่, `N` = พ้นสภาพ/ไม่ได้ปฏิบัติงานแล้ว)

* **`village` (ทะเบียนหมู่บ้านในเขตรับผิดชอบ - Local Health Jurisdiction Villages)**
  * `village_id` (รหัสไอดีหมู่บ้าน - Primary Key)
  * `village_moo` (หมายเลขหมู่บ้าน/หมู่ที่ เช่น `หมู่ 1`)
  * `village_name` (ชื่อหมู่บ้าน)
  * `address_id` -> `thaiaddress.addressid` (เชื่อมเพื่อระบุ ตำบล/อำเภอ/จังหวัด ของหมู่บ้าน)
  * `doctor_code` -> `doctor.code` (แพทย์หรือเจ้าหน้าที่สาธารณสุขผู้รับผิดชอบหลักของหมู่บ้านนั้น ๆ)
  * `latitude`, `longitude` (พิกัด GPS สำหรับใช้ทำแผนที่สุขภาพ)
  * `family_count` (จำนวนหลังคาเรือน/ครอบครัว), `person_count` (จำนวนประชากรรวมในหมู่บ้าน)

---

## 14. กลุ่มงานบริการปฐมภูมิและงานเชิงรุกชุมชน (PCU & Community Health Services / Proactive Care)
ตารางสำหรับการทำงานเชิงรุกด้านการส่งเสริมสุขภาพ การคัดกรองโรคเรื้อรังในชุมชน และข้อมูลแผนที่ครอบครัวในเขตรับผิดชอบ (Primary Care Unit):

### ความสัมพันธ์หลัก:
* **`person` (ทะเบียนรายชื่อบุคคลในเขตรับผิดชอบเชิงรุก - PCU Person Master)**
  * `person_id` (รหัสประจำตัวบุคคลเชิงรุก - Primary Key)
  * `patient_hn` -> `patient.hn` (เชื่อมโยงประวัติการเข้ารักษาในโรงพยาบาล หากเคยมาตรวจที่รพ.หลัก)
  * `house_id` -> `house.house_id` (เชื่อมโยงบ้านพักอาศัยในชุมชน)
  * `village_id` -> `village.village_id` (เชื่อมโยงหมู่บ้านที่อาศัยอยู่)
  * `cid` (หมายเลขบัตรประชาชน 13 หลัก)
  * `pname` (คำนำหน้า), `fname` (ชื่อ), `lname` (นามสกุล)
  * `birthdate` (วันเกิด), `sex` (เพศ)
  * `blood_group` (กลุ่มเลือด)
  * `marrystatus` -> `marrystatus.code` (สถานะการสมรส)
  * `pttype` -> `pttype.pttype` (สิทธิ์การรักษาพยาบาล)
  * `death` (สถานะการเสียชีวิต: `Y` = เสียชีวิตแล้ว)

* **`house` (ตารางข้อมูลบ้านเรือน/ที่อยู่อาศัยในเขตรับผิดชอบ - Household Registry)**
  * `house_id` (รหัสประจำตัวบ้าน - Primary Key)
  * `village_id` -> `village.village_id` (เชื่อมโยงหมู่บ้านที่ตั้งของบ้าน)
  * `address` (เลขที่บ้าน/ที่อยู่จดทะเบียน)
  * `road` (ถนน/ซอย)
  * `latitude`, `longitude` (พิกัดแผนที่บ้านของผู้ป่วย/ประชากร)
  * `doctor_code` -> `doctor.code` (รหัสเจ้าหน้าที่/อสม./แพทย์ผู้ดูแลรับผิดชอบบ้านหลังนี้)
  * `head_person_id` -> `person.person_id` (เชื่อมโยงระบุตัวหัวหน้าครอบครัว)

* **`person_chronic` (ทะเบียนการขึ้นทะเบียนโรคเรื้อรังในชุมชนเชิงรุก - PCU Community Chronic Patients)**
  * `person_id` -> `person.person_id` (เชื่อมโยงตัวบุคคลที่ป่วย)
  * `clinic` -> `clinic.clinic` (เชื่อมคลินิกโรคเรื้อรัง เช่น DM เบาหวาน, HT ความดัน)
  * `icd10` -> `icd101.code` (รหัสโรคตามมาตรฐาน ICD-10)
  * `regdate` (วันที่ขึ้นทะเบียนโรคเรื้อรัง)
  * `discharge` (สถานะจำหน่ายออกจากทะเบียนโรคเรื้อรังชุมชน: `Y` = จำหน่ายแล้ว เช่น ย้ายที่อยู่หรือเสียชีวิต)

---

<!-- AUTO:BEGIN — สร้างจากการสแกนโค้ด app/ และตรวจกับฐาน HOSxP จริง ห้ามแก้ด้วยมือ -->
## ภาคผนวก A: ความสัมพันธ์ทั้งหมดที่โค้ดใช้จริง (ตรวจกับฐานจริงแล้ว)

สแกนเงื่อนไข JOIN / WHERE `a.col = b.col` จากโค้ดใน `app/` แล้วตรวจว่าทั้งสองคอลัมน์มีอยู่จริงในฐาน HOSxP ของเครื่องพัฒนา (215 ความสัมพันธ์ · ตรวจเมื่อ 1 ม.ค. 2570) — เรียงตามตารางด้านซ้าย (ตัวอักษร)

* **`accident_alcohol_type`**
  * `accident_alcohol_type.accident_alcohol_type_id` = `er_nursing_detail.accident_alcohol_type_id` — `StrategicKpiReportController`
* **`accident_belt_type`**
  * `accident_belt_type.accident_belt_type_id` = `er_nursing_detail.accident_belt_type_id` — `StrategicKpiReportController`
* **`accident_helmet_type`**
  * `accident_helmet_type.accident_helmet_type_id` = `er_nursing_detail.accident_helmet_type_id` — `StrategicKpiReportController`
* **`accident_place_type`**
  * `accident_place_type.accident_place_type_id` = `er_nursing_detail.accident_place_type_id` — `StrategicKpiReportController`
* **`accident_transport_type`**
  * `accident_transport_type.accident_transport_type_id` = `er_nursing_detail.accident_transport_type_id` — `StrategicKpiReportController`
* **`allergy_result`**
  * `allergy_result.allergy_result_id` = `opd_allergy.allergy_result_id` — `PharController`
* **`allergy_seriousness`**
  * `allergy_seriousness.seriousness_id` = `opd_allergy.seriousness_id` — `PharController`
* **`an_stat`**
  * `an_stat.an` = `ipt.an` — `DiagnosisController`, `IcuController`, `IpdController`, `LrController`, `MraHosxpService`, `PharController` +3
  * `an_stat.an` = `opitemrece.an` — `LabController`, `PharController`
  * `an_stat.an` = `referout.vn` — `DiagnosisController`, `ReferController`
  * `an_stat.pdx` = `icd101.code` — `HosxpContextService`, `IcuController`, `IpdController`, `LrController`, `PharController`, `StatsController`
* **`bedno`**
  * `bedno.roomno` = `roomno.roomno` — `OverviewController`, `ServiceController`
* **`clinic`**
  * `clinic.clinic` = `clinicmember.clinic` — `DiagnosisController`, `MraHosxpService`, `MraOpdCardService`, `NcdController`, `ReferController`
  * `clinic.clinic` = `oapp.clinic` — `DentController`, `HmedController`, `MraOpdCardService`, `OappController`, `OpdController`, `PhysicController` +1
* **`clinic_member_status`**
  * `clinic_member_status.clinic_member_status_id` = `clinicmember.clinic_member_status_id` — `NcdController`
* **`clinicmember`**
  * `clinicmember.doctor` = `doctor.code` — `NcdController`
  * `clinicmember.hn` = `lab_head.hn` — `StrategicKpiReportController`
  * `clinicmember.hn` = `opdscreen.hn` — `StrategicKpiReportController`
  * `clinicmember.hn` = `patient.hn` — `NcdController`
  * `clinicmember.hn` = `referin.hn` — `ReferController`
  * `clinicmember.hn` = `referout.hn` — `DiagnosisController`, `ReferController`
  * `clinicmember.hn` = `vn_stat.hn` — `NcdController`
  * `clinicmember.send_to_pcu_hcode` = `hospcode.hospcode` — `NcdController`
* **`dchstts`**
  * `dchstts.dchstts` = `ipt.dchstts` — `IcuController`, `MraHosxpService`, `StrategicKpiReportController`
* **`dchtype`**
  * `dchtype.dchtype` = `ipt.dchtype` — `IcuController`, `IpdController`, `MraHosxpService`
* **`death`**
  * `death.death_cause` = `rpt_504_name.id` — `DeathController`
  * `death.death_diag_1` = `icd101.code` — `DeathController`
  * `death.hn` = `patient.hn` — `AopodService`, `DeathController`
* **`development_screen_type`**
  * `development_screen_type.development_screen_type_id` = `opdscreen.development_screen_type_id` — `MraOpdCardService`
* **`doctor`**
  * `doctor.cid` = `lab_head.reporter_name` — `MraOpdCardService`
  * `doctor.code` = `doctor_operation.doctor` — `MraOpdCardService`
  * `doctor.code` = `dtmain.doctor` — `DentController`
  * `doctor.code` = `er_regist.er_doctor` — `ErController`
  * `doctor.code` = `er_regist_oper.doctor` — `MraOpdCardService`
  * `doctor.code` = `ipt.admdoctor` — `OverviewController`
  * `doctor.code` = `ipt.dch_doctor` — `IcuController`, `MraHosxpService`
  * `doctor.code` = `ipt_doctor_diag.audit_doctor_code` — `MraHosxpService`
  * `doctor.code` = `ipt_doctor_diag.doctor_code` — `MraHosxpService`
  * `doctor.code` = `lab_head.doctor_code` — `LabController`
  * `doctor.code` = `oapp.doctor` — `OpdController`
  * `doctor.code` = `opdscreen_audit.doctor_code` — `MraHosxpService`
  * `doctor.code` = `operation_list.request_doctor` — `OperationController`
  * `doctor.code` = `operation_team.doctor` — `OperationController`
  * `doctor.code` = `opitemrece.doctor` — `LabController`, `PharController`
  * `doctor.code` = `physic_list.doctor` — `PhysicController`
  * `doctor.code` = `vn_stat.dx_doctor` — `ErController`, `OpdController`
  * `doctor.position_id` = `doctor_position.id` — `ErController`
  * `doctor.spclty` = `spclty.spclty` — `OperationController`
* **`doctor_operation`**
  * `doctor_operation.er_oper_code` = `er_oper_code.er_oper_code` — `MraOpdCardService`
  * `doctor_operation.icd9` = `icd9cm1.code` — `MraHosxpService`, `MraOpdCardService`
  * `doctor_operation.vn` = `ovst.vn` — `OverviewController`
* **`drinking_type`**
  * `drinking_type.drinking_type_id` = `opdscreen.drinking_type_id` — `MraOpdCardService`
* **`drugitems`**
  * `drugitems.icode` = `med_error.icode` — `IncidentController`, `StrategicKpiReportController`
  * `drugitems.icode` = `opitemrece.icode` — `HmedController`, `MraHosxpService`, `MraOpdCardService`, `OverviewController`, `PharController`
* **`drugitems_property_list`**
  * `drugitems_property_list.icode` = `opitemrece.icode` — `PharController`
* **`drugusage`**
  * `drugusage.drugusage` = `opitemrece.drugusage` — `MraHosxpService`, `MraOpdCardService`, `PharController`
* **`dtmain`**
  * `dtmain.opi_guid` = `opitemrece.hos_guid` — `DentController`
  * `dtmain.vn` = `opitemrece.vn` — `DentController`
  * `dtmain.vn` = `ovst.vn` — `DentController`, `ServiceController`
  * `dtmain.vn` = `vn_stat.vn` — `DentController`
* **`er_accident_type`**
  * `er_accident_type.er_accident_type_id` = `er_nursing_detail.er_accident_type_id` — `StrategicKpiReportController`
* **`er_emergency_type`**
  * `er_emergency_type.er_emergency_type` = `er_regist.er_emergency_type` — `ErController`, `StrategicKpiReportController`
* **`er_nursing_detail`**
  * `er_nursing_detail.vn` = `er_regist.vn` — `StrategicKpiReportController`
* **`er_oper_code`**
  * `er_oper_code.er_oper_code` = `er_regist_oper.er_oper_code` — `ErController`, `MraHosxpService`, `MraOpdCardService`
  * `er_oper_code.icd9cm` = `icd9cm1.code` — `MraHosxpService`
* **`er_pt_type`**
  * `er_pt_type.er_pt_type` = `er_regist.er_pt_type` — `StrategicKpiReportController`
* **`er_regist`**
  * `er_regist.vn` = `er_regist_oper.vn` — `StrategicKpiReportController`
  * `er_regist.vn` = `opitemrece.vn` — `PharController`, `StrategicKpiReportController`
  * `er_regist.vn` = `ovst.vn` — `ErController`, `MraHosxpService`, `OverviewController`, `ServiceController`, `StrategicKpiReportController`
  * `er_regist.vn` = `ovstdiag.vn` — `StrategicKpiReportController`
  * `er_regist.vn` = `referout.vn` — `StrategicKpiReportController`
  * `er_regist.vn` = `vn_stat.vn` — `ErController`, `StrategicKpiReportController`
* **`found_allergy_type`**
  * `found_allergy_type.found_allergy` = `opdscreen.found_allergy` — `MraOpdCardService`
* **`health_med_operation_item`**
  * `health_med_operation_item.health_med_operation_item_id` = `health_med_service_operation.health_med_operation_item_id` — `HmedController`
* **`health_med_provider`**
  * `health_med_provider.health_med_provider_id` = `health_med_service_operation.health_med_provider_id` — `HmedController`
* **`health_med_service`**
  * `health_med_service.health_med_service_id` = `health_med_service_operation.health_med_service_id` — `HmedController`
  * `health_med_service.vn` = `opitemrece.vn` — `HmedController`
  * `health_med_service.vn` = `ovst.vn` — `HmedController`, `ServiceController`
  * `health_med_service.vn` = `vn_stat.vn` — `HmedController`
* **`holiday`**
  * `holiday.holiday_date` = `ovst.vstdate` — `DentController`, `HmedController`, `PhysicController`
* **`hospcode`**
  * `hospcode.hospcode` = `ovst.hospmain` — `MraOpdCardService`
  * `hospcode.hospcode` = `ovst.hospsub` — `MraOpdCardService`
  * `hospcode.hospcode` = `patient.hcode` — `NcdController`
  * `hospcode.hospcode` = `referin.refer_hospcode` — `ReferController`
  * `hospcode.hospcode` = `referout.refer_hospcode` — `DiagnosisController`, `ReferController`
* **`icd101`**
  * `icd101.code` = `iptdiag.icd10` — `IpdController`, `MraHosxpService`
  * `icd101.code` = `ovstdiag.icd10` — `MraHosxpService`, `MraOpdCardService`
  * `icd101.code` = `referout.pdx` — `ReferController`
  * `icd101.code` = `vn_stat.pdx` — `DentController`, `ErController`, `HmedController`, `HosxpContextService`, `LabController`, `PcuController` +4
* **`icd9cm1`**
  * `icd9cm1.code` = `iptoprt.icd9` — `IcuController`, `MraHosxpService`
  * `icd9cm1.code` = `operation_detail.icdcode` — `OperationController`
  * `icd9cm1.code` = `ovstdiag.icd10` — `MraOpdCardService`
* **`income`**
  * `income.income` = `nondrugitems.income` — `HosxpSettingController`
* **`ipd_nurse_note`**
  * `ipd_nurse_note.an` = `ipt.an` — `IpdController`
* **`ipt`**
  * `ipt.an` = `ipt_doctor_diag.an` — `AuditEmrController`, `IpdWaitDchSummaryController`, `MraHosxpService`, `ServiceController`
  * `ipt.an` = `ipt_doctor_list.an` — `IpdWaitDchSummaryController`
  * `ipt.an` = `ipt_pregnancy.an` — `LrController`
  * `ipt.an` = `iptadm.an` — `OverviewController`
  * `ipt.an` = `iptbedmove.an` — `IcuController`
  * `ipt.an` = `iptdiag.an` — `AuditEmrController`, `HosxpContextService`, `IpdController`, `IpdWaitDchSummaryController`, `ServiceController`, `StrategicKpiReportController`
  * `ipt.an` = `iptoprt.an` — `IcuController`
  * `ipt.an` = `lab_head.vn` — `PharController`
  * `ipt.an` = `opitemrece.an` — `PharController`, `PhysicController`
  * `ipt.an` = `ovst.an` — `ErController`
  * `ipt.an` = `referout.vn` — `DiagnosisController`, `IcuController`, `IpdController`, `LrController`, `ReferController`
  * `ipt.hn` = `ovst.hn` — `StrategicKpiReportController`
  * `ipt.hn` = `patient.hn` — `DiagnosisController`, `IcuController`, `IpdController`, `MraHosxpService`, `OverviewController`, `PharController` +2
  * `ipt.pttype` = `pttype.pttype` — `DiagnosisController`, `IcuController`, `OverviewController`, `PharController`, `PhysicController`
  * `ipt.vn` = `referin.vn` — `IcuController`, `IpdController`, `LrController`, `ReferController`, `StrategicKpiReportController`
  * `ipt.ward` = `ward.ward` — `IcuController`, `IpdWaitDchSummaryController`, `MraHosxpService`, `PharController`, `PhysicController`, `StrategicKpiReportController`
* **`ipt_pregnancy`**
  * `ipt_pregnancy.deliver_type` = `ipt_pregnancy_deliver_type.id` — `LrController`
* **`ipt_pttype`**
  * `ipt_pttype.an` = `opitemrece.an` — `CtScanController`
  * `ipt_pttype.pttype` = `opitemrece.pttype` — `CtScanController`
* **`kskdepartment`**
  * `kskdepartment.depcode` = `oapp.depcode` — `DentController`, `HmedController`, `OpdController`, `PhysicController`
  * `kskdepartment.depcode` = `opitemrece.dep_code` — `PharController`
  * `kskdepartment.depcode` = `ovst.cur_dep` — `QueueController`
  * `kskdepartment.depcode` = `ovst.main_dep` — `DentController`, `HmedController`, `MraHosxpService`, `MraOpdCardService`, `OpdController`, `OverviewController` +3
* **`lab_head`**
  * `lab_head.hn` = `patient.hn` — `LabController`
  * `lab_head.lab_order_number` = `lab_order.lab_order_number` — `HosxpContextService`, `LabController`, `MraHosxpService`, `MraOpdCardService`, `PharController`, `StrategicKpiReportController`
  * `lab_head.reporter_name` = `opduser.cid` — `MraOpdCardService`
  * `lab_head.reporter_name` = `opduser.loginname` — `MraOpdCardService`
  * `lab_head.vn` = `opitemrece.vn` — `LabController`
  * `lab_head.vn` = `ovst.vn` — `PharController`
  * `lab_head.vn` = `vn_stat.vn` — `LabController`
* **`lab_items`**
  * `lab_items.lab_items_code` = `lab_order.lab_items_code` — `HosxpContextService`, `LabController`, `MraHosxpService`, `MraOpdCardService`
* **`marrystatus`**
  * `marrystatus.code` = `patient.marrystatus` — `MraOpdCardService`
* **`med_error`**
  * `med_error.hn` = `patient.hn` — `StrategicKpiReportController`
  * `med_error.med_error_process_type_id` = `med_error_process_type.med_error_process_type_id` — `IncidentController`, `StrategicKpiReportController`
  * `med_error.med_error_risk_type_id` = `med_error_risk_type.med_error_risk_type_id` — `IncidentController`, `StrategicKpiReportController`
* **`name506`**
  * `name506.code` = `surveil_member.code506` — `StatsController`
* **`nationality`**
  * `nationality.nationality` = `patient.citizenship` — `MraOpdCardService`
  * `nationality.nationality` = `patient.nationality` — `MraOpdCardService`
* **`nondrugitems`**
  * `nondrugitems.icode` = `opitemrece.icode` — `CtScanController`, `DentController`, `HmedController`, `PhysicController`
* **`oapp`**
  * `oapp.hn` = `ovst.hn` — `DentController`, `HmedController`, `PhysicController`
  * `oapp.nextdate` = `ovst.vstdate` — `DentController`, `HmedController`, `PhysicController`
* **`occupation`**
  * `occupation.occupation` = `patient.occupation` — `MraOpdCardService`
* **`opd_allergy`**
  * `opd_allergy.hn` = `patient.hn` — `PharController`
* **`opd_dep_queue`**
  * `opd_dep_queue.depcode` = `ovst.cur_dep` — `OverviewController`
  * `opd_dep_queue.vn` = `ovst.vn` — `OverviewController`
* **`opd_ill_history`**
  * `opd_ill_history.hn` = `referin.hn` — `ReferController`
  * `opd_ill_history.hn` = `referout.hn` — `DiagnosisController`, `ReferController`
* **`opd_qs_slot`**
  * `opd_qs_slot.vn` = `ovst.vn` — `QueueController`
* **`opdscreen`**
  * `opdscreen.hn` = `patient.hn` — `StrategicKpiReportController`
  * `opdscreen.hn` = `person.patient_hn` — `StrategicKpiReportController`
  * `opdscreen.smoking_type_id` = `smoking_type.smoking_type_id` — `MraOpdCardService`
  * `opdscreen.vaccine_screen_type_id` = `vaccine_screen_type.vaccine_screen_type_id` — `MraOpdCardService`
  * `opdscreen.vn` = `ovst.vn` — `DiagnosisController`, `ErController`
* **`opdscreen_advice`**
  * `opdscreen_advice.opdscreen_advice_item_id` = `opdscreen_advice_item.opdscreen_advice_item_id` — `MraOpdCardService`
* **`opdscreen_audit`**
  * `opdscreen_audit.vn` = `ovst.vn` — `MraHosxpService`
* **`opdscreen_bp`**
  * `opdscreen_bp.vn` = `ovst.vn` — `ServiceController`
* **`opduser`**
  * `opduser.loginname` = `opitemrece.staff` — `PharController`
  * `opduser.loginname` = `patient_log.staff` — `MraOpdCardService`
* **`operation_anes`**
  * `operation_anes.anes_type_id` = `operation_anes_type.anes_type_id` — `OperationController`
  * `operation_anes.operation_id` = `operation_list.operation_id` — `OperationController`
  * `operation_anes.technique_id` = `operation_anes_technique.technique_id` — `OperationController`
* **`operation_anes_oper`**
  * `operation_anes_oper.operation_anes_oper_id` = `operation_anes_oper_list.operation_anes_oper_id` — `OperationController`
* **`operation_anes_oper_list`**
  * `operation_anes_oper_list.operation_id` = `operation_list.operation_id` — `OperationController`
* **`operation_anes_physical_status`**
  * `operation_anes_physical_status.operation_anes_physical_status_id` = `operation_list.operation_anes_physical_status_id` — `OperationController`
* **`operation_detail`**
  * `operation_detail.operation_id` = `operation_list.operation_id` — `OperationController`
  * `operation_detail.operation_item_id` = `operation_item.operation_item_id` — `OperationController`
* **`operation_emergency`**
  * `operation_emergency.emergency_id` = `operation_list.emergency_id` — `OperationController`
* **`operation_list`**
  * `operation_list.hn` = `patient.hn` — `OperationController`
  * `operation_list.operation_id` = `operation_team.operation_id` — `OperationController`
  * `operation_list.operation_list_anes_type_id` = `operation_list_anes_type.operation_list_anes_type_id` — `OperationController`
  * `operation_list.operation_type_id` = `operation_type.operation_type_id` — `OperationController`
  * `operation_list.room_id` = `operation_room.room_id` — `OperationController`
  * `operation_list.spclty` = `spclty.spclty` — `OperationController`
  * `operation_list.status_id` = `operation_status.status_id` — `OperationController`
* **`opitemrece`**
  * `opitemrece.hn` = `patient.hn` — `CtScanController`, `LabController`, `PharController`
  * `opitemrece.hos_guid` = `physic_list.opi_guid` — `PhysicController`
  * `opitemrece.icode` = `s_drugitems.icode` — `CtScanController`, `MraOpdCardService`
  * `opitemrece.pttype` = `pttype.pttype` — `CtScanController`, `PharController`
  * `opitemrece.pttype` = `visit_pttype.pttype` — `CtScanController`
  * `opitemrece.sp_use` = `sp_use.sp_use` — `PharController`
  * `opitemrece.vn` = `ovst.vn` — `DentController`, `HmedController`, `OpdController`, `PharController`, `PhysicController`
  * `opitemrece.vn` = `physic_list.vn` — `PhysicController`
  * `opitemrece.vn` = `visit_pttype.vn` — `CtScanController`
  * `opitemrece.vn` = `vn_stat.vn` — `LabController`, `NcdController`
* **`ovst`**
  * `ovst.hn` = `patient.hn` — `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `MraHosxpService`, `MraOpdCardService` +6
  * `ovst.ovstist` = `ovstist.ovstist` — `DiagnosisController`, `MraOpdCardService`
  * `ovst.ovstost` = `ovstost.ovstost` — `StrategicKpiReportController`
  * `ovst.pttype` = `pttype.pttype` — `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `MraHosxpService`, `MraOpdCardService` +3
  * `ovst.vn` = `ovstdiag.vn` — `ErController`, `StrategicKpiReportController`
  * `ovst.vn` = `person_anc_service.vn` — `ServiceController`
  * `ovst.vn` = `physic_list.vn` — `PhysicController`, `ServiceController`
  * `ovst.vn` = `referin.vn` — `ReferController`, `ServiceController`
  * `ovst.vn` = `referout.vn` — `DiagnosisController`, `ErController`, `ReferController`, `ServiceController`
  * `ovst.vn` = `rx_stat.vn` — `StrategicKpiReportController`
  * `ovst.vn` = `visit_pttype.vn` — `OpdController`
  * `ovst.vn` = `vn_stat.vn` — `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `MraHosxpService`, `MraOpdCardService` +3
  * `ovst.vstdate` = `patient.firstday` — `OverviewController`
* **`patient`**
  * `patient.amppart` = `thaiaddress.amppart` — `LendController`, `MraOpdCardService`
  * `patient.chwpart` = `thaiaddress.chwpart` — `LendController`, `MraOpdCardService`
  * `patient.hn` = `referin.hn` — `ReferController`, `StrategicKpiReportController`
  * `patient.hn` = `referout.hn` — `DiagnosisController`, `ReferController`
  * `patient.hn` = `surveil_member.hn` — `StatsController`
  * `patient.pttype` = `pttype.pttype` — `NcdController`
  * `patient.religion` = `religion.religion` — `MraOpdCardService`
  * `patient.sex` = `sex.code` — `NcdController`
  * `patient.tmbpart` = `thaiaddress.tmbpart` — `LendController`, `MraOpdCardService`
* **`patient_relation_address`**
  * `patient_relation_address.amppart` = `thaiaddress.amppart` — `MraOpdCardService`
  * `patient_relation_address.chwpart` = `thaiaddress.chwpart` — `MraOpdCardService`
  * `patient_relation_address.patient_relation_type_id` = `patient_relation_type.patient_relation_type_id` — `MraOpdCardService`
  * `patient_relation_address.tmbpart` = `thaiaddress.tmbpart` — `MraOpdCardService`
* **`person`**
  * `person.patient_hn` = `vn_stat.hn` — `PcuController`
  * `person.village_id` = `village.village_id` — `PcuController`, `StrategicKpiReportController`
* **`physic_list`**
  * `physic_list.vn` = `vn_stat.vn` — `PhysicController`
* **`provis_instype`**
  * `provis_instype.code` = `pttype.nhso_code` — `HosxpSettingController`
* **`pttype`**
  * `pttype.pttype` = `visit_pttype.pttype` — `OpdController`
  * `pttype.pttype` = `vn_stat.pttype` — `LabController`, `NcdController`, `OpdController`
  * `pttype.pttype_price_group_id` = `pttype_price_group.pttype_price_group_id` — `HosxpSettingController`
* **`referin`**
  * `referin.vn` = `vn_stat.vn` — `ReferController`
* **`referout`**
  * `referout.vn` = `vn_stat.vn` — `DiagnosisController`, `ReferController`
* **`visit_pttype`**
  * `visit_pttype.vn` = `vn_stat.vn` — `NcdController`, `OpdController`
* **`xray_items`**
  * `xray_items.xray_items_code` = `xray_report.xray_items_code` — `MraOpdCardService`

## ภาคผนวก B: ตาราง HOSxP ที่โค้ดใช้ และไฟล์ที่ใช้

| ตาราง | ไฟล์ที่ใช้ |
|---|---|
| `accident_alcohol_type` | `StrategicKpiReportController` |
| `accident_belt_type` | `StrategicKpiReportController` |
| `accident_helmet_type` | `StrategicKpiReportController` |
| `accident_place_type` | `StrategicKpiReportController` |
| `accident_transport_type` | `StrategicKpiReportController` |
| `allergy_result` | `PharController` |
| `allergy_seriousness` | `PharController` |
| `an_stat` | `DiagnosisController`, `HosxpContextService`, `IcuController`, `IncidentController`, `IpdController`, `LabController`, `LrController`, `MraHosxpService` +5 |
| `assessment_head` | `MraHosxpService` |
| `bedno` | `OverviewController`, `ServiceController` |
| `clinic` | `DentController`, `DiagnosisController`, `HmedController`, `HosxpContextService`, `MraHosxpService`, `MraOpdCardService`, `NcdController`, `OappController` +4 |
| `clinic_member_status` | `NcdController` |
| `clinicmember` | `DiagnosisController`, `MraHosxpService`, `MraOpdCardService`, `NcdController`, `ReferController`, `StrategicKpiReportController` |
| `dchstts` | `IcuController`, `MraHosxpService`, `StrategicKpiReportController` |
| `dchtype` | `IcuController`, `IpdController`, `MraHosxpService` |
| `death` | `AopodService`, `DeathController` |
| `development_screen_type` | `MraOpdCardService` |
| `doctor` | `BmsSessionController`, `ClinicalAccessService`, `DentController`, `DiagnosisController`, `ErController`, `HosxpContextService`, `HosxpSettingController`, `IcuController` +11 |
| `doctor_operation` | `ErController`, `LabController`, `MraHosxpService`, `MraOpdCardService`, `OverviewController` |
| `doctor_position` | `ErController` |
| `drinking_type` | `MraOpdCardService` |
| `drugitems` | `HmedController`, `HosxpContextService`, `HosxpSettingController`, `IncidentController`, `MraHosxpService`, `MraOpdCardService`, `OverviewController`, `PharController` +1 |
| `drugitems_property` | `PharController` |
| `drugitems_property_list` | `PharController` |
| `drugitems_ref_code` | `PharController` |
| `drugusage` | `MraHosxpService`, `MraOpdCardService`, `PharController` |
| `dtmain` | `DentController`, `HosxpContextService`, `ServiceController` |
| `er_accident_type` | `StrategicKpiReportController` |
| `er_emergency_type` | `ErController`, `StrategicKpiReportController` |
| `er_nursing_detail` | `StrategicKpiReportController` |
| `er_oper_code` | `ErController`, `MraHosxpService`, `MraOpdCardService` |
| `er_pt_type` | `StrategicKpiReportController` |
| `er_regist` | `ErController`, `HosxpContextService`, `IncidentController`, `MraHosxpService`, `OpdController`, `OverviewController`, `PharController`, `ServiceController` +1 |
| `er_regist_oper` | `ErController`, `MraHosxpService`, `MraOpdCardService`, `StrategicKpiReportController` |
| `found_allergy_type` | `MraOpdCardService` |
| `health_med_operation_item` | `HmedController` |
| `health_med_provider` | `HmedController` |
| `health_med_service` | `HmedController`, `HosxpContextService`, `ServiceController` |
| `health_med_service_operation` | `HmedController` |
| `holiday` | `DentController`, `HmedController`, `PhysicController` |
| `hospcode` | `DiagnosisController`, `MraOpdCardService`, `NcdController`, `ReferController`, `StrategicKpiReportController` |
| `icd101` | `AopodService`, `DeathController`, `DentController`, `ErController`, `HmedController`, `HosxpContextService`, `HosxpSettingController`, `IcuController` +11 |
| `icd9cm1` | `HosxpSettingController`, `IcuController`, `MraHosxpService`, `MraOpdCardService`, `OperationController` |
| `income` | `HosxpContextService`, `HosxpSettingController` |
| `ipd_do_nurse_plan` | `MraHosxpService` |
| `ipd_doctor_order` | `MraHosxpService` |
| `ipd_doctor_order_summary` | `MraHosxpService` |
| `ipd_nurse_diagnosis` | `MraHosxpService` |
| `ipd_nurse_note` | `IpdController`, `MraHosxpService` |
| `ipt` | `AuditEmrController`, `DiagnosisController`, `ErController`, `HosxpContextService`, `IcuController`, `IncidentController`, `IpdController`, `IpdWaitDchSummaryController` +8 |
| `ipt_discharge` | `MraHosxpService` |
| `ipt_doctor_diag` | `AuditEmrController`, `HosxpContextService`, `IpdWaitDchSummaryController`, `MraHosxpService`, `ServiceController` |
| `ipt_doctor_list` | `IpdWaitDchSummaryController` |
| `ipt_labour` | `MraHosxpService` |
| `ipt_order_no` | `PharController` |
| `ipt_pregnancy` | `LrController` |
| `ipt_pregnancy_deliver_type` | `LrController` |
| `ipt_pttype` | `CtScanController` |
| `iptadm` | `HosxpContextService`, `OverviewController` |
| `iptbedmove` | `IcuController`, `IpdController` |
| `iptdiag` | `AuditEmrController`, `DiagnosisController`, `HosxpContextService`, `IpdController`, `IpdWaitDchSummaryController`, `LabController`, `MraHosxpService`, `ServiceController` +1 |
| `iptoprt` | `IcuController`, `LabController`, `MraHosxpService` |
| `kskdepartment` | `DentController`, `HmedController`, `MraHosxpService`, `MraOpdCardService`, `OpdController`, `OverviewController`, `PharController`, `PhysicController` +2 |
| `lab_head` | `HosxpContextService`, `LabController`, `MraHosxpService`, `MraOpdCardService`, `OverviewController`, `PharController`, `StrategicKpiReportController` |
| `lab_items` | `HosxpContextService`, `HosxpSettingController`, `LabController`, `MraHosxpService`, `MraOpdCardService` |
| `lab_order` | `HosxpContextService`, `LabController`, `MraHosxpService`, `MraOpdCardService`, `PharController`, `StrategicKpiReportController` |
| `marrystatus` | `MraOpdCardService` |
| `med_error` | `IncidentController`, `StrategicKpiReportController` |
| `med_error_process_type` | `IncidentController`, `StrategicKpiReportController` |
| `med_error_risk_type` | `IncidentController`, `StrategicKpiReportController` |
| `name506` | `StatsController` |
| `nationality` | `MraOpdCardService` |
| `nondrugitems` | `CtScanController`, `DentController`, `HmedController`, `HosxpSettingController`, `OpdController`, `PhysicController` |
| `oapp` | `DentController`, `HmedController`, `MraHosxpService`, `MraOpdCardService`, `OappController`, `OpdController`, `PhysicController`, `ServiceController` +1 |
| `occupation` | `MraOpdCardService` |
| `opd_allergy` | `HosxpContextService`, `MraHosxpService`, `MraOpdCardService`, `PharController` |
| `opd_dep_queue` | `OverviewController` |
| `opd_ill_history` | `DiagnosisController`, `ReferController` |
| `opd_qs_room_sub_queue` | `QueueController` |
| `opd_qs_slot` | `QueueController` |
| `opdconfig` | `MraOpdCardService`, `OverviewController` |
| `opdscreen` | `DiagnosisController`, `ErController`, `MraHosxpService`, `MraOpdCardService`, `StrategicKpiReportController` |
| `opdscreen_advice` | `MraOpdCardService` |
| `opdscreen_advice_item` | `MraOpdCardService` |
| `opdscreen_audit` | `MraHosxpService` |
| `opdscreen_bp` | `ServiceController` |
| `opdscreen_doctor_pe` | `MraOpdCardService` |
| `opduser` | `BmsSessionController`, `MraOpdCardService`, `PharController` |
| `operation_anes` | `OperationController` |
| `operation_anes_oper` | `OperationController` |
| `operation_anes_oper_list` | `OperationController` |
| `operation_anes_physical_status` | `OperationController` |
| `operation_anes_technique` | `OperationController` |
| `operation_anes_type` | `OperationController` |
| `operation_detail` | `OperationController` |
| `operation_emergency` | `OperationController` |
| `operation_item` | `OperationController` |
| `operation_list` | `OperationController` |
| `operation_list_anes_type` | `OperationController` |
| `operation_room` | `OperationController` |
| `operation_room_procedure` | `MraHosxpService` |
| `operation_status` | `OperationController` |
| `operation_team` | `OperationController` |
| `operation_type` | `OperationController` |
| `opitemrece` | `CtScanController`, `DentController`, `HmedController`, `HosxpContextService`, `IncidentController`, `LabController`, `MraHosxpService`, `MraOpdCardService` +6 |
| `ovst` | `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `HosxpContextService`, `IncidentController`, `MraHosxpService`, `MraOpdCardService` +8 |
| `ovst_doctor_diag` | `MraOpdCardService` |
| `ovst_service_time` | `OpdController`, `OverviewController`, `StrategicKpiReportController` |
| `ovstdiag` | `DiagnosisController`, `ErController`, `LabController`, `MraHosxpService`, `MraOpdCardService`, `StrategicKpiReportController` |
| `ovstist` | `DiagnosisController`, `MraOpdCardService` |
| `ovstost` | `StrategicKpiReportController` |
| `patient` | `AopodService`, `CtScanController`, `DeathController`, `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `HosxpContextService` +16 |
| `patient_history` | `MraOpdCardService` |
| `patient_history_hpi` | `MraOpdCardService` |
| `patient_log` | `MraOpdCardService` |
| `patient_relation_address` | `MraOpdCardService` |
| `patient_relation_type` | `MraOpdCardService` |
| `patient_visit_doctor_note` | `MraOpdCardService` |
| `person` | `PcuController`, `StrategicKpiReportController` |
| `person_anc_service` | `ServiceController` |
| `physic_list` | `HosxpContextService`, `PhysicController`, `ServiceController` |
| `physic_register` | `MraHosxpService` |
| `provis_instype` | `HosxpSettingController` |
| `pttype` | `CtScanController`, `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `HosxpContextService`, `HosxpSettingController`, `IcuController` +8 |
| `pttype_price_group` | `HosxpSettingController` |
| `referin` | `IcuController`, `IpdController`, `LrController`, `OverviewController`, `ReferController`, `ServiceController`, `StrategicKpiReportController` |
| `referout` | `DiagnosisController`, `ErController`, `IcuController`, `IncidentController`, `IpdController`, `LrController`, `OverviewController`, `ReferController` +2 |
| `religion` | `MraOpdCardService` |
| `roomno` | `OverviewController`, `ServiceController` |
| `rpt_504_code` | `ErController`, `PcuController`, `StatsController` |
| `rpt_504_name` | `AopodService`, `DeathController`, `ErController`, `PcuController`, `StatsController` |
| `rpt_505_code` | `StatsController` |
| `rpt_505_name` | `StatsController` |
| `rx_stat` | `OpdController`, `OverviewController`, `StrategicKpiReportController` |
| `s_drugitems` | `CtScanController`, `MraOpdCardService` |
| `sex` | `NcdController` |
| `smoking_type` | `MraOpdCardService` |
| `sp_use` | `PharController` |
| `spclty` | `OperationController` |
| `surveil_member` | `StatsController` |
| `system_backup_log` | `BackupController` |
| `thaiaddress` | `LendController`, `MraOpdCardService` |
| `vaccine_screen_type` | `MraOpdCardService` |
| `village` | `PcuController`, `StrategicKpiReportController` |
| `visit_pttype` | `CtScanController`, `NcdController`, `OpdController` |
| `vn_stat` | `DentController`, `DiagnosisController`, `ErController`, `HmedController`, `HosxpContextService`, `LabController`, `MraHosxpService`, `MraOpdCardService` +8 |
| `ward` | `HosxpContextService`, `IcuController`, `IpdWaitDchSummaryController`, `MraHosxpService`, `OverviewController`, `PharController`, `PhysicController`, `StrategicKpiReportController` |
| `xray_items` | `CtScanController`, `MraOpdCardService` |
| `xray_report` | `MraHosxpService`, `MraOpdCardService`, `OverviewController` |
<!-- AUTO:END -->
