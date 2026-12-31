# SmartData Workspace Rules

## 0. Keep the rules up to date (Mandatory)
When a change adds or alters a rule, standard, workflow, permission, storage location or deploy step that a future task must follow, **update the matching document in the same task, without being asked**: this file (short rule), `docs/standards/*` (detail), or the module's design doc. Remove statements that the change made wrong. Ordinary bug fixes and one-off features need no doc change. State in the final report which documents were updated.

## 1. Database Schema & Upgrade Workflow (Mandatory)

SmartData uses **1 migration file per main module** (for fresh installs & tests) paired with **`database/extracted_schemas.json`** (for all ongoing updates on existing servers).

Production upgrade button (`POST /admin/upgrade-structure` in `app/Http/Controllers/Admin/StructureController.php`) runs in this sequence:
1. `php artisan migrate --force` (only runs brand-new migration files not yet executed)
2. Syncs every table listed in `database/extracted_schemas.json` (`syncTableSchema()`): creates missing tables, adds/alters columns & indexes, and **DROPS any column not present in `extracted_schemas.json`**.
3. Runs `DatabaseSeeder::syncJsonSeeds()` (imports `*_seeds.json` + runs `ModuleRegistrySeeder`).
4. Moves knowledge files still in public storage to private storage (`AiKnowledgeDoc::moveFilesToPrivate()`).
5. Checks / restarts the Go AI service (restarts when its version differs from `config('ai.go_version')`).
6. Updates each module's Donkey schema vectors (only changed sections; failures such as a full quota do not stop the upgrade).
7. Runs `php artisan optimize:clear`.

The UI button "Update Version" runs `git reset --hard` + `git pull` and then these steps — anything production needs must be committed (including `bin/`) or handled by one of these steps.

**Whenever you ADD, MODIFY, or DELETE any database table, column, or index, you MUST ALWAYS follow these rules automatically without waiting for the user to remind you:**

1. **Keep ONLY 1 migration file per main module (DO NOT create incremental `add_xxx_to_yyy_table.php` files):**
   - **Adding a brand-new main module with new tables:** Create 1 migration file for that module in `database/migrations/` using `if (!Schema::hasTable(...))`.
   - **Adding, modifying, or deleting tables/columns/indexes within an existing module:** **Update that module's existing migration file directly** (so fresh installs and `RefreshDatabase` tests always match the latest schema cleanly).

2. **Apply to local DB & ALWAYS update `database/extracted_schemas.json`:**
   - Apply the schema change to the local MySQL DB (via `php artisan migrate` for new module files, or ALTER/sync on local DB for existing module tables).
   - **ALWAYS run `php artisan schema:extract --tables=<affected_tables>`** (comma-separated) so `database/extracted_schemas.json` stays 100% in sync without touching unrelated tables.
   - Failing to update `extracted_schemas.json` will cause `StructureController::upgrade()` on production to **DROP** newly added columns or miss updates!
   - When a table is dropped from local DB, running `php artisan schema:extract --tables=<dropped_table>` automatically removes it from `database/extracted_schemas.json`.

3. **Special cases to watch out for:**
   - **Renaming a column without losing data:** `syncTableSchema()` treats a rename in JSON as DROP old + ADD new. If preserving existing data is required on production, handle the rename safely before updating JSON.
   - **Dropping an entire old table on existing production servers:** `syncTableSchema()` does not drop tables missing from JSON; ensure production drops it if needed.

4. **Modifying main modules or sidebar menus (`sys_modules` / `sys_sub_modules`):**
   - Update `database/seeders/ModuleRegistrySeeder.php` (never rely on manual SQL inserts alone).
   - Run `php artisan db:seed --class=ModuleRegistrySeeder --force` and `php artisan optimize:clear`.
   - Keep `sys_*` architecture lean (`sys_modules`, `sys_sub_modules`, `sys_user_modules`, `sys_user_sub_modules`).
   - **A new main module must ship with its own Donkey agent** (there is no global fallback) — follow the checklist in `docs/standards/donkey_ai_standard.md` §4. `DonkeyModuleAgentTest` fails if a `sys_modules` code has no agent.

