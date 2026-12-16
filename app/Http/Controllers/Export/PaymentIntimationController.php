<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\Export\Bank;
use App\Models\Export\ExportFormE;
use App\Models\Master\Customer;
use App\Models\Sales\PaymentIntimation;
use App\Models\Sales\PaymentIntimationDeposit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Export Payment Intimation: Sales wali jaisi (same tables), type = export, Sale Order ki jagah
 * Form-E ke against. Har deposit row (Form-E, Bank, Amount, Attachment) ek Form-E ki hai.
 * Ek Form-E pe kul payment us ke amount (qty x rate) se zyada nahi ho sakti.
 * Sales aur Export ki permissions alag hain - ek doosre ki nahi dekhte.
 */
class PaymentIntimationController extends Controller
{
    private const TYPE = PaymentIntimation::TYPE_EXPORT;

    /**
     * In status wali intimation Form-E ka amount use karti hai:
     * pending = payment abhi nahi aai, not_verified = payment aa gai verify nahi hui, verified = payment receive confirm.
     * Sirf rejected nahi ginti - us ki jagah dobara intimation ban sakti hai.
     */
    private const COUNTED_STATUSES = ['pending', 'not_verified', 'verified'];

    /** Form-E dropdown ka "Other" option: payment kisi Form-E ke against nahi (deposit ka export_form_e_id null) */
    public const OTHER_FORM_E = 'other';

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

        $query = $this->query()->with(['customer', 'formEs.exportOrder.currency', 'deposits.bank', 'deposits.currency', 'bank_relation'])->latest();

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

        [$deposits, $error] = $this->parseDeposits($request);
        if ($error) {
            return response()->json(['error' => $error], 422);
        }

        if ($error = $this->formEError($request, $deposits['form_e_ids'])) {
            return response()->json(['error' => $error], 422);
        }

