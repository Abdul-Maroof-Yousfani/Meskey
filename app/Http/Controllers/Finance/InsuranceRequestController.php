<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InsuranceRequestRequest;
use App\Models\Acl\Company;
use App\Models\City;
use App\Models\Finance\InsuranceAsset;
use App\Models\Finance\InsurancePolicy;
use App\Models\Finance\InsuranceRequest;
use App\Models\Finance\InsuranceRequestItem;
use App\Models\Finance\InsuranceType;
use App\Models\Master\MasterBank;
use App\Models\Master\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Insurance > Requests: assets asked to be insured; a policy is created from it
class InsuranceRequestController extends Controller
{
    public function index()
    {
        return view('management.finance.insurance_request.index');
    }

    public function getList(Request $request)
    {
        $requests = InsuranceRequest::with(['type', 'insurer', 'policy', 'renewedFrom'])
            ->withCount('items')
            ->where('company_id', $request->company_id)
            ->when($request->status === 'pending', fn ($q) => $q->doesntHave('policy'))
            ->when($request->status === 'done', fn ($q) => $q->has('policy'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('request_no', 'like', $term)
                    ->orWhereHas('insurer', fn ($vq) => $vq->where('name', 'like', $term))
                    ->orWhereHas('type', fn ($tq) => $tq->where('name', 'like', $term)));
            })
            ->latest('request_date')
            ->latest('id')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.insurance_request.getList', compact('requests'));
    }

    public function create(Request $request)
    {
        $draft = new InsuranceRequest($this->companyDetails($request->company_id) + ['request_date' => now()]);
        $draft->setRelation('items', collect());

        return view('management.finance.insurance_request.create', $this->formOptions($request->company_id, $draft));
    }

    // Request for the next period, prefilled from an expiring policy
    public function renew(Request $request, $policyId)
    {
        $old = InsurancePolicy::with(['items.asset', 'renewal'])->where('company_id', $request->company_id)->findOrFail($policyId);

        $pending = InsuranceRequest::where('renewed_from_id', $old->id)->first();
        if ($old->renewal || $pending) {
            return response('<div class="alert alert-warning m-2">Renewal is already '
                . ($old->renewal ? 'done (Policy # ' . e($old->renewal->policy_no) . ')' : 'requested (' . e($pending->request_no) . ')')
                . '.</div>');
        }

        $from = $old->period_to->copy()->addDay();
        $draft = new InsuranceRequest([
            'request_date' => now(),
            'insurance_type_id' => $old->insurance_type_id,
            'vendor_id' => $old->vendor_id,
            'master_bank_id' => $old->master_bank_id,
        ] + (optional($old->request)->only(['address', 'city_id', 'ntn_no', 'strn_no']) ?: $this->companyDetails($request->company_id)) + [
            'period_from' => $from,
            'period_to' => $from->copy()->addYear()->subDay(),
            'renewed_from_id' => $old->id,
        ]);
        // Fresh market values from Asset Setup
        $draft->setRelation('items', $old->items->map(fn ($i) => new InsuranceRequestItem([
            'insurance_asset_id' => $i->insurance_asset_id,
            'market_value' => $i->asset->market_value,
            'sum_insured' => $i->asset->market_value,
        ])));

        return view('management.finance.insurance_request.create',
            ['renewOf' => $old] + $this->formOptions($request->company_id, $draft));
    }

    public function store(InsuranceRequestRequest $request)
    {
        $insRequest = DB::transaction(function () use ($request) {
            $insRequest = InsuranceRequest::create(collect($request->validated())->except('items')->all() + [
                'company_id' => $request->company_id,
                'request_no' => $this->nextNo($request->company_id),
                'created_by' => auth()->user()->id,
            ]);
            $this->syncItems($insRequest, $request);

            return $insRequest;
        });

        return response()->json(['success' => 'Insurance request saved successfully.', 'data' => $insRequest], 201);
    }

    public function show(Request $request, $id)
    {
        $insRequest = InsuranceRequest::with(['type', 'insurer', 'bank', 'city', 'items.asset.location', 'policy', 'renewedFrom'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        return view('management.finance.insurance_request.show', compact('insRequest'));
    }

    public function edit(Request $request, $id)
    {
        $insRequest = InsuranceRequest::with('items')->where('company_id', $request->company_id)->findOrFail($id);

        if ($insRequest->policy()->exists()) {
            return response('<div class="alert alert-warning m-2">Policy is already created from this request. Edit the policy instead.</div>');
        }

        return view('management.finance.insurance_request.edit', $this->formOptions($request->company_id, $insRequest));
    }

    public function update(InsuranceRequestRequest $request, $id)
    {
        $insRequest = InsuranceRequest::where('company_id', $request->company_id)->findOrFail($id);

        if ($insRequest->policy()->exists()) {
            return response()->json(['error' => 'Request cannot be changed.', 'details' => 'Policy is already created from it.'], 422);
        }

        DB::transaction(function () use ($insRequest, $request) {
            $insRequest->update(collect($request->validated())->except('items')->all());
            $this->syncItems($insRequest, $request);
        });

        return response()->json(['success' => 'Insurance request updated successfully.', 'data' => $insRequest], 200);
    }

    public function destroy(Request $request, $id)
    {
        $insRequest = InsuranceRequest::where('company_id', $request->company_id)->findOrFail($id);

        if ($insRequest->policy()->exists()) {
            return response()->json(['error' => 'Request cannot be deleted.', 'details' => 'Policy is already created from it.'], 422);
        }

        $insRequest->delete(); // items are removed by cascade

        return response()->json(['success' => 'Insurance request deleted successfully.'], 200);
    }

    private function syncItems(InsuranceRequest $insRequest, InsuranceRequestRequest $request): void
    {
        $rows = collect($request->input('items', []))->values();
        $assets = InsuranceAsset::where('company_id', $request->company_id)
            ->whereIn('id', $rows->pluck('insurance_asset_id'))
            ->pluck('market_value', 'id');

        $insRequest->items()->delete();
        foreach ($rows as $row) {
            $insRequest->items()->create([
                'insurance_asset_id' => $row['insurance_asset_id'],
                'market_value' => $assets[$row['insurance_asset_id']] ?? 0,
                'sum_insured' => $row['sum_insured'],
            ]);
        }

        $insRequest->update(['sum_insured' => $rows->sum('sum_insured')]);
    }

    // Own company address, NTN and STRN as the default insured details
    private function companyDetails($companyId): array
    {
        $company = Company::find($companyId);

        return [
            'address' => $company->address ?? null,
            'ntn_no' => $company->ntn ?? null,
            'strn_no' => $company->stn ?? null,
        ];
    }

    private function nextNo($companyId): string
    {
        $last = InsuranceRequest::where('company_id', $companyId)->lockForUpdate()->max('id') ?? 0;
        do {
            $no = 'IRQ-' . str_pad(++$last, 4, '0', STR_PAD_LEFT);
        } while (InsuranceRequest::where('company_id', $companyId)->where('request_no', $no)->exists());

        return $no;
    }

    private function formOptions($companyId, ?InsuranceRequest $insRequest = null): array
    {
        $savedAssetIds = $insRequest ? $insRequest->items->pluck('insurance_asset_id') : collect();

        return [
            'insRequest' => $insRequest,
            'types' => InsuranceType::where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $insRequest->insurance_type_id ?? 0))
                ->orderBy('name')->get(['id', 'name']),
            'insurers' => Vendor::where('company_id', $companyId)
                ->where(fn ($q) => $q->where(fn ($iq) => $iq->where('status', 'active')->where('is_insurance_company', 1))
                    ->orWhere('id', $insRequest->vendor_id ?? 0))
                ->orderBy('name')->get(['id', 'name']),
            'banks' => MasterBank::where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $insRequest->master_bank_id ?? 0))
                ->orderBy('name')->get(['id', 'name', 'short_name']),
            'cities' => City::orderBy('name')->get(['id', 'name']),
            'assets' => InsuranceAsset::with('location')
                ->where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhereIn('id', $savedAssetIds))
                ->orderBy('asset_code')
                ->get(),
        ];
    }
}
