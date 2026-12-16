<?php

namespace App\Models\Export;

use App\Models\Master\Customer;
use App\Models\Procurement\Store\Location;
use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\LoadingProgramItem;
use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportDeliveryOrder extends DeliveryOrder
{
    use HasFactory, HasApproval {
        onApprovalComplete as traitOnApprovalComplete;
        onApprovalRejected as traitOnApprovalRejected;
        onApprovalReverted as traitOnApprovalReverted;
    }
    protected $table = "delivery_order";
    protected $guarded = ["id", "created_at", "updated_at"];

    /** Approved: the DO's expected expenses are accrued (Export ledger). */
    protected function onApprovalComplete()
    {
        $this->traitOnApprovalComplete();
        app(\App\Services\Export\ExportLedgerService::class)->handleDeliveryOrderApproval($this);
    }

    protected function onApprovalRejected()
    {
        $this->traitOnApprovalRejected();
        app(\App\Services\Export\ExportLedgerService::class)->reverseDeliveryOrder($this);
    }

    protected function onApprovalReverted()
    {
        $this->traitOnApprovalReverted();
        app(\App\Services\Export\ExportLedgerService::class)->reverseDeliveryOrder($this);
    }

    protected $casts = [
        'cancel' => 'boolean',
        'cancel_at' => 'datetime',
        'continue_at' => 'datetime',
    ];

    public function cancelBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'cancel_by');
    }

    public function continueBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'continue_by');
    }

    /**
     * Scope for export type records
     */
    protected static function booted()
    {
        static::creating(function ($model) {
            $model->type = 'export_order';
        });

        static::updating(function ($model) {
            $model->type = 'export_order';
        });

        static::addGlobalScope('export_type', function ($builder) {
            $builder->withoutGlobalScope('sale_type')->where('delivery_order.type', 'export_order');
        });
    }

    // public function customer()
    // {
    //     return $this->belongsTo(Customer::class, 'customer_id');
    // }

    public function exportFormE()
    {
        return $this->belongsTo(\App\Models\Export\ExportFormE::class, 'export_form_e_id');
    }

    // public function locations()
    // {
    //     return $this->morphMany(Location::class, 'locationable');
    // }

    // public function arrivalLocation()
    // {
    //     return $this->belongsTo(\App\Models\Master\ArrivalLocation::class, "arrival_location_id");
    // }

    // public function subArrivalLocation()
    // {
    //     return $this->belongsTo(\App\Models\Master\ArrivalSubLocation::class, "sub_arrival_location_id");
    // }

    public function loadingProgram()
    {
        return $this->hasOne(ExportLoadingProgram::class, "delivery_order_id");
    }

    // public function loadingProgramItems()
    // {
    //     return $this->hasMany(LoadingProgramItem::class, "delivery_order_id");
    // }
    public function exportOrder()
    {
        return $this->belongsTo(\App\Models\Export\ExportOrder::class, 'export_order_id');
    }

    public function exportPackingItems()
    {
        return $this->hasMany(\App\Models\Export\ExportDeliveryOrderPackingItem::class, 'delivery_order_id');
    }

    public function firstWeighbridge()
    {
        return $this->hasOne(ExportFirstWeighbridge::class, "delivery_order_id");
    }

    public function loadingSlips()
    {
        return $this->hasMany(ExportLoadingSlip::class, "delivery_order_id");
    }

    public function transporter()
    {
        return $this->belongsTo(\App\Models\Master\Transporter::class, 'transporter_id');
    }

    public function clearingAgent()
    {
        return $this->belongsTo(\App\Models\Master\ClearingAgent::class, 'c_agent');
    }

    /**
     * Override createApprovalRows from HasApproval trait to handle duplicates safely
     */
    // public function createApprovalRows()
    // {
    //     $module = $this->getApprovalModule();
    //     if (!$module) {
    //         return;
    //     }

    //     $currentCycle = $this->getCurrentApprovalCycle();

    //     foreach ($module->roles as $moduleRole) {
    //         \App\Models\ApprovalsModule\ApprovalRow::updateOrCreate(
    //             [
    //                 'module_id' => $module->id,
    //                 'record_id' => $this->id,
    //                 'role_id' => $moduleRole->role_id,
    //                 'approval_cycle' => $currentCycle,
    //             ],
    //             [
    //                 'required_count' => $moduleRole->approval_count,
    //                 'current_count' => 0,
    //                 'status' => 'pending'
    //             ]
    //         );
    //     }
    // }

    public function delivery_challans()
    {
        return $this->belongsToMany(ExportDeliveryChallan::class, 'delivery_challan_delivery_order', 'delivery_order_id', 'delivery_challan_id')->withPivot('qty');
    }

    public function locations()
    {
        return $this->hasMany(ExportDeliveryOrderLocation::class, 'delivery_order_id');
    }

    public function getDoFactoriesStringAttribute()
    {
        $factories = [];
        foreach ($this->locations as $loc) {
            if ($loc->companyLocation) {
                $factories[] = $loc->companyLocation->name;
            }
        }
        return implode(', ', array_unique($factories));
    }

    public function getDoStationStringAttribute()
    {
        $stations = [];
        foreach ($this->locations as $loc) {
            if (!empty($loc->arrival_location_ids)) {
                $ids = explode(',', $loc->arrival_location_ids);
                $names = \App\Models\Master\ArrivalLocation::whereIn('id', $ids)->pluck('name')->toArray();
                $stations = array_merge($stations, $names);
            }
        }
        return implode(', ', array_unique($stations));
    }

    // Cancelled DOs do not use up Form-E / Export Order capacity
    public function scopeNotCancelled($query)
    {
        return $query->where(function ($q) {
            $q->where('cancel', 0)->orWhereNull('cancel');
        });
    }
}
