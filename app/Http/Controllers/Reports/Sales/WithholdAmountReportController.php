<?php

namespace App\Http\Controllers\Reports\Sales;

use App\Http\Controllers\Controller;
use App\Models\Master\CompanyLocation;
use App\Models\Master\Customer;
use App\Models\ReceiptVoucherAdvance;
use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\SalesOrder;
use App\Services\SaleAdvanceBalanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithholdAmountReportController extends Controller
{
    private const EPS = 0.01;

    public function __construct()
    {
        $this->middleware('check.company:report-sales-withhold-amount');
    }

    public function index(Request $request)
    {
        $deliveryOrders = $this->withheldDeliveryOrders($request)->get(['customer_id', 'so_id', 'location_id']);
        $customers = Customer::whereIn('id', $deliveryOrders->pluck('customer_id')->unique())->orderBy('name')->get(['id', 'name']);
        $saleOrders = SalesOrder::whereIn('id', $deliveryOrders->pluck('so_id')->unique())->orderByDesc('id')->get(['id', 'reference_no']);

        $locations = CompanyLocation::whereIn('id', $deliveryOrders->pluck('location_id')->unique())->orderBy('name')->get(['id', 'name']);

        return view('management.reports.sales.withhold-amount.index', compact('customers', 'saleOrders', 'locations'));
    }

    public function getList(Request $request, SaleAdvanceBalanceService $balances)
    {
        ini_set('max_execution_time', 300);

        $deliveryOrders = $this->withheldDeliveryOrders($request)
            ->when($request->filled('customer_id'), fn ($q) => $q->whereIn('customer_id', (array) $request->customer_id))
            ->when($request->filled('sale_order_id'), fn ($q) => $q->whereIn('so_id', (array) $request->sale_order_id))
            ->with(['customer:id,name', 'salesOrder:id,reference_no'])
            ->get(['id', 'customer_id', 'so_id', 'reference_no', 'withhold_amount', 'location_id', 'dispatch_date']);

        // Location and date pick DOs inside a sale order, so they are applied after its balance is spread over its DOs
        $locationIds = array_filter((array) $request->company_location_id);
        [$from, $to] = $this->dateRange($request->daterange);
        $matches = fn ($do) => (!$locationIds || in_array($do->location_id, $locationIds))
            && (!$from || ($do->dispatch_date && Carbon::parse($do->dispatch_date)->betweenIncluded($from, $to)));

        $rows = [];
        foreach ($deliveryOrders->groupBy('so_id') as $soId => $dos) {
            $picked = $dos->filter($matches);
            if ($picked->isEmpty()) {
                continue;
            }
            $remaining = $picked->count() === $dos->count()
                ? $this->remainingWithhold((int) $soId, $dos, $balances)
                : $this->remainingOfPicked((int) $soId, $dos, $picked->modelKeys(), $balances);
            if ($remaining <= self::EPS) {
                continue;
            }
            $rows[] = [
                'customer' => $dos->first()->customer->name ?? 'N/A',
                'sale_order' => $dos->first()->salesOrder->reference_no ?? 'N/A',
                'remaining' => $remaining,
            ];
        }

        $rows = collect($rows)->sortBy([['customer', 'asc'], ['sale_order', 'asc']])->values();
        $total = $rows->sum('remaining');

        return view('management.reports.sales.withhold-amount.getList', compact('rows', 'total'));
    }

    /** Daterange filter is "m/d/Y - m/d/Y". Returns [null, null] when it is empty or not valid. */
    private function dateRange($value): array
    {
        $dates = explode(' - ', (string) $value);
        try {
            return count($dates) === 2
                ? [Carbon::createFromFormat('m/d/Y', trim($dates[0]))->startOfDay(), Carbon::createFromFormat('m/d/Y', trim($dates[1]))->endOfDay()]
                : [null, null];
        } catch (\Throwable $e) {
            return [null, null];
        }
    }

    /**
     * Several DOs can share one voucher, so the remaining amount is split between them:
     * the oldest withhold counts as used first, what is left belongs to the newest DOs.
     * This way the filtered amounts always add up to the sale order's total.
     */
    private function remainingOfPicked(int $soId, $dos, array $pickedIds, SaleAdvanceBalanceService $balances): float
    {
        $sorted = $dos->sortBy([['dispatch_date', 'desc'], ['id', 'desc']])->values();
        $sum = $before = 0.0;
        foreach ($sorted as $i => $do) {
            $upTo = $this->remainingWithhold($soId, $sorted->take($i + 1), $balances);
            if (in_array($do->id, $pickedIds)) {
                $sum += $upTo - $before;
            }
            $before = $upTo;
        }

        return round($sum, 2);
    }

    /** Approved DOs that withheld something, limited to what the user may see. */
    private function withheldDeliveryOrders(Request $request)
    {
        return DeliveryOrder::where('am_approval_status', 'approved')
            ->where('withhold_amount', '>', 0)
            ->whereNotNull('so_id')
            ->where('company_id', $request->company_id)
            ->when(auth()->user()->user_type != 'super-admin', function ($q) {
                return $q->whereIn('location_id', getUserCurrentCompanyLocations());
            });
    }

    /**
     * Withheld money stays on its voucher and is used up when a later DO, JV or refund takes it.
     * What is left of it = the withheld amount, limited to what that voucher still has.
     */
    private function remainingWithhold(int $soId, $dos, SaleAdvanceBalanceService $balances): float
    {
        $ledger = $balances->rvLedger($soId);
        $free = $balances->freeAdvance($soId);

        $links = DB::table('delivery_order_receipt_voucher as dorv')
            ->whereIn('dorv.delivery_order_id', $dos->pluck('id'))
            ->where('dorv.withhold_amount', '>', 0)
            ->get(['dorv.delivery_order_id', 'dorv.receipt_voucher_id', 'dorv.receipt_voucher_advance_id', 'dorv.withhold_amount']);

        // Receipt vouchers of this sale order
        $fromRvs = 0.0;
        foreach ($links->whereNull('receipt_voucher_advance_id')->groupBy('receipt_voucher_id') as $rvId => $rows) {
            $fromRvs += min((float) $rows->sum('withhold_amount'), $ledger[$rvId]['available'] ?? 0);
        }

        // Withheld from a JV: saved per JV on new DOs; an old DO with no RV row carrying the withhold took it all from a JV
        $jvSaved = DB::table('settlement_adjustments')
            ->where('reference_type', 'journal_voucher')
            ->whereIn('voucher_no', $dos->pluck('reference_no')->filter()->all())
            ->where('withhold_amount', '>', 0)
            ->groupBy('voucher_no')
            ->select('voucher_no', DB::raw('SUM(withhold_amount) as total'))
            ->pluck('total', 'voucher_no');
        $rvLinkedDoIds = $links->pluck('delivery_order_id')->all();
        $jvWithheld = (float) $dos->sum(function ($do) use ($jvSaved, $rvLinkedDoIds) {
            if (isset($jvSaved[$do->reference_no])) {
                return (float) $jvSaved[$do->reference_no];
            }
            return in_array($do->id, $rvLinkedDoIds) ? 0.0 : (float) $do->withhold_amount;
        });
        $freeOutsideRvs = max(0, $free - array_sum(array_column($ledger, 'available')));
        $fromJvs = min($jvWithheld, $freeOutsideRvs);

        // Excess (advance) part of an RV is not tied to the sale order, so it is not in its free balance
        $fromAdvances = 0.0;
        foreach ($links->whereNotNull('receipt_voucher_advance_id')->groupBy('receipt_voucher_advance_id') as $advId => $rows) {
            $fromAdvances += min((float) $rows->sum('withhold_amount'), $this->advanceAvailable($advId));
        }

        return round(min($fromRvs + $fromJvs, $free) + $fromAdvances, 2);
    }

    private function advanceAvailable($advId): float
    {
        $adv = ReceiptVoucherAdvance::find($advId);
        $rvIsLive = $adv && DB::table('receipt_vouchers')
            ->where('id', $adv->receipt_voucher_id)
            ->whereNull('deleted_at')
            ->where('am_approval_status', 'approved')
            ->exists();
        if (!$rvIsLive) {
            return 0.0;
        }

        $usedByDos = (float) DB::table('delivery_order_receipt_voucher as dorv')
            ->join('delivery_order as d', 'd.id', '=', 'dorv.delivery_order_id')
            ->where('dorv.receipt_voucher_advance_id', $advId)
            ->where('d.am_approval_status', 'approved')
            ->sum('dorv.amount');
        $usedByJvs = (float) DB::table('journal_voucher_details as d')
            ->join('journal_vouchers as j', 'j.id', '=', 'd.journal_voucher_id')
            ->whereNull('j.deleted_at')
            ->whereNull('d.deleted_at')
            ->where('j.am_approval_status', '!=', 'rejected')
            ->where('d.receipt_voucher_id', $adv->receipt_voucher_id)
            ->sum('d.debit_amount');

        return max(0, (float) $adv->net_amount - $usedByDos - $usedByJvs);
    }
}
