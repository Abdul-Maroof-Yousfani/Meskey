<?php

namespace App\Services\Finance;

use App\Models\Finance\InsurancePolicy;
use App\Models\Finance\InsurancePolicyInstallment;
use App\Models\PaymentVoucher;
use App\Models\PaymentVoucherData;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pending direct payment vouchers of insurance policy installments.
 * A voucher is made on the installment's due date, not before:
 * on policy save for dates up to today, by the scheduler (insurance:generate-due-vouchers) for later dates.
 */
class InsuranceVoucherService
{
    public function isDue(InsurancePolicyInstallment $inst): bool
    {
        return $inst->due_date->toDateString() <= now()->toDateString();
    }

    // Called on policy save: due installments get their voucher, future ones lose a pending one
    public function syncOnSave(InsurancePolicy $policy, InsurancePolicyInstallment $inst, int $count): void
    {
        if ($this->isDue($inst)) {
            $this->sync($policy, $inst, $count);
            return;
        }

        $inst->load('paymentVoucher');
        if (!$inst->isLocked() && $inst->payment_voucher_id) {
            $this->delete($inst);
            $inst->update(['payment_voucher_id' => null]);
        }
    }

    // One pending direct payment voucher per installment, dated on its due date
    public function sync(InsurancePolicy $policy, InsurancePolicyInstallment $inst, int $count): void
    {
        $inst->load('paymentVoucher');
        if ($inst->isLocked()) {
            return;
        }

        $pv = $inst->paymentVoucher;
        $dueDate = $inst->due_date->toDateString();
        $prefix = $policy->voucher_type === 'bank_payment_voucher' ? 'BPV' : 'CPV';

        // Number follows the voucher type and date, so renumber when either changes
        if (!$pv || $pv->voucher_type !== $policy->voucher_type || $pv->pv_date->toDateString() !== $dueDate) {
            $uniqueNo = generateUniqueNumberByDate('payment_vouchers', $prefix . '-' . $inst->due_date->format('m-d-Y') . '-', null, 'unique_no', false);
        }

        $remarks = sprintf('Insurance premium installment %d of %d - Policy # %s%s',
            $inst->installment_no, $count, $policy->policy_no,
            $policy->insurer ? ' - ' . $policy->insurer->name : '');

        $header = [
            'pv_date' => $dueDate,
            'voucher_type' => $policy->voucher_type,
            'account_id' => $policy->payment_account_id,
            'ref_bill_no' => $policy->policy_no,
            'bill_date' => $policy->issue_date,
            'module_type' => 'insurance_installment',
            'module_id' => $inst->id,
            'remarks' => $remarks,
            'total_amount' => $inst->amount,
            'is_direct' => 1,
        ] + (isset($uniqueNo) ? ['unique_no' => $uniqueNo] : []);

        if ($pv) {
            $pv->update($header);
            $pv->paymentVoucherData()->delete();
        } else {
            $pv = PaymentVoucher::create($header);
            $inst->update(['payment_voucher_id' => $pv->id]);
        }

        PaymentVoucherData::create([
            'payment_voucher_id' => $pv->id,
            'account_id' => $policy->expense_account_id,
            'amount' => $inst->amount,
            'tax_amount' => 0,
            'net_amount' => $inst->amount,
            'description' => $remarks,
            'reference_type' => 'insurance_installment',
            'reference_id' => $inst->id,
        ]);
    }

    // Only pending vouchers reach here
    public function delete(InsurancePolicyInstallment $inst): void
    {
        if ($pv = $inst->paymentVoucher) {
            $pv->paymentVoucherData()->delete();
            $pv->delete();
        }
    }

    /**
     * Scheduler: vouchers of installments due up to today that have none yet (active policies only).
     * Past days are caught up too, in case the scheduler did not run.
     */
    public function generateDue(): array
    {
        $created = [];

        $ids = InsurancePolicyInstallment::whereNull('payment_voucher_id')
            ->whereDate('due_date', '<=', now()->toDateString())
            ->whereHas('policy', fn ($q) => $q->where('status', 'active'))
            ->orderBy('due_date')
            ->pluck('id');

        foreach ($ids as $id) {
            try {
                $pvNo = DB::transaction(function () use ($id) {
                    // Lock the row: a policy save at the same moment must not make a second voucher
                    $inst = InsurancePolicyInstallment::lockForUpdate()->find($id);
                    if (!$inst || $inst->payment_voucher_id) {
                        return null;
                    }

                    $policy = InsurancePolicy::with('insurer')->find($inst->insurance_policy_id);
                    if (!$policy || $policy->status !== 'active') {
                        return null;
                    }

                    // No user in the console: audit log and approvals show the policy creator
                    $creator = User::find($policy->created_by);
                    if ($creator) {
                        Auth::setUser($creator);
                    }

                    $this->sync($policy, $inst, $policy->installments()->count());

                    return $inst->fresh('paymentVoucher')->paymentVoucher->unique_no ?? null;
                });

                if ($pvNo) {
                    $created[] = $pvNo;
                }
            } catch (\Throwable $e) {
                Log::error("Insurance installment #$id voucher failed: " . $e->getMessage());
            }
        }

        return $created;
    }
}
