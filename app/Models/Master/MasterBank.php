<?php

namespace App\Models\Master;

use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Registered banks (e.g. for loans). Bank accounts live in App\Models\Export\Bank.
class MasterBank extends Model
{
    use HasFactory, Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

    protected $table = 'master_banks';

    protected $fillable = [
        'company_id',
        'name',
        'short_name',
        'description',
        'status',
    ];

    public function company()
    {
        return $this->belongsTo(\App\Models\Acl\Company::class, 'company_id');
    }

    public function employees()
    {
        return $this->hasMany(MasterBankEmployee::class, 'master_bank_id')->orderBy('id');
    }

    // Bank accounts (Master > Bank Accounts) of this bank that can post to the ledger
    public function activeBankAccounts()
    {
        return $this->hasMany(\App\Models\Export\Bank::class, 'master_bank_id')
            ->where('status', 'active')
            ->whereNotNull('account_id')
            ->orderBy('account_title');
    }
}
