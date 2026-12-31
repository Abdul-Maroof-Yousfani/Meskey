<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use Illuminate\Database\Eloquent\Model;

class LoanRequest extends Model
{
    protected $table = 'loan_requests';

    protected $fillable = [
        'company_id',
        'request_date',
        'master_bank_id',
        'loan_type_id',
        'loan_amount_usd',
        'conversion_rate',
        'loan_amount',
        'loan_date',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'loan_date' => 'date',
        'loan_amount' => 'decimal:2',
        'loan_amount_usd' => 'decimal:2',
        'conversion_rate' => 'decimal:4',
    ];

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function disbursements()
    {
        return $this->hasMany(LoanSettlement::class, 'loan_request_id');
    }

    // Total disbursed against this request, optionally leaving out one disbursement (when editing it)
    public function disbursedAmount($exceptDisbursementId = null): float
    {
        return round((float) $this->disbursements()
            ->when($exceptDisbursementId, fn ($q) => $q->where('id', '!=', $exceptDisbursementId))
            ->sum('loan_amount'), 2);
    }

    public function loanType()
    {
        return $this->belongsTo(LoanType::class, 'loan_type_id');
    }

    public function getLoanTypeLabelAttribute(): string
    {
        return $this->loanType->name ?? '-';
    }

    // Short name for lists
    public function getLoanTypeShortAttribute(): string
    {
        return $this->loanType ? ($this->loanType->short_name ?: $this->loanType->name) : '-';
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
