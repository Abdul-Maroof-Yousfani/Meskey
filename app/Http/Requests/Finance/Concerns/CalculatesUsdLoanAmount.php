<?php

namespace App\Http\Requests\Finance\Concerns;

use App\Models\Finance\LoanType;

// Loan request and disbursement: USD loan types take a USD amount and a conversion rate
trait CalculatesUsdLoanAmount
{
    private bool $isUsd = false;

    // USD loan type: loan amount (PKR) is always calculated here, the posted value is ignored
    protected function prepareForValidation(): void
    {
        $this->isUsd = LoanType::where('company_id', $this->input('company_id'))
            ->where('id', (int) $this->input('loan_type_id'))
            ->value('currency') === LoanType::CURRENCY_USD;

        if (!$this->isUsd) {
            $this->merge(['loan_amount_usd' => null, 'conversion_rate' => null]);
            return;
        }

        $usd = $this->input('loan_amount_usd');
        $rate = $this->input('conversion_rate');

        $this->merge([
            'loan_amount' => is_numeric($usd) && is_numeric($rate) ? round($usd * $rate, 2) : null,
        ]);
    }

    protected function loanAmountRules(): array
    {
        $usdRequired = $this->isUsd ? 'required' : 'nullable';

        return [
            'loan_amount_usd' => [$usdRequired, 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999999'],
            'conversion_rate' => [$usdRequired, 'numeric', 'decimal:0,4', 'gt:0', 'max:99999999'],
            // Empty only when the USD amount or rate is missing, which has its own error
            'loan_amount' => [$this->isUsd ? 'nullable' : 'required', 'numeric', 'gt:0', 'max:9999999999999999'],
        ];
    }

    protected function loanAmountMessages(): array
    {
        return [
            'loan_amount_usd.required' => 'Please enter the loan amount in USD.',
            'loan_amount_usd.gt' => 'Loan amount in USD must be greater than zero.',
            'conversion_rate.required' => 'Please enter the conversion rate.',
            'conversion_rate.gt' => 'Conversion rate must be greater than zero.',
            'loan_amount.gt' => 'Loan amount must be greater than zero.',
        ];
    }
}
