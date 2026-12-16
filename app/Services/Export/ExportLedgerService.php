<?php

namespace App\Services\Export;

use App\Models\BagPacking;
use App\Models\Export\BillOfLading;
use App\Models\Export\CFreight;
use App\Models\Export\Currency;
use App\Models\Export\ExportDeliveryChallan;
use App\Models\Export\ExportDeliveryChallanData;
use App\Models\Export\ExportDeliveryOrder;
use App\Models\Export\ExportOrder;
use App\Models\Master\Account\Account;
use App\Models\Master\Account\Stock;
use App\Models\Master\Account\Transaction;
use App\Models\Master\ArrivalLocation;
use App\Models\Master\ArrivalTruckType;
use App\Models\Master\Broker;
use App\Models\Master\ClearingAgent;
use App\Models\Master\Customer;
use App\Models\Master\FumigationCompany;
use App\Models\Master\FumigationCompanyRate;
use App\Models\Master\InspectionCompany;
use App\Models\Master\InspectionCompanyRate;
use App\Models\Master\LabourRate;
use App\Models\Master\Transporter;
use App\Models\Master\Vendor;
use App\Models\Master\WeighbridgeAmount;
use App\Models\Procurement\PaymentRequest;
use App\Models\Procurement\PaymentRequestApproval;
use App\Models\Procurement\PaymentRequestData;
use App\Models\Product;
use App\Models\Sales\LoadingProgramItem;
use App\Models\Sales\LogisticsItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Export stock + ledger postings. Everything runs on approval (or on cancel / close) only.
 *
 * Every ledger posting is a pair: one debit row and one credit row of the same amount, each pointing
 * at the other through counter_account_id, so a voucher can never be unbalanced. All rows of one
 * document carry action = "<document>:<id>", which makes re-posting idempotent (old rows are removed
 * first) and lets reject / cancel reverse them.
 *
 * Expenses go through an accrual first:
 *
 *   Export DO approval    Dr Expense (5-x)            / Cr Accrued <expense> (2-10-x)
 *                         expected amount of the whole DO, at the currency rate of that moment
 *
 *   Export DC approval    Dr Accrued <expense>        / Cr Party (transporter, labour vendor, broker,
 *                                                       clearing agent, shipping line, in-house weighbridge)
 *                         actual amount of the DC (one truck / container), at the DC's currency rate.
 *                         The accrual is released for the DC's share of the DO; what differs goes to the
 *                         expense (amount difference) and to Exchange Gain/Loss (currency rate difference).
 *                         Stock leaves the warehouse into Stock in Transit:
 *                         Dr Stock in Transit (1-3)   / Cr Inventory (product)        at cost
 *
 *   Bill of Lading        Dr COGS (6-2)               / Cr Stock in Transit (1-3)     at cost
 *   approval              Dr Customer                 / Cr Sales Revenue (4-2)        at the DC's currency rate
 *
 *   DO cancel / EO close  Dr Accrued <expense>        / Cr Expense                    what is still accrued
 *                         (EO close keeps fumigation / inspection accrued)
 *
 * Fumigation and inspection are accrued once per DO; their actual is booked later outside the DC
 * (not yet built), so a DC never releases them. Bank charges are not accrued yet.
 *
 * Transporter, labour, clearing agent, weighbridge, fumigation and inspection are in PKR; commission and
 * sea freight are in the Export Order's currency and are converted at the Currency master rate.
 * DOs approved before this ledger existed have no accrual: their DCs post stock / in-transit only.
 */
class ExportLedgerService
{
    public const VT_DELIVERY_CHALLAN = 3;
    public const VT_CODE_DELIVERY_ORDER = 'EDO';
    public const VT_CODE_BILL_OF_LADING = 'BL';

    public const STOCK_IN_TRANSIT = 'export_in_transit';
    public const STOCK_BILL_OF_LADING = 'bill_of_lading';

    private const STOCK_IN_TRANSIT_PATH = '1-3';
    private const INVENTORY_PATH = '1-2';
    private const SALES_REVENUE_PATH = '4-2';
    private const COGS_PATH = '6-2';
    private const LABOUR_ACCRUAL_PATH = '2-10-2';

    private const WEIGHBRIDGE_TRUCK_TYPE = 'High Wall';

    /**
     * Expense heads. expense / accrual: an account marker (table_name) or a hierarchy path.
     * fc: amount is in the Export Order's currency and is converted at the currency rate.
     */
    public const EXPENSES = [
        'transporter' => ['label' => 'Transporter', 'expense' => 'path:5-3', 'accrual' => 'marker:export_accrual_transporter', 'fc' => false, 'request_type' => 'freight_payment'],
        'labour' => ['label' => 'Labour', 'expense' => 'path:5-4', 'accrual' => 'labour', 'fc' => false, 'request_type' => 'freight_labour_payment'],
        'commission' => ['label' => 'Commission', 'expense' => 'path:5-5', 'accrual' => 'marker:export_accrual_commission', 'fc' => true, 'request_type' => 'broker_commission_payment'],
        'sea_freight' => ['label' => 'Sea Freight', 'expense' => 'marker:export_expense_sea_freight', 'accrual' => 'marker:export_accrual_sea_freight', 'fc' => true, 'request_type' => 'shipping_line_payment'],
        'clearing_agent' => ['label' => 'Clearing Agent', 'expense' => 'marker:export_expense_clearing_agent', 'accrual' => 'marker:export_accrual_clearing_agent', 'fc' => false, 'request_type' => 'clearing_agent_payment'],
        'fumigation' => ['label' => 'Fumigation', 'expense' => 'marker:export_expense_fumigation', 'accrual' => 'marker:export_accrual_fumigation', 'fc' => false, 'request_type' => null],
        'inspection' => ['label' => 'Inspection', 'expense' => 'marker:export_expense_inspection', 'accrual' => 'marker:export_accrual_inspection', 'fc' => false, 'request_type' => null],
        'weighbridge' => ['label' => 'Weighbridge', 'expense' => 'path:5-7', 'accrual' => 'marker:export_accrual_weighbridge', 'fc' => false, 'request_type' => null],
    ];

    /**
     * Accrued on the DO only; their actual (bills) is booked later, outside the DC. Closing the Export Order
     * leaves them accrued so that actual can still release them; only a DO cancel releases them.
     */
    private const KEEP_ON_EXPORT_ORDER_CLOSE = ['fumigation', 'inspection'];

    private const EXCHANGE_ACCOUNT = 'marker:export_exchange_gain_loss';
    private const SHIPPING_LINE_ACCOUNT = 'marker:shipping_line_payable';

    // ------------------------------------------------------------------
    // Source keys (transactions.action)
    // ------------------------------------------------------------------

    public static function doKey(ExportDeliveryOrder $do): string
    {
        return "export-do:{$do->id}";
    }

    public static function doCloseKey(ExportDeliveryOrder $do): string
    {
        return "export-do-close:{$do->id}";
    }

    public static function dcKey(ExportDeliveryChallan $dc): string
    {
        return "export-dc:{$dc->id}";
    }

    public static function blKey(BillOfLading $bl): string
    {
        return "export-bl:{$bl->id}";
    }

