<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class FumigationCompanyRate extends Model
{
    protected $fillable = [
        'fumigation_company_id',
        'start_date',
        'end_date',
        'rate',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'rate' => 'decimal:2',
    ];

    public function fumigationCompany()
    {
        return $this->belongsTo(FumigationCompany::class);
    }
}
