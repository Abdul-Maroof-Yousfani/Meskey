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
        'job_order_ids',
        'secondary_job_order_id',
        'secondary_job_order_ids',
        'production_voucher_id',
        'user_id',
        'remarks'
    ];

    protected $casts = [
        'date' => 'date',
        'job_order_ids' => 'array',
        'secondary_job_order_ids' => 'array',
    ];

    /** All secondary job order ids of the plan (older plans only have secondary_job_order_id). */
    public function secondaryJobOrderIds(): array
    {
        $ids = array_map('intval', array_filter((array) ($this->secondary_job_order_ids ?? [])));
        if (!$ids && $this->secondary_job_order_id) {
            $ids = [(int) $this->secondary_job_order_id];
        }
        return array_values(array_unique($ids));
    }

    /** All primary job order ids of the plan (older plans only have job_order_id). */
    public function primaryJobOrderIds(): array
    {
        $ids = array_map('intval', array_filter((array) ($this->job_order_ids ?? [])));
        if (!$ids && $this->job_order_id) {
            $ids = [(int) $this->job_order_id];
        }
        return array_values(array_unique($ids));
    }

    /** Primary job orders of the plan, in the order they were selected. */
    public function primaryJobOrders()
    {
        $ids = $this->primaryJobOrderIds();
        if (!$ids) {
            return collect();
        }
        return \App\Models\Production\JobOrder\JobOrder::with('product')->whereIn('id', $ids)->get()
            ->sortBy(fn ($jo) => array_search((int) $jo->id, $ids, true))->values();
    }

    /** Plans that have the job order as a primary job order. */
    public function scopeForJobOrder($query, $jobOrderId)
    {
        $jobOrderId = (int) $jobOrderId;
        return $query->where(function ($q) use ($jobOrderId) {
            $q->where('job_order_id', $jobOrderId)->orWhereJsonContains('job_order_ids', $jobOrderId);
        });
    }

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

    /** A machine is ON for this plan when any of its saved time slots is enabled. */
    public function machineIsEnabled(int $machineId): bool
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->contains(fn ($item) =>
            (int) $item->production_machine_id === $machineId && (bool) $item->is_enabled
        );
    }

    public function machines()
    {
        return $this->belongsToMany(ProductionMachine::class, 'production_voucher_machine_times', 'machine_plan_setting_id', 'production_machine_id')
            ->withPivot('start_time', 'end_time', 'duration_minutes', 'hours', 'is_enabled', 'remarks')
            ->withTimestamps();
    }
}