## 2. Environment & Standards
- **Do NOT open or invoke the browser subagent** — inspect, debug, and verify via code, CLI, PHP scripts, and tests instead.
- Local OS is Windows (PowerShell 5.1): use `;` instead of `&&`, and avoid bash-only syntax.
- Date pickers must use SmartData's Thai Buddhist Era Flatpickr standard (`docs/standards/date_picker_standard.md`).
- **Dates in every table (Mandatory) display as short Thai BE `26 พ.ย. 2569`** (with time: `26 พ.ย. 2569 14:05`; empty: `-`) — never show `2026-11-26` or `26/11/2026`. This covers all tables, not only DataTables: Blade tables, AJAX/JS tables, modals, Donkey chat tables (full page + floating widget), LINE replies, Excel/PDF exports.
  - Blade → `DateThai()`; JS → shared `sdDateThai` (DataTables: `sdDtDateThai`), from `layouts/partials/_date_thai_js.blade.php`. Never write a page-local Thai date converter.
  - Sorting must use the real `Y-m-d` value (Blade: `data-order`) — keep SQL/API values as `Y-m-d` and convert only at display time (see `datatables_standard.md` §5).
- DataTables must follow `docs/standards/datatables_standard.md`:
  - The standard DataTables CSS is loaded globally from `resources/views/layouts/partials/_datatables_style.blade.php` (included by `layouts.module` and `layouts.hub`). **Never copy that CSS into individual pages** — edit the partial to change the look system-wide.
  - Module color themes may override only the properties that differ, inside the page's `@push('styles')`.
  - Excel button: `className: 'btn btn-success'` only (no `btn-sm`); use the standard `dom` / `language` config verbatim.
- **No CDN (Mandatory):** every library and font is committed under `public/vendor/` and loaded with `asset('vendor/...')` — never link to an external site (fonts: `vendor/fonts/<family>.css`). The CSP in `app/Http/Middleware/SecurityHeaders.php` allows `'self'` only, and `LocalAssetsTest` enforces both.
- **Bootstrap + Tailwind class clashes:** Tailwind's `.collapse` hides opened Bootstrap collapse/accordion content. The override lives in `layouts/partials/_bootstrap_fixes.blade.php` — any layout that loads both must include it. The upgrade button does not rebuild assets, so fix such clashes in Blade, not only in `resources/css`.
- After route, view, config, or module changes, run `php artisan optimize:clear` and verify with `php artisan test tests/Feature/ModulePermissionTest.php`.

- **Uploaded internal files** are stored on the private disk (`Storage::disk('local')` → `storage/app/private`) and served only through a route that checks permission — never on the `public` disk (it is reachable by URL without login). Database backups do not include these files.
- **Two admin levels:** ผู้ดูแลโปรแกรม (the single super-admin account) and ผู้ดูแลระบบ (`role = admin`: จัดการผู้ใช้งานและสิทธิ์, ฐานความรู้ AI, `admin.servers` Server Monitor view/ack, `dashboard.backup_hosxp` read-only status link, and every work module). Any new system-level page (system settings, monitor/backup, AI engine, licenses, upgrade, debug) must be inside the `super_admin` middleware group, listed in `PermissionService::SUPER_ADMIN_SUB_MODULES`, and placed in the ผู้ดูแลโปรแกรม menu group in `ModuleRegistrySeeder`. Exception approved 23 ธ.ค. 2569: `admin.servers` (`Server Monitor`) allows both ผู้ดูแลระบบ and ผู้ดูแลโปรแกรม to view status/metrics/security events and acknowledge alerts, while host CRUD, token rotation, maintenance mode, and threshold/MOPH alert settings stay inside `super_admin`. Exception approved 24 ธ.ค. 2569: `dashboard.backup_hosxp` (`สถานะ Backup HOSxP`, read-only public URL `/mophnotify/backup_hosxp` from legacy `dashboard` module) is placed in ผู้ดูแลระบบ under `Server Monitor` so both admin levels can view it.

