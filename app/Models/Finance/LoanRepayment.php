<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

// Settlement payment against a loan disbursement
class LoanRepayment extends Model
{
    protected $table = 'loan_repayments';

    protected $fillable = [
        'company_id',
        'loan_settlement_id',
        'bank_account_id',
        'payment_date',
        'amount',
        'conversion_rate',
        'amount_usd',
        'includes_interest',
        'interest_amount',
        'principal_amount',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:5',
        'conversion_rate' => 'decimal:4',
        'amount_usd' => 'decimal:5',
        'includes_interest' => 'boolean',
        'interest_amount' => 'decimal:5',
        'principal_amount' => 'decimal:5',
    ];

    // USD covered by a PKR payment at the given rate, null when the rate is missing
    public static function toUsd($amount, $rate): ?float
    {
        return is_numeric($amount) && is_numeric($rate) && $rate > 0 ? round($amount / $rate, LoanSettlement::DECIMALS) : null;
    }

    public function disbursement()
    {
        return $this->belongsTo(LoanSettlement::class, 'loan_settlement_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(\App\Models\Export\Bank::class, 'bank_account_id');
    }

    // Voucher no used for this settlement's ledger rows
    public function getVoucherNoAttribute(): string
    {
        return 'LST-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
