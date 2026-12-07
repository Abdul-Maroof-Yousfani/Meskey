<?php

namespace App\Models\Production;

use App\Models\Production\JobOrder\JobOrder;
use App\Models\Master\CompanyLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasApproval;

class ProductionVoucher extends Model
{
    use HasFactory, SoftDeletes, HasApproval {
        onApprovalComplete as traitOnApprovalComplete;
        onApprovalRejected as traitOnApprovalRejected;
    }

    protected $fillable = [
        'company_id',
        'prod_no',
        'prod_date',
        'job_order_id',
        'location_id',
        'sub_location_id',
        'net_total_input',
        'net_total_output',
        'net_difference',
        'labour_charges_per_kg',
        'total_labour_charges',
        'labour_deduction',
        'labour_deduction_remarks',
        'labour_net_amount',
        'product_id',
        'plant_id',
        'by_product_id',
        'produced_qty_kg',
        'supervisor_id',
        'user_id',
        'labor_cost_per_kg',
        'overhead_cost_per_kg',
        'raw_material_cost',
        'milling_cost',
        'by_product_cost',
        'net_finished_good_cost',
        'finished_good_rate',
        'milling_rate_id',
        'by_product_rate_id',
        'status',
        'is_draft',
        'remarks',
        'qc_remarks',
        'am_approval_status',
        'am_change_made',
        'verify_status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'prod_date' => 'date',
        'is_draft' => 'boolean',
        'produced_qty_kg' => 'decimal:2',
        'labor_cost_per_kg' => 'decimal:4',
        'overhead_cost_per_kg' => 'decimal:4',
        'raw_material_cost' => 'decimal:2',
        'milling_cost' => 'decimal:2',
        'by_product_cost' => 'decimal:2',
        'net_finished_good_cost' => 'decimal:2',
        'finished_good_rate' => 'decimal:4',
        'verified_at' => 'datetime',
    ];

    /** Verified (by a plant user): the voucher and its Machine Plan Setting are locked */
    public function isVerified(): bool
    {
        return $this->verify_status === 'verified';
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getProducedQtyKgAttribute($value)
    {
        if (!empty($value) && (float)$value > 0) {
            return (float)$value;
        }

        if ($this->relationLoaded('outputs') && $this->outputs->isNotEmpty()) {
            return (float)$this->outputs->sum('qty');
        }

        if (!empty($this->net_total_output) && (float)$this->net_total_output > 0) {
            return (float)$this->net_total_output;
        }

        return (float)($this->outputs()->sum('qty') ?: 0);
    }

    public function jobOrder()
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function jobOrders()
    {
        return $this->belongsToMany(JobOrder::class, 'production_voucher_job_orders');
    }

    /** Machine Plan Setting this voucher was created from (draft flow). */
    public function machinePlanSetting()
    {
        return $this->hasOne(MachinePlanSetting::class, 'production_voucher_id');
    }

    public function location()
    {
        return $this->belongsTo(CompanyLocation::class, 'location_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class);
    }

    public function headProduct()
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }

    public function plant()
    {
        return $this->belongsTo(\App\Models\Master\Plant::class, 'plant_id');
    }

    public function byProducts()
    {
        return $this->belongsTo(\App\Models\Product::class, 'by_product_id');
    }
    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function company()
    {
        return $this->belongsTo(\App\Models\Acl\Company::class);
    }

    public function inputs()
    {
        return $this->hasMany(ProductionInput::class);
    }

    public function outputs()
    {
        return $this->hasMany(ProductionOutput::class);
    }

    public function slots()
    {
        return $this->hasMany(ProductionSlot::class);
    }

    public function productionMachines()
    {
        return $this->belongsToMany(\App\Models\Master\ProductionMachine::class, 'production_voucher_machines', 'production_voucher_id', 'production_machine_id')->withTimestamps();
    }

    public function productionVoucherMachineTimes()
    {
        return $this->hasMany(ProductionVoucherMachineTime::class, 'production_voucher_id');
    }

    public function analyses()
    {
        return $this->hasMany(ProductionAnalysis::class, 'production_voucher_id');
    }

    public function machineAnalyses()
    {
        return $this->hasMany(ProductionMachineAnalysis::class, 'production_voucher_id');
    }

    public function analysisRequests()
    {
        return $this->hasMany(ProductionAnalysisRequest::class, 'production_voucher_id');
    }

    public function millingRate()
    {
        return $this->belongsTo(\App\Models\Master\MillingRate::class, 'milling_rate_id');
    }

    public function byProductRate()
    {
        return $this->belongsTo(\App\Models\Master\ByProductRate::class, 'by_product_rate_id');
    }

    public function voucherVariables()
    {
        return $this->hasMany(\App\Models\Production\ProductionVoucherVariable::class, 'production_voucher_id');
    }

    public function transactions()
    {
        return $this->hasMany(\App\Models\Master\Account\Transaction::class, 'against_reference_no', 'prod_no');
    }

    public function stocks()
    {
        return $this->hasMany(\App\Models\Master\Account\Stock::class, 'production_voucher_id', 'id');
    }

    /**
     * Approval flow of a voucher (am_approval_status):
     *   awaiting  -> made / edited; waits for verification, Quality Check and Utility Report
     *   pending   -> Quality Check and Utility Report both done: with the approvers (location-wise)
     *   reverted  -> sent back by an approver: the voucher can be edited, saving sends it to approval again
     *   approved  -> done
     * There is no reject. The ledger / stock are posted when the voucher is saved, not on approval
     * (ProductionVoucherController -> ProductionCostingService).
     */
    public const APPROVAL_AWAITING = 'awaiting';

    /** Read by ApprovalController and the approval-status component: no Reject / Decline for vouchers */
    public function approvalAllowsReject(): bool
    {
        return false;
    }

    /** Approved: only the status changes (the ledger was posted when the voucher was saved) */
    public function onApprovalComplete()
    {
        $this->traitOnApprovalComplete();
    }

    /**
     * Hook triggered automatically if the Production Voucher is rejected/reverted.
     * Cleans up Financial Ledger and Stock Ledger entries.
     */
    public function onApprovalRejected()
    {
        $this->traitOnApprovalRejected();

        try {
            $costingService = app(\App\Services\Production\Milling\ProductionCostingService::class);
            $costingService->deleteVoucherFinancials($this);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Production costing cleanup on rejection failed for PV #' . $this->id . ': ' . $e->getMessage(), [
                'exception' => $e
            ]);
        }
    }
}
