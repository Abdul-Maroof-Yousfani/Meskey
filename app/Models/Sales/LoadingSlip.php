<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoadingSlip extends Model
{
    use HasFactory;

    protected $table = 'loading_slips';

    protected $fillable = [
        'loading_program_item_id',
        'customer',
        'commodity',
        'so_qty',
        'do_qty',
        'factory',
        'gala',
        'no_of_bags',
        'bag_size',
        'kilogram',
        'remarks',
        'delivery_order_id',
        'labour',
        'seal_no',
        'empty_bags',
        'extra_bags',
        'created_by',
        'company_id'
    ];

    protected $casts = [
        'so_qty' => 'decimal:2',
        'do_qty' => 'decimal:2',
        'bag_size' => 'decimal:2',
        'kilogram' => 'decimal:2',
        'no_of_bags' => 'integer'
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->type = 'sale_loading_slip';
        });

        static::updating(function ($model) {
            $model->type = 'sale_loading_slip';
        });

        static::addGlobalScope('sale_type', function ($builder) {
            $builder->where('loading_slips.type', 'sale_loading_slip');
        });
    }

    public function loadingProgramItem(): BelongsTo
    {
        return $this->belongsTo(LoadingProgramItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function secondWeighbridge() {
        return $this->hasOne(\App\Models\Sales\SecondWeighbridge::class, "loading_slip_id");
    }

    public function deliveryOrder() {
        return $this->belongsTo(\App\Models\Sales\DeliveryOrder::class, "delivery_order_id");
    }

    public function logs() {
        return $this->hasMany(\App\Models\Sales\LoadingSlipLog::class, "loading_slip_id");
    }

    /**
     * Check if this loading slip has a rejected dispatch QC (latest QC is rejected)
     */
    
    public function hasRejectedDispatchQc(): bool
    {
        $latestDispatchQc = $this->loadingProgramItem?->dispatchQc;
        
        if (!$latestDispatchQc || $latestDispatchQc->status !== 'reject') {
            return false;
        }
        
        return true;
    }

    /**
     * Get the latest rejected dispatch QC for this loading slip
     */
    public function getLatestRejectedDispatchQc()
    {
        return $this->loadingProgramItem?->latestRejectedDispatchQc;
    }

    /**
     * Check if loading slip can be edited
     * - Can edit if no dispatch QC exists
     * - Can edit if the latest dispatch QC is rejected
     * - Cannot edit if an accepted dispatch QC exists
     */
    public function canBeEdited(): bool
    {
        $loadingProgramItem = $this->loadingProgramItem;
        
        if (!$loadingProgramItem) {
            return true;
        }

        if ($this->mustReduceForClosedDeliveryOrder()) {
            return true;
        }
        
        // If there's an accepted dispatch QC, editing is not allowed
        if ($loadingProgramItem->hasAcceptedDispatchQc()) {
            return false;
        }
        
        // If no dispatch QC exists or latest is rejected, editing is allowed
        return true;
    }

    /**
     * A DO of the truck was closed after this slip was made, so the slip is now for more than can go.
     * It has to come down before weighing, even after Dispatch QC, because bags and labour are taken from it.
     */
    public function mustReduceForClosedDeliveryOrder(): bool
    {
        $item = $this->loadingProgramItem;
        if (!$item || $this->secondWeighbridge || !$item->hasAnyClosedDeliveryOrder() || $item->allDeliveryOrdersClosed()) {
            return false;
        }

        return (float) $this->kilogram > $item->openQtyBalance() + 0.01;
    }

    /**
     * Ticket ka Sale Order close ho ya saare Delivery Orders close hon to slip pe koi kaam nahi ho sakta
     * (update() bhi yahi rokta hai). Band ho to wajah, warna null.
     */
    public function operationLockReason(): ?string
    {
        $item = $this->loadingProgramItem;
        if (!$item) {
            return null;
        }
        if ($item->hasClosedSaleOrder()) {
            return 'The Sale Order linked to this Loading Slip has been closed. Operations are locked.';
        }
        if ($item->allDeliveryOrdersClosed()) {
            return 'The Delivery Order linked to this ticket has been closed. Operations are locked.';
        }
        return null;
    }

    /**
     * Delete kab nahi ho sakti: Dispatch QC accept ho chuki ho ya second weighbridge ho chuka ho.
     * Band ho to wajah, warna null.
     */
    public function deleteBlockReason(): ?string
    {
        if ($this->secondWeighbridge) {
            return 'This Loading Slip cannot be deleted because its Second Weighbridge has been done.';
        }
        if ($this->loadingProgramItem && $this->loadingProgramItem->hasAcceptedDispatchQc()) {
            return 'This Loading Slip cannot be deleted because its Dispatch QC has been accepted.';
        }
        return null;
    }

    public function scopeWhereDoStatusNotClosed($query){
        return $query->whereHas('loadingProgramItem.deliveryOrders', function ($q) {
            $q->where('do_status', '!=', 'closed');
        });
    }
}
