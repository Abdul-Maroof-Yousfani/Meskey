<?php

namespace App\Models\Production\JobOrder;

use App\Models\Master\ArrivalSubLocation;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobOrderRawMaterialQcItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_order_rm_qc_id',
        'product_id',
        'arrival_location_id',
        'arrival_sub_location_id',
        'suggested_quantity',
        'commodity_stock',
        'location_stock',
        'fumigation_required',
        'fumigation_decision',
        'fumigation_decided_by',
        'fumigation_decided_at'
    ];

    /** Compliance Decision "No": fumigation of this row will not be done. */
    public const FUMIGATION_DECISION_NO = 'no';

    protected $casts = [
        'fumigation_required' => 'boolean',
        'fumigation_decided_at' => 'datetime',
    ];

    public function qc()
    {
        return $this->belongsTo(JobOrderRawMaterialQc::class, 'job_order_rm_qc_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function sublocation()
    {
        return $this->belongsTo(ArrivalSubLocation::class, 'arrival_sub_location_id');
    }

    public function arrivalSubLocation()
    {
        return $this->belongsTo(ArrivalSubLocation::class, 'arrival_sub_location_id');
    }

    public function arrivalLocation()
    {
        return $this->belongsTo(\App\Models\Master\ArrivalLocation::class, 'arrival_location_id');
    }

    /** Fumigation work order generated from this row (Compliance Decision). */
    public function fumigationWorkOrder()
    {
        return $this->morphOne(\App\Models\Fumigation\FumigationWorkOrder::class, 'reference', 'reference_type', 'reference_id');
    }

    public function parameters()
    {
        return $this->hasMany(JobOrderRawMaterialQcParameter::class, 'job_order_qc_item_id', 'id');
    }
}