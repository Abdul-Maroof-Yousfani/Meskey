<?php

namespace App\Models\Finance;

use App\Models\Master\ArrivalLocation;
use App\Models\Master\CompanyLocation;
use App\Models\Master\Plant;
use App\Models\Master\ProductionMachine;
use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Model;

class InsuranceAsset extends Model
{
    use Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

    protected $table = 'insurance_assets';

    public const CATEGORIES = [
        'building' => 'Building',
        'plant' => 'Plant',
        'machine' => 'Machine',
        'stock' => 'Stock (Godown)',
        'vehicle' => 'Vehicle',
        'other' => 'Other',
    ];

    // Category => existing table it can be picked from
    public const SOURCES = [
        'building' => ['type' => 'company_location', 'model' => CompanyLocation::class],
        'plant' => ['type' => 'plant', 'model' => Plant::class],
        'machine' => ['type' => 'production_machine', 'model' => ProductionMachine::class],
        'stock' => ['type' => 'arrival_location', 'model' => ArrivalLocation::class],
    ];

    protected $fillable = [
        'company_id',
        'asset_code',
        'category',
        'source_type',
        'source_id',
        'name',
        'company_location_id',
        'registration_no',
        'purchase_value',
        'market_value',
        'valuation_date',
        'description',
        'status',
        'created_by',
    ];

    protected $casts = [
        'purchase_value' => 'decimal:2',
        'market_value' => 'decimal:2',
        'valuation_date' => 'date',
    ];

    public function location()
    {
        return $this->belongsTo(CompanyLocation::class, 'company_location_id');
    }

    public function policyItems()
    {
        return $this->hasMany(InsurancePolicyItem::class, 'insurance_asset_id');
    }

    public function claims()
    {
        return $this->hasMany(InsuranceClaim::class, 'insurance_asset_id');
    }

    // Policy lines whose policy is active today
    public function loanSecurities()
    {
        return $this->hasMany(BankLoanLimitSecurity::class, 'insurance_asset_id');
    }

    public function activeCover()
    {
        return $this->hasMany(InsurancePolicyItem::class, 'insurance_asset_id')
            ->whereHas('policy', fn ($q) => $q->activeOn(now()->toDateString()));
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}
