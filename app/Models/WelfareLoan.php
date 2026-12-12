<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WelfareLoan extends Model
{
    protected $table = 'welfare_loans';

    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_BORROWED  = 'borrowed';
    public const STATUS_PARTIAL   = 'partial';
    public const STATUS_RETURNED  = 'returned';
    public const STATUS_REJECTED  = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'loan_no',
        'account_id',
        'borrower_user_id',
        'borrower_cid',
        'borrower_name',
        'borrower_position',
        'borrower_department',
        'borrower_phone',
        'guarantor_name',
        'guarantor_position',
        'requested_amount',
        'approved_amount',
        'has_interest',
        'interest_type',
        'interest_rate',
        'installments',
        'interest_amount',
        'interest_discount',
        'total_payable',
        'installment_amount',
        'returned_amount',
        'loan_date',
        'disbursed_date',
        'first_due_date',
        'due_date',
        'returned_at',
        'closed_early',
        'purpose',
        'repayment_note',
        'status',
        'requested_by_self',
        'created_by',
        'approved_by',
        'approved_at',
        'approval_note',
        'disbursed_by',
        'cancelled_by',
        'cancelled_at',
        'cancelled_reason',
        'last_reminded_at',
        'last_remind_type',
        'note',
    ];

    protected $casts = [
        'requested_amount'   => 'decimal:2',
        'approved_amount'    => 'decimal:2',
        'has_interest'       => 'boolean',
        'interest_rate'      => 'decimal:3',
        'installments'       => 'integer',
        'interest_amount'    => 'decimal:2',
        'interest_discount'  => 'decimal:2',
        'total_payable'      => 'decimal:2',
        'installment_amount' => 'decimal:2',
        'returned_amount'    => 'decimal:2',
        'loan_date'          => 'date',
        'disbursed_date'     => 'date',
        'first_due_date'     => 'date',
        'due_date'           => 'date',
        'returned_at'        => 'datetime',
        'closed_early'       => 'boolean',
        'requested_by_self'  => 'boolean',
        'approved_at'        => 'datetime',
        'cancelled_at'       => 'datetime',
        'last_reminded_at'   => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(WelfareAccount::class, 'account_id');
    }

    public function borrowerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WelfareTransaction::class, 'loan_id');
    }

    public function installmentRows(): HasMany
    {
        return $this->hasMany(WelfareLoanInstallment::class, 'loan_id')->orderBy('installment_no');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(WelfareNotification::class, 'loan_id');
    }

    public function scopeForBorrower(Builder $query, User $user): Builder
    {
        $cid = trim((string) $user->username);

        return $query->where(function (Builder $q) use ($user, $cid) {
            $q->where('borrower_user_id', $user->id);
            if ($cid !== '') {
                $q->orWhere('borrower_cid', $cid);
            }
        });
    }

    public function isOwnedBy(User $user): bool
    {
        if ($this->borrower_user_id && (int) $this->borrower_user_id === (int) $user->id) {
            return true;
        }
        $cid = trim((string) $user->username);
        if ($cid !== '' && trim((string) $this->borrower_cid) === $cid) {
            return true;
        }

        return false;
    }

    public function effectivePrincipal(): float
    {
        return round((float) ($this->approved_amount ?? $this->requested_amount), 2);
    }

    public function effectiveTotalPayable(): float
    {
        $base = (float) $this->total_payable > 0
            ? (float) $this->total_payable
            : ($this->effectivePrincipal() + (float) $this->interest_amount);

        return max(0.0, round($base - (float) ($this->interest_discount ?? 0), 2));
    }

    public function remainingBalance(): float
    {
        if (in_array($this->status, [self::STATUS_REJECTED, self::STATUS_CANCELLED, self::STATUS_RETURNED], true)) {
            return 0.0;
        }

        return max(0.0, round($this->effectiveTotalPayable() - (float) $this->returned_amount, 2));
    }

    public function unmaturedInterest(): float
    {
        $today = now()->startOfDay();
        $rows = $this->relationLoaded('installmentRows')
            ? $this->installmentRows
            : $this->installmentRows()->get();

        $sum = 0.0;
        foreach ($rows as $row) {
            if (in_array($row->status, [WelfareLoanInstallment::STATUS_PENDING, WelfareLoanInstallment::STATUS_PARTIAL], true)
                && $row->due_date && $row->due_date->gt($today)) {
                $ratio = (float) $row->total_due > 0
                    ? ($row->remainingAmount() / (float) $row->total_due)
                    : 0;
                $sum += round((float) $row->interest_due * $ratio, 2);
            }
        }

        return round($sum, 2);
    }

    public function nextUnpaidInstallment(): ?WelfareLoanInstallment
    {
        $rows = $this->relationLoaded('installmentRows')
            ? $this->installmentRows
            : $this->installmentRows()->get();

        return $rows->first(fn (WelfareLoanInstallment $r) => in_array($r->status, [
            WelfareLoanInstallment::STATUS_PENDING,
            WelfareLoanInstallment::STATUS_PARTIAL,
        ], true));
    }

    public function isOverdue(): bool
    {
        if (!in_array($this->status, [self::STATUS_BORROWED, self::STATUS_PARTIAL], true)) {
            return false;
        }

        $rows = $this->relationLoaded('installmentRows')
            ? $this->installmentRows
            : $this->installmentRows()->get();

        if ($rows->isNotEmpty()) {
            return $rows->contains(fn (WelfareLoanInstallment $r) => $r->isOverdue());
        }

        return $this->due_date !== null && $this->due_date->lt(now()->startOfDay());
    }

    public static function suggestFirstDueDate(?string $baseDate = null, int $dueDay = 25): string
    {
        $dt = $baseDate ? \Carbon\Carbon::parse($baseDate) : now();
        $nextMonth = $dt->copy()->startOfMonth()->addMonth();
        $day = $dueDay >= 31 ? $nextMonth->daysInMonth : min(max(1, $dueDay), $nextMonth->daysInMonth);

        return $nextMonth->day($day)->toDateString();
    }

    /**
     * Generate per-installment repayment schedule rows for this loan.
     */
    public function generateInstallmentSchedule(string $firstDueDate, int $dueDay = 25): void
    {
        $count = max(1, (int) $this->installments);
        $principal = $this->effectivePrincipal();
        $interest = round((float) $this->interest_amount, 2);

        $this->installmentRows()->delete();

        $basePrincipal = floor(($principal / $count) * 100) / 100;
        // ดอกเบี้ยแบบชำระงวดสุดท้าย: งวดอื่นไม่มีดอกเบี้ย ส่วนต่างทั้งหมดไปอยู่งวดสุดท้าย
        $baseInterest = $this->isFixedLastInterest() ? 0.0 : floor(($interest / $count) * 100) / 100;

        // ดอกเบี้ยแบบเฉลี่ยทุกงวด: ยอดชำระเท่ากันทุกงวด (เช่น 10,200/6 = 1,700) งวดสุดท้ายรับเศษ
        if ($this->isFixedEvenInterest()) {
            $baseInterest = round($interest / $count, 2);
            $basePrincipal = round((($principal + $interest) / $count) - $baseInterest, 2);
        }

        $firstCarbon = \Carbon\Carbon::parse($firstDueDate);
        $lastDueDate = $firstDueDate;

        $accPrincipal = 0.0;
        $accInterest = 0.0;

        for ($i = 1; $i <= $count; $i++) {
            if ($i === 1) {
                $due = $firstCarbon->copy();
            } else {
                $monthBase = $firstCarbon->copy()->startOfMonth()->addMonths($i - 1);
                $targetDay = $dueDay >= 31
                    ? $monthBase->daysInMonth
                    : min(max(1, $dueDay), $monthBase->daysInMonth);
                $due = $monthBase->day($targetDay);
            }

            if ($i < $count) {
                $p = round($basePrincipal, 2);
                $int = round($baseInterest, 2);
                $accPrincipal = round($accPrincipal + $p, 2);
                $accInterest = round($accInterest + $int, 2);
            } else {
                $p = round($principal - $accPrincipal, 2);
                $int = round($interest - $accInterest, 2);
            }

            WelfareLoanInstallment::create([
                'loan_id'        => $this->id,
                'installment_no' => $i,
                'due_date'       => $due->toDateString(),
                'principal_due'  => $p,
                'interest_due'   => $int,
                'total_due'      => round($p + $int, 2),
                'paid_amount'    => 0,
                'status'         => WelfareLoanInstallment::STATUS_PENDING,
            ]);

            $lastDueDate = $due->toDateString();
        }

        $this->update([
            'first_due_date' => $firstDueDate,
            'due_date'       => $lastDueDate,
        ]);
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'เกินกำหนดคืน';
        }

        return match ($this->status) {
            self::STATUS_PENDING   => 'รอพิจารณา',
            self::STATUS_APPROVED  => 'อนุมัติแล้ว (รอจ่าย)',
            self::STATUS_BORROWED  => 'กำลังยืม',
            self::STATUS_PARTIAL   => 'คืนบางส่วน',
            self::STATUS_RETURNED  => 'คืนครบแล้ว',
            self::STATUS_REJECTED  => 'ไม่อนุมัติ',
            self::STATUS_CANCELLED => 'ยกเลิก',
            default                => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        if ($this->isOverdue()) {
            return 'bg-danger text-white';
        }

        return match ($this->status) {
            self::STATUS_PENDING   => 'bg-warning text-dark',
            self::STATUS_APPROVED  => 'bg-info text-dark',
            self::STATUS_BORROWED  => 'bg-primary text-white',
            self::STATUS_PARTIAL   => 'bg-indigo text-white',
            self::STATUS_RETURNED  => 'bg-success text-white',
            self::STATUS_REJECTED  => 'bg-danger bg-opacity-75 text-white',
            self::STATUS_CANCELLED => 'bg-secondary text-white',
            default                => 'bg-secondary text-white',
        };
    }

    /** ดอกเบี้ยเป็นจำนวนเงินตายตัว (ตามแผนเงินยืม) และเก็บทั้งหมดในงวดสุดท้าย */
    public const INTEREST_FIXED_LAST = 'fixed_amount_last';

    /** transfer_group ของรายการโอนดอกเบี้ยตอนชำระครบ: LINT-{loan_id}-{เวลา} */
    public const INTEREST_TRANSFER_PREFIX = 'LINT-';

    /** ดอกเบี้ยที่รับมาแล้วและสะสมอยู่ในสมุดเงินยืม (ทั้งที่โอนแล้วและยังไม่โอน) */
    public function interestAccrued(): float
    {
        $catId = WelfareCategory::getSystemCategory(WelfareCategory::CODE_LOAN_REPAYMENT)?->id;
        $rows = $this->relationLoaded('transactions')
            ? $this->transactions->where('tx_type', 'income')->where('category_id', $catId)
            : $this->transactions()->where('tx_type', 'income')->where('category_id', $catId)->get();

        return round((float) $rows->sum('interest_part'), 2);
    }

    /** ดอกเบี้ยที่โอนไปบัญชีรับดอกเบี้ยแล้ว */
    public function interestTransferred(): float
    {
        return round((float) WelfareTransaction::where('tx_type', 'income')
            ->where('transfer_group', 'like', self::INTEREST_TRANSFER_PREFIX . $this->id . '-%')
            ->sum('amount'), 2);
    }

    public function interestPendingTransfer(): float
    {
        return max(0.0, round($this->interestAccrued() - $this->interestTransferred(), 2));
    }

    /**
     * สถานะการโอนดอกเบี้ย: null = ไม่มีดอกเบี้ยให้โอน
     * @return array{label:string,class:string}|null
     */
    public function interestTransferStatus(): ?array
    {
        if (!$this->has_interest || (float) $this->interest_amount <= 0) {
            return null;
        }
        $accrued = $this->interestAccrued();
        $transferred = $this->interestTransferred();
        if ($transferred > 0.005) {
            return ['label' => 'โอนดอกเบี้ยแล้ว ' . number_format($transferred, 2), 'class' => 'bg-success bg-opacity-10 text-success border-success'];
        }
        if (in_array($this->status, [self::STATUS_BORROWED, self::STATUS_PARTIAL], true)) {
            return ['label' => 'ดอกเบี้ยยังไม่โอน ' . number_format($accrued, 2) . ' / ' . number_format((float) $this->interest_amount - (float) $this->interest_discount, 2),
                    'class' => 'bg-warning bg-opacity-10 text-warning-emphasis border-warning'];
        }

        return null;
    }

    public function isFixedLastInterest(): bool
    {
        return $this->interest_type === self::INTEREST_FIXED_LAST;
    }

    /** ดอกเบี้ยเป็นจำนวนเงินตายตัว เฉลี่ยเท่ากันทุกงวด (ยอดชำระเท่ากันทุกงวด) */
    public const INTEREST_FIXED_EVEN = 'fixed_amount_even';

    public function isFixedEvenInterest(): bool
    {
        return $this->interest_type === self::INTEREST_FIXED_EVEN;
    }

    public static function isFixedAmountType(?string $type): bool
    {
        return in_array($type, [self::INTEREST_FIXED_LAST, self::INTEREST_FIXED_EVEN], true);
    }

    /** ข้อความสรุปเงื่อนไขดอกเบี้ยสั้น ๆ สำหรับแสดงในตาราง/เอกสาร */
    public function interestSummary(): string
    {
        if (!$this->has_interest || (float) $this->interest_amount <= 0) {
            return 'ปลอดดอกเบี้ย';
        }
        if ($this->isFixedLastInterest()) {
            return 'ดอก ' . number_format((float) $this->interest_amount, 2) . ' บ. (ชำระงวดสุดท้าย)';
        }
        if ($this->isFixedEvenInterest()) {
            return 'ดอก ' . number_format((float) $this->interest_amount, 2) . ' บ. (เฉลี่ยทุกงวด)';
        }

        return 'ดอก ' . number_format((float) $this->interest_rate, 2) . '%';
    }

    public static function interestTypeLabel(?string $type): string
    {
        return match ($type) {
            self::INTEREST_FIXED_LAST => 'ดอกเบี้ยคงที่ ชำระงวดสุดท้าย',
            self::INTEREST_FIXED_EVEN => 'ดอกเบี้ยคงที่ เฉลี่ยทุกงวด',
            'flat_per_month' => 'ร้อยละต่อเดือน (Flat Rate)',
            'flat_per_year'  => 'ร้อยละต่อปี (Flat Rate)',
            'flat_fixed'     => 'ร้อยละคงที่ต่อสัญญา',
            default          => 'ไม่มีดอกเบี้ย',
        };
    }

    /**
     * Calculate interest, total payable, and installment amount.
     */
    public static function calculateInterest(
        float $principal,
        bool $hasInterest,
        string $interestType = 'none',
        float $rate = 0.0,
        int $installments = 1,
        float $fixedInterestAmount = 0.0
    ): array {
        $principal = max(0.0, round($principal, 2));
        $installments = max(1, $installments);
        $rate = max(0.0, $rate);

        // ดอกเบี้ยจำนวนตายตัว ชำระงวดสุดท้าย: ยอดต่องวด = เงินต้น/งวด (งวดสุดท้ายบวกดอกเบี้ย)
        if ($hasInterest && self::isFixedAmountType($interestType) && $fixedInterestAmount > 0) {
            $interest = round($fixedInterestAmount, 2);
            $even = $interestType === self::INTEREST_FIXED_EVEN;

            return [
                'has_interest'       => true,
                'interest_type'      => $interestType,
                'interest_rate'      => 0.0,
                'installments'       => $installments,
                'interest_amount'    => $interest,
                'total_payable'      => round($principal + $interest, 2),
                'installment_amount' => round(($even ? $principal + $interest : $principal) / $installments, 2),
            ];
        }

        if (!$hasInterest || $interestType === 'none' || self::isFixedAmountType($interestType) || $rate <= 0) {
            $total = $principal;
            $perInstallment = round($total / $installments, 2);

            return [
                'has_interest'       => false,
                'interest_type'      => 'none',
                'interest_rate'      => 0.0,
                'installments'       => $installments,
                'interest_amount'    => 0.0,
                'total_payable'      => $total,
                'installment_amount' => $perInstallment,
            ];
        }

        $interest = match ($interestType) {
            'flat_per_month' => round($principal * ($rate / 100) * $installments, 2),
            'flat_per_year'  => round($principal * ($rate / 100) * ($installments / 12), 2),
            'flat_fixed'     => round($principal * ($rate / 100), 2),
            default          => 0.0,
        };

        $total = round($principal + $interest, 2);
        $perInstallment = round($total / $installments, 2);

        return [
            'has_interest'       => true,
            'interest_type'      => $interestType,
            'interest_rate'      => $rate,
            'installments'       => $installments,
            'interest_amount'    => $interest,
            'total_payable'      => $total,
            'installment_amount' => $perInstallment,
        ];
    }

    /**
     * Generate running loan number by Thai fiscal year, e.g. WLF-69-001.
     */
    public static function generateLoanNo(?string $loanDate = null): string
    {
        $ts = $loanDate ? strtotime($loanDate) : time();
        $m = (int) date('m', $ts);
        $y = (int) date('Y', $ts);
        $fiscalYearBE = $m >= 10 ? ($y + 544) : ($y + 543);
        $shortYear = substr((string) $fiscalYearBE, -2);
        $prefix = "WLF-{$shortYear}-";

        $lastNo = static::where('loan_no', 'like', $prefix . '%')
            ->orderByDesc('loan_no')
            ->value('loan_no');

        $seq = 1;
        if ($lastNo && preg_match('/-(\d+)$/', $lastNo, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Convert numeric Thai Baht amount into official Thai text.
     */
    public static function bahtText(float $amount): string
    {
        $amount = round(abs($amount), 2);
        $formatted = number_format($amount, 2, '.', '');
        [$intPart, $satangPart] = explode('.', $formatted);

        $intVal = (int) $intPart;
        $satangVal = (int) $satangPart;

        if ($intVal === 0 && $satangVal === 0) {
            return 'ศูนย์บาทถ้วน';
        }

        $result = '';
        if ($intVal > 0) {
            $result .= self::thaiNumberToWords($intPart) . 'บาท';
        }

        if ($satangVal === 0) {
            $result .= 'ถ้วน';
        } else {
            $result .= self::thaiNumberToWords((string) $satangVal) . 'สตางค์';
        }

        return $result;
    }

    private static function thaiNumberToWords(string $numberStr): string
    {
        $digits = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        $positions = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

        $numberStr = ltrim($numberStr, '0');
        if ($numberStr === '') {
            return 'ศูนย์';
        }

        $chunks = [];
        while (strlen($numberStr) > 6) {
            $chunks[] = substr($numberStr, -6);
            $numberStr = substr($numberStr, 0, -6);
        }
        $chunks[] = $numberStr;
        $chunks = array_reverse($chunks);

        $text = '';
        $chunkCount = count($chunks);

        foreach ($chunks as $idx => $chunk) {
            $chunk = ltrim($chunk, '0');
            if ($chunk === '') {
                continue;
            }

            $len = strlen($chunk);
            $chunkText = '';
            for ($i = 0; $i < $len; $i++) {
                $d = (int) $chunk[$i];
                $pos = $len - $i - 1;
                if ($d === 0) {
                    continue;
                }

                if ($pos === 1 && $d === 1) {
                    $chunkText .= 'สิบ';
                } elseif ($pos === 1 && $d === 2) {
                    $chunkText .= 'ยี่สิบ';
                } elseif ($pos === 0 && $d === 1 && $len > 1) {
                    $chunkText .= 'เอ็ด';
                } else {
                    $chunkText .= $digits[$d] . $positions[$pos];
                }
            }

            $text .= $chunkText;
            if ($idx < $chunkCount - 1) {
                $text .= 'ล้าน';
            }
        }

        return $text;
    }
}
