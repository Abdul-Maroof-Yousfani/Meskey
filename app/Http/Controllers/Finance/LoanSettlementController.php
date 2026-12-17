<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanSettlementRequest;
use App\Models\Finance\LoanRequest;
use App\Models\Finance\LoanSettlement;
use App\Models\Master\MasterBank;
use Illuminate\Http\Request;

class LoanSettlementController extends Controller
{
    public function index()
    {
        return view('management.finance.loan_settlement.index');
    }

    public function getList(Request $request)
    {
        $settlements = LoanSettlement::with('bank', 'loanRequest')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('loan_amount', 'like', $searchTerm)
                        ->orWhereHas('bank', function ($bq) use ($searchTerm) {
                            $bq->where('name', 'like', $searchTerm)
                                ->orWhere('short_name', 'like', $searchTerm);
                        });
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.finance.loan_settlement.getList', compact('settlements'));
    }

    public function create(Request $request)
    {
        $banks = $this->activeBanks($request->company_id);
        $loanRequests = $this->openRequests($request->company_id);

        return view('management.finance.loan_settlement.create', compact('banks', 'loanRequests'));
    }

    public function store(LoanSettlementRequest $request)
    {
        $data = $this->prepareData($request);
        $data['company_id'] = $request->company_id;
        $data['created_by'] = auth()->user()->id;

        $settlement = LoanSettlement::create($data);

        return response()->json(['success' => 'Loan disbursement created successfully.', 'data' => $settlement], 201);
    }

    public function show(Request $request, $id)
    {
        $settlement = LoanSettlement::with('bank', 'loanRequest.bank')
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        return view('management.finance.loan_settlement.show', compact('settlement'));
    }

    public function edit(Request $request, $id)
    {
        $settlement = LoanSettlement::where('company_id', $request->company_id)->findOrFail($id);
        $banks = $this->activeBanks($request->company_id, $settlement->master_bank_id);
        $loanRequests = $this->openRequests($request->company_id, $settlement->loan_request_id);

        return view('management.finance.loan_settlement.edit', compact('settlement', 'banks', 'loanRequests'));
    }

    public function update(LoanSettlementRequest $request, $id)
    {
        $settlement = LoanSettlement::where('company_id', $request->company_id)->findOrFail($id);
        $data = $this->prepareData($request);

        // New total payable cannot go below what is already settled
        $paid = $settlement->paidAmount();
        if (round($data['loan_amount'] + $data['interest_amount'], 2) < $paid) {
            return response()->json([
                'success' => false,
                'errors' => ['loan_amount' => ['Total payable cannot be less than the amount already settled (' . number_format($paid, 2) . ').']],
            ], 422);
        }

        $settlement->update($data);

        return response()->json(['success' => 'Loan disbursement updated successfully.', 'data' => $settlement], 200);
    }

    public function destroy(Request $request, $id)
    {
        $settlement = LoanSettlement::where('company_id', $request->company_id)->findOrFail($id);

        if ($settlement->repayments()->exists()) {
            return response()->json([
                'error' => 'This disbursement has settlement payments.',
                'details' => 'Delete its settlements first.',
            ], 422);
        }

        $settlement->delete();

        return response()->json(['success' => 'Loan disbursement deleted successfully.'], 200);
    }

    // Days and interest are always recalculated on the server
    private function prepareData(LoanSettlementRequest $request): array
    {
        $data = $request->validated();
        $calc = LoanSettlement::calculate(
            (float) $data['loan_amount'],
            (float) $data['markup_rate'],
            $data['disbursement_date'],
            $data['maturity_date']
        );

        $data['days'] = $calc['days'];
        $data['interest_amount'] = $calc['interest_amount'];

        return $data;
    }

    private function activeBanks($companyId, $includeId = null)
    {
        return MasterBank::where('company_id', $companyId)
            ->where(function ($q) use ($includeId) {
                $q->where('status', 'active');
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    // Requests not yet used in a settlement (plus the current one on edit)
    private function openRequests($companyId, $includeId = null)
    {
        return LoanRequest::with('bank')
            ->where('company_id', $companyId)
            ->where(function ($q) use ($includeId) {
                $q->whereNotIn('id', LoanSettlement::whereNotNull('loan_request_id')->select('loan_request_id'));
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->latest('request_date')
            ->get();
    }
}
