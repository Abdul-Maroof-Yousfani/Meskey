<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InsuranceClaimRequest;
use App\Models\Finance\InsuranceClaim;
use App\Models\Finance\InsurancePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// Insurance > Claims: loss on an insured asset
class InsuranceClaimController extends Controller
{
    public function index()
    {
        return view('management.finance.insurance_claim.index', ['statuses' => InsuranceClaim::STATUSES]);
    }

    public function getList(Request $request)
    {
        $claims = InsuranceClaim::with(['policy.insurer', 'asset'])
            ->where('company_id', $request->company_id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('claim_no', 'like', $term)
                    ->orWhere('insurer_claim_ref', 'like', $term)
                    ->orWhereHas('policy', fn ($pq) => $pq->where('policy_no', 'like', $term))
                    ->orWhereHas('asset', fn ($aq) => $aq->where('name', 'like', $term)));
            })
            ->latest('incident_date')
            ->latest('id')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.insurance_claim.getList', compact('claims'));
    }

    public function create(Request $request)
    {
        return view('management.finance.insurance_claim.create', $this->formOptions($request->company_id));
    }

    public function store(InsuranceClaimRequest $request)
    {
        $claim = DB::transaction(function () use ($request) {
            return InsuranceClaim::create($this->payload($request) + [
                'company_id' => $request->company_id,
                'claim_no' => $this->nextNo($request->company_id),
                'created_by' => auth()->user()->id,
            ]);
        });

        return response()->json(['success' => 'Claim saved successfully.', 'data' => $claim], 201);
    }

    public function show(Request $request, $id)
    {
        $claim = InsuranceClaim::with(['policy.insurer', 'policy.type', 'asset'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        return view('management.finance.insurance_claim.show', compact('claim'));
    }

    public function edit(Request $request, $id)
    {
        $claim = InsuranceClaim::where('company_id', $request->company_id)->findOrFail($id);

        return view('management.finance.insurance_claim.edit',
            compact('claim') + $this->formOptions($request->company_id, $claim));
    }

    public function update(InsuranceClaimRequest $request, $id)
    {
        $claim = InsuranceClaim::where('company_id', $request->company_id)->findOrFail($id);
        $claim->update($this->payload($request, $claim));

        return response()->json(['success' => 'Claim updated successfully.', 'data' => $claim], 200);
    }

    public function destroy(Request $request, $id)
    {
        $claim = InsuranceClaim::where('company_id', $request->company_id)->findOrFail($id);

        if ($claim->status === 'settled') {
            return response()->json([
                'error' => 'Claim cannot be deleted.',
                'details' => 'Settled claims are kept for record.',
            ], 422);
        }

        $file = $claim->attachment;
        $claim->delete();
        if ($file) {
            Storage::disk('public')->delete($file);
        }

        return response()->json(['success' => 'Claim deleted successfully.'], 200);
    }

    private function payload(InsuranceClaimRequest $request, ?InsuranceClaim $claim = null): array
    {
        $data = collect($request->validated())->except('attachment')->all();

        $policy = InsurancePolicy::with('items')->findOrFail($data['insurance_policy_id']);
        $item = $policy->items->firstWhere('insurance_asset_id', (int) $data['insurance_asset_id']);

        // Loss must fall inside the policy period and stay within the sum insured
        $errors = [];
        if ($request->date('incident_date')->lt($policy->period_from) || $request->date('incident_date')->gt($policy->period_to)) {
            $errors['incident_date'] = 'Incident date is outside the policy period ('
                . $policy->period_from->format('d-m-Y') . ' to ' . $policy->period_to->format('d-m-Y') . ').';
        }
        if ($item && $data['claim_amount'] > $item->sum_insured) {
            $errors['claim_amount'] = 'Claim amount is more than the sum insured of this asset (' . number_format($item->sum_insured, 2) . ').';
        }
        if (!empty($data['approved_amount']) && $data['approved_amount'] > $data['claim_amount']) {
            $errors['approved_amount'] = 'Approved amount cannot be more than the claim amount.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        if ($file = $request->file('attachment')) {
            $data['attachment'] = $file->store('finance/insurance_claims', 'public');
            $data['attachment_name'] = $file->getClientOriginalName();
            if ($claim && $claim->attachment) {
                Storage::disk('public')->delete($claim->attachment);
            }
        }

        return $data;
    }

    private function nextNo($companyId): string
    {
        $last = InsuranceClaim::where('company_id', $companyId)->lockForUpdate()->max('id') ?? 0;
        do {
            $no = 'CLM-' . str_pad(++$last, 4, '0', STR_PAD_LEFT);
        } while (InsuranceClaim::where('company_id', $companyId)->where('claim_no', $no)->exists());

        return $no;
    }

    // Policies (not cancelled) with their covered assets, for the dependent dropdown
    private function formOptions($companyId, ?InsuranceClaim $claim = null): array
    {
        $policies = InsurancePolicy::with(['insurer', 'items.asset'])
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $claim->insurance_policy_id ?? 0))
            ->orderByDesc('period_to')
            ->get();

        return [
            'claim' => $claim,
            'statuses' => InsuranceClaim::STATUSES,
            'policies' => $policies,
            'policyAssets' => $policies->mapWithKeys(fn ($p) => [$p->id => $p->items->map(fn ($i) => [
                'id' => $i->insurance_asset_id,
                'name' => $i->asset->asset_code . ' - ' . $i->asset->name,
                'sum_insured' => (float) $i->sum_insured,
            ])->values()]),
        ];
    }
}
