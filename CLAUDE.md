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

- **ก่อนสร้างหน้า/ตาราง/โมดูลใหม่** ให้อ่านมาตรฐานใน `database/docs/` ที่เกี่ยวข้องก่อนเสมอ (`date_picker_standard.md`, `datatables_standard.md`) และดูโมดูลที่มีอยู่เป็นแบบอย่าง (เช่น `lend`, `welfare`)
- **DataTables:** CSS มาตรฐานโหลดอัตโนมัติจาก `layouts/partials/_datatables_style.blade.php` — **ห้ามคัดลอก CSS ชุดนี้ลงในหน้า**; หน้าใหม่ใส่แค่ไฟล์ JS/CSS ของ vendor + ค่า `dom`/`language`/ปุ่ม Excel ตาม `datatables_standard.md` ข้อ 3 (ต้นแบบ: `hosxp/stats/top20_opd.blade.php`); ธีมสีโมดูลให้ override เฉพาะ property ที่ต่าง
- **HOSxP เป็น Read-Only** — ใช้ `DB::connection('hosxp')` แบบ raw SQL + `?` bindings, ห้าม SELECT `cid` / เบอร์โทร / ที่อยู่ผู้ป่วย; ใช้ connection `hosxp` (slave) เสมอ — `hosxp_master` สงวนไว้สำหรับตรวจ replication (`MophNotify/ReplicationController`) เท่านั้น
- **คอลัมน์ HOSxP ต่างกันตามเวอร์ชัน** — ตรวจด้วย `SHOW COLUMNS` ก่อนใช้คอลัมน์ที่ไม่เคยมีในโค้ดเดิม เช่น `adjrw` / `drg` อยู่ที่ `ipt` (ไม่ใช่ `an_stat`)
- **ตาราง `budget_year` ไม่มีในฐานทดสอบ (sqlite)** — โค้ดที่อ่าน `budget_year` ต้องมีค่าสำรองเมื่อ `!Schema::hasTable('budget_year')` ไม่เช่นนั้น `ModulePermissionTest` จะล้ม
- **รันสคริปต์ทดสอบกับข้อมูลจริง** ห้ามใช้ `php artisan tinker <file>` แบบไม่โต้ตอบ (ค้างรอ input) — ให้ bootstrap Laravel ผ่านสคริปต์ PHP แยก
- เอกสารออกแบบโมดูล Audit เวชระเบียน: `docs/MRA_AUDIT_DESIGN.md`