    private static function accrualPurpose(string $key): string
    {
        return "export-accrual-{$key}";
    }

    // ------------------------------------------------------------------
    // Delivery Order: accrual of the expected expenses
    // ------------------------------------------------------------------

    public function handleDeliveryOrderApproval(ExportDeliveryOrder $do): void
    {
        $do = ExportDeliveryOrder::with(['exportPackingItems', 'locations', 'exportOrder.product', 'exportOrder.packingItems'])->findOrFail($do->id);
        $expected = $this->expectedDeliveryOrderExpenses($do);

        $entries = [];
        foreach ($expected['items'] as $key => $item) {
            $entries[] = $this->pair(
                $item['amount'],
                $this->expenseAccount($key),
                $this->accrualAccount($key),
                self::accrualPurpose($key),
                "{$item['label']} expected on Export DO {$do->reference_no}: {$item['note']}",
                $item['amount_fc'] !== null ? $this->fcData($expected['currency_id'], $item['amount_fc'], $expected['rate']) : []
            );
        }

        DB::transaction(function () use ($do, $expected, $entries) {
            $this->post(self::doKey($do), $this->voucherTypeId(self::VT_CODE_DELIVERY_ORDER), $do->reference_no, $entries, [
                'company_id' => $do->exportOrder?->company_id,
                'against_reference_no' => $do->reference_no,
                'payment_against' => 'export-do-accrual',
            ]);

            // Any earlier cancel / close of this DO is undone: the accrual is posted afresh
            $this->reverse(self::doCloseKey($do));

            $do->forceFill([
                'accrual_currency_rate' => $expected['rate'],
                'export_accrual_snapshot' => json_encode($expected),
            ])->saveQuietly();
        });
    }

    /** True when the DO's expenses were accrued by this ledger (DOs approved before it have none). */
    public function hasAccrual(ExportDeliveryOrder $do): bool
    {
        return !empty($this->snapshot($do));
    }

    /**
     * Release what is still accrued for the DO back to the expenses (DO cancelled, Export Order closed).
     * Safe to call again: the earlier close of the DO is replaced.
     */
    public function closeDeliveryOrder(ExportDeliveryOrder $do, string $reason, array $keepKeys = []): void
    {
        if (!$this->hasAccrual($do)) {
            return;
        }

        DB::transaction(function () use ($do, $reason, $keepKeys) {
            $this->reverse(self::doCloseKey($do));

            $entries = [];
            foreach (array_keys($this->snapshot($do)['items'] ?? []) as $key) {
                if (in_array($key, $keepKeys, true)) {
                    continue;
                }
                $remaining = $this->remainingAccrual($do, $key);
                $entries[] = $this->pair(
                    $remaining,
                    $this->accrualAccount($key),
                    $this->expenseAccount($key),
                    self::accrualPurpose($key),
                    self::EXPENSES[$key]['label'] . " accrual released on Export DO {$do->reference_no} ({$reason})."
                );
            }

            $this->post(self::doCloseKey($do), $this->voucherTypeId(self::VT_CODE_DELIVERY_ORDER), $do->reference_no, $entries, [
                'company_id' => $do->exportOrder?->company_id,
                'against_reference_no' => $do->reference_no,
                'payment_against' => 'export-do-accrual-release',
            ]);
        });
    }

    /** A cancelled DO continued again: its accrual stands again (unless its Export Order is closed). */
    public function reopenDeliveryOrder(ExportDeliveryOrder $do): void
    {
        if ($do->exportOrder?->closed_at) {
            return;
        }

        $this->reverse(self::doCloseKey($do));
    }

    /**
     * Export Order closed: whatever is still accrued on its DOs is released, except fumigation / inspection
     * (their actual comes later). A DO already cancelled keeps its cancel release as it is.
     */
    public function closeExportOrder(ExportOrder $exportOrder): void
    {
        ExportDeliveryOrder::where('export_order_id', $exportOrder->id)
            ->whereNotNull('export_accrual_snapshot')
            ->get()
            ->reject(fn (ExportDeliveryOrder $do) => Transaction::where('action', self::doCloseKey($do))->exists())
            ->each(fn (ExportDeliveryOrder $do) => $this->closeDeliveryOrder($do, 'Export Order closed', self::KEEP_ON_EXPORT_ORDER_CLOSE));
    }

    /** Pending DO rejected / reverted: nothing of it may stay in the ledger. */
    public function reverseDeliveryOrder(ExportDeliveryOrder $do): void
    {
        $this->reverse(self::doKey($do));
        $this->reverse(self::doCloseKey($do));
    }

    /**
     * DO deleted. Without any DC against it its accrual is simply removed; once DCs have released part
     * of it, the rest is released to the expenses so the accrual account is left clean.
     */
    public function handleDeliveryOrderDeleted(ExportDeliveryOrder $do): void
    {
        if (!$this->hasAccrual($do)) {
            return;
        }

        $released = Transaction::where('against_reference_no', $do->reference_no)
            ->where('purpose', 'like', 'export-accrual-%')
            ->where('action', 'like', 'export-dc:%')
            ->exists();

        if ($released) {
            $this->closeDeliveryOrder($do, 'DO deleted');
        } else {
            $this->reverseDeliveryOrder($do);
        }
    }

