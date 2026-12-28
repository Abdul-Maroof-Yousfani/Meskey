<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Model;

class BankLoanLimit extends Model
{
    use Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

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

    public function securities()
    {
        return $this->hasMany(BankLoanLimitSecurity::class, 'bank_loan_limit_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Loan currently taken / in pipeline from a bank:
     * - requests: part not yet disbursed (requested - disbursed)
     * - disbursements: principal still outstanding (interest excluded)
     */
    public static function usedAmount($companyId, $bankId, $exceptRequestId = null): float
    {
        $pending = LoanRequest::where('company_id', $companyId)
            ->where('master_bank_id', $bankId)
            ->when($exceptRequestId, fn ($q) => $q->where('id', '!=', $exceptRequestId))
            ->withSum('disbursements as disbursed', 'loan_amount')
            ->get()
            ->sum(fn ($r) => max(0, (float) $r->loan_amount - (float) $r->disbursed));

        $outstanding = LoanSettlement::where('company_id', $companyId)
            ->where('master_bank_id', $bankId)
            ->with('repayments')
            ->get()
            ->sum(fn ($d) => max(0, (float) $d->buildSchedule($d->repayments)['principal_outstanding']));

        return round((float) $pending + $outstanding, 2);
    }

    public static function limitFor($companyId, $bankId): ?float
    {
        $limit = static::where('company_id', $companyId)->where('master_bank_id', $bankId)->value('limit_amount');
        return $limit === null ? null : (float) $limit;
    }
}
