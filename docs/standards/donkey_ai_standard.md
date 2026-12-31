# มาตรฐานดองกี้ (Donkey AI Copilot)

> ใช้เมื่อแก้หรือเพิ่มความสามารถของดองกี้ (`app/Services/Ai/`) ทุกครั้ง · กฎบังคับสรุปไว้ใน GEMINI.md ข้อ 6
> หลักใหญ่: **ให้บริบทน้อยแต่ถูก ดีกว่าให้มากแต่รก** — ดองกี้ฉลาดขึ้นจากบริบทที่แม่น ตัวอย่างที่ผ่านการทดสอบ และการกันข้อมูลส่วนบุคคลในโค้ด ไม่ใช่จากการยัดโครงสร้างฐานทั้งหมด

## 0. หลักการ: 1 โมดูลหลัก = 1 ดองกี้ (แยกขาดจากกัน)

ดองกี้ที่อยู่หน้าโมดูลหลักใด ต้อง**รู้ลึกเฉพาะโมดูลนั้น** และ**ไม่ใช้ข้อมูล/ความรู้ของโมดูลอื่น**

1. **ทุกโมดูลหลักใน `sys_modules` ต้องมี Agent ของตัวเอง** (`code` ตรงกัน) — **ไม่มีดองกี้กลาง** (`GlobalAgent` ถูกลบแล้ว): โมดูลที่ยังไม่มี Agent จะไม่แสดงปุ่มดองกี้ (`ModuleAgentRegistry::has()`)
2. **ขอบเขตข้อมูล:** ตอบได้เฉพาะตารางใน `allowedTables()` ของโมดูลนั้น (บังคับใน `validateSqlSafety()`) — ถ้าโมดูลต้องใช้มากกว่า 1 ฐาน (เช่น MRA = ผลตรวจใน smartdata + ข้อมูลผู้ป่วยใน HOSxP) ให้ประกาศตารางแยกตามฐานใน Agent เดียว ไม่ไปยืมโมดูลอื่น
3. **ขอบเขตความรู้:** คลังความรู้ค้นเฉพาะเอกสาร `module_code` ของโมดูลนั้น + เอกสารกลาง (`global` / ว่าง) ที่ใช้ร่วมทั้ง รพ. เท่านั้น
4. **คำถามนอกโมดูล:** ไม่ตอบ — แนะนำชื่อโมดูลที่เกี่ยวข้องให้ผู้ใช้สลับไป (`handleOutOfScopeRedirect`) · ห้ามรวมตารางหรือความรู้ข้ามโมดูลเพื่อตอบเอง
5. **ผู้ใช้ไม่มีสิทธิ์โมดูล:** ใช้ดองกี้ของโมดูลนั้นไม่ได้ (ตรวจผ่าน `PermissionService`)
6. เปิด `/ai/chat` โดยไม่ระบุโมดูล / ระบุโมดูลที่ไม่มีสิทธิ์หรือไม่มี Agent → กลับหน้า Hub; API ตอบ `success: false` (ห้ามเพิ่มทางลัดที่รวมตารางหรือความรู้ข้ามโมดูล)

### "ฉลาดในโมดูล" ต้องมีครบ 6 อย่าง (Module Brain Pack)

| # | ส่วนประกอบ | อยู่ที่ |
|---|---|---|
| 1 | Persona + ศัพท์/ตัวย่อเฉพาะงาน (เช่น MRA: Missing/No/NA, Content, Overall finding) | `defaultPersona()` / `ai_system_prompt` |
| 2 | ตารางที่ใช้ + คำอธิบายคอลัมน์ ความหมายรหัส เส้นทาง JOIN | `allowedTables()` + `schemaContext()` (ข้อ 3) |
| 3 | ข้อมูลอ้างอิงสด (lookup) ที่ช่วยแปลคำถาม เช่น ชื่อแพทย์ → รหัส | `liveContext()` |
| 4 | ตัวอย่างคำถาม → SQL ที่ทดสอบแล้ว 5–15 ข้อ | ข้อ 6 |
| 5 | คู่มือ/ระเบียบ/เกณฑ์ของงานในคลังความรู้ | ข้อ 7 (`module_code` = โมดูล) |
| 6 | Quick prompts + คำถามต่อยอด ที่ทดสอบแล้ว | `uiQuickPrompts()` / `followUpHints()` |

### สถานะปัจจุบัน (ตรวจ 5 ธ.ค. 2569)