    /**
     * Expected expenses of a DO, worked out from the masters as they are at approval:
     * ['currency_id', 'currency', 'rate', 'do_mt', 'containers', 'items' => [key => [...]]]
     * Each item: amount (PKR), amount_fc (foreign amount or null), basis (container / mt), units,
     * unit_amount (PKR per unit, used to release the accrual for each DC), note.
     */
    public function expectedDeliveryOrderExpenses(ExportDeliveryOrder $do): array
    {
        $eo = $do->exportOrder;
        if (!$eo) {
            throw new \RuntimeException("Export DO {$do->reference_no} has no Export Order.");
        }

        [$currency, $rate] = $this->currencyRate($eo);

        $doMt = round((float) $do->exportPackingItems->sum('metric_tons'), 4);
        $containers = $this->deliveryOrderContainers($do);
        if ($doMt <= 0) {
            throw new \RuntimeException("Export DO {$do->reference_no} has no quantity (MT).");
        }

        $items = [];
        $add = function (string $key, float $amount, ?float $amountFc, string $basis, float $units, string $note, array $meta = []) use (&$items) {
            $amount = round($amount, 2);
            if ($amount <= 0 || $units <= 0) {
                return;
            }
            $items[$key] = [
                'label' => self::EXPENSES[$key]['label'],
                'amount' => $amount,
                'amount_fc' => $amountFc !== null ? round($amountFc, 4) : null,
                'basis' => $basis,
                'units' => $units,
                'unit_amount' => $amount / $units,
                'note' => $note,
            ] + $meta;
        };

        // Transporter (PKR): the highest Logistics rate of the DO's transporters (safe side).
        // Per Truck: one truck per container.
        $transporter = $this->highestTransporterAmount($eo, $this->idList($do->transporter_id), $doMt, $containers);
        if ($transporter === null) {
            throw new \RuntimeException("No Logistics transporter rate found for Export Order {$eo->voucher_no}. Please add the transporter rate in Logistics first.");
        }
        $add('transporter', $transporter['amount'], null, $transporter['basis'], $transporter['basis'] === 'container' ? $containers : $doMt,
            "{$transporter['rate_type']} @ " . number_format($transporter['rate'], 2) . " x {$transporter['qty_label']}");

        // Labour (PKR): labour rate of the packing x bags of each DO row
        $labour = $this->expectedLabour($do, $eo);
        $add('labour', $labour['amount'], null, 'mt', $doMt, $labour['note']);

        // Commission (foreign currency): per ton x DO MT, payable to the Export Order's broker
        $perTon = (float) ($eo->commission_amount_per_ton ?? 0);
        if ($perTon > 0 && $eo->broker_id) {
            $fc = $perTon * $doMt;
            $add('commission', $fc * $rate, $fc, 'mt', $doMt, "{$currency->currency_code} " . number_format($perTon, 2) . "/MT x {$doMt} MT @ {$rate}");
        }

        // Sea freight (foreign currency): approved rate of the booked Sea Freight, per container (per MT when bulk)
        $freight = $this->seaFreightRate($eo, $do->shipping_line);
        $freightUnits = $freight['basis'] === 'container' ? $containers : $doMt;
        $fc = $freight['price'] * $freightUnits;
        $add('sea_freight', $fc * $rate, $fc, $freight['basis'], $freightUnits,
            "{$currency->currency_code} " . number_format($freight['price'], 2) . ' per ' . ($freight['basis'] === 'container' ? 'container' : 'MT') . " x {$freightUnits} @ {$rate} ({$freight['shipping_line']})");

        // Clearing agent (PKR): master rate per container or per MT
        $agent = $do->c_agent ? ClearingAgent::find($do->c_agent) : null;
        if ($agent && (float) $agent->rate > 0) {
            $perMt = ($agent->rate_type ?? 'per_container') === 'per_mt';
            $units = $perMt ? $doMt : $containers;
            $add('clearing_agent', (float) $agent->rate * $units, null, $perMt ? 'mt' : 'container', $units,
                "{$agent->name} @ " . number_format((float) $agent->rate, 2) . ($perMt ? " per MT x {$doMt} MT" : " per container x {$containers}"));
        }

        // Weighbridge (PKR): rate of one truck type at the DO's location x containers (one truck each)
        $weighbridge = $this->expectedWeighbridgeRate($do);
        $add('weighbridge', $weighbridge * $containers, null, 'container', $containers,
            self::WEIGHBRIDGE_TRUCK_TYPE . ' @ ' . number_format($weighbridge, 2) . " x {$containers} trucks");

        // Fumigation (PKR, once per DO): rate of the DO's fumigation company on the DO's loading date
        $fumigation = $this->expectedFumigation($do);
        if ($fumigation) {
            $add('fumigation', $fumigation['rate'], null, 'do', 1, $fumigation['note']);
        }

        // Inspection (PKR, once per DO): rate of the DO's inspection company for the main commodity
        $inspection = $this->expectedInspection($do, $eo);
        if ($inspection) {
            $add('inspection', $inspection['rate'], null, 'do', 1, $inspection['note']);
        }

        return [
            'currency_id' => $currency->id,
            'currency' => $currency->currency_code ?: $currency->currency_name,
            'rate' => $rate,
            'do_mt' => $doMt,
            'containers' => $containers,
            'posted_at' => now()->toDateTimeString(),
            'items' => $items,
        ];
    }

    /**
     * Fumigation rate on the DO's loading date. Several companies selected: the highest rate (safe side).
     * No company on the DO: nothing. A company without a rate on that date: error.
     */
    private function expectedFumigation(ExportDeliveryOrder $do): ?array
    {
        $companyIds = $this->idList($do->fumigation_by);
        if (!$companyIds) {
            return null;
        }

        if (!$do->loading_date) {
            throw new \RuntimeException("Export DO {$do->reference_no} has no Loading Date: it is needed for the fumigation rate.");
        }
        $date = \Illuminate\Support\Carbon::parse($do->loading_date)->toDateString();
        $shownDate = \Illuminate\Support\Carbon::parse($date)->format('d-m-Y');

        $best = null;
        foreach ($companyIds as $companyId) {
            $company = FumigationCompany::find($companyId);
            $name = $company->name ?? "#{$companyId}";
            $rate = FumigationCompanyRate::where('fumigation_company_id', $companyId)
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->orderByDesc('start_date')
                ->first();

            if (!$rate) {
                throw new \RuntimeException("Fumigation rate not found for {$name} on {$shownDate} (Loading Date of Export DO {$do->reference_no}). Please add the rate in the Fumigation Company master first.");
            }

            if (!$best || (float) $rate->rate > $best['rate']) {
                $best = [
                    'rate' => (float) $rate->rate,
                    'note' => "{$name} rate " . number_format((float) $rate->rate, 2) . " on {$shownDate}",
                ];
            }
        }

        return $best;
    }

    /**
     * Inspection rate of the Export Order's main commodity (parent product of its product).
     * Several companies selected: the highest rate. No company: nothing. No rate for the commodity: error.
     */
    private function expectedInspection(ExportDeliveryOrder $do, ExportOrder $eo): ?array
    {
        $companyIds = $this->idList($do->inspection_by);
        if (!$companyIds) {
            return null;
        }

        $product = $eo->product;
        if (!$product) {
            throw new \RuntimeException("Export Order {$eo->voucher_no} has no product: it is needed for the inspection rate.");
        }
        $commodity = $product->parent_id ? (Product::find($product->parent_id) ?? $product) : $product;

        $best = null;
        foreach ($companyIds as $companyId) {
            $company = InspectionCompany::find($companyId);
            $name = $company->name ?? "#{$companyId}";
            $rate = InspectionCompanyRate::where('inspection_company_id', $companyId)
                ->where('product_id', $commodity->id)
                ->first();

            if (!$rate) {
                throw new \RuntimeException("Inspection rate not found for {$name} on commodity {$commodity->name}. Please add the rate in the Inspection Company master first.");
            }

            if (!$best || (float) $rate->rate > $best['rate']) {
                $best = [
                    'rate' => (float) $rate->rate,
                    'note' => "{$name} rate " . number_format((float) $rate->rate, 2) . " for {$commodity->name}",
                ];
            }
        }

        return $best;
    }

    // ------------------------------------------------------------------
    // Delivery Challan: actual expenses, stock out into Stock in Transit
    // ------------------------------------------------------------------

