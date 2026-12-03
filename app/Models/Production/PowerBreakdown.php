<?php

namespace App\Models\Production;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PowerBreakdown extends Model
{
    protected $fillable = [
        'company_id',
        'production_voucher_id',
        'date',
        'total_produced_qty',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'total_produced_qty' => 'decimal:2',
    ];

    public function productionVoucher()
    {
        return $this->belongsTo(ProductionVoucher::class);
    }

    public function items()
    {
        return $this->hasMany(PowerBreakdownItem::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
