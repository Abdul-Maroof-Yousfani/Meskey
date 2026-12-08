<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FumigationCompanyRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * Rates ki bilkul khali rows (start, end, rate teeno khali) hata do - "Add More" se bani khali row error na de.
     */
    protected function prepareForValidation()
    {
        if (!is_array($this->input('rates'))) {
            return;
        }

        $rates = collect($this->input('rates'))
            ->filter(fn ($row) => is_array($row) && collect(['start_date', 'end_date', 'rate'])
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

                Rule::unique('fumigation_companies', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->fumigation_company)
            ],
            'description' => 'nullable|string|max:500',
            'status' => ['nullable', Rule::in(['active', 'inactive'])],

            'rates' => 'nullable|array',
            'rates.*.id' => 'nullable|integer',
            'rates.*.start_date' => 'required|date',
            'rates.*.end_date' => 'required|date|after_or_equal:rates.*.start_date',
            'rates.*.rate' => 'required|numeric|min:0|max:9999999999999',
        ];
    }

    /**
     * Do rates ki date range aapas me overlap na kare (warna kisi date par kaunsa rate lage, pata nahi chalta).
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $rates = collect($this->input('rates', []))
                ->map(fn ($row, $index) => [
                    'row' => $index + 1,
                    'start' => date('Y-m-d', strtotime($row['start_date'])),
                    'end' => date('Y-m-d', strtotime($row['end_date'])),
                ])
                ->sortBy('start')
                ->values();

            for ($i = 1; $i < $rates->count(); $i++) {
                $previous = $rates[$i - 1];
                $current = $rates[$i];
                if ($current['start'] <= $previous['end']) {
                    $validator->errors()->add(
                        'rates.' . ($current['row'] - 1) . '.start_date',
                        "Rate row {$previous['row']} and row {$current['row']} have overlapping dates. Each date can have only one rate."
                    );
                }
            }
        });
    }

    public function messages()
    {
        return [
            'company_id.required' => 'The company ID is required.',
            'company_id.exists' => 'The selected company does not exist.',
            'name.required' => 'The name field is required.',
            'name.unique' => 'The name has already been taken for the selected company.',

            'rates.*.start_date.required' => 'Rate row :position: Start Date is required.',
            'rates.*.start_date.date' => 'Rate row :position: Start Date is not a valid date.',
            'rates.*.end_date.required' => 'Rate row :position: End Date is required.',
            'rates.*.end_date.date' => 'Rate row :position: End Date is not a valid date.',
            'rates.*.end_date.after_or_equal' => 'Rate row :position: End Date cannot be before the Start Date.',
            'rates.*.rate.required' => 'Rate row :position: Rate is required.',
            'rates.*.rate.numeric' => 'Rate row :position: Rate must be a number.',
            'rates.*.rate.min' => 'Rate row :position: Rate cannot be negative.',
            'rates.*.rate.max' => 'Rate row :position: Rate is too large.',
        ];
    }
}
