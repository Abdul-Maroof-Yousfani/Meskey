<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PlantPowerSupplyRequest;
use App\Models\Master\PlantPowerSupply;
use Illuminate\Http\Request;

// Plant power supply master: create / edit / active-inactive (no delete)
class PlantPowerSupplyController extends Controller
{
    public function index()
    {
        return view('management.master.plant_power_supply.index');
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

        return view('management.master.plant_power_supply.getList', compact('powerSupplies'));
    }

    public function create()
    {
        return view('management.master.plant_power_supply.create');
    }

    public function store(PlantPowerSupplyRequest $request)
    {
        $powerSupply = PlantPowerSupply::create($request->validated() + ['created_by' => auth()->user()->id]);

        return response()->json(['success' => 'Power supply created successfully.', 'data' => $powerSupply], 201);
    }

    public function edit(Request $request, $id)
    {
        $powerSupply = PlantPowerSupply::where('company_id', $request->company_id)->findOrFail($id);

        return view('management.master.plant_power_supply.edit', compact('powerSupply'));
    }

    public function update(PlantPowerSupplyRequest $request, $id)
    {
        $powerSupply = PlantPowerSupply::where('company_id', $request->company_id)->findOrFail($id);
        $powerSupply->update($request->validated());

        return response()->json(['success' => 'Power supply updated successfully.', 'data' => $powerSupply], 200);
    }
}
