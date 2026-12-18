<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanTypeRequest;
use App\Models\Finance\LoanType;
use Illuminate\Http\Request;

// Loan > Setup > Loan Types
class LoanTypeController extends Controller
{
    public function index()
    {
        return view('management.finance.loan_type.index');
    }

    public function getList(Request $request)
    {
        $loanTypes = LoanType::where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('name', 'like', $searchTerm)
                        ->orWhere('short_name', 'like', $searchTerm)
                        ->orWhere('description', 'like', $searchTerm);
                });
            })
            ->orderBy('name')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.loan_type.getList', compact('loanTypes'));
    }

    public function create()
    {
        return view('management.finance.loan_type.create');
    }

    public function store(LoanTypeRequest $request)
    {
        $data = $request->validated();
        $data['company_id'] = $request->company_id;

        $loanType = LoanType::create($data);

        return response()->json(['success' => 'Loan type created successfully.', 'data' => $loanType], 201);
    }

    public function show(Request $request, $id)
    {
        $loanType = LoanType::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.loan_type.show', compact('loanType'));
    }

    public function edit(Request $request, $id)
    {
        $loanType = LoanType::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.loan_type.edit', compact('loanType'));
    }

    public function update(LoanTypeRequest $request, $id)
    {
        $loanType = LoanType::where('company_id', $request->company_id)->findOrFail($id);
        $loanType->update($request->validated());

        return response()->json(['success' => 'Loan type updated successfully.', 'data' => $loanType], 200);
    }

    public function destroy(Request $request, $id)
    {
        $loanType = LoanType::where('company_id', $request->company_id)->findOrFail($id);

        if ($loanType->loanRequests()->exists() || $loanType->disbursements()->exists()) {
            return response()->json([
                'error' => 'Loan type cannot be deleted.',
                'details' => 'It is used on loan requests or disbursements. Mark it inactive instead.',
            ], 422);
        }

        $loanType->delete();

        return response()->json(['success' => 'Loan type deleted successfully.'], 200);
    }
}
