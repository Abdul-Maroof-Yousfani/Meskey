<?php

use App\Models\Acl\{Company, Menu};
use App\Models\{BagType, BillPaymentVoucherData, Category, Master\ArrivalLocation, Master\ArrivalSubLocation, Master\Customer, Master\Stitching, Master\Tax, PaymentTerm, Procurement\PaymentRequest, Procurement\PaymentRequestApproval, Procurement\Store\DebitNoteData, Procurement\Store\PurchaseAgainstJobOrder, Procurement\Store\PurchaseBagQC, Procurement\Store\PurchaseBill, Procurement\Store\PurchaseBillData, Procurement\Store\PurchaseOrderData, Procurement\Store\PurchaseOrderReceiving, Procurement\Store\PurchaseRequest, Procurement\Store\PurchaseRequestData, Procurement\Store\PurchaseReturnData, Product, Production\JobOrder\JobOrder, Production\JobOrder\JobOrderPackingItem, Production\JobOrder\JobOrderPackingSubItem, ReceiptVoucher, ReceiptVoucherItem, Sales\DeliveryChallan, Sales\DeliveryChallanData, Sales\DeliveryOrder, Sales\DeliveryOrderData, Sales\LoadingProgramItem, Sales\LoadingSlip, Sales\SaleReturnData, Sales\SalesInquiry, Sales\SalesInvoiceData, Sales\SalesOrder, Sales\SalesOrderData, User};
use App\Models\Arrival\ArrivalSamplingRequest;
use App\Models\Arrival\ArrivalSamplingResult;
use App\Models\Arrival\ArrivalSamplingResultForCompulsury;
use App\Models\Master\Account\Account;
use App\Models\Master\Account\Stock;
use App\Models\Master\Account\Transaction;
use App\Models\Master\Brands;
use App\Models\Master\CompanyLocation;
use App\Models\Master\ProductSlab;
use App\Models\Master\ProductSlabForRmPo;
use App\Models\Master\Size;
use App\Models\Master\Supplier;
use App\Models\Master\Transporter;
use App\Models\Master\Color;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;
use Carbon\Carbon;
use App\Http\Requests\QCRequest;

const SLAB_TYPE_PERCENTAGE = 1;
const SLAB_TYPE_KG = 2;
const SLAB_TYPE_PRICE = 3;
const SLAB_TYPE_QTY = 4;

const SLAB_TYPES_CALCULATED_ON = [
    SLAB_TYPE_PERCENTAGE => '%',
    SLAB_TYPE_KG => 'Kg',
    SLAB_TYPE_PRICE => 'Rs.',
    SLAB_TYPE_QTY => 'Qty.'
];

if (!function_exists('versioned_asset')) {
    /**
     * asset() URL with ?v=<file modified time>, so the browser can cache the file
     * for a long time and still fetch the new copy as soon as the file changes.
     */
    function versioned_asset(string $path): string
    {
        static $versions = [];

        $path = ltrim($path, '/');
        if (!array_key_exists($path, $versions)) {
            $versions[$path] = @filemtime(public_path($path)) ?: null;
        }

        $url = asset($path);
        $version = $versions[$path];

        // Super admin "Reset for all users" bumps this, so every URL changes at once
        $global = browser_cache_version();
        if ($global) {
            $version = ($version ?: '0') . '-' . $global;
        }

        return $version ? $url . '?v=' . $version : $url;
    }
}

if (!function_exists('browser_cache_version')) {
    /**
     * Global browser-cache version, bumped by the super admin "Reset for all users"
     * button. Kept in a file (not Laravel Cache) so a server cache clear never resets it.
     * 0 = never reset.
     */
    function browser_cache_version(): int
    {
        static $version = null;

        if ($version === null) {
            $file = storage_path('app/browser_cache_version');
            $version = is_file($file) ? (int) trim((string) @file_get_contents($file)) : 0;
        }

        return $version;
    }
}

if (!function_exists('canAccess')) {
    function canAccess($permission)
    {
        // Cached lookup, see App\Services\PermissionService
        return \App\Services\PermissionService::canAccess($permission);
    }
}


if (!function_exists("getAllStitchings")) {
    function getAllStitchings()
    {
        return Stitching::select("id", "name")->where("status", "active")->get();
    }
}

if (!function_exists("getStitchingById")) {
    function getStitchingById($id)
    {
        return Stitching::where("id", $id)->where("status", "active")->first();
    }
}

if (!function_exists("getStitchingsByIds")) {
    function getStitchingsByIds($ids)
    {
        if (is_string($ids)) {
            $ids = array_filter(array_map('trim', explode(',', $ids)));
        }
        if (empty($ids)) {
            return collect();
        }
        return Stitching::whereIn("id", $ids)->where("status", "active")->get();
    }
}

if (!function_exists('getUserCompanyLocations')) {
    function getUserCurrentCompanyLocations()
    {
        $user = Auth::user();
        $currentCompanyId = $user->current_company_id;
        $userLocations = $user->companies->where('id', $currentCompanyId)->first()->pivot->locations;
        if (!$userLocations) {
            return [];
        }
        return json_decode($userLocations, true);
    }
}

if (!function_exists('getUserCurrentCompanyArrivalLocations')) {
    function getUserCurrentCompanyArrivalLocations()
    {
        $user = Auth::user();
        $currentCompanyId = $user->current_company_id;
        $userLocationsArrivals = $user->companies->where('id', $currentCompanyId)->first()->pivot->arrival_locations;
        if (!$userLocationsArrivals) {
            return [];
        }
        return json_decode($userLocationsArrivals, true);
    }
}

function numberToWords($number)
{
    $number = floatval($number);
    $whole = floor($number);
    $fraction = round(($number - $whole) * 100);

    $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
    $words = $formatter->format($whole) . ' Rupees';

    if ($fraction > 0) {
        $words .= ' and ' . $formatter->format($fraction) . ' Paise';
    }

    return ucfirst($words) . ' Only';
}

//GetCurrentSelectedCompany
if (!function_exists('getCurrentCompany')) {
    function getCurrentCompany()
    {
        $user = Auth::user();
        $companyId = $user?->current_company_id ?: session('company_id');
        if (!$companyId) {
            return null;
        }

        // Called many times per page (header, navigation, views): one query per request
        static $companies = [];
        if (!array_key_exists($companyId, $companies)) {
            $companies[$companyId] = Company::find($companyId);
        }

        return $companies[$companyId];
    }
}

if (!function_exists('getPusherConfig')) {
    /**
     * Get dynamic Pusher credentials and settings for a company.
     * Strictly reads from Company Settings (group: 'pusher').
     * If the company has no pusher settings or keys are missing, Pusher will NOT run (no .env fallback).
     *
     * @param Company|int|null $company
     * @return array
     */
    function getPusherConfig($company = null): array
    {
        $companyModel = null;
        if ($company instanceof Company) {
            $companyModel = $company;
        } elseif (!empty($company) && is_numeric($company)) {
            $companyModel = Company::find($company);
        } else {
            $companyModel = getCurrentCompany();
        }

        if (!$companyModel) {
            return [
                'enabled'    => false,
                'status'     => false,
                'app_id'     => '',
                'key'        => '',
                'secret'     => '',
                'cluster'    => 'ap2',
                'source'     => 'none',
                'company_id' => null,
            ];
        }

        // Retrieve all settings in group 'pusher' for this company
        $settings = $companyModel->settings()->where('group', 'pusher')->get();
        if ($settings->isEmpty()) {
            return [
                'enabled'    => false,
                'status'     => false,
                'app_id'     => '',
                'key'        => '',
                'secret'     => '',
                'cluster'    => 'ap2',
                'source'     => 'none',
                'company_id' => $companyModel->id,
            ];
        }

        $map = [];
        foreach ($settings as $s) {
            $cleanKey = strtolower(trim($s->key));
            $map[$cleanKey] = $s->casted_value;
        }

        // Support key name variations (e.g. PUSHER_APP_ID, pusher_app_id, app_id, etc.)
        $appId = $map['pusher_app_id'] ?? $map['app_id'] ?? null;
        $appKey = $map['pusher_app_key'] ?? $map['app_key'] ?? $map['key'] ?? null;
        $appSecret = $map['pusher_app_secret'] ?? $map['app_secret'] ?? $map['secret'] ?? null;
        $appCluster = $map['pusher_app_cluster'] ?? $map['cluster'] ?? 'ap2';

        $status = true;
        if (array_key_exists('pusher_status', $map)) {
            $status = filter_var($map['pusher_status'], FILTER_VALIDATE_BOOLEAN);
        } elseif (array_key_exists('status', $map)) {
            $status = filter_var($map['status'], FILTER_VALIDATE_BOOLEAN);
        }

        $hasRequiredCredentials = !empty($appId) && !empty($appKey) && !empty($appSecret);

        return [
            'enabled'    => $status && $hasRequiredCredentials,
            'status'     => $status,
            'app_id'     => !empty($appId) ? (string)$appId : '',
            'key'        => !empty($appKey) ? (string)$appKey : '',
            'secret'     => !empty($appSecret) ? (string)$appSecret : '',
            'cluster'    => !empty($appCluster) ? (string)$appCluster : 'ap2',
            'source'     => 'company_settings',
            'company_id' => $companyModel->id,
        ];
    }
}

if (!function_exists("createdBy")) {
    function createdBy($createdByUserId)
    {
        return User::select("id", "name")->find($createdByUserId);
    }
}


function get_category_name($id)
{
    $category = Category::where("id", $id)->first();
    return $category->name;
}

//GetUser'sAllCompanies
if (!function_exists('getUserAllCompanies')) {
    function getUserAllCompanies($id)
    {
        $user = User::findorfail($id);
        if ($user->type == 'super-admin') {
            $companies = Company::where('status', 1)->get();
        } else {
            $companies = $user->companies()->get();
        }

        return $companies;
    }
}
//GetAllCompanies
if (!function_exists('getAllCompanies')) {
    function getAllCompanies()
    {
        return Company::where('status', 1)->get();
    }
}

if (!function_exists("isBag")) {
    function isBag($item_id)
    {
        $product = Product::select("is_bag")->find($item_id);
        return $product->is_bag;
    }
}

function bag_type_name($bag_type_id)
{
    $bag_type = BagType::select("id", "name")->where("id", $bag_type_id)->first();

    return $bag_type?->name ?? '';
}

if (!function_exists("totalBillQuantityCreated")) {
    function totalBillQuantityCreated(int $purchase_order_receving_id, int $item_id)
    {
        $purchase_bill_ids = (PurchaseBill::where("purchase_order_receiving_id", $purchase_order_receving_id)->get())->pluck("id");
        $data = PurchaseBillData::select(
            DB::raw("SUM(qty) AS billed_quantity")
        )
            ->whereIn("purchase_bill_id", $purchase_bill_ids)
            ->where("item_id", $item_id)
            ->first();

        return $data->billed_quantity;
    }
}


if (!function_exists("arrival_name_by_id")) {
    function arrival_name_by_id($arrival_id)
    {
        if (str_contains($arrival_id, ',')) {
            // Handle comma-separated values
            $ids = explode(',', $arrival_id);
            $arrivals = ArrivalLocation::whereIn('id', $ids)->pluck('name')->toArray();
            return implode(', ', $arrivals);
        } else {
            // Handle single value
            $arrival = ArrivalLocation::find($arrival_id);
            return $arrival ? $arrival->name : '';
        }
    }
}
if (!function_exists("sub_arrival_name_by_id")) {
    function sub_arrival_name_by_id($sub_arrival_id)
    {
        if (str_contains($sub_arrival_id, ',')) {
            // Handle comma-separated values
            $ids = explode(',', $sub_arrival_id);
            $sub_arrivals = ArrivalSubLocation::whereIn('id', $ids)->pluck('name')->toArray();
            return implode(', ', $sub_arrivals);
        } else {
            // Handle single value
            $sub_arrival = ArrivalSubLocation::find($sub_arrival_id);
            return $sub_arrival ? $sub_arrival->name : '';
        }
    }
}

// if(!function_exists("get_customer_name")) {
//     function get_customer_name($customer_id) {
//         $customer = Customer::select("id", "name")->find($customer_id);
//         return $customer;
//     }
// }

if (!function_exists("getOrdinalSuffix")) {
    function getOrdinalSuffix(int $number): string
    {
        $ends = ['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'];
        if ((($number % 100) >= 11) && (($number % 100) <= 13)) {
            return $number . 'th';
        }
        return $number . $ends[$number % 10];
    }
}

