<?php

namespace App\Services\Finance;

use App\Models\Finance\ForwardBooking;
use App\Models\Master\Account\Account;
use App\Models\Master\Account\Transaction;
use App\Models\PaymentVoucher;
use App\Models\PaymentVoucherData;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ledger of the Forward Booking close out voucher. Posting creates a Direct Payment Voucher (bank payment
 * voucher on the close out date, paid from the booking's bank, approved) and posts its entries under the
 * PV number, against the PV's Ref Bill No (booking no / contract no). Then the voucher is locked until
 * reversed: reverse removes the entries and the payment voucher.
 * Every posting is a pair (one debit row, one credit row of the same amount, pointing at each other
 * through counter_account_id). All rows carry action = "fb_close_out:<booking id>".
 *
 * gain / loss = (forward rate - spot rate) x close out amount:
 *   Total Amount         Dr Exchange Gain/Loss / Cr Bank   amount x spot rate
 *                        Dr Bank / Cr Exchange Gain/Loss   amount x forward rate
 *   Difference Amount    gain: Dr Bank / Cr Exchange Gain/Loss, loss: Dr Exchange Gain/Loss / Cr Bank
 */
class ForwardBookingLedgerService
{
    public const VT_CLOSE_OUT = 'FBC';
    public const PV_TYPE = 'bank_payment_voucher';
    public const PV_MODULE = 'forward_booking_close_out';

    public const SCENARIO_TOTAL = 'total';
    public const SCENARIO_DIFFERENCE = 'difference';
    public const SCENARIOS = [self::SCENARIO_TOTAL => 'Total Amount', self::SCENARIO_DIFFERENCE => 'Difference Amount'];

    private const EXCHANGE_ACCOUNT = 'export_exchange_gain_loss';

    public static function closeOutKey(ForwardBooking $booking): string
    {
        return 'fb_close_out:' . $booking->id;
    }

    /** PV number the next bank payment voucher of the date gets (same as Direct Payment Voucher). */
    public static function nextPvNumber($date): string
    {
        $prefix = 'BPV-' . \Carbon\Carbon::parse($date)->format('m-d-Y') . '-';

        return generateUniqueNumberByDate('payment_vouchers', $prefix, null, 'unique_no', false);
    }

    /** Ref Bill No of the close out voucher: booking no / contract no. */
    public static function refBillNo(ForwardBooking $booking): string
    {
        return $booking->booking_no . ($booking->contract_no ? ' / ' . $booking->contract_no : '');
    }

    public static function pvRemarks(ForwardBooking $booking): string
    {
        $amount = (float) ($booking->close_out_amount ?? $booking->remaining);
        $spot = $booking->close_out_spot_rate !== null ? ' / spot ' . (float) $booking->close_out_spot_rate : '';

        return "Close out of forward booking {$booking->booking_no}: " . number_format($amount, 2) . ' '
            . ($booking->currency ?: 'USD') . ' @ forward ' . (float) $booking->rate . $spot;
    }

    public function bankLedger(ForwardBooking $booking): Account
    {
        $booking->loadMissing('bankAccount');

        return $this->account($booking->bankAccount?->account_id, 'Bank ' . ($booking->bankAccount->bank_name ?? '(not set)'));
    }

    /**
     * Entries of the close out voucher: [['debit' => Account, 'credit' => Account, 'amount', 'remarks'], ...].
     * Uses the booking's saved close out (amount, forward rate, spot rate).
     */
    public function closeOutEntries(ForwardBooking $booking, string $scenario): array
    {
        $bank = $this->bankLedger($booking);
        $exchange = $this->marker(self::EXCHANGE_ACCOUNT, 'Exchange Gain/Loss');

        $amount = (float) $booking->close_out_amount;
        $forward = (float) $booking->rate;
        $spot = (float) $booking->close_out_spot_rate;
        $atForward = round($amount * $forward, 2);
        $atSpot = round($amount * $spot, 2);
        $diff = round($atForward - $atSpot, 2);
        $fc = $this->fc($amount, $booking->currency);

        if ($scenario === self::SCENARIO_TOTAL) {
            return array_values(array_filter([
                $this->pair($atSpot, $exchange, $bank, "Close out {$booking->booking_no}: {$fc} @ spot {$this->rate($spot)}"),
                $this->pair($atForward, $bank, $exchange, "Close out {$booking->booking_no}: {$fc} @ forward {$this->rate($forward)}"),
            ]));
        }

        $remarks = "Close out {$booking->booking_no}: exchange " . ($diff >= 0 ? 'gain' : 'loss')
            . " {$fc} x (" . $this->rate($forward) . ' - ' . $this->rate($spot) . ')';

        return array_values(array_filter([
            $diff >= 0 ? $this->pair($diff, $bank, $exchange, $remarks) : $this->pair(-$diff, $exchange, $bank, $remarks),
        ]));
    }

    /**
     * Posts the close out voucher once: creates the Direct Payment Voucher (from $pv: pv_date, default the close out
     * date; cheque_no and cheque_date, optional) and posts the entries under its PV number, on the PV date.
     * The booking is locked until reversed.
     */
    public function postCloseOut(ForwardBooking $booking, string $scenario, array $pv = []): PaymentVoucher
    {
        if (!$booking->is_closed_out) {
            throw ValidationException::withMessages(['ledger' => 'Only a closed out booking has a close out voucher.']);
        }
        if ($booking->close_out_voucher_posted_at) {
            throw ValidationException::withMessages(['ledger' => 'The close out voucher of this booking is already posted. Reverse it first to post it again.']);
        }
        if (!array_key_exists($scenario, self::SCENARIOS)) {
            throw ValidationException::withMessages(['ledger' => 'Select the voucher scenario.']);
        }

        $entries = $this->closeOutEntries($booking, $scenario);
        if (!$entries) {
            throw ValidationException::withMessages(['ledger' => 'There is no gain or loss to post: the spot rate equals the forward rate.']);
        }

        $bank = $this->bankLedger($booking);
        $date = \Carbon\Carbon::parse($pv['pv_date'] ?? $booking->close_out_date ?? now())->format('Y-m-d');
        $chequeNo = trim((string) ($pv['cheque_no'] ?? '')) ?: null;
        $refBillNo = self::refBillNo($booking);

        return DB::transaction(function () use ($booking, $scenario, $entries, $bank, $date, $refBillNo, $chequeNo, $pv) {
            // Two users posting the same booking at once: the second waits here, then finds it posted
            if (ForwardBooking::whereKey($booking->id)->lockForUpdate()->value('close_out_voucher_posted_at')) {
                throw ValidationException::withMessages(['ledger' => 'The close out voucher of this booking is already posted. Reverse it first to post it again.']);
            }

            $voucher = $this->createPaymentVoucher($date, [
                'pv_date' => $date,
                'voucher_type' => self::PV_TYPE,
                'account_id' => $bank->id,
                'ref_bill_no' => $refBillNo,
                'cheque_no' => $chequeNo,
                'cheque_date' => ($pv['cheque_date'] ?? null) ?: null,
                'module_id' => $booking->id,
                'module_type' => self::PV_MODULE,
                'remarks' => self::pvRemarks($booking) . ' (' . self::SCENARIOS[$scenario] . ')',
                'total_amount' => round(array_sum(array_column($entries, 'amount')), 2),
                'is_direct' => 1,
            ]);
            // Posted here with its own entries: approved, without the approval workflow posting it again
            $voucher->forceFill(['am_approval_status' => 'approved'])->saveQuietly();

            foreach ($entries as $e) {
                $other = $e['debit']->id === $bank->id ? $e['credit'] : $e['debit'];
                PaymentVoucherData::create([
                    'payment_voucher_id' => $voucher->id,
                    'account_id' => $other->id,
                    'amount' => $e['amount'],
                    'tax_amount' => 0,
                    'net_amount' => $e['amount'],
                    'description' => $e['remarks'] . ($e['debit']->id === $bank->id ? ' (Dr bank)' : ' (Cr bank)'),
                    'reference_type' => self::PV_MODULE,
                    'reference_id' => $booking->id,
                ]);
            }

            $this->post(self::closeOutKey($booking), self::VT_CLOSE_OUT, $voucher->unique_no, $entries, [
                'voucher_date' => $date,
                'company_id' => $booking->company_id,
                'against_reference_no' => $refBillNo,
                'purpose' => 'Forward booking close out (' . self::SCENARIOS[$scenario] . ')',
            ]);

            $booking->forceFill([
                'close_out_voucher_scenario' => $scenario,
                'close_out_voucher_posted_at' => now(),
                'close_out_voucher_posted_by' => auth()->user()?->id,
                'close_out_payment_voucher_id' => $voucher->id,
            ])->save();

            return $voucher;
        });
    }

    /** Removes the voucher's ledger entries and its payment voucher; the booking can be posted again. */
    public function reverseCloseOut(ForwardBooking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $this->reverse(self::closeOutKey($booking));

            if ($booking->close_out_payment_voucher_id && $voucher = PaymentVoucher::find($booking->close_out_payment_voucher_id)) {
                $voucher->paymentVoucherData()->delete();
                $voucher->delete();
            }

            $booking->forceFill([
                'close_out_voucher_scenario' => null,
                'close_out_voucher_posted_at' => null,
                'close_out_voucher_posted_by' => null,
                'close_out_payment_voucher_id' => null,
            ])->save();
        });
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Creates the payment voucher with the next free PV number of the date. A number already taken
     * (by any payment voucher, deleted ones too, or by one saved at the same moment) is never reused:
     * the next number is tried instead.
     */
    private function createPaymentVoucher(string $date, array $attributes): PaymentVoucher
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $number = self::nextPvNumber($date);
            if (PaymentVoucher::withTrashed()->where('unique_no', $number)->exists()) {
                continue;
            }

            try {
                // Savepoint: a duplicate number only undoes this insert, not the whole posting
                return DB::transaction(fn () => PaymentVoucher::create(['unique_no' => $number] + $attributes));
            } catch (QueryException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                // Same number saved by someone else just now (unique index on unique_no): try the next one
            }
        }

        throw ValidationException::withMessages(['ledger' => "Could not get a free PV number for {$date}. Please try again."]);
    }

    private function account($accountId, string $what): Account
    {
        $account = $accountId ? Account::find($accountId) : null;
        if (!$account) {
            throw ValidationException::withMessages(['ledger' => "{$what} has no ledger account. Please set its account first."]);
        }

        return $account;
    }

    private function marker(string $marker, string $name): Account
    {
        $account = Account::where('table_name', $marker)->first();
        if (!$account) {
            throw ValidationException::withMessages(['ledger' => "Ledger account \"{$name}\" not found. Please run the forward booking ledger migration."]);
        }

        return $account;
    }

    private function voucherTypeId(string $code): int
    {
        $id = DB::table('transaction_voucher_types')->where('code', $code)->value('id');
        if (!$id) {
            throw ValidationException::withMessages(['ledger' => "Voucher type {$code} not found. Please run the forward booking ledger migration."]);
        }

        return (int) $id;
    }

    private function pair(float $amount, Account $debit, Account $credit, string $remarks): ?array
    {
        $amount = round($amount, 2);

        return $amount > 0 ? compact('amount', 'debit', 'credit', 'remarks') : null;
    }


    private function fc($amount, ?string $currency): string
    {
        return trim(number_format((float) $amount, 2) . ' ' . $currency);
    }

    private function rate($rate): string
    {
        $rate = (float) $rate;

        return number_format($rate, round($rate, 2) == $rate ? 2 : 4);
    }

    private function reverse(string $sourceKey): void
    {
        Transaction::where('action', $sourceKey)->delete();
    }

    /** Removes the document's old rows, then writes a debit and a credit row for every entry. */
    private function post(string $sourceKey, string $voucherTypeCode, string $voucherNo, array $entries, array $common): void
    {
        $entries = array_values(array_filter($entries));
        $voucherTypeId = $this->voucherTypeId($voucherTypeCode);

        DB::transaction(function () use ($sourceKey, $voucherTypeId, $voucherNo, $entries, $common) {
            $this->reverse($sourceKey);

            $base = [
                'action' => $sourceKey,
                'reference_no' => $voucherNo,
                'against_reference_no' => $common['against_reference_no'] ?? $voucherNo,
                'voucher_date' => $common['voucher_date'],
                'company_id' => $common['company_id'] ?? auth()->user()?->current_company_id ?? 1,
                'created_by' => auth()->user()?->id ?? 1,
                'purpose' => $common['purpose'],
            ];

            foreach ($entries as $e) {
                createTransaction($e['amount'], $e['debit']->id, $voucherTypeId, $voucherNo, 'debit', 'no', $base + [
                    'counter_account_id' => $e['credit']->id,
                    'remarks' => $e['remarks'],
                ]);
                createTransaction($e['amount'], $e['credit']->id, $voucherTypeId, $voucherNo, 'credit', 'no', $base + [
                    'counter_account_id' => $e['debit']->id,
                    'remarks' => $e['remarks'],
                ]);
            }
        });
    }
}
