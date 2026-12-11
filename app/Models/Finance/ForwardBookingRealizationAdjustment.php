<?php

namespace App\Models\Finance;

use App\Models\Export\Bank;
use Illuminate\Database\Eloquent\Model;

class ForwardBookingRealizationAdjustment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function realization()
    {
        return $this->belongsTo(ForwardBookingRealization::class, 'forward_booking_realization_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function getEformOptionIdAttribute(): string
    {
        return 'pi-' . $this->payment_intimation_id;
    }
}
