<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class InsuranceRequestItem extends Model
{
    protected $table = 'insurance_request_items';

    protected $fillable = ['insurance_request_id', 'insurance_asset_id', 'market_value', 'sum_insured'];

    protected $casts = [
        'market_value' => 'decimal:2',
        'sum_insured' => 'decimal:2',
    ];

    public function request()
    {
        return $this->belongsTo(InsuranceRequest::class, 'insurance_request_id');
    }

    public function asset()
    {
        return $this->belongsTo(InsuranceAsset::class, 'insurance_asset_id');
    }
}
