<?php

namespace App\Models\Master\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'voucher_no',
        'company_id',
        'voucher_date',
        'transaction_voucher_type_id',
        'payment_against',
        'against_reference_no',
        'account_id',
        'counter_account_id',
        'counter_account_ref',
        'account_unique_no',
        'type',
        'is_opening_balance',
        'grn_no',
        'action',
        'amount',
        'currency_id',      // foreign-currency rows (Export): currency, amount in that currency and the rate used
        'fc_amount',
        'exchange_rate',
        'purpose',
        'remarks',
        'jv_narration',
        'reference_no', // it is use to store unique numbers like grn_no, sale_order_no and more
        'status',
        'created_by',
        'updated_by',
        'receipt_voucher_item_id'
    ];

    protected $casts = [
        'type' => 'string',
        'is_opening_balance' => 'string',
        'status' => 'string',
        'purpose' => 'string',
        'voucher_date' => 'date',
        'amount' => 'decimal:2'
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function voucherType()
    {
        return $this->belongsTo(TransactionVoucherType::class, 'transaction_voucher_type_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function counterAccount()
    {
        return $this->belongsTo(Account::class, 'counter_account_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
