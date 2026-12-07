<?php

namespace App\Models;

use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'role',
        'active',
        'allow_hosxp_report',
        'allow_asset',
        'allow_warehouse',
        'allow_personnel',
        'allow_incident',
        'allow_skpcard',
        'allow_lend',
        'allow_mra',
        'allow_moph_alert',
        'allow_copilot',
        'hr_person_id',
        'position_name',
        'department_id',
        'department_name',
        'person_type_name',
        'hr_status_name',
        'profession_code',
        'profession_is_manual',
        'hr_synced_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'profession_is_manual' => 'boolean',
            'hr_synced_at' => 'datetime',
        ];
    }

    // ─── Module Access Relationship (sys_user_modules) ───────────────

    public function sysModules(): BelongsToMany
    {
        return $this->belongsToMany(SysModule::class, 'sys_user_modules', 'user_id', 'module_id')
            ->orderBy('sys_modules.sort_order')
            ->withTimestamps();
    }

    public function sysSubModules(): BelongsToMany
    {
        return $this->belongsToMany(SysSubModule::class, 'sys_user_sub_modules', 'user_id', 'sub_module_id')
            ->withPivot(['can_create', 'can_edit', 'can_delete'])
            ->orderBy('sys_sub_modules.sort_order')
            ->withTimestamps();
    }

    // ─── Module Permission Helpers ───────────────────────────────────

    public function canModule(string $code, string $action = 'view'): bool
    {
        return PermissionService::can($this, $code, $action);
    }

    public function canAccessMainModule(string $moduleCode): bool
    {
        return PermissionService::canAccessModule($this, $moduleCode);
    }

    public function accessibleModules(): Collection
    {
        return PermissionService::getAccessibleModules($this);
    }

    public function isSuperAdmin(): bool
    {
        return $this->username === PermissionService::SUPER_ADMIN_USERNAME;
    }

    // ─── Backward-Compatible Access Helpers ──────────────────────────

    public function hasAccessHosxpReport(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('hosxp')
            : ($this->role === 'admin' || $this->allow_hosxp_report === 'Y');
    }

    public function hasAccessAsset(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('asset')
            : ($this->role === 'admin' || $this->allow_asset === 'Y');
    }

    public function hasAccessWarehouse(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('warehouse')
            : ($this->role === 'admin' || ($this->allow_warehouse ?? 'N') === 'Y' || ($this->allow_asset ?? 'N') === 'Y');
    }

    public function hasAccessPersonnel(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('hr_payroll')
            : ($this->role === 'admin' || $this->allow_personnel === 'Y');
    }

    public function hasAccessIncident(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('incident')
            : ($this->role === 'admin' || $this->allow_incident === 'Y');
    }

    public function hasAccessSkpcard(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('skpcard')
            : ($this->role === 'admin' || $this->allow_skpcard === 'Y');
    }

    public function hasAccessLend(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('lend')
            : ($this->role === 'admin' || $this->allow_lend === 'Y');
    }

    public function hasAccessWelfare(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('welfare')
            : ($this->role === 'admin');
    }

    public function hasAccessMra(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('mra')
            : ($this->role === 'admin' || $this->allow_mra === 'Y');
    }

    public function hasAccessMophAlert(): bool
    {
        return PermissionService::tablesExist()
            ? $this->canAccessMainModule('moph_alert')
            : ($this->role === 'admin' || $this->allow_moph_alert === 'Y');
    }

    public function hasAccessCopilot(): bool
    {
        return $this->role === 'admin' || ($this->allow_copilot ?? 'N') === 'Y';
    }

    public function hasAccessRole(string $role): bool
    {
        return $this->role === $role;
    }
}
