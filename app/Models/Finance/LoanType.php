<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

// Loan types (EFS, LTFF, Running Finance, ...) used on loan requests and disbursements
class LoanType extends Model
{
    protected $table = 'loan_types';

    // Where a loan of this type is closed
    public const CLOSES_ON_SETTLEMENT = 'settlement';
    public const CLOSES_ON_SBP = 'sbp_documentation';

    public const CLOSES_ON = [
        self::CLOSES_ON_SETTLEMENT => 'After Settlement',
        self::CLOSES_ON_SBP => 'After SBP Documentation',
    ];

    protected $fillable = [
        'company_id',
        'name',
        'short_name',
        'description',
        'closes_on',
        'status',
    ];

    public function getClosesOnLabelAttribute(): string
    {
        return self::CLOSES_ON[$this->closes_on] ?? self::CLOSES_ON[self::CLOSES_ON_SETTLEMENT];
    }

    // Loans of this type need SBP documentation before they are closed
    public function requiresSbpDocumentation(): bool
    {
        return $this->closes_on === self::CLOSES_ON_SBP;
    }

    public function loanRequests()
    {
        return $this->hasMany(LoanRequest::class, 'loan_type_id');
    }

    public function disbursements()
    {
        return $this->hasMany(LoanSettlement::class, 'loan_type_id');
    }

    // Active types of the company, plus the one already selected (when editing)
    public static function options($companyId, $currentId = null)
    {
        return static::where('company_id', $companyId)
            ->where(fn ($q) => $q->where('status', 'active')->when($currentId, fn ($q) => $q->orWhere('id', $currentId)))
            ->orderBy('name')
            ->get();
    }
}
