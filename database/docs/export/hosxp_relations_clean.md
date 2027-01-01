# แผนผังความสัมพันธ์ตาราง HOSxP XE (ฉบับคลีนสำหรับ RAG / AI)

ข้อกำหนด: อ่านอย่างเดียว (SELECT เท่านั้น) · ห้าม SELECT ข้อมูลส่วนบุคคล (เลขบัตรประชาชน เบอร์โทร ที่อยู่ อีเมล) · ระวังคอลัมน์ vn ที่เก็บ AN ในเคสผู้ป่วยใน ได้แก่ referout.vn และ lab_head.vn (JOIN ipt.an / an_stat.an ได้) · โครงสร้างอาจต่างกันตามเวอร์ชัน HOSxP

## 1. กลุ่มระบบผู้ป่วยนอก (OPD & Diagnosis & Death)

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

## 2. กลุ่มระบบผู้ป่วยใน & ICU (IPD & ICU)

### ความสัมพันธ์หลัก:
* **`ipt` (ทะเบียนรับผู้ป่วยใน / Admit)**
  * `ipt.an` -> `an_stat.an` (ตารางสรุปภาพรวมผู้ป่วยใน)
  * `ipt.hn` -> `patient.hn` (ข้อมูลทะเบียนประวัติผู้ป่วย)
  * `ipt.ward` -> `ward.ward` (รหัสหอผู้ป่วยปัจจุบัน/จำหน่าย)
  * `ipt.dchstts` -> `dchstts.dchstts` (สถานะจำหน่าย เช่น ดีขึ้น, ไม่ดีขึ้น)
  * `ipt.dchtype` -> `dchtype.dchtype` (ประเภทจำหน่าย เช่น แพทย์อนุญาต, ส่งต่อ)
  * `ipt.dch_doctor` -> `doctor.code` (แพทย์ผู้สั่งจำหน่าย)
  * `ipt.pttype` -> `pttype.pttype` (สิทธิการรักษาราย Admit)
  * `ipt.an` -> `iptbedmove.an` (ประวัติการย้ายเตียง/วอร์ด)

* **`an_stat` (ตารางสรุปบริการผู้ป่วยใน)**
  * `an_stat.dx_doctor` -> `doctor.code` (แพทย์ผู้รักษาสรุปโรคหลัก)
  * `an_stat.an` -> `iptdiag.an` (รหัสโรคผู้ป่วยในราย AN)
  * `an_stat.an` -> `opitemrece.an` (รายการค่าใช้จ่าย/ยาผู้ป่วยใน)
  * `an_stat.an` -> `iptoprt.an` (รหัสหัตถการผู้ป่วยในราย AN / เก็บรหัส ICD-9)

## 3. กลุ่มระบบอุบัติเหตุ-ฉุกเฉิน (ER)

### ความสัมพันธ์หลัก:
* **`er_regist` (ทะเบียนบริการฉุกเฉิน)**
  * `er_regist.vn` -> `ovst.vn` (เชื่อมโยงกับการเข้าตรวจ OPD หลัก)
  * `er_regist.er_emergency_type` -> `er_emergency_type.er_emergency_type` (ประเภทความรุนแรง 5 ระดับ)

## 4. กลุ่มระบบส่งต่อผู้ป่วย (Refer Out / In)

### ความสัมพันธ์หลัก:
* **`referout` (ส่งต่อผู้ป่วยไปโรงพยาบาลอื่น)**
  * `referout.hn` -> `patient.hn` (ข้อมูลทะเบียนประวัติผู้ป่วย)
  * `referout.refer_hospcode` -> `hospcode.hospcode` (รหัสสถานพยาบาลปลายทาง)
  * `referout.refer_cause` -> `refer_cause.id` (สาเหตุการส่งต่อ)
  * `referout.vn` -> `vn_stat.vn` (ข้อมูลสรุปบริการผู้ป่วยนอก)
  * `referout.spclty` -> `spclty.spclty` (แผนกเฉพาะทางที่ส่ง)

