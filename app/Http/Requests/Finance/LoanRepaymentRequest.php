<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\LoanSettlement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRepaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'loan_settlement_id' => [
                'required',
                Rule::exists('loan_settlements', 'id')->where('company_id', $this->input('company_id')),
            ],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
        ];
    }

    // Amount cannot be more than the remaining balance of the disbursement
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $disbursement = LoanSettlement::find($this->input('loan_settlement_id'));
            $remaining = round($disbursement->total_payable - $disbursement->paidAmount($this->route('loan_repayment')), 2);

            if ((float) $this->input('amount') > $remaining) {
                $validator->errors()->add('amount', 'Amount cannot be more than the remaining balance (' . number_format($remaining, 2) . ').');
            }
        });
    }

    public function messages(): array
    {
        return [
            'loan_settlement_id.required' => 'Please select a disbursement.',
            'loan_settlement_id.exists' => 'Selected disbursement is not valid.',
            'amount.gt' => 'Amount must be greater than zero.',
        ];
    }
}
