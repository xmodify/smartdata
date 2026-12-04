<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WelfareClaim extends Model
{
    protected $table = 'welfare_claims';

    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_PAID      = 'paid';
    public const STATUS_REJECTED  = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    /** เบิกจ่ายขาด (ไม่ต้องคืน) */
    public const TYPE_OUTRIGHT   = 'outright';
    /** เบิกแบบต้องคืน (คืนเต็มจำนวน ไม่มีดอกเบี้ย คืนได้หลายครั้งจนครบ) */
    public const TYPE_REFUNDABLE = 'refundable';

    public const RETURN_PENDING = 'pending';
    public const RETURN_PARTIAL = 'partial';
    public const RETURN_FULL    = 'full';

    protected $fillable = [
        'claim_no',
        'account_id',
        'category_id',
        'requester_user_id',
        'requester_cid',
        'requester_name',
        'requester_position',
        'requester_department',
        'requester_phone',
        'requested_amount',
        'approved_amount',
        'claim_date',
        'paid_date',
        'purpose',
        'status',
        'claim_type',
        'returned_amount',
        'returned_at',
        'requested_by_self',
        'created_by',
        'approved_by',
        'approved_at',
        'approval_note',
        'paid_by',
        'cancelled_by',
        'cancelled_at',
        'cancelled_reason',
        'note',
    ];

    protected $casts = [
        'requested_amount'  => 'decimal:2',
        'approved_amount'   => 'decimal:2',
        'returned_amount'   => 'decimal:2',
        'returned_at'       => 'datetime',
        'claim_date'        => 'date',
        'paid_date'         => 'date',
        'requested_by_self' => 'boolean',
        'approved_at'       => 'datetime',
        'cancelled_at'      => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(WelfareAccount::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WelfareCategory::class, 'category_id');
    }

    public function requesterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WelfareTransaction::class, 'claim_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(WelfareNotification::class, 'claim_id');
    }

    public function scopeForRequester(Builder $query, User $user): Builder
    {
        $cid = trim((string) $user->username);

        return $query->where(function (Builder $q) use ($user, $cid) {
            $q->where('requester_user_id', $user->id);
            if ($cid !== '') {
                $q->orWhere('requester_cid', $cid);
            }
        });
    }

    public function isOwnedBy(User $user): bool
    {
        if ($this->requester_user_id && (int) $this->requester_user_id === (int) $user->id) {
            return true;
        }
        $cid = trim((string) $user->username);
        if ($cid !== '' && trim((string) $this->requester_cid) === $cid) {
            return true;
        }

        return false;
    }

    public function effectiveAmount(): float
    {
        return round((float) ($this->approved_amount ?? $this->requested_amount), 2);
    }

    public function isRefundable(): bool
    {
        return $this->claim_type === self::TYPE_REFUNDABLE;
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_OUTRIGHT   => 'เบิกจ่ายขาด',
            self::TYPE_REFUNDABLE => 'เบิกแบบต้องคืน',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->claim_type] ?? self::typeLabels()[self::TYPE_OUTRIGHT];
    }

    /** ยอดคงเหลือที่ต้องคืน (เฉพาะเบิกแบบต้องคืนที่จ่ายเงินแล้ว) */
    public function outstandingReturn(): float
    {
        if (!$this->isRefundable() || $this->status !== self::STATUS_PAID) {
            return 0.0;
        }

        return max(0.0, round($this->effectiveAmount() - (float) $this->returned_amount, 2));
    }

    /** สถานะการคืนเงิน: pending/partial/full หรือ null ถ้าไม่ใช่เบิกแบบต้องคืนที่จ่ายแล้ว */
    public function returnStatus(): ?string
    {
        if (!$this->isRefundable() || $this->status !== self::STATUS_PAID) {
            return null;
        }
        if ($this->outstandingReturn() <= 0.005) {
            return self::RETURN_FULL;
        }

        return (float) $this->returned_amount > 0.005 ? self::RETURN_PARTIAL : self::RETURN_PENDING;
    }

    public static function returnStatusLabels(): array
    {
        return [
            self::RETURN_PENDING => 'รอคืนเงิน',
            self::RETURN_PARTIAL => 'คืนบางส่วน',
            self::RETURN_FULL    => 'คืนครบแล้ว',
        ];
    }

    public function returnStatusLabel(): ?string
    {
        $st = $this->returnStatus();

        return $st ? self::returnStatusLabels()[$st] : null;
    }

    public function returnStatusBadgeClass(): string
    {
        return match ($this->returnStatus()) {
            self::RETURN_PENDING => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::RETURN_PARTIAL => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::RETURN_FULL    => 'bg-success-subtle text-success border border-success-subtle',
            default              => 'bg-secondary-subtle text-secondary',
        };
    }

    /** คำนวณยอดรับคืนใหม่จากรายการรายรับที่ผูกกับคำขอ แล้วบันทึก */
    public function recalcReturned(): void
    {
        $returned = round((float) $this->transactions()->where('tx_type', 'income')->sum('amount'), 2);
        $this->returned_amount = $returned;
        $this->returned_at = ($this->isRefundable() && $returned + 0.005 >= $this->effectiveAmount())
            ? ($this->returned_at ?? now())
            : null;
        $this->save();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING   => 'รอพิจารณา',
            self::STATUS_APPROVED  => 'อนุมัติแล้ว (รอจ่าย)',
            self::STATUS_PAID      => 'จ่ายเงินแล้ว',
            self::STATUS_REJECTED  => 'ไม่อนุมัติ',
            self::STATUS_CANCELLED => 'ยกเลิก',
            default                => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING   => 'bg-warning text-dark',
            self::STATUS_APPROVED  => 'bg-info text-dark',
            self::STATUS_PAID      => 'bg-success text-white',
            self::STATUS_REJECTED  => 'bg-danger text-white',
            self::STATUS_CANCELLED => 'bg-secondary text-white',
            default                => 'bg-secondary text-white',
        };
    }

    public static function generateClaimNo(?string $claimDate = null): string
    {
        $ts = $claimDate ? strtotime($claimDate) : time();
        $m = (int) date('m', $ts);
        $y = (int) date('Y', $ts);
        $fiscalYearBE = $m >= 10 ? ($y + 544) : ($y + 543);
        $shortYear = substr((string) $fiscalYearBE, -2);
        $prefix = "CLM-{$shortYear}-";

        $lastNo = static::where('claim_no', 'like', $prefix . '%')
            ->orderByDesc('claim_no')
            ->value('claim_no');

        $seq = 1;
        if ($lastNo && preg_match('/-(\d+)$/', $lastNo, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}
