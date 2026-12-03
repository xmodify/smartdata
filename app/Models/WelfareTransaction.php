<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareTransaction extends Model
{
    protected $table = 'welfare_transactions';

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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
