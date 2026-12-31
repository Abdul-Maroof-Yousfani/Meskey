<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\LoanType;
use App\Models\Finance\LoanTypeBank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoanTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private ?LoanType $editedType = null;
    private ?array $lockedBankIds = null;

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
            'banks.*.liability_account_id' => $this->bankAccountRule(LoanType::LIABILITY_HEAD_PATH, 'liability_account_id'),
            'banks.*.markup_account_id' => $this->bankAccountRule(LoanType::MARKUP_HEAD_PATH, 'markup_account_id'),
            'short_name' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'currency' => ['required', Rule::in(array_keys(LoanType::CURRENCIES))],
            'closes_on' => ['required', Rule::in(array_keys(LoanType::CLOSES_ON))],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    // Account must be under the given head, linked to the bank of the same row and not attached to another loan type
    private function bankAccountRule(string $headPath, string $field)
    {
        return Rule::forEach(function ($value, string $attribute) use ($headPath, $field) {
            $bankId = $this->input(Str::beforeLast($attribute, '.') . '.master_bank_id');

            // Locked rows are checked in withValidator(): they must keep their saved accounts
            if (in_array((int) $bankId, $this->lockedBankIds(), true)) {
                return ['nullable'];
            }

            return ['nullable', Rule::exists('accounts', 'id')->where(fn ($q) => $q
                ->where('hierarchy_path', 'like', $headPath . '-%')
                ->where('master_bank_id', (int) $bankId)
                ->where('is_operational', 'yes')
                ->whereNull('deleted_at')),
                Rule::notIn(LoanTypeBank::takenAccountIds($field, $this->editedType))];
        });
    }

    // A bank with an active loan of this type must stay, with the same accounts
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $rows = collect((array) $this->input('banks', []))->keyBy(fn ($row) => (int) ($row['master_bank_id'] ?? 0));
            $submittedKeys = collect((array) $this->input('banks', []))->mapWithKeys(fn ($row, $key) => [(int) ($row['master_bank_id'] ?? 0) => $key]);

            foreach ($this->lockedBankIds() as $bankId) {
                /** @var LoanTypeBank $saved */
                $saved = $this->editedType->banks->firstWhere('master_bank_id', $bankId);
                $bankName = $saved?->masterBank?->name ?? 'This bank';
                $row = $rows->get($bankId);

                if (!$row) {
                    $validator->errors()->add('banks_locked', $bankName . ' has an active loan of this type, so it cannot be removed.');
                    continue;
                }

                foreach (['liability_account_id' => 'Liability', 'markup_account_id' => 'Markup'] as $field => $label) {
                    if ((int) ($row[$field] ?? 0) !== (int) $saved?->{$field}) {
                        $validator->errors()->add('banks.' . $submittedKeys[$bankId] . '.' . $field,
                            $label . ' account of ' . $bankName . ' cannot be changed: it has an active loan of this type.');
                    }
                }
            }
        });
    }

    // Banks of the edited loan type with a loan that is not closed (none on create)
    private function lockedBankIds(): array
    {
        if ($this->lockedBankIds === null) {
            $this->editedType = $this->route('loan_type')
                ? LoanType::with('banks.masterBank')->where('company_id', $this->input('company_id'))->find($this->route('loan_type'))
                : null;
            $this->lockedBankIds = $this->editedType ? $this->editedType->activeLoanBankIds() : [];
        }

        return $this->lockedBankIds;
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
            'banks.*.liability_account_id.not_in' => 'This liability account is already attached to another loan type.',
            'banks.*.markup_account_id.not_in' => 'This markup account is already attached to another loan type.',
            'status.in' => 'Status must be either active or inactive.',
            'currency.required' => 'Please select the loan currency.',
            'currency.in' => 'Loan currency must be PKR or USD.',
            'closes_on.required' => 'Please select where this loan type is closed.',
            'closes_on.in' => 'Please select where this loan type is closed.',
        ];
    }
}
