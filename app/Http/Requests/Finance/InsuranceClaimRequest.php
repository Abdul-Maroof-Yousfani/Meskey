<?php

namespace App\Http\Requests\Finance;

use App\Models\Finance\InsuranceClaim;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsuranceClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->input('company_id');
        $status = $this->input('status');
        $amount = ['nullable', 'numeric', 'min:0', 'max:9999999999999999'];

        return [
            'insurance_policy_id' => ['required', Rule::exists('insurance_policies', 'id')->where('company_id', $companyId)],
            'insurance_asset_id' => [
                'required',
                // Asset must be covered by the selected policy
                Rule::exists('insurance_policy_items', 'insurance_asset_id')
                    ->where('insurance_policy_id', $this->input('insurance_policy_id')),
            ],
            'incident_date' => ['required', 'date'],
            'intimation_date' => ['required', 'date', 'after_or_equal:incident_date'],
            'loss_description' => ['required', 'string', 'max:5000'],
            'claim_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'insurer_claim_ref' => ['nullable', 'string', 'max:100'],
            'surveyor_name' => ['nullable', 'string', 'max:255'],
            'survey_date' => ['nullable', 'date'],
            'approved_amount' => array_merge(in_array($status, ['approved', 'settled']) ? ['required'] : [], $amount),
            'settled_amount' => array_merge($status === 'settled' ? ['required'] : [], $amount),
            'settlement_date' => array_merge($status === 'settled' ? ['required'] : ['nullable'], ['date']),
            'status' => ['required', Rule::in(array_keys(InsuranceClaim::STATUSES))],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'insurance_asset_id.exists' => 'This asset is not covered by the selected policy.',
            'approved_amount.required' => 'Approved amount is required for this status.',
            'settled_amount.required' => 'Settled amount is required when the claim is settled.',
            'settlement_date.required' => 'Settlement date is required when the claim is settled.',
        ];
    }
}
