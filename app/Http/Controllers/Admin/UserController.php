<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SysModule;
use App\Models\SysSubModule;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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
    public function store(Request $request)
    {
        $this->ensureAdmin();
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

        $updateData = $this->filterExistingUserColumns($updateData);

        $user->update($updateData);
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
        $user->update([
            'password' => Hash::make('12345678'),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'เปลี่ยนรหัสผ่านผู้ใช้เรียบร้อยแล้ว (รหัสผ่านใหม่คือ 12345678)');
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