## 3. Mobile / Tablet / iPad App-Like UI Standard
- **Use shared app layouts:** Always extend `layouts.module` (or `layouts.app`) so pages inherit PWA manifest (`public/manifest.webmanifest`), `viewport-fit=cover` safe-area support, mobile Bottom Navigation Bar (`< 992px`), iPad Floating Dock (`768px–991.98px`), and App Switcher / Account Bottom Sheets (`layouts/partials/_mobile_bottom_nav.blade.php`).
- **Prevent horizontal overflow on touch devices:** Never use `flex-nowrap` on filter forms, `white-space: nowrap` on page titles or multi-metric summary badges, or hardcoded `width`/`min-width >= 250px` without responsive overrides (`width: 100%` / `max-width: calc(100vw - 24px)` on mobile). Always wrap data tables in `.table-responsive`.
- **Keep dropdowns & sticky headers unclipped:** Use `overflow-x: clip` (not `overflow-x: hidden`) on page shells so sticky headers work properly, and never set `overflow: hidden` on containers holding Bootstrap dropdown menus (such as `.sd-topbar-left`).
- **Respect Bottom Nav & Safe-Area (`< 992px`):** Full-height views (e.g., chat or fixed-height cards) must use `dvh` and account for the bottom navigation bar + `env(safe-area-inset-bottom)`. Do not place floating bottom-right buttons on `< 992px` where they overlap cards (route mobile quick actions through the bottom nav bar).
- **Touch-friendly patterns:** Keep form inputs/textareas `>= 16px` on mobile to prevent iOS Safari auto-zoom, and style multi-item tabs or filter chips as smooth horizontal swipe strips (`overflow-x: auto`, hidden scrollbars) on small screens.

## 4. Hospital Staff Search Standard (Mandatory)
Whenever any module or modal needs to search or select hospital staff (เจ้าหน้าที่ รพ.):
- **Use the shared backend service & endpoint:** Use `App\Services\StaffSearchService::search($q, $limit)` via route `GET /staff/search` (named `staff.search`, middleware `auth`). It searches active staff in `backoffice.hrd_person` (matching first name, last name, full name with/without prefix, CID, position, and department) and supplements from SmartData `users` (deduplicated by CID), returning `{ cid, user_id, name, position, department, phone, source }`.
- **Use the shared frontend partial:** Include `@include('layouts.partials._staff_search')` and initialize with `initSmartDataStaffSearch({ inputId/inputEl, resultsId/resultsEl, clearBtnId, onSelect })`. Do **not** dump full `<select>` or `<datalist>` staff lists into Blade HTML.
- **UX requirements:**
  - Clicking/focusing the search box shows initial suggestions immediately (no minimum 2-character wall); typing filters live with debounce + `AbortController`, loading spinner, clear button, and empty-state hint.
  - Keep UI labels plain Thai (e.g., `ค้นหาเจ้าหน้าที่ รพ.`) — **never** include technical jargon like `(AJAX)` in user-facing labels.
  - Selecting a staff member auto-fills name, CID, position, department, and phone (while still allowing manual entry when needed).

## 5. External Databases (HOSxP / Backoffice) & PDPA (Mandatory)
- **Connections:** `mysql` = SmartData (the only writable DB) · `hosxp` = HOSxP slave (**read-only**, always use this one) · `backoffice` = HR/asset/incident (**read-only**) · `hosxp_master` / `hosxp_slave2` are reserved for replication checks (`MophNotify/ReplicationController`) only.
- **Queries:** raw SQL with `?` bindings via `DB::connection('hosxp'|'backoffice')`. Never wrap indexed date columns in `YEAR()` / `DATE()` inside `WHERE` — use `BETWEEN` on the raw column.
- **PDPA:** never SELECT (display/export) national ID (`cid`, `HR_CID`, `*_cid`), phone numbers, addresses, passport, or email of patients/staff. They may be used in `JOIN` / `WHERE` only. The shared column pattern is `config/schema_docs.php` → `sensitive_columns`. Identify patients by `hn` / `an` / `vn` + name.
- **Person names by channel (Mandatory):**
  - **LINE (1:1 and groups):** always mask names of patients **and staff** (e.g. `ศ*** ค***`).
  - **SmartData web:** show full names to users who have the module permission (Donkey on a cloud AI engine still must not return individual patient data — see `docs/standards/donkey_ai_standard.md` §2).
  - **EMR individual patient lookup via Donkey (`ClinicalAccessService`):** allowed **only** on SmartData **web** + **On-Premise AI (`gb10`)** for **clinical professions** (`users.profession_code` in `ClinicalAccessService::CLINICAL_PROFESSIONS` — e.g. แพทย์, พยาบาล, เภสัชกร, กายภาพ, โภชนาการ, นักวิชาการสาธารณสุข ฯลฯ) or `admin`. **Strictly blocked** on LINE, Cloud AI, and non-clinical roles (`support`/`other`/unset). Matched `users.username` (13-digit CID) → `hosxp.doctor.code` is injected into the prompt without ever exposing `cid`.
  - National ID, phone, address, passport and email are **never** shown on any channel.
  - **Only exception — MRA OPD Card print page** (`mra.opd.card` / `MraOpdCardService`, approved by the owner 14 ธ.ค. 2569, because MRA criteria require them): national ID / passport, patient address, contact-person address and phone. Guarded by `mra.opd` create permission, watermark, and `mra_card_logs`. Never reuse these values elsewhere (AI, LINE, exports, other pages).
  - SQL that outputs a person's name must alias it `ชื่อ-สกุล` (or `ชื่อผู้ป่วย`) — LINE masking matches on the column name.
