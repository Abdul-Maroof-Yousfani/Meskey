<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanTypeRequest;
use App\Models\Finance\LoanType;
use App\Models\Finance\LoanTypeBank;
use App\Models\Master\Account\Account;
use App\Models\Master\MasterBank;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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

    public function create(Request $request)
    {
        return view('management.finance.loan_type.create', $this->formOptions($request->company_id));
    }

    public function store(LoanTypeRequest $request)
    {
        $data = $request->validated();

        $loanType = DB::transaction(function () use ($request, $data) {
            $loanType = LoanType::create(Arr::except($data, 'banks') + ['company_id' => $request->company_id]);
            $this->syncBanks($loanType, $data['banks'] ?? []);

            return $loanType;
        });

        return response()->json(['success' => 'Loan type created successfully.', 'data' => $loanType], 201);
    }

    public function show(Request $request, $id)
    {
        $loanType = LoanType::with('banks.masterBank', 'banks.liabilityAccount', 'banks.markupAccount')
            ->where('company_id', $request->company_id)
            ->findOrFail($id);
        return view('management.finance.loan_type.show', compact('loanType'));
    }

    public function edit(Request $request, $id)
    {
        $loanType = LoanType::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.loan_type.edit',
            compact('loanType') + $this->formOptions($request->company_id, $loanType));
    }

    public function update(LoanTypeRequest $request, $id)
    {
        $loanType = LoanType::where('company_id', $request->company_id)->findOrFail($id);
        $data = $request->validated();

        DB::transaction(function () use ($loanType, $data) {
            $loanType->update(Arr::except($data, 'banks'));
            $this->syncBanks($loanType, $data['banks'] ?? []);
        });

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

    // Save the submitted banks and delete the removed ones
    private function syncBanks(LoanType $loanType, array $rows): void
    {
        $loanType->banks()->whereNotIn('master_bank_id', array_column($rows, 'master_bank_id'))->delete();

        foreach ($rows as $row) {
            $loanType->banks()->updateOrCreate(['master_bank_id' => $row['master_bank_id']], [
                'liability_account_id' => $row['liability_account_id'] ?? null,
                'markup_account_id' => $row['markup_account_id'] ?? null,
            ]);
        }
    }

    // Dropdown lists: active records, plus the ones already selected (when editing)
    private function formOptions($companyId, ?LoanType $loanType = null): array
    {
        $saved = $loanType ? $loanType->banks : collect();

        return [
            'banks' => MasterBank::where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhereIn('id', $saved->pluck('master_bank_id')))
                ->orderBy('name')
                ->get(),
            'liabilityAccounts' => $this->accountsUnder(LoanType::LIABILITY_HEAD_PATH, 'liability_account_id', $loanType),
            'markupAccounts' => $this->accountsUnder(LoanType::MARKUP_HEAD_PATH, 'markup_account_id', $loanType),
            'lockedBankIds' => $loanType ? $loanType->activeLoanBankIds() : [],
        ];
    }

    // Bank linked operational accounts under a head, without those attached to another loan type;
    // the form filters them by the selected bank
    private function accountsUnder(string $headPath, string $field, ?LoanType $loanType)
    {
        $savedIds = $loanType ? $loanType->banks->pluck($field)->filter() : [];

        return Account::where('hierarchy_path', 'like', $headPath . '-%')
            ->whereNotNull('master_bank_id')
            ->where('is_operational', 'yes')
            ->whereNotIn('id', LoanTypeBank::takenAccountIds($field, $loanType))
            ->where(fn ($q) => $q->where('status', 'active')->orWhereIn('id', $savedIds))
            ->orderBy('name')
            ->get(['id', 'name', 'hierarchy_path', 'master_bank_id']);
    }
}