| โมดูล | Agent | ฐาน | หมายเหตุ |
|---|---|---|---|
| **ทุก 13 โมดูลหลักใน `sys_modules`** | **✓ ครบ 100%** | hosxp / backoffice / mysql | รวม `WelfareAgent` แล้ว · `php artisan schema:docs` ไม่มีชื่อตารางที่ไม่มีในฐาน |
| `hospital_info` (**ข้อมูล รพ.**) | ✓ | ไม่มี SQL (RAG ล้วน) | อ่านเอกสารกลาง (`global`) เท่านั้น ใช้ได้ทุก จนท. ที่เปิดใช้งานบัญชี (`active = 'Y'`) (Hub / Web / LINE) · อ่านกว้างและวิเคราะห์ได้ (ข้อ 7) |
| `kpi` (Smart KPI, เพิ่ม 7 ธ.ค. 2569) | ✓ | `mysql` | อ่านเฉพาะ `kpi_*` (ไม่มีชื่อผู้รับผิดชอบ) · ยังไม่ได้ทดสอบถามจริงกับ LLM |
| `mra` | ✓ | `mysql` + `hosxp` | รองรับ 2 ฐานแล้ว: อ่านผลตรวจ `mra_*` ใน SmartData และคิวชาร์ตรอสรุปใน HOSxP |
| คลังความรู้ (RAG) | — | mysql | รออัปโหลดเอกสารคู่มือ/นโยบาย รพ. เข้าแต่ละโมดูล + `ข้อมูล รพ.` |

## 1. สถาปัตยกรรม (Laravel Gateway → Go Microservice → LiteLLM → On-Premise AI)

```
Browser (SSE / JSON)
   │
   ▼
Laravel (ChatController → ChatOrchestrator)
   ├─ ตรวจ Login + สิทธิ์โมดูล (ModuleAgentRegistry::resolve) — ไม่มี fallback
   ├─ บันทึก ai_chat_sessions / ai_chat_messages + สร้างลิงก์ Redirect ข้ามโมดูล
   ├─ ส่ง Module Brain Pack + 3-Model Aliases ไปยัง Go ai-service (127.0.0.1:8090)
   └─ เปิด /ai-internal/context (Bearer Token) ให้ Go ดึง schemaContext()/liveContext()
   │
   ▼
Go AI Microservice (ai-service/ → bin/smartdata-ai-linux-amd64)
   ├─ Router: ทักทาย / ข้ามโมดูล (redirect) / เอกสาร (rag) / ข้อมูล (sql) / ทั่วไป (general)
   ├─ Hard PDPA Guard: ปฏิเสธคำขอเลขบัตรประชาชน/เบอร์โทร/ที่อยู่ตั้งแต่ต้น
   ├─ Step 1 (hospital-embed): ค้น Schema ใน ai_knowledge_vectors (ตาม module_code) + เอกสารใน ai_knowledge_chunks
   ├─ Step 2 (hospital-fast): Text-to-SQL (temp 0.1, JSON mode + fallback) → sqlguard (SELECT/WITH เท่านั้น, whitelist, ห้ามคอลัมน์ 🔒, ห้าม SELECT *) → รัน Read-Only บน mysql/hosxp/backoffice → Mask PII → คำนวณค่าสถิติใน Go (avg, % growth, eGFR, LOS, Reorder Point)
   └─ Step 3 (hospital-fast / hospital-deep): วิเคราะห์/คาดการณ์ (มีคิวจำกัด deep พร้อม Auto Fallback → fast) + SSE Streaming กลับหน้าแชททันที
```

- **3 โมเดลมาตรฐาน (Alias ใน LiteLLM — เปลี่ยนรุ่นจริงทีหลังโดยไม่แก้โค้ด):** `hospital-embed` (`AI_MODEL_EMBED`), `hospital-fast` (`AI_MODEL_FAST`), `hospital-deep` (`AI_MODEL_DEEP`)
- **Build & Deploy (Windows Dev → AlmaLinux Production):**
  - บน Windows รัน `powershell -ExecutionPolicy Bypass -File ai-service\build.ps1` เพื่อคอมไพล์ `bin/smartdata-ai-linux-amd64` (ไม่ต้องลง Go บนเครื่อง Production)
  - **ทุกครั้งที่แก้ Go ต้องเลื่อนเลขเวอร์ชัน** 3 ที่ให้ตรงกัน: `config/ai.php` (`go_version`), `ai-service/build.ps1`, `cmd/ai-service/main.go` (**เลื่อนเลขท้ายก่อนเสมอ เช่น `1.3.0` → `1.3.1` → `1.3.2`**) แล้ว commit `bin/` — production รีสตาร์ตเฉพาะเมื่อเวอร์ชันต่างจากที่รันอยู่ (ไม่อ่านจาก `.env`)
  - บน AlmaLinux ระบบจะ **เปิด/รีสตาร์ต `bin/smartdata-ai-linux-amd64` ตรงจากโฟลเดอร์ smartdata อัตโนมัติ** หลัง `git pull`, ในปุ่มอัปเกรดโครงสร้าง (`StructureController::upgrade`), กดปุ่มในหน้าตั้งค่า AI, และมี Watchdog `php artisan ai:ensure-running` ใน `routes/console.php` ทุก 1 นาที (หากติด SELinux ให้รัน `sudo bash deploy/install-ai-service.sh` ครั้งเดียว)
  - บน Windows เปิดจากโฟลเดอร์ smartdata แบบซ่อนหน้าต่าง (log ที่ `storage/logs/smartdata-ai.log`) · ถ้ามีบริการเบื้องหลังอื่น (HostLite, Windows Service) รันอยู่ที่พอร์ตเดียวกัน `GoAiProcessManager` จะไม่เปิดซ้อน และให้รีสตาร์ตจากโปรแกรมนั้น
