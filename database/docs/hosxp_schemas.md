# โครงสร้างตาราง HOSxP ที่ SmartData ใช้

> **สร้างอัตโนมัติ — ห้ามแก้ด้วยมือ** · `php artisan schema:docs --connection=hosxp` · ตั้งค่า `config/schema_docs.php`
> ฐาน `hosxe` (connection `hosxp`) · สร้างเมื่อ 1 ม.ค. 2570 15:59 · 221 จาก 7416 ตาราง
> **ที่มาของรายการ:** 💻 โค้ดใน app/ · 🫏 ดองกี้ (allowedTables / Context Service) · ➕ extra_tables ใน config
> 🔒 = ข้อมูลส่วนบุคคล **ห้าม SELECT ออกมาแสดง** (ใช้ JOIN/WHERE ได้ เช่น `HR_CID`; คัดกรองแบบเผื่อไว้ จึงรวมเบอร์หน่วยงาน/ผู้ขายด้วย) · จำนวนแถวเป็นค่าประมาณจาก information_schema · "ข้อมูลล่าสุด" = MAX ของคอลัมน์วันที่ที่มี index
> ⚠ = ไม่มีข้อมูล หรือข้อมูลล่าสุดเก่ากว่า 6 เดือน · ความสัมพันธ์ระหว่างตารางดูที่ `hosxp_relations.md`
> คอลัมน์ต่างกันตามเวอร์ชัน — ติดตั้งที่ รพ. อื่นให้รันคำสั่งนี้ใหม่แล้วเทียบ `git diff`

## สารบัญ

| ตาราง | ที่มา | แถว (ประมาณ) | ข้อมูลล่าสุด | คำอธิบาย |
|---|---|--:|---|---|
| [`accident_alcohol_type`](#accident_alcohol_type) | 💻🫏 | 3 | - |  |
| [`accident_belt_type`](#accident_belt_type) | 💻🫏 | 3 | - |  |
| [`accident_helmet_type`](#accident_helmet_type) | 💻🫏 | 3 | - |  |
| [`accident_place_type`](#accident_place_type) | 💻🫏 | 13 | - |  |
| [`accident_transport_type`](#accident_transport_type) | 💻🫏 | 15 | - |  |
| [`allergy_confirm`](#allergy_confirm) | ➕ | 893 | 28 ธ.ค. 2569 |  |
| [`allergy_result`](#allergy_result) | 💻🫏 | 5 | - |  |
| [`allergy_seriousness`](#allergy_seriousness) | 💻🫏 | 8 | - |  |
| [`an_stat`](#an_stat) | 💻🫏 | 75,436 | 28 ธ.ค. 2569 |  |
| [`antimicrobial_order`](#antimicrobial_order) | ➕ | 810 | 28 ธ.ค. 2569 |  |
| [`antimicrobial_review`](#antimicrobial_review) | ➕ | 72 | 27 ธ.ค. 2569 |  |
| [`assessment_head`](#assessment_head) | 💻🫏 | 58,710 | - |  |
| [`bedno`](#bedno) | 💻🫏 | 1,151 | - |  |
| [`clinic`](#clinic) | 💻🫏 | 33 | - |  |
| [`clinic_member_status`](#clinic_member_status) | 💻🫏 | 12 | - |  |
| [`clinicmember`](#clinicmember) | 💻🫏 | 17,274 | - |  |
| [`dchstts`](#dchstts) | 💻🫏 | 9 | - |  |
| [`dchtype`](#dchtype) | 💻🫏 | 7 | - |  |
| [`ddi_alert_log`](#ddi_alert_log) | ➕ | 22,694 | 28 ธ.ค. 2569 |  |
| [`death`](#death) | 💻🫏 | 5,454 | 21 ธ.ค. 2569 |  |
| [`development_screen_type`](#development_screen_type) | 💻🫏 | 2 | - |  |
| [`doctor`](#doctor) | 💻🫏 | 370 | - |  |
| [`doctor_cert`](#doctor_cert) | ➕ | 108,176 | 28 ธ.ค. 2569 |  |
| [`doctor_consult`](#doctor_consult) | ➕ | 3,571 | 25 ธ.ค. 2569 |  |
| [`doctor_operation`](#doctor_operation) | 💻🫏 | 979,968 | - |  |
| [`doctor_position`](#doctor_position) | 💻🫏 | 22 | - |  |
| [`drinking_type`](#drinking_type) | 💻🫏 | 3 | - |  |
| [`drp_problem_list`](#drp_problem_list) | ➕ | 142 | 30 พ.ย. 2569 |  |
| [`drp_problem_list_cloud`](#drp_problem_list_cloud) | ➕ | 131 | 3 พ.ย. 2569 |  |
| [`drugitems`](#drugitems) | 💻🫏 | 1,485 | - |  |
| [`drugitems_property`](#drugitems_property) | 💻🫏 | 15 | - |  |
| [`drugitems_property_list`](#drugitems_property_list) | 💻🫏 | 178 | - |  |
| [`drugitems_ref_code`](#drugitems_ref_code) | 💻🫏 | 1,449 | - |  |
| [`drugusage`](#drugusage) | 💻🫏 | 323,370 | - |  |
| [`dtdn`](#dtdn) | ➕ | 69,106 | 28 ธ.ค. 2569 |  |
| [`dtmain`](#dtmain) | 💻🫏 | 228,177 | 28 ธ.ค. 2569 |  |
| [`er_accident_type`](#er_accident_type) | 💻🫏 | 19 | - |  |
| [`er_emergency_type`](#er_emergency_type) | 💻🫏 | 5 | - |  |
| [`er_nursing_detail`](#er_nursing_detail) | 💻🫏 | 393,447 | - |  |
| [`er_oper_code`](#er_oper_code) | 💻🫏 | 288 | - |  |
| [`er_pt_type`](#er_pt_type) | 💻🫏 | 4 | - |  |
| [`er_regist`](#er_regist) | 💻🫏 | 538,186 | 28 ธ.ค. 2569 |  |
| [`er_regist_oper`](#er_regist_oper) | 💻🫏 | 416,287 | - |  |
| [`eye_organ_donate`](#eye_organ_donate) | ➕ | 71,363 | 28 ธ.ค. 2569 |  |
| [`found_allergy_type`](#found_allergy_type) | 💻🫏 | 4 | - |  |
| [`had_idc_event`](#had_idc_event) | ➕ | 258 | 28 ธ.ค. 2569 |  |
| [`health_med_operation_item`](#health_med_operation_item) | 💻🫏 | 493 | - |  |
| [`health_med_provider`](#health_med_provider) | 💻🫏 | 8 | - |  |
| [`health_med_service`](#health_med_service) | 💻🫏 | 72,143 | 28 ธ.ค. 2569 |  |
| [`health_med_service_operation`](#health_med_service_operation) | 💻🫏 | 117,957 | - |  |
| [`holiday`](#holiday) | 💻🫏 | 4,681 | 2 ม.ค. 2570 |  |
| [`hospcode`](#hospcode) | 💻🫏 | 82,773 | - |  |
| [`house`](#house) | 🫏 | 1,414 | 24 ธ.ค. 2569 |  |
| [`icd101`](#icd101) | 💻🫏 | 37,873 | - |  |
| [`icd9cm1`](#icd9cm1) | 💻🫏 | 6,977 | - |  |
| [`inc_ipd_stat`](#inc_ipd_stat) | ➕ | 78,355 | 28 ธ.ค. 2569 |  |
| [`inc_opd_stat`](#inc_opd_stat) | ➕ | 2,054,249 | 28 ธ.ค. 2569 |  |
| [`incith`](#incith) | ➕ | 553,299 | 28 ธ.ค. 2569 |  |
| [`income`](#income) | 💻🫏 | 19 | - |  |
| [`incoth`](#incoth) | ➕ | 4,882,689 | 28 ธ.ค. 2569 |  |
| [`ipd_do_nurse_plan`](#ipd_do_nurse_plan) | 💻🫏 | 928,439 | - |  |
| [`ipd_doctor_order`](#ipd_doctor_order) | 💻🫏 | 102,618 | 28 ธ.ค. 2569 |  |
| [`ipd_doctor_order_detail`](#ipd_doctor_order_detail) | ➕ | 425,076 | 28 ธ.ค. 2569 |  |
| [`ipd_doctor_order_summary`](#ipd_doctor_order_summary) | 💻🫏 | 48,763 | - |  |
| [`ipd_nurse_diagnosis`](#ipd_nurse_diagnosis) | 💻🫏 | 307,113 | - |  |
| [`ipd_nurse_note`](#ipd_nurse_note) | 💻🫏 | 273,100 | 28 ธ.ค. 2569 |  |
| [`ipd_nurse_note_classify`](#ipd_nurse_note_classify) | ➕ | 50 | 5 ต.ค. 2569 |  |
| [`ipd_presc_machine_batch`](#ipd_presc_machine_batch) | ➕ | 1,544 | 27 ธ.ค. 2569 |  |
| [`ipt`](#ipt) | 💻🫏 | 78,360 | 28 ธ.ค. 2569 |  |
| [`ipt_bed_stat`](#ipt_bed_stat) | ➕ | 186,361 | 28 ธ.ค. 2569 |  |
| [`ipt_blood_glu_test_list`](#ipt_blood_glu_test_list) | ➕ | 32 | 25 ธ.ค. 2569 |  |
| [`ipt_chart_add`](#ipt_chart_add) | ➕ | 72,031 | 29 ธ.ค. 2569 |  |
| [`ipt_discharge`](#ipt_discharge) | 💻🫏 | 54,859 | - |  |
| [`ipt_doctor_diag`](#ipt_doctor_diag) | 💻🫏 | 20,121 | - |  |
| [`ipt_doctor_list`](#ipt_doctor_list) | 💻🫏 | 66,296 | - |  |
| [`ipt_income_auto_charge`](#ipt_income_auto_charge) | ➕ | 487,417 | 27 ธ.ค. 2569 |  |
| [`ipt_labour`](#ipt_labour) | 💻🫏 | 1,047 | - |  |
| [`ipt_order_no`](#ipt_order_no) | 💻🫏 | 800,887 | 28 ธ.ค. 2569 |  |
| [`ipt_pregnancy`](#ipt_pregnancy) | 💻🫏 | 1,151 | - |  |
| [`ipt_pregnancy_deliver_type`](#ipt_pregnancy_deliver_type) | 💻🫏 | 5 | - |  |
| [`ipt_pttype`](#ipt_pttype) | 💻🫏 | 80,025 | - |  |
| [`iptadm`](#iptadm) | 💻🫏 | 107,073 | 3 ก.ย. 2563 ⚠ |  |
| [`iptbedmove`](#iptbedmove) | 💻🫏 | 53,742 | - |  |
| [`iptdiag`](#iptdiag) | 💻🫏 | 188,769 | - |  |
| [`iptoprt`](#iptoprt) | 💻🫏 | 98,670 | 25 ธ.ค. 2569 |  |
| [`kskdepartment`](#kskdepartment) | 💻🫏 | 46 | 28 ธ.ค. 2569 |  |
| [`lab_app_head`](#lab_app_head) | ➕ | 66,998 | 29 ธ.ค. 2569 |  |
| [`lab_head`](#lab_head) | 💻🫏 | 755,893 | 28 ธ.ค. 2569 |  |
| [`lab_items`](#lab_items) | 💻🫏 | 474 | - |  |
| [`lab_lis_track`](#lab_lis_track) | ➕ | 1,151,259 | 28 ธ.ค. 2569 |  |
| [`lab_order`](#lab_order) | 💻🫏 | 11,799,231 | 1 พ.ย. 2554 ⚠ |  |
| [`marrystatus`](#marrystatus) | 💻🫏 | 7 | - |  |
| [`med_error`](#med_error) | 💻🫏 | 5,187 | - |  |
| [`med_error_process_type`](#med_error_process_type) | 💻🫏 | 5 | - |  |
| [`med_error_risk_type`](#med_error_risk_type) | 💻🫏 | 9 | - |  |
| [`medpay_ipd`](#medpay_ipd) | ➕ | 2,334,844 | 28 ธ.ค. 2569 |  |
| [`medplan_ipd`](#medplan_ipd) | ➕ | 685,714 | 28 ธ.ค. 2569 |  |
| [`name506`](#name506) | 💻🫏 | 76 | - |  |
| [`nationality`](#nationality) | 💻🫏 | 93 | - |  |
| [`nondrugitems`](#nondrugitems) | 💻🫏 | 2,127 | - |  |
| [`nutrition_food_notification`](#nutrition_food_notification) | ➕ | 18,363 | 28 ธ.ค. 2569 |  |
| [`nutrition_food_ord`](#nutrition_food_ord) | ➕ | 128,727 | 28 ธ.ค. 2569 |  |
| [`nutrition_food_ord_detail`](#nutrition_food_ord_detail) | ➕ | 526,347 | 31 ธ.ค. 2569 |  |
| [`nutrition_food_pf_detail`](#nutrition_food_pf_detail) | ➕ | 1,071,748 | 2 ม.ค. 2570 |  |
| [`oapp`](#oapp) | 💻🫏 | 546,610 | 28 ธ.ค. 2569 |  |
| [`occupation`](#occupation) | 💻🫏 | 126 | - |  |
| [`opd_allergy`](#opd_allergy) | 💻🫏 | 1,658 | 22 ธ.ค. 2569 |  |
| [`opd_dep_queue`](#opd_dep_queue) | 💻🫏 | 2,176,426 | 28 ธ.ค. 2569 |  |
| [`opd_ill_history`](#opd_ill_history) | 💻🫏 | 61,087 | - |  |
| [`opd_observe`](#opd_observe) | ➕ | 2,224 | 26 ก.ค. 2563 ⚠ |  |
| [`opd_qs_room_sub_queue`](#opd_qs_room_sub_queue) | 💻🫏 | 639,968 | - |  |
| [`opd_qs_slot`](#opd_qs_slot) | 💻🫏 | 664,484 | 28 ธ.ค. 2569 |  |
| [`opdconfig`](#opdconfig) | 💻 | 1 | - |  |
| [`opdscan`](#opdscan) | ➕ | 120,839 | 28 ธ.ค. 2569 |  |
| [`opdscreen`](#opdscreen) | 💻🫏 | 2,050,577 | 28 ธ.ค. 2569 |  |
| [`opdscreen_advice`](#opdscreen_advice) | 💻🫏 | 2,848,526 | - |  |
| [`opdscreen_advice_item`](#opdscreen_advice_item) | 💻🫏 | 191 | - |  |
| [`opdscreen_audit`](#opdscreen_audit) | 💻🫏 | 24,089 | - |  |
| [`opdscreen_bp`](#opdscreen_bp) | 💻🫏 | 914,217 | 28 ธ.ค. 2569 |  |
| [`opdscreen_doctor_pe`](#opdscreen_doctor_pe) | 💻🫏 | 1,069,982 | - |  |
| [`opduser`](#opduser) | 💻🫏 | 231 | - |  |
| [`operation_anes`](#operation_anes) | 💻🫏 | 459 | - |  |
| [`operation_anes_oper`](#operation_anes_oper) | 💻🫏 | 18 | - |  |
| [`operation_anes_oper_list`](#operation_anes_oper_list) | 💻🫏 | 277 | - |  |
| [`operation_anes_physical_status`](#operation_anes_physical_status) | 💻🫏 | 10 | - |  |
| [`operation_anes_technique`](#operation_anes_technique) | 💻🫏 | 5 | - |  |
| [`operation_anes_type`](#operation_anes_type) | 💻🫏 | 4 | - |  |
| [`operation_cancel`](#operation_cancel) | ➕ | 14 | 29 ต.ค. 2569 |  |
| [`operation_detail`](#operation_detail) | 💻🫏 | 2,010 | - |  |
| [`operation_emergency`](#operation_emergency) | 💻🫏 | 2 | - |  |
| [`operation_item`](#operation_item) | 💻🫏 | 1,114 | - |  |
| [`operation_list`](#operation_list) | 💻🫏 | 2,276 | 25 ธ.ค. 2569 |  |
| [`operation_list_anes_type`](#operation_list_anes_type) | 💻🫏 | 4 | - |  |
| [`operation_room`](#operation_room) | 💻🫏 | 3 | - |  |
| [`operation_room_procedure`](#operation_room_procedure) | 💻🫏 | 151 | - |  |
| [`operation_set`](#operation_set) | ➕ | 1,977 | 25 ธ.ค. 2569 |  |
| [`operation_status`](#operation_status) | 💻🫏 | 4 | - |  |
| [`operation_team`](#operation_team) | 💻🫏 | 6,003 | - |  |
| [`operation_type`](#operation_type) | 💻🫏 | 2 | - |  |
| [`opitemrece`](#opitemrece) | 💻🫏 | 13,465,631 | 28 ธ.ค. 2569 |  |
| [`opitemrece_discount`](#opitemrece_discount) | ➕ | 1,492 | 24 ส.ค. 2569 |  |
| [`ovst`](#ovst) | 💻🫏 | 2,047,002 | 28 ธ.ค. 2569 |  |
| [`ovst_doctor_diag`](#ovst_doctor_diag) | 💻🫏 | 2,393,337 | - |  |
| [`ovst_doctor_sign`](#ovst_doctor_sign) | ➕ | 2,743,020 | 28 ธ.ค. 2569 |  |
| [`ovst_queue_check`](#ovst_queue_check) | ➕ | 841,759 | 28 ธ.ค. 2569 |  |
| [`ovst_seq`](#ovst_seq) | ➕ | 2,453,042 | 28 ธ.ค. 2569 |  |
| [`ovst_service_time`](#ovst_service_time) | 💻🫏 | 1,660,923 | - |  |
| [`ovstdiag`](#ovstdiag) | 💻🫏 | 4,275,559 | 28 ธ.ค. 2569 |  |
| [`ovstist`](#ovstist) | 💻🫏 | 13 | - |  |
| [`ovstost`](#ovstost) | 💻🫏 | 27 | - |  |
| [`paidst`](#paidst) | 🫏 | 5 | - |  |
| [`patient`](#patient) | 💻🫏 | 77,399 | 28 ธ.ค. 2569 |  |
| [`patient_arrear`](#patient_arrear) | ➕ | 1,471 | 15 ธ.ค. 2569 |  |
| [`patient_finance_deposit`](#patient_finance_deposit) | ➕ | 1,513 | 15 พ.ค. 2568 ⚠ |  |
| [`patient_history`](#patient_history) | 💻🫏 | 59,161 | - |  |
| [`patient_history_hpi`](#patient_history_hpi) | 💻🫏 | 1,053,205 | - |  |
| [`patient_log`](#patient_log) | 💻 | 192,239 | - |  |
| [`patient_relation_address`](#patient_relation_address) | 💻 | 190,290 | - |  |
| [`patient_relation_type`](#patient_relation_type) | 💻🫏 | 4 | - |  |
| [`patient_visit_doctor_note`](#patient_visit_doctor_note) | 💻🫏 | 40,285 | - |  |
| [`person`](#person) | 💻🫏 | 71,297 | 28 ธ.ค. 2569 |  |
| [`person_anc`](#person_anc) | ➕ | 2,751 | 19 ธ.ค. 2569 |  |
| [`person_anc_other_precare`](#person_anc_other_precare) | ➕ | 5,737 | 8 พ.ย. 2569 |  |
| [`person_anc_service`](#person_anc_service) | 💻🫏 | 12,701 | - |  |
| [`person_chronic`](#person_chronic) | 🫏 | 6,032 | - |  |
| [`person_death`](#person_death) | ➕ | 6,620 | 6 ธ.ค. 2569 |  |
| [`person_epi`](#person_epi) | ➕ | 1,791 | 24 ธ.ค. 2569 |  |
| [`person_vaccine`](#person_vaccine) | 🫏 | 140 | - |  |
| [`person_vaccine_list`](#person_vaccine_list) | ➕ | 23,307 | 18 ธ.ค. 2569 |  |
| [`person_wbc`](#person_wbc) | ➕ | 2,337 | 23 ธ.ค. 2569 |  |
| [`physic_list`](#physic_list) | 💻🫏 | 244,139 | - |  |
| [`physic_main_regist`](#physic_main_regist) | ➕ | 5,571 | 28 ธ.ค. 2569 |  |
| [`physic_plan`](#physic_plan) | ➕ | 58,241 | 28 ธ.ค. 2569 |  |
| [`physic_plan_detail`](#physic_plan_detail) | ➕ | 101,659 | 28 ธ.ค. 2569 |  |
| [`physic_plan_doctor`](#physic_plan_doctor) | ➕ | 104,630 | 28 ธ.ค. 2569 |  |
| [`physic_plan_ipd_detail`](#physic_plan_ipd_detail) | ➕ | 1,015 | 23 ธ.ค. 2569 |  |
| [`physic_planing`](#physic_planing) | ➕ | 6,627 | 28 ธ.ค. 2569 |  |
| [`physic_register`](#physic_register) | 💻🫏 | 14,557 | - |  |
| [`provis_instype`](#provis_instype) | 💻🫏 | 139 | - |  |
| [`provis_typedis`](#provis_typedis) | 🫏 | 12 | - |  |
| [`pttype`](#pttype) | 💻🫏 | 167 | - |  |
| [`pttype_items_price`](#pttype_items_price) | 🫏 | 2,249 | - |  |
| [`pttype_price_group`](#pttype_price_group) | 💻🫏 | 6 | - |  |
| [`rad_doctor_confirm`](#rad_doctor_confirm) | ➕ | 64 | 27 ธ.ค. 2569 |  |
| [`rcpt_arrear`](#rcpt_arrear) | 🫏 | 3,847 | 2 ก.ย. 2563 ⚠ |  |
| [`rcpt_debt`](#rcpt_debt) | 🫏 | 298,894 | 28 ธ.ค. 2569 |  |
| [`rcpt_debt_edc_void`](#rcpt_debt_edc_void) | ➕ | 27 | 25 ธ.ค. 2569 |  |
| [`rcpt_print`](#rcpt_print) | 🫏 | 271,067 | 28 ธ.ค. 2569 |  |
| [`rcpt_print_detail`](#rcpt_print_detail) | 🫏 | 458,887 | - |  |
| [`rdu_alert_log`](#rdu_alert_log) | ➕ | 1,262 | 28 ธ.ค. 2569 |  |
| [`rdu_medrec_task`](#rdu_medrec_task) | ➕ | 133 | 28 ธ.ค. 2569 |  |
| [`refer_interhosp_event`](#refer_interhosp_event) | ➕ | 97 | 28 ธ.ค. 2569 |  |
| [`referin`](#referin) | 💻🫏 | 1,628 | 23 ธ.ค. 2569 |  |
| [`referout`](#referout) | 💻🫏 | 69,765 | 28 ธ.ค. 2569 |  |
| [`religion`](#religion) | 💻🫏 | 11 | - |  |
| [`roomno`](#roomno) | 💻🫏 | 50 | - |  |
| [`rpt_504_code`](#rpt_504_code) | 💻🫏 | 36 | - |  |
| [`rpt_504_name`](#rpt_504_name) | 💻🫏 | 21 | - |  |
| [`rpt_505_code`](#rpt_505_code) | 💻🫏 | 112 | - |  |
| [`rpt_505_name`](#rpt_505_name) | 💻🫏 | 75 | - |  |
| [`rx_stat`](#rx_stat) | 💻🫏 | 425,728 | 28 ธ.ค. 2569 |  |
| [`s_drugitems`](#s_drugitems) | 💻🫏 | 4,067 | - |  |
| [`service_time`](#service_time) | ➕ | 1,772,013 | 28 ธ.ค. 2569 |  |
| [`sex`](#sex) | 💻🫏 | 2 | - |  |
| [`smoking_type`](#smoking_type) | 💻🫏 | 4 | - |  |
| [`sp_use`](#sp_use) | 💻🫏 | 300,128 | - |  |
| [`spclty`](#spclty) | 💻🫏 | 29 | - |  |
| [`surveil_member`](#surveil_member) | 💻🫏 | 30,648 | 27 ธ.ค. 2569 |  |
| [`system_backup_log`](#system_backup_log) | 💻 | 2,268 | 27 ธ.ค. 2569 |  |
| [`thaiaddress`](#thaiaddress) | 💻🫏 | 9,997 | - |  |
| [`vaccine_screen_type`](#vaccine_screen_type) | 💻🫏 | 2 | - |  |
| [`village`](#village) | 💻🫏 | 8 | - |  |
| [`village_student`](#village_student) | ➕ | 7,433 | 28 ธ.ค. 2569 |  |
| [`visit_pttype`](#visit_pttype) | 💻🫏 | 2,291,137 | - |  |
| [`vn_stat`](#vn_stat) | 💻🫏 | 2,043,622 | 28 ธ.ค. 2569 |  |
| [`ward`](#ward) | 💻🫏 | 10 | - |  |
| [`ward_admit_snapshot`](#ward_admit_snapshot) | ➕ | 274,183 | 31 ธ.ค. 2569 |  |
| [`xray_head`](#xray_head) | 🫏 | 148,983 | 28 ธ.ค. 2569 |  |
| [`xray_items`](#xray_items) | 💻🫏 | 281 | - |  |
| [`xray_report`](#xray_report) | 💻🫏 | 208,115 | 26 ต.ค. 2569 |  |
| [`xrayxn`](#xrayxn) | ➕ | 93,998 | 28 ธ.ค. 2569 |  |

---

### accident_alcohol_type

* แถว ~3 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (accident_alcohol_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `accident_alcohol_type_id` | int(11) NOT NULL | PRI |  |
| `accident_alcohol_type_name` | varchar(200) | UNI |  |
| `hos_guid` | char(38) | MUL |  |
| `is_code` | varchar(1) |  |  |

---

### accident_belt_type

* แถว ~3 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (accident_belt_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `accident_belt_type_id` | int(11) NOT NULL | PRI |  |
| `accident_belt_type_name` | varchar(200) | UNI |  |
| `hos_guid` | char(38) | MUL |  |
| `is_code` | varchar(1) |  |  |

---

### accident_helmet_type

* แถว ~3 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (accident_helmet_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `accident_helmet_type_id` | int(11) NOT NULL | PRI |  |
| `accident_helmet_type_name` | varchar(200) | UNI |  |
| `hos_guid` | char(38) | MUL |  |
| `is_code` | varchar(1) |  |  |

---

### accident_place_type

* แถว ~13 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (accident_place_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `accident_place_type_id` | int(11) NOT NULL | PRI |  |
| `accident_place_type_name` | varchar(200) | UNI |  |
| `hos_guid` | char(38) | MUL |  |
| `is_code` | varchar(1) |  |  |
| `export_code` | varchar(10) |  |  |

---

### accident_transport_type

* แถว ~15 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (accident_transport_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `accident_transport_type_id` | int(11) NOT NULL | PRI |  |
| `accident_transport_type_name` | varchar(150) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `is_code` | varchar(1) |  |  |
| `export_code` | varchar(2) |  |  |

---

### allergy_confirm

* แถว ~893 · ข้อมูลล่าสุด (confirm_date_time) 28 ธ.ค. 2569
* Index: (confirm_date_time) · (hos_guid) · (opi_guid) · (vn) · (vn, opi_guid) · (opi_guid, vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `confirm_id` | int(11) NOT NULL | PRI |  |
| `confirm_date_time` | datetime | MUL |  |
| `hn` | varchar(9) |  |  |
| `agent` | varchar(150) |  |  |
| `doctor` | varchar(15) |  |  |
| `staff` | varchar(50) |  |  |
| `confirm_type` | varchar(10) |  |  |
| `remark` | text |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `vn` | varchar(12) | MUL |  |
| `opi_guid` | varchar(38) | MUL |  |

---

### allergy_result

* แถว ~5 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`
* Index: (hos_guid) · UNIQUE (result_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `allergy_result_id` | int(11) NOT NULL | PRI |  |
| `result_name` | varchar(250) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### allergy_seriousness

* แถว ~8 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`
* Index: (hos_guid) · UNIQUE (seiousness_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `seriousness_id` | int(11) NOT NULL | PRI |  |
| `seiousness_name` | varchar(250) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### an_stat

* แถว ~75,436 · ข้อมูลล่าสุด (regdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/LrController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/PhysicController.php` และอีก 5 ไฟล์
* Index: (dchdate) · (hn, regdate) · (hn, regdate) · (hos_guid) · (regdate) · (pcode) · (pttype)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `pdx` | varchar(6) |  |  |
| `hn` | varchar(9) | MUL |  |
| `dx0` | varchar(6) |  |  |
| `dx1` | varchar(6) |  |  |
| `dx2` | varchar(6) |  |  |
| `dx3` | varchar(6) |  |  |
| `dx4` | varchar(6) |  |  |
| `dx5` | varchar(6) |  |  |
| `sex` | char(1) |  |  |
| `age_y` | tinyint(4) |  |  |
| `age_m` | tinyint(4) |  |  |
| `age_d` | tinyint(4) |  |  |
| `aid` | varchar(6) |  |  |
| `count_in_month` | tinyint(4) |  |  |
| `count_in_year` | tinyint(4) |  |  |
| `pttype` | char(2) | MUL |  |
| `income` | double(15,3) |  |  |
| `lastvisit` | int(4) |  |  |
| `regdate` | date | MUL |  |
| `dchdate` | date | MUL |  |
| `admdate` | int(11) |  |  |
| `drg` | varchar(6) |  |  |
| `rw` | double(15,5) |  |  |
| `los` | double(15,3) |  |  |
| `ot` | double(15,3) |  |  |
| `spclty` | char(2) |  |  |
| `ward` | varchar(4) |  |  |
| `print_done` | char(1) |  |  |
| `print_count` | tinyint(4) |  |  |
| `paid_money` | double(22,3) |  |  |
| `remain_money` | double(22,3) |  |  |
| `uc_money` | double(22,3) |  |  |
| `item_money` | double(22,3) |  |  |
| `pttype_in_region` | char(1) |  |  |
| `pcode` | char(2) | MUL |  |
| `op0` | varchar(6) |  |  |
| `op1` | varchar(6) |  |  |
| `op2` | varchar(6) |  |  |
| `op3` | varchar(6) |  |  |
| `op4` | varchar(6) |  |  |
| `op5` | varchar(6) |  |  |
| `op6` | varchar(6) |  |  |
| `inc01` | double(15,3) |  |  |
| `inc02` | double(15,3) |  |  |
| `inc03` | double(15,3) |  |  |
| `inc04` | double(15,3) |  |  |
| `inc05` | double(15,3) |  |  |
| `inc06` | double(15,3) |  |  |
| `inc07` | double(15,3) |  |  |
| `inc08` | double(15,3) |  |  |
| `inc09` | double(15,3) |  |  |
| `inc10` | double(15,3) |  |  |
| `inc11` | double(15,3) |  |  |
| `inc12` | double(15,3) |  |  |
| `inc13` | double(15,3) |  |  |
| `inc14` | double(15,3) |  |  |
| `inc15` | double(15,3) |  |  |
| `inc16` | double(15,3) |  |  |
| `dx_doctor` | varchar(7) |  |  |
| `vn` | varchar(13) |  |  |
| `inc17` | double(15,3) |  |  |
| `rcpno_list` | varchar(100) |  |  |
| `pttypeno` | varchar(25) |  |  |
| 🔒 `moopart` | char(3) |  |  |
| `gr504` | smallint(6) |  |  |
| `accident_code` | varchar(6) |  |  |
| `lastvisit_hour` | int(11) |  |  |
| `rcpt_money` | double(15,3) |  |  |
| `discount_money` | double(15,3) |  |  |
| `old_diagnosis` | char(1) |  |  |
| `debt_id_list` | varchar(50) |  |  |
| `admit_hour` | int(11) |  |  |
| `an_guid` | varchar(38) |  |  |
| `admdate_cut24` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `debt_money` | double(15,3) |  |  |
| `opd_wait_money` | double(15,3) |  |  |
| `presc_ned_incomplete` | char(1) |  |  |
| `last_sync_datetime` | datetime |  |  |
| `rx_license_no` | varchar(15) |  |  |
| `has_refill_medplan` | char(1) |  |  |
| `has_med_recon` | char(1) |  |  |
| `pttype_list_text` | varchar(200) |  |  |
| `diag_text_list` | varchar(200) |  |  |
| `last_bps` | int(11) |  |  |
| `last_bpd` | int(11) |  |  |
| `last_temperature` | double(15,1) |  |  |
| `last_sos_score` | int(11) |  |  |
| `iclaim_list_text` | varchar(50) |  |  |
| `wtlos` | double(15,3) |  |  |

---

### antimicrobial_order

* แถว ~810 · ข้อมูลล่าสุด (start_datetime) 28 ธ.ค. 2569
* Index: (an) · (approval_status) · (hn) · UNIQUE (hos_guid) · (order_guid) · (order_status) · (start_datetime) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `antimicrobial_order_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `icode` | varchar(7) |  |  |
| `drug_name` | varchar(250) |  |  |
| `atc_code` | varchar(10) |  |  |
| `aware_class` | varchar(1) |  |  |
| `antibiotic_tier` | varchar(1) |  |  |
| `route` | varchar(10) |  |  |
| `order_source` | varchar(20) |  |  |
| `order_guid` | varchar(38) | MUL |  |
| `intent_code` | varchar(1) |  |  |
| `infection_site_code` | varchar(10) |  |  |
| `indication_icd10` | varchar(9) |  |  |
| `indication_text` | varchar(250) |  |  |
| `planned_days` | int(11) |  |  |
| `culture_sent` | char(1) |  |  |
| `start_datetime` | datetime | MUL |  |
| `planned_stop_datetime` | datetime |  |  |
| `actual_stop_datetime` | datetime |  |  |
| `stop_reason` | varchar(20) |  |  |
| `stop_by` | varchar(25) |  |  |
| `order_status` | varchar(10) | MUL |  |
| `approval_status` | varchar(15) | MUL |  |
| `approver` | varchar(25) |  |  |
| `approval_datetime` | datetime |  |  |
| `review_due_datetime` | datetime |  |  |
| `last_review_datetime` | datetime |  |  |
| `last_review_result` | varchar(10) |  |  |
| `ivpo_datetime` | datetime |  |  |
| `renew_count` | int(11) |  |  |
| `renew_reason` | varchar(250) |  |  |
| `renewed_by` | varchar(25) |  |  |
| `renewed_datetime` | datetime |  |  |
| `doctor` | varchar(7) |  |  |
| `staff` | varchar(25) |  |  |
| `entry_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `hos_guid` | varchar(38) | UNI |  |

---

### antimicrobial_review

* แถว ~72 · ข้อมูลล่าสุด (review_datetime) 27 ธ.ค. 2569
* Index: (an) · (antimicrobial_order_id) · UNIQUE (hos_guid) · (review_datetime)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `antimicrobial_review_id` | int(11) NOT NULL | PRI |  |
| `antimicrobial_order_id` | int(11) NOT NULL | MUL |  |
| `hn` | varchar(9) |  |  |
| `an` | varchar(9) | MUL |  |
| `icode` | varchar(7) |  |  |
| `review_kind` | varchar(10) |  |  |
| `review_result_code` | varchar(10) |  |  |
| `review_note` | varchar(500) |  |  |
| `suggest_icode` | varchar(7) |  |  |
| `review_datetime` | datetime | MUL |  |
| `reviewer` | varchar(25) |  |  |
| `notify_prescriber` | char(1) |  |  |
| `ack_datetime` | datetime |  |  |
| `ack_by` | varchar(25) |  |  |
| `hos_guid` | varchar(38) | UNI |  |

---

### assessment_head

* แถว ~58,710 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `assessment_head_id` | int(11) NOT NULL | PRI |  |
| `vnan` | varchar(13) |  |  |
| `assessment_head_staff` | varchar(100) |  |  |
| `assessment_head_datetime` | datetime |  |  |
| `assessment_form_id` | int(11) |  |  |
| `assessment_head_lastupdate` | datetime |  |  |
| `patient_type` | varchar(10) |  |  |
| `vn` | varchar(13) |  |  |
| `an` | varchar(9) |  |  |

---

### bedno

* แถว ~1,151 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/MophNotify/ServiceController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `bedno` | varchar(6) NOT NULL | PRI |  |
| `bedtype` | char(2) |  |  |
| `roomno` | varchar(4) |  |  |
| `serialno` | int(7) |  |  |
| `bedname` | varchar(60) |  |  |
| `room_state` | int(11) |  |  |
| `room_charge_icode` | varchar(7) |  |  |
| `food_charge_icode` | varchar(7) |  |  |
| `room_charge_price` | double(15,3) |  |  |
| `food_charge_price` | double(15,3) |  |  |
| `nurse_charge_icode` | varchar(7) |  |  |
| `nurse_charge_price` | double(15,3) |  |  |
| `charge_icode_1` | varchar(7) |  |  |
| `charge_price_1` | double(15,3) |  |  |
| `bed_status_type_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `bed_lock` | char(1) |  |  |
| `export_code` | varchar(20) |  |  |
| `monitor_ip1` | varchar(50) |  |  |
| `bed_order` | int(11) |  |  |
| `is_spare` | char(1) |  |  |

---

### clinic

* แถว ~33 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Dashboard/OappController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/NcdController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/PhysicController.php`, `Http/Controllers/Hosxp/ReferController.php` และอีก 4 ไฟล์
* Index: (clinic_guid) · (name) · (sss_clinic_code)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `clinic` | char(3) NOT NULL | PRI |  |
| `name` | varchar(150) | MUL |  |
| `labparam` | varchar(10) |  |  |
| `icd10` | varchar(6) |  |  |
| `chronic` | char(1) |  |  |
| `clinic_guid` | varchar(38) | MUL |  |
| `pcu_code` | int(11) |  |  |
| `oapp_activity_id` | varchar(5) |  |  |
| `disable_dialog` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `no_export` | char(1) |  |  |
| `active_status` | char(1) |  |  |
| `hosxp_clinic_type_id` | int(11) |  |  |
| `online_register_type_id` | int(11) |  |  |
| `online_ncd_segment_id` | varchar(50) |  |  |
| `online_ncd_key` | varchar(50) |  |  |
| `depcode` | varchar(3) |  |  |
| `location` | varchar(200) |  |  |
| 🔒 `phone` | varchar(50) |  |  |
| `oldcode` | varchar(20) |  |  |
| `open_time` | time |  |  |
| `close_time` | time |  |  |
| `app_limit_qty` | int(11) |  |  |
| `limit_access` | char(1) |  |  |
| `sss_clinic_code` | char(3) | MUL |  |
| `use_app_qs_slot` | char(1) |  |  |
| `queue_prefix` | varchar(5) |  |  |
| `kiosk_opd_qs_room_id` | int(11) |  |  |
| `opd_kios_dep_menu_id` | int(11) |  |  |
| `opd_qs_schedule_tmpl_type_id` | int(11) |  |  |
| `moph_vaccine_ncd_id` | int(11) |  |  |
| `phr_skip` | char(1) |  |  |
| `display_order` | int(11) |  |  |
| `notify_neutral` | char(1) |  |  |

---

### clinic_member_status

* แถว ~12 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/NcdController.php`
* Index: UNIQUE (clinic_member_status_name) · (hos_guid) · (provis_typedis)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `clinic_member_status_id` | int(11) NOT NULL | PRI |  |
| `clinic_member_status_name` | varchar(150) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `provis_typedis` | char(2) | MUL |  |

---

### clinicmember

* แถว ~17,274 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/NcdController.php`, `Http/Controllers/Hosxp/ReferController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (clinic) · (clinic_member_status_id) · (clinic, pt_number) · (pt_number, clinic) · (doctor) · (dw_chronic_number) · (hn) · (hos_guid) · (node_id) · UNIQUE (hn, clinic) · UNIQUE (clinic, hn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `clinicmember_id` | int(11) NOT NULL | PRI |  |
| `clinic` | varchar(9) | MUL |  |
| `doctor` | varchar(6) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `note` | varchar(250) |  |  |
| `regdate` | date |  |  |
| `lastvisit` | date |  |  |
| `pttype` | char(2) |  |  |
| `last_vn` | varchar(12) |  |  |
| `next_app_date` | date |  |  |
| `begin_year` | int(11) |  |  |
| `dchdate` | date |  |  |
| `current_status` | char(1) |  |  |
| `subtype` | tinyint(4) |  |  |
| `number` | int(11) |  |  |
| `node_id` | char(1) | MUL |  |
| `send_to_pcu` | char(1) |  |  |
| `send_to_pcu_date` | date |  |  |
| `refer_from_pcu` | char(1) |  |  |
| `refer_from_pcu_date` | date |  |  |
| `refer_from_pcu_cause` | int(11) |  |  |
| `refer_from_pcu_hcode` | varchar(5) |  |  |
| `special_case` | char(1) |  |  |
| `new_case` | char(1) |  |  |
| `age_y` | int(11) |  |  |
| `sex` | char(1) |  |  |
| `special_id` | varchar(50) |  |  |
| `send_to_pcu_hcode` | varchar(5) |  |  |
| `pt_number` | int(11) | MUL |  |
| `chronic_type` | varchar(100) |  |  |
| `chronic_level` | int(11) |  |  |
| `period_begin_date` | date |  |  |
| `mo1_visit_date` | date |  |  |
| `mo2_visit_date` | date |  |  |
| `mo3_visit_date` | date |  |  |
| `mo4_visit_date` | date |  |  |
| `mo5_visit_date` | date |  |  |
| `mo6_visit_date` | date |  |  |
| `mo7_visit_date` | date |  |  |
| `mo8_visit_date` | date |  |  |
| `mo9_visit_date` | date |  |  |
| `mo10_visit_date` | date |  |  |
| `mo11_visit_date` | date |  |  |
| `mo12_visit_date` | date |  |  |
| `clinic_member_status_id` | int(11) | MUL |  |
| `lastupdate` | datetime |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `clinic_subtype_id` | int(11) |  |  |
| `other_chronic_text` | varchar(200) |  |  |
| `dw_chronic_number` | varchar(30) | MUL |  |
| `appointment_visit_frequency` | int(11) |  |  |
| `entry_datetime` | datetime |  |  |
| `entry_staff` | varchar(25) |  |  |
| `modify_staff` | varchar(25) |  |  |
| `refer_register_from_hospcode` | varchar(9) |  |  |
| `has_eye_cormobidity` | char(1) |  |  |
| `last_cormobidity_screen_vn` | varchar(12) |  |  |
| `has_foot_cormobidity` | char(1) |  |  |
| `has_cardiovascular_cormobidity` | char(1) |  |  |
| `has_cerebrovascular_cormobidity` | char(1) |  |  |
| `has_peripheralvascular_cormobidity` | char(1) |  |  |
| `has_dental_cormobidity` | char(1) |  |  |
| `has_kidney_cormobidity` | char(1) |  |  |
| `register_hospcode` | varchar(9) |  |  |
| `discharge` | char(1) |  |  |
| `with_pregnancy` | char(1) |  |  |
| `with_hypertension` | char(1) |  |  |
| `with_insulin` | char(1) |  |  |
| `pre_register` | char(1) |  |  |
| `last_hba1c_date` | date |  |  |
| `last_hba1c_value` | double(15,3) |  |  |
| `last_ua_date` | date |  |  |
| `last_ua_value` | double(15,3) |  |  |
| `last_bp_date` | date |  |  |
| `last_bp_bps_value` | double(15,3) |  |  |
| `last_bp_bpd_value` | double(15,3) |  |  |
| `nap_number` | varchar(50) |  |  |
| `send_to_pcu_note` | varchar(250) |  |  |
| `last_fbs_value` | int(11) |  |  |
| `last_fbs_date` | date |  |  |
| `hhc_register_id` | int(11) |  |  |
| `last_cloud_sync_datetime` | datetime |  |  |
| `mark_correct_43` | char(1) |  |  |
| `dx_date` | date |  |  |
| `dx_hospcode` | varchar(9) |  |  |
| `begin_date` | date |  |  |
| `sct_id` | varchar(18) |  |  |
| `sct_desc` | varchar(200) |  |  |
| `cm_vt_eval_type_id` | int(11) |  |  |
| `doctor_confirm` | char(1) |  |  |
| `doctor_confirm_datetime` | datetime |  |  |
| `confirm_doctor_code` | varchar(20) |  |  |
| `clinical_text` | varchar(1000) |  |  |
| `description_text` | varchar(1000) |  |  |
| 🔒 `doctor_confirm_prv_cid` | varchar(13) |  |  |
| `doctor_confirm_prv_name` | varchar(50) |  |  |
| `ncd_icd10_list` | varchar(255) |  |  |

---

### dchstts

* แถว ~9 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Mra/MraHosxpService.php`
* Index: (hos_guid) · (oldcode)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `dchstts` | char(2) NOT NULL | PRI |  |
| `name` | varchar(150) |  |  |
| `nhso_dchstts` | char(2) |  |  |
| `oldcode` | varchar(5) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### dchtype

* แถว ~7 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Services/Mra/MraHosxpService.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `dchtype` | char(2) NOT NULL | PRI |  |
| `name` | varchar(150) |  |  |
| `nhso_dchtype` | char(2) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### ddi_alert_log

* แถว ~22,694 · ข้อมูลล่าสุด (alert_datetime) 28 ธ.ค. 2569
* Index: (alert_datetime) · (alert_datetime, hn) · (hos_guid) · (opi_guid) · (rule_id) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ddi_alert_log_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) |  |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) |  |  |
| `icode` | varchar(7) |  |  |
| `opi_guid` | varchar(38) | MUL |  |
| `rule_id` | varchar(100) | MUL |  |
| `match_kind` | varchar(20) |  |  |
| `severity` | varchar(20) |  |  |
| `alert_level` | varchar(10) |  |  |
| `drug_name` | varchar(250) |  |  |
| `drug_substance` | varchar(150) |  |  |
| `other_name` | varchar(250) |  |  |
| `other_substance` | varchar(150) |  |  |
| `other_icode` | varchar(7) |  |  |
| `other_origin` | varchar(20) |  |  |
| `other_days_ago` | int(11) |  |  |
| `lab_text` | varchar(250) |  |  |
| `message_th` | text |  |  |
| `context_text` | text |  |  |
| `action` | varchar(10) |  |  |
| `reason_code` | varchar(10) |  |  |
| `reason_text` | varchar(250) |  |  |
| `doctor` | varchar(10) |  |  |
| `staff` | varchar(25) |  |  |
| `depcode` | char(3) |  |  |
| `alert_datetime` | datetime | MUL |  |
| `answer_datetime` | datetime |  |  |
| `verify_staff` | varchar(25) |  |  |
| `verify_datetime` | datetime |  |  |
| `verify_result` | varchar(20) |  |  |
| `verify_note` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### death

* แถว ~5,454 · ข้อมูลล่าสุด (death_date) 21 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DeathController.php`, `Services/AopodService.php`
* Index: (death_date) · (hn) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `death_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| 🔒 `cid` | varchar(17) |  |  |
| `hcode` | varchar(5) |  |  |
| `death_date` | date | MUL |  |
| `death_diag_1` | varchar(6) |  |  |
| `death_diag_2` | varchar(6) |  |  |
| `death_diag_3` | varchar(6) |  |  |
| `death_diag_4` | varchar(6) |  |  |
| `death_diag_other` | varchar(6) |  |  |
| `death_cause` | varchar(6) |  |  |
| `death_place` | char(1) |  |  |
| `last_update` | datetime |  |  |
| `last_pttype` | char(2) |  |  |
| `an` | varchar(9) |  |  |
| `nopreg` | char(1) |  |  |
| `wpreg` | int(11) |  |  |
| `odisease` | varchar(7) |  |  |
| `death_time` | time |  |  |
| `death_diag_date_1` | date |  |  |
| `death_diag_date_2` | date |  |  |
| `death_diag_date_3` | date |  |  |
| `death_diag_date_4` | date |  |  |
| `death_cause_text` | varchar(250) |  |  |
| `death_cert_id` | int(11) |  |  |
| `death_cert_date` | date |  |  |
| `death_cert_doctor` | varchar(7) |  |  |
| `death_source` | int(11) |  |  |
| `death_number` | varchar(25) |  |  |
| `newborn_death_cause_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `autopsy_perform` | char(1) |  |  |
| `no_detail` | char(1) |  |  |
| `death_hospcode` | varchar(9) |  |  |
| `death_preg_42_day` | char(1) |  |  |
| `update_datetime` | datetime |  |  |
| `staff` | varchar(50) |  |  |
| `doctor_dx_text` | text |  |  |
| `death_diag_icd10` | varchar(6) |  |  |
| `ext_hospital_text` | text |  |  |
| `death_place_class` | char(1) |  |  |
| `emdc_no` | varchar(30) |  |  |

---

### development_screen_type

* แถว ~2 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: UNIQUE (development_screen_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `development_screen_type_id` | int(11) NOT NULL | PRI |  |
| `development_screen_type_name` | varchar(200) | UNI |  |

---

### doctor

* แถว ~370 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Admin/BmsSessionController.php`, `Http/Controllers/Dashboard/IpdWaitDchSummaryController.php`, `Http/Controllers/Dashboard/OappController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/IcuController.php` และอีก 11 ไฟล์
* Index: (department) · (active) · (cid) · (doctor_guid) · (emp_id) · (enable_qs_call) · (licenseno) · (name_soundex) · (position_id) · (search_keyword) · (name) · (shortname)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | varchar(15) NOT NULL | PRI |  |
| `name` | varchar(150) | MUL |  |
| `shortname` | varchar(50) | MUL |  |
| `licenseno` | varchar(50) | MUL |  |
| `department` | varchar(250) | MUL |  |
| `jobposition` | varchar(50) |  |  |
| `active` | char(1) | MUL |  |
| `force_diagnosis` | char(1) |  |  |
| `oldcode` | varchar(25) |  |  |
| `search_keyword` | varchar(25) | MUL |  |
| 🔒 `cid` | varchar(17) | MUL |  |
| `position_id` | int(11) | MUL |  |
| 🔒 `addrpart` | varchar(20) |  |  |
| 🔒 `moopart` | varchar(20) |  |  |
| `zoipart` | varchar(20) |  |  |
| `roadpart` | varchar(20) |  |  |
| `tmbpart` | varchar(20) |  |  |
| `amppart` | varchar(20) |  |  |
| `chwpart` | varchar(20) |  |  |
| `nationality` | varchar(20) |  |  |
| `doctor_guid` | varchar(38) | MUL |  |
| `allow_df_edit` | char(1) |  |  |
| `force_icd_diagnosis` | char(1) |  |  |
| `ename` | varchar(200) |  |  |
| `spclty` | char(2) |  |  |
| `clinic` | char(3) |  |  |
| `doctor_department_id` | int(11) |  |  |
| `name_soundex` | varchar(150) | MUL |  |
| `chronic_staff` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `provider_type_code` | varchar(3) |  |  |
| `sex` | char(1) |  |  |
| `council_code` | varchar(2) |  |  |
| `birth_date` | date |  |  |
| `start_date` | date |  |  |
| `finish_date` | date |  |  |
| `move_from_hospcode` | varchar(9) |  |  |
| `move_to_hospcode` | varchar(9) |  |  |
| `update_datetime` | datetime |  |  |
| `pname` | varchar(50) |  |  |
| `lname` | varchar(50) |  |  |
| `fname` | varchar(100) |  |  |
| `emp_id` | int(11) | MUL |  |
| `sub_spclty_id` | int(11) |  |  |
| `doctor_type_id` | int(11) |  |  |
| `hospital_list` | varchar(200) |  |  |
| `license_issue_date` | date |  |  |
| `license_expire_date` | date |  |  |
| `use_app_slot` | char(1) |  |  |
| `allow_online_appointment` | char(1) |  |  |
| `queue_prefix` | varchar(5) |  |  |
| `enable_qs_call` | char(1) | MUL |  |
| `no_require_qs_slot` | char(1) |  |  |
| `regist_no` | varchar(50) |  |  |
| `use_week_slot` | char(1) |  |  |
| `can_approve_ipd_order` | char(1) |  |  |
| `allow_appointment_over_slot` | char(1) |  |  |
| 🔒 `line_notify_token` | varchar(200) |  |  |
| `line_notify_ipd_lab_critical` | char(1) |  |  |
| `force_pe_entry` | char(1) |  |  |
| `force_provider_id_login` | char(1) |  |  |
| `last_provider_id_login` | datetime |  |  |
| `provider_id_name` | varchar(100) |  |  |
| `provider_id_position` | varchar(30) |  |  |

---

### doctor_cert

* แถว ~108,176 · ข้อมูลล่าสุด (doctor_cert_date) 28 ธ.ค. 2569
* Index: (doctor_code) · (hn) · (doctor_cert_date) · (hos_guid) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `doctor_cert_id` | int(11) NOT NULL | PRI |  |
| `doctor_code` | varchar(15) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `ptname` | varchar(250) |  |  |
| `doctor_name` | varchar(150) |  |  |
| 🔒 `cid` | varchar(25) |  |  |
| `doctor_license_no` | varchar(25) |  |  |
| 🔒 `hospital_address` | varchar(250) |  |  |
| `hospital_name` | varchar(150) |  |  |
| `note1` | text |  |  |
| `note2` | text |  |  |
| `date1` | date |  |  |
| `date2` | date |  |  |
| 🔒 `pt_address` | varchar(250) |  |  |
| `staff` | varchar(15) |  |  |
| `vn` | varchar(13) | MUL |  |
| `confirm` | char(1) |  |  |
| `confirm_date` | date |  |  |
| `confirm_note` | varchar(250) |  |  |
| `print_count` | int(11) |  |  |
| `approve` | char(1) |  |  |
| `symptom` | varchar(250) |  |  |
| `ill_date_count` | int(11) |  |  |
| `an` | varchar(9) |  |  |
| `last_print_datetime` | datetime |  |  |
| `doctor_cert_type_id` | int(11) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `create_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `doctor_cert_number` | varchar(20) |  |  |
| `doctor_cert_date` | date | MUL |  |
| `opi_guid` | varchar(38) |  |  |
| `diag_text` | text |  |  |
| `confirm_illness` | char(1) |  |  |
| `confirm_hospital_visit` | char(1) |  |  |
| `issue_digital_certificate` | char(1) |  |  |
| `issue_digital_qrcode` | char(1) |  |  |
| `use_eng_document` | char(1) |  |  |
| 🔒 `provider_id_token` | varchar(5000) |  |  |

---

### doctor_consult

* แถว ~3,571 · ข้อมูลล่าสุด (consult_date) 25 ธ.ค. 2569
* Index: (confirm) · (consult_date) · (consult_to_doctor) · (doctor) · (hn) · (hos_guid) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `consult_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `consult_date` | date | MUL |  |
| `consult_time` | time |  |  |
| `consult_question` | longtext |  |  |
| `consult_reply` | longtext |  |  |
| `staff` | varchar(25) |  |  |
| `reply_date` | date |  |  |
| `reply_time` | time |  |  |
| `urgent_flag` | char(1) |  |  |
| `doctor` | varchar(7) | MUL |  |
| `confirm` | char(1) | MUL |  |
| `depcode` | char(3) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `consult_to_doctor` | char(1) | MUL |  |
| `consult_to_depcode` | char(1) |  |  |
| `reply_staff` | varchar(50) |  |  |
| `anonymous_consult` | char(1) |  |  |
| `doctor_consult_priority_id` | int(11) |  |  |
| `from_depcode` | char(3) |  |  |
| `from_doctor` | varchar(25) |  |  |

---

### doctor_operation

* แถว ~979,968 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (sflag) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `doctor_operation_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `er_oper_code` | int(11) |  |  |
| `doctor` | varchar(10) |  |  |
| `begin_date_time` | datetime |  |  |
| `end_date_time` | datetime |  |  |
| `icd9` | varchar(7) |  |  |
| `price` | double(15,3) |  |  |
| `sflag` | char(1) | MUL |  |
| `opi_guid` | varchar(38) |  |  |
| `ovst_diag_id` | int(11) |  |  |
| `depcode` | varchar(3) |  |  |
| `er_oper_code_area_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `staff` | varchar(25) |  |  |
| `update_datetime` | datetime |  |  |
| `order_doctor_code` | varchar(15) |  |  |
| `operation_detail_text` | text |  |  |
| `doctor_investigation_report_id` | int(11) |  |  |
| `hos_guid_ext` | varchar(64) |  |  |
| `reason_text` | varchar(1000) |  |  |
| `outcome_text` | varchar(2000) |  |  |

---

### doctor_position

* แถว ~22 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/ErController.php`
* Index: (hos_guid) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(11) NOT NULL | PRI |  |
| `name` | varchar(100) | MUL |  |
| `er_doctor` | char(1) |  |  |
| `common_doctor` | char(1) |  |  |
| `anes_doctor` | char(1) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `require_ipd_doctor_approve` | char(1) |  |  |

---

### drinking_type

* แถว ~3 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: UNIQUE (drinking_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drinking_type_id` | int(11) NOT NULL | PRI |  |
| `drinking_type_name` | varchar(150) | UNI |  |
| `hos_guid` | char(38) | MUL |  |
| `nhso_code` | char(1) |  |  |

---

### drp_problem_list

* แถว ~142 · ข้อมูลล่าสุด (drp_datetime) 30 พ.ย. 2569
* Index: (drp_active, drp_datetime) · (drp_datetime) · (drp_regist_id) · (hn) · (drp_active, hn) · (drp_active, hn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drp_problem_list_id` | int(11) NOT NULL | PRI |  |
| `drp_regist_id` | int(11) | MUL |  |
| `drp_problem_id` | int(11) |  |  |
| `drp_problem_note` | longtext |  |  |
| `drp_problem_type_id` | int(11) |  |  |
| `drp_discover_type_id` | int(11) |  |  |
| `drp_cause_id` | int(11) |  |  |
| `drp_intervention_type_id_1` | int(11) |  |  |
| `drp_intervention_type_id_2` | int(11) |  |  |
| `drp_intervention_type_id_3` | int(11) |  |  |
| `intervention_note` | varchar(250) |  |  |
| `drp_datetime` | datetime | MUL |  |
| `need_follow_up` | char(1) |  |  |
| `drp_outcome_type_id` | int(11) |  |  |
| `staff` | varchar(20) |  |  |
| `icode` | varchar(7) |  |  |
| `drp_cause_group_code` | varchar(5) |  |  |
| `medication_name` | varchar(200) |  |  |
| `medication_atc_code` | varchar(20) |  |  |
| `medication_atc_name` | varchar(200) |  |  |
| `medication_atc_desc` | varchar(250) |  |  |
| `medication_taken_qty` | decimal(10,0) |  |  |
| `drp_problem_source_text` | varchar(200) |  |  |
| `hn` | varchar(9) | MUL |  |
| `drp_problem_discover_text` | varchar(200) |  |  |
| `drp_problem_group_code` | varchar(5) |  |  |
| `intervention_time_min` | int(11) |  |  |
| `drp_acceptance_type_id` | int(11) |  |  |
| `doctor_code` | varchar(15) |  |  |
| `is_potential_problem` | char(1) |  |  |
| `is_manifest_problem` | char(1) |  |  |
| `drp_problem_text` | varchar(250) |  |  |
| `drp_acceptance_text` | varchar(250) |  |  |
| `drp_outcome_text` | varchar(250) |  |  |
| `officer_name_text` | varchar(50) |  |  |
| `drp_active` | char(1) | MUL |  |
| `drp_cause_text` | text |  |  |
| `drp_intervention_text` | text |  |  |
| `drp_acceptance_note` | varchar(200) |  |  |
| `drp_outcome_note` | varchar(200) |  |  |
| `drp_delete_staff` | varchar(25) |  |  |
| `drp_delete_datetime` | datetime |  |  |
| `drp_delete_reason` | varchar(250) |  |  |
| `pcc_codeset_id` | int(11) |  |  |
| `clinical_status` | char(1) |  |  |
| `implementation_status` | char(1) |  |  |
| `work_status` | varchar(10) |  |  |
| `work_status_staff` | varchar(25) |  |  |
| `work_status_datetime` | datetime |  |  |
| `harm_level_id` | int(11) |  |  |
| `risk_level` | char(1) |  |  |
| `urgency_level` | char(1) |  |  |
| `outcome_assess_staff` | varchar(25) |  |  |
| `outcome_assess_datetime` | datetime |  |  |
| `pcc_record_id` | int(11) |  |  |
| `update_staff` | varchar(25) |  |  |
| `update_datetime` | datetime |  |  |

---

### drp_problem_list_cloud

* แถว ~131 · ข้อมูลล่าสุด (drp_datetime) 3 พ.ย. 2569
* Index: (cid) · (drp_datetime) · (drp_regist_id) · (hn, hospital_code) · (drp_active, hn, hospital_code) · (drp_active, hn, hospital_code) · (hn, hospital_code) · (hospital_code) · UNIQUE (drp_problem_list_id, hospital_code)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drp_guid` | varchar(38) NOT NULL | PRI |  |
| `hospital_code` | varchar(9) | MUL |  |
| 🔒 `cid` | varchar(13) NOT NULL | MUL |  |
| `drp_problem_list_id` | int(11) NOT NULL | MUL |  |
| `drp_regist_id` | int(11) NOT NULL | MUL |  |
| `drp_problem_id` | int(11) NOT NULL |  |  |
| `drp_problem_note` | text |  |  |
| `drp_problem_type_id` | int(11) |  |  |
| `drp_discover_type_id` | int(11) |  |  |
| `drp_cause_id` | int(11) |  |  |
| `drp_intervention_type_id_1` | int(11) |  |  |
| `drp_intervention_type_id_2` | int(11) |  |  |
| `drp_intervention_type_id_3` | int(11) |  |  |
| `intervention_note` | varchar(250) |  |  |
| `drp_datetime` | datetime | MUL |  |
| `need_follow_up` | char(1) |  |  |
| `drp_outcome_type_id` | int(11) |  |  |
| `staff` | varchar(20) |  |  |
| `icode` | varchar(7) |  |  |
| `drp_cause_group_code` | varchar(5) |  |  |
| `medication_name` | varchar(200) |  |  |
| `medication_atc_code` | varchar(20) |  |  |
| `medication_atc_name` | varchar(200) |  |  |
| `medication_atc_desc` | varchar(250) |  |  |
| `medication_taken_qty` | double(22,3) |  |  |
| `drp_problem_source_text` | varchar(200) |  |  |
| `hn` | varchar(9) | MUL |  |
| `drp_problem_discover_text` | varchar(200) |  |  |
| `drp_problem_group_code` | varchar(5) |  |  |
| `intervention_time_min` | int(11) |  |  |
| `drp_acceptance_type_id` | int(11) |  |  |
| `doctor_code` | varchar(15) |  |  |
| `is_potential_problem` | char(1) |  |  |
| `is_manifest_problem` | char(1) |  |  |
| `drp_problem_text` | varchar(250) |  |  |
| `drp_acceptance_text` | varchar(250) |  |  |
| `drp_outcome_text` | varchar(250) |  |  |
| `officer_name_text` | varchar(50) |  |  |
| `drp_active` | char(1) | MUL |  |
| `drp_cause_text` | varchar(2000) |  |  |
| `drp_intervention_text` | varchar(2000) |  |  |
| `update_flag` | int(11) |  |  |
| `hospital_name` | varchar(200) |  |  |

---

### drugitems

* แถว ~1,485 · 🫏 hosxp, incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php` และอีก 1 ไฟล์
* Index: (dosageform) · (drugaccount) · (drugcategory) · (drugnote) · (hintcode) · (istatus) · (check_druginteraction_history) · (generic_name) · (hos_guid_ext) · (icode_guid) · (income) · (no_discount) · (oldcode) · (show_child_notify) · (name) · (packqty) · (strength) · (therapeutic) · (therapeuticgroup) · (units)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `icode` | varchar(7) NOT NULL | PRI |  |
| `name` | varchar(100) | MUL |  |
| `strength` | varchar(50) | MUL |  |
| `units` | varchar(50) | MUL |  |
| `unitprice` | double(22,3) |  |  |
| `dosageform` | varchar(100) | MUL |  |
| `criticalpriority` | int(11) |  |  |
| `drugaccount` | varchar(2) | MUL |  |
| `drugcategory` | varchar(150) | MUL |  |
| `drugnote` | varchar(150) | MUL |  |
| `hintcode` | varchar(4) | MUL |  |
| `istatus` | char(1) | MUL |  |
| `lastupdatestdprice` | datetime |  |  |
| `lockprice` | char(1) |  |  |
| `lockprint` | char(1) |  |  |
| `maxlevel` | int(11) |  |  |
| `minlevel` | int(11) |  |  |
| `maxunitperdose` | int(11) |  |  |
| `packqty` | int(11) | MUL |  |
| `reorderqty` | int(11) |  |  |
| `stdprice` | double(22,3) |  |  |
| `stdtaken` | varchar(30) |  |  |
| `therapeutic` | varchar(150) | MUL |  |
| `therapeuticgroup` | varchar(150) | MUL |  |
| `default_qty` | int(11) |  |  |
| `gpo_code` | varchar(7) |  |  |
| `use_right` | char(1) |  |  |
| `i_type` | char(1) |  |  |
| `drugusage` | varchar(30) |  |  |
| `high_cost` | char(1) |  |  |
| `must_paid` | char(1) |  |  |
| `alert_level` | tinyint(4) |  |  |
| `access_level` | tinyint(4) |  |  |
| `sticker_short_name` | varchar(150) |  |  |
| `paidst` | char(2) |  |  |
| `antibiotic` | char(1) |  |  |
| `displaycolor` | int(11) |  |  |
| `empty` | char(1) |  |  |
| `empty_text` | text |  |  |
| `unitcost` | double(15,3) |  |  |
| `gfmiscode` | varchar(14) |  |  |
| `ipd_price` | double(15,3) |  |  |
| `oldcode` | varchar(20) | MUL |  |
| `habit_forming` | char(1) |  |  |
| `did` | varchar(27) |  |  |
| `stock_type` | varchar(4) |  |  |
| `price2` | double(15,3) |  |  |
| `price3` | double(15,3) |  |  |
| `ipd_price2` | double(15,3) |  |  |
| `ipd_price3` | double(15,3) |  |  |
| `price_lock` | char(1) |  |  |
| `pregnancy` | varchar(10) |  |  |
| `pharmacology_group1` | int(11) |  |  |
| `pharmacology_group2` | int(11) |  |  |
| `pharmacology_group3` | int(11) |  |  |
| `generic_name` | varchar(250) | MUL |  |
| `show_pregnancy_alert` | char(1) |  |  |
| `icode_guid` | varchar(38) | MUL |  |
| `na` | char(1) |  |  |
| `invcode` | varchar(10) |  |  |
| `check_user_group` | char(1) |  |  |
| `check_user_name` | char(1) |  |  |
| `show_notify` | char(1) |  |  |
| `show_notify_text` | text |  |  |
| `income` | char(2) | MUL |  |
| `print_sticker_pq` | char(1) |  |  |
| `charge_service_opd` | char(1) |  |  |
| `charge_service_ipd` | char(1) |  |  |
| `ename` | varchar(150) |  |  |
| `dose_type` | char(3) |  |  |
| `habit_forming_type` | int(11) |  |  |
| `no_discount` | char(1) | MUL |  |
| `therapeutic_eng` | varchar(200) |  |  |
| `hintcode_eng` | varchar(200) |  |  |
| `limit_drugusage` | char(1) |  |  |
| `print_sticker_header` | char(1) |  |  |
| `calc_idr_qty` | char(1) |  |  |
| `item_in_hospital` | char(1) |  |  |
| `no_substock` | char(1) |  |  |
| `volume_cc` | int(11) |  |  |
| `usage_code` | varchar(10) |  |  |
| `frequency_code` | varchar(10) |  |  |
| `time_code` | varchar(10) |  |  |
| `dispense_dose` | double(15,3) |  |  |
| `usage_unit_code` | varchar(10) |  |  |
| `dose_per_units` | double(15,3) |  |  |
| `ipd_default_pay` | int(11) |  |  |
| `billcode` | varchar(10) |  |  |
| `billnumber` | varchar(15) |  |  |
| `lockprint_ipd` | char(1) |  |  |
| `pregnancy_notify_text` | text |  |  |
| `show_breast_feeding_alert` | char(1) |  |  |
| `breast_feeding_alert_text` | text |  |  |
| `show_child_notify` | char(1) | MUL |  |
| `child_notify_text` | text |  |  |
| `child_notify_min_age` | int(11) |  |  |
| `child_notify_max_age` | int(11) |  |  |
| `continuous` | char(1) |  |  |
| `substitute_icode` | char(7) |  |  |
| `trade_name` | varchar(200) |  |  |
| `use_right_allow` | char(1) |  |  |
| `medication_machine_id` | int(11) |  |  |
| `ipd_medication_machine_id` | int(11) |  |  |
| `check_remed_qty` | char(1) |  |  |
| `addict` | char(1) |  |  |
| `addict_type_id` | int(11) |  |  |
| `medication_machine_opd_no` | int(11) |  |  |
| `medication_machine_ipd_no` | int(11) |  |  |
| `fp_drug` | char(1) |  |  |
| `usage_code_ipd` | varchar(10) |  |  |
| `dispense_dose_ipd` | double(15,3) |  |  |
| `usage_unit_code_ipd` | varchar(10) |  |  |
| `frequency_code_ipd` | varchar(10) |  |  |
| `time_code_ipd` | varchar(10) |  |  |
| `print_ipd_injection_sticker` | char(1) |  |  |
| `provis_medication_unit_code` | varchar(10) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `sks_product_category_id` | int(11) |  |  |
| `sks_clain_control_type_id` | int(11) |  |  |
| `sks_drug_code` | varchar(25) |  |  |
| `sks_dfs_code` | varchar(50) |  |  |
| `sks_dfs_text` | varchar(150) |  |  |
| `sks_reimb_price` | double(15,3) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `check_druginteraction_history` | char(1) | MUL |  |
| `check_druginteraction_history_day` | int(11) |  |  |
| `nhso_adp_type_id` | int(11) |  |  |
| `nhso_adp_code` | varchar(15) |  |  |
| `sks_specprep` | varchar(2) |  |  |
| `sks_claim_control_type_id` | int(11) |  |  |
| `begin_date` | date |  |  |
| `finish_date` | date |  |  |
| `name_pr` | varchar(100) |  |  |
| `name_eng` | varchar(100) |  |  |
| `capacity_name` | varchar(100) |  |  |
| `finish_reason` | varchar(100) |  |  |
| `extra_unitcost` | double(15,3) |  |  |
| `drug_control_type_id` | int(11) |  |  |
| `name_print` | varchar(100) |  |  |
| `active_ingredient_mg` | double(15,3) |  |  |
| `no_order_g6pd` | char(1) |  |  |
| `gender_check` | char(1) |  |  |
| `no_order_gender` | char(1) |  |  |
| `max_qty` | int(11) |  |  |
| `prefer_opd_usage_code` | char(1) |  |  |
| `capacity_qty` | double(15,3) |  |  |
| `need_order_reason` | char(1) |  |  |
| `drugitems_due_type_id` | int(11) |  |  |
| `drugeval_head_id` | int(11) |  |  |
| `light_protect` | char(1) |  |  |
| `tpu_code_list` | varchar(200) |  |  |
| `inv_map_update` | char(1) |  |  |
| `special_advice_text` | text |  |  |
| `precaution_advice_text` | text |  |  |
| `contra_advice_text` | text |  |  |
| `storage_advice_text` | text |  |  |
| `qr_code_url` | varchar(200) |  |  |
| `vat_percent` | double(15,3) |  |  |
| `acc_regist` | char(1) |  |  |
| `use_paidst` | char(1) |  |  |
| `thai_name` | varchar(200) |  |  |
| `fwf_item_id` | int(11) |  |  |
| `drugitems_em1_id` | int(11) |  |  |
| `drugitems_em2_id` | int(11) |  |  |
| `drugitems_em3_id` | int(11) |  |  |
| `drugitems_em4_id` | int(11) |  |  |
| `tmt_tp_code` | varchar(10) |  |  |
| `tmt_gp_code` | varchar(10) |  |  |
| `limit_pttype` | char(1) |  |  |
| `noshow_narcotic` | char(1) |  |  |
| `medication_machine_flag` | char(1) |  |  |
| `sks_price` | double(15,3) |  |  |
| `print_sticker_by_frequency` | char(1) |  |  |
| `print_sticker_pq_ipd` | char(1) |  |  |
| `sub_income` | varchar(3) |  |  |
| `prefer_ipd_usage_code` | char(1) |  |  |
| `default_qty_ipd` | int(11) |  |  |
| `max_qty_ipd` | int(11) |  |  |
| `drugusage_ipd` | varchar(30) |  |  |
| `no_popup_ipd_reason` | char(1) |  |  |
| `specprep` | varchar(10) |  |  |
| `med_dose_calc_type_id` | int(11) |  |  |
| `send_line_notify` | char(1) |  |  |
| `show_qrcode_trade` | char(1) |  |  |
| `warn_g6pd` | char(1) |  |  |
| `ipd_rx_freq_day` | int(11) |  |  |
| `displaycolor_focus` | int(11) |  |  |
| `last_update` | datetime |  |  |
| `no_remed` | char(1) |  |  |
| `force_round_qty` | char(1) |  |  |
| `atc_code` | varchar(10) |  |  |
| `state_item_id` | int(11) |  |  |
| `multiply_charge_service` | char(1) |  |  |
| `csmbs_claim_cat` | char(1) |  |  |
| `simb_2005` | varchar(10) |  |  |
| `sks_rev_date` | date |  |  |
| `sct_unit_code` | varchar(20) |  |  |
| `print_label` | char(1) |  |  |
| `need_presc_duration` | char(1) |  |  |
| `ttmt_code` | varchar(10) |  |  |
| `lock_dispense_qty_opd` | char(1) |  |  |
| `order_reason_min` | int(11) |  |  |
| `order_reason_max` | int(11) |  |  |

---

### drugitems_property

* แถว ~15 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`
* Index: UNIQUE (drugitems_property_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drugitems_property_id` | int(11) NOT NULL | PRI |  |
| `drugitems_property_name` | varchar(250) | UNI |  |
| `group_code` | varchar(50) |  |  |
| `hos_guid` | char(38) | MUL |  |

---

### drugitems_property_list

* แถว ~178 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drugitems_property_list_id` | int(11) NOT NULL | PRI |  |
| `icode` | varchar(7) |  |  |
| `drugitems_property_id` | int(11) |  |  |
| `hos_guid` | char(38) | MUL |  |

---

### drugitems_ref_code

* แถว ~1,449 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drugitems_ref_code_id` | int(11) NOT NULL | PRI |  |
| `icode` | char(7) |  |  |
| `drugitems_ref_code_type_id` | int(11) |  |  |
| `ref_code` | varchar(50) |  |  |

---

### drugusage

* แถว ~323,370 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (code) · (drugusage_guid) · (hos_guid_ext) · (idrlink) · (code, name1, name2, name3) · (name2, name3, code, name1) · (shortlist) · (status)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `drugusage` | varchar(7) NOT NULL | PRI |  |
| `code` | varchar(200) | MUL |  |
| `name1` | varchar(150) |  |  |
| `name2` | varchar(150) | MUL |  |
| `name3` | varchar(150) |  |  |
| `shortlist` | varchar(250) | MUL |  |
| `idrlink` | varchar(100) | MUL |  |
| `status` | char(1) | MUL |  |
| `interval1` | char(1) |  |  |
| `interval2` | char(1) |  |  |
| `interval3` | char(1) |  |  |
| `interval4` | char(1) |  |  |
| `interval5` | char(1) |  |  |
| `interval6` | char(1) |  |  |
| `ccperdose` | double(5,2) |  |  |
| `iperday` | int(11) |  |  |
| `dosageform` | varchar(250) |  |  |
| `ename1` | varchar(150) |  |  |
| `ename2` | varchar(150) |  |  |
| `ename3` | varchar(150) |  |  |
| `iperdose` | double(15,3) |  |  |
| `drugusage_guid` | varchar(38) | MUL |  |
| `divide_amount` | int(11) |  |  |
| `common_name` | varchar(250) |  |  |
| `drugusage_active` | char(1) |  |  |
| `opi_acpc_id` | int(11) |  |  |
| `opi_usage_code` | varchar(10) |  |  |
| `opi_dose` | double(15,3) |  |  |
| `opi_unit_name` | varchar(25) |  |  |
| `opi_frequency_code` | varchar(10) |  |  |
| `opi_usage_unit_code` | varchar(10) |  |  |
| `opi_time_code` | varchar(10) |  |  |
| `ipt_injection_sticker_count` | int(11) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `no_disp_machine` | char(1) |  |  |
| `use_opi_mode2` | char(1) |  |  |
| `display_order` | int(11) |  |  |
| `doctor_use` | char(1) |  |  |

---

### dtdn

* แถว ~69,106 · ข้อมูลล่าสุด (regdate) 28 ธ.ค. 2569
* Index: (hn) · (hos_guid) · (hos_guid_ext) · (regdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `dn` | varchar(7) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `regdate` | date | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `dental_patient_type_id` | int(11) |  |  |
| `dental_pt_follow_type_id` | int(11) |  |  |

---

### dtmain

* แถว ~228,177 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Ai/Context/HosxpContextService.php`
* Index: (an) · (dental_plan_detail_id) · (dn) · (dtmain_guid) · (hn) · (opi_guid) · (tmcode) · (vn) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `dtmain_id` | int(11) NOT NULL | PRI |  |
| `dn` | varchar(7) | MUL |  |
| `doctor` | varchar(15) |  |  |
| `fee` | double(15,3) |  |  |
| `hn` | varchar(9) | MUL |  |
| `icd` | varchar(250) |  |  |
| `note` | text |  |  |
| `scount` | int(11) |  |  |
| `tcount` | int(11) |  |  |
| `tmcode` | varchar(10) | MUL |  |
| `ttcode` | varchar(250) |  |  |
| `vn` | varchar(13) | MUL |  |
| `vstage` | int(11) |  |  |
| `vstdate` | date | MUL |  |
| `vsttime` | time |  |  |
| `tm_no` | int(11) |  |  |
| `doctor_helper` | varchar(15) |  |  |
| `rcount` | int(11) |  |  |
| `icd9` | varchar(9) |  |  |
| `qty_count` | int(11) |  |  |
| `opi_guid` | varchar(38) | MUL |  |
| `begin_time` | datetime |  |  |
| `end_time` | datetime |  |  |
| `dtmain_guid` | varchar(38) | MUL |  |
| `staff` | varchar(25) |  |  |
| `pregnancy` | char(1) |  |  |
| `post_labour` | char(1) |  |  |
| `report_update` | char(1) |  |  |
| `pregnancy_caries_count` | int(11) |  |  |
| `pregnancy_gingivitis` | char(1) |  |  |
| `pregnancy_calculus` | char(1) |  |  |
| `pregnancy_checkup` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `update_datetime` | datetime |  |  |
| `dx_guid` | varchar(38) |  |  |
| `dental_plan_detail_id` | int(11) | MUL |  |
| `department` | char(3) |  |  |
| `an` | varchar(9) | MUL |  |
| `depcode` | char(3) |  |  |
| `rc_count` | int(11) |  |  |
| `dt_treatment_type_id` | int(11) |  |  |
| `dt_problem_type_id` | int(11) |  |  |

---

### er_accident_type

* แถว ~19 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (er_accident_type_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `er_accident_type_id` | int(11) NOT NULL | PRI |  |
| `er_accident_type_name` | varchar(250) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `is_code` | varchar(1) |  |  |

---

### er_emergency_type

* แถว ~5 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (hos_guid) · (hos_guid_ext) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `er_emergency_type` | tinyint(4) NOT NULL | PRI |  |
| `name` | varchar(50) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `export_code` | varchar(1) |  |  |

---

### er_nursing_detail

* แถว ~393,447 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `arrive_time` | datetime |  |  |
| `referin_person` | varchar(50) |  |  |
| `trauma` | char(1) |  |  |
| `bba` | char(1) |  |  |
| `dba` | char(1) |  |  |
| `psychic` | char(1) |  |  |
| `revisit48hr` | char(1) |  |  |
| `gcs_e` | double(15,3) |  |  |
| `gcs_v` | double(15,3) |  |  |
| `gcs_m` | double(15,3) |  |  |
| `pupil_l` | double(15,3) |  |  |
| `pupil_r` | double(15,3) |  |  |
| `inform_person` | varchar(50) |  |  |
| `interview_person` | varchar(50) |  |  |
| `report_doctor_time` | datetime |  |  |
| `doctor_finish_time` | datetime |  |  |
| `support_information` | varchar(250) |  |  |
| `visit_type` | char(1) |  |  |
| `transporter` | varchar(50) |  |  |
| `er_accident_type_id` | int(11) |  |  |
| `er_emergency_type` | int(11) |  |  |
| `er_refer_hosptype_id` | int(11) |  |  |
| `er_refer_sender_id` | int(11) |  |  |
| `discharge_date` | date |  |  |
| `discharge_time` | time |  |  |
| `admit_2hr` | char(1) |  |  |
| `er_transfer_hosptype_id` | int(11) |  |  |
| `accident_in_province` | char(1) |  |  |
| `accident_admit` | char(1) |  |  |
| `accident_dead_before_arrive` | char(1) |  |  |
| `accident_dead_in_hospital` | char(1) |  |  |
| `accident_transport_type_id` | int(11) |  |  |
| `accident_type_1` | int(11) |  |  |
| `accident_type_2` | int(11) |  |  |
| `accident_type_3` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `accident_type_4` | int(11) |  |  |
| `accident_type_5` | int(11) |  |  |
| `accident_type_6` | int(11) |  |  |
| `o2sat` | double(15,3) |  |  |
| `accident_place_type_id` | int(11) |  |  |
| `accident_person_type_id` | int(11) |  |  |
| `accident_alcohol_type_id` | int(11) |  |  |
| `accident_drug_type_id` | int(11) |  |  |
| `accident_airway_type_id` | int(11) |  |  |
| `accident_bleed_type_id` | int(11) |  |  |
| `accident_belt_type_id` | int(11) |  |  |
| `accident_helmet_type_id` | int(11) |  |  |
| `accident_splint_type_id` | int(11) |  |  |
| `accident_fluid_type_id` | int(11) |  |  |
| `accident_note_text` | text |  |  |
| `accident_gis_lat` | varchar(50) |  |  |
| `accident_gis_long` | varchar(50) |  |  |
| `accident_datetime` | datetime |  |  |
| `accident_place` | varchar(200) |  |  |
| `pupil_l_text` | varchar(200) |  |  |
| `pupil_r_text` | varchar(200) |  |  |
| `accident_immo_cs_type_id` | int(11) |  |  |
| `accident_vehicle_regno` | varchar(100) |  |  |
| `coma_score` | int(11) |  |  |
| `br1` | int(11) |  |  |
| `br2` | int(11) |  |  |
| `br3` | int(11) |  |  |
| `br4` | int(11) |  |  |
| `br5` | int(11) |  |  |
| `br6` | int(11) |  |  |
| `ais1` | int(11) |  |  |
| `ais2` | int(11) |  |  |
| `ais3` | int(11) |  |  |
| `ais4` | int(11) |  |  |
| `ais5` | int(11) |  |  |
| `ais6` | int(11) |  |  |
| `gcs` | int(11) |  |  |
| `rts` | double(22,6) |  |  |
| `ps` | double(22,3) |  |  |
| `iss` | double(22,6) |  |  |
| `is_blunt` | char(1) |  |  |
| `coma_score_code` | varchar(10) |  |  |

---

### er_oper_code

* แถว ~288 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/ErController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (icode) · (er_oper_code_guid) · (name) · (search_keyword)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `er_oper_code` | int(11) NOT NULL | PRI |  |
| `name` | varchar(100) | MUL |  |
| `icode` | varchar(7) | MUL |  |
| `icd9cm` | varchar(7) |  |  |
| `price` | double(15,3) |  |  |
| `price2` | double(15,3) |  |  |
| `price3` | double(15,3) |  |  |
| `er_oper_code_guid` | varchar(38) | MUL |  |
| `active_status` | char(1) |  |  |
| `has_area_code` | char(1) |  |  |
| `icd10tm` | varchar(7) |  |  |
| `export_proced` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `duration_minute` | time |  |  |
| `er_oper_code_type_id` | int(11) |  |  |
| `search_keyword` | varchar(200) | MUL |  |
| `use_opi_price` | char(1) |  |  |
| `is_investigation` | char(1) |  |  |

---

### er_pt_type

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (hos_guid) · (hos_guid_ext) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `er_pt_type` | tinyint(4) NOT NULL | PRI |  |
| `name` | varchar(50) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `accident_code` | char(1) |  |  |
| `ucae` | char(1) |  |  |
| `is_active` | char(1) |  |  |

---

### er_regist

* แถว ~538,186 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Ai/Context/HosxpContextService.php` และอีก 1 ไฟล์
* Index: (er_doctor) · (er_period) · (er_pt_type) · (er_dch_type) · (er_emergency_type) · (vn_guid) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `vstdate` | date | MUL |  |
| `er_period` | int(4) | MUL |  |
| `er_pt_type` | int(4) | MUL |  |
| `er_emergency_type` | int(4) | MUL |  |
| `er_dch_type` | int(4) | MUL |  |
| `er_doctor` | varchar(7) | MUL |  |
| `er_legal_action` | char(1) |  |  |
| `er_time_1` | time |  |  |
| `er_time_2` | time |  |  |
| `er_time_3` | time |  |  |
| `dba` | char(1) |  |  |
| `er_list` | varchar(250) |  |  |
| `oper_note` | varchar(250) |  |  |
| `enter_er_time` | datetime |  |  |
| `doctor_tx_time` | datetime |  |  |
| `finish_time` | datetime |  |  |
| `vn_guid` | varchar(38) | MUL |  |
| `observe` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `ems_command_list_id` | int(11) |  |  |
| `er_screen` | char(1) |  |  |
| `er_emergency_level_id` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `update_staff` | varchar(50) |  |  |
| `er_depcode` | varchar(3) |  |  |
| `leave_datetime` | datetime |  |  |
| `er_leave_status_id` | int(11) |  |  |
| `er_indication_type_id` | int(11) |  |  |
| `door_to_doctor_second` | int(11) |  |  |
| `length_of_stay_second` | int(11) |  |  |
| `time_to_triage_second` | int(11) |  |  |
| `triage_datetime` | datetime |  |  |
| `unplanned_return` | char(1) |  |  |
| `last_visit_er_hour` | int(11) |  |  |
| `stroke_needle_datetime` | datetime |  |  |
| `stemi_balloon_datetime` | datetime |  |  |
| `door_to_balloon_second` | int(11) |  |  |
| `door_to_needle_second` | int(11) |  |  |
| `do_stroke_needle` | char(1) |  |  |
| `do_stemi_balloon` | char(1) |  |  |
| `do_antibiotics` | char(1) |  |  |
| `antibiotics_datetime` | datetime |  |  |
| `antibiotics_second` | int(11) |  |  |
| `news2_score` | int(11) |  |  |
| `consciousness_level_type_id` | int(11) |  |  |
| `has_oxygen_ventilator` | char(1) |  |  |
| `has_hypercapnic_rf` | char(1) |  |  |
| `news2_score_type_id` | int(11) |  |  |
| `ecg_performed_datetime` | datetime |  |  |
| `brain_imaging_start_datetime` | datetime |  |  |
| `sepsis_recognition_datetime` | datetime |  |  |
| `disposition_decision_datetime` | datetime |  |  |

---

### er_regist_oper

* แถว ~416,287 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (er_oper_code) · (hos_guid) · (hos_guid_ext) · (opi_guid) · (vn) · (vn_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `er_regist_oper_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `er_oper_code` | int(11) | MUL |  |
| `oper_qty` | tinyint(4) |  |  |
| `oper_cost` | double(15,3) |  |  |
| `doctor` | varchar(6) |  |  |
| `begin_time` | time |  |  |
| `end_time` | time |  |  |
| `rec_no` | int(11) |  |  |
| `vn_guid` | varchar(38) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `opi_guid` | varchar(38) | MUL |  |
| `doctor_investigation_report_id` | int(11) |  |  |

---

### eye_organ_donate

* แถว ~71,363 · ข้อมูลล่าสุด (last_update) 28 ธ.ค. 2569
* Index: (doctor_code) · (last_update) · (sync_locked_at) · (sync_locked_by)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hn` | varchar(9) NOT NULL | PRI |  |
| `eye_organ_donated_organ` | char(1) |  |  |
| `eye_organ_donated_eye` | char(1) |  |  |
| `eye_organ_donated_body` | char(1) |  |  |
| `eye_organ_donate_leye_operate` | char(1) |  |  |
| `eye_organ_donate_reye_operate` | char(1) |  |  |
| `eye_organ_donate_remark` | text |  |  |
| `doctor_code` | varchar(15) | MUL |  |
| `last_update` | datetime | MUL |  |
| `sync_locked_at` | datetime | MUL |  |
| `sync_locked_by` | varchar(255) | MUL |  |

---

### found_allergy_type

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: UNIQUE (found_allergy_type_name) · (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `found_allergy` | char(1) NOT NULL | PRI |  |
| `found_allergy_type_name` | varchar(200) | UNI |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### had_idc_event

* แถว ~258 · ข้อมูลล่าสุด (event_datetime) 28 ธ.ค. 2569
* Index: (an) · (order_ref_type, order_ref_id) · (event_datetime) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `had_idc_event_id` | int(11) NOT NULL | PRI |  |
| `hos_guid` | varchar(38) |  |  |
| `hn` | varchar(9) |  |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `order_ref_type` | varchar(20) | MUL |  |
| `order_ref_id` | varchar(40) |  |  |
| `icode` | varchar(7) |  |  |
| `had_class_code` | varchar(20) |  |  |
| `idc_step` | varchar(15) NOT NULL |  |  |
| `giver_loginname` | varchar(25) |  |  |
| `checker_loginname` | varchar(25) |  |  |
| `auth_method` | varchar(10) |  |  |
| `result` | varchar(20) NOT NULL |  |  |
| `skip_reason_code` | varchar(20) |  |  |
| `skip_reason_text` | varchar(250) |  |  |
| `checklist_answers` | text |  |  |
| `giver_value` | varchar(100) |  |  |
| `checker_value` | varchar(100) |  |  |
| `pump_rate` | varchar(50) |  |  |
| `concentration` | varchar(100) |  |  |
| `event_datetime` | datetime | MUL |  |
| `recorded_datetime` | datetime |  |  |

---

### health_med_operation_item

* แถว ~493 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HmedController.php`
* Index: UNIQUE (health_med_operation_item_name) · (health_med_operation_type_id) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `health_med_operation_item_id` | int(11) NOT NULL | PRI |  |
| `health_med_operation_item_name` | varchar(250) | UNI |  |
| `health_med_operation_item_code` | varchar(10) |  |  |
| `icode` | varchar(7) |  |  |
| `price` | double(15,3) |  |  |
| `health_med_operation_type_id` | int(11) | MUL |  |
| `operation_time_default` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `icd10tm` | varchar(15) |  |  |
| `active_status` | char(1) |  |  |

---

### health_med_provider

* แถว ~8 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HmedController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `health_med_provider_id` | int(11) NOT NULL | PRI |  |
| `health_med_provider_pname` | varchar(30) |  |  |
| `health_med_provider_lname` | varchar(50) |  |  |
| `health_med_provider_license_no` | varchar(50) |  |  |
| `health_med_curriculum_id` | int(11) |  |  |
| `health_med_educational_id` | int(11) |  |  |
| `health_med_institute_type_id` | int(11) |  |  |
| `health_med_institute_id` | int(11) |  |  |
| `health_med_license_type_id` | int(11) |  |  |
| `health_med_provider_type_id` | int(11) |  |  |
| `health_med_provider_category_id` | int(11) |  |  |
| `health_med_provider_fname` | varchar(50) |  |  |
| `health_med_provider_full_name` | varchar(100) |  |  |
| 🔒 `cid` | varchar(13) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `active_status` | char(1) |  |  |
| `doctor_code` | varchar(9) |  |  |
| `license_expire_date` | date |  |  |

---

### health_med_service

* แถว ~72,143 · ข้อมูลล่าสุด (service_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Ai/Context/HosxpContextService.php`
* Index: (an) · (hn) · (hos_guid) · (service_date) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `health_med_service_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `health_med_service_type_id` | int(11) |  |  |
| `service_date` | date | MUL |  |
| `service_time` | time |  |  |
| `health_med_doctor_id` | int(11) |  |  |
| `health_med_treatment_type_id` | int(11) |  |  |
| `health_med_service_result_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `in_hospcode_service` | char(1) |  |  |
| `ipt_order_no` | int(11) |  |  |
| `health_med_element_type_id` | int(11) |  |  |
| `health_med_season_type_id` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `is_postnatal_care` | char(1) |  |  |

---

### health_med_service_operation

* แถว ~117,957 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HmedController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `health_med_service_operation_id` | int(11) NOT NULL | PRI |  |
| `health_med_service_id` | int(11) |  |  |
| `health_med_operation_type_id` | int(11) |  |  |
| `health_med_operation_item_id` | int(11) |  |  |
| `health_med_organ_id` | int(11) |  |  |
| `health_med_service_operation_time_minute` | int(11) |  |  |
| `service_price` | double(15,3) |  |  |
| `service_icode` | varchar(7) |  |  |
| `service_qty` | int(11) |  |  |
| `opi_guid` | varchar(38) |  |  |
| `health_med_provider_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `update_datetime` | datetime |  |  |
| `procedure_code` | varchar(7) |  |  |

---

### holiday

* แถว ~4,681 · ข้อมูลล่าสุด (holiday_date) 2 ม.ค. 2570 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/PhysicController.php`
* Index: (day_name) · (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `holiday_date` | date NOT NULL | PRI |  |
| `day_name` | varchar(250) | MUL |  |
| `part_time_date` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `short_name` | varchar(100) |  |  |

---

### hospcode

* แถว ~82,773 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/NcdController.php`, `Http/Controllers/Hosxp/ReferController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (amppart) · (chwpart) · (hosptype) · (active_status) · (hos_guid) · (hos_guid_ext) · (active_status, name) · (active_status, name) · (sss_code) · (amppart, chwpart, tmbpart) · (chwpart, tmbpart, amppart) · (name) · (tmbpart) · (tmbpart, amppart, chwpart)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `amppart` | char(2) | MUL |  |
| `chwpart` | char(2) | MUL |  |
| `hospcode` | varchar(9) NOT NULL | PRI |  |
| `hosptype` | varchar(50) | MUL |  |
| `name` | varchar(100) | MUL |  |
| `tmbpart` | char(2) | MUL |  |
| 🔒 `moopart` | char(2) |  |  |
| `sss_code` | varchar(12) | MUL |  |
| `sss_code_sub` | varchar(12) |  |  |
| `hospcode506` | varchar(15) |  |  |
| `hospital_type_id` | int(11) |  |  |
| `bed_count` | int(11) |  |  |
| `po_code` | varchar(5) |  |  |
| `hospital_level_id` | int(11) |  |  |
| 🔒 `hospital_phone` | varchar(50) |  |  |
| `hospital_fax` | varchar(50) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| 🔒 `addrpart` | varchar(150) |  |  |
| `area_code` | varchar(2) |  |  |
| `province_name` | varchar(60) |  |  |
| `region_id` | int(11) |  |  |
| `hospcode_5_digit` | varchar(9) |  |  |
| `hospcode_9_digit` | varchar(9) |  |  |
| `active_status` | char(1) | MUL |  |

---

### house

* แถว ~1,414 · ข้อมูลล่าสุด (last_update) 24 ธ.ค. 2569 · 🫏 hosxp
* Index: (census_id) · (hos_guid) · (last_update) · (village_guid) · (village_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `house_id` | int(11) NOT NULL | PRI |  |
| `village_id` | int(11) | MUL |  |
| 🔒 `address` | varchar(150) |  |  |
| 🔒 `road` | varchar(100) |  |  |
| `census_id` | varchar(20) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `location_area_id` | int(11) |  |  |
| `latitude` | varchar(100) |  |  |
| `longitude` | varchar(100) |  |  |
| `family_count` | int(11) |  |  |
| `last_update` | datetime | MUL |  |
| `house_type_id` | int(11) |  |  |
| `house_guid` | varchar(38) |  |  |
| `village_guid` | varchar(38) | MUL |  |
| `doctor_code` | varchar(9) |  |  |
| `head_person_id` | int(11) |  |  |
| `utm_lat` | varchar(100) |  |  |
| `utm_long` | varchar(100) |  |  |
| `house_social_survey_staff` | varchar(50) |  |  |
| `house_subtype_id` | int(11) |  |  |
| `house_condo_roomno` | varchar(10) |  |  |
| `house_condo_name` | varchar(50) |  |  |
| `house_housing_development_name` | varchar(50) |  |  |
| `doctor_code2` | varchar(15) |  |  |
| `vms_person_id` | int(11) |  |  |
| `person_count` | int(11) |  |  |
| 🔒 `address_int` | int(11) |  |  |
| 🔒 `address_int_2` | int(11) |  |  |
| `out_region` | char(1) |  |  |
| `out_region_date` | date |  |  |

---

### icd101

* แถว ~37,873 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/DeathController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Http/Controllers/Hosxp/LabController.php` และอีก 11 ไฟล์
* Index: (code3) · (code4) · (code5) · (hos_guid) · (hos_guid_ext) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | varchar(7) NOT NULL | PRI |  |
| `name` | varchar(200) | MUL |  |
| `spclty` | char(2) |  |  |
| `tname` | varchar(150) |  |  |
| `code3` | char(3) | MUL |  |
| `code4` | char(1) | MUL |  |
| `code5` | char(1) | MUL |  |
| `sex` | int(11) |  |  |
| `ipd_valid` | char(1) |  |  |
| `icd10compat` | char(1) |  |  |
| `icd10tmcompat` | char(1) |  |  |
| `diseases` | varchar(3) |  |  |
| `dis_type_id` | int(2) |  |  |
| `code504` | varchar(2) |  |  |
| `code505` | varchar(2) |  |  |
| `agemin` | varchar(3) |  |  |
| `agemax` | varchar(3) |  |  |
| `death_dis` | int(3) |  |  |
| `active_status` | char(1) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### icd9cm1

* แถว ~6,977 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/OperationController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (hos_guid_ext) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | varchar(9) NOT NULL | PRI |  |
| `name` | varchar(200) | MUL |  |
| `export_proced` | char(1) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `active_status` | varchar(1) |  |  |

---

### inc_ipd_stat

* แถว ~78,355 · ข้อมูลล่าสุด (dchdate) 28 ธ.ค. 2569
* Index: (dchdate) · (hn) · (hos_guid) · (hos_guid_ext) · (pttype)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `dchdate` | date | MUL |  |
| `pttype` | char(2) | MUL |  |
| `pcode` | char(2) |  |  |
| `inc01` | double(15,3) |  |  |
| `inc02` | double(15,3) |  |  |
| `inc03` | double(15,3) |  |  |
| `inc04` | double(15,3) |  |  |
| `inc05` | double(15,3) |  |  |
| `inc06` | double(15,3) |  |  |
| `inc07` | double(15,3) |  |  |
| `inc08` | double(15,3) |  |  |
| `inc09` | double(15,3) |  |  |
| `inc10` | double(15,3) |  |  |
| `inc11` | double(15,3) |  |  |
| `inc12` | double(15,3) |  |  |
| `inc13` | double(15,3) |  |  |
| `inc14` | double(15,3) |  |  |
| `inc15` | double(15,3) |  |  |
| `inc16` | double(15,3) |  |  |
| `inc17` | double(15,3) |  |  |
| `income` | double(15,3) |  |  |
| `inc_drug` | double(15,3) |  |  |
| `inc_nondrug` | double(15,3) |  |  |
| `uinc01` | double(15,3) |  |  |
| `uinc02` | double(15,3) |  |  |
| `uinc03` | double(15,3) |  |  |
| `uinc04` | double(15,3) |  |  |
| `uinc05` | double(15,3) |  |  |
| `uinc06` | double(15,3) |  |  |
| `uinc07` | double(15,3) |  |  |
| `uinc08` | double(15,3) |  |  |
| `uinc09` | double(15,3) |  |  |
| `uinc10` | double(15,3) |  |  |
| `uinc11` | double(15,3) |  |  |
| `uinc12` | double(15,3) |  |  |
| `uinc13` | double(15,3) |  |  |
| `uinc14` | double(15,3) |  |  |
| `uinc15` | double(15,3) |  |  |
| `uinc16` | double(15,3) |  |  |
| `uinc17` | double(15,3) |  |  |
| `uincome` | double(15,3) |  |  |
| `uinc_drug` | double(15,3) |  |  |
| `uinc_nondrug` | double(15,3) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### inc_opd_stat

* แถว ~2,054,249 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569
* Index: (hn) · (hos_guid) · (pttype) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vstdate` | date | MUL |  |
| `pttype` | char(2) | MUL |  |
| `pcode` | char(2) |  |  |
| `inc01` | double(15,3) |  |  |
| `inc02` | double(15,3) |  |  |
| `inc03` | double(15,3) |  |  |
| `inc04` | double(15,3) |  |  |
| `inc05` | double(15,3) |  |  |
| `inc06` | double(15,3) |  |  |
| `inc07` | double(15,3) |  |  |
| `inc08` | double(15,3) |  |  |
| `inc09` | double(15,3) |  |  |
| `inc10` | double(15,3) |  |  |
| `inc11` | double(15,3) |  |  |
| `inc12` | double(15,3) |  |  |
| `inc13` | double(15,3) |  |  |
| `inc14` | double(15,3) |  |  |
| `inc15` | double(15,3) |  |  |
| `inc16` | double(15,3) |  |  |
| `inc17` | double(15,3) |  |  |
| `income` | double(15,3) |  |  |
| `inc_drug` | double(15,3) |  |  |
| `inc_nondrug` | double(15,3) |  |  |
| `uinc01` | double(15,3) |  |  |
| `uinc02` | double(15,3) |  |  |
| `uinc03` | double(15,3) |  |  |
| `uinc04` | double(15,3) |  |  |
| `uinc05` | double(15,3) |  |  |
| `uinc06` | double(15,3) |  |  |
| `uinc07` | double(15,3) |  |  |
| `uinc08` | double(15,3) |  |  |
| `uinc09` | double(15,3) |  |  |
| `uinc10` | double(15,3) |  |  |
| `uinc11` | double(15,3) |  |  |
| `uinc12` | double(15,3) |  |  |
| `uinc13` | double(15,3) |  |  |
| `uinc14` | double(15,3) |  |  |
| `uinc15` | double(15,3) |  |  |
| `uinc16` | double(15,3) |  |  |
| `uinc17` | double(15,3) |  |  |
| `uincome` | double(15,3) |  |  |
| `uinc_drug` | double(15,3) |  |  |
| `uinc_nondrug` | double(15,3) |  |  |
| `hos_guid` | char(38) | MUL |  |

---

### incith

* แถว ~553,299 · ข้อมูลล่าสุด (billdate) 28 ธ.ค. 2569
* Index: (an) · (billdate) · (finance_number) · (incdate) · (income) · (income, an, rcpno, paidst) · (inctime) · (an, paidst) · (an, paidst) · (hos_guid) · (hos_guid_ext) · (an, income, paidst, rcpno) · (paidst, rcpno, an, income) · (an, rcptamt) · (rcptamt, an) · (rcptamt, an) · (verify)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `billdate` | date | MUL |  |
| `billtime` | time |  |  |
| `incdate` | date | MUL |  |
| `inctime` | time | MUL |  |
| `income` | char(2) NOT NULL | PRI |  |
| `paidst` | char(2) NOT NULL | PRI |  |
| `rcpno` | varchar(20) |  |  |
| `rcptamt` | double(22,3) | MUL |  |
| `user` | varchar(15) |  |  |
| `computer` | varchar(15) |  |  |
| `finance_number` | varchar(7) | MUL |  |
| `porder` | int(11) |  |  |
| `verify` | char(1) | MUL |  |
| `pttype` | char(2) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### income

* แถว ~19 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HosxpSettingController.php`, `Services/Ai/Context/HosxpContextService.php`
* Index: (group1) · (group2) · (group3) · (group4) · (income_group) · (income_guid) · (outline) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `income` | char(2) NOT NULL | PRI |  |
| `name` | varchar(200) | MUL |  |
| `bill_order` | tinyint(4) |  |  |
| `income_group` | char(2) | MUL |  |
| `group1` | tinyint(4) | MUL |  |
| `group2` | tinyint(4) | MUL |  |
| `group3` | tinyint(4) | MUL |  |
| `group4` | tinyint(4) | MUL |  |
| `def_paidst` | char(2) |  |  |
| `dummy_icode` | varchar(7) |  |  |
| `outline` | varchar(15) | MUL |  |
| `header1` | varchar(150) |  |  |
| `header2` | varchar(150) |  |  |
| `income_guid` | varchar(38) | MUL |  |
| `note` | text |  |  |
| `drg_group` | char(2) |  |  |
| `std_group` | char(2) |  |  |
| `nk2_group` | int(11) |  |  |
| `ename` | varchar(150) |  |  |
| `display_order` | int(11) |  |  |
| `drg_chrgitem_id` | int(11) |  |  |
| `no_send_sks` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `rvsp_group` | varchar(10) |  |  |
| `income_sss_group_code` | varchar(15) |  |  |
| `allow_split_finance` | char(1) |  |  |
| `finance_tran_order` | int(11) |  |  |
| `no_sp_discount` | char(1) |  |  |
| `finance_split_icode` | varchar(7) |  |  |
| `sr1_acc_chart_code` | varchar(20) |  |  |
| `income_csmbs_code` | varchar(2) |  |  |
| `dc1_acc_chart_code` | varchar(20) |  |  |
| `sr2_acc_chart_code` | varchar(20) |  |  |

---

### incoth

* แถว ~4,882,689 · ข้อมูลล่าสุด (billdate) 28 ธ.ค. 2569
* Index: (billdate) · (billdate, billtime) · (finance_number) · (hn) · (incdate) · (income) · (income, paidst, vn) · (inctime) · (inctime, incdate, hn, paidst) · (billdate, billtime) · (billdate, billtime) · (hos_guid) · (hos_guid_ext) · (income, paidst, vn) · (income, paidst, vn) · (hn, incdate, inctime, paidst) · (paidst, hn, inctime, incdate) · (vn, paidst) · (paidst, vn) · (paidst) · (rcpno) · (user) · (verify) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `billdate` | date | MUL |  |
| `billtime` | time |  |  |
| `hn` | varchar(9) | MUL |  |
| `incdate` | date | MUL |  |
| `inctime` | time | MUL |  |
| `income` | char(2) NOT NULL | PRI |  |
| `paidst` | char(2) NOT NULL | PRI |  |
| `rcpno` | varchar(20) | MUL |  |
| `rcptamt` | double(22,3) |  |  |
| `user` | varchar(15) | MUL |  |
| `computer` | varchar(15) |  |  |
| `finance_number` | varchar(7) | MUL |  |
| `porder` | int(11) |  |  |
| `discount` | double(15,3) |  |  |
| `verify` | char(1) | MUL |  |
| `pttype` | char(2) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### ipd_do_nurse_plan

* แถว ~928,439 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: (an) · (ipd_doctor_order_detail_id) · (ipd_doctor_order_detail_id, plan_date, plan_time) · (ipd_doctor_order_detail_id, plan_date, plan_time)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipd_do_nurse_plan_id` | int(11) NOT NULL | PRI |  |
| `ipd_doctor_order_detail_id` | int(11) | MUL |  |
| `plan_date` | date |  |  |
| `plan_time` | time |  |  |
| `plan_duration_minute` | int(11) |  |  |
| `an` | varchar(9) | MUL |  |
| `process_datetime` | datetime |  |  |
| `process_note` | text |  |  |
| `flag` | int(11) |  |  |
| `process_ok` | char(1) |  |  |
| `doctor_code` | varchar(15) |  |  |
| `ref_job_id` | int(11) |  |  |
| `is_skip` | char(1) |  |  |
| `doctor_code_2nd` | varchar(15) |  |  |
| `double_check_staff` | varchar(25) |  |  |
| `double_check_datetime` | datetime |  |  |

---

### ipd_doctor_order

* แถว ~102,618 · ข้อมูลล่าสุด (order_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: (an) · (an, ipd_doctor_order_id) · (order_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipd_doctor_order_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `order_date` | date | MUL |  |
| `order_time` | time |  |  |
| `doctor_code` | varchar(15) |  |  |
| `pn_s` | varchar(2000) |  |  |
| `pn_o` | varchar(2000) |  |  |
| `pn_a` | varchar(2000) |  |  |
| `pn_risk` | varchar(2000) |  |  |
| `pn_sign` | varchar(100) |  |  |
| `pn_p` | varchar(2000) |  |  |
| `order_type_list_text` | varchar(200) |  |  |
| `ack_status` | char(1) |  |  |
| `entry_staff` | varchar(25) |  |  |
| `take_order_from_doctor` | char(1) |  |  |
| `pn_note` | varchar(2000) |  |  |
| `take_order_ack` | char(1) |  |  |
| `take_order_ack_datetime` | datetime |  |  |
| `order_approved` | char(1) |  |  |
| `order_approved_datetime` | datetime |  |  |
| `approve_comment` | varchar(250) |  |  |
| `order_doctor_code` | varchar(15) |  |  |
| `approve_doctor_code` | varchar(15) |  |  |
| `is_apply` | char(1) |  |  |
| `entry_datetime` | datetime |  |  |
| `back_entry_reason` | varchar(250) |  |  |
| `verbal_readback` | char(1) |  |  |
| `verbal_readback_staff` | varchar(25) |  |  |
| `verbal_readback_datetime` | datetime |  |  |
| `ref_pre_admission_order_id` | int(11) |  |  |
| `ref_pre_admission_an` | varchar(9) |  |  |

---

### ipd_doctor_order_detail

* แถว ~425,076 · ข้อมูลล่าสุด (ack_datetime) 28 ธ.ค. 2569
* Index: (ack_datetime, ipd_doctor_order_id) · (ipd_doctor_order_id, ipd_doctor_order_type_id, is_continue, is_off) · (ipd_doctor_order_id, ipd_doctor_order_type_id, is_continue, is_off) · (ipd_doctor_order_id, ipd_doctor_order_batch_ack_id) · (ipd_doctor_order_batch_ack_id) · (ipd_doctor_order_batch_ack_id, ipd_doctor_order_id) · (ipd_doctor_order_id) · (off_ipd_doctor_order_detail_id) · (rx_ack, ipd_doctor_order_id) · (ipd_doctor_order_id, rx_ack) · (update_datetime)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipd_doctor_order_detail_id` | int(11) NOT NULL | PRI |  |
| `ipd_doctor_order_id` | int(11) | MUL |  |
| `ipd_doctor_order_type_id` | int(11) |  |  |
| `order_text` | text |  |  |
| `is_continue` | char(1) |  |  |
| `is_immediate` | char(1) |  |  |
| `is_stop` | char(1) |  |  |
| `is_med_interval` | char(1) |  |  |
| `med_interval_type_id` | int(11) |  |  |
| `start_date` | date |  |  |
| `start_time` | time |  |  |
| `stop_date` | date |  |  |
| `stop_time` | time |  |  |
| `is_start` | char(1) |  |  |
| `off_ipd_doctor_order_detail_id` | int(11) | MUL |  |
| `short_order_text` | varchar(250) |  |  |
| `is_off` | char(1) |  |  |
| `ack_datetime` | datetime | MUL |  |
| `ack_doctor_code` | varchar(15) |  |  |
| `interval_list_text` | varchar(200) |  |  |
| `hr10` | char(1) |  |  |
| `hr11` | char(1) |  |  |
| `hr12` | char(1) |  |  |
| `hr13` | char(1) |  |  |
| `hr14` | char(1) |  |  |
| `hr15` | char(1) |  |  |
| `hr16` | char(1) |  |  |
| `hr17` | char(1) |  |  |
| `hr18` | char(1) |  |  |
| `hr19` | char(1) |  |  |
| `hr20` | char(1) |  |  |
| `hr21` | char(1) |  |  |
| `hr22` | char(1) |  |  |
| `hr23` | char(1) |  |  |
| `hr24` | char(1) |  |  |
| `hr01` | char(1) |  |  |
| `hr02` | char(1) |  |  |
| `hr03` | char(1) |  |  |
| `hr04` | char(1) |  |  |
| `hr05` | char(1) |  |  |
| `hr06` | char(1) |  |  |
| `hr07` | char(1) |  |  |
| `hr08` | char(1) |  |  |
| `hr09` | char(1) |  |  |
| `hr00` | char(1) |  |  |
| `update_datetime` | datetime | MUL |  |
| `staff` | varchar(25) |  |  |
| `mini_order_text` | varchar(200) |  |  |
| `is_dch_order` | char(1) |  |  |
| `ipd_do_schedule_type_id` | int(11) |  |  |
| `schedule_text` | varchar(200) |  |  |
| `rx_ack` | char(1) | MUL |  |
| `rx_ack_datetime` | datetime |  |  |
| `approve_text` | varchar(250) |  |  |
| `order_detail_approved` | char(1) |  |  |
| `order_detail_approved_datetime` | datetime |  |  |
| `ipd_doctor_order_batch_ack_id` | int(11) | MUL |  |
| `disp_order` | int(11) |  |  |
| `ipd_doctor_order_item_type_id` | int(11) |  |  |
| `is_apply` | char(1) |  |  |

---

### ipd_doctor_order_summary

* แถว ~48,763 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: (an) · UNIQUE (an, order_date) · UNIQUE (an, order_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipd_doctor_order_summary_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `order_date` | date |  |  |
| `order_oneday_text` | blob |  |  |
| `order_continue_text` | blob |  |  |
| `total_order_count` | int(11) |  |  |
| `total_order_start` | int(11) |  |  |
| `summary_status` | char(1) |  |  |
| `total_order_med_count` | int(11) |  |  |
| `total_order_med_start` | int(11) |  |  |
| `summary_med_status` | char(1) |  |  |
| `total_order_ack` | int(11) |  |  |
| `summary_ack_status` | char(1) |  |  |

---

### ipd_nurse_diagnosis

* แถว ~307,113 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: (an)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipd_nurse_diagnosis_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `diag_start_datetime` | datetime |  |  |
| `diag_finish_datetime` | datetime |  |  |
| `doctor_code` | varchar(15) |  |  |
| `diagnosis_text` | text |  |  |
| `target_text` | text |  |  |
| `plan_text` | text |  |  |
| `evaluation_text` | text |  |  |
| `problem_solved` | char(1) |  |  |

---

### ipd_nurse_note

* แถว ~273,100 · ข้อมูลล่าสุด (note_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/IpdController.php`, `Services/Mra/MraHosxpService.php`
* Index: (an) · (an, note_date) · (note_date, an) · (hos_guid) · (note_date) · (note_time)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `nurse_note_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `note_date` | date | MUL |  |
| `note_time` | time | MUL |  |
| `note` | longtext |  |  |
| `staff` | varchar(25) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `entry_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `ipd_nurse_shift_id` | int(11) |  |  |
| `doctor_code` | varchar(10) |  |  |
| `temperature` | double(15,3) |  |  |
| `pulse` | int(11) |  |  |
| `respiratory_rate` | int(11) |  |  |
| `bp_systolic` | int(11) |  |  |
| `bp_diastolic` | int(11) |  |  |
| `weight` | double(15,3) |  |  |
| `fasting_blood_sugar` | double(15,3) |  |  |
| `heart_rate` | int(11) |  |  |
| `note_datetime` | datetime |  |  |
| `ipd_nurse_note_type_id` | int(11) |  |  |
| `ipd_nurse_note_time_id` | int(11) |  |  |
| `ipd_nurse_note_diet_type_id` | int(11) |  |  |
| `ipd_nurse_note_diet_text` | varchar(100) |  |  |
| `fluid_intake_oral` | double(15,3) |  |  |
| `fluid_intake_parenteral` | double(15,3) |  |  |
| `fluid_output_urine` | double(15,3) |  |  |
| `fluid_output_emesis` | double(15,3) |  |  |
| `fluid_output_drainage` | double(15,3) |  |  |
| `fluid_output_aspiration` | double(15,3) |  |  |
| `stools_qty` | int(11) |  |  |
| `urine_qty` | int(11) |  |  |
| `medication_text` | varchar(200) |  |  |
| `patient_type_text` | varchar(30) |  |  |
| `sedation_score` | int(11) |  |  |
| `pain_score` | int(11) |  |  |
| `heart_text` | varchar(200) |  |  |
| `lung_text` | varchar(200) |  |  |
| `abdomen_text` | varchar(200) |  |  |
| `fetal_heart_text` | varchar(200) |  |  |
| `cervical_open_size` | double(15,3) |  |  |
| `eff` | double(15,3) |  |  |
| `station` | double(15,3) |  |  |
| `labour_amniotic_type_id` | int(11) |  |  |
| `labour_sac_type_id` | int(11) |  |  |
| `pregnancy_position_id` | int(11) |  |  |
| `pregnancy_nst_id` | int(11) |  |  |
| `ipd_nurse_patient_type_id` | int(11) |  |  |
| `height` | double(15,3) |  |  |
| `waist` | double(15,3) |  |  |
| `bmi` | double(15,3) |  |  |
| `spo2_ra` | int(11) |  |  |
| `spo2_o2` | int(11) |  |  |
| `sos_score` | int(11) |  |  |
| `temperature_list` | varchar(200) |  |  |
| `pulse_list` | varchar(200) |  |  |
| `urine_qty_unit` | varchar(1) |  |  |
| `stools_qty_unit` | varchar(1) |  |  |
| `bsa` | double(13,2) |  |  |
| `ipd_nurse_eval_range_code` | char(2) |  |  |
| `etco2` | double(15,3) |  |  |
| `cvp` | double(15,3) |  |  |
| `ibps` | double(15,3) |  |  |
| `ibpd` | double(15,3) |  |  |
| `imap` | double(15,3) |  |  |
| `icp` | double(15,3) |  |  |
| `pvc` | double(15,3) |  |  |
| `operation_started` | char(1) |  |  |
| `fluid_output_drainage_2` | double(15,3) |  |  |
| `fluid_output_drainage_3` | double(15,3) |  |  |
| `fluid_output_drainage_4` | double(15,3) |  |  |
| `news2_score` | int(11) |  |  |
| `consciousness_level_type_id` | int(11) |  |  |
| `news2_score_type_id` | int(11) |  |  |
| `fluid_blood_loss` | varchar(25) |  |  |
| `weight_loss` | varchar(25) |  |  |
| `fluid_blood_loss_int` | int(11) |  |  |
| `has_hypercapnic_rf` | char(1) |  |  |
| `has_oxygen_ventilator` | char(1) |  |  |
| `fluid_intake_medication1` | varchar(50) |  |  |
| `fluid_intake_medication2` | varchar(50) |  |  |
| `fluid_intake_medication3` | varchar(50) |  |  |
| `fluid_intake_medication1_int` | int(11) |  |  |
| `fluid_intake_medication2_int` | int(11) |  |  |
| `fluid_intake_medication3_int` | int(11) |  |  |
| `fluid_intake_1_int` | int(11) |  |  |
| `fluid_intake_2_int` | int(11) |  |  |
| `fluid_intake_3_int` | int(11) |  |  |
| `fluid_intake_4_int` | int(11) |  |  |
| `fluid_intake_1` | varchar(50) |  |  |
| `fluid_intake_2` | varchar(50) |  |  |
| `fluid_intake_3` | varchar(50) |  |  |
| `fluid_intake_4` | varchar(50) |  |  |
| `bottom_note_text` | varchar(1000) |  |  |
| `report_channel` | char(1) |  |  |
| `sos_on_inotrope` | char(1) |  |  |
| `sos_on_ventilator` | char(1) |  |  |
| `sos_new_confusion` | char(1) |  |  |
| `prews_score` | int(11) |  |  |
| `prews_score_type_id` | int(11) |  |  |
| `prews_age_band` | int(11) |  |  |
| `prews_crt` | double(15,3) |  |  |
| `prews_loc_code` | int(11) |  |  |
| `prews_retraction` | char(1) |  |  |
| `prews_abnormal_sign` | char(1) |  |  |
| `paps` | double(15,3) |  |  |
| `papd` | double(15,3) |  |  |
| `pap_map` | double(15,3) |  |  |
| `laps` | double(15,3) |  |  |
| `lapd` | double(15,3) |  |  |
| `lap_map` | double(15,3) |  |  |
| `raps` | double(15,3) |  |  |
| `rapd` | double(15,3) |  |  |
| `rap_map` | double(15,3) |  |  |
| `sputum_suction_ml` | double(15,3) |  |  |

---

### ipd_nurse_note_classify

* แถว ~50 · ข้อมูลล่าสุด (note_date) 5 ต.ค. 2569
* Index: (hn) · (note_date) · (ward)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `ward` | varchar(4) | MUL |  |
| `regdate` | date |  |  |
| `admdate` | int(11) |  |  |
| `patient_name` | varchar(200) |  |  |
| `bedno` | varchar(6) |  |  |
| `age_y` | tinyint(4) |  |  |
| `age_m` | tinyint(4) |  |  |
| `age_d` | tinyint(4) |  |  |
| `roomno` | varchar(4) |  |  |
| `note_date` | date | MUL |  |
| `note_time` | time |  |  |
| `note1` | text |  |  |
| `note2` | text |  |  |
| `note3` | text |  |  |
| `temp` | double(15,3) |  |  |
| `spo2_o2` | int(11) |  |  |
| `respiratory_rate` | int(11) |  |  |
| `bp_diastolic` | int(11) |  |  |
| `bp_systolic` | int(11) |  |  |
| `pulse` | int(11) |  |  |
| `range_code1` | char(2) |  |  |
| `range_code2` | char(2) |  |  |
| `range_code3` | char(2) |  |  |
| `sos_score` | int(11) |  |  |
| `nurse_code1` | varchar(10) |  |  |
| `nurse_code2` | varchar(10) |  |  |
| `nurse_code3` | varchar(10) |  |  |
| `map` | int(11) |  |  |
| `update_datetime` | datetime |  |  |

---

### ipd_presc_machine_batch

* แถว ~1,544 · ข้อมูลล่าสุด (ref_date) 27 ธ.ค. 2569
* Index: (batch_status) · (ref_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipd_presc_machine_batch_id` | int(11) NOT NULL | PRI |  |
| `ref_date` | date | MUL |  |
| `start_datetime` | datetime |  |  |
| `finish_datetime` | datetime |  |  |
| `total_presc` | int(11) |  |  |
| `batch_status` | char(1) | MUL |  |
| `machine_status_id` | int(11) |  |  |
| `computer_name` | varchar(100) |  |  |
| `total_an` | int(11) |  |  |

---

### ipt

* แถว ~78,360 · ข้อมูลล่าสุด (regdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Dashboard/IpdWaitDchSummaryController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Http/Controllers/Hosxp/LrController.php`, `Http/Controllers/Hosxp/OverviewController.php` และอีก 8 ไฟล์
* Index: (admdoctor) · (dchdate) · (dchstts) · (dchstts, ward) · (hn) · (hn, dchdate, dchstts) · (ipt_type) · (an_guid) · (an, hn) · (an, hn) · (confirm_discharge) · (data_ok, data_exp_date) · (data_exp_date, data_ok) · (data_ok, dchdate) · (dchdate, data_ok) · (ward, dchstts) · (dchstts, ward) · (dchdate, dchstts, hn) · (dchstts, dchdate, hn) · (hos_guid_ext) · (pttype) · (regdate) · (regtime) · (spclty) · (vn) · (ward)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `admdoctor` | varchar(7) | MUL |  |
| `dchdate` | date | MUL |  |
| `dchstts` | char(2) | MUL |  |
| `dchtime` | time |  |  |
| `dchtype` | char(2) |  |  |
| `dthdiagdct` | varchar(7) |  |  |
| `hn` | varchar(9) | MUL |  |
| `ivstist` | char(2) |  |  |
| `ivstost` | varchar(4) |  |  |
| `lockdx` | tinyint(4) |  |  |
| `prediag` | varchar(250) |  |  |
| `pttype` | char(2) | MUL |  |
| `regdate` | date | MUL |  |
| `regtime` | time | MUL |  |
| `rfrics` | char(1) |  |  |
| `rfrilct` | varchar(9) |  |  |
| `rfrocs` | char(1) |  |  |
| `rfrolct` | varchar(9) |  |  |
| `spclty` | char(2) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `ward` | varchar(4) | MUL |  |
| `rcpt_disease` | varchar(100) |  |  |
| `dch_doctor` | varchar(7) |  |  |
| `ipt_type` | tinyint(4) | MUL |  |
| `iref_type` | varchar(4) |  |  |
| `ipacc` | int(11) |  |  |
| `act_money_limit` | double(15,3) |  |  |
| `drg` | varchar(5) |  |  |
| `mdc` | char(2) |  |  |
| `rw` | double(15,5) |  |  |
| `wtlos` | double(15,3) |  |  |
| `ot` | int(11) |  |  |
| `result` | char(1) |  |  |
| `gravidity` | tinyint(4) |  |  |
| `parity` | tinyint(4) |  |  |
| `living_children` | tinyint(4) |  |  |
| `rxdoctor` | varchar(7) |  |  |
| `staff` | varchar(25) |  |  |
| `bw` | int(11) |  |  |
| `first_ward` | varchar(4) |  |  |
| `refer_out_number` | varchar(15) |  |  |
| `incharge_doctor` | varchar(7) |  |  |
| `an_guid` | varchar(38) | MUL |  |
| `an_lock` | char(1) |  |  |
| `ergent` | char(1) |  |  |
| `chart_state` | char(1) |  |  |
| `receive_chart_date_time` | datetime |  |  |
| `receive_chart_staff` | varchar(25) |  |  |
| `receive_chart_note` | varchar(100) |  |  |
| `adjrw` | double(15,5) |  |  |
| `ipt_spclty` | char(2) |  |  |
| `finance_lock` | char(1) |  |  |
| `last_check_autoincome` | datetime |  |  |
| `admit_fee_guid` | varchar(38) |  |  |
| `leave_home_day` | int(11) |  |  |
| `operation_status` | char(1) |  |  |
| `finance_summary_date` | date |  |  |
| `estimate_discharge_date` | date |  |  |
| `old_cause_revisit` | char(1) |  |  |
| `finance_transfer` | char(1) |  |  |
| `provision_dx` | varchar(200) |  |  |
| `dw_hhc_list_id` | int(11) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `body_height` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `cur_dep_code` | char(3) |  |  |
| `finance_status_flag` | int(11) |  |  |
| `ipt_admit_type_id` | int(11) |  |  |
| `no_visit` | char(1) |  |  |
| `no_food` | char(1) |  |  |
| `confirm_discharge` | char(1) | MUL |  |
| `lab_status` | char(1) |  |  |
| `xray_status` | char(1) |  |  |
| `grouper_version` | varchar(15) |  |  |
| `grouper_err` | int(11) |  |  |
| `grouper_warn` | int(11) |  |  |
| `grouper_actlos` | int(11) |  |  |
| `auto_charge_amount` | double(15,3) |  |  |
| `provision_dx_icd` | varchar(9) |  |  |
| `ipt_cause_type_id` | int(11) |  |  |
| `ipt_severe_type_id` | int(11) |  |  |
| `ipt_cause_type_note` | varchar(150) |  |  |
| `followup` | char(1) |  |  |
| `dch_severe_type_id` | int(11) |  |  |
| `opd_finance_wait_tr` | double(15,3) |  |  |
| `home_leave_status` | char(1) |  |  |
| `grouper_adjrw_price` | double(15,3) |  |  |
| `reimburse_price` | double(15,3) |  |  |
| `oldcode` | varchar(20) |  |  |
| `data_ok` | char(1) | MUL |  |
| `data_exp_date` | date | MUL |  |
| `ipt_summary_status_id` | int(11) |  |  |
| `no_charge_room` | char(1) |  |  |
| `rx_home_med` | char(1) |  |  |
| `err` | int(2) |  |  |
| `warn` | int(4) |  |  |
| `hhc_hospcode` | varchar(9) |  |  |
| `cur_bedno` | varchar(6) |  |  |
| `operation_status_id` | int(11) |  |  |
| `ipd_nurse_eval_range_code` | char(2) |  |  |
| `plan_admit` | char(1) |  |  |

---

### ipt_bed_stat

* แถว ~186,361 · ข้อมูลล่าสุด (adm_date) 28 ธ.ค. 2569
* Index: (an) · UNIQUE (an, adm_date) · UNIQUE (adm_date, an) · (bedno) · (adm_date, bedno)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_bed_stat_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `adm_date` | date | MUL |  |
| `bedno` | varchar(6) | MUL |  |
| `service_charge` | char(1) |  |  |

---

### ipt_blood_glu_test_list

* แถว ~32 · ข้อมูลล่าสุด (ipt_blood_glu_test_date) 25 ธ.ค. 2569
* Index: (an) · (ipt_blood_glu_test_date) · (hn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_blood_glu_test_list_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `ipt_blood_glu_test_date` | date | MUL |  |
| `ipt_blood_glu_test_time` | time |  |  |
| `ipt_blood_glu_test_dtx` | float |  |  |
| `icode` | varchar(7) |  |  |
| `ipt_blood_glu_test_unit` | int(11) |  |  |
| `ipt_blood_glu_test_text` | text |  |  |
| `doctor_check` | varchar(7) |  |  |
| `doctor_injector` | varchar(7) |  |  |
| `doctor_auditor` | varchar(7) |  |  |
| `lastupdate` | datetime |  |  |
| `staff` | varchar(7) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `hos_guid_dtx` | varchar(38) |  |  |

---

### ipt_chart_add

* แถว ~72,031 · ข้อมูลล่าสุด (chart_date) 29 ธ.ค. 2569
* Index: (an) · UNIQUE (chart_date, an) · UNIQUE (chart_date, an)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_chart_add_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) NOT NULL | MUL |  |
| `chart_date` | date NOT NULL | MUL |  |
| `add_chart_datetime` | datetime NOT NULL |  |  |

---

### ipt_discharge

* แถว ~54,859 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: (an, discharge_order_status)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `discharge_order_status` | char(1) |  |  |
| `discharge_order_datetime` | datetime |  |  |
| `discharge_note` | text |  |  |
| `confirm_final_summary` | char(1) |  |  |
| `confirm_audit_summary` | char(1) |  |  |
| `confirm_coding_summary` | char(1) |  |  |
| `audit_summary_text` | varchar(250) |  |  |

---

### ipt_doctor_diag

* แถว ~20,121 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Dashboard/IpdWaitDchSummaryController.php`, `Http/Controllers/MophNotify/AuditEmrController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php`
* Index: (an) · (an, final_diag) · (final_diag, an)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_doctor_diag_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `doctor_code` | varchar(20) |  |  |
| `diag_text` | text |  |  |
| `diag_datetime` | datetime |  |  |
| `ovst_doctor_diag_st_id` | int(11) |  |  |
| `diagtype` | char(1) |  |  |
| `final_diag` | char(1) | MUL |  |
| `audit_ok` | char(1) |  |  |
| `audit_datetime` | datetime |  |  |
| `audit_doctor_code` | varchar(15) |  |  |
| `audit_diag_text` | text |  |  |
| `audit_diagtype` | char(1) |  |  |
| `inspect_doctor_code` | varchar(15) |  |  |
| `diagai_suggest_text` | text |  |  |

---

### ipt_doctor_list

* แถว ~66,296 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Dashboard/IpdWaitDchSummaryController.php`
* Index: (an) · (an, doctor) · (an, doctor, active_doctor) · (active_doctor, an, doctor) · (an, doctor) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_doctor_list_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `doctor` | varchar(15) |  |  |
| `remark` | varchar(150) |  |  |
| `incharge_date` | date |  |  |
| `incharge_time` | time |  |  |
| `hos_guid` | char(38) | MUL |  |
| `finish_date` | date |  |  |
| `finish_time` | time |  |  |
| `ipt_doctor_type_id` | int(11) |  |  |
| `active_doctor` | char(1) | MUL |  |

---

### ipt_income_auto_charge

* แถว ~487,417 · ข้อมูลล่าสุด (charge_date) 27 ธ.ค. 2569
* Index: (an) · (charge_date) · (icode) · (an, charge_date, icode) · (hos_guid) · (hos_guid_ext) · (an, icode, charge_date) · (opi_guid) · (an, service_type, charge_date) · (an, charge_date, service_type)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) | MUL |  |
| `icode` | varchar(7) | MUL |  |
| `charge_date` | date | MUL |  |
| `charge` | char(1) |  |  |
| `opi_guid` | varchar(38) | MUL |  |
| `service_type` | varchar(10) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `charge_ok` | char(1) |  |  |

---

### ipt_labour

* แถว ~1,047 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: UNIQUE (an) · (ipt_labour_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_labour_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | UNI |  |
| `g` | int(11) |  |  |
| `p` | int(11) |  |  |
| `a` | int(11) |  |  |
| `l` | int(11) |  |  |
| `labour_place_id` | int(11) |  |  |
| `lmp` | date |  |  |
| `edc` | date |  |  |
| `anc_count` | int(11) |  |  |
| `ga` | int(11) |  |  |
| `hn` | varchar(9) |  |  |
| `labour_type_id` | int(11) |  |  |
| `anc_place_name` | varchar(100) |  |  |
| `ipt_labour_guid` | varchar(38) | MUL |  |
| `delivery_type_id` | int(11) |  |  |
| `membrane_explode_type_id` | int(11) |  |  |
| `membrane_type_id` | int(11) |  |  |
| `labour_before_visit` | char(1) |  |  |
| `t` | int(11) |  |  |
| `entry_staff` | varchar(50) |  |  |
| `entry_datetime` | datetime |  |  |
| `ipt_labour_place_id` | int(11) |  |  |
| `ipt_labour_anc_type_id` | int(11) |  |  |
| `lmp_from_us` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `preg_no` | int(11) |  |  |
| `ga_day` | int(11) |  |  |

---

### ipt_order_no

* แถว ~800,887 · ข้อมูลล่าสุด (rxdate) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`
* Index: (an) · (an, order_type, rxdate) · (an, rxdate, order_type) · (rxdate, day_queue_number) · (day_queue_number, rxdate) · (hos_guid) · (order_no) · (rxdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_order_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `rxdate` | date | MUL |  |
| `order_no` | int(11) | MUL |  |
| `order_type` | char(3) |  |  |
| `entry_staff` | varchar(25) |  |  |
| `ward` | varchar(4) |  |  |
| `rxtime` | time |  |  |
| `order_locked` | char(1) |  |  |
| `item_count` | int(11) |  |  |
| `amount` | double(15,3) |  |  |
| `confirm_prepare` | char(1) |  |  |
| `confirm_pay` | char(1) |  |  |
| `day_queue` | varchar(100) |  |  |
| `confirm_staff` | varchar(50) |  |  |
| `confirm_datetime` | datetime |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `depcode` | varchar(3) |  |  |
| `day_queue_number` | int(11) | MUL |  |
| `order_type_key_id` | int(11) |  |  |
| `prepare_staff` | varchar(25) |  |  |
| `pay_staff` | varchar(25) |  |  |
| `prepare_doctor_code` | varchar(15) |  |  |
| `pay_doctor_code` | varchar(15) |  |  |
| `update_datetime` | datetime |  |  |
| `pay_datetime` | datetime |  |  |
| `doctor_code` | varchar(15) |  |  |
| `pay_depcode` | char(3) |  |  |
| `medication_count` | int(11) |  |  |
| `med_supply_count` | int(11) |  |  |
| `req_stock_department_id` | int(11) |  |  |
| `med_item_md14_count` | int(11) |  |  |
| `rx_check_doctor_code` | varchar(15) |  |  |
| `rx_check_datetime` | datetime |  |  |
| `rx_check2_doctor_code` | varchar(15) |  |  |
| `rx_check2_datetime` | datetime |  |  |

---

### ipt_pregnancy

* แถว ~1,151 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/LrController.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `deliver_type` | tinyint(4) |  |  |
| `deliver_abnormal_type` | tinyint(4) |  |  |
| `preg_number` | tinyint(4) |  |  |
| `death` | char(1) |  |  |
| `abort` | char(1) |  |  |
| `co1` | char(1) |  |  |
| `co2` | char(1) |  |  |
| `co3` | char(1) |  |  |
| `co4` | char(1) |  |  |
| `co5` | char(1) |  |  |
| `co6` | char(1) |  |  |
| `co7` | char(1) |  |  |
| `co8` | char(1) |  |  |
| `co9` | char(1) |  |  |
| `co10` | char(1) |  |  |
| `co11` | char(1) |  |  |
| `co12` | char(1) |  |  |
| `co13` | char(1) |  |  |
| `labor_date` | date |  |  |
| `ga` | tinyint(4) |  |  |
| `last_child_month` | int(11) |  |  |
| `anc_type` | tinyint(4) |  |  |
| `child_count` | tinyint(4) |  |  |
| `anc_complete` | char(1) |  |  |
| `twin_child_count` | int(11) |  |  |
| `pregnancy_abort_type_id` | int(11) |  |  |
| `dead_child_count` | int(11) |  |  |
| `last_child_year` | int(11) |  |  |
| `entry_staff` | varchar(50) |  |  |
| `last_abort_year` | int(11) |  |  |
| `last_abort_month` | int(11) |  |  |
| `ipt_pregnancy_service_type_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `anc_place_name` | varchar(200) |  |  |
| `ga_day` | int(11) |  |  |

---

### ipt_pregnancy_deliver_type

* แถว ~5 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/LrController.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(11) |  |  |
| `name` | varchar(200) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### ipt_pttype

* แถว ~80,025 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`
* Index: (hos_guid) · (an) · UNIQUE (an, pttype) · UNIQUE (pttype, an)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_pttype_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `pttype` | char(2) | MUL |  |
| `pttypeno` | varchar(50) |  |  |
| `hospmain` | varchar(9) |  |  |
| `hospsub` | varchar(9) |  |  |
| `begin_date` | date |  |  |
| `expire_date` | date |  |  |
| `debt_amount` | double(15,3) |  |  |
| `staff` | varchar(25) |  |  |
| `pttype_number` | int(11) |  |  |
| `paid_amount` | double(15,3) |  |  |
| `max_debt_amount` | double(15,3) |  |  |
| `contract_id` | int(11) |  |  |
| `company_id` | int(11) |  |  |
| `discount_percent` | double(15,3) |  |  |
| `Claim_Code` | varchar(25) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `limit_hour` | int(11) |  |  |
| `check_limit_hour` | char(1) |  |  |
| `nhso_govcode` | varchar(10) |  |  |
| `nhso_govname` | varchar(200) |  |  |
| `nhso_docno` | varchar(30) |  |  |
| `nhso_ownright_pid` | varchar(13) |  |  |
| `nhso_ownright_name` | varchar(150) |  |  |
| `finance_clear_ok` | char(1) |  |  |
| `confirm_and_locked_datetime` | datetime |  |  |
| `confirm_and_locked` | char(1) |  |  |
| `confirm_and_locked_staff` | varchar(25) |  |  |
| `emp_privilege` | char(1) |  |  |
| `emp_id` | int(11) |  |  |
| `pttype_service_charge` | char(1) |  |  |
| `pttype_note` | text |  |  |
| `auth_code` | varchar(15) |  |  |
| `emergency_auth_code` | varchar(25) |  |  |
| `rcpno_list` | varchar(250) |  |  |
| `auth_datetime` | datetime |  |  |
| `project_code` | varchar(10) |  |  |
| `claim_service_type_code` | varchar(5) |  |  |
| `service_subtype_code` | varchar(10) |  |  |

---

### iptadm

* แถว ~107,073 · ข้อมูลล่าสุด (indate) 3 ก.ย. 2563 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OverviewController.php`, `Services/Ai/Context/HosxpContextService.php`
* Index: (bedno) · (bedtype) · (indate) · (intime) · (hos_guid) · (hos_guid_ext) · (an, roomno) · (roomno, an) · (outdate) · (outtime) · (roomno) · (roomno, an)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `an` | varchar(9) NOT NULL | PRI |  |
| `admday` | int(11) |  |  |
| `bedno` | varchar(6) | MUL |  |
| `bedtype` | char(2) | MUL |  |
| `indate` | date | MUL |  |
| `intime` | time | MUL |  |
| `outdate` | date | MUL |  |
| `outtime` | time | MUL |  |
| `rate` | double(22,3) |  |  |
| `roomno` | varchar(4) | MUL |  |
| `move_in_ward_datetime` | datetime |  |  |
| `move_in_bed_datetime` | datetime |  |  |
| `trx_order_checksum` | varchar(150) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `no_rx_machine` | char(1) |  |  |
| `active_med_profile_count` | int(11) |  |  |
| `rx_transaction_id` | int(11) |  |  |

---

### iptbedmove

* แถว ~53,742 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`
* Index: (an) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `iptbedmove_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `movedate` | date |  |  |
| `movereason` | varchar(250) |  |  |
| `movetime` | time |  |  |
| `nbedno` | varchar(9) |  |  |
| `nward` | varchar(9) |  |  |
| `obedno` | varchar(9) |  |  |
| `oward` | varchar(9) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `entry_datetime` | datetime |  |  |
| `staff` | varchar(50) |  |  |
| `nroomno` | varchar(10) |  |  |
| `spclty` | char(2) |  |  |

---

### iptdiag

* แถว ~188,769 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Dashboard/IpdWaitDchSummaryController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Http/Controllers/MophNotify/AuditEmrController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Ai/Context/HosxpContextService.php` และอีก 1 ไฟล์
* Index: (an) · (an, diagtype) · (diagtype, an) · (doctor) · (dx_guid) · (hos_guid) · UNIQUE (an, icd10) · UNIQUE (an, icd10)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ipt_diag_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `diagtype` | char(2) | MUL |  |
| `doctor` | varchar(7) | MUL |  |
| `icd10` | varchar(9) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `staff` | varchar(25) |  |  |
| `hn` | varchar(9) |  |  |
| `entry_datetime` | datetime |  |  |
| `modify_datetime` | datetime |  |  |
| `diagnosis_note` | varchar(250) |  |  |
| `dx_guid` | varchar(38) | MUL |  |
| `diag_no` | int(11) |  |  |
| `icd11` | varchar(10) |  |  |
| `diag_lock_status` | char(1) |  |  |
| `diag_lock_staff` | varchar(50) |  |  |
| `diag_lock_datetime` | datetime |  |  |

---

### iptoprt

* แถว ~98,670 · ข้อมูลล่าสุด (opdate) 25 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/LabController.php`, `Services/Mra/MraHosxpService.php`
* Index: (an) · (dx_guid) · (endtime, enddate, optime, icd9, opdate, an, doctor) · (an, doctor, enddate, endtime, icd9, opdate, optime) · (hos_guid) · (hos_guid_ext) · (icd9) · (icd9, an) · (an, icd9) · (link_table, link_id) · (link_id, link_table) · (opdate) · (optime)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `iptoprt_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `doctor` | varchar(6) |  |  |
| `enddate` | date |  |  |
| `endtime` | time | MUL |  |
| `icd9` | varchar(9) | MUL |  |
| `icode` | varchar(7) |  |  |
| `iprice` | double(22,3) |  |  |
| `iqty` | int(11) |  |  |
| `opdate` | date | MUL |  |
| `optime` | time | MUL |  |
| `priority` | tinyint(4) |  |  |
| `ext_code` | char(2) |  |  |
| `oper_type` | int(11) |  |  |
| `ovst_oper_type` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `entry_datetime` | datetime |  |  |
| `modify_datetime` | datetime |  |  |
| `staff` | varchar(50) |  |  |
| `link_table` | varchar(100) | MUL |  |
| `link_id` | int(11) | MUL |  |
| `oper_note_text` | text |  |  |
| `diag_ext_type_id` | int(11) |  |  |
| `dx_guid` | varchar(38) | MUL |  |

---

### kskdepartment

* แถว ~46 · ข้อมูลล่าสุด (online_time) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/PhysicController.php`, `Http/Controllers/Hosxp/QueueController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php` และอีก 2 ไฟล์
* Index: (department) · (department_active) · (emp_dep_id) · (hos_guid) · (online_time)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `depcode` | char(3) NOT NULL | PRI |  |
| `department` | varchar(150) | MUL |  |
| `roomno` | varchar(5) |  |  |
| `doctor_code` | varchar(7) |  |  |
| `online_time` | datetime | MUL |  |
| `on_desk` | char(1) |  |  |
| `spclty` | char(2) |  |  |
| `screen_visible` | char(1) |  |  |
| `doctor_visible` | char(1) |  |  |
| `registry_visible` | char(1) |  |  |
| `rx_visible` | char(1) |  |  |
| `status_open` | char(1) |  |  |
| `cashier_visible` | char(1) |  |  |
| `medication_check` | char(1) |  |  |
| `can_print_sticker` | char(1) |  |  |
| `depcode_active` | char(1) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `print_sticker_check` | char(1) |  |  |
| `ot_service_pay` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `oldcode` | varchar(25) |  |  |
| `dep_confirm_code` | varchar(10) |  |  |
| `ipd_visible` | char(1) |  |  |
| `department_active` | char(1) | MUL |  |
| `opd_file_tracking` | char(1) |  |  |
| `second_line_text` | varchar(100) |  |  |
| `df_percent` | double(15,3) |  |  |
| `df_dec_price` | char(1) |  |  |
| `current_waiting_time` | int(11) |  |  |
| `auto_confirm_medpay` | char(1) |  |  |
| `stock_department_id` | int(11) |  |  |
| `default_stock_department_id` | int(11) |  |  |
| `display_order` | int(11) |  |  |
| `check_spclty_wb` | char(1) |  |  |
| `refer_point` | varchar(5) |  |  |
| `emp_dep_id` | int(11) | MUL |  |
| `force_select_doctor` | char(1) |  |  |
| `auto_apply_stock_department` | char(1) |  |  |
| `force_select_clinic_doctor` | char(1) |  |  |
| `show_all_advice_item` | char(1) |  |  |
| `show_doctor_regist_queue` | char(1) |  |  |
| `opd_qs_location_id` | int(11) |  |  |
| `opd_qs_room_id` | int(11) |  |  |
| `display_text` | varchar(250) |  |  |
| `inv_no_warn_qty0` | char(1) |  |  |
| `force_dx_entry` | char(1) |  |  |
| `force_nhso_authen_visit` | char(1) |  |  |
| `check_missmatch_spclty` | char(1) |  |  |
| `check_missmatch_depcode` | char(1) |  |  |
| `ot_service_icode` | varchar(7) |  |  |
| `force_screen_smoking` | char(1) |  |  |
| 🔒 `phone_number` | varchar(50) |  |  |
| `force_doctor_pe_entry` | char(1) |  |  |
| `show_nhso_fee_schedule` | char(1) |  |  |
| `show_nhso_confirm_service` | char(1) |  |  |
| `claim_nhso_fs_104` | char(1) |  |  |
| `send_moph_dental` | char(1) |  |  |
| `home_visit_ai_analyze` | char(1) |  |  |

---

### lab_app_head

* แถว ~66,998 · ข้อมูลล่าสุด (order_date) 29 ธ.ค. 2569
* Index: (confirm_specimen) · (hn) · (hos_guid) · (link_lab_order_number) · (nextdate) · (oapp_id) · (order_date) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `lab_app_order_number` | int(11) NOT NULL | PRI |  |
| `doctor_code` | varchar(7) |  |  |
| `lab_items_group_code` | int(11) |  |  |
| `vn` | varchar(13) | MUL |  |
| `lab_head_remark` | varchar(250) |  |  |
| `hn` | varchar(9) | MUL |  |
| `order_date` | date | MUL |  |
| `report_date` | date |  |  |
| `reporter_name` | varchar(100) |  |  |
| `report_time` | time |  |  |
| `confirm_specimen` | char(1) | MUL |  |
| `confirm_report` | char(1) |  |  |
| `department` | varchar(5) |  |  |
| `form_name` | varchar(200) |  |  |
| `sub_group_list` | varchar(200) |  |  |
| `order_time` | time |  |  |
| `receive_date` | date |  |  |
| `receive_time` | time |  |  |
| `ward` | char(2) |  |  |
| `result_note` | text |  |  |
| `lock_result` | char(1) |  |  |
| `result_rtf` | longtext |  |  |
| `order_note` | text |  |  |
| `lab_receive_number` | int(11) |  |  |
| `approve_staff` | varchar(25) |  |  |
| `oapp_id` | int(11) | MUL |  |
| `nextdate` | date | MUL |  |
| `confirm_order` | char(1) |  |  |
| `order_computer_name` | varchar(50) |  |  |
| `order_department` | varchar(3) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `lab_perform_status_id` | int(11) |  |  |
| `confirm_charge_money` | char(1) |  |  |
| `finance_lab_confirm` | char(1) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `lab_priority_id` | int(11) |  |  |
| `lab_receive` | char(1) |  |  |
| `finance_lab_clear` | char(1) |  |  |
| `notify_depcode` | char(3) |  |  |
| `entry_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `link_lab_order_number` | int(11) | MUL |  |
| `lab_request_type_id` | int(11) |  |  |
| `order_staff` | varchar(25) |  |  |
| `confirm_vn` | varchar(13) |  |  |
| `confirm_lab_order_number` | int(11) |  |  |

---

### lab_head

* แถว ~755,893 · ข้อมูลล่าสุด (order_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (confirm_specimen) · (hn) · (follow_up_vn) · (hn, order_date) · (hn, order_date) · (hos_guid) · (lab_order_number_guid) · (link_lab_order_number) · (link_lab_order_number, lab_order_number, form_name) · (link_lab_order_number, lab_order_number, form_name) · (lab_order_number, link_lab_order_number) · (lab_order_number, link_lab_order_number) · (order_date) · (ref_order_code) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `lab_order_number` | int(11) NOT NULL | PRI |  |
| `doctor_code` | varchar(7) |  |  |
| `lab_items_group_code` | int(11) |  |  |
| `vn` | varchar(13) | MUL |  |
| `lab_head_remark` | varchar(250) |  |  |
| `hn` | varchar(9) | MUL |  |
| `order_date` | date | MUL |  |
| `report_date` | date |  |  |
| `reporter_name` | varchar(100) |  |  |
| `report_time` | time |  |  |
| `confirm_specimen` | char(1) | MUL |  |
| `confirm_report` | char(1) |  |  |
| `department` | varchar(5) |  |  |
| `form_name` | varchar(200) |  |  |
| `sub_group_list` | varchar(200) |  |  |
| `order_time` | time |  |  |
| `receive_date` | date |  |  |
| `receive_time` | time |  |  |
| `ward` | char(2) |  |  |
| `result_note` | text |  |  |
| `lock_result` | char(1) |  |  |
| `result_rtf` | longtext |  |  |
| `order_note` | text |  |  |
| `lab_receive_number` | int(11) |  |  |
| `approve_staff` | varchar(25) |  |  |
| `anonymous` | char(1) |  |  |
| `appointment` | char(1) |  |  |
| `appointment_date` | date |  |  |
| `appointment_time` | time |  |  |
| `lis_order_no` | varchar(25) |  |  |
| `confirm_charge_money` | char(1) |  |  |
| `finance_lab_confirm` | char(1) |  |  |
| `lab_order_number_guid` | varchar(38) | MUL |  |
| `anonymous_request` | char(1) |  |  |
| `clinic` | char(3) |  |  |
| `send_to_cashier` | char(1) |  |  |
| `receive_computer` | varchar(25) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `order_department` | char(3) |  |  |
| `lab_perform_status_id` | int(11) |  |  |
| `lab_room_id` | int(11) |  |  |
| `notify_depcode` | varchar(3) |  |  |
| `lab_priority_id` | int(11) |  |  |
| `spclty` | char(2) |  |  |
| `finance_lock` | char(1) |  |  |
| `report_lock` | char(1) |  |  |
| `report_lock_datetime` | datetime |  |  |
| `report_lock_computer` | varchar(50) |  |  |
| `batch_number` | int(11) |  |  |
| `abnormal_result` | char(1) |  |  |
| `lis_tube_machine` | char(1) |  |  |
| `order_computer_name` | varchar(50) |  |  |
| `lis_calc_finance` | char(1) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `send_mobile_msg` | char(1) |  |  |
| `order_staff` | varchar(25) |  |  |
| `has_manual_item` | char(1) |  |  |
| `link_lab_order_number` | int(11) | MUL |  |
| `specimen_code` | int(11) |  |  |
| `lab_receive` | char(1) |  |  |
| `finance_lab_clear` | char(1) |  |  |
| `receive_staff` | varchar(25) |  |  |
| `follow_up_vn` | varchar(12) | MUL |  |
| `lab_head_reject_type_id` | int(11) |  |  |
| `master_form_name` | varchar(200) |  |  |
| `doctor_ack_datetime` | datetime |  |  |
| `entry_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `item_count` | int(11) |  |  |
| `lab_request_type_id` | int(11) |  |  |
| `image_count` | int(11) |  |  |
| `form_id` | int(11) |  |  |
| `master_form_id` | int(11) |  |  |
| `opd_qs_slot_id` | int(11) |  |  |
| `ref_order_code` | varchar(50) | MUL |  |
| `is_outlab` | char(1) |  |  |
| `doctor_cert_id` | int(11) |  |  |
| `report_doctor_cert_id` | int(11) |  |  |
| `lab_online_link_id` | int(11) |  |  |
| `approve_date` | date |  |  |
| `approve_time` | time |  |  |

---

### lab_items

* แถว ~474 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/LabController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (lab_items_code, tmlt_code) · (gen_order_no) · (hos_guid) · (oldcode) · (lab_items_code_guid) · (loinc_code) · (lab_items_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `lab_items_code` | int(11) NOT NULL | PRI |  |
| `lab_items_name` | varchar(250) | MUL |  |
| `lab_type_code` | tinyint(4) |  |  |
| `lab_items_unit` | varchar(150) |  |  |
| `lab_items_normal_value` | varchar(150) |  |  |
| `lab_items_hint` | varchar(250) |  |  |
| `lab_items_default_value` | varchar(250) |  |  |
| `lab_items_group` | int(11) |  |  |
| `service_price` | double(15,3) |  |  |
| `possible_value` | text |  |  |
| `lab_routine` | char(1) |  |  |
| `icode` | varchar(7) |  |  |
| `lab_items_sub_group_code` | int(11) |  |  |
| `require_specimen` | char(1) |  |  |
| `specimen_code` | int(11) |  |  |
| `wait_hour` | int(11) |  |  |
| `critical_value` | varchar(100) |  |  |
| `display_order` | int(11) |  |  |
| `ecode` | varchar(10) |  |  |
| `service_price2` | double(15,3) |  |  |
| `service_price3` | double(15,3) |  |  |
| `service_price_ipd` | double(15,3) |  |  |
| `service_price_ipd2` | double(15,3) |  |  |
| `service_price_ipd3` | double(15,3) |  |  |
| `check_user` | char(1) |  |  |
| `sub_group_list` | varchar(250) |  |  |
| `range_check` | char(1) |  |  |
| `range_check_min` | double(15,3) |  |  |
| `range_check_max` | double(15,3) |  |  |
| `result_type` | int(11) |  |  |
| `range_check_min_female` | double(15,3) |  |  |
| `range_check_max_female` | double(15,3) |  |  |
| `lab_items_code_guid` | varchar(38) | MUL |  |
| `service_cost` | double(15,3) |  |  |
| `oldcode` | varchar(150) | MUL |  |
| `items_is_outlab` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `report_edit_style` | varchar(25) |  |  |
| `memo_line_count` | int(11) |  |  |
| `alert_critical_value` | char(1) |  |  |
| `critical_range_min_male` | double(15,3) |  |  |
| `critical_range_min_female` | double(15,3) |  |  |
| `critical_range_max_male` | double(15,3) |  |  |
| `critical_range_max_female` | double(15,3) |  |  |
| `confirm_order_text` | varchar(250) |  |  |
| `loinc_code` | varchar(15) | MUL |  |
| `check_result_by_age` | char(1) |  |  |
| `check_history` | char(1) |  |  |
| `check_history_day` | int(11) |  |  |
| `lab_items_display_name` | varchar(200) |  |  |
| `hint_text` | text |  |  |
| `lab_critical_alert_type_id` | int(11) |  |  |
| `active_status` | char(1) |  |  |
| `protect_result_by_user` | char(1) |  |  |
| `protect_result_by_group` | char(1) |  |  |
| `explicit_show_hist_abn_value` | char(1) |  |  |
| `provis_labcode` | varchar(7) |  |  |
| `alert_critical_value2` | char(2) |  |  |
| `critical_range_min_male2` | double(15,3) |  |  |
| `critical_range_min_female2` | double(15,3) |  |  |
| `critical_range_max_male2` | double(15,3) |  |  |
| `critical_range_max_female2` | double(15,3) |  |  |
| `gen_order_no` | char(1) | MUL |  |
| `gen_order_prefix` | varchar(5) |  |  |
| `labtest` | varchar(2) |  |  |
| `est_wait_minute` | int(11) |  |  |
| `report_next_day` | char(1) |  |  |
| `show_refer_doc` | char(1) |  |  |
| `update_datetime` | datetime |  |  |
| `cloud_update_datetime` | datetime |  |  |
| `tmlt_code` | varchar(10) |  |  |
| 🔒 `line_notify_token` | varchar(100) |  |  |
| `need_npo` | char(1) |  |  |
| `npo_days_ahead` | int(11) |  |  |
| `icd10` | varchar(9) |  |  |
| `icd9cm` | varchar(9) |  |  |

---

### lab_lis_track

* แถว ~1,151,259 · ข้อมูลล่าสุด (lab_lis_track_datetime) 28 ธ.ค. 2569
* Index: (gateway_flag) · (gateway_flag, lab_lis_company_id) · (gateway_flag, lab_lis_company_id) · (hos_guid) · (lab_lis_track_datetime)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `lab_lis_track_id` | int(11) NOT NULL | PRI |  |
| `lab_lis_track_datetime` | datetime | MUL |  |
| `lab_order_number` | text |  |  |
| `lab_lis_track_type` | text |  |  |
| `gateway_flag` | int(11) | MUL |  |
| `hos_guid` | char(38) | MUL |  |
| `lab_lis_company_id` | int(11) |  |  |

---

### lab_order

* แถว ~11,799,231 · ข้อมูลล่าสุด (laborder_date) 1 พ.ย. 2554 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (hos_guid_ext) · (laborder_date) · (lab_items_code) · (lab_order_number)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `lab_order_number` | int(11) NOT NULL | PRI |  |
| `lab_items_code` | int(11) NOT NULL | PRI |  |
| `lab_order_result` | varchar(250) |  |  |
| `lab_order_remark` | varchar(250) |  |  |
| `staff` | varchar(50) |  |  |
| `confirm` | char(1) |  |  |
| `lab_items_name_ref` | varchar(250) |  |  |
| `lab_items_normal_value_ref` | varchar(150) |  |  |
| `specimen_code` | int(11) |  |  |
| `lab_items_sub_group_code` | int(11) |  |  |
| `order_type` | char(1) |  |  |
| `item_cost` | double(15,3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `staff_lock_result` | char(1) |  |  |
| `laborder_date` | date | MUL |  |
| `abnormal_result` | char(1) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `check_key` | varchar(50) |  |  |
| `lab_result_status` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `lab_hist_compare_type_id` | int(11) |  |  |
| `printed` | char(1) |  |  |
| `printed_datetime` | datetime |  |  |
| `critical_result` | char(1) |  |  |
| `check_key_a` | varchar(50) |  |  |
| `send_notify` | char(1) |  |  |

---

### marrystatus

* แถว ~7 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | char(1) NOT NULL | PRI |  |
| `name` | varchar(20) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `code506` | char(1) |  |  |
| `nhso_marriage_code` | varchar(3) |  |  |

---

### med_error

* แถว ~5,187 · 🫏 hosxp, incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (hn) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `med_error_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `doctor_code` | varchar(10) |  |  |
| `vn` | varchar(12) | MUL |  |
| `dep_type` | char(3) |  |  |
| `icode` | varchar(7) |  |  |
| `med_error_process_type_id` | int(11) |  |  |
| `med_error_risk_type_id` | int(11) |  |  |
| `officer_id` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `med_error_note_text` | text |  |  |
| `med_error_type_id` | int(11) |  |  |
| `hos_guid` | char(38) |  |  |

---

### med_error_process_type

* แถว ~5 · 🫏 hosxp, incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (med_error_process_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `med_error_process_type_id` | int(11) NOT NULL | PRI |  |
| `med_error_process_type_name` | varchar(200) | UNI |  |

---

### med_error_risk_type

* แถว ~9 · 🫏 hosxp, incident
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: UNIQUE (med_error_risk_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `med_error_risk_type_id` | int(11) NOT NULL | PRI |  |
| `med_error_risk_type_name` | varchar(200) | UNI |  |

---

### medpay_ipd

* แถว ~2,334,844 · ข้อมูลล่าสุด (order_date) 28 ธ.ค. 2569
* Index: (an) · (an, med_rx_number) · (an, med_rx_number) · (hos_guid) · (med_plan_number) · (opi_guid) · (med_rx_number) · (order_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `med_order_number` | int(11) NOT NULL | PRI |  |
| `med_plan_number` | int(11) | MUL |  |
| `med_rx_number` | int(11) | MUL |  |
| `med_order_qty` | int(11) |  |  |
| `med_pay_qty` | int(11) |  |  |
| `pay_flag` | char(1) |  |  |
| `order_flag` | char(1) |  |  |
| `order_date` | date | MUL |  |
| `order_date_time` | datetime |  |  |
| `pay_date_time` | datetime |  |  |
| `unitprice` | double(15,3) |  |  |
| `an` | varchar(9) | MUL |  |
| `med_type` | char(1) |  |  |
| `ipt_medication_type` | int(11) |  |  |
| `icode` | varchar(7) |  |  |
| `med_interval_type_id` | int(11) |  |  |
| `drugusage` | varchar(9) |  |  |
| `sp_use` | varchar(9) |  |  |
| `med_real_pay_qty` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `orderstatus` | char(1) |  |  |
| `ipd_rx_pattern_id` | int(11) |  |  |
| `day_number` | int(11) |  |  |
| `use_rx_pattern` | char(1) |  |  |
| `pay_number` | int(11) |  |  |
| `opi_guid` | varchar(38) | MUL |  |
| `sticker_count` | int(11) |  |  |

---

### medplan_ipd

* แถว ~685,714 · ข้อมูลล่าสุด (orderdate) 28 ธ.ค. 2569
* Index: (an) · (drugusage) · (icode) · (hos_guid) · (ipd_doctor_order_detail_id) · (orderdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `med_plan_number` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `doctor` | varchar(7) |  |  |
| `icode` | varchar(7) | MUL |  |
| `qty` | int(11) |  |  |
| `offdate` | datetime |  |  |
| `orderdate` | datetime | MUL |  |
| `orderstatus` | char(1) |  |  |
| `drugusage` | varchar(7) | MUL |  |
| `sp_use` | varchar(7) |  |  |
| `frequency` | tinyint(4) |  |  |
| `first_dose_date_time` | datetime |  |  |
| `icode_type` | char(1) |  |  |
| `med_interval_type_id` | int(11) |  |  |
| `off_staff` | varchar(25) |  |  |
| `first_qty` | int(11) |  |  |
| `qty_2` | int(11) |  |  |
| `frequency_2` | int(11) |  |  |
| `usage_code` | varchar(10) |  |  |
| `dose` | double(15,3) |  |  |
| `unit_name` | varchar(25) |  |  |
| `frequency_code` | varchar(10) |  |  |
| `time_code` | varchar(10) |  |  |
| `usage_unit_code` | varchar(10) |  |  |
| `usage_lock` | char(1) |  |  |
| `usage_line1` | varchar(150) |  |  |
| `usage_line2` | varchar(150) |  |  |
| `usage_line3` | varchar(150) |  |  |
| `usage_line4` | varchar(150) |  |  |
| `usage_shortlist` | varchar(150) |  |  |
| `drug_hint_text` | varchar(150) |  |  |
| `price` | double(15,3) |  |  |
| `use_rx_pattern` | char(1) |  |  |
| `rx_pattern_first_date` | date |  |  |
| `firstdate` | date |  |  |
| `firstdate_check` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `last_update` | datetime |  |  |
| `first_update` | datetime |  |  |
| `note` | varchar(200) |  |  |
| `week_day_check` | char(1) |  |  |
| `opi_acpc_id` | int(11) |  |  |
| `shortlist` | varchar(200) |  |  |
| `lang` | char(2) |  |  |
| `week_day_list` | varchar(200) |  |  |
| `is_refill` | char(1) |  |  |
| `need_refill` | char(1) |  |  |
| `auto_calc_first_dose` | char(1) |  |  |
| `auto_first_dose_time` | time |  |  |
| `first_dose_cover` | varchar(200) |  |  |
| `off_time` | time |  |  |
| `staff` | varchar(25) |  |  |
| `update_datetime` | datetime |  |  |
| `is_mode3` | char(1) |  |  |
| `ipd_doctor_order_detail_id` | int(11) | MUL |  |
| `is_stat` | char(1) |  |  |
| `doctor_note` | varchar(200) |  |  |
| `is_review_item` | char(1) |  |  |
| `review_date` | date |  |  |
| `review_staff` | varchar(25) |  |  |

---

### name506

* แถว ~76 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StatsController.php`
* Index: (hos_guid) · UNIQUE (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | int(11) NOT NULL | PRI |  |
| `name` | varchar(250) | UNI |  |
| `code506` | char(3) |  |  |
| `ename` | varchar(150) |  |  |
| `disease_detail` | longtext |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `send_moph` | char(1) |  |  |

---

### nationality

* แถว ~93 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · UNIQUE (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `name` | varchar(50) | UNI |  |
| `nationality` | char(3) NOT NULL | PRI |  |
| `nhso_code` | varchar(3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `zip09_code` | varchar(10) |  |  |
| `inv_unuse` | char(1) |  |  |

---

### nondrugitems

* แถว ~2,127 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/PhysicController.php`
* Index: (iflag) · (billcode) · (enable_sks_ipd) · (enable_sks_opd) · (enable_sks_opd, income) · (income, enable_sks_opd) · (hos_guid_ext) · (icode_guid) · (oldcode) · (nhso_adp_code) · (no_discount) · (no_ipd_transfer) · (name) · (note)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `icode` | varchar(7) NOT NULL | PRI |  |
| `name` | varchar(200) | MUL |  |
| `price` | double(22,3) |  |  |
| `income` | char(2) | MUL |  |
| `xrayfilm` | varchar(150) |  |  |
| `icd9cm` | varchar(7) |  |  |
| `iflag` | varchar(50) | MUL |  |
| `vorder` | int(11) |  |  |
| `note` | varchar(50) | MUL |  |
| `use_right` | char(1) |  |  |
| `i_type` | char(1) |  |  |
| `must_paid` | char(1) |  |  |
| `paidst` | char(2) |  |  |
| `ipd_price` | double(15,3) |  |  |
| `unitcost` | double(15,3) |  |  |
| `organ_code` | varchar(10) |  |  |
| `displaycolor` | int(11) |  |  |
| `istatus` | char(1) |  |  |
| `price3` | double(15,3) |  |  |
| `price2` | double(15,3) |  |  |
| `ipd_price2` | double(15,3) |  |  |
| `ipd_price3` | double(15,3) |  |  |
| `price_lock` | char(1) |  |  |
| `unit` | varchar(100) |  |  |
| `icode_guid` | varchar(38) | MUL |  |
| `billcode` | varchar(10) | MUL |  |
| `billnumber` | varchar(15) |  |  |
| `detail` | varchar(250) |  |  |
| `oldcode` | varchar(15) | MUL |  |
| `ext_icode` | varchar(7) |  |  |
| `charge_paidst` | char(2) |  |  |
| `lockprint` | char(1) |  |  |
| `rx_unique` | char(1) |  |  |
| `item_is_df` | char(1) |  |  |
| `df_type_id` | int(11) |  |  |
| `item_subtype_id` | int(11) |  |  |
| `ename` | varchar(150) |  |  |
| `no_remed` | char(1) |  |  |
| `remove_when_admit` | char(1) |  |  |
| `df_percent` | double(15,3) |  |  |
| `max_price` | double(15,3) |  |  |
| `drugusage` | varchar(10) |  |  |
| `no_ipd_transfer` | char(1) | MUL |  |
| `no_discount` | char(1) | MUL |  |
| `df_search_code` | varchar(10) |  |  |
| `print_sticker_header` | char(1) |  |  |
| `no_substock` | char(1) |  |  |
| `ipd_default_pay` | int(11) |  |  |
| `hospital_highcost_code` | varchar(15) |  |  |
| `lockprint_ipd` | char(1) |  |  |
| `enable_sks_opd` | char(1) | MUL |  |
| `enable_sks_ipd` | char(1) | MUL |  |
| `hos_guid` | varchar(38) |  |  |
| `show_notify` | char(1) |  |  |
| `show_notify_text` | text |  |  |
| `sks_coverage_price` | double(15,3) |  |  |
| `sks_product_category_id` | int(11) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `nhso_adp_type_id` | int(11) |  |  |
| `nhso_adp_code` | varchar(15) | MUL |  |
| `extra_unitcost` | double(15,3) |  |  |
| `property_text` | text |  |  |
| `objctive_text` | text |  |  |
| `vat_percent` | double(15,3) |  |  |
| `use_paidst` | char(1) |  |  |
| `inv_map_update` | char(1) |  |  |
| `fwf_item_id` | int(11) |  |  |
| `limit_pttype` | char(1) |  |  |
| `sub_income` | varchar(3) |  |  |
| `nondrugitems_type_id` | int(11) |  |  |
| `ucef_code` | varchar(20) |  |  |
| `highcost` | varchar(1) |  |  |
| `lockprice` | char(1) |  |  |
| `tpu_code_list` | varchar(200) |  |  |
| `is_accm` | char(1) |  |  |
| `is_food` | char(1) |  |  |
| `displaycolor_focus` | int(11) |  |  |
| `last_update` | datetime |  |  |
| `charge_service_opd` | char(1) |  |  |
| `charge_service_ipd` | char(1) |  |  |
| `state_item_id` | int(11) |  |  |
| `lock_pttype` | char(1) |  |  |
| `lock_pttype_code` | char(2) |  |  |
| `sks_drug_code` | varchar(25) |  |  |
| `multiply_charge_service` | char(1) |  |  |
| `csmbs_claim_cat` | char(1) |  |  |
| `simb_2005` | varchar(10) |  |  |
| `default_qty` | int(11) |  |  |
| `max_qty` | int(11) |  |  |
| `sks_rev_date` | date |  |  |
| `default_qty_ipd` | int(11) |  |  |
| `max_qty_ipd` | int(11) |  |  |
| `sks_claim_category_type_id` | int(11) |  |  |
| `nhso_project_code` | varchar(15) |  |  |
| `sks_tmlt_code` | varchar(15) |  |  |
| `income_phdb_code` | varchar(15) |  |  |
| `moph_price_item_code` | varchar(10) |  |  |
| `hide_in_prescription` | char(1) |  |  |

---

### nutrition_food_notification

* แถว ~18,363 · ข้อมูลล่าสุด (nutrition_food_noti_date) 28 ธ.ค. 2569
* Index: (an) · (bed) · (nutrition_food_noti_date) · (type_id) · (ward)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `nutrition_food_noti_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) | MUL |  |
| `ward` | varchar(4) | MUL |  |
| `bed` | varchar(6) | MUL |  |
| `type_id` | int(11) | MUL |  |
| `nutrition_food_noti_date` | datetime | MUL |  |
| `staff_confirm` | varchar(50) |  |  |

---

### nutrition_food_ord

* แถว ~128,727 · ข้อมูลล่าสุด (nutrition_food_ord_date) 28 ธ.ค. 2569
* Index: (an) · (hn) · (nutrition_food_ord_date) · (nutrition_food_pf_id) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `nutrition_food_ord_id` | int(11) NOT NULL | PRI |  |
| `nutrition_food_ord_date` | date | MUL |  |
| `an` | varchar(9) | MUL |  |
| `vn` | varchar(12) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `staff` | varchar(100) |  |  |
| `dietician_confirm` | char(1) |  |  |
| `dietician_staff_confirm` | varchar(50) |  |  |
| `last_update` | datetime |  |  |
| `entry_type` | varchar(3) |  |  |
| `ward` | varchar(4) |  |  |
| `depcode` | char(3) |  |  |
| `nutrition_food_pf_id` | int(11) | MUL |  |

---

### nutrition_food_ord_detail

* แถว ~526,347 · ข้อมูลล่าสุด (nutrition_food_ord_detail_date) 31 ธ.ค. 2569
* Index: (cancel_status) · (change_id) · (ipd_doctor_order_detail_id) · (nutrition_food_day_id) · (nutrition_food_id) · (nutrition_food_ord_detail_date) · (nutrition_food_ord_id) · (nutrition_food_sub_day_id) · (nutrition_food_sub_type_id) · (nutrition_food_supply_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `nutrition_food_ord_detail_id` | int(11) NOT NULL | PRI |  |
| `nutrition_food_ord_detail_date` | date | MUL |  |
| `nutrition_food_ord_detail` | varchar(100) |  |  |
| `nutrition_food_water_chk` | char(1) |  |  |
| `nutrition_food_food_chk` | char(1) |  |  |
| `qty` | int(11) |  |  |
| `calorie` | double(15,2) |  |  |
| `confirm` | char(1) |  |  |
| `dietician_confirm` | char(1) |  |  |
| `dietician_staff_confirm` | varchar(50) |  |  |
| `change_status` | char(1) |  |  |
| `change_id` | int(11) | MUL |  |
| `food_supply_qty` | int(11) |  |  |
| `nutrition_food_day_id` | int(11) | MUL |  |
| `nutrition_food_id` | int(11) | MUL |  |
| `nutrition_food_supply_id` | int(11) | MUL |  |
| `nutrition_food_ord_id` | int(11) | MUL |  |
| `food_allergy` | varchar(100) |  |  |
| `nutrition_food_ord_detail_time` | time |  |  |
| `staff_entry` | varchar(250) |  |  |
| `dietician_staff_confirm_date` | datetime |  |  |
| `nutrition_food_sub_type_id` | int(11) | MUL |  |
| `nutrition_food_sub_day_id` | int(11) | MUL |  |
| `food_qty` | double(15,2) |  |  |
| `food_disease` | varchar(255) |  |  |
| `food_special` | varchar(255) |  |  |
| `send_status` | char(1) |  |  |
| `send_staff` | varchar(50) |  |  |
| `send_datetime` | datetime |  |  |
| `opi_guid` | varchar(38) |  |  |
| `order_date` | date |  |  |
| `order_time` | time |  |  |
| `cancel_status` | char(1) | MUL |  |
| `cancel_reason` | varchar(250) |  |  |
| `cancel_staff` | varchar(25) |  |  |
| `cancel_datetime` | datetime |  |  |
| `late_order` | char(1) |  |  |
| `iddsi_food_level` | int(11) |  |  |
| `iddsi_drink_level` | int(11) |  |  |
| `tube_route` | varchar(10) |  |  |
| `feed_volume_ml` | double(8,2) |  |  |
| `feed_rate_ml_h` | double(8,2) |  |  |
| `feed_flush_ml` | double(8,2) |  |  |
| `protein_g` | double(8,2) |  |  |
| `allergen_text` | varchar(250) |  |  |
| `deliver_datetime` | datetime |  |  |
| `deliver_staff` | varchar(25) |  |  |
| `intake_percent` | double(5,2) |  |  |
| `intake_reason` | varchar(100) |  |  |
| `intake_staff` | varchar(25) |  |  |
| `intake_datetime` | datetime |  |  |
| `ipd_doctor_order_detail_id` | int(11) | MUL |  |

---

### nutrition_food_pf_detail

* แถว ~1,071,748 · ข้อมูลล่าสุด (nutrition_food_pf_detail_sdate) 2 ม.ค. 2570
* Index: (ipd_doctor_order_detail_id) · (nutrition_food_day_id) · (nutrition_food_id) · (nutrition_food_pf_detail_edate) · (nutrition_food_pf_detail_sdate) · (nutrition_food_pf_id) · (nutrition_food_supply_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `nutrition_food_pf_detail_id` | int(11) NOT NULL | PRI |  |
| `nutrition_food_pf_detail_sdate` | date | MUL |  |
| `nutrition_food_pf_detail_edate` | date | MUL |  |
| `qty` | int(11) |  |  |
| `calorie` | double(15,2) |  |  |
| `food_supply_qty` | int(11) |  |  |
| `nutrition_food_day_id` | int(11) | MUL |  |
| `nutrition_food_id` | int(11) | MUL |  |
| `nutrition_food_supply_id` | int(11) | MUL |  |
| `nutrition_food_pf_id` | int(11) | MUL |  |
| `food_allergy` | varchar(250) |  |  |
| `nutrition_food_pf_detail` | varchar(250) |  |  |
| `food_qty` | double(15,2) |  |  |
| `food_special` | varchar(255) |  |  |
| `food_disease` | varchar(255) |  |  |
| `used_status` | char(1) |  |  |
| `staff_entry` | varchar(50) |  |  |
| `iddsi_food_level` | int(11) |  |  |
| `iddsi_drink_level` | int(11) |  |  |
| `tube_route` | varchar(10) |  |  |
| `feed_volume_ml` | double(8,2) |  |  |
| `feed_rate_ml_h` | double(8,2) |  |  |
| `feed_flush_ml` | double(8,2) |  |  |
| `ipd_doctor_order_detail_id` | int(11) | MUL |  |

---

### oapp

* แถว ~546,610 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Dashboard/OappController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/PhysicController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Mra/MraHosxpService.php` และอีก 1 ไฟล์
* Index: (clinic) · (doctor) · (doctor_schedule_id) · (hn) · (hos_guid) · (nextdate) · (oapp_id_guid) · (oapp_ref_id) · (opd_qs_slot_id) · (spclty) · (vstdate, hn) · (hn, vstdate) · (visit_vn) · (visit_vn, visit_no) · (visit_no, visit_vn) · (vn) · (vn, ext_ref_id) · (ext_ref_id, vn) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `oapp_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `vstdate` | date | MUL |  |
| `nextdate` | date | MUL |  |
| `nexttime` | time |  |  |
| `clinic` | char(3) | MUL |  |
| `depcode` | char(3) |  |  |
| `doctor` | varchar(15) | MUL |  |
| `note` | varchar(200) |  |  |
| `spclty` | char(2) | MUL |  |
| `app_user` | varchar(150) |  |  |
| `app_cause` | varchar(250) |  |  |
| `contact_point` | varchar(250) |  |  |
| `note1` | text |  |  |
| `note2` | text |  |  |
| `app_no` | tinyint(4) |  |  |
| `print_sticker` | char(1) |  |  |
| `enddate` | date |  |  |
| `endtime` | time |  |  |
| `label_color` | int(11) |  |  |
| `doctor_schedule_id` | int(11) | MUL |  |
| `ward` | varchar(4) |  |  |
| `patient_visit` | char(1) |  |  |
| `nexttime_end` | time |  |  |
| `next_pttype` | char(2) |  |  |
| `visit_vn` | varchar(13) | MUL |  |
| `oapp_id_guid` | varchar(38) | MUL |  |
| `person_vaccine_id` | int(11) |  |  |
| `provis_aptype_code` | varchar(5) |  |  |
| `date_count` | int(11) |  |  |
| `an` | char(9) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `entry_date` | date |  |  |
| `entry_time` | time |  |  |
| `operation_appointment` | char(1) |  |  |
| `operation_patient_type` | char(3) |  |  |
| `operation_note` | varchar(200) |  |  |
| `operation_doctor_code` | varchar(25) |  |  |
| `operation_anes_type` | varchar(15) |  |  |
| `update_datetime` | datetime |  |  |
| `oapp_status_id` | int(11) |  |  |
| `perform_text` | text |  |  |
| `lab_list_text` | text |  |  |
| `xray_list_text` | text |  |  |
| `clinic_visit_type_id` | int(11) |  |  |
| `visit_no` | int(11) | MUL |  |
| `opd_queue_slot_id` | int(11) |  |  |
| `opd_queue_schedule_id` | int(11) |  |  |
| `opd_qs_slot_id` | int(11) | MUL |  |
| `oapp_ref_id` | int(11) | MUL |  |
| `referin_vn` | varchar(12) |  |  |
| `oapp_week_range_limit_id` | int(11) |  |  |
| `ext_ref_id` | int(11) | MUL |  |
| `moph_ic_ref_id` | int(11) |  |  |
| `is_refill` | char(1) |  |  |
| `oapp_confirm_method` | varchar(15) |  |  |
| `oapp_confirm_note` | varchar(150) |  |  |
| `oapp_confirm_datetime` | datetime |  |  |
| `oapp_confirm_type_id` | int(11) |  |  |
| `oapp_telemed` | char(1) |  |  |
| `oapp_telemed_consent` | char(1) |  |  |
| `oapp_drug_delivery` | char(1) |  |  |

---

### occupation

* แถว ~126 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (hos_guid_ext) · UNIQUE (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `name` | varchar(50) | UNI |  |
| `occupation` | varchar(4) NOT NULL | PRI |  |
| `nhso_code` | char(4) |  |  |
| `code506` | varchar(10) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `surveillance_occupation_id` | varchar(2) |  |  |
| `zip09_code` | varchar(10) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `nhso_eclaim_occupation_code` | char(3) |  |  |

---

### opd_allergy

* แถว ~1,658 · ข้อมูลล่าสุด (report_date) 22 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (agent) · (hn) · (hos_guid) · (hos_guid_ext) · (opd_allergy_id) · (patient_cid) · (report_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hn` | varchar(9) NOT NULL | PRI |  |
| `report_date` | date | MUL |  |
| `agent` | varchar(250) NOT NULL | PRI |  |
| `symptom` | varchar(250) |  |  |
| `reporter` | varchar(250) |  |  |
| `relation_level` | varchar(50) |  |  |
| `note` | text |  |  |
| `allergy_type` | char(1) |  |  |
| `display_order` | int(11) |  |  |
| `begin_date` | date |  |  |
| `allergy_group_id` | int(11) |  |  |
| `seriousness_id` | int(11) |  |  |
| `allergy_result_id` | int(11) |  |  |
| `allergy_relation_id` | int(11) |  |  |
| `ward` | varchar(4) |  |  |
| `department` | char(3) |  |  |
| `spclty` | char(2) |  |  |
| `entry_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `depcode` | char(3) |  |  |
| `no_alert` | char(1) |  |  |
| `naranjo_result_id` | int(11) |  |  |
| `force_no_order` | char(1) |  |  |
| `opd_allergy_alert_type_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `adr_preventable_score` | int(11) |  |  |
| `preventable` | char(1) |  |  |
| 🔒 `patient_cid` | varchar(13) | MUL |  |
| `adr_consult_dialog_id` | int(11) |  |  |
| `opd_allergy_report_type_id` | int(11) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `agent_code24` | varchar(24) |  |  |
| `officer_confirm` | char(1) |  |  |
| `icode` | char(7) |  |  |
| `opd_allergy_symtom_type_id` | int(11) |  |  |
| `opd_allergy_id` | int(11) | MUL |  |
| `cross_group_check` | char(1) |  |  |
| `opd_allergy_source_id` | int(11) |  |  |
| `opd_allergy_type_id` | int(11) |  |  |
| `doctor_code` | varchar(15) |  |  |
| `dosage_text` | text |  |  |
| `usage_text` | text |  |  |
| `lab_text` | text |  |  |
| `sct_disorder_id` | varchar(18) |  |  |
| `sct_substance_id` | varchar(18) |  |  |
| `allergy_cancel_status` | char(1) |  |  |
| `allergy_cancel_reason` | varchar(250) |  |  |
| `allergy_cancel_staff` | varchar(50) |  |  |
| `allergy_cancel_datetime` | datetime |  |  |

---

### opd_dep_queue

* แถว ~2,176,426 · ข้อมูลล่าสุด (queue_datetime) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OverviewController.php`
* Index: (depcode, queue_datetime) · (depcode, queue_datetime) · (depcode, tx_status) · (tx_status, depcode) · (depcode, tx_status, vn) · (queue_datetime) · (vn) · (vn, depcode) · UNIQUE (depcode, vn) · UNIQUE (depcode, vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opd_dep_queue_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) | MUL |  |
| `depcode` | char(3) | MUL |  |
| `queue_datetime` | datetime | MUL |  |
| `accept_datetime` | datetime |  |  |
| `finish_datetime` | datetime |  |  |
| `tx_status` | char(1) | MUL |  |
| `from_depcode` | char(3) |  |  |
| `check_in` | char(1) |  |  |
| `day_queue_no` | int(11) |  |  |
| `item_no` | int(11) |  |  |
| `wait_second` | int(11) |  |  |
| `service_second` | int(11) |  |  |

---

### opd_ill_history

* แถว ~61,087 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ReferController.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hn` | varchar(9) NOT NULL | PRI |  |
| `cc_negative_operation` | char(1) |  |  |
| `cc_persist_disease` | varchar(250) |  |  |
| `cc_operation_name` | varchar(250) |  |  |
| `cc_operation_year` | int(11) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `has_persist_disease` | char(1) |  |  |
| `has_operation` | char(1) |  |  |
| `cc_negative_disease` | char(1) |  |  |
| `cc_negative_convulsion` | char(1) |  |  |
| `cc_negative_head_injure` | char(1) |  |  |

---

### opd_observe

* แถว ~2,224 · ข้อมูลล่าสุด (send_date_time) 26 ก.ค. 2563
* Index: (hos_guid) · (send_date) · (observe_status) · (send_date_time) · (send_doctor) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `observe_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `send_doctor` | varchar(7) | MUL |  |
| `send_date_time` | datetime | MUL |  |
| `symptom` | text |  |  |
| `leave_date_time` | datetime |  |  |
| `note` | text |  |  |
| `observe_status` | int(11) | MUL |  |
| `nurse_activity` | text |  |  |
| `bedno` | varchar(6) |  |  |
| `roomno` | varchar(6) |  |  |
| `ward` | varchar(4) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `send_date` | date | MUL |  |
| `send_time` | time |  |  |
| `leave_date` | date |  |  |
| `leave_time` | time |  |  |
| `observe_depcode` | char(3) |  |  |

---

### opd_qs_room_sub_queue

* แถว ~639,968 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/QueueController.php`
* Index: (vn) · (opd_qs_room_sub_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opd_qs_room_s_queue_id` | int(11) NOT NULL | PRI |  |
| `queue_slot_number` | varchar(50) |  |  |
| `opd_qs_room_s_queue_start_date` | date |  |  |
| `opd_qs_room_s_queue_start_time` | time |  |  |
| `opd_qs_room_s_queue_status` | char(1) |  |  |
| `hn` | varchar(9) |  |  |
| `vn` | varchar(13) | MUL |  |
| `cur_dep` | varchar(3) |  |  |
| `opd_qs_call_status` | char(1) |  |  |
| `opd_qs_doctor_call_status` | char(1) |  |  |
| `opd_qs_doctor_call_time` | time |  |  |
| `opd_qs_dispensary_call_status` | char(1) |  |  |
| `opd_qs_kind_call` | char(1) |  |  |
| `opd_qs_room_sub_id` | int(11) | MUL |  |
| `opd_qs_slot_id` | int(11) |  |  |
| `ovst_doctor_sign_id` | int(11) |  |  |
| `opd_qs_dispensary_channel` | int(11) |  |  |
| `opd_qs_financial_status` | char(1) |  |  |
| `opd_qs_location_id_consult` | int(11) |  |  |
| `opd_qs_doctor_sub_room` | varchar(150) |  |  |
| `opd_qs_service_point_status` | char(1) |  |  |
| `opd_qs_room_service_id` | int(11) |  |  |

---

### opd_qs_slot

* แถว ~664,484 · ข้อมูลล่าสุด (schedule_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/QueueController.php`
* Index: (opd_qs_room_id, vn, schedule_date) · (opd_qs_room_id, schedule_date, vn) · (ref_key) · (schedule_date, doctor_code, call_status) · (call_status, doctor_code, schedule_date) · (schedule_date, doctor_code) · (doctor_code, schedule_date) · (doctor_code, opd_queue_slot_type_id, schedule_date) · (schedule_date, doctor_code, opd_queue_slot_type_id) · (doctor_code, opd_qs_schedule_tmpl_type_id, schedule_date) · (schedule_date, doctor_code, opd_qs_schedule_tmpl_type_id) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opd_qs_slot_id` | int(11) NOT NULL | PRI |  |
| `schedule_date` | date | MUL |  |
| `opd_queue_schedule_id` | int(11) |  |  |
| `doctor_code` | varchar(20) | MUL |  |
| `queue_slot_number` | varchar(50) |  |  |
| `start_time` | time |  |  |
| `finish_time` | time |  |  |
| `opd_queue_register_id` | int(11) |  |  |
| `time_second` | int(11) |  |  |
| `slot_key` | varchar(200) |  |  |
| `slot_busy` | char(1) |  |  |
| `opd_queue_slot_type_id` | int(11) |  |  |
| `ref_key` | varchar(25) | MUL |  |
| `slot_register` | char(1) |  |  |
| `vn` | varchar(12) | MUL |  |
| `call_status` | char(1) | MUL |  |
| `call_datetime` | datetime |  |  |
| `call_ok` | char(1) |  |  |
| `queue_slot_number_int` | int(11) |  |  |
| `service_time_second` | int(11) |  |  |
| `opd_qs_room_id` | int(11) | MUL |  |
| `register_staff` | varchar(50) |  |  |
| `update_datetime` | datetime |  |  |
| `call_opd_qs_room_id` | int(11) |  |  |
| `queue_datetime` | datetime |  |  |
| `opd_qs_schedule_tmpl_type_id` | int(11) |  |  |

---

### opdconfig

* แถว ~1
* ใช้ใน: `Http/Controllers/Hosxp/OverviewController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `anstartnumber` | varchar(5) |  |  |
| 🔒 `bankacc1` | varchar(50) |  |  |
| `dtdepname` | varchar(150) |  |  |
| `erdepcode` | char(3) |  |  |
| `fbscode` | varchar(7) |  |  |
| `hnstartnumber` | varchar(9) |  |  |
| `hospitalname` | varchar(50) |  |  |
| `hospitalcode` | varchar(9) NOT NULL | PRI |  |
| `opddepcode` | char(3) |  |  |
| `pcudepcode` | char(3) |  |  |
| `ssdepname` | varchar(150) |  |  |
| `screendepcode` | char(3) |  |  |
| `searchopdcard` | varchar(250) |  |  |
| `xraydepcode` | char(3) |  |  |
| `lastreplicate` | int(11) |  |  |
| `vn_stat` | varchar(13) |  |  |
| `an_stat` | varchar(9) |  |  |
| `rxdepname` | varchar(150) |  |  |
| `rxdepcode` | char(3) |  |  |
| `statroot` | varchar(50) |  |  |
| `statsave` | char(1) |  |  |
| `hn_style` | tinyint(4) |  |  |
| `sync_date` | date |  |  |
| `blob_server` | varchar(20) |  |  |
| `ijs_hospcode` | varchar(12) |  |  |
| `doctor_fee_icode` | varchar(7) |  |  |
| `full_finance` | char(1) |  |  |
| `vn_suffix` | char(1) |  |  |
| `income_drug` | varchar(20) |  |  |
| `income_nondrug` | varchar(20) |  |  |
| `newdrugprofile` | char(1) |  |  |
| `finance_depcode` | char(3) |  |  |
| `announce` | longtext |  |  |
| `system_offline` | char(1) |  |  |
| `offline_announce` | longtext |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `emergency_mode` | char(1) |  |  |
| `last_upgrade_structure` | datetime |  |  |
| `no_bw_test` | char(1) |  |  |
| `app_icon_80x80_png` | longblob |  |  |
| `announce_html` | longtext |  |  |
| `mainform_glyph_48x48_png` | longblob |  |  |

---

### opdscan

* แถว ~120,839 · ข้อมูลล่าสุด (scan_date_time) 28 ธ.ค. 2569
* Index: (hn) · (vn) · (scan_date_time)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `scan_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `scan_date_time` | datetime | MUL |  |
| `pageno` | int(11) |  |  |
| `scan_image` | longblob |  |  |
| `image_type` | char(3) |  |  |
| `vn` | varchar(13) | MUL |  |
| `scan_type_id` | int(11) |  |  |
| `officer_id` | int(11) |  |  |
| `check_right` | char(1) |  |  |
| `send_datetime` | datetime |  |  |

---

### opdscreen

* แถว ~2,050,577 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (hn) · (hn, height) · (height, hn) · UNIQUE (vn) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hos_guid` | varchar(38) NOT NULL | PRI |  |
| `vn` | varchar(13) | UNI |  |
| `hn` | varchar(9) | MUL |  |
| `vstdate` | date | MUL |  |
| `vsttime` | time |  |  |
| `begintime` | time |  |  |
| `outtime` | time |  |  |
| `endtime` | time |  |  |
| `bpd` | double(15,3) |  |  |
| `bps` | double(15,3) |  |  |
| `bw` | double(15,3) |  |  |
| `cc` | text |  |  |
| `hr` | double(15,3) |  |  |
| `pe` | text |  |  |
| `pulse` | double(15,3) |  |  |
| `temperature` | double(15,3) |  |  |
| `note` | text |  |  |
| `rr` | double(15,3) |  |  |
| `cc_begin_date` | date |  |  |
| `cc_cause_of_visit` | varchar(250) |  |  |
| `cc_sign` | varchar(250) |  |  |
| `cc_duration` | varchar(150) |  |  |
| `cc_position` | varchar(250) |  |  |
| `cc_note` | text |  |  |
| `his_begin_date` | date |  |  |
| `his_frequency` | varchar(250) |  |  |
| `his_severity` | varchar(250) |  |  |
| `his_cause` | varchar(250) |  |  |
| `his_expand` | varchar(250) |  |  |
| `his_cause_increase` | varchar(250) |  |  |
| `his_cause_decrease` | varchar(250) |  |  |
| `his_related_sign` | varchar(250) |  |  |
| `height` | double(15,3) | MUL |  |
| `screen_dep` | char(3) |  |  |
| `waiting` | char(1) |  |  |
| `fbs` | double(15,3) |  |  |
| `help1` | char(1) |  |  |
| `help2` | char(1) |  |  |
| `help3` | char(1) |  |  |
| `help4` | char(1) |  |  |
| `help1_time` | time |  |  |
| `help1_bps` | int(11) |  |  |
| `help1_bpd` | int(11) |  |  |
| `help2_time` | time |  |  |
| `help2_temp` | double(15,3) |  |  |
| `help3_icode` | varchar(100) |  |  |
| `help3_time` | time |  |  |
| `help3_qty` | tinyint(4) |  |  |
| `help4_note` | text |  |  |
| `advice1` | char(1) |  |  |
| `advice2` | char(1) |  |  |
| `advice3` | char(1) |  |  |
| `advice4` | char(1) |  |  |
| `advice5` | char(1) |  |  |
| `advice6` | char(1) |  |  |
| `advice7` | char(1) |  |  |
| `cradle` | char(1) |  |  |
| `pe_ga` | char(1) |  |  |
| `pe_heent` | char(1) |  |  |
| `pe_heart` | char(1) |  |  |
| `pe_lung` | char(1) |  |  |
| `pe_ab` | char(1) |  |  |
| `pe_ext` | char(1) |  |  |
| `pe_neuro` | char(1) |  |  |
| `pe_ga_text` | varchar(250) |  |  |
| `pe_heent_text` | varchar(250) |  |  |
| `pe_heart_text` | varchar(250) |  |  |
| `pe_lung_text` | varchar(250) |  |  |
| `pe_ab_text` | varchar(250) |  |  |
| `pe_neuro_text` | varchar(250) |  |  |
| `pe_ext_text` | varchar(250) |  |  |
| `bmi` | double(15,3) |  |  |
| `tg` | double(15,3) |  |  |
| `hdl` | double(15,3) |  |  |
| `glucurine` | char(1) |  |  |
| `blank1` | char(1) |  |  |
| `bun` | double(15,3) |  |  |
| `creatinine` | double(15,3) |  |  |
| `ua` | double(15,3) |  |  |
| `hba1c` | double(15,3) |  |  |
| `riskdm` | char(1) |  |  |
| `skin_color` | varchar(20) |  |  |
| `found_amphetamine` | char(1) |  |  |
| `pregnancy` | char(1) |  |  |
| `advice7_note` | varchar(250) |  |  |
| `checkup` | char(1) |  |  |
| `er_note` | text |  |  |
| `found_allergy` | char(1) |  |  |
| `hpi` | text |  |  |
| `pmh` | text |  |  |
| `fh` | text |  |  |
| `sh` | text |  |  |
| `ros` | text |  |  |
| `tc` | double(15,3) |  |  |
| `ldl` | double(15,3) |  |  |
| `ast` | double(15,3) |  |  |
| `alt` | double(15,3) |  |  |
| `symptom` | varchar(200) |  |  |
| `walk_id` | int(11) |  |  |
| `peak_flow` | int(11) |  |  |
| `cholesterol` | double(15,3) |  |  |
| `waist` | double(15,3) |  |  |
| `advice8` | char(1) |  |  |
| `breast_feeding` | char(1) |  |  |
| `cradle_lie` | char(1) |  |  |
| `pain_score` | int(11) |  |  |
| `pefr` | int(11) |  |  |
| `opdscreen_patient_type_id` | int(11) |  |  |
| `creatinine_kidney_percent` | double(15,3) |  |  |
| `sodium` | double(15,3) |  |  |
| `chloride` | double(15,3) |  |  |
| `potassium` | double(15,3) |  |  |
| `tco2` | double(15,3) |  |  |
| `smoking_type_id` | int(11) |  |  |
| `drinking_type_id` | int(11) |  |  |
| `pulse_regulation_type_id` | int(11) |  |  |
| `spo2` | double(15,3) |  |  |
| `nan` | varchar(10) |  |  |
| `urine_albumin` | double(15,3) |  |  |
| `urine_creatinine` | double(15,3) |  |  |
| `pefr_percent` | double(15,3) |  |  |
| `macro_albumin` | int(11) |  |  |
| `micro_albumin` | int(11) |  |  |
| `egfr` | double(15,3) |  |  |
| `hb` | double(15,3) |  |  |
| `upcr` | double(15,3) |  |  |
| `bicarb` | double(15,3) |  |  |
| `phosphate` | double(15,3) |  |  |
| `pth` | double(15,3) |  |  |
| `pe_gy` | char(1) |  |  |
| `pe_gy_text` | varchar(250) |  |  |
| `pe_gu` | char(1) |  |  |
| `pe_gu_text` | varchar(250) |  |  |
| `pe_gi` | char(1) |  |  |
| `pe_gi_text` | varchar(250) |  |  |
| `bsa` | double(15,3) |  |  |
| `pe_head` | char(1) |  |  |
| `pe_head_text` | varchar(250) |  |  |
| `pe_skin` | char(1) |  |  |
| `pe_skin_text` | varchar(250) |  |  |
| `g6pd` | char(1) |  |  |
| `pe_rtf` | longtext |  |  |
| `o2sat` | int(11) |  |  |
| `pe_pv` | char(1) |  |  |
| `pe_pv_text` | varchar(250) |  |  |
| `pe_pr` | char(1) |  |  |
| `pe_pr_text` | varchar(250) |  |  |
| `pe_gen` | char(1) |  |  |
| `pe_gen_text` | varchar(250) |  |  |
| `pre_pain_score` | int(11) |  |  |
| `post_pain_score` | int(11) |  |  |
| `head_cricumference` | double(15,2) |  |  |
| `fev1_percent` | double(15,3) |  |  |
| `pe_rtf_blob` | longblob |  |  |
| `bp_stable` | char(1) |  |  |
| `pe_chest` | char(1) |  |  |
| `pe_chest_text` | varchar(150) |  |  |
| `lmp_date` | date |  |  |
| `opdscreen_bp_loc_type_id` | int(11) |  |  |
| `menstrual_cycle_type_id` | int(11) |  |  |
| `adherence_percent` | double(15,3) |  |  |
| `fev1_fevc` | double(15,3) |  |  |
| `vaccine_screen_type_id` | int(11) |  |  |
| `development_screen_type_id` | int(11) |  |  |
| `ambu` | char(1) |  |  |
| `update_datetime` | datetime |  |  |
| `inr` | double(15,3) |  |  |
| `rosendaal_ttr` | double(15,3) |  |  |
| `inr_has_bled` | int(11) |  |  |
| `has_oxygen_ventilator` | char(1) |  |  |
| `has_hypercapnic_rf` | char(1) |  |  |
| `consciousness_level_type_id` | int(11) |  |  |
| `news2_score` | int(11) |  |  |
| `give_stimulants` | char(1) |  |  |
| `menstruation_abnormal_note` | varchar(250) |  |  |
| `sos_score` | int(11) |  |  |

---

### opdscreen_advice

* แถว ~2,848,526 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opdscreen_advice_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) |  |  |
| `opdscreen_advice_item_id` | int(11) |  |  |
| `staff` | varchar(50) |  |  |
| `doctor_code` | varchar(10) |  |  |
| `advice_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| `advice_note` | text |  |  |

---

### opdscreen_advice_item

* แถว ~191 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (clinic) · UNIQUE (opdscreen_advice_item_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opdscreen_advice_item_id` | int(11) NOT NULL | PRI |  |
| `opdscreen_advice_item_name` | varchar(200) | UNI |  |
| `clinic` | char(3) | MUL |  |

---

### opdscreen_audit

* แถว ~24,089 · 🫏 mra
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: UNIQUE (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opdscreen_audit_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) NOT NULL | UNI |  |
| `doctor_code` | varchar(15) |  |  |

---

### opdscreen_bp

* แถว ~914,217 · ข้อมูลล่าสุด (screen_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/MophNotify/ServiceController.php`
* Index: (screen_date) · (hos_guid) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opdscreen_bp_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `screen_date` | date | MUL |  |
| `screen_time` | time |  |  |
| `staff` | varchar(25) |  |  |
| `bps` | double(15,3) |  |  |
| `bpd` | double(15,3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `depcode` | char(3) |  |  |
| `rr` | int(11) |  |  |
| `pulse` | int(11) |  |  |
| `o2sat` | int(11) |  |  |
| `temperature` | double(15,3) |  |  |
| `bfr` | int(11) |  |  |
| `vp` | int(11) |  |  |
| `dp` | int(11) |  |  |
| `ufr` | int(11) |  |  |
| `vol_remove` | int(11) |  |  |
| `nursing_care_text` | text |  |  |
| `opdscreen_bp_loc_type_id` | int(11) |  |  |
| `opdscreen_bp_ret_type_id` | int(11) |  |  |
| `etco2` | double(15,3) |  |  |
| `news2_score` | int(11) |  |  |
| `consciousness_level_type_id` | int(11) |  |  |

---

### opdscreen_doctor_pe

* แถว ~1,069,982 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opdscreen_doctor_pe_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) | MUL |  |
| `pe_ga` | char(1) |  |  |
| `pe_heent` | char(1) |  |  |
| `pe_heart` | char(1) |  |  |
| `pe_chest` | char(1) |  |  |
| `pe_ab` | char(1) |  |  |
| `pe_pv` | char(1) |  |  |
| `pe_pr` | char(1) |  |  |
| `pe_gen` | char(1) |  |  |
| `pe_neuro` | char(1) |  |  |
| `pe_ext` | char(1) |  |  |
| `pe_ga_text` | varchar(250) |  |  |
| `pe_heent_text` | varchar(250) |  |  |
| `pe_heart_text` | varchar(250) |  |  |
| `pe_chest_text` | varchar(250) |  |  |
| `pe_ab_text` | varchar(250) |  |  |
| `pe_pv_text` | varchar(250) |  |  |
| `pe_pr_text` | varchar(250) |  |  |
| `pe_gen_text` | varchar(250) |  |  |
| `pe_neuro_text` | varchar(250) |  |  |
| `pe_ext_text` | varchar(250) |  |  |
| `doctor_code` | varchar(15) |  |  |
| `pe_rtf` | longtext |  |  |
| `pe` | text |  |  |
| `update_datetime` | datetime |  |  |
| `pe_html` | text |  |  |

---

### opduser

* แถว ~231 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Admin/BmsSessionController.php`, `Http/Controllers/Hosxp/PharController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (department) · (groupname) · (cid) · (doctorcode) · (hos_guid) · (hos_guid_ext) · (name) · (password)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `loginname` | varchar(250) NOT NULL | PRI |  |
| `name` | varchar(250) | MUL |  |
| 🔒 `password` | varchar(250) | MUL |  |
| `passweb` | varchar(250) |  |  |
| `accessright` | text |  |  |
| `department` | varchar(250) | MUL |  |
| `departmentposition` | varchar(250) |  |  |
| `entryposition` | varchar(250) |  |  |
| `picture` | longblob |  |  |
| `startfullscreen` | char(1) |  |  |
| `doctorcode` | varchar(15) | MUL |  |
| `drug_access_level` | tinyint(4) |  |  |
| `groupname` | varchar(250) | MUL |  |
| `visible_menu` | text |  |  |
| `viewallmenu` | char(1) |  |  |
| `lab_staff` | char(1) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `nhso_user` | varchar(250) |  |  |
| 🔒 `nhso_password` | varchar(250) |  |  |
| `max_station` | int(11) |  |  |
| `show_tip` | char(1) |  |  |
| 🔒 `password_expire_date` | date |  |  |
| 🔒 `password_recheck_date` | int(11) |  |  |
| 🔒 `new_password_date` | date |  |  |
| 🔒 `check_lab_password` | char(1) |  |  |
| `pcu_user` | char(1) |  |  |
| `account_disable` | char(1) |  |  |
| `restrict_ward_access` | char(1) |  |  |
| `real_staff` | char(1) |  |  |
| `restrict_clinic_access` | char(1) |  |  |
| `no_lab_result_display` | char(1) |  |  |
| `no_doctor_consult_display` | char(1) |  |  |
| `no_announce_display` | char(1) |  |  |
| `announce_read_count` | int(11) |  |  |
| `xray_staff` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| 🔒 `lab_check_password` | char(1) |  |  |
| 🔒 `cid` | varchar(13) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `auto_logout_minute` | int(11) |  |  |
| `iclaim_jwt` | text |  |  |
| `moph_acc_user` | varchar(50) |  |  |
| 🔒 `moph_acc_password` | varchar(250) |  |  |
| `send_moph_otp` | char(1) |  |  |

---

### operation_anes

* แถว ~459 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (doctor) · (hos_guid) · (operation_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `anes_id` | int(11) NOT NULL | PRI |  |
| `operation_id` | int(11) | MUL |  |
| `doctor` | varchar(9) | MUL |  |
| `control_doctor` | varchar(10) |  |  |
| `begin_date_time` | datetime |  |  |
| `end_date_time` | datetime |  |  |
| `complication_icd1` | varchar(7) |  |  |
| `complication_icd2` | varchar(7) |  |  |
| `price` | double(15,3) |  |  |
| `anes_type_id` | int(11) |  |  |
| `anes_note` | varchar(250) |  |  |
| `wait_save` | char(1) |  |  |
| `df_icode` | varchar(7) |  |  |
| `df_price` | double(15,3) |  |  |
| `df_opitemrece_guid` | varchar(38) |  |  |
| `doctor2` | varchar(9) |  |  |
| `doctor3` | varchar(9) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `doctor4` | varchar(9) |  |  |
| `doctor5` | varchar(9) |  |  |
| `total_price` | double(15,3) |  |  |
| `begin_date` | date |  |  |
| `begin_time` | time |  |  |
| `end_date` | date |  |  |
| `end_time` | time |  |  |
| `technique_id` | int(11) |  |  |
| `straight_qty` | int(11) |  |  |
| `anes_curved_text` | varchar(200) |  |  |
| `anes_adjunct_type_id` | int(11) |  |  |
| `anes_attempt_type_id` | int(11) |  |  |
| `anes_intubation_time` | time |  |  |
| `anes_difficulty_type_id` | int(11) |  |  |
| `anes_tube_type_id` | int(11) |  |  |
| `anes_tube_size` | double(15,3) |  |  |
| `anes_tube_a_type_id` | int(11) |  |  |
| `anes_attempt_text` | varchar(200) |  |  |
| `anes_curved` | int(11) |  |  |
| `anes_note_text` | text |  |  |
| `anes_depth` | double(15,3) |  |  |
| `anes_status_type_id` | int(11) |  |  |
| `anes_hour` | int(11) |  |  |
| `anes_minute` | int(11) |  |  |
| `operation_time_type_id` | int(11) |  |  |
| `anes_complex` | char(1) |  |  |
| `operation_anes_charge_id` | int(11) |  |  |

---

### operation_anes_oper

* แถว ~18 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · UNIQUE (operation_anes_oper_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_anes_oper_id` | int(11) NOT NULL | PRI |  |
| `operation_anes_oper_name` | varchar(150) | UNI |  |
| `icode` | varchar(7) |  |  |
| `price` | double(15,3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `icd9` | varchar(9) |  |  |

---

### operation_anes_oper_list

* แถว ~277 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · (operation_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_anes_oper_list_id` | int(11) NOT NULL | PRI |  |
| `operation_id` | int(11) | MUL |  |
| `operation_anes_oper_id` | int(11) |  |  |
| `doctor` | varchar(9) |  |  |
| `operation_anes_oper_begin_datetime` | datetime |  |  |
| `operation_anes_oper_end_datetime` | datetime |  |  |
| `price` | double(15,3) |  |  |
| `opi_guid` | varchar(38) |  |  |
| `qty` | int(11) |  |  |
| `icode` | varchar(7) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `begin_datetime` | datetime |  |  |
| `end_datetime` | datetime |  |  |
| `total_price` | double(15,3) |  |  |
| `ref_key` | varchar(50) |  |  |
| `ref_type` | varchar(10) |  |  |

---

### operation_anes_physical_status

* แถว ~10 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · UNIQUE (operation_anes_physical_status_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_anes_physical_status_id` | int(11) NOT NULL | PRI |  |
| `operation_anes_physical_status_name` | varchar(250) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### operation_anes_technique

* แถว ~5 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `technique_id` | int(11) NOT NULL | PRI |  |
| `name` | varchar(100) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### operation_anes_type

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (anes_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `anes_type_id` | int(11) NOT NULL | PRI |  |
| `anes_name` | varchar(150) | MUL |  |
| `price` | double(15,3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### operation_cancel

* แถว ~14 · ข้อมูลล่าสุด (request_date) 29 ต.ค. 2569
* Index: (hos_guid) · (request_date) · (request_operation_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_id` | int(11) NOT NULL | PRI |  |
| `operation_cancel_type_id` | int(11) |  |  |
| `operation_cancel_note` | text |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `request_date` | date | MUL |  |
| `request_time` | time |  |  |
| `request_doctor` | varchar(6) |  |  |
| `operation_date` | date |  |  |
| `operation_time` | time |  |  |
| `note` | text |  |  |
| `finish` | char(1) |  |  |
| `department_id` | int(11) |  |  |
| `room_id` | varchar(5) |  |  |
| `hn` | varchar(9) |  |  |
| `vn` | varchar(13) |  |  |
| `an` | varchar(9) |  |  |
| `patient_department` | char(3) |  |  |
| `provision_diagnosis` | varchar(9) |  |  |
| `provision_diagnosis_text` | varchar(200) |  |  |
| `operation_name` | varchar(250) |  |  |
| `operation_position` | varchar(250) |  |  |
| `operation_side` | varchar(250) |  |  |
| `require_anes` | char(1) |  |  |
| `require_icu` | char(1) |  |  |
| `status_id` | int(11) |  |  |
| `emergency_id` | int(11) |  |  |
| `staff` | varchar(25) |  |  |
| `enter_date` | date |  |  |
| `enter_time` | time |  |  |
| `leave_date` | date |  |  |
| `leave_time` | time |  |  |
| `spclty` | char(2) |  |  |
| `age_text` | varchar(50) |  |  |
| `disease_text` | varchar(100) |  |  |
| `npo_date_time` | datetime |  |  |
| `send_spclty` | char(2) |  |  |
| `operation_type_id` | int(11) |  |  |
| `operation_time_type_id` | int(11) |  |  |
| `request_operation_date` | date | MUL |  |
| `request_operation_time` | time |  |  |
| `confirm_receive` | char(1) |  |  |
| `confirm_complete` | char(1) |  |  |
| `anes_complete` | char(1) |  |  |
| `send_depcode` | char(3) |  |  |
| `chronic_disease` | varchar(250) |  |  |
| `operation_note` | text |  |  |
| `operation_anes_physical_status_id` | int(11) |  |  |
| `operation_consciousness_id` | int(11) |  |  |
| `operation_respiration_id` | int(11) |  |  |
| `coma_score_e` | int(11) |  |  |
| `coma_score_m` | int(11) |  |  |
| `coma_score_v` | int(11) |  |  |
| `operation_sum_price` | double(15,3) |  |  |
| `operation_list_anes_type_id` | int(11) |  |  |
| `patient_type` | char(3) |  |  |
| `on_call` | char(1) |  |  |
| `post_diagnosis` | varchar(7) |  |  |
| `cancel_staff` | varchar(50) |  |  |
| `cancel_datetime` | datetime |  |  |
| `cancel_stage` | char(1) |  |  |

---

### operation_detail

* แถว ~2,010 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (doctor) · (hos_guid) · (opitemrece_guid) · (operation_id) · (operation_item_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_detail_id` | int(11) NOT NULL | PRI |  |
| `operation_id` | int(11) | MUL |  |
| `operation_item_id` | int(11) | MUL |  |
| `doctor` | varchar(9) | MUL |  |
| `begin_datetime` | datetime |  |  |
| `end_datetime` | datetime |  |  |
| `price` | double(15,3) |  |  |
| `icdcode` | varchar(9) |  |  |
| `wait_save` | char(1) |  |  |
| `opitemrece_guid` | varchar(38) | MUL |  |
| `operation_wound_id` | int(11) |  |  |
| `operation_order_number` | int(11) |  |  |
| `operation_position` | int(11) |  |  |
| `wound_price` | double(15,3) |  |  |
| `wound_qty` | int(11) |  |  |
| `wound_type` | varchar(100) |  |  |
| `patient_position` | varchar(50) |  |  |
| `icode` | varchar(7) |  |  |
| `operation_side` | varchar(50) |  |  |
| `extenstion_code` | varchar(10) |  |  |
| `electric_touch` | char(1) |  |  |
| `extension_code` | varchar(15) |  |  |
| `diagnosis_text` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `oper_type` | int(11) |  |  |
| `ovst_oper_type` | int(11) |  |  |
| `biopsy` | char(1) |  |  |
| `operation_type_id` | int(11) |  |  |
| `operation_time_hour` | int(11) |  |  |
| `operation_time_minute` | int(11) |  |  |
| `cancel_operation_reason` | varchar(200) |  |  |
| `spclty` | varchar(2) |  |  |
| `room_id` | int(11) |  |  |
| `operation_detail_note` | text |  |  |
| `time_out_datetime` | datetime |  |  |
| `incision_datetime` | datetime |  |  |
| `closure_datetime` | datetime |  |  |
| `doctor_fee_type_id` | int(11) |  |  |
| `diag_ext_type_id` | int(11) |  |  |
| `link_diag_id` | int(11) |  |  |
| `is_trauma` | char(1) |  |  |
| `discount_25_percent` | char(1) |  |  |
| `include_df_price` | char(1) |  |  |
| `df_price` | double(15,3) |  |  |
| `total_price` | double(15,3) |  |  |
| `operation_trauma_type_id` | int(11) |  |  |
| `operation_result_type_id` | int(11) |  |  |
| `charge_price` | double(15,3) |  |  |
| `clinical_term` | varchar(200) |  |  |
| `side_code` | char(1) |  |  |
| `continuous_no_charge` | char(1) |  |  |
| `continuous_no_charge_reason` | varchar(250) |  |  |

---

### operation_emergency

* แถว ~2 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (emergency_name) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `emergency_id` | int(11) NOT NULL | PRI |  |
| `emergency_name` | varchar(150) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| 🔒 `notify_line_token` | varchar(200) |  |  |

---

### operation_item

* แถว ~1,114 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (icode) · (hos_guid) · (keyword) · (name, active_status) · (active_status, name) · (name, keyword) · (keyword, name) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_item_id` | int(11) NOT NULL | PRI |  |
| `name` | varchar(100) | MUL |  |
| `icode` | varchar(7) | MUL |  |
| `price` | double(15,3) |  |  |
| `price2` | double(15,3) |  |  |
| `price3` | double(15,3) |  |  |
| `price_ipd` | double(15,3) |  |  |
| `price_ipd2` | double(15,3) |  |  |
| `price_ipd3` | double(15,3) |  |  |
| `icd9` | varchar(7) |  |  |
| `operation_group_id` | int(11) |  |  |
| `operation_item_type_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `active_status` | char(1) | MUL |  |
| `keyword` | varchar(150) | MUL |  |

---

### operation_list

* แถว ~2,276 · ข้อมูลล่าสุด (request_date) 25 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · (operation_set_id) · (request_date) · (request_doctor) · (request_time) · (status_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_id` | int(11) NOT NULL | PRI |  |
| `request_date` | date | MUL |  |
| `request_time` | time | MUL |  |
| `request_doctor` | varchar(6) | MUL |  |
| `operation_date` | date |  |  |
| `operation_time` | time |  |  |
| `note` | text |  |  |
| `finish` | char(1) |  |  |
| `department_id` | int(11) |  |  |
| `room_id` | int(11) |  |  |
| `hn` | varchar(9) |  |  |
| `vn` | varchar(13) |  |  |
| `an` | varchar(9) |  |  |
| `patient_department` | char(3) |  |  |
| `provision_diagnosis` | varchar(9) |  |  |
| `provision_diagnosis_text` | varchar(200) |  |  |
| `operation_name` | varchar(250) |  |  |
| `operation_position` | varchar(250) |  |  |
| `operation_side` | varchar(250) |  |  |
| `require_anes` | char(1) |  |  |
| `require_icu` | char(1) |  |  |
| `status_id` | int(11) | MUL |  |
| `emergency_id` | int(11) |  |  |
| `staff` | varchar(25) |  |  |
| `enter_date` | date |  |  |
| `enter_time` | time |  |  |
| `leave_date` | date |  |  |
| `leave_time` | time |  |  |
| `spclty` | char(2) |  |  |
| `age_text` | varchar(50) |  |  |
| `disease_text` | varchar(100) |  |  |
| `npo_date_time` | datetime |  |  |
| `send_spclty` | char(2) |  |  |
| `operation_type_id` | int(11) |  |  |
| `operation_time_type_id` | int(11) |  |  |
| `request_operation_date` | date |  |  |
| `request_operation_time` | time |  |  |
| `confirm_receive` | char(1) |  |  |
| `confirm_complete` | char(1) |  |  |
| `anes_complete` | char(1) |  |  |
| `send_depcode` | char(3) |  |  |
| `chronic_disease` | varchar(250) |  |  |
| `operation_note` | text |  |  |
| `operation_anes_physical_status_id` | int(11) |  |  |
| `operation_consciousness_id` | int(11) |  |  |
| `operation_respiration_id` | int(11) |  |  |
| `coma_score_e` | int(11) |  |  |
| `coma_score_m` | int(11) |  |  |
| `coma_score_v` | char(1) |  |  |
| `operation_sum_price` | double(15,3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `operation_list_anes_type_id` | int(11) |  |  |
| `patient_type` | char(3) |  |  |
| `on_call` | char(1) |  |  |
| `post_diagnosis` | varchar(7) |  |  |
| `pre_diagnosis_text_list` | text |  |  |
| `post_diagnosis_text_list` | text |  |  |
| `pre_anes_operation_note` | text |  |  |
| `intra_anes_operation_note` | text |  |  |
| `post_anes_operation_note` | text |  |  |
| `operation_check_date` | date |  |  |
| `operation_check_time` | time |  |  |
| `arrive_date` | date |  |  |
| `arrive_time` | time |  |  |
| `doctor_incision_date` | date |  |  |
| `doctor_incision_time` | time |  |  |
| `doctor_closing_date` | date |  |  |
| `doctor_closing_time` | time |  |  |
| `operation_facility_id` | int(11) |  |  |
| `operation_set_id` | int(11) | MUL |  |
| `sub_spclty_id` | int(11) |  |  |
| `dx_note` | text |  |  |
| `send_operation_room_id` | int(11) |  |  |
| `re_operation` | char(1) |  |  |
| `asset_text` | text |  |  |
| `sp_med_text` | text |  |  |
| `prepare_text` | text |  |  |
| `blood_loss` | double(15,3) |  |  |
| `note_rtf` | text |  |  |
| `update_datetime` | datetime |  |  |
| `operation_detail_name` | varchar(250) |  |  |
| `day_surgery` | char(1) |  |  |
| `waiting_room_in_datetime` | datetime |  |  |
| `waiting_room_out_datetime` | datetime |  |  |

---

### operation_list_anes_type

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · UNIQUE (operation_list_anes_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_list_anes_type_id` | int(11) NOT NULL | PRI |  |
| `operation_list_anes_type_name` | varchar(150) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### operation_room

* แถว ~3 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · (room_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `room_id` | int(11) NOT NULL | PRI |  |
| `room_name` | varchar(150) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `floor_name` | varchar(100) |  |  |

---

### operation_room_procedure

* แถว ~151 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_room_procedure_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) NOT NULL |  |  |
| `icdcode` | varchar(9) |  |  |
| `operation_name` | varchar(250) |  |  |
| `begin_date` | date |  |  |
| `begin_time` | time |  |  |
| `end_date` | date |  |  |
| `end_time` | time |  |  |
| `type_procedure` | int(11) |  |  |
| `doctor` | varchar(10) |  |  |
| `lastupdate` | datetime |  |  |
| `operation_item_id` | int(11) |  |  |
| `operation_item_name` | varchar(250) |  |  |
| `operation_clinical_term_id` | int(11) |  |  |
| `clinical_term_name` | varchar(250) |  |  |
| `doctor_diagnosis` | varchar(10) |  |  |
| `ref_or_detail_id` | int(11) |  |  |
| `diag_ext_type_id` | int(11) |  |  |
| `ext_code` | varchar(10) |  |  |
| `incision_date` | date |  |  |
| `incision_time` | time |  |  |
| `closure_date` | date |  |  |
| `closure_time` | time |  |  |

---

### operation_set

* แถว ~1,977 · ข้อมูลล่าสุด (operation_set_date) 25 ธ.ค. 2569
* Index: (an) · (hn) · (hos_guid) · (oapp_id) · (operation_list_id) · (room_id) · (room_id, operation_set_date) · (operation_set_date, room_id) · (set_complete) · (operation_set_date) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_set_id` | int(11) NOT NULL | PRI |  |
| `operation_set_type_id` | int(11) |  |  |
| `operation_request_date` | date |  |  |
| `operation_request_time` | time |  |  |
| `operation_set_doctor_code` | varchar(25) |  |  |
| `operation_set_date` | date | MUL |  |
| `operation_set_time` | time |  |  |
| `operation_time_type_id` | int(11) |  |  |
| `operation_name` | varchar(250) |  |  |
| `operation_position` | varchar(100) |  |  |
| `operation_side` | varchar(100) |  |  |
| `emergency_id` | int(11) |  |  |
| `room_id` | int(11) | MUL |  |
| `operation_type_id` | int(11) |  |  |
| `operation_list_anes_type_id` | int(11) |  |  |
| `note` | text |  |  |
| `provision_diagnosis_text` | text |  |  |
| `oapp_id` | int(11) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `operation_list_id` | int(11) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `operation_set_finish_date` | date |  |  |
| `operation_set_finish_time` | time |  |  |
| `vn` | varchar(12) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `set_complete` | char(1) | MUL |  |
| `duration_hour` | int(11) |  |  |
| `duration_minute` | int(11) |  |  |
| `operation_set_cmpn_id` | int(11) |  |  |
| `anes_doctor_code` | varchar(10) |  |  |
| `screen_text` | text |  |  |
| `charge_vn` | varchar(12) |  |  |
| `operation_set_npo_date` | date |  |  |
| `operation_set_npo_time` | time |  |  |
| `set_tf` | char(1) |  |  |
| `bps` | int(11) |  |  |
| `bpd` | int(11) |  |  |
| `bw` | double(15,3) |  |  |
| `pulse` | int(11) |  |  |
| `operation_set_pc_type_id` | int(11) |  |  |
| `gcs_scale_eye_type_id` | int(11) |  |  |
| `gcs_scale_motor_type_id` | int(11) |  |  |
| `gcs_scale_verbal_type_id` | int(11) |  |  |
| `operation_set_depcode` | varchar(3) |  |  |
| `operation_set_resp_type_id` | int(11) |  |  |
| `rr` | int(11) |  |  |
| `temperature` | double(15,2) |  |  |
| `schedule_ok` | char(1) |  |  |
| `staff` | varchar(25) |  |  |
| `height_cm` | double(15,1) |  |  |
| `bmi` | double(15,2) |  |  |
| `send_notify` | char(1) |  |  |
| `day_surgery` | char(1) |  |  |

---

### operation_status

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid) · (status_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `status_id` | int(11) NOT NULL | PRI |  |
| `status_name` | varchar(250) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `is_visible` | char(1) |  |  |

---

### operation_team

* แถว ~6,003 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (doctor) · (hos_guid) · (operation_detail_id) · (operation_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_team_id` | int(11) NOT NULL | PRI |  |
| `operation_id` | int(11) | MUL |  |
| `doctor` | varchar(6) | MUL |  |
| `position_id` | int(11) |  |  |
| `fee` | double(15,3) |  |  |
| `wait_save` | char(1) |  |  |
| `in_datetime` | datetime |  |  |
| `out_datetime` | datetime |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `operation_detail_id` | int(11) | MUL |  |
| `df_qty` | int(11) |  |  |
| `operation_df_type_id` | int(11) |  |  |
| `total_df` | double(15,3) |  |  |
| `opi_guid` | varchar(38) |  |  |

---

### operation_type

* แถว ~2 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `operation_type_id` | int(11) NOT NULL | PRI |  |
| `name` | varchar(200) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `count_required` | char(1) |  |  |

---

### opitemrece

* แถว ~13,465,631 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/CtScanController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/NcdController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/OverviewController.php` และอีก 6 ไฟล์
* Index: (an) · (an, order_no) · (an, order_no) · (icode, rxdate, an) · (an, icode, rxdate) · (doctor) · (drugusage) · (finance_number) · (hcode) · (hn) · (icode) · (item_type) · (an, rxdate, icode) · (pttype) · (rxdate) · (staff) · (sub_type) · (vn) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hos_guid` | varchar(38) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `icode` | varchar(7) | MUL |  |
| `qty` | int(11) |  |  |
| `drugusage` | varchar(7) | MUL |  |
| `idr` | varchar(30) |  |  |
| `iperday` | int(11) |  |  |
| `iperdose` | double(12,3) |  |  |
| `recetime` | time |  |  |
| `unitprice` | double(12,3) |  |  |
| `vstdate` | date | MUL |  |
| `vsttime` | time |  |  |
| `doctor` | varchar(10) | MUL |  |
| `rxdate` | date | MUL |  |
| `rxtime` | time |  |  |
| `sp_use` | varchar(7) |  |  |
| `hcode` | varchar(5) | MUL |  |
| `print` | char(1) |  |  |
| `dep_code` | char(3) |  |  |
| `finance_number` | varchar(7) | MUL |  |
| `discount` | double(15,3) |  |  |
| `use_right` | char(1) |  |  |
| `node_id` | char(1) |  |  |
| `order_no` | int(11) |  |  |
| `sub_type` | char(1) | MUL |  |
| `pttype` | char(2) | MUL |  |
| `income` | char(2) |  |  |
| `remain` | char(1) |  |  |
| `item_type` | char(1) | MUL |  |
| `staff` | varchar(25) | MUL |  |
| `doctor_lock` | char(1) |  |  |
| `paidst` | char(2) |  |  |
| `item_no` | tinyint(4) |  |  |
| `last_modified` | datetime |  |  |
| `sum_price` | double(15,3) |  |  |
| `cost` | double(15,3) |  |  |
| `stock_department_id` | int(11) |  |  |
| `command_doctor` | varchar(10) |  |  |
| `opi_doctor_finance_type_id` | int(11) |  |  |

---

### opitemrece_discount

* แถว ~1,492 · ข้อมูลล่าสุด (update_datetime) 24 ส.ค. 2569
* Index: (reason_code) · UNIQUE (opi_guid) · (update_datetime) · (vn) · (finance_waiver_case_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `opitemrece_discount_id` | int(11) NOT NULL | PRI |  |
| `opi_guid` | varchar(38) | UNI |  |
| `vn` | varchar(12) | MUL |  |
| `discount` | double(15,2) |  |  |
| `staff` | varchar(25) |  |  |
| `update_datetime` | datetime | MUL |  |
| `reason_code` | varchar(10) | MUL |  |
| `reason_text` | varchar(250) |  |  |
| `approve_staff_code` | varchar(15) |  |  |
| `finance_waiver_case_id` | int(11) | MUL |  |
| `waiver_amount` | decimal(15,2) |  |  |

---

### ovst

* แถว ~2,047,002 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/PharController.php` และอีก 8 ไฟล์
* Index: (an) · (anonymous_vn) · (doctor) · (hcode) · (hn) · (vstdate, hn) · (hn, vstdate) · (hn, vstdate) · (i_refer_number) · (o_refer_number) · (pttype) · (pttypeno) · (spclty) · (staff) · (vn, anonymous_visit, anonymous_vn) · (anonymous_visit, anonymous_vn, vn) · (vn, vstdate) · (vn, vstdate) · UNIQUE (vn) · (vstdate) · (vstdate, cur_dep) · (cur_dep, vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hos_guid` | varchar(38) NOT NULL | PRI |  |
| `vn` | varchar(13) | UNI |  |
| `hn` | varchar(9) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `vstdate` | date | MUL |  |
| `vsttime` | time |  |  |
| `doctor` | varchar(7) | MUL |  |
| `hospmain` | varchar(9) |  |  |
| `hospsub` | varchar(9) |  |  |
| `oqueue` | int(11) |  |  |
| `ovstist` | char(2) |  |  |
| `ovstost` | varchar(4) |  |  |
| `pttype` | char(2) | MUL |  |
| `pttypeno` | varchar(50) | MUL |  |
| `rfrics` | char(1) |  |  |
| `rfrilct` | varchar(9) |  |  |
| `rfrocs` | char(1) |  |  |
| `rfrolct` | varchar(9) |  |  |
| `spclty` | char(2) | MUL |  |
| `rcpt_disease` | varchar(100) |  |  |
| `hcode` | varchar(5) | MUL |  |
| `cur_dep` | char(3) | MUL |  |
| `cur_dep_busy` | char(1) |  |  |
| `last_dep` | char(3) |  |  |
| `cur_dep_time` | time |  |  |
| `rx_queue` | int(11) |  |  |
| `diag_text` | varchar(250) |  |  |
| `pt_subtype` | tinyint(4) |  |  |
| `main_dep` | char(3) |  |  |
| `main_dep_queue` | int(11) |  |  |
| `finance_summary_date` | date |  |  |
| `visit_type` | char(1) |  |  |
| `node_id` | char(1) |  |  |
| `contract_id` | int(11) |  |  |
| `waiting` | char(1) |  |  |
| `rfri_icd10` | varchar(6) |  |  |
| `o_refer_number` | int(11) | MUL |  |
| `has_insurance` | char(1) |  |  |
| `i_refer_number` | varchar(25) | MUL |  |
| `refer_type` | char(1) |  |  |
| `o_refer_dep` | varchar(5) |  |  |
| `staff` | varchar(25) | MUL |  |
| `command_doctor` | varchar(6) |  |  |
| `send_person` | varchar(150) |  |  |
| `pt_priority` | int(11) |  |  |
| `finance_lock` | char(1) |  |  |
| `oldcode` | varchar(20) |  |  |
| `sign_doctor` | varchar(10) |  |  |
| `anonymous_visit` | char(1) | MUL |  |
| `anonymous_vn` | varchar(12) | MUL |  |
| `pt_capability_type_id` | int(11) |  |  |
| `at_hospital` | char(1) |  |  |
| `ovst_key` | varchar(40) |  |  |

---

### ovst_doctor_diag

* แถว ~2,393,337 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ovst_doctor_diag_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) | MUL |  |
| `doctor_code` | varchar(20) |  |  |
| `diag_text` | text |  |  |
| `diag_datetime` | datetime |  |  |
| `ovst_doctor_diag_st_id` | int(11) |  |  |
| `sct_id` | varchar(18) |  |  |
| `hl7_condition_clinical_status_id` | int(11) |  |  |
| `body_structure_sct_id` | varchar(18) |  |  |
| `body_structure_sct_name` | varchar(50) |  |  |
| `severity_sct_id` | varchar(18) |  |  |
| `severity_sct_name` | varchar(25) |  |  |
| `hos_guid` | varchar(38) |  |  |

---

### ovst_doctor_sign

* แถว ~2,743,020 · ข้อมูลล่าสุด (sign_date) 28 ธ.ค. 2569
* Index: (sign_date, doctor) · (doctor, sign_date) · (vn) · (vn, doctor) · (doctor, vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ovst_doctor_sign_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) | MUL |  |
| `doctor` | varchar(10) | MUL |  |
| `sign_datetime` | datetime |  |  |
| `computer_name` | varchar(50) |  |  |
| `depcode` | char(3) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `ovstost` | varchar(2) |  |  |
| `sign_date` | date | MUL |  |
| `sign_note` | text |  |  |

---

### ovst_queue_check

* แถว ~841,759 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569
* Index: UNIQUE (vstdate, oqueue) · UNIQUE (oqueue, vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ovst_queue_check_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) |  |  |
| `vstdate` | date | MUL |  |
| `oqueue` | int(11) | MUL |  |

---

### ovst_seq

* แถว ~2,453,042 · ข้อมูลล่าสุด (update_datetime) 28 ธ.ค. 2569
* Index: (hos_guid) · (opd_qs_slot_id) · UNIQUE (seq_id) · (update_datetime)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `seq_id` | int(11) | UNI |  |
| `pttype_check` | char(1) |  |  |
| `pttype_check_datetime` | datetime |  |  |
| `pttype_check_staff` | varchar(50) |  |  |
| `pcu_person_id` | varchar(9) |  |  |
| `last_opdcard_depcode` | varchar(3) |  |  |
| `protect_sensitive_data` | char(1) |  |  |
| `rx_queue_no` | int(11) |  |  |
| `stock_department_id` | int(11) |  |  |
| `stock_department_queue_no` | int(11) |  |  |
| `last_stock_department_id` | int(11) |  |  |
| `nhso_seq_id` | int(11) |  |  |
| `update_datetime` | datetime | MUL |  |
| `promote_visit` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `service_cost` | double(15,3) |  |  |
| `last_rx_operator_staff` | varchar(25) |  |  |
| `last_check_datetime` | datetime |  |  |
| `pttype_check_status_id` | int(11) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `register_depcode` | varchar(3) |  |  |
| `register_computer` | varchar(50) |  |  |
| `doctor_list_text` | varchar(250) |  |  |
| `er_pt_type` | int(11) |  |  |
| `er_emergency_type` | int(11) |  |  |
| `sub_spclty_id` | int(11) |  |  |
| `doctor_patient_type_id` | int(11) |  |  |
| `finance_status_flag` | int(11) |  |  |
| `has_arrear` | char(1) |  |  |
| `rx_ok` | char(1) |  |  |
| `has_scan_doc` | char(1) |  |  |
| `rx_queue_list` | varchar(30) |  |  |
| `rx_queue_time` | datetime |  |  |
| `dx_text_list` | varchar(250) |  |  |
| `opd_qs_slot_id` | int(11) | MUL |  |
| `rx_transaction_id` | int(11) |  |  |
| `doctor_dx_list_text` | varchar(250) |  |  |
| `doctor_rx_list_text` | varchar(250) |  |  |
| `pttype_list_text` | varchar(250) |  |  |
| `hospmain_list_text` | varchar(100) |  |  |
| `edc_approve_list_text` | varchar(200) |  |  |
| `rx_priority_id` | int(11) |  |  |
| `ovst_doctor_list_text` | varchar(250) |  |  |
| `nhso_fee_schedule_list_text` | varchar(250) |  |  |

---

### ovst_service_time

* แถว ~1,660,923 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (opd_dep_queue_id) · (vn) · UNIQUE (depcode, ovst_service_time_type_code, vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ovst_service_time_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) | MUL |  |
| `depcode` | char(3) | MUL |  |
| `doctor` | varchar(15) |  |  |
| `service_date` | date |  |  |
| `service_begin_datetime` | datetime |  |  |
| `service_end_datetime` | datetime |  |  |
| `service_time_hour` | int(11) |  |  |
| `service_time_minute` | int(11) |  |  |
| `service_time_minute_total` | int(11) |  |  |
| `staff` | varchar(25) |  |  |
| `update_datetime` | datetime |  |  |
| `service_time_second` | int(11) |  |  |
| `ovst_service_time_type_code` | varchar(25) |  |  |
| `computer_name` | varchar(100) |  |  |
| `opd_dep_queue_id` | int(11) | MUL |  |

---

### ovstdiag

* แถว ~4,275,559 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (doctor) · (hn) · (icd10) · (hos_guid) · (ovstdiag_severe_type_id) · UNIQUE (vn, icd10) · UNIQUE (icd10, vn) · (vn) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ovst_diag_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `icd10` | varchar(9) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `vstdate` | date | MUL |  |
| `vsttime` | time |  |  |
| `diagtype` | char(2) |  |  |
| `icd103` | char(3) |  |  |
| `hcode` | varchar(5) |  |  |
| `doctor` | varchar(6) | MUL |  |
| `episode` | tinyint(4) |  |  |
| `ext_code` | char(2) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `dep_flag` | char(2) |  |  |
| `ovst_oper_type` | int(11) |  |  |
| `staff` | varchar(25) |  |  |
| `dx_guid` | varchar(38) |  |  |
| `lock_dx` | char(1) |  |  |
| `dx_code_note` | varchar(100) |  |  |
| `ovstdiag_severe_type_id` | int(11) | MUL |  |
| `diag_no` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `confirm` | char(1) |  |  |
| `confirm_staff` | varchar(25) |  |  |
| `opi_guid` | varchar(38) |  |  |
| `sct_id` | varchar(18) |  |  |
| `icd11` | varchar(10) |  |  |

---

### ovstist

* แถว ~13 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DiagnosisController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · UNIQUE (ovstist)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `name` | varchar(50) NOT NULL | PRI |  |
| `ovstist` | char(2) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `export_code` | varchar(5) |  |  |
| `opbkk_code` | char(1) |  |  |
| `csmbs_code` | varchar(1) |  |  |

---

### ovstost

* แถว ~27 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ovstost` | varchar(4) NOT NULL | PRI |  |
| `name` | varchar(200) |  |  |
| `death_status` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `export_code` | varchar(5) |  |  |
| `item_no` | int(11) |  |  |
| `opbkk_code` | char(1) |  |  |
| `default_state` | char(1) |  |  |

---

### paidst

* แถว ~5 · 🫏 hosxp
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `paidst` | char(2) NOT NULL | PRI |  |
| `name` | varchar(50) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### patient

* แถว ~77,399 · ข้อมูลล่าสุด (last_visit) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`, `Http/Controllers/Hosxp/DeathController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php` และอีก 16 ไฟล์
* Index: UNIQUE (hn) · (chwpart, amppart, tmbpart) · (amppart, chwpart, tmbpart) · (chwpart) · (cid) · (clinic) · (deathday) · (firstday) · (fname) · (fname, lname) · (fname, lname) · (fname_soundex) · (hcode) · (last_visit) · (last_update) · (lname) · (lname_soundex) · (membercard_no) · (oldcode) · (passport_no) · (pname) · (pttype)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hos_guid` | varchar(38) NOT NULL | PRI |  |
| `hn` | varchar(9) | UNI |  |
| `pname` | varchar(25) | MUL |  |
| `fname` | varchar(100) | MUL |  |
| `lname` | varchar(100) | MUL |  |
| `occupation` | varchar(4) |  |  |
| `citizenship` | char(3) |  |  |
| `birthday` | date |  |  |
| 🔒 `addrpart` | varchar(50) |  |  |
| 🔒 `moopart` | char(3) |  |  |
| `tmbpart` | char(2) |  |  |
| `amppart` | char(2) | MUL |  |
| `chwpart` | char(2) | MUL |  |
| `bloodgrp` | varchar(20) |  |  |
| `clinic` | varchar(100) | MUL |  |
| `deathday` | date | MUL |  |
| `drugallergy` | varchar(250) |  |  |
| `familyno` | int(11) |  |  |
| `fathername` | varchar(100) |  |  |
| `firstday` | date | MUL |  |
| 🔒 `hometel` | varchar(50) |  |  |
| 🔒 `informaddr` | varchar(200) |  |  |
| `informname` | varchar(100) |  |  |
| `informrelation` | varchar(50) |  |  |
| 🔒 `informtel` | varchar(50) |  |  |
| `marrystatus` | char(1) |  |  |
| `mathername` | varchar(100) |  |  |
| `hn_int` | int(11) |  |  |
| `nationality` | char(3) |  |  |
| `opdlocation` | varchar(50) |  |  |
| `pttype` | char(2) | MUL |  |
| `religion` | char(2) |  |  |
| `sex` | char(1) |  |  |
| `spsname` | varchar(100) |  |  |
| `truebirthday` | char(1) |  |  |
| 🔒 `workaddr` | varchar(50) |  |  |
| 🔒 `worktel` | varchar(20) |  |  |
| `hcode` | varchar(5) | MUL |  |
| 🔒 `cid` | varchar(13) | MUL |  |
| `hid` | int(11) |  |  |
| `educate` | char(1) |  |  |
| `family_status` | char(1) |  |  |
| `labor_type` | char(1) |  |  |
| `last_update` | datetime | MUL |  |
| `type_area` | char(1) |  |  |
| 🔒 `road` | varchar(50) |  |  |
| 🔒 `father_cid` | varchar(13) |  |  |
| 🔒 `mother_cid` | varchar(13) |  |  |
| 🔒 `couple_cid` | varchar(13) |  |  |
| `person_type` | char(2) |  |  |
| `private_doctor_name` | varchar(75) |  |  |
| `legal_action` | char(1) |  |  |
| `death_code504` | char(2) |  |  |
| `death_diag` | varchar(6) |  |  |
| `node_id` | char(1) |  |  |
| `admit` | char(1) |  |  |
| `midname` | varchar(25) |  |  |
| `po_code` | varchar(5) |  |  |
| `fatherlname` | varchar(100) |  |  |
| `motherlname` | varchar(100) |  |  |
| `spslname` | varchar(100) |  |  |
| `country` | char(2) |  |  |
| 🔒 `email` | varchar(50) |  |  |
| `birthtime` | time |  |  |
| `mother_hn` | varchar(9) |  |  |
| `last_visit` | date | MUL |  |
| `death` | char(1) |  |  |
| `height` | int(11) |  |  |
| `inregion` | char(1) |  |  |
| `reg_time` | time |  |  |
| `oldcode` | varchar(50) | MUL |  |
| `lang` | char(2) |  |  |
| `gov_chronic_id` | varchar(10) |  |  |
| `in_cups` | char(1) |  |  |
| `patient_type_id` | tinyint(4) |  |  |
| `addr_soi` | varchar(100) |  |  |
| 🔒 `work_addr` | varchar(230) |  |  |
| `father_hn` | varchar(9) |  |  |
| `alias_name` | varchar(100) |  |  |
| `destroyed` | char(1) |  |  |
| 🔒 `old_addr` | varchar(250) |  |  |
| `fname_soundex` | varchar(50) | MUL |  |
| `lname_soundex` | varchar(50) | MUL |  |
| `bloodgroup_rh` | varchar(5) |  |  |
| 🔒 `passport_no` | varchar(25) | MUL |  |
| 🔒 `addressid` | varchar(6) |  |  |
| 🔒 `mobile_phone_number` | varchar(50) |  |  |
| `anonymous_person` | char(1) |  |  |
| `ec_fname` | varchar(50) |  |  |
| `ec_lname` | varchar(50) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `membercard_no` | varchar(15) | MUL |  |
| `ec_relation_type_id` | int(11) |  |  |
| `patient_color_id` | int(11) |  |  |
| `number_of_relatives` | int(11) |  |  |
| `birth_order` | int(11) |  |  |
| `person_labor_type_id` | int(11) |  |  |
| `is_card_destroy` | char(1) |  |  |
| `card_destroy_date` | date |  |  |
| `vid` | varchar(8) |  |  |
| `g6pd` | char(1) |  |  |
| `full_name` | varchar(150) |  |  |

---

### patient_arrear

* แถว ~1,471 · ข้อมูลล่าสุด (arrear_date) 15 ธ.ค. 2569
* Index: (arrear_date) · (finance_number) · (hn) · (arrear_status, arrear_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `patient_arrear_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(12) |  |  |
| `an` | varchar(9) |  |  |
| `pttype` | char(2) |  |  |
| `arrear_date` | date | MUL |  |
| `arrear_time` | time |  |  |
| `staff` | varchar(25) |  |  |
| `amount` | double(15,3) |  |  |
| `arrear_datetime` | datetime |  |  |
| `finance_number` | varchar(7) | MUL |  |
| `arrear_status` | varchar(10) | MUL |  |
| `balance_amount` | decimal(15,2) |  |  |
| `promise_date` | date |  |  |

---

### patient_finance_deposit

* แถว ~1,513 · ข้อมูลล่าสุด (deposit_date) 15 พ.ค. 2568
* Index: (deposit_date) · (credit_card_id) · (rcpt_deposit_type_id) · (hn) · (rcpt_deposit_trans_head_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `patient_finance_deposit_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `deposit_date` | date | MUL |  |
| `deposit_time` | time |  |  |
| `deposit_staff` | varchar(50) |  |  |
| `deposit_computer` | varchar(50) |  |  |
| `deposit_amount` | double(15,3) |  |  |
| `void_status` | char(1) |  |  |
| `deposit_note` | text |  |  |
| `rcpt_deposit_type_id` | int(11) | MUL |  |
| `credit_card_no` | varchar(50) |  |  |
| `credit_card_id` | int(11) | MUL |  |
| `money_transmit` | char(1) |  |  |
| `rcpt_deposit_trans_head_id` | int(11) | MUL |  |
| `department` | char(3) |  |  |
| `anvn` | varchar(12) |  |  |
| `void_reason` | varchar(250) |  |  |
| `void_staff_code` | varchar(15) |  |  |
| `void_datetime` | datetime |  |  |
| `edit_staff_code` | varchar(15) |  |  |
| `edit_datetime` | datetime |  |  |
| `finance_shift_id` | int(11) |  |  |

---

### patient_history

* แถว ~59,161 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hn` | varchar(9) NOT NULL | PRI |  |
| `hpi` | text |  |  |
| `phm` | text |  |  |
| `fh` | text |  |  |
| `sh` | text |  |  |
| `ros` | text |  |  |
| `pmh` | text |  |  |
| `active_problem` | text |  |  |
| `genetic_disease` | varchar(200) |  |  |
| `family_disease` | varchar(200) |  |  |
| `smoking` | char(1) |  |  |
| `smoking_roll_perday` | int(11) |  |  |
| `smoking_stop_year` | int(11) |  |  |
| `drink` | char(1) |  |  |
| `drink_glass_perday` | int(11) |  |  |
| `smoking_remark` | varchar(250) |  |  |
| `drink_remark` | varchar(250) |  |  |
| `meal_perday` | int(11) |  |  |
| `meal_precise` | char(1) |  |  |
| `meal_remark` | varchar(250) |  |  |
| `exercise_count_perweek` | int(11) |  |  |
| `exercise_duration_minute` | int(11) |  |  |
| `exercise_remark` | varchar(250) |  |  |
| `father_chronic_disease` | char(1) |  |  |
| `mother_chronic_disease` | char(1) |  |  |
| `relative_chronic_disease` | char(1) |  |  |
| `father_dm_disease` | char(1) |  |  |
| `mother_dm_disease` | char(1) |  |  |
| `relative_dm_disease` | char(1) |  |  |
| `father_ht_disease` | char(1) |  |  |
| `mother_ht_disease` | char(1) |  |  |
| `relative_ht_disease` | char(1) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `doctor_note_text` | text |  |  |
| `drink_stop` | char(1) |  |  |
| `smoking_stop` | char(1) |  |  |
| `drink_stop_year` | int(11) |  |  |
| `operation_text` | text |  |  |
| `operation_premed_text` | text |  |  |
| `medication_history_text` | text |  |  |
| `anes_history_text` | text |  |  |
| `chronic_disease_text` | text |  |  |
| `note_text` | text |  |  |
| `doctor_note_code` | varchar(15) |  |  |
| `father_other_disease` | varchar(200) |  |  |
| `mother_other_disease` | varchar(200) |  |  |

---

### patient_history_hpi

* แถว ~1,053,205 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hn) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `patient_history_hpi_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `entry_date` | date |  |  |
| `entry_time` | time |  |  |
| `doctor_code` | varchar(20) |  |  |
| `vn` | varchar(12) | MUL |  |
| `hpi_text` | text |  |  |
| `depcode` | char(3) |  |  |
| `update_datetime` | datetime |  |  |
| `informant_name` | varchar(150) |  |  |
| `patient_relation_type_id` | int(11) |  |  |

---

### patient_log

* แถว ~192,239
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `patient_log_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `log_datetime` | datetime |  |  |
| `staff` | varchar(30) |  |  |
| `old_delta` | longtext |  |  |
| `new_delta` | longtext |  |  |
| `begin_time` | datetime |  |  |
| `end_time` | datetime |  |  |

---

### patient_relation_address

* แถว ~190,290
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hn) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| 🔒 `patient_relation_address_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `patient_relation_type_id` | int(11) |  |  |
| 🔒 `addrpart` | varchar(250) |  |  |
| 🔒 `road` | varchar(200) |  |  |
| 🔒 `moopart` | varchar(50) |  |  |
| `tmbpart` | char(2) |  |  |
| `chwpart` | char(2) |  |  |
| `po_code` | char(5) |  |  |
| 🔒 `email` | varchar(100) |  |  |
| `amppart` | char(2) |  |  |
| 🔒 `phone` | varchar(50) |  |  |
| `hos_guid` | char(38) | MUL |  |
| `staff` | varchar(50) |  |  |
| `entry_datetime` | datetime |  |  |
| `update_datetime` | datetime |  |  |
| 🔒 `mobile` | varchar(50) |  |  |
| 🔒 `soi` | varchar(100) |  |  |
| 🔒 `address_note` | text |  |  |

---

### patient_relation_type

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · UNIQUE (patient_relation_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `patient_relation_type_id` | int(11) NOT NULL | PRI |  |
| `patient_relation_type_name` | varchar(150) | UNI |  |
| `hos_guid` | char(38) | MUL |  |

---

### patient_visit_doctor_note

* แถว ~40,285 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hn) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `patient_visit_doctor_note_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(12) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `doctor_code` | varchar(25) |  |  |
| `note_datetime` | datetime |  |  |
| `doctor_note_text` | text |  |  |
| `update_datetime` | datetime |  |  |

---

### person

* แถว ~71,297 · ข้อมูลล่าสุด (last_update) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PcuController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (cid) · (couple_person_id) · (death) · (father_cid) · (father_person_id) · (patient_hn) · (hos_guid) · (house_id) · (in_region) · (last_update) · (mother_cid) · (mother_person_id) · (old_code) · (village_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_id` | int(11) NOT NULL | PRI |  |
| `house_id` | int(11) | MUL |  |
| 🔒 `cid` | varchar(13) | MUL |  |
| `pname` | varchar(25) |  |  |
| `fname` | varchar(100) |  |  |
| `lname` | varchar(100) |  |  |
| `pcode` | char(2) |  |  |
| `sex` | char(1) |  |  |
| `nationality` | varchar(3) |  |  |
| `citizenship` | varchar(3) |  |  |
| `education` | char(1) |  |  |
| `occupation` | varchar(4) |  |  |
| `religion` | char(2) |  |  |
| `marrystatus` | char(1) |  |  |
| `house_regist_type_id` | int(11) |  |  |
| `birthdate` | date |  |  |
| `has_house_regist` | char(1) |  |  |
| `chronic_disease_list` | varchar(250) |  |  |
| `club_list` | varchar(250) |  |  |
| `village_id` | int(11) | MUL |  |
| `blood_group` | varchar(20) |  |  |
| `current_age` | int(11) |  |  |
| `death_date` | date |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `income_per_year` | int(11) |  |  |
| `home_position_id` | int(11) |  |  |
| `family_position_id` | int(11) |  |  |
| `drug_allergy` | varchar(150) |  |  |
| 🔒 `father_cid` | varchar(13) | MUL |  |
| 🔒 `mother_cid` | varchar(13) | MUL |  |
| 🔒 `sps_cid` | varchar(13) |  |  |
| `last_update` | datetime | MUL |  |
| `death` | char(1) | MUL |  |
| `pttype` | char(2) |  |  |
| `pttype_begin_date` | date |  |  |
| `pttype_expire_date` | date |  |  |
| `pttype_hospmain` | char(5) |  |  |
| `pttype_hospsub` | char(5) |  |  |
| `father_person_id` | int(11) | MUL |  |
| `mother_person_id` | int(11) | MUL |  |
| `pttype_no` | varchar(50) |  |  |
| `sps_person_id` | int(11) |  |  |
| `birthtime` | time |  |  |
| `age_y` | int(11) |  |  |
| `age_m` | int(11) |  |  |
| `age_d` | int(11) |  |  |
| `family_id` | int(11) |  |  |
| `person_house_position_id` | int(11) |  |  |
| `couple_person_id` | int(11) | MUL |  |
| `person_guid` | varchar(38) |  |  |
| `house_guid` | varchar(38) |  |  |
| `last_update_pttype` | datetime |  |  |
| `patient_link` | char(1) |  |  |
| `patient_hn` | varchar(9) | MUL |  |
| `found_dw_emr` | char(1) |  |  |
| `person_discharge_id` | int(11) |  |  |
| `movein_date` | date |  |  |
| `discharge_date` | date |  |  |
| `person_labor_type_id` | int(11) |  |  |
| `father_name` | varchar(100) |  |  |
| `mother_name` | varchar(100) |  |  |
| `sps_name` | varchar(100) |  |  |
| `bloodgroup_rh` | varchar(5) |  |  |
| 🔒 `home_phone` | varchar(30) |  |  |
| `old_code` | varchar(50) | MUL |  |
| `deformed_status` | char(1) |  |  |
| `ncd_dm_history_type_id` | int(11) |  |  |
| `ncd_ht_history_type_id` | int(11) |  |  |
| `agriculture_member_type_id` | int(11) |  |  |
| `senile` | char(1) |  |  |
| `in_region` | char(1) | MUL |  |
| `body_weight_kg` | double(15,3) |  |  |
| `height_cm` | double(15,3) |  |  |
| `nutrition_level` | int(11) |  |  |
| `height_nutrition_level` | int(11) |  |  |
| `bw_ht_nutrition_level` | int(11) |  |  |
| 🔒 `hometel` | varchar(20) |  |  |
| 🔒 `worktel` | varchar(20) |  |  |
| `register_conflict` | char(1) |  |  |
| `care_person_name` | varchar(50) |  |  |
| 🔒 `work_addr` | varchar(100) |  |  |
| `person_dm_screen_status_id` | int(11) |  |  |
| `person_ht_screen_status_id` | int(11) |  |  |
| `person_stroke_screen_status_id` | int(11) |  |  |
| `person_obesity_screen_status_id` | int(11) |  |  |
| `person_dmht_manage_type_id` | int(11) |  |  |
| `last_screen_dmht_bdg_year` | int(11) |  |  |
| `dw_chronic_register` | char(1) |  |  |
| 🔒 `mobile_phone` | varchar(50) |  |  |
| `vid` | varchar(8) |  |  |
| `pttype_nhso_valid` | char(1) |  |  |
| `pttype_nhso_valid_datetime` | datetime |  |  |
| `clinic_code_list` | varchar(20) |  |  |
| `addr_1` | varchar(20) |  |  |
| `addr_2` | varchar(50) |  |  |

---

### person_anc

* แถว ~2,751 · ข้อมูลล่าสุด (last_update) 19 ธ.ค. 2569
* Index: (anc_finish) · (discharge) · (force_complete_export) · (force_labor_complete_date) · (force_labor_complete_export, force_labor_complete_date) · (force_labor_complete_export, force_labor_complete_date) · (hos_guid) · (last_update) · (out_region) · (person_id) · (post_labor_service3_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_anc_id` | int(11) NOT NULL | PRI |  |
| `person_id` | int(11) | MUL |  |
| `person_anc_no` | int(11) |  |  |
| `anc_register_date` | date |  |  |
| `anc_register_staff` | varchar(25) |  |  |
| `vaccine_tt1_date` | date |  |  |
| `vaccine_tt2_date` | date |  |  |
| `vaccine_tt3_date` | date |  |  |
| `vaccine_tt4_date` | date |  |  |
| `vaccine_tt_complete` | char(1) |  |  |
| `blood_check1_date` | date |  |  |
| `blood_check2_date` | date |  |  |
| `blood_vdrl1_result` | varchar(25) |  |  |
| `blood_vdrl2_result` | varchar(25) |  |  |
| `blood_hiv1_result` | varchar(25) |  |  |
| `blood_hiv2_result` | varchar(25) |  |  |
| `blood_of_result` | varchar(10) |  |  |
| `blood_hct_result` | varchar(10) |  |  |
| `blood_hct_grade` | int(11) |  |  |
| `pre_labor_service1_date` | date |  |  |
| `pre_labor_service2_date` | date |  |  |
| `pre_labor_service3_date` | date |  |  |
| `pre_labor_service4_date` | date |  |  |
| `first_doctor_date` | date |  |  |
| `risk_list` | varchar(250) |  |  |
| `risk_refer_date` | date |  |  |
| `psycho_eval_score` | int(11) |  |  |
| `anc_vc_result_id` | int(11) |  |  |
| `post_labor_service1_date` | date |  |  |
| `post_labor_service2_date` | date |  |  |
| `preg_no` | int(11) |  |  |
| `preg_begin_date` | date |  |  |
| `labor_date` | date |  |  |
| `labor_place_id` | int(11) |  |  |
| `labor_doctor_type_id` | int(11) |  |  |
| `alive_child_count` | int(11) |  |  |
| `dead_child_count` | int(11) |  |  |
| `current_preg_age` | int(11) |  |  |
| `anc_finish` | char(1) | MUL |  |
| `labor_status_id` | int(11) |  |  |
| `edc` | date |  |  |
| `lmp` | date |  |  |
| `post_labor_service3_date` | date | MUL |  |
| `labour_type_id` | int(11) |  |  |
| `labour_hospcode` | varchar(9) |  |  |
| `labor_icd10` | varchar(7) |  |  |
| `ga` | int(11) |  |  |
| `discharge` | char(1) | MUL |  |
| `discharge_date` | date |  |  |
| `risk_level` | int(11) |  |  |
| `out_region` | char(1) | MUL |  |
| `thalassaemia_result_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `last_update` | datetime | MUL |  |
| `new_book` | char(1) |  |  |
| `pre_labor_service_percent` | double(15,3) |  |  |
| `post_labor_service_percent` | double(15,3) |  |  |
| `thalasseima_preg_age` | int(11) |  |  |
| `thalasseima_wife_of_result` | char(1) |  |  |
| `thalasseima_husband_of_result` | char(1) |  |  |
| `thalasseima_wife_dcip_result` | char(1) |  |  |
| `thalasseima_husband_dcip_result` | char(1) |  |  |
| `thalasseima_wife_hbtyping_result` | char(1) |  |  |
| `thalasseima_husband_hbtyping_result` | char(1) |  |  |
| `thalasseima_wife_alpha1_result` | char(1) |  |  |
| `thalasseima_husband_alpha1_result` | char(1) |  |  |
| `thalasseima_wife_dx_icd10` | varchar(9) |  |  |
| `thalasseima_husband_dx_icd10` | varchar(9) |  |  |
| `husband_pname` | varchar(30) |  |  |
| `husband_fname` | varchar(60) |  |  |
| `husband_lname` | varchar(60) |  |  |
| `husband_person_id` | int(11) |  |  |
| `dental_tx_date` | date |  |  |
| `husban_thalassaemia_result_id` | int(11) |  |  |
| `pre_labor_service5_date` | date |  |  |
| `thalassemia_screen_date` | date |  |  |
| `thalassemia_confirm_date` | date |  |  |
| `thalassemia_prenatal_date` | date |  |  |
| `thalassemia_prenatal_confirm` | char(1) |  |  |
| `thalassemia_prenatal_confirm_date` | date |  |  |
| `lmp_from_us` | char(1) |  |  |
| `vaccine_dtanc1_date` | date |  |  |
| `vaccine_dtanc2_date` | date |  |  |
| `vaccine_dtanc3_date` | date |  |  |
| `vaccine_dtanc4_date` | date |  |  |
| `vaccine_dtanc5_date` | date |  |  |
| `ultrasound_text` | text |  |  |
| `force_complete_export` | char(1) | MUL |  |
| `force_complete_date` | date |  |  |
| `send_nhso` | char(1) |  |  |
| `nhso_send_date` | date |  |  |
| `nhso_send_time` | time |  |  |
| `nhso_send_staff` | varchar(20) |  |  |
| `nhso_data_ok` | char(1) |  |  |
| `nhso_reply_error` | char(1) |  |  |
| `nhso_error_code` | varchar(50) |  |  |
| `nhso_reply_update_datetime` | datetime |  |  |
| `thalassaemia_wife_location_type_id` | int(11) |  |  |
| `service_count` | int(11) |  |  |
| `wife_thalassaemia_risk_type_id` | int(11) |  |  |
| `husband_thalassaemia_risk_type_id` | int(11) |  |  |
| `has_risk` | char(1) |  |  |
| `force_labor_complete_export` | char(1) | MUL |  |
| `force_labor_complete_date` | date | MUL |  |
| `planned_delivery_hospital_code` | varchar(9) |  |  |
| `planned_delivery_hospital_note` | varchar(2000) |  |  |
| `edc_source` | char(1) |  |  |
| `us_date` | date |  |  |
| `us_ga_day` | int(11) |  |  |
| `pre_preg_weight` | double(5,1) |  |  |
| `pre_preg_height` | double(5,1) |  |  |
| `discharge_action_datetime` | datetime |  |  |
| `discharge_staff` | varchar(25) |  |  |
| `discharge_reason_id` | int(11) |  |  |

---

### person_anc_other_precare

* แถว ~5,737 · ข้อมูลล่าสุด (precare_date) 8 พ.ย. 2569
* Index: (hos_guid) · (person_anc_id) · (precare_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_anc_other_precare_id` | int(11) NOT NULL | PRI |  |
| `person_anc_id` | int(11) | MUL |  |
| `precare_date` | date | MUL |  |
| `precare_hospcode` | varchar(9) |  |  |
| `precare_no` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `anc_result` | int(11) |  |  |
| `precare_note_text` | text |  |  |

---

### person_anc_service

* แถว ~12,701 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/MophNotify/ServiceController.php`
* Index: (hos_guid) · (old_visitcode) · (old_visitno) · (pa_week) · (person_anc_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_anc_service_id` | int(11) NOT NULL | PRI |  |
| `person_anc_id` | int(11) | MUL |  |
| `anc_service_date` | date |  |  |
| `anc_service_note` | varchar(250) |  |  |
| `pa_week` | int(11) | MUL |  |
| `service_result` | char(1) |  |  |
| `provider_type` | int(11) |  |  |
| `vn` | varchar(13) |  |  |
| `provider_hospcode` | varchar(9) |  |  |
| `old_visitno` | int(11) | MUL |  |
| `anc_service_type_id` | int(11) |  |  |
| `anc_service_number` | int(11) |  |  |
| `service_text` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `anc_service_time` | time |  |  |
| `anc_location_type_id` | int(11) |  |  |
| `old_visitcode` | varchar(25) | MUL |  |
| `real_anc_service` | char(1) |  |  |
| `home_visit` | char(1) |  |  |
| `ga` | int(11) |  |  |
| `pass_quality` | char(1) |  |  |
| `service_note_text` | text |  |  |
| `ultrasound_flag` | char(1) |  |  |
| `pa_day` | int(11) |  |  |

---

### person_chronic

* แถว ~6,032 · 🫏 hosxp
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_chronic_id` | int(11) NOT NULL | PRI |  |
| `person_id` | int(11) |  |  |
| `clinic` | char(3) |  |  |
| `regdate` | date |  |  |
| `clinic_member_status_id` | int(11) |  |  |
| `last_update` | datetime |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `discharge_date` | date |  |  |
| `chronic_discharge_status_id` | int(11) |  |  |
| `discharge` | char(1) |  |  |
| `icd10` | varchar(9) |  |  |
| `begin_year` | int(11) |  |  |
| `chronic_note` | varchar(200) |  |  |
| `dx_date` | date |  |  |
| `dx_hospcode` | varchar(9) |  |  |

---

### person_death

* แถว ~6,620 · ข้อมูลล่าสุด (death_date) 6 ธ.ค. 2569
* Index: (death_date) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_id` | int(11) NOT NULL | PRI |  |
| `hcode` | varchar(9) |  |  |
| `death_date` | date | MUL |  |
| `death_diag_1` | varchar(6) |  |  |
| `death_diag_2` | varchar(6) |  |  |
| `death_diag_3` | varchar(6) |  |  |
| `death_diag_4` | varchar(6) |  |  |
| `death_diag_other` | varchar(6) |  |  |
| `death_cause` | varchar(6) |  |  |
| `death_place` | char(1) |  |  |
| `last_update` | datetime |  |  |
| `last_pttype` | char(2) |  |  |
| `nopreg` | char(1) |  |  |
| `wpreg` | int(11) |  |  |
| `odisease` | varchar(7) |  |  |
| `death_time` | time |  |  |
| `death_diag_date_1` | date |  |  |
| `death_diag_date_2` | date |  |  |
| `death_diag_date_3` | date |  |  |
| `death_diag_date_4` | date |  |  |
| `death_cause_text` | varchar(250) |  |  |
| `death_cert_id` | int(11) |  |  |
| `death_cert_date` | date |  |  |
| `death_cert_doctor` | varchar(7) |  |  |
| `death_source` | int(11) |  |  |
| `death_code504` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `death_hospcode` | varchar(9) |  |  |
| `death_preg_42_day` | char(1) |  |  |
| `no_detail` | char(1) |  |  |
| `death_number` | varchar(25) |  |  |

---

### person_epi

* แถว ~1,791 · ข้อมูลล่าสุด (last_update) 24 ธ.ค. 2569
* Index: (discharge) · (hos_guid) · (last_update) · (out_region) · (person_epi_regdate) · UNIQUE (person_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_epi_id` | int(11) NOT NULL | PRI |  |
| `person_id` | int(11) | UNI |  |
| `age_y` | int(11) |  |  |
| `age_m` | int(11) |  |  |
| `age_d` | int(11) |  |  |
| `discharge` | char(1) | MUL |  |
| `discharge_date` | date |  |  |
| `vaccine_percent` | int(11) |  |  |
| `out_region` | char(1) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `person_epi_regdate` | date | MUL |  |
| `person_epi_no` | varchar(20) |  |  |
| `nutrition_level` | int(11) |  |  |
| `height_level` | int(11) |  |  |
| `bmi_level` | int(11) |  |  |
| `vaccine_dtp4_date` | date |  |  |
| `vaccine_opv4_date` | date |  |  |
| `vaccine_je1_date` | date |  |  |
| `vaccine_je2_date` | date |  |  |
| `vaccine_je3_date` | date |  |  |
| `vaccine_dtp5_date` | date |  |  |
| `vaccine_opv5_date` | date |  |  |
| `last_update` | datetime | MUL |  |
| `vaccine_summary_list` | varchar(150) |  |  |
| `vaccine_mmr2_date` | date |  |  |
| `vaccine_je1_lived_date` | date |  |  |
| `vaccine_je2_lived_date` | date |  |  |
| `vaccine_ipv_date` | date |  |  |

---

### person_vaccine

* แถว ~140 · 🫏 hosxp
* Index: (export_vaccine_code) · (hos_guid) · UNIQUE (vaccine_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_vaccine_id` | int(11) NOT NULL | PRI |  |
| `vaccine_name` | varchar(150) | UNI |  |
| `vaccine_code` | varchar(20) |  |  |
| `vaccine_group` | varchar(20) |  |  |
| `export_vaccine_code` | varchar(10) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `combine_vaccine` | char(1) |  |  |
| `icode` | varchar(7) |  |  |
| `update_moph_registry` | char(1) |  |  |
| `require_plan` | char(1) |  |  |
| `vaccine_route_id` | int(11) |  |  |
| `report_name` | varchar(200) |  |  |
| `active_status` | char(1) |  |  |
| `vaccine_manufacturer` | varchar(25) |  |  |
| `dx_icd10` | varchar(10) |  |  |
| `auto_treatment_plan` | char(1) |  |  |
| `treatment_plan_type_id` | int(11) |  |  |
| `vaccine_nickname` | varchar(255) |  |  |
| `multiple_doses` | varchar(1) |  |  |
| `use_moph_lot` | char(1) |  |  |
| `show_serial_lookup` | char(1) |  |  |
| `dose_per_bottle` | int(2) |  |  |
| `def_dose_qty` | double(15,2) |  |  |
| `def_dose_unit` | varchar(10) |  |  |

---

### person_vaccine_list

* แถว ~23,307 · ข้อมูลล่าสุด (vaccine_date) 18 ธ.ค. 2569
* Index: (hos_guid) · (person_id) · (person_vaccine_id) · UNIQUE (person_id, person_vaccine_id) · UNIQUE (person_id, person_vaccine_id) · (vaccine_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_vaccine_list_id` | int(11) NOT NULL | PRI |  |
| `person_vaccine_id` | int(11) | MUL |  |
| `person_id` | int(11) | MUL |  |
| `vaccine_date` | date | MUL |  |
| `vaccine_note` | varchar(50) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `flag` | char(1) |  |  |

---

### person_wbc

* แถว ~2,337 · ข้อมูลล่าสุด (last_update) 23 ธ.ค. 2569
* Index: (baby_service3_date) · (discharge) · (force_complete_export) · (hos_guid) · (last_update) · (out_region)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `person_wbc_id` | int(11) NOT NULL | PRI |  |
| `person_id` | int(11) |  |  |
| `person_wbc_no` | varchar(20) |  |  |
| `birth_weight` | double(15,3) |  |  |
| `baby_service1_date` | date |  |  |
| `baby_service2_date` | date |  |  |
| `breast_feed_status_id` | int(11) |  |  |
| `period1_bw` | int(11) |  |  |
| `period1_grade` | int(11) |  |  |
| `period2_bw` | int(11) |  |  |
| `period2_grade` | int(11) |  |  |
| `period3_bw` | int(11) |  |  |
| `period3_grade` | int(11) |  |  |
| `period4_bw` | int(11) |  |  |
| `period4_grade` | int(11) |  |  |
| `period5_bw` | int(11) |  |  |
| `period5_grade` | int(11) |  |  |
| `vaccine_bcg_date` | date |  |  |
| `vaccine_hbv1_date` | date |  |  |
| `vaccine_hbv2_date` | date |  |  |
| `vaccine_hbv3_date` | date |  |  |
| `vaccine_dtp1_date` | date |  |  |
| `vaccine_dtp2_date` | date |  |  |
| `vaccine_dtp3_date` | date |  |  |
| `vaccine_opv1_date` | date |  |  |
| `vaccine_opv2_date` | date |  |  |
| `vaccine_opv3_date` | date |  |  |
| `vaccine_mmr_date` | date |  |  |
| `baby_status_id` | int(11) |  |  |
| `ba_status_id` | int(11) |  |  |
| `person_wbc_regdate` | date |  |  |
| `baby_service3_date` | date | MUL |  |
| `last_update` | datetime | MUL |  |
| `vaccine_percent` | int(11) |  |  |
| `age_m` | int(11) |  |  |
| `discharge` | char(1) | MUL |  |
| `discharge_date` | date |  |  |
| `baby_service4_date` | date |  |  |
| `out_region` | char(1) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `post_labor_service_percent` | double(15,3) |  |  |
| `vaccine_dtphb1_date` | date |  |  |
| `vaccine_dtphb2_date` | date |  |  |
| `vaccine_dtphb3_date` | date |  |  |
| `force_complete_export` | char(1) | MUL |  |
| `force_complete_date` | date |  |  |
| `send_nhso` | char(1) |  |  |
| `nhso_send_date` | date |  |  |
| `nhso_send_time` | time |  |  |
| `nhso_send_staff` | varchar(20) |  |  |
| `nhso_data_ok` | char(1) |  |  |
| `nhso_reply_error` | char(1) |  |  |
| `nhso_reply_update_datetime` | datetime |  |  |
| `nhso_error_code` | varchar(50) |  |  |
| `vaccine_measles_date` | date |  |  |
| `height_level` | int(11) |  |  |
| `bmi_level` | int(11) |  |  |
| `nutrition_level` | int(11) |  |  |
| `vaccine_ipv_date` | date |  |  |

---

### physic_list

* แถว ~244,139 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PhysicController.php`, `Http/Controllers/MophNotify/ServiceController.php`, `Services/Ai/Context/HosxpContextService.php`
* Index: (doctor) · (hos_guid) · (icode) · (physic_group_id) · (physic_items_id) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `physic_items_id` | int(11) | MUL |  |
| `doctor` | varchar(7) | MUL |  |
| `icode` | varchar(7) | MUL |  |
| `price` | double(15,3) |  |  |
| `opi_guid` | varchar(38) |  |  |
| `physic_group_id` | int(11) | MUL |  |
| `doctor2` | varchar(7) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `begin_datetime` | datetime |  |  |
| `end_datetime` | datetime |  |  |
| `at_device_code` | varchar(10) |  |  |
| `at_device_qty` | int(11) |  |  |

---

### physic_main_regist

* แถว ~5,571 · ข้อมูลล่าสุด (physic_main_regist_date) 28 ธ.ค. 2569
* Index: (hn) · (physic_main_dch_status_id) · (physic_main_regist_date) · (physic_main_regist_treatment)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_main_regist_id` | int(11) NOT NULL | PRI |  |
| `physic_main_regist_date` | date | MUL |  |
| `physic_main_dch_status_id` | int(11) | MUL |  |
| `physic_main_regist_treatment` | varchar(255) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `physic_main_regist_staff` | varchar(255) |  |  |
| `physic_main_regist_lastupdate` | datetime |  |  |
| `physic_main_regist_hospital_id` | int(11) |  |  |
| `physic_main_regist_note` | varchar(255) |  |  |
| `physic_main_regist_pt_no` | int(11) |  |  |
| `physic_main_regist_ot_no` | int(11) |  |  |
| `physic_main_regist_po_no` | int(11) |  |  |

---

### physic_plan

* แถว ~58,241 · ข้อมูลล่าสุด (physic_plan_date) 28 ธ.ค. 2569
* Index: (an) · (hn) · (physic_planing_id) · (physic_plan_date) · (physic_plan_lastupdate) · (physic_plan_request_date) · (physic_register_id) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_plan_id` | int(11) NOT NULL | PRI |  |
| `physic_register_id` | int(11) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `physic_plan_date` | date | MUL |  |
| `physic_plan_treatment_type1` | char(1) |  |  |
| `physic_plan_treatment_type2` | char(1) |  |  |
| `physic_plan_treatment_type3` | char(1) |  |  |
| `physic_plan_progress_text` | text |  |  |
| `physic_plan_staff` | varchar(255) |  |  |
| `physic_plan_lastupdate` | datetime | MUL |  |
| `physic_planing_id` | int(11) | MUL |  |
| `physic_plan_status` | char(1) |  |  |
| `physic_plan_items_list` | text |  |  |
| `physic_plan_request_date` | date | MUL |  |
| `physic_plan_request_time` | time |  |  |
| `physic_plan_request_ward` | varchar(7) |  |  |
| `physic_plan_request_staff` | varchar(6) |  |  |
| `physic_plan_request_note` | text |  |  |
| `hn` | varchar(9) | MUL |  |
| `physic_plan_s_text` | text |  |  |
| `physic_plan_o_text` | text |  |  |
| `physic_plan_a_text` | text |  |  |
| `physic_plan_p_text` | text |  |  |
| `physic_plan_vas` | int(11) |  |  |

---

### physic_plan_detail

* แถว ~101,659 · ข้อมูลล่าสุด (physic_plan_detail_ser_date) 28 ธ.ค. 2569
* Index: (an) · (physic_diagnosis_type_id) · (physic_items_id) · (physic_plan_detail_day) · (physic_plan_detail_lastupdate) · (physic_plan_detail_price) · (physic_plan_detail_qty) · (physic_plan_detail_ser_date) · (physic_stamp_order_ipd_id) · (physic_plan_id) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_plan_detail_id` | int(11) NOT NULL | PRI |  |
| `physic_plan_id` | int(11) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `physic_items_id` | int(11) | MUL |  |
| `physic_plan_detail_qty` | int(11) | MUL |  |
| `physic_plan_detail_day` | int(11) | MUL |  |
| `physic_plan_detail_ser_date` | date | MUL |  |
| `physic_plan_detail_begin_time` | time |  |  |
| `physic_plan_detail_end_time` | time |  |  |
| `physic_plan_detail_staff` | varchar(255) |  |  |
| `physic_plan_detail_lastupdate` | datetime | MUL |  |
| `hos_guid` | varchar(38) |  |  |
| `physic_plan_detail_price` | double(15,3) | MUL |  |
| `icd9` | varchar(9) |  |  |
| `icd10` | varchar(9) |  |  |
| `physic_plan_detail_chk_pmt` | char(1) |  |  |
| `physic_plan_detail_chk_ptt` | char(1) |  |  |
| `physic_plan_detail_chk_tm` | char(1) |  |  |
| `physic_stamp_order_ipd_id` | int(11) | MUL |  |
| `dx_guid` | varchar(38) |  |  |
| `physic_plan_detail_chk_rec` | char(1) |  |  |
| `physic_diagnosis_type_id` | int(11) | MUL |  |
| `doctor` | varchar(15) |  |  |
| `tool_start_date` | date |  |  |
| `tool_end_date` | date |  |  |
| `tool_count` | int(11) |  |  |
| `tool_doctor` | char(6) |  |  |
| `spclty` | varchar(150) |  |  |
| `physic_plan_detail_begin_date` | date |  |  |
| `physic_plan_detail_end_date` | date |  |  |
| `physic_plan_detail_num` | int(11) |  |  |
| `physic_plan_doctor_list_text` | text |  |  |
| `physic_plan_detail_chk_price` | char(1) |  |  |
| `physic_plan_detail_note` | varchar(250) |  |  |
| `physic_disease_code` | varchar(10) |  |  |

---

### physic_plan_doctor

* แถว ~104,630 · ข้อมูลล่าสุด (physic_plan_doctor_lastupdate) 28 ธ.ค. 2569
* Index: (physic_plan_detail_id) · (physic_doctor_position_id) · (physic_plan_doctor_lastupdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_plan_doctor_id` | int(11) NOT NULL | PRI |  |
| `physic_plan_detail_id` | int(11) | MUL |  |
| `physic_plan_doctor_code` | varchar(6) |  |  |
| `physic_plan_doctor_staff` | varchar(255) |  |  |
| `physic_plan_doctor_lastupdate` | datetime | MUL |  |
| `physic_doctor_position_id` | int(11) | MUL |  |

---

### physic_plan_ipd_detail

* แถว ~1,015 · ข้อมูลล่าสุด (physic_plan_ipd_detail_begin) 23 ธ.ค. 2569
* Index: (physic_plan_id) · (physic_consult_for_id) · (physic_items_id) · (physic_plan_ipd_detail_begin) · (physic_plan_ipd_detail_end) · (physic_plan_ipd_detail_qty)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_plan_ipd_detail_id` | int(11) NOT NULL | PRI |  |
| `physic_plan_id` | int(11) | MUL |  |
| `physic_items_id` | int(11) | MUL |  |
| `physic_plan_ipd_detail_qty` | int(11) | MUL |  |
| `physic_plan_ipd_detail_begin` | date | MUL |  |
| `physic_plan_ipd_detail_end` | date | MUL |  |
| `physic_consult_for_id` | int(11) | MUL |  |
| `note` | text |  |  |
| `activity_time` | int(11) |  |  |
| `physic_body_position_id` | int(11) |  |  |

---

### physic_planing

* แถว ~6,627 · ข้อมูลล่าสุด (physic_planing_begin_date) 28 ธ.ค. 2569
* Index: (physic_planing_begin_date) · (physic_planing_count) · (physic_planing_end_date) · (physic_planing_items_id) · (physic_planing_items_name) · (physic_planing_lastupdate) · (physic_planing_last_date) · (physic_planing_status_id) · (physic_planing_stop_date) · (physic_planing_use_count) · (physic_register_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_planing_id` | int(11) NOT NULL | PRI |  |
| `physic_register_id` | int(11) | MUL |  |
| `physic_planing_items_id` | int(11) | MUL |  |
| `physic_planing_items_name` | varchar(255) | MUL |  |
| `physic_planing_detail` | varchar(255) |  |  |
| `physic_planing_begin_date` | date | MUL |  |
| `physic_planing_end_date` | date | MUL |  |
| `physic_planing_status` | char(1) |  |  |
| `physic_planing_last_date` | date | MUL |  |
| `physic_planing_staff` | varchar(255) |  |  |
| `physic_planing_lastupdate` | datetime | MUL |  |
| `physic_planing_count` | int(11) | MUL |  |
| `physic_planing_use_count` | int(11) | MUL |  |
| `physic_planing_status_id` | int(11) | MUL |  |
| `physic_planing_stop_date` | date | MUL |  |
| `physic_planing_stop_comment` | varchar(255) |  |  |

---

### physic_register

* แถว ~14,557 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraHosxpService.php`
* Index: (an) · (hn) · (physic_dch_status_id) · (physic_status_id) · (physic_type_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `physic_register_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `physic_register_date` | date |  |  |
| `physic_type_id` | int(11) | MUL |  |
| `physic_status_id` | int(11) | MUL |  |
| `physic_register_dch_date` | date |  |  |
| `physic_dch_status_id` | int(11) | MUL |  |
| `physic_register_doctor` | varchar(6) |  |  |
| `physic_register_doctor_etn` | int(11) |  |  |
| `physic_register_cc` | text |  |  |
| `physic_register_consult_pt` | text |  |  |
| `physic_register_staff` | varchar(255) |  |  |
| `physic_register_lastupdate` | datetime |  |  |
| `physic_register_time` | time |  |  |
| `physic_register_depcode` | char(3) |  |  |
| `physic_register_doctor_pt` | varchar(6) |  |  |
| `physic_register_note` | text |  |  |
| `physic_register_doctor_etn1` | char(1) |  |  |
| `physic_register_doctor_etn2` | char(1) |  |  |
| `physic_group_id` | int(11) |  |  |
| `physic_register_doctor_ot` | varchar(6) |  |  |
| `physic_register_doctor_po` | varchar(6) |  |  |
| `care_frequency_per_week` | int(11) |  |  |
| `care_duration_weeks` | int(11) |  |  |
| `reeval_due_date` | date |  |  |
| `home_program_text` | text |  |  |
| `referral_datetime` | datetime |  |  |
| `care_consent_flag` | char(1) |  |  |
| `care_consent_date` | date |  |  |
| `care_consent_doctor` | varchar(15) |  |  |
| `care_consent_person` | varchar(150) |  |  |
| `care_consent_staff` | varchar(25) |  |  |
| `care_consent_datetime` | datetime |  |  |

---

### provis_instype

* แถว ~139 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HosxpSettingController.php`
* Index: UNIQUE (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | char(2) NOT NULL | PRI |  |
| `name` | varchar(150) | UNI |  |
| `hos_guid` | varchar(38) |  |  |
| `pttype_std_code` | char(5) |  |  |

---

### provis_typedis

* แถว ~12 · 🫏 hosxp
* Index: UNIQUE (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | varchar(2) NOT NULL | PRI |  |
| `name` | varchar(150) | UNI |  |
| `hos_guid` | varchar(38) |  |  |

---

### pttype

* แถว ~167 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`, `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/HosxpSettingController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/LabController.php` และอีก 8 ไฟล์
* Index: (isuse) · (hipdata_code) · (nhso_code) · (nhso_subinscl) · (pcode) · (pttype_guid) · (pttype_spp_id) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `pttype` | char(2) NOT NULL | PRI |  |
| `name` | varchar(250) | MUL |  |
| `editmask` | varchar(100) |  |  |
| `isuse` | char(1) | MUL |  |
| `pcode` | char(2) | MUL |  |
| `requirecode` | char(1) |  |  |
| `doctor_fee` | char(1) |  |  |
| `fee_code` | varchar(7) |  |  |
| `discount` | int(11) |  |  |
| `contract` | char(1) |  |  |
| `paidst` | char(2) |  |  |
| `in_region` | char(1) |  |  |
| `uc` | char(1) |  |  |
| `require_hcode` | char(1) |  |  |
| `oldcode` | varchar(5) |  |  |
| `fee_code2` | varchar(7) |  |  |
| `price_type` | int(11) |  |  |
| `debtor` | char(1) |  |  |
| `noexpire` | char(1) |  |  |
| `hipdata_code` | varchar(6) | MUL |  |
| `min_age` | int(11) |  |  |
| `max_age` | int(11) |  |  |
| `bill_sss` | char(1) |  |  |
| `bill_type` | int(11) |  |  |
| `hipdata_pttype` | char(3) |  |  |
| `use_contract_id` | char(1) |  |  |
| `yearly_charge` | char(1) |  |  |
| `yearly_charge_icode1` | varchar(7) |  |  |
| `yearly_charge_icode2` | varchar(7) |  |  |
| `region_type` | int(11) |  |  |
| `pttype_group1` | char(3) |  |  |
| `pttype_group2` | char(3) |  |  |
| `pttype_guid` | varchar(38) | MUL |  |
| `max_debt_money` | double(15,3) |  |  |
| `allow_finance_edit` | char(1) |  |  |
| `print_csmb_statement` | char(1) |  |  |
| `pttype_information` | longtext |  |  |
| `fee_code_paidst` | char(2) |  |  |
| `fee_code2_paidst` | char(2) |  |  |
| `debt_due_day` | int(11) |  |  |
| `rx_pay_debit_tr` | char(1) |  |  |
| `separate_rcpno` | char(1) |  |  |
| `rcp_bookno` | int(11) |  |  |
| `separate_debt_id` | char(1) |  |  |
| `admit_fee_code` | varchar(7) |  |  |
| `use_package` | char(1) |  |  |
| `charge_df_perday` | char(1) |  |  |
| `nhso_code` | char(2) | MUL |  |
| `ipd_hour_cut` | int(11) |  |  |
| `pttype_spp_id` | int(11) | MUL |  |
| `print_presc_ned` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `sks_benefit_plan_type_id` | int(11) |  |  |
| `pttype_std_code` | char(4) |  |  |
| `export_eclaim` | char(1) |  |  |
| `round_money` | char(1) |  |  |
| `pttype_price_policy_type_id` | int(11) |  |  |
| `emp_privilege` | char(1) |  |  |
| `is_pttype_plan` | char(1) |  |  |
| `finance_round_money` | char(1) |  |  |
| `emp_financial` | char(1) |  |  |
| `pttype_price_group_id` | int(11) |  |  |
| `calc_discount` | char(1) |  |  |
| `debt_finance_limit` | double(15,3) |  |  |
| `debt_finance_pttype` | char(2) |  |  |
| `opbkk_type_code` | varchar(2) |  |  |
| `ipd_bedcharge_24` | char(1) |  |  |
| `nhso_subinscl` | varchar(3) | MUL |  |
| `grouper_version` | int(11) |  |  |
| `pttype_eclaim_id` | varchar(2) |  |  |
| `rx_queue_group_id` | int(11) |  |  |
| `inc_round_money` | char(1) |  |  |
| `hospmain_list` | varchar(100) |  |  |
| `grouper_release` | varchar(5) |  |  |
| `check_nhso_auth` | char(1) |  |  |
| `pttype_upp_type_id` | int(11) |  |  |
| `default_request_funds` | char(1) |  |  |
| `force_check_ed` | char(1) |  |  |
| `force_check_ed_days` | int(11) |  |  |

---

### pttype_items_price

* แถว ~2,249 · 🫏 hosxp
* Index: (items_table_name) · (items_table_name, items_table_code, pttype_department_id, pttype_price_policy_type_id, pttype_price_group_id) · (items_table_code, items_table_name, pttype_department_id, pttype_price_group_id, pttype_price_policy_type_id) · (pttype_price_policy_type_id) · UNIQUE (items_table_name, items_table_code, pttype_department_id, pttype_price_policy_type_id, pttype) · UNIQUE (items_table_code, items_table_name, pttype, pttype_department_id, pttype_price_policy_type_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `pttype_items_price_id` | int(11) NOT NULL | PRI |  |
| `items_table_name` | varchar(50) | MUL |  |
| `pttype_price_policy_type_id` | int(11) | MUL |  |
| `pttype_department_id` | int(11) |  |  |
| `paidst` | char(2) |  |  |
| `price` | double(15,3) |  |  |
| `items_name_ref` | varchar(200) |  |  |
| `items_table_code` | varchar(100) | MUL |  |
| `items_table_code_int` | int(11) |  |  |
| `income` | char(2) |  |  |
| `pttype_items_paid_type_id` | int(11) |  |  |
| `pttype` | char(2) |  |  |
| `discount_percent` | double(15,3) |  |  |
| `check_doctor_type` | char(1) |  |  |
| `inv_price_update` | char(1) |  |  |
| `pttype_price_group_id` | int(11) |  |  |

---

### pttype_price_group

* แถว ~6 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/HosxpSettingController.php`
* Index: UNIQUE (pttype_price_group_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `pttype_price_group_id` | int(11) NOT NULL | PRI |  |
| `pttype_price_group_name` | varchar(200) | UNI |  |

---

### rad_doctor_confirm

* แถว ~64 · ข้อมูลล่าสุด (confirm_datetime) 27 ธ.ค. 2569
* Index: (an) · (confirm_datetime) · (hn) · UNIQUE (opi_guid) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `rad_doctor_confirm_id` | int(11) NOT NULL | PRI |  |
| `opi_guid` | varchar(38) | UNI |  |
| `icode` | char(7) |  |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `doctor_code` | varchar(15) |  |  |
| `confirm_datetime` | datetime | MUL |  |
| `confirm_status` | char(1) |  |  |
| `order_source` | varchar(20) |  |  |
| `rad_request_list_id` | int(11) |  |  |

---

### rcpt_arrear

* แถว ~3,847 · ข้อมูลล่าสุด (arrear_date) 2 ก.ย. 2563 · 🫏 hosxp
* Index: (an) · (hn) · (hos_guid) · (arrear_date) · (vn) · (pt_type)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `arrear_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `arrear_date` | date | MUL |  |
| `arrear_time` | time |  |  |
| `amount` | double(15,3) |  |  |
| `staff` | varchar(25) |  |  |
| `rcpno` | varchar(50) |  |  |
| `finance_number` | varchar(50) |  |  |
| `paid` | char(1) |  |  |
| `pt_type` | char(3) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `receive_money_date` | date |  |  |
| `receive_money_time` | time |  |  |
| `receive_money_staff` | varchar(50) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `an` | varchar(9) | MUL |  |

---

### rcpt_debt

* แถว ~298,894 · ข้อมูลล่าสุด (debt_date) 28 ธ.ค. 2569 · 🫏 hosxp
* Index: (ar_status, debt_date) · (debt_date) · (debt_date, pttype) · (debt_date, pttype, ar_transfer) · (ar_transfer, debt_date, pttype) · (debt_date, pttype) · (debt_doc_id) · (finance_number) · (hn) · (hos_guid) · (debt_date_time) · (vn) · (staff)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `debt_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `debt_date` | date | MUL |  |
| `debt_time` | time |  |  |
| `staff` | varchar(25) | MUL |  |
| `amount` | double(15,3) |  |  |
| `paid` | char(1) |  |  |
| `pt_type` | char(3) |  |  |
| `computer` | varchar(25) |  |  |
| `finance_number` | varchar(7) | MUL |  |
| `pttype` | char(2) |  |  |
| `discount_amount` | double(15,3) |  |  |
| `total_amount` | double(15,3) |  |  |
| `debt_date_time` | datetime | MUL |  |
| `ar_transfer` | char(1) | MUL |  |
| `ar_transfer_datetime` | datetime |  |  |
| `ar_transfer_staff` | varchar(25) |  |  |
| `remark` | varchar(50) |  |  |
| `debt_doc_id` | varchar(50) | MUL |  |
| `hos_guid` | varchar(38) | MUL |  |
| `department` | char(3) |  |  |
| `status` | varchar(10) |  |  |
| `sss_approval_code` | varchar(50) |  |  |
| `sss_inv_no` | varchar(10) |  |  |
| `sss_amount` | double(15,3) |  |  |
| `special_discount_amount` | double(15,3) |  |  |
| `edc_code` | varchar(5) |  |  |
| `claim_status` | char(1) |  |  |
| `claim_ref_code` | varchar(100) |  |  |
| `ofc_paid_amount` | double(15,3) |  |  |
| `sss_void_approval_code` | varchar(50) |  |  |
| `sss_void_datetime` | datetime |  |  |
| `special_discount_reason` | varchar(250) |  |  |
| `special_discount_approve_staff_code` | varchar(15) |  |  |
| `ar_status` | varchar(10) | MUL |  |
| `paid_amount` | decimal(15,2) |  |  |
| `adjust_amount` | decimal(15,2) |  |  |
| `writeoff_amount` | decimal(15,2) |  |  |
| `balance_amount` | decimal(15,2) |  |  |
| `last_txn_datetime` | datetime |  |  |
| `due_date` | date |  |  |

---

### rcpt_debt_edc_void

* แถว ~27 · ข้อมูลล่าสุด (defer_datetime) 25 ธ.ค. 2569
* Index: (debt_id) · (defer_datetime) · UNIQUE (hos_guid) · (vn) · (void_status)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `rcpt_debt_edc_void_id` | int(11) NOT NULL | PRI |  |
| `debt_id` | int(11) NOT NULL | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `hn` | varchar(9) |  |  |
| `approval_code` | varchar(50) |  |  |
| `inv_no` | varchar(10) |  |  |
| `edc_amount` | double(15,3) |  |  |
| `void_status` | char(1) | MUL |  |
| `defer_why` | varchar(10) |  |  |
| `defer_staff` | varchar(50) |  |  |
| `defer_datetime` | datetime | MUL |  |
| `defer_computer` | varchar(100) |  |  |
| `defer_reason` | varchar(250) |  |  |
| `close_staff` | varchar(50) |  |  |
| `close_datetime` | datetime |  |  |
| `close_computer` | varchar(100) |  |  |
| `void_ref` | varchar(40) |  |  |
| `void_approval_code` | varchar(50) |  |  |
| `close_note` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | UNI |  |

---

### rcpt_print

* แถว ~271,067 · ข้อมูลล่าสุด (bill_date_time) 28 ธ.ค. 2569 · 🫏 hosxp
* Index: (hn) · (bill_number) · (bill_date) · (bill_date_time) · (book_number) · (credit_card_id) · (rcpt_deposit_type_id) · (finance_pay_type_id) · (hos_guid) · (hos_guid_ext) · (kiosk_ref_no) · (pttype) · (finance_shift_id) · (rcpt_print_trans_head_id) · (user, bill_date_time) · (bill_date_time, user) · UNIQUE (rcpno) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `finance_number` | varchar(7) NOT NULL | PRI |  |
| `rcpno` | varchar(20) | UNI |  |
| `bill_amount` | double(12,3) |  |  |
| `bill_date_time` | datetime | MUL |  |
| `user` | varchar(15) | MUL |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `status` | varchar(5) |  |  |
| `department` | char(3) |  |  |
| `pttype` | char(2) | MUL |  |
| `remain_money` | double(15,3) |  |  |
| `computer` | varchar(25) |  |  |
| `credit_card` | char(1) |  |  |
| `discount` | double(15,3) |  |  |
| `book_number` | int(11) | MUL |  |
| `bill_number` | int(11) | MUL |  |
| `account_confirm` | char(1) |  |  |
| `total_amount` | double(15,3) |  |  |
| `manual_discount` | double(15,3) |  |  |
| `finance_pay_type_id` | int(11) | MUL |  |
| `credit_card_amount` | double(15,3) |  |  |
| `credit_card_id` | int(11) | MUL |  |
| `credit_card_no` | varchar(50) |  |  |
| `credit_card_owner` | varchar(200) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `credit_transfer` | char(1) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `bill_date` | date | MUL |  |
| `bill_staff` | varchar(50) |  |  |
| `cash_amount` | double(15,3) |  |  |
| `deposit_debit_amount` | double(15,3) |  |  |
| `receive_cash_amount` | double(15,3) |  |  |
| `money_transmit` | char(1) |  |  |
| `officer_id` | int(11) |  |  |
| `rcpt_print_trans_head_id` | int(11) | MUL |  |
| `bill_time` | time |  |  |
| `coupon_amount` | double(15,3) |  |  |
| `coupon_no` | varchar(50) |  |  |
| `special_discount_amount` | double(15,3) |  |  |
| `kiosk_pay` | char(1) |  |  |
| `kiosk_ref_no` | varchar(50) | MUL |  |
| `change_money` | double(15,2) |  |  |
| `hospital_department_id` | int(11) |  |  |
| `qr_amount` | double(15,3) |  |  |
| `qr_ref_code` | varchar(200) |  |  |
| `rcpt_deposit_type_id` | int(11) | MUL |  |
| `ktb_hw_amount` | double(15,2) |  |  |
| `print_count` | int(11) |  |  |
| `last_print_datetime` | datetime |  |  |
| `cancel_of_finance_number` | varchar(7) |  |  |
| `finance_shift_id` | int(11) | MUL |  |

---

### rcpt_print_detail

* แถว ~458,887 · 🫏 hosxp
* Index: (finance_number) · (income) · (finance_number, income) · (hos_guid) · (hos_guid_ext) · (rcpno) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `finance_number` | varchar(7) NOT NULL | PRI |  |
| `rcpno` | varchar(20) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `income` | char(2) NOT NULL | PRI |  |
| `paidst` | char(2) NOT NULL | PRI |  |
| `rcptamt` | double(15,3) |  |  |
| `discount` | double(15,3) |  |  |
| `total_amount` | double(15,3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `special_discount` | double(15,3) |  |  |

---

### rdu_alert_log

* แถว ~1,262 · ข้อมูลล่าสุด (alert_datetime) 28 ธ.ค. 2569
* Index: (alert_datetime) · (an) · (hn, alert_datetime) · UNIQUE (hos_guid) · (opi_guid) · (rule_code) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `rdu_alert_log_id` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vn` | varchar(13) | MUL |  |
| `an` | varchar(9) | MUL |  |
| `icode` | varchar(7) |  |  |
| `drug_name` | varchar(250) |  |  |
| `atc_code` | varchar(10) |  |  |
| `atc_source` | varchar(10) |  |  |
| `opi_guid` | varchar(38) | MUL |  |
| `rule_code` | varchar(30) | MUL |  |
| `rule_kind` | varchar(20) |  |  |
| `rule_group` | varchar(20) |  |  |
| `alert_level` | varchar(10) |  |  |
| `care_setting` | varchar(10) |  |  |
| `order_source` | varchar(20) |  |  |
| `other_icode` | varchar(7) |  |  |
| `other_name` | varchar(250) |  |  |
| `other_atc_code` | varchar(10) |  |  |
| `evidence_text` | varchar(500) |  |  |
| `message_text` | text |  |  |
| `trigger_value` | varchar(50) |  |  |
| `action` | varchar(10) |  |  |
| `reason_code` | varchar(10) |  |  |
| `reason_text` | varchar(250) |  |  |
| `doctor` | varchar(10) |  |  |
| `staff` | varchar(25) |  |  |
| `depcode` | char(3) |  |  |
| `spclty` | char(2) |  |  |
| `ward` | varchar(4) |  |  |
| `alert_datetime` | datetime | MUL |  |
| `answer_datetime` | datetime |  |  |
| `response_ms` | int(11) |  |  |
| `verify_staff` | varchar(25) |  |  |
| `verify_datetime` | datetime |  |  |
| `verify_result` | varchar(20) |  |  |
| `verify_note` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | UNI |  |

---

### rdu_medrec_task

* แถว ~133 · ข้อมูลล่าสุด (created_datetime) 28 ธ.ค. 2569
* Index: UNIQUE (an) · (created_datetime) · UNIQUE (hos_guid) · (task_status)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `rdu_medrec_task_id` | int(11) NOT NULL | PRI |  |
| `an` | varchar(9) NOT NULL | UNI |  |
| `hn` | varchar(9) |  |  |
| `ward` | varchar(4) |  |  |
| `trigger_kind` | varchar(10) |  |  |
| `drug_count` | int(11) |  |  |
| `patient_age` | int(11) |  |  |
| `task_status` | varchar(10) | MUL |  |
| `created_datetime` | datetime | MUL |  |
| `created_by` | varchar(25) |  |  |
| `done_datetime` | datetime |  |  |
| `done_by` | varchar(25) |  |  |
| `med_recon_id` | int(11) |  |  |
| `note` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | UNI |  |

---

### refer_interhosp_event

* แถว ~97 · ข้อมูลล่าสุด (received_datetime) 28 ธ.ค. 2569
* Index: (dedupe_key) · (received_datetime) · (event_direction, send_state)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `refer_interhosp_event_id` | int(11) NOT NULL | PRI |  |
| `received_datetime` | datetime | MUL |  |
| `from_hospcode` | varchar(9) |  |  |
| `from_hospital_name` | varchar(120) |  |  |
| `to_hospcode` | varchar(9) |  |  |
| `event_code` | varchar(15) |  |  |
| `urgency_level` | int(11) |  |  |
| `event_datetime` | datetime |  |  |
| `refer_key` | varchar(60) |  |  |
| `refer_key_type` | varchar(10) |  |  |
| `owner_hospcode` | varchar(9) |  |  |
| `match_kind` | char(1) |  |  |
| `match_ref` | varchar(20) |  |  |
| `read_flag` | char(1) |  |  |
| `read_datetime` | datetime |  |  |
| `dedupe_key` | varchar(100) | MUL |  |
| `event_direction` | char(1) | MUL |  |
| `send_state` | char(1) |  |  |
| `send_claim` | varchar(60) |  |  |
| `send_datetime` | datetime |  |  |

---

### referin

* แถว ~1,628 · ข้อมูลล่าสุด (refer_date) 23 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Http/Controllers/Hosxp/LrController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/ReferController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Http/Controllers/MophNotify/ServiceController.php`
* Index: (back_refer_referout_id) · (docno) · (hos_guid) · (hn) · (hospcode) · (refer_date) · (referin_id) · (referin_number) · (referout_number) · (refer_hospcode) · (refer_point) · (rfrcs)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `rfrcs` | char(1) | MUL |  |
| `refer_date` | date | MUL |  |
| `hospcode` | varchar(9) | MUL |  |
| `date_in` | date |  |  |
| `clinic` | char(3) |  |  |
| `hn` | varchar(9) | MUL |  |
| `icd10` | varchar(7) |  |  |
| `refer_type` | tinyint(4) |  |  |
| `docno` | varchar(50) | MUL |  |
| `depcode` | char(3) |  |  |
| `refer_point` | varchar(10) | MUL |  |
| `staff` | varchar(50) |  |  |
| `confirm_date` | date |  |  |
| `pre_diagnosis` | varchar(200) |  |  |
| `ac_type` | char(1) |  |  |
| `claim_code` | varchar(20) |  |  |
| `ac_ae` | char(1) |  |  |
| `ac_emtype` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `has_expire_date` | char(1) |  |  |
| `expire_date` | date |  |  |
| `f43_causein_id` | int(11) |  |  |
| `refer_hospcode` | varchar(9) | MUL |  |
| `referin_number` | varchar(100) | MUL |  |
| `referout_number` | varchar(100) | MUL |  |
| `referin_id` | int(11) | MUL |  |
| `refer_time` | time |  |  |
| `refer_begin_time` | time |  |  |
| `refer_end_time` | time |  |  |
| `refer_process_time_hour` | int(11) |  |  |
| `refer_process_time_minute` | int(11) |  |  |
| `refer_response_type_id` | int(11) |  |  |
| `refer_doctor_name` | varchar(100) |  |  |
| `refer_diag` | varchar(250) |  |  |
| `cloud_refer_cause_text` | varchar(100) |  |  |
| `cloud_rfrcs_text` | varchar(100) |  |  |
| `refer_state_code` | varchar(20) |  |  |
| `refer_state_datetime` | datetime |  |  |
| `back_refer_referout_id` | int(11) | MUL |  |
| `reply_due_date` | date |  |  |

---

### referout

* แถว ~69,765 · ข้อมูลล่าสุด (refer_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Backoffice/IncidentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/IpdController.php`, `Http/Controllers/Hosxp/LrController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/ReferController.php` และอีก 2 ไฟล์
* Index: (back_referin_vn) · (cancel_status, refer_date) · (cloud_refer_number) · (hn) · (hospcode) · (hos_guid) · (refer_cause) · (refer_date) · (refer_hospcode) · (refer_number) · (refer_point) · (refer_state_code, refer_date) · (update_moph_phr) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `referout_id` | int(11) NOT NULL | PRI |  |
| `vn` | varchar(13) | MUL |  |
| `rfrcs` | char(1) |  |  |
| `refer_date` | date | MUL |  |
| `hospcode` | varchar(9) | MUL |  |
| `refer_type` | tinyint(4) |  |  |
| `refer_cause` | tinyint(4) | MUL |  |
| `refer_number` | varchar(10) | MUL |  |
| `doctor` | varchar(15) |  |  |
| `clinic` | char(3) |  |  |
| `refer_point` | varchar(10) | MUL |  |
| `refercheck1` | char(1) |  |  |
| `refercheck2` | char(1) |  |  |
| `refercheck3` | char(1) |  |  |
| `refercheck4` | char(1) |  |  |
| `refercheck2_date` | date |  |  |
| `refercheck3_text` | varchar(150) |  |  |
| `refercheck4_text` | varchar(150) |  |  |
| `department` | char(3) |  |  |
| `refer_time` | time |  |  |
| `hn` | varchar(9) | MUL |  |
| `pttype` | char(2) |  |  |
| `pre_diagnosis` | varchar(200) |  |  |
| `pmh` | text |  |  |
| `hpi` | text |  |  |
| `lab_text` | text |  |  |
| `treatment_text` | text |  |  |
| `other_text` | text |  |  |
| `pdx` | varchar(7) |  |  |
| `docno` | varchar(25) |  |  |
| `depcode` | char(3) |  |  |
| `confirm_date` | date |  |  |
| `confirm_text` | text |  |  |
| `confirm_diagnosis` | varchar(7) |  |  |
| `dest_hospital_department` | varchar(250) |  |  |
| `spclty` | char(2) |  |  |
| `with_nurse` | char(1) |  |  |
| `with_ambulance` | char(1) |  |  |
| `due_date` | date |  |  |
| `referout_status_id` | int(11) |  |  |
| `referout_transfer_hospcode` | varchar(9) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `refer_begin_time` | datetime |  |  |
| `refer_end_time` | datetime |  |  |
| `refer_process_time_hour` | int(11) |  |  |
| `refer_process_time_minute` | int(11) |  |  |
| `refer_response_type_id` | int(11) |  |  |
| `SENTTONET` | varchar(5) |  |  |
| `RFO_SENT` | varchar(30) |  |  |
| `refer_hospcode` | varchar(9) | MUL |  |
| `expire_date` | date |  |  |
| `dest_hospcode_instruction_text` | text |  |  |
| `refer_write_staff` | varchar(25) |  |  |
| `refer_in_province` | char(1) |  |  |
| `refer_in_region` | char(1) |  |  |
| `refer_response_text` | text |  |  |
| `vstdate` | date |  |  |
| `i_refer_number` | varchar(25) |  |  |
| `diagnosis_text` | text |  |  |
| `cloud_refer_number` | varchar(25) | MUL |  |
| `ptstatus_text` | text |  |  |
| `referout_type_id` | int(11) |  |  |
| `referout_emergency_type_id` | int(11) |  |  |
| `referout_sp_type_id` | int(11) |  |  |
| `request_text` | text |  |  |
| `car_registration_no` | varchar(15) |  |  |
| `refer_acuity_type_id` | int(11) |  |  |
| `update_datetime` | datetime |  |  |
| `accept_point` | varchar(10) |  |  |
| `with_doctor` | char(1) |  |  |
| `issue_digital_certificate` | char(1) |  |  |
| `service_request_sct_code` | varchar(15) |  |  |
| `service_request_sct_name` | varchar(100) |  |  |
| `update_moph_phr` | char(1) | MUL |  |
| `doctor_cert_id` | int(11) |  |  |
| `issued_digital_cert` | char(1) |  |  |
| `moph_refer_expire_type_id` | int(11) |  |  |
| `issued_moph_refer` | char(1) |  |  |
| `cancel_status` | char(1) | MUL |  |
| `cancel_datetime` | datetime |  |  |
| `cancel_staff` | varchar(25) |  |  |
| `cancel_reason` | varchar(500) |  |  |
| `last_send_status` | char(1) |  |  |
| `last_send_datetime` | datetime |  |  |
| `refer_state_code` | varchar(20) | MUL |  |
| `refer_state_datetime` | datetime |  |  |
| `consent_status` | char(1) |  |  |
| `consent_by` | char(1) |  |  |
| `consent_datetime` | datetime |  |  |
| `consent_note` | varchar(500) |  |  |
| `reply_received_datetime` | datetime |  |  |
| `reply_status_id` | int(11) |  |  |
| `reply_source` | char(1) |  |  |
| `reply_text` | text |  |  |
| `back_referin_vn` | varchar(13) | MUL |  |

---

### religion

* แถว ~11 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `religion` | char(2) NOT NULL | PRI |  |
| `name` | varchar(40) | MUL |  |
| `nhso_code` | varchar(10) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### roomno

* แถว ~50 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/MophNotify/ServiceController.php`
* Index: (an) · (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `roomno` | varchar(4) NOT NULL | PRI |  |
| `name` | varchar(150) |  |  |
| `ward` | varchar(4) |  |  |
| `spclty` | char(2) |  |  |
| `an` | varchar(9) | MUL |  |
| `display_number` | int(11) |  |  |
| `roomtype` | int(11) |  |  |
| `room_status_type_id` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `lock_reserve` | char(1) |  |  |
| `export_code` | varchar(20) |  |  |
| `gender_rule` | char(1) |  |  |
| `isolation_capable` | char(1) |  |  |

---

### rpt_504_code

* แถว ~36 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/PcuController.php`, `Http/Controllers/Hosxp/StatsController.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(11) NOT NULL | PRI |  |
| `code1` | varchar(10) NOT NULL | PRI |  |
| `code2` | varchar(10) NOT NULL | PRI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### rpt_504_name

* แถว ~21 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/DeathController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/PcuController.php`, `Http/Controllers/Hosxp/StatsController.php`, `Services/AopodService.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(11) NOT NULL | PRI |  |
| `name1` | varchar(250) |  |  |
| `name2` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `icd10` | varchar(10) |  |  |

---

### rpt_505_code

* แถว ~112 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StatsController.php`
* Index: (hos_guid) · (hos_guid_ext)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(11) NOT NULL | PRI |  |
| `code1` | varchar(10) NOT NULL | PRI |  |
| `code2` | varchar(10) NOT NULL | PRI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### rpt_505_name

* แถว ~75 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StatsController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `id` | int(11) NOT NULL | PRI |  |
| `name1` | varchar(250) |  |  |
| `name2` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### rx_stat

* แถว ~425,728 · ข้อมูลล่าสุด (rx_stat_date) 28 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (rx_stat_date)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(12) NOT NULL | PRI |  |
| `review_staff` | varchar(50) |  |  |
| `review_start_datetime` | datetime |  |  |
| `review_finish_datetime` | datetime |  |  |
| `rx_stat_date` | date | MUL |  |
| `review_computer` | varchar(50) |  |  |
| `dispense_staff` | varchar(50) |  |  |
| `dispense_computer` | varchar(50) |  |  |
| `dispense_datetime` | datetime |  |  |
| `time_use_second` | int(11) |  |  |

---

### s_drugitems

* แถว ~4,067 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (access_level) · (hos_guid_ext) · (icode_guid) · (name) · (name, strength, units) · (strength, units, name) · (is_medication, istatus, name, icode) · (icode, name, istatus, is_medication) · (istatus)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `icode` | varchar(7) NOT NULL | PRI |  |
| `name` | varchar(200) | MUL |  |
| `strength` | varchar(50) | MUL |  |
| `units` | varchar(50) |  |  |
| `dosageform` | varchar(100) |  |  |
| `drugnote` | varchar(150) |  |  |
| `use_right` | char(1) |  |  |
| `must_paid` | char(1) |  |  |
| `istatus` | char(1) | MUL |  |
| `access_level` | int(11) | MUL |  |
| `paidst` | char(2) |  |  |
| `displaycolor` | int(11) |  |  |
| `price_lock` | char(1) |  |  |
| `icode_guid` | varchar(38) | MUL |  |
| `ename` | varchar(150) |  |  |
| `cost` | double(15,3) |  |  |
| `income` | char(2) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `is_medication` | char(1) | MUL |  |
| `use_paidst` | char(1) |  |  |
| `is_medsupply` | char(1) |  |  |
| `sub_income` | varchar(3) |  |  |
| `oldcode` | varchar(15) |  |  |
| `highcost` | varchar(1) |  |  |
| `billcode` | varchar(10) |  |  |
| `billnumber` | varchar(15) |  |  |
| `nhso_adp_type_id` | int(11) |  |  |
| `nhso_adp_code` | varchar(15) |  |  |
| `unitprice` | double(15,3) |  |  |
| `tpu_code_list` | varchar(200) |  |  |
| `displaycolor_focus` | int(11) |  |  |
| `drugaccount` | varchar(2) |  |  |
| `sks_drug_code` | varchar(25) |  |  |
| `sks_product_category_id` | int(11) |  |  |
| `drugcategory` | varchar(150) |  |  |
| `sks_dfs_code` | varchar(50) |  |  |

---

### service_time

* แถว ~1,772,013 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569
* Index: (hn) · (hos_guid) · (rx_time_type) · (vstdate)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `vstdate` | date | MUL |  |
| `vsttime` | time |  |  |
| `service1` | time |  |  |
| `service2` | time |  |  |
| `service3` | time |  |  |
| `service4` | time |  |  |
| `service5` | time |  |  |
| `service6` | time |  |  |
| `service7` | time |  |  |
| `service8` | time |  |  |
| `staff` | varchar(20) |  |  |
| `service9` | time |  |  |
| `service10` | time |  |  |
| `rx_time_type` | char(2) | MUL |  |
| `service11` | time |  |  |
| `service12` | time |  |  |
| `service13` | time |  |  |
| `service14` | time |  |  |
| `service15` | time |  |  |
| `service16` | time |  |  |
| `service17` | time |  |  |
| `service18` | time |  |  |
| `service19` | time |  |  |
| `last_send_time` | datetime |  |  |
| `service1_dep` | char(3) |  |  |
| `service2_dep` | char(3) |  |  |
| `service3_dep` | char(3) |  |  |
| `service4_dep` | char(3) |  |  |
| `service5_dep` | char(3) |  |  |
| `service6_dep` | char(3) |  |  |
| `service7_dep` | char(3) |  |  |
| `service8_dep` | char(3) |  |  |
| `service9_dep` | char(3) |  |  |
| `service10_dep` | char(3) |  |  |
| `service11_dep` | char(3) |  |  |
| `service12_dep` | char(3) |  |  |
| `service13_dep` | char(3) |  |  |
| `service14_dep` | char(3) |  |  |
| `service15_dep` | char(3) |  |  |
| `service16_dep` | char(3) |  |  |
| `service17_dep` | char(3) |  |  |
| `service18_dep` | char(3) |  |  |
| `service19_dep` | char(3) |  |  |
| `service20` | time |  |  |
| `service20_dep` | char(3) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### sex

* แถว ~2 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/NcdController.php`
* Index: (hos_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `code` | char(1) NOT NULL | PRI |  |
| `name` | varchar(10) |  |  |
| `hos_guid` | varchar(38) | MUL |  |

---

### smoking_type

* แถว ~4 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: (hos_guid) · UNIQUE (smoking_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `smoking_type_id` | int(11) NOT NULL | PRI |  |
| `smoking_type_name` | varchar(150) | UNI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `nhso_code` | char(1) |  |  |

---

### sp_use

* แถว ~300,128 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PharController.php`
* Index: (hos_guid_ext) · (oldcode) · (name1, name2, name3) · (name3, name2, name1) · (sp_use_guid) · (name1, name3, name2) · (sp_name) · (user)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `sp_use` | varchar(7) NOT NULL | PRI |  |
| `sp_name` | varchar(150) | MUL |  |
| `name1` | varchar(150) | MUL |  |
| `name2` | varchar(150) |  |  |
| `name3` | varchar(150) | MUL |  |
| `user` | varchar(15) | MUL |  |
| `sp_use_guid` | varchar(38) | MUL |  |
| `oldcode` | varchar(20) | MUL |  |
| `hos_guid` | varchar(38) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### spclty

* แถว ~29 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OperationController.php`
* Index: (oldcode) · (spclty_guid) · (spname) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `spclty` | char(2) NOT NULL | PRI |  |
| `name` | varchar(150) | MUL |  |
| `depcode` | char(3) |  |  |
| `ovstostlink` | char(2) |  |  |
| `spname` | varchar(150) | MUL |  |
| `shortname` | varchar(10) |  |  |
| `ill_visit` | char(1) |  |  |
| `spclty_guid` | varchar(38) | MUL |  |
| `no_service_charge` | char(1) |  |  |
| `no_service_charge_doctor` | char(1) |  |  |
| `oldcode` | varchar(20) | MUL |  |
| `nhso_code` | varchar(5) |  |  |
| `operation` | char(1) |  |  |
| `provis_code` | varchar(10) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `no_export_43` | char(1) |  |  |
| `display_order` | int(11) |  |  |
| `allow_online_appointment` | char(1) |  |  |
| `active_status` | char(1) |  |  |
| `service_charge_keep_icode` | varchar(250) |  |  |

---

### surveil_member

* แถว ~30,648 · ข้อมูลล่าสุด (last_update) 27 ธ.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/StatsController.php`
* Index: (data_sync) · (last_update) · (sv_guid) · (pdx) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `sv_number` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) |  |  |
| `vn` | varchar(13) | MUL |  |
| `code506` | int(11) |  |  |
| 🔒 `addr` | varchar(50) |  |  |
| `moo` | char(2) |  |  |
| `chwpart` | char(2) |  |  |
| `amppart` | char(2) |  |  |
| `tmbpart` | char(2) |  |  |
| `organism` | varchar(250) |  |  |
| `complication` | varchar(250) |  |  |
| `ovstost` | char(2) |  |  |
| `death_date` | date |  |  |
| `pdx` | varchar(9) | MUL |  |
| `staff` | varchar(25) |  |  |
| `vstdate` | date |  |  |
| `begin_date` | date |  |  |
| `ptstat` | char(1) |  |  |
| `send_epidem` | char(1) |  |  |
| `department` | char(3) |  |  |
| `hospital` | int(11) |  |  |
| `hserv` | varchar(10) |  |  |
| `metropol` | int(11) |  |  |
| `report_date` | date |  |  |
| `hospcode` | varchar(9) |  |  |
| `sv_guid` | varchar(38) | MUL |  |
| `data_sync` | char(1) | MUL |  |
| 🔒 `cid` | char(13) |  |  |
| `school_class` | varchar(20) |  |  |
| `school_name` | varchar(50) |  |  |
| `intime` | char(1) |  |  |
| `epi_group_code` | char(2) |  |  |
| `house_lat` | float |  |  |
| `house_long` | float |  |  |
| 🔒 `pat_addr` | varchar(50) |  |  |
| `pat_moo` | varchar(5) |  |  |
| `pat_road` | varchar(50) |  |  |
| `pat_chwpart` | varchar(2) |  |  |
| `pat_amppart` | varchar(2) |  |  |
| `pat_tmbpart` | varchar(2) |  |  |
| `pat_death` | char(1) |  |  |
| `last_update` | datetime | MUL |  |
| `has_r507` | char(1) |  |  |
| `hos_guid` | varchar(38) |  |  |
| `hospcode_e0` | int(11) |  |  |
| `hospcode_e1` | int(11) |  |  |
| `case_refer_out` | char(1) |  |  |
| `dw_amp_approve` | char(1) |  |  |
| `dw_amp_approve_staff` | varchar(20) |  |  |
| `dw_amp_approve_date` | date |  |  |
| `provis_nation_code` | varchar(3) |  |  |
| `doctor_code` | varchar(10) |  |  |
| 🔒 `road` | varchar(100) |  |  |
| `confirm_export` | char(1) |  |  |
| `confirm_export_date` | date |  |  |
| `send_notice` | char(1) |  |  |
| `epidem_covid_cluster_type_id` | int(11) |  |  |
| `cluster_latitude` | float |  |  |
| `cluster_longitude` | float |  |  |
| `epidem_covid_cluster_id` | int(11) |  |  |
| `treated_hospital_code` | varchar(9) |  |  |
| `isolate_chwpart` | char(2) |  |  |
| `respirator_status` | char(1) |  |  |
| `send_506_prd_status` | char(1) |  |  |
| `send_506_uat_status` | char(1) |  |  |
| `response_message_506` | text |  |  |
| `send_506_datetime` | datetime |  |  |
| `cdeath` | varchar(200) |  |  |
| `diagnosis_date` | date |  |  |
| `work_place_name` | varchar(250) |  |  |
| `work_place_type_id` | int(11) |  |  |
| `work_place_chwpart` | varchar(2) |  |  |
| `work_place_amppart` | varchar(2) |  |  |
| `nationality_type_id` | int(11) |  |  |

---

### system_backup_log

* แถว ~2,268 · ข้อมูลล่าสุด (backup_datetime) 27 ธ.ค. 2569
* ใช้ใน: `Http/Controllers/MophNotify/BackupController.php`
* Index: (backup_datetime) · (backup_finish_datetime)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `backup_log_id` | int(11) NOT NULL | PRI |  |
| `backup_datetime` | datetime | MUL |  |
| `backup_computer` | varchar(50) |  |  |
| `backup_filename` | varchar(250) |  |  |
| `backup_size` | double(15,3) |  |  |
| `backup_finish_datetime` | datetime | MUL |  |
| `backup_type` | varchar(50) |  |  |
| `backup_status` | varchar(10) |  |  |
| `backup_table_count` | int(11) |  |  |
| `backup_failed_count` | int(11) |  |  |
| `backup_sha256` | varchar(64) |  |  |
| `quick_check_status` | varchar(10) |  |  |

---

### thaiaddress

* แถว ~9,997 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Smartdata/LendController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (amppart) · (chwpart) · (codetype) · (chwpart, amppart, codetype) · (chwpart, amppart, tmbpart, codetype) · (tmbpart, codetype, chwpart, amppart) · (chwpart, codetype) · (chwpart, codetype) · (hos_guid) · (hos_guid_ext) · (name) · (tmbpart)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| 🔒 `addressid` | varchar(6) NOT NULL | PRI |  |
| `name` | varchar(50) | MUL |  |
| `engname` | varchar(100) |  |  |
| `chwpart` | char(2) | MUL |  |
| `amppart` | char(2) | MUL |  |
| `tmbpart` | char(2) | MUL |  |
| `codetype` | char(1) | MUL |  |
| `pocode` | varchar(5) |  |  |
| `full_name` | varchar(250) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `hos_guid_ext` | varchar(64) | MUL |  |

---

### vaccine_screen_type

* แถว ~2 · 🫏 hosxp
* ใช้ใน: `Services/Mra/MraOpdCardService.php`
* Index: UNIQUE (vaccine_screen_type_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vaccine_screen_type_id` | int(11) NOT NULL | PRI |  |
| `vaccine_screen_type_name` | varchar(200) | UNI |  |

---

### village

* แถว ~8 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/PcuController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`
* Index: (hos_guid) · (village_code) · (village_guid)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `village_id` | int(11) NOT NULL | PRI |  |
| 🔒 `address_id` | char(6) |  |  |
| `village_moo` | varchar(10) |  |  |
| `village_name` | varchar(200) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `village_code` | varchar(10) | MUL |  |
| `latitude` | varchar(50) |  |  |
| `longitude` | varchar(50) |  |  |
| `out_region` | char(1) |  |  |
| `village_guid` | varchar(38) | MUL |  |
| `doctor_code` | varchar(9) |  |  |
| `stroke_color` | int(11) |  |  |
| `fill_color` | int(11) |  |  |
| `entry_datetime` | datetime |  |  |
| `out_region_date` | date |  |  |
| `family_count` | int(11) |  |  |
| `vaccinated_count` | int(11) |  |  |
| `vaccinated_dose_1_count` | int(11) |  |  |
| `vaccinated_dose_2_count` | int(11) |  |  |
| `vaccinated_dose_3_count` | int(11) |  |  |
| `vaccinated_dose_4_count` | int(11) |  |  |
| `vaccinated_dose_5_count` | int(11) |  |  |
| `person_count` | int(11) |  |  |
| `person_male_count` | int(11) |  |  |
| `person_female_count` | int(11) |  |  |
| `person_age_lt_12_count` | int(11) |  |  |
| `person_age_12_18_count` | int(11) |  |  |
| `person_age_19_59_count` | int(11) |  |  |
| `person_age_gte_60_count` | int(11) |  |  |
| `person_age_lt_12_vcc_count` | int(11) |  |  |
| `person_age_12_18_vcc_count` | int(11) |  |  |
| `person_age_19_59_vcc_count` | int(11) |  |  |
| `person_age_gte_60_vcc_count` | int(11) |  |  |
| `house_count` | int(11) |  |  |
| `person_death_count` | int(11) |  |  |
| `village_moo_int` | int(11) |  |  |
| `village_tambol_name` | varchar(100) |  |  |
| `person_dm_count` | int(11) |  |  |
| `person_ht_count` | int(11) |  |  |
| `doctor_code2` | varchar(15) |  |  |

---

### village_student

* แถว ~7,433 · ข้อมูลล่าสุด (last_update) 28 ธ.ค. 2569
* Index: (hos_guid) · (last_update) · (village_school_id) · UNIQUE (person_id)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `village_student_id` | int(11) NOT NULL | PRI |  |
| `village_school_id` | int(11) | MUL |  |
| `person_id` | int(11) | UNI |  |
| `village_school_class_id` | int(11) |  |  |
| `discharge` | char(1) |  |  |
| `discharge_date` | date |  |  |
| `village_school_room_id` | int(11) |  |  |
| `school_room_no` | int(11) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `out_region` | char(1) |  |  |
| `last_update` | datetime | MUL |  |
| `nutrition_level` | int(11) |  |  |
| `bmi_level` | int(11) |  |  |
| `education_year` | int(11) |  |  |

---

### visit_pttype

* แถว ~2,291,137 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`, `Http/Controllers/Hosxp/NcdController.php`, `Http/Controllers/Hosxp/OpdController.php`
* Index: (hos_guid) · (hos_guid_ext) · (pttypeno) · (pttype) · (vn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `pttype` | char(2) NOT NULL | PRI |  |
| `staff` | varchar(25) |  |  |
| `rcpt_amount` | double(15,3) |  |  |
| `debt_amount` | double(15,3) |  |  |
| `discount_amount` | double(15,3) |  |  |
| `begin_date` | date |  |  |
| `expire_date` | date |  |  |
| `hospmain` | varchar(9) |  |  |
| `hospsub` | varchar(9) |  |  |
| `pttypeno` | varchar(50) | MUL |  |
| `pttype_number` | int(11) |  |  |
| `pttype_order` | int(11) |  |  |
| `discount_percent` | double(15,3) |  |  |
| `company_id` | int(11) |  |  |
| `contract_id` | int(11) |  |  |
| `max_debt_amount` | double(15,3) |  |  |
| `paid_amount` | double(15,3) |  |  |
| `Claim_Code` | varchar(25) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `limit_hour` | int(11) |  |  |
| `check_limit_hour` | char(1) |  |  |
| `finance_clear_ok` | char(1) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
| `confirm_and_locked_datetime` | datetime |  |  |
| `confirm_and_locked` | char(1) |  |  |
| `confirm_and_locked_staff` | varchar(20) |  |  |
| `nhso_govcode` | varchar(10) |  |  |
| `nhso_govname` | varchar(200) |  |  |
| `nhso_docno` | varchar(30) |  |  |
| `nhso_ownright_pid` | varchar(13) |  |  |
| `nhso_ownright_name` | varchar(150) |  |  |
| `update_datetime` | datetime |  |  |
| `emp_privilege` | char(1) |  |  |
| `emp_id` | int(11) |  |  |
| `pttype_service_charge` | char(1) |  |  |
| `pttype_note` | text |  |  |
| `auth_code` | varchar(15) |  |  |
| `rcpno_list` | varchar(250) |  |  |
| `project_code` | varchar(10) |  |  |
| `depcode_service_charge` | char(1) |  |  |
| `request_funds` | char(1) |  |  |
| `nhso_ucae_type_code` | char(1) |  |  |

---

### vn_stat

* แถว ~2,043,622 · ข้อมูลล่าสุด (vstdate) 28 ธ.ค. 2569 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Hosxp/DentController.php`, `Http/Controllers/Hosxp/DiagnosisController.php`, `Http/Controllers/Hosxp/ErController.php`, `Http/Controllers/Hosxp/HmedController.php`, `Http/Controllers/Hosxp/LabController.php`, `Http/Controllers/Hosxp/NcdController.php`, `Http/Controllers/Hosxp/OpdController.php`, `Http/Controllers/Hosxp/PcuController.php` และอีก 8 ไฟล์
* Index: (cid) · (debt_id_list) · (hn) · (hospmain) · (hospsub) · (hn, vn) · (hos_guid) · (pcode) · (pttype) · (vstdate) · (ym)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `pdx` | varchar(6) |  |  |
| `gr504` | smallint(6) |  |  |
| `lastvisit` | smallint(6) |  |  |
| `accident_code` | varchar(6) |  |  |
| `dx_doctor` | varchar(7) |  |  |
| `dx0` | varchar(6) |  |  |
| `dx1` | varchar(6) |  |  |
| `dx2` | varchar(6) |  |  |
| `dx3` | varchar(6) |  |  |
| `dx4` | varchar(6) |  |  |
| `dx5` | varchar(6) |  |  |
| `sex` | char(1) |  |  |
| `age_y` | smallint(6) |  |  |
| `age_m` | smallint(6) |  |  |
| `age_d` | smallint(6) |  |  |
| `aid` | varchar(6) |  |  |
| 🔒 `moopart` | varchar(5) |  |  |
| `count_in_month` | smallint(6) |  |  |
| `count_in_year` | smallint(6) |  |  |
| `pttype` | char(2) | MUL |  |
| `income` | double(15,3) |  |  |
| `paid_money` | double(15,3) |  |  |
| `remain_money` | double(15,3) |  |  |
| `uc_money` | double(15,3) |  |  |
| `item_money` | double(15,3) |  |  |
| `dba` | tinyint(4) |  |  |
| `spclty` | char(2) |  |  |
| `vstdate` | date | MUL |  |
| `op0` | varchar(6) |  |  |
| `op1` | varchar(6) |  |  |
| `op2` | varchar(6) |  |  |
| `op3` | varchar(6) |  |  |
| `op4` | varchar(6) |  |  |
| `op5` | varchar(6) |  |  |
| `rcp_no` | varchar(10) |  |  |
| `print_count` | tinyint(4) |  |  |
| `print_done` | char(1) |  |  |
| `pttype_in_region` | char(1) |  |  |
| `pttype_in_chwpart` | char(1) |  |  |
| `pcode` | char(2) | MUL |  |
| `hcode` | varchar(5) |  |  |
| `inc01` | double(15,3) |  |  |
| `inc02` | double(15,3) |  |  |
| `inc03` | double(15,3) |  |  |
| `inc04` | double(15,3) |  |  |
| `inc05` | double(15,3) |  |  |
| `inc06` | double(15,3) |  |  |
| `inc07` | double(15,3) |  |  |
| `inc08` | double(15,3) |  |  |
| `inc09` | double(15,3) |  |  |
| `inc10` | double(15,3) |  |  |
| `inc11` | double(15,3) |  |  |
| `inc12` | double(15,3) |  |  |
| `inc13` | double(15,3) |  |  |
| `inc14` | double(15,3) |  |  |
| `inc15` | double(15,3) |  |  |
| `inc16` | double(15,3) |  |  |
| `hospmain` | varchar(9) | MUL |  |
| `hospsub` | varchar(9) | MUL |  |
| `pttypeno` | varchar(20) |  |  |
| `pttype_expire` | date |  |  |
| 🔒 `cid` | varchar(13) | MUL |  |
| `main_pdx` | char(3) |  |  |
| `inc17` | double(15,3) |  |  |
| `inc_drug` | double(15,3) |  |  |
| `inc_nondrug` | double(15,3) |  |  |
| `pt_subtype` | tinyint(4) |  |  |
| `rcpno_list` | varchar(25) |  |  |
| `ym` | varchar(7) | MUL |  |
| `node_id` | char(1) |  |  |
| `ill_visit` | char(1) |  |  |
| `count_in_day` | tinyint(4) |  |  |
| `pttype_begin` | date |  |  |
| `lastvisit_hour` | int(11) |  |  |
| `rcpt_money` | double(15,3) |  |  |
| `discount_money` | double(15,3) |  |  |
| `old_diagnosis` | char(1) |  |  |
| `debt_id_list` | varchar(50) | MUL |  |
| `vn_guid` | varchar(38) |  |  |
| `lastvisit_vn` | varchar(13) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `rx_license_no` | varchar(15) |  |  |
| `rcpno_date` | varchar(100) |  |  |
| `lab_paid_ok` | char(1) |  |  |
| `xray_paid_ok` | char(1) |  |  |

---

### ward

* แถว ~10 · 🫏 hosxp, mra
* ใช้ใน: `Http/Controllers/Dashboard/IpdWaitDchSummaryController.php`, `Http/Controllers/Hosxp/IcuController.php`, `Http/Controllers/Hosxp/OverviewController.php`, `Http/Controllers/Hosxp/PharController.php`, `Http/Controllers/Hosxp/PhysicController.php`, `Http/Controllers/Hosxp/StrategicKpiReportController.php`, `Services/Ai/Context/HosxpContextService.php`, `Services/Mra/MraHosxpService.php`
* Index: (hos_guid) · (old_code) · (name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ward` | varchar(4) NOT NULL | PRI |  |
| `name` | varchar(250) | MUL |  |
| `old_code` | varchar(15) | MUL |  |
| `spclty` | char(2) |  |  |
| `bedcount` | int(11) |  |  |
| `shortname` | varchar(20) |  |  |
| `sss_code` | varchar(10) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `ward_export_code` | varchar(50) |  |  |
| `ward_active` | char(1) |  |  |
| `ipd_rx_shift_type_id` | int(11) |  |  |
| `select_bedno_from_layout` | char(1) |  |  |
| `ip_key` | varchar(50) |  |  |
| `strict_access` | char(1) |  |  |
| `lock_bedcount` | char(1) |  |  |
| `real_bedcount` | int(11) |  |  |
| `is_maternity_ward` | char(1) |  |  |
| `is_homeward` | char(1) |  |  |
| `is_icu` | char(1) |  |  |
| `bed_dirty_on_discharge` | char(1) |  |  |

---

### ward_admit_snapshot

* แถว ~274,183 · ข้อมูลล่าสุด (snap_date) 31 ธ.ค. 2569
* Index: (hos_guid) · (snap_date) · (ward) · (ward, snap_date) · (snap_date, ward)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `ward_admit_snapshot_id` | int(11) NOT NULL | PRI |  |
| `ward` | varchar(4) | MUL |  |
| `an` | varchar(9) |  |  |
| `snap_date` | date | MUL |  |
| `hos_guid` | char(38) | MUL |  |

---

### xray_head

* แถว ~148,983 · ข้อมูลล่าสุด (order_date) 28 ธ.ค. 2569 · 🫏 hosxp
* Index: (hn) · (confirm_report) · (hos_guid) · (order_date) · (order_date_time) · UNIQUE (xray_order_number)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `vn` | varchar(13) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `xray_list` | text |  |  |
| `confirm_all` | char(1) |  |  |
| `order_date_time` | datetime | MUL |  |
| `department` | char(3) |  |  |
| `pt_xn` | int(11) |  |  |
| `age_y` | int(11) |  |  |
| `pttype` | char(2) |  |  |
| `doctor_list` | text |  |  |
| `receive_no` | int(11) |  |  |
| `print_status` | char(1) |  |  |
| `confirm_read_film` | char(1) |  |  |
| `department_code` | varchar(4) |  |  |
| `department_name` | varchar(100) |  |  |
| `xray_priority_id` | int(11) |  |  |
| `xray_price` | double(15,3) |  |  |
| `total_price` | double(15,3) |  |  |
| `xray_order_number` | int(11) | UNI |  |
| `doctor_code` | varchar(15) |  |  |
| `xray_head_remark` | varchar(250) |  |  |
| `order_date` | date | MUL |  |
| `report_date` | date |  |  |
| `reporter_name` | varchar(100) |  |  |
| `report_time` | time |  |  |
| `confirm_report` | char(1) | MUL |  |
| `order_time` | time |  |  |
| `begin_date` | date |  |  |
| `begin_time` | time |  |  |
| `ward` | char(2) |  |  |
| `result_note` | text |  |  |
| `part_name` | varchar(150) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `department_list` | text |  |  |
| `xray_head_flag` | int(11) |  |  |
| `xray_film_flag` | int(11) |  |  |
| `service_type_name_list` | varchar(200) |  |  |
| `xray_confirm_flag` | int(11) |  |  |
| `confirm_radiology_all` | char(1) |  |  |
| `wait_xray_list` | text |  |  |
| `total_request` | int(11) |  |  |
| `total_inyear_request` | int(11) |  |  |
| `is_pregnant` | char(1) |  |  |
| `ai_available` | char(1) |  |  |
| `ai_abnormal` | char(1) |  |  |

---

### xray_items

* แถว ~281 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/CtScanController.php`, `Services/Mra/MraOpdCardService.php`
* Index: (xray_items_code, xray_ai_type_id) · (hos_guid) · (search_keyword) · (xray_items_name)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `xray_items_code` | int(11) NOT NULL | PRI |  |
| `xray_items_name` | varchar(250) | MUL |  |
| `xray_type_code` | tinyint(4) |  |  |
| `service_price` | double(15,3) |  |  |
| `icode` | varchar(7) |  |  |
| `group_order` | char(1) |  |  |
| `ultrasound_item` | char(1) |  |  |
| `service_price2` | double(15,3) |  |  |
| `service_price3` | double(15,3) |  |  |
| `service_price_ipd` | double(15,3) |  |  |
| `service_price_ipd2` | double(15,3) |  |  |
| `service_price_ipd3` | double(15,3) |  |  |
| `dental_item` | char(1) |  |  |
| `fixed_price` | char(1) |  |  |
| `xray_items_group` | int(11) |  |  |
| `doctor_fee` | double(15,3) |  |  |
| `active_status` | char(1) |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `icd9` | varchar(10) |  |  |
| `loinc_code` | varchar(15) |  |  |
| `oldcode` | varchar(150) |  |  |
| `physic_items_code` | int(11) |  |  |
| `xray_items_service_type_id` | int(11) |  |  |
| `charge_when_order` | char(1) |  |  |
| `use_film_price` | char(1) |  |  |
| `charge_when_visit` | char(1) |  |  |
| `charge_when_xray` | char(1) |  |  |
| `search_keyword` | varchar(200) | MUL |  |
| `xray_ai_type_id` | int(11) |  |  |
| `exposure_qty` | int(11) |  |  |
| `pregnancy_screen_required` | char(1) |  |  |
| `contrast_class_id` | int(11) |  |  |
| `mri_item` | char(1) |  |  |
| `no_pregnancy_alert` | char(1) |  |  |

---

### xray_report

* แถว ~208,115 · ข้อมูลล่าสุด (report_date) 26 ต.ค. 2569 · 🫏 hosxp
* ใช้ใน: `Http/Controllers/Hosxp/OverviewController.php`, `Services/Mra/MraHosxpService.php`, `Services/Mra/MraOpdCardService.php`
* Index: (confirm_radiology_date) · (confirm_read_date) · (xray_form_order_id) · (hos_guid) · (an) · (hn) · (report_date) · (request_date) · (vn) · (opitemrece_guid) · (ref_order_code) · (confirm_radiology, pacs_flag, request_date) · (confirm_radiology, pacs_flag, request_date) · (report_date, pacs_flag) · (pacs_flag, report_date) · (xn, xray_items_code) · (xn, xray_items_code)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `xn` | int(11) NOT NULL | PRI |  |
| `hn` | varchar(9) | MUL |  |
| `report_date` | date | MUL |  |
| `report_time` | time |  |  |
| `report_rtf` | longblob |  |  |
| `report_text` | longtext |  |  |
| `doctor` | varchar(15) |  |  |
| `vn` | varchar(13) | MUL |  |
| `examined_date` | date |  |  |
| `examined_time` | time |  |  |
| `xray_room_id` | int(11) |  |  |
| `xray_pt_status` | int(11) |  |  |
| `xray_type` | int(11) |  |  |
| `request_doctor` | varchar(15) |  |  |
| `request_date` | date | MUL |  |
| `request_time` | time |  |  |
| `confirm` | char(1) |  |  |
| `clinical_information` | text |  |  |
| `request_note` | text |  |  |
| `xray_items_code` | int(11) |  |  |
| `request_staff` | varchar(25) |  |  |
| `an` | varchar(9) | MUL |  |
| `normal` | char(1) |  |  |
| `xray_side` | int(11) |  |  |
| `staff` | varchar(25) |  |  |
| `confirm_read_film` | char(1) |  |  |
| `report_doctor` | varchar(15) |  |  |
| `doctor_fee` | double(15,3) |  |  |
| `xray_icd10` | varchar(7) |  |  |
| `opitemrece_guid` | varchar(38) | MUL |  |
| `xray_note` | text |  |  |
| `request_depcode` | varchar(3) |  |  |
| `xray_priority_id` | int(11) |  |  |
| `visit_time_type_id` | int(11) |  |  |
| `xray_keeper_id` | int(11) |  |  |
| `request_count_in_year` | int(11) |  |  |
| `xray_status_id` | int(11) |  |  |
| `xray_time_type_id` | int(11) |  |  |
| `xray_try_count` | int(11) |  |  |
| `pt_xn` | int(11) |  |  |
| `pt_class_xn` | int(11) |  |  |
| `clinical_diagnosis` | text |  |  |
| `hos_guid` | varchar(38) | MUL |  |
| `finance_lock` | char(1) |  |  |
| `xray_items_group_count_in_year` | int(11) |  |  |
| `xray_items_count_in_year` | int(11) |  |  |
| `xray_icd10_2` | varchar(7) |  |  |
| `pack_status` | varchar(1) |  |  |
| `xray_icd10_3` | varchar(10) |  |  |
| `xray_icd10_4` | varchar(10) |  |  |
| `pac_request` | char(1) |  |  |
| `pac_request_datetime` | datetime |  |  |
| `pac_request_message` | varchar(150) |  |  |
| `pac_emergency_code` | int(11) |  |  |
| `walk_id` | int(11) |  |  |
| `xray_items_service_type_id` | int(11) |  |  |
| `accept_date` | date |  |  |
| `accept_time` | time |  |  |
| `confirm_read_date` | date | MUL |  |
| `confirm_read_time` | time |  |  |
| `confirm_radiology` | char(1) | MUL |  |
| `confirm_radiology_date` | date | MUL |  |
| `confirm_radiology_time` | time |  |  |
| `xray_report_status_id` | int(11) |  |  |
| `service_price` | double(15,3) |  |  |
| `xray_form_order_id` | int(11) | MUL |  |
| `write_data` | char(1) |  |  |
| `no_radiologist` | char(1) |  |  |
| `finance_xray_clear` | char(1) |  |  |
| `pregnant` | char(1) |  |  |
| `order_datetime` | datetime |  |  |
| `xray_items_group_type_id` | int(11) |  |  |
| `final_read_film` | char(1) |  |  |
| `pacs_flag` | char(1) | MUL |  |
| `ai_available` | char(1) |  |  |
| `radiologist_report_result` | char(1) |  |  |
| `ai_report_type_id` | int(11) |  |  |
| `consult_flag` | char(1) |  |  |
| `consult_text` | text |  |  |
| `ref_order_code` | varchar(50) | MUL |  |
| `accept_staff` | varchar(25) |  |  |
| `confirm_read_staff` | varchar(25) |  |  |
| `confirm_read_doctor` | varchar(15) |  |  |
| `confirm_radiology_staff` | varchar(25) |  |  |

---

### xrayxn

* แถว ~93,998 · ข้อมูลล่าสุด (regdate) 28 ธ.ค. 2569
* Index: (hn) · (hos_guid) · (hos_guid_ext) · (regdate) · (xn)

| คอลัมน์ | ชนิด | คีย์ | คำอธิบาย |
|---|---|---|---|
| `hn` | varchar(9) NOT NULL | PRI |  |
| `regdate` | date NOT NULL | PRI |  |
| `xn` | int(11) NOT NULL | PRI |  |
| `hos_guid` | varchar(38) | MUL |  |
| `xrayxn_id` | int(11) |  |  |
| `hos_guid_ext` | varchar(64) | MUL |  |
