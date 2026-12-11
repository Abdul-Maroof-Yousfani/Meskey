<?php

namespace App\Models\Finance;

use App\Models\Sales\PaymentIntimation;
use Illuminate\Database\Eloquent\Model;

class ForwardBookingRealizationLine extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'rate' => 'decimal:4',
        'charges' => 'decimal:2',
    ];

    public function realization()
    {
        return $this->belongsTo(ForwardBookingRealization::class, 'forward_booking_realization_id');
    }

    /** Null on a "Self" line (rate typed without a forward booking). */
    public function booking()
    {
        return $this->belongsTo(ForwardBooking::class, 'forward_booking_id');
    }

    public function paymentIntimation()
    {
        return $this->belongsTo(PaymentIntimation::class, 'payment_intimation_id');
    }

    public function getIsSelfAttribute(): bool
    {
        return !$this->forward_booking_id;
    }
}
