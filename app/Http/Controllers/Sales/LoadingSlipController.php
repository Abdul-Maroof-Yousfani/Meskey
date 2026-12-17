<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\LoadingSlip;
use App\Models\Sales\LoadingSlipLog;
use App\Models\Sales\LoadingProgramItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class LoadingSlipController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function getUserArrivalLocations()
    {
        $authUser = auth()->user();
        if (!$authUser) {
            return [];
        }
        $locations = getUserCurrentCompanyArrivalLocations();
        if (empty($locations) && $authUser->arrival_location_id) {
            $locations = [$authUser->arrival_location_id];
        }
        return $locations ?? [];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        return view('management.sales.loading-slip.index');
    }

    /**
     * Get list of loading slips for AJAX.
     */
    public function getList(Request $request)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $LoadingSlips = LoadingSlip::with([
            'loadingProgramItem.loadingProgram.deliveryOrder.customer',
            'loadingProgramItem.loadingProgram.deliveryOrder.delivery_order_data.item',
            'loadingProgramItem.dispatchQc',
            'logs',
            'createdBy'
        ])
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereHas('loadingProgramItem', function ($q) use ($locations) {
                    $q->whereIn('arrival_location_id', $locations);
                });
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->whereHas('loadingProgramItem', function ($query) use ($searchTerm) {
                        $query->where('transaction_number', 'like', $searchTerm)
                            ->orWhere('truck_number', 'like', $searchTerm);
                    })
                        ->orWhere('customer', 'like', $searchTerm)
                        ->orWhere('commodity', 'like', $searchTerm);
                });
            })
            ->latest()
            ->paginate($request->get('per_page', 25));

        return view('management.sales.loading-slip.getList', compact('LoadingSlips'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        // Get available tickets that have accepted Sales QC and no loading slip
        $availableTickets = LoadingProgramItem::availableForLoadingSlip()
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereIn('arrival_location_id', $locations);
            })
            ->with([
                'deliveryOrders.customer',
                'saleOrders.customer',
                'loadingProgram.deliveryOrder.customer',
                'loadingProgram.deliveryOrder.delivery_order_data.item',
                'salesQc'
            ])
            ->get();

        return view('management.sales.loading-slip.create', compact('availableTickets'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $validator = Validator::make($request->all(), [
            'loading_program_item_id' => 'required|exists:loading_program_items,id',
            'customer' => 'required|string|max:255',
            'commodity' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'so_qty' => 'required|numeric|min:0',
            'do_qty' => 'required|numeric|min:0',
            'factory' => 'required|string|max:255',
            'gala' => 'nullable|string|max:255',
            'no_of_bags' => 'required|integer|min:1',
            'bag_size' => 'required|numeric|min:0',
            'kilogram' => 'required|numeric|min:0',
            'remarks' => 'nullable|string',
            'labour' => "required|in:paid,not_paid",
            'company_id' => 'required|numeric'
        ]);


        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ticketItem = LoadingProgramItem::find($request->loading_program_item_id);
        if (!$ticketItem) {
            return response()->json(['errors' => ['loading_program_item_id' => ['Ticket not found.']]], 422);
        }
        if (!$isSuperAdmin && !in_array($ticketItem->arrival_location_id, $locations)) {
            return response()->json([
                'errors' => ['loading_program_item_id' => ['You are not authorized to create a Loading Slip for this location.']]
            ], 422);
        }
        if ($ticketItem->hasClosedSaleOrder()) {
            return response()->json(['errors' => ['loading_program_item_id' => ['The Sale Order linked to this ticket has been closed. Operations are locked.']]], 422);
        }

        if ($ticketItem && $ticketItem->allDeliveryOrdersClosed()) {
            return response()->json(['errors' => ['loading_program_item_id' => ['The Delivery Order linked to this ticket has been closed. Operations are locked.']]], 422);
        }

        if ($ticketItem->hasAnyClosedDeliveryOrder()) {
            $openBalance = $ticketItem->openQtyBalance();
            $slipKg = max((float) $request->kilogram, (float) $request->no_of_bags * (float) $request->bag_size);
            if ($slipKg > $openBalance + 0.01) {
                return response()->json(['errors' => ['no_of_bags' => ['A Delivery Order of this truck is closed. Only ' . number_format($openBalance, 2) . ' kg can go, but this Loading Slip is for ' . number_format($slipKg, 2) . ' kg.']]], 422);
            }
        }

        // Check if loading slip already exists for this ticket
        $existingSlip = LoadingSlip::where('loading_program_item_id', $request->loading_program_item_id)->first();
        if ($existingSlip) {
            return response()->json(['errors' => ['loading_program_item_id' => ['Loading slip already exists for this ticket.']]], 422);
        }

        try {
            DB::beginTransaction();

            // Get ticket data to auto-populate fields
            $LoadingProgramItem = LoadingProgramItem::with([
                'loadingProgram.deliveryOrder.customer',
                'loadingProgram.deliveryOrder.salesOrder',
                'loadingProgram.deliveryOrder.delivery_order_data.item',
                'loadingProgram.deliveryOrder.delivery_order_data.salesOrderData',
                'loadingProgram.deliveryOrder.arrivalLocation',
                'loadingProgram.deliveryOrder.subArrivalLocation'
            ])->findOrFail($request->loading_program_item_id);

            $DeliveryOrder = DeliveryOrder::find($LoadingProgramItem->delivery_order_id);
            $no_of_bags = $request->no_of_bags;

            // Only check balance if delivery order exists
            if ($DeliveryOrder) {
                $total_no_of_bags = $DeliveryOrder->delivery_order_data->sum('no_of_bags');
                $used_no_of_bags = $DeliveryOrder->loadingSlips->sum("no_of_bags");
                $remaining_no_of_bags = $total_no_of_bags - $used_no_of_bags;

                // if(!$remaining_no_of_bags) {
                //     return response()->json('You do not have any balance.', 422);
                // }

                // if($no_of_bags > $remaining_no_of_bags) {
                //     return response()->json('Your balance is '.$remaining_no_of_bags.'.', 422);
                // }
            }


            $loadingSlip = LoadingSlip::create([
                'loading_program_item_id' => $request->loading_program_item_id,
                'customer' => $request->customer,
                'commodity' => $request->commodity,
                'brand' => $request->brand,
                'so_qty' => $request->so_qty,
                'do_qty' => $request->do_qty,
                'factory' => $request->factory,
                'gala' => $request->gala,
                'no_of_bags' => $request->no_of_bags,
                'bag_size' => $request->bag_size,
                'kilogram' => $request->kilogram,
                'delivery_order_id' => $DeliveryOrder ? $DeliveryOrder->id : null,
                'remarks' => $request->remarks,
                'created_by' => auth()->user()->id,
                'labour' => $request->labour,
                'company_id' => $request->company_id
            ]);

            DB::commit();

            return response()->json(['success' => 'Loading Slip created successfully.', 'data' => $loadingSlip], 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Failed to create Loading Slip.', 'details' => $e->getMessage()], 422);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $loadingSlip = LoadingSlip::with([
            'loadingProgramItem.loadingProgram.deliveryOrder.customer',
            'loadingProgramItem.loadingProgram.deliveryOrder.delivery_order_data.item',
            'loadingProgramItem.loadingProgram.deliveryOrder.arrivalLocation',
            'loadingProgramItem.loadingProgram.deliveryOrder.subArrivalLocation',
            'loadingProgramItem.deliveryOrders.customer',
            'loadingProgramItem.deliveryOrders.delivery_order_data.item',
            'loadingProgramItem.deliveryOrders.delivery_order_data.salesOrderData',
            'loadingProgramItem.saleOrders.customer',
            'loadingProgramItem.saleOrders.sales_order_data.item',
            'createdBy'
        ])
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereHas('loadingProgramItem', function ($q) use ($locations) {
                    $q->whereIn('arrival_location_id', $locations);
                });
            })
            ->findOrFail($id);

        return view('management.sales.loading-slip.show', compact('loadingSlip'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $loadingSlip = LoadingSlip::with([
            'loadingProgramItem.loadingProgram.deliveryOrder.customer',
            'loadingProgramItem.loadingProgram.deliveryOrder.delivery_order_data.item',
            'loadingProgramItem.loadingProgram.deliveryOrder.arrivalLocation',
            'loadingProgramItem.loadingProgram.deliveryOrder.subArrivalLocation',
            'loadingProgramItem.deliveryOrders.customer',
            'loadingProgramItem.deliveryOrders.delivery_order_data.item',
            'loadingProgramItem.deliveryOrders.delivery_order_data.salesOrderData',
            'loadingProgramItem.saleOrders.customer',
            'loadingProgramItem.saleOrders.sales_order_data.item',
            'loadingProgramItem.dispatchQc',
            'createdBy',
            'logs'
        ])
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereHas('loadingProgramItem', function ($q) use ($locations) {
                    $q->whereIn('arrival_location_id', $locations);
                });
            })
            ->findOrFail($id);

        // Check if there's a rejected dispatch QC
        $rejectedDispatchQc = null;
        // Sale Order / saare DO close: update() rokta hai, is liye form bhi read-only
        $lockReason = $loadingSlip->operationLockReason();
        $canEdit = !$lockReason && $loadingSlip->canBeEdited();

        if ($loadingSlip->hasRejectedDispatchQc()) {
            $rejectedDispatchQc = $loadingSlip->getLatestRejectedDispatchQc();
        }

        $openQtyLimit = null;
        $slipItem = $loadingSlip->loadingProgramItem;
        if ($slipItem && $slipItem->hasAnyClosedDeliveryOrder() && !$loadingSlip->secondWeighbridge) {
            $openQtyLimit = $slipItem->openQtyBalance();
        }

        return view('management.sales.loading-slip.edit', compact('loadingSlip', 'rejectedDispatchQc', 'canEdit', 'openQtyLimit', 'lockReason'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $validator = Validator::make($request->all(), [
            'customer' => 'required|string|max:255',
            'commodity' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'so_qty' => 'required|numeric|min:0',
            'do_qty' => 'required|numeric|min:0',
            'factory' => 'required|string|max:255',
            'gala' => 'nullable|string|max:255',
            'no_of_bags' => 'required|integer|min:1',
            'bag_size' => 'required|numeric|min:0',
            'kilogram' => 'required|numeric|min:0',
            'remarks' => 'nullable|string',
            'labour' => "required|in:paid,not_paid"
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }


        $loadingSlip = LoadingSlip::with('loadingProgramItem.dispatchQc')
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereHas('loadingProgramItem', function ($q) use ($locations) {
                    $q->whereIn('arrival_location_id', $locations);
                });
            })
            ->findOrFail($id);

        if ($loadingSlip->loadingProgramItem && $loadingSlip->loadingProgramItem->hasClosedSaleOrder()) {
            return response()->json(['error' => 'The Sale Order linked to this Loading Slip has been closed. Operations are locked.'], 422);
        }

        if ($loadingSlip->loadingProgramItem && $loadingSlip->loadingProgramItem->allDeliveryOrdersClosed()) {
            return response()->json(['error' => 'The Delivery Order linked to this ticket has been closed. Operations are locked.'], 422);
        }

        // Check if editing is allowed
        if (!$loadingSlip->canBeEdited()) {
            return response()->json(['error' => 'This loading slip cannot be edited because its Dispatch QC has been accepted.'], 422);
        }

        $slipItem = $loadingSlip->loadingProgramItem;
        if ($slipItem && $slipItem->hasAnyClosedDeliveryOrder() && !$loadingSlip->secondWeighbridge) {
            $openBalance = $slipItem->openQtyBalance();
            $slipKg = max((float) $request->kilogram, (float) $request->no_of_bags * (float) $request->bag_size);
            if ($slipKg > $openBalance + 0.01) {
                return response()->json(['error' => 'A Delivery Order of this truck is closed. Only ' . number_format($openBalance, 2) . ' kg can go, but this Loading Slip is for ' . number_format($slipKg, 2) . ' kg.'], 422);
            }
        }

        $DeliveryOrder = DeliveryOrder::find($loadingSlip->loadingProgramItem->delivery_order_id);

        // Only check bag balance if delivery order exists
        if ($DeliveryOrder) {
            $total_no_of_bags = $DeliveryOrder->delivery_order_data->sum('no_of_bags');
            $used_no_of_bags = $DeliveryOrder->loadingSlips->sum("no_of_bags");

            // if($no_of_bags > ($remaining_no_of_bags + $loadingSlip->no_of_bags)) {
            //     return response()->json('Your balance is '.($remaining_no_of_bags + $loadingSlip->no_of_bags).'.', 422);
            // }
        }

        try {
            DB::beginTransaction();

            // Check if there's a rejected dispatch QC - if so, log the old data
            $rejectedDispatchQc = $loadingSlip->loadingProgramItem?->latestRejectedDispatchQc;
            if ($rejectedDispatchQc) {
                // Store old data in logs (keep rejected QC record for history)
                LoadingSlipLog::create([
                    'loading_slip_id' => $loadingSlip->id,
                    'dispatch_qc_id' => $rejectedDispatchQc->id,
                    'customer' => $loadingSlip->customer,
                    'commodity' => $loadingSlip->commodity,
                    'so_qty' => $loadingSlip->so_qty,
                    'do_qty' => $loadingSlip->do_qty,
                    'factory' => $loadingSlip->factory,
                    'gala' => $loadingSlip->gala,
                    'no_of_bags' => $loadingSlip->no_of_bags,
                    'bag_size' => $loadingSlip->bag_size,
                    'kilogram' => $loadingSlip->kilogram,
                    'remarks' => $loadingSlip->remarks,
                    'labour' => $loadingSlip->labour,
                    'qc_remarks' => $rejectedDispatchQc->qc_remarks,
                    'edited_by' => auth()->user()->id,
                    "delivery_order_id" => $DeliveryOrder?->id
                ]);

            }

            $loadingSlip->update([
                'customer' => $request->customer,
                'commodity' => $request->commodity,
                'brand' => $request->brand,
                'so_qty' => $request->so_qty,
                'do_qty' => $request->do_qty,
                'factory' => $request->factory,
                'gala' => $request->gala,
                'no_of_bags' => $request->no_of_bags,
                'bag_size' => $request->bag_size,
                'kilogram' => $request->kilogram,
                'remarks' => $request->remarks,
                'labour' => $request->labour
            ]);

            DB::commit();

            return response()->json(['success' => 'Loading Slip updated successfully.', 'data' => $loadingSlip], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Failed to update Loading Slip.', 'details' => $e->getMessage()], 422);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        try {
            $loadingSlip = LoadingSlip::when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereHas('loadingProgramItem', function ($q) use ($locations) {
                    $q->whereIn('arrival_location_id', $locations);
                });
            })->findOrFail($id);

            // List me button chhupa hai, lekin server bhi roke
            if ($blockReason = $loadingSlip->deleteBlockReason()) {
                return response()->json(['error' => $blockReason, 'details' => ''], 422);
            }

            $loadingSlip->loadingProgramItem->dispatchQcs()->delete();
            $loadingSlip->delete();

            return response()->json(['success' => 'Loading Slip deleted successfully.'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete Loading Slip.', 'details' => $e->getMessage()], 422);
        }
    }

    /**
     * Get ticket related data for AJAX.
     */
    public function getTicketRelatedData(Request $request)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $LoadingProgramItem = LoadingProgramItem::with([
            'loadingProgram.deliveryOrder.customer',
            'loadingProgram.deliveryOrder.delivery_order_data.item',
            'loadingProgram.deliveryOrder.delivery_order_data.salesOrderData',
            'loadingProgram.saleOrder.customer',
            'loadingProgram.saleOrder.sales_order_data.item',
            'deliveryOrders.customer',
            'deliveryOrders.delivery_order_data.item',
            'deliveryOrders.delivery_order_data.salesOrderData',
            'saleOrders.customer',
            'saleOrders.sales_order_data.item',
            'arrivalLocation',
            'subArrivalLocation'
        ])
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereIn('arrival_location_id', $locations);
            })
            ->findOrFail($request->loading_program_item_id);

        $orders = [];

        // Handle Delivery Orders from many-to-many relationship
        if ($LoadingProgramItem->deliveryOrders->isNotEmpty()) {
            foreach ($LoadingProgramItem->deliveryOrders as $do) {
                $factoryNames = [];
                $galaNames = [];

                if ($do->arrival_location_id) {
                    $factoryNames = \App\Models\Master\ArrivalLocation::whereIn('id', explode(',', $do->arrival_location_id))->pluck('name')->toArray();
                }
                if ($do->sub_arrival_location_id) {
                    $galaNames = \App\Models\Master\ArrivalSubLocation::whereIn('id', explode(',', $do->sub_arrival_location_id))->pluck('name')->toArray();
                }

                $orders[] = [
                    'type' => 'DO',
                    'number' => $do->do_no_with_ref,
                    'is_auto' => $do->is_auto_created_from_so,
                    'customer' => $do->customer->name ?? '',
                    'commodity' => $do->delivery_order_data->first()->item->name ?? '',
                    'so_qty' => $do->delivery_order_data->sum(function ($d) {
                        return $d->salesOrderData->qty ?? 0;
                    }),
                    'do_qty' => $do->delivery_order_data->sum('qty'),
                    'factory_names' => $factoryNames,
                    'gala_names' => $galaNames,
                    'bag_size' => $do->delivery_order_data->first()->bag_size ?? 0,
                    'brand' => $do->loadingProgramItem->brand->name ?? $LoadingProgramItem->brand->name ?? 'N/A',
                    'is_pohanch' => (strtolower($do->sauda_type ?? '') == 'pohanch')
                ];
            }
        }
        // Fallback to single delivery order if exists
        elseif ($LoadingProgramItem->loadingProgram && $LoadingProgramItem->loadingProgram->deliveryOrder) {
            $do = $LoadingProgramItem->loadingProgram->deliveryOrder;
            $factoryNames = [];
            $galaNames = [];

            if ($do->arrival_location_id) {
                $factoryNames = \App\Models\Master\ArrivalLocation::whereIn('id', explode(',', $do->arrival_location_id))->pluck('name')->toArray();
            }
            if ($do->sub_arrival_location_id) {
                $galaNames = \App\Models\Master\ArrivalSubLocation::whereIn('id', explode(',', $do->sub_arrival_location_id))->pluck('name')->toArray();
            }

            $orders[] = [
                'type' => 'DO',
                'number' => $do->do_no_with_ref,
                'is_auto' => $do->is_auto_created_from_so,
                'customer' => $do->customer->name ?? '',
                'commodity' => $do->delivery_order_data->first()->item->name ?? '',
                'so_qty' => $do->delivery_order_data->sum(function ($d) {
                    return $d->salesOrderData->qty ?? 0;
                }),
                'do_qty' => $do->delivery_order_data->sum('qty'),
                'factory_names' => $factoryNames,
                'gala_names' => $galaNames,
                'bag_size' => $do->delivery_order_data->first()->bag_size ?? 0,
                'brand' => $LoadingProgramItem->brand->name ?? 'N/A',
                'is_pohanch' => (strtolower($do->sauda_type ?? '') == 'pohanch')
            ];
        }

        // Handle Sale Orders if no DOs or as additional info
        if ($LoadingProgramItem->saleOrders->isNotEmpty()) {
            foreach ($LoadingProgramItem->saleOrders as $so) {
                if (empty($orders)) {
                    $orders[] = [
                        'type' => 'SO',
                        'number' => $so->reference_no,
                        'customer' => $so->customer->name ?? '',
                        'commodity' => $so->sales_order_data->first()->item->name ?? '',
                        'so_qty' => $so->sales_order_data->sum('qty'),
                        'do_qty' => 0,
                        'factory_names' => $LoadingProgramItem->arrivalLocation ? [$LoadingProgramItem->arrivalLocation->name] : [],
                        'gala_names' => $LoadingProgramItem->subArrivalLocation ? [$LoadingProgramItem->subArrivalLocation->name] : [],
                        'bag_size' => $so->sales_order_data->first()->bag_size ?? 0,
                        'brand' => $LoadingProgramItem->brand->name ?? 'N/A',
                        'is_pohanch' => (strtolower($so->sauda_type ?? '') == 'pohanch')
                    ];
                }
            }
        } elseif (empty($orders) && $LoadingProgramItem->loadingProgram && $LoadingProgramItem->loadingProgram->saleOrder) {
            $so = $LoadingProgramItem->loadingProgram->saleOrder;
            $orders[] = [
                'type' => 'SO',
                'number' => $so->reference_no,
                'customer' => $so->customer->name ?? '',
                'commodity' => $so->sales_order_data->first()->item->name ?? '',
                'so_qty' => $so->sales_order_data->sum('qty'),
                'do_qty' => 0,
                'factory_names' => $LoadingProgramItem->arrivalLocation ? [$LoadingProgramItem->arrivalLocation->name] : [],
                'gala_names' => $LoadingProgramItem->subArrivalLocation ? [$LoadingProgramItem->subArrivalLocation->name] : [],
                'bag_size' => $so->sales_order_data->first()->bag_size ?? 0,
                'brand' => $LoadingProgramItem->brand->name ?? 'N/A',
                'is_pohanch' => (strtolower($so->sauda_type ?? '') == 'pohanch')
            ];
        }

        // If still empty, use defaults from LoadingProgramItem directly
        if (empty($orders)) {
            $orders[] = [
                'type' => 'Ticket',
                'number' => $LoadingProgramItem->transaction_number,
                'customer' => 'N/A',
                'commodity' => 'N/A',
                'so_qty' => 0,
                'do_qty' => 0,
                'factory_names' => $LoadingProgramItem->arrivalLocation ? [$LoadingProgramItem->arrivalLocation->name] : [],
                'gala_names' => $LoadingProgramItem->subArrivalLocation ? [$LoadingProgramItem->subArrivalLocation->name] : [],
                'bag_size' => 0,
                'brand' => $LoadingProgramItem->brand->name ?? 'N/A',
                'is_pohanch' => false
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'orders' => $orders,
                'customer' => $orders[0]['customer'],
                'commodity' => $orders[0]['commodity'],
                'so_qty' => $orders[0]['so_qty'],
                'do_qty' => $orders[0]['do_qty'],
                'factory_names' => $orders[0]['factory_names'],
                'gala_names' => $orders[0]['gala_names'],
                'bag_size' => $orders[0]['bag_size'],
                'brand' => $orders[0]['brand'],
                'is_pohanch' => $orders[0]['is_pohanch'],
                'suggested_qty' => $LoadingProgramItem->hasAnyClosedDeliveryOrder()
                    ? min((float) $LoadingProgramItem->qty, $LoadingProgramItem->openQtyBalance())
                    : $LoadingProgramItem->qty,
            ]
        ]);
    }

    public function print(string $id)
    {
        abort_if(!canAccess('loading-slip') && !auth()->user()->can('loading-slip'), 403);
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $locations = $this->getUserArrivalLocations();

        $loadingSlip = LoadingSlip::with([
            'loadingProgramItem.loadingProgram.deliveryOrder.customer',
            'loadingProgramItem.loadingProgram.deliveryOrder.delivery_order_data.item',
            'loadingProgramItem.loadingProgram.deliveryOrder.arrivalLocation',
            'loadingProgramItem.loadingProgram.deliveryOrder.subArrivalLocation',
            'loadingProgramItem.deliveryOrders.customer',
            'loadingProgramItem.deliveryOrders.delivery_order_data.item',
            'loadingProgramItem.deliveryOrders.delivery_order_data.salesOrderData',
            'loadingProgramItem.saleOrders.customer',
            'loadingProgramItem.saleOrders.sales_order_data.item',
            'createdBy'
        ])
            ->when(!$isSuperAdmin, function ($query) use ($locations) {
                $query->whereHas('loadingProgramItem', function ($q) use ($locations) {
                    $q->whereIn('arrival_location_id', $locations);
                });
            })
            ->findOrFail($id);

        return view('management.sales.loading-slip.print', compact('loadingSlip'));
    }
}
