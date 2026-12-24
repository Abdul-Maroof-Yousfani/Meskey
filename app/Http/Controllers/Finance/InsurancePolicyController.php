<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\InsurancePolicyRequest;
use App\Models\Acl\Company;
use App\Models\City;
use App\Models\Finance\InsuranceAsset;
use App\Models\Finance\InsurancePolicy;
use App\Models\Finance\InsurancePolicyInstallment;
use App\Models\Finance\InsurancePolicyItem;
use App\Models\Finance\InsuranceRequest;
use App\Models\Finance\InsuranceType;
use App\Models\Master\Account\Account;
use App\Models\Master\MasterBank;
use App\Models\Master\Vendor;
use App\Models\PaymentVoucher;
use App\Models\PaymentVoucherData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// Insurance > Policies: assets from Asset Setup are insured here
class InsurancePolicyController extends Controller
{
    public function index(Request $request)
    {
        $types = InsuranceType::where('company_id', $request->company_id)->orderBy('name')->get(['id', 'name']);
        return view('management.finance.insurance_policy.index', compact('types'));
    }

    public function getList(Request $request)
    {
        $today = now()->toDateString();
        $alertDate = now()->addDays(InsurancePolicy::EXPIRY_ALERT_DAYS)->toDateString();

        $policies = InsurancePolicy::with(['type', 'insurer', 'bank', 'renewal'])
            ->withCount('items')
            ->where('company_id', $request->company_id)
            ->when($request->filled('insurance_type_id'), fn ($q) => $q->where('insurance_type_id', $request->insurance_type_id))
            ->when($request->filled('cover'), function ($q) use ($request, $today, $alertDate) {
                match ($request->cover) {
                    'active' => $q->activeOn($today),
                    'expiring' => $q->activeOn($today)->whereDate('period_to', '<=', $alertDate),
                    'expired' => $q->where('status', 'active')->whereDate('period_to', '<', $today),
                    'cancelled' => $q->where('status', 'cancelled'),
                    default => null,
                };
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('policy_no', 'like', $term)
                    ->orWhere('cover_note_no', 'like', $term)
                    ->orWhereHas('insurer', fn ($vq) => $vq->where('name', 'like', $term)));
            })
            ->orderBy('period_to')
            ->paginate($request->input('per_page', 25));