    public function handleDeliveryChallanApproval(ExportDeliveryChallan $dc): void
    {
        $dc = ExportDeliveryChallan::with(['delivery_challan_data.product', 'delivery_challan_data.loadingProgramItem.exportFirstWeighbridge', 'customer'])
            ->findOrFail($dc->id);

        $do = $this->deliveryOrderOfChallan($dc);
        $eo = $do?->exportOrder;
        if (!$eo) {
            throw new \RuntimeException("Export DC {$dc->dc_no} has no Export Delivery Order / Export Order.");
        }

        // The DC's sale is booked on the Bill of Lading at this rate, so it is always taken
        [$currency, $rate] = $this->currencyRate($eo);

        DB::transaction(function () use ($dc, $do, $eo, $currency, $rate) {
            $this->reverseDeliveryChallanPostings($dc);

            $entries = $this->deliveryChallanStock($dc);

            $actuals = [];
            if ($this->hasAccrual($do)) {
                $actuals = $this->deliveryChallanActuals($dc, $do, $eo, $rate);
                foreach ($actuals as $key => $actual) {
                    array_push($entries, ...$this->deliveryChallanExpenseEntries($dc, $do, $key, $actual, $currency->id, $rate));
                }
            }

            $this->post(self::dcKey($dc), self::VT_DELIVERY_CHALLAN, $dc->dc_no, $entries, [
                'company_id' => $dc->company_id,
                'against_reference_no' => $do->reference_no,
                'payment_against' => 'export-dc',
            ]);

            $this->syncDeliveryChallanPaymentRequests($dc, $actuals);

            $dc->forceFill([
                'currency_rate' => $rate,
                'transporter_amount' => isset($actuals['transporter']) ? $actuals['transporter']['amount'] : $dc->transporter_amount,
                'weighbridge-amount' => isset($actuals['weighbridge']) ? $actuals['weighbridge']['amount'] : $dc->{'weighbridge-amount'},
            ])->saveQuietly();
        });
    }

    /** Pending DC rejected: its stock, ledger rows and unpaid payment requests are removed. */
    public function reverseDeliveryChallan(ExportDeliveryChallan $dc): void
    {
        DB::transaction(function () use ($dc) {
            $this->reverseDeliveryChallanPostings($dc);

            PaymentRequest::where('delivery_challan_id', $dc->id)
                ->whereDoesntHave('paymentVoucherData')
                ->get()
                ->each(function (PaymentRequest $pr) {
                    $data = $pr->paymentRequestData;
                    PaymentRequestApproval::where('payment_request_id', $pr->id)->delete();
                    $pr->delete();
                    if ($data && $data->paymentRequests()->count() === 0) {
                        $data->delete();
                    }
                });
        });
    }

    private function reverseDeliveryChallanPostings(ExportDeliveryChallan $dc): void
    {
        $this->reverse(self::dcKey($dc));

        // Rows the DC lines posted when they were created (before this ledger)
        $dc->clearPostings();

        if ($dc->dc_no) {
            Stock::where('voucher_no', $dc->dc_no)
                ->whereIn('voucher_type', ['delivery_challan', self::STOCK_IN_TRANSIT])
                ->delete();
        }
    }

    /**
     * Stock out of the warehouse and into Stock in Transit for each DC line (qty in kg, as all stock is),
     * and the ledger pair moving its cost from the product's inventory to Stock in Transit.
     */
    private function deliveryChallanStock(ExportDeliveryChallan $dc): array
    {
        $entries = [];
        $costByProduct = [];
        $single = fn ($csv) => ctype_digit(trim((string) $csv)) ? (int) trim((string) $csv) : null;

        foreach ($dc->delivery_challan_data as $line) {
            $kg = round((float) $line->qty * 1000, 2);
            if ($kg <= 0 || !$line->item_id) {
                continue;
            }

            $ticket = $line->loadingProgramItem;
            $costPerKg = $this->currentCostPerKg((int) $line->item_id);
            $value = round($kg * $costPerKg, 2);
            $narration = "Export DC {$dc->dc_no}";
            $common = [
                'company_id' => $dc->company_id,
                'brand_id' => $line->brand_id ?: ($ticket?->brand_id ?: null),
                'parentable_type' => ExportDeliveryChallanData::class,
                'parentable_id' => $line->id,
            ];

            createStockTransaction((int) $line->item_id, 'delivery_challan', $dc->dc_no, $kg, 'stock-out', $value, $costPerKg,
                "{$narration}: dispatched", $common + [
                    'company_location_id' => $dc->location_id ?: null,
                    'arrival_id' => $ticket?->arrival_location_id ?: $single($dc->arrival_id),
                    'subarrival_id' => $ticket?->sub_arrival_location_id ?: $single($dc->section_id),
                ], $costPerKg);

            // In transit: no warehouse location, so godown balances drop now. avg_cost_price stays 0 so this
            // row is never taken as the "latest" cost of the product; its cost is in price / avg_price_per_kg.
            createStockTransaction((int) $line->item_id, self::STOCK_IN_TRANSIT, $dc->dc_no, $kg, 'stock-in', $value, $costPerKg,
                "{$narration}: in transit", $common, 0.0);

            $costByProduct[$line->item_id] = ($costByProduct[$line->item_id] ?? 0) + $value;
        }

        $inTransit = $this->pathAccount(self::STOCK_IN_TRANSIT_PATH);
        foreach ($costByProduct as $productId => $value) {
            $product = Product::find($productId);
            $entries[] = $this->pair($value, $inTransit, $this->productAccount($product), "export-dc-in-transit-item-{$productId}",
                "{$product?->name} moved to Stock in Transit on Export DC {$dc->dc_no}.");
        }

        return $entries;
    }