- **Before writing a query or JOIN, read the docs in `database/docs/`:**
  - Relations: `smartdata_relations.md`, `hosxp_relations.md`, `backoffice_relations.md` (the AUTO appendix in `hosxp_relations.md` comes from scanning real code — update it when adding new JOINs).
  - Columns/types/indexes (🔒 = sensitive): `hosxp_schemas.md`, `backoffice_schemas.md` — generated by `php artisan schema:docs`; re-run it after the code starts using a new table, and never edit these files by hand.
  - Example HOSxP queries: `database/docs/hosxp_queries/`.
- **HOSxP columns differ by version:** check with `SHOW COLUMNS` (or `hosxp_schemas.md`) before using a column not already used in code, e.g. `adjrw` / `drg` live in `ipt`, not `an_stat`.
- **`budget_year`** exists in both backoffice and SmartData but **not** in the sqlite test DB — code reading it must fall back when `!Schema::hasTable('budget_year')`, otherwise `ModulePermissionTest` fails.
- **Testing against real data:** do not run `php artisan tinker <file>` non-interactively (it hangs waiting for input) — bootstrap Laravel from a standalone PHP script instead.

## 6. Donkey AI Copilot (ดองกี้) Standard (Mandatory)
Whenever you change anything under `app/Services/Ai/` (agents, context services, Text-to-SQL, RAG), follow `docs/standards/donkey_ai_standard.md`. Key rules:
- **One main module = one isolated Donkey:** every `sys_modules` code must have its own agent (never fall back to `GlobalAgent` inside a module); it answers only from its own `allowedTables()` and its own knowledge docs (`module_code` + shared `global`), and redirects out-of-module questions instead of answering them. There is **no global Donkey**: `ModuleAgentRegistry::resolve()` returns `null` for modules without an agent (their Donkey buttons are hidden), and chat requests without an accessible module are rejected — never add a cross-module fallback. "Smart in the module" = the 6-part Module Brain Pack in the standard (§0).
- **Less but correct context beats more context:** each module agent only gets its own `allowedTables()`; every table/column given to the LLM must exist (`php artisan schema:docs` must report no "missing" names) and must match `database/docs/*_schemas.md` / `*_relations.md`.
- **PDPA is enforced in code, not only in prompts:** never list 🔒 columns in schema context, never write prompt rules like "unless the user asks directly", and keep the `validateSqlSafety()` block + result masking for `sensitive_columns`.
- **Prefer tested examples:** add verified "question → SQL" examples (run against a real DB) instead of adding more tables.
- **New agent:** class in `app/Services/Ai/Modules/` → register in `ModuleAgentRegistry::$agentClasses` → set `ai_system_prompt` / `ai_target_db` via `ModuleRegistrySeeder`.
- **"ข้อมูล รพ." (`hospital_info`) is the only knowledge-only Donkey:** it reads shared documents broadly and may give clearly labelled observations (`ragOptions()`); facts and numbers must still come from the documents, and it never states actual KPI performance.
- **Changing anything in `ai-service/` (Go):** bump the version in `config/ai.php` (`go_version`), `ai-service/build.ps1` and `cmd/ai-service/main.go` — **always increment the patch number first (`1.3.0` → `1.3.1` → `1.3.2`, not minor jumps unless requested)** — run `ai-service\build.ps1`, and commit `bin/` — otherwise production keeps running the old binary.
- **Running/deploying a Go service next to Laravel** (reusable in other projects): `docs/standards/go_service_laravel.md` — keep it in step when the process manager or deploy steps change.
- **Before finishing:** try every quick prompt of the module, a request for a national ID/phone number (must be refused), and an out-of-module question (must redirect); then run `ModulePermissionTest`.
