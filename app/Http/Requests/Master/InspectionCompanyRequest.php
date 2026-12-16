<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InspectionCompanyRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * Rates ki bilkul khali rows (commodity aur rate dono khali) hata do - "Add More" se bani khali row error na de.
     */
    protected function prepareForValidation()
    {
        if (!is_array($this->input('rates'))) {
            return;
        }

        $rates = collect($this->input('rates'))
            ->filter(fn ($row) => is_array($row) && collect(['product_id', 'rate'])
                ->contains(fn ($field) => trim((string) ($row[$field] ?? '')) !== ''))
            ->values()
            ->all();

        $this->merge(['rates' => $rates]);
    }

    public function rules()
    {

        return [
            'company_id' => 'required|exists:companies,id',
            'name' => [
                'required',
                'string',
                'max:255',

                Rule::unique('inspection_companies', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->inspection_company)
            ],
            'description' => 'nullable|string|max:500',
            'status' => ['nullable', Rule::in(['active', 'inactive'])],

            // Commodity wise rate: one rate per parent commodity (parent_id null), PKR, once per Export DO
            'rates' => 'nullable|array',
            'rates.*.id' => 'nullable|integer',
            'rates.*.product_id' => [
                'required',
                'distinct',
                Rule::exists('products', 'id')->whereNull('parent_id'),
            ],
            'rates.*.rate' => 'required|numeric|min:0|max:9999999999999',
        ];
    }

    public function messages()
    {
        return [
            'company_id.required' => 'The company ID is required.',
            'company_id.exists' => 'The selected company does not exist.',
            'name.required' => 'The name field is required.',
            'name.unique' => 'The name has already been taken for the selected company.',

            'rates.*.product_id.required' => 'Rate row :position: Commodity is required.',
            'rates.*.product_id.distinct' => 'Rate row :position: this Commodity is already added in another row.',
            'rates.*.product_id.exists' => 'Rate row :position: please select a main (parent) Commodity.',
            'rates.*.rate.required' => 'Rate row :position: Rate is required.',
            'rates.*.rate.numeric' => 'Rate row :position: Rate must be a number.',
            'rates.*.rate.min' => 'Rate row :position: Rate cannot be negative.',
            'rates.*.rate.max' => 'Rate row :position: Rate is too large.',
        ];
    }
}