    /**
     * Actual expenses of the DC: [key => ['amount' (PKR), 'amount_fc' (or null), 'units', 'party' => Account, 'note', ...]]
     */
    private function deliveryChallanActuals(ExportDeliveryChallan $dc, ExportDeliveryOrder $do, ExportOrder $eo, float $rate): array
    {
        $lines = $dc->delivery_challan_data;
        $dcMt = round((float) $lines->sum('qty'), 4);
        $tickets = $lines->map(fn ($l) => $l->loadingProgramItem)->filter()->unique('id')->values();
        $containers = max(1, $tickets->count());
        $actuals = [];

        // Transporter: rate of the truck's own transporter
        $transporterId = $tickets->first()?->transporter_id ?: ($this->idList($dc->transporter)[0] ?? null);
        if ($transporterId) {
            $transporter = Transporter::find($transporterId);
            $amount = $this->highestTransporterAmount($eo, [$transporterId], $dcMt, $containers);
            if ($amount === null) {
                throw new \RuntimeException('No Logistics rate found for transporter ' . ($transporter->name ?? "#{$transporterId}") . " on Export Order {$eo->voucher_no}.");
            }
            $actuals['transporter'] = [
                'amount' => round($amount['amount'], 2),
                'party' => $this->partyAccount($transporter, 'Transporter'),
                'note' => "{$amount['rate_type']} @ " . number_format($amount['rate'], 2) . " x {$amount['qty_label']}",
                'party_id' => $transporterId,
            ];
        }

        // Labour: the DC's loading labour (bags x labour rate)
        $labourAmount = round((float) ($dc->labour_amount ?: $lines->sum('labour_amount')), 2);
        if ($labourAmount > 0) {
            $vendor = $dc->labour ? Vendor::find($dc->labour) : null;
            $actuals['labour'] = [
                'amount' => $labourAmount,
                'party' => $this->partyAccount($vendor, 'Labour vendor'),
                'note' => 'Loading labour ' . ($vendor->name ?? ''),
                'party_id' => $vendor?->id,
            ];
        }

        // Commission: per ton x DC MT, in the Export Order's currency
        $perTon = (float) ($eo->commission_amount_per_ton ?? 0);
        if ($perTon > 0 && $eo->broker_id) {
            $broker = Broker::find($eo->broker_id);
            $fc = round($perTon * $dcMt, 4);
            $actuals['commission'] = [
                'amount' => round($fc * $rate, 2),
                'amount_fc' => $fc,
                'party' => $this->partyAccount($broker, 'Broker'),
                'note' => number_format($perTon, 2) . "/MT x {$dcMt} MT @ {$rate}",
                'party_id' => $broker?->id,
            ];
        }

        // Sea freight: one container (or the DC's MT when bulk), in the Export Order's currency
        $freight = $this->seaFreightRate($eo, $do->shipping_line);
        $units = $freight['basis'] === 'container' ? $containers : $dcMt;
        $fc = round($freight['price'] * $units, 4);
        $actuals['sea_freight'] = [
            'amount' => round($fc * $rate, 2),
            'amount_fc' => $fc,
            'party' => $this->markerOrPathAccount(self::SHIPPING_LINE_ACCOUNT),
            'note' => number_format($freight['price'], 2) . " x {$units} @ {$rate} ({$freight['shipping_line']})",
        ];

        // Clearing agent: master rate per container or per MT
        $agent = $do->c_agent ? ClearingAgent::find($do->c_agent) : null;
        if ($agent && (float) $agent->rate > 0) {
            $perMt = ($agent->rate_type ?? 'per_container') === 'per_mt';
            $agentUnits = $perMt ? $dcMt : $containers;
            $actuals['clearing_agent'] = [
                'amount' => round((float) $agent->rate * $agentUnits, 2),
                'party' => $this->partyAccount($agent, 'Clearing agent'),
                'note' => "{$agent->name} @ " . number_format((float) $agent->rate, 2) . ($perMt ? " per MT x {$dcMt}" : " per container x {$agentUnits}"),
                'party_id' => $agent->id,
            ];
        }

        // Weighbridge: the trucks' First Weighbridge fee, earned by the location's in-house weighbridge
        foreach ($tickets as $ticket) {
            $fee = round((float) ($ticket->exportFirstWeighbridge?->weighbridge_amount ?? 0), 2);
            if ($fee <= 0) {
                continue;
            }
            // Export tickets usually carry no arrival location: fall back to the DC's, then the DO's, first factory
            $locationId = $ticket->first_weighbridge_location_id
                ?: $ticket->arrival_location_id
                ?: ($this->idList($dc->arrival_id)[0] ?? null)
                ?: ($do->locations->flatMap(fn ($loc) => $this->idList($loc->arrival_location_ids))->first());
            $location = $locationId ? ArrivalLocation::find($locationId) : null;
            $account = $location?->getOrCreateRevenueAccount($dc->company_id);
            if (!$account) {
                throw new \RuntimeException("In-house weighbridge account not found for the arrival location of truck {$ticket->truck_number} (Export DC {$dc->dc_no}).");
            }
            $actuals['weighbridge'] = [
                'amount' => round(($actuals['weighbridge']['amount'] ?? 0) + $fee, 2),
                'party' => $account,
                'note' => "First Weighbridge fee ({$location->name})",
            ];
        }

        foreach ($actuals as $key => $actual) {
            $actuals[$key]['amount_fc'] = $actual['amount_fc'] ?? null;
            $actuals[$key]['units'] = ($this->snapshot($do)['items'][$key]['basis'] ?? 'container') === 'mt' ? $dcMt : $containers;
        }

        return array_filter($actuals, fn ($a) => $a['amount'] > 0);
    }

    /**
     * Ledger pairs of one actual expense of a DC:
     *   Dr Accrual / Cr Party                         the actual amount
     *   Dr Expense / Cr Accrual (or the reverse)      actual vs accrued, at the DO's rate
     *   Dr Exchange / Cr Accrual (or the reverse)     the currency rate difference
     * The accrual is debited, net, by exactly the share of the DO released for this DC.
     */
    private function deliveryChallanExpenseEntries(ExportDeliveryChallan $dc, ExportDeliveryOrder $do, string $key, array $actual, int $currencyId, float $dcRate): array
    {
        $item = $this->snapshot($do)['items'][$key] ?? null;
        $doRate = (float) ($this->snapshot($do)['rate'] ?? $dcRate);
        $label = self::EXPENSES[$key]['label'];

        $release = 0.0;
        if ($item) {
            $release = round(min((float) $item['unit_amount'] * (float) $actual['units'], max(0, $this->remainingAccrual($do, $key))), 2);
        }

        $actualAmount = round($actual['amount'], 2);
        if ($actual['amount_fc'] !== null && $doRate > 0) {
            // Amount difference at the DO's rate, the rest is the rate difference
            $amountDiff = round(($actual['amount_fc'] - $release / $doRate) * $doRate, 2);
            $exchangeDiff = round($actualAmount - $release - $amountDiff, 2);
        } else {
            $amountDiff = round($actualAmount - $release, 2);
            $exchangeDiff = 0.0;
        }

        $accrual = $this->accrualAccount($key);
        $purpose = self::accrualPurpose($key);
        $fc = $actual['amount_fc'] !== null ? $this->fcData($currencyId, $actual['amount_fc'], $dcRate) : [];

        $entries = [
            $this->pair($actualAmount, $accrual, $actual['party'], $purpose,
                "{$label} on Export DC {$dc->dc_no}: {$actual['note']}", $fc),
        ];

        foreach ([[$amountDiff, $this->expenseAccount($key), 'difference from the accrual'], [$exchangeDiff, $this->markerOrPathAccount(self::EXCHANGE_ACCOUNT), 'currency rate ' . $doRate . ' -> ' . $dcRate]] as [$diff, $account, $what]) {
            if ($diff > 0) {
                $entries[] = $this->pair($diff, $account, $accrual, $purpose, "{$label} {$what} on Export DC {$dc->dc_no}.");
            } elseif ($diff < 0) {
                $entries[] = $this->pair(-$diff, $accrual, $account, $purpose, "{$label} {$what} on Export DC {$dc->dc_no}.");
            }
        }

        return $entries;
    }

