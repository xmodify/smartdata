<?php

namespace App\Services;

use App\Models\SysModule;
use App\Models\SysSubModule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class PermissionService
{
    public const CACHE_VERSION_KEY = 'smartdata_module_access_cache_version';
    public const SUPER_ADMIN_USERNAME = '1341800003078';

    /** เมนูของโมดูลผู้ดูแลระบบที่เฉพาะผู้ดูแลโปรแกรมเข้าได้ (ผู้ดูแลระบบ = จัดการผู้ใช้ + ฐานความรู้ AI + ทุกโมดูลงาน) */
    public const SUPER_ADMIN_SUB_MODULES = [
        'admin.system', 'admin.monitor', 'admin.ai_settings',
        'admin.ai_bms_sessions', 'admin.ai_failures', 'admin.licenses',
    ];

    /** เมนูที่เจ้าหน้าที่ที่เปิดใช้งานทุกคนได้อัตโนมัติ — ไม่ต้องแสดงให้เลือกในหน้ากำหนดสิทธิ์ */
    public const AUTO_SUB_MODULES = ['welfare.my_claims', 'kpi.mine', 'kpi.strategy', 'kpi.org', 'kpi.team', 'kpi.unit', 'kpi.manual'];

    /** โมดูลที่มีสิทธิ์โมดูลหลัก = ดูได้ทุกเมนูเสมอ แถวโมดูลย่อยใช้ให้สิทธิ์ เพิ่ม/แก้ไข/ลบ เท่านั้น */
    public const VIEW_ALL_MODULES = ['mra'];

    private static ?bool $tablesReady = null;
    private static ?bool $subTableReady = null;
    private static array $requestUserProfileCache = [];
    private static ?Collection $requestAllModulesCache = null;

    public static function tablesExist(): bool
    {
        if (self::$tablesReady === null) {
            try {
                self::$tablesReady = Schema::hasTable('sys_modules')
                    && Schema::hasTable('sys_sub_modules')
                    && Schema::hasTable('sys_user_modules');
            } catch (\Throwable $e) {
                self::$tablesReady = false;
            }
        }

        return self::$tablesReady;
    }

    public static function subModuleTableExists(): bool
    {
        if (self::$subTableReady === null) {
            try {
                self::$subTableReady = Schema::hasTable('sys_user_sub_modules');
            } catch (\Throwable $e) {
                self::$subTableReady = false;
            }
        }

        return self::$subTableReady;
    }

    public static function cacheVersion(): int
    {
        try {
            return (int) Cache::rememberForever(self::CACHE_VERSION_KEY, fn () => 1);
        } catch (\Throwable $e) {
            return 1;
        }
    }

    public static function clearAllCaches(): void
    {
        self::$tablesReady = null;
        self::$subTableReady = null;
        self::$requestUserProfileCache = [];
        self::$requestAllModulesCache = null;
        try {
            $next = self::cacheVersion() + 1;
            Cache::forever(self::CACHE_VERSION_KEY, $next);
        } catch (\Throwable $e) {
            // ignore cache driver errors
        }
    }

    public static function clearUserCache(int $userId): void
    {
        unset(self::$requestUserProfileCache[$userId]);
        try {
            $ver = self::cacheVersion();
            Cache::forget("smartdata_mod_v{$ver}_u{$userId}");
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /** เมนูย่อยที่ต้องแสดงให้เลือกในหน้ากำหนดสิทธิ์ (ซ่อนเมนูที่เพิ่มให้ไปก็ไม่มีผล) */
    public static function isAssignableSubModule(SysSubModule $sub): bool
    {
        if (in_array($sub->code, self::AUTO_SUB_MODULES, true)) {
            return false;
        }

        return $sub->has_crud || !in_array(strstr($sub->code, '.', true), self::VIEW_ALL_MODULES, true);
    }

    /**
     * Get all active main modules with their active sub-modules (cached).
     */
    public static function getAllActiveModules(): Collection
    {
        if (!self::tablesExist()) {
            return collect();
        }

        if (self::$requestAllModulesCache !== null) {
            return self::$requestAllModulesCache;
        }

        $ver = self::cacheVersion();
        self::$requestAllModulesCache = Cache::remember("smartdata_mod_v{$ver}_all", 3600, function () {
            return SysModule::where('is_active', true)
                ->with(['activeSubModules'])
                ->orderBy('sort_order')
                ->get();
        });

        return self::$requestAllModulesCache;
    }

    /**
     * Get cached user access profile:
     * [
     *   'is_admin'         => bool,
     *   'modules'          => ['hosxp', 'skpcard', ...],
     *   'sub_restrictions' => ['hosxp' => ['hosxp.phar', ...], ...],
     *   'sub_actions'      => ['skpcard.index' => ['create' => true, 'edit' => true, 'delete' => false], ...]
     * ]
     * Rules:
     * - Admin: full view/create/edit/delete/manage access everywhere (except admin.licenses = Super Admin only).
     * - Regular User:
     *   - Main module checked (no sub-module rows for that module) => can VIEW all sub-modules of that main module (read-only on CRUD actions).
     *   - Sub-module rows present for a main module => restricted to ONLY those sub-modules, with explicit create/edit/delete flags.
     */
    public static function getUserProfile(User $user): array
    {
        if (!self::tablesExist()) {
            return ['is_admin' => $user->role === 'admin', 'modules' => [], 'sub_restrictions' => [], 'sub_actions' => []];
        }

        if (isset(self::$requestUserProfileCache[$user->id])) {
            return self::$requestUserProfileCache[$user->id];
        }

        $ver = self::cacheVersion();
        $cacheKey = "smartdata_mod_v{$ver}_u{$user->id}";

        $profile = Cache::remember($cacheKey, 1800, function () use ($user) {
            if ($user->role === 'admin') {
                return [
                    'is_admin' => true,
                    'modules' => self::getAllActiveModules()->pluck('code')->all(),
                    'sub_restrictions' => [],
                    'sub_actions' => [],
                ];
            }

            $moduleCodes = DB::table('sys_user_modules')
                ->join('sys_modules', 'sys_modules.id', '=', 'sys_user_modules.module_id')
                ->where('sys_user_modules.user_id', $user->id)
                ->where('sys_modules.is_active', true)
                ->pluck('sys_modules.code')
                ->unique()
                ->values()
                ->all();

            $subRestrictions = [];
            $subActions = [];

            if (self::subModuleTableExists()) {
                $hasCrudCols = Schema::hasColumn('sys_user_sub_modules', 'can_create');
                $selectCols = [
                    'sys_modules.code as module_code',
                    'sys_sub_modules.code as sub_code',
                ];
                if ($hasCrudCols) {
                    $selectCols[] = 'sys_user_sub_modules.can_create';
                    $selectCols[] = 'sys_user_sub_modules.can_edit';
                    $selectCols[] = 'sys_user_sub_modules.can_delete';
                }

                $subRows = DB::table('sys_user_sub_modules')
                    ->join('sys_sub_modules', 'sys_sub_modules.id', '=', 'sys_user_sub_modules.sub_module_id')
                    ->join('sys_modules', 'sys_modules.id', '=', 'sys_sub_modules.module_id')
                    ->where('sys_user_sub_modules.user_id', $user->id)
                    ->where('sys_sub_modules.is_active', true)
                    ->where('sys_modules.is_active', true)
                    ->select($selectCols)
                    ->get();

                foreach ($subRows as $row) {
                    $subRestrictions[$row->module_code][] = $row->sub_code;
                    $subActions[$row->sub_code] = [
                        'create' => $hasCrudCols ? (bool) $row->can_create : false,
                        'edit'   => $hasCrudCols ? (bool) $row->can_edit : false,
                        'delete' => $hasCrudCols ? (bool) $row->can_delete : false,
                    ];
                    if (!in_array($row->module_code, $moduleCodes, true)) {
                        $moduleCodes[] = $row->module_code;
                    }
                }
            }

            // For the welfare module:
            // - Every active staff user automatically gets `welfare.my_claims` (ขอเบิกสวัสดิการ).
            // - Checking ONLY main module `welfare` (with no sub-modules) also restricts regular users to `welfare.my_claims` only,
            //   so borrowing (`welfare.my_loans`) and officer/passbook screens always require explicit sub-module assignment.
            if (($user->active ?? 'Y') === 'Y' && self::resolveMainModuleCode('welfare.my_claims') === 'welfare') {
                if (!in_array('welfare', $moduleCodes, true)) {
                    $moduleCodes[] = 'welfare';
                    $subRestrictions['welfare'] = ['welfare.my_claims'];
                } elseif (empty($subRestrictions['welfare'])) {
                    $subRestrictions['welfare'] = ['welfare.my_claims'];
                } elseif (!in_array('welfare.my_claims', $subRestrictions['welfare'], true)) {
                    $subRestrictions['welfare'][] = 'welfare.my_claims';
                }
            }

            // Smart KPI: every active staff user gets the 4 view menus (result entry is checked per KPI);
            // `kpi.settings` shows only to users granted create/edit/delete on it.
            if (($user->active ?? 'Y') === 'Y' && self::resolveMainModuleCode('kpi.mine') === 'kpi') {
                $moduleCodes[] = 'kpi';
                $subRestrictions['kpi'] = array_values(preg_grep('/^kpi\./', self::AUTO_SUB_MODULES));
                if (array_filter($subActions['kpi.settings'] ?? [])) {
                    $subRestrictions['kpi'][] = 'kpi.settings';
                }
            }

            $subRestrictions = array_diff_key($subRestrictions, array_flip(self::VIEW_ALL_MODULES));

            return [
                'is_admin' => false,
                'modules' => array_values(array_unique($moduleCodes)),
                'sub_restrictions' => $subRestrictions,
                'sub_actions' => $subActions,
            ];
        });

        self::$requestUserProfileCache[$user->id] = $profile;

        return $profile;
    }

    /**
     * Get list of main module codes accessible by a user (cached).
     */
    public static function getUserModuleCodes(User $user): array
    {
        return self::getUserProfile($user)['modules'];
    }

    /**
     * Resolve a main module code, sub-module code, or wildcard (e.g. 'hosxp.diagnosis.*')
     * to its parent main module code in sys_modules.
     */
    public static function resolveMainModuleCode(string $code): ?string
    {
        $modules = self::getAllActiveModules();

        // 1. Direct match on main module code (e.g. 'hosxp', 'hr_payroll', 'lend')
        if ($modules->contains('code', $code)) {
            return $code;
        }

        // 2. Wildcard prefix match against sub-module codes (e.g. 'hosxp.diagnosis.*')
        if (str_ends_with($code, '.*')) {
            $prefix = substr($code, 0, -1); // keeps trailing dot
            foreach ($modules as $mod) {
                foreach ($mod->activeSubModules as $sub) {
                    if (str_starts_with($sub->code, $prefix)) {
                        return $mod->code;
                    }
                }
            }
            return null;
        }

        // 3. Exact sub-module code match (e.g. 'backoffice.hrd.checkin' -> 'hr_payroll')
        foreach ($modules as $mod) {
            foreach ($mod->activeSubModules as $sub) {
                if ($sub->code === $code) {
                    return $mod->code;
                }
            }
        }

        return null;
    }

    public static function superAdminUsername(): string
    {
        return (string) (config('app.super_admin_username') ?: self::SUPER_ADMIN_USERNAME);
    }

    public static function isSuperAdminUser(?User $user): bool
    {
        return $user !== null && $user->username === self::superAdminUsername();
    }

    /**
     * Check whether a user can perform an action (view/export/create/edit/delete/manage)
     * on a main module or sub-module.
     */
    public static function can(User $user, string $code, string $action = 'view'): bool
    {
        if (!self::tablesExist()) {
            return $user->role === 'admin';
        }

        // หน้าโครงสร้างระบบ / License เฉพาะผู้ดูแลโปรแกรม
        if (in_array($code, self::SUPER_ADMIN_SUB_MODULES, true)) {
            return $user->role === 'admin' && self::isSuperAdminUser($user);
        }

        $mainCode = self::resolveMainModuleCode($code);
        if (!$mainCode) {
            return false;
        }

        $profile = self::getUserProfile($user);
        if (!in_array($mainCode, $profile['modules'], true)) {
            return false;
        }

        // Admin gets full permissions across all active modules/sub-modules
        if (!empty($profile['is_admin'])) {
            return true;
        }

        // Check write/CRUD actions (create, edit, delete, manage) strictly against sys_user_sub_modules flags
        if (in_array($action, ['create', 'edit', 'delete', 'manage'], true)) {
            $actions = $profile['sub_actions'][$code] ?? null;
            if (!$actions) {
                return false;
            }
            if ($action === 'manage') {
                return !empty($actions['create']) || !empty($actions['edit']) || !empty($actions['delete']);
            }
            return !empty($actions[$action]);
        }

        // Read actions ('view', 'export'):
        // No sub-module restriction on this main module => full view access to all sub-modules
        $restrictedSubs = $profile['sub_restrictions'][$mainCode] ?? null;
        if (empty($restrictedSubs)) {
            return true;
        }

        // Checking main module access itself (at least one allowed sub-module exists)
        if ($code === $mainCode) {
            return true;
        }

        // Wildcard check (e.g. 'hosxp.diagnosis.*')
        if (str_ends_with($code, '.*')) {
            $prefix = substr($code, 0, -1);
            foreach ($restrictedSubs as $subCode) {
                if (str_starts_with($subCode, $prefix)) {
                    return true;
                }
            }
            return false;
        }

        // Exact sub-module view check
        return in_array($code, $restrictedSubs, true);
    }

    /**
     * Check if user has access to a main module by its code.
     */
    public static function canAccessModule(User $user, string $moduleCode): bool
    {
        if (!self::tablesExist()) {
            return $user->role === 'admin';
        }

        return in_array($moduleCode, self::getUserModuleCodes($user), true);
    }

    /**
     * Return accessible main modules for the user, hydrated with `resolved_entry_url` and filtered `activeSubModules`.
     */
    public static function getAccessibleModules(User $user): Collection
    {
        $modules = self::getAllActiveModules();
        $profile = self::getUserProfile($user);
        $allowedCodes = $profile['modules'];
        $subRestrictions = $profile['sub_restrictions'];
        $accessible = collect();

        foreach ($modules as $mod) {
            if (!in_array($mod->code, $allowedCodes, true)) {
                continue;
            }

            $restrictedSubs = $subRestrictions[$mod->code] ?? null;

            $visibleSubs = $mod->activeSubModules->filter(function (SysSubModule $sub) use ($user, $restrictedSubs) {
                if (in_array($sub->code, self::SUPER_ADMIN_SUB_MODULES, true) && !self::isSuperAdminUser($user)) {
                    return false;
                }
                if (!empty($restrictedSubs) && !in_array($sub->code, $restrictedSubs, true)) {
                    return false;
                }
                return true;
            })->values();

            if ($visibleSubs->isEmpty()) {
                continue;
            }

            $item = clone $mod;
            $item->setRelation('activeSubModules', $visibleSubs);

            $entrySub = $visibleSubs->first(fn (SysSubModule $s) => $s->route_name === $mod->entry_route)
                ?? $visibleSubs->first(fn (SysSubModule $s) => !$s->open_new_tab)
                ?? $visibleSubs->first();

            $item->resolved_entry_url = $entrySub ? $entrySub->getUrl() : route('dashboard');
            $item->accessible_count = $visibleSubs->count();

            $accessible->push($item);
        }

        return $accessible;
    }

    /**
     * Return list of accessible module codes for AI RAG/SQL guardrail.
     */
    public static function getAccessibleModuleCodes(User $user): array
    {
        return self::getUserModuleCodes($user);
    }

    /**
     * Detect the current main SysModule based on explicit module code, query param, or current Laravel route name.
     */
    public static function detectCurrentModule(?string $explicitCode = null): ?SysModule
    {
        if (!self::tablesExist()) {
            return null;
        }

        $modules = self::getAllActiveModules();
        if ($modules->isEmpty()) {
            return null;
        }

        $code = $explicitCode ?: request()->query('module');
        if ($code) {
            $found = $modules->firstWhere('code', $code);
            if ($found) {
                return $found;
            }
        }

        $routeName = Route::currentRouteName() ?? '';
        $path = ltrim(request()->path(), '/');

        $detectedCode = match (true) {
            str_starts_with($routeName, 'hosxp.')
                || str_starts_with($path, 'hosxp')
                || $routeName === 'dashboard.hub'
                || str_starts_with($routeName, 'dashboard.oapp')
                || str_starts_with($routeName, 'ipd.wait_dchsummary') => 'hosxp',
            str_starts_with($routeName, 'backoffice.hrd')
                || str_starts_with($routeName, 'backoffice.salary')
                || str_starts_with($path, 'backoffice/hrd')
                || str_starts_with($path, 'backoffice/salary') => 'hr_payroll',
            str_starts_with($routeName, 'backoffice.warehouse') || str_starts_with($path, 'backoffice/warehouse') => 'warehouse',
            str_starts_with($routeName, 'backoffice.asset') || str_starts_with($path, 'backoffice/asset') => 'asset',
            str_starts_with($routeName, 'backoffice.incident') || str_starts_with($path, 'backoffice/incident') => 'incident',
            str_starts_with($routeName, 'skpcard.') || str_starts_with($path, 'skpcard') => 'skpcard',
            str_starts_with($routeName, 'lend.') || str_starts_with($path, 'lend') => 'lend',
            str_starts_with($routeName, 'welfare.') || str_starts_with($path, 'welfare') => 'welfare',
            str_starts_with($routeName, 'customer_complain.') || str_starts_with($path, 'customer-complain') => 'complain',
            str_starts_with($routeName, 'mophalert.') || str_starts_with($path, 'mophalert') => 'moph_alert',
            str_starts_with($routeName, 'mra.') || str_starts_with($path, 'mra') => 'mra',
            str_starts_with($routeName, 'kpi.') || str_starts_with($path, 'kpi') => 'kpi',
            str_starts_with($routeName, 'admin.')
                || str_starts_with($routeName, 'license.')
                || str_starts_with($path, 'admin')
                || $routeName === 'mophnotify.backup_hosxp' => 'admin',
            default => null,
        };

        return $detectedCode ? $modules->firstWhere('code', $detectedCode) : null;
    }
}
