# OPD Crowding Heatmap (24 ชั่วโมง) — มาตรฐานคิวรี HOSxP XE 4 & สไตล์ตาราง (SmartData)

เอกสารนี้สรุปโครงสร้างตารางฐานข้อมูล HOSxP XE 4, นิยามการนับความแออัดห้องตรวจผู้ป่วยนอกรายชั่วโมงในรูปแบบ **`มา|รอ`** (`00:00–23:00 น.`), คำสั่ง SQL แบบ **Portable (นำไปรันได้ทุกโรงพยาบาลที่ใช้ HOSxP XE 4)** พร้อมวางรันใน **Navicat**, และมาตรฐาน **UI/CSS สไตล์ตาราง Heatmap 3-Way Sticky** ที่ใช้งานจริงในหน้า **สถานการณ์บริการวันนี้ (`hosxp.overview`)**

---

## 1. ตาราง HOSxP XE 4 ที่เกี่ยวข้อง

| ตาราง | หน้าที่ / ฟิลด์หลักที่ใช้ |
|---|---|
| `ovst` | ข้อมูลการมารับบริการผู้ป่วยนอก (`vn`, `vstdate`, `vsttime`, `cur_dep`, `ovstost`) ใช้คำนวณ **แถวรวมผู้รับบริการทั้งหมด** รายชั่วโมง (`GROUP BY vn`), เช็คจุดบริการปัจจุบัน และคัดกรองสถานะที่จบการรักษาแล้วออก |
| `opd_dep_queue` | คิวส่งต่อเข้าแต่ละห้องตรวจ/จุดบริการ (`vn`, `depcode`, `queue_datetime`, `finish_datetime`) ใช้คำนวณ **ความแออัดรายห้องตรวจ** รายชั่วโมง (`GROUP BY depcode, vn`) และสถานะปิดคิว |
| `kskdepartment` | ชื่อห้องตรวจ/จุดบริการ (`depcode`, `department`) ใช้แสดงชื่อและคัดกรองจุดที่ไม่ใช่ OPD ออก (`กลับบ้าน`, `ผู้ป่วยใน`, `IPD`, `ICU`) |
| `er_regist` | ทะเบียนผู้ป่วยฉุกเฉิน (`vn`) ใช้แยกสัดส่วนผู้ป่วย OPD vs ER ในภาพรวมรายวัน |
| `opitemrece` + `drugitems` | รายการสั่งยาจริงของ visit (`vn`, `vstdate`, `icode`) ใช้ยืนยันว่าเคสที่ส่งมาห้องยา **มีรายการสั่งยาจริง** (กันเคสหลอกที่ถูกส่งมาห้องยาทั้งที่ไม่มีใบสั่งยา) |
| `rx_stat` | สถานะห้องยา (`vn`, `review_finish_datetime`) ใช้เช็คเสริมว่าห้องยาจ่ายยาเสร็จแล้วหรือไม่ในกรณีที่เจ้าหน้าที่ไม่ได้ส่งคิวต่อไป `999` |
| `lab_head` | ใบสั่งตรวจทางห้องปฏิบัติการ (`vn`, `order_date`, `confirm_report`) ใช้เช็คเสริมว่าเคสที่อยู่ห้อง LAB มีใบสั่งแล็บจริงและรายงานผลครบแล้วหรือไม่ |

