<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\LoanRepayment;
use App\Models\Finance\LoanSettlement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRepaymentRequest extends FormRequest
{
    private bool $isUsd = false;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->isUsd = (bool) LoanSettlement::where('company_id', $this->input('company_id'))
            ->where('id', (int) $this->input('loan_settlement_id'))
            ->first()?->isUsdLoan();

        // USD loan: the USD part is always calculated here
        $this->merge([
            'includes_interest' => $this->boolean('includes_interest'),
            'conversion_rate' => $this->isUsd ? $this->input('conversion_rate') : null,
            'amount_usd' => $this->isUsd ? LoanRepayment::toUsd($this->input('amount'), $this->input('conversion_rate')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'loan_settlement_id' => [
                'required',
                Rule::exists('loan_settlements', 'id')->where('company_id', $this->input('company_id')),
            ],
            'bank_account_id' => ['required', 'integer'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'decimal:0,5', 'min:0.01', 'max:9999999999999'],
            'conversion_rate' => [$this->isUsd ? 'required' : 'nullable', 'numeric', 'decimal:0,4', 'gt:0', 'max:99999999'],
            'amount_usd' => ['nullable', 'numeric'],
            'includes_interest' => ['boolean'],
        ];
    }

    // Runs the disbursement schedule with this settlement in it; no settlement may overpay
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $disbursement = LoanSettlement::find($this->input('loan_settlement_id'));

            if (!$disbursement->hasReceiptVoucher()) {
                $validator->errors()->add('loan_settlement_id', 'Create the receipt voucher of this disbursement first.');
                return;
            }

            // Until then the loan is not in the ledger, so there is no liability to pay off
            if ($disbursement->receiptVoucher->am_approval_status !== 'approved') {
                $validator->errors()->add('loan_settlement_id', 'Receipt voucher ' . $disbursement->receiptVoucher->unique_no . ' of this disbursement is not approved yet.');
                return;
            }

            // Paid from an account of the same bank the loan is taken from
            $validAccount = $disbursement->bank->activeBankAccounts()->whereKey($this->input('bank_account_id'))->exists();
            if (!$validAccount) {
                $validator->errors()->add('bank_account_id', 'Selected bank account does not belong to ' . $disbursement->bank->name . '.');
                return;
            }

            if ($this->isUsd && $this->input('amount_usd') < 0.00001) {
                $validator->errors()->add('amount', 'Amount is less than USD 0.00001 at this conversion rate.');
                return;
            }

            if ($this->date('payment_date')->lt($disbursement->disbursement_date)) {
                $validator->errors()->add('payment_date', 'Payment date cannot be before the disbursement date ('
                    . $disbursement->disbursement_date->format('d-m-Y') . ').');
                return;
            }

            $settlements = $this->scheduleWithThis($disbursement);
            $error = $disbursement->buildSchedule($settlements)['error']['message'] ?? $disbursement->lockedSplitError($settlements);
            if ($error) {
                $validator->errors()->add('amount', $error);
            }
        });
    }

    // Existing settlements (without the one being edited) + this one
    public function scheduleWithThis(LoanSettlement $disbursement)
    {
        $currentId = $this->route('loan_repayment');

        return $disbursement->repayments()
            ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
            ->get()
            ->push((object) [
                'id' => $currentId ? (int) $currentId : null,
                'payment_date' => $this->input('payment_date'),
                'amount' => (float) $this->input('amount'),
                'conversion_rate' => $this->input('conversion_rate'),
                'amount_usd' => $this->input('amount_usd'),
                'includes_interest' => $this->boolean('includes_interest'),
            ]);
    }

    public function messages(): array
    {
        return [
            'loan_settlement_id.required' => 'Please select a disbursement.',
            'loan_settlement_id.exists' => 'Selected disbursement is not valid.',
            'bank_account_id.required' => 'Please select the bank account the payment is made from.',
            'conversion_rate.required' => 'Please enter the conversion rate.',
            'conversion_rate.gt' => 'Conversion rate must be greater than zero.',
            'amount.min' => 'Amount must be at least 0.01.',
        ];
    }
}
