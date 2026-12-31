<?php

namespace App\Models\Finance;

use App\Models\Master\Account\Account;
use App\Models\Master\MasterBank;
use Illuminate\Database\Eloquent\Model;

// Bank of a loan type with the accounts its loans are posted to
class LoanTypeBank extends Model
{
    protected $table = 'loan_type_banks';

    protected $fillable = [
        'loan_type_id',
        'master_bank_id',
        'liability_account_id',
        'markup_account_id',
    ];

    /**
     * Accounts already attached to other loan types, they cannot be used again.
     * Accounts saved on the given (edited) type stay allowed for it.
     *
     * @param  string  $field  liability_account_id or markup_account_id
     */
    public static function takenAccountIds(string $field, ?LoanType $loanType = null): array
    {
        $own = $loanType ? $loanType->banks->pluck($field)->filter()->all() : [];

        return static::whereNotNull($field)->whereNotIn($field, $own)->distinct()->pluck($field)->all();
    }

    public function loanType()
    {
        return $this->belongsTo(LoanType::class, 'loan_type_id');
    }

    public function masterBank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function liabilityAccount()
    {
        return $this->belongsTo(Account::class, 'liability_account_id');
    }

    public function markupAccount()
    {
        return $this->belongsTo(Account::class, 'markup_account_id');
    }
}
