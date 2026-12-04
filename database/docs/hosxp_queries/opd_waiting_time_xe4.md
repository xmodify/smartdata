# OPD Waiting Time — มาตรฐานคิวรี HOSxP XE 4 & สไตล์ตาราง (SmartData)

เอกสารนี้สรุปโครงสร้างตารางฐานข้อมูล HOSxP XE 4, นิยามตัวชี้วัดระยะเวลารอคอยผู้ป่วยนอก (**10 คอลัมน์ — Pure OPD ไม่รวม ER และฟอกเลือด**), คำสั่ง SQL แบบ **Portable (นำไปรันได้ทุกโรงพยาบาลที่ใช้ HOSxP XE 4 โดยไม่ Hardcode รหัสแผนก)** พร้อมวางรันใน **Navicat**, และมาตรฐาน **UI/CSS สไตล์ตาราง** ที่ใช้งานจริงในหน้า **สถานการณ์บริการวันนี้ (`hosxp.overview`)**

---

## 1. ตาราง HOSxP XE 4 ที่เกี่ยวข้อง

| ตาราง | หน้าที่ / ฟิลด์หลักที่ใช้ |
|---|---|
| `ovst` | ข้อมูลการมารับบริการผู้ป่วยนอก (`vn`, `hn`, `vstdate`, `vsttime`, `main_dep`, `pttype`) |
| `kskdepartment` | ชื่อแผนก/จุดบริการ (`depcode` = `ovst.main_dep`, `department`) |
| `opdconfig` | ค่าตั้งต้นระบบกลางของ รพ. ใช้ดึงรหัสแผนก ER แบบไดนามิกจาก **`erdepcode`** (ไม่ fix `'006'`) |
| `patient` | ข้อมูลผู้ป่วย ใช้ตรวจ **ผู้ป่วยใหม่** จาก `patient.firstday = ovst.vstdate` |
| `ovst_service_time` | เวลาเข้า–ออกแต่ละจุดบริการ (`vn`, `service_date`, `ovst_service_time_type_code`, `service_begin_datetime`, `service_end_datetime`) |
| `er_regist` | ทะเบียนผู้ป่วยฉุกเฉิน ใช้ตัดเคส ER และเคสที่ส่งต่อไป ER ออกระดับ VN (`er.vn IS NULL`) |
| `doctor_operation` | หัตถการผู้ป่วยนอก ใช้ตัด **เคสฟอกเลือด (Hemodialysis)** ออกระดับ VN (`icd9 IN ('3995', '39.95')`) |
| `rx_stat` | เวลาจ่ายยาเสร็จ (`review_finish_datetime`) ใช้เป็น Fallback กรณีไม่มี `OPD-RX-DISPENSE` ใน `ovst_service_time` |
| `lab_head` | เวลาสั่ง–รายงานผล Lab (`order_date`, `order_time`, `report_date`, `report_time`) เฉพาะในวันเดียวกัน |
| `xray_report` | เวลาสั่ง–ยืนยันผล X-Ray (`order_datetime` / `request_date + request_time` → `confirm_radiology_date + confirm_radiology_time` / `accept_date + accept_time`) เฉพาะในวันเดียวกัน |

### รหัส `ovst_service_time_type_code` มาตรฐานใน HOSxP XE 4
- `OPD-NEW-VISIT` — ลงทะเบียน/เปิด Visit
- `OPD-SCREEN` — จุดซักประวัติ/คัดกรอง
- `OPD-DOCTOR` — ห้องตรวจแพทย์
- `OPD-RX-ENTRY` — คีย์/รับใบสั่งยา
- `OPD-RX-DISPENSE` — จ่ายยาผู้ป่วยนอก
- `OPD-FINANCE` — การเงิน
- `OPD-DENTAL` / `OPD-PCU` / `OPD-NCD` — บริการเฉพาะแผนก
- `OPD-ER` — ห้องอุบัติเหตุ-ฉุกเฉิน *(ไม่ถูกนับรวมในเวลาปิดบริการ OPD)*