        if ($error = $this->otherCurrencyError($deposits)) {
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
            // Form-E lock karke check: do log ek saath save karein to bhi amount se zyada na bane
            if ($error = $this->amountError($deposits['rows'])) {
                DB::rollBack();
                return response()->json(['error' => $error], 422);
            }

            $payment_intimation = PaymentIntimation::create($payload);
            $payment_intimation->formEs()->sync($deposits['form_e_ids']);

            foreach ($deposits['rows'] as $dep) {
                $payment_intimation->deposits()->create([
                    'export_form_e_id' => $dep['form_e_id'],
                    'currency_id' => $dep['currency_id'],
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
        $payment_intimation = $this->query()->with(['formEs.exportOrder.currency', 'deposits.bank', 'deposits.currency', 'deposits.formE'])->findOrFail($id);
        abort_unless($payment_intimation->canBeManaged() || $payment_intimation->canChangeStatus(), 403, 'Only the user who created this payment intimation can edit it.');

        $customers = $this->buyersWithFormE($payment_intimation->customer_id);
        // Saved Form-E (rows wale bhi) list me hon, chahe ab buyer ke na hon
        $savedFormEIds = $payment_intimation->deposits->pluck('export_form_e_id')
            ->merge($payment_intimation->formEs->pluck('id'))
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $formEs = $this->formEOptions($payment_intimation->customer_id, $payment_intimation->id, $savedFormEIds);
        $banks = Bank::where('status', 'active')->get();

        return view('management.export.payment-intimation.edit', compact('payment_intimation', 'customers', 'formEs', 'banks'));
    }

    public function show($id)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $payment_intimation = $this->query()->with([
            'customer', 'formEs.exportOrder.currency', 'formEs.exportOrder.packingItems',
            'deposits.bank', 'deposits.currency', 'deposits.formE', 'bank_relation',
        ])->findOrFail($id);

        // Har Form-E: amount, ab tak kitni intimation (saari, ye bhi), remaining
        $intimated = $this->intimatedAmounts($payment_intimation->formEs->pluck('id')->all());
        $formESummary = $payment_intimation->formEs
            ->mapWithKeys(fn ($formE) => [$formE->id => $this->formEAmounts($formE, (float) ($intimated[$formE->id] ?? 0))])
            ->all();

        return view('management.export.payment-intimation.show', compact('payment_intimation', 'formESummary'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $payment_intimation = $this->query()->findOrFail($id);

        if ($payment_intimation->status === 'verified') {
            return response()->json(['error' => 'This payment intimation is verified and can no longer be edited.'], 422);
        }

        // Only its creator (or super-admin) can edit it. Status save se nahi badalta - status buttons (changeStatus) se.
        abort_unless($payment_intimation->canBeManaged(), 403, 'Only the user who created this payment intimation can edit it.');

        $this->validateForm($request);

        [$deposits, $error] = $this->parseDeposits($request);
        if ($error) {
            return response()->json(['error' => $error], 422);
        }

        if ($error = $this->formEError($request, $deposits['form_e_ids'])) {
            return response()->json(['error' => $error], 422);
        }

        if ($error = $this->otherCurrencyError($deposits)) {
            return response()->json(['error' => $error], 422);
        }

        $payload = [
            'customer_id' => $request->customer_id,
            'payment_deposit' => $deposits['total'],
            'bank' => json_encode($deposits['bank_names']),
            'bank_id' => $deposits['bank_ids'][0] ?? null,
        ];

        DB::beginTransaction();
        try {
            // Rejected intimation amount use nahi karti, us pe check nahi
            if ($this->countsAgainstFormE($payment_intimation->status) && ($error = $this->amountError($deposits['rows'], $payment_intimation->id))) {
                DB::rollBack();
                return response()->json(['error' => $error], 422);
            }

            $payment_intimation->update($payload);
            $payment_intimation->formEs()->sync($deposits['form_e_ids']);

            // Re-sync deposits, a row keeps its attachment unless a new one is uploaded
            $oldAttachments = $payment_intimation->deposits()->pluck('attachment', 'id');
            $payment_intimation->deposits()->delete();
            foreach ($deposits['rows'] as $dep) {
                $payment_intimation->deposits()->create([
                    'export_form_e_id' => $dep['form_e_id'],
                    'currency_id' => $dep['currency_id'],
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

    /** Buyer select karne par us ke Form-E (har row ke Form-E select ke liye), amount / remaining ke saath */
    public function getFormEs(Request $request)
    {
        abort_unless(canAccess($this->permission('manage')), 403);

        // Edit me buyer badla: isi intimation ki apni amount remaining me wapis ginni hai
        $excludeId = $request->filled('exclude_id') ? (int) $request->exclude_id : null;

        return response()->json($this->formEOptions($request->customer_id, $excludeId));
    }

    /**
     * Status buttons (edit page): confirm ke baad sirf status badalta hai, form save nahi hota.
     * Verified final hai - us ke baad status nahi badalta.
     */
    public function changeStatus(Request $request, $id)
    {
        abort_unless(PaymentIntimation::canBeViewed(self::TYPE), 403);
        $payment_intimation = $this->query()->findOrFail($id);
        abort_unless($payment_intimation->canChangeStatus(), 403, 'You do not have permission to change the status.');

        $request->validate(['status' => 'required|in:' . implode(',', array_keys(PaymentIntimation::STATUSES))]);

        $oldStatus = $payment_intimation->status ?: 'pending';

        if ($oldStatus === 'verified') {
            return response()->json(['error' => 'This payment intimation is verified, its status can no longer be changed.'], 422);
        }
        if ($oldStatus === $request->status) {
            return response()->json(['error' => 'Status is already ' . $payment_intimation->status_label . '.'], 422);
        }

        DB::beginTransaction();
        try {
            // Rejected se wapis pending / not verified / verified: Form-E ka amount phir se check
            // (beech me us Form-E pe nayi intimation ban chuki ho sakti hai)
            if (!$this->countsAgainstFormE($oldStatus) && $this->countsAgainstFormE($request->status)) {
                $rows = $payment_intimation->deposits()->get()
                    ->map(fn ($dep) => ['form_e_id' => (int) $dep->export_form_e_id, 'payment_deposit' => (float) $dep->payment_deposit])
                    ->filter(fn ($row) => $row['form_e_id'] > 0)
                    ->values()->all();

                if ($error = $this->amountError($rows, $payment_intimation->id)) {
                    DB::rollBack();
                    return response()->json(['error' => $error], 422);
                }
            }

            $payment_intimation->update(['status' => $request->status]);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update payment intimation: ' . $e->getMessage()], 500);
        }

        \App\Services\SaleNotificationService::sendPaymentIntimationStatusNotification($payment_intimation);

        return response()->json([
            'success' => 'Status changed to ' . $payment_intimation->status_label . '.',
            'status' => $payment_intimation->status,
            'status_label' => $payment_intimation->status_label,
        ]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'deposits' => 'required|array|min:1',
            // Form-E id, ya "other" (payment kisi Form-E ke against nahi)
            'deposits.*.form_e_id' => ['required', function ($attribute, $value, $fail) {
                if ($value === self::OTHER_FORM_E) {
                    return;
                }
                if (!ctype_digit((string) $value) || !ExportFormE::whereKey((int) $value)->exists()) {
                    $fail('Selected Form-E was not found.');
                }
            }],
            'deposits.*.attachment' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt',
            // Other row ki currency (Form-E row ki currency Export Order se aati hai)
            'deposits.*.currency_id' => 'nullable|integer|exists:currencies,id',
        ], [
            'customer_id.required' => 'Please select the Buyer.',
            'deposits.required' => 'At least one Form-E, Bank and Payment Deposit row is required.',
            'deposits.*.form_e_id.required' => 'Please select the Form-E (or Other) in every row.',
        ]);
    }

    private function countsAgainstFormE(?string $status): bool
    {
        return in_array($status ?: 'pending', self::COUNTED_STATUSES, true);
    }

    /** Saare selected Form-E isi Buyer ke hon, aur sab ki currency (Export Order wali) ek hi ho */
    private function formEError(Request $request, array $formEIds): ?string
    {
        $formEs = ExportFormE::with('exportOrder.currency')->whereIn('id', $formEIds)->get();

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

    /**
     * Other rows (no Form-E) need a currency. When the intimation also has a Form-E row, every Other row
     * takes that Form-E's currency (Export Order); otherwise the Other rows must all have one currency.
     */
    private function otherCurrencyError(array &$deposits): ?string
    {
        $otherKeys = array_keys(array_filter($deposits['rows'], fn ($row) => !$row['form_e_id']));
        if (!$otherKeys) {
            return null;
        }

        $formECurrencyId = null;
        if ($deposits['form_e_ids']) {
            $formECurrencyId = ExportFormE::with('exportOrder:id,currency_id')
                ->whereIn('id', $deposits['form_e_ids'])->get()
                ->map(fn ($formE) => $formE->exportOrder?->currency_id)
                ->filter()->first();
        }

        foreach ($otherKeys as $key) {
            if ($formECurrencyId) {
                $deposits['rows'][$key]['currency_id'] = (int) $formECurrencyId;
            } elseif (!$deposits['rows'][$key]['currency_id']) {
                return 'Please select the currency for the Other row.';
            }
        }

        $currencyIds = collect($deposits['rows'])->only($otherKeys)->pluck('currency_id')->unique();
        if ($currencyIds->count() > 1) {
            return 'Other rows have different currencies. Please use one currency in this payment intimation.';
        }

        return null;
    }

    /** Active currencies of the current company for the Other row (plus saved ones, for edit). */
    public static function currencyOptions(array $keepIds = [])
    {
        return \App\Models\Export\Currency::query()
            ->where(function ($q) use ($keepIds) {
                $q->where('status', 'active')
                    ->when(getCurrentCompany(), fn ($q, $company) => $q->where('company_id', $company->id));
                if ($keepIds) {
                    $q->orWhereIn('id', $keepIds);
                }
            })
            ->orderBy('currency_name')
            ->get(['id', 'currency_name', 'currency_code']);
    }

    /**
     * Har Form-E pe: pehle ki intimation (is ke ilawa) + is form ki rows <= Form-E amount (qty x rate).
     * Transaction ke andar call karein: Form-E rows lock hoti hain.
     * $rows = [['form_e_id', 'payment_deposit'], ...]
     */
    private function amountError(array $rows, ?int $excludeId = null): ?string
    {
        $entered = [];
        foreach ($rows as $row) {
            if (empty($row['form_e_id'])) {
                continue; // Other: Form-E limit nahi
            }
            $entered[$row['form_e_id']] = ($entered[$row['form_e_id']] ?? 0) + (float) $row['payment_deposit'];
        }
        if (empty($entered)) {
            return null;
        }

        $formEs = ExportFormE::with(['exportOrder.currency', 'exportOrder.packingItems'])
            ->whereIn('id', array_keys($entered))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $intimated = $this->intimatedAmounts(array_keys($entered), $excludeId);

        $errors = [];
        foreach ($entered as $formEId => $amount) {
            $formE = $formEs->get($formEId);
            if (!$formE) {
                continue;
            }

            $info = $this->formEAmounts($formE, (float) ($intimated[$formEId] ?? 0));
            $name = $formE->form_e_no ?: ('Form-E #' . $formE->id);
            $currency = $this->currencyCode($formE->exportOrder?->currency) ?? '';

            if ($info['total_amount'] <= 0) {
                $errors[] = "{$name}: amount could not be calculated (no rate on the Export Order packing items).";
                continue;
            }

            if (round($amount, 2) > round($info['remaining'], 2) + 0.009) {
                $errors[] = "{$name}: total amount " . $this->money($info['total_amount'], $currency)
                    . ', already intimated ' . $this->money($info['intimated'], $currency)
                    . ', remaining ' . $this->money($info['remaining'], $currency)
                    . '. You entered ' . $this->money($amount, $currency) . '.';
            }
        }

        return $errors ? 'Payment cannot exceed the Form-E amount. ' . implode(' ', $errors) : null;
    }

    /**
     * Form-E wise ab tak ki payment intimation (export type, sirf counted status).
     * $excludeId: edit ho rahi intimation (us ki purani amount nahi ginni).
     * @return array [form_e_id => amount]
     */
    private function intimatedAmounts(array $formEIds, ?int $excludeId = null): array
    {
        if (empty($formEIds)) {
            return [];
        }

        return PaymentIntimationDeposit::query()
            ->join('payment_intimations as pi', 'pi.id', '=', 'payment_intimation_deposits.payment_intimation_id')
            ->where('pi.type', self::TYPE)
            ->where(function ($q) {
                $q->whereIn('pi.status', self::COUNTED_STATUSES)->orWhereNull('pi.status');
            })
            ->whereIn('payment_intimation_deposits.export_form_e_id', $formEIds)
            ->when($excludeId, fn ($q) => $q->where('pi.id', '!=', $excludeId))
            ->groupBy('payment_intimation_deposits.export_form_e_id')
            ->selectRaw('payment_intimation_deposits.export_form_e_id as form_e_id, SUM(payment_intimation_deposits.payment_deposit) as total')
            ->pluck('total', 'form_e_id')
            ->map(fn ($total) => (float) $total)
            ->all();
    }

    /** ['qty', 'rate', 'total_amount', 'intimated', 'remaining'] - exportOrder.packingItems loaded */
    private function formEAmounts(ExportFormE $formE, float $intimated): array
    {
        $total = $formE->total_amount;

        return [
            'qty' => round((float) $formE->input_quantity, 2),
            'rate' => $formE->rate,
            'total_amount' => $total,
            'intimated' => round($intimated, 2),
            'remaining' => round(max(0, $total - $intimated), 2),
        ];
    }

    private function money(float $amount, string $currency = ''): string
    {
        return trim(number_format($amount, 2) . ' ' . $currency);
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

    /**
     * Buyer ke saare Form-E: [id, text, currency, bank_id, qty, rate, total_amount, intimated, remaining]
     * $excludeId: edit ho rahi intimation. $keepIds: saved Form-E jo ab buyer ki list me na hon wo bhi.
     */
    private function formEOptions($customerId, ?int $excludeId = null, array $keepIds = []): array
    {
        if (!$customerId && empty($keepIds)) {
            return [];
        }

        $formEs = ExportFormE::with(['exportOrder.currency', 'exportOrder.packingItems'])
            ->where(function ($q) use ($customerId, $keepIds) {
                $q->where('buyer_id', $customerId ?: 0);
                if ($keepIds) {
                    $q->orWhereIn('id', $keepIds);
                }
            })
            ->latest('id')
            ->get();

        $intimated = $this->intimatedAmounts($formEs->pluck('id')->all(), $excludeId);

        return $formEs->map(fn ($formE) => [
                'id' => $formE->id,
                'currency' => $this->currencyCode($formE->exportOrder?->currency),
                'currency_id' => $formE->exportOrder?->currency_id,
                'bank_id' => self::formEBankId($formE),
                'text' => collect([
                    $formE->form_e_no ?: ('Form-E #' . $formE->id),
                    $formE->form_e_date ? date('d-m-Y', strtotime($formE->form_e_date)) : null,
                    $formE->exportOrder?->voucher_no,
                    $this->currencyCode($formE->exportOrder?->currency),
                ])->filter()->implode(' | '),
            ] + $this->formEAmounts($formE, (float) ($intimated[$formE->id] ?? 0)))
            ->values()
            ->all();
    }

    /**
     * Deposit rows (Form-E, bank, amount, attachment).
     * Returns [['rows', 'total', 'bank_ids', 'bank_names', 'form_e_ids'], error]
     */
    private function parseDeposits(Request $request): array
    {
        $depositsInput = is_array($request->deposits) ? $request->deposits : [];
        if (empty($depositsInput)) {
            return [null, 'At least one Form-E, Bank and Payment Deposit row is required.'];
        }

        $total = 0;
        $bankIds = [];
        $formEIds = [];
        $rows = [];
        foreach ($depositsInput as $key => $item) {
            if (empty($item['form_e_id'])) {
                return [null, 'Please select the Form-E (or Other) in every row.'];
            }
            // Other: Form-E nahi (export_form_e_id null), us pe Form-E amount limit nahi
            $formEId = $item['form_e_id'] === self::OTHER_FORM_E ? null : (int) $item['form_e_id'];
            if (empty($item['bank_id'])) {
                return [null, 'Please select a bank for all deposit rows.'];
            }
            if (!isset($item['payment_deposit']) || !is_numeric($item['payment_deposit']) || (float) $item['payment_deposit'] <= 0) {
                return [null, 'Please enter a valid deposit amount (greater than 0) for all rows.'];
            }
            $amount = round((float) $item['payment_deposit'], 2);
            $total += $amount;
            $bankIds[] = $item['bank_id'];
            if ($formEId) {
                $formEIds[] = $formEId;
            }
            $rows[] = [
                'id' => $item['id'] ?? null,
                'file' => $request->file("deposits.$key.attachment"),
                'form_e_id' => $formEId,
                // Sirf Other row ki; otherCurrencyError() Form-E wali currency laga deta hai
                'currency_id' => $formEId ? null : ((int) ($item['currency_id'] ?? 0) ?: null),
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

        return [[
            'rows' => $rows,
            'total' => round($total, 2),
            'bank_ids' => $bankIds,
            'bank_names' => $bankNames,
            'form_e_ids' => array_values(array_unique($formEIds)),
        ], null];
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
