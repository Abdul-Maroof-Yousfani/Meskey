<?php

namespace App\Models\Sales;

use App\Models\Master\Account\Account;
use App\Models\Master\Account\Stock;
use App\Models\Master\Account\Transaction;
use App\Models\Master\Customer;
use App\Models\Master\Transporter;
use App\Models\Master\Vendor;
use App\Models\Procurement\Store\FactoryLocation;
use App\Models\Procurement\Store\SectionLocation;
use App\Traits\HasApproval;
use App\Traits\VisibleToSalesFamily;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DeliveryChallan extends Model
{
    use HasFactory, VisibleToSalesFamily;
    use HasApproval {
        approve as traitApprove;
        onApprovalComplete as traitOnApprovalComplete;
        onApprovalRejected as traitOnApprovalRejected;
    }

    /** Approve, then tell the next approver (or the creator, once fully approved). */
    public function approve($comments = null)
    {
        $result = $this->traitApprove($comments);

        if ($result) {
            // Sent once the approval transaction commits (right away when there is none)
            \Illuminate\Support\Facades\DB::afterCommit(function () {
                \App\Services\SaleNotificationService::sendDeliveryChallanApprovalStepNotification($this);
            });
        }

        return $result;
    }

    protected $table = 'delivery_challans';

    protected $fillable = [
        "customer_id",
        "reference_number",
        "dispatch_date",
        "dc_no",
        "sauda_type",
        "location_id",
        "arrival_id",
        "company_id",
        "remarks",
        "labour",
        "labour_amount",
        "transporter",
        "transporter_id",
        "transporter_amount",
        "inhouse-weighbridge",
        "weighbridge-amount",
        "subarrival_id",
        "created_by_id",
        "section_id",
        'labour_rate',
        "labour_status",
        "am_approval_status",
        "am_change_made",
        "is_bardana"
    ];

    protected $casts = [
        'is_bardana' => 'boolean',
    ];

    protected function creatorColumn(): string
    {
        return 'created_by_id';
    }

    protected function factoryColumn(): string
    {
        return 'arrival_id';
    }

    /** A DC of a Sale Order the user sees (through its DOs) is visible too, whoever created the DC. */
    protected function orVisibleThrough($query, $user): void
    {
        $query->orWhereHas('delivery_order', fn($q) => $q->whereIn(
            'delivery_order.so_id',
            SalesOrder::visibleToUser($user)->select('sales_orders.id')
        ));
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->type = 'sale_delivery_challan';
        });

        static::updating(function ($model) {
            $model->type = 'sale_delivery_challan';
            $originalStatus = strtolower($model->getOriginal('am_approval_status') ?? '');
            $newStatus = strtolower($model->am_approval_status ?? '');
            if ($model->isDirty('am_approval_status')) {
                if (in_array($originalStatus, ['approved', 'rejected'])) {
                    throw new \Exception("Delivery Challan is already {$originalStatus} and status cannot be changed.");
                }
                if ($originalStatus === 'reverted' && $newStatus !== 'pending') {
                    throw new \Exception("Delivery Challan is reverted and cannot be {$newStatus} directly. It must be updated to pending first.");
                }
            }
        });

        static::deleting(function ($model) {
            $status = strtolower($model->am_approval_status ?? '');
            if (in_array($status, ['approved', 'rejected'])) {
                throw new \Exception("Delivery Challan is already {$status} and cannot be deleted.");
            }
        });

        static::addGlobalScope('sale_type', function ($builder) {
            $builder->where('delivery_challans.type', 'sale_delivery_challan');
        });
    }


    public function delivery_challan_data()
    {
        return $this->hasMany(DeliveryChallanData::class, "delivery_challan_id", "id");
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function delivery_order()
    {
        return $this->belongsToMany(DeliveryOrder::class, "delivery_challan_delivery_order", "delivery_challan_id", "delivery_order_id");
    }

    public function receivingRequest()
    {
        return $this->hasOne(ReceivingRequest::class, "delivery_challan_id");
    }

    public function paymentRequests()
    {
        return $this->hasMany(\App\Models\Procurement\PaymentRequest::class, 'delivery_challan_id');
    }

    public function paymentRequestData()
    {
        return $this->hasOne(\App\Models\Procurement\PaymentRequestData::class, 'delivery_challan_id');
    }


    public function factories()
    {
        return $this->morphMany(FactoryLocation::class, 'factoryable');
    }

    public function sections()
    {
        return $this->morphMany(SectionLocation::class, 'sectionable');
    }

    protected function onApprovalComplete()
    {
        $this->traitOnApprovalComplete();
        app(\App\Services\SalesLedgerService::class)->handleDeliveryChallanApproval($this);
    }

    protected function onApprovalRejected()
    {
        $this->traitOnApprovalRejected();

        foreach ($this->delivery_challan_data as $data) {
            if ($data->ticket_id) {
                $ticket = \App\Models\Sales\LoadingProgramItem::find($data->ticket_id);
                if ($ticket) {
                    $ticket->update(['process_status' => 'DC Rejected']);
                }
            }
        }

        // Delete stock transaction if rejected
        Stock::where('voucher_no', $this->dc_no)
            ->where('voucher_type', 'delivery_challan')
            ->delete();

        // Delete transactions if DC is rejected
        Transaction::where('voucher_no', $this->dc_no)->delete();

        // Reject pending payment requests if DC is rejected
        $this->paymentRequests()->where('status', 'pending')->update(['status' => 'rejected']);
    }

}
