<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\InsurancePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsuranceCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');
        $head = InsurancePolicy::EXPENSE_HEAD_PATH;

        return [
            // Vendor is picked only when adding
            'vendor_id' => $this->isMethod('post') ? [
                'required',
                Rule::exists('vendors', 'id')->where('company_id', $companyId)->where('is_insurance_company', 0),
            ] : ['exclude'],
            'expense_account_id' => [
                'required',
                // Only child accounts under the insurance expense head, not the head itself
                // Closure needed: Rule::exists()->where() takes no operator, so 'like' would be read as the value
                Rule::exists('accounts', 'id')->where(fn ($q) => $q
                    ->where('company_id', $companyId)
                    ->where('hierarchy_path', 'like', $head . '-%')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'vendor_id.required' => 'Select the insurance company.',
            'vendor_id.exists' => 'Selected vendor is not valid or is already added.',
            'expense_account_id.required' => 'Select the expense account.',
            'expense_account_id.exists' => 'Select an account under ' . InsurancePolicy::EXPENSE_HEAD_PATH . ' (Insurance) in the chart of accounts.',
        ];
    }
}
