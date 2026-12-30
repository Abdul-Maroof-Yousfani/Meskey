<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\DeliveryOrderRequest;
use App\Models\BagType;
use App\Models\Master\ArrivalLocation;
use App\Models\Master\ArrivalSubLocation;
use App\Models\Master\CompanyLocation;
use App\Models\Master\Customer;
use App\Models\Master\PayType;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\ReceiptVoucher;
use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\SalesOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class DeliveryOrderController extends Controller
{
    public function index()
    {
        
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list'), 403);
        // Only get customers that have delivery order records
        $customerIds = DeliveryOrder::visibleToUser()->distinct()->pluck('customer_id')->filter();
        $customers = Customer::whereIn('id', $customerIds)->get();

        // Only get items that have delivery order data records
        $itemIds = \App\Models\Sales\DeliveryOrderData::whereIn('delivery_order_id', DeliveryOrder::visibleToUser()->select('id'))->distinct()->pluck('item_id')->filter();
        $items = Product::whereIn('id', $itemIds)->get();

        // Only get sale orders that are linked to delivery orders
        $soIds = DeliveryOrder::visibleToUser()->distinct()->pluck('so_id')->filter();
        $saleOrders = SalesOrder::whereIn('id', $soIds)->select('id', 'reference_no')->get();

        return view('management.sales.delivery-order.index', compact('customers', 'items', 'saleOrders'));
    }

    public function view(int $id)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list'), 403);

        $payment_terms = PaymentTerm::select('id', 'desc')->where('status', 'active')->get();
        $customers = Customer::where("type", "local")->get();
        $delivery_order = DeliveryOrder::with(['delivery_order_data', 'receipt_vouchers.advances', 'withheld_receipt_voucher'])->findOrFail($id);
        abort_if(!$delivery_order->isVisibleToUser(), 403, 'Unauthorized access to this Delivery Order.');
        $sales_orders = SalesOrder::where('customer_id', $delivery_order->customer_id)
            ->where('am_approval_status', 'approved')
            ->get()
            ->filter(function ($so) {
                if ($so->transporter_used == 'yes') {
                    return $so->logistics()->where('am_approval_status', 'approved')->exists();
                }
                return true;
            });

        $receipt_vouchers = $delivery_order->receipt_vouchers->map(function ($rv) {
            if ($rv->pivot->receipt_voucher_advance_id) {
                $adv = \App\Models\ReceiptVoucherAdvance::find($rv->pivot->receipt_voucher_advance_id);
                $rv->unified_id = "adv_{$rv->pivot->receipt_voucher_advance_id}";
                $rv->unified_text = "advance (" . ($adv->net_amount ?? '0') . ")";
            } else {
                $rv->unified_id = "rv_{$rv->id}";
                $rv->unified_text = "{$rv->unique_no} ({$rv->ref_bill_no})";
            }
            $rv->remaining_amount = $rv->pivot->amount;
            return $rv;
        });

        $sale_order_of_delivery_order = SalesOrder::find($delivery_order->so_id);
        $latestLog = $delivery_order->approvalLogs()->with(['user', 'role'])->latest()->first();

        // Fetch JVs that are linked to this DO
        $linked_jvs = DB::table('settlement_adjustments')
            ->where('reference_type', 'journal_voucher')
            ->where('voucher_no', $delivery_order->reference_no)
            ->get();
            
        $rv_withhold_exists = $delivery_order->receipt_vouchers->where('pivot.withhold_amount', '>', 0)->count() > 0;
        $jv_withhold_saved = $this->jvWithholdSaved($linked_jvs);

        $journal_vouchers = [];
        foreach ($linked_jvs as $jv_adj) {
            $jv = DB::table('journal_vouchers')->where('id', $jv_adj->reference_id)->first();
            if ($jv) {
                $is_withheld = (float) ($jv_adj->withhold_amount ?? 0) > 0;
                // Old DOs: JV withhold was not saved per JV, so match it from the balances
                if (!$jv_withhold_saved && !$rv_withhold_exists && $delivery_order->withhold_amount > 0) {
                    $cust_credit = DB::table('journal_voucher_details')
                        ->where('journal_voucher_id', $jv->id)
                        ->where('acc_id', function($q) use ($delivery_order) {
                            $q->select('account_id')->from('customers')->where('id', $delivery_order->customer_id);
                        })
                        ->sum('credit_amount');
                    $other_spent = DB::table('settlement_adjustments')
                        ->where('reference_type', 'journal_voucher')
                        ->where('reference_id', $jv->id)
                        ->where('voucher_no', '!=', $delivery_order->reference_no)
                        ->sum('amount');
                    $avail = doubleval($cust_credit) - doubleval($other_spent);
                    if (abs(($avail - $jv_adj->amount) - $delivery_order->withhold_amount) < 0.01) {
                        $is_withheld = true;
                    }
                }

                $journal_vouchers[] = [
                    'id' => $jv->id,
                    'text' => $jv->jv_no . ' (Consumed: ' . $jv_adj->amount . ')',
                    'amount' => $jv_adj->amount,
                    'is_withheld' => $is_withheld,
                    'withheld_amount' => (float) ($jv_adj->withhold_amount ?? 0),
                ];
            }
        }

        return view('management.sales.delivery-order.view', compact('sale_order_of_delivery_order', 'payment_terms', 'delivery_order', 'customers', 'sales_orders', 'receipt_vouchers', 'journal_vouchers', 'latestLog'));
    }

    public function getStats(Request $request, int $id)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list'), 403);
        $delivery_order = DeliveryOrder::with([
            'customer',
            'salesOrder',
            'delivery_order_data.item',
            'delivery_order_data.brand',
            'delivery_challans' => function ($q) {
                $q->where('delivery_challans.am_approval_status', '!=', 'rejected');
            }
        ])->findOrFail($id);
        abort_if(!$delivery_order->isVisibleToUser(), 403, 'Unauthorized access to this Delivery Order.');

        $doQty = (float) $delivery_order->delivery_order_data->sum('qty');
        $doDataIds = $delivery_order->delivery_order_data->pluck('id')->toArray();

        $dcQty = (float) \App\Models\Sales\DeliveryChallanData::whereIn('do_data_id', $doDataIds)
            ->whereHas('deliveryChallan', function ($q) {
                $q->where('am_approval_status', '!=', 'rejected');
            })
            ->sum('qty');

        if ($dcQty <= 0) {
            $dcQty = (float) $delivery_order->delivery_challans()
                ->where('delivery_challans.am_approval_status', '!=', 'rejected')
                ->sum('delivery_challan_delivery_order.qty');
        }

        $refundStats = function_exists('get_delivery_order_refund_stats') ? get_delivery_order_refund_stats($id) : null;
        $allowedDoQty = (!empty($refundStats) && $refundStats['remaining_allowed_qty'] < $doQty) ? (float) $refundStats['remaining_allowed_qty'] : $doQty;

        $remainingQty = max(0, $allowedDoQty - $dcQty);

        // Item-wise stats
        $itemStats = [];
        $totalItemDoQty = 0;
        $totalItemDcQty = 0;
        $totalItemRemainingQty = 0;
        $totalItemBags = 0;

        foreach ($delivery_order->delivery_order_data as $itemData) {
            $iDoQty = (float) $itemData->qty;
            $iDcQty = (float) \App\Models\Sales\DeliveryChallanData::where('do_data_id', $itemData->id)
                ->whereHas('deliveryChallan', function ($q) {
                    $q->where('am_approval_status', '!=', 'rejected');
                })
                ->sum('qty');

            $iAllowedQty = (!empty($refundStats) && $refundStats['remaining_allowed_qty'] < $iDoQty) ? (float) $refundStats['remaining_allowed_qty'] : $iDoQty;
            $iRemQty = max(0, $iAllowedQty - $iDcQty);

            $totalItemDoQty += $iDoQty;
            $totalItemDcQty += $iDcQty;
            $totalItemRemainingQty += $iRemQty;
            $totalItemBags += (float) ($itemData->no_of_bags ?? 0);

            $itemStats[] = [
                'item_id' => $itemData->item_id,
                'item_name' => $itemData->item->name ?? 'N/A',
                'brand_name' => $itemData->brand->name ?? 'N/A',
                'bag_type' => bag_type_name($itemData->bag_type),
                'bag_size' => $itemData->bag_size,
                'no_of_bags' => $itemData->no_of_bags,
                'rate' => $itemData->rate,
                'do_qty' => $iDoQty,
                'dc_qty' => $iDcQty,
                'remaining_qty' => $iRemQty,
            ];
        }

        // Delivery Challans details
        $challans = [];
        foreach ($delivery_order->delivery_challans as $dc) {
            $dcDispatchedQty = (float) \App\Models\Sales\DeliveryChallanData::where('delivery_challan_id', $dc->id)
                ->whereIn('do_data_id', $doDataIds)
                ->sum('qty');
            if ($dcDispatchedQty <= 0) {
                $dcDispatchedQty = (float) ($dc->pivot->qty ?? 0);
            }

            $dcTrucks = \App\Models\Sales\DeliveryChallanData::where('delivery_challan_id', $dc->id)
                ->whereIn('do_data_id', $doDataIds)
                ->pluck('truck_no')
                ->filter()
                ->unique()
                ->implode(', ');

            $challans[] = [
                'id' => $dc->id,
                'reference_number' => $dc->reference_number ?? ('DC #' . $dc->id),
                'dc_no' => $dc->dc_no,
                'dispatch_date' => $dc->dispatch_date,
                'status' => $dc->am_approval_status ?? 'pending',
                'qty' => $dcDispatchedQty,
                'truck_no' => $dcTrucks ?: 'N/A',
            ];
        }

        return view('management.sales.delivery-order.doStatsModal', compact(
            'delivery_order',
            'doQty',
            'dcQty',
            'remainingQty',
            'itemStats',
            'challans',
            'totalItemDoQty',
            'totalItemDcQty',
            'totalItemRemainingQty',
            'totalItemBags',
            'refundStats'
        ));
    }

    public function create()
    {
        abort_if(!canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);
        $sale_orders = SalesOrder::select('reference_no', 'id', 'transporter_used')
            ->where('am_approval_status', 'approved')
            ->activeContract()
            ->where('delivery_date', '>=', now()->toDateString())
            ->get();

        // ->filter(function ($so) {
        //     if ($so->transporter_used == 'yes') {
        //         return $so->logistics()->where('am_approval_status', 'approved')->exists();
        //     }
        //     return true;
        // });
        $payment_terms = PaymentTerm::all();
        $customers = Customer::where("type", "local")->get();
        $items = Product::all();
        $pay_types = PayType::select('name', 'id')->where('status', 'active')->get();

        return view('management.sales.delivery-order.create', compact('payment_terms', 'customers', 'items', 'sale_orders', 'pay_types'));
    }

    public function store(DeliveryOrderRequest $request)
    {
        abort_if(!canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);
        DB::beginTransaction();

        $withholdVouchers = $this->withholdVouchers($request);
        $withholdLeft = round((float) ($request->withhold_amount ?? 0), 2);
        $withholdRvId = null;
        $withhold_rv_id = $this->firstWithholdRvId($withholdVouchers);

        $salesOrder = SalesOrder::find($request->sale_order_id);
        if ($salesOrder && $salesOrder->isClosed()) {
            return response()->json([
                'error' => "Sale Order #{$salesOrder->reference_no} is closed and cannot be used to create Delivery Orders.",
                'message' => "Sale Order #{$salesOrder->reference_no} is closed and cannot be used to create Delivery Orders."
            ], 422);
        }

        try {
            $delivery_order = DeliveryOrder::create([
                'customer_id' => $request->customer_id,
                'so_id' => $request->sale_order_id,
                'advance_amount' => $request->advance_amount ?? 0,
                'jv_amount' => $request->jv_amount ?? 0,
                'withhold_amount' => $request->withhold_amount ?? 0,
                'withhold_for_rv_id' => $withhold_rv_id,
                'dispatch_date' => $request->dispatch_date, // this is DO date
                'reference_no' => $this->getNumber($request, null, $request->dispatch_date),
                'ref_no' => $request->ref_no,
                'payment_term_id' => $request->payment_term_id ?? (PaymentTerm::first())->id,
                'sauda_type' => $request->sauda_type,
                'location_id' => $request->location_id,
                'arrival_location_id' => is_array($request->arrival_id) ? implode(',', $request->arrival_id) : $request->arrival_id,
                'sub_arrival_location_id' => is_array($request->storage_id) ? implode(',', $request->storage_id) : $request->storage_id,
                // 'line_desc' => $request->line_desc,
                // 'delivery_date' => $request->delivery_date,
                'line_desc' => $request->remarks ?? "",
                'remarks' => $request->remarks ?? "",
                'company_id' => $request->company_id,
                'created_by' => auth()->user()->id,
                'am_approval_status' => 'pending',
                'so_withhold_percentage' => $request->so_withhold_percentage ?? 0,
                'so_held_amount' => $request->so_held_amount ?? 0,
            ] + ($request->boolean('attach_to_loading_program') ? ['attach_to_loading_program' => true] : []));

            // foreach ($locations as $location) {
            //     $delivery_order->locations()->create([
            //         'location_id' => $location,
            //     ]);
            // }

            $raw_vouchers = $request->receipt_vouchers ?? [];
            $salesOrder = SalesOrder::find($request->sale_order_id);
            // This DO has nothing attached yet, so the whole free balance is available to it
            $poolLeft = $this->saleBalances()->freeAdvance((int) $request->sale_order_id, ['pending_rvs' => true]);

            if ($salesOrder && $salesOrder->pay_type_id == 10) {
                foreach ($raw_vouchers as $rv_val) {
                    if (str_starts_with($rv_val, 'adv_')) {
                        $adv_id = str_replace('adv_', '', $rv_val);
                        $adv = \App\Models\ReceiptVoucherAdvance::find($adv_id);
                        if ($adv) {
                            $spent = DB::table('delivery_order_receipt_voucher')
                                ->join('delivery_order', 'delivery_order.id', '=', 'delivery_order_receipt_voucher.delivery_order_id')
                                ->where('delivery_order_receipt_voucher.receipt_voucher_advance_id', $adv->id)
                                ->where('delivery_order.am_approval_status', '!=', 'rejected')
                                ->sum('delivery_order_receipt_voucher.amount');
                                
                            $jv_spent = DB::table('journal_voucher_details')
                                ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
                                ->whereNull('journal_vouchers.deleted_at')
                                ->whereNull('journal_voucher_details.deleted_at')
                                ->where('journal_vouchers.am_approval_status', '!=', 'rejected')
                                ->where('receipt_voucher_id', $adv->receipt_voucher_id)
                                ->sum('debit_amount');
                                
                            $spent += $jv_spent;
                                
                            $remaining = doubleval($adv->net_amount) - doubleval($spent);

                            $withhold_amount = $this->takeWithhold($rv_val, (float) $remaining, $withholdVouchers, $withholdLeft, $withholdRvId);

                            DB::table('delivery_order_receipt_voucher')->insert([
                                'delivery_order_id' => $delivery_order->id,
                                'receipt_voucher_id' => $adv->receipt_voucher_id,
                                'receipt_voucher_advance_id' => $adv->id,
                                'amount' => $remaining - $withhold_amount,
                                'withhold_amount' => $withhold_amount,
                                'last_withhold_amount' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    } else {
                        $rv_id = str_replace('rv_', '', $rv_val);
                        $rv = ReceiptVoucher::with('items')->find($rv_id);
                        if ($rv) {
                            $remaining = min($this->saleBalances()->rvAvailableForDo($rv->id, (int) $request->sale_order_id), max(0, $poolLeft));
                            $poolLeft -= $remaining;

                            $withhold_amount = $this->takeWithhold($rv_val, (float) $remaining, $withholdVouchers, $withholdLeft, $withholdRvId);

                            DB::table('delivery_order_receipt_voucher')->insert([
                                'delivery_order_id' => $delivery_order->id,
                                'receipt_voucher_id' => $rv->id,
                                'receipt_voucher_advance_id' => null,
                                'amount' => $remaining - $withhold_amount,
                                'withhold_amount' => $withhold_amount,
                                'last_withhold_amount' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            // Handle Journal Vouchers
            $journal_vouchers = $request->journal_vouchers ?? [];
            if ($salesOrder && $salesOrder->pay_type_id == 10) {
                foreach ($journal_vouchers as $jv_val) {
                    $jv_id = str_replace('jv_', '', $jv_val);
                    
                    $total_credit = DB::table('journal_voucher_details')
                        ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
                        ->whereNull('journal_vouchers.deleted_at')
                        ->whereNull('journal_voucher_details.deleted_at')
                        ->where('journal_vouchers.am_approval_status', 'approved')
                        ->where('journal_voucher_id', $jv_id)
                        ->where('acc_id', function($q) use ($request) {
                            $q->select('account_id')->from('customers')->where('id', $request->customer_id);
                        })
                        ->where(function ($q) use ($request, $jv_id) {
                            $q->where('journal_voucher_details.sales_order_id', $request->sale_order_id)
                              ->orWhereExists(function ($sub) use ($request, $jv_id) {
                                  $sub->select(DB::raw(1))
                                      ->from('journal_voucher_details as jvd_sub')
                                      ->where('jvd_sub.journal_voucher_id', $jv_id)
                                      ->whereNull('jvd_sub.deleted_at')
                                      ->where('jvd_sub.sales_order_id', $request->sale_order_id);
                              });
                        })
                        ->sum('credit_amount');
                        
                    if ($total_credit > 0) {
                        $spent = DB::table('settlement_adjustments')
                            ->where('reference_type', 'journal_voucher')
                            ->where('reference_id', $jv_id)
                            ->sum('amount');
                            
                        $remaining = min(doubleval($total_credit) - doubleval($spent), max(0, $poolLeft));

                        if ($remaining > 0) {
                            $poolLeft -= $remaining;
                            $withhold_amount = $this->takeWithhold($jv_val, (float) $remaining, $withholdVouchers, $withholdLeft, $withholdRvId);
                            $adjusted_amount = max(0, $remaining - $withhold_amount);

                            if ($adjusted_amount > 0 || $withhold_amount > 0) {
                                DB::table('settlement_adjustments')->insert([
                                    'reference_type' => 'journal_voucher',
                                    'reference_id' => $jv_id,
                                    'voucher_no' => $delivery_order->reference_no,
                                    'amount' => $adjusted_amount,
                                    'withhold_amount' => $withhold_amount,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    }
                }
            }

            if ($error = $this->finishWithhold($delivery_order, $salesOrder, $request, $withholdLeft, $withholdRvId)) {
                DB::rollBack();
                return response()->json($error, 422);
            }

            $firstSoData = $salesOrder?->sales_order_data?->first();
            $spent_qty = $firstSoData ? delivery_order_qty_used($firstSoData->id) : 0;
            $remaining_qty = $firstSoData ? delivery_order_qty_balance($firstSoData->id) : 0;

            foreach ($request->item_id as $key => $item) {
                $soDataId = $request->so_data_id[$key] ?? $firstSoData?->id;
                $itemRemaining = $soDataId ? delivery_order_qty_balance($soDataId) : $remaining_qty;

                if ($itemRemaining < (float) $request->qty[$key]) {
                    return response()->json("Total remaining qty(kg): $itemRemaining. you can not exceed this balance", 422);
                }

                $delivery_order->delivery_order_data()->create([
                    'item_id' => $request->item_id[$key],
                    'qty' => $request->qty[$key],
                    'rate' => $request->rate[$key],
                    'brand_id' => $request->brand_id[$key],
                    'bag_type' => $request->bag_type[$key],
                    'bag_size' => $request->bag_size[$key],
                    'no_of_bags' => $request->no_of_bags[$key],
                    'pack_size' => $request->pack_size[$key],
                    'so_data_id' => $request->so_data_id[$key],
                    "description" => $request->desc[$key] ?? ""
                ]);
            }

            DB::commit();

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json(['error' => $e->getMessage()], 500);

        }

        \App\Services\SaleNotificationService::sendDeliveryOrderNotification($delivery_order);

        return response()->json(['success' => 'Delivery Order has been created']);
    }

    /** Loading programs of a Sale Order that a new DO can be attached to (asked before saving the DO). */
    public function getSoLoadingPrograms(Request $request, \App\Services\LoadingProgramAttachService $service)
    {
        abort_if(!canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);
        $request->validate(['sale_order_id' => 'required|integer', 'location_id' => 'required|integer']);

        $trucks = $service->openTrucks((int) $request->sale_order_id, (int) $request->location_id)
            ->load('arrivalLocation', 'subArrivalLocation');

        return response()->json([
            'loading_programs' => $trucks->pluck('loading_program_id')->unique()->count(),
            'trucks' => $trucks->map(fn ($t) => [
                'ticket_no' => $t->transaction_number,
                'truck_no' => $t->truck_number,
                'factory' => $t->arrivalLocation?->name,
                'gala' => $t->subArrivalLocation?->name,
                'delivery_orders' => $t->deliveryOrders->pluck('reference_no')->filter()->values(),
            ])->values(),
        ]);
    }

    public function getList(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list'), 403);
        $perPage = $request->get('per_page', 25);

        // Eager load the inquiry + all its items + related product
        $delivery_orders = DeliveryOrder::visibleToUser()->with('salesOrder.parent_user', 'delivery_order_data', 'customer')->latest()
            ->when($request->filled('search_for_filter'), function ($q) use ($request) {
                $searchTerm = '%' . strtolower($request->search_for_filter) . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->whereRaw('LOWER(`reference_no`) LIKE ?', [$searchTerm])
                        ->orWhereRaw('LOWER(`ref_no`) LIKE ?', [$searchTerm])
                        ->orWhereHas('delivery_order_data', function ($q) use ($searchTerm) {
                            $q->whereRaw('CAST(`qty` AS CHAR) LIKE ?', [$searchTerm])
                                ->orWhereRaw('CAST(`rate` AS CHAR) LIKE ?', [$searchTerm])
                                ->orWhereRaw('CAST(`qty` * `rate` AS CHAR) LIKE ?', [$searchTerm]);
                        });
                });
            })
            // Filter by DO No
            ->when($request->filled('do_no_for_filter'), function ($q) use ($request) {
                $q->where(function ($sq) use ($request) {
                    $sq->where('reference_no', 'like', '%' . $request->do_no_for_filter . '%')
                        ->orWhere('ref_no', 'like', '%' . $request->do_no_for_filter . '%');
                });
            })
            // Filter by SO No
            ->when($request->filled('so_id_for_filter') && $request->so_id_for_filter != 'all', function ($q) use ($request) {
                $q->where('so_id', $request->so_id_for_filter);
            })
            // Filter by Customer
            ->when($request->filled('customer_id_for_filter') && $request->customer_id_for_filter != 'all', function ($q) use ($request) {
                $q->where('customer_id', $request->customer_id_for_filter);
            })
            // Filter by Item (through delivery_order_data relationship)
            ->when($request->filled('item_id_for_filter') && $request->item_id_for_filter != 'all', function ($q) use ($request) {
                $q->whereHas('delivery_order_data', function ($sq) use ($request) {
                    $sq->where('item_id', $request->item_id_for_filter);
                });
            })
            // Filter by Created At Date Range
            ->when($request->filled('created_at_for_filter'), function ($q) use ($request) {
                $dates = explode(' - ', $request->created_at_for_filter);
                if (count($dates) == 2) {
                    $q->whereBetween('created_at', [trim($dates[0]) . ' 00:00:00', trim($dates[1]) . ' 23:59:59']);
                }
            })
            // Filter by Delivery Date Range (dispatch_date)
            ->when($request->filled('delivery_date_for_filter'), function ($q) use ($request) {
                $dates = explode(' - ', $request->delivery_date_for_filter);
                if (count($dates) == 2) {
                    $q->whereBetween('dispatch_date', [trim($dates[0]), trim($dates[1])]);
                }
            })
            // Filter by Status
            ->when($request->filled('status_for_filter') && $request->status_for_filter != 'all', function ($q) use ($request) {
                $q->where('am_approval_status', $request->status_for_filter);
            })
            ->orderBy("reference_no", "desc")
            ->paginate($perPage);

        $groupedData = [];

        foreach ($delivery_orders as $delivery_order) {
            // dd();
            $so_no = $delivery_order->do_no_with_ref;
            $items = $delivery_order->delivery_order_data;

            if ($items->isEmpty()) {
                continue;
            }

            $itemRows = [];
            foreach ($items as $itemData) {
                $itemRows[] = [
                    'item_data' => $itemData,
                ];
            }

            $groupedData[] = [
                'sale_order' => $delivery_order,

                'so_no' => $so_no,
                'created_by_id' => $delivery_order->created_by,
                'delivery_date' => $delivery_order->salesOrder->delivery_date,
                'id' => $delivery_order->id,
                'customer_id' => $delivery_order->customer_id,
                'status' => $delivery_order->am_approval_status,
                'created_at' => $delivery_order->created_at,
                'customer' => $delivery_order->customer,
                'rowspan' => count($itemRows),
                'items' => $itemRows,
            ];



        }
        // dd($groupedData);
        return view('management.sales.delivery-order.getList', [
            'DeliveryOrders' => $delivery_orders,           // for pagination
            'groupedDeliveryOrders' => $groupedData,  // our grouped data
        ]);
    }

    public function getNumber(Request $request, $locationId = null, $contractDate = null)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $date = Carbon::parse($contractDate ?? $request->contract_date)->format('Y-m-d');

        $prefix = 'DO-' . Carbon::parse($contractDate ?? $request->contract_date)->format('Y-m-d');

        $latestContract = DeliveryOrder::withoutGlobalScopes()->where('reference_no', 'like', "$prefix-%")
            ->latest()
            ->first();

        $datePart = Carbon::parse($date)->format('Y-m-d');

        if ($latestContract) {
            $parts = explode('-', $latestContract->reference_no);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        $so_no = 'DO-' . $datePart . '-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        if (!$locationId && !$contractDate) {
            return response()->json([
                'success' => true,
                'so_no' => $so_no,
            ]);
        }

        return $so_no;
    }

    public function getSo(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $customer_id = $request->customer_id;

        // While editing a DO its own SO always stays selectable: the DO itself is what holds that SO's balance
        $ownSoId = $request->filled('delivery_order_id')
            ? DeliveryOrder::where('id', $request->delivery_order_id)->value('so_id')
            : null;

        $saleOrders = SalesOrder::with("locations")
            ->select('reference_no', 'id', 'pay_type_id', 'transporter_used')
            ->where('am_approval_status', 'approved')
            ->where('customer_id', $customer_id)
            ->where(function ($q) use ($ownSoId) {
                $q->where(function ($open) {
                    $open->activeContract()->where('delivery_date', '>=', now()->toDateString());
                });
                if ($ownSoId) {
                    $q->orWhere('id', $ownSoId);
                }
            })
            ->get()
            ->filter(function ($saleOrder) use ($ownSoId) {
                if ($ownSoId && $saleOrder->id == $ownSoId) {
                    return true;
                }

                // if ($saleOrder->transporter_used == 'yes') {
                //     $hasApprovedLogistics = $saleOrder->logistics()
                //         ->where('am_approval_status', 'approved')
                //         ->exists();
    
                //     if (!$hasApprovedLogistics) {
                //         return false;
                //     }
                // }
    
                if (DeliveryOrder::where('so_id', $saleOrder->id)->where('is_auto_created_from_so', true)->exists()) {
                    return true;
                }

                foreach ($saleOrder->sales_order_data as $data) {
                    $qtyBalance = delivery_order_qty_balance($data->id);
                    $bagBalance = delivery_order_balance($data->id);
                    if ($qtyBalance > 0 || $bagBalance > 0) {
                        return true;
                    }
                }

                return false;
            });


        $data = [];

        foreach ($saleOrders as $saleOrder) {
            $data[] = [
                'text' => $saleOrder->reference_no,
                'id' => $saleOrder->id,
                'type' => $saleOrder->pay_type_id,
            ];
        }



        return [
            "rawData" => $saleOrders,
            "processedData" => $data
        ];

    }

    public function getDetails(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $so_id = $request->so_id;

        $sale_order = SalesOrder::with([
            'sales_order_data',
            'delivery_order_transactions',
            'locations',
            'factories.factory',
            'sections.section',
        ])
            ->find($so_id);

        $locationIds = $sale_order->locations()->pluck('location_id')->toArray();
        $locations = CompanyLocation::whereIn('id', $locationIds)
            ->select('id', 'name')
            ->get()
            ->map(function ($loc) {
                return [
                    'id' => $loc->id,
                    'text' => $loc->name,
                ];
            })
            ->values();

        // Map selected factories grouped by company_location_id (location)
        $factoryMap = [];
        foreach ($sale_order->factories as $factoryPivot) {
            $factory = $factoryPivot->factory;
            if (!$factory) {
                continue;
            }
            $companyLocationId = $factory->company_location_id;
            $factoryMap[$companyLocationId][] = [
                'id' => $factory->id,
                'text' => $factory->name,

            ];
        }

        // Map selected sections grouped by arrival_location_id (factory)
        $sectionMap = [];
        foreach ($sale_order->sections as $sectionPivot) {
            $section = $sectionPivot->section;
            if (!$section) {
                continue;
            }
            $factoryId = $section->arrival_location_id;
            $sectionMap[$factoryId][] = [
                'id' => $section->id,
                'text' => $section->name . " (" . $section?->arrivalLocation?->name . ")",
            ];
        }

        $data = [
            'unused_amount' => $sale_order->sales_order_data()->sum(DB::raw('qty * rate')) - $sale_order->delivery_order_transactions()->sum(DB::raw('advance_amount')),
            'so_amount' => $sale_order->sales_order_data()->sum(DB::raw('qty * rate')),
            'amount_received' => $sale_order->delivery_order_transactions()->sum(DB::raw('advance_amount')),
            'sauda_type' => strtolower($sale_order->sauda_type),
            'delivery_date' => $sale_order->delivery_date,
            'payment_term_id' => $sale_order->payment_term_id,
            'pay_type_id' => $sale_order->pay_type_id,
            'locations' => $locations,
            'factory_map' => $factoryMap,
            'section_map' => $sectionMap,
        ];

        return $data;
    }

    public function get_so_items(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $so_id = $request->so_id;

        $items = Product::select('id', 'name')->get();
        $sale_order = SalesOrder::with('delivery_order_transactions', 'locations', 'delivery_orders', 'sales_order_data')
            ->find($so_id);

        $firstSoData = $sale_order?->sales_order_data?->first();
        if ($firstSoData) {
            $spent = delivery_order_qty_used($firstSoData->id);
            $remaining_qty = delivery_order_qty_balance($firstSoData->id);
        } else {
            $spent = 0;
            $remaining_qty = 0;
        }

        $bag_types = BagType::select('id', 'name')->get();

        // Editing a DO: what this DO holds is available to it again
        $ownDoLines = $request->filled('delivery_order_id')
            ? \App\Models\Sales\DeliveryOrderData::where('delivery_order_id', $request->delivery_order_id)->get()
            : collect();

        return view('management.sales.delivery-order.getItem', compact('sale_order', 'items', 'bag_types', 'spent', 'remaining_qty', 'ownDoLines'));
    }

    public function get_receipt_vouchers(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $customer_id = $request->customer_id;
        $sale_order_id = $request->sale_order_id;
        $data = [];

        // 1. Fetch Advances for the customer
        // Pending RVs are listed too: the DO can be created on them, but approved only after they are
        $advances = \App\Models\ReceiptVoucherAdvance::where('customer_id', $customer_id)
            ->whereHas('receiptVoucher', function($q) {
                $q->where('am_approval_status', '!=', 'rejected');
            })
            ->get()
            ->map(function ($adv) {
                // Calculate spent amount for this specific advance
                $spent = DB::table('delivery_order_receipt_voucher')
                    ->join('delivery_order', 'delivery_order.id', '=', 'delivery_order_receipt_voucher.delivery_order_id')
                    ->where('delivery_order_receipt_voucher.receipt_voucher_advance_id', $adv->id)
                    ->where('delivery_order.am_approval_status', '!=', 'rejected')
                    ->sum('delivery_order_receipt_voucher.amount');
                    
                $jv_spent = DB::table('journal_voucher_details')
                    ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
                    ->whereNull('journal_vouchers.deleted_at')
                    ->whereNull('journal_voucher_details.deleted_at')
                    ->where('journal_vouchers.am_approval_status', '!=', 'rejected')
                    ->where('receipt_voucher_id', $adv->receipt_voucher_id)
                    ->sum('debit_amount');
                    
                $spent += $jv_spent;
                
                $adv->remaining_amount = doubleval($adv->net_amount) - doubleval($spent);
                return $adv;
            })
            ->filter(fn($adv) => $adv->remaining_amount > 0);

        foreach ($advances as $adv) {
            $advPending = ($adv->receiptVoucher->am_approval_status ?? '') !== 'approved';
            $data[] = [
                'id' => "adv_{$adv->id}",
                'text' => "advance ({$adv->remaining_amount})" . ($advPending ? ' - Pending' : ''),
                'amount' => $adv->remaining_amount,
                'date' => $adv->receiptVoucher && $adv->receiptVoucher->rv_date
                    ? $adv->receiptVoucher->rv_date->format('Y-m-d')
                    : null,
            ];
        }

        // 2. Fetch Regular RVs linked to the Sale Order
        if ($sale_order_id) {
            $receipt_vouchers = ReceiptVoucher::with([
                'delivery_orders',
                'items' => function ($query) use ($sale_order_id) {
                    $query->where("reference_type", "sale_order")
                        ->where("reference_id", $sale_order_id);
                }
            ])
                ->where("customer_id", $customer_id)
                ->where("am_approval_status", "!=", "rejected")
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            // Editing a DO: what it has attached is available to it again. Pending RVs count here too.
            $exclude = ['pending_rvs' => true] + ($request->filled('delivery_order_id') ? ['do' => $request->delivery_order_id] : []);
            $rvLedger = $this->saleBalances()->rvLedger((int) $sale_order_id, $exclude);
            $poolLeft = $this->saleBalances()->freeAdvance((int) $sale_order_id, $exclude);

            foreach ($receipt_vouchers as $rv) {
                $remaining = min((float) ($rvLedger[$rv->id]['available'] ?? 0), $poolLeft);

                if ($remaining > 0) {
                    $poolLeft -= $remaining;
                    $data[] = [
                        'id' => "rv_{$rv->id}",
                        'text' => "{$rv->unique_no} ({$rv->ref_bill_no})" . ($rv->am_approval_status !== 'approved' ? ' - Pending' : ''),
                        'amount' => $remaining,
                        'date' => $rv->rv_date->format('Y-m-d'),
                    ];
                }
            }
        }

        return $data;
    }

    private function saleBalances(): \App\Services\SaleAdvanceBalanceService
    {
        return app(\App\Services\SaleAdvanceBalanceService::class);
    }

    /** Vouchers picked to carry the withhold (rv_ / adv_ / jv_ values). Old forms send a single value. */
    private function withholdVouchers(Request $request): array
    {
        $values = array_map('strval', (array) $request->input('withhold_for_rv', []));

        return array_values(array_unique(array_filter($values, fn ($v) => $v !== '')));
    }

    /** First picked RV, saved in withhold_for_rv_id until the real split is known */
    private function firstWithholdRvId(array $withholdVouchers): ?int
    {
        foreach ($withholdVouchers as $val) {
            if (str_starts_with($val, 'rv_')) {
                return (int) str_replace('rv_', '', $val);
            }
        }

        return null;
    }

    /** Part of the withhold this voucher takes: vouchers are filled one by one until the withhold is covered */
    private function takeWithhold(string $val, float $remaining, array $withholdVouchers, float &$withholdLeft, ?int &$withholdRvId): float
    {
        if ($withholdLeft <= 0.009 || $remaining <= 0 || !in_array($val, $withholdVouchers, true)) {
            return 0.0;
        }

        $share = round(min($remaining, $withholdLeft), 2);
        $withholdLeft = round($withholdLeft - $share, 2);

        if ($withholdRvId === null && str_starts_with($val, 'rv_')) {
            $withholdRvId = (int) str_replace('rv_', '', $val);
        }

        return $share;
    }

    /** The whole withhold must be covered by the picked vouchers; withhold_for_rv_id keeps the first RV that took a part */
    private function finishWithhold(DeliveryOrder $deliveryOrder, ?SalesOrder $salesOrder, Request $request, float $withholdLeft, ?int $withholdRvId): ?string
    {
        $total = round((float) ($request->withhold_amount ?? 0), 2);
        if (!$salesOrder || $salesOrder->pay_type_id != 10 || $total <= 0.009) {
            return null;
        }

        if ($withholdLeft > 0.009) {
            return 'Selected withhold vouchers cover only ' . number_format($total - $withholdLeft, 2)
                . ' of the withhold amount ' . number_format($total, 2) . '. Please select more vouchers.';
        }

        if ((int) $deliveryOrder->withhold_for_rv_id !== (int) $withholdRvId) {
            DB::table('delivery_order')->where('id', $deliveryOrder->id)->update(['withhold_for_rv_id' => $withholdRvId]);
        }

        return null;
    }

    /** Did this DO save its JV withhold per JV (new DOs), or only as the DO total (old DOs)? */
    private function jvWithholdSaved($linkedJvs): bool
    {
        return collect($linkedJvs)->contains(fn ($row) => (float) ($row->withhold_amount ?? 0) > 0);
    }

    public function get_journal_vouchers(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $customer_id = $request->customer_id;
        $sale_order_id = $request->sale_order_id;
        $data = [];

        if (!$customer_id || !$sale_order_id) {
            return $data;
        }

        $customer = Customer::find($customer_id);
        if (!$customer || !$customer->account_id) {
            return $data;
        }

        // Fetch JVs where this customer's account has a credit balance AND is linked to this specific SO
        $jv_details = DB::table('journal_voucher_details')
            ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
            ->whereNull('journal_vouchers.deleted_at')
            ->whereNull('journal_voucher_details.deleted_at')
            ->where('journal_vouchers.am_approval_status', 'approved')
            ->where('journal_voucher_details.acc_id', $customer->account_id)
            ->where('journal_voucher_details.credit_amount', '>', 0)
            ->where(function ($q) use ($sale_order_id) {
                $q->where('journal_voucher_details.sales_order_id', $sale_order_id)
                  ->orWhereExists(function ($sub) use ($sale_order_id) {
                      $sub->select(DB::raw(1))
                          ->from('journal_voucher_details as jvd_sub')
                          ->whereColumn('jvd_sub.journal_voucher_id', 'journal_vouchers.id')
                          ->whereNull('jvd_sub.deleted_at')
                          ->where('jvd_sub.sales_order_id', $sale_order_id);
                  });
            })
            ->select('journal_vouchers.id as jv_id', 'journal_vouchers.jv_no', 'journal_vouchers.jv_date', 'journal_voucher_details.id as jv_detail_id', 'journal_voucher_details.credit_amount')
            ->get();

        $delivery_order_id = $request->delivery_order_id;
        $grouped_details = $jv_details->groupBy('jv_id');
        $poolLeft = $this->saleBalances()->freeAdvance((int) $sale_order_id, $delivery_order_id ? ['do' => $delivery_order_id] : []);

        foreach ($grouped_details as $jv_id => $details) {
            $total_credit = $details->sum('credit_amount');
            $spent_query = DB::table('settlement_adjustments')
                ->where('reference_type', 'journal_voucher')
                ->where('reference_id', $jv_id);
                
            if ($delivery_order_id) {
                $do = DeliveryOrder::find($delivery_order_id);
                if ($do) {
                    $spent_query->where('voucher_no', '!=', $do->reference_no);
                }
            }
            
            $spent = $spent_query->sum('amount');
            $remaining = min(doubleval($total_credit) - doubleval($spent), max(0, $poolLeft));

            if ($remaining > 0) {
                $poolLeft -= $remaining;
                $first = $details->first();
                $data[] = [
                    'id' => "jv_{$jv_id}",
                    'text' => "{$first->jv_no} ({$remaining})",
                    'amount' => $remaining,
                    'date' => $first->jv_date ? date('Y-m-d', strtotime($first->jv_date)) : null,
                ];
            }
        }

        return $data;
    }

    public function destroy(DeliveryOrder $delivery_order)
    {
        abort_if(!canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);
        abort_if(!$delivery_order->isVisibleToUser(), 403, 'Unauthorized access to this Delivery Order.');
        if (in_array(strtolower($delivery_order->am_approval_status ?? ''), ['approved', 'rejected'])) {
            return response()->json([
                'error' => "Delivery Order has been {$delivery_order->am_approval_status} and cannot be deleted.",
                'message' => "Delivery Order has been {$delivery_order->am_approval_status} and cannot be deleted."
            ], 422);
        }

        if ($delivery_order) {
            $delivery_order->delivery_order_data()->delete();
        }

        DB::table('settlement_adjustments')
            ->where('reference_type', 'journal_voucher')
            ->where('voucher_no', $delivery_order->reference_no)
            ->delete();

        $delivery_order->delete();

        return response()->json(['success' => 'Delivery order has been deleted!']);

    }

    public function edit(DeliveryOrder $delivery_order)
    {
        abort_if(!canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);
        abort_if(!$delivery_order->isVisibleToUser(), 403, 'Unauthorized access to this Delivery Order.');
        $delivery_order->load('receipt_vouchers', 'locations');
        $sale_orders = SalesOrder::with("locations")
            ->select('reference_no', 'id', 'pay_type_id', 'transporter_used')
            ->where('am_approval_status', 'approved')
            ->where('customer_id', $delivery_order->customer_id)
            ->where(function ($q) use ($delivery_order) {
                // Show non-expired SOs OR the currently linked SO (even if expired)
                $q->where('delivery_date', '>=', now()->toDateString())
                  ->orWhere('id', $delivery_order->so_id);
            })
            ->get();
        // ->filter(function ($so) {
        //     if ($so->transporter_used == 'yes') {
        //         return $so->logistics()->where('am_approval_status', 'approved')->exists();
        //     }
        //     return true;
        // });
        $payment_terms = PaymentTerm::all();
        $customers = Customer::where("type", "local")->get();
        $items = Product::all();
        $bag_types = BagType::select('id', 'name')->get();

        $sale_order_of_delivery_order = SalesOrder::find($delivery_order->so_id);


        // 1. Fetch Advances for the customer
        $advancesList = \App\Models\ReceiptVoucherAdvance::where('customer_id', $delivery_order->customer_id)
            ->whereHas('receiptVoucher')
            ->get()
            ->map(function ($adv) use ($delivery_order) {
                $spent = DB::table('delivery_order_receipt_voucher')
                    ->join('delivery_order', 'delivery_order.id', '=', 'delivery_order_receipt_voucher.delivery_order_id')
                    ->where('delivery_order_receipt_voucher.receipt_voucher_advance_id', $adv->id)
                    ->where('delivery_order_receipt_voucher.delivery_order_id', '!=', $delivery_order->id)
                    ->where('delivery_order.am_approval_status', '!=', 'rejected')
                    ->sum('delivery_order_receipt_voucher.amount');
                $adv->remaining_amount = doubleval($adv->net_amount) - doubleval($spent);
                $adv->unified_id = "adv_{$adv->id}";
                $advStatus = $adv->receiptVoucher->am_approval_status ?? '';
                $adv->unified_text = "advance ({$adv->net_amount})"
                    . ($advStatus === 'rejected' ? ' - Rejected' : ($advStatus !== 'approved' ? ' - Pending' : ''));
                $adv->date = $adv->receiptVoucher && $adv->receiptVoucher->rv_date
                    ? $adv->receiptVoucher->rv_date->format('Y-m-d')
                    : null;
                return $adv;
            })
            ->filter(function ($adv) use ($delivery_order) {
                $is_attached = $delivery_order->receipt_vouchers->contains('pivot.receipt_voucher_advance_id', $adv->id);
                // Pending RVs are allowed on a DO (it is approved only after they are); rejected ones are not
                $is_usable = $adv->receiptVoucher && $adv->receiptVoucher->am_approval_status !== 'rejected';
                return ($adv->remaining_amount > 0 && $is_usable) || $is_attached;
            });

        // 2. Fetch Regular RVs linked to the Sale Order of this DO
        $rvsList = collect();
        if ($delivery_order->so_id) {
            $rvLedger = $this->saleBalances()->rvLedger((int) $delivery_order->so_id, ['do' => $delivery_order->id, 'pending_rvs' => true]);
            $poolLeft = $this->saleBalances()->freeAdvance((int) $delivery_order->so_id, ['do' => $delivery_order->id, 'pending_rvs' => true]);

            $rvsList = ReceiptVoucher::with(['delivery_orders', 'items'])
                ->whereHas("items", function ($query) use ($delivery_order) {
                    $query->where("reference_type", "sale_order")
                        ->where("reference_id", $delivery_order->so_id);
                })
                ->where("customer_id", $delivery_order->customer_id)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->map(function ($rv) use ($rvLedger, &$poolLeft) {
                    $rv->remaining_amount = min((float) ($rvLedger[$rv->id]['available'] ?? 0), $poolLeft);
                    $poolLeft -= $rv->remaining_amount;
                    $rv->unified_id = "rv_{$rv->id}";
                    // Same as the create/SO-change list: pending RVs can be picked, rejected ones can't
                    $statusTag = match ($rv->am_approval_status) {
                        'approved' => '',
                        'rejected' => ' - Rejected',
                        default => ' - Pending',
                    };
                    $rv->unified_text = "{$rv->unique_no} ({$rv->ref_bill_no}){$statusTag}";
                    $rv->date = $rv->rv_date->format('Y-m-d');
                    return $rv;
                })
                ->filter(function ($rv) use ($delivery_order) {
                    $is_attached = $delivery_order->receipt_vouchers->whereNull('pivot.receipt_voucher_advance_id')->contains('id', $rv->id);
                    $is_usable = $rv->am_approval_status !== 'rejected';
                    return ($rv->remaining_amount > 0 && $is_usable) || $is_attached;
                });
        }

        $receipt_vouchers = $advancesList->concat($rvsList)->values();
        $latestLog = $delivery_order->approvalLogs()->with(['user', 'role'])->latest()->first();

        // 3. Fetch all JVs with available balance + JVs linked to this DO
        $customer = Customer::find($delivery_order->customer_id);
        $journal_vouchers = [];
        
        if ($customer && $customer->account_id) {
            $so_id = $delivery_order->so_id;
            $linked_jvs = DB::table('settlement_adjustments')
                ->where('reference_type', 'journal_voucher')
                ->where('voucher_no', $delivery_order->reference_no)
                ->get();
            $linked_jv_ids = $linked_jvs->pluck('reference_id')->toArray();

            $jv_details = DB::table('journal_voucher_details')
                ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
                ->whereNull('journal_vouchers.deleted_at')
                ->whereNull('journal_voucher_details.deleted_at')
                ->where('journal_vouchers.am_approval_status', 'approved')
                ->where('journal_voucher_details.acc_id', $customer->account_id)
                ->where('journal_voucher_details.credit_amount', '>', 0)
                ->where(function ($q) use ($so_id, $linked_jv_ids) {
                    $q->where(function ($sq) use ($so_id) {
                        $sq->where('journal_voucher_details.sales_order_id', $so_id)
                           ->orWhereExists(function ($sub) use ($so_id) {
                               $sub->select(DB::raw(1))
                                   ->from('journal_voucher_details as jvd_sub')
                                   ->whereColumn('jvd_sub.journal_voucher_id', 'journal_vouchers.id')
                                   ->whereNull('jvd_sub.deleted_at')
                                   ->where('jvd_sub.sales_order_id', $so_id);
                           });
                    });
                    if (!empty($linked_jv_ids)) {
                        $q->orWhereIn('journal_vouchers.id', $linked_jv_ids);
                    }
                })
                ->select('journal_vouchers.id as jv_id', 'journal_vouchers.jv_no', 'journal_vouchers.jv_date', 'journal_voucher_details.id as jv_detail_id', 'journal_voucher_details.credit_amount')
                ->get();

            $linked_jv_map = $linked_jvs->keyBy('reference_id');
            $rv_withhold_exists = $delivery_order->receipt_vouchers->where('pivot.withhold_amount', '>', 0)->count() > 0;
            $jv_withhold_saved = $this->jvWithholdSaved($linked_jvs);

            $grouped_details = $jv_details->groupBy('jv_id');

            foreach ($grouped_details as $jv_id => $details) {
                $total_credit = $details->sum('credit_amount');
                $spent = DB::table('settlement_adjustments')
                    ->where('reference_type', 'journal_voucher')
                    ->where('reference_id', $jv_id)
                    ->where('voucher_no', '!=', $delivery_order->reference_no)
                    ->sum('amount');
                
                $remaining = doubleval($total_credit) - doubleval($spent);
                $is_linked = $linked_jv_map->has($jv_id);
                
                $is_withheld = $is_linked && (float) ($linked_jv_map[$jv_id]->withhold_amount ?? 0) > 0;
                // Old DOs: JV withhold was not saved per JV, so match it from the balances
                if ($is_linked && !$jv_withhold_saved && !$rv_withhold_exists && $delivery_order->withhold_amount > 0) {
                    $adj_amount = $linked_jv_map[$jv_id]->amount;
                    if (abs(($remaining - $adj_amount) - $delivery_order->withhold_amount) < 0.01) {
                        $is_withheld = true;
                    }
                }

                if ($remaining > 0 || $is_linked) {
                    $first = $details->first();
                    $journal_vouchers[] = [
                        'id' => $jv_id,
                        'text' => "{$first->jv_no} (Remaining: {$remaining})",
                        'amount' => $remaining,
                        'is_selected' => $is_linked,
                        'is_withheld' => $is_withheld,
                    ];
                }
            }
        }

        return view('management.sales.delivery-order.edit', compact('sale_order_of_delivery_order', 'payment_terms', 'customers', 'items', 'sale_orders', 'delivery_order', 'receipt_vouchers', 'journal_vouchers', 'bag_types', 'latestLog'));

    }

    public function update(DeliveryOrderRequest $request, DeliveryOrder $delivery_order)
    {
        abort_if(!canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);
        abort_if(!$delivery_order->isVisibleToUser(), 403, 'Unauthorized access to this Delivery Order.');
        if ($delivery_order->salesOrder && $delivery_order->salesOrder->isClosed()) {
            return response()->json([
                'error' => "The Sale Order for this Delivery Order is closed and operations are locked.",
                'message' => "The Sale Order for this Delivery Order is closed and operations are locked."
            ], 422);
        }

        DB::beginTransaction();
        $withhold_rv_id = null;


        if (in_array(strtolower($delivery_order->am_approval_status ?? ''), ['approved', 'rejected'])) {
            if ($request->do_status == $delivery_order->do_status || !$request->has('do_status')) {
                return response()->json([
                    'error' => "Delivery Order has been {$delivery_order->am_approval_status} and cannot be updated.",
                    'message' => "Delivery Order has been {$delivery_order->am_approval_status} and cannot be updated."
                ], 422);
            }

            if ($delivery_order->do_status === 'closed') {
                DB::rollBack();
                return response()->json([
                    'error' => 'This Delivery Order is closed and its status cannot be changed.',
                    'message' => 'This Delivery Order is closed and its status cannot be changed.'
                ], 422);
            }

            $delivery_order->update([
                'do_status' => $request->do_status
            ]);
            DB::commit();
            return response()->json(["message" => "Delivery Order Status updated successfully.", "data" => "Delivery Order Status updated successfully."], 200);
        }

        if ($delivery_order->do_status == 'closed' && $request->do_status != 'closed') {
            return response()->json("This Delivery Order is closed and its status cannot be changed.", 400);
        }

        $withholdVouchers = $this->withholdVouchers($request);
        $withholdLeft = round((float) ($request->withhold_amount ?? 0), 2);
        $withholdRvId = null;
        $withhold_rv_id = $this->firstWithholdRvId($withholdVouchers);

        // Edited after a revert: approvers are told again
        $wasReverted = \App\Services\ApprovalNotificationService::isReverted($delivery_order);

        try {
            $delivery_order->update([
                'customer_id' => $request->customer_id,
                'so_id' => $request->sale_order_id,
                'advance_amount' => $request->advance_amount ?? 0,
                'jv_amount' => $request->jv_amount ?? 0,
                'withhold_amount' => $request->withhold_amount ?? 0,
                'withhold_for_rv_id' => $withhold_rv_id,
                'dispatch_date' => $request->dispatch_date, // this is DO date
                'reference_no' => $request->reference_no,
                'ref_no' => $request->ref_no,
                'payment_term_id' => $request->payment_term_id ?? (PaymentTerm::first())->id,
                'sauda_type' => $request->sauda_type,
                'location_id' => $request->location_id,
                'arrival_location_id' => is_array($request->arrival_id) ? implode(',', $request->arrival_id) : $request->arrival_id,
                'sub_arrival_location_id' => is_array($request->storage_id) ? implode(',', $request->storage_id) : $request->storage_id,
                // 'delivery_date' => $request->delivery_date,
                'line_desc' => $request->remarks ?? "",
                'remarks' => $request->remarks ?? "",
                'am_approval_status' => 'pending',
                'am_change_made' => 1,
                'so_withhold_percentage' => $request->so_withhold_percentage ?? 0,
                'so_held_amount' => $request->so_held_amount ?? 0,
                'do_status' => $request->do_status ?? $delivery_order->do_status,
            ]);

            // $delivery_order->locations()->delete();
            // foreach ($locations as $location) {
            //     $delivery_order->locations()->create([
            //         'location_id' => $location,
            //     ]);
            // }

            $raw_vouchers = $request->receipt_vouchers ?? [];
            $delivery_order->receipt_vouchers()->detach();

            $salesOrder = SalesOrder::find($request->sale_order_id);
            $poolLeft = $this->saleBalances()->freeAdvance((int) $request->sale_order_id, ['do' => $delivery_order->id, 'pending_rvs' => true]);
            if ($salesOrder && $salesOrder->pay_type_id == 10) {
                foreach ($raw_vouchers as $rv_val) {
                    if (str_starts_with($rv_val, 'adv_')) {
                        $adv_id = str_replace('adv_', '', $rv_val);
                        $adv = \App\Models\ReceiptVoucherAdvance::find($adv_id);
                        if ($adv) {
                            $spent = DB::table('delivery_order_receipt_voucher')
                                ->join('delivery_order', 'delivery_order.id', '=', 'delivery_order_receipt_voucher.delivery_order_id')
                                ->where('delivery_order_receipt_voucher.receipt_voucher_advance_id', $adv->id)
                                ->where('delivery_order_receipt_voucher.delivery_order_id', '!=', $delivery_order->id)
                                ->where('delivery_order.am_approval_status', '!=', 'rejected')
                                ->sum('delivery_order_receipt_voucher.amount');
                            $remaining = doubleval($adv->net_amount) - doubleval($spent);

                            $withhold_amount = $this->takeWithhold($rv_val, (float) $remaining, $withholdVouchers, $withholdLeft, $withholdRvId);

                            DB::table('delivery_order_receipt_voucher')->insert([
                                'delivery_order_id' => $delivery_order->id,
                                'receipt_voucher_id' => $adv->receipt_voucher_id,
                                'receipt_voucher_advance_id' => $adv->id,
                                'amount' => $remaining - $withhold_amount,
                                'withhold_amount' => $withhold_amount,
                                'last_withhold_amount' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    } else {
                        $rv_id = str_replace('rv_', '', $rv_val);
                        $rv = ReceiptVoucher::with('items')->find($rv_id);
                        if ($rv) {
                            $remaining = min($this->saleBalances()->rvAvailableForDo($rv->id, (int) $request->sale_order_id, $delivery_order->id), max(0, $poolLeft));
                            $poolLeft -= $remaining;

                            $withhold_amount = $this->takeWithhold($rv_val, (float) $remaining, $withholdVouchers, $withholdLeft, $withholdRvId);

                            DB::table('delivery_order_receipt_voucher')->insert([
                                'delivery_order_id' => $delivery_order->id,
                                'receipt_voucher_id' => $rv->id,
                                'receipt_voucher_advance_id' => null,
                                'amount' => $remaining - $withhold_amount,
                                'withhold_amount' => $withhold_amount,
                                'last_withhold_amount' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            // Handle Journal Vouchers
            DB::table('settlement_adjustments')
                ->where('reference_type', 'journal_voucher')
                ->where('voucher_no', $delivery_order->reference_no)
                ->delete();

            $journal_vouchers = $request->journal_vouchers ?? [];
            if ($salesOrder && $salesOrder->pay_type_id == 10) {
                foreach ($journal_vouchers as $jv_val) {
                    $jv_id = str_replace('jv_', '', $jv_val);
                    
                    $total_credit = DB::table('journal_voucher_details')
                        ->join('journal_vouchers', 'journal_vouchers.id', '=', 'journal_voucher_details.journal_voucher_id')
                        ->whereNull('journal_vouchers.deleted_at')
                        ->whereNull('journal_voucher_details.deleted_at')
                        ->where('journal_vouchers.am_approval_status', 'approved')
                        ->where('journal_voucher_id', $jv_id)
                        ->where('acc_id', function($q) use ($request) {
                            $q->select('account_id')->from('customers')->where('id', $request->customer_id);
                        })
                        ->where(function ($q) use ($request, $jv_id) {
                            $q->where('journal_voucher_details.sales_order_id', $request->sale_order_id)
                              ->orWhereExists(function ($sub) use ($request, $jv_id) {
                                  $sub->select(DB::raw(1))
                                      ->from('journal_voucher_details as jvd_sub')
                                      ->where('jvd_sub.journal_voucher_id', $jv_id)
                                      ->whereNull('jvd_sub.deleted_at')
                                      ->where('jvd_sub.sales_order_id', $request->sale_order_id);
                              });
                        })
                        ->sum('credit_amount');
                        
                    if ($total_credit > 0) {
                        $spent = DB::table('settlement_adjustments')
                            ->where('reference_type', 'journal_voucher')
                            ->where('reference_id', $jv_id)
                            ->sum('amount');
                            
                        $remaining = min(doubleval($total_credit) - doubleval($spent), max(0, $poolLeft));

                        if ($remaining > 0) {
                            $poolLeft -= $remaining;
                            $withhold_amount = $this->takeWithhold($jv_val, (float) $remaining, $withholdVouchers, $withholdLeft, $withholdRvId);
                            $adjusted_amount = max(0, $remaining - $withhold_amount);

                            if ($adjusted_amount > 0 || $withhold_amount > 0) {
                                DB::table('settlement_adjustments')->insert([
                                    'reference_type' => 'journal_voucher',
                                    'reference_id' => $jv_id,
                                    'voucher_no' => $delivery_order->reference_no,
                                    'amount' => $adjusted_amount,
                                    'withhold_amount' => $withhold_amount,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    }
                }
            }

            if ($error = $this->finishWithhold($delivery_order, $salesOrder, $request, $withholdLeft, $withholdRvId)) {
                DB::rollBack();
                return response()->json($error, 422);
            }

            $salesOrder = SalesOrder::with('sales_order_data')->find($request->sale_order_id);
            $firstSoData = $salesOrder?->sales_order_data?->first();
            $spent_qty = $firstSoData ? delivery_order_qty_used($firstSoData->id) : 0;
            $remaining_qty = $firstSoData ? delivery_order_qty_balance($firstSoData->id) : 0;

            // Rebuild line items

            $delivery_order->delivery_order_data()->delete();
            foreach ($request->item_id as $key => $item) {
                $soDataId = $request->so_data_id[$key] ?? $firstSoData?->id;
                $itemRemaining = $soDataId ? delivery_order_qty_balance($soDataId) : $remaining_qty;
                // This DO's old lines were deleted above, so its qty is already back in the balance
                if ((float) $request->qty[$key] > (float) $itemRemaining) {
                    DB::rollBack();
                    return response()->json("Total KG is: $itemRemaining, you can not exceed this balance", 422);
                }

                $delivery_order->delivery_order_data()->create([
                    'item_id' => $request->item_id[$key],
                    'qty' => $request->qty[$key],
                    'rate' => $request->rate[$key],
                    'brand_id' => $request->brand_id[$key],
                    'pack_size' => 0,
                    'no_of_bags' => $request->no_of_bags[$key],
                    'bag_size' => $request->bag_size[$key],
                    'bag_type' => $request->bag_type[$key],
                    "so_data_id" => $request->so_data_id[$key],
                    "description" => $request->desc[$key] ?? "-"
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json($e->getMessage(), 500);
        }

        if ($wasReverted) {
            \App\Services\SaleNotificationService::sendDeliveryOrderNotification($delivery_order->fresh(), true);
        }

        return response()->json(['success' => 'Delivery Order has been updated']);
    }

    public function get_arrivals(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $company_id = $request->location_id;

        $arrival_locations = ArrivalLocation::where('company_location_id', $company_id)->get();

        $data = [];

        foreach ($arrival_locations as $arrival_location) {
            $data[] = [
                'id' => $arrival_location->id,
                'text' => $arrival_location->name,
            ];
        }

        return $data;
    }

    public function get_storages(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $arrival_id = $request->arrival_id;
        $subarrival_locations = ArrivalSubLocation::where('arrival_location_id', $arrival_id)->get();

        $data = [];

        foreach ($subarrival_locations as $subarrival_location) {
            $data[] = [
                'id' => $subarrival_location->id,
                'text' => $subarrival_location->name . " (" . $subarrival_location?->arrivalLocation?->name . ")",
            ];
        }

        return $data;
    }
    public function get_balance_against_second_weighbridge(Request $request)
    {
        abort_if(!canAccess('sales-delivery-order-list') && !auth()->user()->can('sales-delivery-order-list') && !canAccess('sales-delivery-order-create') && !auth()->user()->can('sales-delivery-order-create'), 403);

        $delivery_order_id = $request->delivery_order_id;

        $balance = get_second_weighbridge_balance_by_delivery_order($delivery_order_id);

        return $balance;
    }
}
