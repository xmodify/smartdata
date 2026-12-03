# OPD Crowding Heatmap (24 ชั่วโมง) — มาตรฐานคิวรี HOSxP XE 4 & สไตล์ตาราง (SmartData)

เอกสารนี้สรุปโครงสร้างตารางฐานข้อมูล HOSxP XE 4, นิยามการนับความแออัดห้องตรวจผู้ป่วยนอกรายชั่วโมง (`00:00–23:00 น.`), คำสั่ง SQL แบบ **Portable (นำไปรันได้ทุกโรงพยาบาลที่ใช้ HOSxP XE 4)** พร้อมวางรันใน **Navicat**, และมาตรฐาน **UI/CSS สไตล์ตาราง Heatmap 3-Way Sticky** ที่ใช้งานจริงในหน้า **สถานการณ์บริการวันนี้ (`hosxp.overview`)**

---

## 1. ตาราง HOSxP XE 4 ที่เกี่ยวข้อง

| ตาราง | หน้าที่ / ฟิลด์หลักที่ใช้ |
|---|---|
| `ovst` | ข้อมูลการมารับบริการผู้ป่วยนอก (`vn`, `vstdate`, `vsttime`) ใช้คำนวณ **แถวรวมผู้รับบริการทั้งหมด** รายชั่วโมง (`GROUP BY vn`) |
| `opd_dep_queue` | คิวส่งต่อเข้าแต่ละห้องตรวจ/จุดบริการ (`vn`, `depcode`, `queue_datetime`) ใช้คำนวณ **ความแออัดรายห้องตรวจ** รายชั่วโมง (`GROUP BY depcode, vn`) |
| `kskdepartment` | ชื่อห้องตรวจ/จุดบริการ (`depcode`, `department`) ใช้แสดงชื่อและคัดกรองจุดที่ไม่ใช่ OPD ออก (`กลับบ้าน`, `ผู้ป่วยใน`, `IPD`, `ICU`) |
| `er_regist` | ทะเบียนผู้ป่วยฉุกเฉิน (`vn`) ใช้แยกสัดส่วนผู้ป่วย OPD vs ER ในภาพรวมรายวัน |

### หลักการนับที่แม่นยำ (ไม่นับซ้ำ)
1. **รายห้องตรวจ (`opd_dep_queue`)**: ใช้ `GROUP BY q.depcode, q.vn` และจับชั่วโมงจาก `HOUR(MIN(q.queue_datetime))` → **1 VN ถูกนับเพียง 1 ครั้งต่อห้องตรวจ** แม้จะถูกส่งคิวกลับเข้าห้องเดิมซ้ำ
2. **แถวรวมผู้รับบริการทั้งหมด (`ovst`)**: ใช้ `GROUP BY o.vn` และจับชั่วโมงจาก `HOUR(MIN(o.vsttime))` → แสดงจำนวนผู้ป่วยที่มาลงทะเบียนจริงในแต่ละชั่วโมง *(ไม่ใช่ผลรวมของทุกห้องตรวจ เพราะ 1 คนเดินผ่านหลายจุด เช่น ซักประวัติ → ห้องตรวจ → ห้องยา)*
3. **Portable ข้ามโรงพยาบาล**: กรองจุดที่ไม่ใช่จุดบริการ OPD ด้วยชื่อใน `kskdepartment` (`NOT LIKE '%ผู้ป่วยใน%'`, `NOT LIKE '%IPD%'`, `NOT LIKE '%ICU%'`, `NOT LIKE '%กลับบ้าน%'`) และ `depcode <> '999'` (รหัสมาตรฐานกลับบ้านของ HOSxP)

---

## 2. เกณฑ์เฉดสี Heatmap (Red Monochrome Scale)

ใช้เกณฑ์เดียวกันทั้งใน **แถวห้องตรวจ** และ **แถวรวมผู้รับบริการทั้งหมด (Footer)** ให้ตรงกับ Legend ด้านขวาบน:

| ระดับ | คลาส CSS | จำนวนผู้รับบริการ / ชม. | สีพื้นหลัง | สีตัวอักษร |
|---:|---|---:|---|---|
| 0 | `.red-0` | `0` ราย (แสดง `·`) | `#ffffff` | `#cbd5e1` |
| 1 | `.red-1` | `1 – 5` ราย | `#fff1f2` | `#881337` |
| 2 | `.red-2` | `6 – 15` ราย | `#ffe4e6` | `#9f1239` |
| 3 | `.red-3` | `16 – 25` ราย | `#fecdd3` | `#881337` |
| 4 | `.red-4` | `26 – 40` ราย | `#fda4af` | `#4c0519` |
| 5 | `.red-5` | `41 – 60` ราย | `#f43f5e` | `#ffffff` |
| 6 | `.red-6` | `> 60` ราย (แออัดมาก) | `#be123c` | `#ffffff` |

