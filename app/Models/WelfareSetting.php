<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WelfareSetting extends Model
{
    protected $table = 'welfare_settings';

    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    public static function defaults(): array
    {
        return [
            'hospital_name' => 'โรงพยาบาลหัวตะพาน',
            'document_title' => 'ใบคำขอและสัญญายืมเงินสวัสดิการ',
            'claim_document_title' => 'ใบขอเบิกเงินสวัสดิการโรงพยาบาล',
            'director_name' => '',
            'director_position' => 'ผู้อำนวยการโรงพยาบาล',
            'loan_terms' => "1. ข้าพเจ้ายินยอมส่งคืนเงินยืมสวัสดิการตามจำนวนและกำหนดเวลาที่ระบุไว้ในสัญญานี้\n2. หากไม่สามารถส่งคืนได้ตามกำหนด ข้าพเจ้ายินยอมให้โรงพยาบาลหักจากเงินเดือนหรือค่าตอบแทนเพื่อชดใช้หนี้คงค้าง\n3. เงินยืมนี้ใช้เพื่อวัตถุประสงค์ที่ระบุไว้ข้างต้นตามระเบียบสวัสดิการโรงพยาบาล",
            'enable_interest' => '0',
            'interest_type' => 'flat_per_month',
            'default_interest_rate' => '0.50',
            'default_installments' => '1',
            'max_installments' => '12',
            'installment_due_day' => '25',
            'enable_moph_alert' => '1',
            'notify_book_movement' => '1',
            'due_remind_days' => '3',
            'overdue_repeat_days' => '3',
            'require_loan_plan' => '0',
            'require_loan_queue' => '1',
            // แผนเงินยืมตามระเบียบ รพ. (วงเงิน / จำนวนงวด / ดอกเบี้ยตายตัว ชำระงวดสุดท้าย)
            'loan_plans' => json_encode([
                ['id' => 'p4000', 'name' => 'วงเงิน 4,000 บาท ผ่อน 5 เดือน', 'amount' => 4000, 'installments' => 5, 'interest_amount' => 100, 'active' => true],
                ['id' => 'p10000', 'name' => 'วงเงิน 10,000 บาท ผ่อน 6 เดือน', 'amount' => 10000, 'installments' => 6, 'interest_amount' => 200, 'interest_timing' => 'even', 'active' => true],
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * รายการแผนเงินยืมทั้งหมด (รวมที่ปิดใช้งาน)
     * @return array<int, array{id:string,name:string,amount:float,installments:int,interest_amount:float,active:bool}>
     */
    public static function loanPlans(bool $activeOnly = false): array
    {
        $plans = json_decode((string) static::getValue('loan_plans'), true);
        if (!is_array($plans)) {
            $plans = [];
        }

        $plans = array_values(array_filter(array_map(fn ($p) => is_array($p) && !empty($p['id']) ? [
            'id'              => (string) $p['id'],
            'name'            => (string) ($p['name'] ?? ''),
            'amount'          => round((float) ($p['amount'] ?? 0), 2),
            'installments'    => max(1, (int) ($p['installments'] ?? 1)),
            'interest_amount' => round((float) ($p['interest_amount'] ?? 0), 2),
            // last = ดอกเบี้ยชำระงวดสุดท้าย · even = เฉลี่ยทุกงวด (ยอดชำระเท่ากันทุกงวด)
            'interest_timing' => ($p['interest_timing'] ?? 'last') === 'even' ? 'even' : 'last',
            'active'          => (bool) ($p['active'] ?? true),
        ] : null, $plans)));

        return $activeOnly ? array_values(array_filter($plans, fn ($p) => $p['active'])) : $plans;
    }

    public static function findLoanPlan(?string $id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }
        foreach (static::loanPlans(true) as $plan) {
            if ($plan['id'] === $id) {
                return $plan;
            }
        }

        return null;
    }

    public static function allMap(): array
    {
        $defaults = static::defaults();
        $rows = static::pluck('setting_value', 'setting_key')->toArray();

        return array_merge($defaults, $rows);
    }

    public static function getValue(string $key, $default = null)
    {
        $defaults = static::defaults();
        $row = static::where('setting_key', $key)->first();

        if ($row !== null) {
            return $row->setting_value;
        }

        return $default ?? ($defaults[$key] ?? null);
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value !== null ? (string) $value : '']
        );
    }

    public static function saveMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            static::setValue($key, $value);
        }
    }
}
