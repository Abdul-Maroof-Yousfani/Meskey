<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\BankLoanLimit;
use App\Models\Finance\LoanSettlement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'request_date' => ['required', 'date'],
            'master_bank_id' => [
                'required',
                Rule::exists('master_banks', 'id')->where('company_id', $this->input('company_id')),
            ],
            'loan_type' => ['required', Rule::in(array_keys(\App\Models\Finance\LoanSettlement::LOAN_TYPES))],
            'loan_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'loan_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Requested amount + bank's current used amount must stay within the bank loan limit
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $companyId = $this->input('company_id');
            $bankId = $this->input('master_bank_id');
            $requestId = $this->route('loan_request');

            // Already disbursed request: its loan is counted via the disbursement, skip the check
            if ($requestId && LoanSettlement::where('loan_request_id', $requestId)->exists()) {
                return;
            }

            $limit = BankLoanLimit::limitFor($companyId, $bankId);
            if ($limit === null) {
                $validator->errors()->add('master_bank_id', 'No loan limit is set for this bank. Set it in Loan > Setup > Bank Loan Limit.');
                return;
            }

            $used = BankLoanLimit::usedAmount($companyId, $bankId, $requestId);
            $available = round($limit - $used, 2);

            if ((float) $this->input('loan_amount') > $available) {
                $validator->errors()->add('loan_amount',
                    'Loan limit exceeded. Limit: ' . number_format($limit, 2)
                    . ', Used: ' . number_format($used, 2)
                    . ', Available: ' . number_format(max(0, $available), 2) . '.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'master_bank_id.required' => 'Please select a bank.',
            'master_bank_id.exists' => 'Selected bank is not valid.',
            'loan_type.required' => 'Please select a loan type.',
            'loan_type.in' => 'Selected loan type is not valid.',
            'loan_amount.gt' => 'Loan amount must be greater than zero.',
        ];
    }
}