    /**
     * Payment requests of the DC's parties (transporter, labour vendor, broker, clearing agent, shipping line),
     * approved with the DC. A request already paid through a payment voucher is never changed.
     */
    private function syncDeliveryChallanPaymentRequests(ExportDeliveryChallan $dc, array $actuals): void
    {
        $firstLine = $dc->delivery_challan_data->first();
        $ticket = $firstLine?->loadingProgramItem;
        $truckNo = $firstLine?->truck_no ?: $ticket?->truck_number;
        $approverId = auth()->user()->id ?? 1;

        foreach (self::EXPENSES as $key => $expense) {
            $requestType = $expense['request_type'];
            if (!$requestType || $key === 'weighbridge') {
                continue;
            }

            $request = PaymentRequest::where('delivery_challan_id', $dc->id)->where('request_type', $requestType)->first();
            if ($request && $request->paymentVoucherData) {
                continue;
            }

            $actual = $actuals[$key] ?? null;
            if (!$actual || $actual['amount'] <= 0) {
                if ($request) {
                    $data = $request->paymentRequestData;
                    PaymentRequestApproval::where('payment_request_id', $request->id)->delete();
                    $request->delete();
                    if ($data && $data->paymentRequests()->count() === 0) {
                        $data->delete();
                    }
                }
                continue;
            }

            $notes = "{$expense['label']} payment for Export DC {$dc->dc_no}" . ($truckNo ? " (Truck: {$truckNo})" : '') . ": {$actual['note']}";
            $dataPayload = [
                'delivery_challan_id' => $dc->id,
                'account_id' => $actual['party']->id,
                'truck_no' => $truckNo,
                'loading_date' => $dc->dispatch_date,
                'no_of_bags' => $dc->delivery_challan_data->sum('no_of_bags'),
                'loading_weight' => round((float) $dc->delivery_challan_data->sum('qty') * 1000, 2),
                'total_amount' => $actual['amount'],
                'remaining_amount' => $actual['amount'],
                'paid_amount' => 0,
                'module_type' => 'delivery_challan',
                'notes' => $notes,
            ];
            if ($key === 'labour') {
                $dataPayload['labour_vendor_id'] = $actual['party_id'] ?? null;
            }
            if ($key === 'commission') {
                $dataPayload['broker_id'] = $actual['party_id'] ?? null;
            }

            $data = $request?->paymentRequestData;
            if ($data) {
                $data->update($dataPayload);
            } else {
                $data = PaymentRequestData::create($dataPayload);
            }

            $requestPayload = [
                'account_id' => $actual['party']->id,
                'amount' => $actual['amount'],
                'description' => $notes,
                'status' => 'approved',
                'am_approval_status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => now(),
            ];

            if ($request) {
                $request->update($requestPayload);
            } else {
                $request = PaymentRequest::create($requestPayload + [
                    'delivery_challan_id' => $dc->id,
                    'payment_request_data_id' => $data->id,
                    'request_no' => $this->generatePaymentRequestNumber(),
                    'request_type' => $requestType,
                    'module_type' => 'delivery_challan',
                ]);
            }

            PaymentRequestApproval::updateOrCreate(
                ['payment_request_id' => $request->id],
                [
                    'payment_request_data_id' => $data->id,
                    'status' => 'approved',
                    'approver_id' => $approverId,
                    'amount' => $actual['amount'],
                    'request_type' => $requestType,
                    'remarks' => 'Auto-approved via Export Delivery Challan',
                ]
            );
        }
    }

    // ------------------------------------------------------------------
    // Bill of Lading: stock leaves Stock in Transit, sale and COGS
    // ------------------------------------------------------------------

    public function handleBillOfLadingApproval(BillOfLading $bl): void
    {
        $bl = BillOfLading::findOrFail($bl->id);
        $voucherNo = $bl->bill_no ?: "BL-{$bl->id}";

        DB::transaction(function () use ($bl, $voucherNo) {
            $this->reverseBillOfLading($bl);

            $entries = [];
            $inTransit = $this->pathAccount(self::STOCK_IN_TRANSIT_PATH);
            $cogs = $this->pathAccount(self::COGS_PATH);
            $revenue = $this->pathAccount(self::SALES_REVENUE_PATH);

            foreach ($this->billOfLadingChallans($bl) as $dc) {
                $cost = 0.0;
                $shippedLines = [];

                foreach ($dc->delivery_challan_data as $line) {
                    $row = Stock::where('voucher_type', self::STOCK_IN_TRANSIT)
                        ->where('voucher_no', $dc->dc_no)
                        ->where('type', 'stock-in')
                        ->where('parentable_type', ExportDeliveryChallanData::class)
                        ->where('parentable_id', $line->id)
                        ->first();
                    if (!$row) {
                        continue; // DC approved before this ledger: it never went into Stock in Transit
                    }

                    // Left in transit (not already shipped on another Bill of Lading)
                    $out = (float) Stock::where('voucher_type', self::STOCK_BILL_OF_LADING)
                        ->where('type', 'stock-out')
                        ->where('parentable_type', ExportDeliveryChallanData::class)
                        ->where('parentable_id', $line->id)
                        ->sum('qty');
                    $kg = round((float) $row->qty - $out, 2);
                    if ($kg <= 0) {
                        continue;
                    }

                    $costPerKg = (float) $row->avg_price_per_kg;
                    $value = round($kg * $costPerKg, 2);
                    createStockTransaction((int) $row->product_id, self::STOCK_BILL_OF_LADING, $voucherNo, $kg, 'stock-out', $value, $costPerKg,
                        "Bill of Lading {$voucherNo}: shipped (Export DC {$dc->dc_no})", [
                            'company_id' => $dc->company_id,
                            'brand_id' => $row->brand_id,
                            'parentable_type' => ExportDeliveryChallanData::class,
                            'parentable_id' => $line->id,
                        ], $costPerKg);

                    $cost += $value;
                    $shippedLines[] = ['line' => $line, 'share' => $kg / max((float) $row->qty, 0.0001)];
                }

                if (!$shippedLines) {
                    continue;
                }

                $entries[] = $this->pair($cost, $cogs, $inTransit, "export-bl-cogs-dc-{$dc->id}",
                    "Cost of goods shipped on Bill of Lading {$voucherNo} (Export DC {$dc->dc_no}).");

                // Sale: DC qty x Export Order rate, at the currency rate taken on the DC
                $dcRate = (float) $dc->currency_rate;
                if ($dcRate <= 0) {
                    throw new \RuntimeException("Export DC {$dc->dc_no} has no currency rate. Approve it again before this Bill of Lading.");
                }
                $fc = round(collect($shippedLines)->sum(fn ($s) => (float) $s['line']->qty * (float) $s['line']->rate * $s['share']), 4);
                $customer = $this->partyAccount($dc->customer ?? Customer::find($dc->customer_id), 'Customer');
                $currencyId = $this->deliveryOrderOfChallan($dc)?->exportOrder?->currency_id;

                $entries[] = $this->pair($fc * $dcRate, $customer, $revenue, "export-bl-revenue-dc-{$dc->id}",
                    "Export sale on Bill of Lading {$voucherNo} (Export DC {$dc->dc_no}): " . number_format($fc, 2) . " @ {$dcRate}.",
                    $currencyId ? $this->fcData($currencyId, $fc, $dcRate) : []);
            }

            $this->post(self::blKey($bl), $this->voucherTypeId(self::VT_CODE_BILL_OF_LADING), $voucherNo, $entries, [
                'company_id' => $bl->company_id,
                'against_reference_no' => $voucherNo,
                'payment_against' => 'export-bill-of-lading',
            ]);
        });
    }

    public function reverseBillOfLading(BillOfLading $bl): void
    {
        $this->reverse(self::blKey($bl));

        Stock::where('voucher_type', self::STOCK_BILL_OF_LADING)
            ->where('voucher_no', $bl->bill_no ?: "BL-{$bl->id}")
            ->delete();
    }

    /** Approved Export DCs of a Bill of Lading. */
    private function billOfLadingChallans(BillOfLading $bl): Collection
    {
        $ids = collect($bl->selected_delivery_challan_ids ?: [])
            ->push($bl->export_delivery_challan_id)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        return ExportDeliveryChallan::with(['delivery_challan_data', 'customer'])
            ->whereIn('id', $ids)
            ->where('am_approval_status', 'approved')
            ->get();
    }

