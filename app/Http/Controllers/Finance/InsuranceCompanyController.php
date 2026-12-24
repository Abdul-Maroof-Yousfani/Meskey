<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InsuranceCompanyRequest;
use App\Models\Finance\InsurancePolicy;
use App\Models\Master\Account\Account;
use App\Models\Master\Vendor;
use Illuminate\Http\Request;

// Insurance > Setup > Insurance Companies: vendors marked as insurers, with their expense ledger
class InsuranceCompanyController extends Controller
{
    public function index()
    {
        return view('management.finance.insurance_company.index');
    }

    public function getList(Request $request)
    {
        $companies = Vendor::with('expenseAccount')
            ->withCount(['insurancePolicies', 'insurancePolicies as active_policies_count' => fn ($q) => $q->notExpired()])
            ->where('company_id', $request->company_id)
            ->where('is_insurance_company', 1)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('name', 'like', $term)
                    ->orWhere('unique_no', 'like', $term)
                    ->orWhereHas('expenseAccount', fn ($aq) => $aq->where('name', 'like', $term)));
            })
            ->orderBy('name')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.insurance_company.getList', compact('companies'));
    }

    public function create(Request $request)
    {
        $vendors = Vendor::where('company_id', $request->company_id)
            ->where('is_insurance_company', 0)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'unique_no']);

        return view('management.finance.insurance_company.create', [
            'insurer' => null,
            'vendors' => $vendors,
            'accounts' => $this->accountOptions($request->company_id),
        ]);
    }

    public function store(InsuranceCompanyRequest $request)
    {
        $insurer = Vendor::where('company_id', $request->company_id)->findOrFail($request->vendor_id);
        $insurer->update([
            'is_insurance_company' => 1,
            'expense_account_id' => $request->expense_account_id,
        ]);

        return response()->json(['success' => 'Insurance company added successfully.', 'data' => $insurer], 201);
    }

    public function show(Request $request, $id)
    {
        $insurer = $this->find($request, $id)->load('expenseAccount');
        $activePolicies = $insurer->insurancePolicies()->notExpired()->orderBy('period_to')->get(['id', 'policy_no', 'period_from', 'period_to']);

        return view('management.finance.insurance_company.show', compact('insurer', 'activePolicies'));
    }

    public function edit(Request $request, $id)
    {
        $insurer = $this->find($request, $id);

        if ($message = $this->lockedMessage($insurer)) {
            return response('<div class="alert alert-warning m-1">' . e($message) . '</div>');
        }

        return view('management.finance.insurance_company.edit', [
            'insurer' => $insurer,
            'accounts' => $this->accountOptions($request->company_id, $insurer->expense_account_id),
        ]);
    }

    public function update(InsuranceCompanyRequest $request, $id)
    {
        $insurer = $this->find($request, $id);

        if ($message = $this->lockedMessage($insurer)) {
            return response()->json(['error' => 'Insurance company cannot be edited.', 'details' => $message], 422);
        }

        $insurer->update(['expense_account_id' => $request->expense_account_id]);

        return response()->json(['success' => 'Insurance company updated successfully.', 'data' => $insurer], 200);
    }

    // Removes the insurer mark only; the vendor stays
    public function destroy(Request $request, $id)
    {
        $insurer = $this->find($request, $id);

        if ($insurer->insurancePolicies()->exists() || $insurer->insuranceRequests()->exists()) {
            return response()->json([
                'error' => 'Insurance company cannot be removed.',
                'details' => 'It is used on insurance requests or policies.',
            ], 422);
        }

        $insurer->update(['is_insurance_company' => 0, 'expense_account_id' => null]);

        return response()->json(['success' => 'Insurance company removed successfully.'], 200);
    }

    // Expense account is fixed while a policy is active: its vouchers post to it
    private function lockedMessage(Vendor $insurer): ?string
    {
        $count = $insurer->insurancePolicies()->notExpired()->count();

        return $count
            ? "It has $count active " . ($count === 1 ? 'policy' : 'policies') . '. It can be edited after they expire or are cancelled.'
            : null;
    }

    private function find(Request $request, $id): Vendor
    {
        return Vendor::where('company_id', $request->company_id)
            ->where('is_insurance_company', 1)
            ->findOrFail($id);
    }

    // Active accounts under the insurance expense head (plus the saved one on edit)
    private function accountOptions($companyId, $includeId = null)
    {
        return Account::where('company_id', $companyId)
            ->where(fn ($q) => $q->where(fn ($aq) => $aq->where('status', 'active')
                    ->where(fn ($pq) => $pq->where('hierarchy_path', InsurancePolicy::EXPENSE_HEAD_PATH)
                        ->orWhere('hierarchy_path', 'like', InsurancePolicy::EXPENSE_HEAD_PATH . '-%')))
                ->orWhere('id', $includeId ?? 0))
            ->orderBy('name')
            ->get(['id', 'name', 'unique_no', 'hierarchy_path']);
    }
}
