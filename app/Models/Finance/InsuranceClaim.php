<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class InsuranceClaim extends Model
{
    protected $table = 'insurance_claims';

    public const STATUSES = [
        'intimated' => 'Intimated',
        'under_survey' => 'Under Survey',
        'approved' => 'Approved',
        'settled' => 'Settled',
        'rejected' => 'Rejected',
    ];

    protected $fillable = [
        'company_id',
        'claim_no',
        'insurance_policy_id',
        'insurance_asset_id',
        'incident_date',
        'intimation_date',
        'loss_description',
        'claim_amount',
        'insurer_claim_ref',
        'surveyor_name',
        'survey_date',
        'approved_amount',
        'settled_amount',
        'settlement_date',
        'status',
        'remarks',
        'attachment',
        'attachment_name',
        'created_by',
    ];

    protected $casts = [
        'incident_date' => 'date',
        'intimation_date' => 'date',
        'survey_date' => 'date',
        'settlement_date' => 'date',
        'claim_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'settled_amount' => 'decimal:2',
    ];

    public function policy()
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }

    public function asset()
    {
        return $this->belongsTo(InsuranceAsset::class, 'insurance_asset_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment ? asset('storage/' . $this->attachment) : null;
    }
}
