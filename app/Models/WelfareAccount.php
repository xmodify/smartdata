<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WelfareAccount extends Model
{
    protected $table = 'welfare_accounts';

    public const SCOPE_GENERAL = 'general';
    public const SCOPE_LOAN    = 'loan';
    public const SCOPE_CASH    = 'cash';

    protected $fillable = [
        'bank_name',
        'account_name',
        'account_no',
        'account_scope',
        'opening_balance',
        'opening_date',
        'is_default',
        'active',
        'note',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'opening_date'    => 'date',
        'is_default'      => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', 'Y');
    }

    public function scopeOfScope($query, string $scope)
    {
        return $query->where('account_scope', $scope);
    }

    public function scopeLabel(): string
    {
        return match ($this->account_scope) {
            self::SCOPE_LOAN => 'สมุดบัญชีเงินยืม',
            self::SCOPE_CASH => 'สมุดบัญชีเงินสด',
            default          => 'สมุดบัญชีรับ-จ่ายสวัสดิการ',
        };
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WelfareTransaction::class, 'account_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(WelfareLoan::class, 'account_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WelfareClaim::class, 'account_id');
    }

    public function getCurrentBalanceAttribute(): float
    {
        $income = (float) $this->transactions()->where('tx_type', 'income')->sum('amount');
        $expense = (float) $this->transactions()->where('tx_type', 'expense')->sum('amount');

        return round((float) $this->opening_balance + $income - $expense, 2);
    }

    public static function ensureDefaultAccount(string $scope = self::SCOPE_GENERAL): self
    {
        $account = static::where('active', 'Y')
            ->where('account_scope', $scope)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if ($account) {
            return $account;
        }

        $defaults = match ($scope) {
            self::SCOPE_LOAN => ['ธนาคารกรุงไทย', 'สมุดบัญชีเงินยืมสวัสดิการโรงพยาบาล'],
            self::SCOPE_CASH => ['เงินสดในมือ', 'สมุดบัญชีเงินสดสวัสดิการ'],
            default          => ['ธนาคารกรุงไทย', 'สมุดบัญชีรับ-จ่ายสวัสดิการโรงพยาบาล'],
        };

        return static::create([
            'bank_name'       => $defaults[0],
            'account_name'    => $defaults[1],
            'account_no'      => '',
            'account_scope'   => $scope,
            'opening_balance' => 0,
            'opening_date'    => now()->toDateString(),
            'is_default'      => true,
            'active'          => 'Y',
        ]);
    }

    public static function ensureBothDefaultAccounts(): void
    {
        static::ensureDefaultAccount(self::SCOPE_GENERAL);
        static::ensureDefaultAccount(self::SCOPE_LOAN);
        static::ensureDefaultAccount(self::SCOPE_CASH);
    }
}