## 5. กลุ่มระบบยาและเวชภัณฑ์ (Pharmacy & Items)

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

## 6. กลุ่มงานโรคเรื้อรัง (NCD / Chronic Diseases)
ความสัมพันธ์หลัก:
* **`clinicmember` (สมาชิกคลินิกโรคเรื้อรัง)**
  * `clinicmember.hn` -> `patient.hn` (ประวัติทะเบียนผู้ป่วย)
  * `clinicmember.clinic` -> `clinic.clinic` (ตาราง lookup ชื่อคลินิกเรื้อรัง เช่น DM เบาหวาน, HT ความดัน)

## 7. กลุ่มงานนัดหมายผู้ป่วย (Appointments)
ความสัมพันธ์หลัก:
* **`oapp` (ตารางการนัดตรวจผู้ป่วยนอก)**
  * `oapp.hn` -> `patient.hn` (ประวัติทะเบียนผู้ป่วย)
  * `oapp.vn` -> `ovst.vn` (รหัส Visit เดิมที่สั่งนัดตรวจครั้งถัดไป)
  * `oapp.spclty` -> `spclty.spclty` (แผนกเฉพาะทางที่สั่งนัดตรวจ)
  * `oapp.depcode` -> `kskdepartment.depcode` (ห้องตรวจ/จุดบริการที่นัดหมายตรวจ)
  * `oapp.doctor` -> `doctor.code` (รหัสแพทย์ผู้นัดตรวจ)

## 8. กลุ่มงานประวัติแพ้ยา (Drug Allergies)
ความสัมพันธ์หลัก:
* **`opd_allergy` (ประวัติแพ้ยาผู้ป่วย)**
  * `opd_allergy.hn` -> `patient.hn` (ประวัติทะเบียนผู้ป่วย)
  * `opd_allergy.agent` -> มักใช้เชื่อมเพื่อดูชื่อสารเคมีหรือตัวยาที่แพ้กับ `drugitems` หรือระบุเป็นข้อความโดยตรง

## 9. กลุ่มงานรังสีและชันสูตร (Lab & X-Ray)
ความสัมพันธ์หลัก:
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

## 13. กลุ่มงานข้อมูลหลักระดับองค์กร (Core Master Tables - Patient, Doctor & Village)
ตารางหลักที่ใช้เป็นฐานข้อมูลกลาง (Master Data) สำหรับคนไข้ แพทย์ และหมู่บ้านในเขตรับผิดชอบ:

### ตารางหลัก:
* **`patient` (ทะเบียนประวัติผู้ป่วยนอก/ข้อมูลหลักคนไข้ - Patient Master Registry)**
  * `hn` (หมายเลขประจำตัวผู้ป่วย/รหัสหลักคนไข้ - Primary Key)
  * `pname` (คำนำหน้าชื่อ), `fname` (ชื่อ), `lname` (นามสกุล)
  * `birthday` (วันเกิด), `sex` (เพศ: `1`=ชาย, `2`=หญิง)
  * `bloodgrp` (กลุ่มเลือด เช่น A, B, O, AB)
  * `nationality` -> `nationality.nationality` (สัญชาติ)
  * `marrystatus` -> `marrystatus.code` (สถานะการสมรส)
  * `pttype` -> `pttype.pttype` (สิทธิการรักษาพยาบาลหลักเริ่มต้น)
  * `death` (สถานะการเสียชีวิต: `Y` = เสียชีวิตแล้ว)

* **`doctor` (ทะเบียนข้อมูลและรหัสผู้ตรวจรักษา/แพทย์ - Doctor Registry)**
  * `code` (รหัสประจำตัวแพทย์ - Primary Key)
  * `pname` (คำนำหน้า), `fname` (ชื่อ), `lname` (นามสกุล)
  * `licenseno` (เลขที่ใบอนุญาตประกอบวิชาชีพเวชกรรม)
  * `spclty` -> `spclty.spclty` (แผนกเฉพาะทางหลักของแพทย์)
  * `active` (สถานะการทำงาน: `Y` = ยังปฏิบัติงานอยู่, `N` = พ้นสภาพ/ไม่ได้ปฏิบัติงานแล้ว)

