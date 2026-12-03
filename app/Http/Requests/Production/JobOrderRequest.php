<?php

namespace App\Http\Requests\Production;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobOrderRequest extends FormRequest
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
        $rules = [
            // Basic Information Validation
            'job_order_request_id' => [
                'nullable',
                'exists:job_order_requests,id'
            ],
            'company_location_id' => [
                'required',
                'exists:company_locations,id'
            ],
            'job_order_no' => [
                'required',
                'string',
                'max:100',
                Rule::unique('job_orders')->ignore($this->route('job_order'))
            ],
            'job_order_date' => [
                'required',
                'date',
                'before_or_equal:today'
            ],
            'crop_year_id' => [
                'required',
                'exists:crop_years,id'
            ],
            'ref_no' => [
                'nullable',
                'string',
                'max:100'
            ],
            'attention_to' => [
                'nullable',
                'array'
            ],
            'attention_to.*' => [
                'exists:users,id'
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:5000'
            ],
            'order_description' => [
                'nullable',
                'string',
                'max:5000'
            ],

            // Product Validation
            'product_id' => [
                'required',
                'exists:products,id'
            ],

            // Specifications Validation
            'specifications' => [
                'required',
                'array',
                'min:1'
            ],
            'specifications.*.product_slab_type_id' => [
                'required',
                'exists:product_slab_types,id'
            ],
            'specifications.*.spec_name' => [
                'required',
                'string',
                'max:255'
            ],
            'specifications.*.spec_value' => [
                'required',
                'string',
                'max:100'
            ],
            'specifications.*.uom' => [
                'nullable',
                'string',
                'max:50'
            ],

            // Packing Items Validation
            'packing_items' => [
                'required',
                'array',
                'min:1'
            ],
            'packing_items.*.bag_product_id' => [
                'required',
                'exists:products,id'
            ],
            // 'packing_items.*.bag_type_id' => [
            //     'required',
            //     'exists:bag_types,id'
            // ],
            'packing_items.*.bag_condition_id' => [
                'required',
                'string',
                'max:100'
            ],
            'packing_items.*.sub_items' => [
                'nullable',
                'array'
            ],
            'packing_items.*.sub_items.*.bag_type_id' => [
                'nullable',
                'exists:bag_types,id'
            ],
            'packing_items.*.sub_items.*.bag_product_id' => [
                'nullable',
                'exists:products,id'
            ],
            'packing_items.*.sub_items.*.bag_size_id' => [
                'required',
                'exists:sizes,id'
            ],
            // 'packing_items.*.sub_items.*.bag_size' => [
            //     'required',
            //     'numeric',
            //     'min:0.1',
            //     'max:1000'
            // ],
            'packing_items.*.sub_items.*.no_of_bags' => [
                'required',
                'integer',
                'min:1',
                'max:100000'
            ],
            'packing_items.*.sub_items.*.empty_bags' => [
                'nullable',
                'integer',
                'min:0'
            ],
            'packing_items.*.sub_items.*.empty_bags_percentage' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.sub_items.*.extra_bags' => [
                'nullable',
                'integer',
                'min:0'
            ],
            'packing_items.*.sub_items.*.extra_bags_percentage' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.sub_items.*.empty_bag_weight' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.sub_items.*.total_bags' => [
                'nullable',
                'integer',
                'min:0'
            ],
            'packing_items.*.sub_items.*.bag_color_id' => [
                'nullable',
                'exists:colors,id'
            ],
            'packing_items.*.sub_items.*.brand_id' => [
                'nullable',
                'exists:brands,id'
            ],
            'packing_items.*.sub_items.*.thread_color_id' => [
                'nullable',
                'exists:colors,id'
            ],
            'packing_items.*.extra_bags' => [
                'nullable',
                'integer',
                'min:0',
                'max:10000'
            ],
            'packing_items.*.empty_bags' => [
                'nullable',
                'integer',
                'min:0',
                'max:10000'
            ],
            'packing_items.*.empty_bags_percentage' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.extra_bags_percentage' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.total_bags' => [
                'nullable',
                'integer',
                'min:0'
            ],
            'packing_items.*.total_kgs' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.metric_tons' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.stuffing_in_container' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.brand_id' => [
                'required',
                'string',
                'max:100'
            ],
            'packing_items.*.bag_color_id' => [
                'required',
                'string',
                'max:50'
            ],
            'packing_items.*.min_weight_empty_bags' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'packing_items.*.company_location_id' => [
                'required',
                'exists:company_locations,id'
            ],
            // Max: Export Order row containers, else 100 (withValidator)
            'packing_items.*.no_of_containers' => [
                'nullable',
                'integer',
                'min:0'
            ],
            'packing_items.*.eo_packing_item_id' => ['nullable', 'integer'],
            'packing_items.*.description' => [
                'nullable',
                'string',
                'max:1000'
            ],
            'packing_items.*.location_instruction' => [
                'nullable',
                'string',
                'max:1000'
            ],
            // Delivery Date moved to packing items
            'packing_items.*.delivery_date' => [
                'required',
                'date',
                'after_or_equal:job_order_date'
            ],
            // Fumigation Company moved to packing items
            'packing_items.*.fumigation_company_id' => [
                $this->filled('export_order_id') ? 'required' : 'nullable',
                'array',
                function ($attribute, $value, $fail) {
                    if ($this->filled('export_order_id')) {
                        $validValues = array_filter((array) $value, function ($v) {
                            return $v !== 'null' && $v !== null && $v !== '';
                        });
                        if (empty($validValues)) {
                            $fail('Fumigation Company is required for each packing item when an Export Order is selected.');
                        }
                    }
                }
            ],
            'packing_items.*.fumigation_company_id.*' => [
                function ($attribute, $value, $fail) {
                    if ($value === 'null' || $value === null || $value === '') {
                        if ($this->filled('export_order_id')) {
                            $fail('N/A is not allowed for Fumigation Company when an Export Order is selected.');
                        }
                        return;
                    }
                    if (!\DB::table('fumigation_companies')->where('id', $value)->exists()) {
                        $fail("The selected {$attribute} is invalid.");
                    }
                }
            ],
            'packing_items.*.fumigation_type' => [
                'nullable',
                'string',
                'max:150'
            ],
            'packing_items.*.fumigation_dosage' => [
                'nullable',
                'string',
                'max:100'
            ],
            'fumigation_type' => [
                'nullable',
                'string',
                'max:150'
            ],

            // Operational Details Validation (without delivery_date and fumigation_company_id)
            'inspection_company_id' => [
                'nullable',
                'array'
            ],
            'inspection_company_id.*' => [
                function ($attribute, $value, $fail) {
                    if ($value === 'null' || $value === null || $value === '') {
                        return;
                    }
                    if (!\DB::table('inspection_companies')->where('id', $value)->exists()) {
                        $fail("The selected {$attribute} is invalid.");
                    }
                }
            ],
            'arrival_locations' => [
                'nullable',
                'array'
            ],
            'arrival_locations.*' => [
                'exists:arrival_locations,id'
            ],
            'loading_date' => [
                'nullable',
                'date'
                // ,'after_or_equal:job_order_date'
            ],
            'packing_description' => [
                'nullable',
                'string',
                'max:5000'
            ]
        ];

        return $rules;
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        return [
            // Basic Information Messages
            'job_order_no.required' => 'Job order number is required',
            'job_order_no.unique' => 'This job order number already exists',
            'job_order_date.required' => 'Job order date is required',
            'job_order_date.before_or_equal' => 'Job order date cannot be in the future',
            'crop_year_id.required' => 'Crop Year is required',
            'crop_year_id.exists' => 'Selected Crop Year does not exist',

            // Product Messages
            'product_id.required' => 'Product selection is required',
            'product_id.exists' => 'Selected product does not exist',

            // Specifications Messages
            'specifications.required' => 'At least one specification is required',
            'specifications.min' => 'At least one specification is required',
            'specifications.*.product_slab_type_id.required' => 'Specification ID is required',
            'specifications.*.spec_name.required' => 'Specification name is required',
            'specifications.*.spec_value.required' => 'Specification value is required',

            // Packing Items Messages
            'packing_items.required' => 'At least one packing item is required',
            'packing_items.min' => 'At least one packing item is required',
            'packing_items.*.bag_type_id.required' => 'Bag type is required for all packing items',
            'packing_items.*.bag_product_id.required' => 'Bag product is required for all packing items',
            'packing_items.*.bag_product_id.exists' => 'Selected bag product does not exist',
            'packing_items.*.bag_type_id.exists' => 'Selected bag type does not exist',
            'packing_items.*.bag_condition_id.required' => 'Bag condition is required for all packing items',
            'packing_items.*.sub_items.*.bag_type_id.required' => 'Bag type is required for master packing item',
           
            'packing_items.*.sub_items.*.bag_product_id.required' => 'Bag product is required for master packing item',
            'packing_items.*.sub_items.*.bag_product_id.exists' => 'Selected bag product does not exist',
            'packing_items.*.sub_items.*.bag_size_id.required' => 'Bag size is required for master packing item',
            'packing_items.*.sub_items.*.bag_size_id.exists' => 'Selected bag size does not exist',
            'packing_items.*.sub_items.*.bag_size.min' => 'Bag size must be at least 0.1 kg',
            'packing_items.*.sub_items.*.no_of_bags.required' => 'Number of bags is required for master packing item',
            'packing_items.*.sub_items.*.no_of_bags.min' => 'Number of bags must be at least 1',
            'company_location_id.required' => 'Company location is required',
            'company_location_id.exists' => 'Selected company location does not exist',
            'packing_items.*.brand_id.required' => 'Brand is required for all packing items',
            'packing_items.*.bag_color_id.required' => 'Bag color is required for all packing items',
            'packing_items.*.company_location_id.required' => 'Location is required for each packing item',
            'packing_items.*.company_location_id.exists' => 'Selected company location does not exist',
            'packing_items.*.min_weight_empty_bags.required' => 'Minimum weight for empty bags is required',
            'packing_items.*.bag_size.required' => 'Packing size (kg) is required for each packing item',
            'packing_items.*.bag_size.min' => 'Packing size (kg) must be at least 0.01 kg',
            'packing_items.*.no_of_bags.required' => 'No. of bags is required for each packing item',
            'packing_items.*.no_of_bags.min' => 'No. of bags must be at least 1',
            // New packing items messages for delivery_date and fumigation_company_id
            'packing_items.*.delivery_date.after_or_equal' => 'Delivery date must be on or after job order date',
            'packing_items.*.fumigation_company_id.required' => 'Fumigation Company is required for each packing item when an Export Order is selected.',
            'packing_items.*.fumigation_company_id.exists' => 'Selected fumigation company does not exist',

            // Operational Details Messages
            'loading_date.after_or_equal' => 'Loading date must be on or after job order date',

            // Array Validation Messages
            'attention_to.*.exists' => 'One or more selected users do not exist',
            'inspection_company_id.*.exists' => 'One or more selected inspection companies do not exist',
            'arrival_locations.*.exists' => 'One or more selected factory locations do not exist',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'company_location_id' => 'company location',
            'job_order_no' => 'job order number',
            'job_order_date' => 'job order date',
            'crop_year_id' => 'crop year',
            'product_id' => 'product',
            'specifications' => 'specifications',
            'packing_items' => 'packing items',
            'attention_to' => 'attention to',
            'inspection_company_id' => 'inspection company',
            'arrival_locations' => 'factory locations',
            'packing_items.*.company_location_id' => 'location',
            'packing_items.*.brand_id' => 'brand',
            'packing_items.*.bag_product_id' => 'bag product',
            'packing_items.*.bag_condition_id' => 'bag condition',
            'packing_items.*.bag_color_id' => 'bag color',
            'packing_items.*.bag_size' => 'packing size (kg)',
            'packing_items.*.no_of_bags' => 'no. of bags',
            'packing_items.*.delivery_date' => 'delivery date',
            'packing_items.*.fumigation_company_id' => 'fumigation company',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        if (empty($this->company_location_id) && !empty($this->packing_items[0]['company_location_id'])) {
            $this->merge([
                'company_location_id' => $this->packing_items[0]['company_location_id']
            ]);
        }

        // Auto-generate unique job order number on create if empty or already taken
        if ($this->isMethod('post')) {
            $currentNo = $this->input('job_order_no');
            $alreadyExists = $currentNo && \App\Models\Production\JobOrder\JobOrder::withTrashed()
                ->where('job_order_no', $currentNo)
                ->exists();

            if (empty($currentNo) || $alreadyExists) {
                $newNo = \App\Http\Controllers\Production\JobOrderController::generateUniqueNumber(
                    $this->input('job_order_date'),
                    $this->input('company_location_id')
                );
                $this->merge([
                    'job_order_no' => $newNo
                ]);
            }
        }

        // If job_order_request_id is provided and export_order_id is empty, auto-sync export_order_id from request
        if ($this->filled('job_order_request_id') && empty($this->input('export_order_id'))) {
            $jor = \App\Models\Production\JobOrderRequest\JobOrderRequest::find($this->input('job_order_request_id'));
            if ($jor && !empty($jor->export_order_id)) {
                $this->merge(['export_order_id' => $jor->export_order_id]);
            }
        }

        // Ensure arrays are properly formatted even if empty
        $this->merge([
            'attention_to' => $this->attention_to ?? [],
            'inspection_company_id' => $this->inspection_company_id ?? [],
            'arrival_locations' => $this->arrival_locations ?? [],
            'specifications' => $this->specifications ?? [],
            'packing_items' => $this->packing_items ?? [],
        ]);

        // Ensure each packing item has delivery_date, fumigation_company_id, and company_location_id
        if ($this->has('packing_items')) {
            $packingItems = $this->packing_items;
            $mainLocation = $this->input('company_location_id');
            foreach ($packingItems as &$item) {
                $item['delivery_date'] = $item['delivery_date'] ?? null;
                $item['fumigation_company_id'] = $item['fumigation_company_id'] ?? null;
                if (empty($item['company_location_id']) && $mainLocation) {
                    $item['company_location_id'] = $mainLocation;
                }
            }
            $this->merge(['packing_items' => $packingItems]);
        }

        // Specifications: frozen to the Job Order Request, or capped by the Export Order (can only be lowered)
        $this->specLock = \App\Services\Production\JobOrderSpecLock::resolve(
            $this->input('job_order_request_id'),
            $this->input('export_order_id')
        );
        if ($this->specLock['mode']) {
            $this->merge([
                'specifications' => \App\Services\Production\JobOrderSpecLock::apply(
                    (array) $this->input('specifications', []),
                    $this->specLock
                ),
            ]);
        }
    }

    /** Spec lock resolved in prepareForValidation */
    protected array $specLock = ['mode' => null, 'source' => null, 'specs' => []];

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $errors = \App\Services\Production\JobOrderSpecLock::errors(
                (array) $this->input('specifications', []),
                $this->specLock
            );
            foreach ($errors as $key => $message) {
                $validator->errors()->add($key, $message);
            }

            $this->checkContainerLimits($validator);
        });
    }

    /** Max No. of Containers: a row from the selected Export Order uses that packing row's containers, every other row 100 */
    private function checkContainerLimits($validator): void
    {
        $rows = collect((array) $this->input('packing_items', []));
        $eoIds = $rows->pluck('eo_packing_item_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();

        $eoMax = $eoIds->isEmpty() || !$this->input('export_order_id') ? collect() : \App\Models\Export\ExportOrderPackingItem::whereIn('id', $eoIds)
            ->where('export_order_id', $this->input('export_order_id'))->pluck('no_of_containers', 'id');

        foreach ($rows as $i => $row) {
            $eoContainers = !empty($row['eo_packing_item_id']) ? (int) ($eoMax[(int) $row['eo_packing_item_id']] ?? 0) : 0;
            $max = $eoContainers > 0 ? $eoContainers : 100;

            if ((int) ($row['no_of_containers'] ?? 0) > $max) {
                $validator->errors()->add(
                    "packing_items.$i.no_of_containers",
                    'Packing row ' . ((int) $i + 1) . ": No. of Containers can't be more than $max"
                        . ($eoContainers > 0 ? ' (as set in the Export Order).' : '.')
                );
            }
        }
    }
}