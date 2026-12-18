<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('loan_types', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->route('loan_type')),
            ],
            'short_name' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'closes_on' => ['required', Rule::in(array_keys(\App\Models\Finance\LoanType::CLOSES_ON))],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Loan type name is required.',
            'name.unique' => 'This loan type already exists.',
            'status.in' => 'Status must be either active or inactive.',
            'closes_on.required' => 'Please select where this loan type is closed.',
            'closes_on.in' => 'Please select where this loan type is closed.',
        ];
    }
}