* **`village` (ทะเบียนหมู่บ้านในเขตรับผิดชอบ - Local Health Jurisdiction Villages)**
  * `village_id` (รหัสไอดีหมู่บ้าน - Primary Key)
  * `village_moo` (หมายเลขหมู่บ้าน/หมู่ที่ เช่น `หมู่ 1`)
  * `village_name` (ชื่อหมู่บ้าน)
  * `doctor_code` -> `doctor.code` (แพทย์หรือเจ้าหน้าที่สาธารณสุขผู้รับผิดชอบหลักของหมู่บ้านนั้น ๆ)
  * `latitude`, `longitude` (พิกัด GPS สำหรับใช้ทำแผนที่สุขภาพ)
  * `family_count` (จำนวนหลังคาเรือน/ครอบครัว), `person_count` (จำนวนประชากรรวมในหมู่บ้าน)

## 14. กลุ่มงานบริการปฐมภูมิและงานเชิงรุกชุมชน (PCU & Community Health Services / Proactive Care)
ตารางสำหรับการทำงานเชิงรุกด้านการส่งเสริมสุขภาพ การคัดกรองโรคเรื้อรังในชุมชน และข้อมูลแผนที่ครอบครัวในเขตรับผิดชอบ (Primary Care Unit):

### ความสัมพันธ์หลัก:
* **`person` (ทะเบียนรายชื่อบุคคลในเขตรับผิดชอบเชิงรุก - PCU Person Master)**
  * `person_id` (รหัสประจำตัวบุคคลเชิงรุก - Primary Key)
  * `patient_hn` -> `patient.hn` (เชื่อมโยงประวัติการเข้ารักษาในโรงพยาบาล หากเคยมาตรวจที่รพ.หลัก)
  * `house_id` -> `house.house_id` (เชื่อมโยงบ้านพักอาศัยในชุมชน)
  * `village_id` -> `village.village_id` (เชื่อมโยงหมู่บ้านที่อาศัยอยู่)
  * `pname` (คำนำหน้า), `fname` (ชื่อ), `lname` (นามสกุล)
  * `birthdate` (วันเกิด), `sex` (เพศ)
  * `blood_group` (กลุ่มเลือด)
  * `marrystatus` -> `marrystatus.code` (สถานะการสมรส)
  * `pttype` -> `pttype.pttype` (สิทธิ์การรักษาพยาบาล)
  * `death` (สถานะการเสียชีวิต: `Y` = เสียชีวิตแล้ว)

* **`house` (ตารางข้อมูลบ้านเรือน/ที่อยู่อาศัยในเขตรับผิดชอบ - Household Registry)**
  * `house_id` (รหัสประจำตัวบ้าน - Primary Key)
  * `village_id` -> `village.village_id` (เชื่อมโยงหมู่บ้านที่ตั้งของบ้าน)
  * `latitude`, `longitude` (พิกัดแผนที่บ้านของผู้ป่วย/ประชากร)
  * `doctor_code` -> `doctor.code` (รหัสเจ้าหน้าที่/อสม./แพทย์ผู้ดูแลรับผิดชอบบ้านหลังนี้)
  * `head_person_id` -> `person.person_id` (เชื่อมโยงระบุตัวหัวหน้าครอบครัว)

* **`person_chronic` (ทะเบียนการขึ้นทะเบียนโรคเรื้อรังในชุมชนเชิงรุก - PCU Community Chronic Patients)**
  * `person_id` -> `person.person_id` (เชื่อมโยงตัวบุคคลที่ป่วย)
  * `clinic` -> `clinic.clinic` (เชื่อมคลินิกโรคเรื้อรัง เช่น DM เบาหวาน, HT ความดัน)
  * `icd10` -> `icd101.code` (รหัสโรคตามมาตรฐาน ICD-10)
  * `regdate` (วันที่ขึ้นทะเบียนโรคเรื้อรัง)
  * `discharge` (สถานะจำหน่ายออกจากทะเบียนโรคเรื้อรังชุมชน: `Y` = จำหน่ายแล้ว เช่น ย้ายที่อยู่หรือเสียชีวิต)

