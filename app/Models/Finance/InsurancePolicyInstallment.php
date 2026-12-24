<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class InsurancePolicyInstallment extends Model
{
    protected $table = 'insurance_policy_installments';

    protected $fillable = ['insurance_policy_id', 'installment_no', 'due_date', 'amount', 'payment_voucher_id'];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function policy()
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }

    public function paymentVoucher()
    {
        return $this->belongsTo(\App\Models\PaymentVoucher::class, 'payment_voucher_id');
    }

    // Approved or rejected vouchers are no longer changed from the policy
    public function isLocked(): bool
    {
        return $this->paymentVoucher
            && strtolower($this->paymentVoucher->am_approval_status ?? 'pending') !== 'pending';
    }
}
