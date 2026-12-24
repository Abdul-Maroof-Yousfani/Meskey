<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsuranceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');

        return [
            'request_date' => ['required', 'date'],
            'insurance_type_id' => ['required', Rule::exists('insurance_types', 'id')->where('company_id', $companyId)],
            'vendor_id' => ['nullable', Rule::exists('vendors', 'id')->where('company_id', $companyId)],
            'master_bank_id' => ['nullable', Rule::exists('master_banks', 'id')->where('company_id', $companyId)],
            'address' => ['nullable', 'string', 'max:1000'],
            'city_id' => ['nullable', Rule::exists('cities', 'id')],
            'ntn_no' => ['nullable', 'string', 'max:50'],
            'strn_no' => ['nullable', 'string', 'max:50'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after:period_from'],
            'renewed_from_id' => ['nullable', Rule::exists('insurance_policies', 'id')->where('company_id', $companyId)],
            'remarks' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.insurance_asset_id' => [
                'required', 'distinct',
                Rule::exists('insurance_assets', 'id')->where('company_id', $companyId),
            ],
            'items.*.sum_insured' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
        ];
    }

    public function attributes(): array
    {
        $attrs = [];
        foreach (array_keys((array) $this->input('items', [])) as $i => $key) {
            $n = $i + 1;
            $attrs["items.$key.insurance_asset_id"] = "asset #$n";
            $attrs["items.$key.sum_insured"] = "asset #$n sum insured";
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
        ];
    }
}
