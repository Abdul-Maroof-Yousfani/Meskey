<?php

namespace App\Services\Finance;

use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use App\Models\Master\Account\Account;
use App\Models\Master\Account\Transaction;
use App\Models\ReceiptVoucher;
use Illuminate\Validation\ValidationException;

/**
 * All ledger postings of the loan module go through this service.
 *
 *   Disbursement RV    Dr Bank account (asset)        / Cr Liability account of loan type  loan amount
 *
 *   Settlement         Dr Liability account           / Cr Bank account (asset)            principal part
 *                      Dr Markup account of loan type / Cr Bank account (asset)            interest part
 *
 *   USD loan           Principal is cleared at the loan's own rate. Paid at another rate, the difference goes to
 *                      Exchange Gain/Loss: loss Dr Exchange / Cr Bank, gain Dr Liability / Cr Exchange
 *
 * Rows of one document carry action = "<document>:<id>", so re-posting removes the old rows first.
 */
class LoanLedgerService
{
    // Voucher type ids (transaction_voucher_types)
    const RV_VOUCHER_TYPE = 4;
    const PV_VOUCHER_TYPE = 1; // same id Payment Voucher posts with

    // accounts.table_name marker, shared with the Export and Forward Booking ledgers
    private const EXCHANGE_ACCOUNT = 'export_exchange_gain_loss';

    /**
     * Loan amount received in the bank against a disbursement.
     */
    public function postDisbursementReceipt(LoanSettlement $settlement, ReceiptVoucher $rv, int $loanAccountId, int $bankAccountId, string $remarks): void
    {
        $common = [
            'action' => 'loan-disbursement:' . $settlement->id,
            'company_id' => $settlement->company_id,
            'voucher_date' => $rv->ledgerDate(),
        ];

        $this->reverse($common['action']);
        $this->postPair((float) $settlement->loan_amount, $bankAccountId, $loanAccountId, self::RV_VOUCHER_TYPE, $rv->unique_no, $remarks, $common);
    }

    /**
     * Re-posts every settlement of a disbursement. The interest / principal split of a settlement
     * depends on the earlier ones, so all of them are posted again after any change.
     */
    public function syncRepayments(LoanSettlement $disbursement): void
    {
        $disbursement->load('bank', 'loanType', 'receiptVoucher.items');

        foreach ($disbursement->repayments()->with('bankAccount')->get() as $repayment) {
            $this->postRepayment($repayment, $disbursement);
        }
    }

    public function postRepayment(LoanRepayment $repayment, LoanSettlement $disbursement): void
    {
        $key = $this->repaymentKey($repayment);
        $this->reverse($key);

        $bankAccountId = $this->repaymentBankAccountId($repayment, $disbursement);
        $bankName = $disbursement->bank->name;
        $common = [
            'action' => $key,
            'company_id' => $disbursement->company_id,
            'voucher_date' => $repayment->payment_date->format('Y-m-d'),
        ];
        $ref = ' - Disbursement #' . $disbursement->id . ' (' . $repayment->voucher_no . ')';

        // Split is kept to 5 decimals, ledger to 2: the parts are rounded so they still add up to the amount paid
        $paid = round((float) $repayment->amount, 2);
        $interest = round((float) $repayment->interest_amount, 2);
        if ($disbursement->isUsdLoan()) {
            $principal = round((float) $repayment->principal_amount, 2);
            $exchange = round($paid - $interest - $principal, 2);
        } else {
            $principal = round($paid - $interest, 2);
            $exchange = 0.0;
        }

        // Gain: this part of the principal is cleared without paying it from the bank
        $principalFromBank = round($principal + min(0, $exchange), 2);
        if ($principalFromBank > 0) {
            $this->postPair($principalFromBank, $this->liabilityAccountId($disbursement), $bankAccountId,
                self::PV_VOUCHER_TYPE, $repayment->voucher_no, 'Loan principal paid to ' . $bankName . $ref, $common);
        }

        if ($exchange > 0) {
            $this->postPair($exchange, $this->exchangeAccountId(), $bankAccountId,
                self::PV_VOUCHER_TYPE, $repayment->voucher_no, 'Exchange loss on loan paid to ' . $bankName . $ref, $common);
        } elseif ($exchange < 0) {
            $this->postPair(-$exchange, $this->liabilityAccountId($disbursement), $this->exchangeAccountId(),
                self::PV_VOUCHER_TYPE, $repayment->voucher_no, 'Exchange gain on loan paid to ' . $bankName . $ref, $common);
        }

        if ($interest > 0) {
            $this->postPair($interest, $this->markupAccountId($disbursement), $bankAccountId,
                self::PV_VOUCHER_TYPE, $repayment->voucher_no, 'Loan markup paid to ' . $bankName . $ref, $common);
        }
    }

