<?php

namespace App\Models\Finance;

use App\Models\Master\MasterBank;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class LoanSettlement extends Model
{
    // Open loans maturing within these many days are highlighted in the list
    public const DUE_SOON_DAYS = 7;

    // Decimals kept in settlement (repayment) calculations; ledger postings stay at 2
    public const DECIMALS = 5;

    protected $table = 'loan_settlements';

    protected $fillable = [
        'company_id',
        'loan_request_id',
        'master_bank_id',
        'loan_type_id',
        'loan_amount_usd',
        'conversion_rate',
        'loan_amount',
        'disbursement_date',
        'maturity_date',
        'markup_rate',
        'days',
        'interest_amount',
        'receipt_voucher_id',
        'is_close',
        'created_by',
    ];

    protected $casts = [
        'disbursement_date' => 'date',
        'maturity_date' => 'date',
        'loan_amount' => 'decimal:2',
        'loan_amount_usd' => 'decimal:2',
        'conversion_rate' => 'decimal:4',
        'markup_rate' => 'decimal:4',
        'interest_amount' => 'decimal:2',
        'is_close' => 'boolean',
    ];

    public function loanRequest()
    {
        return $this->belongsTo(LoanRequest::class, 'loan_request_id');
    }

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'master_bank_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    // RV for the loan amount received (soft deleted or rejected RV = no RV, a new one can be made)
    public function receiptVoucher()
    {
        return $this->belongsTo(\App\Models\ReceiptVoucher::class, 'receipt_voucher_id')
            ->where(fn ($q) => $q->where('am_approval_status', '!=', 'rejected')->orWhereNull('am_approval_status'));
    }

    // Last RV, when it was rejected and no new one is made yet
    public function rejectedReceiptVoucher()
    {
        return $this->belongsTo(\App\Models\ReceiptVoucher::class, 'receipt_voucher_id')
            ->where('am_approval_status', 'rejected');
    }

    public function hasReceiptVoucher(): bool
    {
        return $this->receipt_voucher_id && $this->receiptVoucher()->exists();
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class, 'loan_settlement_id');
    }

    // SBP documentation files (only for fully settled disbursements)
    public function documents()
    {
        return $this->hasMany(LoanDocument::class, 'loan_settlement_id');
    }

    // Closed from SBP Documentation ("Close Loan"): no more documents can be added or removed
    public function isClosed(): bool
    {
        return (bool) $this->is_close;
    }

    /**
     * Loan status for lists, using the loan type's "Loan Closes On":
     *   not fully paid                         -> Open
     *   paid, a settlement PV is not approved  -> PV Pending (still open)
     *   paid, type closes after settlement     -> Closed
     *   paid, type needs SBP docs, not closed  -> Pending SBP Docs
     *   paid, type needs SBP docs, closed      -> Closed
     *
     * @param  array|null  $schedule  buildSchedule() result, if already built
     * @return array{key: string, label: string, badge: string}
     */
    public function loanStatus(?array $schedule = null): array
    {
        $schedule = $schedule ?? $this->buildSchedule();
        $paid = $schedule['principal_outstanding'] <= 0.004 && $schedule['interest_till_end'] <= 0.004;

        if (!$paid) {
            return ['key' => 'open', 'label' => 'Open', 'badge' => 'warning'];
        }
        if ($this->hasUnpostedRepayments()) {
            return ['key' => 'open', 'label' => 'PV Pending', 'badge' => 'warning'];
        }
        if ($this->loanType && $this->loanType->requiresSbpDocumentation() && !$this->isClosed()) {
            return ['key' => 'pending_sbp', 'label' => 'Pending SBP Docs', 'badge' => 'info'];
        }

        return ['key' => 'closed', 'label' => 'Closed', 'badge' => 'success'];
    }

    /**
     * Maturity highlight for lists: only open loans whose RV is made.
     * Returns null, or ['class' => row class, 'text' => days note].
     */
    public function maturityAlert(array $status): ?array
    {
        if ($status['key'] !== 'open' || !$this->receiptVoucher) {
            return null;
        }

        $daysLeft = (int) Carbon::today()->diffInDays($this->maturity_date->copy()->startOfDay(), false);

        if ($daysLeft < 0) {
            return ['class' => 'ld-overdue', 'text' => 'Overdue ' . abs($daysLeft) . ' day' . (abs($daysLeft) > 1 ? 's' : '')];
        }
        if ($daysLeft <= self::DUE_SOON_DAYS) {
            return ['class' => 'ld-due-soon', 'text' => $daysLeft === 0 ? 'Matures today' : $daysLeft . ' day' . ($daysLeft > 1 ? 's' : '') . ' left'];
        }

        return null;
    }

    // Loan taken in USD: its balance and interest run in USD
    public function isUsdLoan(): bool
    {
        return (float) $this->loan_amount_usd > 0 && (float) $this->conversion_rate > 0;
    }

    public function getLoanTypeLabelAttribute(): string
    {
        return $this->loanType->name ?? '-';
    }

    // Short name for lists
    public function getLoanTypeShortAttribute(): string
    {
        return $this->loanType ? ($this->loanType->short_name ?: $this->loanType->name) : '-';
    }

    public function loanType()
    {
        return $this->belongsTo(LoanType::class, 'loan_type_id');
    }

    public function getTotalPayableAttribute(): float
    {
        return round((float) $this->loan_amount + (float) $this->interest_amount, 2);
    }

    // Total settled so far, optionally leaving out one repayment (when editing it)
    public function paidAmount($exceptRepaymentId = null): float
    {
        return round((float) $this->repayments()
            ->when($exceptRepaymentId, fn ($q) => $q->where('id', '!=', $exceptRepaymentId))
            ->sum('amount'), self::DECIMALS);
    }

    /**
     * Runs all settlements in date order.
     * Interest accrues daily on the principal still outstanding: principal x rate% / 365 x days.
     * Settlement with includes_interest: first pays all interest due till its date, rest goes to principal.
     * Settlement without it: whole amount goes to principal, accrued interest stays due.
     *
     * USD loan: all of this runs in USD (settlement = its amount_usd), then PKR figures are added, see withPkrFigures().
     *
     * @param  \Illuminate\Support\Collection|null  $repayments  objects with id, payment_date, amount, includes_interest,
     *                                                           and amount_usd, conversion_rate for a USD loan
     * @return array rows (one per settlement) + final state, in PKR; 'error' is set when a settlement overpays.
     *               'usd' (on the state and on each row) has the same figures in USD, null for a PKR loan
     */
    public function buildSchedule($repayments = null): array
    {
        $repayments = collect($repayments ?? $this->repayments()->get())
            ->sortBy(fn ($r) => Carbon::parse($r->payment_date)->format('Ymd') . str_pad((string) ($r->id ?: PHP_INT_MAX), 20, '0', STR_PAD_LEFT))
            ->values();

        $dailyRate = (float) $this->markup_rate / 100 / 365;
        $isUsd = $this->isUsdLoan();
        $currency = $isUsd ? 'USD ' : '';
        $principal = (float) ($isUsd ? $this->loan_amount_usd : $this->loan_amount);
        $accrued = 0.0; // interest due, not yet paid
        $cursor = Carbon::parse($this->disbursement_date)->startOfDay();
        $rows = [];
        $error = null;

        foreach ($repayments as $r) {
            $date = Carbon::parse($r->payment_date)->startOfDay();
            $days = $date->gt($cursor) ? (int) abs($cursor->diffInDays($date)) : 0;
            $accrued += $principal * $dailyRate * $days;
            if ($date->gt($cursor)) {
                $cursor = $date;
            }

            $amount = (float) ($isUsd ? ($r->amount_usd ?? $r->amount / $this->conversion_rate) : $r->amount);
            $principalBefore = round($principal, self::DECIMALS);
            $interestDue = round($accrued, self::DECIMALS);

            $interestPaid = $r->includes_interest ? min($amount, $interestDue) : 0.0;
            $accrued = max(0, $accrued - $interestPaid);
            $principalPaid = round($amount - $interestPaid, self::DECIMALS);

            if ($principalPaid > $principalBefore + 0.004 && !$error) {
                $max = $r->includes_interest ? $principalBefore + $interestDue : $principalBefore;
                $error = [
                    'repayment' => $r,
                    'message' => 'Settlement of ' . $currency . number_format($amount, self::DECIMALS) . ' on ' . $date->format('d-m-Y')
                        . ' is more than payable (' . $currency . number_format($max, self::DECIMALS) . ').',
                ];
            }

            $principal = max(0, round($principal - $principalPaid, self::DECIMALS));

            $rows[] = [
                'repayment' => $r,
                'days' => $days,
                'principal_before' => $principalBefore,
                'interest_due' => $interestDue,
                'interest_paid' => round($interestPaid, self::DECIMALS),
                'principal_paid' => $principalPaid,
                'principal_after' => $principal,
                'interest_unpaid_after' => round($accrued, self::DECIMALS),
                'exchange_diff' => 0.0,
                'usd' => null,
            ];
        }

        // Projection to maturity (or last settlement date if later)
        $end = Carbon::parse($this->maturity_date)->startOfDay();
        if ($cursor->gt($end)) {
            $end = $cursor->copy();
        }
        $restDays = $end->gt($cursor) ? (int) abs($cursor->diffInDays($end)) : 0;
        $interestTillEnd = round($accrued + $principal * $dailyRate * $restDays, self::DECIMALS);

        $schedule = [
            'rows' => $rows,
            'principal_outstanding' => round($principal, self::DECIMALS),
            'interest_unpaid' => round($accrued, self::DECIMALS),
            'last_date' => $cursor->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'interest_till_end' => $interestTillEnd,
            'remaining_till_end' => round($principal + $interestTillEnd, self::DECIMALS),
            'interest_paid_total' => round(collect($rows)->sum('interest_paid'), self::DECIMALS),
            'principal_paid_total' => round(collect($rows)->sum('principal_paid'), self::DECIMALS),
            'exchange_diff_total' => 0.0,
            'usd' => null,
            'error' => $error,
        ];

        return $isUsd ? $this->withPkrFigures($schedule) : $schedule;
    }

    /**
     * PKR figures of a USD schedule. Principal stays at the loan's own rate (as it was booked), interest is at the
     * rate of its payment, and the rest of the amount paid is the exchange difference: loss positive, gain negative.
     */
    private function withPkrFigures(array $usd): array
    {
        $loanRate = (float) $this->conversion_rate;
        $atLoanRate = fn ($value) => round($value * $loanRate, self::DECIMALS);
        $schedule = $usd;

        foreach ($usd['rows'] as $i => $row) {
            $amount = round((float) $row['repayment']->amount, self::DECIMALS);
            $payRate = (float) ($row['repayment']->conversion_rate ?? 0) ?: $loanRate;
            $before = $atLoanRate($row['principal_before']);
            $after = $atLoanRate($row['principal_after']);
            $principalPaid = round($before - $after, self::DECIMALS);
            // Interest only settlement: the whole amount is interest
            $interestPaid = $row['principal_paid'] > 0 ? min($amount, round($row['interest_paid'] * $payRate, self::DECIMALS)) : $amount;

            $schedule['rows'][$i] = [
                'principal_before' => $before,
                'interest_due' => round($row['interest_due'] * $payRate, self::DECIMALS),
                'interest_paid' => $interestPaid,
                'principal_paid' => $principalPaid,
                'principal_after' => $after,
                'interest_unpaid_after' => $atLoanRate($row['interest_unpaid_after']),
                'exchange_diff' => round($amount - $interestPaid - $principalPaid, self::DECIMALS),
                'usd' => collect($row)->except('repayment', 'days', 'exchange_diff', 'usd')->all(),
            ] + $row;
        }

        $rows = collect($schedule['rows']);
        foreach (['principal_outstanding', 'interest_unpaid', 'interest_till_end'] as $key) {
            $schedule[$key] = $atLoanRate($usd[$key]);
        }
        $schedule['remaining_till_end'] = round($schedule['principal_outstanding'] + $schedule['interest_till_end'], self::DECIMALS);
        $schedule['interest_paid_total'] = round($rows->sum('interest_paid'), self::DECIMALS);
        $schedule['principal_paid_total'] = round($rows->sum('principal_paid'), self::DECIMALS);
        $schedule['exchange_diff_total'] = round($rows->sum('exchange_diff'), self::DECIMALS);
        $schedule['usd'] = collect($usd)->only('principal_outstanding', 'interest_unpaid', 'interest_till_end',
            'remaining_till_end', 'interest_paid_total', 'principal_paid_total')->all();

        return $schedule;
    }

    // Saves interest / principal split on every settlement of this disbursement
    public function recalculateRepayments(): void
    {
        foreach ($this->buildSchedule()['rows'] as $row) {
            $row['repayment']->update([
                'interest_amount' => $row['interest_paid'],
                'principal_amount' => $row['principal_paid'],
            ]);
        }
    }

    public function principalOutstanding(): float
    {
        return $this->buildSchedule()['principal_outstanding'];
    }

    public function isFullySettled(): bool
    {
        $s = $this->buildSchedule();
        return $s['principal_outstanding'] <= 0.004 && $s['interest_till_end'] <= 0.004 && !$this->hasUnpostedRepayments();
    }

    // Settlements whose PV is pending, rejected or deleted
    public function hasUnpostedRepayments(): bool
    {
        return $this->repayments()->whereNotNull('payment_voucher_id')
            ->whereDoesntHave('paymentVoucher', fn ($q) => $q->where('am_approval_status', 'approved'))
            ->exists();
    }

    /**
     * Error when the given settlements would change the interest / principal split of a locked one
     * (its PV is approved or in approval), e.g. a new settlement dated before it. Null when they do not.
     */
    public function lockedSplitError($repayments): ?string
    {
        $after = collect($this->buildSchedule($repayments)['rows'])->keyBy(fn ($row) => (int) $row['repayment']->id);

        foreach ($this->buildSchedule($this->repayments()->with('paymentVoucher')->get())['rows'] as $row) {
            $locked = $row['repayment'];
            $new = $after->get($locked->id);
            if ($new && $locked->isLocked()
                && ($new['interest_paid'] !== $row['interest_paid'] || $new['principal_paid'] !== $row['principal_paid'])) {
                return 'This changes the interest / principal of the ' . $locked->payment_date->format('d-m-Y') . ' settlement, whose voucher '
                    . ($locked->paymentVoucher->unique_no ?? $locked->voucher_no) . ' is already approved or in approval.';
            }
        }

        return null;
    }

    /**
     * Annual markup = principal x rate%. Per day = annual markup / 365. Interest = per day x days.
     */
    public static function calculate(float $principal, float $annualRate, string $from, string $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $days = $end->gt($start) ? (int) abs($start->diffInDays($end)) : 0;

        $annualMarkup = $principal * $annualRate / 100;
        $perDay = $annualMarkup / 365;

        return [
            'days' => $days,
            'interest_amount' => round($perDay * $days, 2),
            'annual_markup' => round($annualMarkup, 2),
            'per_day' => $perDay,
        ];
    }
}
