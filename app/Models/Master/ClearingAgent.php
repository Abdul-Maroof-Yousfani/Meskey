<?php

namespace App\Models\Master;

use App\Traits\Cacheable;
use App\Models\Acl\Company;
use App\Models\ClearingAgentCompanyBankDetail;
use App\Models\ClearingAgentOwnerBankDetail;
use App\Models\Master\Account\Account;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClearingAgent extends Model
{
    use HasFactory, Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

    /** How the rate is applied on an Export DO / DC (rate_type column). */
    public const RATE_TYPES = [
        'per_container' => 'Per Container',
        'per_mt' => 'Per MT',
    ];

    protected $fillable = [
        'company_id',
        'unique_no',
        'name',
        'rate',
        'rate_type', // per_container / per_mt: how the rate is applied (Export DO accrual / DC actual)
        'account_id',
        'owner_name',
        'owner_mobile_no',
        'owner_cnic_no',
        'next_to_kin',
        'next_to_kin_mobile_no',
        'owner_bank_detail',
        'company_bank_detail',
        'prefix',
        'email',
        'phone',
        'address',
        'ntn',
        'stn',
        'attachment',
        'status',
        'company_location_ids',
    ];

    protected $casts = [
        'company_location_ids' => 'array',
        'rate' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function companyBankDetails()
    {
        return $this->hasMany(ClearingAgentCompanyBankDetail::class);
    }

    public function ownerBankDetails()
    {
        return $this->hasMany(ClearingAgentOwnerBankDetail::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function scopeForUserLocation($query, $user)
    {
        $companyLocation = $user->companyLocation;
        $locationId = $companyLocation ? $companyLocation->id : 1;

        return $query->whereJsonContains('company_location_ids', $locationId);
    }
}
