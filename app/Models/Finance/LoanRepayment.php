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
        'payment_date',
        'amount',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function disbursement()
    {
        return $this->belongsTo(LoanSettlement::class, 'loan_settlement_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
