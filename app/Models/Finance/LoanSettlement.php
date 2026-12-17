<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class LoanSettlement extends Model
{
    protected $table = 'loan_settlements';

    public const LOAN_TYPES = [
        'efs_part_1' => 'EFS Part I (Transaction Based)',
        'efs_part_2' => 'EFS Part II (Performance Based)',
        'ltff' => 'LTFF (Long Term Financing Facility)',
        'fe_25' => 'FE-25 Export Finance',
        'fapc' => 'FAPC (Finance Against Packing Credit)',
        'fafb' => 'FAFB (Finance Against Foreign Bills)',
        'running_finance' => 'Running Finance',
        'cash_finance' => 'Cash Finance',
        'term_finance' => 'Term Finance',
        'other' => 'Other',
    ];

    protected $fillable = [
        'company_id',
        'loan_request_id',
        'master_bank_id',
        'loan_type',
        'loan_amount',
        'disbursement_date',
        'maturity_date',
        'markup_rate',
        'days',
        'interest_amount',
        'created_by',
    ];

    protected $casts = [
        'disbursement_date' => 'date',
        'maturity_date' => 'date',
        'loan_amount' => 'decimal:2',
        'markup_rate' => 'decimal:4',
        'interest_amount' => 'decimal:2',
    ];

    public function loanRequest()
    {
        return $this->belongsTo(LoanRequest::class, 'loan_request_id');
    }

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class, 'loan_settlement_id');
    }

    public function getLoanTypeLabelAttribute(): string
    {
        return self::LOAN_TYPES[$this->loan_type] ?? '-';
    }

    public function getTotalPayableAttribute(): float
    {
        return round((float) $this->loan_amount + (float) $this->interest_amount, 2);
    }

    // Total settled so far, optionally leaving out one repayment (when editing it)
    public function paidAmount($exceptRepaymentId = null): float
    {
        return round((float) $this->repayments()
            ->when($exceptRepaymentId, fn ($q) => $q->where('id', '!=', $exceptRepaymentId))
            ->sum('amount'), 2);
    }

    /**
     * Annual markup = principal x rate%. Per day = annual markup / 365. Interest = per day x days.
     */
    public static function calculate(float $principal, float $annualRate, string $from, string $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $days = $end->gt($start) ? (int) abs($start->diffInDays($end)) : 0;

        $annualMarkup = $principal * $annualRate / 100;
        $perDay = $annualMarkup / 365;

        return [
            'days' => $days,
            'interest_amount' => round($perDay * $days, 2),
            'annual_markup' => round($annualMarkup, 2),
            'per_day' => $perDay,
        ];
    }
}
