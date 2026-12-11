<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\Export\Bank;
use App\Models\Export\ExportFormE;
use App\Models\Master\Customer;
use App\Models\Sales\PaymentIntimation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Export Payment Intimation: Sales wali jaisi (same tables), type = export, Sale Order ki jagah
 * Form-E (multiple) ke against. Sales aur Export ki permissions alag hain - ek doosre ki nahi dekhte.
 */
class PaymentIntimationController extends Controller
{
    private const TYPE = PaymentIntimation::TYPE_EXPORT;

    private function permission(string $action): string
    {
        return PaymentIntimation::permissionFor($action, self::TYPE);
    }

    /** Sirf export type ki intimation (Sales wali yahan se nahi khulti) */
    private function query()
    {
        return PaymentIntimation::ofType(self::TYPE);
    }

    public function index()
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        return view('management.export.payment-intimation.index');
    }

    public function getList(Request $request)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $perPage = $request->get('per_page', 25);
        $search = $request->search;

        $query = $this->query()->with(['customer', 'formEs.exportOrder.currency', 'deposits.bank', 'bank_relation'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('formEs', function ($sub) use ($search) {
                    $sub->where('form_e_no', 'like', "%{$search}%");
                })
                ->orWhere('payment_deposit', 'like', "%{$search}%")
                ->orWhere('bank', 'like', "%{$search}%");
            });
        }

        $payment_intimations = $query->paginate($perPage);

        return view('management.export.payment-intimation.getList', compact('payment_intimations'));
    }

    public function create()
    {
        abort_unless(canAccess($this->permission('manage')), 403, 'You do not have permission to manage payment intimations.');

        $customers = $this->buyersWithFormE();
        $banks = Bank::where('status', 'active')->get();

        return view('management.export.payment-intimation.create', compact('customers', 'banks'));
    }

    public function store(Request $request)
    {
        abort_unless(canAccess($this->permission('manage')), 403, 'You do not have permission to manage payment intimations.');
        $this->validateForm($request);

        if ($error = $this->formEError($request)) {
            return response()->json(['error' => $error], 422);
        }

        [$deposits, $error] = $this->parseDeposits($request);
        if ($error) {
            return response()->json(['error' => $error], 422);
        }

        $payload = [
            'type' => self::TYPE,
            'customer_id' => $request->customer_id,
            'sale_order_id' => null,
            'status' => 'pending',
            'created_by' => auth()->user()->id ?? null,
            'company_id' => auth()->user()->company_id ?? null,
            'payment_deposit' => $deposits['total'],
            'bank' => json_encode($deposits['bank_names']),
            'bank_id' => $deposits['bank_ids'][0] ?? null,
        ];

        DB::beginTransaction();
        try {
            $payment_intimation = PaymentIntimation::create($payload);
            $payment_intimation->formEs()->sync($this->formEIds($request));

            foreach ($deposits['rows'] as $dep) {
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

        \App\Services\SaleNotificationService::sendPaymentIntimationNotification($payment_intimation);

        return response()->json(['success' => 'Payment Intimation has been created successfully']);
    }

    public function edit($id)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $payment_intimation = $this->query()->with(['formEs.exportOrder.currency', 'deposits.bank'])->findOrFail($id);
        abort_unless($payment_intimation->canBeManaged() || $payment_intimation->canChangeStatus(), 403, 'Only the user who created this payment intimation can edit it.');

        $customers = $this->buyersWithFormE($payment_intimation->customer_id);
        $formEs = $this->formEOptions($payment_intimation->customer_id);
        $banks = Bank::where('status', 'active')->get();

        return view('management.export.payment-intimation.edit', compact('payment_intimation', 'customers', 'formEs', 'banks'));
    }

    public function show($id)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $payment_intimation = $this->query()->with(['customer', 'formEs.exportOrder.currency', 'deposits.bank', 'bank_relation'])->findOrFail($id);

        return view('management.export.payment-intimation.show', compact('payment_intimation'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $payment_intimation = $this->query()->findOrFail($id);
        $canChangeStatus = $payment_intimation->canChangeStatus();

        if ($payment_intimation->status === 'verified') {
            return response()->json(['error' => 'This payment intimation is verified and can no longer be edited.'], 422);
        }

        // Only its creator (or super-admin) can edit it. Anyone else with the status permission can change nothing but the status.
        if (!$payment_intimation->canBeManaged()) {
            abort_unless($canChangeStatus, 403, 'Only the user who created this payment intimation can edit it.');
            return $this->updateStatusOnly($request, $payment_intimation);
        }

        $this->validateForm($request, $canChangeStatus);

        if ($error = $this->formEError($request)) {
            return response()->json(['error' => $error], 422);
        }

        [$deposits, $error] = $this->parseDeposits($request);
        if ($error) {
            return response()->json(['error' => $error], 422);
        }

        $payload = [
            'customer_id' => $request->customer_id,
            'payment_deposit' => $deposits['total'],
            'bank' => json_encode($deposits['bank_names']),
            'bank_id' => $deposits['bank_ids'][0] ?? null,
        ];
        // Without the permission the status stays as it is, even if it is sent in the request
        if ($canChangeStatus) {
            $payload['status'] = $request->status;
        }

        DB::beginTransaction();
        try {
            $oldStatus = $payment_intimation->status;
            $payment_intimation->update($payload);
            $payment_intimation->formEs()->sync($this->formEIds($request));

            // Re-sync deposits, a row keeps its attachment unless a new one is uploaded
            $oldAttachments = $payment_intimation->deposits()->pluck('attachment', 'id');
            $payment_intimation->deposits()->delete();
            foreach ($deposits['rows'] as $dep) {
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
        abort_unless(canAccess($this->permission('manage')), 403, 'You do not have permission to manage payment intimations.');
        $payment_intimation = $this->query()->findOrFail($id);
        abort_unless($payment_intimation->canBeManaged(), 403, 'Only the user who created this payment intimation can delete it.');

        DB::beginTransaction();
        try {
            $payment_intimation->formEs()->detach();
            $payment_intimation->deposits()->delete();
            $payment_intimation->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to delete payment intimation: ' . $e->getMessage()], 500);
        }

        return response()->json(['success' => 'Payment Intimation has been deleted successfully']);
    }

    /** Buyer select karne par us ke Form-E (multi-select ke liye) */
    public function getFormEs(Request $request)
    {
        abort_unless(canAccess($this->permission('manage')), 403);

        return response()->json($this->formEOptions($request->customer_id));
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

    private function validateForm(Request $request, bool $statusRequired = false): void
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'form_e_ids' => 'required|array|min:1',
            'form_e_ids.*' => 'integer|exists:export_form_es,id',
            'status' => ($statusRequired ? 'required' : 'nullable') . '|in:' . implode(',', array_keys(PaymentIntimation::STATUSES)),
            'deposits.*.attachment' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt',
        ], [
            'customer_id.required' => 'Please select the Buyer.',
            'form_e_ids.required' => 'Please select at least one Form-E.',
            'form_e_ids.min' => 'Please select at least one Form-E.',
        ]);
    }

    private function formEIds(Request $request): array
    {
        return collect($request->input('form_e_ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
    }

    /** Saare selected Form-E isi Buyer ke hon, aur sab ki currency (Export Order wali) ek hi ho */
    private function formEError(Request $request): ?string
    {
        $formEs = ExportFormE::with('exportOrder.currency')->whereIn('id', $this->formEIds($request))->get();

        $otherBuyer = $formEs->filter(fn ($formE) => (int) $formE->buyer_id !== (int) $request->customer_id);
        if ($otherBuyer->isNotEmpty()) {
            return 'Form-E ' . $otherBuyer->pluck('form_e_no')->filter()->implode(', ') . ' does not belong to the selected Buyer.';
        }

        $currencies = $formEs->map(fn ($formE) => $this->currencyCode($formE->exportOrder?->currency))->unique()->values();
        if ($currencies->count() > 1) {
            return 'Selected Form-E have different currencies (' . $currencies->map(fn ($code) => $code ?: 'No currency')->implode(', ')
                . '). Please select Form-E of one currency.';
        }

        return null;
    }

    private function currencyCode($currency): ?string
    {
        return $currency ? ($currency->currency_code ?: $currency->currency_name) : null;
    }

    /** Sirf wo buyers jin ka Form-E bana hua hai (edit me saved buyer bhi) */
    private function buyersWithFormE($keepCustomerId = null)
    {
        $buyerIds = ExportFormE::whereNotNull('buyer_id')->distinct()->pluck('buyer_id');
        if ($keepCustomerId) {
            $buyerIds->push((int) $keepCustomerId);
        }

        return Customer::whereIn('id', $buyerIds->unique())->orderBy('name')->get();
    }

    /**
     * Payment kis bank me aayegi: Form-E ke Export Order ka Beneficiary Bank,
     * jab wo hamara (shipper) bank ho - wahi Bank master ka record hai.
     */
    public static function formEBankId(ExportFormE $formE): ?int
    {
        $exportOrder = $formE->exportOrder;

        return $exportOrder && $exportOrder->customer_bank_type === 'shipper' && $exportOrder->customer_bank_id
            ? (int) $exportOrder->customer_bank_id
            : null;
    }

    /** Buyer ke saare Form-E: [id, text, currency, bank_id] */
    private function formEOptions($customerId): array
    {
        if (!$customerId) {
            return [];
        }

        return ExportFormE::with('exportOrder.currency')
            ->where('buyer_id', $customerId)
            ->latest('id')
            ->get()
            ->map(fn ($formE) => [
                'id' => $formE->id,
                'currency' => $this->currencyCode($formE->exportOrder?->currency),
                'bank_id' => self::formEBankId($formE),
                'text' => collect([
                    $formE->form_e_no ?: ('Form-E #' . $formE->id),
                    $formE->form_e_date ? date('d-m-Y', strtotime($formE->form_e_date)) : null,
                    $formE->exportOrder?->voucher_no,
                    $this->currencyCode($formE->exportOrder?->currency),
                ])->filter()->implode(' | '),
            ])
            ->values()
            ->all();
    }

    /**
     * Deposits (bank, amount, attachment) - Sales wali jaisi.
     * Returns [['rows', 'total', 'bank_ids', 'bank_names'], error]
     */
    private function parseDeposits(Request $request): array
    {
        $depositsInput = is_array($request->deposits) ? $request->deposits : [];
        if (empty($depositsInput)) {
            return [null, 'At least one Bank and Payment Deposit entry is required.'];
        }

        $total = 0;
        $bankIds = [];
        $rows = [];
        foreach ($depositsInput as $key => $item) {
            if (empty($item['bank_id'])) {
                return [null, 'Please select a bank for all deposit rows.'];
            }
            if (!isset($item['payment_deposit']) || !is_numeric($item['payment_deposit']) || (float) $item['payment_deposit'] < 0) {
                return [null, 'Please enter a valid deposit amount for all rows.'];
            }
            $amount = (float) $item['payment_deposit'];
            $total += $amount;
            $bankIds[] = $item['bank_id'];
            $rows[] = [
                'id' => $item['id'] ?? null,
                'file' => $request->file("deposits.$key.attachment"),
                'bank_id' => $item['bank_id'],
                'payment_deposit' => $amount,
            ];
        }

        // Bank names, parent table me JSON (Sales jaisa)
        $banks = Bank::whereIn('id', array_unique($bankIds))->get();
        $bankNames = [];
        foreach ($bankIds as $bankId) {
            $bank = $banks->firstWhere('id', $bankId);
            if ($bank) {
                $bankNames[] = $bank->bank_name;
            }
        }

        return [['rows' => $rows, 'total' => $total, 'bank_ids' => $bankIds, 'bank_names' => $bankNames], null];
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
}
