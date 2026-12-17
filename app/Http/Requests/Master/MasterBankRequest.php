<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('master_bank');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('master_banks', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($id),
            ],
            'short_name' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Bank name is required.',
            'name.unique' => 'This bank is already registered.',
            'status.in' => 'Status must be either active or inactive.',
        ];
    }
}
