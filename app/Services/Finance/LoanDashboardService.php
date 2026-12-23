<?php

namespace App\Services\Finance;

use App\Models\Finance\BankLoanLimit;
use App\Models\Finance\LoanRequest;
use App\Models\Finance\LoanSettlement;
use Carbon\Carbon;

/**
 * Figures for the Loans section of the Finance dashboard.
 * Markup is worked out the same way as settlements (LoanSettlement::buildSchedule()):
 * a loan's markup "till today" = unpaid markup + principal left x rate / 365 x days since its last settlement.
 */
class LoanDashboardService
{
    // Maturity list shows overdue loans and loans maturing within these many days
    public const UPCOMING_DAYS = 30;

    // Months in the trend charts, current month included
    public const TREND_MONTHS = 12;

    public function getData($companyId): array
    {
        $today = Carbon::today();
        $loans = $this->loans($companyId, $today);
        $active = $loans->where('active', true);

        return [
            'today' => $today,
            'totals' => $this->totals($companyId, $loans, $active, $today),
            'banks' => $this->byBank($companyId, $loans, $active),
            'types' => $this->byType($active),
            'upcoming' => $active
                ->filter(fn ($l) => $l['days_left'] <= self::UPCOMING_DAYS)
                ->sortBy('days_left')
                ->values(),
            'trend' => $this->trend($loans, $today),
        ];
    }

    // Every disbursement with its schedule and today's figures
    private function loans($companyId, Carbon $today)
    {
        return LoanSettlement::with('bank', 'loanType', 'receiptVoucher', 'repayments')
            ->where('company_id', $companyId)
            ->get()
            ->map(function (LoanSettlement $d) use ($today) {
                $schedule = $d->buildSchedule($d->repayments);
                $status = $d->loanStatus($schedule);
                $principal = (float) $schedule['principal_outstanding'];

                $lastDate = Carbon::parse($schedule['last_date']);
                $days = $today->gt($lastDate) ? (int) $lastDate->diffInDays($today) : 0;
                $markup = $status['key'] === 'open'
                    ? round($schedule['interest_unpaid'] + $principal * (float) $d->markup_rate / 100 / 365 * $days, 2)
                    : 0.0;

                return [
                    'model' => $d,
                    'schedule' => $schedule,
                    'status' => $status['key'],
                    // Money received (RV made) and not fully paid back
                    'active' => $status['key'] === 'open' && (bool) $d->receiptVoucher,
                    'principal' => $principal,
                    'markup_today' => $markup,
                    'payoff_today' => round($principal + $markup, 2),
                    'days_left' => (int) $today->diffInDays($d->maturity_date->copy()->startOfDay(), false),
                    'alert' => $d->maturityAlert($status),
                ];
            });
    }

    private function totals($companyId, $loans, $active, Carbon $today): array
    {
        $principal = $active->sum('principal');
        $yearRows = $loans->flatMap(fn ($l) => $l['schedule']['rows'])
            ->filter(fn ($r) => Carbon::parse($r['repayment']->payment_date)->year === $today->year);

        $requests = $this->pendingRequests($companyId);
        $limits = BankLoanLimit::where('company_id', $companyId)->sum('limit_amount');

        return [
            'principal' => round($principal, 2),
            'markup_today' => round($active->sum('markup_today'), 2),
            'payoff_today' => round($active->sum('payoff_today'), 2),
            'active_count' => $active->count(),
            // Rate weighted by the principal left on each loan
            'avg_rate' => $principal > 0
                ? round($active->sum(fn ($l) => $l['principal'] * (float) $l['model']->markup_rate) / $principal, 2)
                : 0.0,
            'due_soon_count' => $active->filter(fn ($l) => ($l['alert']['class'] ?? null) === 'ld-due-soon')->count(),
            'due_soon_amount' => round($active->filter(fn ($l) => ($l['alert']['class'] ?? null) === 'ld-due-soon')->sum('payoff_today'), 2),
            'overdue_count' => $active->filter(fn ($l) => ($l['alert']['class'] ?? null) === 'ld-overdue')->count(),
            'overdue_amount' => round($active->filter(fn ($l) => ($l['alert']['class'] ?? null) === 'ld-overdue')->sum('payoff_today'), 2),
            'pending_rv_count' => $loans->filter(fn ($l) => !$l['model']->receiptVoucher)->count(),
            'pending_rv_amount' => round($loans->filter(fn ($l) => !$l['model']->receiptVoucher)->sum(fn ($l) => (float) $l['model']->loan_amount), 2),
            // RV made but not approved yet (pending or sent back); rejected ones are left out
            'rv_approval_count' => $this->rvAwaitingApproval($loans)->count(),
            'rv_approval_amount' => round($this->rvAwaitingApproval($loans)->sum(fn ($l) => (float) $l['model']->receiptVoucher->total_amount), 2),
            'pending_sbp_count' => $loans->where('status', 'pending_sbp')->count(),
            'closed_count' => $loans->where('status', 'closed')->count(),
            'request_count' => $requests->count(),
            'request_amount' => round($requests->sum('remaining'), 2),
            'year' => $today->year,
            'markup_paid_year' => round($yearRows->sum('interest_paid'), 2),
            'principal_paid_year' => round($yearRows->sum('principal_paid'), 2),
            'disbursed_year' => round($loans->filter(fn ($l) => $l['model']->disbursement_date->year === $today->year)
                ->sum(fn ($l) => (float) $l['model']->loan_amount), 2),
            'limit_total' => round((float) $limits, 2),
        ];
    }

