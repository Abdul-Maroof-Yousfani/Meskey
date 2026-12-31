<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanRequestRequest;
use App\Models\Finance\BankLoanLimit;
use App\Models\Finance\LoanRequest;
use App\Models\Finance\LoanType;
use App\Models\Finance\LoanSettlement;
use App\Models\Master\MasterBank;
use Illuminate\Http\Request;

class LoanRequestController extends Controller
{
    public function index()
    {
        return view('management.finance.loan_request.index');
    }

    public function getList(Request $request)
    {
        $loanRequests = LoanRequest::with('bank', 'loanType')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('remarks', 'like', $searchTerm)
                        ->orWhere('loan_amount', 'like', $searchTerm)
                        ->orWhereHas('bank', function ($bq) use ($searchTerm) {
                            $bq->where('name', 'like', $searchTerm)
                                ->orWhere('short_name', 'like', $searchTerm);
                        });
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.finance.loan_request.getList', compact('loanRequests'));
    }

    public function create(Request $request)
    {
        $banks = $this->withLimitInfo($this->activeBanks($request->company_id), $request->company_id);
        $loanTypes = LoanType::options($request->company_id);
        return view('management.finance.loan_request.create', compact('banks', 'loanTypes'));
    }

    public function store(LoanRequestRequest $request)
    {
        $data = $request->validated();
        $data['company_id'] = $request->company_id;
        $data['created_by'] = auth()->user()->id;

        $loanRequest = LoanRequest::create($data);

        return response()->json(['success' => 'Loan request created successfully.', 'data' => $loanRequest], 201);
    }

    public function show(Request $request, $id)
    {
        $loanRequest = LoanRequest::with('bank', 'loanType')->where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.loan_request.show', compact('loanRequest'));
    }

    public function edit(Request $request, $id)
    {
        $loanRequest = LoanRequest::where('company_id', $request->company_id)->findOrFail($id);
        // Keep the saved bank in the list even if it is now inactive
        $banks = $this->withLimitInfo(
            $this->activeBanks($request->company_id, $loanRequest->master_bank_id),
            $request->company_id,
            $loanRequest->id
        );
        // Disbursed part is already counted in "used", only the rest takes new limit
        $disbursed = $loanRequest->disbursedAmount();
        $loanTypes = LoanType::options($request->company_id, $loanRequest->loan_type_id);

        return view('management.finance.loan_request.edit', compact('loanRequest', 'banks', 'disbursed', 'loanTypes'));
    }

    public function update(LoanRequestRequest $request, $id)
    {
        $loanRequest = LoanRequest::where('company_id', $request->company_id)->findOrFail($id);
        $loanRequest->update($request->validated());

        return response()->json(['success' => 'Loan request updated successfully.', 'data' => $loanRequest], 200);
    }

    public function destroy(Request $request, $id)
    {
        $loanRequest = LoanRequest::where('company_id', $request->company_id)->findOrFail($id);

        if (\App\Models\Finance\LoanSettlement::where('loan_request_id', $loanRequest->id)->exists()) {
            return response()->json([
                'error' => 'This request is used in a loan disbursement.',
                'details' => 'Delete the disbursement first.',
            ], 422);
        }

        $loanRequest->delete();

        return response()->json(['success' => 'Loan request deleted successfully.'], 200);
    }

    // Active banks that have a loan limit (a request without one is refused), plus the saved one on edit
    private function activeBanks($companyId, $includeId = null)
    {
        return MasterBank::where('company_id', $companyId)
            ->where(function ($q) use ($companyId, $includeId) {
                $q->where(function ($aq) use ($companyId) {
                    $aq->where('status', 'active')
                        ->whereIn('id', BankLoanLimit::where('company_id', $companyId)->pluck('master_bank_id'));
                });
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    // Adds loan_limit (null = not set) and loan_used to each bank, for the limit box in the form
    private function withLimitInfo($banks, $companyId, $exceptRequestId = null)
    {
        $limits = BankLoanLimit::where('company_id', $companyId)->pluck('limit_amount', 'master_bank_id');

        return $banks->each(function ($bank) use ($limits, $companyId, $exceptRequestId) {
            $bank->loan_limit = isset($limits[$bank->id]) ? (float) $limits[$bank->id] : null;
            $bank->loan_used = $bank->loan_limit === null
                ? 0
                : BankLoanLimit::usedAmount($companyId, $bank->id, $exceptRequestId);
        });
    }
}
