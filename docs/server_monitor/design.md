# Server Monitor — การเก็บข้อมูลและการแสดงผลย้อนหลัง

หน้า: `admin.servers.*` (`app/Http/Controllers/Admin/ServerMonitorController.php`)
ผู้ดูแลระบบ + ผู้ดูแลโปรแกรมดูได้ · แก้ไขเครื่อง/Token/ตั้งค่าเฉพาะผู้ดูแลโปรแกรม (GEMINI.md ข้อ 2)

## 1. ชั้นข้อมูล

| ชั้น | ที่เก็บ | เขียนเมื่อ | เก็บนาน (ตั้งค่าได้) | ใช้แสดง |
|---|---|---|---|---|
| Live | Cache `srv_mon_live_buf_{host}` | ทุก 5 วิ (`ServerMonitorService::LIVE_INTERVAL_SEC`) ตอนมีคนเปิดแท็บ "ปัจจุบัน" | 60 จุด (5 นาที) | กราฟ Live, Top Processes |
| รายนาที | Cache `srv_mon_min_buf_{host}` | ทุกรอบปกติ (60 วิ) | 60 จุด | กราฟ 15 / 30 นาที / 1 ชม. |
| ค่าล่าสุด | `server_hosts.latest_metrics` | ทุกรอบ (UPDATE ทับ) | — | การ์ดค่าล่าสุด |
| เหตุการณ์ | `server_metric_snapshots` | ผิดปกติ: จุดแรกทันที แล้วทุก 5 นาที (`ABNORMAL_SNAPSHOT_MINUTES`) · เปลี่ยนสถานะ: ทันที · ปกติ: ชั่วโมงละ 1 จุด | `retention_days` (14) | fallback กราฟปัจจุบันเมื่อ Cache ว่าง |
| รายชั่วโมง | `server_metric_hourly` | ทุกรอบปกติ: สะสม `*_sum`, `*_max`, `samples` | `hourly_retention_days` (400) | เลือกวัน → รายชั่วโมง, การ์ด "วันนี้" |
| รายวัน | `server_metric_daily` | วันละครั้ง (หลัง 00:05) รวมจากรายชั่วโมง | `daily_retention_days` (1095) | เลือกเดือน → รายวัน, เลือกปีงบ → รายเดือน |
| Disk | `server_disk_daily` | ชั่วโมงละครั้ง 1 แถว/mount/วัน | `daily_retention_days` | ตาราง Disk แยก mount, คาดการณ์วันเต็ม |

- **ไม่มีตารางรายเดือน/รายปี** — คำนวณจากรายวันตอน query (ค่าเฉลี่ยถ่วงน้ำหนักด้วย `samples`)
- ค่าเฉลี่ย = `*_sum / samples` · `samples` ≈ นาทีที่ online (Agent ส่งทุก 60 วิ) · Uptime % = `online_minutes / expected_minutes` (นับตั้งแต่ข้อมูลแรกของเครื่อง)
- Live frame (`live: true`) **ไม่**นับเข้าสถิติ — Agent ยังส่งรอบปกติทุก 60 วิระหว่างโหมด Live
- สถิติรายชั่วโมง/Disk ไม่พึ่ง Cache (Cache ใช้แค่ ring buffer และตัวล็อกชั่วโมงละครั้งของ Disk) จึงไม่หายตอน `optimize:clear`
- `day` / `hour_at` เขียนเป็นข้อความ `Y-m-d` / `Y-m-d H:00:00` (ไม่ cast) เพื่อให้ where/unique ตรงกันทั้ง MySQL และ sqlite
- ประมาณการ 15 เครื่อง: hourly ~144k แถว · daily ~16k · disk ~50k · รวม < 60 MB

**ต้องมี scheduler** (`php artisan schedule:run` ทุกนาทีผ่าน cron / Task Scheduler — `docs/standards/go_service_laravel.md`) สำหรับ rollup รายวัน, ลบข้อมูลเก่า, Alert คาดการณ์ Disk และตรวจเครื่อง Offline · ถ้า scheduler ไม่ทำงาน แท็บย้อนหลังยังแสดงได้ (วันที่ยังไม่ rollup คำนวณสดจากรายชั่วโมง) แต่ข้อมูลเก่าจะไม่ถูกลบและไม่มี Alert Offline/Disk · เครื่อง dev รัน `php artisan schedule:work`

โค้ด: `app/Services/ServerMonitor/ServerMonitorHistoryService.php` (บันทึก, rollup, prune, forecast, summary) เรียกจาก `ServerMonitorService::ingest()` และ `checkOfflineHostsAndPrune()` (scheduler `server-monitor:check` ทุก 1 นาที)

### Disk ทำงาน (Disk Activity) vs พื้นที่ Disk

- **พื้นที่ Disk** (`disk_percent`) = % พื้นที่ที่ใช้ไปของ mount ที่เต็มที่สุด
- **Disk ทำงาน** (`disk_busy_percent`, Agent v1.3.0+) = % เวลาที่ physical disk ทำงาน (ค่าสูงสุดของทุก disk) เหมือนคอลัมน์ Disk ใน Task Manager + `disk_read_mbs` / `disk_write_mbs` รวมทุก disk
  - Linux: delta ของ `/proc/diskstats` (io_ticks, sectors) เฉพาะ whole disk (sd*, vd*, xvd*, nvme*n*, mmcblk*) เทียบรอบก่อน
  - Windows: `Win32_PerfFormattedData_PerfDisk_PhysicalDisk` (100 − PercentIdleTime, DiskRead/WriteBytesPersec)
  - Top Processes: `disk_mbs` = อ่าน+เขียน MB/s ต่อ process (Linux `/proc/<pid>/io`, Windows IORead/WriteBytesPersec ซึ่งรวม I/O อื่นด้วย) · Linux Agent v1.3.1+ ส่งชุดรวม **Top 10 RAM + Top 10 CPU** (dedupe สูงสุด 20 แถว, เรียง `mem_mb` มากไปน้อย) และ `ServerMonitorService::pushLiveCache()` เก็บสูงสุด 20 แถว เพื่อให้หน้าเว็บเรียงแสดง Top 10 RAM หรือ Top 10 CPU ได้จริง (v1.3.0 เดิมดึงเฉพาะ `--sort=-pcpu`)
