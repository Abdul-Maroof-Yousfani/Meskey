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

    /** Null on a "Spot" line (rate typed without a forward booking). */
    public function booking()
    {
        return $this->belongsTo(ForwardBooking::class, 'forward_booking_id');
    }

    public function paymentIntimation()
    {
        return $this->belongsTo(PaymentIntimation::class, 'payment_intimation_id');
    }

    /** The Form-E of the payment intimation this line converts. */
    public function formE()
    {
        return $this->belongsTo(\App\Models\Export\ExportFormE::class, 'export_form_e_id');
    }

    public function getIsSelfAttribute(): bool
    {
        return !$this->forward_booking_id;
    }
}
