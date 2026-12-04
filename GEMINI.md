# SmartData Workspace Rules

## 1. Database Schema & Upgrade Workflow (Mandatory)

SmartData uses **1 migration file per main module** (for fresh installs & tests) paired with **`database/extracted_schemas.json`** (for all ongoing updates on existing servers).

Production upgrade button (`POST /admin/upgrade-structure` in `app/Http/Controllers/Admin/StructureController.php`) runs in this sequence:
1. `php artisan migrate --force` (only runs brand-new migration files not yet executed)
2. Syncs every table listed in `database/extracted_schemas.json` (`syncTableSchema()`): creates missing tables, adds/alters columns & indexes, and **DROPS any column not present in `extracted_schemas.json`**.
3. Runs `DatabaseSeeder::syncJsonSeeds()` (imports `*_seeds.json` + runs `ModuleRegistrySeeder`).
4. Runs `php artisan optimize:clear`.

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

## 2. Environment & Standards
- Local OS is Windows (PowerShell 5.1): use `;` instead of `&&`, and avoid bash-only syntax.
- Date pickers must use SmartData's Thai Buddhist Era Flatpickr standard (`database/docs/date_picker_standard.md`).
- DataTables must follow `database/docs/datatables_standard.md`:
  - The standard DataTables CSS is loaded globally from `resources/views/layouts/partials/_datatables_style.blade.php` (included by `layouts.module` and `layouts.hub`). **Never copy that CSS into individual pages** — edit the partial to change the look system-wide.
  - Module color themes may override only the properties that differ, inside the page's `@push('styles')`.
  - Excel button: `className: 'btn btn-success'` only (no `btn-sm`); use the standard `dom` / `language` config verbatim.
- After route, view, config, or module changes, run `php artisan optimize:clear` and verify with `php artisan test tests/Feature/ModulePermissionTest.php`.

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
