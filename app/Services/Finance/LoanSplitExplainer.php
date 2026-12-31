<?php

namespace App\Services\Finance;

use App\Models\Finance\LoanSettlement;
use Carbon\Carbon;

/**
 * How each figure of the "Settlement Split" box is calculated, shown when its line is clicked.
 * Only describes a LoanSettlement::buildSchedule() result: the results are its own figures.
 */
class LoanSplitExplainer
{
    /**
     * @param  array   $schedule   buildSchedule() result
     * @param  object  $repayment  the settlement of the form, one of the schedule's rows
     * @return array<string, array<int, array{label: string, formula: string, result: ?string}>>  steps per line of the box
     */
    public function explain(LoanSettlement $loan, array $schedule, object $repayment): array
    {
        $index = collect($schedule['rows'])->search(fn ($r) => $r['repayment'] === $repayment);
        $row = $schedule['rows'][$index];
        $previous = $index > 0 ? $schedule['rows'][$index - 1] : null;
        $isLast = $index === count($schedule['rows']) - 1;

        // The schedule runs in USD for a USD loan ($f, $end), its PKR figures are in $row and $schedule
        $isUsd = $loan->isUsdLoan();
        $f = $row['usd'] ?? $row;
        $end = $schedule['usd'] ?? $schedule;
        $cur = $isUsd ? 'USD ' : 'PKR ';
        $loanRate = (float) $loan->conversion_rate;
        $payRate = (float) ($repayment->conversion_rate ?? 0);
        $paid = (float) ($isUsd ? $repayment->amount_usd : $repayment->amount);
        $loanAmount = (float) ($isUsd ? $loan->loan_amount_usd : $loan->loan_amount);
        $rate = $this->plain($loan->markup_rate) . '%';

        $money = fn ($v) => $cur . $this->num($v);
        $result = fn ($v) => $cur . $this->fixed($v);
        $step = fn (string $label, string $formula, ?string $res = null) => ['label' => $label, 'formula' => $formula, 'result' => $res];
        $toPkr = fn ($usd, $rateUsed, $pkr, string $label) => $isUsd
            ? [$step($label, 'USD ' . $this->num($usd) . ' × ' . $this->plain($rateUsed), 'PKR ' . $this->fixed($pkr))]
            : [];

        $steps = [];

        $steps['principal_before'] = [
            $index > 0
                ? $step('Loan amount - principal paid in earlier settlements', $money($loanAmount) . ' - ' . $this->num($loanAmount - $f['principal_before']), $result($f['principal_before']))
                : $step('First settlement, so it is the full loan amount', $money($loanAmount), $result($f['principal_before'])),
            ...$toPkr($f['principal_before'], $loanRate, $row['principal_before'], 'In PKR, at the rate the loan was taken'),
        ];

        // Interest since the last settlement (or the disbursement), plus what was left unpaid then
        $carried = (float) ($previous ? ($previous['usd'] ?? $previous)['interest_unpaid_after'] : 0);
        $from = Carbon::parse($previous ? $previous['repayment']->payment_date : $loan->disbursement_date);
        $new = $f['interest_due'] - $carried;
        $steps['interest_due'] = [
            $step('Days since the ' . ($previous ? 'last settlement' : 'disbursement'), $from->format('d-m-Y') . ' to ' . Carbon::parse($repayment->payment_date)->format('d-m-Y'), $row['days'] . ' days'),
            $step('Principal × markup rate ÷ 365 × days', $money($f['principal_before']) . ' × ' . $rate . ' ÷ 365 × ' . $row['days'], $result($new)),
            ...($carried > 0 ? [$step('Plus interest left unpaid before', $money($new) . ' + ' . $this->num($carried), $result($f['interest_due']))] : []),
            ...$toPkr($f['interest_due'], $payRate ?: $loanRate, $row['interest_due'],
                $payRate ? 'In PKR, at the payment day rate' : 'In PKR, at the loan rate until the conversion rate is entered'),
        ];

        $steps += $isUsd && !$payRate && (float) $repayment->amount > 0
            ? array_fill_keys(['interest_paid', 'principal_paid', 'exchange'], [$step('Enter the conversion rate first', 'The amount paid is converted to USD at this rate')])
            : $this->paidSteps($row, $f, $repayment, $isUsd, $paid, $payRate, $loanRate, $step, $money, $result, $toPkr);

        $steps['principal_after'] = [
            $f['principal_paid'] > $f['principal_before']
                ? $step('Principal paid is more than the principal before', 'Nothing remains', $result($f['principal_after']))
                : $step('Principal before - principal paid', $money($f['principal_before']) . ' - ' . $this->num($f['principal_paid']), $result($f['principal_after'])),
        ];

        if ($isUsd) {
            $steps['principal_after_pkr'] = [
                ...$steps['principal_after'],
                ...$toPkr($f['principal_after'], $loanRate, $row['principal_after'], 'In PKR, at the rate the loan was taken'),
            ];
        }

        $steps['interest_unpaid'] = [
            $step('Interest due - interest paid', $money($f['interest_due']) . ' - ' . $this->num($f['interest_paid']), $result($f['interest_unpaid_after'])),
            ...$toPkr($f['interest_unpaid_after'], $loanRate, $row['interest_unpaid_after'], 'In PKR, at the rate the loan was taken'),
        ];

        // Projection: runs from the last settlement of the loan, which can be a later one than this
        $days = (int) abs(Carbon::parse($schedule['last_date'])->diffInDays(Carbon::parse($schedule['end_date'])));
        $projected = $end['interest_till_end'] - $end['interest_unpaid'];
        $steps['interest_end'] = [
            $step($isLast ? 'Days from this settlement' : 'Days from the last settlement of this loan', $this->dmy($schedule['last_date']) . ' to ' . $this->dmy($schedule['end_date']), $days . ' days'),
            $step('Principal remaining × markup rate ÷ 365 × days', $money($end['principal_outstanding']) . ' × ' . $rate . ' ÷ 365 × ' . $days, $result($projected)),
            ...($end['interest_unpaid'] > 0 ? [$step('Plus interest still due', $money($projected) . ' + ' . $this->num($end['interest_unpaid']), $result($end['interest_till_end']))] : []),
            ...$toPkr($end['interest_till_end'], $loanRate, $schedule['interest_till_end'], 'In PKR, at the rate the loan was taken'),
        ];

        $steps['remaining'] = [
            $step('Principal remaining + interest till ' . $this->dmy($schedule['end_date']), 'PKR ' . $this->num($schedule['principal_outstanding']) . ' + ' . $this->num($schedule['interest_till_end']),
                'PKR ' . $this->fixed($schedule['remaining_till_end'])),
        ];

        return $steps;
    }