if (!function_exists("numberToOrdinalWord")) {
    function numberToOrdinalWord(int $number): string
    {
        $ordinals = [
            1 => 'first',
            2 => 'second',
            3 => 'third',
            4 => 'fourth',
            5 => 'fifth',
            6 => 'sixth',
            7 => 'seventh',
            8 => 'eighth',
            9 => 'ninth',
            10 => 'tenth',
            11 => 'eleventh',
            12 => 'twelfth',
            13 => 'thirteenth',
            14 => 'fourteenth',
            15 => 'fifteenth',
            16 => 'sixteenth',
            17 => 'seventeenth',
            18 => 'eighteenth',
            19 => 'nineteenth',
            20 => 'twentieth',
        ];

        if (isset($ordinals[$number])) {
            return $ordinals[$number];
        }

        $tens = [
            20 => 'twenty',
            30 => 'thirty',
            40 => 'forty',
            50 => 'fifty',
            60 => 'sixty',
            70 => 'seventy',
            80 => 'eighty',
            90 => 'ninety',
        ];

        $ten = intdiv($number, 10) * 10;
        $unit = $number % 10;

        if ($unit === 0) {
            return $tens[$ten] . 'ieth'; // twentieth, thirtieth
        }

        return $tens[$ten] . '-' . $ordinals[$unit];
    }
}

if (!function_exists("getSaleOrderBalanceAgainstDC")) {
    function getSaleOrderBalanceAgainstDC($sale_order_id, $excludeLoadingProgramItemId = null)
    {
        $so = SalesOrder::with('sales_order_data')->find($sale_order_id);
        if (!$so)
            return 0;

        $totalSoQty = $so->sales_order_data->sum('qty');

        $swbQty = \App\Models\Sales\SecondWeighbridge::whereHas('loadingProgramItem.saleOrders', function ($query) use ($sale_order_id) {
            $query->where('sale_order_id', $sale_order_id);
        })->sum('net_weight');

        $balance = $totalSoQty - $swbQty;
        return max(0, $balance);
    }
}

if (!function_exists("getLoadingProgramBalance")) {
    /**
     * Balance a DO has left for loading programs. Items consume their linked DOs in FIFO order (by item id),
     * so a DO's balance depends only on the items and DOs linked to it, directly or through other items.
     * Only that group is worked out, and the result is kept for the rest of the request.
     */
    function getLoadingProgramBalance($delivery_order_id, $excludeItemIds = null)
    {
        static $balanceCache = [];
        // Per exclude set: the items with their linked DOs, and each DO's group
        static $itemSets = [];
        $excludeKey = is_array($excludeItemIds) ? implode(',', $excludeItemIds) : $excludeItemIds;
        $cacheKey = $delivery_order_id . ($excludeKey ? "_ex_$excludeKey" : "");
        if (isset($balanceCache[$cacheKey])) {
            return $balanceCache[$cacheKey];
        }

        $delivery_order = DeliveryOrder::withoutGlobalScopes()->find($delivery_order_id);
        if (!$delivery_order)
            return 0;

        $setKey = (string) $excludeKey;
        if (!isset($itemSets[$setKey])) {
            // Get all items and their linked DOs to perform FIFO allocation
            // We order by ID to ensure a consistent FIFO sequence for items
            $allItems = LoadingProgramItem::with(['deliveryOrders', 'secondWeighbridge'])
                ->when($excludeItemIds, function ($q) use ($excludeItemIds) {
                    if (is_array($excludeItemIds)) {
                        return $q->whereNotIn('id', $excludeItemIds);
                    }
                    return $q->where('id', '!=', $excludeItemIds);
                })
                ->orderBy('id')
                ->get();

            $itemDos = [];
            $parent = [];
            $find = function ($x) use (&$parent) {
                while ($parent[$x] !== $x) {
                    $x = $parent[$x] = $parent[$parent[$x]];
                }
                return $x;
            };

            foreach ($allItems as $item) {
                $linkedDos = $item->deliveryOrders->sortBy('id')->pluck('id')->toArray();
                if (empty($linkedDos) && $item->delivery_order_id) {
                    $linkedDos = [$item->delivery_order_id];
                }
                $itemDos[$item->id] = $linkedDos;

                foreach ($linkedDos as $d_id) {
                    $parent[$d_id] = $parent[$d_id] ?? $d_id;
                }
                foreach (array_slice($linkedDos, 1) as $d_id) {
                    $parent[$find($d_id)] = $find($linkedDos[0]);
                }
            }

            $groups = [];
            foreach (array_keys($parent) as $d_id) {
                $groups[$d_id] = $find($d_id);
            }

            $itemSets[$setKey] = ['items' => $allItems, 'itemDos' => $itemDos, 'groups' => $groups, 'done' => []];
        }

        $set = &$itemSets[$setKey];
        $group = $set['groups'][$delivery_order_id] ?? null;

        if ($group !== null && isset($set['done'][$group])) {
            $result = $set['done'][$group];
        } else {
            $groupDoIds = $group === null
                ? [$delivery_order_id]
                : array_keys(array_filter($set['groups'], fn ($g) => $g === $group));

            $doCapacities = [];
            $doUsed = [];
            $dos = DeliveryOrder::withoutGlobalScopes()->whereIn('id', $groupDoIds)
                ->with(['exportPackingItems', 'delivery_order_data'])
                ->get();

            foreach ($dos as $d) {
                $baseCapacity = ($d->type == 'export_order')
                    ? (float) $d->exportPackingItems->sum("metric_tons")
                    : (float) $d->delivery_order_data->sum("qty");

                $refundStats = get_delivery_order_refund_stats($d->id);
                $doCapacities[$d->id] = min($baseCapacity, (float) $refundStats['remaining_allowed_qty']);
                $doUsed[$d->id] = 0;
            }

            $dosDict = $dos->keyBy('id');

            if ($group !== null) {
                foreach ($set['items'] as $item) {
                    $linkedDos = $set['itemDos'][$item->id];
                    if (empty($linkedDos) || ($set['groups'][$linkedDos[0]] ?? null) !== $group) {
                        continue;
                    }

                    $remainingQty = $item->qty;
                    if ($item->secondWeighbridge) {
                        $isExport = false;
                        if (isset($dosDict[$linkedDos[0]])) {
                            $isExport = $dosDict[$linkedDos[0]]->type == 'export_order';
                        }

                        $remainingQty = $isExport
                            ? ($item->secondWeighbridge->net_weight / 1000)
                            : $item->secondWeighbridge->net_weight;
                    }

                    foreach ($linkedDos as $d_id) {
                        if (!isset($doCapacities[$d_id]))
                            continue;

                        // A truck not yet weighed can't load against a closed DO
                        if (!$item->secondWeighbridge && delivery_order_is_closed_sale($dosDict[$d_id] ?? null))
                            continue;

                        $available = max(0, $doCapacities[$d_id] - $doUsed[$d_id]);
                        $consumed = min($remainingQty, $available);

                        $doUsed[$d_id] += $consumed;
                        $remainingQty -= $consumed;

                        if ($remainingQty <= 0)
                            break;
                    }
                }
            }

            $result = ['capacities' => $doCapacities, 'used' => $doUsed, 'dos' => $dosDict];
            if ($group !== null) {
                $set['done'][$group] = $result;
            }
        }
        unset($set);

        $balanceCache[$cacheKey] = delivery_order_is_closed_sale($result['dos'][$delivery_order_id] ?? null)
            ? 0
            : max(0, $result['capacities'][$delivery_order_id] - $result['used'][$delivery_order_id]);

        return $balanceCache[$cacheKey];
    }
}

if (!function_exists("getTaxById")) {
    function getTaxPercentageById($tax_id)
    {
        $tax = Tax::find($tax_id);
        return $tax->percentage ?? 0;
    }
}

if (!function_exists("getItem")) {
    function getItem($item_id)
    {
        $product = Product::find($item_id);
        return $product;
    }
}


if (!function_exists("getAllItems")) {
    function getAllItems()
    {
        return Product::all();
    }
}



if (!function_exists("getAllColors")) {
    function getAllColors()
    {
        return Color::where('status', 1)->get();
    }
}

if (!function_exists("getColorById")) {
    function getColorById($id)
    {
        return Color::where("id", $id)->where('status', 1)->first();
    }
}

if (!function_exists("getAllSizes")) {
    function getAllSizes()
    {
        return Size::where('status', 1)->get();
    }
}

if (!function_exists("getAllBrands")) {
    function getAllBrands()
    {
        return Brands::where('status', 'active')->get();
    }
}

if (!function_exists("getBrandById")) {
    function getBrandById($id)
    {
        return Brands::where("id", $id)->where('status', 'active')->first();
    }
}


if (!function_exists("getSizeById")) {
    function getSizeById($id)
    {
        return Size::where("id", $id)->where('status', 1)->first();
    }
}

if (!function_exists('image_path')) {
    function image_path($path)
    {
        // Path to the placeholder image
        $placeholder = asset('management/placeholder.png');

        // Check if the given path is null or the file doesn't exist
        if (empty($path) || !File::exists(public_path($path))) {
            return $placeholder;
        }

        // Return the asset path if the file exists
        return asset($path);
    }
}

if (!function_exists("job_orders")) {
    function job_orders()
    {
        return JobOrder::all();
    }
}

if (!function_exists('getMenu')) {

    function getMenu()
    {
        $menus = Menu::leftJoin('permissions', 'permissions.id', 'menus.permission_id')
            ->where('menus.parent_id', 2000000)
            ->latest()
            ->select('permissions.name as permission_name', 'menus.*')
            ->get();
        return $menus;
    }
}

if (!function_exists('generateUniqueNumber')) {
    function generateUniqueNumber($tableName, $prefix = null, $company_id = null, $uniqueColumn = 'unique_no', $useCompanyId = true)
    {
        // If company_id is null, use the authenticated user's current company ID
        if (is_null($company_id) && $useCompanyId) {
            $company_id = auth()->user()?->current_company_id ?? 1;
        }

        // Get the latest record from the table
        $latestRecord = DB::table($tableName)
            ->when($company_id, function ($query) use ($company_id) {
                return $query->where('company_id', $company_id);
            })
            ->orderBy($uniqueColumn, 'desc')
            ->first();

        // Extract the last unique number
        if ($prefix) {
            $lastUniqueNo = $latestRecord ? intval(substr($latestRecord->{$uniqueColumn}, strlen($prefix))) : 0;
        } else {
            $lastUniqueNo = $latestRecord ? intval($latestRecord->{$uniqueColumn}) : 0;
        }

        // Generate the new unique number
        $newUniqueNo = $lastUniqueNo + 1;

        // Format the unique number with prefix (if prefix is not null)
        if ($prefix) {
            $formattedUniqueNo = $prefix . str_pad($newUniqueNo, 6, '0', STR_PAD_LEFT);
        } else {
            $formattedUniqueNo = str_pad($newUniqueNo, 6, '0', STR_PAD_LEFT);
        }

        return $formattedUniqueNo;
    }
}

function generateUniqueNumberByDate($tableName, $prefix = null, $company_id = null, $uniqueColumn = 'unique_no', $useCompanyId = true)
{
    if (is_null($company_id) && $useCompanyId) {
        $company_id = auth()->user()->current_company_id;
    }

    $latestRecord = DB::table($tableName)
        ->when($company_id, function ($query) use ($company_id) {
            return $query->where('company_id', $company_id);
        })
        ->when($prefix, function ($query) use ($prefix, $uniqueColumn) {
            return $query->where($uniqueColumn, 'like', $prefix . '%');
        })
        ->orderBy($uniqueColumn, 'desc')
        ->first();

    $lastUniqueNo = $latestRecord ? intval(substr($latestRecord->{$uniqueColumn}, strlen($prefix))) : 0;
    $newUniqueNo = $lastUniqueNo + 1;

    return $prefix
        ? $prefix . str_pad($newUniqueNo, 6, '0', STR_PAD_LEFT)
        : str_pad($newUniqueNo, 6, '0', STR_PAD_LEFT);
}

function generateLocationBasedCode($tableName, $locationCode = 'KHI', $company_id = null, $uniqueColumn = 'unique_no')
{
    if (is_null($company_id)) {
        // $company_id = auth()->user()->current_company_id;
    }

    $month = date('m');
    $year = date('Y');

    $searchPattern = $locationCode . '-' . $month . '-' . $year . '-%';

    $latestRecord = DB::table($tableName)
        ->when($company_id, function ($query) use ($company_id) {
            return $query->where('company_id', $company_id);
        })
        ->where($uniqueColumn, 'like', $searchPattern)
        ->orderBy($uniqueColumn, 'desc')
        ->first();

    $lastNumber = $latestRecord
        ? intval(substr($latestRecord->{$uniqueColumn}, -5))
        : 0;

    $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);

    return $locationCode . '-' . $month . '-' . $year . '-' . $newNumber;
}

