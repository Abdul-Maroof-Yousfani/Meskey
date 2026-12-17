<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\BankLoanLimitRequest;
use App\Models\Finance\BankLoanLimit;
use App\Models\Master\MasterBank;
use Illuminate\Http\Request;

class BankLoanLimitController extends Controller
{
    public function index()
    {
        return view('management.finance.bank_loan_limit.index');
    }

    public function getList(Request $request)
    {
        $limits = BankLoanLimit::with('bank')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('limit_amount', 'like', $searchTerm)
                        ->orWhereHas('bank', function ($bq) use ($searchTerm) {
                            $bq->where('name', 'like', $searchTerm)
                                ->orWhere('short_name', 'like', $searchTerm);
                        });
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.finance.bank_loan_limit.getList', compact('limits'));
    }

    public function create(Request $request)
    {
        $banks = $this->bankOptions($request->company_id);
        return view('management.finance.bank_loan_limit.create', compact('banks'));
    }

    public function store(BankLoanLimitRequest $request)
    {
        $data = $request->validated();
        $data['company_id'] = $request->company_id;
        $data['created_by'] = auth()->user()->id;

        $limit = BankLoanLimit::create($data);

        return response()->json(['success' => 'Bank loan limit saved successfully.', 'data' => $limit], 201);
    }

    public function show(Request $request, $id)
    {
        $limit = BankLoanLimit::with('bank')->where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.bank_loan_limit.show', compact('limit'));
    }

    public function edit(Request $request, $id)
    {
        $limit = BankLoanLimit::where('company_id', $request->company_id)->findOrFail($id);
        $banks = $this->bankOptions($request->company_id, $limit->master_bank_id);

        return view('management.finance.bank_loan_limit.edit', compact('limit', 'banks'));
    }

    public function update(BankLoanLimitRequest $request, $id)
    {
        $limit = BankLoanLimit::where('company_id', $request->company_id)->findOrFail($id);
        $limit->update($request->validated());

        return response()->json(['success' => 'Bank loan limit updated successfully.', 'data' => $limit], 200);
    }

    public function destroy(Request $request, $id)
    {
        $limit = BankLoanLimit::where('company_id', $request->company_id)->findOrFail($id);
        $limit->delete();

        return response()->json(['success' => 'Bank loan limit deleted successfully.'], 200);
    }

    // Active banks without a limit yet (plus the current one on edit)
    private function bankOptions($companyId, $includeId = null)
    {
        $usedIds = BankLoanLimit::where('company_id', $companyId)
            ->when($includeId, fn ($q) => $q->where('master_bank_id', '!=', $includeId))
            ->pluck('master_bank_id');

        return MasterBank::where('company_id', $companyId)
            ->whereNotIn('id', $usedIds)
            ->where(function ($q) use ($includeId) {
                $q->where('status', 'active');
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }
}
