<?php

namespace App\Models\Master;

use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlantPowerSupply extends Model
{
    use HasFactory, Cacheable;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'status',
        'created_by',
    ];

    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