### หลักการนับที่แม่นยำ (ไม่นับซ้ำ)
1. **รายห้องตรวจ (`opd_dep_queue`)**: ใช้ `GROUP BY q.depcode, q.vn` และจับชั่วโมงจาก `HOUR(MIN(q.queue_datetime))` → **1 VN ถูกนับเพียง 1 ครั้งต่อห้องตรวจ** แม้จะถูกส่งคิวกลับเข้าห้องเดิมซ้ำ
2. **แถวรวมผู้รับบริการทั้งหมด (`ovst`)**: ใช้ `GROUP BY o.vn` และจับชั่วโมงจาก `HOUR(MIN(o.vsttime))` → แสดงจำนวนผู้ป่วยที่มาลงทะเบียนจริงในแต่ละชั่วโมง *(ไม่ใช่ผลรวมของทุกห้องตรวจ เพราะ 1 คนเดินผ่านหลายจุด เช่น ซักประวัติ → ห้องตรวจ → ห้องยา)*
3. **Portable ข้ามโรงพยาบาล**: กรองจุดที่ไม่ใช่จุดบริการ OPD ด้วยชื่อใน `kskdepartment` (`NOT LIKE '%ผู้ป่วยใน%'`, `NOT LIKE '%IPD%'`, `NOT LIKE '%ICU%'`, `NOT LIKE '%กลับบ้าน%'`) และ `depcode <> '999'` (รหัสมาตรฐานกลับบ้านของ HOSxP; ใน SmartData กันรหัส `014` ผู้ป่วยในเพิ่มด้วย)

### นิยามการนับ "จำนวนที่รอ" (รูปแบบ `มา|รอ` — ค้างรอ ณ ปัจจุบัน)
แต่ละช่องในตารางแสดงเป็น **`มา|รอ`** (รวมถึง `|0` เมื่อเคลียร์คิวหมดแล้ว) โดยสีพื้นหลัง Heatmap ยังอิงตามจำนวน **มา** ส่วนเลขหลัง `|` คือ **จำนวนผู้ป่วยที่ยังค้างรออยู่ที่จุดบริการนั้น ณ ปัจจุบัน** แยกตามชั่วโมงที่ส่งเข้าคิว:
- **เงื่อนไขหลักของรายห้องตรวจ**: นับ `is_waiting = 1` เมื่อครบทุกข้อ:
  1. `ovst.cur_dep = q.depcode` — ผู้ป่วยยังอยู่ที่ห้องนี้ ยังไม่ถูกส่งต่อไปห้องอื่น กลับบ้าน (`999`) หรือ Admit (`014`)
  2. `IFNULL(ovst.ovstost, '') NOT IN ('01'..'18','52','54')` — ตัดเคสที่จบกระบวนการ OPD ชัดเจนแล้วออก (Admit `01`–`14`, เสียชีวิต/ปฏิเสธ/หนีกลับ `15`–`18`/`52`, ส่งต่อ `54`)
  3. `MAX(q.finish_datetime) IS NULL` และ `DATE(MAX(q.queue_datetime)) = @selected_date` — คิวในห้องยังไม่ปิด และตัดคิวที่เกิดจากการเปิดแฟ้มแก้ไขย้อนหลังข้ามวันออก
  4. **เงื่อนไขเสริมเฉพาะจุดปลายทาง** *(ป้องกันตัวเลขค้างหลอกหลังจบบริการ)*:
     - **ห้องยา / เภสัช** (`018`, `025`, `042` หรือชื่อแผนก `%ห้องยา%` / `%เภสัช%`): นับว่ารอรับยาเฉพาะเคสที่ **มีรายการสั่งยาจริง** (`opitemrece` + `drugitems`) และ `MAX(rx_stat.review_finish_datetime) IS NULL`
     - **ห้อง LAB** (`007` หรือชื่อแผนก `%LAB%`): นับว่ารอเฉพาะเคสที่ **มีใบสั่งแล็บจริง** ใน `lab_head` และยังมีรายการที่ยังไม่ `confirm_report = 'Y'`
- **เงื่อนไขของแถวรวมผู้รับบริการทั้งหมด**: ใช้เงื่อนไขเดียวกันโดยตรวจจาก `ovst.cur_dep` ของแต่ละ `vn` ทำให้ยอดรวมค้างรอของแถวสรุปตรงกับผลรวมค้างรอของทุกห้องตรวจ
- **หมายเหตุ**:
  - เหตุผลที่ไม่ใช้ `tx_status = 'W'` อย่างเดียว: ใน HOSxP XE 4 หลายแผนก (เช่น ห้องยา NCD และห้องตรวจบางส่วน) คงค่า `tx_status = 'W'` ไว้แม้จะบันทึก `finish_datetime` หรือจ่ายยา/ส่งต่อแล้ว
  - กรณีดู **วันย้อนหลัง** แล้วพบตัวเลข `> 0` เหลืออยู่เพียงเล็กน้อย (เช่น ห้องเก็บเงิน) หมายถึงคิวที่เจ้าหน้าที่ลืมกดปิด/ลืมส่งต่อไปจุด `999` (กลับบ้าน) ไม่ใช่ผู้ป่วยที่ยังค้างอยู่ในโรงพยาบาลจริง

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