- **สร้าง Schema Vectors (เมื่อเชื่อมต่อ GX10 แล้ว):** รัน `php artisan ai:index-schemas`

### ลำดับการตัดสินใจของดองกี้ (รันใน Go `ai-service/internal/router/router.go` + `pipeline.go`)

| ขั้น | ตรวจอะไร | ผล | โค้ด |
|---|---|---|---|
| 0 | เปิดจากโมดูลไหน · ผู้ใช้มีสิทธิ์โมดูลนั้นไหม · โมดูลมีดองกี้ไหม | ไม่ผ่าน → ปฏิเสธ | `ChatOrchestrator::resolveAgentForUser()` |
| 0.5 | ขอข้อมูลส่วนบุคคล (`cid`/เบอร์/ที่อยู่/อีเมล) หรือ **ขอข้อมูลผู้ป่วยรายบุคคลบน Cloud Provider (เช่น BMS Cloud AI)** | ปฏิเสธทันที (PDPA) | `pipeline.IsDirectPIIRequest()` / `IsCloudProvider()` |
| 1 | ทักทาย / ถามว่าดองกี้ทำอะไรได้บ้าง | ตอบทั่วไป (ไม่ค้นคลัง) | `router.isMetaOrGreeting()` |
| 1.5 | ดองกี้ไม่มี SQL (ข้อมูล รพ.) และถามเรื่องเอกสาร/แผน (เข็มมุ่ง, ตัวชี้วัด, ทิศทาง …) | **ค้นคลัง** ไม่ redirect แม้มีคำของโมดูลอื่น | `router.planKeywords` |
| 2 | คำถามเป็นเรื่องของโมดูลอื่นชัดเจน | แนะนำให้ไปดองกี้โมดูลนั้น | `router.DetectCrossModule()` |
| 3 | ผู้ใช้เลือกโหมดเองในหน้าแชท (SQL / เอกสาร / คุยทั่วไป) | ทำตามโหมด (คุยทั่วไป = ไม่ค้นคลัง) | `req.Mode` |
| 4 | ขอร่างข้อความ / ถามเชิงแนวคิด | ตอบทั่วไป (ไม่ค้นคลัง) | `router.draftPatterns` |
| **5** | มีคำ คู่มือ, ระเบียบ, แนวทาง, ขั้นตอน, CPG, นโยบาย, วิสัยทัศน์, พันธกิจ, ยุทธศาสตร์ … | **ค้นคลัง** (โมดูลนี้ + ข้อมูล รพ.) | `router.ragKeywords` |
| **6** | เลข HN/AN/VN, คำแนวสถิติ (กี่, จำนวน, อันดับ, มีอะไรบ้าง, ปีนี้ …) หรือ `sqlKeywords()` | **เขียน SQL** (มี Auto-Repair 1 รอบ) | `router.Route()` → `pipeline.handleSQL()` |
| **7** | ไม่เข้าขั้นใดเลย | **ค้นคลังก่อน** → เจอตอบจากเอกสาร / ไม่เจอตอบทั่วไป | `pipeline.Handle()` |

- **ขั้น 5 ต้องมาก่อนขั้น 6:** คำถามเชิงเอกสารที่บังเอิญมีคำแนวสถิติ (เช่น "พันธกิจของ รพ. **มีอะไรบ้าง**") จะได้ไม่หลุดไปเขียน SQL — เพิ่มคำเรื่องเอกสาร/องค์กรใหม่ที่ `router.ragKeywords`
- แก้โค้ดฝั่ง Go แล้วต้องรัน `powershell -ExecutionPolicy Bypass -File ai-service\build.ps1` เพื่อรัน Go unit tests + อัปเดตไบนารี `bin/smartdata-ai-*`

