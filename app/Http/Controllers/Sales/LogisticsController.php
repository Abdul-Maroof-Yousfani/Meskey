<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Master\Customer;
use App\Models\Sales\Logistics;
use App\Models\Sales\LogisticsItem;
use App\Models\Export\ExportOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Master\CompanyLocation;
use App\Models\Master\Port;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class LogisticsController extends Controller
{
    public function index()
    {
        abort_if(!canAccess('logistics-list') && !auth()->user()->can('logistics-list'), 403);
        $logistics = Logistics::with(['items.transporter'])
            ->orderBy('id', 'desc')
            ->get();

        return view('management.sales.logistics.index', compact('logistics'));
    }

    public function create()
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        // Ek Export Order ke against multiple logistics ban sakti hain, isliye approved logistic wale EO bhi list me rehte hain
        $exportOrders = ExportOrder::where('cancel','!=',1)
            ->where('am_approval_status', 'approved')
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })
            ->orderBy('id', 'desc')
            ->get();

        $companyLocations = CompanyLocation::where('status', 'active')->get();
        $arrivalLocations = \App\Models\Master\ArrivalLocation::where('status', 'active')->get();

        $customers = Customer::where("type", "local")->get();

        return view('management.sales.logistics.create', compact('exportOrders', 'companyLocations', 'arrivalLocations', 'customers'));
    }

    public function getSo(Request $request)
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        $customer_id = $request->customer_id;

        $saleOrders = \App\Models\Sales\SalesOrder::activeContract()
            ->with('logistics')
            ->whereNot(function($q) {
                $q->where('contract_status', 'x-mill')
                  ->where('transporter_used', 'no');
            })
            ->where('am_approval_status', 'approved')
            ->where('customer_id', $customer_id)
            ->orderBy('id', 'desc')
            ->get()
            ->filter(function ($so) {
                if ($so->isClosed()) {
                    return false;
                }
                $hasApprovedLogistic = $so->logistics
                    ->where('am_approval_status', 'approved')
                    ->isNotEmpty();
                
                return !$hasApprovedLogistic;
            });

        $data = [];
        foreach ($saleOrders as $saleOrder) {
            $data[] = [
                'text' => $saleOrder->reference_no,
                'id' => $saleOrder->id,
            ];
        }

        return [
            "rawData" => $saleOrders,
            "processedData" => $data
        ];
    }

    public function getOrderDetails(Request $request, $id)
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        $type = $request->get('type', 'sale_order');
        $isEdit = $request->get('is_edit', 0);

        if ($type === 'export_order') {
            return $this->getExportOrderDetails($id, $isEdit);
        }

        return $this->getSaleOrderDetails($id, $isEdit);
    }

    protected function getSaleOrderDetails($id, $isEdit = 0)
    {
        $order = \App\Models\Sales\SalesOrder::with([
            'customer',
            'sales_order_data.item',
            'factories.factory',
            'sections.section',
            'locations.companyLocation'
        ])->find($id);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        if ($order->isClosed()) {
            return response()->json([
                'error' => 'The Sale Order has been closed. Logistics operations are locked.',
                'message' => 'The Sale Order has been closed. Logistics operations are locked.'
            ], 422);
        }

        $totalQty = $order->sales_order_data->sum('qty');
        $commodities = $order->sales_order_data->map(function ($item) {
            return $item->item->name ?? 'N/A';
        })->unique()->implode(', ');

        $fromLocationOptions = $order->locations
            ->pluck('companyLocation')
            ->filter()
            ->map(fn($location) => ['id' => $location->id, 'name' => $location->name])
            ->unique('id')
            ->values()
            ->toArray();
        $fromLocation = !empty($fromLocationOptions) ? $fromLocationOptions[0] : null;

        $toLocationOptions = CompanyLocation::where('status', 'active')
            ->get(['id', 'name'])
            ->map(fn($location) => ['id' => $location->id, 'name' => $location->name])
            ->values()
            ->toArray();

        $logistics = null;
        if ($isEdit) {
            $logistics = Logistics::with(['items.transporter'])
                ->where('type', 'sale_order')
                ->where('sale_order_id', $id)
                ->first();
        }

        $defaultFactoryNames = $order->factories
            ->map(fn($f) => $f->factory?->name)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        return response()->json([
            'type' => 'sale_order',
            'date' => $order->order_date ?? date('Y-m-d'),
            'so_no' => $order->reference_no,
            'so_qty' => $totalQty,
            'commodity' => $commodities,
            'sauda_type' => $order->sauda_type,
            'customer' => $order->customer->name ?? 'N/A',
            'delivery_address' => 'Static Delivery Address 123',
            'from_location_id' => $fromLocation['id'] ?? '',
            'from_location_options' => $fromLocationOptions,
            'to_location_id' => '',
            'to_location_options' => $toLocationOptions,
            'default_factories' => $defaultFactoryNames,
            'logistics' => $logistics
        ]);
    }

    protected function getExportOrderDetails($id, $isEdit = 0)
    {
        $order = ExportOrder::with([
            'buyer',
            'product',
            'incoterm',
            'packingItems.brand',
            'packingItems.bagPacking',
            'portOfLoading'
        ])->find($id);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        $companyLocationIds = collect($order->company_location_ids ?? [])->filter()->map(fn($id) => (int) $id)->values();
        $locationName = CompanyLocation::whereIn('id', $companyLocationIds)->pluck('name')->implode(', ');
        $fromLocationOptions = CompanyLocation::where('status', 'active')
            ->get(['id', 'name'])
            ->map(fn($location) => ['id' => $location->id, 'name' => $location->name])
            ->values()
            ->toArray();

        $toLocationOptions = $order->portOfLoading
            ? [['id' => $order->portOfLoading->id, 'name' => $order->portOfLoading->name]]
            : [];

        $logistics = null;
        if ($isEdit) {
            // EO ki multiple logistics ho sakti hain: edit wali logistic uski id se (purane calls ke liye pehli)
            $logistics = Logistics::with(['items.transporter'])
                ->where('type', 'export_order')
                ->where('export_order_id', $id)
                ->when(request()->filled('logistics_id'), fn ($q) => $q->where('id', request('logistics_id')))
                ->first();
        }

        $cFreight = \App\Models\Export\CFreight::with('rates')->where('export_order_id', $id)->first();
        $approvedRate = $cFreight ? $cFreight->rates->where('is_approved', 1)->first() : null;
        $shippingLine = $approvedRate ? $approvedRate->shipping_line : ($cFreight->shipping_line ?? '');

        $jobOrder = \App\Models\Production\JobOrder\JobOrder::where('export_order_id', $id)->first();

        $brands = $order->packingItems->map(fn($item) => $item->brand->name ?? null)->filter()->unique()->values()->toArray();
        $packingSizes = $order->packingItems->map(fn($item) => $item->bagPacking->name ?? null)->filter()->unique()->values()->toArray();

        return response()->json([
            'type' => 'export_order',
            'date' => optional($order->voucher_date)->format('Y-m-d') ?? date('Y-m-d'),
            'so_no' => $order->voucher_no,
            'so_qty' => (float) $order->packingItems->sum('metric_tons'),
            'commodity' => $order->product->name ?? 'N/A',
            'sauda_type' => $order->incoterm?->name ?? 'N/A',
            'customer' => $order->buyer->name ?? 'N/A',
            'delivery_address' => 'Static Delivery Address 123',
            'location' => $locationName ?: 'N/A',
            'from_location_id' => $companyLocationIds->first() ?: '',
            'from_location_options' => $fromLocationOptions,
            'to_location_id' => $order->port_of_loading_id ?: '',
            'to_location_name' => $order->portOfLoading?->name ?? '',
            'to_location_options' => $toLocationOptions,
            'logistics' => $logistics,
            'job_order' => $jobOrder->job_order_no ?? '',
            'return_port' => $cFreight->return_port ?? '',
            'booking_no' => $cFreight->booking_no ?? '',
            'shipping_line' => $shippingLine,
            'brands' => $brands,
            'packing_sizes' => $packingSizes,
            'truck_limit' => $this->eoTruckLimit((int) $id, $logistics->id ?? (request()->filled('logistics_id') ? (int) request('logistics_id') : null)),
        ]);
    }

    public function store(Request $request)
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:sale_order,export_order',
            'sale_order_id' => 'nullable|required_if:type,sale_order|exists:sales_orders,id',
            'export_order_id' => 'nullable|required_if:type,export_order|exists:export_orders,id',
            // 'location' => 'required',
            'items' => 'required|array|min:1',
            'items.*.rate_type' => 'required|string',
            'items.*.rate' => 'required|numeric',
            'items.*.transporter' => 'required|string',
            'items.*.qty' => 'required|numeric',
            'items.*.brand' => 'nullable|string',
            'items.*.packing_size' => 'nullable|string',
            'to_location' => 'required|string|max:255',
            'job_order' => 'nullable|string',
            'return_port' => 'nullable|string',
            'booking_no' => 'nullable|string',
            'shipping_line' => 'nullable|string',
            'factory' => 'nullable',
            'factory.*' => 'nullable|string',
        ]);

        $this->checkEoTruckLimit($request, isset($id) ? (int) $id : null);

        if ($request->type === 'export_order') {
            if (!CompanyLocation::whereKey($request->location)->exists()) {
                throw ValidationException::withMessages(['location' => 'Selected from location is invalid.']);
            }

            if (!Port::whereKey($request->to_location)->exists()) {
                throw ValidationException::withMessages(['to_location' => 'Selected port of loading is invalid.']);
            }
        }

        DB::beginTransaction();
        try {
            $lookup = $request->type === 'export_order'
                ? ['type' => 'export_order', 'export_order_id' => $request->export_order_id]
                : ['type' => 'sale_order', 'sale_order_id' => $request->sale_order_id];

            if ($request->type === 'sale_order' && $request->sale_order_id) {
                $so = \App\Models\Sales\SalesOrder::find($request->sale_order_id);
                if ($so && $so->isClosed()) {
                    return response()->json([
                        'error' => 'The Sale Order for this Logistics record has been closed. Operations are locked.',
                        'message' => 'The Sale Order for this Logistics record has been closed. Operations are locked.'
                    ], 422);
                }
            }

            // Export Order: har save par nayi logistic (ek EO ke against multiple).
            // Sale Order: pehle jaisa, usi SO ki logistic update hoti hai.
            $logistics = $request->type === 'export_order'
                ? new Logistics($lookup)
                : Logistics::with(['items.transporter', 'saleOrder', 'exportOrder'])->firstOrNew($lookup);

            if ($logistics->exists && in_array(strtolower($logistics->am_approval_status ?? ''), ['approved', 'rejected'])) {
                return response()->json([
                    'error' => "Logistics record has already been {$logistics->am_approval_status} and cannot be modified.",
                    'message' => "Logistics record has already been {$logistics->am_approval_status} and cannot be modified."
                ], 422);
            }

            if (!$logistics->exists) {
                $logistics->created_by = auth()->user()->id;
            }

            $logistics->sale_order_id = $request->type === 'sale_order' ? $request->sale_order_id : null;
            $logistics->export_order_id = $request->type === 'export_order' ? $request->export_order_id : null;
            $logistics->to_location = $request->to_location;
            $logistics->am_approval_status = 'pending';
            $logistics->am_change_made = 1;

            $fromLocation = $request->location ?: $request->hidden_location;
            if (empty($fromLocation) && $request->type === 'sale_order' && $request->sale_order_id) {
                $so = \App\Models\Sales\SalesOrder::with('locations')->find($request->sale_order_id);
                $fromLocation = $so?->locations?->first()?->location_id;
            } elseif (empty($fromLocation) && $request->type === 'export_order' && $request->export_order_id) {
                $eo = ExportOrder::find($request->export_order_id);
                $fromLocation = collect($eo?->company_location_ids ?? [])->first();
            }

            $factoryValue = null;
            if ($request->has('factory')) {
                if (is_array($request->factory)) {
                    $factoryValue = implode(', ', array_filter($request->factory));
                } else {
                    $factoryValue = $request->factory;
                }
            }

            $logistics->fill([
                'date' => $request->date,
                'type' => $request->type,
                'loading_request' => $request->loading_request,
                'so_no' => $request->so_no,
                'so_qty' => $request->so_qty,
                'commodity' => $request->commodity,
                'sauda_type' => $request->sauda_type,
                'delivery_address' => $request->delivery_address,
                'location' => $fromLocation,
                'customer' => $request->customer,
                'job_order' => $request->job_order,
                'return_port' => $request->return_port,
                'booking_no' => $request->booking_no,
                'shipping_line' => $request->shipping_line,
                'factory' => $factoryValue,
            ]);
            $logistics->save();

            // Clear existing items and replace with new ones
            $logistics->items()->delete();

            foreach ($request->items as $item) {
                $transporterRaw = $item['transporter'];
                $transporterId = null;
                $transporterName = $transporterRaw;

                if (is_numeric($transporterRaw)) {
                    $existingTransporter = \App\Models\Master\Transporter::find($transporterRaw);
                    if ($existingTransporter) {
                        $transporterId = $existingTransporter->id;
                        $transporterName = $existingTransporter->company_name ?: $existingTransporter->name;
                    }
                }

                LogisticsItem::create([
                    'logistics_id' => $logistics->id,
                    'rate_type' => $item['rate_type'],
                    'rate' => $item['rate'],
                    'transporter_id' => $transporterId,
                    'transporter_name' => $transporterName,
                    'qty' => $item['qty'],
                    'brand' => $item['brand'] ?? null,
                    'packing_size' => $item['packing_size'] ?? null,
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Logistics record processed successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        $logistics = Logistics::with('saleOrder')->find($id);
        if (!$logistics) {
            return response()->json(['error' => 'Logistics not found'], 404);
        }

        // Ek Export Order ke against multiple logistics ban sakti hain, isliye approved logistic wale EO bhi list me rehte hain
        $exportOrders = ExportOrder::where('am_approval_status', 'approved')
            ->whereNotIn('id', function($q) {
                $q->select('export_order_id')->from('export_order_addendums');
            })
            ->orderBy('id', 'desc')
            ->get();

        $companyLocations = CompanyLocation::where('status', 'active')->get();
        $arrivalLocations = \App\Models\Master\ArrivalLocation::where('status', 'active')->get();

        $customers = Customer::where("type", "local")->get();

        return view('management.sales.logistics.edit', compact('logistics', 'exportOrders', 'companyLocations', 'arrivalLocations', 'customers'));
    }

    public function update(Request $request, $id)
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        $logistics = Logistics::with(['items.transporter', 'saleOrder', 'exportOrder'])->find($id);
        if (!$logistics) {
            return response()->json(['error' => 'Logistics not found', 'message' => 'Logistics not found'], 404);
        }

        if (in_array(strtolower($logistics->am_approval_status ?? ''), ['approved', 'rejected'])) {
            return response()->json([
                'error' => "Logistics record has been {$logistics->am_approval_status} and cannot be updated.",
                'message' => "Logistics record has been {$logistics->am_approval_status} and cannot be updated."
            ], 422);
        }
        
        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:sale_order,export_order',
            'sale_order_id' => 'nullable|required_if:type,sale_order|exists:sales_orders,id',
            'export_order_id' => 'nullable|required_if:type,export_order|exists:export_orders,id',
            'items' => 'required|array|min:1',
            'items.*.rate_type' => 'required|string',
            'items.*.rate' => 'required|numeric',
            'items.*.transporter' => 'required|string',
            'items.*.qty' => 'required|numeric',
            'to_location' => 'required|string|max:255',
            'job_order' => 'nullable|string',
            'return_port' => 'nullable|string',
            'booking_no' => 'nullable|string',
            'shipping_line' => 'nullable|string',
            'factory' => 'nullable',
            'factory.*' => 'nullable|string',
        ]);

        $this->checkEoTruckLimit($request, isset($id) ? (int) $id : null);

        if ($request->type === 'export_order') {
            if (!CompanyLocation::whereKey($request->location)->exists()) {
                throw ValidationException::withMessages(['location' => 'Selected from location is invalid.']);
            }
            if (!Port::whereKey($request->to_location)->exists()) {
                throw ValidationException::withMessages(['to_location' => 'Selected port of loading is invalid.']);
            }
        }

        DB::beginTransaction();
        try {
            if ($request->type === 'sale_order' && $request->sale_order_id) {
                $so = \App\Models\Sales\SalesOrder::find($request->sale_order_id);
                if ($so && $so->isClosed()) {
                    return response()->json([
                        'error' => 'The Sale Order for this Logistics record has been closed. Operations are locked.',
                        'message' => 'The Sale Order for this Logistics record has been closed. Operations are locked.'
                    ], 422);
                }
            }

            $logistics->sale_order_id = $request->type === 'sale_order' ? $request->sale_order_id : null;
            $logistics->export_order_id = $request->type === 'export_order' ? $request->export_order_id : null;
            $logistics->to_location = $request->to_location;
            $logistics->am_approval_status = 'pending';
            $logistics->am_change_made = 1;

            $fromLocation = $request->location ?: $request->hidden_location;
            if (empty($fromLocation) && $request->type === 'sale_order' && $request->sale_order_id) {
                $so = \App\Models\Sales\SalesOrder::with('locations')->find($request->sale_order_id);
                $fromLocation = $so?->locations?->first()?->location_id;
            } elseif (empty($fromLocation) && $request->type === 'export_order' && $request->export_order_id) {
                $eo = ExportOrder::find($request->export_order_id);
                $fromLocation = collect($eo?->company_location_ids ?? [])->first();
            }

            $factoryValue = null;
            if ($request->has('factory')) {
                if (is_array($request->factory)) {
                    $factoryValue = implode(', ', array_filter($request->factory));
                } else {
                    $factoryValue = $request->factory;
                }
            }

            $logistics->fill([
                'date' => $request->date,
                'type' => $request->type,
                'loading_request' => $request->loading_request,
                'so_no' => $request->so_no,
                'so_qty' => $request->so_qty,
                'commodity' => $request->commodity,
                'sauda_type' => $request->sauda_type,
                'delivery_address' => $request->delivery_address,
                'location' => $fromLocation,
                'customer' => $request->customer,
                'job_order' => $request->job_order,
                'return_port' => $request->return_port,
                'booking_no' => $request->booking_no,
                'shipping_line' => $request->shipping_line,
                'factory' => $factoryValue,
            ]);
            $logistics->save();

            $logistics->items()->delete();

            foreach ($request->items as $item) {
                $transporterRaw = $item['transporter'];
                $transporterId = null;
                $transporterName = $transporterRaw;

                if (is_numeric($transporterRaw)) {
                    $existingTransporter = \App\Models\Master\Transporter::find($transporterRaw);
                    if ($existingTransporter) {
                        $transporterId = $existingTransporter->id;
                        $transporterName = $existingTransporter->company_name ?: $existingTransporter->name;
                    }
                }

                LogisticsItem::create([
                    'logistics_id' => $logistics->id,
                    'rate_type' => $item['rate_type'],
                    'rate' => $item['rate'],
                    'transporter_id' => $transporterId,
                    'transporter_name' => $transporterName,
                    'qty' => $item['qty'],
                    'brand' => $item['brand'] ?? null,
                    'packing_size' => $item['packing_size'] ?? null,
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Logistics record updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getList(Request $request)
    {
        abort_if(!canAccess('logistics-list') && !auth()->user()->can('logistics-list'), 403);
        $search = $request->search;

        $logistics = Logistics::with(['items.transporter'])
            ->when($search, function ($query) use ($search) {
                $query->where('so_no', 'like', "%$search%")
                    ->orWhere('customer', 'like', "%$search%")
                    ->orWhere('commodity', 'like', "%$search%")
                    ->orWhere('type', 'like', "%$search%")
                    ->orWhereHas('items', function ($q) use ($search) {
                        $q->where('transporter_name', 'like', "%$search%");
                    });
            })
            ->orderBy('id', 'desc')
            ->get();

        return view('management.sales.logistics.getList', compact('logistics'));
    }

    public function show($id)
    {
        abort_if(!canAccess('logistics-list') && !auth()->user()->can('logistics-list'), 403);
        $logistics = Logistics::with(['items.transporter'])->find($id);
        if (!$logistics) {
            return response()->json(['error' => 'Logistics not found'], 404);
        }
        return view('management.sales.logistics.view', compact('logistics'));
    }

    public function destroy($id)
    {
        abort_if(!canAccess('logistics-create') && !auth()->user()->can('logistics-create'), 403);
        $logistics = Logistics::with(['items.transporter', 'saleOrder', 'exportOrder'])->find($id);
        if (!$logistics) {
            return response()->json(['error' => 'Logistics not found', 'message' => 'Logistics not found'], 404);
        }

        if (in_array(strtolower($logistics->am_approval_status ?? ''), ['approved', 'rejected'])) {
            return response()->json([
                'error' => "Logistics record has been {$logistics->am_approval_status} and cannot be deleted.",
                'message' => "Logistics record has been {$logistics->am_approval_status} and cannot be deleted."
            ], 422);
        }

        $logistics->items()->delete();
        $logistics->delete();

        return response()->json(['data' => 'Logistics record has been deleted', 'success' => 'Logistics record has been deleted']);
    }

    /**
     * Trucks of an Export Order: one per container (sum of its packing rows' containers).
     * used = trucks of its other (not rejected) logistics.
     */
    private function eoTruckLimit(int $exportOrderId, ?int $exceptLogisticsId = null): array
    {
        $max = (int) \App\Models\Export\ExportOrderPackingItem::where('export_order_id', $exportOrderId)->sum('no_of_containers');
        $used = (float) LogisticsItem::whereHas('logistics', function ($q) use ($exportOrderId, $exceptLogisticsId) {
            $q->where('type', 'export_order')
                ->where('export_order_id', $exportOrderId)
                ->when($exceptLogisticsId, fn ($q) => $q->where('id', '!=', $exceptLogisticsId))
                ->where(fn ($q) => $q->whereNull('am_approval_status')->orWhere('am_approval_status', '!=', 'rejected'));
        })->sum('qty');

        return ['max' => $max, 'used' => $used, 'remaining' => max(0, $max - $used)];
    }

    /** A logistic can't take more trucks than its Export Order has left (no limit when the EO has no containers) */
    private function checkEoTruckLimit(Request $request, ?int $exceptLogisticsId = null): void
    {
        if ($request->type !== 'export_order' || !$request->export_order_id) {
            return;
        }

        $limit = $this->eoTruckLimit((int) $request->export_order_id, $exceptLogisticsId);
        if ($limit['max'] <= 0) {
            return;
        }

        $trucks = (float) collect((array) $request->items)->sum(fn ($item) => (float) ($item['qty'] ?? 0));
        if ($trucks > $limit['remaining'] + 0.0001) {
            throw ValidationException::withMessages([
                'items' => 'No. of Trucks (' . ($trucks + 0) . ") can't be more than the trucks left on the Export Order ("
                    . ($limit['remaining'] + 0) . ' of ' . $limit['max'] . ($limit['used'] > 0 ? ', ' . ($limit['used'] + 0) . ' already used' : '') . ').',
            ]);
        }
    }

}
