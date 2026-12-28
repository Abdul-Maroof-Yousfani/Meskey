<?php

namespace App\Models\Finance;

use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Model;

class InsuranceType extends Model
{
    use Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

    protected $table = 'insurance_types';

    protected $fillable = ['company_id', 'name', 'description', 'status'];

    public function policies()
    {
        return $this->hasMany(InsurancePolicy::class, 'insurance_type_id');
    }
}