    private function rvAwaitingApproval($loans)
    {
        return $loans->filter(fn ($l) => $l['model']->receiptVoucher
            && !in_array($l['model']->receiptVoucher->am_approval_status, ['approved', 'rejected'], true));
    }

    // Requests with an amount not yet disbursed
    private function pendingRequests($companyId)
    {
        return LoanRequest::where('company_id', $companyId)
            ->withSum('disbursements as disbursed', 'loan_amount')
            ->get()
            ->map(fn ($r) => ['bank' => (int) $r->master_bank_id, 'remaining' => max(0, (float) $r->loan_amount - (float) $r->disbursed)])
            ->filter(fn ($r) => $r['remaining'] > 0.004);
    }

    /**
     * One row per bank that has a limit or a loan.
     * "Used" is the same figure the Request Letter form checks the limit against (BankLoanLimit::usedAmount()).
     */
    private function byBank($companyId, $loans, $active)
    {
        $limits = BankLoanLimit::with('bank')->where('company_id', $companyId)->get()->keyBy('master_bank_id');
        $banks = $loans->pluck('model.bank')->filter()->keyBy('id');
        foreach ($limits as $limit) {
            if ($limit->bank) {
                $banks->put($limit->bank->id, $limit->bank);
            }
        }

        return $banks->map(function ($bank) use ($companyId, $limits, $active) {
            $own = $active->filter(fn ($l) => (int) $l['model']->master_bank_id === (int) $bank->id);
            $limit = isset($limits[$bank->id]) ? (float) $limits[$bank->id]->limit_amount : null;
            $used = BankLoanLimit::usedAmount($companyId, $bank->id);
            $next = $own->sortBy('days_left')->first();

            return [
                'name' => $bank->name,
                'limit' => $limit,
                'used' => $used,
                'available' => $limit === null ? null : round($limit - $used, 2),
                'used_pct' => $limit ? round($used / $limit * 100, 1) : null,
                'active_count' => $own->count(),
                'principal' => round($own->sum('principal'), 2),
                'markup_today' => round($own->sum('markup_today'), 2),
                'next_maturity' => $next ? $next['model']->maturity_date : null,
            ];
        })->sortByDesc('used')->values();
    }

    private function byType($active)
    {
        $total = $active->sum('principal');

        return $active->groupBy(fn ($l) => $l['model']->loan_type_id)
            ->map(function ($group) use ($total) {
                $principal = $group->sum('principal');
                return [
                    'name' => $group->first()['model']->loan_type_label,
                    'active_count' => $group->count(),
                    'principal' => round($principal, 2),
                    'markup_today' => round($group->sum('markup_today'), 2),
                    'share_pct' => $total > 0 ? round($principal / $total * 100, 1) : 0,
                ];
            })
            ->sortByDesc('principal')
            ->values();
    }

    // Loan received, principal paid back and markup paid, per month
    private function trend($loans, Carbon $today): array
    {
        $months = collect(range(self::TREND_MONTHS - 1, 0))
            ->map(fn ($i) => $today->copy()->startOfMonth()->subMonths($i));
        $keys = $months->map(fn ($m) => $m->format('Y-m'))->all();
        $empty = array_fill_keys($keys, 0.0);
        $disbursed = $principalPaid = $markupPaid = $empty;

        foreach ($loans as $l) {
            $key = $l['model']->disbursement_date->format('Y-m');
            if (isset($disbursed[$key])) {
                $disbursed[$key] += (float) $l['model']->loan_amount;
            }
            foreach ($l['schedule']['rows'] as $row) {
                $key = Carbon::parse($row['repayment']->payment_date)->format('Y-m');
                if (isset($principalPaid[$key])) {
                    $principalPaid[$key] += $row['principal_paid'];
                    $markupPaid[$key] += $row['interest_paid'];
                }
            }
        }

        $round = fn ($values) => array_map(fn ($v) => round($v, 2), array_values($values));

        return [
            'labels' => $months->map(fn ($m) => $m->format('M y'))->all(),
            'disbursed' => $round($disbursed),
            'principal_paid' => $round($principalPaid),
            'markup_paid' => $round($markupPaid),
        ];
    }
}
