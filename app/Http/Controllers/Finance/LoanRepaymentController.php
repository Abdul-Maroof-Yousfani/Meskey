<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanRepaymentRequest;
use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use App\Services\Finance\LoanLedgerService;
use App\Services\Finance\LoanPaymentVoucherService;
use App\Services\Finance\LoanSplitExplainer;
use App\Services\FinanceNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Loan settlement payments (UI: Loan > Settlement). Saving makes a PV, the ledger is posted when it is approved
// (at once for now, see LoanPaymentVoucherService::AUTO_APPROVE)
class LoanRepaymentController extends Controller
{
    private const LOCKED = 'The payment voucher of this settlement is approved or in approval, it cannot be changed.';

    public function index()
    {
        return view('management.finance.loan_repayment.index');
    }

    public function getList(Request $request)
    {
        $repayments = LoanRepayment::with('disbursement.bank', 'paymentVoucher', 'rejectedPaymentVoucher')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('amount', 'like', $searchTerm)
                        ->orWhereHas('disbursement.bank', function ($bq) use ($searchTerm) {
                            $bq->where('name', 'like', $searchTerm)
                                ->orWhere('short_name', 'like', $searchTerm);
                        });
                });
            })
            ->latest('payment_date')
            ->latest('id')
            ->paginate($request->input('per_page', 25));

        // Schedule row of each settlement: principal left, and USD figures of a USD loan
        $scheduleRows = [];
        foreach ($repayments->pluck('disbursement')->unique('id') as $disbursement) {
            foreach ($disbursement->buildSchedule()['rows'] as $row) {
                $scheduleRows[$row['repayment']->id] = $row;
            }
        }

        return view('management.finance.loan_repayment.getList', compact('repayments', 'scheduleRows'));
    }

    public function create(Request $request)
    {
        $disbursements = $this->disbursementOptions($request->company_id);
        return view('management.finance.loan_repayment.create', compact('disbursements'));
    }

    public function store(LoanRepaymentRequest $request, LoanLedgerService $ledger, LoanPaymentVoucherService $vouchers)
    {
        [$repayment, $pv] = DB::transaction(function () use ($request, $ledger, $vouchers) {
            $data = $request->validated();
            $data['company_id'] = $request->company_id;
            $data['created_by'] = auth()->user()->id;
            $ledger->ensureAccounts(LoanSettlement::findOrFail($data['loan_settlement_id']), $request->boolean('includes_interest'));

            $repayment = LoanRepayment::create($data);
            $repayment->disbursement->recalculateRepayments();
            $pv = $vouchers->sync($repayment->disbursement, $repayment);

            return [$repayment->fresh(), $pv];
        });

        FinanceNotificationService::sendPaymentVoucherNotification($pv);

        return response()->json(['success' => 'Settlement saved and payment voucher ' . $pv->unique_no . ' created. ' . $this->ledgerNote($repayment), 'data' => $repayment], 201);
    }

    public function show(Request $request, $id)
    {
        $repayment = LoanRepayment::with('disbursement.bank', 'bankAccount', 'paymentVoucher', 'rejectedPaymentVoucher')->where('company_id', $request->company_id)->findOrFail($id);
        $disbursement = $repayment->disbursement;
        $schedule = $disbursement->buildSchedule();

        // Who rejected the last PV, and why
        $rejectedPv = $repayment->rejectedPaymentVoucher;
        $rejection = $rejectedPv?->approvalLogs()
            ->with('user')
            ->where('module_id', $rejectedPv->getApprovalModule()?->id)
            ->where('action', 'rejected')
            ->latest('id')
            ->first();

        return view('management.finance.loan_repayment.show', compact('repayment', 'disbursement', 'schedule', 'rejectedPv', 'rejection'));
    }

    // New PV for a settlement whose PV was rejected or deleted
    public function createPaymentVoucher(Request $request, LoanLedgerService $ledger, LoanPaymentVoucherService $vouchers, $id)
    {
        $pv = DB::transaction(function () use ($request, $ledger, $vouchers, $id) {
            $repayment = LoanRepayment::where('company_id', $request->company_id)->lockForUpdate()->findOrFail($id);
            if ($repayment->isPosted() || $repayment->paymentVoucher) {
                return null;
            }
            $ledger->ensureAccounts($repayment->disbursement, $repayment->includes_interest);

            return $vouchers->sync($repayment->disbursement, $repayment);
        });

        if (!$pv) {
            return response()->json(['success' => false, 'errors' => ['payment_voucher' => ['Payment voucher is already created for this settlement.']]], 422);
        }

        FinanceNotificationService::sendPaymentVoucherNotification($pv);

        return response()->json(['success' => 'Payment voucher ' . $pv->unique_no . ' created successfully. ' . $this->ledgerNote(LoanRepayment::find($id)), 'data' => $pv], 201);
    }

    public function edit(Request $request, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);
        abort_if($repayment->isLocked(), 422, self::LOCKED);
        $disbursements = $this->disbursementOptions($request->company_id, $repayment);

        return view('management.finance.loan_repayment.edit', compact('repayment', 'disbursements'));
    }

    public function update(LoanRepaymentRequest $request, LoanLedgerService $ledger, LoanPaymentVoucherService $vouchers, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);
        $oldDisbursementId = $repayment->loan_settlement_id;

        $error = $repayment->isLocked() ? self::LOCKED : null;
        if (!$error && $oldDisbursementId != $request->validated('loan_settlement_id')) {
            $error = $this->removalError($repayment);
        }
        if ($error) {
            return response()->json(['success' => false, 'errors' => ['payment_voucher' => [$error]]], 422);
        }

        $pv = DB::transaction(function () use ($repayment, $request, $ledger, $vouchers, $oldDisbursementId) {
            $ledger->ensureAccounts(LoanSettlement::findOrFail($request->validated('loan_settlement_id')), $request->boolean('includes_interest'));
            $repayment->update($request->validated());

            $disbursement = $repayment->disbursement()->first();
            $disbursement->recalculateRepayments();
            $pv = $vouchers->sync($disbursement, $repayment);

            if ($oldDisbursementId != $repayment->loan_settlement_id && ($old = LoanSettlement::find($oldDisbursementId))) {
                $old->recalculateRepayments();
                $vouchers->sync($old);
            }

            return $pv;
        });

        // Its last PV was rejected or deleted
        if ($pv) {
            FinanceNotificationService::sendPaymentVoucherNotification($pv);
        }

        return response()->json(['success' => 'Settlement updated successfully.' . ($pv ? ' Payment voucher ' . $pv->unique_no . ' created.' : '') . ' ' . $this->ledgerNote($repayment->fresh()), 'data' => $repayment->fresh()], 200);
    }

    public function destroy(Request $request, LoanLedgerService $ledger, LoanPaymentVoucherService $vouchers, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);

        if ($error = $repayment->isLocked() ? self::LOCKED : $this->removalError($repayment)) {
            return response()->json(['error' => 'This settlement cannot be deleted.', 'details' => $error], 422);
        }

        DB::transaction(function () use ($repayment, $ledger, $vouchers) {
            $disbursement = $repayment->disbursement;
            // Pending vouchers of the remaining settlements are written again below
            if ($disbursement->repayments()->where('id', '!=', $repayment->id)->exists()) {
                $ledger->ensureAccounts($disbursement, false);
            }
            $vouchers->delete($repayment);
            $repayment->delete();
            // Later settlements get a new interest / principal split
            $disbursement->recalculateRepayments();
            $vouchers->sync($disbursement);
        });

        return response()->json(['success' => 'Settlement deleted successfully.'], 200);
    }

    private function ledgerNote(LoanRepayment $repayment): string
    {
        return $repayment->isPosted() ? 'It is approved and posted to the ledger.' : 'Ledger will be posted when the voucher is approved.';
    }

    // Taking this settlement out of its disbursement must not change the split of a locked one
    private function removalError(LoanRepayment $repayment): ?string
    {
        $disbursement = $repayment->disbursement;

        return $disbursement->lockedSplitError($disbursement->repayments()->where('id', '!=', $repayment->id)->get());
    }

    /**
     * Live split for the form: interest due till the payment date, interest / principal part,
     * principal left and projected remaining. Uses the same schedule as saving.
     */
    public function preview(Request $request, LoanSplitExplainer $explainer)
    {
        $disbursement = LoanSettlement::where('company_id', $request->company_id)
            ->findOrFail($request->input('loan_settlement_id'));
        $currentId = $request->input('repayment_id') ?: null;

        $list = $disbursement->repayments()
            ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
            ->get();

        $before = $disbursement->buildSchedule($list);

        if (!$request->filled('payment_date')) {
            return response()->json(['state' => $this->stateOf($before), 'row' => null]);
        }

        $temp = (object) [
            'id' => $currentId ? (int) $currentId : null,
            'payment_date' => $request->input('payment_date'),
            'amount' => (float) $request->input('amount', 0),
            'conversion_rate' => $request->input('conversion_rate'),
            // No rate entered yet = nothing paid in USD
            'amount_usd' => LoanRepayment::toUsd($request->input('amount', 0), $request->input('conversion_rate')) ?? 0.0,
            'includes_interest' => $request->boolean('includes_interest'),
        ];
        $after = $disbursement->buildSchedule($list->concat([$temp]));
        $row = collect($after['rows'])->first(fn ($r) => $r['repayment'] === $temp);

        return response()->json([
            'state' => $this->stateOf($before),
            'row' => collect($row)->except('repayment'),
            'after' => $this->stateOf($after),
            'steps' => $explainer->explain($disbursement, $after, $temp), // formula of each line
            'error' => $after['error']['message'] ?? null,
        ]);
    }

    private function stateOf(array $s): array
    {
        return collect($s)->only([
            'principal_outstanding', 'interest_unpaid', 'interest_till_end', 'remaining_till_end',
            'interest_paid_total', 'principal_paid_total', 'end_date', 'usd',
        ])->all();
    }

    // Disbursements with an approved RV (loan is in the ledger) and something left to pay (plus the one being edited)
    private function disbursementOptions($companyId, ?LoanRepayment $current = null)
    {
        return LoanSettlement::with('bank.activeBankAccounts', 'receiptVoucher', 'repayments', 'loanType.banks.markupAccount')
            ->where('company_id', $companyId)
            ->where(function ($q) use ($current) {
                $q->whereHas('receiptVoucher', fn ($rv) => $rv->where('am_approval_status', 'approved'));
                if ($current) {
                    $q->orWhere('id', $current->loan_settlement_id);
                }
            })
            ->orderByDesc('disbursement_date')
            ->get()
            ->filter(function ($d) use ($current) {
                $s = $d->buildSchedule($d->repayments);
                return $s['remaining_till_end'] > 0.004 || ($current && $current->loan_settlement_id == $d->id);
            })
            ->values();
    }
}
