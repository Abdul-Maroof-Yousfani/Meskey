<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UtilityReportVariableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => 'required|exists:companies,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('plant_power_supplies', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->route('utility_report_variable')),
            ],
            'description' => 'nullable|string|max:500',
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the variable name.',
            'name.unique' => 'This variable name already exists.',
        ];
    }
}
