<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ประวัติการแก้ไข / ลบ / กู้คืน รายการในสมุดบัญชีสวัสดิการ (บันทึกอัตโนมัติจาก WelfareTransaction)
 */
class WelfareTransactionLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTION_UPDATE  = 'update';
    public const ACTION_DELETE  = 'delete';
    public const ACTION_RESTORE = 'restore';

    protected $table = 'welfare_transaction_logs';

    protected $fillable = [
        'transaction_id',
        'action',
        'old_values',
        'new_values',
        'user_id',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(WelfareTransaction::class, 'transaction_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_DELETE  => 'ลบ',
            self::ACTION_RESTORE => 'กู้คืน',
            default              => 'แก้ไข',
        };
    }
}
