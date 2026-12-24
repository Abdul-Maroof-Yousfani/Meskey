<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\InsuranceAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsuranceAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');
        $linkable = array_key_exists($this->input('category'), InsuranceAsset::SOURCES);

        return [
            'category' => ['required', Rule::in(array_keys(InsuranceAsset::CATEGORIES))],
            'source_id' => [
                'nullable', 'integer',
                // Same existing record cannot be added twice
                Rule::unique('insurance_assets', 'source_id')
                    ->where('company_id', $companyId)
                    ->where('source_type', $linkable ? InsuranceAsset::SOURCES[$this->input('category')]['type'] : null)
                    ->ignore($this->route('insurance_asset')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'company_location_id' => [
                'nullable',
                Rule::exists('company_locations', 'id')->where('company_id', $companyId),
            ],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'purchase_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'market_value' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'valuation_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function messages(): array
    {
        return [
            'source_id.unique' => 'This record is already added in Asset Setup.',
            'market_value.gt' => 'Market value must be greater than zero.',
        ];
    }
}
