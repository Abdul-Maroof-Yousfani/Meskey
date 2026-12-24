<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class BankLoanLimitSecurity extends Model
{
    protected $table = 'bank_loan_limit_securities';

    protected $fillable = [
        'bank_loan_limit_id',
        'insurance_asset_id',
        'description',
        'value',
        'attachment',
        'attachment_name',
    ];

    protected $casts = [
        'value' => 'decimal:2',
    ];

    public function limit()
    {
        return $this->belongsTo(BankLoanLimit::class, 'bank_loan_limit_id');
    }

    public function asset()
    {
        return $this->belongsTo(InsuranceAsset::class, 'insurance_asset_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment ? asset('storage/' . $this->attachment) : null;
    }
}