- เก็บใน hourly (`io_busy_sum/max`, `io_read_sum/max`, `io_write_sum/max`) และ daily (`io_*_avg/max`) — ค่าเฉลี่ยหารเฉพาะ samples ที่มีค่า (ช่วงก่อนอัปเดต Agent ไม่ดึงค่าลง)
- Agent รุ่นเก่าไม่ส่งค่านี้ → การ์ดแสดง "ต้องอัปเดต Agent เป็น v1.3.0"

### แก้ Go Agent (`server-agent/`)

เพิ่ม `Version` ใน `server-agent/cmd/smartdata-agent/main.go` → รัน `server-agent\build.ps1 -Version <x.y.z>` (รัน go test + build Linux/Windows ลง `bin/`) → commit `bin/` ด้วย (ปุ่ม Update Version ของ production ใช้ git pull) → แต่ละเครื่องดาวน์โหลด Agent ใหม่จากปุ่ม "จัดการ / อัปเดต Agent" แล้วติดตั้งทับ

## 2. คาดการณ์ Disk เต็ม

- ต่อ mount: linear regression ของ `used_gb_last` ช่วง 30 วันล่าสุด (ต้อง ≥ 7 วัน) → GB/วัน → `(total - used) / GB ต่อวัน`
- ถ้า `total_gb` เปลี่ยนเกิน 1% (ขยาย/เปลี่ยน Disk) เริ่มนับแนวโน้มใหม่จากวันนั้น
- Alert `disk_forecast` (key `disk_forecast:{host}:{mount}`): warning เมื่อเหลือ < `disk_forecast_warn_days` (14), critical < `disk_forecast_crit_days` (3) — ประเมินวันละครั้งพร้อม rollup
- ข้าม mount ชั่วคราว: tmpfs/devtmpfs/overlay/squashfs, `/dev/loop*`, `/run`, `/snap`, `/sys`, `/proc`

## 3. หน้า detail (`resources/views/admin/servers/show.blade.php`)

**แท็บ "ปัจจุบัน"** (วันนี้): การ์ดค่าล่าสุด (CPU, RAM + Swap, Disk ทำงาน + อ่าน/เขียน MB/s, Network — พื้นที่ Disk ดูในตาราง "พื้นที่จัดเก็บแยก Mount") · การ์ด "วันนี้" (CPU/RAM เฉลี่ย-สูงสุด + เวลา, Online %) · กราฟ Live / 15 นาที / 30 นาที / 1 ชม. · Top 10 Processes · Services · Disk (+ คาดว่าเต็มใน) · Security Events
- **อัปเดตอัตโนมัติ (ไม่ต้องกด refresh):** กราฟ Live + การ์ดค่าล่าสุด + Top Processes ทุก 5 วิ (ช่วง 15/30/60 นาที หรือปิด Live → ทุก 30 วิ) · การ์ด "วันนี้" + Services + Mount + Security Events ทุก 30 วิ (`metrics?panels=1` ส่ง HTML จาก partial `_today_card` / `_services_disks` / `_security_events` ตัวเดียวกับตอนเปิดหน้า)
- Live polling ทำงานเฉพาะตอนแท็บนี้เปิด (สลับแท็บ → Live Watch หมดอายุ 30 วิ → Agent กลับไปส่งทุก 60 วิ)

**แท็บ "ย้อนหลัง"** (`_tab_history.blade.php`, route `admin.servers.history-summary`):

| เลือก | แสดง | query |
|---|---|---|
| ปีงบ | 12 เดือน ต.ค.–ก.ย. | `?level=year&by=2570` |
| เดือน | รายวันถึงวันนี้ | `?level=month&ym=2026-12` |
| วัน | รายชั่วโมงถึงชั่วโมงปัจจุบัน + Alert ของวันนั้น | `?level=day&date=2026-12-23` |

- **กราฟทั้ง 2 แท็บแบบ Task Manager:** CPU % · Memory % · Disk % (เวลาที่ Disk ทำงาน) · Network (RX+TX kbps, แกนขวา) + checkbox เลือกเส้นที่แสดง (`_chart_series_toggle.blade.php`, จำค่าใน localStorage แยกแท็บ) — แท็บย้อนหลังแสดงค่าเฉลี่ยของแต่ละช่วง ค่าสูงสุดและพื้นที่ Disk ดูในตาราง
- คลิกจุดบนกราฟ/แถวในตาราง = เจาะลงชั้นถัดไป · breadcrumb ย้อนกลับ
- ช่วงปีงบจากตาราง `budget_year` — fallback 1 ต.ค.–30 ก.ย. เมื่อไม่มีตาราง (sqlite test)
- วันที่ล่าสุดที่ยังไม่ rollup (เช่นวันนี้) คำนวณสดจากรายชั่วโมง
- ตารางใช้ DataTables + Excel ตาม `docs/standards/datatables_standard.md`; วันที่แสดงแบบ `23 ธ.ค. 2569`

## 4. Test

`tests/Feature/ServerMonitorHistoryTest.php` (สะสมรายชั่วโมง, rollup/prune, คาดการณ์ Disk + Alert, summary 3 ระดับ + สิทธิ์) และ `tests/Feature/ServerMonitorTest.php`