## ความสัมพันธ์ทั้งหมดที่ผ่านการตรวจสอบกับฐานจริง (เรียงตามชื่อตาราง)

ความสัมพันธ์ตาราง accident_alcohol_type:
- accident_alcohol_type.accident_alcohol_type_id = er_nursing_detail.accident_alcohol_type_id

ความสัมพันธ์ตาราง accident_belt_type:
- accident_belt_type.accident_belt_type_id = er_nursing_detail.accident_belt_type_id

ความสัมพันธ์ตาราง accident_helmet_type:
- accident_helmet_type.accident_helmet_type_id = er_nursing_detail.accident_helmet_type_id

ความสัมพันธ์ตาราง accident_place_type:
- accident_place_type.accident_place_type_id = er_nursing_detail.accident_place_type_id

ความสัมพันธ์ตาราง accident_transport_type:
- accident_transport_type.accident_transport_type_id = er_nursing_detail.accident_transport_type_id

ความสัมพันธ์ตาราง allergy_result:
- allergy_result.allergy_result_id = opd_allergy.allergy_result_id

ความสัมพันธ์ตาราง allergy_seriousness:
- allergy_seriousness.seriousness_id = opd_allergy.seriousness_id

ความสัมพันธ์ตาราง an_stat:
- an_stat.an = ipt.an
- an_stat.an = opitemrece.an
- an_stat.an = referout.vn
- an_stat.pdx = icd101.code

ความสัมพันธ์ตาราง bedno:
- bedno.roomno = roomno.roomno

ความสัมพันธ์ตาราง clinic:
- clinic.clinic = clinicmember.clinic
- clinic.clinic = oapp.clinic

ความสัมพันธ์ตาราง clinic_member_status:
- clinic_member_status.clinic_member_status_id = clinicmember.clinic_member_status_id

ความสัมพันธ์ตาราง clinicmember:
- clinicmember.doctor = doctor.code
- clinicmember.hn = lab_head.hn
- clinicmember.hn = opdscreen.hn
- clinicmember.hn = patient.hn
- clinicmember.hn = referin.hn
- clinicmember.hn = referout.hn
- clinicmember.hn = vn_stat.hn
- clinicmember.send_to_pcu_hcode = hospcode.hospcode

ความสัมพันธ์ตาราง dchstts:
- dchstts.dchstts = ipt.dchstts

ความสัมพันธ์ตาราง dchtype:
- dchtype.dchtype = ipt.dchtype

ความสัมพันธ์ตาราง death:
- death.death_cause = rpt_504_name.id
- death.death_diag_1 = icd101.code
- death.hn = patient.hn

ความสัมพันธ์ตาราง development_screen_type:
- development_screen_type.development_screen_type_id = opdscreen.development_screen_type_id

ความสัมพันธ์ตาราง doctor:
- doctor.code = doctor_operation.doctor
- doctor.code = dtmain.doctor
- doctor.code = er_regist.er_doctor
- doctor.code = er_regist_oper.doctor
- doctor.code = ipt.admdoctor
- doctor.code = ipt.dch_doctor
- doctor.code = ipt_doctor_diag.audit_doctor_code
- doctor.code = ipt_doctor_diag.doctor_code
- doctor.code = lab_head.doctor_code
- doctor.code = oapp.doctor
- doctor.code = opdscreen_audit.doctor_code
- doctor.code = operation_list.request_doctor
- doctor.code = operation_team.doctor
- doctor.code = opitemrece.doctor
- doctor.code = physic_list.doctor
- doctor.code = vn_stat.dx_doctor
- doctor.position_id = doctor_position.id
- doctor.spclty = spclty.spclty

ความสัมพันธ์ตาราง doctor_operation:
- doctor_operation.er_oper_code = er_oper_code.er_oper_code
- doctor_operation.icd9 = icd9cm1.code
- doctor_operation.vn = ovst.vn

