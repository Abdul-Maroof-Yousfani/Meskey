<?php

namespace App\Models\Finance;

use App\Models\Export\Bank;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ForwardBooking extends Model
{
    use SoftDeletes;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED_OUT = 'closed_out';

    protected $guarded = [];

    protected $casts = [
        'booking_date' => 'date',
        'option_date' => 'date',
        'expiry_date' => 'date',
        'close_out_date' => 'date',
        'amount' => 'decimal:2',
        'rate' => 'decimal:4',
        'close_out_spot_rate' => 'decimal:4',
        'close_out_amount' => 'decimal:2',
        'close_out_profit_loss' => 'decimal:2',
        'close_out_voucher_posted_at' => 'datetime',
    ];

    public function bankAccount()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /** Direct Payment Voucher of the posted close out voucher. */
    public function closeOutPaymentVoucher()
    {
        return $this->belongsTo(\App\Models\PaymentVoucher::class, 'close_out_payment_voucher_id');
    }

    public function realizationLines()
    {
        return $this->hasMany(ForwardBookingRealizationLine::class, 'forward_booking_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForCurrentCompany(Builder $query): Builder
    {
        $company = getCurrentCompany();

        return $query->when($company, fn ($q) => $q->where('company_id', $company->id));
    }

    /**
     * Realized amount and the number of realization lines.
     * Lines of deleted realizations are removed with them, so plain sums are enough.
     */
    public function scopeWithTotals(Builder $query): Builder
    {
        return $query
            ->withSum('realizationLines as realized_amount', 'amount')
            ->withCount('realizationLines as realization_count');
    }

    public function getBankLabelAttribute(): string
    {
        $bank = $this->bankAccount;

        return $bank ? trim($bank->bank_name . ($bank->branch ? ', ' . $bank->branch : '')) : '-';
    }

    public function getBankAddressAttribute(): ?string
    {
        return $this->bankAccount?->bank_address;
    }

    public function getRealizedAttribute(): float
    {
        // withTotals() gives NULL when a booking has no lines yet: that is 0, not "not loaded"
        // (?? would run the sum query again on every call, several times per booking in the list)
        if (array_key_exists('realized_amount', $this->attributes)) {
            return (float) $this->attributes['realized_amount'];
        }

        return (float) $this->realizationLines()->sum('amount');
    }

    /**
     * Received: once the close out voucher of the booking is posted, all of its realized amount is
     * received. Before that it stays under Realized (voucher pending).
     */
    public function getRvTotalAttribute(): float
    {
        return $this->close_out_state === 'posted' ? $this->realized : 0.0;
    }

    /** Realized, close out voucher not posted yet. */
    public function getRealizationPendingAttribute(): float
    {
        return max($this->realized - $this->rv_total, 0);
    }

    /** Booking amount - realized amount. */
    public function getRemainingAttribute(): float
    {
        return max(round((float) $this->amount - $this->realized, 2), 0);
    }

    public function getIsClosedOutAttribute(): bool
    {
        return $this->status === self::STATUS_CLOSED_OUT;
    }

    /**
     * Where the close out voucher stands: open (not closed out), pending (closed out, voucher not
     * posted) or posted. Load closeOutPaymentVoucher with the booking to avoid a query per booking.
     */
    public function getCloseOutStateAttribute(): string
    {
        if (!$this->is_closed_out) {
            return 'open';
        }

        return $this->closeOutPaymentVoucher ? 'posted' : 'pending';
    }

    /** Amount still open for new realizations (nothing once closed out). */
    public function getAvailableAttribute(): float
    {
        return $this->is_closed_out ? 0 : $this->remaining;
    }

    /** Expiry date has passed (the booking can no longer be realized). */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->lt(today());
    }

    /** Close out: from the expiry date onwards (expiry day included), while a balance is still open. */
    public function getCanCloseOutAttribute(): bool
    {
        return !$this->is_closed_out
            && $this->expiry_date && $this->expiry_date->lte(today())
            && $this->remaining > 0;
    }

    public function getStatusLabelAttribute(): string
    {
        return match (true) {
            $this->is_closed_out => 'Closed out',
            $this->realized <= 0 => 'Open',
            $this->remaining > 0 => 'Partially realized',
            default => 'Fully realized',
        };
    }

    public function getStatusClassAttribute(): string
    {
        return [
            'Closed out' => 'badge-secondary',
            'Open' => 'badge-info',
            'Partially realized' => 'badge-warning',
            'Fully realized' => 'badge-success',
        ][$this->status_label];
    }
}
