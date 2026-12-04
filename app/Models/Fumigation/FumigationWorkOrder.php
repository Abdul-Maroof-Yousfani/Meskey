<?php

namespace App\Models\Fumigation;

use App\Models\Master\FumigationCompany;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FumigationWorkOrder extends Model
{
    use SoftDeletes;

    /** Models a work order can be generated from (stored in reference_type). */
    public const REFERENCE_TYPES = [
        JobOrderRawMaterialQcItem::class,
    ];

    protected $fillable = [
        'reference_type',
        'reference_id',
        'company_id',
        'work_order_no',
        'work_order_date',
        'fumigation_by',
        'fumigation_type',
        'fumigation_company_id',
        'inventory_owner',
        'dosage',
        'quantity_mt',
        'review',
        'status',
        'completion_date',
        'completion_time',
        'exposure_days',
        'exposure_end_at',
        'completion_dosage',
        'created_by',
    ];

    /** New work orders start as pending (database default). */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'work_order_date' => 'date',
        'quantity_mt' => 'integer',
        'completion_date' => 'date',
        'exposure_days' => 'integer',
        'exposure_end_at' => 'datetime',
    ];

    /** Items used in the fumigation (filled on completion). */
    public function items()
    {
        return $this->hasMany(FumigationWorkOrderItem::class, 'fumigation_work_order_id');
    }

    public function fumigationCompany()
    {
        return $this->belongsTo(FumigationCompany::class, 'fumigation_company_id');
    }

    /** The record the work order was generated from (e.g. the RM QC row). */
    public function reference()
    {
        return $this->morphTo(__FUNCTION__, 'reference_type', 'reference_id');
    }
}