    // ------------------------------------------------------------------
    // Rates and amounts
    // ------------------------------------------------------------------

    /** [Currency, rate] of the Export Order's currency from the Currency master. The rate must be set. */
    private function currencyRate(ExportOrder $eo): array
    {
        $currency = $eo->currency_id ? Currency::find($eo->currency_id) : null;
        if (!$currency) {
            throw new \RuntimeException("Export Order {$eo->voucher_no} has no currency.");
        }

        $rate = round((float) $currency->rate, 4);
        if ($rate <= 0) {
            throw new \RuntimeException("Currency rate of {$currency->currency_name} is 0 in the Currency master. Please set the rate first.");
        }

        return [$currency, $rate];
    }

    /** Containers of the DO: its rows' containers, or MT / stuffing when they are not filled in. */
    private function deliveryOrderContainers(ExportDeliveryOrder $do): float
    {
        $containers = (float) $do->exportPackingItems->sum('no_of_containers');
        if ($containers > 0) {
            return $containers;
        }

        $containers = $do->exportPackingItems->sum(function ($row) {
            $stuffing = (float) $row->stuffing_in_container;
            return $stuffing > 0 ? ceil((float) $row->metric_tons / $stuffing) : 0;
        });
        if ($containers <= 0) {
            throw new \RuntimeException("Export DO {$do->reference_no} has no containers.");
        }

        return (float) $containers;
    }

    /**
     * Highest transporter amount among the Export Order's Logistics rates of the given transporters
     * (all its transporters when none of them is in Logistics). Null when the order has no rate at all.
     */
    private function highestTransporterAmount(ExportOrder $eo, array $transporterIds, float $mt, float $containers): ?array
    {
        $items = LogisticsItem::whereHas('logistics', function ($q) use ($eo) {
            $q->where('export_order_id', $eo->id)
                ->where(fn ($s) => $s->whereNull('am_approval_status')->orWhere('am_approval_status', '!=', 'rejected'));
        })->whereNotNull('rate')->get();

        $ids = array_map('intval', $transporterIds);
        $own = $items->filter(fn ($i) => in_array((int) $i->transporter_id, $ids, true));
        $candidates = $own->isNotEmpty() ? $own : $items;

        $best = null;
        foreach ($candidates as $item) {
            $rate = (float) $item->rate;
            $type = strtolower(str_replace(' ', '', (string) $item->rate_type));
            if ($type === 'permt') {
                $calc = ['amount' => $rate * $mt, 'basis' => 'mt', 'qty_label' => "{$mt} MT"];
            } elseif ($type === 'perkg') {
                $calc = ['amount' => $rate * $mt * 1000, 'basis' => 'mt', 'qty_label' => ($mt * 1000) . ' kg'];
            } else {
                $calc = ['amount' => $rate * $containers, 'basis' => 'container', 'qty_label' => "{$containers} trucks"];
            }

            if (!$best || $calc['amount'] > $best['amount']) {
                $best = $calc + ['rate' => $rate, 'rate_type' => $item->rate_type ?: 'Per Truck'];
            }
        }

        return $best && $best['amount'] > 0 ? $best : null;
    }

    /** Labour of the DO's rows: bags x the labour rate of the packing (highest of the DO's factories). */
    private function expectedLabour(ExportDeliveryOrder $do, ExportOrder $eo): array
    {
        $categoryId = $eo->product?->category_id;
        $factoryIds = $do->locations
            ->flatMap(fn ($loc) => $this->idList($loc->arrival_location_ids))
            ->unique()
            ->values()
            ->all();

        $amount = 0.0;
        $notes = [];
        foreach ($do->exportPackingItems as $row) {
            $bags = (float) $row->no_of_bags;
            if ($bags <= 0) {
                continue;
            }

            $size = (float) $row->bag_size;
            $packing = $this->bagPacking($size);
            $rate = ($categoryId && $packing && $factoryIds)
                ? (float) LabourRate::where('category_id', $categoryId)
                    ->whereIn('factory_id', $factoryIds)
                    ->where('bag_packing_id', $packing->id)
                    ->where('status', 'active')
                    ->max('rate')
                : 0.0;

            if ($rate <= 0) {
                throw new \RuntimeException('Labour rate not found for ' . rtrim(rtrim(number_format($size, 2, '.', ''), '0'), '.') . " kg bags of {$eo->product?->name} at the DO's factories. Please add it in the Labour Rate master first.");
            }

            $amount += $bags * $rate;
            $notes[] = "{$bags} bags @ {$rate}";
        }

        return ['amount' => $amount, 'note' => implode(', ', $notes)];
    }

    private function bagPacking(float $size): ?BagPacking
    {
        if ($size <= 0) {
            return null;
        }

        $label = rtrim(rtrim(number_format($size, 2, '.', ''), '0'), '.');

        return BagPacking::where('status', 1)
            ->whereIn('name', ["{$label} kg", "{$label}KG", "{$label} KG", "{$label}kg"])
            ->first();
    }

    /**
     * Approved rate of the Export Order's booked Sea Freight (the DO's shipping line first):
     * ['price', 'basis' => container|mt, 'shipping_line']
     */
    private function seaFreightRate(ExportOrder $eo, ?string $shippingLine): array
    {
        $freight = CFreight::with(['rates' => fn ($q) => $q->where('is_approved', 1)])
            ->where('export_order_id', $eo->id)
            ->where('status', 'Booked')
            ->latest('id')
            ->first();

        if (!$freight || $freight->rates->isEmpty()) {
            throw new \RuntimeException("Sea Freight is not booked (no approved rate) for Export Order {$eo->voucher_no}.");
        }

        $line = strtolower(trim((string) $shippingLine));
        $rateRow = $freight->rates->first(fn ($r) => $line !== '' && strtolower(trim((string) $r->shipping_line)) === $line)
            ?? $freight->rates->first();

        $price = trim((string) $rateRow->price);
        if (!is_numeric($price) || (float) $price <= 0) {
            throw new \RuntimeException("Sea Freight price \"{$rateRow->price}\" of {$rateRow->shipping_line} on Export Order {$eo->voucher_no} is not a number. Please correct it in Sea Freight.");
        }

        return [
            'price' => (float) $price,
            'basis' => $freight->is_bulk ? 'mt' : 'container',
            'shipping_line' => $rateRow->shipping_line ?: $shippingLine,
        ];
    }

    /** Weighbridge fee of one truck type at the DO's company location (highest when listed twice). */
    private function expectedWeighbridgeRate(ExportDeliveryOrder $do): float
    {
        $locationId = $do->locations->pluck('company_location_id')->filter()->first();
        $truckType = ArrivalTruckType::where('name', self::WEIGHBRIDGE_TRUCK_TYPE)->first();

        $rate = ($locationId && $truckType)
            ? (float) WeighbridgeAmount::where('truck_type_id', $truckType->id)
                ->where('company_location_id', $locationId)
                ->max('weighbridge_amount')
            : 0.0;

        if ($rate <= 0) {
            throw new \RuntimeException('Weighbridge amount of truck type "' . self::WEIGHBRIDGE_TRUCK_TYPE . "\" not found for the location of Export DO {$do->reference_no}. Please add it in the Weighbridge Amount master first.");
        }

        return $rate;
    }