    /**
     * Stops with a validation error when an account needed for posting is missing. Call before saving:
     * loan tables can be MyISAM, where a failed transaction does not undo the saved settlement.
     */
    public function ensureAccounts(LoanSettlement $disbursement, bool $withMarkup): void
    {
        $this->liabilityAccountId($disbursement);
        if ($disbursement->isUsdLoan()) {
            $this->exchangeAccountId();
        }

        if ($withMarkup || $disbursement->repayments()->where('includes_interest', true)->exists()) {
            $this->markupAccountId($disbursement);
        }
    }

    /**
     * Liability account of the loan type for this bank. Once the RV is made, its account is used, so the loan
     * is paid off in the account it was credited to even if the loan type is changed later.
     */
    public function liabilityAccountId(LoanSettlement $disbursement): int
    {
        $id = $disbursement->receiptVoucher?->items->first()?->account_id;

        return $id && Account::whereKey($id)->exists() ? (int) $id : $this->loanTypeAccountId($disbursement, 'liabilityAccountFor', 'Liability');
    }

    public function markupAccountId(LoanSettlement $disbursement): int
    {
        return $this->loanTypeAccountId($disbursement, 'markupAccountFor', 'Markup');
    }

    private function exchangeAccountId(): int
    {
        $id = Account::where('table_name', self::EXCHANGE_ACCOUNT)->value('id');
        if (!$id) {
            throw ValidationException::withMessages(['ledger' => 'Ledger account "Exchange Gain/Loss" not found. Please run the forward booking ledger migration.']);
        }

        return (int) $id;
    }

    // Account set on the loan type for the bank of the disbursement
    private function loanTypeAccountId(LoanSettlement $disbursement, string $method, string $label): int
    {
        $account = $disbursement->loanType?->{$method}($disbursement->master_bank_id);

        if (!$account) {
            throw ValidationException::withMessages([
                'loan_type' => $label . ' account of ' . $disbursement->bank->name . ' is not set on loan type "'
                    . $disbursement->loan_type_label . '". Set it in Loan Types first.',
            ]);
        }

        return (int) $account->id;
    }

    // Settlement deleted: its ledger rows go too
    public function reverseRepayment(LoanRepayment $repayment): void
    {
        $this->reverse($this->repaymentKey($repayment));
    }

    private function repaymentKey(LoanRepayment $repayment): string
    {
        return 'loan-repayment:' . $repayment->id;
    }

    // Selected bank account, else the account the loan was received in
    private function repaymentBankAccountId(LoanRepayment $repayment, LoanSettlement $disbursement): int
    {
        $id = $repayment->bankAccount->account_id ?? $disbursement->receiptVoucher->account_id ?? null;
        if (!$id) {
            throw new \RuntimeException('Bank account of settlement ' . $repayment->voucher_no . ' has no chart of account.');
        }

        return (int) $id;
    }

    private function reverse(string $key): void
    {
        Transaction::where('action', $key)->delete();
    }

    /**
     * One balanced entry: debit one account, credit the other with the same amount.
     */
    private function postPair(float $amount, int $debitAccountId, int $creditAccountId, int $voucherTypeId, string $voucherNo, string $remarks, array $common): void
    {
        createTransaction($amount, $debitAccountId, $voucherTypeId, $voucherNo, 'debit', 'no', $common + [
            'counter_account_id' => $creditAccountId,
            'remarks' => $remarks,
        ]);
        createTransaction($amount, $creditAccountId, $voucherTypeId, $voucherNo, 'credit', 'no', $common + [
            'counter_account_id' => $debitAccountId,
            'remarks' => $remarks,
        ]);
    }
}