function generateCode($tableName, $prefix, $company_id = null, $uniqueColumn = 'unique_no')
{
    if (is_null($company_id)) {
        // $company_id = auth()->user()->current_company_id;
    }

    $month = date('m');
    $year = date('Y');

    $searchPattern = $prefix . '-' . $month . '-' . $year . '-%';

    $latestRecord = DB::table($tableName)
        ->when($company_id, function ($query) use ($company_id) {
            return $query->where('company_id', $company_id);
        })
        ->where($uniqueColumn, 'like', $searchPattern)
        ->orderBy($uniqueColumn, 'desc')
        ->first();

    $lastNumber = $latestRecord
        ? intval(substr($latestRecord->{$uniqueColumn}, -5))
        : 0;

    $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);

    return $prefix . '-' . $month . '-' . $year . '-' . $newNumber;
}

function generateTicketNoWithDateFormat($tableName, $locationCode = 'LOC', $company_id = null, $uniqueColumn = 'unique_no')
{
    if (is_null($company_id)) {
        $company_id = auth()->user()->current_company_id;
    }

    $datePart = date('m-d-Y');

    $latestRecord = DB::table($tableName)
        ->when($company_id, function ($query) use ($company_id) {
            return $query->where('company_id', $company_id);
        })
        ->where($uniqueColumn, 'like', $locationCode . '-%-' . $datePart)
        ->orderBy($uniqueColumn, 'desc')
        ->first();

    $lastNumber = $latestRecord
        ? intval(substr($latestRecord->{$uniqueColumn}, strlen($locationCode) + 1, 3))
        : 0;

    $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);

    return $locationCode . '-' . $newNumber . '-' . $datePart;
}


function generateUniversalUniqueNo($tableName, $options = [])
{
    $prefix = $options['prefix'] ?? null;
    $locationCode = $options['location'] ?? null;
    $company_id = $options['company_id'] ?? auth()->user()->current_company_id;
    $uniqueColumn = $options['column'] ?? 'unique_no';

    $withDate = $options['with_date'] ?? false;
    $customDate = $options['custom_date'] ?? null;
    $dateFormat = $options['date_format'] ?? 'm-d-Y';

    $padLength = $options['pad'] ?? 4;
    $separator = $options['separator'] ?? '-';

    $serialAtEnd = $options['serial_at_end'] ?? false;

    // -------------------------------
    // DATE
    // -------------------------------
    if ($withDate) {
        $datePart = $customDate ? date($dateFormat, strtotime($customDate)) : date($dateFormat);
    } else {
        $datePart = null;
    }

    // ----------------------------------
    // LIKE PATTERN
    // ----------------------------------
    $patternParts = [];

    if ($prefix)
        $patternParts[] = $prefix;
    if ($locationCode)
        $patternParts[] = $locationCode;
    if ($withDate)
        $patternParts[] = $datePart;

    // SERIAL POSITION
    if ($serialAtEnd == false) {
        // SERIAL COMES **BEFORE** DATE
        array_splice($patternParts, (count($patternParts) - ($withDate ? 1 : 0)), 0, '%');
    } else {
        // SERIAL COMES **AT END**
        $patternParts[] = '%';
    }

    $pattern = implode($separator, $patternParts);

    // ----------------------------------
    // GET LAST RECORD
    // ----------------------------------
    $latestRecord = DB::table($tableName)
        ->when($company_id, fn($q) => $q->where('company_id', $company_id))
        ->where($uniqueColumn, 'like', $pattern)
        ->orderBy($uniqueColumn, 'desc')
        ->first();

    // ----------------------------------
    // LAST NUMBER
    // ----------------------------------
    $lastNumber = 0;

    if ($latestRecord) {
        preg_match('/(\d+)$/', $latestRecord->{$uniqueColumn}, $m);
        $lastNumber = isset($m[1]) ? intval($m[1]) : 0;
    }

    $newNumber = str_pad($lastNumber + 1, $padLength, '0', STR_PAD_LEFT);

    // ----------------------------------
    // FINAL BUILD (SERIAL POSITION FIXED)
    // ----------------------------------
    $final = [];

    if ($serialAtEnd == false) {
        // SERIAL comes BEFORE date
        if ($prefix)
            $final[] = $prefix;
        if ($locationCode)
            $final[] = $locationCode;
        $final[] = $newNumber;
        if ($withDate)
            $final[] = $datePart;
    } else {
        // SERIAL comes at END
        if ($prefix)
            $final[] = $prefix;
        if ($locationCode)
            $final[] = $locationCode;
        if ($withDate)
            $final[] = $datePart;
        $final[] = $newNumber;
    }

    return implode($separator, $final);
}



if (!function_exists('formatEnumValue')) {
    function formatEnumValue($value)
    {
        return ucwords(
            str_replace('_', ' ', str_replace('-', ' ', $value))
        );
    }
}

function convertToBoolean($value)
{
    return ($value == 'on') ? 1 : 0;
}

// if (!function_exists('getDeductionSuggestion')) {
//     function getDeductionSuggestion($productSlabTypeId, $productId, $inspectionResult)
//     {
//         //dd($productSlabTypeId, $productId, $inspectionResult);
//         return \App\Models\Master\ProductSlab::where('product_slab_type_id', $productSlabTypeId)
//             ->where('product_id', $productId)
//             ->where('from', '<=', $inspectionResult ?? 0)
//             ->where('to', '>=', $inspectionResult ?? 0)
//             ->where('status', 'active') // Assuming active slabs have status = 1
//             ->select('deduction_type', 'deduction_value')
//             ->first();
//     }
// }

function getParamsForAccountCreation($companyId, $accName, $pAccName, $isOperational = 'yes')
{
    $account = Account::where('name', $pAccName)->first();

    return ['name' => $accName, 'company_id' => $companyId, 'account_type' => $account->account_type ?? 'debit', 'table_name' => $pAccName, 'is_operational' => $isOperational ?? 'yes', 'parent_id' => $account->id ?? NULL, 'request_account_id' => 0];
}

function getParamsForAccountCreationByPath($companyId, $accName, $path, $referenceTableName, $isOperational = 'yes')
{
    $account = Account::where('hierarchy_path', $path)->first();

    return ['name' => $accName, 'company_id' => $companyId, 'account_type' => $account->account_type ?? 'debit', 'table_name' => $referenceTableName, 'is_operational' => $isOperational ?? 'yes', 'parent_id' => $account->id ?? NULL, 'request_account_id' => 0];
}


function get_product_by_category($id)
{
    $Product = Product::with('unitOfMeasure')->where('category_id', $id)->get();

    return $Product;
}

function get_product_by_id($id)
{
    $product = Product::with("unitOfMeasure")->where("id", $id)->get();
    return $product;
}


function get_customer_name($customer_id)
{
    $customer = Customer::where("id", $customer_id)->first();
    return $customer?->name ?? "";
}

function get_inquiry_reference_number($inquiry_id)
{
    return SalesInquiry::find($inquiry_id)->value("inquiry_no");
}

function get_payment_term($payment_term_id)
{
    return PaymentTerm::select("id", "desc")->where('status', 'active')->where("id", $payment_term_id)->first();
}

function get_locations($userId = null)
{
    // $CompanyLocation = CompanyLocation::all();

    // return $CompanyLocation;
    $user = $userId ? User::find($userId) : auth()->user();

    if (!$user) {
        return CompanyLocation::all();
    }

    $locationIds = [];

    // 1. Direct company_location_ids on users table
    if (!empty($user->company_location_ids)) {
        $ids = is_array($user->company_location_ids)
            ? $user->company_location_ids
            : (json_decode($user->company_location_ids, true) ?: []);
        $locationIds = array_merge($locationIds, $ids);
    }

    // 2. Company pivot locations
    if ($user->relationLoaded('companies') || $user->companies()->exists()) {
        if (!empty($user->current_company_id)) {
            $currCompany = $user->companies->where('id', $user->current_company_id)->first();
            if ($currCompany && !empty($currCompany->pivot?->locations)) {
                $pLocs = json_decode($currCompany->pivot->locations, true);
                if (is_array($pLocs)) {
                    $locationIds = array_merge($locationIds, $pLocs);
                }
            }
        }

        if (empty($locationIds)) {
            foreach ($user->companies as $comp) {
                if (!empty($comp->pivot?->locations)) {
                    $pLocs = json_decode($comp->pivot->locations, true);
                    if (is_array($pLocs)) {
                        $locationIds = array_merge($locationIds, $pLocs);
                    }
                }
            }
        }
    }

    // 3. Fallback to single company_location_id if present
    if (!empty($user->company_location_id)) {
        $locationIds[] = $user->company_location_id;
    }

    // Normalize IDs to unique integers
    $locationIds = array_values(array_unique(array_filter(array_map('intval', $locationIds))));

    if (!empty($locationIds)) {
        return CompanyLocation::whereIn('id', $locationIds)->get();
    }

    // If super-admin has no specific locations assigned, allow all
    if ($user->user_type === 'super-admin') {
        return CompanyLocation::all();
    }

    // If regular user has no assigned locations, return empty collection
    return CompanyLocation::whereIn('id', [])->get();
}

function get_so_locations($so_id)
{
    $saleOrder = SalesOrder::find($so_id);
    $locations = $saleOrder->locations->pluck('location_id')->toArray();
    $companyLocations = CompanyLocation::whereIn('id', $locations)->get();
    return $companyLocations;
}


function get_arrival_locations()
{
    $ArrivalLocations = ArrivalLocation::all();
    return $ArrivalLocations;
}

function get_sub_arrival_locations()
{
    return ArrivalSubLocation::all();
}


function get_arrivals_by($location_id)
{
    $arrivals = ArrivalLocation::where("company_location_id", $location_id)->get();
    return $arrivals;
}


function get_arrival($arrival_id)
{
    $arrival = ArrivalLocation::find($arrival_id);
    return $arrival;
}

function get_sub_arrivals_by($arrival_id)
{
    $sub_arrival = ArrivalSubLocation::where("arrival_location_id", $arrival_id)->get();
    return $sub_arrival;
}

function get_sub_arrivals_by_multiple($arrival_ids)
{
    if (empty($arrival_ids))
        return collect();
    $sub_arrivals = ArrivalSubLocation::whereIn("arrival_location_id", $arrival_ids)->get();
    return $sub_arrivals;
}

function get_location_name_by_id($company_location_id)
{
    return CompanyLocation::where("id", $company_location_id)->value("name");
}


function get_location_id_by_name($location_id)
{
    $location = CompanyLocation::find($location_id);
    return $location->id;
}



function get_arrival_name_by_id($arrival_id)
{
    return ArrivalLocation::where("id", $arrival_id)->value("name");
}


function get_storage_name_by_id($storage_id)
{
    return ArrivalSubLocation::where("id", $storage_id)->value("name");
}

function delivery_order_balance($sale_order_data_id)
{
    $soData = SalesOrderData::find($sale_order_data_id);
    if (!$soData) {
        return 0;
    }

    $doDataRecords = DeliveryOrderData::where("so_data_id", $sale_order_data_id)
        ->whereHas('delivery_order', function ($q) {
            $q->where('am_approval_status', '!=', 'rejected')
                ->where(function ($query) {
                    $query->whereNull('is_auto_created_from_so')
                        ->orWhere('is_auto_created_from_so', '!=', 1);
                });
        })
        ->with('delivery_order')
        ->get();

    $spentBags = 0;
    foreach ($doDataRecords as $doData) {
        $do = $doData->delivery_order;
        if (!$do) {
            continue;
        }

        $isActive = ($do->do_status === 'active');

        $dcBags = (float) \App\Models\Sales\DeliveryChallanData::where('do_data_id', $doData->id)
            ->whereHas('deliveryChallan', function ($q) {
                $q->where('am_approval_status', '!=', 'rejected');
            })
            ->sum('no_of_bags');

        $dcQty = (float) \App\Models\Sales\DeliveryChallanData::where('do_data_id', $doData->id)
            ->whereHas('deliveryChallan', function ($q) {
                $q->where('am_approval_status', '!=', 'rejected');
            })
            ->sum('qty');

        if ($dcBags <= 0 && $dcQty > 0) {
            $bagSize = (float) ($doData->bag_size ?: ($soData->bag_size ?: 50));
            $dcBags = $bagSize > 0 ? ($dcQty / $bagSize) : 0;
        }

        if ($isActive) {
            // When DO is active, another truck/LP can still be created under this DO,
            // so it holds its bags (less the part its money was already taken out for)
            $spentBags += max(delivery_order_line_allowed_share($do->id, (float) ($doData->no_of_bags ?? 0)), $dcBags);
        } else {
            // When DO is not active (closed / inactive), no more trucks can be made,
            // so only the DC bags and the bags of a weighed truck still going are counted
            $weighedQty = delivery_order_line_weighed_qty($do->id, $doData);
            $bagSize = (float) ($doData->bag_size ?: ($soData->bag_size ?: 50));
            $spentBags += $dcBags + ($bagSize > 0 ? $weighedQty / $bagSize : 0);
        }
    }

    $able_to_spend = (float) $soData->no_of_bags;
    $spentBags += $able_to_spend * sale_order_adjusted_ratio($soData);
    $balance = $able_to_spend - $spentBags;

    // If there is still QTY balance remaining, ensure at least proportional bags are available
    $qtyBalance = delivery_order_qty_balance($sale_order_data_id);
    if ($qtyBalance > 0 && $balance <= 0) {
        $bagSize = (float) ($soData->bag_size ?: 50);
        $balance = $bagSize > 0 ? ceil($qtyBalance / $bagSize) : 1;
    }

    return max(0, (int) round($balance));
}

