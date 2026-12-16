<?php

namespace App\Models\Sales;

use App\Models\Export\Bank;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentIntimationDeposit extends Model
{
    use HasFactory;

    protected $table = 'payment_intimation_deposits';

    protected $fillable = [
        'payment_intimation_id',
        'export_form_e_id',
        'currency_id',
        'bank_id',
        'payment_deposit',
        'attachment',
    ];

    public function payment_intimation()
    {
        return $this->belongsTo(PaymentIntimation::class, 'payment_intimation_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /** Currency of an "Other" deposit (no Form-E); a Form-E row uses its Export Order currency */
    public function currency()
    {
        return $this->belongsTo(\App\Models\Export\Currency::class, 'currency_id');
    }

    /** Export type: ye deposit kis Form-E ke against hai */
    public function formE()
    {
        return $this->belongsTo(\App\Models\Export\ExportFormE::class, 'export_form_e_id');
    }
}
