<?php

namespace App\Services\Finance;

use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use App\Models\Master\Account\Account;
use App\Models\Master\Account\Transaction;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use Illuminate\Validation\ValidationException;

/**
 * All ledger postings of the loan module go through this service.
 *
 *   Disbursement RV    Dr Bank account (asset)        / Cr Liability account of loan type  loan amount
 *                      (posted when the RV is approved, see ReceiptVoucher::onApprovalComplete)
 *
 *   Settlement PV      Dr Liability account           / Cr Bank account (asset)            principal part
 *                      Dr Markup account of loan type / Cr Bank account (asset)            interest part
 *                      (posted when the PV is approved, see PaymentVoucher::buildTransactionEntries)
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

    // accounts.table_name marker, shared with the Export and Forward Booking ledgers
    private const EXCHANGE_ACCOUNT = 'export_exchange_gain_loss';

    /**
     * Loan amount received in the bank against a disbursement. Called when its RV is approved;
     * posts what the RV holds at that time, as a pending RV can still be edited.
     */
    public function postDisbursementReceipt(LoanSettlement $settlement, ReceiptVoucher $rv): void
    {
        $common = [
            'action' => 'loan-disbursement:' . $settlement->id,
            'company_id' => $settlement->company_id,
            'voucher_date' => $rv->ledgerDate(),
        ];

        $this->reverseDisbursementReceipt($settlement);
        foreach ($rv->items()->get() as $item) {
            if ((float) $item->net_amount > 0) {
                $this->postPair((float) $item->net_amount, (int) $rv->account_id, (int) $item->account_id,
                    self::RV_VOUCHER_TYPE, $rv->unique_no, (string) ($item->line_desc ?: $rv->remarks), $common);
            }
        }
    }

    public function reverseDisbursementReceipt(LoanSettlement $settlement): void
    {
        $this->reverse('loan-disbursement:' . $settlement->id);
    }

    /**
     * PKR parts of a settlement at 2 decimals. The split is kept to 5 decimals, so the parts are rounded
     * in a way that they still add up to the amount paid. Exchange: loss positive, gain negative.
     */
    private function repaymentParts(LoanRepayment $repayment, LoanSettlement $disbursement): array
    {
        $paid = round((float) $repayment->amount, 2);
        $interest = round((float) $repayment->interest_amount, 2);
        if ($disbursement->isUsdLoan()) {
            $principal = round((float) $repayment->principal_amount, 2);
            $exchange = round($paid - $interest - $principal, 2);
        } else {
            $principal = round($paid - $interest, 2);
            $exchange = 0.0;
        }

        return [
            // Gain: this part of the principal is cleared without paying it from the bank
            'principal_from_bank' => round($principal + min(0, $exchange), 2),
            'exchange' => $exchange,
            'interest' => $interest,
        ];
    }

    /**
     * What the bank pays in a settlement, one line per account: the lines of its payment voucher.
     *
     * @return array<int, array{account_id: int, amount: float, description: string}>
     */
    public function repaymentLines(LoanRepayment $repayment, LoanSettlement $disbursement): array
    {
        $parts = $this->repaymentParts($repayment, $disbursement);
        $to = ' paid to ' . $disbursement->bank->name . ' - Disbursement #' . $disbursement->id . ' (' . $repayment->voucher_no . ')';
        $lines = [];

        if ($parts['principal_from_bank'] > 0) {
            $lines[] = ['account_id' => $this->liabilityAccountId($disbursement), 'amount' => $parts['principal_from_bank'], 'description' => 'Loan principal' . $to];
        }
        if ($parts['exchange'] > 0) {
            $lines[] = ['account_id' => $this->exchangeAccountId(), 'amount' => $parts['exchange'], 'description' => 'Exchange loss on loan' . $to];
        }
        if ($parts['interest'] > 0) {
            $lines[] = ['account_id' => $this->markupAccountId($disbursement), 'amount' => $parts['interest'], 'description' => 'Loan markup' . $to];
        }

        return $lines;
    }

    /**
     * Ledger entries of a settlement, in the format of PaymentVoucher::buildTransactionEntries().
     * The payment voucher posts them when it is approved, and shows them before that.
     */
    public function repaymentEntries(LoanRepayment $repayment, PaymentVoucher $pv): array
    {
        $disbursement = $repayment->disbursement;
        $entries = [];
        $pair = function (float $amount, int $debitAccountId, int $creditAccountId, string $remarks) use (&$entries, $repayment, $disbursement, $pv) {
            foreach (['debit' => [$debitAccountId, $creditAccountId], 'credit' => [$creditAccountId, $debitAccountId]] as $type => [$accountId, $counterId]) {
                $entries[] = [
                    'amount' => $amount,
                    'account_id' => $accountId,
                    'type' => $type,
                    'additional' => [
                        'purpose' => 'BPV-' . $pv->id,
                        'action' => 'loan-repayment:' . $repayment->id,
                        'company_id' => $disbursement->company_id,
                        'voucher_date' => $pv->pv_date->format('Y-m-d'),
                        'counter_account_id' => $counterId,
                        'remarks' => $remarks,
                    ],
                ];
            }
        };

        foreach ($this->repaymentLines($repayment, $disbursement) as $line) {
            $pair($line['amount'], $line['account_id'], (int) $pv->account_id, $line['description']);
        }

        $gain = -$this->repaymentParts($repayment, $disbursement)['exchange'];
        if ($gain > 0) {
            $pair($gain, $this->liabilityAccountId($disbursement), $this->exchangeAccountId(),
                'Exchange gain on loan paid to ' . $disbursement->bank->name . ' - Disbursement #' . $disbursement->id . ' (' . $repayment->voucher_no . ')');
        }

        return $entries;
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

    // Selected bank account, else the account the loan was received in
    public function repaymentBankAccountId(LoanRepayment $repayment, LoanSettlement $disbursement): int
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
