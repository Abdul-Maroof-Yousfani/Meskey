<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanRepaymentRequest;
use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use Illuminate\Http\Request;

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

        // Remaining balance per disbursement (after all payments)
        $paidTotals = LoanRepayment::whereIn('loan_settlement_id', $repayments->pluck('loan_settlement_id')->unique())
            ->groupBy('loan_settlement_id')
            ->selectRaw('loan_settlement_id, SUM(amount) as paid')
            ->pluck('paid', 'loan_settlement_id');

        return view('management.finance.loan_repayment.getList', compact('repayments', 'paidTotals'));
    }

    public function create(Request $request)
    {
        $disbursements = $this->disbursementOptions($request->company_id);
        return view('management.finance.loan_repayment.create', compact('disbursements'));
    }

    public function store(LoanRepaymentRequest $request)
    {
        $data = $request->validated();
        $data['company_id'] = $request->company_id;
        $data['created_by'] = auth()->user()->id;

        $repayment = LoanRepayment::create($data);

        return response()->json(['success' => 'Settlement saved successfully.', 'data' => $repayment], 201);
    }

    public function show(Request $request, $id)
    {
        $repayment = LoanRepayment::with('disbursement.bank')->where('company_id', $request->company_id)->findOrFail($id);
        $disbursement = $repayment->disbursement;
        $history = $disbursement->repayments()->orderBy('payment_date')->orderBy('id')->get();
        $paid = (float) $history->sum('amount');

        return view('management.finance.loan_repayment.show', compact('repayment', 'disbursement', 'history', 'paid'));
    }

    public function edit(Request $request, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);
        $disbursements = $this->disbursementOptions($request->company_id, $repayment);

        return view('management.finance.loan_repayment.edit', compact('repayment', 'disbursements'));
    }

    public function update(LoanRepaymentRequest $request, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);
        $repayment->update($request->validated());

        return response()->json(['success' => 'Settlement updated successfully.', 'data' => $repayment], 200);
    }

    public function destroy(Request $request, $id)
    {
        $repayment = LoanRepayment::where('company_id', $request->company_id)->findOrFail($id);
        $repayment->delete();

        return response()->json(['success' => 'Settlement deleted successfully.'], 200);
    }

    /**
     * Disbursements with a remaining balance (plus the one being edited).
     * paid_before = paid amount without the repayment being edited.
     */
    private function disbursementOptions($companyId, ?LoanRepayment $current = null)
    {
        return LoanSettlement::with('bank')
            ->withSum(['repayments as paid_before' => function ($q) use ($current) {
                if ($current) {
                    $q->where('loan_repayments.id', '!=', $current->id);
                }
            }], 'amount')
            ->where('company_id', $companyId)
            ->orderByDesc('disbursement_date')
            ->get()
            ->filter(function ($d) use ($current) {
                $remaining = $d->total_payable - (float) $d->paid_before;
                return $remaining > 0.004 || ($current && $current->loan_settlement_id == $d->id);
            })
            ->values();
    }
}