        return view('management.finance.insurance_policy.getList', compact('policies'));
    }

    // Request is optional: picking one prefills the form
    public function create(Request $request)
    {
        $pendingRequests = InsuranceRequest::where('company_id', $request->company_id)
            ->doesntHave('policy')
            ->latest('id')
            ->get(['id', 'request_no', 'request_date']);

        if (!$request->filled('request_id')) {
            // Insured details default to the own company
            $company = Company::find($request->company_id);
            $draft = new InsurancePolicy([
                'address' => $company->address ?? null,
                'ntn_no' => $company->ntn ?? null,
                'strn_no' => $company->stn ?? null,
            ]);
            $draft->setRelation('items', collect());
            $draft->setRelation('installments', collect());

            return view('management.finance.insurance_policy.create',
                compact('pendingRequests') + $this->formOptions($request->company_id, $draft));
        }

        $insRequest = InsuranceRequest::with('items.asset')
            ->where('company_id', $request->company_id)
            ->doesntHave('policy')
            ->findOrFail($request->request_id);

        $from = $insRequest->period_from ?? now();
        // Renewal keeps the payment accounts of the old policy
        $previous = $insRequest->renewed_from_id ? InsurancePolicy::find($insRequest->renewed_from_id) : null;
        $draft = new InsurancePolicy([
            'voucher_type' => $previous->voucher_type ?? null,
            'payment_account_id' => $previous->payment_account_id ?? null,
            'insurance_type_id' => $insRequest->insurance_type_id,
            'vendor_id' => $insRequest->vendor_id,
            'master_bank_id' => $insRequest->master_bank_id,
            'address' => $insRequest->address,
            'city_id' => $insRequest->city_id,
            'ntn_no' => $insRequest->ntn_no,
            'strn_no' => $insRequest->strn_no,
            'issue_date' => now(),
            'period_from' => $from,
            'period_to' => $insRequest->period_to ?? $from->copy()->addYear()->subDay(),
            'status' => 'active',
        ]);
        $draft->setRelation('items', $insRequest->items->map(fn ($i) => new InsurancePolicyItem([
            'insurance_asset_id' => $i->insurance_asset_id,
            'market_value' => $i->asset->market_value,
            'sum_insured' => $i->sum_insured,
            'rate' => 0,
        ])));
        $draft->setRelation('installments', collect());

        return view('management.finance.insurance_policy.create',
            compact('insRequest', 'pendingRequests') + $this->formOptions($request->company_id, $draft));
    }

    public function store(InsurancePolicyRequest $request)
    {
        $policy = DB::transaction(function () use ($request) {
            $insRequest = $request->filled('insurance_request_id')
                ? InsuranceRequest::where('company_id', $request->company_id)->findOrFail($request->insurance_request_id)
                : null;
            $policy = InsurancePolicy::create($this->header($request) + [
                'company_id' => $request->company_id,
                'renewed_from_id' => $insRequest->renewed_from_id ?? null,
                'created_by' => auth()->user()->id,
            ]);
            $this->syncItems($policy, $request);
            $this->syncInstallments($policy, $request);

            return $policy;
        });

        return response()->json(['success' => 'Policy saved successfully.', 'data' => $policy], 201);
    }

    public function show(Request $request, $id)
    {
        $policy = InsurancePolicy::with(['type', 'insurer', 'bank', 'city', 'request', 'items.asset.location', 'installments.paymentVoucher', 'paymentAccount', 'expenseAccount', 'claims.asset', 'renewedFrom', 'renewal'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        return view('management.finance.insurance_policy.show', compact('policy'));
    }

    public function edit(Request $request, $id)
    {
        $policy = InsurancePolicy::with(['items.asset', 'installments.paymentVoucher', 'request'])->where('company_id', $request->company_id)->findOrFail($id);

        return view('management.finance.insurance_policy.edit',
            compact('policy') + $this->formOptions($request->company_id, $policy));
    }

    public function update(InsurancePolicyRequest $request, $id)
    {
        $policy = InsurancePolicy::where('company_id', $request->company_id)->findOrFail($id);

        DB::transaction(function () use ($policy, $request) {
            $policy->update($this->header($request, $policy));
            $this->syncItems($policy, $request);
            $this->syncInstallments($policy, $request);
        });

        return response()->json(['success' => 'Policy updated successfully.', 'data' => $policy], 200);
    }

    public function destroy(Request $request, $id)
    {
        $policy = InsurancePolicy::where('company_id', $request->company_id)->findOrFail($id);

        if ($policy->claims()->exists()) {
            return response()->json([
                'error' => 'Policy cannot be deleted.',
                'details' => 'Claims are logged against it. Cancel the policy instead.',
            ], 422);
        }

        $installments = $policy->installments()->with('paymentVoucher')->get();
        if ($installments->contains(fn ($i) => $i->isLocked())) {
            return response()->json([
                'error' => 'Policy cannot be deleted.',
                'details' => 'A payment voucher of its installments is already approved or rejected.',
            ], 422);
        }

        $file = $policy->attachment;
        DB::transaction(function () use ($policy, $installments) {
            $installments->each(fn ($i) => $this->deleteVoucher($i));
            $policy->delete(); // items are removed by cascade
        });
        if ($file) {
            Storage::disk('public')->delete($file);
        }

        return response()->json(['success' => 'Policy deleted successfully.'], 200);
    }

    private function header(InsurancePolicyRequest $request, ?InsurancePolicy $policy = null): array
    {
        $data = collect($request->validated())->except(['items', 'installments', 'attachment'])->all();
        foreach (array_keys(InsurancePolicy::CHARGES) as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        // Debit account comes from Insurance Companies setup, never from the form
        $insurer = Vendor::where('company_id', $request->company_id)->find($data['vendor_id']);
        if (!$insurer || !$insurer->is_insurance_company || !$insurer->expense_account_id) {
            throw ValidationException::withMessages([
                'vendor_id' => 'Set the expense account of this insurance company in Insurance > Setup > Insurance Companies.',
            ]);
        }
        if ((int) $insurer->expense_account_id === (int) $data['payment_account_id']) {
            throw ValidationException::withMessages([
                'payment_account_id' => 'Paid from account cannot be the expense account of the insurance company.',
            ]);
        }
        $data['expense_account_id'] = $insurer->expense_account_id;

        if ($file = $request->file('attachment')) {
            $data['attachment'] = $file->store('finance/insurance_policies', 'public');
            $data['attachment_name'] = $file->getClientOriginalName();
            if ($policy && $policy->attachment) {
                $old = $policy->attachment;
                DB::afterCommit(fn () => Storage::disk('public')->delete($old));
            }
        }

        return $data;
    }

    // Replace the asset lines and recalculate the totals
    private function syncItems(InsurancePolicy $policy, InsurancePolicyRequest $request): void
    {
        $rows = collect($request->input('items', []))->values();
        $assets = InsuranceAsset::where('company_id', $request->company_id)
            ->whereIn('id', $rows->pluck('insurance_asset_id'))
            ->get()
            ->keyBy('id');

        $this->guardOverlap($policy, $rows->pluck('insurance_asset_id')->all(), $assets);

        $old = $policy->items()->get()->keyBy('insurance_asset_id');
        $policy->items()->whereNotIn('insurance_asset_id', $rows->pluck('insurance_asset_id'))->delete();

        $sumInsured = 0;
        $gross = 0;
        foreach ($rows as $row) {
            $premium = round($row['sum_insured'] * $row['rate'] / 100, 2);
            $sumInsured += $row['sum_insured'];
            $gross += $premium;

            $policy->items()->updateOrCreate(['insurance_asset_id' => $row['insurance_asset_id']], [
                // Keep the value saved at first save; new lines take the current market value
                'market_value' => optional($old->get($row['insurance_asset_id']))->market_value
                    ?? $assets[$row['insurance_asset_id']]->market_value,
                'sum_insured' => $row['sum_insured'],
                'rate' => $row['rate'],
                'premium' => $premium,
            ]);
        }

        // A charge with a % is calculated on the gross premium
        $charges = [];
        foreach (array_keys(InsurancePolicy::CHARGES) as $field) {
            $rate = $policy->{$field . '_rate'};
            $charges[$field] = $rate !== null ? round($gross * $rate / 100, 2) : (float) $policy->$field;
        }

        $policy->update($charges + [
            'sum_insured' => $sumInsured,
            'gross_premium' => $gross,
            'net_premium' => $gross + array_sum($charges),
        ]);
    }

    // Premium payment plan: max 4 per policy year, total must equal the net premium
    private function syncInstallments(InsurancePolicy $policy, InsurancePolicyRequest $request): void
    {
        $rows = collect($request->input('installments', []))->values()->sortBy('due_date')->values();
        $max = InsurancePolicy::maxInstallments($policy->period_from, $policy->period_to);

        if ($rows->count() > $max) {
            throw ValidationException::withMessages([
                'installments' => "Maximum $max installments are allowed for this policy period (4 per year).",
            ]);
        }

        $total = round($rows->sum(fn ($r) => (float) $r['amount']), 2);
        if (abs($total - (float) $policy->net_premium) > 0.01) {
            throw ValidationException::withMessages([
                'installments' => 'Installments total (' . number_format($total, 2) . ') must be equal to net premium ('
                    . number_format($policy->net_premium, 2) . ').',
            ]);
        }

        $this->guardPaymentAccount($policy);

        $old = $policy->installments()->with('paymentVoucher')->get()->values();

        // Once a voucher is approved, its installment must stay the same
        foreach ($old as $i => $inst) {
            if (!$inst->isLocked()) {
                continue;
            }
            $row = $rows->get($i);
            if (!$row || $inst->due_date->toDateString() !== date('Y-m-d', strtotime($row['due_date']))
                || abs((float) $inst->amount - (float) $row['amount']) > 0.001) {
                throw ValidationException::withMessages([
                    'installments' => "Installment #{$inst->installment_no} cannot be changed: its payment voucher "
                        . "{$inst->paymentVoucher->unique_no} is already {$inst->paymentVoucher->am_approval_status}.",
                ]);
            }
        }

        foreach ($rows as $i => $row) {
            $inst = $old->get($i) ?? new InsurancePolicyInstallment(['insurance_policy_id' => $policy->id]);
            $inst->fill([
                'installment_no' => $i + 1,
                'due_date' => $row['due_date'],
                'amount' => $row['amount'],
            ])->save();

            $this->syncVoucher($policy, $inst, $rows->count());
        }

        foreach ($old->slice($rows->count()) as $inst) {
            $this->deleteVoucher($inst);
            $inst->delete();
        }
    }

    // Paid from account must be under Bank (1-1) or Cash (1-4), as on the payment voucher
    private function guardPaymentAccount(InsurancePolicy $policy): void
    {
        $parent = $policy->voucher_type === 'bank_payment_voucher' ? '1-1' : '1-4';
        $ok = Account::where('id', $policy->payment_account_id)
            ->whereHas('parent', fn ($q) => $q->where('hierarchy_path', $parent))
            ->exists();

        if (!$ok) {
            throw ValidationException::withMessages([
                'payment_account_id' => 'Paid from account must be a ' . ($parent === '1-1' ? 'bank' : 'cash') . ' account.',
            ]);
        }
    }

    // One pending direct payment voucher per installment, dated on its due date
    private function syncVoucher(InsurancePolicy $policy, InsurancePolicyInstallment $inst, int $count): void
    {
        $inst->load('paymentVoucher');
        if ($inst->isLocked()) {
            return;
        }

        $pv = $inst->paymentVoucher;
        $dueDate = $inst->due_date->toDateString();
        $prefix = $policy->voucher_type === 'bank_payment_voucher' ? 'BPV' : 'CPV';

        // Number follows the voucher type and date, so renumber when either changes
        if (!$pv || $pv->voucher_type !== $policy->voucher_type || $pv->pv_date->toDateString() !== $dueDate) {
            $uniqueNo = generateUniqueNumberByDate('payment_vouchers', $prefix . '-' . $inst->due_date->format('m-d-Y') . '-', null, 'unique_no', false);
        }

        $remarks = sprintf('Insurance premium installment %d of %d - Policy # %s%s',
            $inst->installment_no, $count, $policy->policy_no,
            $policy->insurer ? ' - ' . $policy->insurer->name : '');

        $header = [
            'pv_date' => $dueDate,
            'voucher_type' => $policy->voucher_type,
            'account_id' => $policy->payment_account_id,
            'ref_bill_no' => $policy->policy_no,
            'bill_date' => $policy->issue_date,
            'module_type' => 'insurance_installment',
            'module_id' => $inst->id,
            'remarks' => $remarks,
            'total_amount' => $inst->amount,
            'is_direct' => 1,
        ] + (isset($uniqueNo) ? ['unique_no' => $uniqueNo] : []);

        if ($pv) {
            $pv->update($header);
            $pv->paymentVoucherData()->delete();
        } else {
            $pv = PaymentVoucher::create($header);
            $inst->update(['payment_voucher_id' => $pv->id]);
        }

        PaymentVoucherData::create([
            'payment_voucher_id' => $pv->id,
            'account_id' => $policy->expense_account_id,
            'amount' => $inst->amount,
            'tax_amount' => 0,
            'net_amount' => $inst->amount,
            'description' => $remarks,
            'reference_type' => 'insurance_installment',
            'reference_id' => $inst->id,
        ]);
    }

    // Only pending vouchers reach here
    private function deleteVoucher(InsurancePolicyInstallment $inst): void
    {
        if ($pv = $inst->paymentVoucher) {
            $pv->paymentVoucherData()->delete();
            $pv->delete();
        }
    }

    // Same asset cannot be under two active policies of the same type for the same days
    private function guardOverlap(InsurancePolicy $policy, array $assetIds, $assets): void
    {
        if ($policy->status !== 'active') {
            return;
        }

        $clash = InsurancePolicyItem::with('policy')
            ->whereIn('insurance_asset_id', $assetIds)
            ->whereHas('policy', fn ($q) => $q->where('id', '!=', $policy->id)
                ->where('company_id', $policy->company_id)
                ->where('insurance_type_id', $policy->insurance_type_id)
                ->where('status', 'active')
                ->whereDate('period_from', '<=', $policy->period_to)
                ->whereDate('period_to', '>=', $policy->period_from))
            ->first();

        if ($clash) {
            throw ValidationException::withMessages([
                'items' => sprintf('%s is already insured under Policy # %s (%s to %s).',
                    $assets[$clash->insurance_asset_id]->name,
                    $clash->policy->policy_no,
                    $clash->policy->period_from->format('d-m-Y'),
                    $clash->policy->period_to->format('d-m-Y')),
            ]);
        }
    }

    private function formOptions($companyId, ?InsurancePolicy $policy = null): array
    {
        $savedAssetIds = $policy ? $policy->items->pluck('insurance_asset_id') : collect();

        return [
            'policy' => $policy,
            'types' => InsuranceType::where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $policy->insurance_type_id ?? 0))
                ->orderBy('name')->get(['id', 'name']),
            'insurers' => Vendor::with('expenseAccount:id,name,hierarchy_path')
                ->where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $policy->vendor_id ?? 0))
                ->orderBy('name')->get(['id', 'name', 'is_insurance_company', 'expense_account_id']),
            'banks' => MasterBank::where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $policy->master_bank_id ?? 0))
                ->orderBy('name')->get(['id', 'name', 'short_name']),
            'cities' => City::orderBy('name')->get(['id', 'name']),
            // Bank (1-1) and cash (1-4) accounts, as on the payment voucher
            'paymentAccounts' => Account::with('parent:id,hierarchy_path')
                ->whereHas('parent', fn ($q) => $q->whereIn('hierarchy_path', ['1-1', '1-4']))
                ->orderBy('name')->get(['id', 'name', 'unique_no', 'parent_id']),
            'assets' => InsuranceAsset::with('location')
                ->where('company_id', $companyId)
                ->where(fn ($q) => $q->where('status', 'active')->orWhereIn('id', $savedAssetIds))
                ->orderBy('asset_code')
                ->get(),
        ];
    }
}
