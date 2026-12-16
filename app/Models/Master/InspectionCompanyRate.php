<?php

namespace App\Models\Master;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

/** Inspection rate of a company for one parent commodity (PKR, one amount per Export DO). */
class InspectionCompanyRate extends Model
{
    protected $fillable = [
        'inspection_company_id',
        'product_id',
        'rate',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
    ];

    public function inspectionCompany()
    {
        return $this->belongsTo(InspectionCompany::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
