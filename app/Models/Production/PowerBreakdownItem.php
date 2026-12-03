<?php

namespace App\Models\Production;

use App\Models\Master\PlantPowerSupply;
use Illuminate\Database\Eloquent\Model;

class PowerBreakdownItem extends Model
{
    protected $fillable = [
        'power_breakdown_id',
        'plant_power_supply_id',
        'power_supply_name',
        'start_units',
        'end_units',
        'consumption_kwh',
        'consumption_mwh',
        'avg_unit_cost',
        'total_cost',
        'total_prod_kgs',
        'per_kg_cost',
        'per_ton_cost',
    ];

    public function powerBreakdown()
    {
        return $this->belongsTo(PowerBreakdown::class);
    }

    public function powerSupply()
    {
        return $this->belongsTo(PlantPowerSupply::class, 'plant_power_supply_id');
    }
}