    // Lines that depend on the amount paid
    private function paidSteps(array $row, array $f, object $repayment, bool $isUsd, float $paid, float $payRate, float $loanRate, callable $step, callable $money, callable $result, callable $toPkr): array
    {
        $amount = (float) $repayment->amount;
        $inUsd = $isUsd && $amount > 0
            ? [$step('Amount paid in USD', 'PKR ' . $this->num($amount) . ' ÷ ' . $this->plain($payRate), $result($paid))]
            : [];
        $steps = [];

        if (!$repayment->includes_interest) {
            $steps['interest_paid'] = [$step('Interest is not included in this settlement', 'The whole amount goes to the principal', 'PKR ' . $this->fixed($row['interest_paid']))];
        } else {
            $steps['interest_paid'] = [
                ...$inUsd,
                $paid >= $f['interest_due']
                    ? $step('Interest is paid first. The amount paid (' . $money($paid) . ') covers all the interest due', $money($f['interest_due']), $result($f['interest_paid']))
                    : $step('Interest is paid first. The amount paid is less than the interest due (' . $money($f['interest_due']) . '), so all of it is interest', $money($paid), $result($f['interest_paid'])),
                // Nothing left for the principal: the amount paid is all interest
                ...($f['principal_paid'] > 0 ? $toPkr($f['interest_paid'], $payRate, $row['interest_paid'], 'In PKR, at the payment day rate')
                    : ($inUsd ? [$step('The whole amount is interest', 'PKR ' . $this->num($amount), 'PKR ' . $this->fixed($row['interest_paid']))] : [])),
            ];
        }

        $steps['principal_paid'] = [
            ...$inUsd,
            $step('Amount paid - interest paid', $money($paid) . ' - ' . $this->num($f['interest_paid']), $result($f['principal_paid'])),
            // More than the principal left: the PKR figure stops at the principal before
            ...($f['principal_paid'] > $f['principal_before'] && $isUsd
                ? [$step('More than the principal left, so only the principal before is counted', 'PKR ' . $this->num($row['principal_before']), 'PKR ' . $this->fixed($row['principal_paid']))]
                : $toPkr($f['principal_paid'], $loanRate, $row['principal_paid'], 'In PKR, at the rate the loan was taken')),
        ];

        if ($isUsd) {
            $steps['exchange'] = [
                $step('Amount paid - interest paid - principal paid', 'PKR ' . $this->num($amount) . ' - ' . $this->num($row['interest_paid']) . ' - ' . $this->num($row['principal_paid']),
                    'PKR ' . $this->fixed(abs($row['exchange_diff']))),
            ];
            if ($payRate && $f['principal_paid'] > 0 && $f['principal_paid'] <= $f['principal_before']) {
                $steps['exchange'][] = $step('Reason: principal paid × difference of the two rates',
                    'USD ' . $this->num($f['principal_paid']) . ' × (' . $this->plain($payRate) . ' - ' . $this->plain($loanRate) . ')',
                    $payRate == $loanRate ? 'Same rate' : ($payRate > $loanRate ? 'Loss' : 'Gain'));
            }
        }

        return $steps;
    }

    private function fixed($value): string
    {
        return number_format((float) $value, LoanSettlement::DECIMALS);
    }

    // At least 2 decimals, without the zeros after them
    private function num($value): string
    {
        return preg_replace('/(\.\d{2}\d*?)0+$/', '$1', $this->fixed($value));
    }

    private function plain($value): string
    {
        return (string) (float) $value;
    }

    private function dmy(string $date): string
    {
        return Carbon::parse($date)->format('d-m-Y');
    }
}