*(หมายเหตุ: ใน HOSxP XE 4 ไม่มีรหัส `OPD-TOTAL` จึงคำนวณเวลารวมจาก `ovst.vsttime` ถึงจุดปิดบริการสุดท้ายของวันนั้น)*

---

## 2. นิยามคอลัมน์และเกณฑ์สี KPI (10 คอลัมน์)

| ลำดับ | คอลัมน์ | สูตรการคำนวณ | เกณฑ์สีเขียว / แดง | การคลิกดูรายเคส |
|---:|---|---|---|---|
| 1 | **แผนก** | `ovst.main_dep` → `kskdepartment.department` | ตรึงซ้าย (`sticky left`) | — |
| 2 | **Visit** | `COUNT(DISTINCT ovst.vn)` | แถบสีฟ้า | — |
| 3 | **ผู้ป่วยใหม่** | `SUM(patient.firstday = ovst.vstdate)` | แถบสีม่วง | — |
| 4 | **รอซักประวัติ** | `ovst.vsttime` → `MIN(OPD-SCREEN.begin)` | ≤ 20 นาที เขียว / > 20 แดง | — |
| 5 | **รอพบแพทย์** | `COALESCE(MIN(OPD-SCREEN.end), vsttime)` → `MIN(OPD-DOCTOR.begin)` | ≤ 30 นาที เขียว / > 30 แดง | — |
| 6 | **รอรับยา** | `COALESCE(OPD-RX-ENTRY.begin, OPD-DOCTOR.end)` → `COALESCE(OPD-RX-DISPENSE.end, rx_stat.review_finish_datetime)` | ≤ 20 นาที เขียว / > 20 แดง | — |
| 7 | **รอ Lab** | `lab_head`: `order_datetime` → `report_datetime` (วันเดียวกัน) | ≤ 45 นาที เขียว / > 45 แดง | — |
| 8 | **รอ X-Ray** | `xray_report`: `order/request` → `confirm_radiology/accept` (วันเดียวกัน) | ≤ 30 นาที เขียว / > 30 แดง | — |
| 9 | **เวลารวมเฉลี่ย** | `ovst.vsttime` → `GREATEST(last_opd_end, rx_stat.review_finish_datetime)` *(ไม่นับ `OPD-ER` และไม่บวกเวลา Lab/X-Ray เพิ่มตรงๆ)* | ≤ 120 นาที เขียว / > 120 แดง | — |
| 10 | **เกิน 2 ชม.** | `(จำนวนเคสที่เวลารวม > 120 นาที ÷ เคสที่วัดเวลารวมได้) × 100` | ≤ 20% เขียว / > 20% แดง | **แสดง `%` + ปุ่ม `ดู (XX)` ชิดขวา** |

### เงื่อนไขการคัดกรองมาตรฐาน (Pure OPD — Portable ทุก รพ.)
1. **ไม่รวมเคส ER**: ตัดระดับ VN ด้วย `er.vn IS NULL` และตัดแผนก ER แบบไดนามิกจาก `opdconfig.erdepcode` (ไม่ Hardcode `'006'`) รวมถึงไม่นับ `OPD-ER` ในเวลาปิดเคส OPD
2. **ไม่รวมเคสฟอกเลือด (Hemodialysis)**: ตัดระดับ VN ด้วย `NOT EXISTS (SELECT 1 FROM doctor_operation hd WHERE hd.vn = o.vn AND hd.icd9 IN ('3995', '39.95'))` ไม่ยึดจากชื่อแผนก
3. **แถวรวม Footer (ไม่แยกแผนก)**: คำนวณแบบ **Weighted Average ระดับ Visit จริง** (`SUM(เวลารวมทุกเคส) ÷ SUM(จำนวนเคสที่วัดได้)`) ไม่ใช่ค่าเฉลี่ยของค่าเฉลี่ยรายแผนก

---

## 3. คำสั่ง SQL พร้อมรันใน Navicat (Portable ทุก รพ. HOSxP XE 4)

> วิธีใช้: คัดลอกทั้งบล็อกไปวางใน **Navicat Query** เปลี่ยนวันที่ตรง `@selected_date` แล้วกด Run ได้ทันที (ไม่ต้องแก้รหัสแผนก ER เอง ระบบอ่านจาก `opdconfig.erdepcode` อัตโนมัติ)

