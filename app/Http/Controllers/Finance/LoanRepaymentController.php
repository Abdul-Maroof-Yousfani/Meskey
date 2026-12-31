<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanRepaymentRequest;
use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use App\Services\Finance\LoanLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Loan settlement payments (UI: Loan > Settlement)
class LoanRepaymentController extends Controller
{
    public function index()
    {
        return view('management.finance.loan_repayment.index');
    }

    public function getList(Request $request)
    {
        $repayments = LoanRepayment::with('disbursement.bank')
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

    public function store(LoanRepaymentRequest $request, LoanLedgerService $ledger)
    {
        $repayment = DB::transaction(function () use ($request, $ledger) {
            $data = $request->validated();
            $data['company_id'] = $request->company_id;
            $data['created_by'] = auth()->user()->id;
            $ledger->ensureAccounts(LoanSettlement::findOrFail($data['loan_settlement_id']), $request->boolean('includes_interest'));

            $repayment = LoanRepayment::create($data);
            $repayment->disbursement->recalculateRepayments();
            $ledger->syncRepayments($repayment->disbursement);

            return $repayment->fresh();
        });

        return response()->json(['success' => 'Settlement saved successfully.', 'data' => $repayment], 201);
    }

    public function show(Request $request, $id)
    {
        $repayment = LoanRepayment::with('disbursement.bank', 'bankAccount')->where('company_id', $request->company_id)->findOrFail($id);
        $disbursement = $repayment->disbursement;
        $schedule = $disbursement->buildSchedule();

        return view('management.finance.loan_repayment.show', compact('repayment', 'disbursement', 'schedule'));
    }

    public function edit(Request $request, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);
        $disbursements = $this->disbursementOptions($request->company_id, $repayment);

        return view('management.finance.loan_repayment.edit', compact('repayment', 'disbursements'));
    }

    public function update(LoanRepaymentRequest $request, LoanLedgerService $ledger, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);

        DB::transaction(function () use ($repayment, $request, $ledger) {
            $oldDisbursementId = $repayment->loan_settlement_id;
            $ledger->ensureAccounts(LoanSettlement::findOrFail($request->validated('loan_settlement_id')), $request->boolean('includes_interest'));
            $repayment->update($request->validated());

            $disbursement = $repayment->disbursement()->first();
            $disbursement->recalculateRepayments();
            $ledger->syncRepayments($disbursement);

            if ($oldDisbursementId != $repayment->loan_settlement_id && ($old = LoanSettlement::find($oldDisbursementId))) {
                $old->recalculateRepayments();
                $ledger->syncRepayments($old);
            }
        });

        return response()->json(['success' => 'Settlement updated successfully.', 'data' => $repayment->fresh()], 200);
    }

    public function destroy(Request $request, LoanLedgerService $ledger, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);

        DB::transaction(function () use ($repayment, $ledger) {
            $disbursement = $repayment->disbursement;
            // Remaining settlements are posted again below
            if ($disbursement->repayments()->where('id', '!=', $repayment->id)->exists()) {
                $ledger->ensureAccounts($disbursement, false);
            }
            $ledger->reverseRepayment($repayment);
            $repayment->delete();
            // Later settlements get a new interest / principal split
            $disbursement->recalculateRepayments();
            $ledger->syncRepayments($disbursement);
        });

        return response()->json(['success' => 'Settlement deleted successfully.'], 200);
    }

    /**
     * Live split for the form: interest due till the payment date, interest / principal part,
     * principal left and projected remaining. Uses the same schedule as saving.
     */
    public function preview(Request $request)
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

    // Disbursements with RV created and something left to pay (plus the one being edited)
    private function disbursementOptions($companyId, ?LoanRepayment $current = null)
    {
        return LoanSettlement::with('bank.activeBankAccounts', 'receiptVoucher', 'repayments', 'loanType.banks.markupAccount')
            ->where('company_id', $companyId)
            ->where(function ($q) use ($current) {
                $q->whereHas('receiptVoucher');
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
