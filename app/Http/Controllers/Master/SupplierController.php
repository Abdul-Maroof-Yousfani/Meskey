<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SupplierRequest;
use App\Models\ArrivalPurchaseOrder;
use App\Models\Master\Account\Account;
use App\Models\Master\Broker;
use App\Models\Master\CompanyLocation;
use App\Models\Master\Supplier;
use App\Models\SupplierCompanyBankDetail;
use App\Models\SupplierOwnerBankDetail;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function __construct()
    {
        $this->middleware('check.company:raw-material-supplier', ['only' => ['index', 'edit', 'getList']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $locations = CompanyLocation::where('status', 'active')
            ->when(request('company_id'), fn ($q) => $q->where('company_id', request('company_id')))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('management.master.supplier.index', compact('locations'));
    }

    /**
     * Get list of categories.
     */
    public function getList(Request $request)
    {
        $Suppliers = Supplier::when($request->filled('search'), function ($q) use ($request) {
            $searchTerm = '%' . $request->search . '%';

            // Grouped so the company scope below still applies
            return $q->where(function ($sq) use ($searchTerm) {
                $sq->where('name', 'like', $searchTerm)
                    ->orWhere('company_name', 'like', $searchTerm)
                    ->orWhere('owner_name', 'like', $searchTerm)
                    ->orWhere('unique_no', 'like', $searchTerm);
            });
        })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('gate_buying'), fn ($q) => $q->where('is_gate_buying_supplier', $request->gate_buying))
            ->when($request->filled('defaulter'), fn ($q) => $q->where('defaulter', (int) $request->defaulter))
            // Location ids are stored as a JSON array of strings
            ->when($request->filled('location_id'), fn ($q) => $q->whereJsonContains('company_location_ids', (string) $request->location_id))
            ->when($request->filled('daterange'), function ($q) use ($request) {
                $dates = explode(' - ', $request->daterange);
                if (count($dates) !== 2) {
                    return $q;
                }
                try {
                    $start = \Carbon\Carbon::createFromFormat('m/d/Y', trim($dates[0]))->format('Y-m-d');
                    $end = \Carbon\Carbon::createFromFormat('m/d/Y', trim($dates[1]))->format('Y-m-d');
                } catch (\Throwable $e) {
                    return $q;
                }

                return $q->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end);
            })
            ->where('company_id', $request->company_id)
            ->latest()
            ->paginate(request('per_page', 25));

        // dd($Suppliers->first()->company_location_ids);
        return view('management.master.supplier.getList', compact('Suppliers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $companyLocation = CompanyLocation::where('status', 'active')->get();
        $accounts = Account::whereHas('parent', function ($query) {
            $query->where('name', 'Supplier')
                ->orWhere('name', 'Broker');
        })->get();

        return view('management.master.supplier.create', compact('companyLocation', 'accounts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function storebk(SupplierRequest $request)
    {
        $data = $request->validated();
        $request = $request->all();

        $request['unique_no'] = generateUniqueNumber('suppliers', null, null, 'unique_no');
        $Supplier = Supplier::create($request);

        return response()->json(['success' => 'Supplier created successfully.', 'data' => $Supplier], 201);
    }

    public function store(SupplierRequest $request)
    {
        DB::beginTransaction();

        try {
            $data = $request->validated();
            $requestData = $request->all();

            $companyId = $request->company_id ?: (auth()->user()?->current_company_id ?? auth()->user()?->company_id ?? 1);
            $companyName = trim($request->company_name);
            $ownerName = trim($request->owner_name);

            // Double-check duplicate supplier: same company_name AND same owner_name
            $duplicateSupplier = Supplier::where('company_id', $companyId)
                ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower($companyName)])
                ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)])
                ->exists();

            if ($duplicateSupplier) {
                return response()->json([
                    'error' => "A supplier with Company Name '{$companyName}' and Owner Name '{$ownerName}' already exists.",
                    'errors' => ['company_name' => ["A supplier with Company Name '{$companyName}' and Owner Name '{$ownerName}' already exists."]],
                ], 422);
            }

            $requestData['company_id'] = $companyId;
            $requestData['unique_no'] = generateUniqueNumber('suppliers', null, null, 'unique_no');
            $requestData['name'] = $companyName;
            $requestData['company_name'] = $companyName;
            $requestData['owner_name'] = $ownerName;
            $requestData['company_location_ids'] = $request->company_location_ids;
            $requestData['is_gate_buying_supplier'] = $request->is_gate_buying_supplier ?? 'No';
            $isSupplier = $requestData['is_gate_buying_supplier'] == 'Yes';

            // COA Account Deduplication / Reuse for Suppliers (Hierarchy Path: 2-2)
            if (!empty($request->account_id)) {
                $requestData['account_id'] = $request->account_id;
            } else {
                $existingAccount = Account::where('company_id', $companyId)
                    ->where(function ($q) {
                        $q->where('table_name', 'suppliers')
                          ->orWhere('hierarchy_path', 'like', '2-2-%');
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)])
                    ->first();

                if ($existingAccount && !Supplier::where('account_id', $existingAccount->id)->exists()) {
                    $requestData['account_id'] = $existingAccount->id;
                } else {
                    $accountName = $existingAccount ? "{$companyName} - {$ownerName}" : $companyName;
                    $account = Account::create(getParamsForAccountCreationByPath($companyId, $accountName, '2-2', 'suppliers'));
                    $requestData['account_id'] = $account->id;
                }
            }

            $supplier = Supplier::create($requestData);

            if (!empty($request->company_bank_name)) {
                foreach ($request->company_bank_name as $key => $bankName) {
                    if (empty($bankName)) {
                        continue;
                    }

                    SupplierCompanyBankDetail::create([
                        'bank_name' => $bankName,
                        'branch_name' => $request->company_branch_name[$key] ?? '',
                        'branch_code' => $request->company_branch_code[$key] ?? '',
                        'account_title' => $request->company_account_title[$key] ?? '',
                        'account_number' => $request->company_account_number[$key] ?? '',
                        'supplier_id' => $supplier->id,
                    ]);
                }
            }

            if (!empty($request->owner_bank_name)) {
                foreach ($request->owner_bank_name as $key => $bankName) {
                    if (empty($bankName)) {
                        continue;
                    }

                    SupplierOwnerBankDetail::create([
                        'bank_name' => $bankName,
                        'branch_name' => $request->owner_branch_name[$key] ?? '',
                        'branch_code' => $request->owner_branch_code[$key] ?? '',
                        'account_title' => $request->owner_account_title[$key] ?? '',
                        'account_number' => $request->owner_account_number[$key] ?? '',
                        'supplier_id' => $supplier->id,
                    ]);
                }
            }

            if ($request->has('create_as_broker') && $request->create_as_broker) {
                $existingBroker = Broker::where('company_id', $companyId)
                    ->where(function ($q) use ($companyName, $ownerName) {
                        $q->where(function ($sq) use ($companyName, $ownerName) {
                            $sq->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower($companyName)])
                               ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)]);
                        })
                        ->orWhere(function ($sq) use ($companyName, $ownerName) {
                            $sq->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)])
                               ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)]);
                        })
                        ->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)]);
                    })
                    ->first();

                $existingBrokerAccount = Account::where('company_id', $companyId)
                    ->where(function ($q) {
                        $q->where('table_name', 'brokers')
                          ->orWhere('hierarchy_path', 'like', '2-3-%');
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)])
                    ->first();

                if ($existingBroker) {
                    $updateData = [
                        'name' => $companyName,
                        'company_name' => $companyName,
                        'owner_name' => $ownerName,
                        'email' => $supplier->email ?? $existingBroker->email,
                        'phone' => $supplier->phone ?? $existingBroker->phone,
                        'address' => $supplier->address ?? $existingBroker->address,
                        'ntn' => $supplier->ntn ?? $existingBroker->ntn,
                        'stn' => $supplier->stn ?? $existingBroker->stn,
                        'status' => $supplier->status ?? $existingBroker->status,
                    ];
                    if (empty($existingBroker->account_id) && $existingBrokerAccount) {
                        $updateData['account_id'] = $existingBrokerAccount->id;
                    }
                    $existingBroker->update($updateData);
                } else {
                    if ($existingBrokerAccount && !Broker::where('account_id', $existingBrokerAccount->id)->exists()) {
                        $brokerAccountId = $existingBrokerAccount->id;
                    } else {
                        $accountName = $existingBrokerAccount ? "{$companyName} - {$ownerName}" : $companyName;
                        $Brokeraccount = Account::create(getParamsForAccountCreationByPath($companyId, $accountName, '2-3', 'brokers'));
                        $brokerAccountId = $Brokeraccount->id;
                    }

                    $brokerData = [
                        'company_id' => $supplier->company_id ?? null,
                        'unique_no' => generateUniqueNumber('brokers', null, null, 'unique_no'),
                        'name' => $supplier->company_name,
                        'company_name' => $supplier->company_name,
                        'owner_name' => $ownerName,
                        'account_id' => $brokerAccountId,
                        'email' => $supplier->email ?? null,
                        'phone' => $supplier->phone ?? null,
                        'address' => $supplier->address ?? null,
                        'ntn' => $supplier->ntn ?? null,
                        'stn' => $supplier->stn ?? null,
                        'status' => $supplier->status,
                        'is_for_sales' => 0,
                    ];

                    Broker::create($brokerData);
                }
            }

            DB::commit();

            $supplier->refresh();
            $newValues = $this->buildSupplierAuditValues($supplier);

            AuditLogService::log(
                $supplier,
                'supplier_created',
                "Supplier '{$supplier->company_name}'" . ($supplier->unique_no ? " (Code: {$supplier->unique_no})" : "") . " created.",
                null,
                $newValues
            );

            return response()->json([
                'success' => 'Supplier created successfully.',
                'data' => [],
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'error' => $e->validator->errors()->first(),
                'errors' => $e->validator->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'Failed to create supplier. Please try again.',
                'details' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $supplier = Supplier::with([
            'companyBankDetails',
            'ownerBankDetails',
        ])->findOrFail($id);

        $companyLocations = CompanyLocation::all();
        $selectedLocations = $supplier->company_location_ids ?? [];
        $accounts = Account::whereHas('parent', function ($query) {
            $query->where('name', 'Supplier')
                ->orWhere('name', 'Broker');
        })->get();

        return view('management.master.supplier.edit', [
            'supplier' => $supplier,
            'companyLocations' => $companyLocations,
            'selectedLocations' => $selectedLocations,
            'accounts' => $accounts,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $oldValues = $this->buildSupplierAuditValues($supplier);

        DB::beginTransaction();

        try {
            $data = $request->validated();
            $requestData = $request->all();

            $companyId = $request->company_id ?: ($supplier->company_id ?: (auth()->user()?->current_company_id ?? auth()->user()?->company_id ?? 1));
            $companyName = trim($request->company_name);
            $ownerName = trim($request->owner_name);

            // Double check duplicate supplier: same company_name AND same owner_name (ignoring current supplier)
            $duplicateSupplier = Supplier::where('company_id', $companyId)
                ->where('id', '!=', $supplier->id)
                ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower($companyName)])
                ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)])
                ->exists();

            if ($duplicateSupplier) {
                return response()->json([
                    'error' => "A supplier with Company Name '{$companyName}' and Owner Name '{$ownerName}' already exists.",
                    'errors' => ['company_name' => ["A supplier with Company Name '{$companyName}' and Owner Name '{$ownerName}' already exists."]],
                ], 422);
            }

            $requestData['company_id'] = $companyId;
            $requestData['name'] = $companyName;
            $requestData['company_name'] = $companyName;
            $requestData['owner_name'] = $ownerName;
            $requestData['is_gate_buying_supplier'] = $request->is_gate_buying_supplier ?? 'No';
            $requestData['defaulter'] = $request->defaulter ?? 0;

            if ($supplier->account) {
                // Existing account update only if company name changed and account belongs to suppliers
                if ($supplier->company_name !== $companyName && $supplier->account->table_name === 'suppliers') {
                    $supplier->account->update([
                        'name' => $companyName,
                    ]);
                }
            } elseif (!empty($request->account_id)) {
                $requestData['account_id'] = $request->account_id;
            } else {
                // Check if unlinked COA exists before creating new
                $existingAccount = Account::where('company_id', $companyId)
                    ->where(function ($q) {
                        $q->where('table_name', 'suppliers')
                          ->orWhere('hierarchy_path', 'like', '2-2-%');
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)])
                    ->first();

                if ($existingAccount && !Supplier::where('account_id', $existingAccount->id)->where('id', '!=', $supplier->id)->exists()) {
                    $requestData['account_id'] = $existingAccount->id;
                } else {
                    $accountName = $existingAccount ? "{$companyName} - {$ownerName}" : $companyName;
                    $account = Account::create(getParamsForAccountCreationByPath($companyId, $accountName, '2-2', 'suppliers'));
                    $requestData['account_id'] = $account->id;
                }
            }

            if ($supplier->defaulter == 1 && $request->defaulter != 1) {
                ArrivalPurchaseOrder::where('supplier_id', $supplier->id)->update(['defaulter' => 0]);
            }

            $supplier->update($requestData);


            $this->updateBankDetails(
                $supplier,
                $request->company_bank_name ?? [],
                $request->company_branch_name ?? [],
                $request->company_branch_code ?? [],
                $request->company_account_title ?? [],
                $request->company_account_number ?? [],
                'companyBankDetails'
            );

            $this->updateBankDetails(
                $supplier,
                $request->owner_bank_name ?? [],
                $request->owner_branch_name ?? [],
                $request->owner_branch_code ?? [],
                $request->owner_account_title ?? [],
                $request->owner_account_number ?? [],
                'ownerBankDetails'
            );

            if ($request->has('create_as_broker')) {
                $existingBroker = $supplier->broker ?? Broker::where('company_id', $companyId)
                    ->where(function ($q) use ($companyName, $ownerName) {
                        $q->where(function ($sq) use ($companyName, $ownerName) {
                            $sq->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower($companyName)])
                               ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)]);
                        })
                        ->orWhere(function ($sq) use ($companyName, $ownerName) {
                            $sq->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)])
                               ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)]);
                        })
                        ->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)]);
                    })
                    ->first();

                $existingBrokerAccount = Account::where('company_id', $companyId)
                    ->where(function ($q) {
                        $q->where('table_name', 'brokers')
                          ->orWhere('hierarchy_path', 'like', '2-3-%');
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($companyName)])
                    ->first();

                if ($existingBroker) {
                    $updateData = [
                        'name' => $companyName,
                        'company_name' => $companyName,
                        'owner_name' => $ownerName,
                        'email' => $supplier->email ?? $existingBroker->email,
                        'phone' => $supplier->phone ?? $existingBroker->phone,
                        'address' => $supplier->address ?? $existingBroker->address,
                        'ntn' => $supplier->ntn ?? $existingBroker->ntn,
                        'stn' => $supplier->stn ?? $existingBroker->stn,
                        'status' => $supplier->status ?? $existingBroker->status,
                    ];
                    if ($request->account_id) {
                        $updateData['account_id'] = $request->account_id;
                    } elseif (empty($existingBroker->account_id) && $existingBrokerAccount) {
                        $updateData['account_id'] = $existingBrokerAccount->id;
                    }
                    $existingBroker->update($updateData);
                    if ($existingBroker->account) {
                        $existingBroker->account->update(['name' => $companyName]);
                    }
                } else {
                    if ($existingBrokerAccount && !Broker::where('account_id', $existingBrokerAccount->id)->exists()) {
                        $brokerAccountId = $existingBrokerAccount->id;
                    } else {
                        $accountName = $existingBrokerAccount ? "{$companyName} - {$ownerName}" : $companyName;
                        $Brokeraccount = Account::create(getParamsForAccountCreationByPath($companyId, $accountName, '2-3', 'brokers'));
                        $brokerAccountId = $Brokeraccount->id;
                    }

                    $brokerData = [
                        'company_id' => $supplier->company_id ?? null,
                        'unique_no' => generateUniqueNumber('brokers', null, null, 'unique_no'),
                        'name' => $supplier->company_name,
                        'company_name' => $supplier->company_name,
                        'owner_name' => $ownerName,
                        'account_id' => $request->account_id ?: $brokerAccountId,
                        'email' => $supplier->email ?? null,
                        'phone' => $supplier->phone ?? null,
                        'address' => $supplier->address ?? null,
                        'ntn' => $supplier->ntn ?? null,
                        'stn' => $supplier->stn ?? null,
                        'status' => $supplier->status,
                        'is_for_sales' => 0,
                    ];

                    Broker::create($brokerData);
                }
            } elseif ($supplier->broker) {
                $supplier->broker->delete();
            }

            DB::commit();

            $supplier->refresh();
            $newValues = $this->buildSupplierAuditValues($supplier);

            AuditLogService::log(
                $supplier,
                'supplier_updated',
                "Supplier '{$supplier->company_name}'" . ($supplier->unique_no ? " (Code: {$supplier->unique_no})" : "") . " updated.",
                $oldValues,
                $newValues
            );

            return response()->json([
                'success' => 'Supplier updated successfully.',
                'data' => [],
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'error' => $e->validator->errors()->first(),
                'errors' => $e->validator->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'Failed to update supplier. Please try again.',
                'details' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    protected function updateBankDetails($supplier, $bankNames, $branchNames, $branchCodes, $accountTitles, $accountNumbers, $relation)
    {
        $existingIds = $supplier->{$relation}->pluck('id')->toArray();
        $updatedIds = [];

        foreach ($bankNames as $index => $bankName) {
            if (empty($bankName)) {
                continue;
            }

            $bankData = [
                'bank_name' => $bankName,
                'branch_name' => $branchNames[$index] ?? '',
                'branch_code' => $branchCodes[$index] ?? '',
                'account_title' => $accountTitles[$index] ?? '',
                'account_number' => $accountNumbers[$index] ?? '',
            ];

            if ($index < count($existingIds)) {
                $supplier->{$relation}()->where('id', $existingIds[$index])->update($bankData);
                $updatedIds[] = $existingIds[$index];
            } else {
                $supplier->{$relation}()->create($bankData);
            }
        }

        $toDelete = array_diff($existingIds, $updatedIds);
        if (!empty($toDelete)) {
            $supplier->{$relation}()->whereIn('id', $toDelete)->delete();
        }
    }

    public function importModal()
    {
        return view('management.master.supplier.import_modal');
    }

    public function importRow(Request $request)
    {
        DB::beginTransaction();
        try {
            $rowData = $request->row_data;
            $meskeyCompanyId = $request->company_id ?: (auth()->user()?->current_company_id ?? auth()->user()?->company_id ?? 1);
            // Location Selection (Index 22, optional, pipe-separated names like Location A|Location B)
            $locationIds = null;
            $csvLocations = trim($rowData[22] ?? '');
            if (!empty($csvLocations)) {
                $locationNames = array_map('trim', explode('|', $csvLocations));
                $locationNames = array_filter($locationNames); // Remove empty values

                if (!empty($locationNames)) {
                    $allLocations = CompanyLocation::where('status', 'active')->get();
                    $locationMap = [];
                    foreach ($allLocations as $loc) {
                        $locationMap[strtolower($loc->name)] = $loc->id;
                    }

                    $matchedIds = [];
                    foreach ($locationNames as $name) {
                        $lowerName = strtolower($name);
                        if (isset($locationMap[$lowerName])) {
                            $matchedIds[] = (string) $locationMap[$lowerName];
                        }
                    }

                    $locationIds = !empty($matchedIds) ? array_values(array_unique($matchedIds)) : null;
                }
            }


            if (empty($rowData) || count($rowData) < 6) {
                throw new \Exception("Insufficient data in row.");
            }

            // Cleanup & Format data
            $companyName = trim($rowData[0] ?? '');
            $ownerName = trim($rowData[1] ?? '');
            if ($ownerName === '') {
                $ownerName = $companyName;
            }

            $mobile = trim($rowData[2] ?? '');
            // Auto-fix leading zero if stripped by Excel (if 10 digits starting with 3, prepend 0)
            if (strlen($mobile) == 10 && str_starts_with($mobile, '3')) {
                $mobile = '0' . $mobile;
            }

            // Type & Status Normalization
            $rawType = trim($rowData[4] ?? '');
            $type = !empty($rawType) ? strtolower(str_replace([' ', '-'], '_', $rawType)) : 'raw_material';

            $rawStatus = trim($rowData[5] ?? '');
            $status = !empty($rawStatus) ? strtolower($rawStatus) : 'active';
            if ($status === 'in_active')
                $status = 'inactive';

            // Mapping
            $data = [
                'company_id' => $meskeyCompanyId,
                'company_name' => $companyName,
                'owner_name' => $ownerName,
                'owner_mobile_no' => $mobile,
                'owner_cnic_no' => $rowData[3] ?? '',
                'type' => $type,
                'status' => $status,
                'email' => $rowData[6] ?? null,
                'phone' => $rowData[7] ?? null,
                'address' => $rowData[8] ?? null,
                'ntn' => $rowData[9] ?? null,
                'stn' => $rowData[10] ?? null,
                'create_as_broker' => (strtolower($rowData[11] ?? '') == 'yes'),
                'company_location_ids' => $locationIds,
            ];

            // Reduced Validation (Mainly presence checks)
            $validator = \Illuminate\Support\Facades\Validator::make($data, [
                'company_id' => 'required|exists:companies,id',
                'company_name' => 'required|string|max:255',
                'owner_name' => 'required',
                'owner_mobile_no' => 'required',
                'type' => 'required|in:raw_material,store_supplier',
                'status' => 'required|in:active,inactive',
            ]);

            if ($validator->fails()) {
                throw new \Exception(implode(', ', $validator->errors()->all()));
            }

            // Strict duplicate supplier check: same company_name AND same owner_name
            $duplicateSupplier = Supplier::where('company_id', $meskeyCompanyId)
                ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower(trim($companyName))])
                ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower(trim($ownerName))])
                ->first();

            if ($duplicateSupplier) {
                throw new \Exception("Duplicate Supplier: A supplier with Company Name '{$companyName}' and Owner Name '{$ownerName}' already exists.");
            }

            // Create new supplier with COA Account (check for unlinked existing account first to avoid duplicates)
            $existingAccount = Account::where('company_id', $meskeyCompanyId)
                ->where(function ($q) {
                    $q->where('table_name', 'suppliers')
                      ->orWhere('hierarchy_path', 'like', '2-2-%');
                })
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($companyName))])
                ->first();

            if ($existingAccount && !Supplier::where('account_id', $existingAccount->id)->exists()) {
                $data['account_id'] = $existingAccount->id;
            } else {
                $accountName = $existingAccount ? "{$companyName} - {$ownerName}" : $companyName;
                $account = Account::create(getParamsForAccountCreationByPath($meskeyCompanyId, $accountName, '2-2', 'suppliers'));
                $data['account_id'] = $account->id;
            }

            $data['unique_no'] = generateUniqueNumber('suppliers', null, null, 'unique_no');
            $data['name'] = $companyName;
            $supplier = Supplier::create($data);

            // Company Bank Detail (Columns 12-16: Name, Branch, Code, Title, Acc)
            if (!empty($rowData[12])) {
                // Refresh or update company bank detail
                $supplier->companyBankDetails()->delete();
                SupplierCompanyBankDetail::create([
                    'supplier_id' => $supplier->id,
                    'bank_name' => $rowData[12],
                    'branch_name' => $rowData[13] ?? '',
                    'branch_code' => $rowData[14] ?? '',
                    'account_title' => $rowData[15] ?? '',
                    'account_number' => $rowData[16] ?? '',
                ]);
            }

            // Owner Bank Detail (Columns 17-21: Name, Branch, Code, Title, Acc)
            if (!empty($rowData[17])) {
                $supplier->ownerBankDetails()->delete();
                SupplierOwnerBankDetail::create([
                    'supplier_id' => $supplier->id,
                    'bank_name' => $rowData[17],
                    'branch_name' => $rowData[18] ?? '',
                    'branch_code' => $rowData[19] ?? '',
                    'account_title' => $rowData[20] ?? '',
                    'account_number' => $rowData[21] ?? '',
                ]);
            }

            // Broker creation if requested
            if ($data['create_as_broker']) {
                $broker = Broker::where('company_id', $meskeyCompanyId)
                    ->where(function ($q) use ($companyName, $ownerName) {
                        $q->where(function ($sq) use ($companyName, $ownerName) {
                            $sq->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower(trim($companyName))])
                               ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower(trim($ownerName))]);
                        })
                        ->orWhere(function ($sq) use ($companyName, $ownerName) {
                            $sq->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($companyName))])
                               ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower(trim($ownerName))]);
                        })
                        ->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($companyName))]);
                    })
                    ->first();

                $existingBrokerAccount = Account::where('company_id', $meskeyCompanyId)
                    ->where(function ($q) {
                        $q->where('table_name', 'brokers')
                          ->orWhere('hierarchy_path', 'like', '2-3-%');
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($companyName))])
                    ->first();

                if ($broker) {
                    $updateData = [
                        'name' => $companyName,
                        'company_name' => $companyName,
                        'owner_name' => $ownerName,
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'address' => $data['address'],
                        'ntn' => $data['ntn'],
                        'stn' => $data['stn'],
                        'status' => $data['status'],
                    ];
                    if (empty($broker->account_id) && $existingBrokerAccount) {
                        $updateData['account_id'] = $existingBrokerAccount->id;
                    }
                    $broker->update($updateData);
                    if ($broker->account) {
                        $broker->account->update(['name' => $companyName]);
                    }
                } else {
                    if ($existingBrokerAccount && !Broker::where('account_id', $existingBrokerAccount->id)->exists()) {
                        $brokerAccountId = $existingBrokerAccount->id;
                    } else {
                        $accountName = $existingBrokerAccount ? "{$companyName} - {$ownerName}" : $companyName;
                        $Brokeraccount = Account::create(getParamsForAccountCreationByPath($meskeyCompanyId, $accountName, '2-3', 'brokers'));
                        $brokerAccountId = $Brokeraccount->id;
                    }

                    Broker::create([
                        'company_id' => $meskeyCompanyId,
                        'unique_no' => generateUniqueNumber('brokers', null, null, 'unique_no'),
                        'name' => $companyName,
                        'company_name' => $companyName,
                        'owner_name' => $ownerName,
                        'account_id' => $brokerAccountId,
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'address' => $data['address'],
                        'ntn' => $data['ntn'],
                        'stn' => $data['stn'],
                        'status' => $data['status'],
                        'is_for_sales' => 0,
                    ]);
                }
            }

            DB::commit();

            try {
                $supplier->refresh();
                $newValues = $this->buildSupplierAuditValues($supplier);
                AuditLogService::log(
                    $supplier,
                    'supplier_created',
                    "Supplier '{$supplier->company_name}'" . ($supplier->unique_no ? " (Code: {$supplier->unique_no})" : "") . " imported via Excel/CSV.",
                    null,
                    $newValues
                );
            } catch (\Exception $e) {
                // Ignore audit logging errors during import
            }

            return response()->json(['status' => 'success', 'message' => 'Imported successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return response()->json(['success' => 'Category deleted successfully.'], 200);
    }

    public function show($id)
    {
        $supplier = Supplier::with([
            'companyBankDetails',
            'ownerBankDetails',
        ])->findOrFail($id);

        return view('management.master.supplier.show', compact('supplier'));
    }

    /**
     * Build audit values array for supplier.
     */
    protected function buildSupplierAuditValues(Supplier $supplier): array
    {
        $supplier->loadMissing([
            'account',
            'companyBankDetails',
            'ownerBankDetails',
        ]);

        $locNames = [];
        if (!empty($supplier->company_location_ids) && is_array($supplier->company_location_ids)) {
            $locNames = CompanyLocation::whereIn('id', $supplier->company_location_ids)->pluck('name')->toArray();
        }

        $compBanks = [];
        foreach ($supplier->companyBankDetails as $b) {
            $parts = array_filter([
                $b->bank_name,
                $b->account_title ? "Title: {$b->account_title}" : null,
                $b->account_number ? "A/C: {$b->account_number}" : null,
                $b->branch_name ? "Branch: {$b->branch_name}" : null,
                $b->branch_code ? "Code: {$b->branch_code}" : null,
            ]);
            $compBanks[] = implode(' | ', $parts);
        }

        $ownerBanks = [];
        foreach ($supplier->ownerBankDetails as $b) {
            $parts = array_filter([
                $b->bank_name,
                $b->account_title ? "Title: {$b->account_title}" : null,
                $b->account_number ? "A/C: {$b->account_number}" : null,
                $b->branch_name ? "Branch: {$b->branch_name}" : null,
                $b->branch_code ? "Code: {$b->branch_code}" : null,
            ]);
            $ownerBanks[] = implode(' | ', $parts);
        }

        return [
            'unique_no'                => $supplier->unique_no,
            'is_gate_buying_supplier'  => $supplier->is_gate_buying_supplier ? ucfirst($supplier->is_gate_buying_supplier) : 'No',
            'type'                     => $supplier->type ? ucwords(str_replace('_', ' ', $supplier->type)) : 'Raw Material',
            'company_name'             => $supplier->company_name,
            'owner_name'               => $supplier->owner_name,
            'owner_cnic_no'            => $supplier->owner_cnic_no,
            'owner_mobile_no'          => $supplier->owner_mobile_no,
            'next_to_kin'              => $supplier->next_to_kin,
            'next_to_kin_mobile_no'    => $supplier->next_to_kin_mobile_no,
            'email'                    => $supplier->email,
            'phone'                    => $supplier->phone,
            'address'                  => $supplier->address,
            'ntn'                      => $supplier->ntn,
            'stn'                      => $supplier->stn,
            'status'                   => $supplier->status ? ucfirst($supplier->status) : 'Active',
            'defaulter'                => $supplier->defaulter ? 'Yes' : 'No',
            'account_id'               => $supplier->account ? "{$supplier->account->name} [{$supplier->account->unique_no}]" : ($supplier->account_id ? "Account #{$supplier->account_id}" : null),
            'company_locations'        => !empty($locNames) ? implode(', ', $locNames) : 'None',
            'company_bank_details'     => !empty($compBanks) ? implode("\n", $compBanks) : 'None',
            'owner_bank_details'       => !empty($ownerBanks) ? implode("\n", $ownerBanks) : 'None',
        ];
    }

    /**
     * Get audit logs for a supplier.
     */
    public function getAuditLogs(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $logs = AuditLog::with('user')
            ->where(function ($q) use ($supplier) {
                $q->where(function ($sq) use ($supplier) {
                    $sq->whereIn('model_type', [Supplier::class, 'Supplier', 'App\Models\Master\Supplier'])
                        ->where('model_id', $supplier->id);
                });
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $fieldLabels = [
            'unique_no'                => 'Supplier Code #',
            'is_gate_buying_supplier'  => 'Gate Buying Supplier',
            'type'                     => 'Supplier Type',
            'company_name'             => 'Company Name',
            'owner_name'               => 'Owner Name',
            'owner_cnic_no'            => 'Owner CNIC',
            'owner_mobile_no'          => 'Owner Mobile No',
            'next_to_kin'              => 'Next of Kin',
            'next_to_kin_mobile_no'    => 'Next of Kin Mobile',
            'email'                    => 'Email',
            'phone'                    => 'Phone',
            'address'                  => 'Address',
            'ntn'                      => 'NTN #',
            'stn'                      => 'STN #',
            'status'                   => 'Status',
            'defaulter'                => 'Defaulter',
            'account_id'               => 'COA Account',
            'company_locations'        => 'Assigned Locations',
            'company_bank_details'     => 'Company Bank Details',
            'owner_bank_details'       => 'Owner Bank Details',
        ];

        $filteredLogs = [];
        $skipKeys = ['id', 'company_id', 'deleted_at', 'created_at', 'updated_at', 'name', 'prefix', 'company_location_ids', 'attachment'];

        foreach ($logs as $log) {
            $rawOld = is_array($log->old_values) ? $log->old_values : (!empty($log->old_values) ? json_decode($log->old_values, true) : []);
            if (is_string($rawOld)) $rawOld = json_decode($rawOld, true);

            $rawNew = is_array($log->new_values) ? $log->new_values : (!empty($log->new_values) ? json_decode($log->new_values, true) : []);
            if (is_string($rawNew)) $rawNew = json_decode($rawNew, true);

            $old = is_array($rawOld) ? $rawOld : [];
            $new = is_array($rawNew) ? $rawNew : [];

            $parsedChanges = [];
            $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));

            foreach ($allKeys as $key) {
                if (in_array($key, $skipKeys)) continue;

                $oldVal = $old[$key] ?? null;
                $newVal = $new[$key] ?? null;

                if ($oldVal != $newVal) {
                    $parsedChanges[] = [
                        'key'     => $key,
                        'label'   => $fieldLabels[$key] ?? ucwords(str_replace(['_', '-'], ' ', $key)),
                        'old'     => is_array($oldVal) ? json_encode($oldVal) : $oldVal,
                        'new'     => is_array($newVal) ? json_encode($newVal) : $newVal,
                        'raw_old' => $oldVal,
                        'raw_new' => $newVal,
                    ];
                }
            }

            $log->parsed_changes = $parsedChanges;
            $filteredLogs[] = $log;
        }

        // Add virtual initial create log if none exists and supplier has created_at
        $hasCreateLog = collect($filteredLogs)->contains(fn($l) => in_array($l->action, ['supplier_created', 'created']));
        if (!$hasCreateLog && $supplier->created_at) {
            $virtualLog = new AuditLog([
                'action'      => 'supplier_created',
                'description' => "Initial supplier record for '{$supplier->company_name}'" . ($supplier->owner_name ? " (Owner: {$supplier->owner_name})" : "") . ".",
                'created_at'  => $supplier->created_at,
                'user_id'     => null,
            ]);
            $virtualLog->created_at = $supplier->created_at;
            $virtualLog->setRelation('user', null);

            $virtualParsed = [];
            $initialValues = $this->buildSupplierAuditValues($supplier);
            foreach ($initialValues as $key => $val) {
                if ($val !== null && $val !== '' && !in_array($key, $skipKeys)) {
                    $virtualParsed[] = [
                        'key'     => $key,
                        'label'   => $fieldLabels[$key] ?? ucwords(str_replace(['_', '-'], ' ', $key)),
                        'old'     => '-',
                        'new'     => (string) $val,
                        'raw_old' => null,
                        'raw_new' => $val,
                    ];
                }
            }

            if (!empty($virtualParsed)) {
                $virtualLog->parsed_changes = $virtualParsed;
                $filteredLogs[] = $virtualLog;
            }
        }

        $logs = $filteredLogs;
        $title = "Supplier Audit Logs";
        $subtitle = "Supplier: <strong>" . e($supplier->company_name) . "</strong>" . ($supplier->owner_name ? " (Owner: " . e($supplier->owner_name) . ")" : "") . ($supplier->unique_no ? " | Code: " . e($supplier->unique_no) : "");
        $emptyMessage = 'No changes or updates have been recorded for this supplier yet.';

        return view('components.audit-logs', compact('logs', 'title', 'subtitle', 'emptyMessage'));
    }
}
