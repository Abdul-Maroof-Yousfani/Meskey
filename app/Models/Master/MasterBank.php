<?php

namespace App\Models\Master;

use App\Models\Master\Account\Account;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Registered banks (e.g. for loans). Bank accounts live in App\Models\Export\Bank.
class MasterBank extends Model
{
    use HasFactory;

    public const LOAN_HEAD_NAME = 'Bank Loans';
    public const MARKUP_HEAD_NAME = 'Markup on Bank Loans';

    protected $table = 'master_banks';

    protected $fillable = [
        'company_id',
        'name',
        'short_name',
        'loan_account_id',
        'markup_account_id',
        'description',
        'status',
    ];

    public function company()
    {
        return $this->belongsTo(\App\Models\Acl\Company::class, 'company_id');
    }

    public function loanAccount()
    {
        return $this->belongsTo(Account::class, 'loan_account_id');
    }

    // Bank accounts (Master > Bank Accounts) of this bank that can post to the ledger
    public function activeBankAccounts()
    {
        return $this->hasMany(\App\Models\Export\Bank::class, 'master_bank_id')
            ->where('status', 'active')
            ->whereNotNull('account_id')
            ->orderBy('account_title');
    }

    public function markupAccount()
    {
        return $this->belongsTo(Account::class, 'markup_account_id');
    }

    /**
     * Loan liability account of this bank: Liabilities > Bank Loans > "<Bank> - Loan".
     * Head and account are created the first time they are needed.
     */
    public function getOrCreateLoanAccount(): Account
    {
        return $this->getOrCreateAccount('loan_account_id', '2', self::LOAN_HEAD_NAME, ' - Loan', 'credit');
    }

    /**
     * Markup (interest) expense account of this bank: Expense > Markup on Bank Loans > "<Bank> - Markup".
     */
    public function getOrCreateMarkupAccount(): Account
    {
        return $this->getOrCreateAccount('markup_account_id', '5', self::MARKUP_HEAD_NAME, ' - Markup', 'debit');
    }

    private function getOrCreateAccount(string $column, string $rootPath, string $headName, string $suffix, string $type): Account
    {
        if ($this->{$column} && ($account = Account::find($this->{$column}))) {
            return $account;
        }

        $root = Account::where('hierarchy_path', $rootPath)->firstOrFail();

        $head = Account::where('parent_id', $root->id)
            ->where('name', $headName)
            ->first();

        if (!$head) {
            $head = Account::create([
                'name' => $headName,
                'company_id' => $this->company_id,
                'account_type' => $type,
                'parent_id' => $root->id,
                'is_operational' => 'no',
                'table_name' => 'master_banks',
                'request_account_id' => 0,
            ]);
        }

        $account = Account::create([
            'name' => $this->name . $suffix,
            'company_id' => $this->company_id,
            'account_type' => $type,
            'parent_id' => $head->id,
            'is_operational' => 'yes',
            'table_name' => 'master_banks',
            'request_account_id' => 0,
        ]);

        $this->update([$column => $account->id]);

        return $account;
    }
}
