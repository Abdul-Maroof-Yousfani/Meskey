<?php

namespace App\Models\Finance;

use App\Models\Master\Account\Account;
use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

// Loan types (EFS, LTFF, Running Finance, ...) used on loan requests and disbursements
class LoanType extends Model
{
    use Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

    protected $table = 'loan_types';

    // Where a loan of this type is closed
    public const CLOSES_ON_SETTLEMENT = 'settlement';
    public const CLOSES_ON_SBP = 'sbp_documentation';

    public const CLOSES_ON = [
        self::CLOSES_ON_SETTLEMENT => 'After Settlement',
        self::CLOSES_ON_SBP => 'After SBP Documentation',
    ];

    // Currency the loans of this type are taken in
    public const CURRENCY_PKR = 'PKR';
    public const CURRENCY_USD = 'USD';

    public const CURRENCIES = [
        self::CURRENCY_PKR => 'PKR',
        self::CURRENCY_USD => 'USD',
    ];

    // Chart of accounts heads (hierarchy codes) the loan type accounts are picked from
    public const LIABILITY_HEAD_PATH = '2-13';
    public const MARKUP_HEAD_PATH = '5-14';

    protected $fillable = [
        'company_id',
        'name',
        'short_name',
        'description',
        'currency',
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

    // Banks of this type, each with its own liability and markup account
    public function banks()
    {
        return $this->hasMany(LoanTypeBank::class, 'loan_type_id')->orderBy('id');
    }

    // Banks with a loan of this type that is not closed yet: their row cannot be changed or removed
    public function activeLoanBankIds(): array
    {
        return $this->disbursements()->with('repayments', 'loanType')->get()
            ->filter(fn ($d) => $d->loanStatus($d->buildSchedule($d->repayments))['key'] !== 'closed')
            ->pluck('master_bank_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function liabilityAccountFor($bankId): ?Account
    {
        return $this->accountFor($bankId, 'liabilityAccount');
    }

    public function markupAccountFor($bankId): ?Account
    {
        return $this->accountFor($bankId, 'markupAccount');
    }

    // Null when not set, or when the account is no longer linked to that bank
    private function accountFor($bankId, string $relation): ?Account
    {
        $account = $this->banks->firstWhere('master_bank_id', $bankId)?->{$relation};

        return $account && $account->master_bank_id == $bankId ? $account : null;
    }

    public function loanRequests()
    {
        return $this->hasMany(LoanRequest::class, 'loan_type_id');
    }

    public function disbursements()
    {
        return $this->hasMany(LoanSettlement::class, 'loan_type_id');
    }

    // Validation: type must be linked to the bank; a record being edited may keep its saved bank and type
    public static function existsForBank($companyId, $bankId, ?Model $record = null)
    {
        $savedTypeId = $record && $record->master_bank_id == $bankId ? $record->loan_type_id : null;

        return Rule::exists('loan_types', 'id')->where(fn ($q) => $q
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->whereIn('id', fn ($q) => $q
                ->select('loan_type_id')->from('loan_type_banks')->where('master_bank_id', (int) $bankId))
                ->when($savedTypeId, fn ($q) => $q->orWhere('id', $savedTypeId))));
    }

    // Active types of the company, plus the one already selected (when editing)
    public static function options($companyId, $currentId = null)
    {
        return static::with('banks')
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('status', 'active')->when($currentId, fn ($q) => $q->orWhere('id', $currentId)))
            ->orderBy('name')
            ->get();
    }
}