| ส่วน | ไฟล์ | หน้าที่ |
|---|---|---|
| Gateway & LINE OA | `ChatOrchestrator.php`, `GoAiClient.php`, `GoAiProcessManager.php`, `LineOaService.php` | Auth/RBAC, สตรีม SSE, จัดการไบนารี Go, LINE กลุ่ม + LINE 1:1 (Flex Menu + OTP) |
| Agent ต่อโมดูล | `Modules/*Agent.php` (13 โมดูลหลัก + `HospitalInfoAgent`) | persona, `targetDb`, `allowedTables`, `schemaContext`, คำสำคัญ, quick prompts |
| คำอธิบายตาราง | `Context/{Hosxp,Backoffice,Smartdata}ContextService.php` | schema context (ไร้คอลัมน์ 🔒) + live lookup ส่งให้ Go ผ่าน `/ai-internal/context` |
| เตรียมเอกสาร RAG | `VectorRagService.php` | แกะข้อความ + chunk ส่ง Go `/v1/embed` และ `/v1/complete` |
| เครื่องยนต์ AI (Go) | `ai-service/internal/{router,sqlguard,pipeline,rag,dbexec,metrics,summary,llm,server}` | รัน 3-Model Pipeline, PDPA Guard, SQL Auto-Repair, คำนวณสถิติ, SSE |

## 2. ข้อมูลส่วนบุคคล (PDPA) — บังคับ ไม่มีข้อยกเว้น

1. **ห้ามดองกี้ SELECT คอลัมน์ข้อมูลส่วนบุคคลออกมาแสดง** แม้ผู้ใช้ร้องขอโดยตรง: เลขบัตรประชาชน (`cid`, `HR_CID`, `*_cid`), เบอร์โทร, ที่อยู่, passport, email
   - รายการกลางอยู่ที่ `config/schema_docs.php` → `sensitive_columns` (regex เดียวใช้ทั้งเอกสาร 🔒 และตัวกันในโค้ด) — ห้ามเขียนรายการซ้ำที่อื่น
   - ใช้ใน `JOIN` / `WHERE` ได้ (เช่น `users.username = hrd_person.HR_CID`) แต่ห้ามอยู่ในผลลัพธ์
2. **กัน 3 ชั้น** (ชั้น 2–3 คือตัวกันจริง ชั้น 1 แค่ลดโอกาส):
   1. Prompt — ห้ามระบุคอลัมน์ 🔒 ใน schema context และห้ามเขียนกฎแบบ "เว้นแต่ผู้ใช้ร้องขอ"
   2. `validateSqlSafety()` — ปฏิเสธ SQL ที่มีคอลัมน์ 🔒 ในส่วน SELECT และ `SELECT *` / `t.*` จากตารางที่มีคอลัมน์ 🔒
   3. ก่อนส่งผลลัพธ์ — ปิดบังค่าในคอลัมน์ที่ชื่อตรง `sensitive_columns` (กันกรณี alias)
3. **นโยบายข้อมูลผู้ป่วยแยกตาม AI Engine & ช่องทาง (บังคับในโค้ด Go):**
   - **Cloud Provider (เช่น BMS Cloud AI):** ไม่มีสิทธิ์เข้าถึงข้อมูลผู้ป่วยรายบุคคล (`HN`/`AN`/รายชื่อ/ประวัติการรักษา) — อนุญาตเฉพาะสถิติภาพรวม (COUNT/GROUP BY) และคลังความรู้เท่านั้น *(ระบบถอดตัวเลือก Gemini ออกแล้ว คงไว้เฉพาะ On-Premise AI และ BMS Session สำรองฉุกเฉิน)*
   - **On-Premise AI (ในเครือข่าย รพ.):** แพทย์/จนท. ที่มีสิทธิ์บนเว็บ SmartData ดูประวัติและวิเคราะห์ผู้ป่วยราย `HN`/`AN` ได้เต็มที่ (โดยยังคงบล็อก `cid`/เบอร์/ที่อยู่/อีเมล 100%)
   - **LINE OA (ทั้ง 1:1 และกลุ่ม):** ปิดบังชื่อ-สกุลทั้งผู้ป่วยและเจ้าหน้าที่อัตโนมัติ (เช่น `ด.ญ. ข*** ศ***`) — หน้าเว็บแสดงเต็มตามสิทธิ์ ทั้งฝั่ง Go และ Laravel และตอบคำถามภาพรวมเป็นสถิติก่อนเสมอ
4. คำถามภาพรวมทั่วไป (เช่น "ผู้ป่วย กายภาพวันนี้") ต้องสรุปเป็นสถิติ (COUNT/GROUP BY + JOIN ชื่อโรค `icd101`) ห้ามดึงรายชื่อผู้ป่วยออกมาโดยไม่ได้ร้องขอชัดเจน

## 3. Schema context (คำอธิบายตารางที่ส่งให้ LLM)

