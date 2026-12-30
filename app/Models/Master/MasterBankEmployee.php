<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class MasterBankEmployee extends Model
{
    protected $table = 'master_bank_employees';

    protected $fillable = [
        'master_bank_id',
        'name',
        'phone',
        'designation',
    ];

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }
}