### 3.1 ตารางสรุปรายแผนก 10 คอลัมน์ (ผู้ป่วยนอกล้วน — ไม่รวม ER และฟอกเลือด)

```sql
SET @selected_date = '2026-11-27';
SET @er_depcode    = COALESCE((SELECT erdepcode FROM opdconfig LIMIT 1), '');

SELECT
    v.depcode,
    v.department,
    COUNT(DISTINCT v.vn) AS visit_cnt,
    SUM(v.is_new_patient) AS new_patient_cnt,
    ROUND(AVG(v.wait_screen_min), 1) AS wait_screen_min,
    ROUND(AVG(v.wait_doctor_min), 1) AS wait_doctor_min,
    ROUND(AVG(v.wait_rx_min), 1) AS wait_rx_min,
    ROUND(AVG(v.wait_lab_min), 1) AS wait_lab_min,
    ROUND(AVG(v.wait_xray_min), 1) AS wait_xray_min,
    ROUND(AVG(v.total_min), 1) AS total_avg_min,
    SUM(CASE WHEN v.total_min IS NOT NULL AND v.total_min > 120.0 THEN 1 ELSE 0 END) AS over_2h_cnt,
    ROUND(
        100.0 * SUM(CASE WHEN v.total_min IS NOT NULL AND v.total_min > 120.0 THEN 1 ELSE 0 END)
        / NULLIF(SUM(CASE WHEN v.total_min IS NOT NULL THEN 1 ELSE 0 END), 0),
        1
    ) AS over_2h_pct
FROM (
    SELECT
        base.vn,
        base.depcode,
        base.department,
        base.is_new_patient,
        base.wait_screen_min,
        base.wait_doctor_min,
        base.wait_rx_min,
        base.wait_lab_min,
        base.wait_xray_min,
        CASE
            WHEN base.effective_end IS NOT NULL
                 AND DATE(base.effective_end) = base.vstdate
                 AND base.effective_end >= base.vst_dt
            THEN TIMESTAMPDIFF(SECOND, base.vst_dt, base.effective_end) / 60.0
        END AS total_min
    FROM (
        SELECT
            o.vn,
            o.vstdate,
            CONCAT(o.vstdate, ' ', o.vsttime) AS vst_dt,
            o.main_dep AS depcode,
            COALESCE(k.department, CONCAT('แผนก ', o.main_dep)) AS department,
            CASE WHEN p.firstday = o.vstdate THEN 1 ELSE 0 END AS is_new_patient,
            CASE
                WHEN s.screen_begin IS NOT NULL AND DATE(s.screen_begin) = o.vstdate
                     AND s.screen_begin >= CONCAT(o.vstdate, ' ', o.vsttime)
                THEN TIMESTAMPDIFF(SECOND, CONCAT(o.vstdate, ' ', o.vsttime), s.screen_begin) / 60.0
            END AS wait_screen_min,
            CASE
                WHEN s.doc_begin IS NOT NULL AND DATE(s.doc_begin) = o.vstdate
                     AND COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)) <= s.doc_begin
                THEN TIMESTAMPDIFF(SECOND, COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)), s.doc_begin) / 60.0
            END AS wait_doctor_min,
            CASE
                WHEN COALESCE(s.rx_dispense_end, r.rx_finish) IS NOT NULL
                     AND DATE(COALESCE(s.rx_dispense_end, r.rx_finish)) = o.vstdate
                     AND COALESCE(s.rx_entry_begin, s.doc_end) IS NOT NULL
                     AND COALESCE(s.rx_dispense_end, r.rx_finish) >= COALESCE(s.rx_entry_begin, s.doc_end)
                THEN TIMESTAMPDIFF(SECOND, COALESCE(s.rx_entry_begin, s.doc_end), COALESCE(s.rx_dispense_end, r.rx_finish)) / 60.0
            END AS wait_rx_min,
            l.lab_wait_min AS wait_lab_min,
            x.xray_wait_min AS wait_xray_min,
            CASE
                WHEN s.last_opd_end IS NOT NULL AND r.rx_finish IS NOT NULL THEN GREATEST(s.last_opd_end, r.rx_finish)
                ELSE COALESCE(s.last_opd_end, r.rx_finish)
            END AS effective_end
        FROM ovst o
        LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
        LEFT JOIN patient p ON p.hn = o.hn
        LEFT JOIN er_regist er ON er.vn = o.vn
        LEFT JOIN (
            SELECT
                vn,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS screen_begin,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS first_screen_end,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS doc_begin,
                MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_end_datetime END) AS doc_end,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-RX-ENTRY' THEN service_begin_datetime END) AS rx_entry_begin,
                MAX(CASE WHEN ovst_service_time_type_code = 'OPD-RX-DISPENSE' THEN service_end_datetime END) AS rx_dispense_end,
                MAX(CASE WHEN ovst_service_time_type_code <> 'OPD-ER' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS last_opd_end
            FROM ovst_service_time
            WHERE service_date = @selected_date
            GROUP BY vn
        ) s ON s.vn = o.vn
        LEFT JOIN (
            SELECT vn, MAX(review_finish_datetime) AS rx_finish
            FROM rx_stat
            WHERE review_finish_datetime BETWEEN CONCAT(@selected_date, ' 00:00:00') AND CONCAT(@selected_date, ' 23:59:59')
            GROUP BY vn
        ) r ON r.vn = o.vn
        LEFT JOIN (
            SELECT
                vn,
                AVG(
                    CASE
                        WHEN order_date = @selected_date AND report_date = @selected_date
                             AND order_time IS NOT NULL AND report_time IS NOT NULL
                             AND CONCAT(report_date, ' ', report_time) >= CONCAT(order_date, ' ', order_time)
                        THEN TIMESTAMPDIFF(SECOND, CONCAT(order_date, ' ', order_time), CONCAT(report_date, ' ', report_time)) / 60.0
                    END
                ) AS lab_wait_min
            FROM lab_head
            WHERE order_date = @selected_date
            GROUP BY vn
        ) l ON l.vn = o.vn
        LEFT JOIN (
            SELECT
                vn,
                AVG(
                    CASE
                        WHEN COALESCE(CONCAT(confirm_radiology_date, ' ', confirm_radiology_time), CONCAT(accept_date, ' ', accept_time), CONCAT(report_date, ' ', report_time)) IS NOT NULL
                             AND DATE(COALESCE(CONCAT(confirm_radiology_date, ' ', confirm_radiology_time), CONCAT(accept_date, ' ', accept_time), CONCAT(report_date, ' ', report_time))) = request_date
                             AND COALESCE(order_datetime, CONCAT(request_date, ' ', request_time)) IS NOT NULL
                             AND COALESCE(CONCAT(confirm_radiology_date, ' ', confirm_radiology_time), CONCAT(accept_date, ' ', accept_time), CONCAT(report_date, ' ', report_time)) >= COALESCE(order_datetime, CONCAT(request_date, ' ', request_time))
                        THEN TIMESTAMPDIFF(
                            SECOND,
                            COALESCE(order_datetime, CONCAT(request_date, ' ', request_time)),
                            COALESCE(CONCAT(confirm_radiology_date, ' ', confirm_radiology_time), CONCAT(accept_date, ' ', accept_time), CONCAT(report_date, ' ', report_time))
                        ) / 60.0
                    END
                ) AS xray_wait_min
            FROM xray_report
            WHERE request_date = @selected_date
              AND vn IS NOT NULL AND vn <> ''
            GROUP BY vn
        ) x ON x.vn = o.vn
        WHERE o.vstdate = @selected_date
          AND er.vn IS NULL
          AND (@er_depcode = '' OR o.main_dep <> @er_depcode)
          AND NOT EXISTS (
              SELECT 1 FROM doctor_operation hd
              WHERE hd.vn = o.vn AND hd.icd9 IN ('3995', '39.95')
          )
    ) base
) v
GROUP BY v.depcode, v.department
ORDER BY visit_cnt DESC;
```