### 3.1 ตารางความแออัดรายห้องตรวจแบบ Pivot 24 ชั่วโมง รูปแบบ `มา|รอ` (`00`–`23` น. + `รวม`)

```sql
SET @selected_date = '2026-11-27';

SELECT
    t.depcode,
    IFNULL(k.department, CONCAT('ห้องตรวจ ', t.depcode)) AS department,
    IF(SUM(t.hr = 0)  > 0, CONCAT(SUM(t.hr = 0),  '|', SUM(CASE WHEN t.hr = 0  THEN t.is_waiting ELSE 0 END)), '·') AS `00`,
    IF(SUM(t.hr = 1)  > 0, CONCAT(SUM(t.hr = 1),  '|', SUM(CASE WHEN t.hr = 1  THEN t.is_waiting ELSE 0 END)), '·') AS `01`,
    IF(SUM(t.hr = 2)  > 0, CONCAT(SUM(t.hr = 2),  '|', SUM(CASE WHEN t.hr = 2  THEN t.is_waiting ELSE 0 END)), '·') AS `02`,
    IF(SUM(t.hr = 3)  > 0, CONCAT(SUM(t.hr = 3),  '|', SUM(CASE WHEN t.hr = 3  THEN t.is_waiting ELSE 0 END)), '·') AS `03`,
    IF(SUM(t.hr = 4)  > 0, CONCAT(SUM(t.hr = 4),  '|', SUM(CASE WHEN t.hr = 4  THEN t.is_waiting ELSE 0 END)), '·') AS `04`,
    IF(SUM(t.hr = 5)  > 0, CONCAT(SUM(t.hr = 5),  '|', SUM(CASE WHEN t.hr = 5  THEN t.is_waiting ELSE 0 END)), '·') AS `05`,
    IF(SUM(t.hr = 6)  > 0, CONCAT(SUM(t.hr = 6),  '|', SUM(CASE WHEN t.hr = 6  THEN t.is_waiting ELSE 0 END)), '·') AS `06`,
    IF(SUM(t.hr = 7)  > 0, CONCAT(SUM(t.hr = 7),  '|', SUM(CASE WHEN t.hr = 7  THEN t.is_waiting ELSE 0 END)), '·') AS `07`,
    IF(SUM(t.hr = 8)  > 0, CONCAT(SUM(t.hr = 8),  '|', SUM(CASE WHEN t.hr = 8  THEN t.is_waiting ELSE 0 END)), '·') AS `08`,
    IF(SUM(t.hr = 9)  > 0, CONCAT(SUM(t.hr = 9),  '|', SUM(CASE WHEN t.hr = 9  THEN t.is_waiting ELSE 0 END)), '·') AS `09`,
    IF(SUM(t.hr = 10) > 0, CONCAT(SUM(t.hr = 10), '|', SUM(CASE WHEN t.hr = 10 THEN t.is_waiting ELSE 0 END)), '·') AS `10`,
    IF(SUM(t.hr = 11) > 0, CONCAT(SUM(t.hr = 11), '|', SUM(CASE WHEN t.hr = 11 THEN t.is_waiting ELSE 0 END)), '·') AS `11`,
    IF(SUM(t.hr = 12) > 0, CONCAT(SUM(t.hr = 12), '|', SUM(CASE WHEN t.hr = 12 THEN t.is_waiting ELSE 0 END)), '·') AS `12`,
    IF(SUM(t.hr = 13) > 0, CONCAT(SUM(t.hr = 13), '|', SUM(CASE WHEN t.hr = 13 THEN t.is_waiting ELSE 0 END)), '·') AS `13`,
    IF(SUM(t.hr = 14) > 0, CONCAT(SUM(t.hr = 14), '|', SUM(CASE WHEN t.hr = 14 THEN t.is_waiting ELSE 0 END)), '·') AS `14`,
    IF(SUM(t.hr = 15) > 0, CONCAT(SUM(t.hr = 15), '|', SUM(CASE WHEN t.hr = 15 THEN t.is_waiting ELSE 0 END)), '·') AS `15`,
    IF(SUM(t.hr = 16) > 0, CONCAT(SUM(t.hr = 16), '|', SUM(CASE WHEN t.hr = 16 THEN t.is_waiting ELSE 0 END)), '·') AS `16`,
    IF(SUM(t.hr = 17) > 0, CONCAT(SUM(t.hr = 17), '|', SUM(CASE WHEN t.hr = 17 THEN t.is_waiting ELSE 0 END)), '·') AS `17`,
    IF(SUM(t.hr = 18) > 0, CONCAT(SUM(t.hr = 18), '|', SUM(CASE WHEN t.hr = 18 THEN t.is_waiting ELSE 0 END)), '·') AS `18`,
    IF(SUM(t.hr = 19) > 0, CONCAT(SUM(t.hr = 19), '|', SUM(CASE WHEN t.hr = 19 THEN t.is_waiting ELSE 0 END)), '·') AS `19`,
    IF(SUM(t.hr = 20) > 0, CONCAT(SUM(t.hr = 20), '|', SUM(CASE WHEN t.hr = 20 THEN t.is_waiting ELSE 0 END)), '·') AS `20`,
    IF(SUM(t.hr = 21) > 0, CONCAT(SUM(t.hr = 21), '|', SUM(CASE WHEN t.hr = 21 THEN t.is_waiting ELSE 0 END)), '·') AS `21`,
    IF(SUM(t.hr = 22) > 0, CONCAT(SUM(t.hr = 22), '|', SUM(CASE WHEN t.hr = 22 THEN t.is_waiting ELSE 0 END)), '·') AS `22`,
    IF(SUM(t.hr = 23) > 0, CONCAT(SUM(t.hr = 23), '|', SUM(CASE WHEN t.hr = 23 THEN t.is_waiting ELSE 0 END)), '·') AS `23`,
    CONCAT(COUNT(*), '|', SUM(t.is_waiting)) AS `รวม (มา|รอ)`,
    COUNT(*) AS total_vns,
    SUM(t.is_waiting) AS total_waiting
FROM (
    SELECT
        q.depcode,
        q.vn,
        HOUR(MIN(q.queue_datetime)) AS hr,
        CASE
            WHEN MAX(o.cur_dep) = q.depcode
             AND IFNULL(MAX(o.ovstost), '') NOT IN ('01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18','52','54')
             AND MAX(q.finish_datetime) IS NULL
             AND DATE(MAX(q.queue_datetime)) = @selected_date
             AND (
                 (IFNULL(MAX(kd.department), '') NOT LIKE '%ห้องยา%' AND IFNULL(MAX(kd.department), '') NOT LIKE '%เภสัช%')
                 OR (MAX(drg.vn) IS NOT NULL AND MAX(r.review_finish_datetime) IS NULL)
             )
             AND (
                 IFNULL(MAX(kd.department), '') NOT LIKE '%LAB%'
                 OR (MAX(lh.vn) IS NOT NULL AND IFNULL(MAX(lh.all_confirmed), 0) = 0)
             )
            THEN 1 ELSE 0
        END AS is_waiting
    FROM opd_dep_queue q
    INNER JOIN ovst o ON o.vn = q.vn
    LEFT JOIN kskdepartment kd ON kd.depcode = q.depcode
    LEFT JOIN (
        SELECT DISTINCT op.vn
        FROM opitemrece op
        INNER JOIN drugitems di ON di.icode = op.icode
        WHERE op.vstdate = @selected_date
    ) drg ON drg.vn = q.vn
    LEFT JOIN (
        SELECT vn, MAX(review_finish_datetime) AS review_finish_datetime
        FROM rx_stat
        WHERE review_finish_datetime BETWEEN CONCAT(@selected_date, ' 00:00:00') AND CONCAT(@selected_date, ' 23:59:59')
        GROUP BY vn
    ) r ON r.vn = q.vn
    LEFT JOIN (
        SELECT vn, MIN(CASE WHEN confirm_report = 'Y' THEN 1 ELSE 0 END) AS all_confirmed
        FROM lab_head
        WHERE order_date = @selected_date
        GROUP BY vn
    ) lh ON lh.vn = q.vn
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

### 3.2 แถวรวมผู้รับบริการทั้งหมดรายชั่วโมงแบบ Pivot 24 ชั่วโมง รูปแบบ `มา|รอ` (Sticky Footer Row)

```sql
SET @selected_date = '2026-11-27';

