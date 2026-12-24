<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class InsurancePolicyItem extends Model
{
    protected $table = 'insurance_policy_items';

    protected $fillable = [
        'insurance_policy_id',
        'insurance_asset_id',
        'market_value',
        'sum_insured',
        'rate',
        'premium',
    ];

    protected $casts = [
        'market_value' => 'decimal:2',
        'sum_insured' => 'decimal:2',
        'rate' => 'decimal:4',
        'premium' => 'decimal:2',
    ];

    public function policy()
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }

    public function asset()
    {
        return $this->belongsTo(InsuranceAsset::class, 'insurance_asset_id');
    }
}
