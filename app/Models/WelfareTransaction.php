<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WelfareTransaction extends Model
{
    use SoftDeletes;

    protected $table = 'welfare_transactions';

    /** ฟิลด์ที่เก็บลงประวัติการแก้ไข/ลบ */
    public const AUDITED_FIELDS = [
        'account_id', 'category_id', 'loan_id', 'claim_id', 'transfer_group', 'counterpart_account_id',
        'tx_date', 'tx_time', 'tx_type', 'amount', 'title', 'ref_no', 'note',
    ];

    protected static function booted(): void
    {
        // บันทึกประวัติอัตโนมัติทุกครั้งที่แก้ไข / ลบ / กู้คืน ผ่าน Eloquent
        // (ห้ามใช้ mass update/delete ผ่าน query builder กับตารางนี้ เพราะจะข้าม event เหล่านี้)
        static::updated(function (self $tx) {
            $changed = array_intersect(array_keys($tx->getChanges()), self::AUDITED_FIELDS);
            if (empty($changed)) {
                return;
            }
            $old = [];
            $new = [];
            foreach ($changed as $field) {
                $old[$field] = self::auditValue($tx->getRawOriginal($field));
                $new[$field] = self::auditValue($tx->getAttributes()[$field] ?? null);
            }
            self::writeLog($tx, WelfareTransactionLog::ACTION_UPDATE, $old, $new);
        });

        static::deleted(function (self $tx) {
            self::writeLog($tx, WelfareTransactionLog::ACTION_DELETE, $tx->auditSnapshot(), null);
        });

        static::restored(function (self $tx) {
            self::writeLog($tx, WelfareTransactionLog::ACTION_RESTORE, null, $tx->auditSnapshot());
        });
    }

    private static function writeLog(self $tx, string $action, ?array $old, ?array $new): void
    {
        WelfareTransactionLog::create([
            'transaction_id' => $tx->id,
            'action'         => $action,
            'old_values'     => $old,
            'new_values'     => $new,
            'user_id'        => auth()->id(),
        ]);
    }

    private static function auditValue($value)
    {
        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
    }

    public function auditSnapshot(): array
    {
        $snapshot = [];
        foreach (self::AUDITED_FIELDS as $field) {
            $snapshot[$field] = self::auditValue($this->getAttributes()[$field] ?? null);
        }

        return $snapshot;
    }

    /** รายการที่ระบบสร้างจากใบยืม / ใบเบิก / การโอน (ต้องจัดการผ่านเมนูต้นทาง) */
    public function isSystemLinked(): bool
    {
        return $this->loan_id !== null || $this->claim_id !== null || $this->transfer_group !== null;
    }

    protected $fillable = [
        'account_id',
        'category_id',
        'loan_id',
        'claim_id',
        'transfer_group',
        'counterpart_account_id',
        'tx_date',
        'tx_time',
        'tx_type',
        'amount',
        'principal_amount',
        'interest_part',
        'installment_no',
        'repayment_batch',
        'title',
        'ref_no',
        'note',
        'created_by',
    ];

    protected $casts = [
        'tx_date'          => 'date',
        'amount'           => 'decimal:2',
        'principal_amount' => 'decimal:2',
        'interest_part'    => 'decimal:2',
        'installment_no'   => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(WelfareAccount::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WelfareCategory::class, 'category_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(WelfareLoan::class, 'loan_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(WelfareClaim::class, 'claim_id');
    }

    public function counterpartAccount(): BelongsTo
    {
        return $this->belongsTo(WelfareAccount::class, 'counterpart_account_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WelfareTransactionLog::class, 'transaction_id')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