---

## 3. คำสั่ง SQL พร้อมรันใน Navicat (Portable ทุก รพ. HOSxP XE 4)

> วิธีใช้: คัดลอกทั้งบล็อกไปวางใน **Navicat Query** เปลี่ยนวันที่ตรง `@selected_date` แล้วกด Run ได้ทันที

### 3.1 ตารางความแออัดรายห้องตรวจแบบ Pivot 24 ชั่วโมง (`00`–`23` น. + `รวม`)

```sql
SET @selected_date = '2026-11-23';

SELECT
    t.depcode,
    IFNULL(k.department, CONCAT('ห้องตรวจ ', t.depcode)) AS department,
    SUM(CASE WHEN t.hr = 0  THEN 1 ELSE 0 END) AS `00`,
    SUM(CASE WHEN t.hr = 1  THEN 1 ELSE 0 END) AS `01`,
    SUM(CASE WHEN t.hr = 2  THEN 1 ELSE 0 END) AS `02`,
    SUM(CASE WHEN t.hr = 3  THEN 1 ELSE 0 END) AS `03`,
    SUM(CASE WHEN t.hr = 4  THEN 1 ELSE 0 END) AS `04`,
    SUM(CASE WHEN t.hr = 5  THEN 1 ELSE 0 END) AS `05`,
    SUM(CASE WHEN t.hr = 6  THEN 1 ELSE 0 END) AS `06`,
    SUM(CASE WHEN t.hr = 7  THEN 1 ELSE 0 END) AS `07`,
    SUM(CASE WHEN t.hr = 8  THEN 1 ELSE 0 END) AS `08`,
    SUM(CASE WHEN t.hr = 9  THEN 1 ELSE 0 END) AS `09`,
    SUM(CASE WHEN t.hr = 10 THEN 1 ELSE 0 END) AS `10`,
    SUM(CASE WHEN t.hr = 11 THEN 1 ELSE 0 END) AS `11`,
    SUM(CASE WHEN t.hr = 12 THEN 1 ELSE 0 END) AS `12`,
    SUM(CASE WHEN t.hr = 13 THEN 1 ELSE 0 END) AS `13`,
    SUM(CASE WHEN t.hr = 14 THEN 1 ELSE 0 END) AS `14`,
    SUM(CASE WHEN t.hr = 15 THEN 1 ELSE 0 END) AS `15`,
    SUM(CASE WHEN t.hr = 16 THEN 1 ELSE 0 END) AS `16`,
    SUM(CASE WHEN t.hr = 17 THEN 1 ELSE 0 END) AS `17`,
    SUM(CASE WHEN t.hr = 18 THEN 1 ELSE 0 END) AS `18`,
    SUM(CASE WHEN t.hr = 19 THEN 1 ELSE 0 END) AS `19`,
    SUM(CASE WHEN t.hr = 20 THEN 1 ELSE 0 END) AS `20`,
    SUM(CASE WHEN t.hr = 21 THEN 1 ELSE 0 END) AS `21`,
    SUM(CASE WHEN t.hr = 22 THEN 1 ELSE 0 END) AS `22`,
    SUM(CASE WHEN t.hr = 23 THEN 1 ELSE 0 END) AS `23`,
    COUNT(*) AS total_vns
FROM (
    SELECT
        q.depcode,
        q.vn,
        HOUR(MIN(q.queue_datetime)) AS hr
    FROM opd_dep_queue q
    INNER JOIN ovst o ON o.vn = q.vn
    WHERE o.vstdate = @selected_date
      AND q.queue_datetime IS NOT NULL
      AND q.depcode <> '999'
    GROUP BY q.depcode, q.vn
) t
LEFT JOIN kskdepartment k ON k.depcode = t.depcode
WHERE k.department IS NULL
   OR (
       k.department NOT LIKE '%ผู้ป่วยใน%'
       AND k.department NOT LIKE '%IPD%'
       AND k.department NOT LIKE '%ICU%'
       AND k.department NOT LIKE '%กลับบ้าน%'
   )
GROUP BY t.depcode, k.department
ORDER BY total_vns DESC;
```

---

### 3.2 แถวรวมผู้รับบริการทั้งหมดรายชั่วโมงแบบ Pivot 24 ชั่วโมง (Sticky Footer Row)

