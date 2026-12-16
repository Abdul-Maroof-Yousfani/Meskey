<?php

namespace App\Models\Export;

use App\Models\Procurement\Store\FactoryLocation;
use App\Models\Procurement\Store\SectionLocation;
use App\Models\Sales\ReceivingRequest;
use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportDeliveryChallan extends Model
{
    use HasFactory, HasApproval {
        onApprovalComplete as traitOnApprovalComplete;
        onApprovalRejected as traitOnApprovalRejected;
        onApprovalReverted as traitOnApprovalReverted;
    }

    protected $table = 'delivery_challans';

    /**
     * Remove what the DC lines posted when they were created, before the Export ledger posted on approval
     * (stock-out rows and the customer / product "Delivery challan" entries). Called before the lines are
     * re-created on update, when the DC is deleted, and by ExportLedgerService before it posts the DC.
     */
    public function clearPostings(): void
    {
        if (!$this->dc_no) {
            return;
        }

        \App\Models\Master\Account\Stock::where('voucher_no', $this->dc_no)
            ->where('voucher_type', 'delivery_challan')
            ->delete();

        \App\Models\Master\Account\Transaction::where('voucher_no', $this->dc_no)
            ->where('payment_against', 'Delivery challan')
            ->delete();
    }

    /** Approved: stock goes into Stock in Transit and the actual expenses are booked (Export ledger). */
    protected function onApprovalComplete()
    {
        $this->traitOnApprovalComplete();
        app(\App\Services\Export\ExportLedgerService::class)->handleDeliveryChallanApproval($this);
    }

    protected function onApprovalRejected()
    {
        $this->traitOnApprovalRejected();
        app(\App\Services\Export\ExportLedgerService::class)->reverseDeliveryChallan($this);
    }

    protected function onApprovalReverted()
    {
        $this->traitOnApprovalReverted();
        app(\App\Services\Export\ExportLedgerService::class)->reverseDeliveryChallan($this);
    }

    protected $fillable = [
        'customer_id',
        'reference_number',
        'dispatch_date',
        'dc_no',
        'sauda_type',
        'location_id',
        'arrival_id',
        'company_id',
        'remarks',
        'labour',
        'labour_amount',
        'transporter',
        'transporter_id',
        'transporter_amount',
        'inhouse-weighbridge',
        'weighbridge-amount',
        'subarrival_id',
        'created_by_id',
        'section_id',
        'labour_rate',
        'labour_status',
        'am_approval_status',
        'am_change_made',
        'gp_no',
        'loader_name',
        'currency_rate',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->type = 'export_delivery_challan';
        });

        static::updating(function ($model) {
            $model->type = 'export_delivery_challan';
        });

        static::addGlobalScope('export_type', function ($builder) {
            $builder->where('delivery_challans.type', 'export_delivery_challan');
        });
    }

    public function delivery_challan_data()
    {
        return $this->hasMany(ExportDeliveryChallanData::class, 'delivery_challan_id', 'id');
    }

    public function delivery_order()
    {
        return $this->belongsToMany(ExportDeliveryOrder::class, 'delivery_challan_delivery_order', 'delivery_challan_id', 'delivery_order_id');
    }

    public function receivingRequest()
    {
        return $this->hasOne(ReceivingRequest::class, 'delivery_challan_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Master\Customer::class, 'customer_id');
    }

    public function billOfLading()
    {
        return $this->hasOne(BillOfLading::class, 'export_delivery_challan_id');
    }

    public function factories()
    {
        return $this->morphMany(FactoryLocation::class, 'factoryable');
    }

    public function sections()
    {
        return $this->morphMany(SectionLocation::class, 'sectionable');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by_id');
    }
}
