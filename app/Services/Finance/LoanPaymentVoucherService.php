<?php

namespace App\Services\Finance;

use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use App\Models\PaymentVoucher;
use App\Models\PaymentVoucherData;

/**
 * Direct payment vouchers of loan settlements. The ledger is posted when the voucher is approved,
 * see PaymentVoucher::buildTransactionEntries().
 */
class LoanPaymentVoucherService
{
    // For now: approved as soon as the settlement is saved, like the other PVs. False: waits for approval
    private const AUTO_APPROVE = true;

    public function __construct(private LoanLedgerService $ledger)
    {
    }

    /**
     * Makes the voucher of the saved settlement if it has none, and updates the pending vouchers of the others:
     * their interest / principal split depends on the earlier settlements.
     *
     * @return PaymentVoucher|null  the new voucher, if one was made
     */
    public function sync(LoanSettlement $disbursement, ?LoanRepayment $saved = null): ?PaymentVoucher
    {
        $disbursement->load('bank', 'loanType', 'receiptVoucher.items');
        $created = null;

        foreach ($disbursement->repayments()->with('bankAccount', 'paymentVoucher')->get() as $repayment) {
            if ($repayment->paymentVoucher) {
                if (!$repayment->isLocked()) {
                    $this->write($repayment, $disbursement);
                }
            } elseif ($saved && $saved->id === $repayment->id) {
                $created = $this->write($repayment, $disbursement);
            }
        }

        if (self::AUTO_APPROVE && $saved) {
            $this->autoApprove($saved);
        }

        return $created;
    }

    // Stays pending when it cannot be approved yet, e.g. an earlier settlement of the loan is not approved
    private function autoApprove(LoanRepayment $repayment): void
    {
        $pv = $repayment->fresh()->paymentVoucher; // fresh: the voucher may just have been made
        if ($pv && $pv->am_approval_status !== 'approved' && !$pv->validateBeforeApproval()) {
            $pv->autoApprove();
        }
    }

    // Settlement deleted: its pending voucher goes too, a rejected one stays as history
    public function delete(LoanRepayment $repayment): void
    {
        if ($pv = $repayment->paymentVoucher) {
            $pv->paymentVoucherData()->delete();
            $pv->delete();
        }
    }

    private function write(LoanRepayment $repayment, LoanSettlement $disbursement): PaymentVoucher
    {
        $pv = $repayment->paymentVoucher;
        $date = $repayment->payment_date;
        $lines = $this->ledger->repaymentLines($repayment, $disbursement);

        $header = [
            'pv_date' => $date->toDateString(),
            'voucher_type' => 'bank_payment_voucher',
            'account_id' => $this->ledger->repaymentBankAccountId($repayment, $disbursement),
            'module_type' => PaymentVoucher::LOAN_SETTLEMENT,
            'module_id' => $repayment->id,
            'total_amount' => round((float) $repayment->amount, 2),
            'is_direct' => 1,
        ];

        // Number follows the date, so renumber when it changes
        if (!$pv || $pv->pv_date->toDateString() !== $header['pv_date']) {
            $header['unique_no'] = generateUniqueNumberByDate('payment_vouchers', 'BPV-' . $date->format('m-d-Y') . '-', null, 'unique_no', false);
        }

        if ($pv) {
            // A reverted voucher goes back for approval once the settlement is saved again
            if ($pv->am_approval_status === 'reverted') {
                $header += ['am_approval_status' => 'pending', 'am_change_made' => 1];
            }
            $pv->update($header);
            $pv->paymentVoucherData()->delete();
        } else {
            $pv = PaymentVoucher::create($header + [
                'ref_bill_no' => 'LOAN-' . $disbursement->id,
                'bill_date' => $date->toDateString(),
                'remarks' => 'Loan settlement paid to ' . $disbursement->bank->name . ' (' . $disbursement->loan_type_label
                    . ') - Disbursement #' . $disbursement->id,
            ]);
            $repayment->update(['payment_voucher_id' => $pv->id]);
        }

        foreach ($lines as $line) {
            PaymentVoucherData::create([
                'payment_voucher_id' => $pv->id,
                'account_id' => $line['account_id'],
                'amount' => $line['amount'],
                'tax_amount' => 0,
                'net_amount' => $line['amount'],
                'description' => $line['description'],
                'reference_type' => PaymentVoucher::LOAN_SETTLEMENT,
                'reference_id' => $repayment->id,
            ]);
        }

        return $pv;
    }
}
