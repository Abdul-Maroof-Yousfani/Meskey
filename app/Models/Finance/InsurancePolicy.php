<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use App\Models\Master\Vendor;
use Illuminate\Database\Eloquent\Model;

class InsurancePolicy extends Model
{
    protected $table = 'insurance_policies';

    public const EXPIRY_ALERT_DAYS = 30;
    public const MAX_INSTALLMENTS_PER_YEAR = 4;
    // COA head for insurance expense; insurer expense accounts are under it
    public const EXPENSE_HEAD_PATH = '5-15';

    // Wording fields on the policy (field => label)
    public const TERMS = [
        'clauses' => 'Clauses',
        'conditions' => 'Conditions',
        'deductibles' => 'Deductibles',
        'description' => 'Description',
    ];

    // Charges added on top of the gross premium (field => label)
    public const CHARGES = [
        'admin_surcharge' => 'Administrative Surcharge',
        'federal_insurance_fee' => 'Federal Insurance Fee',
        'sales_tax' => 'Sales Tax / FED',
        'stamp_duty' => 'Stamp Duty',
        'other_charges' => 'Other Charges',
    ];

    public const VOUCHER_TYPES = [
        'bank_payment_voucher' => 'Bank Payment Voucher',
        'cash_payment_voucher' => 'Cash Payment Voucher',
    ];

    protected $fillable = [
        'company_id',
        'insurance_request_id',
        'insurance_type_id',
        'vendor_id',
        'master_bank_id',
        'address',
        'city_id',
        'ntn_no',
        'strn_no',
        'policy_no',
        'cover_note_no',
        'issue_date',
        'period_from',
        'period_to',
        'sum_insured',
        'gross_premium',
        'admin_surcharge',
        'admin_surcharge_rate',
        'federal_insurance_fee',
        'federal_insurance_fee_rate',
        'sales_tax',
        'sales_tax_rate',
        'stamp_duty',
        'stamp_duty_rate',
        'other_charges',
        'other_charges_rate',
        'net_premium',
        'voucher_type',
        'payment_account_id',
        'expense_account_id',
        'clauses',
        'conditions',
        'deductibles',
        'description',
        'renewed_from_id',
        'status',
        'remarks',
        'attachment',
        'attachment_name',
        'created_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'period_from' => 'date',
        'period_to' => 'date',
        'sum_insured' => 'decimal:2',
        'gross_premium' => 'decimal:2',
        'admin_surcharge' => 'decimal:2',
        'admin_surcharge_rate' => 'decimal:4',
        'federal_insurance_fee' => 'decimal:2',
        'federal_insurance_fee_rate' => 'decimal:4',
        'sales_tax' => 'decimal:2',
        'sales_tax_rate' => 'decimal:4',
        'stamp_duty' => 'decimal:2',
        'stamp_duty_rate' => 'decimal:4',
        'other_charges' => 'decimal:2',
        'other_charges_rate' => 'decimal:4',
        'net_premium' => 'decimal:2',
    ];

    // Insurance type list shows a cached policies count: refresh it when policies change
    protected static function booted(): void
    {
        static::saved(fn () => InsuranceType::flushModelCache());
        static::deleted(fn () => InsuranceType::flushModelCache());
    }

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
        return $this->hasMany(InsurancePolicyItem::class, 'insurance_policy_id');
    }

    public function request()
    {
        return $this->belongsTo(InsuranceRequest::class, 'insurance_request_id');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(\App\Models\Master\Account\Account::class, 'payment_account_id');
    }

    public function expenseAccount()
    {
        return $this->belongsTo(\App\Models\Master\Account\Account::class, 'expense_account_id');
    }

    public function installments()
    {
        return $this->hasMany(InsurancePolicyInstallment::class, 'insurance_policy_id')->orderBy('installment_no');
    }

    // 4 per policy year; a 2 year policy can have 8
    public static function maxInstallments($from, $to): int
    {
        $months = \Carbon\Carbon::parse($from)->diffInMonths(\Carbon\Carbon::parse($to)->addDay());
        return self::MAX_INSTALLMENTS_PER_YEAR * max(1, (int) ceil(round($months, 2) / 12));
    }

    public function claims()
    {
        return $this->hasMany(InsuranceClaim::class, 'insurance_policy_id');
    }

    public function renewedFrom()
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function renewal()
    {
        return $this->hasOne(self::class, 'renewed_from_id');
    }

    // Active and not expired yet (running or starting later)
    public function scopeNotExpired($q)
    {
        return $q->where('status', 'active')->whereDate('period_to', '>=', now()->toDateString());
    }

    public function scopeActiveOn($q, string $date)
    {
        return $q->where('status', 'active')
            ->whereDate('period_from', '<=', $date)
            ->whereDate('period_to', '>=', $date);
    }

    // active | expiring | expired | upcoming | cancelled
    public function getCoverStatusAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }
        $today = now()->startOfDay();
        if ($this->period_from->gt($today)) {
            return 'upcoming';
        }
        if ($this->period_to->lt($today)) {
            return 'expired';
        }
        return $today->diffInDays($this->period_to) <= self::EXPIRY_ALERT_DAYS ? 'expiring' : 'active';
    }

    public function getDaysLeftAttribute(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->period_to, false);
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment ? asset('storage/' . $this->attachment) : null;
    }
}