ความสัมพันธ์ตาราง drinking_type:
- drinking_type.drinking_type_id = opdscreen.drinking_type_id

ความสัมพันธ์ตาราง drugitems:
- drugitems.icode = med_error.icode
- drugitems.icode = opitemrece.icode

ความสัมพันธ์ตาราง drugitems_property_list:
- drugitems_property_list.icode = opitemrece.icode

ความสัมพันธ์ตาราง drugusage:
- drugusage.drugusage = opitemrece.drugusage

ความสัมพันธ์ตาราง dtmain:
- dtmain.opi_guid = opitemrece.hos_guid
- dtmain.vn = opitemrece.vn
- dtmain.vn = ovst.vn
- dtmain.vn = vn_stat.vn

ความสัมพันธ์ตาราง er_accident_type:
- er_accident_type.er_accident_type_id = er_nursing_detail.er_accident_type_id

ความสัมพันธ์ตาราง er_emergency_type:
- er_emergency_type.er_emergency_type = er_regist.er_emergency_type

ความสัมพันธ์ตาราง er_nursing_detail:
- er_nursing_detail.vn = er_regist.vn

ความสัมพันธ์ตาราง er_oper_code:
- er_oper_code.er_oper_code = er_regist_oper.er_oper_code
- er_oper_code.icd9cm = icd9cm1.code

ความสัมพันธ์ตาราง er_pt_type:
- er_pt_type.er_pt_type = er_regist.er_pt_type

ความสัมพันธ์ตาราง er_regist:
- er_regist.vn = er_regist_oper.vn
- er_regist.vn = opitemrece.vn
- er_regist.vn = ovst.vn
- er_regist.vn = ovstdiag.vn
- er_regist.vn = referout.vn
- er_regist.vn = vn_stat.vn

ความสัมพันธ์ตาราง found_allergy_type:
- found_allergy_type.found_allergy = opdscreen.found_allergy

ความสัมพันธ์ตาราง health_med_operation_item:
- health_med_operation_item.health_med_operation_item_id = health_med_service_operation.health_med_operation_item_id

ความสัมพันธ์ตาราง health_med_provider:
- health_med_provider.health_med_provider_id = health_med_service_operation.health_med_provider_id

ความสัมพันธ์ตาราง health_med_service:
- health_med_service.health_med_service_id = health_med_service_operation.health_med_service_id
- health_med_service.vn = opitemrece.vn
- health_med_service.vn = ovst.vn
- health_med_service.vn = vn_stat.vn

ความสัมพันธ์ตาราง holiday:
- holiday.holiday_date = ovst.vstdate

ความสัมพันธ์ตาราง hospcode:
- hospcode.hospcode = ovst.hospmain
- hospcode.hospcode = ovst.hospsub
- hospcode.hospcode = patient.hcode
- hospcode.hospcode = referin.refer_hospcode
- hospcode.hospcode = referout.refer_hospcode

ความสัมพันธ์ตาราง icd101:
- icd101.code = iptdiag.icd10
- icd101.code = ovstdiag.icd10
- icd101.code = referout.pdx
- icd101.code = vn_stat.pdx

ความสัมพันธ์ตาราง icd9cm1:
- icd9cm1.code = iptoprt.icd9
- icd9cm1.code = operation_detail.icdcode
- icd9cm1.code = ovstdiag.icd10

ความสัมพันธ์ตาราง income:
- income.income = nondrugitems.income

ความสัมพันธ์ตาราง ipd_nurse_note:
- ipd_nurse_note.an = ipt.an

ความสัมพันธ์ตาราง ipt:
- ipt.an = ipt_doctor_diag.an
- ipt.an = ipt_doctor_list.an
- ipt.an = ipt_pregnancy.an
- ipt.an = iptadm.an
- ipt.an = iptbedmove.an
- ipt.an = iptdiag.an
- ipt.an = iptoprt.an
- ipt.an = lab_head.vn
- ipt.an = opitemrece.an
- ipt.an = ovst.an
- ipt.an = referout.vn
- ipt.hn = ovst.hn
- ipt.hn = patient.hn
- ipt.pttype = pttype.pttype
- ipt.vn = referin.vn
- ipt.ward = ward.ward

