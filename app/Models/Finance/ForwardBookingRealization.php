<?php

namespace App\Models\Finance;

use App\Models\ReceiptVoucher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ForwardBookingRealization extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'realization_date' => 'date',
    ];

    public function eforms()
    {
        return $this->hasMany(ForwardBookingRealizationEform::class, 'forward_booking_realization_id');
    }

    public function lines()
    {
        return $this->hasMany(ForwardBookingRealizationLine::class, 'forward_booking_realization_id');
    }

    public function adjustments()
    {
        return $this->hasMany(ForwardBookingRealizationAdjustment::class, 'forward_booking_realization_id');
    }

    public function receiptVoucher()
    {
        return $this->belongsTo(ReceiptVoucher::class, 'receipt_voucher_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Used from the E-Forms in this realization (converted + nostro; adjustments are not deducted). */
    public function getReceivedTotalAttribute(): float
    {
        return round((float) $this->eforms->sum('amount'), 2);
    }

    public function getConvertedTotalAttribute(): float
    {
        return round((float) $this->lines->sum('amount'), 2);
    }

    public function getNostroTotalAttribute(): float
    {
        return round((float) $this->lines->sum('charges'), 2);
    }

    public function getAdjustmentTotalAttribute(): float
    {
        return round((float) $this->adjustments->sum('amount'), 2);
    }

    /** PKR received: each line's amount x its exchange rate. */
    public function getPkrTotalAttribute(): float
    {
        return round($this->lines->sum(fn ($line) => (float) $line->amount * (float) $line->rate), 2);
    }

    /** Average rate of the converted amount. */
    public function getAverageRateAttribute(): ?float
    {
        return $this->converted_total > 0 ? round($this->pkr_total / $this->converted_total, 4) : null;
    }

    /** Lines on a closed out booking are final. Needs lines.booking loaded. */
    public function getIsEditableAttribute(): bool
    {
        return !$this->lines->contains(fn ($line) => $line->booking?->is_closed_out);
    }

    public function getRvLabelAttribute(): ?string
    {
        return $this->receiptVoucher?->unique_no ?? ($this->receipt_voucher_id ? 'RV #' . $this->receipt_voucher_id : null);
    }

    public function scopeForCurrentCompany(Builder $query): Builder
    {
        $company = getCurrentCompany();

        return $query->when($company, fn ($q) => $q->where('company_id', $company->id));
    }
}
