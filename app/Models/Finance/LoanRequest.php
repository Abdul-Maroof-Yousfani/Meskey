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
        'loan_type',
        'loan_amount',
        'loan_date',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'loan_date' => 'date',
        'loan_amount' => 'decimal:2',
    ];

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function getLoanTypeLabelAttribute(): string
    {
        return LoanSettlement::LOAN_TYPES[$this->loan_type] ?? '-';
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
