<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Export\Bank;
use App\Models\Master\Customer;
use App\Models\Sales\PaymentIntimation;
use App\Models\Sales\PaymentIntimationDeposit;
use App\Models\Sales\SalesOrder;
use App\Models\User;
use App\Notifications\NewNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class PaymentIntimationController extends Controller
{
    public function index()
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        return view('management.sales.payment-intimation.index');
    }

    public function getList(Request $request)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        $perPage = $request->get('per_page', 25);
        $search = $request->search;
        $user = auth()->user();

        $query = PaymentIntimation::with(['customer', 'sale_order', 'deposits.bank', 'bank_relation'])->latest();

        // Restrict to their own Sale Orders, except super-admin and users who verify payments
        if ($this->onlyOwnRecords($user)) {
            $query->whereHas('sale_order', function ($q) use ($user) {
                $q->where('created_by', $user->id);
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('sale_order', function ($sub) use ($search) {
                    $sub->where('reference_no', 'like', "%{$search}%");
                })
                ->orWhere('payment_deposit', 'like', "%{$search}%")
                ->orWhere('bank', 'like', "%{$search}%");
            });
        }

        $payment_intimations = $query->paginate($perPage);

        return view('management.sales.payment-intimation.getList', compact('payment_intimations'));
    }

    public function create()
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        abort_unless(canAccess('mange-payment-intimation'), 403, 'You do not have permission to manage payment intimations.');
        $user = auth()->user();
        if ($user && $user->user_type !== 'super-admin') {
            $customerIds = SalesOrder::where('created_by', $user->id)->distinct()->pluck('customer_id');
            $customers = Customer::whereIn('id', $customerIds)->where("status", "active")->get();
        } else {
            $customers = Customer::where("status", "active")->get();
        }

        $banks = Bank::where("status", "active")->get();
        return view('management.sales.payment-intimation.create', compact('customers', 'banks'));
    }

    public function store(Request $request)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        abort_unless(canAccess('mange-payment-intimation'), 403, 'You do not have permission to manage payment intimations.');
        $request->validate([
            'customer_id' => 'required',
            'sale_order_id' => 'required',
            'deposits.*.attachment' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt',
        ]);

        // Normalize deposits from request
        $depositsInput = [];
        if ($request->has('deposits') && is_array($request->deposits)) {
            $depositsInput = $request->deposits;
        } elseif (is_array($request->bank_id)) {
            foreach ($request->bank_id as $k => $bId) {
                $depositsInput[] = [
                    'bank_id' => $bId,
                    'payment_deposit' => $request->payment_deposit[$k] ?? 0,
                ];
            }
        } elseif ($request->bank_id) {
            $depositsInput[] = [
                'bank_id' => $request->bank_id,
                'payment_deposit' => $request->payment_deposit ?? 0,
            ];
        }

        if (empty($depositsInput)) {
            return response()->json(['error' => 'At least one Bank and Payment Deposit entry is required.'], 422);
        }

        $totalDeposit = 0;
        $bankIds = [];
        $validDeposits = [];
        foreach ($depositsInput as $key => $item) {
            if (empty($item['bank_id'])) {
                return response()->json(['error' => 'Please select a bank for all deposit rows.'], 422);
            }
            if (!isset($item['payment_deposit']) || !is_numeric($item['payment_deposit']) || (float)$item['payment_deposit'] < 0) {
                return response()->json(['error' => 'Please enter a valid deposit amount for all rows.'], 422);
            }
            $amount = (float)$item['payment_deposit'];
            $totalDeposit += $amount;
            $bankIds[] = $item['bank_id'];
            $validDeposits[] = [
                'id' => $item['id'] ?? null,
                'file' => $request->file("deposits.$key.attachment"),
                'bank_id' => $item['bank_id'],
                'payment_deposit' => $amount,
            ];
        }

        $user = auth()->user();
        if ($user && $user->user_type !== 'super-admin') {
            $so = SalesOrder::where('id', $request->sale_order_id)->where('created_by', $user->id)->first();
            if (!$so) {
                return response()->json(['error' => 'You can only create payment intimation for your own Sale Order.'], 403);
            }
        }

        // Fetch bank names to store as JSON in parent table
        $banks = Bank::whereIn('id', array_unique($bankIds))->get();
        $bankNames = [];
        foreach ($bankIds as $bId) {
            $bankObj = $banks->firstWhere('id', $bId);
            if ($bankObj) {
                $bankNames[] = $bankObj->bank_name;
            }
        }

        $payload = $request->except(['_token', 'deposits', 'bank_id', 'payment_deposit', 'attachment', 'status']);

        $payload['status'] = 'pending';
        $payload['created_by'] = auth()->user()->id ?? null;
        $payload['company_id'] = auth()->user()->company_id ?? null;
        $payload['payment_deposit'] = $totalDeposit;
        $payload['bank'] = json_encode($bankNames);
        $payload['bank_id'] = $bankIds[0] ?? null;

        DB::beginTransaction();
        try {
            $payment_intimation = PaymentIntimation::create($payload);

            foreach ($validDeposits as $dep) {
                $payment_intimation->deposits()->create([
                    'bank_id' => $dep['bank_id'],
                    'payment_deposit' => $dep['payment_deposit'],
                    'attachment' => $this->uploadAttachment($dep['file']),
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to save payment intimation: ' . $e->getMessage()], 500);
        }

        /*
        // =========================================================================
        // Previous Notification Code (Commented out as requested - Replaced with Pusher)
        // =========================================================================
        $payment_intimation->load('sale_order', 'customer');

        $users = User::permission('payment-intimation')->get();
        if ($users->count() > 0) {
            $userName = auth()->user()->name ?? 'System';
            $soNo = $payment_intimation->sale_order->reference_no ?? 'N/A';
            $customerName = $payment_intimation->customer->name ?? 'N/A';
            
            $message = '<a href="' . route('sales.payment-intimation.index') . '" style="color: inherit; text-decoration: none;"><strong>'.$userName.'</strong> created a Payment Intimation for: <strong>'.$customerName.'</strong> • SO No: <strong>' . $soNo . '</strong></a>';
            try {
                Notification::send($users, new NewNotification($message, auth()->user()->id, ['database', 'mail']));
            } catch (\Exception $e) {
                \Log::error('Failed to send notification: ' . $e->getMessage());
            }
        }
        // =========================================================================
        */

        \App\Services\SaleNotificationService::sendPaymentIntimationNotification($payment_intimation);

        return response()->json(['success' => 'Payment Intimation has been created successfully']);
    }

    public function edit($id)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        $user = auth()->user();
        $query = PaymentIntimation::with(['sale_order', 'deposits.bank']);
        if ($this->onlyOwnRecords($user)) {
            $query->whereHas('sale_order', function ($q) use ($user) {
                $q->where('created_by', $user->id);
            });
        }
        $payment_intimation = $query->findOrFail($id);
        abort_unless($payment_intimation->canBeEdited() || canAccess('payment-intimation-status'), 403, 'Only the user who created this payment intimation can edit it.');

        if ($user && $user->user_type !== 'super-admin') {
            $customerIds = SalesOrder::where('created_by', $user->id)->distinct()->pluck('customer_id');
            if ($payment_intimation->customer_id) {
                $customerIds->push($payment_intimation->customer_id);
            }
            $customers = Customer::whereIn('id', $customerIds->unique())->where("status", "active")->get();
        } else {
            $customers = Customer::where("status", "active")->get();
        }

        $banks = Bank::where("status", "active")->get();
        return view('management.sales.payment-intimation.edit', compact('payment_intimation', 'customers', 'banks'));
    }

    public function show($id)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        $user = auth()->user();
        $query = PaymentIntimation::with(['customer', 'sale_order', 'deposits.bank', 'bank_relation']);
        if ($this->onlyOwnRecords($user)) {
            $query->whereHas('sale_order', function ($q) use ($user) {
                $q->where('created_by', $user->id);
            });
        }
        $payment_intimation = $query->findOrFail($id);
        return view('management.sales.payment-intimation.show', compact('payment_intimation'));
    }

    public function update(Request $request, $id)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        $canChangeStatus = canAccess('payment-intimation-status');
        $query = PaymentIntimation::with(['sale_order']);
        if ($this->onlyOwnRecords(auth()->user())) {
            $query->whereHas('sale_order', function ($q) {
                $q->where('created_by', auth()->user()->id);
            });
        }
        $payment_intimation = $query->findOrFail($id);

        if ($payment_intimation->status === 'verified') {
            return response()->json(['error' => 'This payment intimation is verified and can no longer be edited.'], 422);
        }

        // Only its creator can edit it. Anyone else with the status permission can change nothing but the status.
        if (!$payment_intimation->canBeEdited()) {
            abort_unless($canChangeStatus, 403, 'Only the user who created this payment intimation can edit it.');
            return $this->updateStatusOnly($request, $payment_intimation);
        }

        $request->validate([
            'customer_id' => 'required',
            'sale_order_id' => 'required',
            'status' => ($canChangeStatus ? 'required' : 'nullable') . '|in:' . implode(',', array_keys(PaymentIntimation::STATUSES)),
            'deposits.*.attachment' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt',
        ]);

        // Normalize deposits from request
        $depositsInput = [];
        if ($request->has('deposits') && is_array($request->deposits)) {
            $depositsInput = $request->deposits;
        } elseif (is_array($request->bank_id)) {
            foreach ($request->bank_id as $k => $bId) {
                $depositsInput[] = [
                    'bank_id' => $bId,
                    'payment_deposit' => $request->payment_deposit[$k] ?? 0,
                ];
            }
        } elseif ($request->bank_id) {
            $depositsInput[] = [
                'bank_id' => $request->bank_id,
                'payment_deposit' => $request->payment_deposit ?? 0,
            ];
        }

        if (empty($depositsInput)) {
            return response()->json(['error' => 'At least one Bank and Payment Deposit entry is required.'], 422);
        }

        $totalDeposit = 0;
        $bankIds = [];
        $validDeposits = [];
        foreach ($depositsInput as $key => $item) {
            if (empty($item['bank_id'])) {
                return response()->json(['error' => 'Please select a bank for all deposit rows.'], 422);
            }
            if (!isset($item['payment_deposit']) || !is_numeric($item['payment_deposit']) || (float)$item['payment_deposit'] < 0) {
                return response()->json(['error' => 'Please enter a valid deposit amount for all rows.'], 422);
            }
            $amount = (float)$item['payment_deposit'];
            $totalDeposit += $amount;
            $bankIds[] = $item['bank_id'];
            $validDeposits[] = [
                'id' => $item['id'] ?? null,
                'file' => $request->file("deposits.$key.attachment"),
                'bank_id' => $item['bank_id'],
                'payment_deposit' => $amount,
            ];
        }

        $user = auth()->user();


        if ($user && $user->user_type !== 'super-admin') {
            $so = SalesOrder::where('id', $request->sale_order_id)->where('created_by', $user->id)->first();
            $keepsSaleOrder = $canChangeStatus && (int) $request->sale_order_id === (int) $payment_intimation->sale_order_id;
            if (!$so && !$keepsSaleOrder) {
                return response()->json(['error' => 'You can only select your own Sale Order.'], 403);
            }
        }

        // Fetch bank names to store as JSON in parent table
        $banks = Bank::whereIn('id', array_unique($bankIds))->get();
        $bankNames = [];
        foreach ($bankIds as $bId) {
            $bankObj = $banks->firstWhere('id', $bId);
            if ($bankObj) {
                $bankNames[] = $bankObj->bank_name;
            }
        }

        $payload = $request->except(['_token', '_method', 'deposits', 'bank_id', 'payment_deposit', 'attachment', 'status']);

        // Without the permission the status stays as it is, even if it is sent in the request
        if ($canChangeStatus) {
            $payload['status'] = $request->status;
        }
        $payload['payment_deposit'] = $totalDeposit;
        $payload['bank'] = json_encode($bankNames);
        $payload['bank_id'] = $bankIds[0] ?? null;

        DB::beginTransaction();
        try {
            $oldStatus = $payment_intimation->status;
            $payment_intimation->update($payload);

            // Re-sync deposits, a row keeps its attachment unless a new one is uploaded
            $oldAttachments = $payment_intimation->deposits()->pluck('attachment', 'id');
            $payment_intimation->deposits()->delete();
            foreach ($validDeposits as $dep) {
                $payment_intimation->deposits()->create([
                    'bank_id' => $dep['bank_id'],
                    'payment_deposit' => $dep['payment_deposit'],
                    'attachment' => $this->uploadAttachment($dep['file']) ?? ($oldAttachments[$dep['id']] ?? null),
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update payment intimation: ' . $e->getMessage()], 500);
        }

        if ($payment_intimation->status !== $oldStatus) {
            \App\Services\SaleNotificationService::sendPaymentIntimationStatusNotification($payment_intimation);
        }

        return response()->json(['success' => 'Payment Intimation has been updated successfully']);
    }

    public function destroy($id)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        abort_unless(canAccess('mange-payment-intimation'), 403, 'You do not have permission to manage payment intimations.');
        $user = auth()->user();
        $query = PaymentIntimation::with(['sale_order']);
        if ($user && $user->user_type !== 'super-admin') {
            $query->whereHas('sale_order', function ($q) use ($user) {
                $q->where('created_by', $user->id);
            });
        }
        $payment_intimation = $query->findOrFail($id);

        DB::beginTransaction();
        try {
            $payment_intimation->deposits()->delete();
            $payment_intimation->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to delete payment intimation: ' . $e->getMessage()], 500);
        }

        return response()->json(['success' => 'Payment Intimation has been deleted successfully']);
    }

    private function updateStatusOnly(Request $request, PaymentIntimation $payment_intimation)
    {
        $request->validate(['status' => 'required|in:' . implode(',', array_keys(PaymentIntimation::STATUSES))]);

        $oldStatus = $payment_intimation->status;
        $payment_intimation->update(['status' => $request->status]);

        if ($payment_intimation->status !== $oldStatus) {
            \App\Services\SaleNotificationService::sendPaymentIntimationStatusNotification($payment_intimation);
        }

        return response()->json(['success' => 'Payment Intimation has been updated successfully']);
    }

    private function onlyOwnRecords($user): bool
    {
        return $user && $user->user_type !== 'super-admin' && !canAccess('payment-intimation-status');
    }

    private function uploadAttachment($file): ?string
    {
        if (!$file) {
            return null;
        }

        $path = 'uploads/payment-intimations';
        $filename = uniqid(time() . '_') . '_' . $file->getClientOriginalName();
        $file->move(public_path($path), $filename);

        return $path . '/' . $filename;
    }

    public function getSaleOrders(Request $request)
    {
        abort_if(!canAccess('payment-intimation') && !auth()->user()->can('payment-intimation'), 403);
        $customer_id = $request->customer_id;
        $user = auth()->user();

        $query = SalesOrder::where('customer_id', $customer_id);

        // If not super-admin, show only Sale Orders created by this user
        if ($user && $user->user_type !== 'super-admin') {
            $query->where('created_by', $user->id);
        }

        $sale_orders = $query->select('id', 'reference_no')->get();

        $data = [];
        foreach ($sale_orders as $so) {
            $data[] = [
                'id' => $so->id,
                'text' => $so->reference_no,
            ];
        }

        return response()->json($data);
    }
}
