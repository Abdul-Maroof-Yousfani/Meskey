<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MasterBankRequest;
use App\Models\Master\MasterBank;
use Illuminate\Http\Request;

class MasterBankController extends Controller
{
    public function index()
    {
        return view('management.master.master_bank.index');
    }

    public function getList(Request $request)
    {
        $banks = MasterBank::with('employees')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('name', 'like', $searchTerm)
                        ->orWhere('short_name', 'like', $searchTerm)
                        ->orWhere('description', 'like', $searchTerm);
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.master.master_bank.getList', compact('banks'));
    }

    public function create()
    {
        return view('management.master.master_bank.create');
    }

    public function store(MasterBankRequest $request)
    {
        $data = $request->validated();
        $data['company_id'] = $request->company_id;

        $bank = MasterBank::create($data);

        return response()->json(['success' => 'Bank created successfully.', 'data' => $bank], 201);
    }

    public function show(Request $request, $id)
    {
        $bank = MasterBank::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.master.master_bank.show', compact('bank'));
    }

    public function edit(Request $request, $id)
    {
        $bank = MasterBank::where('company_id', $request->company_id)->findOrFail($id);
        return view('management.master.master_bank.edit', compact('bank'));
    }

    public function update(MasterBankRequest $request, $id)
    {
        $bank = MasterBank::where('company_id', $request->company_id)->findOrFail($id);
        $bank->update($request->validated());

        return response()->json(['success' => 'Bank updated successfully.', 'data' => $bank], 200);
    }

    public function destroy(Request $request, $id)
    {
        $bank = MasterBank::where('company_id', $request->company_id)->findOrFail($id);
        $bank->delete();

        return response()->json(['success' => 'Bank deleted successfully.'], 200);
    }
}