---

### 3.2 คิวรีสรุปรวมทั้งหมดแบบไม่แยกแผนก (Overall Footer Row)

```sql
SET @selected_date = '2026-11-27';
SET @er_depcode    = COALESCE((SELECT erdepcode FROM opdconfig LIMIT 1), '');

SELECT
    COUNT(DISTINCT v.vn) AS total_visits,
    SUM(v.is_new_patient) AS new_patients,
    ROUND(AVG(v.wait_screen_min), 1) AS avg_wait_screen_min,
    ROUND(AVG(v.wait_doctor_min), 1) AS avg_wait_doctor_min,
    ROUND(AVG(v.total_min), 1) AS avg_total_min,
    SUM(CASE WHEN v.total_min IS NOT NULL AND v.total_min > 120.0 THEN 1 ELSE 0 END) AS over_2h_cnt,
    ROUND(100.0 * SUM(CASE WHEN v.total_min IS NOT NULL AND v.total_min > 120.0 THEN 1 ELSE 0 END) / NULLIF(SUM(CASE WHEN v.total_min IS NOT NULL THEN 1 ELSE 0 END), 0), 1) AS over_2h_pct
FROM (
    SELECT
        base.vn,
        base.is_new_patient,
        base.wait_screen_min,
        base.wait_doctor_min,
        CASE
            WHEN base.effective_end IS NOT NULL
                 AND DATE(base.effective_end) = base.vstdate
                 AND base.effective_end >= base.vst_dt
            THEN TIMESTAMPDIFF(SECOND, base.vst_dt, base.effective_end) / 60.0
        END AS total_min
    FROM (
        SELECT
            o.vn,
            o.vstdate,
            CONCAT(o.vstdate, ' ', o.vsttime) AS vst_dt,
            CASE WHEN p.firstday = o.vstdate THEN 1 ELSE 0 END AS is_new_patient,
            CASE WHEN s.screen_begin IS NOT NULL AND DATE(s.screen_begin) = o.vstdate AND s.screen_begin >= CONCAT(o.vstdate, ' ', o.vsttime) THEN TIMESTAMPDIFF(SECOND, CONCAT(o.vstdate, ' ', o.vsttime), s.screen_begin) / 60.0 END AS wait_screen_min,
            CASE WHEN s.doc_begin IS NOT NULL AND DATE(s.doc_begin) = o.vstdate AND COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)) <= s.doc_begin THEN TIMESTAMPDIFF(SECOND, COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)), s.doc_begin) / 60.0 END AS wait_doctor_min,
            CASE
                WHEN s.last_opd_end IS NOT NULL AND r.rx_finish IS NOT NULL THEN GREATEST(s.last_opd_end, r.rx_finish)
                ELSE COALESCE(s.last_opd_end, r.rx_finish)
            END AS effective_end
        FROM ovst o
        LEFT JOIN patient p ON p.hn = o.hn
        LEFT JOIN er_regist er ON er.vn = o.vn
        LEFT JOIN (
            SELECT
                vn,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS screen_begin,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS first_screen_end,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS doc_begin,
                MAX(CASE WHEN ovst_service_time_type_code <> 'OPD-ER' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS last_opd_end
            FROM ovst_service_time
            WHERE service_date = @selected_date
            GROUP BY vn
        ) s ON s.vn = o.vn
        LEFT JOIN (
            SELECT vn, MAX(review_finish_datetime) AS rx_finish
            FROM rx_stat
            WHERE review_finish_datetime BETWEEN CONCAT(@selected_date, ' 00:00:00') AND CONCAT(@selected_date, ' 23:59:59')
            GROUP BY vn
        ) r ON r.vn = o.vn
        WHERE o.vstdate = @selected_date
          AND er.vn IS NULL
          AND (@er_depcode = '' OR o.main_dep <> @er_depcode)
          AND NOT EXISTS (
              SELECT 1 FROM doctor_operation hd
              WHERE hd.vn = o.vn AND hd.icd9 IN ('3995', '39.95')
          )
    ) base
) v;
```