function get_delivery_order_refund_stats($delivery_order_id)
{
    $do = DeliveryOrder::withoutGlobalScopes()
        ->with(['delivery_order_data', 'exportPackingItems'])
        ->find($delivery_order_id);

    if (!$do) {
        return [
            'total_value' => 0,
            'total_qty' => 0,
            'total_bags' => 0,
            'refunded_amount' => 0,
            'dpv_amount' => 0,
            'jv_amount' => 0,
            'refunded_qty' => 0,
            'refunded_bags' => 0,
            'is_fully_refunded' => false,
            'remaining_allowed_qty' => 0,
            'remaining_allowed_bags' => 0,
            'remaining_allowed_value' => 0,
        ];
    }

    $isExport = ($do->type === 'export_order');
    if ($isExport) {
        $totalQty = (float) $do->exportPackingItems->sum('metric_tons');
        $totalBags = $totalQty;
        $totalValue = (float) ($do->advance_amount ?: 0);
        $effectiveValue = $totalValue;
    } else {
        $totalQty = (float) $do->delivery_order_data->sum('qty');
        $totalBags = (float) $do->delivery_order_data->sum('no_of_bags');
        $totalValue = (float) $do->delivery_order_data->sum(function ($d) {
            return (float)$d->qty * (float)$d->rate;
        });

        $attachedRvAmount = (float) \Illuminate\Support\Facades\DB::table('delivery_order_receipt_voucher')
            ->where('delivery_order_id', $do->id)
            ->sum('amount');

        // The true value of a Delivery Order is the value of its goods (delivery_order_data).
        // If goods value is 0 (fallback), use attached net RV or net advance amount.
        // It must NOT exceed goods value, because advance_amount can include withhold that is not part of DO goods.
        if ($totalValue > 0) {
            $effectiveValue = $totalValue;
        } elseif ($attachedRvAmount > 0) {
            $effectiveValue = $attachedRvAmount;
        } else {
            $effectiveValue = (float) max(0, ($do->advance_amount ?? 0) - ($do->withhold_amount ?? 0));
        }
    }

    // A DO edited after a JV / DPV on it picked its RVs again from what was left, so that earlier
    // adjustment is already out of its advance and must not cut its deliverable qty a second time
    $attachedAt = (!$isExport && $do->so_id) ? app(\App\Services\SaleAdvanceBalanceService::class)->doAttachedAt($do->id) : null;

    $dpvRefund = (float) \App\Models\PaymentVoucherData::where('delivery_order_id', $do->id)
        ->whereHas('paymentVoucher', function ($q) use ($attachedAt) {
            $q->whereNull('deleted_at');
            $q->where('am_approval_status', '!=', 'rejected');
            if ($attachedAt) {
                $q->where('created_at', '>=', $attachedAt);
            }
        })
        ->sum('amount');

    $jvAdjusted = (float) \App\Models\JournalVoucherDetail::where('delivery_order_id', $do->id)
        ->where('debit_amount', '>', 0)
        ->whereHas('journalVoucher', function ($q) use ($attachedAt) {
            $q->whereNull('deleted_at');
            $q->where('am_approval_status', '!=', 'rejected');
            if ($attachedAt) {
                $q->where('created_at', '>=', $attachedAt);
            }
        })
        ->sum('debit_amount');

    $settlementAdjusted = (float) \Illuminate\Support\Facades\DB::table('settlement_adjustments')
        ->where('reference_type', 'delivery_order')
        ->where('reference_id', $do->id)
        ->sum('amount');

    $totalRefundedAmount = max($dpvRefund + $jvAdjusted, $settlementAdjusted);

    // Money taken out at SO level beyond what was free leaves this DO short: its goods can't go without it
    if (!$isExport && $do->so_id && $do->do_status !== 'closed') {
        $totalRefundedAmount += app(\App\Services\SaleAdvanceBalanceService::class)->doMoneyShortfall($do->id);
    }

    $refundedQty = 0;
    $refundedBags = 0;
    $isFullyRefunded = false;

    if ($effectiveValue > 0 && $totalRefundedAmount > 0) {
        if ($totalRefundedAmount >= ($effectiveValue - 0.01)) {
            $refundedQty = $totalQty;
            $refundedBags = $totalBags;
            $isFullyRefunded = true;
        } else {
            $ratio = min(1.0, $totalRefundedAmount / $effectiveValue);
            $refundedQty = $ratio * $totalQty;
            $refundedBags = $ratio * $totalBags;
        }
    } elseif ($totalRefundedAmount > 0 && $effectiveValue <= 0) {
        $refundedQty = $totalQty;
        $refundedBags = $totalBags;
        $isFullyRefunded = true;
    }

    $remainingAllowedQty = max(0, $totalQty - $refundedQty);
    $remainingAllowedBags = max(0, $totalBags - $refundedBags);
    $remainingAllowedValue = max(0, $effectiveValue - $totalRefundedAmount);

    return [
        'total_value' => $effectiveValue,
        'total_qty' => $totalQty,
        'total_bags' => $totalBags,
        'refunded_amount' => $totalRefundedAmount,
        'dpv_amount' => $dpvRefund,
        'jv_amount' => $jvAdjusted,
        'refunded_qty' => $refundedQty,
        'refunded_bags' => $refundedBags,
        'is_fully_refunded' => $isFullyRefunded,
        'remaining_allowed_qty' => $remainingAllowedQty,
        'remaining_allowed_bags' => $remainingAllowedBags,
        'remaining_allowed_value' => $remainingAllowedValue,
    ];
}

/** Export orders have their own flow and aren't part of the sale DO close rule. */
function delivery_order_is_closed_sale($delivery_order): bool
{
    return $delivery_order && $delivery_order->do_status === 'closed' && $delivery_order->type !== 'export_order';
}

/** This DO line's part of the qty weighed at Second Weighbridge that has no challan yet. */
function delivery_order_line_weighed_qty($delivery_order_id, $doData): float
{
    $weighed = app(\App\Services\SaleAdvanceBalanceService::class)->weighedQtyWithoutChallan([$delivery_order_id])[$delivery_order_id] ?? 0;
    if ($weighed <= 0) {
        return 0;
    }

    $doQty = (float) DeliveryOrderData::where('delivery_order_id', $delivery_order_id)->sum('qty');

    return $doQty > 0 ? $weighed * ((float) $doData->qty / $doQty) : 0;
}

function delivery_order_has_loading_program($delivery_order_id)
{
    if (empty($delivery_order_id)) {
        return false;
    }

    return \Illuminate\Support\Facades\DB::table('loading_programs')->where('delivery_order_id', $delivery_order_id)->exists()
        || \Illuminate\Support\Facades\DB::table('loading_program_delivery_order')->where('delivery_order_id', $delivery_order_id)->exists()
        || \Illuminate\Support\Facades\DB::table('loading_program_items')->where('delivery_order_id', $delivery_order_id)->exists()
        || \Illuminate\Support\Facades\DB::table('loading_program_item_delivery_order')->where('delivery_order_id', $delivery_order_id)->exists();
}

