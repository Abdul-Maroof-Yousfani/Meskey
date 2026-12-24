<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsurancePolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');
        $amount = ['nullable', 'numeric', 'min:0', 'max:9999999999999999'];

        return [
            // Optional, set only when creating; one policy per request
            'insurance_request_id' => $this->isMethod('post') ? [
                'nullable',
                Rule::exists('insurance_requests', 'id')->where('company_id', $companyId),
                Rule::unique('insurance_policies', 'insurance_request_id'),
            ] : ['exclude'],
            'insurance_type_id' => ['required', Rule::exists('insurance_types', 'id')->where('company_id', $companyId)],
            'vendor_id' => ['required', Rule::exists('vendors', 'id')->where('company_id', $companyId)],
            'master_bank_id' => ['nullable', Rule::exists('master_banks', 'id')->where('company_id', $companyId)],
            'address' => ['nullable', 'string', 'max:1000'],
            'city_id' => ['nullable', Rule::exists('cities', 'id')],
            'ntn_no' => ['nullable', 'string', 'max:50'],
            'strn_no' => ['nullable', 'string', 'max:50'],
            'policy_no' => [
                'required', 'string', 'max:100',
                Rule::unique('insurance_policies', 'policy_no')
                    ->where('company_id', $companyId)
                    ->ignore($this->route('insurance_policy')),
            ],
            'cover_note_no' => ['nullable', 'string', 'max:100'],
            'issue_date' => ['required', 'date'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after:period_from'],
            'admin_surcharge' => $amount,
            'federal_insurance_fee' => $amount,
            'sales_tax' => $amount,
            'stamp_duty' => $amount,
            'other_charges' => $amount,
            'admin_surcharge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'federal_insurance_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sales_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'stamp_duty_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'other_charges_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'voucher_type' => ['required', Rule::in(array_keys(\App\Models\Finance\InsurancePolicy::VOUCHER_TYPES))],
            'payment_account_id' => ['required', Rule::exists('accounts', 'id')],
            'status' => ['required', Rule::in(['active', 'cancelled'])],
            'clauses' => ['nullable', 'string', 'max:20000'],
            'conditions' => ['nullable', 'string', 'max:20000'],
            'deductibles' => ['nullable', 'string', 'max:20000'],
            'description' => ['nullable', 'string', 'max:20000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.insurance_asset_id' => [
                'required', 'distinct',
                Rule::exists('insurance_assets', 'id')->where('company_id', $companyId),
            ],
            'items.*.sum_insured' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'items.*.rate' => ['required', 'numeric', 'min:0', 'max:100'],

            'installments' => ['required', 'array', 'min:1'],
            'installments.*.due_date' => ['required', 'date', 'distinct'],
            'installments.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
        ];
    }

    public function attributes(): array
    {
        $attrs = [];
        foreach (array_keys((array) $this->input('items', [])) as $i => $key) {
            $n = $i + 1;
            $attrs["items.$key.insurance_asset_id"] = "asset #$n";
            $attrs["items.$key.sum_insured"] = "asset #$n sum insured";
            $attrs["items.$key.rate"] = "asset #$n rate";
        }
        foreach (array_keys((array) $this->input('installments', [])) as $i => $key) {
            $n = $i + 1;
            $attrs["installments.$key.due_date"] = "installment #$n due date";
            $attrs["installments.$key.amount"] = "installment #$n amount";
        }
        return $attrs;
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one asset.',
            'items.min' => 'Add at least one asset.',
            'items.*.insurance_asset_id.distinct' => 'Same asset is added twice.',
            'period_to.after' => 'Period to must be after period from.',
            'insurance_request_id.unique' => 'Policy is already created from this request.',
            'installments.required' => 'Add at least one installment.',
            'installments.min' => 'Add at least one installment.',
            'installments.*.due_date.distinct' => 'Two installments have the same due date.',
            'payment_account_id.required' => 'Select the account the premium is paid from.',
        ];
    }
}