---

### 3.3 คิวรีรายเคสที่รอเกิน 2 ชั่วโมง (Drilldown — ผู้ป่วยนอกล้วน)

```sql
SET @selected_date = '2026-11-27';
SET @depcode       = ''; -- เว้นว่าง '' = ทุกแผนก
SET @er_depcode    = COALESCE((SELECT erdepcode FROM opdconfig LIMIT 1), '');

SELECT * FROM (
    SELECT
        base.vn,
        base.hn,
        base.vsttime,
        base.department,
        base.fullname,
        base.pttype_name,
        base.wait_screen_min,
        base.wait_doctor_min,
        ROUND(
            CASE
                WHEN base.effective_end IS NOT NULL
                     AND DATE(base.effective_end) = base.vstdate
                     AND base.effective_end >= base.vst_dt
                THEN TIMESTAMPDIFF(SECOND, base.vst_dt, base.effective_end) / 60.0
            END, 1
        ) AS total_min
    FROM (
        SELECT
            o.vn,
            o.hn,
            o.vstdate,
            o.vsttime,
            CONCAT(o.vstdate, ' ', o.vsttime) AS vst_dt,
            COALESCE(k.department, CONCAT('แผนก ', o.main_dep)) AS department,
            CONCAT(IFNULL(p.pname, ''), IFNULL(p.fname, ''), ' ', IFNULL(p.lname, '')) AS fullname,
            IFNULL(pt.name, '-') AS pttype_name,
            ROUND(CASE WHEN s.screen_begin IS NOT NULL AND DATE(s.screen_begin) = o.vstdate AND s.screen_begin >= CONCAT(o.vstdate, ' ', o.vsttime) THEN TIMESTAMPDIFF(SECOND, CONCAT(o.vstdate, ' ', o.vsttime), s.screen_begin) / 60.0 END, 1) AS wait_screen_min,
            ROUND(CASE WHEN s.doc_begin IS NOT NULL AND DATE(s.doc_begin) = o.vstdate AND COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)) <= s.doc_begin THEN TIMESTAMPDIFF(SECOND, COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)), s.doc_begin) / 60.0 END, 1) AS wait_doctor_min,
            CASE
                WHEN s.last_opd_end IS NOT NULL AND r.rx_finish IS NOT NULL THEN GREATEST(s.last_opd_end, r.rx_finish)
                ELSE COALESCE(s.last_opd_end, r.rx_finish)
            END AS effective_end
        FROM ovst o
        LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
        LEFT JOIN patient p ON p.hn = o.hn
        LEFT JOIN pttype pt ON pt.pttype = o.pttype
        LEFT JOIN er_regist er ON er.vn = o.vn
        LEFT JOIN (
            SELECT
                vn,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS screen_begin,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS first_screen_end,
                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS doc_begin,
                MAX(CASE WHEN ovst_service_time_type_code <> 'OPD-ER' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS last_opd_end
            FROM ovst_service_time
            WHERE service_date = @selected_date
            GROUP BY vn
        ) s ON s.vn = o.vn
        LEFT JOIN (
            SELECT vn, MAX(review_finish_datetime) AS rx_finish
            FROM rx_stat
            WHERE review_finish_datetime BETWEEN CONCAT(@selected_date, ' 00:00:00') AND CONCAT(@selected_date, ' 23:59:59')
            GROUP BY vn
        ) r ON r.vn = o.vn
        WHERE o.vstdate = @selected_date
          AND er.vn IS NULL
          AND (@er_depcode = '' OR o.main_dep <> @er_depcode)
          AND (@depcode = '' OR o.main_dep = @depcode)
          AND NOT EXISTS (
              SELECT 1 FROM doctor_operation hd
              WHERE hd.vn = o.vn AND hd.icd9 IN ('3995', '39.95')
          )
    ) base
) final_cases
WHERE total_min > 120
ORDER BY total_min DESC, vsttime ASC
LIMIT 500;
```