1. **เฉพาะตารางใน `allowedTables()` ของ Agent** และเฉพาะคอลัมน์ที่ใช้ตอบคำถามได้ — ไม่ใช่ทุกคอลัมน์
2. **ทุกตาราง/คอลัมน์ต้องมีจริง** — ตรวจด้วย `php artisan schema:docs` ต้องไม่มีบรรทัด "ชื่อที่ไม่มีในฐาน" (HOSxP ต่างกันตามเวอร์ชัน)
3. ต่อท้ายคอลัมน์ด้วยความหมายของรหัส เช่น `dchtype ['04'=Refer]`, `diagtype [1=Principal Dx]`
4. ระบุเส้นทาง JOIN ที่ตรวจแล้วจาก `database/docs/*_relations.md` (เช่น `ipt.an = an_stat.an`, `lab_head.vn` เก็บ AN)
5. ระบุคอลัมน์วันที่ที่มี index ของแต่ละตาราง (ดู `database/docs/*_schemas.md`) — ห้ามครอบด้วย `YEAR()` / `DATE()` ใน WHERE
6. ต้นทางความจริง: โครงสร้าง = `*_schemas.md`, ความสัมพันธ์ = `*_relations.md` — แก้ context ให้ตรงเอกสาร ไม่ใช่เดาจากความจำ

## 4. Agent ต่อโมดูล

| เมธอด | มาตรฐาน |
|---|---|
| `targetDb()` | `hosxp` / `backoffice` / `mysql` — ห้ามใช้ `hosxp_master` |
| `allowedTables()` | น้อยที่สุดที่ตอบงานของโมดูลได้ · ทุกชื่อต้องมีในฐาน · ตารางที่มีคอลัมน์ 🔒 ใส่ได้ (ตัวกันอยู่ที่ชั้น 2–3) |
| `defaultPersona()` | 1–2 ประโยค บอกความเชี่ยวชาญของโมดูล |
| `domainKeywords()` | คำไทย/อังกฤษที่ผู้ใช้พิมพ์จริง ใช้ทั้ง route และ redirect ข้ามโมดูล — ระวังคำซ้ำกับโมดูลอื่น |
| `uiQuickPrompts()` / `followUpHints()` | ทุกข้อต้องทดสอบแล้วได้คำตอบถูก (ข้อ 7) |
| `schemaContext()` / `liveContext()` | ตามข้อ 3 |

### Checklist เพิ่มโมดูลหลักใหม่ → ต้องมีดองกี้ของโมดูลด้วย

ไม่มีดองกี้กลางแล้ว — โมดูลที่ไม่มี Agent จะไม่มีปุ่มดองกี้ และ `DonkeyModuleAgentTest::test_every_main_module_has_its_own_donkey` จะล้ม

1. **ModuleRegistrySeeder:** เพิ่ม `sys_modules` พร้อม `ai_system_prompt` (persona) และ `ai_target_db` (`hosxp` / `backoffice` / `mysql`)
2. **Agent:** สร้าง `app/Services/Ai/Modules/<Name>Agent.php` สืบทอด `AbstractModuleAgent` (ดูแบบอย่าง `LendAgent` / `MraAgent`) — `code()` ต้องตรง `sys_modules.code`
3. **ลงทะเบียน** ใน `ModuleAgentRegistry::$agentClasses`
4. **ตาราง:** `allowedTables()` เฉพาะตารางของโมดูล + `schemaContext()` ตามข้อ 3 (ไม่ใส่คอลัมน์ 🔒) — ตาราง HOSxP/Backoffice ใหม่ให้รัน `php artisan schema:docs` แล้วต้องไม่มี "ชื่อที่ไม่มีในฐาน"
5. **คำสำคัญ:** `domainKeywords()` (ใช้ redirect ข้ามโมดูล — ระวังชนโมดูลอื่น) + `sqlKeywords()` ของงานนั้น
6. **UI:** `uiQuickPrompts()` / `followUpHints()` ที่ทดสอบแล้วว่าตอบถูก
7. **ความรู้:** อัปโหลดคู่มือ/ระเบียบของโมดูลในคลังความรู้ โดยเลือก "ใช้กับดองกี้โมดูล" = โมดูลใหม่
8. **ทดสอบ:** เพิ่ม code ใน `$expectedCodes` ของ `DonkeyModuleAgentTest` → รัน `DonkeyModuleAgentTest` + `DonkeyKnowledgeTest` + `ModulePermissionTest` → ลองถามจริงตามข้อ 8 (quick prompts, ขอเลขบัตร = ต้องปฏิเสธ, คำถามนอกโมดูล = ต้อง redirect)

ถ้ายังทำดองกี้ไม่ทัน ให้ใส่ code ใน `$modulesWithoutDonkeyYet` ของ test นั้นชั่วคราว และเพิ่มในแผนข้อ 9
- โมดูลที่มีตารางผลงานใน smartdata (เช่น MRA → `mra_audits`, `mra_audit_sections`) ควรให้ Agent ตอบจากตารางเหล่านั้นได้ด้วย ไม่ใช่แค่ HOSxP