ความสัมพันธ์ตาราง ipt_pregnancy:
- ipt_pregnancy.deliver_type = ipt_pregnancy_deliver_type.id

ความสัมพันธ์ตาราง ipt_pttype:
- ipt_pttype.an = opitemrece.an
- ipt_pttype.pttype = opitemrece.pttype

ความสัมพันธ์ตาราง kskdepartment:
- kskdepartment.depcode = oapp.depcode
- kskdepartment.depcode = opitemrece.dep_code
- kskdepartment.depcode = ovst.cur_dep
- kskdepartment.depcode = ovst.main_dep

ความสัมพันธ์ตาราง lab_head:
- lab_head.hn = patient.hn
- lab_head.lab_order_number = lab_order.lab_order_number
- lab_head.reporter_name = opduser.loginname
- lab_head.vn = opitemrece.vn
- lab_head.vn = ovst.vn
- lab_head.vn = vn_stat.vn

ความสัมพันธ์ตาราง lab_items:
- lab_items.lab_items_code = lab_order.lab_items_code

ความสัมพันธ์ตาราง marrystatus:
- marrystatus.code = patient.marrystatus

ความสัมพันธ์ตาราง med_error:
- med_error.hn = patient.hn
- med_error.med_error_process_type_id = med_error_process_type.med_error_process_type_id
- med_error.med_error_risk_type_id = med_error_risk_type.med_error_risk_type_id

ความสัมพันธ์ตาราง name506:
- name506.code = surveil_member.code506

ความสัมพันธ์ตาราง nationality:
- nationality.nationality = patient.citizenship
- nationality.nationality = patient.nationality

ความสัมพันธ์ตาราง nondrugitems:
- nondrugitems.icode = opitemrece.icode

ความสัมพันธ์ตาราง oapp:
- oapp.hn = ovst.hn
- oapp.nextdate = ovst.vstdate

ความสัมพันธ์ตาราง occupation:
- occupation.occupation = patient.occupation

ความสัมพันธ์ตาราง opd_allergy:
- opd_allergy.hn = patient.hn

ความสัมพันธ์ตาราง opd_dep_queue:
- opd_dep_queue.depcode = ovst.cur_dep
- opd_dep_queue.vn = ovst.vn

ความสัมพันธ์ตาราง opd_ill_history:
- opd_ill_history.hn = referin.hn
- opd_ill_history.hn = referout.hn

ความสัมพันธ์ตาราง opd_qs_slot:
- opd_qs_slot.vn = ovst.vn

ความสัมพันธ์ตาราง opdscreen:
- opdscreen.hn = patient.hn
- opdscreen.hn = person.patient_hn
- opdscreen.smoking_type_id = smoking_type.smoking_type_id
- opdscreen.vaccine_screen_type_id = vaccine_screen_type.vaccine_screen_type_id
- opdscreen.vn = ovst.vn

ความสัมพันธ์ตาราง opdscreen_advice:
- opdscreen_advice.opdscreen_advice_item_id = opdscreen_advice_item.opdscreen_advice_item_id

ความสัมพันธ์ตาราง opdscreen_audit:
- opdscreen_audit.vn = ovst.vn

ความสัมพันธ์ตาราง opdscreen_bp:
- opdscreen_bp.vn = ovst.vn

ความสัมพันธ์ตาราง opduser:
- opduser.loginname = opitemrece.staff
- opduser.loginname = patient_log.staff

ความสัมพันธ์ตาราง operation_anes:
- operation_anes.anes_type_id = operation_anes_type.anes_type_id
- operation_anes.operation_id = operation_list.operation_id
- operation_anes.technique_id = operation_anes_technique.technique_id

ความสัมพันธ์ตาราง operation_anes_oper:
- operation_anes_oper.operation_anes_oper_id = operation_anes_oper_list.operation_anes_oper_id

