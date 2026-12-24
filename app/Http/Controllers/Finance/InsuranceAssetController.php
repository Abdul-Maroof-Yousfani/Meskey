<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InsuranceAssetRequest;
use App\Models\Finance\InsuranceAsset;
use App\Models\Master\CompanyLocation;
use Illuminate\Http\Request;

// Insurance > Setup > Asset Setup: market value of every asset that can be insured
class InsuranceAssetController extends Controller
{
    public function index()
    {
        return view('management.finance.insurance_asset.index', ['categories' => InsuranceAsset::CATEGORIES]);
    }

    public function getList(Request $request)
    {
        $assets = InsuranceAsset::with(['location', 'activeCover.policy'])
            ->where('company_id', $request->company_id)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->cover === 'insured', fn ($q) => $q->has('activeCover'))
            ->when($request->cover === 'uninsured', fn ($q) => $q->doesntHave('activeCover'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('name', 'like', $term)
                    ->orWhere('asset_code', 'like', $term)
                    ->orWhere('registration_no', 'like', $term));
            })
            ->orderBy('asset_code')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.insurance_asset.getList', compact('assets'));
    }

    public function create(Request $request)
    {
        return view('management.finance.insurance_asset.create', $this->formOptions($request->company_id));
    }

    public function store(InsuranceAssetRequest $request)
    {
        $asset = InsuranceAsset::create($this->payload($request) + [
            'company_id' => $request->company_id,
            'asset_code' => $this->nextCode($request->company_id),
            'created_by' => auth()->user()->id,
        ]);

        return response()->json(['success' => 'Asset saved successfully.', 'data' => $asset], 201);
    }

    public function show(Request $request, $id)
    {
        $asset = InsuranceAsset::with(['location', 'policyItems.policy.type', 'policyItems.policy.insurer', 'claims.policy'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        return view('management.finance.insurance_asset.show', compact('asset'));
    }

    public function edit(Request $request, $id)
    {
        $asset = InsuranceAsset::where('company_id', $request->company_id)->findOrFail($id);

        return view('management.finance.insurance_asset.edit',
            compact('asset') + $this->formOptions($request->company_id, $asset));
    }

    public function update(InsuranceAssetRequest $request, $id)
    {
        $asset = InsuranceAsset::where('company_id', $request->company_id)->findOrFail($id);
        $asset->update($this->payload($request));

        return response()->json(['success' => 'Asset updated successfully.', 'data' => $asset], 200);
    }

    public function destroy(Request $request, $id)
    {
        $asset = InsuranceAsset::where('company_id', $request->company_id)->findOrFail($id);

        if ($asset->policyItems()->exists()) {
            return response()->json([
                'error' => 'Asset cannot be deleted.',
                'details' => 'It is used on policies. Mark it inactive instead.',
            ], 422);
        }

        if ($asset->loanSecurities()->exists()) {
            return response()->json([
                'error' => 'Asset cannot be deleted.',
                'details' => 'It is given as security on a bank loan limit.',
            ], 422);
        }

        $asset->delete();

        return response()->json(['success' => 'Asset deleted successfully.'], 200);
    }

    private function payload(InsuranceAssetRequest $request): array
    {
        $data = $request->validated();
        $source = InsuranceAsset::SOURCES[$data['category']] ?? null;

        // Source only for linkable categories
        $data['source_type'] = $source && !empty($data['source_id']) ? $source['type'] : null;
        $data['source_id'] = $data['source_type'] ? $data['source_id'] : null;

        if ($data['source_type']) {
            $record = $source['model']::where('company_id', $request->company_id)->findOrFail($data['source_id']);
            $data['company_location_id'] = $data['source_type'] === 'company_location'
                ? $record->id
                : ($record->company_location_id ?? $data['company_location_id'] ?? null);
        }

        return $data;
    }

    private function nextCode($companyId): string
    {
        $last = InsuranceAsset::where('company_id', $companyId)->max('id') ?? 0;
        do {
            $code = 'AST-' . str_pad(++$last, 4, '0', STR_PAD_LEFT);
        } while (InsuranceAsset::where('company_id', $companyId)->where('asset_code', $code)->exists());

        return $code;
    }

    // Existing records per category; ones already in Asset Setup are left out (except the current one)
    private function formOptions($companyId, ?InsuranceAsset $asset = null): array
    {
        $sources = [];
        foreach (InsuranceAsset::SOURCES as $category => $src) {
            $usedIds = InsuranceAsset::where('company_id', $companyId)
                ->where('source_type', $src['type'])
                ->when($asset, fn ($q) => $q->where('id', '!=', $asset->id))
                ->pluck('source_id');

            $sources[$category] = $src['model']::where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')
                    ->when($asset && $asset->source_type === $src['type'], fn ($q) => $q->orWhere('id', $asset->source_id)))
                ->whereNotIn('id', $usedIds)
                ->orderBy('name')
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'location_id' => $src['type'] === 'company_location' ? $r->id : $r->company_location_id,
                ])
                ->values();
        }

        return [
            'asset' => $asset,
            'categories' => InsuranceAsset::CATEGORIES,
            'sources' => $sources,
            'locations' => CompanyLocation::where('company_id', $companyId)->where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