---

### 3.4 คิวรีตรวจสอบรหัส `ovst_service_time_type_code` และ `opdconfig.erdepcode` ในโรงพยาบาล

```sql
SELECT
    (SELECT erdepcode FROM opdconfig LIMIT 1) AS hospital_er_depcode,
    ovst_service_time_type_code,
    COUNT(*) AS total_rows,
    MAX(service_date) AS last_recorded_date
FROM ovst_service_time
WHERE service_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY ovst_service_time_type_code
ORDER BY total_rows DESC;
```

---

## 4. สไตล์ตาราง (UI / CSS Standard)

ตาราง OPD Waiting Time ใช้สไตล์แบบ **Inline Proportional Bar Cells + 3-Way Sticky Table (Header / First Column / Footer)** ภายในกล่อง Scroll ความสูงคงที่เพื่อไม่ให้ Modal ขยับ:

### 4.1 โครงสร้าง Sticky Scrollbox
- **กล่อง Scroll คงที่ (`.wt-scroll-box`):** `height: min(68dvh, 560px); overflow: auto;`
- **ตรึงหัวตาราง (`thead th`):** `position: sticky; top: 0; z-index: 6;`
- **ตรึงคอลัมน์แผนก (`tbody td:first-child`):** `position: sticky; left: 0; z-index: 4; background: #fff;` (บนมือถือ `< 768px` จำกัดกว้าง `132px–148px`)
- **ตรึงแถวรวม (`tfoot td`):** `position: sticky; bottom: 0; z-index: 6; background: #f1f5f9;`
- **มุมตัดบนซ้าย (`thead th:first-child`) และล่างซ้าย (`tfoot td:first-child`):** `z-index: 9;` เพื่อไม่ให้เซลล์อื่นไหลทับ