SELECT
    'รวมผู้รับบริการทั้งหมด' AS label,
    IF(SUM(t.hr = 0)  > 0, CONCAT(SUM(t.hr = 0),  '|', SUM(CASE WHEN t.hr = 0  THEN t.is_waiting ELSE 0 END)), '·') AS `00`,
    IF(SUM(t.hr = 1)  > 0, CONCAT(SUM(t.hr = 1),  '|', SUM(CASE WHEN t.hr = 1  THEN t.is_waiting ELSE 0 END)), '·') AS `01`,
    IF(SUM(t.hr = 2)  > 0, CONCAT(SUM(t.hr = 2),  '|', SUM(CASE WHEN t.hr = 2  THEN t.is_waiting ELSE 0 END)), '·') AS `02`,
    IF(SUM(t.hr = 3)  > 0, CONCAT(SUM(t.hr = 3),  '|', SUM(CASE WHEN t.hr = 3  THEN t.is_waiting ELSE 0 END)), '·') AS `03`,
    IF(SUM(t.hr = 4)  > 0, CONCAT(SUM(t.hr = 4),  '|', SUM(CASE WHEN t.hr = 4  THEN t.is_waiting ELSE 0 END)), '·') AS `04`,
    IF(SUM(t.hr = 5)  > 0, CONCAT(SUM(t.hr = 5),  '|', SUM(CASE WHEN t.hr = 5  THEN t.is_waiting ELSE 0 END)), '·') AS `05`,
    IF(SUM(t.hr = 6)  > 0, CONCAT(SUM(t.hr = 6),  '|', SUM(CASE WHEN t.hr = 6  THEN t.is_waiting ELSE 0 END)), '·') AS `06`,
    IF(SUM(t.hr = 7)  > 0, CONCAT(SUM(t.hr = 7),  '|', SUM(CASE WHEN t.hr = 7  THEN t.is_waiting ELSE 0 END)), '·') AS `07`,
    IF(SUM(t.hr = 8)  > 0, CONCAT(SUM(t.hr = 8),  '|', SUM(CASE WHEN t.hr = 8  THEN t.is_waiting ELSE 0 END)), '·') AS `08`,
    IF(SUM(t.hr = 9)  > 0, CONCAT(SUM(t.hr = 9),  '|', SUM(CASE WHEN t.hr = 9  THEN t.is_waiting ELSE 0 END)), '·') AS `09`,
    IF(SUM(t.hr = 10) > 0, CONCAT(SUM(t.hr = 10), '|', SUM(CASE WHEN t.hr = 10 THEN t.is_waiting ELSE 0 END)), '·') AS `10`,
    IF(SUM(t.hr = 11) > 0, CONCAT(SUM(t.hr = 11), '|', SUM(CASE WHEN t.hr = 11 THEN t.is_waiting ELSE 0 END)), '·') AS `11`,
    IF(SUM(t.hr = 12) > 0, CONCAT(SUM(t.hr = 12), '|', SUM(CASE WHEN t.hr = 12 THEN t.is_waiting ELSE 0 END)), '·') AS `12`,
    IF(SUM(t.hr = 13) > 0, CONCAT(SUM(t.hr = 13), '|', SUM(CASE WHEN t.hr = 13 THEN t.is_waiting ELSE 0 END)), '·') AS `13`,
    IF(SUM(t.hr = 14) > 0, CONCAT(SUM(t.hr = 14), '|', SUM(CASE WHEN t.hr = 14 THEN t.is_waiting ELSE 0 END)), '·') AS `14`,
    IF(SUM(t.hr = 15) > 0, CONCAT(SUM(t.hr = 15), '|', SUM(CASE WHEN t.hr = 15 THEN t.is_waiting ELSE 0 END)), '·') AS `15`,
    IF(SUM(t.hr = 16) > 0, CONCAT(SUM(t.hr = 16), '|', SUM(CASE WHEN t.hr = 16 THEN t.is_waiting ELSE 0 END)), '·') AS `16`,
    IF(SUM(t.hr = 17) > 0, CONCAT(SUM(t.hr = 17), '|', SUM(CASE WHEN t.hr = 17 THEN t.is_waiting ELSE 0 END)), '·') AS `17`,
    IF(SUM(t.hr = 18) > 0, CONCAT(SUM(t.hr = 18), '|', SUM(CASE WHEN t.hr = 18 THEN t.is_waiting ELSE 0 END)), '·') AS `18`,
    IF(SUM(t.hr = 19) > 0, CONCAT(SUM(t.hr = 19), '|', SUM(CASE WHEN t.hr = 19 THEN t.is_waiting ELSE 0 END)), '·') AS `19`,
    IF(SUM(t.hr = 20) > 0, CONCAT(SUM(t.hr = 20), '|', SUM(CASE WHEN t.hr = 20 THEN t.is_waiting ELSE 0 END)), '·') AS `20`,
    IF(SUM(t.hr = 21) > 0, CONCAT(SUM(t.hr = 21), '|', SUM(CASE WHEN t.hr = 21 THEN t.is_waiting ELSE 0 END)), '·') AS `21`,
    IF(SUM(t.hr = 22) > 0, CONCAT(SUM(t.hr = 22), '|', SUM(CASE WHEN t.hr = 22 THEN t.is_waiting ELSE 0 END)), '·') AS `22`,
    IF(SUM(t.hr = 23) > 0, CONCAT(SUM(t.hr = 23), '|', SUM(CASE WHEN t.hr = 23 THEN t.is_waiting ELSE 0 END)), '·') AS `23`,
    CONCAT(COUNT(*), '|', SUM(t.is_waiting)) AS `รวม (มา|รอ)`,
    COUNT(*) AS total_visits,
    SUM(t.is_waiting) AS total_waiting