ความสัมพันธ์ตาราง operation_anes_oper_list:
- operation_anes_oper_list.operation_id = operation_list.operation_id

ความสัมพันธ์ตาราง operation_anes_physical_status:
- operation_anes_physical_status.operation_anes_physical_status_id = operation_list.operation_anes_physical_status_id

ความสัมพันธ์ตาราง operation_detail:
- operation_detail.operation_id = operation_list.operation_id
- operation_detail.operation_item_id = operation_item.operation_item_id

ความสัมพันธ์ตาราง operation_emergency:
- operation_emergency.emergency_id = operation_list.emergency_id

ความสัมพันธ์ตาราง operation_list:
- operation_list.hn = patient.hn
- operation_list.operation_id = operation_team.operation_id
- operation_list.operation_list_anes_type_id = operation_list_anes_type.operation_list_anes_type_id
- operation_list.operation_type_id = operation_type.operation_type_id
- operation_list.room_id = operation_room.room_id
- operation_list.spclty = spclty.spclty
- operation_list.status_id = operation_status.status_id

ความสัมพันธ์ตาราง opitemrece:
- opitemrece.hn = patient.hn
- opitemrece.hos_guid = physic_list.opi_guid
- opitemrece.icode = s_drugitems.icode
- opitemrece.pttype = pttype.pttype
- opitemrece.pttype = visit_pttype.pttype
- opitemrece.sp_use = sp_use.sp_use
- opitemrece.vn = ovst.vn
- opitemrece.vn = physic_list.vn
- opitemrece.vn = visit_pttype.vn
- opitemrece.vn = vn_stat.vn

ความสัมพันธ์ตาราง ovst:
- ovst.hn = patient.hn
- ovst.ovstist = ovstist.ovstist
- ovst.ovstost = ovstost.ovstost
- ovst.pttype = pttype.pttype
- ovst.vn = ovstdiag.vn
- ovst.vn = person_anc_service.vn
- ovst.vn = physic_list.vn
- ovst.vn = referin.vn
- ovst.vn = referout.vn
- ovst.vn = rx_stat.vn
- ovst.vn = visit_pttype.vn
- ovst.vn = vn_stat.vn
- ovst.vstdate = patient.firstday

ความสัมพันธ์ตาราง patient:
- patient.amppart = thaiaddress.amppart
- patient.chwpart = thaiaddress.chwpart
- patient.hn = referin.hn
- patient.hn = referout.hn
- patient.hn = surveil_member.hn
- patient.pttype = pttype.pttype
- patient.religion = religion.religion
- patient.sex = sex.code
- patient.tmbpart = thaiaddress.tmbpart

ความสัมพันธ์ตาราง patient_relation_address:
- patient_relation_address.amppart = thaiaddress.amppart
- patient_relation_address.chwpart = thaiaddress.chwpart
- patient_relation_address.patient_relation_type_id = patient_relation_type.patient_relation_type_id
- patient_relation_address.tmbpart = thaiaddress.tmbpart

ความสัมพันธ์ตาราง person:
- person.patient_hn = vn_stat.hn
- person.village_id = village.village_id

ความสัมพันธ์ตาราง physic_list:
- physic_list.vn = vn_stat.vn

ความสัมพันธ์ตาราง provis_instype:
- provis_instype.code = pttype.nhso_code

ความสัมพันธ์ตาราง pttype:
- pttype.pttype = visit_pttype.pttype
- pttype.pttype = vn_stat.pttype
- pttype.pttype_price_group_id = pttype_price_group.pttype_price_group_id

ความสัมพันธ์ตาราง referin:
- referin.vn = vn_stat.vn

ความสัมพันธ์ตาราง referout:
- referout.vn = vn_stat.vn

ความสัมพันธ์ตาราง visit_pttype:
- visit_pttype.vn = vn_stat.vn

ความสัมพันธ์ตาราง xray_items:
- xray_items.xray_items_code = xray_report.xray_items_code
