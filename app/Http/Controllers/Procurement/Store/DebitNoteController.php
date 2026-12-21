<?php

namespace App\Http\Controllers\Procurement\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\DebitNoteRequest;
use App\Models\Procurement\Store\DebitNote;
use App\Models\Procurement\Store\DebitNoteData;
use App\Models\Procurement\Store\PurchaseBill;
use App\Models\Procurement\Store\PurchaseBillData;
use App\Models\Procurement\Store\PurchaseOrderReceiving;
use App\Models\Master\Supplier;
use App\Services\StoreLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebitNoteController extends Controller
{

    public function index() {
        

        return view("management.procurement.store.debit-note.index");
    }
    public function create() {
        $suppliers = Supplier::where('type', 'store_supplier')->select('id', 'name')->get();
       
        return view("management.procurement.store.debit-note.create", compact("suppliers"));
    }
    public function store(DebitNoteRequest $request) {
        if ($error = $this->validateDebitNoteLines($request)) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        DB::transaction(function () use ($request) {
            $debitNote = DebitNote::create([
                'grn_id' => $request->grn_id,
                'bill_id' => $request->bill_id,
                'reference_number' => $request->reference_number,
                'transaction_date' => $request->transaction_date,
                'created_by' => auth()->user()->id,
                "am_change_made" => 1
            ]);

            $this->saveDebitNoteLines($debitNote, $request, 1);
        });

        return response()->json([
            'success' => "Debit Note has been created successfully!",
            'message' => 'Debit Note created successfully',
            'redirect' => route('store.debit-note.index')
        ]);
    }

    public function update(DebitNoteRequest $request, $id) {
        $debitNote = DebitNote::findOrFail($id);

        if($debitNote->am_approval_status == "approved" || $debitNote->am_approval_status == "rejected") {
            return response()->json([
                'success' => false,
                'message' => 'Debit note is already approved or rejected.',
            ], 422);
        }

        if ($error = $this->validateDebitNoteLines($request, (int) $debitNote->id)) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        DB::transaction(function () use ($request, $debitNote) {
            $debitNote->update([
                'grn_id' => $request->grn_id,
                'bill_id' => $request->bill_id,
                'reference_number' => $request->reference_number,
                'transaction_date' => $request->transaction_date,
                "am_approval_status" => "pending",
                "am_change_made" => 1
            ]);

            $debitNote->debit_note_data()->delete();
            $this->saveDebitNoteLines($debitNote, $request, 0);
        });

        return response()->json([
            'success' => "Debit Note has been updated successfully!",
            'message' => 'Debit Note updated successfully',
            'redirect' => route('store.debit-note.index')
        ]);
    }

    /**
     * Debit note qty per bill line may not exceed: bill qty - other debit notes - purchase returns
     * (rejected documents are ignored). Each line must belong to the selected bill.
     */
    private function validateDebitNoteLines(Request $request, ?int $excludeDebitNoteId = null): ?string
    {
        $requested = [];
        foreach ($request->item_id ?? [] as $key => $itemId) {
            $billDataId = (int) ($request->bill_data_id[$key] ?? 0);
            $requested[$billDataId] = ($requested[$billDataId] ?? 0) + (float) ($request->debit_note_quantity[$key] ?? 0);
        }

        if (array_sum($requested) <= 0) {
            return 'Please enter a debit note quantity for at least one item.';
        }

        if (PurchaseBill::where('id', $request->bill_id)->value('am_approval_status') !== 'approved') {
            return 'Debit note can only be made against an approved purchase bill.';
        }

        foreach ($requested as $billDataId => $qty) {
            $billLine = PurchaseBillData::find($billDataId);
            if (!$billLine || (int) $billLine->purchase_bill_id !== (int) $request->bill_id) {
                return 'Selected item does not belong to the selected bill.';
            }

            $otherDebitNotes = (float) DebitNoteData::where('purchase_bill_data_id', $billDataId)
                ->whereHas('debit_note', function ($q) use ($excludeDebitNoteId) {
                    $q->where(fn ($q) => $q->whereNull('am_approval_status')->orWhere('am_approval_status', '!=', 'rejected'))
                        ->when($excludeDebitNoteId, fn ($q) => $q->where('id', '!=', $excludeDebitNoteId));
                })
                ->sum('debit_note_quantity');

            $returned = (float) \App\Models\Procurement\Store\PurchaseReturnData::where('purchase_bill_data_id', $billDataId)
                ->whereHas('purchase_return', fn ($q) => $q->where(fn ($q) => $q->whereNull('am_approval_status')->orWhere('am_approval_status', '!=', 'rejected')))
                ->sum('quantity');

            $allowed = max(0, (float) $billLine->qty - $otherDebitNotes - $returned);
            if ($qty > $allowed + 0.0001) {
                $name = $billLine->item->name ?? "Item #{$billLine->item_id}";
                return "Debit note qty for '{$name}' ({$qty}) exceeds the available balance ({$allowed}).";
            }
        }

        return null;
    }

    /** Rate comes from the bill line and amount = qty x rate (not taken from the browser). */
    private function saveDebitNoteLines(DebitNote $debitNote, Request $request, int $changeMade): void
    {
        foreach ($request->item_id ?? [] as $key => $itemId) {
            $qty = (float) ($request->debit_note_quantity[$key] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $billLine = PurchaseBillData::find($request->bill_data_id[$key]);
            $amounts = StoreLedgerService::calculateDebitNoteLine($billLine, $qty);

            DebitNoteData::create([
                'debit_note_id' => $debitNote->id,
                'grn_id' => $request->grn_id,
                'bill_id' => $request->bill_id,
                'purchase_bill_data_id' => $billLine->id,
                'item_id' => $billLine->item_id,
                'grn_qty' => $request->grn_qty[$key] ?? 0,
                'debit_note_quantity' => $qty,
                'rate' => $amounts['rate'],
                'amount' => $amounts['gross_amount'],
                'am_approval_status' => 'pending',
                'am_change_made' => $changeMade,
            ]);
        }
    }

    public function show($id) {
        $debitNote = DebitNote::with(['debit_note_data.item', 'grn', 'bill'])->findOrFail($id);
        return view('management.procurement.store.debit-note.show', compact('debitNote'));
    }

    public function edit($id) {
        $debitNote = DebitNote::with(['debit_note_data.item', 'grn', 'bill'])->findOrFail($id);

        // Get suppliers that have GRNs with bills
        $suppliers = Supplier::where('type', 'store_supplier')->select('id', 'name')->get();

        // The GRN may have been soft deleted after the debit note was made
        $supplierId = $debitNote->grn()->withTrashed()->value('supplier_id');

        // Get GRNs for the current supplier
        $grns = PurchaseOrderReceiving::where('supplier_id', $supplierId)
                                        ->select("id", "purchase_order_receiving_no")
                                        ->get();
        
        $grns = $grns->filter(function($grn) {
            $purhase_bills = $grn->bills;
            foreach($purhase_bills as $purhase_bill) {
                foreach($purhase_bill->bill_data as $bill_data) {
                    $remainingQty = purchaseBillDistribution($bill_data->id);
                    if($remainingQty > 0) {
                        return true;
                    }
                }
            }
            return false;
        });

        // Get bills for the current GRN
        $bills = PurchaseBill::select("id", "bill_no")
                            ->where("purchase_order_receiving_id", $debitNote->grn_id)
                            ->where("am_approval_status", "approved")
                            ->get();

        // Calculate remaining quantities for each item in the debit note using helper function
        foreach ($debitNote->debit_note_data as $debitNoteItem) {
            // Use helper function to get remaining balance, excluding current debit note
            $remainingQty = getDebitNoteBalance($debitNoteItem->purchase_bill_data_id, $debitNote->id);

            $debitNoteItem->remaining_qty = $remainingQty;

            // Get original quantity for reference
            $billData = PurchaseBillData::find($debitNoteItem->purchase_bill_data_id);
            $debitNoteItem->original_qty = $billData ? $billData->qty : 0;
        }

        return view("management.procurement.store.debit-note.edit", compact("debitNote", "grns", "bills", "suppliers", "supplierId"));
    }

    public function get_grns($supplier_id) {
        $grns = PurchaseOrderReceiving::where('supplier_id', $supplier_id)
                                        ->select("id", "purchase_order_receiving_no")
                                        ->get();
        
        $grns = $grns->filter(function($grn) {
            $purhase_bills = $grn->bills;
            foreach($purhase_bills as $purhase_bill) {
                foreach($purhase_bill->bill_data as $bill_data) {
                    $remainingQty = purchaseBillDistribution($bill_data->id);
                    if($remainingQty > 0) {
                        return true;
                    }
                }
            }
            return false;
        })->values();

        return response()->json($grns);
    }

    public function getList() {
        $debit_notes = DebitNote::with([
            "debit_note_data.item",
            "grn",
            "bill"
        ])->latest()->orderByDesc("id")->paginate(25);

        return view("management.procurement.store.debit-note.getList", compact("debit_notes"));
    }

    public function get_bills($grn_id) {
        // Get approved bills for the GRN that have at least one item with remaining quantity > 0

        $data = [];


        $purchase_bills = PurchaseBill::where('am_approval_status', 'approved')
                        ->where('purchase_order_receiving_id', $grn_id)
                        ->get()
                        ->filter(fn($purchase_bill) =>
                            collect($purchase_bill->bill_data)->contains(fn($bill_data) =>
                                getDebitNoteBalance($bill_data['id'] ?? $bill_data->id) > 0
                            )
                        )
                        ->values()
                        ->toArray();
    
        // return response()->json(array_values($purchase_bill->bill_data));

        return response()->json($purchase_bills);
    }

    public function get_bill_items($bill_id) {
        $bill = PurchaseBill::with(['bill_data.item'])->find($bill_id);

        if (!$bill) {
            return response()->json(['error' => 'Bill not found'], 404);
        }

        // Calculate remaining quantity for each item using helper function
        $items = $bill->bill_data->map(function ($item) {
            // Use helper function to get remaining balance
            $remainingQty = purchaseBillDistribution($item->id);

            // Add remaining quantity to the item
            $item->remaining_qty = $remainingQty;
            return $item;
        });



        return response()->json([
            'bill' => $bill,
            'items' => $items
        ]);
    }

    public function get_number(Request $request) {
        $date = Carbon::parse($contractDate ?? $request->contract_date)->format('Y-m-d');

        $prefix = 'DN-'.Carbon::parse($contractDate ?? $request->contract_date)->format('Y-m-d');

        $latestContract = DebitNote::where('reference_number', 'like', "$prefix-%")
            ->latest()
            ->first();

        $datePart = Carbon::parse($date)->format('Y-m-d');

        if ($latestContract) {
            $parts = explode('-', $latestContract->reference_number);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        $debit_note_no = 'DN-'.$datePart.'-'.str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        // if (! $locationId && ! $contractDate) {
        //     return response()->json([
        //         'success' => true,
        //         'purchase_request_no' => $purchase_request_no,
        //     ]);
        // }

        return $debit_note_no;
    }

    public function destroy(DebitNote $debit_note) {

        if($debit_note->am_approval_status == "approved" || $debit_note->am_approval_status == "rejected") {
            return response()->json([
                'success' => false,
                'message' => 'Debit note is already approved or rejected.',
            ], 422);
        }

        $debit_note->debit_note_data()->delete();
        $debit_note->delete();
        return response()->json("Debit Note has been deleted!");
    }
}
