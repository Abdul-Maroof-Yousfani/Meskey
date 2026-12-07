<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Http\Requests\Production\ProductionVoucherRequest;
use App\Models\Master\ArrivalLocation;
use App\Models\Production\JobOrder\JobOrder;
use App\Models\Production\JobOrder\JobOrderPackingItem;
use App\Models\Production\JobOrder\JobOrderRawMaterialQc;
use App\Models\Production\ProductionVoucher;
use App\Models\Production\ProductionInput;
use App\Models\Production\ProductionOutput;
use App\Models\Production\ProductionSlot;
use App\Models\Production\ProductionSlotBreak;
use App\Models\Product;
use App\Models\Master\CompanyLocation;
use App\Models\Master\ArrivalSubLocation;
use App\Models\Master\Brands;
use App\Models\Master\Plant;
use App\Models\Master\ProductionMachine;
use App\Models\Master\PlantBreakdownType;
use App\Models\Production\PlantBreakdown;
use App\Models\Production\PlantBreakdownItem;
use App\Models\User;
use App\Services\Production\ProductionAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ProductionVoucherController extends Controller
{
    public function index()
    {
        abort_unless(ProductionAccessService::canListVouchers(), 403, 'You do not have permission to view Production Vouchers.');

        return view('management.production.production_voucher.index');
    }

    /**
     * JSON 403 when the voucher may not be changed (verified, another plant, no edit permission);
     * null when it may. Used by every route that changes a voucher.
     */
    private function voucherLocked($voucherOrId): ?\Illuminate\Http\JsonResponse
    {
        $voucher = $voucherOrId instanceof ProductionVoucher ? $voucherOrId : ProductionVoucher::find($voucherOrId);
        $block = ProductionAccessService::voucherEditBlock($voucher);
        return $block ? response()->json(['error' => $block], 403) : null;
    }

    /** Page / form version of voucherLocked(): stops with a 403 page */
    private function abortIfVoucherLocked($voucherOrId): void
    {
        $voucher = $voucherOrId instanceof ProductionVoucher ? $voucherOrId : ProductionVoucher::find($voucherOrId);
        $block = ProductionAccessService::voucherEditBlock($voucher);
        abort_if($block !== null, 403, (string) $block);
    }

    /** May open this voucher (view page, QC views) */
    private function abortUnlessCanSee(ProductionVoucher $voucher): void
    {
        abort_unless(
            ProductionAccessService::canListVouchers() && ProductionAccessService::canSeeVoucher($voucher),
            403,
            'You do not have access to this Production Voucher.'
        );
    }

    /**
     * Verify a voucher (plant user with production-voucher-verify). After this the voucher and its
     * Machine Plan Setting are locked, except the plan's machine logs.
     */
    public function verify($id)
    {
        $voucher = ProductionVoucher::findOrFail($id);

        if (!ProductionAccessService::canVerifyVoucher($voucher)) {
            return response()->json([
                'error' => $voucher->isVerified()
                    ? "Production Voucher {$voucher->prod_no} is already verified."
                    : 'You do not have permission to verify this Production Voucher (its plant must be assigned to you).',
            ], 403);
        }

        // Only a still-pending voucher turns verified (two users clicking at once: one wins)
        $updated = ProductionVoucher::where('id', $voucher->id)
            ->where('verify_status', '!=', ProductionAccessService::VERIFIED)
            ->update([
                'verify_status' => ProductionAccessService::VERIFIED,
                // auth()->id() returns the username in this app; verified_by needs the numeric id
                'verified_by' => auth()->user()->id,
                'verified_at' => now(),
            ]);

        if (!$updated) {
            return response()->json(['error' => "Production Voucher {$voucher->prod_no} is already verified."], 422);
        }

        return response()->json(['success' => "Production Voucher {$voucher->prod_no} verified."]);
    }

    /**
     * Post the voucher's ledger (Auto-JV) and stock through ProductionCostingService, right after it is
     * saved; it does not wait for approval. A failure is logged and does not undo the saved voucher.
     */
    private function postLedger(ProductionVoucher $voucher): void
    {
        try {
            app(\App\Services\Production\Milling\ProductionCostingService::class)->syncProductionVoucher($voucher->fresh());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Production costing sync error for PV #' . $voucher->id . ': ' . $e->getMessage(), ['exception' => $e]);
        }
    }

    /** Plant users of the new voucher's plant (view / verify permission) get a notification (no alarm) */
    private function notifyPlantUsersOfNewVoucher(ProductionVoucher $voucher): void
    {
        try {
            $users = ProductionAccessService::plantUsersWithAny(
                $voucher->company_id,
                $voucher->plant_id,
                ['production-voucher-view', 'production-voucher-verify']
            )->reject(fn($u) => (int) $u->id === (int) auth()->user()?->id);
            if ($users->isEmpty()) {
                return;
            }

            $voucher->loadMissing('plant');
            $url = route('production-voucher.index', ['view_id' => $voucher->id]);
            $message = '<a href="' . $url . '" style="color: inherit; text-decoration: none;">'
                . 'Production Voucher <strong>' . e($voucher->prod_no) . '</strong> was created on <strong>'
                . e($voucher->plant?->name ?? '-') . '</strong>'
                . ($voucher->prod_date ? ' for <strong>' . \Carbon\Carbon::parse($voucher->prod_date)->format('d-m-Y') . '</strong>' : '')
                . '. It is pending verification.</a>';

            \App\Services\NotificationService::send($users, $message, 'Production Voucher Created', $url, auth()->user()?->id, $voucher->company_id);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Production Voucher notification error: ' . $e->getMessage());
        }
    }

    public function getByProductTable(Request $request)
    {
        $byProductOutputs = collect();
        $locationId = $request->location_id;
        $jobOrderIds = $request->job_order_ids ?? [];
        if (is_string($jobOrderIds)) {
            $jobOrderIds = json_decode($jobOrderIds, true) ?: [$jobOrderIds];
        }
        $jobOrderIds = array_values(array_filter((array)$jobOrderIds));

        $companyId = $request->company_id ?? auth()->user()->company_id ?? 1;

        $jobOrders = collect();
        $productIds = [];
        if (!empty($jobOrderIds)) {
            $jobOrders = JobOrder::with(['packingItems.jobOrder', 'product'])
                ->where('company_id', $companyId)
                ->whereIn('id', $jobOrderIds)
                ->get();

            $productIds = $jobOrders->filter(function($jo) {
                $p = $jo->product;
                return $p && ($p->product_category_flags ?? '') === 'by';
            })->pluck('product_id')->toArray();
        }

        if ($request->filled('production_voucher_id')) {
            $productionVoucherId = $request->production_voucher_id;
            $productionVoucher = ProductionVoucher::with('outputs.product')->find($productionVoucherId);
            if ($productionVoucher && $productionVoucher->outputs) {
                $byProductOutputs = $productionVoucher->outputs->filter(function($out) {
                    $p = $out->product;
                    return $p && ($p->product_category_flags ?? '') === 'by';
                })->values();
                $byProductOutputs = $this->savedOutputsForJobOrders($byProductOutputs, $jobOrderIds, $productIds);
                $savedByProdIds = $byProductOutputs->pluck('product_id')->toArray();
                $productIds = array_unique(array_merge($productIds, $savedByProdIds));
            }
        }

        // All BY products of the selected By Product's family (else the Head Product's family), except the head product
        $headProductId = $request->head_product_id;
        $byProduct = $request->filled('by_product_id')
            ? Product::find($request->by_product_id)
            : ($headProductId ? Product::find($headProductId) : null);
        $familyByIds = $this->familyProductIds($byProduct, function ($q) use ($headProductId) {
            $q->where('product_category_flags', 'by');
            if ($headProductId) {
                $q->where('id', '!=', $headProductId);
            }
        });
        $productIds = array_values(array_unique(array_merge($productIds, $familyByIds)));

        $byProducts = !empty($productIds)
            ? Product::whereIn('id', $productIds)->where('status', 1)->orderBy('name')->get()
            : collect();

        $jobOrderPackings = collect();
        if (!empty($jobOrderIds)) {
            $jobOrderPackings = JobOrderPackingItem::with([
                'jobOrder:id,job_order_no,product_id',
                'jobOrder.product:id,name,product_category_flags,product_type,parent_id,category_id'
            ])
                ->whereIn('job_order_id', $jobOrderIds)
                ->whereHas('jobOrder.product', function ($query) {
                    $query->where('product_category_flags', 'by');
                })
                ->get();
        }

        $arrivalSubLocations = ArrivalSubLocation::where('arrival_location_id', $locationId)
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->get();

        $brands = Brands::where('company_id', $companyId)->get();

        return view('management.production.production_voucher.partials.by_product_table', compact(
            'byProducts',
            'arrivalSubLocations',
            'brands',
            'jobOrders',
            'byProductOutputs',
            'jobOrderPackings'
        ));
    }
    public function getHeadProductsDatdddda(Request $request)
    {


        $productId = $request->product_id;
        $locationId = $request->location_id;
        $jobOrderIds = $request->job_order_ids ?? [];
        $productIds = Product::where('id', $request->product_id)->orWhere('parent_id', $request->product_id)
            ->whereIn('product_category_flags', ['head', 'b2'])
            ->pluck('id')->toArray();

        $headProduct = Product::where('status', 1)->where('id', $productId)->first();

        // dd($request);
        if ($request->has('job_order_ids') && count($request->job_order_ids) != 0) {
            $jobOrderPackings = JobOrderPackingItem::with([
                'jobOrder:id,job_order_no,product_id', // product_id zaroor add karein
                'jobOrder.product:id,name'

            ])

                ->whereIn('job_order_id', $request->job_order_ids)
                ->whereHas('jobOrder', function ($query) use ($productIds) {
                    $query->whereIn('product_id', $productIds);
                })
                ->get();
        } else {
            $jobOrderPackings = collect();
        }


        // $Otherproduct
        // dd($jobOrderPackings);

        $headProductOutputs = [];
        if ($request->filled('production_voucher_id')) {
            $productionVoucherId = $request->production_voucher_id;
            $productionVoucher = ProductionVoucher::find($productionVoucherId);
            $headProductOutputs = $productionVoucher->outputs->where('product_id', $productionVoucher->product_id);
        }
        // dd($byProductOutputs);
        $arrivalSubLocations = ArrivalSubLocation::where('arrival_location_id', $locationId)
            ->where('company_id', $request->company_id)->where('status', 'active')->get();

        $brands = Brands::where('company_id', $request->company_id)->get();
        $jobOrders = JobOrder::where('company_id', $request->company_id)->whereIn('id', $jobOrderIds)->get();
        // dd('ssss');
        return view('management.production.production_voucher.partials.head_products_table', compact(
            'headProduct',
            'arrivalSubLocations',
            'brands',
            'jobOrders',
            'headProductOutputs',
            'jobOrderPackings',
        ));
    }

    public function getHeadProductsData(Request $request)
    {
        // Validation
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required',
        ]);

        $productId = $request->product_id;
        $locationId = $request->location_id;
        $jobOrderIds = $request->job_order_ids ?? [];
        if (is_string($jobOrderIds)) {
            $jobOrderIds = json_decode($jobOrderIds, true) ?: [$jobOrderIds];
        }
        $jobOrderIds = array_values(array_filter((array)$jobOrderIds));

        $product = Product::find($request->product_id);

        if (!$product) {
            return [];
        }

        $companyId = $request->company_id ?? auth()->user()->company_id ?? 1;

        // Scoped strictly to selected Head Job Orders
        $jobOrders = collect();
        $productIds = [];
        if (!empty($jobOrderIds)) {
            $jobOrders = JobOrder::with(['packingItems.jobOrder', 'product'])
                ->where('company_id', $companyId)
                ->whereIn('id', $jobOrderIds)
                ->get();

            $productIds = $jobOrders->filter(function($jo) {
                $p = $jo->product;
                return $p && !in_array($p->product_category_flags, ['b2', 'by']) && $p->product_type !== 'general_items';
            })->pluck('product_id')->toArray();
        }

        // If editing a voucher, also include product IDs from existing head outputs
        $headProductOutputs = collect();
        if ($request->filled('production_voucher_id')) {
            $productionVoucher = ProductionVoucher::with('outputs.product')->find($request->production_voucher_id);
            if ($productionVoucher && $productionVoucher->outputs) {
                $headProductOutputs = $productionVoucher->outputs->filter(function($out) {
                    $p = $out->product;
                    return $p && !in_array($p->product_category_flags, ['b2', 'by']) && $p->product_type !== 'general_items';
                })->values();
                $headProductOutputs = $this->savedOutputsForJobOrders($headProductOutputs, $jobOrderIds, $productIds);
                $savedProdIds = $headProductOutputs->pluck('product_id')->toArray();
                $productIds = array_unique(array_merge($productIds, $savedProdIds));
            }
        }

        // All head products of the selected product's family (as before), plus the selected product
        $familyHeadIds = $this->familyProductIds($product, function ($q) {
            $q->where('product_type', '!=', 'raw_material')
                ->where('product_type', '!=', 'general_items')
                ->whereNotIn('product_category_flags', ['b2', 'by']);
        });
        if ($product->product_type !== 'raw_material') {
            $familyHeadIds[] = $product->id;
        }
        $productIds = array_values(array_unique(array_merge($productIds, $familyHeadIds)));

        $allHeadProducts = !empty($productIds)
            ? Product::whereIn('id', $productIds)->where('status', 1)->orderBy('name')->get()
            : collect();

        $headProduct = $allHeadProducts->firstWhere('id', $productId) ?: ($product && in_array($product->id, $productIds) ? $product : null);

        // Initialize collections
        $packingItemsProducts = collect();
        $nonPackingItemsProducts = collect();
        $jobOrderPackings = collect();

        if (!empty($jobOrderIds)) {
            $jobOrderPackings = JobOrderPackingItem::with([
                'jobOrder:id,job_order_no,product_id',
                'jobOrder.product:id,name,product_category_flags,product_type,parent_id,category_id'
            ])
                ->whereIn('job_order_id', $jobOrderIds)
                ->whereHas('jobOrder.product', function ($query) {
                    $query->where('product_type', '!=', 'general_items')
                          ->whereNotIn('product_category_flags', ['b2', 'by']);
                })
                ->get();

            // Packing items wale products
            $packingItemsProducts = $jobOrderPackings->map(function ($packingItem) {
                if ($packingItem->jobOrder && $packingItem->jobOrder->product) {
                    return $packingItem->jobOrder->product;
                }
                return null;
            })->filter()->unique('id')
            ->sortBy('name')
            ->values();

            // Non-packing items wale products
            $productIdsWithPackingItems = $packingItemsProducts->pluck('id')->toArray();

            $nonPackingItemsProducts = $allHeadProducts
                ->whereNotIn('id', $productIdsWithPackingItems)
                ->values();
        } else {
            $nonPackingItemsProducts = $allHeadProducts;
        }

        $arrivalSubLocations = ArrivalSubLocation::where('arrival_location_id', $locationId)
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->get();

        $brands = Brands::where('company_id', $companyId)->get();

        return view('management.production.production_voucher.partials.head_products_table', compact(
            'headProduct',
            'arrivalSubLocations',
            'brands',
            'jobOrders',
            'headProductOutputs',
            'jobOrderPackings',
            'packingItemsProducts',
            'nonPackingItemsProducts',
            'allHeadProducts'
        ));
    }

    public function getB2ProductsData(Request $request)
    {
        // Validation
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required',
        ]);

        $productId = $request->product_id;
        $locationId = $request->location_id;
        $jobOrderIds = $request->job_order_ids ?? [];
        if (is_string($jobOrderIds)) {
            $jobOrderIds = json_decode($jobOrderIds, true) ?: [$jobOrderIds];
        }
        $jobOrderIds = array_values(array_filter((array)$jobOrderIds));

        $product = Product::find($request->product_id);

        if (!$product) {
            return [];
        }

        $companyId = $request->company_id ?? auth()->user()->company_id ?? 1;

        // Scoped strictly to selected B2 Job Orders
        $jobOrders = collect();
        $productIds = [];
        if (!empty($jobOrderIds)) {
            $jobOrders = JobOrder::with(['packingItems.jobOrder', 'product'])
                ->where('company_id', $companyId)
                ->whereIn('id', $jobOrderIds)
                ->get();

            $productIds = $jobOrders->filter(function($jo) {
                $p = $jo->product;
                return $p && ($p->product_category_flags ?? '') === 'b2';
            })->pluck('product_id')->toArray();
        }

        $b2ProductOutputs = collect();
        if ($request->filled('production_voucher_id')) {
            $productionVoucher = ProductionVoucher::with('outputs.product')->find($request->production_voucher_id);
            if ($productionVoucher && $productionVoucher->outputs) {
                $b2ProductOutputs = $productionVoucher->outputs->filter(function($out) {
                    $p = $out->product;
                    return $p && ($p->product_category_flags ?? '') === 'b2';
                })->values();
                $b2ProductOutputs = $this->savedOutputsForJobOrders($b2ProductOutputs, $jobOrderIds, $productIds);
                $savedB2ProdIds = $b2ProductOutputs->pluck('product_id')->toArray();
                $productIds = array_unique(array_merge($productIds, $savedB2ProdIds));
            }
        }

        // All B2 products of the selected product's family (as before)
        $familyB2Ids = $this->familyProductIds($product, function ($q) use ($productId) {
            $q->where('id', '!=', $productId)->where('product_category_flags', 'b2');
        });
        $productIds = array_values(array_unique(array_merge($productIds, $familyB2Ids)));

        $allB2Products = !empty($productIds)
            ? Product::whereIn('id', $productIds)->where('status', 1)->orderBy('name')->get()
            : collect();

        $b2Product = $allB2Products->firstWhere('id', $productId);

        // Initialize collections
        $packingItemsProducts = collect();
        $nonPackingItemsProducts = collect();
        $jobOrderPackings = collect();

        if (!empty($jobOrderIds)) {
            $jobOrderPackings = JobOrderPackingItem::with([
                'jobOrder:id,job_order_no,product_id',
                'jobOrder.product:id,name,product_category_flags,product_type,parent_id,category_id'
            ])
                ->whereIn('job_order_id', $jobOrderIds)
                ->whereHas('jobOrder.product', function ($query) {
                    $query->where('product_category_flags', 'b2');
                })
                ->get();

            $packingItemsProducts = $jobOrderPackings->map(function ($packingItem) {
                if ($packingItem->jobOrder && $packingItem->jobOrder->product) {
                    return $packingItem->jobOrder->product;
                }
                return null;
            })->filter()->unique('id')
            ->sortBy('name')
            ->values();

            $productIdsWithPackingItems = $packingItemsProducts->pluck('id')->toArray();

            $nonPackingItemsProducts = $allB2Products
                ->whereNotIn('id', $productIdsWithPackingItems)
                ->values();
        } else {
            $nonPackingItemsProducts = $allB2Products;
        }

        $arrivalSubLocations = ArrivalSubLocation::where('arrival_location_id', $locationId)
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->get();

        $brands = Brands::where('company_id', $companyId)->get();

        return view('management.production.production_voucher.partials.b2_products_table', compact(
            'b2Product',
            'arrivalSubLocations',
            'brands',
            'jobOrders',
            'b2ProductOutputs',
            'jobOrderPackings',
            'packingItemsProducts',
            'nonPackingItemsProducts',
            'allB2Products'
        ));
    }

    public function getJobOrdersForOutputProduct(Request $request)
    {
        $productId = $request->product_id;
        $jobOrderIds = $request->job_order_ids ?? [];
        if (is_string($jobOrderIds)) {
            $jobOrderIds = json_decode($jobOrderIds, true) ?: [$jobOrderIds];
        }
        $jobOrderIds = array_values(array_filter((array)$jobOrderIds));

        if (empty($jobOrderIds) && $request->filled('production_voucher_id')) {
            $pv = ProductionVoucher::find($request->production_voucher_id);
            if ($pv) {
                $jobOrderIds = $pv->jobOrders->pluck('id')->toArray();
            }
        }

        if (empty($jobOrderIds) || !$productId) {
            return response()->json(['jobOrders' => []]);
        }

        $jobOrders = JobOrder::with(['packingItems.jobOrder', 'product'])
            ->whereIn('id', $jobOrderIds)
            ->get();

        // Match strictly with product_id - if this selected product has no matching job order, return empty
        $matching = $jobOrders->filter(function ($jo) use ($productId) {
            return $jo->product_id == $productId;
        });

        $formatted = $matching->map(function ($jo) use ($productId) {
            $joPacking = null;
            if ($jo->relationLoaded('packingItems') && $jo->packingItems) {
                $joPacking = $jo->packingItems->first(function ($pi) use ($productId) {
                    return $productId && $pi->jobOrder && $pi->jobOrder->product_id == $productId;
                }) ?? $jo->packingItems->first();
            }

            $optBags = $joPacking->no_of_bags ?? '';
            $optSize = $joPacking->bag_size ?? '';
            $optQty = $joPacking->total_kgs ?? (($optBags && $optSize) ? ($optBags * $optSize) : '');
            $optBrand = $joPacking->brand_id ?? '';

            $refText = $jo->ref_no ? ' (' . $jo->ref_no . ')' : '';
            $prodText = ($jo->product && $jo->product->name) ? ' - ' . $jo->product->name : '';

            return [
                'id' => $jo->id,
                'job_order_no' => $jo->job_order_no,
                'ref_no' => $jo->ref_no,
                'product_id' => $jo->product_id,
                'product_name' => $jo->product->name ?? '',
                'display_text' => $jo->job_order_no . $refText . $prodText,
                'no_of_bags' => $optBags,
                'bag_size' => $optSize,
                'qty' => $optQty,
                'brand_id' => $optBrand,
                // All brands of the job order (its packing items): the row brand must be one of them
                'brand_ids' => $jo->packingItems->pluck('brand_id')->filter()->unique()->values()->all(),
            ];
        })->values();

        return response()->json([
            'jobOrders' => $formatted
        ]);
    }


    public function getList(Request $request)
    {
        abort_unless(ProductionAccessService::canListVouchers(), 403, 'You do not have permission to view Production Vouchers.');

        $query = ProductionVoucher::with([
            'jobOrder',
            'jobOrders.packingItems.companyLocation',
            'jobOrders.product',
            'location',
            'plant',
            'supervisor',
            'verifiedBy',
            'outputs.jobOrder'
        ]);

        // Only the vouchers of the user's plants (the super-admin sees all)
        ProductionAccessService::scopeVouchers($query);

        // Filter by verification status
        if (in_array($request->input('verify_status'), ['pending', 'verified'], true)) {
            $query->where('verify_status', $request->input('verify_status'));
        }

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('prod_no', 'like', '%' . $search . '%')
                    ->orWhereHas('jobOrder', function ($q) use ($search) {
                        $q->where('job_order_no', 'like', '%' . $search . '%')
                            ->orWhere('ref_no', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('location', function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('supervisor', function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by job order (check both old job_order_id and pivot table)
        if ($request->filled('job_order_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('job_order_id', $request->job_order_id)
                    ->orWhereHas('jobOrders', function ($q) use ($request) {
                        $q->where('job_orders.id', $request->job_order_id);
                    });
            });
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('prod_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('prod_date', '<=', $request->date_to);
        }

        // Filter by location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Apply sorting (default: latest production date first, then the newest voucher of that date)
        $latestFirst = function ($q) {
            $q->orderBy('prod_date', 'desc')->orderBy('prod_no', 'desc')->orderBy('id', 'desc');
        };

        if ($request->filled('sort')) {
            $sortField = $request->get('sort');
            $sortDirection = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

            if (in_array($sortField, ['id', 'created_at', 'prod_no', 'prod_date', 'status'])) {
                $query->orderBy($sortField, $sortDirection);
                if ($sortField !== 'id') {
                    $query->orderBy('id', 'desc');
                }
            } else {
                $latestFirst($query);
            }
        } else {
            $latestFirst($query);
        }

        // Paginate results
        $productionVouchers = $query->paginate(request('per_page', 25));

        // Calculate job order-wise allocated and produced quantities for each voucher
        foreach ($productionVouchers as $voucher) {
            $jobOrderData = [];
            $voucher->producedByJobOrder = []; // Initialize as empty array

            // Get all job orders for this voucher
            $jobOrders = $voucher->jobOrders->count() > 0 ? $voucher->jobOrders : collect([$voucher->jobOrder])->filter();

            // Get allocated quantities from packing items (only for this voucher's location)
            foreach ($jobOrders as $jobOrder) {
                if (!$jobOrder)
                    continue;

                $allocatedQty = 0;
                // Only count packing items for this voucher's location
                foreach ($jobOrder->packingItems as $packingItem) {
                    if ($packingItem->company_location_id == $voucher->location_id) {
                        $allocatedQty += $packingItem->total_kgs ?? 0;
                    }
                }

                $jobOrderData[$jobOrder->id] = [
                    'job_order_no' => $jobOrder->job_order_no,
                    'job_order_ref_no' => $jobOrder->ref_no ?? null,
                    'allocated_qty' => $allocatedQty,
                    'produced_qty' => 0
                ];
            }

            // Get produced quantities from production outputs (grouped by job order)
            foreach ($voucher->outputs as $output) {
                $targetJobOrderId = $output->job_order_id;
                if (!$targetJobOrderId && count($jobOrderData) === 1) {
                    $targetJobOrderId = array_key_first($jobOrderData);
                }
                if ($targetJobOrderId && isset($jobOrderData[$targetJobOrderId])) {
                    $jobOrderData[$targetJobOrderId]['produced_qty'] += $output->qty ?? 0;
                }
            }

            // Calculate remaining for each job order
            foreach ($jobOrderData as &$data) {
                $data['remaining_qty'] = $data['allocated_qty'] - $data['produced_qty'];
            }

            $voucher->producedByJobOrder = $jobOrderData;
        }

        // Get job orders for filter dropdown
        $jobOrders = JobOrder::where('status', 1)
            ->orderBy('job_order_no', 'desc')
            ->get();

        // Return view with data
        return view('management.production.production_voucher.getList', compact(
            'productionVouchers',
            'jobOrders'
        ));
    }

    /**
     * RM QC rows of the selected job orders, for filling Production Inputs:
     * product, sub location (input location) and the QC's suggested quantity.
     */
    public function rmQcInputs(Request $request)
    {
        $jobOrderIds = array_values(array_filter(array_map('intval', (array) $request->input('job_order_ids', []))));
        if (empty($jobOrderIds)) {
            return response()->json(['items' => []]);
        }

        $items = DB::table('job_order_raw_material_qc_items as i')
            ->join('job_order_raw_material_qcs as q', 'q.id', '=', 'i.job_order_rm_qc_id')
            ->leftJoin('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin('job_orders as jo', 'jo.id', '=', 'q.job_order_id')
            ->whereIn('q.job_order_id', $jobOrderIds)
            ->whereNull('q.deleted_at')
            ->whereNotNull('i.product_id')
            ->orderBy('q.job_order_id')->orderBy('i.id')
            ->get([
                'i.product_id', 'p.name as product_name', 'i.arrival_sub_location_id as location_id',
                'i.suggested_quantity as qty', 'q.qc_no', 'jo.job_order_no',
            ]);

        return response()->json(['items' => $items]);
    }
    public function create()
    {
        abort_unless(ProductionAccessService::canCreateVoucher(), 403, 'You do not have permission to create Production Vouchers.');

        $companyLocations = CompanyLocation::where('status', 'active')->get();
        $products = Product::where('status', 1)->get();
        $byheadsproducts = Product::where('status', 1)->where('parent_id', null)->get();
        $sublocations = ArrivalSubLocation::with('arrivalLocation')->get();
        $breakdownTypes = PlantBreakdownType::where('status', 'active')->get();
        $jobOrders = collect();

        $headJobOrders = collect();
        $b2JobOrders = collect();
        $byJobOrders = collect();

        return view('management.production.production_voucher.create', compact(
            'companyLocations',
            'products',
            'byheadsproducts',
            'sublocations',
            'breakdownTypes',
            'jobOrders',
            'headJobOrders',
            'b2JobOrders',
            'byJobOrders'
        ));
    }

    public function getHeadProducts()
    {
        // dd('ddd');
        $headProducts = Product::where('status', 1)->where('parent_id', null)->get();
        return view('management.production.production_voucher.partials.head_products_table', compact(
            'headProducts'
        ));
    }

    public function getJobOrdersByLocation(Request $request)
    {
        $locationId = $request->location_id;
        $productId = $request->product_id; // Selected Head Product
        $byProductId = $request->by_product_id;

        $user = auth()->user();
        $companyId = $request->company_id ?? auth()->user()->company_id ?? 1;

        // If location or head product is not selected, do not load job orders
        if (!$locationId || !$productId) {
            return response()->json([
                'jobOrders' => [],
                'headJobOrders' => [],
                'b2JobOrders' => [],
                'byJobOrders' => [],
            ]);
        }

        // 1. Fetch available active job orders strictly for the selected location
        $query = JobOrder::with(['product', 'packingItems'])
            ->where('company_id', $companyId)
            ->whereIn('status', [1, 'active'])
            ->where(function ($sub) use ($locationId) {
                $sub->where('company_location_id', $locationId)
                    ->orWhereHas('packingItems', function ($pi) use ($locationId) {
                        $pi->where('company_location_id', $locationId);
                    });
            })
            ->when($user && $user->user_type !== 'super-admin' && $user->company_location_id, function ($q) use ($user) {
                return $q->where(function ($sub) use ($user) {
                    $sub->where('company_location_id', $user->company_location_id)
                        ->orWhereHas('packingItems', function ($pi) use ($user) {
                            $pi->where('company_location_id', $user->company_location_id);
                        });
                });
            });

        $allJobOrders = $query->orderByDesc('job_order_date')->orderByDesc('id')->get(); // latest first

        // 2. Resolve family products for the selected Head Product
        $product = $productId ? Product::find($productId) : null;
        $parentId = $product ? ($product->parent_id ?: $product->id) : null;

        $familyProducts = collect();
        if ($parentId) {
            $familyProducts = Product::where('id', $parentId)
                ->orWhere('parent_id', $parentId)
                ->get();
        } elseif ($product) {
            $familyProducts = collect([$product]);
        }

        // Child products: under parent_id and not the selected product itself (Head only)
        $childProductIds = $familyProducts->filter(function ($p) use ($parentId, $productId) {
            return $p->parent_id == $parentId && $p->id != $productId && !in_array($p->product_category_flags, ['b2', 'by']);
        })->pluck('id')->toArray();

        // Parent product (Head only)
        $parentProduct = ($parentId && $parentId != $productId) ? Product::find($parentId) : null;
        $parentProductId = ($parentProduct && !in_array($parentProduct->product_category_flags, ['b2', 'by'])) ? (int)$parentId : null;

        // Allowed Head Product IDs: strictly selected product, child products, and parent product
        $allowedHeadProductIds = array_unique(array_filter(array_merge(
            $productId ? [(int)$productId] : [],
            $childProductIds,
            $parentProductId ? [$parentProductId] : []
        )));

        // B2 product IDs belonging to this family
        $b2FamilyProductIds = $familyProducts->filter(function ($p) {
            return $p->product_category_flags === 'b2';
        })->pluck('id')->toArray();

        // By product IDs belonging to this family
        $byFamilyProductIds = $familyProducts->filter(function ($p) {
            return $p->product_category_flags === 'by';
        })->pluck('id')->toArray();

        if ($byProductId) {
            $byProd = Product::find($byProductId);
            if ($byProd) {
                $byParentId = $byProd->parent_id ?: $byProd->id;
                $extraBy = Product::where(function($q) use ($byParentId) {
                    $q->where('id', $byParentId)->orWhere('parent_id', $byParentId);
                })->where('product_category_flags', 'by')->pluck('id')->toArray();
                $byFamilyProductIds = array_unique(array_merge($byFamilyProductIds, $extraBy, [(int)$byProductId]));
            }
        }

        // Helper to format each job order with product-wise text
        $formatJo = function ($jo) {
            $pName = $jo->product->name ?? '';
            $refText = $jo->ref_no ? ' (' . $jo->ref_no . ')' : '';
            $prodText = $pName ? ' - ' . $pName : '';
            return [
                'id' => $jo->id,
                'job_order_no' => $jo->job_order_no,
                'ref_no' => $jo->ref_no,
                'product_name' => $pName,
                'product_id' => $jo->product_id,
                'display_text' => $jo->job_order_no . $refText . $prodText
            ];
        };

        $headJOs = collect();
        $b2JOs = collect();
        $byJOs = collect();

        if ($productId) {
            // 3. Head Job Orders: STRICTLY for the selected Head Product and its child/parent
            $headJOs = $allJobOrders->filter(function ($jo) use ($allowedHeadProductIds) {
                return in_array($jo->product_id, $allowedHeadProductIds);
            })->sortBy(function ($jo) use ($productId, $childProductIds, $parentProductId) {
                if ($jo->product_id == $productId) return 1; // firstly: this selected product
                if (in_array($jo->product_id, $childProductIds)) return 2; // then child products
                if ($parentProductId && $jo->product_id == $parentProductId) return 3; // then parent product
                return 4;
            })->values();

            // 4. B2 Job Orders: STRICTLY for B2 products of this family
            $b2JOs = $allJobOrders->filter(function ($jo) use ($b2FamilyProductIds) {
                return in_array($jo->product_id, $b2FamilyProductIds);
            })->values();

            // 5. BY Job Orders: STRICTLY for BY products of this family (or selected by_product_id)
            $byJOs = $allJobOrders->filter(function ($jo) use ($byFamilyProductIds) {
                return in_array($jo->product_id, $byFamilyProductIds);
            })->values();
        }

        return response()->json([
            'jobOrders' => $allJobOrders->map($formatJo)->values(),
            'headJobOrders' => $headJOs->map($formatJo)->values(),
            'b2JobOrders' => $b2JOs->map($formatJo)->values(),
            'byJobOrders' => $byJOs->map($formatJo)->values(),
        ]);
    }

    public function getPackingItemsByJobOrder(Request $request)
    {
        $jobOrderIds = $request->job_order_ids; // Array of job order IDs
        $locationId = $request->location_id;

        if (!$jobOrderIds || !$locationId) {
            return response()->json(['packingItems' => []]);
        }

        $packingItems = \App\Models\Production\JobOrder\JobOrderPackingItem::with([
            'jobOrder',
            'bagProduct',
            'bagCondition',
            'companyLocation',
            'brand',
            'jobOrder.product'
        ])
            ->whereIn('job_order_id', is_array($jobOrderIds) ? $jobOrderIds : [$jobOrderIds])
            ->where('company_location_id', $locationId)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'job_order_no' => $item->jobOrder->job_order_no ?? 'N/A',
                    'product_name' => $item->jobOrder->product->name ?? 'N/A',
                    'bag_type' => $item->bagType->name ?? 'N/A',
                    'bag_condition' => $item->bagCondition->name ?? 'N/A',
                    'bag_size' => $item->bag_size,
                    'no_of_bags' => $item->no_of_bags,
                    'total_bags' => $item->total_bags,
                    'total_kgs' => $item->total_kgs,
                    'metric_tons' => $item->metric_tons,
                    'brand' => $item->brand->name ?? 'N/A',
                    'delivery_date' => $item->delivery_date ? $item->delivery_date->format('Y-m-d') : null,
                ];
            });

        return response()->json(['packingItems' => $packingItems]);
    }

    public function getPackingItemsWithProduced(Request $request)
    {
        $jobOrderIds = $request->job_order_ids; // Array of job order IDs
        $locationId = $request->location_id;
        $currentProductionVoucherId = $request->current_production_voucher_id ?? null;

        if (!$jobOrderIds || !$locationId) {
            return view('management.production.production_voucher.partials.packing_items_table', [
                'packingItems' => [],
                'producedByJobOrder' => [],
                'producedDetailsByJobOrder' => [],
                'locationId' => $locationId ?? null,
                'currentProductionVoucherId' => $currentProductionVoucherId
            ]);
        }

        // Get packing items
        $packingItems = \App\Models\Production\JobOrder\JobOrderPackingItem::with([
            'jobOrder',
            // 'bagType',
            'bagCondition',
            'companyLocation',
            'brand',
            'jobOrder.product'
        ])
            ->whereIn('job_order_id', is_array($jobOrderIds) ? $jobOrderIds : [$jobOrderIds])
            ->where('company_location_id', $locationId)
            ->get();

        // Get production outputs with details for each job order (location-wise)
        $producedByJobOrder = [];
        $producedDetailsByJobOrder = [];

        foreach ($jobOrderIds as $jobOrderId) {
            $outputs = \App\Models\Production\ProductionOutput::with([
                'productionVoucher',
                'productionVoucher.location',
                'storageLocation',
                'storageLocation.arrivalLocation',
                'product',
                'brand'
            ])
                ->where(function ($q) use ($jobOrderId, $jobOrderIds) {
                    $q->where('job_order_id', $jobOrderId);
                    if (count($jobOrderIds) === 1) {
                        $q->orWhereNull('job_order_id');
                    }
                })
                ->whereHas('productionVoucher', function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                })
                ->get();

            $producedQty = $outputs->sum('qty');
            $producedByJobOrder[$jobOrderId] = $producedQty ?? 0;
            $producedDetailsByJobOrder[$jobOrderId] = $outputs;
        }

        return view('management.production.production_voucher.partials.packing_items_table', [
            'packingItems' => $packingItems,
            'producedByJobOrder' => $producedByJobOrder,
            'producedDetailsByJobOrder' => $producedDetailsByJobOrder,
            'locationId' => $locationId,
            'currentProductionVoucherId' => $currentProductionVoucherId
        ]);
    }

    public function getBrandsByJobOrders(Request $request)
    {
        $jobOrderIds = $request->job_order_ids; // Array of job order IDs

        // if (!$jobOrderIds || (is_array($jobOrderIds) && count($jobOrderIds) == 0)) {
        //     return response()->json(['brands' => []]);
        // }



        $brandIds = \App\Models\Production\JobOrder\JobOrderPackingItem::
            when($jobOrderIds != null, function ($query) use ($jobOrderIds) {
                $query->whereIn('job_order_id', is_array($jobOrderIds) ? $jobOrderIds : [$jobOrderIds]);
            })
            ->whereNotNull('brand_id')
            ->where('company_location_id', $request->location_id)
            ->distinct()
            ->pluck('brand_id')
            ->toArray();

        $brands = Brands::where('status', 1)
            ->whereIn('id', $brandIds)
            ->orderBy('name')
            ->get()
            ->map(function ($brand) {
                return [
                    'id' => $brand->id,
                    'name' => $brand->name
                ];
            });

        return response()->json(['brands' => $brands]);
    }

    public function getCommoditiesByLocation(Request $request)
    {
        $commodities = getFinishGoodProducts()->map(function ($product) {
            $parentProduct = $product->parent ?: $product;
            $isB2 = $product->product_category_flags === 'b2';
            $pName = $product->name ?? '';
            $displayName = $pName . ($isB2 && !str_contains($pName, '(B2)') ? ' (B2)' : '');
            return [
                'id' => $product->id,
                'name' => $displayName,
                'product_category_flags' => $product->product_category_flags,
                'parent_id' => $parentProduct->id,
                'parent_name' => $parentProduct->name,
            ];
        })->values();

        return response()->json(['commodities' => $commodities]);
    }

    public function getParentProduct(Request $request)
    {
        $productId = $request->product_id;
        if (!$productId) {
            return response()->json(['parent_id' => null, 'parent_name' => null]);
        }

        $product = Product::with('parent')->find($productId);
        if (!$product) {
            return response()->json(['parent_id' => null, 'parent_name' => null]);
        }

        $parentProduct = $product->parent ?: $product;

        return response()->json([
            'product_id' => $product->id,
            'parent_id' => $parentProduct->id,
            'parent_name' => $parentProduct->name,
        ]);
    }

    public function getPlantsByLocation(Request $request)
    {
        $locationId = $request->subLocationId;

        if (!$locationId) {
            return response()->json(['plants' => []]);
        }

        $user = auth()->user();

        $plants = Plant::where('arrival_location_id', $locationId)
            ->where('status', 'active')
            ->when($user->user_type !== 'super-admin', function ($query) use ($user) {
                return $query->where('company_id', $user->company_id);
            })
            ->get()
            ->map(function ($plant) {
                return [
                    'id' => $plant->id,
                    'name' => $plant->name,
                    'production_labour_charges_per_kg' => $plant->production_labour_charges_per_kg
                ];
            });

        return response()->json(['plants' => $plants]);
    }
    public function getSublocationsByLocation(Request $request)
    {
        $locationId = $request->location_id;

        if (!$locationId) {
            return response()->json(['sublocations' => []]);
        }

        $user = auth()->user();

        $sublocations = ArrivalLocation::where('company_location_id', $locationId)
            ->where('status', 'active')
            ->when($user->user_type !== 'super-admin', function ($query) use ($user) {
                return $query->where('company_id', $user->company_id);
            })
            ->get()
            ->map(function ($sublocation) {
                return [
                    'id' => $sublocation->id,
                    'name' => $sublocation->name
                ];
            });

        return response()->json(['sublocations' => $sublocations]);
    }

    public function getHeadProductsByCommodity(Request $request)
    {
        $commodityId = $request->commodity_id;

        if (!$commodityId) {
            return response()->json(['headProducts' => []]);
        }

        $commodity = Product::find($commodityId);

        if (!$commodity) {
            return response()->json(['headProducts' => []]);
        }

        // Filter products based on parent_id logic (same as output form)
        $productsQuery = Product::where('status', 1);

        if ($commodity->parent_id) {
            // Commodity has a parent - show all products with same parent_id (including commodity if it's a child)
            $productsQuery->where(function ($q) use ($commodity) {
                $q->where('parent_id', $commodity->parent_id)
                    ->orWhere('id', $commodity->parent_id); // Include parent itself
            });
        } else {
            // Commodity is itself a parent (parent_id is null) - show all its children + itself
            $productsQuery->where(function ($q) use ($commodityId) {
                $q->where('parent_id', $commodityId)
                    ->orWhere('id', $commodityId); // Include commodity itself
            });
        }

        $headProducts = $productsQuery->orderByRaw("
            CASE 
                WHEN product_category_flags = 'head' THEN 1
                WHEN product_category_flags = 'b2' THEN 2
                ELSE 3
            END
        ")->orderBy('name')->get()->map(function ($product) {
            $isB2 = $product->product_category_flags === 'b2';
            $pName = $product->name ?? '';
            return [
                'id' => $product->id,
                'name' => $pName . ($isB2 && !str_contains($pName, '(B2)') ? ' (B2)' : '')
            ];
        });

        return response()->json(['headProducts' => $headProducts]);
    }

    public function getMachinesByPlant(Request $request)
    {
        $plantId = $request->plant_id;
        $date = $request->date;
        $voucherId = $request->production_voucher_id;
        $locationId = $request->location_id;
        $subLocationId = $request->sub_location_id;

        if (!$plantId) {
            return response()->json(['machines' => [], 'machine_plan_setting' => null, 'has_machines' => false]);
        }

        $plant = Plant::with(['arrivalLocation', 'companyLocation'])->find($plantId);
        $plantName = $plant ? $plant->name : 'selected plant';

        if (!$locationId && $plant) {
            $locationId = $plant->company_location_id;
        }
        if (!$subLocationId && $plant) {
            $subLocationId = $plant->arrival_location_id;
        }

        // 1. Check if machines exist for this plant and location
        $machineQuery = \App\Models\Master\ProductionMachine::where('plant_id', $plantId);
        if ($locationId) {
            $machineQuery->where(function ($q) use ($locationId) {
                $q->where('company_location_id', $locationId)->orWhereNull('company_location_id');
            });
        }
        if ($subLocationId) {
            $machineQuery->where(function ($q) use ($subLocationId) {
                $q->where('arrival_location_id', $subLocationId)->orWhereNull('arrival_location_id');
            });
        }

        $totalMachinesCount = (clone $machineQuery)->count();
        $allMachines = (clone $machineQuery)->where('status', 'active')->get();

        if ($totalMachinesCount === 0) {
            return response()->json([
                'success' => false,
                'has_machines' => false,
                'machines' => [],
                'machine_plan_setting' => null,
                'message' => "No Production Machine exists on selected plant '{$plantName}'. Please create at least one Production Machine for this plant first."
            ]);
        }

        if ($allMachines->isEmpty()) {
            return response()->json([
                'success' => false,
                'has_machines' => false,
                'machines' => [],
                'machine_plan_setting' => null,
                'message' => "All Production Machines for '{$plantName}' are inactive. At least one active machine is required."
            ]);
        }

        // Check if voucher exists and has saved machine times
        $productionVoucher = null;
        if ($voucherId) {
            $productionVoucher = ProductionVoucher::with(['productionMachines', 'productionVoucherMachineTimes.breakdowns'])->find($voucherId);
        }

        $isVoucherCurrentPlant = $productionVoucher && $productionVoucher->plant_id == $plantId;
        $savedMachineIds = $isVoucherCurrentPlant ? $productionVoucher->productionMachines->pluck('id')->toArray() : [];
        $voucherMachineTimes = $isVoucherCurrentPlant ? $productionVoucher->productionVoucherMachineTimes->groupBy('production_machine_id') : collect([]);

        // 2. The day's Machine Plan this voucher is for (a plant can have several plans, one voucher each)
        $choice = app(\App\Services\Production\Milling\ProductionDayPlanService::class)->planChoiceForVoucher(
            (int) $plantId,
            $date,
            $request->filled('machine_plan_setting_id') ? (int) $request->machine_plan_setting_id : null,
            $voucherId ? (int) $voucherId : null
        );
        $machinePlanSetting = $choice['plan'];
        $availablePlans = $choice['plans']->filter(
            fn ($p) => \App\Services\Production\Milling\ProductionDayPlanService::planIsAvailable($p, $voucherId ? (int) $voucherId : null)
        )->values();

        // Several open plans and none picked yet: start with the first, the form lets the user pick another
        if (!$machinePlanSetting && !$request->filled('machine_plan_setting_id') && $availablePlans->isNotEmpty()) {
            $machinePlanSetting = $availablePlans->first();
        }
        if (!$machinePlanSetting && $isVoucherCurrentPlant) {
            $machinePlanSetting = \App\Models\Production\MachinePlanSetting::with(['items.breakdowns'])
                ->where('production_voucher_id', $productionVoucher->id)
                ->first();
        }

        // Moved to another plan of the day: show that plan's times, not this voucher's old ones
        if ($machinePlanSetting && $productionVoucher && $machinePlanSetting->production_voucher_id
            && $machinePlanSetting->production_voucher_id != $productionVoucher->id) {
            $isVoucherCurrentPlant = false;
            $savedMachineIds = [];
            $voucherMachineTimes = collect([]);
        }

        // Validate Machine Plan Setting existence and having at least one machine record
        $hasVoucherSavedTimes = $isVoucherCurrentPlant && $voucherMachineTimes->isNotEmpty();
        if (!$hasVoucherSavedTimes) {
            $formattedDate = $date ? \Carbon\Carbon::parse($date)->format('d-m-Y') : 'the selected date';

            if (!$machinePlanSetting) {
                return response()->json([
                    'success' => false,
                    'has_machines' => false,
                    'machines' => [],
                    'machine_plan_setting' => null,
                    'message' => $choice['error'] ?? "No Machine Plan Setting record found for plant '{$plantName}' on {$formattedDate}. Please create a Machine Plan Setting for this plant and date first."
                ]);
            }

            if (!$machinePlanSetting->items || $machinePlanSetting->items->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'has_machines' => false,
                    'machines' => [],
                    'machine_plan_setting' => null,
                    'message' => "Machine Plan Setting for plant '{$plantName}' on {$formattedDate} has no machine records. Please configure at least one machine in Machine Plan Setting."
                ]);
            }
        }

        $machines = [];
        foreach ($allMachines as $machine) {
            $hasVoucherTimes = isset($voucherMachineTimes[$machine->id]) && $voucherMachineTimes[$machine->id]->isNotEmpty();

            $planItems = collect([]);
            if ($machinePlanSetting && $machinePlanSetting->items) {
                $planItems = $machinePlanSetting->items->where('production_machine_id', $machine->id);
            }
            $firstPlanItem = $planItems->first();

            // is_enabled logic
            if ($productionVoucher && count($savedMachineIds) > 0) {
                $isEnabled = in_array($machine->id, $savedMachineIds);
            } elseif ($firstPlanItem) {
                $isEnabled = (bool)$firstPlanItem->is_enabled;
            } else {
                $isEnabled = false;
            }

            $slots = [];
            if ($hasVoucherTimes) {
                $uniqueVoucherTimes = $voucherMachineTimes[$machine->id]->unique(function ($item) {
                    return ($item->start_time ? substr($item->start_time, 0, 5) : '') . '_' . ($item->end_time ? substr($item->end_time, 0, 5) : '');
                });

                foreach ($uniqueVoucherTimes as $vTime) {
                    $bList = [];
                    if ($vTime->breakdowns && $vTime->breakdowns->isNotEmpty()) {
                        foreach ($vTime->breakdowns as $bd) {
                            $bList[] = [
                                'id' => $bd->id,
                                'from' => $bd->from ? substr($bd->from, 0, 5) : '',
                                'to' => $bd->to ? substr($bd->to, 0, 5) : '',
                                'hours' => $bd->hours,
                                'remarks' => $bd->remarks ?? '',
                                'breakdown_type_id' => $bd->breakdown_type_id,
                            ];
                        }
                    }
                    $slots[] = [
                        'start_time' => $vTime->start_time ? substr($vTime->start_time, 0, 5) : '',
                        'end_time' => $vTime->end_time ? substr($vTime->end_time, 0, 5) : '',
                        'hours' => $vTime->hours,
                        'breakdowns' => $bList,
                    ];
                }
            } elseif ($planItems->isNotEmpty()) {
                $uniquePlanItems = $planItems->unique(function ($item) {
                    return ($item->start_time ? substr($item->start_time, 0, 5) : '') . '_' . ($item->end_time ? substr($item->end_time, 0, 5) : '');
                });

                foreach ($uniquePlanItems as $pItem) {
                    $bList = [];
                    if ($pItem->breakdowns && $pItem->breakdowns->isNotEmpty()) {
                        foreach ($pItem->breakdowns as $bd) {
                            $bList[] = [
                                'id' => $bd->id,
                                'from' => $bd->from ? substr($bd->from, 0, 5) : '',
                                'to' => $bd->to ? substr($bd->to, 0, 5) : '',
                                'hours' => $bd->hours,
                                'remarks' => $bd->remarks ?? '',
                                'breakdown_type_id' => $bd->breakdown_type_id,
                            ];
                        }
                    }

                    $slots[] = [
                        'start_time' => $pItem->start_time ? substr($pItem->start_time, 0, 5) : '',
                        'end_time' => $pItem->end_time ? substr($pItem->end_time, 0, 5) : '',
                        'hours' => $pItem->hours,
                        'breakdowns' => $bList,
                    ];
                }
            } else {
                $slots[] = [
                    'start_time' => '',
                    'end_time' => '',
                    'hours' => null,
                    'breakdowns' => [],
                ];
            }

            $mObj = [
                'id' => $machine->id,
                'name' => $machine->name,
                'is_enabled' => $isEnabled,
                'start_time' => $slots[0]['start_time'] ?? '',
                'end_time' => $slots[0]['end_time'] ?? '',
                'hours' => $slots[0]['hours'] ?? null,
                'time_slots' => $slots,
            ];

            $machines[] = $mObj;
        }

        return response()->json([
            'success' => true,
            'has_machines' => true,
            'machines' => $machines,
            'machine_plan_setting' => $machinePlanSetting ? [
                'id' => $machinePlanSetting->id,
                'date' => $machinePlanSetting->date ? $machinePlanSetting->date->format('d-m-Y') : null,
                'remarks' => $machinePlanSetting->remarks,
            ] : null,
            // The day's plans for the plan picker; completed ones belong to other vouchers
            'plans' => \App\Services\Production\Milling\ProductionDayPlanService::planOptions($choice['plans'], $voucherId ? (int) $voucherId : null),
        ]);
    }

    public function store(ProductionVoucherRequest $request)
    {
        if (!ProductionAccessService::canCreateVoucher()) {
            return response()->json(['error' => 'You do not have permission to create Production Vouchers.'], 403);
        }

        DB::beginTransaction();

        try {
            $uniqueProdNo = self::generateUniqueNumber($request->prod_date, $request->location_id);

            // Extract single values for main production voucher fields
            $productionVoucherData = [
                'prod_date' => $request->input('prod_date'),
                'location_id' => $request->input('location_id'), // Single value from main form
                'product_id' => $request->input('product_id'), // Single value from main form
                'plant_id' => $request->input('plant_id'),
                'by_product_id' => $request->input('by_product_id'),
                'remarks' => $request->input('remarks'),
                'sub_location_id' => $request->input('sub_location_id'),
                'net_total_input' => $request->input('net_total_input'),
                'net_total_output' => $request->input('net_total_output'),
                'produced_qty_kg' => (float)$request->input('net_total_output', 0),
                'labour_charges_per_kg' => $request->input('labour_charges_per_kg'),
                'total_labour_charges' => $request->input('total_labour_charges'),
                'labour_deduction' => $request->input('labour_deduction') ?? 0,
                'labour_deduction_remarks' => $request->input('labour_deduction_remarks'),
                'labour_net_amount' => $request->input('labour_net_amount'),
                // 'status' => 'active',
            ];
            // Approval starts later: after verification, Quality Check and Utility Report
            // (ProductionVoucherApprovalService); the ledger is posted below, on save
            $productionVoucherData['am_approval_status'] = ProductionVoucher::APPROVAL_AWAITING;
            $productionVoucherData['am_change_made'] = 1;

            // Handle multiple job orders - store first one in job_order_id for backward compatibility
            $jobOrderIds = is_array($request->job_order_id)
                ? array_values(array_filter($request->job_order_id, fn($v) => !empty($v)))
                : ($request->job_order_id ? [$request->job_order_id] : []);
            $productionVoucherData['job_order_id'] = !empty($jobOrderIds) ? $jobOrderIds[0] : null;

            $productionVoucherData['company_id'] = auth()->user()->company_id ?? $request->company_id;
            $productionVoucherData['prod_no'] = $uniqueProdNo;
            $productionVoucherData['user_id'] = auth()->user()->id;
            $productionVoucherData['supervisor_id'] = auth()->user()->id;
            $productionVoucherData['status'] = 'active';

            $productionVoucher = ProductionVoucher::create($productionVoucherData);

            // Sync job orders to pivot table
            if (!empty($jobOrderIds)) {
                $productionVoucher->jobOrders()->sync($jobOrderIds);
            }

            // The picked plan of this plant and date (it has no voucher of its own yet); the request
            // already validated this choice (ProductionVoucherRequest::planChoice)
            $choicePlan = $request->planChoice()['plan'];
            $planSetting = $choicePlan;
            if ($planSetting) {
                app(\App\Services\Production\Milling\ProductionDayPlanService::class)->attachVoucherToPlan($productionVoucher, $planSetting);
            }

            // Job orders picked on the plan's machine cards, kept when the rows are re-created below
            $planMachineJobOrders = [];

            // No machine inputs on the form: the voucher's machines are its plan's ON machines
            if (!$request->has('production_machine_id') && $planSetting) {
                $productionVoucher->productionMachines()->sync(
                    $planSetting->items()->where('is_enabled', true)->pluck('production_machine_id')->unique()->values()->all()
                );
            }

            // Sync production machines
            if ($request->has('production_machine_id')) {
                $productionVoucher->productionMachines()->sync($request->production_machine_id);

                // If a machine plan setting already exists, delete any existing times for it so we don't duplicate
                if ($planSetting) {
                    $planSettingTimeIds = \App\Models\Production\ProductionVoucherMachineTime::where('machine_plan_setting_id', $planSetting->id)->pluck('id');
                    $planMachineJobOrders = $this->machineJobOrdersOf($planSettingTimeIds);
                    if ($planSettingTimeIds->isNotEmpty()) {
                        \App\Models\Production\MachineTimeBreakdown::whereIn('production_voucher_machine_time_id', $planSettingTimeIds)->delete();
                        \App\Models\Production\ProductionVoucherMachineTime::whereIn('id', $planSettingTimeIds)->delete();
                    }
                }

                // Save Machine Timings
                if ($request->has('machine_start_time') && is_array($request->machine_start_time)) {
                    foreach ($request->machine_start_time as $machineId => $startTimes) {
                        $endTimes = $request->machine_end_time[$machineId] ?? [];
                        
                        foreach ($startTimes as $index => $startTime) {
                            $endTime = $endTimes[$index] ?? null;
                            if ($startTime || $endTime) {
                                $durationMinutes = 0;
                                $hours = 0;
                                if ($startTime && $endTime) {
                                    $start = \Carbon\Carbon::parse($startTime);
                                    $end = \Carbon\Carbon::parse($endTime);
                                    if ($end->lt($start)) {
                                        $end->addDay();
                                    }
                                    $durationMinutes = $start->diffInMinutes($end);
                                    $hours = round($durationMinutes / 60, 2);
                                }

                                $machineTime = \App\Models\Production\ProductionVoucherMachineTime::create([
                                    'company_id' => $productionVoucher->company_id,
                                    'machine_plan_setting_id' => $planSetting ? $planSetting->id : null,
                                    'production_voucher_id' => $productionVoucher->id,
                                    'production_machine_id' => $machineId,
                                    'start_time' => $startTime ?: null,
                                    'end_time' => $endTime ?: null,
                                    'duration_minutes' => $durationMinutes,
                                    'hours' => $hours,
                                    'is_enabled' => in_array($machineId, $request->production_machine_id ?? []),
                                ] + ($planMachineJobOrders[$machineId] ?? []));

                                // Save child breakdowns for this slot
                                $slotBreakdownFroms = $request->input("slot_breakdown_from.{$machineId}.{$index}", []);
                                $slotBreakdownTos = $request->input("slot_breakdown_to.{$machineId}.{$index}", []);
                                $slotBreakdownHours = $request->input("slot_breakdown_hours.{$machineId}.{$index}", []);
                                $slotBreakdownRemarks = $request->input("slot_breakdown_remarks.{$machineId}.{$index}", []);
                                $slotBreakdownTypes = $request->input("slot_breakdown_type.{$machineId}.{$index}", []);

                                if (is_array($slotBreakdownFroms) && !empty($slotBreakdownFroms)) {
                                    foreach ($slotBreakdownFroms as $bIdx => $bFrom) {
                                        $bTo = !empty($slotBreakdownTos[$bIdx]) ? $slotBreakdownTos[$bIdx] : null;
                                        $bHours = !empty($slotBreakdownHours[$bIdx]) ? $slotBreakdownHours[$bIdx] : null;

                                        if (!empty($bFrom)) {
                                            if (!empty($bFrom) && !empty($bTo) && empty($bHours)) {
                                                $fTime = \Carbon\Carbon::parse($bFrom);
                                                $tTime = \Carbon\Carbon::parse($bTo);
                                                if ($tTime->lt($fTime)) {
                                                    $tTime->addDay();
                                                }
                                                $bHours = round($fTime->diffInMinutes($tTime) / 60, 2);
                                            }

                                            \App\Models\Production\MachineTimeBreakdown::create([
                                                'company_id' => $productionVoucher->company_id,
                                                'production_voucher_machine_time_id' => $machineTime->id,
                                                'from' => $bFrom,
                                                'to' => $bTo,
                                                'hours' => $bHours,
                                                'remarks' => $slotBreakdownRemarks[$bIdx] ?? null,
                                                'breakdown_type_id' => ($slotBreakdownTypes[$bIdx] ?? null) ?: null,
                                            ]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Save Production Inputs
            // Production inputs use input_product_id[] and input_location_id[] to avoid conflict with main form fields
            $inputProductIds = $request->input('input_product_id', []);
            if (is_array($inputProductIds) && !empty($inputProductIds)) {
                $inputLocationIds = $request->input('input_location_id', []);
                $inputQtys = $request->input('input_qty', []);
                $inputRates = $request->input('input_rate', []);
                $inputRemarks = $request->input('input_remarks', []);

                foreach ($inputProductIds as $index => $productId) {
                    if (!empty($productId) && !empty($inputLocationIds[$index]) && !empty($inputQtys[$index])) {
                        $costingService = app(\App\Services\Production\Milling\ProductionCostingService::class);
                        $inRate = isset($inputRates[$index]) && (float)$inputRates[$index] > 0
                            ? (float)$inputRates[$index]
                            : (float)$costingService->getRawMaterialRateFromStock((int)$productId, (int)$productionVoucher->location_id);
                        $inQty = (float)$inputQtys[$index];
                        $inAmount = round($inQty * $inRate, 2);

                        ProductionInput::create([
                            'production_voucher_id' => $productionVoucher->id,
                            'product_id' => $productId,
                            'location_id' => $inputLocationIds[$index],
                            'qty' => $inQty,
                            'rate' => $inRate,
                            'amount' => $inAmount,
                            'remarks' => $inputRemarks[$index] ?? null,
                        ]);
                    }
                }
            }

            // Save Production Outputs (Head Products and By Products)
            // Now using output_ prefixed field names to differentiate from inputs
            if ($request->has('output_qty') && is_array($request->output_qty)) {
                $outputQtys = $request->output_qty;
                $outputProductIds = $request->input('output_product_id', []);
                $outputNoOfBags = $request->input('output_no_of_bags', []);
                $outputBagSizes = $request->input('output_bag_size', []);
                $outputActualBagSizes = $request->input('output_actual_bag_size', []); // JO's Packed in (KG), read-only on the form
                $outputAvgWeights = $request->input('output_avg_weight_per_bag', []);
                $outputStorageLocations = $request->input('output_arrival_sub_location_id', []);
                $outputBrandIds = $request->input('output_brand_id', []);
                $outputJobOrderIds = $request->input('output_job_order_id', []);
                $outputRemarks = $request->input('output_remarks', []);
                $job_order_packing_item_id = $request->input('job_order_packing_item_id', []);

                $totalProducedQty = 0;

                foreach ($outputQtys as $index => $qty) {
                    $actualQty = (!empty($qty) && (float)$qty > 0) ? (float)$qty : 0;
                    if ($actualQty <= 0 && !empty($outputNoOfBags[$index]) && !empty($outputBagSizes[$index])) {
                        $actualQty = (float)$outputNoOfBags[$index] * (float)$outputBagSizes[$index];
                    }

                    if ($actualQty > 0 && !empty($outputProductIds[$index])) {
                        // Get job_order_id for this row
                        $jobOrderIdForOutput = null;
                        if (!empty($outputJobOrderIds[$index])) {
                            if (is_array($outputJobOrderIds[$index])) {
                                $jobOrderIdForOutput = !empty($outputJobOrderIds[$index]) ? $outputJobOrderIds[$index][0] : null;
                            } else {
                                $jobOrderIdForOutput = $outputJobOrderIds[$index];
                            }
                        } else {
                            $jobOrderIdForOutput = null;
                        }

                        if (empty($jobOrderIdForOutput) && !empty($jobOrderIds) && count($jobOrderIds) === 1) {
                            $jobOrderIdForOutput = $jobOrderIds[0];
                        }

                        $totalProducedQty += $actualQty;

                        ProductionOutput::create([
                            'job_order_packing_item_id' => $job_order_packing_item_id[$index] ?? null,
                            'production_voucher_id' => $productionVoucher->id,
                            'job_order_id' => $jobOrderIdForOutput,
                            'product_id' => $outputProductIds[$index],
                            'qty' => $actualQty,
                            'no_of_bags' => !empty($outputNoOfBags[$index]) ? (int) $outputNoOfBags[$index] : null,
                            'bag_size' => !empty($outputBagSizes[$index]) ? $outputBagSizes[$index] : null,
                            'actual_bag_size' => isset($outputActualBagSizes[$index]) && is_numeric($outputActualBagSizes[$index]) ? $outputActualBagSizes[$index] : null,
                            'avg_weight_per_bag' => !empty($outputAvgWeights[$index]) ? $outputAvgWeights[$index] : null,
                            'arrival_sub_location_id' => !empty($outputStorageLocations[$index]) ? $outputStorageLocations[$index] : null,
                            'brand_id' => !empty($outputBrandIds[$index]) ? $outputBrandIds[$index] : null,
                            'remarks' => $outputRemarks[$index] ?? null,
                        ]);
                    }
                }

                $finalOutput = $totalProducedQty > 0 ? $totalProducedQty : (float)$request->input('net_total_output', 0);
                $productionVoucher->update([
                    'produced_qty_kg' => $finalOutput,
                    'net_total_output' => $finalOutput,
                ]);
            } else if ($request->filled('net_total_output')) {
                $finalOutput = (float)$request->input('net_total_output', 0);
                $productionVoucher->update([
                    'produced_qty_kg' => $finalOutput,
                    'net_total_output' => $finalOutput,
                ]);
            }

            // Save Overall Plant Breakdown if provided
            if ($request->filled('breakdown_type_id') && is_array($request->breakdown_type_id)) {
                $hasBreakdownItems = false;
                foreach ($request->breakdown_type_id as $index => $breakdownTypeId) {
                    if (!empty($breakdownTypeId) && !empty($request->from[$index])) {
                        $hasBreakdownItems = true;
                        break;
                    }
                }

                if ($hasBreakdownItems) {
                    // One plant breakdown per plant and day, shared by the day's vouchers
                    $plantBreakdown = PlantBreakdown::firstOrCreate(
                        [
                            'company_id' => $productionVoucher->company_id,
                            'date' => $productionVoucher->prod_date,
                            'plant_id' => $productionVoucher->plant_id,
                        ],
                        [
                            'production_voucher_id' => $productionVoucher->id,
                            'user_id' => auth()->user()->id,
                        ]
                    );

                    $plantBreakdown->items()->delete();

                    foreach ($request->breakdown_type_id as $index => $breakdownTypeId) {
                        if (!empty($breakdownTypeId) && !empty($request->from[$index])) {
                            $fromVal = $request->from[$index];
                            $toVal = !empty($request->to[$index]) ? $request->to[$index] : null;
                            $hoursVal = !empty($request->hours[$index]) ? $request->hours[$index] : null;

                            if (!empty($fromVal) && !empty($toVal) && empty($hoursVal)) {
                                $fromTime = \Carbon\Carbon::parse($fromVal);
                                $toTime = \Carbon\Carbon::parse($toVal);
                                if ($toTime->lt($fromTime)) {
                                    $toTime->addDay();
                                }
                                $hoursVal = round($fromTime->diffInMinutes($toTime) / 60, 2);
                            }

                            PlantBreakdownItem::create([
                                'company_id' => $productionVoucher->company_id,
                                'plant_breakdown_id' => $plantBreakdown->id,
                                'breakdown_type_id' => $breakdownTypeId,
                                'from' => $fromVal,
                                'to' => $toVal,
                                'hours' => $hoursVal,
                                'remarks' => $request->breakdown_remarks[$index] ?? null,
                            ]);
                        }
                    }
                }
            }

            // Link the day's plan, breakdown, analyses and analysis requests of this plant to this voucher
            $this->linkSameDayRecords($productionVoucher);

            $this->saveNetDifference($productionVoucher);

            DB::commit();

            // Ledger / stock are posted on save (not on approval)
            $this->postLedger($productionVoucher);

            // The plant's users are told a new voucher is waiting for verification
            $this->notifyPlantUsersOfNewVoucher($productionVoucher);

            // return response()->json([
            //     'success' => 'Production Voucher created successfully.',
            //     'redirect' => route('production-voucher.edit', $productionVoucher->id),
            //     'data' => $productionVoucher
            // ], 201);
            return response()->json([
                'success' => 'Production Voucher created successfully.',
                'redirect' => route('production-voucher.index'),
                'data' => $productionVoucher
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }

    public function editbkk($id)
    {
        $productionVoucher = ProductionVoucher::with([
            'jobOrder.product',
            'jobOrders.product',
            'location',
            'product',
            'supervisor',
            'inputs.product',
            'inputs.location',
            'outputs.product',
            'outputs.storageLocation',
            'outputs.brand',
            'slots.breaks'
        ])->findOrFail($id);


        $productIds = Product::where('id', $productionVoucher->product_id)->orWhere('parent_id', $productionVoucher->product_id)->pluck('id')->toArray();



        $jobOrderIds = $productionVoucher->jobOrders->pluck('id')->toArray();
        $productIds = Product::where('id', $productionVoucher->product_id)->orWhere('parent_id', $productionVoucher->product_id)->pluck('id')->toArray();


        $byProductIds = Product::where(function ($query) use ($productionVoucher) {
            $query->where('id', $productionVoucher->by_product_id)
                ->orWhere('parent_id', $productionVoucher->by_product_id);
        })
            ->where('is_by_product', 'yes')->pluck('id')->toArray();



        // dd($jobOrderIds);
        $jobOrderPackings = JobOrderPackingItem::with([
            'jobOrder:id,job_order_no,product_id', // product_id zaroor add karein
            'jobOrder.product:id,name'

        ])

            ->whereIn('job_order_id', $jobOrderIds)
            ->whereHas('jobOrder', function ($query) use ($productIds) {
                $query->whereIn('product_id', $productIds);
            })
            ->get();

        $jobOrderPackingsByProduct = JobOrderPackingItem::with([
            'jobOrder:id,job_order_no,product_id', // product_id zaroor add karein
            'jobOrder.product:id,name'

        ])

            ->whereIn('job_order_id', $jobOrderIds)
            ->whereHas('jobOrder', function ($query) use ($byProductIds) {
                $query->whereIn('product_id', $byProductIds);
            });
        // dd($jobOrderIds,$jobOrderPackingsByProduct->get(),$byProductIds);

        // dd($jobOrderPackings);

        $jobOrderRawMaterialQcs = JobOrderRawMaterialQc::whereIn('job_order_id', $productionVoucher->jobOrders->pluck('id'))->get();

        $jobOrders = JobOrder::where('status', 1)->get();

        $companyLocations = CompanyLocation::where('status', 'active')->get();
        $supervisors = User::where('status', 'active')->get();
        $products = Product::where('status', 1)->get();
        $sublocations = ArrivalSubLocation::where('status', 1)->get();
        $brands = Brands::where('status', 1)->get();
        $plants = \App\Models\Master\Plant::where('status', 'active')->get();

        return view('management.production.production_voucher.edit', compact(
            'productionVoucher',
            'jobOrders',
            'companyLocations',
            'supervisors',
            'products',
            'sublocations',
            'jobOrderPackings',
            'jobOrderPackingsByProduct',
            'jobOrderIds',
            'brands',
            'plants'
        ));
    }


    public function edit($id)
    {
        $this->abortIfVoucherLocked(ProductionVoucher::findOrFail($id));

        $productionVoucher = ProductionVoucher::with([
            'jobOrder.product',
            'jobOrders.product',
            'location',
            'product',
            'supervisor',
            'inputs.product',
            'inputs.location',
            'outputs.product',
            'outputs.storageLocation',
            'outputs.brand',
            'slots.breaks',
            'productionVoucherMachineTimes.breakdowns',
            'productionMachines'
        ])->findOrFail($id);

        // Head Product not set yet: show the commodity of the voucher's job orders
        // so those job orders load pre-selected (saved only when the voucher is saved).
        if (!$productionVoucher->product_id && $productionVoucher->jobOrders->isNotEmpty()) {
            $headJobOrder = $productionVoucher->jobOrders->first(function ($jo) {
                return $jo->product && !in_array($jo->product->product_category_flags, ['b2', 'by']);
            }) ?? $productionVoucher->jobOrders->first();
            $productionVoucher->product_id = $headJobOrder->product_id;
        }

        $productIds = Product::where('id', $productionVoucher->product_id)
            ->orWhere('parent_id', $productionVoucher->product_id)
            ->pluck('id')
            ->toArray();


        $jobOrderIds = $productionVoucher->jobOrders->pluck('id')->toArray();

        $byProductIds = Product::where(function ($query) use ($productionVoucher) {
            $query->where('id', $productionVoucher->by_product_id)
                ->orWhere('parent_id', $productionVoucher->by_product_id);
        })
            // ->where('is_by_product', 'yes')
            ->where('product_category_flags', 'by')

            ->pluck('id')
            ->toArray();

        $product = Product::find($productionVoucher->product_id);

        $parentId = $product ? ($product->parent_id ? $product->parent_id : $product->id) : null;
        $hasChildren = $parentId ? Product::where('parent_id', $parentId)->exists() : false;

        $allHeadProductIds = Product::where(function ($q) use ($parentId, $hasChildren) {
            if ($hasChildren) {
                $q->where('parent_id', $parentId);
            } else {
                $q->where('id', $parentId);
            }
        })
            ->where('product_type', '!=', 'raw_material')
            ->where('product_type', '!=', 'general_items')
            ->whereNotIn('product_category_flags', ['b2', 'by'])
            ->pluck('id')
            ->toArray();

        if ($product && $product->product_type !== 'raw_material' && !in_array($product->id, $allHeadProductIds)) {
            $allHeadProductIds[] = $product->id;
        }

        $b2ProductIds = Product::where(function ($q) use ($parentId, $hasChildren) {
            if ($hasChildren) {
                $q->where('parent_id', $parentId);
            } else {
                $q->where('id', $parentId);
            }
        })
            ->where('id', '!=', $productionVoucher->product_id)
            ->where('product_category_flags', 'b2')
            ->pluck('id')
            ->toArray();

        // Initialize collections for head products
        $packingItemsProducts = collect();
        $nonPackingItemsProducts = collect();
        $jobOrderPackings = collect();

        if (!empty($jobOrderIds)) {
            // Get job order packings for head products
            $jobOrderPackings = JobOrderPackingItem::with([
                'jobOrder:id,job_order_no,product_id',
                'jobOrder.product:id,name,product_category_flags,product_type,parent_id,category_id'
            ])
                ->whereIn('job_order_id', $jobOrderIds)
                ->whereHas('jobOrder', function ($query) use ($allHeadProductIds) {
                    $query->whereIn('product_id', $allHeadProductIds);
                })
                ->whereHas('jobOrder.product', function ($query) {
                    $query->where('product_type', '!=', 'raw_material')
                          ->where('product_type', '!=', 'general_items')
                          ->whereNotIn('product_category_flags', ['b2', 'by']);
                })
                ->get();

            $packingItemsProducts = $jobOrderPackings->map(function ($packingItem) {
                if ($packingItem->jobOrder && $packingItem->jobOrder->product) {
                    return $packingItem->jobOrder->product;
                }
                return null;
            })->filter()->unique('id')
            ->sortBy('name')
            ->values();

            $productIdsWithPackingItems = $packingItemsProducts->pluck('id')->toArray();

            $nonPackingItemsProducts = Product::whereIn('id', $allHeadProductIds)
                ->whereNotIn('id', $productIdsWithPackingItems)
                ->where('status', 1)
                ->orderByRaw("CASE WHEN id = ? THEN 0 ELSE 1 END", [$productionVoucher->product_id])
                ->orderBy('name')
                ->get();
        } else {
            $nonPackingItemsProducts = Product::whereIn('id', $allHeadProductIds)
                ->where('status', 1)
                ->orderByRaw("CASE WHEN id = ? THEN 0 ELSE 1 END", [$productionVoucher->product_id])
                ->orderBy('name')
                ->get();
        }

        // Initialize collections for B2 products
        $b2PackingItemsProducts = collect();
        $b2NonPackingItemsProducts = collect();
        $b2JobOrderPackings = collect();

        if (!empty($jobOrderIds)) {
            $b2JobOrderPackings = JobOrderPackingItem::with([
                'jobOrder:id,job_order_no,product_id',
                'jobOrder.product:id,name,product_category_flags,product_type,parent_id,category_id'
            ])
                ->whereIn('job_order_id', $jobOrderIds)
                ->whereHas('jobOrder', function ($query) use ($b2ProductIds) {
                    $query->whereIn('product_id', $b2ProductIds);
                })
                ->whereHas('jobOrder.product', function ($query) {
                    $query->where('product_category_flags', 'b2');
                })
                ->get();

            $b2PackingItemsProducts = $b2JobOrderPackings->map(function ($packingItem) {
                if ($packingItem->jobOrder && $packingItem->jobOrder->product) {
                    return $packingItem->jobOrder->product;
                }
                return null;
            })->filter()->unique('id')
            ->sortBy('name')
            ->values();

            $b2ProductIdsWithPackingItems = $b2PackingItemsProducts->pluck('id')->toArray();

            $b2NonPackingItemsProducts = Product::whereIn('id', $b2ProductIds)
                ->whereNotIn('id', $b2ProductIdsWithPackingItems)
                ->where('status', 1)
                ->orderBy('name')
                ->get();
        } else {
            $b2NonPackingItemsProducts = Product::whereIn('id', $b2ProductIds)
                ->where('status', 1)
                ->orderBy('name')
                ->get();
        }

        $jobOrderPackingsByProduct = JobOrderPackingItem::with([
            'jobOrder:id,job_order_no,product_id',
            'jobOrder.product:id,name,product_category_flags'
        ])
            ->whereIn('job_order_id', $jobOrderIds)
            ->whereHas('jobOrder', function ($query) use ($byProductIds) {
                $query->whereIn('product_id', $byProductIds);
            })
            ->whereHas('jobOrder.product', function ($query) {
                $query->whereIn('product_category_flags', ['by']);
            })
        ;

        $jobOrderRawMaterialQcs = JobOrderRawMaterialQc::whereIn('job_order_id', $productionVoucher->jobOrders->pluck('id'))->get();

        $voucherLocationId = $productionVoucher->location_id;
        $voucherJobOrderIds = $productionVoucher->jobOrders->pluck('id')->toArray();

        $jobOrders = JobOrder::with(['packingItems.jobOrder', 'product'])
            ->where('company_id', $productionVoucher->company_id ?? 1)
            ->where(function($q) use ($voucherLocationId, $voucherJobOrderIds) {
                $q->where(function ($sub) use ($voucherLocationId) {
                    $sub->whereIn('status', [1, 'active']);
                    if ($voucherLocationId) {
                        $sub->where(function ($locSub) use ($voucherLocationId) {
                            $locSub->where('company_location_id', $voucherLocationId)
                                ->orWhereHas('packingItems', function ($pi) use ($voucherLocationId) {
                                    $pi->where('company_location_id', $voucherLocationId);
                                });
                        });
                    }
                });
                if (!empty($voucherJobOrderIds)) {
                    $q->orWhereIn('id', $voucherJobOrderIds);
                }
            })
            ->orderByDesc('job_order_date')->orderByDesc('id') // latest first
            ->get();

        $voucherProduct = $productionVoucher->product_id ? Product::find($productionVoucher->product_id) : null;
        $voucherParentId = $voucherProduct ? ($voucherProduct->parent_id ?: $voucherProduct->id) : null;

        $familyProducts = collect();
        if ($voucherParentId) {
            $familyProducts = Product::where('id', $voucherParentId)
                ->orWhere('parent_id', $voucherParentId)
                ->get();
        }

        $childProductIds = $familyProducts->filter(function($p) use ($voucherParentId, $productionVoucher) {
            return $p->parent_id == $voucherParentId && $p->id != $productionVoucher->product_id && !in_array($p->product_category_flags, ['b2', 'by']);
        })->pluck('id')->toArray();

        $parentProduct = ($voucherParentId && $voucherParentId != $productionVoucher->product_id) ? Product::find($voucherParentId) : null;
        $parentProductId = ($parentProduct && !in_array($parentProduct->product_category_flags, ['b2', 'by'])) ? (int)$voucherParentId : null;

        $allowedHeadProductIds = array_unique(array_filter(array_merge(
            $productionVoucher->product_id ? [(int)$productionVoucher->product_id] : [],
            $childProductIds,
            $parentProductId ? [$parentProductId] : []
        )));

        $headJobOrders = $jobOrders->filter(function($j) use ($allowedHeadProductIds) {
            return in_array($j->product_id, $allowedHeadProductIds);
        })->sortBy(function ($j) use ($productionVoucher, $childProductIds, $parentProductId) {
            if ($j->product_id == $productionVoucher->product_id) return 1;
            if (in_array($j->product_id, $childProductIds)) return 2;
            if ($parentProductId && $j->product_id == $parentProductId) return 3;
            return 4;
        })->values();

        $b2FamilyProductIds = $familyProducts->filter(function ($p) {
            return $p->product_category_flags === 'b2';
        })->pluck('id')->toArray();

        $b2JobOrders = $jobOrders->filter(function($j) use ($b2FamilyProductIds) {
            return in_array($j->product_id, $b2FamilyProductIds);
        })->values();

        $byFamilyProductIds = $familyProducts->filter(function ($p) {
            return $p->product_category_flags === 'by';
        })->pluck('id')->toArray();

        if ($productionVoucher->by_product_id) {
            $byFamilyProductIds = array_unique(array_merge($byFamilyProductIds, [(int)$productionVoucher->by_product_id]));
        }

        $byJobOrders = $jobOrders->filter(function($j) use ($byFamilyProductIds) {
            return in_array($j->product_id, $byFamilyProductIds);
        })->values();

        // Saved job orders split into the Head / B2 / BY groups of the form (any number per group)
        $selectedJobOrderGroups = ['head' => [], 'b2' => [], 'by' => []];
        $headIds = $headJobOrders->pluck('id')->all();
        $b2Ids = $b2JobOrders->pluck('id')->all();
        $byIds = $byJobOrders->pluck('id')->all();
        foreach ($jobOrderIds as $savedId) {
            if (in_array($savedId, $headIds)) {
                $selectedJobOrderGroups['head'][] = $savedId;
            } elseif (in_array($savedId, $b2Ids)) {
                $selectedJobOrderGroups['b2'][] = $savedId;
            } elseif (in_array($savedId, $byIds)) {
                $selectedJobOrderGroups['by'][] = $savedId;
            } else {
                // Not in any list: use the job order product's category
                $flag = $jobOrders->firstWhere('id', $savedId)?->product?->product_category_flags;
                $selectedJobOrderGroups[in_array($flag, ['b2', 'by']) ? $flag : 'head'][] = $savedId;
            }
        }

        $companyLocations = CompanyLocation::where('status', 'active')->get();
        $supervisors = User::where('status', 'active')->get();
        $products = Product::where('status', 1)->get();
        $sublocations = ArrivalSubLocation::where('status', 1)->get();
        $brands = Brands::where('status', 1)->get();
        $plants = \App\Models\Master\Plant::where('status', 'active')->get();
        $breakdownTypes = PlantBreakdownType::where('status', 'active')->get();

        $plantBreakdown = PlantBreakdown::with('items.breakdownType')
            ->where(function ($q) use ($productionVoucher) {
                $q->where('production_voucher_id', $productionVoucher->id);
                if ($productionVoucher->plant_id && $productionVoucher->prod_date) {
                    $q->orWhere(function ($sub) use ($productionVoucher) {
                        $sub->where('plant_id', $productionVoucher->plant_id)
                            ->whereDate('date', $productionVoucher->prod_date);
                    });
                }
            })
            ->first();

        // The voucher's own plan first; otherwise the open plan of its plant and date
        $planChoice = app(\App\Services\Production\Milling\ProductionDayPlanService::class)->planChoiceForVoucher(
            $productionVoucher->plant_id,
            $productionVoucher->prod_date,
            null,
            $productionVoucher->id
        );
        $machinePlanSetting = \App\Models\Production\MachinePlanSetting::with(['items.machine', 'items.breakdowns'])
            ->where('production_voucher_id', $productionVoucher->id)
            ->first();
        if (!$machinePlanSetting && $planChoice['plan']) {
            $machinePlanSetting = $planChoice['plan']->load(['items.machine', 'items.breakdowns']);
        }
        $voucherPlanOptions = \App\Services\Production\Milling\ProductionDayPlanService::planOptions($planChoice['plans'], $productionVoucher->id);

        // Load outputs for head products and b2 products separately
        $headProductOutputs = $productionVoucher->outputs->whereIn('product_id', $allHeadProductIds)->values();
        $b2ProductOutputs = $productionVoucher->outputs->whereIn('product_id', $b2ProductIds)->values();

        $allHeadProducts = Product::whereIn('id', $allHeadProductIds)
            ->where('status', 1)
            ->orderByRaw("CASE WHEN id = ? THEN 0 ELSE 1 END", [$productionVoucher->product_id])
            ->orderBy('name')
            ->get();

        $allB2Products = Product::whereIn('id', $b2ProductIds)
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        return view('management.production.production_voucher.edit', compact(
            'productionVoucher',
            'jobOrders',
            'headJobOrders',
            'b2JobOrders',
            'byJobOrders',
            'selectedJobOrderGroups',
            'companyLocations',
            'supervisors',
            'products',
            'sublocations',
            'jobOrderPackings',
            'jobOrderPackingsByProduct',
            'jobOrderIds',
            'brands',
            'plants',
            'packingItemsProducts',
            'nonPackingItemsProducts',
            'allHeadProductIds',
            'allHeadProducts',
            'headProductOutputs',
            'b2ProductIds',
            'allB2Products',
            'b2JobOrderPackings',
            'b2PackingItemsProducts',
            'b2NonPackingItemsProducts',
            'b2ProductOutputs',
            'breakdownTypes',
            'plantBreakdown',
            'machinePlanSetting',
            'voucherPlanOptions'
        ));
    }

    public function update(ProductionVoucherRequest $request, $id)
    {
        $productionVoucher = ProductionVoucher::findOrFail($id);
        if ($locked = $this->voucherLocked($productionVoucher)) {
            return $locked;
        }

        DB::beginTransaction();

        try {
            // Extract single values for main production voucher fields (same as store)
            $productionVoucherData = [
                'prod_date' => $request->input('prod_date'),
                'location_id' => $request->input('location_id'),
                'sub_location_id' => $request->input('sub_location_id'),
                'product_id' => $request->input('product_id'),
                'plant_id' => $request->input('plant_id'),
                'by_product_id' => $request->input('by_product_id'),
                'net_total_input' => $request->input('net_total_input'),
                'net_total_output' => $request->input('net_total_output'),
                'produced_qty_kg' => (float)$request->input('net_total_output', 0),
                'labour_charges_per_kg' => $request->input('labour_charges_per_kg'),
                'total_labour_charges' => $request->input('total_labour_charges'),
                'labour_deduction' => $request->input('labour_deduction') ?? 0,
                'labour_deduction_remarks' => $request->input('labour_deduction_remarks'),
                'labour_net_amount' => $request->input('labour_net_amount'),
                'remarks' => $request->input('remarks')
            ];

            // Handle multiple job orders
            $jobOrderIds = is_array($request->job_order_id)
                ? array_values(array_filter($request->job_order_id, fn($v) => !empty($v)))
                : ($request->job_order_id ? [$request->job_order_id] : []);
            $productionVoucherData['job_order_id'] = !empty($jobOrderIds) ? $jobOrderIds[0] : null;
            
            // The approval status is not touched here: a reverted voucher is sent to approval again
            // after saving (ProductionVoucherApprovalService::afterVoucherSaved)
            $productionVoucherData['am_change_made'] = 1;

            $productionVoucher->update($productionVoucherData);

            // Sync job orders to pivot table
            if (!empty($jobOrderIds)) {
                $productionVoucher->jobOrders()->sync($jobOrderIds);
            } else {
                $productionVoucher->jobOrders()->sync([]);
            }

            // The plan this voucher belongs to on its (possibly changed) plant and date
            $dayPlans = app(\App\Services\Production\Milling\ProductionDayPlanService::class);
            $choice = $dayPlans->planChoiceForVoucher(
                $productionVoucher->plant_id,
                $productionVoucher->prod_date,
                $request->filled('machine_plan_setting_id') ? (int) $request->machine_plan_setting_id : null,
                $productionVoucher->id
            );
            if ($choice['error']) {
                throw new \RuntimeException($choice['error']);
            }
            $planSetting = $choice['plan'];

            // Plant, date or plan changed: the old plan keeps its own times and gets a fresh draft voucher
            $ownPlan = \App\Models\Production\MachinePlanSetting::where('production_voucher_id', $productionVoucher->id)->first();
            if ($ownPlan && (!$planSetting || $ownPlan->id !== $planSetting->id)) {
                $dayPlans->releaseVoucherFromPlan($productionVoucher, $ownPlan);
            }
            if ($planSetting && $planSetting->production_voucher_id != $productionVoucher->id) {
                $dayPlans->attachVoucherToPlan($productionVoucher, $planSetting);
            }

            // Job orders picked on the plan's machine cards, kept when the rows are re-created below
            $planMachineJobOrders = [];

            // No machine inputs on the form: the voucher's machines are its plan's ON machines
            if (!$request->has('production_machine_id') && $planSetting) {
                $productionVoucher->productionMachines()->sync(
                    $planSetting->items()->where('is_enabled', true)->pluck('production_machine_id')->unique()->values()->all()
                );
            }

            // Sync production machines
            if ($request->has('production_machine_id')) {
                $productionVoucher->productionMachines()->sync($request->production_machine_id);

                // Delete old machine times and their breakdowns
                $existingQuery = \App\Models\Production\ProductionVoucherMachineTime::where('production_voucher_id', $productionVoucher->id);
                if ($planSetting) {
                    $existingQuery->orWhere('machine_plan_setting_id', $planSetting->id);
                }
                $existingMachineTimeIds = $existingQuery->pluck('id');
                $planMachineJobOrders = $this->machineJobOrdersOf($existingMachineTimeIds);
                if ($existingMachineTimeIds->isNotEmpty()) {
                    \App\Models\Production\MachineTimeBreakdown::whereIn('production_voucher_machine_time_id', $existingMachineTimeIds)->delete();
                    \App\Models\Production\ProductionVoucherMachineTime::whereIn('id', $existingMachineTimeIds)->delete();
                }
                
                if ($request->has('machine_start_time') && is_array($request->machine_start_time)) {
                    foreach ($request->machine_start_time as $machineId => $startTimes) {
                        $endTimes = $request->machine_end_time[$machineId] ?? [];
                        
                        foreach ($startTimes as $index => $startTime) {
                            $endTime = $endTimes[$index] ?? null;
                            if ($startTime || $endTime) {
                                $durationMinutes = 0;
                                $hours = 0;
                                if ($startTime && $endTime) {
                                    $start = \Carbon\Carbon::parse($startTime);
                                    $end = \Carbon\Carbon::parse($endTime);
                                    if ($end->lt($start)) {
                                        $end->addDay();
                                    }
                                    $durationMinutes = $start->diffInMinutes($end);
                                    $hours = round($durationMinutes / 60, 2);
                                }

                                $machineTime = \App\Models\Production\ProductionVoucherMachineTime::create([
                                    'company_id' => $productionVoucher->company_id,
                                    'machine_plan_setting_id' => $planSetting ? $planSetting->id : null,
                                    'production_voucher_id' => $productionVoucher->id,
                                    'production_machine_id' => $machineId,
                                    'start_time' => $startTime ?: null,
                                    'end_time' => $endTime ?: null,
                                    'duration_minutes' => $durationMinutes,
                                    'hours' => $hours,
                                    'is_enabled' => in_array($machineId, $request->production_machine_id ?? []),
                                ] + ($planMachineJobOrders[$machineId] ?? []));

                                // Save child breakdowns for this slot
                                $slotBreakdownFroms = $request->input("slot_breakdown_from.{$machineId}.{$index}", []);
                                $slotBreakdownTos = $request->input("slot_breakdown_to.{$machineId}.{$index}", []);
                                $slotBreakdownHours = $request->input("slot_breakdown_hours.{$machineId}.{$index}", []);
                                $slotBreakdownRemarks = $request->input("slot_breakdown_remarks.{$machineId}.{$index}", []);
                                $slotBreakdownTypes = $request->input("slot_breakdown_type.{$machineId}.{$index}", []);

                                if (is_array($slotBreakdownFroms) && !empty($slotBreakdownFroms)) {
                                    foreach ($slotBreakdownFroms as $bIdx => $bFrom) {
                                        $bTo = !empty($slotBreakdownTos[$bIdx]) ? $slotBreakdownTos[$bIdx] : null;
                                        $bHours = !empty($slotBreakdownHours[$bIdx]) ? $slotBreakdownHours[$bIdx] : null;

                                        if (!empty($bFrom)) {
                                            if (!empty($bFrom) && !empty($bTo) && empty($bHours)) {
                                                $fTime = \Carbon\Carbon::parse($bFrom);
                                                $tTime = \Carbon\Carbon::parse($bTo);
                                                if ($tTime->lt($fTime)) {
                                                    $tTime->addDay();
                                                }
                                                $bHours = round($fTime->diffInMinutes($tTime) / 60, 2);
                                            }

                                            \App\Models\Production\MachineTimeBreakdown::create([
                                                'company_id' => $productionVoucher->company_id,
                                                'production_voucher_machine_time_id' => $machineTime->id,
                                                'from' => $bFrom,
                                                'to' => $bTo,
                                                'hours' => $bHours,
                                                'remarks' => $slotBreakdownRemarks[$bIdx] ?? null,
                                                'breakdown_type_id' => ($slotBreakdownTypes[$bIdx] ?? null) ?: null,
                                            ]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            } elseif (!$planSetting) {
                // No machine inputs and no plan: the voucher has no machines. With a plan, its machine rows
                // are the plan's (Machine Plan Setting): kept, and the voucher's machines are the plan's ON
                // machines (synced above). Deleting them here wiped the plan's machines on every edit.
                $productionVoucher->productionMachines()->sync([]);
                $existingMachineTimeIds = \App\Models\Production\ProductionVoucherMachineTime::where('production_voucher_id', $productionVoucher->id)->pluck('id');
                if ($existingMachineTimeIds->isNotEmpty()) {
                    \App\Models\Production\MachineTimeBreakdown::whereIn('production_voucher_machine_time_id', $existingMachineTimeIds)->delete();
                    \App\Models\Production\ProductionVoucherMachineTime::whereIn('id', $existingMachineTimeIds)->delete();
                }
            }

            // The rates this voucher is posted with, read before its rows are replaced: an edit keeps them,
            // so only the quantities change its ledger / stock (not today's stock or rate-master figures)
            $costingService = app(\App\Services\Production\Milling\ProductionCostingService::class);
            $savedRates = $costingService->savedCostRates($productionVoucher);

            // Delete existing inputs and outputs (always delete and recreate from form data)
            $productionVoucher->inputs()->delete();
            $productionVoucher->outputs()->delete();

            // Save Production Inputs (same as store - using input_ prefix)
            $inputProductIds = $request->input('input_product_id', []);
            if (is_array($inputProductIds) && !empty($inputProductIds)) {
                $inputLocationIds = $request->input('input_location_id', []);
                $inputQtys = $request->input('input_qty', []);
                $inputRates = $request->input('input_rate', []);
                $inputRemarks = $request->input('input_remarks', []);

                foreach ($inputProductIds as $index => $productId) {
                    if (!empty($productId) && !empty($inputLocationIds[$index]) && !empty($inputQtys[$index])) {
                        // entered rate > the rate this voucher already used for the product > stock rate
                        // (as of the voucher's first posting, when it was posted)
                        $inRate = isset($inputRates[$index]) && (float)$inputRates[$index] > 0
                            ? (float)$inputRates[$index]
                            : ($savedRates['inputs'][$productId]
                                ?? (float)$costingService->getRawMaterialRateFromStock((int)$productId, (int)$productionVoucher->location_id, $savedRates['posted_at']));
                        $inQty = (float)$inputQtys[$index];
                        $inAmount = round($inQty * $inRate, 2);

                        ProductionInput::create([
                            'production_voucher_id' => $productionVoucher->id,
                            'product_id' => $productId,
                            'location_id' => $inputLocationIds[$index],
                            'qty' => $inQty,
                            'rate' => $inRate,
                            'amount' => $inAmount,
                            'remarks' => $inputRemarks[$index] ?? null,
                        ]);
                    }
                }
            }

            // Save Production Outputs (same as store - using output_ prefix)
            if ($request->has('output_qty') && is_array($request->output_qty)) {
                $totalProducedQty = 0;
                $outputQtys = $request->output_qty;
                $outputProductIds = $request->input('output_product_id', []);
                $outputNoOfBags = $request->input('output_no_of_bags', []);
                $outputBagSizes = $request->input('output_bag_size', []);
                $outputActualBagSizes = $request->input('output_actual_bag_size', []); // JO's Packed in (KG), read-only on the form
                $outputAvgWeights = $request->input('output_avg_weight_per_bag', []);
                $outputStorageLocations = $request->input('output_arrival_sub_location_id', []);
                $outputBrandIds = $request->input('output_brand_id', []);
                $outputJobOrderIds = $request->input('output_job_order_id', []);
                $outputRemarks = $request->input('output_remarks', []);
                $job_order_packing_item_id = $request->input('job_order_packing_item_id', []);

                foreach ($outputQtys as $index => $qty) {
                    $actualQty = (!empty($qty) && (float)$qty > 0) ? (float)$qty : 0;
                    if ($actualQty <= 0 && !empty($outputNoOfBags[$index]) && !empty($outputBagSizes[$index])) {
                        $actualQty = (float)$outputNoOfBags[$index] * (float)$outputBagSizes[$index];
                    }

                    if ($actualQty > 0 && !empty($outputProductIds[$index])) {
                        $jobOrderIdForOutput = null;
                        if (!empty($outputJobOrderIds[$index])) {
                            if (is_array($outputJobOrderIds[$index])) {
                                $jobOrderIdForOutput = !empty($outputJobOrderIds[$index]) ? $outputJobOrderIds[$index][0] : null;
                            } else {
                                $jobOrderIdForOutput = $outputJobOrderIds[$index];
                            }
                        } else {
                            $jobOrderIdForOutput = null;
                        }

                        if (empty($jobOrderIdForOutput) && !empty($jobOrderIds) && count($jobOrderIds) === 1) {
                            $jobOrderIdForOutput = $jobOrderIds[0];
                        }

                        $totalProducedQty += $actualQty;

                        // A by-product the voucher already had keeps the rate it was posted with
                        $keptByProductRate = isset($savedRates['by_products'][$outputProductIds[$index]])
                            ? ['rate' => $savedRates['by_products'][$outputProductIds[$index]], 'cost_type' => 'by_product']
                            : [];

                        ProductionOutput::create($keptByProductRate + [
                            'job_order_packing_item_id' => !empty($job_order_packing_item_id[$index]) ? $job_order_packing_item_id[$index] : null,

                            'production_voucher_id' => $productionVoucher->id,
                            'job_order_id' => $jobOrderIdForOutput,
                            'product_id' => $outputProductIds[$index],
                            'qty' => $actualQty,
                            'no_of_bags' => !empty($outputNoOfBags[$index]) ? (int) $outputNoOfBags[$index] : null,
                            'bag_size' => !empty($outputBagSizes[$index]) ? $outputBagSizes[$index] : null,
                            'actual_bag_size' => isset($outputActualBagSizes[$index]) && is_numeric($outputActualBagSizes[$index]) ? $outputActualBagSizes[$index] : null,
                            'avg_weight_per_bag' => !empty($outputAvgWeights[$index]) ? $outputAvgWeights[$index] : null,
                            'arrival_sub_location_id' => !empty($outputStorageLocations[$index]) ? $outputStorageLocations[$index] : null,
                            'brand_id' => !empty($outputBrandIds[$index]) ? $outputBrandIds[$index] : null,
                            'remarks' => $outputRemarks[$index] ?? null,
                        ]);
                    }
                }

                $finalOutput = $totalProducedQty > 0 ? $totalProducedQty : (float)$request->input('net_total_output', 0);
                $productionVoucher->update([
                    'produced_qty_kg' => $finalOutput,
                    'net_total_output' => $finalOutput,
                ]);
            } else if ($request->filled('net_total_output')) {
                $finalOutput = (float)$request->input('net_total_output', 0);
                $productionVoucher->update([
                    'produced_qty_kg' => $finalOutput,
                    'net_total_output' => $finalOutput,
                ]);
            }

            // Save/Update Overall Plant Breakdown
            if ($request->has('breakdown_type_id') && is_array($request->breakdown_type_id)) {
                $hasBreakdownItems = false;
                foreach ($request->breakdown_type_id as $index => $breakdownTypeId) {
                    if (!empty($breakdownTypeId) && !empty($request->from[$index])) {
                        $hasBreakdownItems = true;
                        break;
                    }
                }

                // The plant breakdown of the voucher's current plant and date (an old day's breakdown stays on its day)
                $plantBreakdown = PlantBreakdown::where('plant_id', $productionVoucher->plant_id)
                    ->whereDate('date', $productionVoucher->prod_date)
                    ->first();

                if ($hasBreakdownItems) {
                    if (!$plantBreakdown) {
                        $plantBreakdown = PlantBreakdown::create([
                            'company_id' => $productionVoucher->company_id,
                            'date' => $productionVoucher->prod_date,
                            'plant_id' => $productionVoucher->plant_id,
                            'production_voucher_id' => $productionVoucher->id,
                            'user_id' => auth()->user()->id,
                        ]);
                    } else {
                        // Shared by the day's vouchers: keep the voucher it is already linked to
                        $plantBreakdown->update([
                            'production_voucher_id' => $plantBreakdown->production_voucher_id ?: $productionVoucher->id,
                        ]);
                        $plantBreakdown->items()->delete();
                    }

                    foreach ($request->breakdown_type_id as $index => $breakdownTypeId) {
                        if (!empty($breakdownTypeId) && !empty($request->from[$index])) {
                            $fromVal = $request->from[$index];
                            $toVal = !empty($request->to[$index]) ? $request->to[$index] : null;
                            $hoursVal = !empty($request->hours[$index]) ? $request->hours[$index] : null;

                            if (!empty($fromVal) && !empty($toVal) && empty($hoursVal)) {
                                $fromTime = \Carbon\Carbon::parse($fromVal);
                                $toTime = \Carbon\Carbon::parse($toVal);
                                if ($toTime->lt($fromTime)) {
                                    $toTime->addDay();
                                }
                                $hoursVal = round($fromTime->diffInMinutes($toTime) / 60, 2);
                            }

                            PlantBreakdownItem::create([
                                'company_id' => $productionVoucher->company_id,
                                'plant_breakdown_id' => $plantBreakdown->id,
                                'breakdown_type_id' => $breakdownTypeId,
                                'from' => $fromVal,
                                'to' => $toVal,
                                'hours' => $hoursVal,
                                'remarks' => $request->breakdown_remarks[$index] ?? null,
                            ]);
                        }
                    }
                } else if ($plantBreakdown) {
                    $plantBreakdown->items()->delete();
                }
            }

            // Records of an old plant / date leave this voucher; the day's free records are linked by time
            $dayPlans->relinkMismatchedRecords($productionVoucher);
            $this->linkSameDayRecords($productionVoucher);

            $this->saveNetDifference($productionVoucher);

            DB::commit();

            // Ledger / stock are posted on save (an edit keeps the rates it was posted with)
            $this->postLedger($productionVoucher);

            // A reverted voucher goes back to approval (its Quality Check and Utility Report are already done)
            \App\Services\Production\ProductionVoucherApprovalService::afterVoucherSaved($productionVoucher);

            return response()->json([
                'success' => 'Production Voucher updated successfully.',
                'data' => $productionVoucher->fresh(['inputs', 'outputs'])
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $productionVoucher = ProductionVoucher::findOrFail($id);
        if ($locked = $this->voucherLocked($productionVoucher)) {
            return $locked;
        }

        \App\Models\Production\MachinePlanSetting::where('production_voucher_id', $productionVoucher->id)
            ->update(['production_voucher_id' => null]);
        \App\Models\Production\PlantBreakdown::where('production_voucher_id', $productionVoucher->id)
            ->update(['production_voucher_id' => null]);

        // Phase 3: Clean up Financial JV transactions and Stock entries
        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $costingService->deleteVoucherFinancials($productionVoucher);
        } catch (\Throwable $costEx) {
            \Illuminate\Support\Facades\Log::error('Production costing cleanup error on destroy: ' . $costEx->getMessage());
        }

        $productionVoucher->delete();

        return response()->json([
            'success' => 'Production Voucher deleted successfully.'
        ], 200);
    }

    // Production Input Form
    public function getInputForm($id, $inputId = null)
    {
        $this->abortIfVoucherLocked(ProductionVoucher::findOrFail($id));

        $productionVoucher = ProductionVoucher::findOrFail($id);
        $products = Product::where('status', 1)->get();

        // Get arrival sub locations filtered by production voucher's location
        $sublocationsQuery = ArrivalSubLocation::where('status', 'active');
        if ($productionVoucher->location_id) {
            // Filter by company location through arrival locations
            $sublocationsQuery->whereHas('arrivalLocation', function ($q) use ($productionVoucher) {
                $q->where('company_location_id', $productionVoucher->location_id);
            });
        }
        $sublocations = $sublocationsQuery->get();

        // Get slots for this production voucher
        $slots = ProductionSlot::where('production_voucher_id', $id)
            ->where('status', '!=', 'cancelled')
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        $productionInput = null;
        $view = 'management.production.production_voucher.input.create';

        if ($inputId) {
            $productionInput = ProductionInput::where('production_voucher_id', $id)
                ->findOrFail($inputId);
            $view = 'management.production.production_voucher.input.edit';
        }

        return view($view, compact(
            'productionVoucher',
            'products',
            'sublocations',
            'slots',
            'productionInput'
        ));
    }

    // Production Output Form
    public function getOutputForm($id, $outputId = null)
    {
        $this->abortIfVoucherLocked(ProductionVoucher::findOrFail($id));

        $productionVoucher = ProductionVoucher::with(['jobOrder.product', 'jobOrders.product'])->findOrFail($id);

        // Get head product (from first job order - backward compatibility)
        $headProductId = $productionVoucher->jobOrder->product_id ?? ($productionVoucher->jobOrders->first()->product_id ?? null);
        $headProduct = $headProductId ? Product::find($headProductId) : null;

        // Filter products based on parent_id logic
        $productsQuery = Product::where('status', 1);

        if ($headProduct) {
            if ($headProduct->parent_id) {
                // Head product has a parent - show all products with same parent_id (including head product if it's a child)
                $productsQuery->where(function ($q) use ($headProduct) {
                    $q->where('parent_id', $headProduct->parent_id)
                        ->orWhere('id', $headProduct->parent_id); // Include parent itself
                });
            } else {
                // Head product is itself a parent (parent_id is null) - show all its children + itself
                $productsQuery->where(function ($q) use ($headProductId) {
                    $q->where('parent_id', $headProductId)
                        ->orWhere('id', $headProductId); // Include head product itself
                });
            }
        }

        $products = $productsQuery->orderBy('name')->get();

        // Get arrival sub locations filtered by production voucher's location
        $arrivalSubLocationsQuery = \App\Models\Master\ArrivalSubLocation::with('arrivalLocation')
            ->where('status', 'active');

        if ($productionVoucher->location_id) {
            // Filter by company location through arrival locations
            $arrivalSubLocationsQuery->whereHas('arrivalLocation', function ($q) use ($productionVoucher) {
                $q->where('company_location_id', $productionVoucher->location_id);
            });
        }

        $arrivalSubLocations = $arrivalSubLocationsQuery->orderBy('name')->get();

        // Get all brands (will be filtered dynamically by job order via JavaScript)
        $brands = Brands::where('status', 1)->orderBy('name')->get();

        // Get slots for this production voucher
        $slots = ProductionSlot::where('production_voucher_id', $id)
            ->where('status', '!=', 'cancelled')
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        // Get all job orders for this production voucher
        $jobOrders = $productionVoucher->jobOrders;

        $productionOutput = null;
        $view = 'management.production.production_voucher.output.create';

        if ($outputId) {
            $productionOutput = ProductionOutput::where('production_voucher_id', $id)
                ->findOrFail($outputId);
            $view = 'management.production.production_voucher.output.edit';
        }

        return view($view, compact(
            'productionVoucher',
            'products',
            'arrivalSubLocations',
            'brands',
            'slots',
            'jobOrders',
            'productionOutput'
        ));
    }

    // Production Input Methods
    public function storeInput(Request $request, $id)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required|exists:arrival_sub_locations,id',
            'slot_id' => 'required|exists:production_slots,id',
            'qty' => 'required|numeric|min:0.01',
            'remarks' => 'nullable|string|max:1000'
        ]);

        $productionVoucher = ProductionVoucher::findOrFail($id);

        $input = ProductionInput::create([
            'production_voucher_id' => $productionVoucher->id,
            'product_id' => $request->product_id,
            'location_id' => $request->location_id,
            'slot_id' => $request->slot_id,
            'qty' => $request->qty,
            'remarks' => $request->remarks
        ]);

        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $costingService->syncProductionVoucher($productionVoucher);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => 'Production Input added successfully.',
            'data' => $input->load('product', 'location')
        ], 201);
    }

    public function updateInput(Request $request, $id, $inputId)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'location_id' => 'required|exists:arrival_sub_locations,id',
            'slot_id' => 'required|exists:production_slots,id',
            'qty' => 'required|numeric|min:0.01',
            'remarks' => 'nullable|string|max:1000'
        ]);

        $input = ProductionInput::where('production_voucher_id', $id)
            ->findOrFail($inputId);

        $data = $request->only(['product_id', 'location_id', 'slot_id', 'qty', 'remarks']);
        if ((int) $data['product_id'] !== (int) $input->product_id) {
            // Another product: its own rate is resolved by the costing, the old product's rate does not apply
            $data += ['rate' => 0, 'amount' => 0];
        }
        $input->update($data);

        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $pv = ProductionVoucher::find($id);
            if ($pv) $costingService->syncProductionVoucher($pv);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => 'Production Input updated successfully.',
            'data' => $input->load('product', 'location')
        ], 200);
    }

    public function destroyInput($id, $inputId)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $input = ProductionInput::where('production_voucher_id', $id)
            ->findOrFail($inputId);
        $input->delete();

        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $pv = ProductionVoucher::find($id);
            if ($pv) $costingService->syncProductionVoucher($pv);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => 'Production Input deleted successfully.'
        ], 200);
    }

    // Production Output Methods
    public function storeOutput(Request $request, $id)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|numeric|min:0.01',
            'no_of_bags' => 'nullable|integer|min:0',
            'bag_size' => 'nullable|string|in:100g,1kg,5kg,10kg,15kg,25kg,50kg',
            'avg_weight_per_bag' => 'nullable|numeric|min:0',
            'arrival_sub_location_id' => 'required|exists:arrival_sub_locations,id',
            'brand_id' => 'nullable|exists:brands,id',
            'slot_id' => 'required|exists:production_slots,id',
            'job_order_id' => 'nullable|exists:job_orders,id',
            'remarks' => 'nullable|string|max:1000'
        ]);

        $productionVoucher = ProductionVoucher::findOrFail($id);

        $output = ProductionOutput::create([
            'production_voucher_id' => $productionVoucher->id,
            'product_id' => $request->product_id,
            'qty' => $request->qty,
            'no_of_bags' => $request->no_of_bags,
            'bag_size' => $request->bag_size,
            'avg_weight_per_bag' => $request->avg_weight_per_bag,
            'arrival_sub_location_id' => $request->arrival_sub_location_id,
            'brand_id' => $request->brand_id,
            'slot_id' => $request->slot_id,
            'job_order_id' => $request->job_order_id,
            'remarks' => $request->remarks
        ]);

        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $costingService->syncProductionVoucher($productionVoucher);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => 'Production Output added successfully.',
            'data' => $output->load('product', 'storageLocation', 'brand')
        ], 201);
    }

    public function updateOutput(Request $request, $id, $outputId)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|numeric|min:0.01',
            'no_of_bags' => 'nullable|integer|min:0',
            'bag_size' => 'nullable|string|in:100g,1kg,5kg,10kg,15kg,25kg,50kg',
            'avg_weight_per_bag' => 'nullable|numeric|min:0',
            'arrival_sub_location_id' => 'required|exists:arrival_sub_locations,id',
            'brand_id' => 'nullable|exists:brands,id',
            'slot_id' => 'required|exists:production_slots,id',
            'job_order_id' => 'nullable|exists:job_orders,id',
            'remarks' => 'nullable|string|max:1000'
        ]);

        $output = ProductionOutput::where('production_voucher_id', $id)
            ->findOrFail($outputId);

        $data = $request->only(['product_id', 'qty', 'no_of_bags', 'bag_size', 'avg_weight_per_bag', 'arrival_sub_location_id', 'brand_id', 'slot_id', 'job_order_id', 'remarks']);
        if ((int) $data['product_id'] !== (int) $output->product_id) {
            // Another product: its rate and head / by-product type are worked out again by the costing
            $data += ['rate' => 0, 'amount' => 0, 'cost_type' => null];
        }
        $output->update($data);

        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $pv = ProductionVoucher::find($id);
            if ($pv) $costingService->syncProductionVoucher($pv);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => 'Production Output updated successfully.',
            'data' => $output->load('product', 'storageLocation', 'brand')
        ], 200);
    }

    public function destroyOutput($id, $outputId)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $output = ProductionOutput::where('production_voucher_id', $id)
            ->findOrFail($outputId);
        $output->delete();

        try {
            $costingService = new \App\Services\Production\Milling\ProductionCostingService();
            $pv = ProductionVoucher::find($id);
            if ($pv) $costingService->syncProductionVoucher($pv);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => 'Production Output deleted successfully.'
        ], 200);
    }

    // Get Inputs List (arrival_location pattern)
    public function getInputsList(Request $request, $id)
    {
        $productionVoucher = ProductionVoucher::findOrFail($id);
        $inputs = ProductionInput::with(['product', 'location', 'slot'])
            ->where('production_voucher_id', $id)
            ->get()
            ->sortByDesc(function ($input) {
                if ($input->slot) {
                    return $input->slot->date . ' ' . ($input->slot->start_time ?? '00:00:00');
                }
                return '1900-01-01 00:00:00';
            })
            ->values();

        // Load outputs for yield calculation
        $outputs = ProductionOutput::where('production_voucher_id', $id)->get();

        return view('management.production.production_voucher.input.getList', compact('inputs', 'outputs', 'productionVoucher'));
    }

    // Get Outputs List (arrival_location pattern)
    public function getOutputsList(Request $request, $id)
    {
        $productionVoucher = ProductionVoucher::with(['jobOrder.product', 'jobOrders.product'])->findOrFail($id);

        // Get head product from first job order (for backward compatibility)
        $headProductId = $productionVoucher->jobOrder->product_id ?? ($productionVoucher->jobOrders->first()->product_id ?? null);

        $allOutputs = ProductionOutput::with(['product', 'storageLocation.arrivalLocation', 'brand', 'slot', 'jobOrder'])
            ->where('production_voucher_id', $id)
            ->get()
            ->sortByDesc(function ($output) {
                if ($output->slot) {
                    return $output->slot->date . ' ' . ($output->slot->start_time ?? '00:00:00');
                }
                return '1900-01-01 00:00:00';
            })
            ->values();

        // Separate outputs by head product
        $headProductOutputs = $allOutputs->where('product_id', $headProductId);
        $otherProductOutputs = $allOutputs->where('product_id', '!=', $headProductId);

        // Load inputs for yield calculation
        $inputs = ProductionInput::where('production_voucher_id', $id)->get();

        return view('management.production.production_voucher.output.getList', compact(
            'headProductOutputs',
            'otherProductOutputs',
            'productionVoucher',
            'headProductId',
            'inputs'
        ));
    }

    // Production Slot Form
    public function getSlotForm($id, $slotId = null)
    {
        $this->abortIfVoucherLocked(ProductionVoucher::findOrFail($id));

        $productionVoucher = ProductionVoucher::findOrFail($id);

        $productionSlot = null;
        $view = 'management.production.production_voucher.slot.create';

        if ($slotId) {
            $productionSlot = ProductionSlot::with('breaks')
                ->where('production_voucher_id', $id)
                ->findOrFail($slotId);
            $view = 'management.production.production_voucher.slot.edit';
        }

        return view($view, compact('productionVoucher', 'productionSlot'));
    }

    // Production Slot Methods
    public function storeSlot(Request $request, $id)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'nullable|after:start_time',
            'status' => 'nullable|in:active,completed,cancelled',
            'description' => 'nullable|string|max:5000',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:10240',
            'breaks' => 'nullable|array',
            'breaks.*.break_in' => 'nullable|after:start_time',
            'breaks.*.break_out' => 'nullable|after:break_in',
            'breaks.*.reason' => 'nullable|string|max:500'
        ], [
            'end_time.after' => 'The end time must be after the start time',
            'breaks.*.break_in.after' => 'The break in time must be after the start time',
            'breaks.*.break_out.after' => 'The break out time must be after the break in time',
            'attachment.max' => 'Attachment size should not exceed 10MB'
        ]);

        DB::beginTransaction();

        try {
            $slotData = $request->only([
                'date',
                'start_time',
                'end_time',
                'status',
                'description',
                'remarks'
            ]);

            // Handle file upload
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $fileName = 'production_slots/' . time() . '_' . $file->getClientOriginalName();
                $file->storeAs('public', $fileName);
                $slotData['attachment'] = $fileName;
            }

            $slotData['production_voucher_id'] = $id;
            $slotData['status'] = $slotData['status'] ?? 'active';

            $productionSlot = ProductionSlot::create($slotData);

            // Save breaks if provided and not empty
            if ($request->has('breaks') && is_array($request->breaks) && count($request->breaks) > 0) {
                foreach ($request->breaks as $breakData) {
                    if (!empty($breakData['break_in']) && trim($breakData['break_in']) !== '') {
                        ProductionSlotBreak::create([
                            'production_slot_id' => $productionSlot->id,
                            'break_in' => trim($breakData['break_in']),
                            'break_out' => !empty($breakData['break_out']) ? trim($breakData['break_out']) : null,
                            'reason' => !empty($breakData['reason']) ? trim($breakData['reason']) : null
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => 'Production Slot created successfully.',
                'data' => $productionSlot->load('breaks')
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateSlot(Request $request, $id, $slotId)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'start_time' => 'required|after:date',
            'end_time' => 'nullable|after:start_time',
            'status' => 'nullable|in:active,completed,cancelled',
            'description' => 'nullable|string|max:5000',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:10240',
            'breaks' => 'nullable|array',
            'breaks.*.id' => 'nullable|exists:production_slot_breaks,id',
            'breaks.*.break_in' => 'required_with:breaks|after:start_time',
            'breaks.*.break_out' => 'nullable|after:break_in',
            'breaks.*.reason' => 'nullable|string|max:500'
        ], [
            'end_time.after' => 'The end time must be after the start time',
            'breaks.*.break_in.after' => 'The break in time must be after the start time',
            'breaks.*.break_out.after' => 'The break out time must be after the break in time',
            'attachment.max' => 'Attachment size should not exceed 10MB'
        ]);

        $productionSlot = ProductionSlot::where('production_voucher_id', $id)
            ->findOrFail($slotId);

        DB::beginTransaction();

        try {
            $slotData = $request->only([
                'date',
                'start_time',
                'end_time',
                'status',
                'description',
                'remarks'
            ]);

            // Handle file upload - delete old file if new one is uploaded
            if ($request->hasFile('attachment')) {
                // Delete old attachment if exists
                if ($productionSlot->attachment && Storage::exists('public/' . $productionSlot->attachment)) {
                    Storage::delete('public/' . $productionSlot->attachment);
                }

                $file = $request->file('attachment');
                $fileName = 'production_slots/' . time() . '_' . $file->getClientOriginalName();
                $file->storeAs('public', $fileName);
                $slotData['attachment'] = $fileName;
            }

            $productionSlot->update($slotData);

            // Handle breaks - update existing, create new, delete removed
            if ($request->has('breaks') && is_array($request->breaks)) {
                $existingBreakIds = [];

                foreach ($request->breaks as $breakData) {
                    if (!empty($breakData['break_in']) && trim($breakData['break_in']) !== '') {
                        if (isset($breakData['id']) && $breakData['id']) {
                            // Update existing break
                            $break = ProductionSlotBreak::where('production_slot_id', $productionSlot->id)
                                ->find($breakData['id']);
                            if ($break) {
                                $break->update([
                                    'break_in' => trim($breakData['break_in']),
                                    'break_out' => !empty($breakData['break_out']) ? trim($breakData['break_out']) : null,
                                    'reason' => !empty($breakData['reason']) ? trim($breakData['reason']) : null
                                ]);
                                $existingBreakIds[] = $break->id;
                            }
                        } else {
                            // Create new break
                            $newBreak = ProductionSlotBreak::create([
                                'production_slot_id' => $productionSlot->id,
                                'break_in' => trim($breakData['break_in']),
                                'break_out' => !empty($breakData['break_out']) ? trim($breakData['break_out']) : null,
                                'reason' => !empty($breakData['reason']) ? trim($breakData['reason']) : null
                            ]);
                            $existingBreakIds[] = $newBreak->id;
                        }
                    }
                }

                // Delete breaks that are not in the request
                ProductionSlotBreak::where('production_slot_id', $productionSlot->id)
                    ->whereNotIn('id', $existingBreakIds)
                    ->delete();
            } else {
                // If no breaks array, delete all breaks
                ProductionSlotBreak::where('production_slot_id', $productionSlot->id)->delete();
            }

            DB::commit();

            return response()->json([
                'success' => 'Production Slot updated successfully.',
                'data' => $productionSlot->load('breaks')
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroySlot($id, $slotId)
    {
        if ($locked = $this->voucherLocked(ProductionVoucher::findOrFail($id))) {
            return $locked;
        }

        $productionSlot = ProductionSlot::where('production_voucher_id', $id)
            ->findOrFail($slotId);
        $productionSlot->delete();

        return response()->json([
            'success' => 'Production Slot deleted successfully.'
        ], 200);
    }

    // Get Slots List (arrival_location pattern)
    public function getSlotsList(Request $request, $id)
    {
        $productionVoucher = ProductionVoucher::findOrFail($id);
        $slots = ProductionSlot::with('breaks')
            ->where('production_voucher_id', $id)
            ->latest()
            ->get();

        return view('management.production.production_voucher.slot.getList', compact('slots', 'productionVoucher'));
    }

    public function getAnalysisQcView($id)
    {
        $this->abortUnlessCanSee(ProductionVoucher::findOrFail($id));

        $productionVoucher = ProductionVoucher::with([
            'product',
            'plant',
            'location',
            'jobOrders.product',
            'supervisor'
        ])->findOrFail($id);

        $voucherDate = $productionVoucher->prod_date ? \Carbon\Carbon::parse($productionVoucher->prod_date)->format('Y-m-d') : null;
        $plantId = $productionVoucher->plant_id;

        // Link the plant's unlinked analyses of this date to their voucher (by time when the day has several)
        $this->linkSameDayRecords($productionVoucher);

        // 1. Production Analysis (Input & Output)
        $analyses = \App\Models\Production\ProductionAnalysis::with([
            'items.slabs.slabType',
            'items.unit',
            'product',
            'brand',
            'plant',
            'location',
            'analysisRequest.jobOrder'
        ])
        ->where('production_voucher_id', $productionVoucher->id)
        ->orderBy('created_at', 'asc')
        ->get();

        // 2. Production Machine Analysis
        $machineAnalyses = \App\Models\Production\ProductionMachineAnalysis::with([
            'items.slabs.slabType',
            'machine',
            'plant',
            'companyLocation',
            'analysisRequest',
            'product'
        ])
        ->where('production_voucher_id', $productionVoucher->id)
        ->orderBy('created_at', 'asc')
        ->get();

        $qcGroups = $this->buildQcGroups($analyses, $machineAnalyses);

        return view('management.production.production_voucher.partials.qc_checklist_modal', compact(
            'productionVoucher',
            'qcGroups'
        ));
    }

    /**
     * QC of a Machine Plan (and of the voucher on it): the analysis requests made for the plan / voucher and
     * the analyses performed for them. Input and output analyses are production_analysis rows, machine
     * analyses production_machine_analysis rows.
     */
    private function planQcRecords(?int $planId, ?int $voucherId): array
    {
        if (!$planId && !$voucherId) {
            return ['requests' => collect(), 'analyses' => collect(), 'machineAnalyses' => collect()];
        }

        $requests = \App\Models\Production\ProductionAnalysisRequest::query()
            ->where(function ($q) use ($planId, $voucherId) {
                if ($planId) $q->orWhere('machine_plan_setting_id', $planId);
                if ($voucherId) $q->orWhere('production_voucher_id', $voucherId);
            })
            ->get(['id', 'type', 'status']);
        $requestIds = $requests->pluck('id')->all();

        $scope = function ($q) use ($requestIds, $voucherId) {
            $q->whereIn('analysis_request_id', $requestIds ?: [0]);
            if ($voucherId) $q->orWhere('production_voucher_id', $voucherId);
        };

        $analyses = \App\Models\Production\ProductionAnalysis::with([
            'items.slabs.slabType', 'items.unit', 'product', 'brand', 'plant', 'location', 'analysisRequest.jobOrder',
        ])->where($scope)->orderBy('created_at', 'asc')->get();

        $machineAnalyses = \App\Models\Production\ProductionMachineAnalysis::with([
            'items.slabs.slabType', 'machine', 'plant', 'companyLocation', 'analysisRequest', 'product',
        ])->where($scope)->orderBy('created_at', 'asc')->get();

        return compact('requests', 'analyses', 'machineAnalyses');
    }

    /** Counts for the voucher form's "QC Analysis" section: requests made / QC done, per type. */
    public function planQcSummary(Request $request)
    {
        $records = $this->planQcRecords(
            $request->filled('plan_id') ? (int) $request->plan_id : null,
            $request->filled('voucher_id') ? (int) $request->voucher_id : null
        );
        $requestsOf = fn ($type) => $records['requests']->where('type', $type)->count();
        $analysesOf = fn ($type) => $records['analyses']->where('production_analysis_type', $type)->count();

        return response()->json([
            'input' => ['requests' => $requestsOf(\App\Models\Production\ProductionAnalysisRequest::TYPE_INPUT), 'done' => $analysesOf('input')],
            'output' => ['requests' => $requestsOf(\App\Models\Production\ProductionAnalysisRequest::TYPE_OUTPUT), 'done' => $analysesOf('output')],
            'machine' => ['requests' => $requestsOf(\App\Models\Production\ProductionAnalysisRequest::TYPE_MACHINE), 'done' => $records['machineAnalyses']->count()],
        ]);
    }

    /** Results of one QC type (input / output / machine) of the plan / voucher, in the QC Checklist modal. */
    public function planQcView(Request $request)
    {
        $planId = $request->filled('plan_id') ? (int) $request->plan_id : null;
        $voucherId = $request->filled('voucher_id') ? (int) $request->voucher_id : null;
        $type = in_array($request->type, ['input', 'output', 'machine'], true) ? $request->type : null;

        $records = $this->planQcRecords($planId, $voucherId);
        $qcGroups = $this->buildQcGroups($records['analyses'], $records['machineAnalyses']);
        if ($type) {
            $qcGroups = $qcGroups->only([$type]);
        }

        // Header of the modal: the voucher, or the Machine Plan when the voucher is not saved yet
        $productionVoucher = $voucherId ? ProductionVoucher::with(['plant', 'location'])->find($voucherId) : null;
        if (!$productionVoucher) {
            $plan = $planId ? \App\Models\Production\MachinePlanSetting::with(['plant', 'companyLocation'])->find($planId) : null;
            $productionVoucher = new ProductionVoucher([
                'prod_no' => $plan ? 'Machine Plan #' . $plan->id : '-',
                'prod_date' => $plan?->date ?? now(),
            ]);
            $productionVoucher->setRelation('plant', $plan?->plant);
            $productionVoucher->setRelation('location', $plan?->companyLocation);
        }

        return view('management.production.production_voucher.partials.qc_checklist_modal', compact('productionVoucher', 'qcGroups'));
    }

    /**
     * Tabs of the QC Checklist modal (Input / Output / Machine QC) from performed analyses.
     * Used by the voucher QC view and the Machine Plan QC view.
     */
    private function buildQcGroups($analyses, $machineAnalyses)
    {
        $inputTabs = collect();
        $outputTabs = collect();
        $machineTabs = collect();

        // 1. Process Input & Output Analyses
        $inputCounter = 1;
        $outputCounter = 1;

        foreach ($analyses as $analysis) {
            $isInput = $analysis->production_analysis_type === 'input';
            $analysisDateStr = $analysis->analysis_date ? \Carbon\Carbon::parse($analysis->analysis_date)->format('Y-m-d') : now()->format('Y-m-d');
            
            $items = $analysis->items;
            if ($items->isEmpty()) {
                $tabData = [
                    'id' => ($isInput ? 'input-qc-' : 'output-qc-') . $analysis->id . '-0',
                    'tab_title' => $isInput ? ("Input QC #{$inputCounter}" . ($analysis->product ? " - {$analysis->product->name}" : '')) : ("Output QC #{$outputCounter}" . ($analysis->product ? " - {$analysis->product->name}" : '')),
                    'full_title' => $isInput ? ("Input Analysis #{$inputCounter}" . ($analysis->product ? " ({$analysis->product->name})" : '')) : ("Output Analysis #{$outputCounter}" . ($analysis->product ? " ({$analysis->product->name})" : '')),
                    'time_formatted' => $analysis->created_at ? \Carbon\Carbon::parse($analysis->created_at)->format('M d, Y h:i A') : \Carbon\Carbon::parse($analysisDateStr)->format('M d, Y'),
                    'type' => $analysis->production_analysis_type,
                    'model' => $analysis,
                    'slabs' => [],
                    'remarks' => $analysis->remarks,
                ];
                if ($isInput) { 
                    $inputTabs->push($tabData); 
                    $inputCounter++; 
                } else { 
                    $outputTabs->push($tabData); 
                    $outputCounter++; 
                }
            } else {
                foreach ($items as $itemIndex => $item) {
                    $timeFormatted = $item->analysis_time 
                        ? \Carbon\Carbon::parse($analysisDateStr . ' ' . $item->analysis_time)->format('M d, Y h:i A')
                        : ($analysis->created_at ? \Carbon\Carbon::parse($analysis->created_at)->format('M d, Y h:i A') : \Carbon\Carbon::parse($analysisDateStr)->format('M d, Y'));

                    $slabs = [];
                    foreach ($item->slabs as $slab) {
                        $slabType = $slab->slabType;
                        $slabs[] = [
                            'name' => $slabType->name ?? ('Parameter #' . $slab->slab_type_id),
                            'value' => $slab->production_analysis_value,
                            'symbol' => $slabType->qc_symbol ?? '%',
                        ];
                    }

                    $tabData = [
                        'id' => ($isInput ? 'input-qc-' : 'output-qc-') . $analysis->id . '-' . $item->id,
                        'tab_title' => $isInput 
                            ? ("Input QC #{$inputCounter}" . ($analysis->product ? " - {$analysis->product->name}" : '')) 
                            : ("Output QC #{$outputCounter}" . ($analysis->product ? " - {$analysis->product->name}" : '')),
                        'full_title' => $isInput 
                            ? ("Input Analysis #{$inputCounter}" . ($analysis->product ? " ({$analysis->product->name})" : '')) 
                            : ("Output Analysis #{$outputCounter}" . ($analysis->product ? " ({$analysis->product->name})" : '')),
                        'time_formatted' => $timeFormatted,
                        'type' => $analysis->production_analysis_type,
                        'model' => $analysis,
                        'item' => $item,
                        'unit' => $item->unit->name ?? null,
                        'slabs' => $slabs,
                        'remarks' => $analysis->remarks,
                    ];

                    if ($isInput) { 
                        $inputTabs->push($tabData); 
                        $inputCounter++; 
                    } else { 
                        $outputTabs->push($tabData); 
                        $outputCounter++; 
                    }
                }
            }
        }

        // 2. Process Machine Analyses
        $machineCounter = 1;
        foreach ($machineAnalyses as $mAnalysis) {
            $machineName = $mAnalysis->machine->name ?? 'General Machine';
            $prodSuffix = $mAnalysis->product ? " - {$mAnalysis->product->name}" : '';
            $mAnalysisDateStr = $mAnalysis->analysis_date ? \Carbon\Carbon::parse($mAnalysis->analysis_date)->format('Y-m-d') : now()->format('Y-m-d');
            
            $items = $mAnalysis->items;
            if ($items->isEmpty()) {
                $machineTabs->push([
                    'id' => 'machine-qc-' . $mAnalysis->id . '-0',
                    'tab_title' => "Machine QC #{$machineCounter} - {$machineName}{$prodSuffix}",
                    'full_title' => "Machine Analysis #{$machineCounter} ({$machineName}{$prodSuffix})",
                    'time_formatted' => $mAnalysis->created_at ? \Carbon\Carbon::parse($mAnalysis->created_at)->format('M d, Y h:i A') : \Carbon\Carbon::parse($mAnalysisDateStr)->format('M d, Y'),
                    'type' => 'machine',
                    'model' => $mAnalysis,
                    'slabs' => [],
                    'remarks' => $mAnalysis->remarks,
                ]);
                $machineCounter++;
            } else {
                foreach ($items as $itemIndex => $item) {
                    $timeFormatted = $item->analysis_time 
                        ? \Carbon\Carbon::parse($mAnalysisDateStr . ' ' . $item->analysis_time)->format('M d, Y h:i A')
                        : ($mAnalysis->created_at ? \Carbon\Carbon::parse($mAnalysis->created_at)->format('M d, Y h:i A') : \Carbon\Carbon::parse($mAnalysisDateStr)->format('M d, Y'));

                    $slabs = [];
                    foreach ($item->slabs as $slab) {
                        $slabType = $slab->slabType;
                        $slabs[] = [
                            'name' => $slabType->name ?? ('Parameter #' . $slab->slab_type_id),
                            'value' => $slab->analysis_value,
                            'symbol' => $slabType->qc_symbol ?? '%',
                        ];
                    }

                    $machineTabs->push([
                        'id' => 'machine-qc-' . $mAnalysis->id . '-' . $item->id,
                        'tab_title' => "Machine QC #{$machineCounter} - {$machineName}{$prodSuffix}",
                        'full_title' => "Machine Analysis #{$machineCounter} ({$machineName}{$prodSuffix})",
                        'time_formatted' => $timeFormatted,
                        'type' => 'machine',
                        'model' => $mAnalysis,
                        'item' => $item,
                        'unit' => $item->unit->name ?? null,
                        'slabs' => $slabs,
                        'remarks' => $mAnalysis->remarks,
                    ]);
                    $machineCounter++;
                }
            }
        }

        $qcGroups = collect([
            'input' => [
                'title' => 'Input QC',
                'icon' => 'ft-arrow-down-left',
                'badge' => 'badge-info',
                'items' => $inputTabs,
            ],
            'output' => [
                'title' => 'Output QC',
                'icon' => 'ft-arrow-up-right',
                'badge' => 'badge-success',
                'items' => $outputTabs,
            ],
            'machine' => [
                'title' => 'Machine QC',
                'icon' => 'ft-cpu',
                'badge' => 'badge-warning',
                'items' => $machineTabs,
            ],
        ])->filter(fn($g) => $g['items']->isNotEmpty());

        return $qcGroups;
    }

    /** Difference = Total Input - Total Output (KG), from the voucher's saved totals (not from the browser). */
    private function saveNetDifference(ProductionVoucher $productionVoucher): void
    {
        $productionVoucher->refresh();
        $productionVoucher->update([
            'net_difference' => round((float) $productionVoucher->net_total_input - (float) $productionVoucher->net_total_output, 2),
        ]);
    }

    public function show($id)
    {
        $productionVoucher = ProductionVoucher::with([
            'product',
            'byProducts',
            'location',
            'plant',
            'jobOrder',
            'jobOrders.product',
            'supervisor',
            'inputs.product',
            'inputs.location',
            'outputs.product',
            'outputs.storageLocation',
            'outputs.brand',
            'slots.breaks',
            'productionMachines',
            'company',
            'outputs.jobOrder',
            'productionVoucherMachineTimes.machine',
            'productionVoucherMachineTimes.breakdowns.breakdownType',
            'verifiedBy',
        ])->findOrFail($id);
        $this->abortUnlessCanSee($productionVoucher);

        // Extra data for the mill production report layout
        $subLocation = $productionVoucher->sub_location_id ? ArrivalLocation::find($productionVoucher->sub_location_id) : null;
        $plantBreakdowns = PlantBreakdown::with(['items.breakdownType', 'plant'])
            ->where('production_voucher_id', $productionVoucher->id)
            ->orderBy('date')
            ->get();
        $powerBreakdown = \Illuminate\Support\Facades\Schema::hasTable('power_breakdowns')
            ? \App\Models\Production\PowerBreakdown::with('items')->where('production_voucher_id', $productionVoucher->id)->first()
            : null;

        return view('management.production.production_voucher.view_production_voucher', compact(
            'productionVoucher',
            'subLocation',
            'plantBreakdowns',
            'powerBreakdown'
        ));
    }

    /**
     * Saved outputs of a voucher that still belong to the job orders selected on the form.
     * When a job order is removed or swapped on the edit screen, its old output rows (and their
     * products) must not be shown again. Rows without a job order stay only if their product
     * belongs to one of the selected job orders.
     */
    /**
     * Product IDs of a product's family (its parent's children, or the product itself when it has none),
     * narrowed by $scope. Used so the output tables list all family products, as before.
     */
    private function familyProductIds(?Product $product, callable $scope): array
    {
        if (!$product) {
            return [];
        }

        $parentId = $product->parent_id ?: $product->id;
        $hasChildren = Product::where('parent_id', $parentId)->exists();

        $query = Product::where(function ($q) use ($parentId, $hasChildren) {
            if ($hasChildren) {
                $q->where('parent_id', $parentId);
            } else {
                $q->where('id', $parentId);
            }
        });
        $scope($query);

        return $query->pluck('id')->toArray();
    }

    private function savedOutputsForJobOrders($outputs, array $jobOrderIds, array $jobOrderProductIds)
    {
        $jobOrderIds = array_map('intval', $jobOrderIds);
        $jobOrderProductIds = array_map('intval', $jobOrderProductIds);

        return $outputs->filter(function ($out) use ($jobOrderIds, $jobOrderProductIds) {
            return $out->job_order_id
                ? in_array((int) $out->job_order_id, $jobOrderIds, true)
                : in_array((int) $out->product_id, $jobOrderProductIds, true);
        })->values();
    }

    /**
     * Link the plant's unlinked requests, analyses and plant breakdown of the voucher's date.
     * Several vouchers (one per Machine Plan) can share a day, so each record goes to the voucher
     * whose machines were running at its time; records of other plants or without a plant are left alone.
     */
    private function linkSameDayRecords(ProductionVoucher $productionVoucher): void
    {
        if (!$productionVoucher->prod_date || !$productionVoucher->plant_id) {
            return;
        }

        app(\App\Services\Production\Milling\ProductionDayPlanService::class)->linkFreeRecords(
            (int) $productionVoucher->plant_id,
            $productionVoucher->prod_date,
            $productionVoucher->id
        );
    }

    /**
     * Job orders chosen on the Machine Plan cards, per machine, so they survive when the
     * voucher re-creates its machine time rows.
     */
    private function machineJobOrdersOf($machineTimeIds): array
    {
        return \App\Models\Production\ProductionVoucherMachineTime::whereIn('id', $machineTimeIds)
            ->get(['production_machine_id', 'job_order_ids'])
            ->groupBy('production_machine_id')
            ->map(fn ($rows) => [
                'job_order_ids' => $rows->first()->job_order_ids,
            ])
            ->all();
    }

    public static function generateUniqueNumber($dateParam = null, $locationParam = null)
    {
        try {
            $datePart = $dateParam ? Carbon::parse($dateParam)->format('m-d-Y') : date('m-d-Y');
        } catch (\Exception $e) {
            $datePart = date('m-d-Y');
        }

        if (empty($locationParam)) {
            $locationParam = request('location_id') ?? request('company_location_id') ?? auth()->user()?->company_location_id;
        }

        $locationCode = 'LOC';
        if ($locationParam) {
            if ($locationParam instanceof CompanyLocation) {
                $locationCode = $locationParam->code ?: 'LOC';
            } elseif (is_numeric($locationParam)) {
                $loc = CompanyLocation::find($locationParam);
                $locationCode = $loc?->code ?: 'LOC';
            } elseif (is_string($locationParam)) {
                $loc = CompanyLocation::where('code', $locationParam)->first();
                $locationCode = $loc ? $loc->code : $locationParam;
            }
        }

        $locationCode = strtoupper(trim($locationCode ?: 'LOC'));
        $prefix = $locationCode . '-PRO-MIL';

        $searchPattern = $prefix . '-%-' . $datePart;

        $existing = ProductionVoucher::withTrashed()
            ->where('prod_no', 'like', $searchPattern)
            ->lockForUpdate()
            ->pluck('prod_no')
            ->toArray();

        $maxNumber = 0;
        $regex = '/^' . preg_quote($prefix, '/') . '-(\d+)-' . preg_quote($datePart, '/') . '$/';
        foreach ($existing as $no) {
            if (preg_match($regex, $no, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $newNumber = $maxNumber + 1;
        $candidate = $prefix . '-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT) . '-' . $datePart;

        while (in_array($candidate, $existing) || ProductionVoucher::withTrashed()->where('prod_no', $candidate)->exists()) {
            $newNumber++;
            $candidate = $prefix . '-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT) . '-' . $datePart;
        }

        return $candidate;
    }

    public function getNumber(Request $request)
    {
        $dateParam = $request->prod_date ?? $request->date ?? date('Y-m-d');
        $locationParam = $request->location_id ?? $request->company_location_id ?? null;
        $prodNo = self::generateUniqueNumber($dateParam, $locationParam);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'prod_no' => $prodNo
            ]);
        }

        return $prodNo;
    }

    /**
     * Live Preview of Production Costing, Milling Overheads, By-Product Recoveries, and Net FG Rate
     */
    public function getCostingPreview(Request $request)
    {
        $locationId = $request->location_id;
        $plantId = $request->plant_id;
        $productId = $request->product_id;
        $inputQtys = $request->input('input_qty', []);
        $inputProductIds = $request->input('input_product_id', []);
        $inputRates = $request->input('input_rate', []);
        $outputQtys = $request->input('output_qty', []);
        $outputProductIds = $request->input('output_product_id', []);

        // 1. Milling Rate
        $headProd = $productId ? \App\Models\Product::find($productId) : null;
        $parentProductId = $headProd?->parent_id;

        $millingRate = \App\Models\Master\MillingRate::with(['variables.account'])
            ->where('location_id', $locationId)
            ->where('plant_id', $plantId)
            ->where('status', 1)
            ->where(function ($q) use ($productId, $parentProductId) {
                if ($productId) {
                    $q->where('product_id', $productId);
                }
                if ($parentProductId) {
                    $q->orWhere('product_id', $parentProductId);
                }
                $q->orWhereNull('product_id');
            })
            ->orderByRaw('product_id IS NULL ASC')
            ->first();

        // Edit page: preview with the rates the voucher is posted with (what saving the edit will use)
        $costingService = new \App\Services\Production\Milling\ProductionCostingService();
        $editedVoucher = $request->filled('production_voucher_id') ? ProductionVoucher::find($request->production_voucher_id) : null;
        $savedRates = $editedVoucher ? $costingService->savedCostRates($editedVoucher) : null;

        $variablesData = [];
        $totalMillingRate = 0;
        if (!empty($savedRates['variables'])) {
            $varAccounts = \App\Models\Master\Account\Account::whereIn('id', collect($savedRates['variables'])->pluck('account_id')->filter())->get()->keyBy('id');
            foreach ($savedRates['variables'] as $sv) {
                $totalMillingRate += (float)$sv['rate'];
                $variablesData[] = [
                    'id' => $sv['variable_id'],
                    'title' => $sv['title'],
                    'rate' => (float)$sv['rate'],
                    'account_unique_no' => $varAccounts[$sv['account_id']]->unique_no ?? null,
                    'account_path' => $varAccounts[$sv['account_id']]->hierarchy_path ?? null,
                ];
            }
        } elseif ($millingRate && $millingRate->variables) {
            foreach ($millingRate->variables as $var) {
                $vRate = (float)($var->pivot->value ?? 0);
                $totalMillingRate += $vRate;
                $variablesData[] = [
                    'id' => $var->id,
                    'title' => $var->title,
                    'rate' => $vRate,
                    'account_unique_no' => $var->account?->unique_no,
                    'account_path' => $var->account?->hierarchy_path,
                ];
            }
        }

        // 2. By-Product Rates
        $byProductRate = \App\Models\Master\ByProductRate::with(['items.byProduct'])
            ->where('location_id', $locationId)
            ->where('status', 1)
            ->where(function ($q) use ($productId, $parentProductId, $request) {
                if ($productId) {
                    $q->where('product_id', $productId);
                }
                if ($parentProductId) {
                    $q->orWhere('product_id', $parentProductId);
                }
                if ($request->filled('by_product_id')) {
                    $q->orWhere('product_id', $request->by_product_id);
                }
            })
            ->latest('id')
            ->first();

        $byProductRatesMap = [];
        if ($byProductRate && $byProductRate->items) {
            foreach ($byProductRate->items as $item) {
                $byProductRatesMap[$item->by_product_id] = (float)$item->rate;
            }
        }

        // 3. Calculate Live Preview Totals
        $totalInputQty = 0;
        $totalInputCost = 0;
        $inputItemsPreview = [];
        $inputLocationIds = $request->input('input_location_id', []);

        foreach ($inputProductIds as $idx => $inProdId) {
            $qty = isset($inputQtys[$idx]) ? (float)$inputQtys[$idx] : 0;
            if ($qty > 0 && !empty($inProdId)) {
                $totalInputQty += $qty;
                $rate = isset($inputRates[$idx]) && (float)$inputRates[$idx] > 0 ? (float)$inputRates[$idx] : null;
                if ($rate === null && isset($savedRates['inputs'][$inProdId])) {
                    $rate = $savedRates['inputs'][$inProdId];
                }
                if ($rate === null) {
                    $rate = $costingService->getRawMaterialRateFromStock((int)$inProdId, $locationId ? (int)$locationId : null, $savedRates['posted_at'] ?? null);
                }
                $amt = round($qty * $rate, 2);
                $totalInputCost += $amt;
                $inputItemsPreview[] = [
                    'product_id' => $inProdId,
                    'qty' => $qty,
                    'rate' => $rate,
                    'amount' => $amt,
                ];
            }
        }

        $totalMillingCost = round($totalInputQty * $totalMillingRate, 2);
        $totalCostPool = round($totalInputCost + $totalMillingCost, 2);

        $totalByProductCost = 0;
        $totalFgQty = 0;
        $outputItemsPreview = [];
        foreach ($outputProductIds as $idx => $outProdId) {
            $qty = isset($outputQtys[$idx]) ? (float)$outputQtys[$idx] : 0;
            if ($qty > 0 && !empty($outProdId)) {
                $prod = \App\Models\Product::find($outProdId);
                $isHead = ($outProdId == $productId) || ($prod && $prod->product_category_flags === 'head');
                if ($prod && in_array($prod->product_category_flags, ['by', 'b2']) && $outProdId != $productId) {
                    $isHead = false;
                }

                if (!$isHead) {
                    $bpRate = $savedRates['by_products'][$outProdId] ?? $byProductRatesMap[$outProdId] ?? (float)($prod?->price ?? 0);
                    $bpAmt = round($qty * $bpRate, 2);
                    $totalByProductCost += $bpAmt;
                    $outputItemsPreview[] = [
                        'product_id' => $outProdId,
                        'name' => $prod?->name,
                        'type' => 'by_product',
                        'qty' => $qty,
                        'rate' => $bpRate,
                        'amount' => $bpAmt,
                    ];
                } else {
                    $totalFgQty += $qty;
                }
            }
        }

        $netFinishedGoodCost = round(max(0, $totalCostPool - $totalByProductCost), 2);
        $finishedGoodRate = ($totalFgQty > 0) ? round($netFinishedGoodCost / $totalFgQty, 4) : 0;

        return response()->json([
            'success' => true,
            'milling_rate_id' => $millingRate?->id,
            'by_product_rate_id' => $byProductRate?->id,
            'total_milling_rate' => $totalMillingRate,
            'variables' => $variablesData,
            'by_product_rates' => $byProductRatesMap,
            'total_input_qty' => $totalInputQty,
            'total_input_cost' => $totalInputCost,
            'total_milling_cost' => $totalMillingCost,
            'total_cost_pool' => $totalCostPool,
            'total_by_product_cost' => $totalByProductCost,
            'net_finished_good_cost' => $netFinishedGoodCost,
            'total_fg_qty' => $totalFgQty,
            'finished_good_rate' => $finishedGoodRate,
            'input_items' => $inputItemsPreview,
            'output_items' => $outputItemsPreview,
        ]);
    }
}

