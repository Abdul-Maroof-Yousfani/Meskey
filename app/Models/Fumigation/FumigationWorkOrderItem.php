<?php

namespace App\Models\Fumigation;

use Illuminate\Database\Eloquent\Model;

class FumigationWorkOrderItem extends Model
{
    protected $fillable = [
        'fumigation_work_order_id',
        'item_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
    ];

    public function workOrder()
    {
        return $this->belongsTo(FumigationWorkOrder::class, 'fumigation_work_order_id');
    }
}
