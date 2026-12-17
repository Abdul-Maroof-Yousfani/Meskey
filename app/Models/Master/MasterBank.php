<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Registered banks (e.g. for loans). Bank accounts live in App\Models\Export\Bank.
class MasterBank extends Model
{
    use HasFactory;

    protected $table = 'master_banks';

    protected $fillable = [
        'company_id',
        'name',
        'short_name',
        'description',
        'status',
    ];

    public function company()
    {
        return $this->belongsTo(\App\Models\Acl\Company::class, 'company_id');
    }
}
