<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WelfareCategory extends Model
{
    protected $table = 'welfare_categories';

    public const CODE_LOAN_DISBURSE  = 'loan_disburse';
    public const CODE_LOAN_REPAYMENT = 'loan_repayment';
    public const CODE_LOAN_INTEREST  = 'loan_interest';
    public const CODE_CLAIM_DISBURSE = 'claim_disburse';
    public const CODE_CLAIM_REFUNDABLE_OUT = 'claim_refundable_out';
    public const CODE_CLAIM_REFUNDABLE_IN  = 'claim_refundable_in';
    public const CODE_TRANSFER_IN    = 'transfer_in';
    public const CODE_TRANSFER_OUT   = 'transfer_out';

    protected $fillable = [
        'name',
        'type',
        'system_code',
        'sort_order',
        'active',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', 'Y');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WelfareTransaction::class, 'category_id');
    }

    public static function ensureDefaults(): void
    {
        $defaults = [
            ['name' => 'รับคืนเงินยืมสวัสดิการ', 'type' => 'income', 'system_code' => self::CODE_LOAN_REPAYMENT, 'sort_order' => 1],
            ['name' => 'รับโอนจากบัญชีอื่น', 'type' => 'income', 'system_code' => self::CODE_TRANSFER_IN, 'sort_order' => 2],
            ['name' => 'ดอกเบี้ยเงินยืมสวัสดิการ', 'type' => 'income', 'system_code' => self::CODE_LOAN_INTEREST, 'sort_order' => 2],
            ['name' => 'รับคืนเงินเบิกแบบต้องคืน', 'type' => 'income', 'system_code' => self::CODE_CLAIM_REFUNDABLE_IN, 'sort_order' => 2],
            ['name' => 'รายได้ร้านค้า/สวัสดิการ', 'type' => 'income', 'system_code' => null, 'sort_order' => 3],
            ['name' => 'เงินบริจาค/สมทบกองทุน', 'type' => 'income', 'system_code' => null, 'sort_order' => 3],
            ['name' => 'ดอกเบี้ยเงินฝากธนาคาร', 'type' => 'income', 'system_code' => null, 'sort_order' => 4],
            ['name' => 'รายรับอื่นๆ', 'type' => 'income', 'system_code' => null, 'sort_order' => 5],

            ['name' => 'จ่ายเงินยืมสวัสดิการ', 'type' => 'expense', 'system_code' => self::CODE_LOAN_DISBURSE, 'sort_order' => 11],
            ['name' => 'จ่ายเบิกเงินสวัสดิการเจ้าหน้าที่', 'type' => 'expense', 'system_code' => self::CODE_CLAIM_DISBURSE, 'sort_order' => 12],
            ['name' => 'จ่ายเบิกแบบต้องคืน', 'type' => 'expense', 'system_code' => self::CODE_CLAIM_REFUNDABLE_OUT, 'sort_order' => 12],
            ['name' => 'โอนออกไปยังบัญชีอื่น', 'type' => 'expense', 'system_code' => self::CODE_TRANSFER_OUT, 'sort_order' => 13],
            ['name' => 'สวัสดิการเยี่ยมไข้/คลอดบุตร/ฌาปนกิจ', 'type' => 'expense', 'system_code' => null, 'sort_order' => 14],
            ['name' => 'ค่าจัดกิจกรรม/ประชุม/งานเทศกาล', 'type' => 'expense', 'system_code' => null, 'sort_order' => 13],
            ['name' => 'ค่าใช้จ่ายสำนักงาน/ทั่วไป', 'type' => 'expense', 'system_code' => null, 'sort_order' => 14],
            ['name' => 'รายจ่ายอื่นๆ', 'type' => 'expense', 'system_code' => null, 'sort_order' => 15],
        ];

        $hasAny = static::count() > 0;

        foreach ($defaults as $row) {
            if ($row['system_code'] !== null) {
                static::firstOrCreate(
                    ['system_code' => $row['system_code']],
                    [
                        'name' => $row['name'],
                        'type' => $row['type'],
                        'sort_order' => $row['sort_order'],
                        'active' => 'Y',
                    ]
                );
            } elseif (!$hasAny) {
                static::create([
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'system_code' => null,
                    'sort_order' => $row['sort_order'],
                    'active' => 'Y',
                ]);
            }
        }
    }

    public static function getSystemCategory(string $systemCode): ?self
    {
        static::ensureDefaults();

        return static::where('system_code', $systemCode)->first();
    }
}
