<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\LoanType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoanTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Rows left fully blank are ignored; keys are kept so errors show on the right row
    protected function prepareForValidation(): void
    {
        $this->merge([
            'banks' => array_filter((array) $this->input('banks', []), fn ($row) => is_array($row) && array_filter($row)),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('loan_types', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->route('loan_type')),
            ],
            'banks' => ['nullable', 'array'],
            'banks.*.master_bank_id' => ['required', 'integer', 'distinct', Rule::exists('master_banks', 'id')->where('company_id', $this->input('company_id'))],
            'banks.*.liability_account_id' => $this->bankAccountRule(LoanType::LIABILITY_HEAD_PATH),
            'banks.*.markup_account_id' => $this->bankAccountRule(LoanType::MARKUP_HEAD_PATH),
            'short_name' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'closes_on' => ['required', Rule::in(array_keys(LoanType::CLOSES_ON))],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    // Account must be under the given head and linked to the bank of the same row
    private function bankAccountRule(string $headPath)
    {
        return Rule::forEach(function ($value, string $attribute) use ($headPath) {
            $bankId = $this->input(Str::beforeLast($attribute, '.') . '.master_bank_id');

            return ['nullable', Rule::exists('accounts', 'id')->where(fn ($q) => $q
                ->where('hierarchy_path', 'like', $headPath . '-%')
                ->where('master_bank_id', (int) $bankId)
                ->where('is_operational', 'yes')
                ->whereNull('deleted_at'))];
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Loan type name is required.',
            'name.unique' => 'This loan type already exists.',
            'banks.*.master_bank_id.required' => 'Please select a bank.',
            'banks.*.master_bank_id.distinct' => 'This bank is already added.',
            'banks.*.master_bank_id.exists' => 'The selected bank does not exist.',
            'banks.*.liability_account_id.exists' => 'Please select a liability account of the selected bank.',
            'banks.*.markup_account_id.exists' => 'Please select a markup account of the selected bank.',
            'status.in' => 'Status must be either active or inactive.',
            'closes_on.required' => 'Please select where this loan type is closed.',
            'closes_on.in' => 'Please select where this loan type is closed.',
        ];
    }
}
