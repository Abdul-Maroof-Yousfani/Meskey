<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Finance\Concerns\CalculatesUsdLoanAmount;
use App\Models\Finance\BankLoanLimit;
use App\Models\Finance\LoanRequest;
use App\Models\Finance\LoanType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRequestRequest extends FormRequest
{
    use CalculatesUsdLoanAmount;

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
            'loan_type_id' => [
                'required',
                LoanType::existsForBank($this->input('company_id'), $this->input('master_bank_id'),
                    LoanRequest::find($this->route('loan_request'))),
            ],
            ...$this->loanAmountRules(),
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

            $amount = (float) $this->input('loan_amount');
            $disbursed = 0.0;

            // Partly / fully disbursed request (edit)
            if ($requestId) {
                $loanRequest = LoanRequest::find($requestId);
                $disbursed = $loanRequest ? $loanRequest->disbursedAmount() : 0.0;

                if ($disbursed > 0) {
                    if ($loanRequest->master_bank_id != $bankId) {
                        $validator->errors()->add('master_bank_id', 'Bank cannot be changed after disbursement.');
                        return;
                    }
                    if ($amount < $disbursed) {
                        $validator->errors()->add('loan_amount', 'Amount cannot be less than already disbursed (' . number_format($disbursed, 2) . ').');
                        return;
                    }
                }
            }

            $limit = BankLoanLimit::limitFor($companyId, $bankId);
            if ($limit === null) {
                $validator->errors()->add('master_bank_id', 'No loan limit is set for this bank. Set it in Loan > Setup > Bank Loan Limit.');
                return;
            }

            // Disbursed part is already counted through the disbursements
            $used = BankLoanLimit::usedAmount($companyId, $bankId, $requestId);
            $available = round($limit - $used, 2);

            if (round($amount - $disbursed, 2) > $available) {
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
            'loan_type_id.required' => 'Please select a loan type.',
            'loan_type_id.exists' => 'Selected loan type does not belong to the selected bank.',
            ...$this->loanAmountMessages(),
        ];
    }
}
