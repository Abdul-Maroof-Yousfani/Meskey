<?php

namespace App\Models\Export;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportFormE extends Model
{
    use HasFactory;

    protected $table = 'export_form_es';

    protected $fillable = [
        'export_order_id',
        'buyer_id',
        'job_order_id',
        'form_e_no',
        'form_e_date',
        'attachment',
        'total_quantity',
        'remaining_quantity',
        'input_quantity',
        'export_snapshot',
        'created_by',
    ];

    protected $casts = [
        'export_snapshot' => 'array',
    ];

    public function exportOrder()
    {
        return $this->belongsTo(\App\Models\Export\ExportOrder::class, 'export_order_id');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\Master\Customer::class, 'buyer_id');
    }

    public function jobOrder()
    {
        return $this->belongsTo(\App\Models\Production\JobOrder\JobOrder::class, 'job_order_id');
    }

    public function deliveryOrders()
    {
        return $this->hasMany(\App\Models\Export\ExportDeliveryOrder::class, 'export_form_e_id');
    }

    /** Export Payment Intimation ke deposits jo is Form-E ke against hain */
    public function paymentIntimationDeposits()
    {
        return $this->hasMany(\App\Models\Sales\PaymentIntimationDeposit::class, 'export_form_e_id');
    }

    /**
     * Form-E ka rate (per MT, Export Order ki currency me) - Export Order ke packing items se.
     * Sab items ka rate ek ho to wahi; alag alag hon to weighted average (sum(MT x rate) / sum(MT)).
     * exportOrder.packingItems eager load kar lein to extra query nahi.
     */
    public function getRateAttribute(): float
    {
        return round($this->exactRate(), 4);
    }

    /** Form-E ka total amount = Form-E qty (input_quantity) x rate (rounding sirf aakhir me) */
    public function getTotalAmountAttribute(): float
    {
        return round((float) $this->input_quantity * $this->exactRate(), 2);
    }

    private function exactRate(): float
    {
        $items = $this->exportOrder?->packingItems ?? collect();
        if ($items->isEmpty()) {
            return 0.0;
        }

        $totalMt = (float) $items->sum(fn ($item) => (float) $item->metric_tons);
        if ($totalMt > 0) {
            return $items->sum(fn ($item) => (float) $item->metric_tons * (float) $item->rate) / $totalMt;
        }

        return (float) $items->avg(fn ($item) => (float) $item->rate);
    }
}
