<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\DirectReceiptVoucherRequest;
use App\Http\Requests\Finance\ReceiptVoucherRequest;
use App\Models\Master\Account\Account;
use App\Models\Master\Customer;
use App\Models\Master\Tax;
use App\Models\ReceiptVoucher;
use App\Models\ReceiptVoucherItem;
use App\Models\Sales\SalesInvoice;
use App\Models\Sales\SalesOrder;
use App\Models\Master\Account\Transaction;
use App\Models\ReceiptVoucherBankDetail;
use Auth;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptVoucherController extends Controller
{
    public function index()
    {
        abort_if(
            !canAccess('receipt-voucher-list') && !auth()->user()->can('receipt-voucher-list') &&
            !canAccess('direct-receipt-voucher-list') && !auth()->user()->can('direct-receipt-voucher-list'),
            403
        );
        $accounts = Account::where('is_operational', 'yes')->orderBy('name')->get(['id', 'name', 'unique_no']);
        return view('management.finance.receipt_voucher.index', compact('accounts'));
    }

    public function getitems(Request $request)
    {
        $items = json_decode($request->items);
        $taxes = Tax::where("status", "active")->get();
        $exclude_rv_id = $request->exclude_rv_id ?? null;

        return view("management.finance.receipt_voucher.getItems", compact("items", "taxes", "exclude_rv_id"));
    }


    public function direct_receipt_voucher(DirectReceiptVoucherRequest $request)
    {
        abort_if(!canAccess('direct-receipt-voucher-create') && !auth()->user()->can('direct-receipt-voucher-create'), 403);
        DB::beginTransaction();
        try {
            $receipt_voucher = ReceiptVoucher::create([
                ...$request->validated(),
                "is_direct" => 1
            ]);
            $amount = 0;
            $newAccounts = [];
            $newAmounts = [];
            $newTaxes = [];
            $newTaxAmounts = [];
            $newNetAmounts = [];
            $newDescriptions = [];

            foreach ($request->account as $index => $account) {
                $itemAmount = (float) ($request->amount[$index] ?? 0);
                $taxId = $request->tax_id[$index] ?? null;
                $taxAmount = (float) ($request->tax_amount[$index] ?? 0);
                $netAmount = (float) ($request->net_amount[$index] ?? ($itemAmount + $taxAmount));
                $desc = $request->description[$index] ?? '';

                $receipt_voucher->items()->create([
                    "reference_id" => "1234",
                    "reference_type" => "direct",
                    "amount" => $itemAmount,
                    "tax_id" => $taxId,
                    "tax_amount" => $taxAmount,
                    "net_amount" => $netAmount,
                    "line_desc" => $desc,
                    'account_id' => $account
                ]);
                createTransaction(
                    $netAmount,
                    $account,
                    4,
                    $receipt_voucher->unique_no,
                    'credit',
                    'no',
                    [
                        'voucher_date' => $receipt_voucher->ledgerDate(),
                        'counter_account_id' => $request->account_id,
                    ]
                );

                $amount += $netAmount;

                $acc = Account::find($account);
                $accName = $acc ? ($acc->name . ($acc->unique_no ? " ({$acc->unique_no})" : "")) : ($account ? "Account #{$account}" : '-');
                $tax = $taxId ? Tax::find($taxId) : null;
                $taxStr = $tax ? ($tax->name . ' (' . (float) $tax->percentage . '%)') : 'No Tax';

                $newAccounts[] = $accName;
                $newAmounts[] = number_format($itemAmount, 2);
                $newTaxes[] = $taxStr;
                $newTaxAmounts[] = number_format($taxAmount, 2);
                $newNetAmounts[] = number_format($netAmount, 2);
                $newDescriptions[] = !empty($desc) ? trim($desc) : '-';
            }

            createTransaction(
                $amount,
                $request->account_id,
                4,
                $receipt_voucher->unique_no,
                'debit',
                'no',
                ['voucher_date' => $receipt_voucher->ledgerDate()]
            );

            $receipt_voucher->update(['total_amount' => $amount]);

            DB::commit();

            \App\Services\FinanceNotificationService::sendReceiptVoucherNotification($receipt_voucher);

            return response()->json([
                'success' => 'Direct Receipt Voucher created successfully!',
                'redirect' => route('receipt-voucher.index'),
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json($e->getMessage(), 500);
        }
    }

    public function getDocumentsForRv(Request $request)
    {
        $is_advance = $request->is_advance === 'true' ? true : false;
        $customer_id = $request->customer_id;
        $exclude_rv_id = $request->exclude_rv_id ?? null;
        $dropdowndData = [];
        $data = [];

        if ($is_advance) {
            $dropdowndData[] = [
                "id" => "",
                "text" => "Select Sale Order"
            ];

            $data = SalesOrder::select("id", "reference_no")
                ->where("customer_id", $customer_id)
                ->where("am_approval_status", 'approved')
                ->get()
                ->filter(function ($saleOrder) use ($exclude_rv_id) {
                    $balance = receipt_voucher_balance($saleOrder->id, "sale_order", $exclude_rv_id);
                    return $balance > 0;
                });


        } else {
            $dropdowndData[] = [
                "id" => "",
                "text" => "Select Sale Invoice"
            ];

            $data = SalesInvoice::select("id", "si_no as reference_no")
                ->where("customer_id", $customer_id)
                ->where("am_approval_status", "approved")
                ->get()
                ->filter(function ($sale_invoice) use ($exclude_rv_id) {
                    $balance = receipt_voucher_balance($sale_invoice->id, "sales_invoice", $exclude_rv_id);
                    return $balance > 0;
                });
        }



        foreach ($data as $datum) {
            $dropdowndData[] = [
                "id" => $datum->id,
                "text" => $datum->reference_no
            ];

        }


        return $dropdowndData;


    }

    public function getList(Request $request)
    {
        $canNormal = canAccess('receipt-voucher-list') || auth()->user()->can('receipt-voucher-list');
        $canDirect = canAccess('direct-receipt-voucher-list') || auth()->user()->can('direct-receipt-voucher-list');
        abort_if(!$canNormal && !$canDirect, 403);

        $receiptVouchers = ReceiptVoucher::with(['account', 'customer.account', 'items', 'bankDetails.account'])
            ->when(!$canDirect && $canNormal, function ($q) {
                $q->where(function($sq) {
                    $sq->where('is_direct', 0)->orWhereNull('is_direct');
                });
            })
            ->when(!$canNormal && $canDirect, function ($q) {
                $q->where('is_direct', 1);
            })
            // 1. rv_no filter
            ->when($request->filled('rv_no'), function ($q) use ($request) {
                $q->where('unique_no', 'like', '%' . trim($request->rv_no) . '%');
            })
            // 2. date filter (supports single date & daterange)
            ->when($request->filled('daterange') || $request->filled('date'), function ($q) use ($request) {
                $rawDate = trim($request->daterange ?: $request->date);
                if (str_contains($rawDate, ' - ')) {
                    $parts = explode(' - ', $rawDate);
                    if (count($parts) == 2) {
                        try {
                            $start = Carbon::parse(trim($parts[0]))->format('Y-m-d');
                            $end = Carbon::parse(trim($parts[1]))->format('Y-m-d');
                            $q->whereDate('rv_date', '>=', $start)
                              ->whereDate('rv_date', '<=', $end);
                        } catch (\Exception $e) {}
                    }
                } else {
                    try {
                        $single = Carbon::parse($rawDate)->format('Y-m-d');
                        $q->whereDate('rv_date', $single);
                    } catch (\Exception $e) {}
                }
            })
            // 3. type filter (bank_payment_voucher vs cash_payment_voucher)
            ->when($request->filled('type') && $request->type !== 'all', function ($q) use ($request) {
                $q->where('voucher_type', $request->type);
            })
            // 4. account filter (by account_id - matches voucher account, customer account, bank details account, or items account)
            ->when($request->filled('account_id') && $request->account_id !== 'all', function ($q) use ($request) {
                $accId = $request->account_id;
                $customerIds = \App\Models\Master\Customer::where('account_id', $accId)->pluck('id')->toArray();
                $q->where(function ($sq) use ($accId, $customerIds) {
                    $sq->where('account_id', $accId)
                       ->orWhereHas('customer', function ($cq) use ($accId) {
                           $cq->where('account_id', $accId);
                       })
                       ->orWhereHas('bankDetails', function ($bq) use ($accId) {
                           $bq->where('account_id', $accId);
                       })
                       ->orWhereHas('items', function ($iq) use ($accId) {
                           $iq->where('account_id', $accId);
                       });

                    if (!empty($customerIds)) {
                        $sq->orWhereIn('customer_id', $customerIds);
                    }
                });
            })
            // 5. bill filter (ref_bill_no)
            ->when($request->filled('bill'), function ($q) use ($request) {
                $q->where('ref_bill_no', 'like', '%' . trim($request->bill) . '%');
            })
            // 6. ref_no filter (cheque_no, ref_bill_no, or item reference)
            ->when($request->filled('ref_no'), function ($q) use ($request) {
                $term = '%' . trim($request->ref_no) . '%';
                $q->where(function ($sq) use ($term) {
                    $sq->where('cheque_no', 'like', $term)
                       ->orWhere('ref_bill_no', 'like', $term)
                       ->orWhereHas('items', function ($iq) use ($term) {
                           $iq->where('reference_id', 'like', $term);
                       });
                });
            })
            // 7. status filter (am_approval_status)
            ->when($request->filled('status') && $request->status !== 'all', function ($q) use ($request) {
                $q->where('am_approval_status', $request->status);
            })
            // General search
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . trim($request->search) . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('unique_no', 'like', $searchTerm)
                        ->orWhere('ref_bill_no', 'like', $searchTerm)
                        ->orWhere('cheque_no', 'like', $searchTerm)
                        ->orWhereHas('account', function ($aq) use ($searchTerm) {
                            $aq->where('name', 'like', $searchTerm);
                        })
                        ->orWhereHas('customer', function ($cq) use ($searchTerm) {
                            $cq->where('name', 'like', $searchTerm);
                        });
                });
            })
            ->latest()
            ->paginate(request('per_page', 25))
            ->through(function ($item) {
                $item->is_advance = $item->items->where("reference_type", "sale_order")->isNotEmpty();
                return $item;
            });

        return view('management.finance.receipt_voucher.getList', compact('receiptVouchers'));
    }

    public function create()
    {
        abort_if(!canAccess('receipt-voucher-create') && !auth()->user()->can('receipt-voucher-create'), 403);
        $customers = Customer::select('id', 'name')->get();

        $saleOrders = SalesOrder::with('customer')
            ->where('am_approval_status', 'approved')
            ->latest()
            ->get(['id', 'reference_no', 'order_date', 'customer_id']);

        $salesInvoices = SalesInvoice::with(['customer', 'delivery_challans.receivingRequest'])
            ->where('am_approval_status', 'approved')
            ->whereHas('delivery_challans.receivingRequest')
            ->latest()
            ->get(['id', 'si_no', 'invoice_date', 'customer_id']);

        $taxes = Tax::select('id', 'name', 'percentage')->where('status', 'active')->get();

        $accounts = Account::whereHas('parent', function ($q) {
            $q->whereIn('hierarchy_path', ['1-1', '1-4']);
        })->get();

        return view('management.finance.receipt_voucher.create', compact('customers', 'saleOrders', 'salesInvoices', 'taxes', 'accounts'));
    }

    public function edit($id)
    {
        abort_if(!canAccess('receipt-voucher-create') && !auth()->user()->can('receipt-voucher-create'), 403);
        $receiptVoucher = ReceiptVoucher::with(['items', 'advances', 'account', 'customer', 'bankDetails'])->findOrFail($id);

        $customers = Customer::select('id', 'name')->get();
        $accounts = Account::whereHas('parent', function ($q) {
            $q->whereIn('hierarchy_path', ['1-1', '1-4']);
        })->get();
        $saleOrders = SalesOrder::with('customer')
            ->where('am_approval_status', 'approved')
            ->latest()
            ->get(['id', 'reference_no', 'order_date', 'customer_id']);

        $salesInvoices = SalesInvoice::with(['customer', 'delivery_challans.receivingRequest'])
            ->where('am_approval_status', 'approved')
            ->whereHas('delivery_challans.receivingRequest')
            ->latest()
            ->get(['id', 'si_no', 'invoice_date', 'customer_id', 'reference_number']);

        $taxes = Tax::select('id', 'name', 'percentage')->where('status', 'active')->get();

        $selectedReferences = [];
        $initialItems = $receiptVoucher->items->filter(function ($item) {
            return $item->reference_type !== 'not-allocated';
        })->map(function ($item) use (&$selectedReferences) {
            $selectedReferences[] = (string) $item->reference_id;
            $docNo = '';
            $customerName = '';
            $date = now()->format('Y-m-d');
            $amountFromSource = $item->amount;
            $quantityFromSource = 0;

            if ($item->reference_type === 'sale_order') {
                $so = SalesOrder::with(['customer', 'sales_order_data'])->find($item->reference_id);
                if ($so) {
                    $docNo = SalesOrder::find($item->reference_id)->reference_no;
                    $customerName = $so->customer->name ?? '';
                    $date = $so->order_date ? \Carbon\Carbon::parse($so->order_date)->format('Y-m-d') : optional($so->created_at)->format('Y-m-d');
                    $quantityFromSource = $so->sales_order_data->sum(function ($row) {
                        return (float) ($row->qty ?? 0);
                    });
                }
            } else {
                $inv = SalesInvoice::with(['customer', 'sales_invoice_data'])->find($item->reference_id);
                if ($inv) {
                    $docNo = $inv->si_no ?? ('INV-' . $inv->id);
                    if ($inv->reference_number) {
                        $docNo .= ' | Ref: ' . $inv->reference_number;
                    }
                    $customerName = $inv->customer->name ?? '';
                    $date = $inv->invoice_date ? \Carbon\Carbon::parse($inv->invoice_date)->format('Y-m-d') : optional($inv->created_at)->format('Y-m-d');
                    $quantityFromSource = $inv->sales_invoice_data->sum(function ($row) {
                        return (float) ($row->qty ?? 0);
                    });
                }
            }

            $netAmount = $amountFromSource + (float) ($item->tax_amount ?? 0);

            return (object) [
                'reference_id' => $item->reference_id,
                'reference_type' => $item->reference_type,
                'number' => $docNo,
                'date' => $date,
                'customer_name' => $customerName,
                'amount' => $amountFromSource,
                'quantity' => $quantityFromSource,
                'tax_id' => $item->tax_id,
                'tax_amount' => $item->tax_amount,
                'net_amount' => $netAmount,
                'line_desc' => $item->line_desc,
            ];
        })->values();

        $advanceItems = $receiptVoucher->advances->map(function ($adv) {
            return (object) [
                'reference_id' => 0,
                'reference_type' => 'advance',
                'adv_no' => $adv->adv_no,
                'number' => $adv->adv_no,
                'date' => $adv->created_at->format('Y-m-d'),
                'customer_name' => $adv->customer->name ?? 'N/A',
                'amount' => $adv->amount,
                'quantity' => $adv->amount,
                'tax_id' => $adv->tax_id,
                'tax_amount' => $adv->tax_amount,
                'net_amount' => $adv->net_amount,
                'line_desc' => $adv->line_desc,
            ];
        });

        $initialItems = $initialItems->concat($advanceItems);

        $isAdvance = $receiptVoucher->items->contains(function ($item) {
            return $item->reference_type === 'sale_order';
        });

        $bankDetails = $receiptVoucher->bankDetails;
        $advanceAdjustments = \App\Models\CustomerAdvanceAdjustment::where("voucher_no", $receiptVoucher->unique_no)->get();

        $customerAdvances = \App\Models\CustomerAdvance::where("customer_id", $receiptVoucher->customer_id)
            ->where(function ($q) use ($receiptVoucher) {
                $q->whereIn("status", ["pending", "partial_payment"])
                    ->orWhereHas('adjustments', function ($adjQuery) use ($receiptVoucher) {
                        $adjQuery->where('voucher_no', $receiptVoucher->unique_no);
                    });
            })->get()->map(function ($adv) use ($receiptVoucher) {
                $remaining = (float) $adv->remaining_amount;
                $adjustment = \App\Models\CustomerAdvanceAdjustment::where('customer_advance_id', $adv->id)
                    ->where('voucher_no', $receiptVoucher->unique_no)
                    ->sum('amount');
                $remaining += (float) $adjustment;
                return (object) [
                    "id" => $adv->id,
                    "text" => $adv->voucher_no . " - " . number_format($remaining, 2),
                    "remaining_amount" => $remaining
                ];
            })->filter(function ($adv) {
                return $adv->remaining_amount > 0.01;
            })->values();

        return view("management.finance.receipt_voucher.edit", [
            "receiptVoucher" => $receiptVoucher,
            "customers" => $customers,
            "accounts" => $accounts,
            "saleOrders" => $saleOrders,
            "salesInvoices" => $salesInvoices,
            "taxes" => $taxes,
            "initialItems" => $initialItems,
            "selectedReferences" => $selectedReferences,
            "isAdvance" => $isAdvance,
            "bankDetails" => $bankDetails,
            "advanceAdjustments" => $advanceAdjustments,
            "customerAdvances" => $customerAdvances
        ]);
    }

    public function edit_direct($id)
    {
        abort_if(!canAccess('direct-receipt-voucher-create') && !auth()->user()->can('direct-receipt-voucher-create'), 403);
        $receiptVoucher = ReceiptVoucher::with('items')->findOrFail($id);
        $accounts = Account::all();
        $taxes = Tax::select('id', 'name', 'percentage')->where('status', 'active')->get();
        return view("management.finance.receipt_voucher.edit_directReceiptVoucher", compact("receiptVoucher", "taxes", "accounts"));
    }

    public function update_direct(Request $request, $id)
    {
        abort_if(!canAccess('direct-receipt-voucher-create') && !auth()->user()->can('direct-receipt-voucher-create'), 403);
        $receiptVoucher = ReceiptVoucher::findOrFail($id);

        if (in_array(strtolower($receiptVoucher->am_approval_status ?? ''), ['approved', 'rejected'])) {
            return response()->json([
                'error' => "Receipt Voucher has been {$receiptVoucher->am_approval_status} and cannot be updated.",
                'message' => "Receipt Voucher has been {$receiptVoucher->am_approval_status} and cannot be updated."
            ], 422);
        }

        $request->validate([
            'voucher_type' => 'required|in:bank_payment_voucher,cash_payment_voucher',
            'rv_date' => 'required|date',
            'unique_no' => 'required|string',
            'account_id' => 'required|exists:accounts,id',
            'ref_bill_no' => 'nullable|string',
            'bill_date' => 'nullable|date',
            'account.*' => 'required|exists:accounts,id',
            'amount.*' => 'required|numeric|min:0',
            'tax_id.*' => 'nullable|exists:taxes,id',
            'tax_amount.*' => 'nullable|numeric|min:0',
            'net_amount.*' => 'nullable|numeric|min:0',
            'description.*' => 'nullable|string',
        ]);

        $payload = $request->all();

        // Edited after a revert: approvers are told again
        $wasReverted = \App\Services\ApprovalNotificationService::isReverted($receiptVoucher);

        DB::beginTransaction();
        try {
            // Calculate items and totals
            $accounts_array = $payload['account'] ?? [];
            $amounts = $payload['amount'] ?? [];
            $tax_ids = $payload['tax_id'] ?? [];
            $tax_amounts = $payload['tax_amount'] ?? [];
            $net_amounts = $payload['net_amount'] ?? [];
            $descriptions = $payload['description'] ?? [];

            $totalNetAmount = 0;
            $items = [];
            $newAccounts = [];
            $newAmounts = [];
            $newTaxes = [];
            $newTaxAmounts = [];
            $newNetAmounts = [];
            $newDescriptions = [];

            for ($i = 0; $i < count($accounts_array); $i++) {
                if (empty($accounts_array[$i]) || empty($amounts[$i]))
                    continue;

                $amount = (float) ($amounts[$i] ?? 0);
                $tax_id = $tax_ids[$i] ?? null;
                $tax_amount = (float) ($tax_amounts[$i] ?? 0);
                $net_amount = (float) ($net_amounts[$i] ?? ($amount + $tax_amount));
                $description = $descriptions[$i] ?? null;

                $totalNetAmount += $net_amount;

                $items[] = [
                    'account_id' => $accounts_array[$i],
                    'amount' => $amount,
                    'tax_id' => $tax_id,
                    'tax_amount' => $tax_amount,
                    'net_amount' => $net_amount,
                    'line_desc' => $description,
                    'reference_id' => 1234,
                    'reference_type' => "direct"
                ];

                $acc = Account::find($accounts_array[$i]);
                $accName = $acc ? ($acc->name . ($acc->unique_no ? " ({$acc->unique_no})" : "")) : ($accounts_array[$i] ? "Account #{$accounts_array[$i]}" : '-');
                $tax = $tax_id ? Tax::find($tax_id) : null;
                $taxStr = $tax ? ($tax->name . ' (' . (float) $tax->percentage . '%)') : 'No Tax';

                $newAccounts[] = $accName;
                $newAmounts[] = number_format($amount, 2);
                $newTaxes[] = $taxStr;
                $newTaxAmounts[] = number_format($tax_amount, 2);
                $newNetAmounts[] = number_format($net_amount, 2);
                $newDescriptions[] = !empty($description) ? trim($description) : '-';
            }

            if (empty($items)) {
                throw new \Exception('At least one valid voucher entry is required.');
            }

            // Delete old transactions
            $oldPurpose = "RV-{$receiptVoucher->id}-{$receiptVoucher->unique_no}";
            Transaction::where('purpose', $oldPurpose)->delete();

            // Update the receipt voucher
            $receiptVoucher->update([
                'unique_no' => $payload['unique_no'],
                'rv_date' => $payload['rv_date'],
                'ref_bill_no' => $payload['ref_bill_no'] ?? null,
                'bill_date' => $payload['bill_date'] ?? null,
                'account_id' => $payload['account_id'],
                'voucher_type' => $payload['voucher_type'],
                'remarks' => $payload['remarks'] ?? null, // Assuming optional, as in create
                'total_amount' => $totalNetAmount,
                'company_id' => $request->company_id, // Assuming same as create
                'am_approval_status' => 'pending',
                'am_change_made' => 1,
            ]);

            // Delete old items
            $receiptVoucher->items()->delete();

            // Create new items
            foreach ($items as $item) {
                ReceiptVoucherItem::create(array_merge($item, ['receipt_voucher_id' => $receiptVoucher->id]));
            }

            // Create new transactions
            $purpose = "RV-{$receiptVoucher->id}-{$receiptVoucher->unique_no}";
            $remarks = $payload['remarks'] ?? null;
            $unique_no = $receiptVoucher->unique_no;
            $company_id = $request->company_id; // Assuming from request, as in create

            // Loan disbursement RV: posted on approval only
            $loan = $receiptVoucher->loanDisbursement()->first();
            if ($loan) {
                app(\App\Services\Finance\LoanLedgerService::class)->reverseDisbursementReceipt($loan);
            }

            foreach ($loan ? [] : $items as $item) {
                $net_amount = $item['net_amount'];
                $item_account_id = $item['account_id'];
                $main_account_id = $payload['account_id'];

                // Debit main account (bank/cash)
                createTransaction(
                    $net_amount,
                    $main_account_id,
                    $company_id,
                    $unique_no,
                    'debit',
                    'no',
                    [
                        'voucher_date' => $receiptVoucher->ledgerDate(),
                        'purpose' => $purpose,
                        'payment_against' => $unique_no,
                        'counter_account_id' => $item_account_id,
                        'remarks' => $remarks
                    ]
                );

                // Credit item account
                createTransaction(
                    $net_amount,
                    $item_account_id,
                    $company_id,
                    $unique_no,
                    'credit',
                    'no',
                    [
                        'voucher_date' => $receiptVoucher->ledgerDate(),
                        'purpose' => $purpose,
                        'payment_against' => $unique_no,
                        'counter_account_id' => $main_account_id,
                        'remarks' => $remarks
                    ]
                );
            }

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json(['error' => $th->getMessage()], 500);
        }

        if ($wasReverted) {
            \App\Services\FinanceNotificationService::sendReceiptVoucherNotification($receiptVoucher->fresh(), true);
        }

        return response()->json([
            'success' => 'Direct Receipt Voucher updated successfully!',
            'redirect' => route('receipt-voucher.index')
        ]);
    }

    public function store(ReceiptVoucherRequest $request)
    {
        abort_if(!canAccess('receipt-voucher-create') && !auth()->user()->can('receipt-voucher-create'), 403);
        $payload = $request->validated();
        $items = collect($payload['items'] ?? [])
            ->filter(function ($item) {
                return !empty($item['reference_id']) && !empty($item['reference_type']);
            });

        $hasRealReference = $items->contains(function ($item) {
            return in_array($item['reference_type'], ['sale_order', 'sales_invoice']);
        });

        if (!$hasRealReference) {
            return response()->json('Please select at least one Sale Order or Sales Invoice.', 422);
        }

        DB::beginTransaction();
        try {
            $totalAmount = $items->sum(function ($item) {
                return (float) ($item['amount'] ?? 0);
            });

            $totalNetAmount = $items->sum(function ($item) {
                $amount = (float) ($item['amount'] ?? 0);
                $taxAmount = (float) ($item['tax_amount'] ?? 0);
                return $item['net_amount'] ?? ($amount + $taxAmount);
            });


            // Validation: Bank Details Total <= Reference Total
            $totalBankDetailsAmount = collect($request->bank_details ?? [])
                ->sum(fn($detail) => (float) ($detail['amount'] ?? 0));

            // if ($totalBankDetailsAmount > $totalNetAmount) {
            //     throw new \Exception("Total Bank/Account amount ($totalBankDetailsAmount) cannot exceed the total Selected References amount ($totalNetAmount).");
            // }

            $customer = Customer::with('account')->findOrFail($payload['customer_id']);
            $customerAccountId = $customer->account_id;
            if (!$customerAccountId) {
                throw new \Exception('Selected customer has no linked account.');
            }


            $receiptVoucher = ReceiptVoucher::create([
                'unique_no' => $payload['unique_no'],
                'rv_date' => $payload['rv_date'],
                'ref_bill_no' => $payload['ref_bill_no'] ?? null,
                'bill_date' => $payload['bill_date'] ?? null,
                'cheque_no' => $payload['cheque_no'] ?? null,
                'cheque_date' => $payload['cheque_date'] ?? null,
                'account_id' => $payload['account_id'] ?? null,
                'customer_id' => $payload['customer_id'] ?? null,
                'voucher_type' => $payload['voucher_type'],
                'remarks' => $payload['remarks'] ?? null,
                'total_amount' => $totalNetAmount,
                "is_direct" => 0,
                "company_id" => $request->company_id,
                "allow_excess_amount" => $request->allow_excess ? 1 : 0,
                "am_approval_status" => "pending",
                "am_change_made" => 1,
            ]);

            $totalExcessAmount = 0;
            $newDocTypes = [];
            $newDocNos = [];
            $newDocAmounts = [];
            $newDocTaxes = [];
            $newDocTaxAmounts = [];
            $newDocNetAmounts = [];
            $newDocDescs = [];

            foreach ($items as $item) {
                $itemAmount = (float) ($item['amount'] ?? 0);
                $taxId = $item['tax_id'] ?? null;
                $taxAmount = (float) ($item['tax_amount'] ?? 0);
                $netAmount = (float) ($item['net_amount'] ?? ($itemAmount + $taxAmount));
                $desc = $item['line_desc'] ?? '';
                $tax = $taxId ? Tax::find($taxId) : null;
                $taxStr = $tax ? ($tax->name . ' (' . (float) $tax->percentage . '%)') : 'No Tax';

                if ($item['reference_type'] === 'advance') {
                    $docType = 'Advance';
                    $docNo = $item['adv_no'] ?? 'ADV';

                    $receiptVoucher->advances()->create([
                        'customer_id' => $payload['customer_id'],
                        'adv_no' => $item['adv_no'] ?? 'ADV-001',
                        'amount' => $item['amount'] ?? 0,
                        'tax_id' => $item['tax_id'] ?? null,
                        'tax_amount' => $item['tax_amount'] ?? 0,
                        'net_amount' => $item['net_amount'] ?? ($item['amount'] ?? 0),
                        'line_desc' => $item['line_desc'] ?? null,
                    ]);
                } else {
                    if ($item['reference_type'] === 'sale_order') {
                        $docType = 'Sale Order';
                        $so = SalesOrder::find($item['reference_id']);
                        $docNo = $so ? ($so->reference_no ?? "SO-{$item['reference_id']}") : "SO-{$item['reference_id']}";
                    } elseif ($item['reference_type'] === 'sales_invoice') {
                        $docType = 'Sale Invoice';
                        $inv = SalesInvoice::find($item['reference_id']);
                        $docNo = $inv ? ($inv->si_no ?? "INV-{$item['reference_id']}") : "INV-{$item['reference_id']}";
                    } else {
                        $docType = ucwords(str_replace(['_', '-'], ' ', $item['reference_type']));
                        $docNo = (string) $item['reference_id'];
                    }

                    $balance = receipt_voucher_balance($item['reference_id'], $item['reference_type']);
                    $excessAmount = $item['amount'] - $balance;
                    if ($excessAmount > 0) {
                        if (!$request->allow_excess) {
                            throw new \Exception("Paid amount (" . $item['amount'] . ") for " . ucwords(str_replace('_', ' ', $item['reference_type'])) . " ID: " . $item['reference_id'] . " exceeds its remaining balance (" . $balance . "). Please enable 'Allow Excess Amount' or reduce the amount.");
                        }

                        $tax_amount = $item["tax_id"] ? Tax::find($item['tax_id'])->percentage * $excessAmount / 100 : 0;
                        $totalExcessAmount += ($excessAmount + $tax_amount);
                        $notAllocatedItem = ReceiptVoucherItem::create([
                            'receipt_voucher_id' => $receiptVoucher->id,
                            'reference_type' => 'not-allocated',
                            'reference_id' => 0,
                            'amount' => $excessAmount,
                            'tax_id' => $item['tax_id'] ?? null,
                            'account_id' => null,
                            'tax_amount' => $tax_amount,
                            'net_amount' => $excessAmount + $tax_amount,
                            'line_desc' => $item['line_desc'] ?? null,
                            'customer_id' => $payload["customer_id"]
                        ]);

                        \App\Models\CustomerAdvance::create([
                            "customer_id" => $payload["customer_id"],
                            "source_type" => "excess_payment",
                            "payment_type" => $payload["voucher_type"],
                            "voucher_no" => $receiptVoucher->unique_no,
                            "amount" => $excessAmount + $tax_amount,
                            "used_amount" => 0,
                            "remaining_amount" => $excessAmount + $tax_amount,
                            "status" => "pending"
                        ]);
                    }

                    $excess = $excessAmount < 0 ? 0 : $excessAmount;

                    $amount = $item['amount'] ?? 0;
                    $taxAmount = $item['tax_amount'] ?? 0;
                    $netAmount = $item['net_amount'] ?? $amount;

                    ReceiptVoucherItem::create([
                        'receipt_voucher_id' => $receiptVoucher->id,
                        'reference_type' => $item['reference_type'],
                        'reference_id' => $item['reference_id'],
                        'amount' => max(0, $amount - $excess),
                        'tax_amount' => max(0, $taxAmount - $excess),
                        'net_amount' => max(0, $netAmount - $excess),
                        'tax_id' => $item['tax_id'] ?? null,
                        'account_id' => null,
                        'line_desc' => $item['line_desc'] ?? null,
                        'customer_id' => $payload['customer_id'],
                    ]);
                }

                $newDocTypes[] = $docType;
                $newDocNos[] = $docNo;
                $newDocAmounts[] = number_format($itemAmount, 2);
                $newDocTaxes[] = $taxStr;
                $newDocTaxAmounts[] = number_format($taxAmount, 2);
                $newDocNetAmounts[] = number_format($netAmount, 2);
                $newDocDescs[] = !empty($desc) ? trim($desc) : '-';
            }

            // Create transactions (debit bank/cash, credit customer)
            $purpose = "RV-{$receiptVoucher->id}-{$receiptVoucher->unique_no}";
            $remarks = $payload['remarks'] ?? null;

            // Save Bank Details and create Debit Transactions
            $totalAdvanceConsumed = 0;
            $newBankAccounts = [];
            $newBankAmounts = [];
            $newAdvancesConsumed = [];

            if ($request->filled('bank_details')) {
                foreach ($request->bank_details as $detail) {
                    if (!empty($detail['customer_advance_id']) && !empty($detail['amount'])) {
                        $advance = \App\Models\CustomerAdvance::find($detail['customer_advance_id']);
                        if ($advance) {
                            $adjAmount = $detail['amount'];
                            if ($adjAmount > $advance->remaining_amount) {
                                throw new \Exception("Cannot consume more than the remaining amount of the advance.");
                            }
                            $advance->used_amount += $adjAmount;
                            $advance->remaining_amount -= $adjAmount;
                            $advance->status = ($advance->remaining_amount <= 0 && $advance->used_amount == $advance->amount) ? "completed" : "partial_payment";
                            $advance->save();

                            \App\Models\CustomerAdvanceAdjustment::create([
                                "customer_advance_id" => $advance->id,
                                "voucher_no" => $receiptVoucher->unique_no,
                                "amount" => $adjAmount
                            ]);
                            $totalAdvanceConsumed += $adjAmount;
                            $newAdvancesConsumed[] = "{$advance->voucher_no} (Rs. " . number_format((float) $adjAmount, 2) . ")";
                        }
                    } elseif (!empty($detail['account_id']) && !empty($detail['amount'])) {
                        $receiptVoucher->bankDetails()->create([
                            'account_id' => $detail['account_id'],
                            'amount' => $detail['amount'],
                            'cheque_no' => $detail['cheque_no'] ?? null,
                        ]);

                        $bAcc = Account::find($detail['account_id']);
                        $bName = $bAcc ? ($bAcc->name . ($bAcc->unique_no ? " ({$bAcc->unique_no})" : "")) : "Account #{$detail['account_id']}";
                        $newBankAccounts[] = $bName;
                        $newBankAmounts[] = number_format((float) $detail['amount'], 2);
                    }
                }
            }

            // Always credit the customer for the total net amount (done on approval)

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json(['error' => $th->getMessage()], 500);
        }

        \App\Services\FinanceNotificationService::sendReceiptVoucherNotification($receiptVoucher);

        return response()->json([
            'success' => 'Receipt voucher created successfully!',
            'redirect' => route('receipt-voucher.index')
        ]);
    }

    public function directReceiptVoucher(Request $request)
    {
        abort_if(!canAccess('direct-receipt-voucher-create') && !auth()->user()->can('direct-receipt-voucher-create'), 403);
        $accounts = Account::all();
        $taxes = Tax::select('id', 'name', 'percentage')->where('status', 'active')->get();
        return view("management.finance.receipt_voucher.directReceiptVoucher", compact("taxes", "accounts"));
    }

    public function getCustomerAdvances(Request $request)
    {
        $customerId = $request->input("customer_id");
        $voucherNo = $request->input("voucher_no");

        $advances = \App\Models\CustomerAdvance::where("customer_id", $customerId)
            ->where(function ($q) use ($voucherNo) {
                $q->whereIn("status", ["pending", "partial_payment"]);
                if ($voucherNo) {
                    $q->orWhereHas('adjustments', function ($adjQuery) use ($voucherNo) {
                        $adjQuery->where('voucher_no', $voucherNo);
                    });
                }
            })->get();

        $formatted = $advances->map(function ($adv) use ($voucherNo) {
            $remaining = (float) $adv->remaining_amount;
            if ($voucherNo) {
                $adjustment = \App\Models\CustomerAdvanceAdjustment::where('customer_advance_id', $adv->id)
                    ->where('voucher_no', $voucherNo)
                    ->sum('amount');
                $remaining += (float) $adjustment;
            }

            return [
                "id" => $adv->id,
                "remaining_amount" => $remaining,
                "voucher_no" => $adv->voucher_no,
                "text" => $adv->voucher_no . " - " . number_format($remaining, 2)
            ];
        })->filter(function ($item) {
            return $item['remaining_amount'] > 0.01;
        })->values();

        return response()->json(["advances" => $formatted]);
    }

    public function generateRvNumber(Request $request)
    {
        $request->validate([
            'voucher_type' => 'required|in:bank_payment_voucher,cash_payment_voucher',
            'rv_date' => 'nullable|date'
        ]);

        $prefix = $request->voucher_type === 'bank_payment_voucher' ? 'BRV' : 'CRV';
        $prefixForAccounts = $request->voucher_type === 'bank_payment_voucher' ? '1-1' : '1-4';

        $accounts = Account::whereHas('parent', function ($query) use ($prefixForAccounts) {
            $query->where('hierarchy_path', $prefixForAccounts);
        })->get();

        $rvDate = $request->rv_date ? date('m-d-Y', strtotime($request->rv_date)) : date('m-d-Y');
        $datePrefix = $prefix . '-' . $rvDate . '-';
        $uniqueNo = generateUniqueNumberByDate('receipt_vouchers', $datePrefix, null, 'unique_no', false);

        return response()->json([
            'success' => true,
            'rv_number' => $uniqueNo,
            'accounts' => $accounts
        ]);
    }

    public function getReferenceDetails(Request $request)
    {
        $request->validate([
            'reference_type' => 'required|in:sale_order,sales_invoice',
            'reference_ids' => 'required|array|min:1',
            'reference_ids.*' => 'integer'
        ]);

        $referenceType = $request->reference_type;
        $ids = $request->reference_ids;
        $items = collect();

        if ($referenceType === 'sale_order') {
            $items = SalesOrder::with(['customer', 'sales_order_data'])
                ->whereIn('id', $ids)
                ->get()
                ->map(function ($order) {
                    $quantity = $order->sales_order_data->sum(function ($row) {
                        return (float) ($row->qty * $row->rate ?? 0);
                    });

                    return [
                        'reference_id' => $order->id,
                        'reference_type' => 'sale_order',
                        'number' => $order->reference_no ?? ('SO-' . $order->id),
                        'date' => $order->order_date
                            ? Carbon::parse($order->order_date)->format('Y-m-d')
                            : optional($order->created_at)->format('Y-m-d'),
                        'customer' => $order->customer->name ?? 'N/A',
                        'customer_name' => $order->customer->name ?? 'N/A',
                        'amount' => round($quantity, 2),
                        'quantity' => round($quantity, 2),
                    ];
                });
        } else {
            $items = SalesInvoice::with(['customer', 'sales_invoice_data'])
                ->whereIn('id', $ids)
                ->get()
                ->map(function ($invoice) {
                    $quantity = $invoice->sales_invoice_data->sum(function ($row) {
                        return (float) ($row->net_amount ?? 0);
                    });

                    return [
                        'reference_id' => $invoice->id,
                        'reference_type' => 'sales_invoice',
                        'number' => $invoice->si_no ?? ('INV-' . $invoice->id),
                        'date' => $invoice->invoice_date
                            ? Carbon::parse($invoice->invoice_date)->format('Y-m-d')
                            : optional($invoice->created_at)->format('Y-m-d'),
                        'customer' => $invoice->customer->name ?? 'N/A',
                        'customer_name' => $invoice->customer->name ?? 'N/A',
                        'amount' => round($quantity, 2),
                        'quantity' => round($quantity, 2),
                    ];
                });
        }

        return response()->json([
            'success' => true,
            'items' => $items
        ]);
    }

    public function show($id)
    {
        $receiptVoucher = ReceiptVoucher::with([
            'account',
            'customer.account',
            'items.account',
            'items.customer',
            'advances.customer',
            'bankDetails.account'
        ])->findOrFail($id);

        if ($receiptVoucher->is_direct) {
            abort_if(!canAccess('direct-receipt-voucher-list') && !auth()->user()->can('direct-receipt-voucher-list'), 403);
        } else {
            abort_if(!canAccess('receipt-voucher-list') && !auth()->user()->can('receipt-voucher-list'), 403);
        }

        // resolve items
        $standardItems = $receiptVoucher->items->map(function ($item) use ($receiptVoucher) {
            $docNo = '';
            $customer = '';
            $type = 'Direct RV';

            if ($item->reference_type === 'sale_order') {
                $type = 'Sale Order';
                $so = SalesOrder::with('customer')->find($item->reference_id);
                $docNo = $so->reference_no ?? ('SO-' . $item->reference_id);
                $customer = $so->customer->name ?? ($item->customer->name ?? ($receiptVoucher->customer->name ?? 'N/A'));
            } elseif ($item->reference_type === 'sales_invoice') {
                $type = 'Sale Invoice';
                $inv = SalesInvoice::with('customer')->find($item->reference_id);
                $docNo = $inv->si_no ?? ('INV-' . $item->reference_id);
                if ($inv && $inv->reference_number) {
                    $docNo .= ' | Ref: ' . $inv->reference_number;
                }
                $customer = $inv->customer->name ?? ($item->customer->name ?? ($receiptVoucher->customer->name ?? 'N/A'));
            } elseif ($item->reference_type === 'not-allocated') {
                $type = 'Excess Amount';
                $docNo = 'Excess Amount';
                $customer = $item->customer->name ?? ($receiptVoucher->customer->name ?? 'N/A');
            } elseif ($item->reference_type === 'direct') {
                $type = 'Direct RV';
                $docNo = 'Direct';
                $customer = $item->account->name ?? 'N/A';
            } else {
                $type = ucwords(str_replace(['_', '-'], ' ', $item->reference_type));
                $docNo = $item->reference_id ? (string) $item->reference_id : '—';
                $customer = $item->customer->name ?? ($receiptVoucher->customer->name ?? 'N/A');
            }

            return [
                'type' => $type,
                'doc_no' => $docNo,
                'customer' => $customer ?: ($receiptVoucher->customer->name ?? 'N/A'),
                'amount' => $item->amount,
                'tax_amount' => $item->tax_amount,
                'net_amount' => $item->amount + $item->tax_amount,
                'line_desc' => $item->line_desc ?? ($item->reference_type === 'not-allocated' ? 'Excess Amount' : ''),
            ];
        });

        // resolve advances
        $advanceItems = $receiptVoucher->advances->map(function ($adv) {
            return [
                'type' => 'Advance',
                'doc_no' => '-',
                'customer' => $adv->customer->name ?? 'N/A',
                'amount' => $adv->amount,
                'tax_amount' => $adv->tax_amount,
                'net_amount' => $adv->net_amount ?: ($adv->amount + $adv->tax_amount),
                'line_desc' => $adv->line_desc,
            ];
        });

        $items = $standardItems->concat($advanceItems);

        return view('management.finance.receipt_voucher.show', [
            'receiptVoucher' => $receiptVoucher,
            'items' => $items
        ]);
    }

    public function update(Request $request, $id)
    {
        abort_if(!canAccess('receipt-voucher-create') && !auth()->user()->can('receipt-voucher-create'), 403);
        $receiptVoucher = ReceiptVoucher::with(['items', 'advances', 'bankDetails'])->findOrFail($id);

        if (in_array(strtolower($receiptVoucher->am_approval_status ?? ''), ['approved', 'rejected'])) {
            return response()->json([
                'error' => "Receipt Voucher has been {$receiptVoucher->am_approval_status} and cannot be updated.",
                'message' => "Receipt Voucher has been {$receiptVoucher->am_approval_status} and cannot be updated."
            ], 422);
        }

        $payload = app(\App\Http\Requests\Finance\ReceiptVoucherRequest::class)->validated();

        $items = collect($payload["items"] ?? [])
            ->filter(function ($item) {
                return !empty($item["reference_id"]) && !empty($item["reference_type"]);
            });

        $hasRealReference = $items->contains(function ($item) {
            return in_array($item["reference_type"], ["sale_order", "sales_invoice"]);
        });

        if (!$hasRealReference) {
            return response()->json(["message" => "Please select at least one Sale Order or Sales Invoice."], 422);
        }

        // Edited after a revert: approvers are told again
        $wasReverted = \App\Services\ApprovalNotificationService::isReverted($receiptVoucher);

        DB::beginTransaction();
        try {
            // RV advances are recreated below; DOs linked to them are moved to the new ones after the save
            // Old amounts too, so only DOs whose RV amount really changed are recalculated
            $oldAdvances = $receiptVoucher->advances->map(fn ($a) => (object) ['id' => $a->id, 'adv_no' => $a->adv_no, 'net_amount' => (float) $a->net_amount]);
            $oldSoLinked = $receiptVoucher->items->where('reference_type', 'sale_order')
                ->groupBy('reference_id')->map(fn ($rows) => (float) $rows->sum('net_amount'))->all();

            // Revert previous advances created by this voucher
            $generatedAdvances = \App\Models\CustomerAdvance::where("voucher_no", $receiptVoucher->unique_no)->get();
            foreach ($generatedAdvances as $adv) {
                if ($adv->used_amount > 0) {
                    throw new \Exception("Cannot edit this voucher because the excess advance generated by it has already been partially or fully consumed.");
                }
                $adv->delete();
            }

            // Revert consumed advances by this voucher
            $adjustments = \App\Models\CustomerAdvanceAdjustment::where("voucher_no", $receiptVoucher->unique_no)->get();
            foreach ($adjustments as $adj) {
                $adv = \App\Models\CustomerAdvance::find($adj->customer_advance_id);
                if ($adv) {
                    $adv->used_amount -= $adj->amount;
                    $adv->remaining_amount += $adj->amount;
                    $adv->status = ($adv->used_amount == 0) ? "pending" : "partial_payment";
                    $adv->save();
                }
                $adj->delete();
            }

            // Delete old details
            $receiptVoucher->bankDetails()->delete();
            ReceiptVoucherItem::where("receipt_voucher_id", $receiptVoucher->id)->delete();
            $receiptVoucher->advances()->delete();
            Transaction::where("voucher_no", $receiptVoucher->unique_no)->delete();

            // Calculate new totals
            $totalAmount = $items->sum(function ($item) {
                return (float) ($item["amount"] ?? 0);
            });

            $totalNetAmount = $items->sum(function ($item) {
                $amount = (float) ($item["amount"] ?? 0);
                $taxAmount = (float) ($item["tax_amount"] ?? 0);
                return $item["net_amount"] ?? ($amount + $taxAmount);
            });

            $customer = Customer::with("account")->findOrFail($payload["customer_id"]);
            $customerAccountId = $customer->account_id;
            if (!$customerAccountId) {
                throw new \Exception("Selected customer has no linked account.");
            }

            $receiptVoucher->update([
                "unique_no" => $payload["unique_no"],
                "rv_date" => $payload["rv_date"],
                "ref_bill_no" => $payload["ref_bill_no"] ?? null,
                "bill_date" => $payload["bill_date"] ?? null,
                "cheque_no" => $payload["cheque_no"] ?? null,
                "cheque_date" => $payload["cheque_date"] ?? null,
                "account_id" => $payload["account_id"] ?? null,
                "customer_id" => $payload["customer_id"] ?? null,
                "voucher_type" => $payload["voucher_type"],
                "remarks" => $payload["remarks"] ?? null,
                "total_amount" => $totalNetAmount,
                "company_id" => $request->company_id,
                "allow_excess_amount" => $request->allow_excess ? 1 : 0,
                "am_approval_status" => "pending",
                "am_change_made" => 1,
            ]);

            $totalExcessAmount = 0;
            $newDocTypes = [];
            $newDocNos = [];
            $newDocAmounts = [];
            $newDocTaxes = [];
            $newDocTaxAmounts = [];
            $newDocNetAmounts = [];
            $newDocDescs = [];

            foreach ($items as $item) {
                $itemAmount = (float) ($item["amount"] ?? 0);
                $taxId = $item["tax_id"] ?? null;
                $taxAmount = (float) ($item["tax_amount"] ?? 0);
                $netAmount = (float) ($item["net_amount"] ?? ($itemAmount + $taxAmount));
                $desc = $item["line_desc"] ?? '';
                $tax = $taxId ? Tax::find($taxId) : null;
                $taxStr = $tax ? ($tax->name . ' (' . (float) $tax->percentage . '%)') : 'No Tax';

                if ($item["reference_type"] === "advance") {
                    $docType = 'Advance';
                    $docNo = $item["adv_no"] ?? "ADV";

                    $receiptVoucher->advances()->create([
                        "customer_id" => $payload["customer_id"],
                        "adv_no" => $item["adv_no"] ?? "ADV-001",
                        "amount" => $itemAmount,
                        "tax_id" => $taxId,
                        "tax_amount" => $taxAmount,
                        "net_amount" => $netAmount,
                        "line_desc" => $desc,
                    ]);
                } else {
                    if ($item["reference_type"] === "sale_order") {
                        $docType = 'Sale Order';
                        $so = SalesOrder::find($item["reference_id"]);
                        $docNo = $so ? ($so->reference_no ?? "SO-{$item["reference_id"]}") : "SO-{$item["reference_id"]}";
                    } elseif ($item["reference_type"] === "sales_invoice") {
                        $docType = 'Sale Invoice';
                        $inv = SalesInvoice::find($item["reference_id"]);
                        $docNo = $inv ? ($inv->si_no ?? "INV-{$item["reference_id"]}") : "INV-{$item["reference_id"]}";
                    } else {
                        $docType = ucwords(str_replace(["_", "-"], " ", $item["reference_type"]));
                        $docNo = (string) $item["reference_id"];
                    }

                    $balance = receipt_voucher_balance($item["reference_id"], $item["reference_type"]);
                    $excessAmount = $item["amount"] - $balance;

                    if ($excessAmount > 0) {
                        if (!$request->allow_excess) {
                            throw new \Exception("Paid amount (" . $item["amount"] . ") for " . ucwords(str_replace("_", " ", $item["reference_type"])) . " ID: " . $item["reference_id"] . " exceeds its remaining balance (" . $balance . "). Please enable 'Allow Excess Amount' or reduce the amount.");
                        }

                        $tax_amount = $item["tax_id"] ? Tax::find($item["tax_id"])->percentage * $excessAmount / 100 : 0;
                        $totalExcessAmount += ($excessAmount + $tax_amount);

                        $notAllocatedItem = ReceiptVoucherItem::create([
                            "receipt_voucher_id" => $receiptVoucher->id,
                            "reference_type" => "not-allocated",
                            "reference_id" => 0,
                            "amount" => $excessAmount,
                            "tax_id" => $item["tax_id"] ?? null,
                            "account_id" => null,
                            "tax_amount" => $tax_amount,
                            "net_amount" => $excessAmount + $tax_amount,
                            "line_desc" => $item["line_desc"] ?? null,
                            "customer_id" => $payload["customer_id"]
                        ]);

                        \App\Models\CustomerAdvance::create([
                            "customer_id" => $payload["customer_id"],
                            "source_type" => "excess_payment",
                            "payment_type" => $payload["voucher_type"],
                            "voucher_no" => $receiptVoucher->unique_no,
                            "amount" => $excessAmount + $tax_amount,
                            "used_amount" => 0,
                            "remaining_amount" => $excessAmount + $tax_amount,
                            "status" => "pending"
                        ]);
                    }

                    $excess = $excessAmount < 0 ? 0 : $excessAmount;

                    ReceiptVoucherItem::create([
                        "receipt_voucher_id" => $receiptVoucher->id,
                        "reference_type" => $item["reference_type"],
                        "reference_id" => $item["reference_id"],
                        "amount" => max(0, $itemAmount - $excess),
                        "tax_amount" => max(0, $taxAmount - $excess),
                        "net_amount" => max(0, $netAmount - $excess),
                        "tax_id" => $item["tax_id"] ?? null,
                        "account_id" => null,
                        "line_desc" => $desc,
                        "customer_id" => $payload["customer_id"],
                    ]);
                }

                $newDocTypes[] = $docType;
                $newDocNos[] = $docNo;
                $newDocAmounts[] = number_format($itemAmount, 2);
                $newDocTaxes[] = $taxStr;
                $newDocTaxAmounts[] = number_format($taxAmount, 2);
                $newDocNetAmounts[] = number_format($netAmount, 2);
                $newDocDescs[] = !empty($desc) ? trim($desc) : '-';
            }

            $purpose = "RV-{$receiptVoucher->id}-{$receiptVoucher->unique_no}";
            $remarks = $payload["remarks"] ?? null;

            $totalAdvanceConsumed = 0;
            $newBankAccounts = [];
            $newBankAmounts = [];
            $newAdvancesConsumed = [];

            if ($request->filled("bank_details")) {
                foreach ($request->bank_details as $detail) {
                    if (!empty($detail["customer_advance_id"]) && !empty($detail["amount"])) {
                        $advance = \App\Models\CustomerAdvance::find($detail["customer_advance_id"]);
                        if ($advance) {
                            $adjAmount = $detail["amount"];
                            if ($adjAmount > $advance->remaining_amount) {
                                throw new \Exception("Cannot consume more than the remaining amount of the advance.");
                            }
                            $advance->used_amount += $adjAmount;
                            $advance->remaining_amount -= $adjAmount;
                            $advance->status = ($advance->remaining_amount <= 0 && $advance->used_amount == $advance->amount) ? "completed" : "partial_payment";
                            $advance->save();

                            \App\Models\CustomerAdvanceAdjustment::create([
                                "customer_advance_id" => $advance->id,
                                "voucher_no" => $receiptVoucher->unique_no,
                                "amount" => $adjAmount
                            ]);
                            $totalAdvanceConsumed += $adjAmount;
                            $newAdvancesConsumed[] = "{$advance->voucher_no} (Rs. " . number_format((float) $adjAmount, 2) . ")";
                        }
                    } elseif (!empty($detail["account_id"]) && !empty($detail["amount"])) {
                        $receiptVoucher->bankDetails()->create([
                            "account_id" => $detail["account_id"],
                            "amount" => $detail["amount"],
                            "cheque_no" => $detail["cheque_no"] ?? null,
                        ]);

                        $bAcc = Account::find($detail["account_id"]);
                        $bName = $bAcc ? ($bAcc->name . ($bAcc->unique_no ? " ({$bAcc->unique_no})" : "")) : "Account #{$detail["account_id"]}";
                        $newBankAccounts[] = $bName;
                        $newBankAmounts[] = number_format((float) $detail["amount"], 2);
                    }
                }
            }

            // DOs made on this (pending) RV keep a copy of its amount: update their advance / withhold
            $syncedDos = app(\App\Services\SaleAdvanceBalanceService::class)->syncDosAfterRvUpdate($receiptVoucher->id, $oldAdvances, $oldSoLinked);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json(["message" => $th->getMessage()], 500);
        }

        if ($wasReverted) {
            \App\Services\FinanceNotificationService::sendReceiptVoucherNotification($receiptVoucher->fresh(), true);
        }

        return response()->json([
            "success" => "Receipt voucher updated successfully!" . (!empty($syncedDos) ? " Advance updated on Delivery Order(s): " . implode(', ', $syncedDos) . "." : ""),
            "redirect" => route("receipt-voucher.index")
        ]);
    }

    public function destroy($id)
    {
        $receiptVoucher = ReceiptVoucher::find($id);
        if (!$receiptVoucher) {
            return response()->json(['error' => 'Receipt Voucher not found', 'message' => 'Receipt Voucher not found'], 404);
        }

        if ($receiptVoucher->is_direct) {
            abort_if(!canAccess('direct-receipt-voucher-create') && !auth()->user()->can('direct-receipt-voucher-create'), 403);
        } else {
            abort_if(!canAccess('receipt-voucher-create') && !auth()->user()->can('receipt-voucher-create'), 403);
        }

        if (in_array(strtolower($receiptVoucher->am_approval_status ?? ''), ['approved', 'rejected'])) {
            return response()->json([
                'error' => "Receipt Voucher has been {$receiptVoucher->am_approval_status} and cannot be deleted.",
                'message' => "Receipt Voucher has been {$receiptVoucher->am_approval_status} and cannot be deleted."
            ], 422);
        }

        // An RV picked on a Delivery Order (directly or through its advance) can't be deleted while that DO is in use
        $linkedDos = DB::table('delivery_order_receipt_voucher as dorv')
            ->join('delivery_order as d', 'd.id', '=', 'dorv.delivery_order_id')
            ->where('dorv.receipt_voucher_id', $receiptVoucher->id)
            ->where('d.am_approval_status', '!=', 'rejected')
            ->distinct()
            ->pluck('d.reference_no');
        if ($linkedDos->isNotEmpty()) {
            $message = "This Receipt Voucher is connected with Delivery Order(s) " . $linkedDos->implode(', ') . ", so it can't be deleted.";
            return response()->json(['error' => $message, 'message' => $message, 'details' => ''], 422);
        }

        $receiptVoucher->delete();
        return response()->json(['data' => 'Receipt Voucher has been deleted', 'success' => 'Receipt Voucher has been deleted']);
    }
}
