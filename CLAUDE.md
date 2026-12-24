# SmartData — Claude Code Rules

กฎหลักของโปรเจกต์อยู่ใน `GEMINI.md` (ใช้ร่วมกับ Gemini) — ต้องปฏิบัติตามทุกข้อโดยไม่ต้องรอให้เตือน:

@GEMINI.md

## Checklist การสร้าง/แก้ตาราง (ต้องครบทุกข้อ — production อัปเกรดผ่านปุ่ม `POST /admin/upgrade-structure` เท่านั้น)

1. **Migration 1 ไฟล์ต่อโมดูลหลัก** ใช้ `if (!Schema::hasTable(...))` + `->comment()` ภาษาไทย — โมดูลเดิมให้แก้ไฟล์ migration เดิม ห้ามสร้าง `add_xxx_to_yyy`
2. **Apply บน local:** `php artisan migrate` (ไฟล์ใหม่) หรือ ALTER บน local (ตารางเดิม)
3. **`php artisan schema:extract --tables=<ตารางที่เกี่ยวข้อง>`** ทุกครั้ง — ตรวจ `git diff database/extracted_schemas.json` ว่าเปลี่ยนเฉพาะตารางนั้น
4. **ข้อมูลตั้งต้น (master/เกณฑ์/ค่าเริ่มต้น) ต้องอยู่ใน `database/seeders/<module>_seeds.json`** (`{"table": [{"match_by": [...], "data": {...}}]}`) — production ไม่รัน Seeder class รายตัว มีแต่ `DatabaseSeeder::syncJsonSeeds()` ซึ่งเป็น **insert-only** (ไม่อัปเดตแถวที่มีอยู่ ยกเว้นตารางใน `$masterReferenceTables`)
   - ถ้าต้องการ Seeder class สำหรับ local ให้อ่านจาก JSON เดียวกัน (ดู `MraCriteriaSeeder`) ห้ามเก็บข้อมูลซ้ำสองที่
5. **เมนู/สิทธิ์:** แก้ `ModuleRegistrySeeder.php` → `php artisan db:seed --class=ModuleRegistrySeeder --force`
6. `php artisan optimize:clear` → `php artisan test tests/Feature/ModulePermissionTest.php` + test ของโมดูล (ควรมี test ที่เรียก `syncJsonSeeds()` เพื่อยืนยันว่า production ได้ข้อมูลตั้งต้นครบ)

## ข้อเพิ่มเติมสำหรับ Claude

- **ภาษาที่ใช้สื่อสาร:** อธิบาย สรุปงาน และถามคำถาม (รวมตัวเลือกใน AskUserQuestion) เป็น**ภาษาไทย**เสมอ — ชื่อไฟล์ คำสั่ง ชื่อคอลัมน์/ตาราง และศัพท์เทคนิคใช้ตามต้นฉบับได้

- **ชื่อบุคคล:** LINE ปิดเป็น `***` ทั้งผู้ป่วยและเจ้าหน้าที่ · หน้าเว็บแสดงเต็มตามสิทธิ์โมดูล · เลขบัตร/เบอร์โทร/ที่อยู่/อีเมลไม่แสดงทุกช่องทาง (ข้อยกเว้นเดียว: หน้าพิมพ์ OPD Card ของ Audit) — รายละเอียดใน GEMINI.md ข้อ 5
- **วันที่ในตารางทุกที่ต้องแสดงเป็นปฏิทินไทยย่อ** เช่น `26 พ.ย. 2569` (รวมตารางในแชทดองกี้ ข้อความ LINE และไฟล์ส่งออก) — ใช้ `DateThai()` / `sdDateThai` · รายละเอียดใน GEMINI.md ข้อ 2
- **ก่อนสร้างหน้า/ตาราง/โมดูลใหม่** ให้อ่านมาตรฐานใน `docs/standards/` ที่เกี่ยวข้องก่อนเสมอ (`date_picker_standard.md`, `datatables_standard.md`, `donkey_ai_standard.md`) และดูโมดูลที่มีอยู่เป็นแบบอย่าง (เช่น `lend`, `welfare`; DataTables ต้นแบบ `hosxp/stats/top20_opd.blade.php`)
- กฎฐานข้อมูลภายนอก/PDPA และเอกสาร `database/docs/` อยู่ใน GEMINI.md ข้อ 5 · กฎดองกี้อยู่ใน GEMINI.md ข้อ 6
- เอกสารออกแบบโมดูล Smart KPI: `docs/kpi/design.md` (อ่านก่อนแก้โมดูล `kpi`)
- เอกสารออกแบบ Server Monitor (ชั้นข้อมูล/retention, แท็บย้อนหลัง ปีงบ→เดือน→วัน, คาดการณ์ Disk เต็ม): `docs/server_monitor/design.md` (อ่านก่อนแก้ `admin.servers` / `app/Services/ServerMonitor/`)
- เอกสารออกแบบโมดูล Audit เวชระเบียน: `docs/mra/design.md` — เกณฑ์ต้องตรงกับคู่มือ `docs/mra/nhso_mra_guideline_2563.pdf` (สปสช. 2563; ข้อความไทยใน PDF ดึงเป็นข้อความไม่ได้ ต้อง render เป็นภาพ)
