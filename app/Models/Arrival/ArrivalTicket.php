<?php

namespace App\Models\Arrival;

use App\Models\{
    ArrivalApprove,
    ArrivalPurchaseOrder,
    AuditLog,
    Product,
    PurchaseSamplingRequest,
    SaudaType,
    User
};
use App\Models\ACL\Company;
use App\Models\FirstWeighbridge;
use App\Models\Master\{
    ArrivalTruckType,
    CompanyLocation,
    Station,
    Supplier,
    Miller
};
use App\Models\Procurement\PaymentRequest;
use App\Models\Procurement\PaymentRequestData;
use App\Models\Procurement\PurchaseFreight;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArrivalTicket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'unique_no',
        'company_id',
        'product_id',
        'qc_product',
        'location_id',
        'broker_name',
        'bag_weight',
        'decision_id',
        'accounts_of_id',
        'accounts_of_name',
        'broker_id',
        'arrival_purchase_order_id',
        'contract_link_time',
        'sauda_type_id',
        'decision_making',
        'decision_making_time',
        'truck_type_id',
        'sample_money',
        'sample_money_type',
        'truck_no',
        'closing_trucks_qty',
        'bilty_no',
        'bags',
        'station_id',
        'station_name',
        'loading_date',
        'is_ticket_verified',
        'ticket_verified_by',
        'verify_at',
        'loading_weight',
        'remarks',
        'status',
        'first_weight',
        'second_weight',
        'net_weight',
        'arrived_net_weight',
        'lumpsum_deduction',
        'lumpsum_deduction_kgs',
        'is_lumpsum_deduction',
        'lumpsum_deduction_maund',
        'lumpsum_deduction_kgs_maund',
        'first_qc_status',
        'bilty_return_confirmation',
        'location_transfer_status',
        'second_qc_status',
        'document_approval_status',
        'first_weighbridge_status',
        'second_weighbridge_status',
        'freight_status',
        'arrival_slip_status',
        'bilty_return_reason',
        'bilty_return_attachment',
        'weightslip_attachment',
        'other_attachment',
        'miller_id',
        'is_arrival_lock',
        'locked_at',
        'unlocked_at',
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'verify_at' => 'datetime',
        'contract_link_time' => 'datetime',
        'decision_making_time' => 'datetime',
        'locked_at' => 'datetime',
        'unlocked_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function paymentRequestData()
    {
        return $this->hasMany(PaymentRequestData::class, 'ticket_id');
    }

    public function paymentRequests()
    {
        return $this->hasManyThrough(
            PaymentRequest::class,
            PaymentRequestData::class,
            'arrival_ticket_id',
            'payment_request_data_id',
            'id',
            'id'
        );
    }

    public function approvedPaymentRequests()
    {
        return $this->paymentRequests()
            ->whereHas('approvals', function ($query) {
                $query->where('status', 'approved');
            });
    }

    public function pendingPaymentRequests()
    {
        return $this->paymentRequests()
            ->whereDoesntHave('approvals')
            ->orWhereHas('approvals', function ($query) {
                $query->where('status', 'pending');
            });
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function qcProduct()
    {
        return $this->belongsTo(Product::class, 'qc_product');
    }

    public function decisionBy()
    {
        return $this->belongsTo(User::class, 'decision_id');
    }

    public function location()
    {
        return $this->belongsTo(CompanyLocation::class, 'location_id');
    }

    public function truckType()
    {
        return $this->belongsTo(ArrivalTruckType::class, 'truck_type_id');
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(ArrivalPurchaseOrder::class, 'arrival_purchase_order_id');
    }

    public function saudaType()
    {
        return $this->belongsTo(SaudaType::class, 'sauda_type_id');
    }

    public function accountsOf()
    {
        return $this->belongsTo(Supplier::class, 'accounts_of_id');
    }

    public function broker()
    {
        return $this->belongsTo(Supplier::class, 'broker_id');
    }

    public function miller()
    {
        return $this->belongsTo(Miller::class, 'miller_id');
    }

    public function approvals()
    {
        return $this->hasOne(ArrivalApprove::class, 'arrival_ticket_id');
    }

    public function arrivalSamplingRequests()
    {
        return $this->hasMany(ArrivalSamplingRequest::class, 'arrival_ticket_id');
    }
    public function latestArrivalSamplingRequest()
    {
        return $this->hasOne(ArrivalSamplingRequest::class, 'arrival_ticket_id')
            ->latestOfMany();
    }

    public function unloadingLocation()
    {
        return $this->hasOne(ArrivalLocationTransfer::class, 'arrival_ticket_id');
    }

    public function arrivalSlip()
    {
        return $this->hasOne(ArrivalSlip::class, 'arrival_ticket_id');
    }

    public function firstWeighbridge()
    {
        return $this->hasOne(FirstWeighbridge::class, 'arrival_ticket_id');
    }

    public function secondWeighbridge()
    {
        return $this->hasOne(SecondWeighbridge::class, 'arrival_ticket_id');
    }

    public function freight()
    {
        return $this->hasOne(Freight::class, 'arrival_ticket_id');
    }

    public function purchaseFreights()
    {
        return $this->hasMany(PurchaseFreight::class, 'arrival_ticket_id');
    }

    public function latestInnerSampling()
    {
        return $this->hasOne(ArrivalSamplingRequest::class)
            ->where('sampling_type', 'inner')
            ->latestOfMany();
    }

    public function latestInitialSampling()
    {
        return $this->hasOne(ArrivalSamplingRequest::class)
            ->where('sampling_type', 'initial')
            ->latestOfMany();
    }
    public function lastInitialSampling()
    {
        return $this->hasOne(ArrivalSamplingRequest::class)
            ->latestOfMany();
    }
    public function firstInitialSampling()
    {
        return $this->hasOne(ArrivalSamplingRequest::class)
            ->where('sampling_type', 'initial')
            ->oldestOfMany();
    }


    // In ArrivalTicket.php model

    /**
     * Get initial sampling request (latest)
     */
    public function initialSampling()
    {
        return $this->hasOne(ArrivalSamplingRequest::class, 'arrival_ticket_id', 'id')
            ->where('sampling_type', 'initial')
            ->whereIn('approved_status', ['approved', 'rejected'])
            ->latest();
    }

    /**
     * Get inner sampling request (latest)
     */
    public function innerSampling()
    {
        return $this->hasOne(ArrivalSamplingRequest::class, 'arrival_ticket_id', 'id')
            ->where('sampling_type', 'inner')
            ->whereIn('approved_status', ['approved', 'rejected'])
            ->latest();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function ticketVerifiedBy()
    {
        return $this->belongsTo(User::class, 'ticket_verified_by');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'model_id')
            ->whereIn('model_type', [self::class, 'ArrivalTicket', 'arrival_tickets']);
    }

    public function latestAuditLog()
    {
        return $this->hasOne(AuditLog::class, 'model_id')
            ->whereIn('model_type', [self::class, 'ArrivalTicket', 'arrival_tickets'])
            ->latestOfMany();
    }

    public function purchaseSamplingRequests()
    {
        return $this->hasMany(PurchaseSamplingRequest::class, 'arrival_purchase_order_id', 'arrival_purchase_order_id');
    }

    public function latestPurchaseSamplingRequest()
    {
        return $this->hasOne(PurchaseSamplingRequest::class, 'arrival_purchase_order_id', 'arrival_purchase_order_id')
            ->latestOfMany();
    }

    protected static function booted()
    {
        static::observe(\App\Observers\UniversalAuditObserver::class);
    }

    /**
     * Current arrival stage from the status columns (list badge). Returns [label, css state].
     */
    public function getTrackingStageAttribute(): array
    {
        if ($this->first_qc_status === 'rejected') {
            return ['Rejected (Initial QC)', 'rejected'];
        }
        if ($this->arrival_slip_status === 'generated') {
            return ['Completed', 'done'];
        }
        if ($this->second_weighbridge_status === 'completed') {
            return ['Freight', 'current'];
        }
        if (in_array($this->document_approval_status, ['half_approved', 'fully_approved', 'full_approved'])) {
            return ['Second Weighbridge', 'current'];
        }
        if ($this->first_weighbridge_status === 'completed') {
            // The list loads has_open_inner_sampling; an auto-approved inner QC leaves second_qc_status stale
            $innerOpen = $this->has_open_inner_sampling ?? in_array($this->second_qc_status, ['pending', 'resampling']);
            return $innerOpen
                ? ['Inner QC', 'current']
                : ['Arrival Approval', 'current'];
        }
        if ($this->location_transfer_status === 'transfered') {
            return ['First Weighbridge', 'current'];
        }
        if ($this->location_transfer_status === 'pending' || $this->first_qc_status === 'approved') {
            return ['Location Transfer', 'current'];
        }

        return ['Initial QC', 'current'];
    }

    public function auditIdentifier(): string
    {
        return (string) ($this->unique_no ?: ($this->truck_no ? "Ticket (Truck #{$this->truck_no})" : "#{$this->id}"));
    }

    public static function auditLogConfig(): array
    {
        return [
            'title' => 'Arrival Ticket Audit Logs',
            'subtitle' => function ($model) {
                $parts = ["Ticket #" . ($model->unique_no ?? $model->id)];
                if ($model->truck_no) $parts[] = 'Truck: ' . $model->truck_no;
                if ($model->bilty_no) $parts[] = 'Bilty: ' . $model->bilty_no;
                if ($model->status) $parts[] = 'Status: ' . ucwords(str_replace(['_', '-'], ' ', $model->status));
                return implode(' | ', $parts);
            },
            'empty_message' => 'No changes or updates have been recorded for this ticket yet.',
            'field_labels' => [
                'unique_no'                 => 'Ticket #',
                'truck_no'                  => 'Truck #',
                'bilty_no'                  => 'Bilty #',
                'arrival_purchase_order_id' => 'Contract / PO',
                'product_id'                => 'Product',
                'location_id'               => 'Location',
                'loading_date'              => 'Loading Date',
                'loading_weight'            => 'Loading Weight',
                'bags'                      => 'Bags',
                'bag_weight'                => 'Bag Weight',
                'first_weight'              => 'First Weight (Gross)',
                'second_weight'             => 'Second Weight (Tare)',
                'net_weight'                => 'Net Weight',
                'first_qc_status'           => '1st QC Status',
                'second_qc_status'          => '2nd QC Status',
                'freight_status'            => 'Freight Status',
                'arrival_slip_status'       => 'Arrival Slip Status',
                'is_ticket_verified'        => 'Is Ticket Verified',
                'ticket_verified_by'        => 'Ticket Verified By',
                'verify_at'                 => 'Verified At',
                'remarks'                   => 'Remarks',
                'status'                    => 'Status',
            ],
            'relation_resolvers' => [
                'arrival_purchase_order_id' => fn($val) => \App\Models\ArrivalPurchaseOrder::find($val)?->contract_no ?? $val,
                'product_id'                => fn($val) => \App\Models\Product::find($val)?->name ?? $val,
                'location_id'               => fn($val) => \App\Models\Master\CompanyLocation::find($val)?->name ?? $val,
                'ticket_verified_by'        => fn($val) => \App\Models\User::find($val)?->name ?? $val,
                'is_ticket_verified'        => fn($val) => ($val == 1 || $val === '1' || $val === true) ? 'Yes' : 'No',
            ]
        ];
    }
}

