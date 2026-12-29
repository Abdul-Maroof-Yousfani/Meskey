<?php

namespace App\Http\Requests\Master;

use App\Models\Master\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->has('company_id') || empty($this->company_id)) {
            $companyId = auth()->user()?->current_company_id ?? auth()->user()?->company_id ?? 1;
            $this->merge(['company_id' => $companyId]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->input('company_id') ?: (auth()->user()?->current_company_id ?? auth()->user()?->company_id ?? 1);
        $customerParam = $this->route('customer');
        $customerId = $customerParam instanceof \App\Models\Master\Customer
            ? $customerParam->id
            : ($customerParam ?? $this->customer);

        $isInternational = strtolower((string) $this->input('type')) === 'international';

        $checkDuplicateCustomer = function ($attribute, $value, $fail) use ($companyId, $customerId) {
            $companyName = trim($this->input('company_name') ?? '');
            $ownerName = trim($this->input('owner_name') ?? '');

            if ($companyName === '' || $ownerName === '') {
                return;
            }

            // Strict check: Same company_name ke sath same owner_name ka customer add nahi hona chahiye
            $exists = Customer::where('company_id', $companyId)
                ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower($companyName)])
                ->whereRaw('LOWER(TRIM(owner_name)) = ?', [strtolower($ownerName)])
                ->when($customerId, function ($q) use ($customerId) {
                    $q->where('id', '!=', $customerId);
                })
                ->exists();

            if ($exists) {
                $fail("A customer with Company Name '{$companyName}' and Owner Name '{$ownerName}' already exists.");
            }
        };

        return [
            'company_id' => 'required|exists:companies,id',
            'type' => 'required',
            'unique_no' => 'nullable|string|max:255|unique:customers,unique_no' . ($customerId ? ",$customerId" : ''),
            'company_name' => [
                'required',
                'string',
                'max:255',
                $checkDuplicateCustomer,
            ],
            // 'account_type' => 'required|in:credit,debit',
            'owner_name' => [
                'required',
                'string',
                'max:255',
                $checkDuplicateCustomer,
            ],
            // International customers may not have a local mobile number or CNIC
            'owner_mobile_no' => [$isInternational ? 'nullable' : 'required', 'string', 'max:11', 'regex:/^[0-9]{11}$/'],
            'owner_cnic_no' => [$isInternational ? 'nullable' : 'required', 'string', 'regex:/^[0-9]{5}-[0-9]{7}-[0-9]{1}$/'],
            'father_name' => 'nullable|string|max:255',
            'next_to_kin' => 'nullable|string|max:255',
            'next_to_kin_mobile_no' => 'nullable|string|max:11|regex:/^[0-9]{11}$/',
            'owner_bank_detail' => 'nullable|string|max:255',
            'company_bank_detail' => 'nullable|string|max:255',
            'prefix' => 'nullable|string|max:10',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'ntn' => 'nullable|string|max:15',
            'stn' => 'nullable|string|max:15',
            'attachment' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ];
    }

    public function messages(): array
    {
        return [
            'owner_mobile_no.regex' => 'Mobile number must be exactly 11 digits.',
            'next_to_kin_mobile_no.regex' => 'Mobile number must be exactly 11 digits.',
            'owner_cnic_no.regex' => 'CNIC must be in format: 12345-1234567-1',
            'company_id.required' => 'The company is required.',
            'company_id.exists' => 'The selected company does not exist.',
            'unique_no.required' => 'The unique number is required.',
            'unique_no.unique' => 'The unique number must be unique.',
            'name.unique' => 'The name has already been taken for the selected company.',
            'name.required' => 'The name is required.',
            'company_name.required' => 'The company name is required.',
            'owner_name.required' => 'The owner name is required.',
            'owner_mobile_no.required' => 'The owner mobile number is required.',
            'owner_cnic_no.string' => 'The owner CNIC must be a valid string.',
            'next_to_kin.string' => 'The next to kin must be a valid string.',
            'next_to_kin_mobile_no.string' => 'The next to kin mobile number must be a valid string.',
            'owner_bank_detail.string' => 'The owner bank detail must be a valid string.',
            'company_bank_detail.string' => 'The company bank detail must be a valid string.',
            'prefix.string' => 'The prefix must be a valid string.',
            'email.email' => 'Please provide a valid email address.',
            'phone.string' => 'The phone number must be a valid string.',
            'status.required' => 'The status is required.',
            'status.in' => 'The status must be either active or inactive.',
        ];
    }
}
