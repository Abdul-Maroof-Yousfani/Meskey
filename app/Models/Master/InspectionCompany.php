<?php

namespace App\Models\Master;

use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InspectionCompany extends Model
{
    use HasFactory, Cacheable; // master data: queries cache (app/Traits/Cacheable.php)
        protected $fillable = [
        'company_id',
        'name',
        'description',
        'status',
    ];

    /** Commodity wise rates (parent product => rate) */
    public function rates()
    {
        return $this->hasMany(InspectionCompanyRate::class);
    }

    /** Rate of a parent commodity, null when none is set */
    public function rateFor(int $parentProductId): ?InspectionCompanyRate
    {
        return $this->rates()->where('product_id', $parentProductId)->first();
    }
}