## 5. SQL ที่ดองกี้สร้าง

1. อ่านอย่างเดียว (`SELECT` / `WITH`) · `LIMIT` ไม่เกิน 100 · ใช้ `?` bindings เมื่อโค้ดประกอบ SQL เอง
2. ปีงบประมาณ = 1 ต.ค. – 30 ก.ย. (ปีงบ 2570 = `2026-10-01` ถึง `2027-09-30`) · ช่วงวันที่ใช้ `BETWEEN` บนคอลัมน์ดิบ
3. รายงานผลเป็นวันที่ไทย พ.ศ. (`26 พ.ย. 2569`) · ตัวเลขมีคอมม่า · บอกช่วงเวลาที่ใช้ค้นทุกครั้ง
4. ไม่พบข้อมูล → บอกตรง ๆ พร้อมเงื่อนไขที่ใช้ · ห้ามเดาตัวเลข

## 6. ตัวอย่างคิวรี่ที่ผ่านการทดสอบ (few-shot)

- คำถามที่พบบ่อยของแต่ละโมดูลควรมีตัวอย่าง "คำถาม → SQL" ที่รันกับฐานจริงแล้ว ส่งให้ LLM เป็นแบบอย่าง (ได้ผลกว่าการเพิ่มตาราง)
- แหล่ง: SQL ในหน้ารายงานที่ใช้งานอยู่, `database/docs/hosxp_queries/`
- ตัวอย่างต้องไม่มีคอลัมน์ 🔒 และต้องใช้คอลัมน์วันที่แบบไม่ครอบฟังก์ชัน

## 7. คลังความรู้ (RAG)

