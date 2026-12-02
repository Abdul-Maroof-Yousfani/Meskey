<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class ProductSlabTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company_id' => 'required|exists:companies,id',
            'name' => [
                'required',
                'string',
                'max:255',
  
                       Rule::unique('product_slab_types', 'name')
                    ->where('company_id', $this->input('company_id'))
                    ->ignore($this->product_slab_type)
            ],
            'description' => 'nullable|string|max:500',
            'for_general_item' => 'nullable|in:0,1',
            'send_alert' => 'required|in:0,1',
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'order_by' => 'nullable|integer',
        ];
    }

    /** Unchecked switch is not posted, so save it as 0 (lets it be turned off on edit) */
    protected function prepareForValidation(): void
    {
        $this->merge(['send_alert' => $this->boolean('send_alert') ? 1 : 0]);
    }

    public function messages(): array
    {
        return [
            'company_id.required' => 'The company ID is required.',
            'company_id.exists' => 'The selected company does not exist.',
            'unique_no.required' => 'The unique number is required.',
            'unique_no.unique' => 'The unique number has already been taken for the selected company.',
            'name.required' => 'The product slab name is required.',
            'name.unique' => 'The name has already been taken for the selected company.',
            'description.max' => 'The description must not exceed 500 characters.',
            'status.required' => 'The status is required.',
            'status.in' => 'The status must be either active or inactive.',
        ];
    }
}
