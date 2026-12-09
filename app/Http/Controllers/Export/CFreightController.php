<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Export\CFreight;
use App\Models\Export\CFreightRate;
use App\Models\Export\CFreightShortfall;
use App\Models\Export\ExportOrder;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class CFreightController extends Controller
{
    public const STATUS_BOOKED = 'Booked';
    public const STATUS_PENDING_SHORTFALL = 'Pending Shortfall';

    public function index(Request $request): View
    {
        return view('management.export.c-freight.index');
    }

    public function getList(Request $request)
    {
        $freights = CFreight::with(['exportOrder.buyer', 'exportOrder.portOfDischarge', 'rates'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                $q->whereHas('exportOrder', function ($sq) use ($searchTerm) {
                    $sq->where('voucher_no', 'like', $searchTerm)
                        ->orWhere('contract_no', 'like', $searchTerm);
                })->orWhere('booking_no', 'like', $searchTerm);
            })
            ->latest()
            ->paginate(request('per_page', 25));

        return view('management.export.c-freight.getList', compact('freights'));
    }

    public function create(): View
    {
        $exportOrders = ExportOrder::where('am_approval_status', 'approved')
            ->where('cancel','!=',1)
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })->latest()->get();
        return view('management.export.c-freight.create', compact('exportOrders'));
    }

    public function getExportOrderDetails(Request $request, $id)
    {
        $exportOrder = ExportOrder::with(['buyer', 'product', 'portOfDischarge', 'portOfLoading', 'packingItems'])->findOrFail($id);

        $isBulk = self::isBulkOrder($exportOrder);

        $data = [
            'buyer' => $exportOrder->buyer->name ?? '',
            'contract_no' => $exportOrder->contract_no ?? '',
            // Bulk orders work in MT instead of containers
            'is_bulk' => $isBulk,
            'no_of_containers' => $exportOrder->packingItems->sum('no_of_containers'),
            'total_quantity' => round((float) $exportOrder->packingItems->sum('metric_tons'), 3),
            // except = freight being edited, so its own share counts as available
            'remaining_containers' => $isBulk ? 0 : $this->remaining($exportOrder->id, false, $request->query('except')),
            'remaining_quantity' => $isBulk ? $this->remaining($exportOrder->id, true, $request->query('except')) : 0,
            'commodity' => $exportOrder->product->name ?? '',
            'port' => $exportOrder->portOfDischarge->name ?? '',
            'shipment_period' => ($exportOrder->shipment_delivery_date_from ? date('d-M-y', strtotime($exportOrder->shipment_delivery_date_from)) : '') . ' TO ' . ($exportOrder->shipment_delivery_date_to ? date('d-M-y', strtotime($exportOrder->shipment_delivery_date_to)) : ''),
        ];

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $request->validate($this->requestRules($request));

        try {
            DB::beginTransaction();

            CFreight::create($this->requestData($request) + ['status' => 'Pending Rates']);

            DB::commit();
            return redirect()->route('sea-freight.index')->with('success', 'Sea Freight Request created successfully.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** "In Bulk" packing: freight is requested in MT, not containers. */
    public static function isBulkOrder(?ExportOrder $exportOrder): bool
    {
        return $exportOrder && stripos((string) $exportOrder->packing_type, 'bulk') !== false;
    }

    /** EO total (containers, or MT for bulk) minus what other sea freights of that EO already requested. */
    private function remaining($exportOrderId, bool $bulk, $exceptFreightId = null): float
    {
        $exportOrder = ExportOrder::with('packingItems')->find($exportOrderId);
        if (!$exportOrder) {
            return 0;
        }

        $total = (float) $exportOrder->packingItems->sum($bulk ? 'metric_tons' : 'no_of_containers');
        $requested = (float) CFreight::where('export_order_id', $exportOrderId)
            ->when($exceptFreightId, fn ($q) => $q->where('id', '!=', $exceptFreightId))
            ->sum($bulk ? 'requested_quantity' : 'requested_containers');

        return round(max($total - $requested, 0), 3);
    }

    /** Request form rules: containers for container orders, MT for bulk; capped at the remaining. */
    private function requestRules(Request $request, $exceptFreightId = null): array
    {
        $eoId = $request->export_order_id;
        $bulk = self::isBulkOrder(ExportOrder::find($eoId));

        $cap = function ($attribute, $value, $fail) use ($eoId, $bulk, $exceptFreightId) {
            if (!$eoId) {
                return;
            }
            $remaining = $this->remaining($eoId, $bulk, $exceptFreightId);
            if ((float) $value > $remaining) {
                $fail($bulk
                    ? "Requested quantity cannot be more than the remaining quantity ({$remaining} MT) of this export order."
                    : "Requested containers cannot be more than the remaining containers ({$remaining}) of this export order.");
            }
        };

        return [
            'export_order_id' => 'required|exists:export_orders,id',
            'requested_containers' => $bulk ? ['nullable'] : ['required', 'integer', 'min:1', $cap],
            'requested_quantity' => $bulk ? ['required', 'numeric', 'gt:0', $cap] : ['nullable'],
            'free_days' => 'required',
            'etr' => 'required',
        ];
    }

    /** Request fields to save; the unused one (containers / MT) is cleared. */
    private function requestData(Request $request): array
    {
        $bulk = self::isBulkOrder(ExportOrder::find($request->export_order_id));

        return [
            'export_order_id' => $request->export_order_id,
            'is_bulk' => $bulk,
            'requested_containers' => $bulk ? null : $request->requested_containers,
            'requested_quantity' => $bulk ? $request->requested_quantity : null,
            'free_days' => $request->free_days,
            'etr' => $request->etr,
        ];
    }

    public function edit($id): View
    {
        $cFreight = CFreight::with(['exportOrder', 'rates', 'shortfalls.rate', 'shortfalls.createdBy'])->findOrFail($id);
        $shipmentCompanies = \App\Models\Export\ShipmentCompany::latest()->get();

        // Current shortfall round: short companies and the options sent for them
        $inShortfall = $cFreight->status === self::STATUS_PENDING_SHORTFALL;
        $currentShortfalls = $cFreight->shortfalls->where('round', $cFreight->shortfall_round)->values();
        $shortfallOptions = $cFreight->shortfall_round > 0
            ? $cFreight->rates->where('shortfall_round', $cFreight->shortfall_round)->values()
            : collect();

        return view('management.export.c-freight.edit', compact(
            'cFreight', 'shipmentCompanies', 'inShortfall', 'currentShortfalls', 'shortfallOptions'
        ));
    }

    public function update(Request $request, $id)
    {
        $cFreight = CFreight::findOrFail($id);

        if ($request->has('update_type') && $request->update_type == 'request') {
            $request->validate($this->requestRules($request, $cFreight->id));
            try {
                $cFreight->update($this->requestData($request));
                return redirect()->route('sea-freight.index')->with('success', 'Sea Freight Request updated successfully.');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
        }

        if ($cFreight->status === self::STATUS_PENDING_SHORTFALL) {
            return redirect()->back()->with('error', 'Container shortfall is pending. Approve the options first.');
        }

        $request->validate([
            'booking_no' => 'required|string',
            'quantity' => 'required|string',
            'shipping_line' => 'required|string',
            't_s' => 'required|string',
            'vessel_name' => 'required|string',
            'through_logistic' => 'required|string',
            'return_port' => 'required|string',
            'cutoff_si' => 'required|date',
            'cutoff_cy' => 'required|date',
            'etd' => 'required|date',
            'eta' => 'required|date',
            'remarks' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Quantity parts: requested containers + approved rate's container size
            $approvedRate = $cFreight->rates()->where('is_approved', 1)->first();

            $cFreight->update([
                'booking_no' => $request->booking_no,
                'bl_number' => $request->bl_number ?: '-',
                'containers' => $cFreight->requested_containers,
                'container_size' => $approvedRate->container_size ?? null,
                'quantity' => $request->quantity,
                'shipping_line' => $request->shipping_line,
                't_s' => $request->t_s,
                'vessel_name' => $request->vessel_name,
                'cutoff_si' => $request->cutoff_si,
                'cutoff_cy' => $request->cutoff_cy,
                'etd' => $request->etd,
                'eta' => $request->eta,
                'remarks' => $request->remarks,
                'through_logistic' => $request->through_logistic,
                'return_port' => $request->return_port,
                'status' => 'Booked'
            ]);

            DB::commit();
            return redirect()->route('sea-freight.index')->with('success', 'Booking Details updated successfully.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function editRequest($id)
    {
        $cFreight = CFreight::findOrFail($id);
        $exportOrders = ExportOrder::latest()->get();
        return view('management.export.c-freight.edit-request', compact('cFreight', 'exportOrders'));
    }

    public function showBooking($id)
    {
        $cFreight = CFreight::with('exportOrder.portOfDischarge')->findOrFail($id);
        return view('management.export.c-freight.show-booking', compact('cFreight'));
    }

    /** Container shortfall popup: report short containers and send alternative rates. */
    public function shortfall($id)
    {
        $cFreight = CFreight::with(['exportOrder.buyer', 'exportOrder.portOfDischarge', 'rates'])->findOrFail($id);

        if ($cFreight->status !== self::STATUS_BOOKED) {
            return '<div class="alert alert-warning">Shortfall can only be reported on a booked freight.</div>';
        }

        $approvedRates = $cFreight->rates->where('is_approved', 1)->values();
        $otherRates = $cFreight->rates->where('is_approved', '!=', 1)->values();

        return view('management.export.c-freight.shortfall', compact('cFreight', 'approvedRates', 'otherRates'));
    }

    /** Save the shortfall: freight goes back to Pending Requests as "Pending Shortfall" with the options. */
    public function storeShortfall(Request $request, $id)
    {
        $cFreight = CFreight::with('rates')->findOrFail($id);

        if ($cFreight->status !== self::STATUS_BOOKED) {
            return response()->json(['success' => false, 'message' => 'Shortfall can only be reported on a booked freight.']);
        }

        // Only ticked old rates are sent again
        $oldRates = collect($request->input('old_rates', []))->filter(fn ($row) => !empty($row['selected']));
        $request->merge(['old_rates' => $oldRates->all()]);

        $request->validate([
            'shortfalls' => 'required|array|min:1',
            'shortfalls.*.rate_id' => 'required|distinct',
            'shortfalls.*.available_containers' => 'required|integer|min:0',
            'shortfalls.*.remarks' => 'nullable|string|max:255',
            'old_rates' => 'array',
            'old_rates.*.no_of_containers' => 'required|integer|min:1',
            'new_rates' => 'array',
            'new_rates.*.shipping_line' => 'required',
            'new_rates.*.container_size' => 'required',
            'new_rates.*.no_of_containers' => 'required|integer|min:1',
            'new_rates.*.port' => 'required',
            'new_rates.*.price' => 'required',
        ], [
            'shortfalls.*.rate_id.distinct' => 'The same company is selected twice in the shortfall.',
        ]);

        $approved = $cFreight->rates->where('is_approved', 1)->keyBy('id');
        $notApproved = $cFreight->rates->where('is_approved', '!=', 1)->keyBy('id');

        $shortRows = [];
        foreach ($request->shortfalls as $row) {
            $rate = $approved->get($row['rate_id']);
            if (!$rate) {
                return response()->json(['success' => false, 'message' => 'Selected company is not an approved rate of this freight.']);
            }
            $booked = $rate->effective_containers;
            $available = (int) $row['available_containers'];
            if ($available > $booked) {
                return response()->json(['success' => false, 'message' => "Available containers ({$available}) cannot be more than booked ({$booked}) for {$rate->shipping_line}."]);
            }
            $shortRows[] = compact('rate', 'booked', 'available') + ['remarks' => $row['remarks'] ?? null];
        }

        $totalShort = collect($shortRows)->sum(fn ($r) => $r['booked'] - $r['available']);
        if ($totalShort <= 0) {
            return response()->json(['success' => false, 'message' => 'There is no shortfall: available containers equal the booked containers.']);
        }

        if ($oldRates->keys()->diff($notApproved->keys())->isNotEmpty()) {
            return response()->json(['success' => false, 'message' => 'Selected previous rate does not belong to this freight.']);
        }

        if ($oldRates->isEmpty() && empty($request->new_rates)) {
            return response()->json(['success' => false, 'message' => 'Select a previous rate or add a new option for the shortfall.']);
        }

        try {
            DB::transaction(function () use ($cFreight, $shortRows, $oldRates, $request) {
                $round = (int) $cFreight->shortfall_round + 1;

                foreach ($shortRows as $row) {
                    CFreightShortfall::create([
                        'c_freight_id' => $cFreight->id,
                        'c_freight_rate_id' => $row['rate']->id,
                        'round' => $round,
                        'booked_containers' => $row['booked'],
                        'available_containers' => $row['available'],
                        'shortfall_containers' => $row['booked'] - $row['available'],
                        'remarks' => $row['remarks'],
                        'created_by' => auth()->user()->id,
                    ]);
                    $row['rate']->update(['available_containers' => $row['available']]);
                }

                foreach ($oldRates as $rateId => $row) {
                    CFreightRate::where('c_freight_id', $cFreight->id)->whereKey($rateId)->update([
                        'no_of_containers' => (int) $row['no_of_containers'],
                        'shortfall_round' => $round,
                    ]);
                }

                foreach ($request->input('new_rates', []) as $row) {
                    CFreightRate::create([
                        'c_freight_id' => $cFreight->id,
                        'third_party' => $row['third_party'] ?? null,
                        'shipping_line' => $row['shipping_line'],
                        'container_size' => $row['container_size'],
                        'no_of_containers' => (int) $row['no_of_containers'],
                        'port' => $row['port'],
                        'price' => $row['price'],
                        'shortfall_round' => $round,
                    ]);
                }

                $cFreight->update([
                    'status' => self::STATUS_PENDING_SHORTFALL,
                    'shortfall_round' => $round,
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'message' => 'Shortfall sent for approval.']);
    }

    /** Close the current shortfall round and move the freight back to Booked. */
    public function closeShortfall($id)
    {
        $cFreight = CFreight::findOrFail($id);

        if ($cFreight->status !== self::STATUS_PENDING_SHORTFALL) {
            return response()->json(['success' => false, 'message' => 'This freight has no pending shortfall.']);
        }

        $cFreight->update(['status' => self::STATUS_BOOKED]);

        return response()->json(['success' => true, 'message' => 'Shortfall closed. Freight is booked again.']);
    }

    public function show($id)
    {
        $cFreight = CFreight::findOrFail($id);
        $exportOrders = ExportOrder::latest()->get();
        return view('management.export.c-freight.edit-request', compact('cFreight', 'exportOrders'));
    }

    public function deleteRate($id)
    {
        try {
            $rate = CFreightRate::findOrFail($id);
            $rate->delete();
            return response()->json(['success' => true, 'message' => 'Rate removed successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function addRate(Request $request, $id)
    {
        // Bulk freight: rate gives MT instead of number of containers
        $bulk = (bool) CFreight::findOrFail($id)->is_bulk;

        $request->validate([
            'rates' => 'required|array',
            'rates.*.shipping_line' => 'required',
            'rates.*.container_size' => 'required',
            'rates.*.no_of_containers' => $bulk ? 'nullable' : 'required|integer|min:1',
            'rates.*.quantity_mt' => $bulk ? 'required|numeric|gt:0' : 'nullable',
            'rates.*.port' => 'required',
            'rates.*.price' => 'required'
        ]);

        try {
            DB::beginTransaction();
            foreach($request->rates as $rate) {
                CFreightRate::create([
                    'c_freight_id' => $id,
                    'third_party' => $rate['third_party'] ?? null,
                    'shipping_line' => $rate['shipping_line'],
                    'container_size' => $rate['container_size'],
                    'no_of_containers' => $bulk ? null : (int) $rate['no_of_containers'],
                    'quantity_mt' => $bulk ? $rate['quantity_mt'] : null,
                    'port' => $rate['port'],
                    'price' => $rate['price'],
                ]);
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Rates added successfully']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function approveRate(Request $request, $id)
    {
        $request->validate([
            'rate_id' => 'required'
        ]);

        try {
            DB::beginTransaction();

            // Multiple rates can be approved; other approvals stay as they are
            $rate = CFreightRate::where('c_freight_id', $id)->findOrFail($request->rate_id);

            if ($rate->is_approved) {
                DB::rollback();
                return response()->json(['success' => false, 'message' => 'This rate is already approved.']);
            }

            $cFreight = CFreight::findOrFail($id);
            $inShortfall = $cFreight->status === self::STATUS_PENDING_SHORTFALL;

            // During a shortfall only the options sent in the current round can be approved
            if ($inShortfall && (int) $rate->shortfall_round !== (int) $cFreight->shortfall_round) {
                DB::rollback();
                return response()->json(['success' => false, 'message' => 'Only the shortfall options can be approved now.']);
            }

            $rate->update(['is_approved' => true]);

            $message = 'Rate approved successfully';

            // Shortfall fully covered: freight is booked again
            if ($inShortfall) {
                $short = $cFreight->shortfalls()->where('round', $cFreight->shortfall_round)->sum('shortfall_containers');
                $covered = CFreightRate::where('c_freight_id', $id)
                    ->where('shortfall_round', $cFreight->shortfall_round)
                    ->where('is_approved', 1)
                    ->sum('no_of_containers');

                if ($covered >= $short) {
                    $cFreight->update(['status' => self::STATUS_BOOKED]);
                    $message = 'Rate approved. Shortfall is covered, freight is booked again.';
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