```sql
SET @selected_date = '2026-11-23';

SELECT
    'รวมผู้รับบริการทั้งหมด' AS label,
    SUM(CASE WHEN t.hr = 0  THEN 1 ELSE 0 END) AS `00`,
    SUM(CASE WHEN t.hr = 1  THEN 1 ELSE 0 END) AS `01`,
    SUM(CASE WHEN t.hr = 2  THEN 1 ELSE 0 END) AS `02`,
    SUM(CASE WHEN t.hr = 3  THEN 1 ELSE 0 END) AS `03`,
    SUM(CASE WHEN t.hr = 4  THEN 1 ELSE 0 END) AS `04`,
    SUM(CASE WHEN t.hr = 5  THEN 1 ELSE 0 END) AS `05`,
    SUM(CASE WHEN t.hr = 6  THEN 1 ELSE 0 END) AS `06`,
    SUM(CASE WHEN t.hr = 7  THEN 1 ELSE 0 END) AS `07`,
    SUM(CASE WHEN t.hr = 8  THEN 1 ELSE 0 END) AS `08`,
    SUM(CASE WHEN t.hr = 9  THEN 1 ELSE 0 END) AS `09`,
    SUM(CASE WHEN t.hr = 10 THEN 1 ELSE 0 END) AS `10`,
    SUM(CASE WHEN t.hr = 11 THEN 1 ELSE 0 END) AS `11`,
    SUM(CASE WHEN t.hr = 12 THEN 1 ELSE 0 END) AS `12`,
    SUM(CASE WHEN t.hr = 13 THEN 1 ELSE 0 END) AS `13`,
    SUM(CASE WHEN t.hr = 14 THEN 1 ELSE 0 END) AS `14`,
    SUM(CASE WHEN t.hr = 15 THEN 1 ELSE 0 END) AS `15`,
    SUM(CASE WHEN t.hr = 16 THEN 1 ELSE 0 END) AS `16`,
    SUM(CASE WHEN t.hr = 17 THEN 1 ELSE 0 END) AS `17`,
    SUM(CASE WHEN t.hr = 18 THEN 1 ELSE 0 END) AS `18`,
    SUM(CASE WHEN t.hr = 19 THEN 1 ELSE 0 END) AS `19`,
    SUM(CASE WHEN t.hr = 20 THEN 1 ELSE 0 END) AS `20`,
    SUM(CASE WHEN t.hr = 21 THEN 1 ELSE 0 END) AS `21`,
    SUM(CASE WHEN t.hr = 22 THEN 1 ELSE 0 END) AS `22`,
    SUM(CASE WHEN t.hr = 23 THEN 1 ELSE 0 END) AS `23`,
    COUNT(*) AS total_visits
FROM (
    SELECT
        o.vn,
        HOUR(MIN(o.vsttime)) AS hr
    FROM ovst o
    WHERE o.vstdate = @selected_date
      AND o.vsttime IS NOT NULL
    GROUP BY o.vn
) t;
```

---

### 3.3 คิวรีแบบ Long Format (ใช้ใน Backend / API สำหรับวนลูปสร้างตาราง 24 ชม.)

```sql
SET @selected_date = '2026-11-23';

SELECT
    t.depcode,
    IFNULL(k.department, CONCAT('ห้องตรวจ ', t.depcode)) AS dep_name,
    t.hr,
    COUNT(*) AS pt_cnt
FROM (
    SELECT
        q.depcode,
        q.vn,
        HOUR(MIN(q.queue_datetime)) AS hr
    FROM opd_dep_queue q
    INNER JOIN ovst o ON o.vn = q.vn
    WHERE o.vstdate = @selected_date
      AND q.queue_datetime IS NOT NULL
      AND q.depcode <> '999'
    GROUP BY q.depcode, q.vn
) t
LEFT JOIN kskdepartment k ON k.depcode = t.depcode
WHERE k.department IS NULL
   OR (
       k.department NOT LIKE '%ผู้ป่วยใน%'
       AND k.department NOT LIKE '%IPD%'
       AND k.department NOT LIKE '%ICU%'
       AND k.department NOT LIKE '%กลับบ้าน%'
   )
GROUP BY t.depcode, k.department, t.hr
ORDER BY t.depcode ASC, t.hr ASC;
```

---

## 4. สไตล์ตาราง (UI / CSS Standard)

ตารางความแออัดห้องตรวจ OPD รายชั่วโมง ใช้โครงสร้าง **3-Way Sticky Table (Header บน / คอลัมน์ห้องตรวจซ้าย / แถวรวมล่างพร้อมสี Heatmap)** ภายในกล่อง Scroll ความสูงคงที่:

