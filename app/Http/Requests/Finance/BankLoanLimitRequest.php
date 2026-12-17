<?php

namespace App\Http\Requests\Finance;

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
        ];
    }

    public function messages(): array
    {
        return [
            'master_bank_id.required' => 'Please select a bank.',
            'master_bank_id.exists' => 'Selected bank is not valid.',
            'master_bank_id.unique' => 'Limit for this bank is already set. Edit the existing one.',
            'limit_amount.gt' => 'Limit amount must be greater than zero.',
        ];
    }
}
