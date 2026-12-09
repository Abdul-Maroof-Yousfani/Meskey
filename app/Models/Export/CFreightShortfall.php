<?php

namespace App\Models\Export;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CFreightShortfall extends Model
{
    protected $guarded = [];

    public function cFreight()
    {
        return $this->belongsTo(CFreight::class, 'c_freight_id');
    }

    public function rate()
    {
        return $this->belongsTo(CFreightRate::class, 'c_freight_rate_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