### 4.1 โครงสร้างการตรึง (3-Way Sticky)
- **กล่อง Scroll คงที่ (`.heatmap-scroll-box`)**: ความสูงคงที่ (`max-height: 460px; overflow: auto;` และ `height: min(400px, 56dvh)` บนมือถือ)
- **ตรึงหัวคอลัมน์ชั่วโมง (`thead th`)**: `position: sticky; top: 0; z-index: 6; background: #f1f5f9;`
- **ตรึงคอลัมน์ห้องตรวจ (`tbody td.sticky-col`)**: `position: sticky; left: 0; z-index: 3; background: #fff;` (บนมือถือ `< 768px` จำกัดกว้าง `145px–155px`)
- **ตรึงแถวรวมล่าง (`tfoot td`)**: `position: sticky; bottom: 0; z-index: 6;` พร้อมใส่เฉดสี `.red-0`–`.red-6` ในแต่ละช่องชั่วโมง
- **มุมตัดบนซ้าย (`thead th.sticky-col`) และล่างซ้าย (`tfoot td.sticky-col`)**: `z-index: 9;` เพื่อไม่ให้เซลล์อื่นไหลทับ
- **ไฮไลต์ชั่วโมงปัจจุบัน (เมื่อดูข้อมูลวันนี้)**: ตีกรอบแดงตั้งตรงด้วย `.current-hour-th` + `.current-hour-td` และป้าย `ตอนนี้` (`.now-pill`)

### 4.2 CSS มาตรฐานของตาราง Heatmap

```css
.heatmap-table {
    font-size: 0.78rem;
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
}

/* Sticky Top Header */
.heatmap-table thead th {
    position: sticky;
    top: 0;
    z-index: 6;
    font-weight: 700;
    padding: 0.55rem 0.3rem;
    white-space: nowrap;
    background: #f1f5f9 !important;
    color: #475569;
    border-bottom: 1px solid #cbd5e1;
    box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05);
}
.heatmap-table thead th.sticky-col { z-index: 9; left: 0; }
.heatmap-table thead th.current-hour-th { z-index: 7; }

/* Sticky Left Column */
.heatmap-table .sticky-col {
    position: sticky;
    left: 0;
    z-index: 3;
    padding-left: 1rem !important;
    padding-right: 0.75rem !important;
    box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
}

/* Sticky Bottom Total Row (with Crowding Colors) */
.heatmap-table tfoot td {
    position: sticky;
    bottom: 0;
    z-index: 6;
    padding: 0.52rem 0.25rem;
    border-top: 2px solid #cbd5e1 !important;
    border-bottom: none !important;
    box-shadow: 0 -4px 10px rgba(15, 23, 42, 0.06);
}
.heatmap-table tfoot td.sticky-col {
    position: sticky;
    left: 0;
    bottom: 0;
    z-index: 9;
    background: #f1f5f9 !important;
    box-shadow: 2px -4px 10px rgba(15, 23, 42, 0.08);
}
.heatmap-table tfoot td.current-hour-td { z-index: 7; }
.heatmap-table tfoot td.row-total-sum { background: #f1f5f9 !important; }

/* Cells & Red Monochrome Gradient Scale */
.heatmap-table .hour-col { min-width: 34px; font-size: 0.72rem; }
.heatmap-table .heat-cell { font-weight: 700; cursor: default; border-right: 1px solid rgba(255, 255, 255, 0.65); }

.red-0 { background-color: #ffffff !important; color: #cbd5e1 !important; font-weight: 400 !important; }
.red-1 { background-color: #fff1f2 !important; color: #881337 !important; }
.red-2 { background-color: #ffe4e6 !important; color: #9f1239 !important; }
.red-3 { background-color: #fecdd3 !important; color: #881337 !important; }
.red-4 { background-color: #fda4af !important; color: #4c0519 !important; }
.red-5 { background-color: #f43f5e !important; color: #ffffff !important; }
.red-6 { background-color: #be123c !important; color: #ffffff !important; }

/* Current Hour Highlight */
.current-hour-th {
    background: #fee2e2 !important;
    color: #b91c1c !important;
    border-top: 2px solid #dc2626 !important;
    border-left: 1.5px solid #dc2626 !important;
    border-right: 1.5px solid #dc2626 !important;
}
.current-hour-td {
    border-left: 1.5px solid rgba(220, 38, 38, 0.55) !important;
    border-right: 1.5px solid rgba(220, 38, 38, 0.55) !important;
}
.now-pill {
    display: inline-block;
    font-size: 0.58rem;
    background: #dc2626;
    color: #ffffff;
    border-radius: 999px;
    padding: 0 5px;
    line-height: 1.4;
}
```

---

## 5. ไฟล์อ้างอิงในโปรเจกต์ SmartData
- Controller: `app/Http/Controllers/Hosxp/OverviewController.php` (`index`)
- View & Table: `resources/views/hosxp/overview.blade.php` (`.heatmap-table`)
- Route: `routes/web.php` (`hosxp.overview`)
