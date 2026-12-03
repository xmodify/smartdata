<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareLoanInstallment extends Model
{
    protected $table = 'welfare_loan_installments';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID    = 'paid';
    public const STATUS_CLOSED  = 'closed';

    protected $fillable = [
        'loan_id',
        'installment_no',
        'due_date',
        'principal_due',
        'interest_due',
        'total_due',
        'paid_amount',
        'paid_date',
        'status',
        'last_reminded_at',
        'last_remind_type',
        'note',
    ];

    protected $casts = [
        'installment_no'   => 'integer',
        'due_date'         => 'date',
        'principal_due'    => 'decimal:2',
        'interest_due'     => 'decimal:2',
        'total_due'        => 'decimal:2',
        'paid_amount'      => 'decimal:2',
        'paid_date'        => 'date',
        'last_reminded_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(WelfareLoan::class, 'loan_id');
    }

    public function remainingAmount(): float
    {
        if (in_array($this->status, [self::STATUS_PAID, self::STATUS_CLOSED], true)) {
            return 0.0;
        }

        return max(0.0, round((float) $this->total_due - (float) $this->paid_amount, 2));
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PARTIAL], true)
            && $this->due_date !== null
            && $this->due_date->lt(now()->startOfDay());
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'เกินกำหนด';
        }

        return match ($this->status) {
            self::STATUS_PENDING => 'รอชำระ',
            self::STATUS_PARTIAL => 'ชำระบางส่วน',
            self::STATUS_PAID    => 'ชำระแล้ว',
            self::STATUS_CLOSED  => 'ปิดบัญชีแล้ว',
            default              => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        if ($this->isOverdue()) {
            return 'bg-danger text-white';
        }

        return match ($this->status) {
            self::STATUS_PENDING => 'bg-light text-dark border',
            self::STATUS_PARTIAL => 'bg-warning text-dark',
            self::STATUS_PAID    => 'bg-success text-white',
            self::STATUS_CLOSED  => 'bg-info text-dark',
            default              => 'bg-secondary text-white',
        };
    }
}
