<?php
// app/Models/Production/MachinePlanSetting.php

namespace App\Models\Production;

use App\Models\Master\Plant;
use App\Models\Master\ProductionMachine;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MachinePlanSetting extends Model
{
    use SoftDeletes;

    protected $table = 'machine_plan_settings';

    protected $fillable = [
        'company_id',
        'company_location_id',
        'date',
        'plant_id',
        'job_order_id',
        'secondary_job_order_id',
        'production_voucher_id',
        'user_id',
        'remarks'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function companyLocation()
    {
        return $this->belongsTo(\App\Models\Master\CompanyLocation::class, 'company_location_id');
    }

    /** Each plan is made for one (primary) job order. */
    public function jobOrder()
    {
        return $this->belongsTo(\App\Models\Production\JobOrder\JobOrder::class, 'job_order_id');
    }

    /** Optional secondary job order of the plan. */
    public function secondaryJobOrder()
    {
        return $this->belongsTo(\App\Models\Production\JobOrder\JobOrder::class, 'secondary_job_order_id');
    }

    public function productionVoucher()
    {
        return $this->belongsTo(ProductionVoucher::class);
    }

    /**
     * Once a Production Voucher is made for the plan, the plan's machine rows are the voucher's
     * actual times; they can then only be changed from the Production Voucher.
     */
    public function isLocked(): bool
    {
        if (!$this->production_voucher_id) {
            return false;
        }
        $voucher = $this->relationLoaded('productionVoucher') ? $this->productionVoucher : $this->productionVoucher()->first();
        return (bool) $voucher;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(ProductionVoucherMachineTime::class, 'machine_plan_setting_id');
    }

    public function machines()
    {
        return $this->belongsToMany(ProductionMachine::class, 'production_voucher_machine_times', 'machine_plan_setting_id', 'production_machine_id')
            ->withPivot('start_time', 'end_time', 'duration_minutes', 'hours', 'is_enabled', 'remarks')
            ->withTimestamps();
    }
}