    /** Current cost of the product per kg: latest stock-in cost (same as Sales). */
    private function currentCostPerKg(int $productId): float
    {
        return (float) (Stock::where('product_id', $productId)
            ->where('type', 'stock-in')
            ->where('avg_cost_price', '>', 0)
            ->latest('id')
            ->value('avg_cost_price') ?? 0);
    }

    /** What is still accrued for one expense of a DO (credits minus debits on its accrual account). */
    public function remainingAccrual(ExportDeliveryOrder $do, string $key): float
    {
        $sums = Transaction::where('account_id', $this->accrualAccount($key)->id)
            ->where('purpose', self::accrualPurpose($key))
            ->where('against_reference_no', $do->reference_no)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS cr, COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS dr")
            ->first();

        return round((float) $sums->cr - (float) $sums->dr, 2);
    }

    private function snapshot(?ExportDeliveryOrder $do): array
    {
        $raw = $do?->getRawOriginal('export_accrual_snapshot') ?? $do?->export_accrual_snapshot;
        if (is_array($raw)) {
            return $raw;
        }

        return $raw ? (json_decode($raw, true) ?: []) : [];
    }

    private function deliveryOrderOfChallan(ExportDeliveryChallan $dc): ?ExportDeliveryOrder
    {
        $doId = DB::table('delivery_challan_delivery_order')->where('delivery_challan_id', $dc->id)->value('delivery_order_id');

        if (!$doId) {
            $doDataId = $dc->delivery_challan_data->pluck('do_data_id')->filter()->first();
            $doId = $doDataId ? DB::table('export_delivery_order_packing_items')->where('id', $doDataId)->value('delivery_order_id') : null;
        }

        return $doId ? ExportDeliveryOrder::with('exportOrder')->find($doId) : null;
    }

    /** Ids from a JSON array, a comma list or a single id. */
    private function idList($value): array
    {
        if (is_array($value)) {
            $list = $value;
        } else {
            $decoded = json_decode((string) $value, true);
            $list = is_array($decoded) ? $decoded : explode(',', (string) $value);
        }

        return array_values(array_filter(array_map(fn ($v) => (int) trim((string) $v), $list)));
    }

    // ------------------------------------------------------------------
    // Accounts
    // ------------------------------------------------------------------

    private function expenseAccount(string $key): Account
    {
        return $this->markerOrPathAccount(self::EXPENSES[$key]['expense']);
    }

    private function accrualAccount(string $key): Account
    {
        $ref = self::EXPENSES[$key]['accrual'];
        if ($ref !== 'labour') {
            return $this->markerOrPathAccount($ref);
        }

        // Labour accrues in the existing "Labour" account of the Variables master (2-10-2)
        $account = Account::where('table_name', 'variables')->where('name', 'Labour')->first()
            ?? Account::where('hierarchy_path', self::LABOUR_ACCRUAL_PATH)->first();
        if (!$account) {
            throw new \RuntimeException('Labour accrual account (' . self::LABOUR_ACCRUAL_PATH . ') not found in the chart of accounts.');
        }

        return $account;
    }

    private function markerOrPathAccount(string $ref): Account
    {
        [$kind, $value] = explode(':', $ref, 2);
        if ($kind === 'path') {
            return $this->pathAccount($value);
        }

        $account = Account::where('table_name', $value)->first();
        if (!$account) {
            throw new \RuntimeException("Ledger account \"{$value}\" not found. Please run the export ledger migrations.");
        }

        return $account;
    }

    private function pathAccount(string $path): Account
    {
        $account = Account::where('hierarchy_path', $path)->first();
        if (!$account) {
            throw new \RuntimeException("Ledger account {$path} not found in the chart of accounts.");
        }

        return $account;
    }

    private function productAccount(?Product $product): Account
    {
        return ($product?->account_id ? Account::find($product->account_id) : null)
            ?? $this->pathAccount(self::INVENTORY_PATH);
    }

    private function partyAccount($party, string $what): Account
    {
        $account = $party?->account_id ? Account::find($party->account_id) : null;
        if (!$account) {
            throw new \RuntimeException("{$what} " . ($party->name ?? $party->company_name ?? '') . ' has no ledger account. Please set its account first.');
        }

        return $account;
    }

    private function voucherTypeId(string $code): int
    {
        $id = DB::table('transaction_voucher_types')->where('code', $code)->value('id');
        if (!$id) {
            throw new \RuntimeException("Transaction voucher type {$code} not found. Please run the export ledger migrations.");
        }

        return (int) $id;
    }

    // ------------------------------------------------------------------
    // Posting
    // ------------------------------------------------------------------

    private function fcData(int $currencyId, float $amountFc, float $rate): array
    {
        return ['currency_id' => $currencyId, 'fc_amount' => round($amountFc, 4), 'exchange_rate' => $rate];
    }

    private function pair(float $amount, Account $debit, Account $credit, string $purpose, string $remarks, array $fc = []): ?array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        return compact('amount', 'debit', 'credit', 'purpose', 'remarks', 'fc');
    }

    private function reverse(string $sourceKey): void
    {
        Transaction::where('action', $sourceKey)->delete();
    }

    private function post(string $sourceKey, int $voucherTypeId, string $voucherNo, array $entries, array $common): void
    {
        $entries = array_values(array_filter($entries));

        DB::transaction(function () use ($sourceKey, $voucherTypeId, $voucherNo, $entries, $common) {
            $this->reverse($sourceKey);

            $base = [
                'action' => $sourceKey,
                'reference_no' => $voucherNo,
                'against_reference_no' => $common['against_reference_no'] ?? $voucherNo,
                'payment_against' => $common['payment_against'] ?? null,
                'voucher_date' => now()->format('Y-m-d'),
                'company_id' => $common['company_id'] ?? auth()->user()?->current_company_id ?? 1,
                'created_by' => auth()->user()?->id ?? 1,
            ];

            foreach ($entries as $e) {
                createTransaction($e['amount'], $e['debit']->id, $voucherTypeId, $voucherNo, 'debit', 'no', $base + $e['fc'] + [
                    'counter_account_id' => $e['credit']->id,
                    'purpose' => $e['purpose'],
                    'remarks' => $e['remarks'],
                ]);
                createTransaction($e['amount'], $e['credit']->id, $voucherTypeId, $voucherNo, 'credit', 'no', $base + $e['fc'] + [
                    'counter_account_id' => $e['debit']->id,
                    'purpose' => $e['purpose'],
                    'remarks' => $e['remarks'],
                ]);
            }
        });
    }

    private function generatePaymentRequestNumber(): string
    {
        $prefix = 'PR-' . date('Ym');
        $latest = PaymentRequest::where('request_no', 'like', $prefix . '%')->orderBy('id', 'desc')->value('request_no');
        $number = ($latest && preg_match('/PR-\d{6}(\d+)/', $latest, $m)) ? ((int) $m[1] + 1) : 1;

        return $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
