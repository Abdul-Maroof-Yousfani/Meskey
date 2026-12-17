<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use Illuminate\Database\Eloquent\Model;

class BankLoanLimit extends Model
{
    protected $table = 'bank_loan_limits';

    protected $fillable = [
        'company_id',
        'master_bank_id',
        'limit_amount',
        'created_by',
    ];

    protected $casts = [
        'limit_amount' => 'decimal:2',
    ];

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Loan currently taken / in pipeline from a bank:
     * - requests not yet disbursed (full requested amount)
     * - disbursements: remaining balance, capped at principal
     */
    public static function usedAmount($companyId, $bankId, $exceptRequestId = null): float
    {
        $pending = LoanRequest::where('company_id', $companyId)
            ->where('master_bank_id', $bankId)
            ->whereNotIn('id', LoanSettlement::whereNotNull('loan_request_id')->select('loan_request_id'))
            ->when($exceptRequestId, fn ($q) => $q->where('id', '!=', $exceptRequestId))
            ->sum('loan_amount');

        $outstanding = LoanSettlement::where('company_id', $companyId)
            ->where('master_bank_id', $bankId)
            ->withSum('repayments as paid', 'amount')
            ->get()
            ->sum(fn ($d) => max(0, min((float) $d->loan_amount, $d->total_payable - (float) $d->paid)));

        return round((float) $pending + $outstanding, 2);
    }

    public static function limitFor($companyId, $bankId): ?float
    {
        $limit = static::where('company_id', $companyId)->where('master_bank_id', $bankId)->value('limit_amount');
        return $limit === null ? null : (float) $limit;
    }
}
