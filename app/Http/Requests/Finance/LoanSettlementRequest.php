<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Finance\Concerns\CalculatesUsdLoanAmount;
use App\Models\Finance\LoanRequest;
use App\Models\Finance\LoanSettlement;
use App\Models\Finance\LoanType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanSettlementRequest extends FormRequest
{
    use CalculatesUsdLoanAmount;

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
            ],
            'master_bank_id' => [
                'required',
                Rule::exists('master_banks', 'id')->where('company_id', $companyId),
            ],
            'loan_type_id' => [
                'required',
                LoanType::existsForBank($companyId, $this->input('master_bank_id'), LoanSettlement::find($id)),
            ],
            ...$this->loanAmountRules(),
            'disbursement_date' => ['required', 'date'],
            'maturity_date' => ['required', 'date', 'after_or_equal:disbursement_date'],
            'markup_rate' => ['required', 'numeric', 'gte:0', 'max:100'],
        ];
    }

    // All disbursements of a request together cannot be more than the requested amount
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty() || !$this->filled('loan_request_id')) {
                return;
            }

            $loanRequest = LoanRequest::find($this->input('loan_request_id'));
            $disbursed = $loanRequest->disbursedAmount($this->route('loan_disbursement'));
            $remaining = round((float) $loanRequest->loan_amount - $disbursed, 2);

            if ((float) $this->input('loan_amount') > $remaining) {
                $validator->errors()->add('loan_amount',
                    'Amount is more than the remaining request amount. Requested: '
                    . number_format($loanRequest->loan_amount, 2)
                    . ', Already Disbursed: ' . number_format($disbursed, 2)
                    . ', Remaining: ' . number_format(max(0, $remaining), 2) . '.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'master_bank_id.required' => 'Please select a bank.',
            'loan_type_id.required' => 'Please select a loan type.',
            'loan_type_id.exists' => 'Selected loan type does not belong to the selected bank.',
            ...$this->loanAmountMessages(),
            'maturity_date.after_or_equal' => 'Maturity date cannot be before disbursement date.',
        ];
    }
}