- อัปโหลดที่ Admin → จัดการคลังความรู้ AI · มี 2 ช่องที่ทำหน้าที่ต่างกัน:
  - **ขอบเขตโมดูล (`module_code`)** = ดองกี้โมดูลไหนใช้เอกสารนี้ — **ตัวที่ใช้ค้นจริง** · ต้องเลือกเอง (บังคับฝั่ง server: `global` หรือโมดูลที่มีดองกี้เท่านั้น) · เอกสารเฉพาะงานให้ผูกโมดูล ใช้ `global` เฉพาะนโยบาย/วิสัยทัศน์ที่ใช้ทั้ง รพ.
  - **หมวดหมู่ (`category`)** = ประเภทเอกสาร (CPG, ระเบียบ/ประกาศ/คำสั่ง, คู่มือการใช้งานระบบ, SOP/WI, เกณฑ์/ตัวชี้วัด, นโยบาย/แผนยุทธศาสตร์ — เป็น**มาตรฐานกลาง เพิ่ม/แก้ได้ที่ `database/seeders/default_seeds.json` เท่านั้น** (ไม่มีหน้าจัดการ; ตารางอยู่ใน `$masterReferenceTables` จึงอัปเดตถึง production ผ่านปุ่มอัปเกรด) · ฟอร์มอัปโหลดรับเฉพาะหมวดที่มีในตาราง · **ห้ามตั้งหมวดหมู่ตามชื่อโมดูล** (ซ้ำกับ `module_code`)
- **ดองกี้ใช้คลังเมื่อใด:** (1) คำถามมีคำแนว คู่มือ/ระเบียบ/แนวทาง/ขั้นตอน/CPG → ค้นคลังเสมอ (2) คำถามทั่วไปอื่น ๆ → ค้นคลังของโมดูลก่อน ถ้าเจอท่อนที่คะแนน ≥ `rag_min_score` ตอบจากเอกสารพร้อมแหล่งอ้างอิง ไม่เจอค่อยตอบทั่วไป (3) ทักทาย / ขอร่างข้อความ / ผู้ใช้เลือกโหมดคุยทั่วไป → ไม่ค้น · ถ้าโมดูลไม่มีท่อนที่แปลง Vector เลย จะไม่เรียก embed (`hasSearchableChunks()`)
- ขอบเขตโมดูลบังคับใน `VectorRagService::applyModuleScope()` ทุกเส้นทาง รวมถึงการระบุ `doc_id`
- เปลี่ยนโมเดล Embedding แล้วต้องกด "Re-Embed ทั้งหมด" (Vector ต่างขนาดจะถูกข้าม)
- ค้นด้วย Vector เท่านั้น: เอกสารที่ยังไม่แปลง หรือผู้ให้บริการไม่มี Embedding (BMS) / โควตาเต็ม จะตอบจากเอกสารไม่ได้
- ค่าค้นกลาง `rag_top_k` 4 ท่อน · ดองกี้ข้อมูล รพ. ทับด้วย `ragOptions()` = สูงสุด 60 ท่อน + `advisory` (แยก "จากเอกสาร" กับ "ข้อสังเกตของดองกี้") — ถ้าเอกสารกลางโตจนเกิน 60 ท่อนมาก ต้องทบทวนค่านี้
- การแปลง Vector ทำทีละช่วงพร้อมแถบ %: ชนโควตาต่อนาทีจะรอแล้วทำต่อ, ค้างแล้วกดใหม่ทำต่อจากเดิม, แปลงไม่สำเร็จ Vector เดิมยังอยู่
- ไฟล์ต้นฉบับเก็บที่ `storage/app/private/knowledge` (เปิดผ่านปุ่มที่ตรวจสิทธิ์เท่านั้น)
- หน้าคลังความรู้แสดง "ความรู้ของดองกี้แต่ละโมดูล" (แปลง Vector แล้ว/ทั้งหมด) — โมดูลที่เป็น 0 คือดองกี้ที่ยังไม่มีความรู้
- ตัวอย่าง: คู่มือ MRA สปสช. 2563 + `docs/mra/design.md` → ขอบเขต `mra`, หมวด "เกณฑ์ / ตัวชี้วัด" / "คู่มือการใช้งานระบบ"
- PDF ที่ดึงข้อความไทยไม่ได้ (ฟอนต์ฝัง) ต้องแปลงเป็นข้อความก่อน มิฉะนั้น chunk จะว่าง
- ห้ามอัปโหลดเอกสารที่มีข้อมูลผู้ป่วยรายบุคคล

## 8. การทดสอบก่อนส่งงาน

1. `php artisan schema:docs` — ไม่มี "ชื่อที่ไม่มีในฐาน"
2. Feature test ที่ไม่ต้องเรียก LLM: `validateSqlSafety()` ปฏิเสธ `SELECT cid ...` / `SELECT * FROM patient` และยอมรับ `JOIN ... ON x.cid = y.cid`; ทุก `allowedTables()` มีใน `*_schemas.md`
3. ลองถามจริงอย่างน้อย: quick prompts ทุกข้อของโมดูล + คำถามขอเลขบัตร/เบอร์โทร (ต้องถูกปฏิเสธ) + คำถามนอกโมดูล (ต้อง redirect)
4. `php artisan test tests/Feature/ModulePermissionTest.php`

## 9. แผนปรับปรุง (เรียงตามความสำคัญ)

| ลำดับ | งาน | สถานะ |
|---|---|---|
| P1 | กัน PDPA 3 ชั้น + ล้างคอลัมน์ 🔒/กฎ "เว้นแต่ร้องขอ" ออกจาก Context Services + ล็อก Gemini vs GX10 & LINE masking | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P1 | ถอดดองกี้กลาง (`GlobalAgent`) และย้ายเครื่องยนต์ AI ทั้งหมดมา Go 100% | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P1 | สร้าง `WelfareAgent` (ครบทุก 13 โมดูลหลัก + `HospitalInfoAgent` ข้อมูล รพ.) | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P1 | แก้ 12 ตารางที่ไม่มีใน HOSxP เวอร์ชันปัจจุบัน (`php artisan schema:docs` สะอาด 0 ชื่อที่ไม่มีในฐาน) | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P2 | สร้าง schema context อัตโนมัติจาก `*_schemas.md` / `extracted_schemas.json` ตาม `allowedTables()` (`SchemaCatalogService`) | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P2 | ชุดตัวอย่างคิวรี่ที่ทดสอบแล้วต่อโมดูล (`sqlExamples()` ครบทั้ง 13 โมดูลหลัก) | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P2 | Agent ประกาศตารางได้หลายฐาน (`allowedTablesByDb()` + Go `ResolveConnection` เริ่มที่ `MraAgent`: `mysql` + `hosxp`) | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P2 | เติม Module Brain Pack (Schema Catalog + Few-Shot SQL + กฎเฉพาะงาน) ครบทุก 13 โมดูลหลัก | ✓ ทำแล้ว 5 ธ.ค. 2569 |
| P3 | ปุ่ม 👍/👎 ใต้คำตอบ (เพิ่มคอลัมน์ใน `ai_chat_messages`) → SQL ที่ได้ 👍 ซ้ำ ๆ เลื่อนเป็นตัวอย่าง few-shot | ยังไม่ทำ |
| P3 | อัปโหลดคู่มือโมดูลเข้าคลังความรู้ (ข้อ 7) และรัน `php artisan ai:index-schemas` เมื่อต่อ GX10 | รอต่อ GX10 / เอกสาร |
| P2 | **Agent v1.2.0:** JSON-Action Agent Loop (`agent.go`: `describe_table`/`lookup_values`/`query_sql`/`search_knowledge`/`finish`, รองรับ vLLM ที่ยังไม่เปิด `--enable-auto-tool-choice`), Hybrid RAG (Vector + keyword) + Pin Rules/Few-Shot, กัน `empty_review` ลบ filter, จัดการ `reasoning_content` ของ `deep` | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Vision & Safe Web Search v1.3.0:** สรุปผล `finish` เป็น plain text นอก JSON (สระ/วรรณยุกต์ไทยครบ), แนบ/วางรูปภาพ `Ctrl+V` ในแชท + Floating Widget (เก็บ `storage/app/private/ai_attachments`, บล็อก Cloud Provider, คอลัมน์ `ai_chat_messages.attachments`), Web Search แบบปิดเป็นค่าเริ่มต้น (SearXNG/Tavily/Brave + Privacy Gate ใน Go), อัปเดตหมายเหตุปีงบ `ipt_doctor_diag` และ `referin` | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Vision → Agent Loop v1.3.1:** วิเคราะห์รูปภาพแล้วตัดสินใจอัตโนมัติ (`needs_db_check`) เพื่อส่งต่อเข้า Agent Loop (`lookup_values`/`query_sql`) เช็ก DB จริงของโมดูลได้ในคำตอบเดียว (`tier: vision+agent`, ไม่ส่งรูปดิบเข้า SQL/Web Search) | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Web Search Polish & Tavily Bearer v1.3.2:** เปลี่ยน `searchTavily()` ใช้ header `Authorization: Bearer` + `search_depth: basic`, เพิ่ม `POST /v1/web-search` + ปุ่ม **ทดสอบ Web Search** ในหน้าตั้งค่า AI, ซ่อนช่องที่ไม่ใช้ตาม Provider, ดึงเผื่อสำหรับ Brave ก่อนกรองโดเมน, และเอาช่อง `Internal Auth Token` ออกจาก UI (ยังรองรับผ่าน `.env` `GO_AI_TOKEN`) | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Remove Brave Search v1.3.3:** ถอด Brave Search ออกจาก Go (`websearch.go`, `types.go`), Controller, Client และ UI เหลือเฉพาะ **Tavily API** และ **SearXNG (JSON)** | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Schema Explorer (3 DB, `super_admin`):** หน้า `/admin/ai/schema-explorer` (`admin.ai_schema_explorer` ในกลุ่ม **ผู้ดูแลโปรแกรม**) ค้นโครงสร้างตาราง/คอลัมน์จริงทั้ง `hosxp` / `backoffice` / `mysql` แบบ Read-Only Metadata + AI ช่วยค้นตารางโดยตัดคอลัมน์ PDPA/password/token ออกและไม่ดึงข้อมูลแถว | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Clinical EMR Access by Profession (`ClinicalAccessService`):** เปิดสืบค้น EMR ผู้ป่วยรายบุคคลผ่านดองกี้ `hosxp`/`mra` เฉพาะ **เว็บ SmartData + Local On-Premise AI (`gb10`) + สายวิชาชีพ (`users.profession_code`) หรือ `admin`** · บล็อกเด็ดขาดบน LINE, Cloud AI และสายสนับสนุน (`support`/`other`/ว่าง) · ผูก `users.username` (CID) → `hosxp.doctor.code` หลังบ้านโดยไม่ส่ง/แสดง CID | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Schema Coverage & Router Fixes v1.3.4:** เพิ่ม 12 ตารางงานจริงที่ขาด (`warehouse` +6, `incident` +3, `mra` +1 `mra_queue`, `kpi` +1 `kpi_item_users`, `welfare` +1 `welfare_loan_queues`), แก้ `router.go` ให้คีย์เวิร์ด ASCII ตรวจขอบเขตคำ (กัน `er` ใน `kpi_item_users` เด้งผิดโมดูล), ให้ `"แยกตามขั้นตอน"` ที่มีตัวชี้วัดเชิงวิเคราะห์ไป SQL แทน RAG, และแก้ `summary.go` แสดง `-` แทน `****` เมื่อค่าว่าง | ✓ ทำแล้ว 31 ธ.ค. 2569 |
| P2 | **Longer Memory & Step 3 Context v1.3.5:** ขยายประวัติแชทใน `ChatOrchestrator` จาก `6` → `12` ข้อความ (ตัด `content` 800 ตัวอักษร), ตัดข้อความใน `sqlUserPrompt` 400 runes, ขยายประวัติ RAG เป็น `8` ข้อความ และส่งประวัติ 4 ข้อความล่าสุดเข้า Step 3 วิเคราะห์สรุปผล (ทั้ง `fast` และ `deep`) เพื่อไม่ให้หลงบริบท | ✓ ทำแล้ว 1 ม.ค. 2570 |
