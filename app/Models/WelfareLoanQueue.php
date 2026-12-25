<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WelfareLoanQueue extends Model
{
    protected $table = 'welfare_loan_queues';

    public const STATUS_WAITING   = 'waiting';
    public const STATUS_OPEN      = 'open';
    public const STATUS_USED      = 'used';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'user_id',
        'cid',
        'full_name',
        'position',
        'department',
        'queue_no',
        'status',
        'loan_id',
        'notified_at',
        'notify_count',
        'last_moph_status',
        'note',
        'opened_at',
        'used_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'queue_no'     => 'integer',
        'notify_count' => 'integer',
        'notified_at'  => 'datetime',
        'opened_at'    => 'datetime',
        'used_at'      => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(WelfareLoan::class, 'loan_id');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        $cid = trim((string) $user->username);

        return $query->where(function (Builder $q) use ($user, $cid) {
            $q->where('user_id', $user->id);
            if ($cid !== '') {
                $q->orWhere('cid', $cid);
            }
        });
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING   => 'รอคิว',
            self::STATUS_OPEN      => 'เปิดสิทธิ์ให้ยืม',
            self::STATUS_USED      => 'ใช้สิทธิ์แล้ว',
            self::STATUS_SUSPENDED => 'ระงับ / ข้ามคิว',
            default                => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING   => 'bg-warning text-dark',
            self::STATUS_OPEN      => 'bg-success',
            self::STATUS_USED      => 'bg-secondary',
            self::STATUS_SUSPENDED => 'bg-danger',
            default                => 'bg-light text-dark',
        };
    }

    public static function nextQueueNo(): int
    {
        return ((int) static::max('queue_no')) + 1;
    }

    public static function openSlotFor(User $user): ?self
    {
        return static::forUser($user)
            ->where('status', self::STATUS_OPEN)
            ->orderBy('queue_no')
            ->orderBy('id')
            ->first();
    }

    public static function displaySlotFor(User $user): ?self
    {
        return static::openSlotFor($user)
            ?? static::forUser($user)
                ->where('status', self::STATUS_WAITING)
                ->orderBy('queue_no')
                ->orderBy('id')
                ->first()
            ?? static::forUser($user)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();
    }

    /**
     * One-time idempotent migration from legacy `sys_user_sub_modules` (`welfare.my_loans`)
     * into `welfare_loan_queues` so existing borrowers keep access and stale badges are removed.
     */
    public static function migrateLegacySubModuleAssignments(): int
    {
        if (!Schema::hasTable('welfare_loan_queues')
            || !Schema::hasTable('sys_sub_modules')
            || !Schema::hasTable('sys_user_sub_modules')
            || !Schema::hasTable('users')) {
            return 0;
        }

        $subId = DB::table('sys_sub_modules')->where('code', 'welfare.my_loans')->value('id');
        if (!$subId) {
            return 0;
        }

        $rows = DB::table('sys_user_sub_modules')
            ->join('users', 'users.id', '=', 'sys_user_sub_modules.user_id')
            ->where('sys_user_sub_modules.sub_module_id', $subId)
            ->orderBy('sys_user_sub_modules.id')
            ->get([
                'users.id as user_id',
                'users.username',
                'users.name',
            ]);

        if ($rows->isEmpty()) {
            return 0;
        }

        $nextNo = static::nextQueueNo();
        $migrated = 0;

        foreach ($rows as $row) {
            $cid = trim((string) $row->username);
            $exists = static::where(function (Builder $q) use ($row, $cid) {
                $q->where('user_id', $row->user_id);
                if ($cid !== '') {
                    $q->orWhere('cid', $cid);
                }
            })->whereIn('status', [self::STATUS_WAITING, self::STATUS_OPEN])->exists();

            if (!$exists) {
                $position = null;
                $department = null;
                if (preg_match('/^\d{13}$/', $cid)) {
                    try {
                        $person = DB::connection('backoffice')->table('hrd_person')
                            ->leftJoin('hrd_department_sub_sub', 'hrd_department_sub_sub.HR_DEPARTMENT_SUB_SUB_ID', '=', 'hrd_person.HR_DEPARTMENT_SUB_SUB_ID')
                            ->where('hrd_person.HR_CID', $cid)
                            ->first([
                                'hrd_person.POSITION_IN_WORK as position',
                                'hrd_department_sub_sub.HR_DEPARTMENT_SUB_SUB_NAME as department',
                            ]);
                        if ($person) {
                            $position = $person->position ?: null;
                            $department = $person->department ?: null;
                        }
                    } catch (\Throwable $e) {
                        // Ignore backoffice lookup errors during migration/upgrade
                    }
                }

                static::create([
                    'user_id'    => $row->user_id,
                    'cid'        => $cid !== '' ? $cid : null,
                    'full_name'  => $row->name,
                    'position'   => $position,
                    'department' => $department,
                    'queue_no'   => $nextNo++,
                    'status'     => self::STATUS_OPEN,
                    'note'       => 'ย้ายจากสิทธิ์โมดูลย่อยเดิม',
                    'opened_at'  => now(),
                ]);
                $migrated++;
            }
        }

        DB::table('sys_user_sub_modules')->where('sub_module_id', $subId)->delete();
        \App\Services\PermissionService::clearAllCaches();

        return $migrated;
    }
}
