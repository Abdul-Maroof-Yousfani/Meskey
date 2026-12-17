<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');
        $id = $this->route('loan_disbursement');

        return [
            'loan_request_id' => [
                'nullable',
                Rule::exists('loan_requests', 'id')->where('company_id', $companyId),
                Rule::unique('loan_settlements', 'loan_request_id')->ignore($id),
            ],
            'master_bank_id' => [
                'required',
                Rule::exists('master_banks', 'id')->where('company_id', $companyId),
            ],
            'loan_type' => ['required', Rule::in(array_keys(\App\Models\Finance\LoanSettlement::LOAN_TYPES))],
            'loan_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'disbursement_date' => ['required', 'date'],
            'maturity_date' => ['required', 'date', 'after_or_equal:disbursement_date'],
            'markup_rate' => ['required', 'numeric', 'gte:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'loan_request_id.unique' => 'This request is already disbursed.',
            'master_bank_id.required' => 'Please select a bank.',
            'loan_type.required' => 'Please select a loan type.',
            'loan_type.in' => 'Selected loan type is not valid.',
            'loan_amount.gt' => 'Loan amount must be greater than zero.',
            'maturity_date.after_or_equal' => 'Maturity date cannot be before disbursement date.',
        ];
    }
}
