<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\UtilityReportVariableRequest;
use App\Models\Master\PlantPowerSupply;
use Illuminate\Http\Request;

// Utility report variables master: create / edit / active-inactive (no delete)
class UtilityReportVariableController extends Controller
{
    public function index()
    {
        return view('management.master.utility_report_variable.index');
    }

    public function getList(Request $request)
    {
        $powerSupplies = PlantPowerSupply::with('createdBy')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('name', 'like', $searchTerm)
                        ->orWhere('description', 'like', $searchTerm);
                });
            })
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(request('per_page', 25));

        return view('management.master.utility_report_variable.getList', compact('powerSupplies'));
    }

    public function create()
    {
        return view('management.master.utility_report_variable.create');
    }

    public function store(UtilityReportVariableRequest $request)
    {
        $powerSupply = PlantPowerSupply::create($request->validated() + ['created_by' => auth()->user()->id]);

        return response()->json(['success' => 'Utility report variable created successfully.', 'data' => $powerSupply], 201);
    }

    public function edit(Request $request, $id)
    {
        $powerSupply = PlantPowerSupply::where('company_id', $request->company_id)->findOrFail($id);

        return view('management.master.utility_report_variable.edit', compact('powerSupply'));
    }

    public function update(UtilityReportVariableRequest $request, $id)
    {
        $powerSupply = PlantPowerSupply::where('company_id', $request->company_id)->findOrFail($id);
        $powerSupply->update($request->validated());

        return response()->json(['success' => 'Utility report variable updated successfully.', 'data' => $powerSupply], 200);
    }
}
