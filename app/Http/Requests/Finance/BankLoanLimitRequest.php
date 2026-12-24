<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\InsuranceAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankLoanLimitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');

        return [
            'master_bank_id' => [
                'required',
                Rule::exists('master_banks', 'id')->where('company_id', $companyId),
                Rule::unique('bank_loan_limits', 'master_bank_id')
                    ->where('company_id', $companyId)
                    ->ignore($this->route('bank_loan_limit')),
            ],
            'limit_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'securities' => ['required', 'array', 'min:1'],
            'securities.*.id' => ['nullable', 'integer'],
            'securities.*.insurance_asset_id' => [
                'required', 'distinct',
                Rule::exists('insurance_assets', 'id')->where('company_id', $companyId),
                // Asset must have an active policy today
                function ($attribute, $value, $fail) {
                    if ($value && !InsuranceAsset::whereKey($value)->whereHas('activeCover')->exists()) {
                        $fail('Asset of :attribute is not insured today. Add or renew its insurance policy first.');
                    }
                },
            ],
            'securities.*.description' => ['required', 'string', 'max:255'],
            'securities.*.value' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'securities.*.attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        $attrs = [];
        foreach (array_keys((array) $this->input('securities', [])) as $i => $key) {
            $n = $i + 1;
            $attrs["securities.$key.insurance_asset_id"] = "security #$n";
            $attrs["securities.$key.description"] = "security #$n description";
            $attrs["securities.$key.value"] = "security #$n value";
            $attrs["securities.$key.attachment"] = "security #$n attachment";
        }
        return $attrs;
    }

    public function messages(): array
    {
        return [
            'master_bank_id.required' => 'Please select a bank.',
            'master_bank_id.exists' => 'Selected bank is not valid.',
            'master_bank_id.unique' => 'Limit for this bank is already set. Edit the existing one.',
            'limit_amount.gt' => 'Limit amount must be greater than zero.',
            'securities.required' => 'Add at least one security.',
            'securities.min' => 'Add at least one security.',
            'securities.*.insurance_asset_id.required' => 'Select an insured asset for :attribute.',
            'securities.*.insurance_asset_id.distinct' => 'Same asset is added twice.',
        ];
    }
}
