<?php

namespace App\Models\Export;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportDeliveryChallanData extends Model
{
    use HasFactory;

    protected $table = 'delivery_challan_data';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

    public function deliveryChallan()
    {
        return $this->belongsTo(ExportDeliveryChallan::class, 'delivery_challan_id');
    }

    public function deliveryOrderData()
    {
        return $this->belongsTo(ExportDeliveryOrderPackingItem::class, 'do_data_id');
    }

    public function exportPackingItem()
    {
        return $this->belongsTo(ExportDeliveryOrderPackingItem::class, 'do_data_id');
    }

    public function loadingProgramItem()
    {
        return $this->belongsTo(\App\Models\Sales\LoadingProgramItem::class, 'ticket_id');
    }

    // Stock and ledger are posted when the DC is approved (App\Services\Export\ExportLedgerService),
    // not when its lines are created.
}