FROM (
    SELECT
        o.vn,
        HOUR(MIN(o.vsttime)) AS hr,
        CASE
            WHEN MAX(o.cur_dep) IS NOT NULL
             AND MAX(o.cur_dep) <> '999'
             AND IFNULL(MAX(o.ovstost), '') NOT IN ('01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18','52','54')
             AND (
                 MAX(kd.department) IS NULL
                 OR (
                     MAX(kd.department) NOT LIKE '%ผู้ป่วยใน%'
                     AND MAX(kd.department) NOT LIKE '%IPD%'
                     AND MAX(kd.department) NOT LIKE '%ICU%'
                     AND MAX(kd.department) NOT LIKE '%กลับบ้าน%'
                 )
             )
             AND MAX(qcur.finish_datetime) IS NULL
             AND (MAX(qcur.queue_datetime) IS NULL OR DATE(MAX(qcur.queue_datetime)) = @selected_date)
             AND (
                 (IFNULL(MAX(kd.department), '') NOT LIKE '%ห้องยา%' AND IFNULL(MAX(kd.department), '') NOT LIKE '%เภสัช%')
                 OR (MAX(drg.vn) IS NOT NULL AND MAX(r.review_finish_datetime) IS NULL)
             )
             AND (
                 IFNULL(MAX(kd.department), '') NOT LIKE '%LAB%'
                 OR (MAX(lh.vn) IS NOT NULL AND IFNULL(MAX(lh.all_confirmed), 0) = 0)
             )
            THEN 1 ELSE 0
        END AS is_waiting
    FROM ovst o
    LEFT JOIN kskdepartment kd ON kd.depcode = o.cur_dep
    LEFT JOIN opd_dep_queue qcur ON qcur.vn = o.vn AND qcur.depcode = o.cur_dep
    LEFT JOIN (
        SELECT DISTINCT op.vn
        FROM opitemrece op
        INNER JOIN drugitems di ON di.icode = op.icode
        WHERE op.vstdate = @selected_date
    ) drg ON drg.vn = o.vn
    LEFT JOIN (
        SELECT vn, MAX(review_finish_datetime) AS review_finish_datetime
        FROM rx_stat
        WHERE review_finish_datetime BETWEEN CONCAT(@selected_date, ' 00:00:00') AND CONCAT(@selected_date, ' 23:59:59')
        GROUP BY vn
    ) r ON r.vn = o.vn
    LEFT JOIN (
        SELECT vn, MIN(CASE WHEN confirm_report = 'Y' THEN 1 ELSE 0 END) AS all_confirmed
        FROM lab_head
        WHERE order_date = @selected_date
        GROUP BY vn
    ) lh ON lh.vn = o.vn
    WHERE o.vstdate = @selected_date
      AND o.vsttime IS NOT NULL
    GROUP BY o.vn
) t;
```

---

### 3.3 คิวรีแบบ Long Format (ใช้ใน Backend / API สำหรับวนลูปสร้างตาราง 24 ชม.)

```sql
SET @selected_date = '2026-11-27';

