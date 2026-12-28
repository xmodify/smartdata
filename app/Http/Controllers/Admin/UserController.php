<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SysModule;
use App\Models\SysSubModule;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\StaffProfileSyncService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function ensureAdmin(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized.');
        }
    }

    /**
     * Map sys_modules.code to legacy users.allow_* columns for backward-compatible sync.
     */
    private const MODULE_TO_LEGACY_COL = [
        'hosxp'      => 'allow_hosxp_report',
        'hr_payroll' => 'allow_personnel',
        'warehouse'  => 'allow_warehouse',
        'asset'      => 'allow_asset',
        'incident'   => 'allow_incident',
        'skpcard'    => 'allow_skpcard',
        'lend'       => 'allow_lend',
        'moph_alert' => 'allow_moph_alert',
        'mra'        => 'allow_mra',
    ];

    /**
     * Display a listing of the users.
     */
    public function index()
    {
        $this->ensureAdmin();

        $users = User::with(['sysModules', 'sysSubModules'])->get();
        $assignableModules = SysModule::where('is_active', true)
            ->where('code', '!=', 'admin')
            ->with(['activeSubModules'])
            ->orderBy('sort_order')
            ->get();

        return view('admin.users.index', compact('users', 'assignableModules'));
    }

    public function show(User $user)
    {
        $this->ensureAdmin();
        return redirect()->route('admin.users.index');
    }

    public function edit(User $user)
    {
        $this->ensureAdmin();
        return redirect()->route('admin.users.index');
    }

    /**
     * Store a newly created user and sync sys_user_modules + sys_user_sub_modules (with CRUD flags).
     */
    /** บัญชีผู้ดูแลโปรแกรม แก้ไข/ลบ/รีเซ็ตรหัสได้เฉพาะเจ้าของบัญชี */
    private function ensureCanManage(User $user): void
    {
        abort_if($user->isSuperAdmin() && !auth()->user()->isSuperAdmin(), 403, 'บัญชีผู้ดูแลโปรแกรมแก้ไขได้เฉพาะเจ้าของบัญชี');
    }

    private function ensureSuperAdminUsernameNotTaken(Request $request): void
    {
        abort_if(
            $request->input('username') === PermissionService::SUPER_ADMIN_USERNAME && !auth()->user()->isSuperAdmin(),
            403,
            'ใช้ชื่อผู้ใช้นี้ไม่ได้'
        );
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();
        $this->ensureSuperAdminUsernameNotTaken($request);
        $request->validate([
            'name'                    => 'required|string|max:255',
            'username'                => 'required|string|max:255|unique:users',
            'email'                   => 'required|string|email|max:255|unique:users',
            'password'                => 'required|string|min:8',
            'role'                    => 'required|string|in:admin,user',
            'active'                  => 'nullable',
            'module_ids'              => 'nullable|array',
            'module_ids.*'            => 'integer|exists:sys_modules,id',
            'sub_module_ids'          => 'nullable|array',
            'sub_module_ids.*'        => 'integer|exists:sys_sub_modules,id',
            'sub_perms'               => 'nullable|array',
            'sub_perms.*.sub_module_id' => 'required|integer|exists:sys_sub_modules,id',
            'allow_copilot'           => 'nullable|string|in:Y,N',
        ]);

        [$selectedIds, $subPivotData] = $this->resolveModuleAndSubSync(
            $request->input('module_ids', []),
            $request->input('sub_perms', []),
            $request->input('sub_module_ids', [])
        );
        $selectedCodes = SysModule::whereIn('id', $selectedIds)->pluck('code')->all();

        $userData = array_merge([
            'name'          => $request->name,
            'username'      => $request->username,
            'email'         => $request->email,
            'password'      => Hash::make($request->password),
            'role'          => $request->role,
            'active'        => $request->active == '1' ? 'Y' : 'N',
            'allow_copilot' => $request->has('allow_copilot') ? 'Y' : 'N',
        ], $this->buildLegacyAllowFlags($selectedCodes, $request->role === 'admin'));

        $userData = $this->filterExistingUserColumns($userData);

        $user = User::create($userData);
        $user->sysModules()->sync($request->role === 'admin' ? [] : $selectedIds);
        if (PermissionService::subModuleTableExists()) {
            $user->sysSubModules()->sync($request->role === 'admin' ? [] : $subPivotData);
        }
        PermissionService::clearUserCache($user->id);

        return redirect()->route('admin.users.index')->with('success', 'เพิ่มผู้ใช้งานเรียบร้อยแล้ว');
    }

    /**
     * Update an existing user and sync sys_user_modules + sys_user_sub_modules (with CRUD flags).
     */
    public function update(Request $request, User $user)
    {
        $this->ensureAdmin();
        $this->ensureCanManage($user);
        if ($user->isSuperAdmin()) {
            // บัญชีผู้ดูแลโปรแกรมต้องคงชื่อผู้ใช้ ระดับ และสถานะไว้ ไม่งั้นจะไม่มีใครเข้าหน้าอัปเกรดได้
            $request->merge(['username' => $user->username, 'role' => 'admin', 'active' => '1']);
        } else {
            $this->ensureSuperAdminUsernameNotTaken($request);
        }
        $request->validate([
            'name'                    => 'required|string|max:255',
            'email'                   => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'username'                => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password'                => 'nullable|string|min:8',
            'role'                    => 'required|string|in:admin,user',
            'active'                  => 'nullable',
            'module_ids'              => 'nullable|array',
            'module_ids.*'            => 'integer|exists:sys_modules,id',
            'sub_module_ids'          => 'nullable|array',
            'sub_module_ids.*'        => 'integer|exists:sys_sub_modules,id',
            'sub_perms'               => 'nullable|array',
            'sub_perms.*.sub_module_id' => 'required|integer|exists:sys_sub_modules,id',
            'allow_copilot'           => 'nullable|string|in:Y,N',
            'profession_code'         => ['nullable', 'string', Rule::in(array_keys(config('professions')))],
        ]);

        [$selectedIds, $subPivotData] = $this->resolveModuleAndSubSync(
            $request->input('module_ids', []),
            $request->input('sub_perms', []),
            $request->input('sub_module_ids', [])
        );
        $selectedCodes = SysModule::whereIn('id', $selectedIds)->pluck('code')->all();

        $updateData = array_merge([
            'name'          => $request->name,
            'email'         => $request->email,
            'username'      => $request->username,
            'role'          => $request->role,
            'active'        => $request->active == '1' ? 'Y' : 'N',
            'allow_copilot' => $request->has('allow_copilot') ? 'Y' : 'N',
        ], $this->buildLegacyAllowFlags($selectedCodes, $request->role === 'admin'));

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        // เลือกวิชาชีพเอง = ล็อกไว้ · เลือก "ตามตำแหน่ง" (ค่าว่าง) = กลับไปคำนวณอัตโนมัติ
        if ($request->has('profession_code')) {
            $manual = $request->filled('profession_code');
            $updateData['profession_is_manual'] = $manual;
            $updateData['profession_code'] = $manual
                ? $request->input('profession_code')
                : StaffProfileSyncService::professionFromPosition($user->position_name);
        }

        $updateData = $this->filterExistingUserColumns($updateData);

        $user->update($updateData);
        if (($updateData['active'] ?? 'Y') !== 'Y' || $request->filled('password')) {
            $this->invalidateUserSessions($user->id);
        }
        $user->sysModules()->sync($request->role === 'admin' ? [] : $selectedIds);
        if (PermissionService::subModuleTableExists()) {
            $user->sysSubModules()->sync($request->role === 'admin' ? [] : $subPivotData);
        }
        PermissionService::clearUserCache($user->id);

        return redirect()->route('admin.users.index')->with('success', 'อัปเดตข้อมูลและสิทธิ์ผู้ใช้งานเรียบร้อยแล้ว');
    }

    public function destroy(User $user)
    {
        $this->ensureAdmin();
        $this->ensureCanManage($user);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'ไม่สามารถลบบัญชีของตัวเองได้');
        }

        $user->sysModules()->detach();
        if (PermissionService::subModuleTableExists()) {
            $user->sysSubModules()->detach();
        }
        PermissionService::clearUserCache($user->id);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'ลบผู้ใช้งานเรียบร้อยแล้ว');
    }

    public function resetPassword(User $user)
    {
        $this->ensureAdmin();
        $this->ensureCanManage($user);
        $tempPassword = Str::password(12, true, true, false);
        $user->update([
            'password' => Hash::make($tempPassword),
        ]);
        $this->invalidateUserSessions($user->id);

        return redirect()->route('admin.users.index')->with('success', "รีเซ็ตรหัสผ่านผู้ใช้เรียบร้อยแล้ว (รหัสผ่านชั่วคราว: {$tempPassword} — กรุณาแจ้งผู้ใช้ให้เปลี่ยนทันที)");
    }

    private function invalidateUserSessions(int $userId): void
    {
        try {
            if (Schema::hasColumn('users', 'remember_token')) {
                DB::table('users')->where('id', $userId)->update(['remember_token' => null]);
            }
            if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
                DB::table(config('session.table', 'sessions'))->where('user_id', $userId)->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to invalidate user sessions: ' . $e->getMessage());
        }
    }

    /**
     * ดึงตำแหน่ง/หน่วยงานจาก Backoffice รายคน (ไม่แตะสิทธิ์)
     */
    public function hrSync(User $user, StaffProfileSyncService $service)
    {
        $this->ensureAdmin();

        try {
            $result = $service->sync(collect([$user]));
        } catch (\Throwable $e) {
            return $this->hrSyncFailed($e);
        }

        if (!empty($result['unmatched'])) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบบุคลากรที่ตรงกับ Username นี้ในระบบ Backoffice (ข้อมูลเดิมไม่ถูกแก้)',
            ], 422);
        }

        return response()->json(['success' => true, 'profile' => $this->hrProfile($user)]);
    }

    /**
     * ดึงข้อมูลทุกคน — preview=1 แสดงรายการที่จะเปลี่ยนโดยยังไม่บันทึก
     */
    public function hrSyncAll(Request $request, StaffProfileSyncService $service)
    {
        $this->ensureAdmin();

        try {
            $result = $service->sync(User::orderBy('name')->get(), !$request->boolean('preview'));
        } catch (\Throwable $e) {
            return $this->hrSyncFailed($e);
        }

        return response()->json(['success' => true] + $result);
    }

    private function hrProfile(User $user): array
    {
        return [
            'position_name' => $user->position_name,
            'department_name' => $user->department_name,
            'person_type_name' => $user->person_type_name,
            'hr_status_name' => $user->hr_status_name,
            'profession_code' => $user->profession_code,
            'profession_is_manual' => (bool) $user->profession_is_manual,
            'hr_synced_at' => $user->hr_synced_at?->format('Y-m-d H:i'),
        ];
    }

    private function hrSyncFailed(\Throwable $e)
    {
        Log::warning('HR profile sync failed: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'ติดต่อฐานข้อมูล Backoffice ไม่ได้ ข้อมูลเดิมไม่ถูกแก้',
        ], 503);
    }

    /**
     * Sanitize main module IDs and build sync array for sys_user_sub_modules with CRUD pivot flags.
     * Supports both structured `sub_perms` (with can_create/can_edit/can_delete) and flat `sub_module_ids`.
     */
    private function resolveModuleAndSubSync(array $moduleIds, array $subPerms, array $flatSubIds = []): array
    {
        $validModuleIds = empty($moduleIds)
            ? []
            : SysModule::whereIn('id', $moduleIds)
                ->where('is_active', true)
                ->where('code', '!=', 'admin')
                ->pluck('id')
                ->all();

        $normalized = [];
        foreach ($subPerms as $row) {
            if (!is_array($row) || empty($row['sub_module_id'])) {
                continue;
            }
            $sid = (int) $row['sub_module_id'];
            $normalized[$sid] = [
                'can_create' => !empty($row['can_create']),
                'can_edit'   => !empty($row['can_edit']),
                'can_delete' => !empty($row['can_delete']),
            ];
        }
        foreach ($flatSubIds as $sid) {
            $sid = (int) $sid;
            if ($sid > 0 && !isset($normalized[$sid])) {
                $normalized[$sid] = [
                    'can_create' => false,
                    'can_edit'   => false,
                    'can_delete' => false,
                ];
            }
        }

        $validSubs = empty($normalized)
            ? collect()
            : SysSubModule::whereIn('id', array_keys($normalized))
                ->where('is_active', true)
                ->whereHas('module', fn ($q) => $q->where('is_active', true)->where('code', '!=', 'admin'))
                ->get(['id', 'module_id', 'has_crud']);

        $subPivotData = [];
        foreach ($validSubs as $sub) {
            $flags = $normalized[$sub->id] ?? ['can_create' => false, 'can_edit' => false, 'can_delete' => false];
            // Only allow CRUD flags on sub-modules that actually support CRUD
            $subPivotData[$sub->id] = [
                'can_create' => $sub->has_crud ? (bool) $flags['can_create'] : false,
                'can_edit'   => $sub->has_crud ? (bool) $flags['can_edit'] : false,
                'can_delete' => $sub->has_crud ? (bool) $flags['can_delete'] : false,
            ];

            if (!in_array($sub->module_id, $validModuleIds, true)) {
                $validModuleIds[] = $sub->module_id;
            }
        }

        return [array_values(array_unique($validModuleIds)), $subPivotData];
    }

    private function buildLegacyAllowFlags(array $selectedCodes, bool $isAdmin): array
    {
        $flags = [];
        foreach (self::MODULE_TO_LEGACY_COL as $modCode => $col) {
            $flags[$col] = ($isAdmin || in_array($modCode, $selectedCodes, true)) ? 'Y' : 'N';
        }
        return $flags;
    }

    private function filterExistingUserColumns(array $data): array
    {
        try {
            $columns = Schema::getColumnListing('users');
            return array_intersect_key($data, array_flip($columns));
        } catch (\Throwable $e) {
            return $data;
        }
    }
}