function get_second_weighbridge_balance(LoadingSlip $loadingSlip, $delivery_order_id = null)
{
    $item = $loadingSlip->loadingProgramItem;
    $deliveryOrders = collect();

    // If a specific DO is requested, use it
    if ($delivery_order_id) {
        $deliveryOrders->push(
            DeliveryOrder::withoutGlobalScopes()
                ->with(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge'])
                ->find($delivery_order_id)
        );
    }
    // Otherwise, if the ticket (item) has multiple DOs, use all of them (Aggregate Balance)
    elseif ($item) {
        $deliveryOrders = $item->deliveryOrders()->withoutGlobalScopes()->get();
        if ($item->exportLoadingProgram) {
            $deliveryOrders = $deliveryOrders->merge($item->exportLoadingProgram->deliveryOrders()->withoutGlobalScopes()->get());
            if ($item->exportLoadingProgram->deliveryOrder) {
                $deliveryOrders->push($item->exportLoadingProgram->deliveryOrder);
            }
        }
        $deliveryOrders = $deliveryOrders->filter()->unique('id')->values();
        $deliveryOrders->loadMissing(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge']);
    }
    // Fallback to the single DO on the loading slip if it exists
    elseif ($loadingSlip->deliveryOrder) {
        $deliveryOrders->push($loadingSlip->deliveryOrder->loadMissing(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge']));
    }

    if ($deliveryOrders->isEmpty()) {
        return 0;
    }

    $overall_quantities = 0;
    $spent_quantities = 0;

    foreach ($deliveryOrders as $do) {
        if (!$do)
            continue;
        // Truck on two DOs: a closed DO adds nothing, only the open DO's qty can still load
        if (delivery_order_is_closed_sale($do))
            continue;
        $refundStats = get_delivery_order_refund_stats($do->id);
        $allowedQty = (float) $refundStats['remaining_allowed_qty'];

        if ($do->type == 'export_order') {
            $overall_quantities += $allowedQty;
            $spent_quantities += ($do->saleSecondWeighbridge->sum("net_weight") / 1000);
        } else {
            $overall_quantities += $allowedQty;
            $spent_quantities += $do->saleSecondWeighbridge->sum("net_weight");
        }
    }

    return max(0, $overall_quantities - $spent_quantities);
}

function get_second_weighbridge_balance_by_delivery_order($delivery_order_id)
{
    $delivery_order = DeliveryOrder::withoutGlobalScopes()->with(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge'])->find($delivery_order_id);
    if (!$delivery_order || delivery_order_is_closed_sale($delivery_order))
        return 0;

    $refundStats = get_delivery_order_refund_stats($delivery_order_id);
    $overall_quantities = (float) $refundStats['remaining_allowed_qty'];

    if ($delivery_order->type == 'export_order') {
        $spent_quantities = $delivery_order->saleSecondWeighbridge->sum("net_weight") / 1000;
    } else {
        $spent_quantities = $delivery_order->saleSecondWeighbridge->sum("net_weight");
    }

    return max(0, $overall_quantities - $spent_quantities);
}

function get_second_weighbridge_balance_kg(LoadingSlip $loadingSlip, $delivery_order_id = null)
{
    $item = $loadingSlip->loadingProgramItem;
    $deliveryOrders = collect();

    if ($delivery_order_id) {
        $deliveryOrders->push(
            DeliveryOrder::withoutGlobalScopes()
                ->with(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge'])
                ->find($delivery_order_id)
        );
    } elseif ($item) {
        $deliveryOrders = $item->deliveryOrders()->withoutGlobalScopes()->get();
        if ($item->exportLoadingProgram) {
            $deliveryOrders = $deliveryOrders->merge($item->exportLoadingProgram->deliveryOrders()->withoutGlobalScopes()->get());
            if ($item->exportLoadingProgram->deliveryOrder) {
                $deliveryOrders->push($item->exportLoadingProgram->deliveryOrder);
            }
        }
        $deliveryOrders = $deliveryOrders->filter()->unique('id')->values();
        $deliveryOrders->loadMissing(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge']);
    } elseif ($loadingSlip->deliveryOrder) {
        $deliveryOrders->push($loadingSlip->deliveryOrder->loadMissing(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge']));
    }

    if ($deliveryOrders->isEmpty()) {
        return 0;
    }

    $overallQuantitiesKg = 0;
    $spentQuantitiesKg = 0;

    foreach ($deliveryOrders as $do) {
        if (!$do) {
            continue;
        }

        if ($do->type == 'export_order') {
            $overallQuantitiesKg += ($do->exportPackingItems->sum('metric_tons') * 1000);
        } else {
            $overallQuantitiesKg += $do->delivery_order_data->sum('qty');
        }

        $spentQuantitiesKg += $do->saleSecondWeighbridge->sum('net_weight');
    }

    return $overallQuantitiesKg - $spentQuantitiesKg;
}

function get_second_weighbridge_balance_by_delivery_order_kg($delivery_order_id)
{
    $delivery_order = DeliveryOrder::withoutGlobalScopes()
        ->with(['delivery_order_data', 'exportPackingItems', 'saleSecondWeighbridge'])
        ->find($delivery_order_id);

    if (!$delivery_order) {
        return 0;
    }

    if ($delivery_order->type == 'export_order') {
        $overallQuantitiesKg = $delivery_order->exportPackingItems->sum('metric_tons') * 1000;
    } else {
        $overallQuantitiesKg = $delivery_order->delivery_order_data->sum('qty');
    }

    $spentQuantitiesKg = $delivery_order->saleSecondWeighbridge->sum('net_weight');

    return $overallQuantitiesKg - $spentQuantitiesKg;
}

/**
 * Export only: empty/extra bags weight of trucks already weighed (second weighbridge) on these DOs.
 * Their net weight includes the bags, so this is added back to the DO balance:
 * Balance = DO qty + bags of weighed trucks - net weight of weighed trucks.
 * Each weighbridge's bags count once, on the DO that got its first allocation.
 */
function export_weighed_bags_weight_kg(array $deliveryOrderIds, $excludeSecondWeighbridgeId = null): float
{
    $deliveryOrderIds = array_values(array_filter(array_map('intval', $deliveryOrderIds)));
    if (empty($deliveryOrderIds)) {
        return 0;
    }

    $weighbridgeIds = \App\Models\Sales\SecondWeighbridgeItem::whereIn('delivery_order_id', $deliveryOrderIds)
        ->when($excludeSecondWeighbridgeId, fn ($q) => $q->where('second_weighbridge_id', '!=', $excludeSecondWeighbridgeId))
        ->distinct()
        ->pluck('second_weighbridge_id');

    if ($weighbridgeIds->isEmpty()) {
        return 0;
    }

    $countedIds = \App\Models\Sales\SecondWeighbridgeItem::whereIn('second_weighbridge_id', $weighbridgeIds)
        ->orderBy('id')
        ->get(['id', 'second_weighbridge_id', 'delivery_order_id'])
        ->groupBy('second_weighbridge_id')
        ->filter(fn ($items) => in_array((int) $items->first()->delivery_order_id, $deliveryOrderIds, true))
        ->keys();

    return (float) \App\Models\Export\ExportSecondWeighbridge::with('loadingSlip')
        ->whereIn('id', $countedIds)
        ->get()
        ->sum(fn ($wb) => $wb->loadingSlip ? (float) $wb->loadingSlip->extraEmptyBagsWeightInfo()['weight_kg'] : 0);
}

/**
 * Export only: ticket balance in KG with the bags of already weighed trucks added back.
 * Pass the weighbridge being edited so its own bags aren't counted twice.
 */
function export_second_weighbridge_balance_kg(LoadingSlip $loadingSlip, $excludeSecondWeighbridgeId = null): float
{
    $item = $loadingSlip->loadingProgramItem;
    $deliveryOrderIds = collect();

    if ($item) {
        $deliveryOrderIds = $item->deliveryOrders()->withoutGlobalScopes()->pluck('delivery_order.id');
        if ($item->exportLoadingProgram) {
            $deliveryOrderIds = $deliveryOrderIds
                ->merge($item->exportLoadingProgram->deliveryOrders()->withoutGlobalScopes()->pluck('delivery_order.id'))
                ->push($item->exportLoadingProgram->deliveryOrder?->id);
        }
    } elseif ($loadingSlip->delivery_order_id) {
        $deliveryOrderIds->push($loadingSlip->delivery_order_id);
    }

    return (float) get_second_weighbridge_balance_kg($loadingSlip)
        + export_weighed_bags_weight_kg($deliveryOrderIds->filter()->unique()->all(), $excludeSecondWeighbridgeId);
}


function receipt_voucher_balance($reference_id, $type = "sale_order", $exclude_receipt_voucher_id = null)
{
    // A rejected (or deleted) RV hasn't taken anything from the order, so it doesn't reduce the balance
    $query = ReceiptVoucherItem::where("reference_id", $reference_id)->where("reference_type", $type)
        ->whereHas('receiptVoucher', fn ($q) => $q->where('am_approval_status', '!=', 'rejected'));
    if ($exclude_receipt_voucher_id) {
        $query->where("receipt_voucher_id", "!=", $exclude_receipt_voucher_id);
    }
    $data = $query->get();
    $total_spent = $data->sum(callback: "amount");
    if ($type == "sale_order") {
        $total_overall_amount = SalesOrderData::where('sale_order_id', $reference_id)
            ->selectRaw('SUM(qty * rate) as total')
            ->value('total');

        $soDoIds = \Illuminate\Support\Facades\DB::table('delivery_order')
            ->where('so_id', $reference_id)
            ->where('am_approval_status', '!=', 'rejected')
            ->pluck('id')
            ->toArray();

        $creditJvs = (float) \Illuminate\Support\Facades\DB::table('journal_voucher_details')
            ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
            ->whereNull('journal_vouchers.deleted_at')
            ->whereNull('journal_voucher_details.deleted_at')
            ->where('journal_vouchers.am_approval_status', '!=', 'rejected')
            ->where(function ($q) use ($reference_id, $soDoIds) {
                $q->where('journal_voucher_details.sales_order_id', $reference_id);
                if (!empty($soDoIds)) {
                    $q->orWhereIn('journal_voucher_details.delivery_order_id', $soDoIds);
                }
            })
            ->sum('journal_voucher_details.credit_amount');

        // A debit or refund takes the same value off the order and off the money received, so it doesn't change the room left.
        $total_spent += $creditJvs;
    } else {
        $total_overall_amount = SalesInvoiceData::where('sales_invoice_id', $reference_id)
            ->selectRaw('SUM(net_amount) as total')
            ->value('total');
    }

    $balance = round($total_overall_amount - $total_spent, 2);

    if (abs($balance) < 0.01) {
        $balance = 0;
    }

    return $balance;
}

function delivery_order_bags_used($sale_order_data_id)
{
    $data = DeliveryOrderData::where("so_data_id", $sale_order_data_id)->get();

    $spent = $data->sum("no_of_bags");
    return $spent;
}


function delivery_challan_bags_used($delivery_order_data_id)
{
    $data = DeliveryChallanData::where("do_data_id", $delivery_order_data_id)->get();

    $spent = $data->sum("no_of_bags");
    return $spent;
}

function delivery_challan_balance($delivery_order_data_id)
{
    $data = DeliveryChallanData::where("do_data_id", $delivery_order_data_id)->get();

    $spent = $data->sum("no_of_bags");
    $able_to_spend = (DeliveryOrderData::where("id", $delivery_order_data_id)->first())->no_of_bags;
    $balance = (int) $able_to_spend - (int) $spent;

    return $balance;
}


function sales_invoice_balance($delivery_challan_data_id)
{
    $data = SalesInvoiceData::where("dc_data_id", $delivery_challan_data_id)->get();

    $spent = $data->sum("no_of_bags");
    $able_to_spend = (DeliveryChallanData::where("id", $delivery_challan_data_id)->first())->no_of_bags;
    $balance = (int) $able_to_spend - (int) $spent;

    return $balance;
}

function sale_return_balance($sale_invoice_data_id)
{
    $data = SaleReturnData::where("sale_invoice_data_id", $sale_invoice_data_id)->get();

    $spent = $data->sum("no_of_bags");
    $siData = SalesInvoiceData::where("id", $sale_invoice_data_id)->first();
    if ($siData) {
        $able_to_spend = $siData->no_of_bags;
    } else {
        $dcData = \App\Models\Sales\DeliveryChallanData::where("id", $sale_invoice_data_id)->first();
        if ($dcData) {
            $able_to_spend = $dcData->no_of_bags;
        } else {
            $rrItem = \App\Models\Sales\ReceivingRequestItem::where("id", $sale_invoice_data_id)->first();
            $able_to_spend = $rrItem?->no_of_bags ?? 0;
        }
    }
    $balance = (int) $able_to_spend - (int) $spent;

    return $balance;
}

function sale_return_bags_used($sale_invoice_data_id)
{
    $data = SaleReturnData::where("sale_invoice_data_id", $sale_invoice_data_id)->get();

    $spent = $data->sum("no_of_bags");
    return $spent;
}

function sales_invoice_bags_used($delivery_challan_data_id)
{
    $data = SalesInvoiceData::where("dc_data_id", $delivery_challan_data_id)->get();

    $spent = $data->sum("no_of_bags");
    return $spent;
}


function get_supplier()
{
    $Supplier = Supplier::whereType('store_supplier')->get();

    return $Supplier;
}

function get_uom($id)
{
    $Product = Product::find($id);

    $name = optional($Product->unitOfMeasure)->name;
    return $name;
}

function applyTax($number, $percentage)
{
    // Ensure both inputs are numbers
    $number = floatval($number);
    $percentage = floatval($percentage);

    // Calculate deduction
    $deduction = ($percentage / 100) * $number;

    // Subtract the deduction from the original number
    $result = $number - $deduction;

    return $result;
}

function getUserParams($param)
{
    if (!auth()->check())
        return is_array($param) ? [] : null;

    $user = auth()->user();

    if (is_array($param)) {
        $result = [];
        foreach ($param as $key) {
            $result[$key] = $user->{$key} ?? null;
        }
        return $result;
    }

    return $user->{$param} ?? null;
}

if (!function_exists('getDeductionSuggestion')) {
    function getDeductionSuggestion($productSlabTypeId, $productId, $inspectionResult, $purchaseOrderID = null)
    {
        $slabs = ProductSlab::where('product_slab_type_id', $productSlabTypeId)
            ->where('status', 'active')
            ->where('product_id', $productId)
            ->orderBy('from', 'asc')
            ->get();

        if ($purchaseOrderID !== null) {
            $rmPoSlabs = ProductSlabForRmPo::where('arrival_purchase_order_id', $purchaseOrderID)
                ->where('product_id', $productId)
                ->where('product_slab_type_id', $productSlabTypeId)
                ->where('status', 'active')
                ->orderBy('from', 'asc')
                ->get();

            foreach ($rmPoSlabs as $rmPoSlab) {
                $newSlabs = collect();

                foreach ($slabs as $slab) {
                    if ($slab->to < $rmPoSlab->from || $slab->from > $rmPoSlab->to) {
                        $newSlabs->push($slab);
                        continue;
                    }

                    if ($rmPoSlab->from <= $slab->from && ($rmPoSlab->to === null || $rmPoSlab->to >= $slab->to)) {
                        $newSlabs->push((object) [
                            'from' => $slab->from,
                            'to' => $slab->to,
                            'is_tiered' => $slab->is_tiered,
                            'deduction_value' => 0,
                            'deduction_type' => $slab->deduction_type,
                        ]);
                    } else {
                        if ($slab->from < $rmPoSlab->from) {
                            $newSlabs->push((object) [
                                'from' => $slab->from,
                                'to' => $rmPoSlab->from - 1,
                                'is_tiered' => $slab->is_tiered,
                                'deduction_value' => $slab->deduction_value,
                                'deduction_type' => $slab->deduction_type,
                            ]);
                        }

                        $newSlabs->push((object) [
                            'from' => max($slab->from, $rmPoSlab->from),
                            'to' => min($slab->to ?? PHP_FLOAT_MAX, $rmPoSlab->to ?? PHP_FLOAT_MAX),
                            'is_tiered' => $slab->is_tiered,
                            'deduction_value' => 0,
                            'deduction_type' => $slab->deduction_type,
                        ]);

                        if (($slab->to === null || $slab->to > $rmPoSlab->to) && ($rmPoSlab->to !== null)) {
                            $newSlabs->push((object) [
                                'from' => $rmPoSlab->to + 1,
                                'to' => $slab->to,
                                'is_tiered' => $slab->is_tiered,
                                'deduction_value' => $slab->deduction_value,
                                'deduction_type' => $slab->deduction_type,
                            ]);
                        }
                    }
                }

                $slabs = $newSlabs;
            }
        }

        $deductionValue = 0;
        $inspectionResult = (float) ($inspectionResult ?? 0);

        foreach ($slabs as $slab) {
            $from = (float) $slab->from;
            $to = $slab->to !== null ? (float) $slab->to : null;
            $isTiered = (int) ($slab->is_tiered ?? 0);
            $deductionVal = (float) $slab->deduction_value;

            if ($inspectionResult >= $from) {
                if ($isTiered === 1) {
                    $applicableAmount = 0;

                    if ($to === null || $inspectionResult >= $to) {
                        $applicableAmount = $to - $from + 1;
                    } else {
                        $applicableAmount = $inspectionResult - $from + 1;
                    }

                    $deductionValue += $deductionVal * $applicableAmount;
                } else {
                    $deductionValue += $deductionVal;
                }
            }
        }

        return $deductionValue > 0 ? new Fluent([
            'deduction_type' => $slabs->first()->deduction_type ?? null,
            'deduction_value' => $deductionValue
        ]) : null;
    }
}





if (!function_exists('getTableData')) {
    function getTableData($table, $columns = ['*'])
    {
        $query = DB::table($table)->select($columns);

        // Check if deleted_at column exists
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->get();
    }
}

if (!function_exists('checkIfNameExists')) {
    function checkIfNameExists(string $name)
    {
        $validNames = ['Unloading Instructions', 'QC Advice', 'QC Remarks', 'Yeild (%)', 'Yield (%)'];
        return in_array($name, $validNames);
    }
}

if (!function_exists('createTransaction')) {
    /**
     * Create a new transaction
     *
     * @param float $amount
     * @param int $accountId
     * @param int $voucherTypeId
     * @param string $voucherNo
     * @param string $type (debit/credit)
     * @param string $isOpening (yes/no)
     * @param array $additionalData [optional] Additional data for the transaction
     * @throws \Exception
     */
    function createTransaction(
        float $amount,
        int $accountId,
        int $voucherTypeId,
        string $voucherNo,
        string $type = 'debit',
        string $isOpening = 'no',
        array $additionalData = []
    ) {
        try {
            if (!in_array(strtolower($type), ['debit', 'credit'])) {
                throw new \InvalidArgumentException("Transaction type must be either 'debit' or 'credit'");
            }

            if (!in_array(strtolower($isOpening), ['yes', 'no'])) {
                throw new \InvalidArgumentException("is_opening_balance must be either 'yes' or 'no'");
            }

            $account = Account::findOrFail($accountId);
            $accountUniqueNo = $account->unique_no;

            $transactionData = array_merge([
                'company_id' => auth()->user()?->current_company_id ?? session('current_company_id') ?? 1,
                'voucher_date' => now()->format('Y-m-d'),
                'amount' => $amount,
                'account_id' => $accountId,
                'account_unique_no' => $accountUniqueNo,
                'transaction_voucher_type_id' => $voucherTypeId,
                'voucher_no' => $voucherNo,
                'type' => $type,
                'is_opening_balance' => $isOpening,
                'status' => 'active',
                'created_by' => auth()->user()?->id ?? 1,
                'payment_against' => null,
                'against_reference_no' => null,
            ], $additionalData);

            // Create and return the transaction
            return Transaction::create($transactionData);
        } catch (\Exception $e) {
            // Log the error
            Log::error('Failed to create transaction: ' . $e->getMessage());
            throw $e;
        }
    }
}

if (!function_exists('createStockTransaction')) {
    /**
     * Create a new stock transaction
     *
     * @param int $productId
     * @param string $voucherType (grn/gdn/sale_return/purchase_return)
     * @param string $voucherNo
     * @param float $qty
     * @param string $type (stock-in/stock-out)
     * @param float|null $price [optional]
     * @param float|null $avgPricePerKg [optional]
     * @param string|null $narration [optional]
     * @param array $additionalData [optional] Additional data for the stock transaction
     * @throws \Exception
     */
    function createStockTransaction(
        int $productId,
        string $voucherType,
        string $voucherNo,
        float $qty,
        string $type = 'stock-in',
        ?float $price = null,
        ?float $avgPricePerKg = null,
        ?string $narration = null,
        array $additionalData = [],
        ?float $avgCostPrice = null
    ) {
        try {
            // export_in_transit / bill_of_lading: Export stock moving into and out of Stock in Transit
            $validVoucherTypes = ['grn', 'gdn', 'sale_return', 'purchase_return', 'delivery_challan', 'export_in_transit', 'bill_of_lading'];
            if (!in_array(strtolower($voucherType), $validVoucherTypes)) {
                throw new \InvalidArgumentException(
                    "Voucher type must be one of: " . implode(', ', $validVoucherTypes)
                );
            }

            if (!in_array(strtolower($type), ['stock-in', 'stock-out'])) {
                throw new \InvalidArgumentException("Stock type must be either 'stock-in' or 'stock-out'");
            }

            if ($qty <= 0) {
                throw new \InvalidArgumentException("Quantity must be greater than 0");
            }

            $stockData = array_merge([
                'product_id' => $productId,
                'voucher_type' => $voucherType,
                'voucher_no' => $voucherNo,
                'qty' => $qty,
                'type' => $type,
                'price' => $price,
                'avg_price_per_kg' => $avgPricePerKg,
                'avg_cost_price' => $avgCostPrice ?? ($additionalData['avg_cost_price'] ?? 0),
                'narration' => $narration,
                'created_at' => now(),
                'updated_at' => now(),
            ], $additionalData);

            return Stock::create($stockData);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to create stock transaction: ' . $e->getMessage());
            throw $e;
        }
    }
}

function getTruckWeighbridgeAmount($truck_id, $location_id)
{
    $amount = \DB::table("truck_type_weighbridge_amounts")
        ->where("truck_type_id", $truck_id)
        ->where("company_location_id", $location_id)
        ->value("amount");
    return $amount;
}

if (!function_exists("get_grn")) {
    function get_grn($grn_id)
    {
        return PurchaseOrderReceiving::where("id", $grn_id)->value("purchase_order_receiving_no");
    }
}

if (!function_exists('getTicketDeductions')) {
    function getTicketDeductions($ticket)
    {
        $result = [
            'is_lumpsum' => false,
            'lumpsum_deduction' => 0,
            'lumpsum_deduction_kgs' => 0,
            'deductions' => [],
            'total_deduction' => 0,
            'total_deduction_kgs' => 0,
        ];

        if ($ticket->is_lumpsum_deduction && $ticket->lumpsum_deduction > 0) {
            $result['is_lumpsum'] = true;
            $result['lumpsum_deduction'] = $ticket->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;
            $result['total_deduction'] = $ticket->lumpsum_deduction;
            $result['total_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;

            return $result;
        }

        $samplingRequest = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket->id)
            ->whereIn('approved_status', ['approved', 'rejected'])
            ->latest()
            ->first();

        if (!$samplingRequest) {
            return $result;
        }

        if ($samplingRequest->is_lumpsum_deduction) {
            $result['is_lumpsum'] = true;
            $result['lumpsum_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;
            $result['total_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['total_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;

            return $result;
        }

        $compulsoryResults = ArrivalSamplingResultForCompulsury::where('arrival_sampling_request_id', $samplingRequest->id)
            ->where('applied_deduction', '>', 0)
            ->get();

        foreach ($compulsoryResults as $compulsory) {
            $result['deductions'][] = [
                'type' => 'compulsory',
                'name' => $compulsory->qcParam->name ?? 'N/A',
                'deduction' => $compulsory->applied_deduction,
                'unit' => 'Rs.',
            ];
            $result['total_deduction'] += $compulsory->applied_deduction;
        }

        $slabResults = ArrivalSamplingResult::where('arrival_sampling_request_id', $samplingRequest->id)
            ->where('applied_deduction', '>', 0)
            ->get();

        foreach ($slabResults as $slab) {
            $result['deductions'][] = [
                'type' => 'slab',
                'name' => $slab->slabType->name ?? 'N/A',
                'slabType_id' => $slab->slabType->id ?? 'N/A',
                'deduction' => $slab->applied_deduction,
                'unit' => SLAB_TYPES_CALCULATED_ON[$slab->slabType->calculation_base_type ?? 1],
            ];
            $result['total_deduction'] += $slab->applied_deduction;
        }

        if ($ticket->net_weight && $result['total_deduction'] > 0) {
            $result['total_deduction_kgs'] = ($ticket->net_weight * $result['total_deduction']) / 100;
        }

        return $result;
    }
}



if (!function_exists('SlabTypeWisegetTicketDeductions')) {
    function SlabTypeWisegetTicketDeductions($ticket, $type = null)
    {
        // dd($ticket);

        $result = [
            'is_lumpsum' => false,
            'lumpsum_deduction' => 0,
            'lumpsum_deduction_kgs' => 0,
            'deductions' => [],
            'total_deduction' => 0,
            'total_deduction_kgs' => 0,
        ];

        if ($ticket->is_lumpsum_deduction && $ticket->lumpsum_deduction > 0) {
            $result['is_lumpsum'] = true;
            $result['lumpsum_deduction'] = $ticket->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;
            $result['total_deduction'] = $ticket->lumpsum_deduction;
            $result['total_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;

            // return $result;
        } else {
            $result['is_lumpsum'] = false;
            $result['lumpsum_deduction'] = $ticket->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;
            $result['total_deduction'] = $ticket->lumpsum_deduction;
            $result['total_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;
        }

        if ($type == null) {

            $samplingRequest = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket->id)
                ->whereIn('approved_status', ['approved', 'rejected'])
                ->latest()
                ->first();
        } else {
            $samplingRequest = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket->id)
                ->where('sampling_type', $type)
                //   ->whereIn('approved_status', ['approved', 'rejected'])
                ->latest()
                ->first();
        }

        if (!$samplingRequest) {
            return $result;
        }

        if ($samplingRequest->is_lumpsum_deduction && $samplingRequest->lumpsum_deduction > 0) {
            $result['is_lumpsum'] = true;
            $result['lumpsum_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;
            $result['total_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['total_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;

            // return $result;
        } else {
            $result['is_lumpsum'] = false;
            $result['lumpsum_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;
            $result['total_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['total_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;

        }

        $compulsoryResults = ArrivalSamplingResultForCompulsury::where('arrival_sampling_request_id', $samplingRequest->id)
            // ->where('applied_deduction', '>', 0)
            ->get();

        foreach ($compulsoryResults as $compulsory) {
            $result['compulsory_deductions'][$compulsory->qcParam->id] = [
                'type' => 'compulsory',
                'name' => $compulsory->qcParam->name ?? 'N/A',
                'deduction' => $compulsory->applied_deduction,
                'checklist_value' => $compulsory->compulsory_checklist_value,
                'unit' => 'Rs.',
            ];
            $result['total_deduction'] += $compulsory->applied_deduction;
        }

        $slabResults = ArrivalSamplingResult::where('arrival_sampling_request_id', $samplingRequest->id)
            // ->where('applied_deduction', '>', 0)
            ->get();

        foreach ($slabResults as $slab) {
            $result['deductions'][$slab->slabType->id] = [
                'type' => 'slab',
                'name' => $slab->slabType->name ?? 'N/A',
                'slabType_id' => $slab->slabType->id ?? 'N/A',
                'slabType_qc_symbol' => $slab->slabType->qc_symbol ?? 'N/A',
                'deduction' => $slab->applied_deduction,
                'checklist_value' => $slab->checklist_value ?? 'N/A',
                'unit' => SLAB_TYPES_CALCULATED_ON[$slab->slabType->calculation_base_type ?? 1],
            ];
            $result['total_deduction'] += $slab->applied_deduction;
        }

        if ($ticket->net_weight && $result['total_deduction'] > 0) {
            $result['total_deduction_kgs'] = ($ticket->net_weight * $result['total_deduction']) / 100;
        }

        return $result;
    }
}



if (!function_exists('getQcRequestExceptResampling')) {
    function getQcRequestExceptResampling($ticket_id, $type = null)
    {
        $samplingRequest = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket_id)
            // ->where('sampling_type', $type)
            ->where('approved_remarks', '!=', null)
            ->latest()
            ->first();
        // dd($samplingRequest);
        return $samplingRequest;
    }
}

if (!function_exists('SlabTypeWisegetTicketQcResults')) {
    function SlabTypeWisegetTicketQcResults($ticket, $type = null)
    {

        $result = [
            'is_lumpsum' => false,
            'lumpsum_deduction' => 0,
            'lumpsum_deduction_kgs' => 0,
            'deductions' => [],
            'total_deduction' => 0,
            'total_deduction_kgs' => 0,
        ];

        if ($ticket->is_lumpsum_deduction && $ticket->lumpsum_deduction > 0) {
            $result['is_lumpsum'] = true;
            $result['lumpsum_deduction'] = $ticket->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;
            $result['total_deduction'] = $ticket->lumpsum_deduction;
            $result['total_deduction_kgs'] = $ticket->lumpsum_deduction_kgs;

            return $result;
        }

        if ($type == null) {

            $samplingRequest = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket->id)
                ->whereIn('approved_status', ['approved', 'rejected'])
                ->latest()
                ->first();
        } else {
            $samplingRequest = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket->id)
                ->where('sampling_type', $type)
                //   ->whereIn('approved_status', ['approved', 'rejected'])
                ->latest()
                ->first();
        }

        if (!$samplingRequest) {
            return $result;
        }

        if ($samplingRequest->is_lumpsum_deduction && $samplingRequest->lumpsum_deduction > 0) {
            $result['is_lumpsum'] = true;
            $result['lumpsum_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['lumpsum_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;
            $result['total_deduction'] = $samplingRequest->lumpsum_deduction;
            $result['total_deduction_kgs'] = $samplingRequest->lumpsum_deduction_kgs;

            return $result;
        }

        $compulsoryResults = ArrivalSamplingResultForCompulsury::where('arrival_sampling_request_id', $samplingRequest->id)
            // ->where('applied_deduction', '>', 0)
            ->get();

        foreach ($compulsoryResults as $compulsory) {
            $result['compulsory_deductions'][$compulsory->qcParam->id] = [
                'type' => 'compulsory',
                'name' => $compulsory->qcParam->name ?? 'N/A',
                'deduction' => $compulsory->applied_deduction,
                'checklist_value' => $compulsory->compulsory_checklist_value,
                'unit' => 'Rs.',
            ];
            $result['total_deduction'] += $compulsory->applied_deduction;
        }

        $slabResults = ArrivalSamplingResult::where('arrival_sampling_request_id', $samplingRequest->id)
            // ->where('applied_deduction', '>', 0)
            ->get();

        foreach ($slabResults as $slab) {
            $result['deductions'][$slab->slabType->id] = [
                'type' => 'slab',
                'name' => $slab->slabType->name ?? 'N/A',
                'slabType_id' => $slab->slabType->id ?? 'N/A',
                'slabType_qc_symbol' => $slab->slabType->qc_symbol ?? 'N/A',
                'deduction' => $slab->applied_deduction,
                'checklist_value' => $slab->checklist_value ?? 'N/A',
                'unit' => SLAB_TYPES_CALCULATED_ON[$slab->slabType->calculation_base_type ?? 1],
            ];
            $result['total_deduction'] += $slab->applied_deduction;
        }

        if ($ticket->net_weight && $result['total_deduction'] > 0) {
            $result['total_deduction_kgs'] = ($ticket->net_weight * $result['total_deduction']) / 100;
        }

        return $result;
    }
}



function formatDeductionsAsString(array $deductionsData): string
{
    $result = [];

    if ($deductionsData['is_lumpsum']) {
        // $result[] = "Lumpsum Deduction: " . number_format($deductionsData['lumpsum_deduction'], 2);
        // $result[] = "Lumpsum KGs Deduction: " . number_format($deductionsData['lumpsum_deduction_kgs'], 2);
        $result[] = "Lumpsum Deduction: " . number_format($deductionsData['lumpsum_deduction'], 2) . "Rs , " . number_format($deductionsData['lumpsum_deduction_kgs'], 2) . "KGs.";
    } else {
        foreach ($deductionsData['deductions'] as $deduction) {
            $unit = $deduction['unit'];
            $result[] = "{$deduction['name']}: " . number_format($deduction['deduction'], 2) . $unit;
        }
    }

    return implode(', ', $result);
}


if (!function_exists('dateFormatHtml')) {
    /**
     * Return full HTML (p tag with date / date+time)
     *
     * @param  mixed  $date
     * @param  string $type 'datetime' | 'dateonly'
     * @return string|null
     */
    function dateFormatHtml($date, $type = 'datetime')
    {
        if (!$date) {
            return null;
        }

        try {
            $carbon = Carbon::parse($date);
        } catch (\Exception $e) {
            return null;
        }

        $dateOnly = $carbon->format('Y-m-d');
        $timeOnly = $carbon->format('h:i A');

        if ($type === 'dateonly') {
            return '<p class="m-0">' . $dateOnly . '</p>';
        }

        if ($type === 'datetime') {
            return '<p class="m-0">' . $dateOnly .
                '  <small class="text-timestamp"> / ' . $timeOnly . '</small></p>';
        }

        return null; // agar type match na kare
    }
}


if (!function_exists('getAccountDetailsByHierarchyPath')) {
    /**
     * Return account details by hierarchy path
     *
     * @param  string $hierarchyPath
     * @return Account|null
     */
    function getAccountDetailsByHierarchyPath($hierarchyPath)
    {
        $account = Account::where('hierarchy_path', $hierarchyPath)->first();
        return $account;
    }
}

if (!function_exists('getUserMissingInfoAlert')) {
    function getUserMissingInfoAlert()
    {
        $user = Auth::user();

        if (!$user || $user->user_type === 'super-admin') {
            return '';
        }

        $missing = array_filter([
            'Company Location' => !$user->company_location_id,
            'Arrival Location' => !$user->arrival_location_id
        ]);

        if (empty($missing)) {
            return '';
        }

        $missingText = implode(', ', array_keys($missing));

        return "<div class=\"alert bg-light-danger\">
    <i class=\"mr-1 fa fa-exclamation-triangle\"></i>
    <strong>Action Required:</strong> Some required details are missing.<br>
    Please contact your administrator to assign the following:
    <strong>{$missingText}</strong>.
</div>";
    }
}

if (!function_exists("getArrivalLocationsOfCompany")) {
    function getArrivalLocationsOfCompany($company_id)
    {
        $arrival_locations = ArrivalLocation::where("company_location_id", $company_id)->get();
        return $arrival_locations;
    }
}

if (!function_exists("getByProductsById")) {
    function getByProductsById($by_product_id)
    {

        $byProductId = $by_product_id;
        $byProduct = $byProductId ? Product::find($byProductId) : null;

        // Filter products based on parent_id logic
        $productsQuery = Product::where('status', 1)
            ->whereIn('product_category_flags', ['by', 'by'])

        ;

        if ($byProduct) {
            if ($byProduct->parent_id) {
                // Head product has a parent - show all products with same parent_id (including head product if it's a child)
                $productsQuery->where(function ($q) use ($byProduct) {
                    $q->where('parent_id', $byProduct->parent_id)
                        ->orWhere('id', $byProduct->parent_id); // Include parent itself
                });
            } else {
                // Head product is itself a parent (parent_id is null) - show all its children + itself
                $productsQuery->where(function ($q) use ($byProductId) {
                    $q->where('parent_id', $byProductId)
                        ->orWhere('id', $byProductId); // Include head product itself
                });
            }
        }

        $byProducts = $productsQuery->orderBy('name')->get();


        return $byProducts;
    }
}
if (!function_exists("getDebitNoteBalance")) {
    function getDebitNoteBalance($purchase_bill_data_id, $exclude_debit_note_id = null)
    {
        $query = DebitNoteData::where('purchase_bill_data_id', $purchase_bill_data_id);

        if ($exclude_debit_note_id) {
            $query->where('debit_note_id', '!=', $exclude_debit_note_id);
        }

        $previousDebitNoteQty = $query->sum('debit_note_quantity');

        $billData = PurchaseBillData::find($purchase_bill_data_id);

        if (!$billData) {
            return 0;
        }

        return max(0, $billData->qty - $previousDebitNoteQty);
    }
}


if (!function_exists('getAvailableReturnBalance')) {
    function getAvailableReturnBalance($purchase_bill_data_id, $exclude_return_id = null)
    {
        // Get debit note balance (remaining quantity after debit notes)
        $debitNoteBalance = getDebitNoteBalance($purchase_bill_data_id);

        // Get purchase return quantities (excluding current return if editing)
        $returnQuery = PurchaseReturnData::where('purchase_bill_data_id', $purchase_bill_data_id);

        if ($exclude_return_id) {
            $returnQuery->where('purchase_return_id', '!=', $exclude_return_id);
        }

        $returnedQty = $returnQuery->sum('quantity');

        // Available balance = debit note balance - already returned quantity
        return max(0, $debitNoteBalance - $returnedQty);
    }
}

if (!function_exists('purchaseBillDistribution')) {
    function purchaseBillDistribution($purchase_bill_data_id)
    {
        $purchase_bill_data = PurchaseBillData::find($purchase_bill_data_id);

        if (!$purchase_bill_data) {
            return 0;
        }

        $debit_note = DebitNoteData::where('purchase_bill_data_id', $purchase_bill_data_id)->sum('debit_note_quantity');
        $purchase_return = PurchaseReturnData::where('purchase_bill_data_id', $purchase_bill_data_id)->sum('quantity');
        return $purchase_bill_data->qty - $debit_note - $purchase_return;
    }
}

if (!function_exists("getPODataQty")) {
    function getPODataQty($po_data_id)
    {
        $po_data = PurchaseOrderData::find($po_data_id);
        return $po_data->qty;
    }
}


if (!function_exists("getStockByGrnDataId")) {
    function getStockByGrnDataId($po_data_id)
    {
        $stock_in = Stock::where("parent_id", $po_data_id)
            ->where("voucher_type", "grn")
            ->where("type", "stock-in")
            ->sum("qty");

        $stock_out = Stock::where("parent_id", $po_data_id)
            ->where("voucher_type", "qc")
            ->where("type", "stock-out")
            ->sum("qty");

        return $stock_in - $stock_out;
    }
}

if (!function_exists("getSaleOrderLocation")) {
    function getSaleOrderLocation($so_id)
    {
        $sale_order = SalesOrder::find($so_id);
        return $sale_order->locations;
    }
}

if (!function_exists("getSaleOrderSubArrival")) {
    function getSaleOrderSubArrival($so_id)
    {
        $sale_order = SalesOrder::find($so_id);
        return $sale_order->sections;
    }
}

if (!function_exists("subArrivalLocationId")) {
    function subArrivalLocationId($subarrival_location_id)
    {
        $sub_arrival = ArrivalSubLocation::with("arrivalLocation")->find($subarrival_location_id);
        return $sub_arrival;
    }
}

if (!function_exists("getLocation")) {
    function getLocation($location_id)
    {
        $company_location = CompanyLocation::find($location_id);
        return $company_location;
    }
}

if (!function_exists("getArrivalLocations")) {
    function getArrivalLocations($sub_arrival_id)
    {
        return ArrivalLocation::find($sub_arrival_id);
    }
}

function purchase_bill($purchase_bill_id)
{
    $purchase_bill = PurchaseBill::with("grn")->find($purchase_bill_id);

    return $purchase_bill;
}

function getDebitNoteAmountOfBill(PurchaseBill $bill)
{
    $debit_note_items_amount = DebitNoteData::whereHas("debit_note", function ($query) {
        $query->where("am_approval_status", "approved");
    })
        ->where("bill_id", $bill->id)
        ->sum("amount");
    return $debit_note_items_amount;
}

function getPurchaseReturnAmountOfBill(PurchaseBill $bill)
{
    $bill_data_ids = $bill->bill_data->pluck('id')->toArray();
    $amount = PurchaseReturnData::whereIn('purchase_bill_data_id', $bill_data_ids)
        ->whereHas('purchase_return', function ($query) {
            $query->where('am_approval_status', 'approved');
        })
        ->sum('net_amount');
    return $amount;
}

function totalBill(PurchaseBill $bill)
{
    $total_qty = $bill->bill_data->sum('final_amount');
    return $total_qty;
}

function spentBill(PurchaseBill $bill)
{
    $spent_qty = BillPaymentVoucherData::where("purchase_bill_id", $bill->id)->sum("amount");
    return $spent_qty;
}

function getPaymentVoucherBillBalance(PurchaseBill $bill)
{

    $debit_note_items_amount = getDebitNoteAmountOfBill($bill);
    $purchase_return_amount = getPurchaseReturnAmountOfBill($bill);

    $total_qty = totalBill($bill);
    $spent_qty = spentBill($bill);
    $remaining_qty = ($total_qty - $spent_qty) - $debit_note_items_amount - $purchase_return_amount;
    return $remaining_qty;
}

function jobOrderBalanceAgainstPurchaseRequest($job_order_id, $total_qty)
{
    $selected_job_orders = PurchaseAgainstJobOrder::where("job_order_id", $job_order_id)
        ->get()
        ->pluck("purchase_request_data_id")
        ->toArray();

    $used_qty = PurchaseRequestData::whereIn("id", $selected_job_orders)
        ->where("am_approval_status", "!=", "rejected")
        ->whereHas('purchase_request', function ($query) {
            $query->where('am_approval_status', '!=', 'rejected');
        })
        ->sum("qty");
    return $total_qty;

}


function jobOrderPackingBalanceAgainstPurchaseRequest($packing_id)
{
    $used_qty = PurchaseRequestData::where("packing_id", $packing_id)
        ->where("module_type", "packing")
        ->whereHas('purchase_request', function ($query) {
            $query->where('am_approval_status', '!=', 'rejected');
        })
        ->sum("qty");
    $job_order_packing = JobOrderPackingItem::select("id", "total_bags")->find($packing_id);

    if (!$job_order_packing) {
        dd($packing_id, "packing");
    }

    return (($job_order_packing->total_bags) - $used_qty);
}

function jobOrderSubPackingBalanceAgainstPurchaseRequest($subpacking_id)
{
    $used_qty = PurchaseRequestData::where("packing_id", $subpacking_id)
        ->where("module_type", "subpacking")
        ->whereHas('purchase_request', function ($query) {
            $query->where('am_approval_status', '!=', 'rejected');
        })
        ->sum("qty");

    $job_order_sub_packing = JobOrderPackingSubItem::select("id", "total_bags")->find($subpacking_id);

    if (!$job_order_sub_packing) {
        dd($job_order_sub_packing, "subpacking");
    }

    return (($job_order_sub_packing->total_bags) - $used_qty);
}

function getDoQty($do_id)
{
    $delivery_order = DeliveryOrder::find($do_id);
    if ($delivery_order) {
        return $delivery_order->delivery_order_data->sum("qty");
    }

    return "";
}

function getDoReferenceNo($do_id)
{
    $delivery_order = DeliveryOrder::find($do_id);
    if ($delivery_order) {
        return $delivery_order->reference_no;
    } else {
        return "N/A";
    }
}

function getProductCategory($product_id)
{
    $product = Product::select("id", "category_id")->find($product_id);

    $category = null;
    if ($product) {
        $category = Category::select("id", "name")->find($product->category_id);
    }

    return $category ? $category->id : null;
}

// if(!function_exists("getSOReferenceNumber") {
//     function getSOReferenceNumber($so_id) {
//         $sale_order = SalesOrder::select("reference_no")->find($so_id);
//         return $sale_order->reference_no;
//     }
// })

function initialSamplingDonePurchaserwise($purchase_id, $from_date, $to_date, $location_id = null)
{
    // The dashboard asks for the same purchaser several times in one page: count once per request
    static $cache = [];
    $key = implode('|', [auth()->id(), $purchase_id, $from_date, $to_date, $location_id]);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $dateRange = [$from_date, $to_date];
    // dd($dateRange);
    return $cache[$key] = ArrivalSamplingRequest::whereHas('arrivalTicket', function ($q) use ($dateRange) {
        // $q->whereBetween('created_at', $dateRange);
    })

        ->where('sampling_type', 'initial')
        ->where('is_done', 'yes')
        ->where('approved_status', 'pending')
        ->when($location_id != '', function ($q) use ($location_id) {
            return $q->whereHas('arrivalTicket', function ($sq) use ($location_id) {
                $sq->where('location_id', $location_id);
            });
        })
        ->whereHas('arrivalTicket', function ($q) use ($purchase_id) {
            $q->whereIn('location_id', getUserCurrentCompanyLocations())
                ->where('decision_id', $purchase_id);
        })->count();
}

function innerSamplingDonePurchaserwise($purchase_id, $from_date, $to_date, $location_id = null)
{
    // The dashboard asks for the same purchaser several times in one page: count once per request
    static $cache = [];
    $key = implode('|', [auth()->id(), $purchase_id, $from_date, $to_date, $location_id]);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $dateRange = [$from_date, $to_date];
    // dd($dateRange);
    return $cache[$key] = ArrivalSamplingRequest::whereHas('arrivalTicket', function ($q) use ($dateRange) {
        // $q->whereBetween('created_at', $dateRange);
    })

        ->where('sampling_type', 'inner')
        ->where('is_done', 'yes')
        ->where('approved_status', 'pending')
        ->when($location_id != '', function ($q) use ($location_id) {
            return $q->whereHas('arrivalTicket', function ($sq) use ($location_id) {
                $sq->where('location_id', $location_id);
            });
        })
        ->whereHas('arrivalTicket', function ($q) use ($purchase_id) {
            $q->whereIn('location_id', getUserCurrentCompanyLocations())
                ->where('decision_id', $purchase_id);
        })->count();
}

function identify_deduction_type(PurchaseBagQC $bag_qc)
{
    $deduction_type = "no_deduction";
    if ($bag_qc->deduction_per_bag && $bag_qc->deduction_per_bag > 0) {
        if ($bag_qc->rejected_quantity && $bag_qc->rejected_quantity > 0) {
            $deduction_type = "half_deduction";
        } else {
            $deduction_type = "full_deduction";
        }
    }

    $bag_qc->deduction_type = $deduction_type;
    $bag_qc->save();

    return $deduction_type;
}

function areQcParametersOk(QCRequest $request): bool
{
    return $request->printing
        && $request->bottom_stitching
        && $request->ready_to_pack;
}

function isQcAutoApprovable(QCRequest $bagQc): bool
{
    $tolerance = $bagQc->grn->purchase_order_data->tolerance;
    $deduction_qty = $bagQc->rejected_quantity;
    $qcParametersOk = areQcParametersOk($bagQc);
    $min_weight = $bagQc->grn->min_weight;
    $allowed_value = $min_weight - $tolerance;

    return $bagQc->sample_average_weight >= $allowed_value && $qcParametersOk && $deduction_qty == 0;
}

function approve_qc(PurchaseBagQC $bag_qc)
{
    $rate = $bag_qc?->grn?->purchase_order_data?->rate ?? 0;
    $qty = $bag_qc?->grn?->purchase_order_data?->qty ?? 0;

    // this condition will be applied when we are sure that deduction is gonna be applied either on accepted or in rejected
    $deduction_type = identify_deduction_type($bag_qc);
    if ($deduction_type != "no_deduction")
        return;

    $product = Product::select("id", "account_id")->find($bag_qc->grn->item_id);

    if (!$rate) {
        return;
    }

    if (!$product) {
        return;
    }
}

if (!function_exists('getStockByItem')) {
    function getStockByItem($productId, $brandId, $subArrivalId)
    {
        $stockIn = \App\Models\Master\Account\Stock::where('product_id', $productId)
            ->where('brand_id', $brandId)
            ->where('subarrival_id', $subArrivalId)
            ->where('type', 'stock-in')
            ->sum('qty');

        $stockOut = \App\Models\Master\Account\Stock::where('product_id', $productId)
            ->where('brand_id', $brandId)
            ->where('subarrival_id', $subArrivalId)
            ->where('type', 'stock-out')
            ->sum('qty');

        return $stockIn - $stockOut;
    }
}



if (!function_exists('lastpaymentStatus')) {
    function lastpaymentStatus($id, $request_type)
    {
        $approval = PaymentRequestApproval::where('ticket_id', $id)
            ->where('request_type', $request_type)
            ->get()
            ->last();

        if ($approval) {
            return $approval;
        } else {
            return null;
        }


    }
}

function delivery_order_qty_used($sale_order_data_id)
{
    $soData = SalesOrderData::find($sale_order_data_id);
    if (!$soData) {
        return 0;
    }

    $doDataRecords = DeliveryOrderData::where("so_data_id", $sale_order_data_id)
        ->whereHas("delivery_order", function ($query) {
            $query->where("am_approval_status", "!=", "rejected")
                ->where(function ($q) {
                    $q->whereNull('is_auto_created_from_so')
                        ->orWhere('is_auto_created_from_so', '!=', 1);
                });
        })
        ->with('delivery_order')
        ->get();

    $spent = 0;
    foreach ($doDataRecords as $doData) {
        $do = $doData->delivery_order;
        if (!$do) {
            continue;
        }

        $isActive = ($do->do_status === 'active');

        $dcQty = (float) \App\Models\Sales\DeliveryChallanData::where('do_data_id', $doData->id)
            ->whereHas('deliveryChallan', function ($q) {
                $q->where('am_approval_status', '!=', 'rejected');
            })
            ->sum('qty');

        if ($dcQty <= 0) {
            $hasPivotDc = $do->delivery_challans()
                ->where('delivery_challans.am_approval_status', '!=', 'rejected')
                ->exists();
            if ($hasPivotDc) {
                $dcQty = (float) $do->delivery_challans()
                    ->where('delivery_challans.am_approval_status', '!=', 'rejected')
                    ->sum('delivery_challan_delivery_order.qty');
            }
        }

        if ($isActive) {
            // When DO is active, another truck/LP can still be made for this DO,
            // so it holds its quantity (less the part its money was already taken out for)
            $spent += max(delivery_order_line_allowed_share($do->id, (float) $doData->qty), $dcQty);
        } else {
            // When DO is not active (closed / inactive), no more trucks can be made,
            // so only the DC qty and the qty of a weighed truck still going are spent
            $spent += $dcQty + delivery_order_line_weighed_qty($do->id, $doData);
        }
    }

    // Money taken out by a refund (DPV) or an adjustment (JV) takes its quantity off the order for good.
    return $spent + ((float) $soData->qty * sale_order_adjusted_ratio($soData));
}

/**
 * Share of this SO line that is gone because its money left through a DPV or JV (0 to 1).
 * The amount is spread over the SO lines by value, so each line loses its own part.
 */
function sale_order_adjusted_ratio($soData): float
{
    $soValue = (float) SalesOrderData::where('sale_order_id', $soData->sale_order_id)->sum(\Illuminate\Support\Facades\DB::raw('qty * rate'));
    if ($soValue <= 0) {
        return 0;
    }

    $adjusted = app(\App\Services\SaleAdvanceBalanceService::class)->soAdjustedAmount((int) $soData->sale_order_id);

    return min(1, $adjusted / $soValue);
}

/**
 * Part of a DO line's qty/bags still allowed after refunds and adjustments on that DO.
 */
function delivery_order_line_allowed_share($delivery_order_id, float $lineValue): float
{
    $stats = get_delivery_order_refund_stats($delivery_order_id);
    if ((float) $stats['total_qty'] <= 0) {
        return $lineValue;
    }

    return $lineValue * ((float) $stats['remaining_allowed_qty'] / (float) $stats['total_qty']);
}

function delivery_order_qty_balance($sale_order_data_id)
{
    $soData = SalesOrderData::find($sale_order_data_id);
    if (!$soData) {
        return 0;
    }

    $able_to_spend = (float) $soData->qty;
    $spent = delivery_order_qty_used($sale_order_data_id);

    return max(0, $able_to_spend - $spent);
}

if (!function_exists('formatDateTime')) {
    /**
     * Format date time safely.
     *
     * @param mixed $date
     * @param string $format
     * @param string $default
     * @return string
     */
    function formatDateTime($date, string $format = 'd M Y h:i:s A', string $default = 'N/A')
    {
        if (empty($date)) {
            return $default;
        }

        try {
            if ($date instanceof \Carbon\Carbon || $date instanceof \DateTimeInterface) {
                return $date->format($format);
            }
            return \Carbon\Carbon::parse($date)->format($format);
        } catch (\Exception $e) {
            return $default;
        }
    }
}

if (!function_exists('formatDate')) {
    /**
     * Format date safely.
     *
     * @param mixed $date
     * @param string $format
     * @param string $default
     * @return string
     */
    function formatDate($date, string $format = 'd M Y', string $default = 'N/A')
    {
        return formatDateTime($date, $format, $default);
    }
}

if (!function_exists('formatTime')) {
    /**
     * Format time safely.
     *
     * @param mixed $date
     * @param string $format
     * @param string $default
     * @return string
     */
    function formatTime($date, string $format = 'h:i:s A', string $default = 'N/A')
    {
        return formatDateTime($date, $format, $default);
    }
}

if (!function_exists('getFinishGoodProducts')) {
    /**
     * Get products where product_type is finish_good
     *
     * @param array|int|null $includeIds Optional product IDs to include (e.g. for existing selections in edit views)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    function getFinishGoodProducts($includeIds = null)
    {
        return \App\Models\Product::where(function ($q) {
                $q->where('status', 'active')->orWhere('status', 1);
            })
            ->where(function ($q) use ($includeIds) {
                $q->where('product_type', 'finish_good');
                if (!empty($includeIds)) {
                    $ids = is_array($includeIds) ? $includeIds : [$includeIds];
                    $q->orWhereIn('id', array_filter($ids));
                }
            })
            ->orderBy('name')
            ->get();
    }
}

if (!function_exists('getFinishedGoodProducts')) {
    /**
     * Alias for getFinishGoodProducts
     *
     * @param array|int|null $includeIds
     * @return \Illuminate\Database\Eloquent\Collection
     */
    function getFinishedGoodProducts($includeIds = null)
    {
        return getFinishGoodProducts($includeIds);
    }
}

if (!function_exists('getFumigationTypes')) {
    /**
     * Get configured fumigation types for production
     *
     * @return array
     */
    function getFumigationTypes()
    {
        return \App\Models\Setting::getFumigationTypes();
    }
}