SELECT
    t.depcode,
    IFNULL(k.department, CONCAT('ห้องตรวจ ', t.depcode)) AS dep_name,
    t.hr,
    COUNT(*) AS pt_cnt,
    SUM(t.is_waiting) AS wait_cnt
FROM (
    SELECT
        q.depcode,
        q.vn,
        HOUR(MIN(q.queue_datetime)) AS hr,
        CASE
            WHEN MAX(o.cur_dep) = q.depcode
             AND IFNULL(MAX(o.ovstost), '') NOT IN ('01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18','52','54')
             AND MAX(q.finish_datetime) IS NULL
             AND DATE(MAX(q.queue_datetime)) = @selected_date
             AND (
                 (IFNULL(MAX(kd.department), '') NOT LIKE '%ห้องยา%' AND IFNULL(MAX(kd.department), '') NOT LIKE '%เภสัช%')
                 OR (MAX(drg.vn) IS NOT NULL AND MAX(r.review_finish_datetime) IS NULL)
             )
             AND (
                 IFNULL(MAX(kd.department), '') NOT LIKE '%LAB%'
                 OR (MAX(lh.vn) IS NOT NULL AND IFNULL(MAX(lh.all_confirmed), 0) = 0)
             )
            THEN 1 ELSE 0
        END AS is_waiting
    FROM opd_dep_queue q
    INNER JOIN ovst o ON o.vn = q.vn
    LEFT JOIN kskdepartment kd ON kd.depcode = q.depcode
    LEFT JOIN (
        SELECT DISTINCT op.vn
        FROM opitemrece op
        INNER JOIN drugitems di ON di.icode = op.icode
        WHERE op.vstdate = @selected_date
    ) drg ON drg.vn = q.vn
    LEFT JOIN (
        SELECT vn, MAX(review_finish_datetime) AS review_finish_datetime
        FROM rx_stat
        WHERE review_finish_datetime BETWEEN CONCAT(@selected_date, ' 00:00:00') AND CONCAT(@selected_date, ' 23:59:59')
        GROUP BY vn
    ) r ON r.vn = q.vn
    LEFT JOIN (
        SELECT vn, MIN(CASE WHEN confirm_report = 'Y' THEN 1 ELSE 0 END) AS all_confirmed
        FROM lab_head
        WHERE order_date = @selected_date
        GROUP BY vn
    ) lh ON lh.vn = q.vn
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

> **หมายเหตุสำหรับ SmartData (`OverviewController.php`)**: ในโค้ดจริงกำหนดรหัสแผนกเฉพาะของโรงพยาบาลไว้เป็น constant (`EXCLUDED_OPD_DEPS = ['999', '014']`, `PHARMACY_OPD_DEPS = ['018', '025', '042']`, `LAB_OPD_DEPS = ['007']`, `FINALIZED_OVSTOST`) เพื่อให้คิวรีเร็วที่สุดโดยไม่ต้อง `JOIN kskdepartment` ซ้ำใน Subquery ส่วนคำสั่ง SQL ด้านบนใช้ชื่อแผนก (`%ห้องยา%`, `%เภสัช%`, `%LAB%`) เพื่อให้ Portable นำไปรันได้ทันทีในทุกโรงพยาบาลที่ใช้ HOSxP XE 4

---

## 4. สไตล์ตาราง (UI / CSS Standard)

ตารางความแออัดห้องตรวจ OPD รายชั่วโมง ใช้โครงสร้าง **3-Way Sticky Table (Header บน / คอลัมน์ห้องตรวจซ้าย / แถวรวมล่างพร้อมสี Heatmap)** ภายในกล่อง Scroll ความสูงคงที่:

### 4.1 โครงสร้างการตรึง (3-Way Sticky)
- **กล่อง Scroll คงที่ (`.heatmap-scroll-box`)**: ความสูงคงที่ (`max-height: 460px; overflow: auto;` และ `height: min(400px, 56dvh)` บนมือถือ)
- **ตรึงหัวคอลัมน์ชั่วโมง (`thead th`)**: `position: sticky; top: 0; z-index: 6; background: #f1f5f9;`
- **ตรึงคอลัมน์ห้องตรวจ (`tbody td.sticky-col`)**: `position: sticky; left: 0; z-index: 3; background: #fff;` (บนมือถือ `< 768px` จำกัดกว้าง `145px–155px`)
- **ตรึงแถวรวมล่าง (`tfoot td`)**: `position: sticky; bottom: 0; z-index: 6;` พร้อมใส่เฉดสี `.red-0`–`.red-6` ในแต่ละช่องชั่วโมง
- **มุมตัดบนซ้าย (`thead th.sticky-col`) และล่างซ้าย (`tfoot td.sticky-col`)**: `z-index: 9;` เพื่อไม่ให้เซลล์อื่นไหลทับ
- **การแสดงผลรูปแบบ `มา|รอ`**: ทุกช่องที่มีผู้รับบริการ (`มา > 0`) แสดงเป็น `มา|รอ` รวมถึง `|0` โดยเลข `0` จะจางลง (`.heat-wait.no-wait`) เพื่อไม่แย่งสายตา ส่วนกรณีมีผู้ป่วยค้างรอ (`รอ > 0`) จะเน้นด้วยป้ายสีเหลืองอำพัน (`.heat-wait.has-wait`) ให้อ่านชัดทั้งบนพื้นสีแดงอ่อนและแดงเข้ม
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

/* Cells & Arrived|Waiting Pair Styling */
.heatmap-table .hour-col { min-width: 48px; font-size: 0.72rem; }
.heatmap-table .heat-cell {
    font-weight: 700;
    cursor: default;
    border-right: 1px solid rgba(255, 255, 255, 0.65);
    white-space: nowrap;
}
.heatmap-table .heat-pair {
    display: inline-flex;
    align-items: baseline;
    justify-content: center;
    gap: 1px;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.heatmap-table .heat-sep { opacity: 0.42; font-weight: 400; font-size: 0.68rem; }
.heatmap-table .heat-wait { font-size: 0.68rem; line-height: 1.25; }
.heatmap-table .heat-wait.no-wait { opacity: 0.55; font-weight: 500; }
.heatmap-table .heat-wait.has-wait {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid rgba(180, 83, 9, 0.28);
    padding: 0 3px;
    border-radius: 4px;
    font-weight: 800;
}

/* Red Monochrome Gradient Scale */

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
