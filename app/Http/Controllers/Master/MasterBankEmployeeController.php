<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MasterBankEmployeeRequest;
use App\Models\Master\MasterBank;
use App\Models\Master\MasterBankEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterBankEmployeeController extends Controller
{
    public function create(Request $request)
    {
        // Active banks, plus inactive ones that already have employees
        $banks = MasterBank::with('employees')
            ->where('company_id', $request->company_id)
            ->where(fn ($q) => $q->where('status', 'active')->orWhereHas('employees'))
            ->orderBy('name')
            ->get();

        $savedEmployees = $banks->mapWithKeys(fn ($bank) => [
            $bank->id => $bank->employees->map->only(['id', 'name', 'phone', 'designation'])->values(),
        ]);

        return view('management.master.master_bank.bank_employees', compact('banks', 'savedEmployees'));
    }

    // Rows with an id are updated, new rows created, removed_ids deleted
    public function store(MasterBankEmployeeRequest $request)
    {
        $data = $request->validated();
        $bank = MasterBank::where('company_id', $request->company_id)->findOrFail($data['master_bank_id']);

        DB::transaction(function () use ($bank, $data) {
            if (!empty($data['removed_ids'])) {
                $bank->employees()->whereIn('id', $data['removed_ids'])->delete();
            }

            foreach ($data['employees'] ?? [] as $row) {
                $values = [
                    'name' => $row['name'],
                    'phone' => $row['phone'] ?? null,
                    'designation' => $row['designation'] ?? null,
                ];

                if (!empty($row['id'])) {
                    $bank->employees()->whereKey($row['id'])->update($values);
                } else {
                    $bank->employees()->create($values);
                }
            }
        });

        return response()->json(['success' => 'Bank employees saved successfully.'], 200);
    }

    public function edit(Request $request, $id)
    {
        $employee = $this->findEmployee($request, $id);
        return view('management.master.master_bank.bank_employee_edit', compact('employee'));
    }

    public function update(Request $request, $id)
    {
        $employee = $this->findEmployee($request, $id);

        $employee->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'designation' => ['nullable', 'string', 'max:255'],
        ], [
            'phone.regex' => 'The number may only contain digits, spaces, +, - and brackets.',
        ], ['phone' => 'number']));

        return response()->json(['success' => 'Bank employee updated successfully.'], 200);
    }

    public function destroy(Request $request, $id)
    {
        $this->findEmployee($request, $id)->delete();

        return response()->json(['success' => 'Bank employee deleted successfully.'], 200);
    }

    // Only employees of the current company's banks
    private function findEmployee(Request $request, $id): MasterBankEmployee
    {
        return MasterBankEmployee::with('bank')
            ->whereHas('bank', fn ($q) => $q->where('company_id', $request->company_id))
            ->findOrFail($id);
    }
}
