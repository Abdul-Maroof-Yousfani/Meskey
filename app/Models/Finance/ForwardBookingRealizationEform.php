<?php

namespace App\Models\Finance;

use App\Models\Export\Bank;
use App\Models\Sales\PaymentIntimation;
use Illuminate\Database\Eloquent\Model;

class ForwardBookingRealizationEform extends Model
{
    protected $guarded = [];

    protected $casts = [
        // Part of the intimation used in this realization (total_amount = whole intimation).
        'amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function realization()
    {
        return $this->belongsTo(ForwardBookingRealization::class, 'forward_booking_realization_id');
    }

    public function paymentIntimation()
    {
        return $this->belongsTo(PaymentIntimation::class, 'payment_intimation_id');
    }

    /** Bank the intimation's payment was deposited in. */
    public function bankAccount()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /** Option key used by the realization form (same as the live intimation list). */
    public function getOptionIdAttribute(): string
    {
        return 'pi-' . $this->payment_intimation_id;
    }
}
