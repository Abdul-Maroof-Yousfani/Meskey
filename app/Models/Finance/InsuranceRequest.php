<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use App\Models\Master\Vendor;
use Illuminate\Database\Eloquent\Model;

class InsuranceRequest extends Model
{
    protected $table = 'insurance_requests';

    protected $fillable = [
        'company_id',
        'request_no',
        'request_date',
        'insurance_type_id',
        'vendor_id',
        'master_bank_id',
        'address',
        'city_id',
        'ntn_no',
        'strn_no',
        'period_from',
        'period_to',
        'sum_insured',
        'renewed_from_id',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'period_from' => 'date',
        'period_to' => 'date',
        'sum_insured' => 'decimal:2',
    ];

    public function type()
    {
        return $this->belongsTo(InsuranceType::class, 'insurance_type_id');
    }

    public function insurer()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function city()
    {
        return $this->belongsTo(\App\Models\City::class, 'city_id');
    }

    public function items()
    {
        return $this->hasMany(InsuranceRequestItem::class, 'insurance_request_id');
    }

    public function policy()
    {
        return $this->hasOne(InsurancePolicy::class, 'insurance_request_id');
    }

    public function renewedFrom()
    {
        return $this->belongsTo(InsurancePolicy::class, 'renewed_from_id');
    }
}
