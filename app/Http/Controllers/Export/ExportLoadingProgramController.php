<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\Export\ExportOrder;
use App\Models\Export\ExportDeliveryOrder as DeliveryOrder;
use App\Models\Export\ExportLoadingProgram as LoadingProgram;
use App\Models\Sales\LoadingProgramItem;
use App\Models\Master\ArrivalLocation;
use App\Models\Master\ArrivalSubLocation;
use App\Models\Master\Brands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Exception;

class ExportLoadingProgramController extends Controller
{
    public function index()
    {
        // Summary card counts (same scope as the list: completed programs)
        $programIds = LoadingProgram::where('status', 'completed')->pluck('id');
        $stats = [
            'programs' => $programIds->count(),
            'trucks' => LoadingProgramItem::whereIn('loading_program_id', $programIds)->count(),
            'orders' => DB::table('loading_program_export_order')->whereIn('loading_program_id', $programIds)->distinct('export_order_id')->count('export_order_id'),
            'this_month' => LoadingProgram::where('status', 'completed')->where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('management.export.loading-program.index', compact('stats'));
    }

    public function getList(Request $request)
    {
        $loadingPrograms = LoadingProgram::with([
            'exportOrder',
            'exportOrders',
            'deliveryOrder',
            'deliveryOrders',
            'createdBy',
            'loadingProgramItems.exportDispatchQc',
            'loadingProgramItems.arrivalLocation',
        ])
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->whereHas('exportOrder', function ($query) use ($searchTerm) {
                        $query->where('voucher_no', 'like', $searchTerm)
                            ->orWhere('contract_no', 'like', $searchTerm);
                    })->orWhereHas('deliveryOrder', function ($query) use ($searchTerm) {
                        $query->where('reference_no', 'like', $searchTerm);
                    })->orWhereHas('deliveryOrders', function ($query) use ($searchTerm) {
                        $query->where('reference_no', 'like', $searchTerm);
                    })->orWhere('id', 'like', $searchTerm)
                    ->orWhere('vessel_name', 'like', $searchTerm);
                });
            })
            ->where('status', 'completed')
            ->latest()
            ->paginate($request->get('per_page', 25));

        return view('management.export.loading-program.getList', compact('loadingPrograms'));
    }

    public function create()
    {
        return view('management.export.loading-program.create');
    }

    public function store(Request $request)
    {
        $validationRules = [
            'main_company_location_id' => 'required|exists:model_location,id',
            'export_order_id' => 'required|array|min:1',
            'export_order_id.*' => 'exists:export_orders,id',
            'delivery_order_id' => 'required|array|min:1',
            'delivery_order_id.*' => 'exists:delivery_order,id',
            'vessel_name' => 'required|string',
            'remark' => 'nullable|string'
        ];

        $validator = Validator::make($request->all(), $validationRules);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $exportOrders = ExportOrder::where('am_approval_status', 'approved')
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })
            ->whereIn('id', $request->export_order_id)->get();
        $exportOrder = $exportOrders->first();

        // Har EO ki logistics me koi truck baqi ho, warna pehle logistic banao
        if ($truckErrors = $this->logisticsTruckErrors($exportOrders)) {
            return response()->json([
                'message' => implode(' ', $truckErrors),
                'errors' => ['export_order_id' => $truckErrors],
            ], 422);
        }

        $deliveryOrders = DeliveryOrder::with('locations')->whereIn('id', $request->delivery_order_id)->get();

        $companyLocationIds = $deliveryOrders->flatMap(function($do) {
            return $do->locations->pluck('company_location_id');
        })->filter()->unique()->toArray();

        $arrivalLocationIds = $deliveryOrders->flatMap(function($do) {
            return $do->locations->flatMap(function($loc) {
                return explode(',', $loc->arrival_location_ids);
            });
        })->filter()->unique()->toArray();

        $subArrivalLocationIds = $deliveryOrders->flatMap(function($do) {
            return $do->locations->flatMap(function($loc) {
                return explode(',', $loc->sub_arrival_location_ids);
            });
        })->filter()->unique()->toArray();

        DB::beginTransaction();
        try {
            $loadingProgram = LoadingProgram::create([
                'company_id' => $exportOrder->company_id,
                'export_order_id' => $exportOrder->id,
                'delivery_order_id' => $request->delivery_order_id[0] ?? null,
                'company_locations' => $companyLocationIds,
                'company_location_id' => $request->main_company_location_id,
                'arrival_locations' => $arrivalLocationIds,
                'sub_arrival_locations' => $subArrivalLocationIds,
                'vessel_name' => $request->vessel_name ?: ($deliveryOrders->first()?->vessel_name ?? 'N/A'),
                's_bill_no' => $request->s_bill_no,
                'remark' => $request->remark,
                'status' => 'pending',
                'created_by' => auth()->user()->id,
            ]);

            // Sync main relationships
            $loadingProgram->exportOrders()->sync($request->export_order_id);
            if ($request->delivery_order_id) {
                $loadingProgram->deliveryOrders()->sync($request->delivery_order_id);
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }

        return response()->json(['success' => 'Export Loading Program Request created successfully.', 'data' => $loadingProgram], 201);
    }

    public function show($id)
    {
        $loadingProgram = LoadingProgram::with([
            'loadingProgramItems.transporter',
            'loadingProgramItems.exportQc',
            'exportOrders.buyer',
            'exportOrders.product',
            'exportOrders.packingItems',
            'deliveryOrders.exportPackingItems',
        ])->findOrFail($id);

        if ($loadingProgram->status == 'completed') {
            return view('management.export.loading-program.complete.show', compact('loadingProgram'));
        }

        return view('management.export.loading-program.show', compact('loadingProgram'));
    }

    public function completeShow($id)
    {
        $loadingProgram = LoadingProgram::with([
            'loadingProgramItems.transporter',
            'loadingProgramItems.exportQc',
            'exportOrders.buyer',
            'exportOrders.product',
            'exportOrders.packingItems',
            'deliveryOrders.exportPackingItems',
        ])->findOrFail($id);

        return view('management.export.loading-program.complete.show', compact('loadingProgram'));
    }

    public function edit($id)
    {
        $loadingProgram = LoadingProgram::with([
            'exportOrders',
            'deliveryOrders.locations.companyLocation',
            'loadingProgramItems.exportFirstWeighbridge',
        ])->findOrFail($id);

        $selectedExportOrderIds = $loadingProgram->exportOrders->pluck('id')->toArray();
        $companyLocationIds = is_array($loadingProgram->company_locations)
            ? array_filter($loadingProgram->company_locations)
            : array_filter(explode(',', (string) $loadingProgram->company_locations));

        $ExportOrders = ExportOrder::query()
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })
            ->with([
                'deliveryOrders' => function ($q) {
                    $q->where('am_approval_status', 'approved');
                }
            ])
            ->where('am_approval_status', 'approved')
            ->get()
            // Program ke apne EO + wo EO jin ki logistics me truck baqi hai
            ->filter(fn ($eo) => in_array($eo->id, $selectedExportOrderIds)
                || empty($this->logisticsTruckErrors([$eo], $loadingProgram->id)))
            ->values();

        $arrivalLocationIds = $loadingProgram->deliveryOrders->flatMap(function($do) {
            return $do->locations->flatMap(function($loc) {
                return explode(',', $loc->arrival_location_ids);
            });
        })->filter()->unique()->toArray();

        $subArrivalLocationIds = $loadingProgram->deliveryOrders->flatMap(function($do) {
            return $do->locations->flatMap(function($loc) {
                return explode(',', $loc->sub_arrival_location_ids);
            });
        })->filter()->unique()->toArray();

        $arrivalLocations = ArrivalLocation::whereIn('id', $arrivalLocationIds)->get()->map(fn($l) => ['id' => $l->id, 'text' => $l->name]);
        $subArrivalLocations = ArrivalSubLocation::whereIn('id', $subArrivalLocationIds)->get()->map(fn($l) => ['id' => $l->id, 'text' => $l->name]);

        return view('management.export.loading-program.edit', compact(
            'loadingProgram',
            'ExportOrders',
            'arrivalLocations',
            'subArrivalLocations'
        ));
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            $loadingProgram = LoadingProgram::lockForUpdate()->find($id);

            if (!$loadingProgram) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Loading Program already deleted or not found.'], 404);
            }

            $validationRules = [
                'main_company_location_id' => 'required|exists:model_location,id',
                'export_order_id' => 'required|array|min:1',
                'export_order_id.*' => 'exists:export_orders,id',
                'delivery_order_id' => 'required|array|min:1',
                'delivery_order_id.*' => 'exists:delivery_order,id',
                'vessel_name' => 'required|string',
                'remark' => 'nullable|string'
            ];

            $validator = Validator::make($request->all(), $validationRules);
            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $exportOrders = ExportOrder::where('am_approval_status', 'approved')
                ->whereNotIn('id', function($q) {
                    $q->select('export_order_id')->from('export_order_addendums');
                })
                ->whereIn('id', $request->export_order_id)->get();
            $exportOrder = $exportOrders->first();

            // Edit me naya joda gaya EO: us ki logistics me truck baqi ho (pehle se jude EO ko nahi chheda)
            $existingEoIds = $loadingProgram->exportOrders()->pluck('export_orders.id')
                ->push($loadingProgram->export_order_id)->filter()->map(fn ($id) => (int) $id)->all();
            $newExportOrders = $exportOrders->reject(fn ($eo) => in_array((int) $eo->id, $existingEoIds, true));
            if ($truckErrors = $this->logisticsTruckErrors($newExportOrders, $loadingProgram->id)) {
                DB::rollBack();
                return response()->json([
                    'message' => implode(' ', $truckErrors),
                    'errors' => ['export_order_id' => $truckErrors],
                ], 422);
            }

            $deliveryOrders = DeliveryOrder::with('locations')->whereIn('id', $request->delivery_order_id)->get();

            $companyLocationIds = $deliveryOrders->flatMap(function($do) {
                return $do->locations->pluck('company_location_id');
            })->filter()->unique()->toArray();

            $arrivalLocationIds = $deliveryOrders->flatMap(function($do) {
                return $do->locations->flatMap(function($loc) {
                    return explode(',', $loc->arrival_location_ids);
                });
            })->filter()->unique()->toArray();

            $subArrivalLocationIds = $deliveryOrders->flatMap(function($do) {
                return $do->locations->flatMap(function($loc) {
                    return explode(',', $loc->sub_arrival_location_ids);
                });
            })->filter()->unique()->toArray();

            $loadingProgram->update([
                'export_order_id' => $exportOrder->id,
                'delivery_order_id' => $request->delivery_order_id[0] ?? null,
                'company_locations' => $companyLocationIds,
                'company_location_id' => $request->main_company_location_id,
                'arrival_locations' => $arrivalLocationIds,
                'sub_arrival_locations' => $subArrivalLocationIds,
                'vessel_name' => $request->vessel_name ?: ($deliveryOrders->first()?->vessel_name ?? $loadingProgram->vessel_name),
                's_bill_no' => $request->s_bill_no,
                'remark' => $request->remark,
            ]);

            $loadingProgram->exportOrders()->sync($request->export_order_id);
            $loadingProgram->deliveryOrders()->sync($request->delivery_order_id);

            DB::commit();

            return response()->json([
                'success' => 'Export Loading Program Request updated successfully.',
                'data' => $loadingProgram
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    // Stage 2: Completion Methods
    public function completeIndex()
    {
        // Summary card counts (same scope as the list: pending programs)
        $programIds = LoadingProgram::where('status', 'pending')->pluck('id');
        $stats = [
            'programs' => $programIds->count(),
            'trucks' => LoadingProgramItem::whereIn('loading_program_id', $programIds)->count(),
            'orders' => DB::table('loading_program_export_order')->whereIn('loading_program_id', $programIds)->distinct('export_order_id')->count('export_order_id'),
            'no_trucks' => LoadingProgram::where('status', 'pending')->whereDoesntHave('loadingProgramItems')->count(),
        ];

        return view('management.export.loading-program.complete.index', compact('stats'));
    }

    public function getCompleteList(Request $request)
    {
        $loadingPrograms = LoadingProgram::with([
            'exportOrder',
            'exportOrders',
            'deliveryOrder',
            'deliveryOrders',
            'createdBy',
            'loadingProgramItems.exportDispatchQc',
            'loadingProgramItems.arrivalLocation',
        ])
            ->where('status', 'pending')
            // ->whereNotNull('status')
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->whereHas('exportOrder', function ($query) use ($searchTerm) {
                        $query->where('voucher_no', 'like', $searchTerm)
                            ->orWhere('contract_no', 'like', $searchTerm);
                    })->orWhereHas('deliveryOrder', function ($query) use ($searchTerm) {
                        $query->where('reference_no', 'like', $searchTerm);
                    })->orWhereHas('deliveryOrders', function ($query) use ($searchTerm) {
                        $query->where('reference_no', 'like', $searchTerm);
                    })->orWhere('id', 'like', $searchTerm)
                    ->orWhere('vessel_name', 'like', $searchTerm);
                });
            })
            ->latest()
            ->paginate($request->get('per_page', 25));

        return view('management.export.loading-program.complete.getList', compact('loadingPrograms'));
    }

    public function completeEdit($id)
    {
        $loadingProgram = LoadingProgram::with([
            'exportOrders',
            'deliveryOrders.locations.companyLocation',
        ])->findOrFail($id);

        $ExportOrders = $loadingProgram->exportOrders;

        $arrivalLocationIds = $loadingProgram->deliveryOrders->flatMap(function($do) {
            return $do->locations->flatMap(function($loc) {
                return explode(',', $loc->arrival_location_ids);
            });
        })->filter()->unique()->toArray();

        $subArrivalLocationIds = $loadingProgram->deliveryOrders->flatMap(function($do) {
            return $do->locations->flatMap(function($loc) {
                return explode(',', $loc->sub_arrival_location_ids);
            });
        })->filter()->unique()->toArray();

        $arrivalLocations = ArrivalLocation::whereIn('id', $arrivalLocationIds)->get()->map(fn($l) => ['id' => $l->id, 'text' => $l->name]);
        $subArrivalLocations = ArrivalSubLocation::whereIn('id', $subArrivalLocationIds)->get()->map(fn($l) => ['id' => $l->id, 'text' => $l->name]);

        // Editable rows ke liye balance: DO ka maal - jo nikal chuka - doosre programs ke trucks jo abhi
        // nikle nahi - is program ke locked trucks jo abhi nikle nahi (form sirf editable rows jodta hai)
        $doBalanceQty = $this->programEditableBalance($loadingProgram);

        $sBillNo = $loadingProgram->s_bill_no ?: $loadingProgram->loadingProgramItems->first()?->s_bill_no;

        // Logistics transporters that still have trucks left (0 left = not shown). Only when exactly one
        // is left is it auto-selected and locked; with more than one the user picks it.
        $truckAvailability = $this->transporterTruckAvailability($loadingProgram);
        $logisticsTransporters = $truckAvailability === null
            ? collect()
            : \App\Models\Master\Transporter::whereIn(
                'id',
                $truckAvailability->filter(fn ($trucks) => $trucks['available'] > 0)->keys()
            )->get();
        $logisticsTransporter = $logisticsTransporters->count() === 1 ? $logisticsTransporters->first() : null;

        // Dropdown shows only the logistics transporters; all active ones only when the EO has no logistics
        $transporters = $truckAvailability !== null
            ? $logisticsTransporters->values()
            : \App\Models\Master\Transporter::where('status', 'active')->get();

        // Keep a transporter already saved on an item visible, even if it is not in the list
        $savedTransporterIds = $loadingProgram->loadingProgramItems->pluck('transporter_id')->filter()->unique()
            ->reject(fn ($id) => $transporters->contains('id', $id));
        if ($savedTransporterIds->isNotEmpty()) {
            $transporters = $transporters->merge(\App\Models\Master\Transporter::whereIn('id', $savedTransporterIds)->get())->values();
        }

        return view('management.export.loading-program.complete.edit', [
            'loadingProgram' => $loadingProgram,
            'ExportOrders' => $ExportOrders,
            'Transporters' => $transporters,
            'logisticsTransporterId' => $logisticsTransporter?->id,
            'arrivalLocations' => $arrivalLocations,
            'subArrivalLocations' => $subArrivalLocations,
            'doBalanceQty' => round($doBalanceQty, 3),
            'sBillNo' => $sBillNo,
            'markingOptions' => $this->packingMarkingOptions($loadingProgram),
            // Same export order ke doosre loading programs ke containers (WhatsApp paste duplicate check)
            'usedContainers' => $this->containersInOtherPrograms($loadingProgram),
            // Is program me logistics ke kitne trucks aa sakte hain (null = logistics nahi, koi limit nahi)
            'truckLimit' => $truckAvailability === null ? null : (int) $truckAvailability->sum('available'),
        ]);
    }

    public function completeUpdate(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $loadingProgram = LoadingProgram::lockForUpdate()->findOrFail($id);

            $validationRules = [
                'loading_program_items' => 'required|array|min:1',
                'loading_program_items.*.truck_number' => 'required|string',
                'loading_program_items.*.container_number' => 'required|string',
                'loading_program_items.*.berth_no' => 'required|string',
                'loading_program_items.*.driver_cnic' => 'nullable|string|max:50',
            ];
            $validationMessages = [
                'loading_program_items.*.truck_number.required' => 'Truck Number is required for every truck.',
                'loading_program_items.*.container_number.required' => 'Container Number is required for every truck.',
                'loading_program_items.*.berth_no.required' => 'Berth No is required for every truck.',
            ];

            $validator = Validator::make($request->all(), $validationRules, $validationMessages);
            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            // Truck / container duplicate: same program me dobara nahi, container same export order ke
            // doosre loading program me bhi nahi (alag export order par chal sakta hai)
            if ($duplicateErrors = $this->duplicateTruckContainerErrors($loadingProgram, $request->loading_program_items)) {
                DB::rollBack();
                return response()->json(['message' => collect($duplicateErrors)->flatten()->first(), 'errors' => $duplicateErrors], 422);
            }

            if ($truckErrors = $this->transporterTruckLimitErrors($loadingProgram, $request->loading_program_items)) {
                DB::rollBack();
                return response()->json(['errors' => $truckErrors], 422);
            }

            [$markingErrors, $markingOptions, $markingSplits] = $this->packingMarkingErrors($loadingProgram, $request->loading_program_items);
            if ($markingErrors) {
                DB::rollBack();
                return response()->json(['message' => collect($markingErrors)->flatten()->first(), 'errors' => $markingErrors], 422);
            }

            // Qty DO ke baqi maal se zyada na ho (doosre programs me plan ho chuke trucks bhi minus).
            // Locked rows (first weighbridge ho chuka) ka qty badalta nahi - wo balance me pehle se minus hain.
            $lockedItemIds = LoadingProgramItem::where('loading_program_id', $loadingProgram->id)
                ->whereHas('exportFirstWeighbridge')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $editableQty = round(collect($request->loading_program_items)
                ->reject(fn ($item) => !empty($item['id']) && in_array((int) $item['id'], $lockedItemIds, true))
                ->sum(fn ($item) => (float) ($item['qty'] ?? 0)), 3);
            $editableBalance = $this->programEditableBalance($loadingProgram);
            if ($editableQty > $editableBalance + 0.0005) {
                DB::rollBack();
                $message = 'Total Qty ' . number_format($editableQty, 3) . ' MT exceeds DO Balance '
                    . number_format($editableBalance, 3) . ' MT (trucks already planned in other Loading Programs are included).';
                return response()->json(['message' => $message, 'errors' => ['loading_program_items' => [$message]]], 422);
            }

            $submittedItemIds = collect($request->loading_program_items)->pluck('id')->filter()->toArray();

            // 1. Delete items not in request
            $loadingProgram->loadingProgramItems()->whereNotIn('id', $submittedItemIds)->delete();

            $baseNumber = $this->getNumber($request);
            $parts = explode('-', $baseNumber);
            $lastNum = (int) end($parts);
            $prefix = implode('-', array_slice($parts, 0, -1));

            // Get current max transaction number to avoid duplicates
            $maxTransactionNumber = $loadingProgram->loadingProgramItems()->max('transaction_number');
            if ($maxTransactionNumber) {
                $maxParts = explode('-', $maxTransactionNumber);
                $lastNum = max($lastNum, (int) end($maxParts) + 1);
            }

            $hasMarkingIdsColumn = \Illuminate\Support\Facades\Schema::hasColumn('loading_program_items', 'export_delivery_order_packing_item_ids');
            $hasMarkingSplitColumn = \Illuminate\Support\Facades\Schema::hasColumn('loading_program_items', 'marking_qty_split');

            foreach ($request->loading_program_items as $index => $itemData) {
                $itemPayload = [
                    'loading_program_id' => $loadingProgram->id,
                    'truck_number' => $itemData['truck_number'],
                    'container_number' => $itemData['container_number'] ?? null,
                    'driver_name' => $itemData['driver_name'] ?? null,
                    'contact_details' => $itemData['contact_details'] ?? null,
                    'driver_cnic' => $itemData['driver_cnic'] ?? null,
                    'transporter_id' => $itemData['transporter_id'] ?? null,
                    'berth_no' => $itemData['berth_no'] ?? null,
                    's_bill_no' => $request->s_bill_no ?? null,
                    'qty' => $itemData['qty'] ?? 0,
                    'delivery_order_id' => $loadingProgram->delivery_order_id,
                ];

                // Marking (DO packing rows, multiple); locked rows post none and keep the saved ones.
                // Pehli marking purane column me bhi (purana code / qty hisaab isi par chalta hai)
                $markingRowIds = collect($this->submittedMarkingIds($itemData))
                    ->filter(fn ($rowId) => $markingOptions->has($rowId))->values();
                if ($markingRowIds->isNotEmpty()) {
                    $itemPayload['export_delivery_order_packing_item_id'] = $markingRowIds->first();
                    if ($hasMarkingIdsColumn) {
                        $itemPayload['export_delivery_order_packing_item_ids'] = $markingRowIds->implode(',');
                    }
                    if ($hasMarkingSplitColumn) {
                        $itemPayload['marking_qty_split'] = json_encode((object) ($markingSplits[$index] ?? []));
                    }
                    $itemPayload['marking_labeling'] = $markingRowIds
                        ->map(fn ($rowId) => $markingOptions[$rowId]['marking'])
                        ->filter()->unique()->implode(', ') ?: null;
                }

                if (!empty($itemData['id'])) {
                    LoadingProgramItem::where('id', $itemData['id'])->update($itemPayload);
                } else {
                    $itemPayload['transaction_number'] = $prefix . '-' . str_pad($lastNum++, 3, '0', STR_PAD_LEFT);
                    LoadingProgramItem::create($itemPayload);
                }
            }

            $loadingProgram->update([
                'status' => 'completed',
                's_bill_no' => $request->s_bill_no
            ]);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }

        return response()->json(['success' => 'Loading Program completed successfully.'], 200);
    }

    /**
     * Truck / container compare karne ke liye: spaces hata kar uppercase ("oocu 0636293" = "OOCU0636293").
     */
    private function normalizeTruckOrContainer($value): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $value));
    }

    /**
     * Is program ke export order(s) ke DOOSRE loading programs me lage containers:
     * [NORMALIZED CONTAINER => loading program id]. Alag export order ke programs nahi aate
     * (wahan wahi container dobara aa sakta hai).
     */
    private function containersInOtherPrograms(LoadingProgram $loadingProgram): \Illuminate\Support\Collection
    {
        $exportOrderIds = $loadingProgram->exportOrders()->pluck('export_orders.id')
            ->push($loadingProgram->export_order_id)
            ->filter()->unique()->values();

        if ($exportOrderIds->isEmpty()) {
            return collect();
        }

        $otherProgramIds = LoadingProgram::where('id', '!=', $loadingProgram->id)
            ->where(function ($q) use ($exportOrderIds) {
                $q->whereIn('export_order_id', $exportOrderIds)
                    ->orWhereHas('exportOrders', fn ($sq) => $sq->whereIn('export_orders.id', $exportOrderIds));
            })
            ->pluck('id');

        if ($otherProgramIds->isEmpty()) {
            return collect();
        }

        $used = collect();
        LoadingProgramItem::whereIn('loading_program_id', $otherProgramIds)
            ->whereNotNull('container_number')
            ->get(['loading_program_id', 'container_number'])
            ->each(function ($item) use ($used) {
                $container = $this->normalizeTruckOrContainer($item->container_number);
                if ($container !== '' && !$used->has($container)) {
                    $used->put($container, (int) $item->loading_program_id);
                }
            });

        return $used;
    }

    /**
     * Duplicate truck / container errors:
     *  - same truck ya container is program me do baar nahi
     *  - container same export order ke doosre loading program me pehle se ho to nahi
     * Locked rows (disabled inputs, kuch post nahi hota) ki saved values gini jati hain.
     */
    private function duplicateTruckContainerErrors(LoadingProgram $loadingProgram, array $items): array
    {
        $savedItems = LoadingProgramItem::where('loading_program_id', $loadingProgram->id)
            ->get(['id', 'truck_number', 'container_number'])
            ->keyBy('id');
        $usedContainers = $this->containersInOtherPrograms($loadingProgram);

        $errors = [];
        $trucks = [];
        $containers = [];
        $rowNo = 0;
        foreach ($items as $index => $item) {
            $rowNo++;
            $saved = !empty($item['id']) ? $savedItems->get((int) $item['id']) : null;
            $truck = $this->normalizeTruckOrContainer(array_key_exists('truck_number', $item) ? $item['truck_number'] : $saved?->truck_number);
            $container = $this->normalizeTruckOrContainer(array_key_exists('container_number', $item) ? $item['container_number'] : $saved?->container_number);

            if ($truck !== '') {
                if (isset($trucks[$truck])) {
                    $errors["loading_program_items.{$index}.truck_number"] = ["Truck {$truck} is entered more than once (row {$trucks[$truck]} and row {$rowNo})."];
                } else {
                    $trucks[$truck] = $rowNo;
                }
            }

            if ($container !== '') {
                if (isset($containers[$container])) {
                    $errors["loading_program_items.{$index}.container_number"] = ["Container {$container} is entered more than once (row {$containers[$container]} and row {$rowNo})."];
                } else {
                    $containers[$container] = $rowNo;
                    if ($usedContainers->has($container)) {
                        $errors["loading_program_items.{$index}.container_number"] = ["Container {$container} is already in Loading Program #{$usedContainers[$container]} of the same Export Order."];
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Loading program trucks jo abhi second weighbridge se NAHI guzre (plan hue, maal abhi nikla nahi):
     * [delivery_order_id => qty MT]. $exceptProgramId wala program nahi ginta (edit me apna program).
     * Guzar chuke trucks yahan nahi aate - un ka asal wazan second weighbridge balance me minus ho chuka hai.
     */
    private function pendingPlannedQtyByDo($doIds, ?int $exceptProgramId = null): \Illuminate\Support\Collection
    {
        $doIds = collect($doIds)->filter()->unique()->values();
        if ($doIds->isEmpty()) {
            return collect();
        }

        return LoadingProgramItem::whereIn('delivery_order_id', $doIds)
            ->when($exceptProgramId, fn ($q) => $q->where('loading_program_id', '!=', $exceptProgramId))
            ->whereIn('loading_program_id', LoadingProgram::withoutGlobalScopes()->select('id'))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('loading_slips as ls')
                    ->join('sales_second_weighbridges as sw', 'sw.loading_slip_id', '=', 'ls.id')
                    ->whereColumn('ls.loading_program_item_id', 'loading_program_items.id');
            })
            ->get(['delivery_order_id', 'qty'])
            ->groupBy('delivery_order_id')
            ->map(fn ($rows) => (float) $rows->sum('qty'));
    }

    /**
     * DO me naye loading program ke liye kitna maal baqi hai (MT):
     * second weighbridge balance (DO qty - jo nikal chuka) - doosre programs ke trucks jo abhi nikle nahi.
     * Misal: 100 MT DO, 4 truck x 25 plan -> 0 (dropdown me nahi). Trucks guzre aur ek me sirf 10 MT
     * nikla -> 15 MT baqi -> DO wapis dropdown me.
     */
    private function doLoadingBalance(int $deliveryOrderId, ?int $exceptProgramId = null): float
    {
        $pending = (float) $this->pendingPlannedQtyByDo([$deliveryOrderId], $exceptProgramId)->get($deliveryOrderId, 0);

        // Nikle trucks ke net me boriyon (empty/extra) ka wazan bhi hai - wo maal nahi. Second weighbridge
        // bhi isay wapis jorta hai; warna 25 MT plan ka truck 25.05 nikla aur baqi truck ka 25 MT plan
        // "24.95 balance" se zyada ho kar ruk jata.
        $weighedBagsMt = export_weighed_bags_weight_kg([$deliveryOrderId]) / 1000;

        return max(0, round(get_second_weighbridge_balance_by_delivery_order($deliveryOrderId) + $weighedBagsMt - $pending, 3));
    }

    /**
     * Program ki NAYI / editable rows (jin ka first weighbridge nahi hua) me kitna qty daal sakte hain (MT):
     * program ke DOs ka loading balance - is program ke locked rows (first weighbridge ho chuka) jo abhi
     * second weighbridge se nahi guzre.
     */
    private function programEditableBalance(LoadingProgram $loadingProgram): float
    {
        $doIds = $loadingProgram->deliveryOrders()->pluck('delivery_order.id')
            ->push($loadingProgram->delivery_order_id)->filter()->unique()->values();

        $balance = $doIds->sum(fn ($doId) => $this->doLoadingBalance((int) $doId, $loadingProgram->id));

        $lockedPendingQty = (float) LoadingProgramItem::where('loading_program_id', $loadingProgram->id)
            ->whereHas('exportFirstWeighbridge')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('loading_slips as ls')
                    ->join('sales_second_weighbridges as sw', 'sw.loading_slip_id', '=', 'ls.id')
                    ->whereColumn('ls.loading_program_item_id', 'loading_program_items.id');
            })
            ->sum('qty');

        return max(0, round($balance - $lockedPendingQty, 3));
    }

    /**
     * The program's DO packing rows as marking options for the trucks:
     * [id, delivery_order_id, marking, label, mt, remaining]. Remaining = row MT minus trucks of other
     * programs and this program's weighed (locked) trucks on that row.
     */
    private function packingMarkingOptions(LoadingProgram $loadingProgram): \Illuminate\Support\Collection
    {
        $doIds = $loadingProgram->deliveryOrders()->pluck('delivery_order.id')
            ->push($loadingProgram->delivery_order_id)->filter()->unique()->values();
        if ($doIds->isEmpty() || !\Illuminate\Support\Facades\Schema::hasColumn('loading_program_items', 'export_delivery_order_packing_item_id')) {
            return collect();
        }

        $deliveryOrders = DeliveryOrder::with(['exportPackingItems.brand', 'exportOrder.packingItems'])
            ->whereIn('id', $doIds)->get();
        $rowIds = $deliveryOrders->flatMap(fn ($do) => $do->exportPackingItems->pluck('id'));

        $lockedIds = LoadingProgramItem::where('loading_program_id', $loadingProgram->id)
            ->whereHas('exportFirstWeighbridge')->pluck('id');
        // Used qty per marking: marking_qty_split ho to us ke mutabiq (multi marking truck),
        // warna poori qty pehli marking par (purane / single marking trucks)
        $hasSplitColumn = \Illuminate\Support\Facades\Schema::hasColumn('loading_program_items', 'marking_qty_split');
        $rowIdLookup = $rowIds->map(fn ($id) => (int) $id)->flip();
        $used = collect();
        LoadingProgramItem::whereIn('loading_program_id', LoadingProgram::withoutGlobalScopes()->select('id'))
            ->where(fn ($q) => $q->where('loading_program_id', '!=', $loadingProgram->id)->orWhereIn('id', $lockedIds))
            ->where(function ($q) use ($rowIds, $hasSplitColumn) {
                $q->whereIn('export_delivery_order_packing_item_id', $rowIds);
                if ($hasSplitColumn) {
                    $q->orWhereNotNull('marking_qty_split');
                }
            })
            ->get($hasSplitColumn
                ? ['export_delivery_order_packing_item_id', 'qty', 'marking_qty_split']
                : ['export_delivery_order_packing_item_id', 'qty'])
            ->each(function ($item) use ($used, $rowIdLookup, $hasSplitColumn) {
                $split = $hasSplitColumn && $item->marking_qty_split !== null
                    ? json_decode($item->marking_qty_split, true)
                    : null;
                if (!is_array($split)) {
                    $split = [(int) $item->export_delivery_order_packing_item_id => (float) $item->qty];
                }
                foreach ($split as $rowId => $qty) {
                    if ($rowIdLookup->has((int) $rowId)) {
                        $used->put((int) $rowId, $used->get((int) $rowId, 0) + (float) $qty);
                    }
                }
            });

        $multipleDos = $deliveryOrders->count() > 1;

        return $deliveryOrders->flatMap(function ($do) use ($used, $multipleDos) {
            $eoRows = $do->exportOrder?->packingItems ?? collect();

            return $do->exportPackingItems->map(function ($row) use ($do, $eoRows, $used, $multipleDos) {
                // Marking comes from the EO row with the same brand, bag type and size
                $eoRow = $eoRows->first(fn ($e) => (int) $e->brand_id === (int) $row->brand_id
                    && (int) $e->bag_type_id === (int) $row->bag_type_id
                    && abs((float) $e->bag_size - (float) $row->bag_size) < 0.001)
                    ?? ($eoRows->count() === 1 ? $eoRows->first() : null);
                $marking = trim((string) ($eoRow?->marking_labeling ?? ''));

                $details = collect([$row->brand?->name, (float) $row->bag_size ? rtrim(rtrim(number_format((float) $row->bag_size, 2), '0'), '.') . ' kg' : null])
                    ->filter()->implode(', ');
                $label = ($marking !== '' ? $marking : 'No marking') . ($details ? " ({$details})" : '')
                    . ($multipleDos ? ' - ' . $do->reference_no : '');

                $mt = round((float) $row->metric_tons, 3);

                return [
                    'id' => $row->id,
                    'delivery_order_id' => $do->id,
                    'marking' => $marking,
                    'label' => $label,
                    'mt' => $mt,
                    'remaining' => max(0, round($mt - $used->get($row->id, 0), 3)),
                ];
            });
        })->values();
    }

    /**
     * Truck ki selected markings (multi-select). Purana single field bhi chalta hai.
     */
    private function submittedMarkingIds(array $item): array
    {
        $ids = $item['export_delivery_order_packing_item_ids'] ?? ($item['export_delivery_order_packing_item_id'] ?? []);

        return collect(is_array($ids) ? $ids : explode(',', (string) $ids))
            ->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
    }

    /**
     * Each truck needs at least one marking (when the DOs have packing rows). A truck can carry
     * several markings: its qty fills them in the selected order (first marking's remaining MT
     * first, then the next). Trucks can't take more than the markings' remaining MT.
     * Returns [errors, options, splits] - splits: [index => [packing_item_id => qty]].
     */
    private function packingMarkingErrors(LoadingProgram $loadingProgram, array $items): array
    {
        $options = $this->packingMarkingOptions($loadingProgram)->keyBy('id');
        if ($options->isEmpty()) {
            return [[], $options, []];
        }

        $lockedIds = LoadingProgramItem::where('loading_program_id', $loadingProgram->id)
            ->whereHas('exportFirstWeighbridge')->pluck('id')->map(fn ($id) => (int) $id)->all();

        $left = $options->map(fn ($option) => (float) $option['remaining']);
        $errors = [];
        $splits = [];
        foreach ($items as $index => $item) {
            if (!empty($item['id']) && in_array((int) $item['id'], $lockedIds, true)) {
                continue;
            }
            $rowIds = $this->submittedMarkingIds($item);
            $key = "loading_program_items.{$index}.export_delivery_order_packing_item_ids";
            if (empty($rowIds)) {
                $errors[$key] = ['Please select the Marking for every truck.'];
                continue;
            }
            if (collect($rowIds)->contains(fn ($rowId) => !$options->has($rowId))) {
                $errors[$key] = ['The selected Marking is not in this program\'s Delivery Orders.'];
                continue;
            }

            // Qty markings me order se bharo
            $qty = round((float) ($item['qty'] ?? 0), 3);
            $available = round(collect($rowIds)->sum(fn ($rowId) => max(0, $left[$rowId])), 3);
            $need = $qty;
            $split = [];
            foreach ($rowIds as $rowId) {
                $take = round(min($need, max(0, $left[$rowId])), 3);
                if ($take > 0) {
                    $split[$rowId] = $take;
                    $left[$rowId] = round($left[$rowId] - $take, 3);
                    $need = round($need - $take, 3);
                }
            }
            $splits[$index] = $split;

            if ($need > 0.0005) {
                $labels = collect($rowIds)->map(fn ($rowId) => $options[$rowId]['label'])->implode('", "');
                $errors["loading_program_items.{$index}.qty"] = ['Marking "' . $labels . '" has only '
                    . number_format($available, 3) . ' MT left. You have entered ' . number_format($qty, 3) . ' MT.'];
            }
        }

        return [$errors, $options, $splits];
    }

    /**
     * A transporter cannot get more trucks than the "No. of Truck" given to it in the export order's logistics.
     * Trucks already used by the export order's other loading programs count against the same limit.
     * No check when the export order has no logistics.
     */
    private function transporterTruckLimitErrors(LoadingProgram $loadingProgram, array $items): array
    {
        $availability = $this->transporterTruckAvailability($loadingProgram);
        if ($availability === null) {
            return [];
        }

        // Rows locked after first weighbridge post no transporter (disabled select): use the saved one
        $savedTransporters = LoadingProgramItem::where('loading_program_id', $loadingProgram->id)->pluck('transporter_id', 'id');
        $submitted = collect($items)
            ->map(function ($item) use ($savedTransporters) {
                if (empty($item['transporter_id']) && !empty($item['id'])) {
                    $item['transporter_id'] = $savedTransporters->get($item['id']);
                }
                return $item;
            })
            ->filter(fn ($item) => !empty($item['transporter_id']));
        $transporterNames = \App\Models\Master\Transporter::whereIn('id', $submitted->pluck('transporter_id')->unique())
            ->pluck('name', 'id');

        $errors = [];
        foreach ($submitted->groupBy('transporter_id', true) as $transporterId => $rows) {
            $allowed = $availability[$transporterId]['allowed'] ?? 0;
            $available = $availability[$transporterId]['available'] ?? 0;

            if ($rows->count() <= $available) {
                continue;
            }

            $name = $transporterNames->get($transporterId, 'This transporter');
            $message = $allowed === 0
                ? "{$name} has no trucks in the logistics of this export order."
                : "{$name} has {$allowed} truck(s) in logistics, only {$available} available here. You have entered {$rows->count()}.";

            // Flag the first row over the limit (one popup message per transporter)
            $index = $rows->keys()->get($available);
            $errors["loading_program_items.{$index}.transporter_id"] = [$message];
        }

        return $errors;
    }

    /**
     * Trucks per transporter for this loading program's export order(s):
     * [transporter_id => ['allowed' => No. of Truck in logistics, 'available' => allowed minus trucks
     * used by the export order's other loading programs]].
     * Null when the export order has no logistics transporters (no limit applies).
     */
    private function transporterTruckAvailability(LoadingProgram $loadingProgram): ?\Illuminate\Support\Collection
    {
        $exportOrderIds = $loadingProgram->exportOrders()->pluck('export_orders.id')
            ->push($loadingProgram->export_order_id)
            ->filter()->unique()->values();

        return $this->truckAvailabilityForExportOrders($exportOrderIds, $loadingProgram->id);
    }

    /**
     * Same as transporterTruckAvailability() but for given export order ids (create form ke liye,
     * jab loading program abhi bana hi nahi). $exceptProgramId wala program "used" me nahi ginta.
     */
    private function truckAvailabilityForExportOrders($exportOrderIds, ?int $exceptProgramId = null): ?\Illuminate\Support\Collection
    {
        $exportOrderIds = collect($exportOrderIds)->filter()->unique()->values();

        if ($exportOrderIds->isEmpty()) {
            return null;
        }

        // EO ki saari logistics (ek EO ke against multiple) ke trucks jud kar - SIRF approved logistic ke.
        // Pending / rejected logistic ke trucks nahi gine jate: jab tak logistic approve na ho, loading program nahi banta
        $allowedTrucks = \App\Models\Sales\LogisticsItem::whereHas('logistics', function ($q) use ($exportOrderIds) {
            $q->whereIn('export_order_id', $exportOrderIds)
                ->where('am_approval_status', 'approved');
        })
            ->whereNotNull('transporter_id')
            ->get()
            ->groupBy('transporter_id')
            ->map(fn ($rows) => (int) $rows->sum('qty'));

        if ($allowedTrucks->isEmpty()) {
            return null;
        }

        $otherProgramIds = LoadingProgram::when($exceptProgramId, fn ($q) => $q->where('id', '!=', $exceptProgramId))
            ->where(function ($q) use ($exportOrderIds) {
                $q->whereIn('export_order_id', $exportOrderIds)
                    ->orWhereHas('exportOrders', fn ($sq) => $sq->whereIn('export_orders.id', $exportOrderIds));
            })
            ->pluck('id');

        $usedElsewhere = LoadingProgramItem::whereIn('loading_program_id', $otherProgramIds)
            ->whereNotNull('transporter_id')
            ->get()
            ->countBy('transporter_id');

        return $allowedTrucks->map(fn ($allowed, $transporterId) => [
            'allowed' => $allowed,
            'available' => max($allowed - $usedElsewhere->get($transporterId, 0), 0),
        ]);
    }

    /**
     * Loading program tabhi bane jab har export order ki logistics me koi transporter ka truck baqi ho.
     * Logistic hi nahi bani, ya us ke saare trucks pichle loading programs me ja chuke -> error (pehle logistic banao).
     * Returns error messages (empty = OK).
     */
    private function logisticsTruckErrors($exportOrders, ?int $exceptProgramId = null): array
    {
        $errors = [];
        foreach ($exportOrders as $eo) {
            $availability = $this->truckAvailabilityForExportOrders([$eo->id], $exceptProgramId);
            $eoNo = $eo->voucher_no ?? ('#' . $eo->id);

            // Logistic bani hai magar abhi approve nahi hui (pending) -> alag message
            $hasPendingLogistics = \App\Models\Sales\Logistics::where('export_order_id', $eo->id)
                ->where(fn ($q) => $q->whereNull('am_approval_status')->orWhere('am_approval_status', 'pending'))
                ->exists();

            if ($availability === null) {
                $errors[] = $hasPendingLogistics
                    ? "Export Order {$eoNo}: its Logistics is pending approval. Loading Program can be created only after the Logistics is approved."
                    : "Export Order {$eoNo} has no approved Logistics with transporter trucks. Please create a Logistics first.";
                continue;
            }

            $available = $availability->sum('available');
            if ($available <= 0) {
                $allowed = $availability->sum('allowed');
                $errors[] = $hasPendingLogistics
                    ? "Export Order {$eoNo}: all {$allowed} truck(s) of its approved Logistics are already used in other Loading Programs. Its new Logistics is pending approval - Loading Program can be created after it is approved."
                    : "Export Order {$eoNo}: all {$allowed} truck(s) of its Logistics are already used in other Loading Programs. Please create a new Logistics first.";
            }
        }

        return $errors;
    }

    public function destroy($id)
    {
        DB::beginTransaction();

        try {

            $loadingProgram = LoadingProgram::lockForUpdate()->find($id);

            if (!$loadingProgram) {
                DB::rollBack();

                return response()->json([
                    'success' => 'Loading Program already deleted or not found.',
                ], 404);
            }

            $loadingProgram->delete();

            DB::commit();

            return response()->json([
                'success' => 'Export Loading Program deleted successfully.'
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => 'Failed to delete Loading Program',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function fetchExportOrdersByLocation(Request $request)
    {
        $location_id = $request->location_id;

        $exportOrderIds = DeliveryOrder::where('type', 'export_order')
            ->where('am_approval_status', 'approved')
            ->when($location_id, function ($q) use ($location_id) {
                return $q->whereHas('locations', function($locQ) use ($location_id) {
                    $locQ->where('company_location_id', $location_id);
                });
            })
            ->orderBy('id', 'desc')
            ->pluck('export_order_id')
            ->unique()
            ->filter()
            ->toArray();

        $exportOrders = ExportOrder::where('am_approval_status', 'approved')
            ->where('cancel','!=',1)
            ->where('cancel','!=',1)
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })
            ->whereIn('id', $exportOrderIds)
            ->orderBy('id', 'desc')
            ->get();

        // Sirf wo EO jin ki logistics me koi truck baqi hai (logistic nahi / trucks khatam -> dropdown me nahi).
        // Edit: us loading program ke apne EO hamesha dikhte hain, aur wo program "used" trucks me nahi ginta.
        $editProgramId = $request->filled('loading_program_id') ? (int) $request->loading_program_id : null;
        $keepEoIds = [];
        if ($editProgramId && ($editProgram = LoadingProgram::find($editProgramId))) {
            $keepEoIds = $editProgram->exportOrders()->pluck('export_orders.id')
                ->push($editProgram->export_order_id)->filter()->map(fn ($id) => (int) $id)->all();
        }

        $exportOrders = $exportOrders
            ->filter(fn ($eo) => in_array((int) $eo->id, $keepEoIds, true)
                || empty($this->logisticsTruckErrors([$eo], $editProgramId)))
            ->values()
            ->map(function ($eo) {
                return [
                    'id' => $eo->id,
                    'reference_no' => $eo->voucher_no ?? $eo->contract_no ?? 'EO-' . $eo->id
                ];
            });

        return response()->json([
            'success' => true,
            'export_orders' => $exportOrders,
        ]);
    }

    public function getExportOrderRelatedData(Request $request)
    {
        $export_order_ids = is_array($request->export_order_id) ? $request->export_order_id : [$request->export_order_id];
        $company_location_id = $request->company_location_id;

        $ExportOrders = ExportOrder::with(['packingItems', 'deliveryOrders'])
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })
            ->where('am_approval_status', 'approved')
            ->whereIn('id', $export_order_ids)
            ->get();

        $DeliveryOrders = DeliveryOrder::where('cancel','!=',1)
            ->where('type', 'export_order')
            ->whereIn('export_order_id', $export_order_ids)
            ->where('am_approval_status', 'approved')
            ->when($company_location_id, function ($q) use ($company_location_id) {
                return $q->whereHas('locations', function($locQ) use ($company_location_id) {
                    $locQ->where('company_location_id', $company_location_id);
                });
            })
            ->with(['exportPackingItems', 'saleSecondWeighbridge', 'locations'])
            ->get();

        $lpId = $request->loading_program_id;
        $linkedDoIds = [];
        if ($lpId) {
            $linkedDoIds = LoadingProgramItem::where('loading_program_id', $lpId)->pluck('delivery_order_id')->unique()->toArray();
        }

        $DeliveryOrders = $DeliveryOrders->reject(function ($deliveryOrder) use ($linkedDoIds, $lpId) {
            if (in_array($deliveryOrder->id, $linkedDoIds)) {
                return false;
            }
            // doosre loading programs ke trucks (jo abhi second weighbridge se nahi guzre) bhi minus
            return $this->doLoadingBalance((int) $deliveryOrder->id, $lpId ? (int) $lpId : null) <= 0;
        })->values(); // keys 0 se: JSON array rahe + view me pehla DO tab ($index 0) active ho

        // Fetch location names for UI display
        $DeliveryOrders = $DeliveryOrders->map(function ($deliveryOrder) {
            if ($deliveryOrder->locations) {
                foreach ($deliveryOrder->locations as $loc) {
                    $aIds = explode(',', $loc->arrival_location_ids);
                    $loc->arrival_locations = ArrivalLocation::whereIn('id', array_filter($aIds))->get(['id', 'name']);
                    
                    $sIds = explode(',', $loc->sub_arrival_location_ids);
                    $loc->sub_arrival_locations = ArrivalSubLocation::whereIn('id', array_filter($sIds))->get(['id', 'name']);
                }
            }
            return $deliveryOrder;
        });
        $html = view('management.export.loading-program.getExportOrderRelatedData', compact('ExportOrders', 'DeliveryOrders'))->render();

        $firstEO = $ExportOrders->first();
        $firstPacking = $firstEO?->packingItems->first();
        $firstDO = $DeliveryOrders->first();

        $exportOrderData = [
            'packing' => $firstPacking->bag_size ?? null,
            'brand_id' => $firstPacking->brand_id ?? null,
            'brand_name' => $firstPacking->brand?->name ?? null,
            'arrival_location_id' => $firstDO?->arrival_location_id,
            'sub_arrival_location_id' => $firstDO?->sub_arrival_location_id,
            'company_location_id' => $firstDO?->location_id,
            'vessel_name' => $firstDO?->vessel_name ?? null,
        ];

        return response()->json([
            'success' => true,
            'html' => $html,
            'delivery_orders' => $DeliveryOrders->values(), // values(): reject ke baad keys 0 se (warna JSON object ban kar JS dropdown khaali)
            'export_orders' => $ExportOrders, // Added full EO data
            'export_order_data' => $exportOrderData,
            'transporters_map' => [],
        ]);
    }

    public function getDeliveryOrdersByExportOrder(Request $request)
    {
        $export_order_ids = is_array($request->export_order_id) ? $request->export_order_id : [$request->export_order_id];
        $company_location_id = $request->company_location_id;

        $deliveryOrders = DeliveryOrder::where('type', 'export_order')
            ->whereIn('export_order_id', $export_order_ids)
            ->where('am_approval_status', 'approved')
            ->when($company_location_id, function ($q) use ($company_location_id) {
                return $q->whereHas('locations', function($locQ) use ($company_location_id) {
                    $locQ->where('company_location_id', $company_location_id);
                });
            })
            ->with(['exportPackingItems', 'locations'])
            ->select('id', 'reference_no', 'export_order_id', 'am_approval_status', 'vessel_name')
            ->get();

        $lpId = $request->loading_program_id;
        $linkedDoIds = [];
        if ($lpId) {
            $linkedDoIds = LoadingProgramItem::where('loading_program_id', $lpId)->pluck('delivery_order_id')->unique()->toArray();
        }

        $deliveryOrders = $deliveryOrders->reject(function ($deliveryOrder) use ($linkedDoIds, $lpId) {
            if (in_array($deliveryOrder->id, $linkedDoIds)) {
                return false;
            }
            // doosre loading programs ke trucks (jo abhi second weighbridge se nahi guzre) bhi minus
            return $this->doLoadingBalance((int) $deliveryOrder->id, $lpId ? (int) $lpId : null) <= 0;
        });

        $deliveryOrders = $deliveryOrders->map(function ($deliveryOrder) {
            $locationNames = $deliveryOrder->locations->pluck('companyLocation.name')->filter()->toArray();
            $locationNameStr = implode(', ', $locationNames);
            $deliveryOrder->reference_no = $deliveryOrder->reference_no . ' - ' . ($locationNameStr ?: 'N/A');
            return $deliveryOrder;
        });

        return response()->json([
            'success' => true,
            'delivery_orders' => $deliveryOrders->values(),
        ]);
    }

    public function getDeliveryOrdersByExportOrderEdit(Request $request)
    {
        $export_order_ids = is_array($request->export_order_id) ? $request->export_order_id : [$request->export_order_id];
        $company_location_id = $request->company_location_id;

        $deliveryOrders = DeliveryOrder::where('type', 'export_order')
            ->whereIn('export_order_id', $export_order_ids)
            ->where('am_approval_status', 'approved')
            ->when($company_location_id, function ($q) use ($company_location_id) {
                return $q->whereHas('locations', function($locQ) use ($company_location_id) {
                    $locQ->where('company_location_id', $company_location_id);
                });
            })
            ->with(['exportPackingItems', 'saleSecondWeighbridge', 'locations'])
            ->get();

        $lpId = $request->loading_program_id;
        $linkedDoIds = [];
        if ($lpId) {
            $linkedDoIds = LoadingProgramItem::where('loading_program_id', $lpId)
                ->with('deliveryOrders:id')
                ->get()
                ->flatMap(function ($item) {
                    $ids = $item->deliveryOrders->pluck('id')->toArray();
                    if (empty($ids) && $item->delivery_order_id) {
                        $ids = [$item->delivery_order_id];
                    }
                    return $ids;
                })
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        }

        $deliveryOrders = $deliveryOrders->reject(function ($deliveryOrder) use ($linkedDoIds, $lpId) {
            if (in_array($deliveryOrder->id, $linkedDoIds)) {
                return false;
            }

            // doosre loading programs ke trucks (jo abhi second weighbridge se nahi guzre) bhi minus
            return $this->doLoadingBalance((int) $deliveryOrder->id, $lpId ? (int) $lpId : null) <= 0;
        })->values(); // keys 0 se (JSON array + view ka $index)

        $deliveryOrders = $deliveryOrders->map(function ($deliveryOrder) {
            $locationIds = explode(',', $deliveryOrder->location_id);
            $locationNames = \App\Models\Master\CompanyLocation::whereIn('id', $locationIds)->pluck('name')->toArray();
            $locationNameStr = implode(', ', $locationNames);
            $deliveryOrder->reference_no = $deliveryOrder->reference_no . ' - ' . ($locationNameStr ?: 'N/A');

            if ($deliveryOrder->locations) {
                foreach ($deliveryOrder->locations as $loc) {
                    $aIds = explode(',', $loc->arrival_location_ids);
                    $loc->arrival_locations = \App\Models\Master\ArrivalLocation::whereIn('id', array_filter($aIds))->get(['id', 'name']);
                    
                    $sIds = explode(',', $loc->sub_arrival_location_ids);
                    $loc->sub_arrival_locations = \App\Models\Master\ArrivalSubLocation::whereIn('id', array_filter($sIds))->get(['id', 'name']);
                }
            }
            return $deliveryOrder;
        });

        return response()->json([
            'success' => true,
            'delivery_orders' => $deliveryOrders->values(), // values(): JSON array hi rahe
        ]);
    }

    public function getNumber(Request $request)
    {
        $date = now()->format('Y-m-d');
        $prefix = $date;

        $latestContract = LoadingProgramItem::select('id', 'transaction_number')
            ->where('transaction_number', 'like', "$prefix-%")
            ->get();
        $latestContract = !$latestContract->count() ? null : $latestContract[$latestContract->count() - 1];

        if ($latestContract) {
            $parts = explode('-', $latestContract->transaction_number);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $date . '-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }
}
