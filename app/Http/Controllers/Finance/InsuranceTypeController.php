<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InsuranceTypeRequest;
use App\Models\Finance\InsuranceType;
use Illuminate\Http\Request;

// Insurance > Setup > Insurance Types
class InsuranceTypeController extends Controller
{
    public function index()
    {
        return view('management.finance.insurance_type.index');
    }

    public function getList(Request $request)
    {
        $types = InsuranceType::withCount('policies')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->orderBy('name')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.insurance_type.getList', compact('types'));
    }

    public function create()
    {
        return view('management.finance.insurance_type.create', ['type' => null]);
    }

    public function store(InsuranceTypeRequest $request)
    {
        $type = InsuranceType::create($request->validated() + ['company_id' => $request->company_id]);

        return response()->json(['success' => 'Insurance type created successfully.', 'data' => $type], 201);
    }

    public function show(Request $request, $id)
    {
        $type = InsuranceType::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.insurance_type.show', compact('type'));
    }

    public function edit(Request $request, $id)
    {
        $type = InsuranceType::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.insurance_type.edit', compact('type'));
    }

    public function update(InsuranceTypeRequest $request, $id)
    {
        $type = InsuranceType::where('company_id', $request->company_id)->findOrFail($id);
        $type->update($request->validated());

        return response()->json(['success' => 'Insurance type updated successfully.', 'data' => $type], 200);
    }

    public function destroy(Request $request, $id)
    {
        $type = InsuranceType::where('company_id', $request->company_id)->findOrFail($id);

        if ($type->policies()->exists()) {
            return response()->json([
                'error' => 'Insurance type cannot be deleted.',
                'details' => 'It is used on policies. Mark it inactive instead.',
            ], 422);
        }

        $type->delete();

        return response()->json(['success' => 'Insurance type deleted successfully.'], 200);
    }
}
