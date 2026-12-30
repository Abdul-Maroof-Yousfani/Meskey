<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterBankEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'master_bank_id' => [
                'required',
                'integer',
                Rule::exists('master_banks', 'id')->where('company_id', $this->input('company_id')),
            ],
            // Can be empty only when saved employees are being removed
            'employees' => ['required_without:removed_ids', 'array'],
            'employees.*.id' => [
                'nullable',
                'integer',
                Rule::exists('master_bank_employees', 'id')->where('master_bank_id', $this->input('master_bank_id')),
            ],
            'employees.*.name' => ['required', 'string', 'max:255'],
            'employees.*.phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'employees.*.designation' => ['nullable', 'string', 'max:255'],
            'removed_ids' => ['nullable', 'array'],
            'removed_ids.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        $attrs = [];
        foreach (array_keys((array) $this->input('employees', [])) as $i => $key) {
            $n = $i + 1;
            $attrs["employees.$key.id"] = "employee #$n";
            $attrs["employees.$key.name"] = "employee #$n name";
            $attrs["employees.$key.phone"] = "employee #$n number";
            $attrs["employees.$key.designation"] = "employee #$n designation";
        }
        return $attrs;
    }

    public function messages(): array
    {
        return [
            'master_bank_id.required' => 'Please select a bank.',
            'master_bank_id.exists' => 'Selected bank is not valid.',
            'employees.required_without' => 'Add at least one employee.',
            'employees.*.id.exists' => 'The :attribute no longer exists. Reopen the form and try again.',
            'employees.*.phone.regex' => 'The :attribute may only contain digits, spaces, +, - and brackets.',
        ];
    }
}