### 4.2 CSS แถบกราฟในเซลล์ (Inline Data Bars & Clickable Pill)

```css
.wt-bar-cell {
    position: relative;
    min-width: 92px;
    height: 28px;
    border-radius: 6px;
    background: #f8fafc;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 0 8px;
}
.wt-bar-fill {
    position: absolute;
    left: 0; top: 0; bottom: 0;
    border-radius: 6px;
    transition: width 0.25s ease;
}
/* โทนสีแถบกราฟ */
.wt-bar-blue   { background: linear-gradient(90deg, rgba(59,130,246,.28), rgba(147,197,253,.22)); border-left: 3px solid #3b82f6; }
.wt-bar-purple { background: linear-gradient(90deg, rgba(168,85,247,.26), rgba(216,180,254,.20)); border-left: 3px solid #a855f7; }
.wt-bar-green  { background: linear-gradient(90deg, rgba(16,185,129,.26), rgba(167,243,208,.20)); border-left: 3px solid #10b981; }
.wt-bar-red    { background: linear-gradient(90deg, rgba(239,68,68,.24),  rgba(254,202,202,.22)); border-left: 3px solid #ef4444; }

/* ป้าย ดู (XX) ชิดขวาเฉพาะคอลัมน์สุดท้าย (เกิน 2 ชม.) */
.wt-bar-cell.wt-has-pill { min-width: 118px; gap: 6px; }
.wt-view-pill {
    position: relative; z-index: 1;
    font-size: 0.68rem; font-weight: 700;
    color: #be185d;
    background: rgba(255,255,255,.9);
    border: 1px solid rgba(190,24,93,.25);
    border-radius: 999px;
    padding: 0 6px;
    line-height: 1.45;
    white-space: nowrap;
    flex-shrink: 0;
}
.wt-cell-clickable { cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
.wt-cell-clickable:hover { transform: scale(1.03); box-shadow: 0 0 0 1.5px rgba(59,130,246,.55); }
.wt-cell-clickable:hover .wt-view-pill { background: #be185d; color: #fff; border-color: #be185d; }
```

---

## 5. ไฟล์อ้างอิงในโปรเจกต์ SmartData
- Controller: `app/Http/Controllers/Hosxp/OverviewController.php` (`waitingTimeDepartments`, `waitingTimeCases`)
- View & Modal: `resources/views/hosxp/overview.blade.php` (`#waitingTimeModal`)
- Routes: `routes/web.php` (`hosxp.overview.waiting_time_departments`, `hosxp.overview.waiting_time_cases`)
