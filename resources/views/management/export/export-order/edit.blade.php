<style>
    /* Chrome, Safari, Edge, Opera */
    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    /* Firefox */
    input[type=number] {
        -moz-appearance: textfield;
    }

    .spacing-table td {
        padding-top: 15px !important;
        padding-bottom: 15px !important;
    }

    .readonly-select {
        background-color: #e9ecef !important;
        cursor: not-allowed;
    }
</style>

<form action="{{ route('export-order.update', $exportOrder->id) }}" method="POST" id="ajaxSubmit" autocomplete="off"
    enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.export-order') }}" />
    <input type="hidden" name="company_id" id="companyId"
        value="{{ old('company_id', $exportOrder->company_id ?: auth()->user()->current_company_id) }}">

    <div class="row form-mar">
    @php
        $isApprovedOrder = ($exportOrder->am_approval_status === 'approved');
    @endphp

    @if($isApprovedOrder)
        @php
            $currentStatus = old('contract_status', $exportOrder->contract_status ?: ($exportOrder->cancel ? 'cancel' : 'continue'));
            $wasCancelled = (bool) $exportOrder->cancel;
        @endphp
        <div class="col-12 mb-3">
            <div class="card border-warning shadow-sm" style="background: #fffcf5;">
                <div class="card-header bg-light-warning py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <i class="ft-alert-triangle text-warning font-medium-3 mr-1"></i>
                        <strong class="text-dark">Export Order Status: Approved (Locked)</strong>
                        <span class="text-muted ml-2">All fields are read-only / locked. You can update the Contract Status here.</span>
                    </div>
                    <div>
                        @if($exportOrder->cancel)
                            <span class="badge badge-danger px-2 py-1 font-medium-1">Cancelled</span>
                        @else
                            <span class="badge badge-success px-2 py-1 font-medium-1">Approved</span>
                        @endif
                    </div>
                </div>
                <div class="card-body py-3">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Contract Status: <span class="text-danger">*</span></label>
                                <select name="contract_status" id="contract_status_select" class="form-control select2" required>
                                    <option value="continue" {{ $currentStatus === 'continue' ? 'selected' : '' }}>Continue</option>
                                    <option value="cancel" {{ $currentStatus === 'cancel' ? 'selected' : '' }}>Cancel</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8" id="cancel_reason_wrapper" style="{{ $currentStatus === 'cancel' ? '' : 'display: none;' }}">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Cancel Reason: <span class="text-danger">*</span></label>
                                <textarea name="cancel_reason" id="cancel_reason_input" class="form-control" rows="2" placeholder="Enter the reason for cancelling this order...">{{ old('cancel_reason', $exportOrder->cancel_reason) }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-8" id="continue_reason_wrapper" style="{{ ($currentStatus === 'continue' && $wasCancelled) ? '' : 'display: none;' }}">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Continue Reason: <span class="text-danger">*</span></label>
                                <textarea name="continue_reason" id="continue_reason_input" class="form-control" rows="2" placeholder="Enter the reason for continuing / reopening this previously cancelled order...">{{ old('continue_reason', $exportOrder->continue_reason) }}</textarea>
                                <small class="text-info"><i class="ft-info mr-1"></i>This order was cancelled earlier. Enter a reason to continue it again.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
        <div class="col-8">
            <!-- Basic Information -->
            <div class="col-md-12">
                <h6 class="header-heading-sepration">Basic Information</h6>
                @php
                    $selectedQuotationId = old(
                        'quotation_id',
                        $exportOrder->quotation_id ?? ($exportOrder->exportSoda?->linked_quotation_id ?? ''),
                    );
                    $selectedSodaId = old(
                        'export_soda_id',
                        $exportOrder->export_soda_id ?? ($exportOrder->quotation?->linked_soda_id ?? ''),
                    );
                @endphp
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Quotation#:</label>
                            <select name="quotation_id" id="quotationSelect" class="form-control select2" disabled>
                                <option value="">Select Quotation</option>
                                @foreach ($quotations as $quotation)
                                    @php
                                        $linkedSodaId = $quotation->linked_soda_id ?? '';
                                    @endphp
                                    <option value="{{ $quotation->id }}" data-soda-id="{{ $linkedSodaId }}"
                                        {{ (string) $selectedQuotationId === (string) $quotation->id ? 'selected' : '' }}>
                                        {{ $quotation->id }} - {{ $quotation->buyer->name ?? 'N/A' }}
                                        ({{ $quotation->product->name ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Export Soda#:</label>
                            <select name="export_soda_id" id="exportSodaSelect" class="form-control select2" disabled>
                                <option value="">Select Export Soda</option>
                                @foreach ($exportSodas as $soda)
                                    @php
                                        $linkedQuotationId = $soda->linked_quotation_id ?? '';
                                    @endphp
                                    <option value="{{ $soda->id }}" data-quotation-id="{{ $linkedQuotationId }}"
                                        {{ (string) $selectedSodaId === (string) $soda->id ? 'selected' : '' }}>
                                        {{ $soda->id }} - {{ $soda->buyer->name ?? 'N/A' }}
                                        ({{ $soda->product->name ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Contract No#:</label>
                            <input type="text" readonly name="voucher_no" class="form-control"
                                value="{{ old('voucher_no', $exportOrder->voucher_no) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Contract Date:</label>
                            <input type="date" name="voucher_date" class="form-control" max="{{ date('Y-m-d') }}"
                                value="{{ old('voucher_date', $exportOrder->voucher_date?->format('Y-m-d')) }}">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Reference No#:</label>
                            <input type="text" name="contract_no" class="form-control"
                                value="{{ old('contract_no', $exportOrder->contract_no) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Reference Date:</label>
                            <input type="date" name="voucher_heading" class="form-control"
                                value="{{ old('voucher_heading', is_string($exportOrder->voucher_heading) && strtotime($exportOrder->voucher_heading) ? date('Y-m-d', strtotime($exportOrder->voucher_heading)) : $exportOrder->voucher_heading) }}">
                        </div>
                    </div>
                </div>


                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Positive Tolerance:</label>
                            <input type="number" name="positive_tolerance" class="form-control"
                                value="{{ old('positive_tolerance', $exportOrder->positive_tolerance) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Negative Tolerance:</label>
                            <input type="number" name="negative_tolerance" class="form-control"
                                value="{{ old('negative_tolerance', $exportOrder->negative_tolerance) }}">
                        </div>
                    </div>
                </div>


                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Buyer's Name:</label>
                            <select name="buyer_id" class="form-control select2">
                                <option value="">Select Buyer</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}"
                                        {{ old('buyer_id', $exportOrder->buyer_id) == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Shipment Delivery Date From:</label>
                            <input type="date" name="shipment_delivery_date_from" class="form-control"
                                value="{{ old('shipment_delivery_date_from', $exportOrder->shipment_delivery_date_from?->format('Y-m-d')) }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label> Shipment DeliveryDate To:</label>
                            <input type="date" name="shipment_delivery_date_to" class="form-control"
                                value="{{ old('shipment_delivery_date_to', $exportOrder->shipment_delivery_date_to?->format('Y-m-d')) }}">
                        </div>
                    </div>
                </div>

                <div id="discharge_terms_section">
                    <h6 class="header-heading-sepration mt-3">Discharge Terms</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Discharge Rate:</label>
                                <input type="text" name="discharge_rate" class="form-control"
                                    value="{{ old('discharge_rate', $exportOrder->discharge_rate) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Discharge Term Type:</label>
                                @php $currentDischargeShexType = old('discharge_term_type', $exportOrder->discharge_term_type); @endphp
                                <select name="discharge_term_type" class="form-control" required
                                    onchange="document.getElementById('edit_discharge_value_label').innerText = this.value ? this.value + ' Value:' : 'Term Value:'">
                                    <option value="">Select Term</option>
                                    <option value="SHEX EIU"
                                        {{ $currentDischargeShexType == 'SHEX EIU' ? 'selected' : '' }}>SHEX EIU
                                    </option>
                                    <option value="SHEX UU"
                                        {{ $currentDischargeShexType == 'SHEX UU' ? 'selected' : '' }}>SHEX UU</option>
                                    <option value="SHINC"
                                        {{ $currentDischargeShexType == 'SHINC' ? 'selected' : '' }}>SHINC</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label
                                    id="edit_discharge_value_label">{{ $currentDischargeShexType ? $currentDischargeShexType . ' Value:' : 'Term Value:' }}</label>
                                <input type="text" name="discharge_shex_eiu" class="form-control"
                                    value="{{ old('discharge_shex_eiu', $exportOrder->discharge_shex_eiu) }}"
                                    required>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="load_terms_section">
                    <h6 class="header-heading-sepration mt-3">Load Terms</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Minimum Daily Rate:</label>
                                <input type="text" name="minimum_daily_rate" class="form-control"
                                    value="{{ old('minimum_daily_rate', $exportOrder->minimum_daily_rate) }}"
                                    required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Load Term Type:</label>
                                @php $currentMinDailyShexType = old('load_term_type', $exportOrder->load_term_type); @endphp
                                <select name="load_term_type" class="form-control" required
                                    onchange="document.getElementById('edit_load_value_label').innerText = this.value ? this.value + ' Value:' : 'Term Value:'">
                                    <option value="">Select Term</option>
                                    <option value="SHEX EIU"
                                        {{ $currentMinDailyShexType == 'SHEX EIU' ? 'selected' : '' }}>SHEX EIU
                                    </option>
                                    <option value="SHEX UU"
                                        {{ $currentMinDailyShexType == 'SHEX UU' ? 'selected' : '' }}>SHEX UU</option>
                                    <option value="SHINC"
                                        {{ $currentMinDailyShexType == 'SHINC' ? 'selected' : '' }}>SHINC</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label
                                    id="edit_load_value_label">{{ $currentMinDailyShexType ? $currentMinDailyShexType . ' Value:' : 'Term Value:' }}</label>
                                <input type="text" name="minimum_daily_shex_eiu" class="form-control"
                                    value="{{ old('minimum_daily_shex_eiu', $exportOrder->minimum_daily_shex_eiu) }}"
                                    required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="">
                    <h6 class="header-heading-sepration mt-3">Additional Details</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Fumigation By:</label>
                                <select name="fumigation_by[]" class="form-control select2" multiple required>
                                    @foreach ($fumigationCompanies as $company)
                                        <option value="{{ $company->id }}"
                                            {{ in_array($company->id, (array) old('fumigation_by', $exportOrder->fumigation_by ?? [])) ? 'selected' : '' }}>
                                            {{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Fumigation Type:</label>
                                <select name="fumigation_type" class="form-control select2">
                                    <option value="">Select Fumigation Type</option>
                                    @foreach ($fumigationTypes as $fType)
                                        <option value="{{ $fType }}"
                                            {{ old('fumigation_type', $exportOrder->fumigation_type) == $fType ? 'selected' : '' }}>
                                            {{ ucfirst($fType) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Fumigation Dosage:</label>
                                <input type="number" name="fumigation_dosage" class="form-control" step="1" min="0"
                                    value="{{ old('fumigation_dosage', $exportOrder->fumigation_dosage) }}"
                                    placeholder="Fumigation Dosage">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Inspection By:</label>
                                <select name="inspection_by[]" class="form-control select2" multiple required>
                                    @foreach ($inspectionCompanies as $company)
                                        <option value="{{ $company->id }}"
                                            {{ in_array($company->id, (array) old('inspection_by', $exportOrder->inspection_by ?? [])) ? 'selected' : '' }}>
                                            {{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gafta:</label>
                                <select name="gafta_id" class="form-control select2">
                                    <option value="">Select Gafta</option>
                                    @foreach ($gaftas as $gafta)
                                        <option value="{{ $gafta->id }}"
                                            {{ old('gafta_id', $exportOrder->gafta_id) == $gafta->id ? 'selected' : '' }}>
                                            {{ $gafta->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Arbitration Country</label>
                                @php
                                    $scArray = is_array($exportOrder->shipment_country)
                                        ? $exportOrder->shipment_country
                                        : [];
                                @endphp
                                <select class="form-control select2" name="shipment_country[]" multiple
                                    style="width: 100%;">
                                    @foreach ($shipmentCountries as $country)
                                        <option value="{{ $country->id }}"
                                            {{ in_array($country->id, $scArray) ? 'selected' : '' }}>
                                            {{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Consignee Details --}}
                <div class="row mt-2">
                    <div class="col-12">
                        <h6 class="header-heading-sepration">Consignee Details</h6>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Select Consignee:</label>
                            <select name="consignee_id" id="consigneeSelect" class="form-control select2">
                                <option value="">-- Select Consignee --</option>
                                @if ($exportOrder->buyer_id)
                                    @php
                                        $buyer = \App\Models\Master\Customer::find($exportOrder->buyer_id);
                                        $consignees = $buyer ? $buyer->consignees : [];
                                    @endphp
                                    @foreach ($consignees as $cons)
                                        <option value="{{ $cons->id }}"
                                            {{ $exportOrder->consignee_id == $cons->id ? 'selected' : '' }}
                                            data-name="{{ $cons->name }}"
                                            data-person="{{ $cons->contact_person }}"
                                            data-contact="{{ $cons->contact }}" data-email="{{ $cons->email }}"
                                            data-address="{{ $cons->address }}">
                                            {{ $cons->name }} ({{ $cons->contact_person }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                    <div id="consigneeInfoSection" class="col-md-12"
                        style="{{ $exportOrder->consignee_id ? '' : 'display:none;' }} margin-bottom: 20px;">
                        <div class="card border-0 shadow-sm" style="border-radius: 8px; background-color: #e0e0e0;">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <p class="mb-1"><small class="text-black-50 d-block">Name</small><strong
                                                id="cons_name">{{ $exportOrder->consignee?->name }}</strong></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1"><small class="text-black-50 d-block">Contact
                                                Person</small><strong
                                                id="cons_person">{{ $exportOrder->consignee?->contact_person }}</strong>
                                        </p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1"><small class="text-black-50 d-block">Contact</small><strong
                                                id="cons_contact">{{ $exportOrder->consignee?->contact }}</strong></p>
                                    </div>
                                    <div class="col-md-6 mt-2">
                                        <p class="mb-1"><small class="text-black-50 d-block">Email</small><strong
                                                id="cons_email">{{ $exportOrder->consignee?->email ?? 'N/A' }}</strong>
                                        </p>
                                    </div>
                                    <div class="col-md-12 mt-2">
                                        <p class="mb-0"><small class="text-black-50 d-block">Address</small><span
                                                id="cons_address">{{ $exportOrder->consignee?->address }}</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Product Selection -->
            <div class="col-md-12 mt-2">
                <div class="">
                    <h6 class="header-heading-sepration">Commodity/Product</h6>
                </div>
                <div class="form-group">
                    <label>Commodity/Product:</label>
                    <select name="product_id" class="form-control select2" id="productSelect">
                        <option value="">Select Product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" data-hs-code="{{ $product->hs_code }}"
                                {{ old('product_id', $exportOrder->product_id) == $product->id ? 'selected' : '' }}>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mt-2">
                    <label>Visual Name:</label>
                    <input type="text" name="visual_name" id="visualName" class="form-control"
                        value="{{ old('visual_name', $exportOrder->visual_name) }}"
                        placeholder="Enter visual name for product...">
                </div>
            </div>


            <!-- Specifications Section -->
            <div class="col-md-12" id="specificationsSection"
                style="display: {{ $exportOrder->specifications->count() ? 'block' : 'none' }};">
                <h6 class="header-heading-sepration">Specifications</h6>
                <div id="productSpecs">
                    @if ($exportOrder->specifications->count())
                        <div class="specifications-table">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th width="40%">Specification Name</th>
                                            <th width="30%">Value</th>
                                            <th width="30%">UOM</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($exportOrder->specifications as $index => $spec)
                                            <tr>
                                                <td>
                                                    <strong>{{ $spec->spec_name }}</strong>
                                                    <input type="hidden"
                                                        name="specifications[{{ $index }}][product_slab_type_id]"
                                                        value="{{ $spec->product_slab_type_id }}">
                                                    <input type="hidden"
                                                        name="specifications[{{ $index }}][spec_name]"
                                                        value="{{ $spec->spec_name }}">
                                                    <input type="hidden"
                                                        name="specifications[{{ $index }}][uom]"
                                                        value="{{ $spec->uom }}">
                                                </td>
                                                <td>
                                                    <fieldset>
                                                        <div class="input-group">
                                                            <input type="text"
                                                                name="specifications[{{ $index }}][spec_value]"
                                                                value="{{ $spec->spec_value ?? 0 }}"
                                                                class="form-control form-control-sm spec-value-input"
                                                                placeholder="Enter value">
                                                            <div class="input-group-prepend">
                                                                <button class="btn btn-secondary"
                                                                    type="button">{{ $spec->productSlabType->qc_symbol ?? 'N/A' }}</button>
                                                            </div>
                                                        </div>
                                                    </fieldset>
                                                </td>
                                                <td>
                                                    <select name="specifications[{{ $index }}][value_type]"
                                                        class="form-control">
                                                        <option {{ $spec->value_type == 'min' ? 'selected' : '' }}
                                                            value="min">
                                                            Minimum</option>
                                                        <option {{ $spec->value_type == 'max' ? 'selected' : '' }}
                                                            value="max">
                                                            Maximum</option>
                                                    </select>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <div class="alert bg-light-warning mb-2 alert-light-warning" role="alert">
                            <i class="ft-info mr-1"></i>
                            <strong>No specifications found!</strong> Please select a commodity first!
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-md-12">
                <div class="form-group">
                    <label>Other Specification:</label>
                    <textarea name="other_specifications" class="form-control" rows="4">{{ old('other_specifications', $exportOrder->other_specifications) }}</textarea>
                </div>
            </div>

            <div id="packingDetailsAnchor"></div>

            {{-- bank details --}}
            <div class="row">
                {{-- beneficiary --}}
                <div class="col-md-12">
                    <h6 class="header-heading-sepration">Other Details</h6>
                    <div class="p-3">
                        <h5 class="mb-3"><strong>Beneficiary Bank Details</strong></h5>
                        <div class="row">
                            {{-- Bank Selector (loaded dynamically based on selected Buyer) --}}
                            <div class="col-md-12 mb-2">
                                <label>Select Bank:</label>
                                <select name="bank_id" id="bankSelect" class="form-control select2">
                                    <option value="">-- Select Bank --</option>
                                </select>
                                <small class="text-muted">Shipper/company bank details will be auto-selected
                                    here.</small>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Account Title:</label>
                                <input type="text" id="acc_title" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Bank Name:</label>
                                <input type="text" id="bank_name" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>IBAN:</label>
                                <input type="text" id="ben_iban" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Account No:</label>
                                <input type="text" id="account_no" class="form-control" disabled>
                            </div>


                            <div class="col-md-6 mt-2">
                                <label>SWIFT Code:</label>
                                <input type="text" id="ben_swift_code" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Bank Address:</label>
                                <input type="text" id="ben_bank_address" class="form-control" disabled>
                            </div>

                            <div class="col-md-12 mt-2">
                                <label>Description:</label>
                                <textarea id="ben_description" class="form-control" rows="2" disabled></textarea>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- correspondent --}}
                <div class="col-md-12">
                    <div class="p-3">
                        <h5 class="mb-3"><strong>Correspondent Bank Details</strong></h5>
                        <div class="row">
                            {{-- Correspondent Bank Selector --}}
                            <div class="col-md-12 mb-2">
                                <label>Select Correspondent Bank:</label>
                                <select name="correspondent_bank_id" id="correspondentBankSelect"
                                    class="form-control select2">
                                    <option value="">-- Select Bank --</option>
                                </select>
                                <small class="text-muted">Shipper/company bank details will be auto-selected here as
                                    well.</small>
                            </div>

                            {{-- Auto Filled Fields --}}
                            <div class="col-md-6 mt-2">
                                <label>Account Title:</label>
                                <input type="text" id="cor_acc_title" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Bank Name:</label>
                                <input type="text" id="cor_bank_name" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>IBAN:</label>
                                <input type="text" id="cor_iban" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Account No:</label>
                                <input type="text" id="cor_account_no" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>SWIFT Code:</label>
                                <input type="text" id="cor_swift_code" class="form-control" disabled>
                            </div>

                            <div class="col-md-6 mt-2">
                                <label>Bank Address:</label>
                                <input type="text" id="cor_bank_address" class="form-control" disabled>
                            </div>

                            <div class="col-md-12 mt-2">
                                <label>Description:</label>
                                <textarea id="cor_description" class="form-control" rows="2" disabled></textarea>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- shipping instructions --}}
            <div class="col-md-12 mb-4">
                <label>Shipping Instruction:</label>
                <textarea name="shipping_instructions" id="shipping_instructions" class="form-control">{{ old('shipping_instructions', $exportOrder->shipping_instructions) }}</textarea>
            </div>


            {{-- doucments to be povided --}}
            <div class="col-md-12 mb-3">
                <label>Documents to be provided:</label>
                <div class="documents-checklist"
                    style="max-height: 200px; overflow-y: auto; border: 1px solid #d9d9d9; padding: 10px; border-radius: 4px;">
                    @php
                        $existingDocs = old('documents_to_be_provided', $exportOrder->documents_to_be_provided ?? '');
                        $selectedOriginCountry = old('origin_country_id', $exportOrder->origin_country_id);
                        $editReqDocs = $selectedOriginCountry
                            ? $documentLists->filter(function ($doc) use ($selectedOriginCountry) {
                                return $doc->port && $doc->port->country_id == $selectedOriginCountry && $doc->is_required;
                            })->unique('name')
                            : collect();
                        $editReqNames = $editReqDocs->pluck('name')->toArray();
                        $editOptDocs = $documentLists->filter(function ($doc) use ($editReqNames) {
                            return !in_array($doc->name, $editReqNames);
                        })->unique('name');
                    @endphp
                    @if ($editReqDocs->isNotEmpty())
                        <div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Required Documents:</div>
                        @foreach ($editReqDocs as $doc)
                            <div class="custom-control custom-checkbox mb-1">
                                <input type="checkbox" class="custom-control-input document-checkbox"
                                    id="doc_{{ $doc->id }}" value="{{ $doc->name }}" checked disabled>
                                <label class="custom-control-label" for="doc_{{ $doc->id }}">
                                    {{ $doc->name }}
                                    <small class="text-danger font-weight-bold ml-1">(Required)</small>
                                </label>
                            </div>
                        @endforeach
                    @endif
                    @if ($editOptDocs->isNotEmpty())
                        @if ($editReqDocs->isNotEmpty())
                            <hr class="my-2">
                        @endif
                        <div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Optional Documents:</div>
                        @foreach ($editOptDocs as $doc)
                            @php
                                $isChecked = strpos($existingDocs, $doc->name) !== false;
                            @endphp
                            <div class="custom-control custom-checkbox mb-1">
                                <input type="checkbox" class="custom-control-input document-checkbox"
                                    id="doc_{{ $doc->id }}" value="{{ $doc->name }}"
                                    {{ $isChecked ? 'checked' : '' }}>
                                <label class="custom-control-label" for="doc_{{ $doc->id }}">
                                    {{ $doc->name }}
                                    <small class="text-muted ml-1">(Optional)</small>
                                </label>
                            </div>
                        @endforeach
                    @endif
                </div>
                <input type="hidden" name="documents_to_be_provided" id="documents_to_be_provided"
                    value="{{ old('documents_to_be_provided', $exportOrder->documents_to_be_provided) }}">
            </div>

            <div class="row p-2">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Other Condition:</label>
                        <textarea name="other_condition" id="other_condition" class="form-control" rows="3">{{ old('other_condition', $exportOrder->other_condition) }}</textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Force Majure:</label>
                        <textarea name="force_majure" id="force_majure" class="form-control" rows="3">{{ old('force_majure', $exportOrder->force_majure ?? '<ol><li>Dummy text for Force Majure</li></ol>') }}</textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Governing Law:</label>
                        <textarea name="application_law" id="application_law" class="form-control" rows="3">{{ old('application_law', $exportOrder->application_law ?? '<ol><li>Dummy text for Governing Law</li></ol>') }}</textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Confidentiality:</label>
                        <textarea name="confidentiality" id="confidentiality" class="form-control summernote" rows="3">{{ old('confidentiality', $exportOrder->confidentiality ?? '<ol><li>Dummy text for Confidentiality</li></ol>') }}</textarea>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-group">
                        <label>Additional Info:</label>
                        <textarea name="additional_info" id="additional_info" class="form-control">{{ old('additional_info', $exportOrder->additional_info) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <h6 class="header-heading-sepration">Commission</h6>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Broker:</label>
                            <select name="broker_id" class="form-control select2">
                                <option value="">Select Broker</option>
                                @foreach ($brokers as $broker)
                                    <option value="{{ $broker->id }}"
                                        {{ old('broker_id', $exportOrder->broker_id) == $broker->id ? 'selected' : '' }}>
                                        {{ $broker->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Commission (%):</label>
                            <input type="number" id="commission_percentage" name="commission_percentage"
                                class="form-control" step="0.01" min="0"
                                value="{{ old('commission_percentage', $exportOrder->commission_percentage) }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Amt/Ton:</label>
                            <input type="number" id="commission_amount_per_ton" name="commission_amount_per_ton"
                                class="form-control" step="0.01" min="0"
                                value="{{ old('commission_amount_per_ton', $exportOrder->commission_amount_per_ton) }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Total Commission:</label>
                            <input type="number" id="commission" name="commission" class="form-control"
                                step="0.01" value="{{ old('commission', $exportOrder->commission) }}" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-4">
            <h6 class="header-heading-sepration">Export</h6>
            <div class="table-responsive">
                <table class="table table-bordered spacing-table" style="margin-bottom:0;">
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">INCOTERMS</td>
                        <td style="width: 70%;">
                            <select name="incoterm_id" id="incoterm_id" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($incoterms as $incoterm)
                                    <option value="{{ $incoterm->id }}" data-name="{{ $incoterm->name }}"
                                        {{ old('incoterm_id', $exportOrder->incoterm_id) == $incoterm->id ? 'selected' : '' }}>
                                        {{ $incoterm->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr id="fob_account_tr"
                        style="display: {{ str_contains(strtoupper(optional($exportOrder->incoterm)->name), 'FOB') ? 'table-row' : 'none' }};">
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">THC</td>
                        <td style="width: 70%;">
                            <div class="d-flex">
                                <div class="custom-control custom-radio mr-2">
                                    <input type="radio" id="fob_buyer" name="fob_account" value="ON BUYER ACCOUNT"
                                        class="custom-control-input"
                                        {{ old('fob_account', $exportOrder->fob_account) == 'ON BUYER ACCOUNT' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="fob_buyer">ON BUYER ACCOUNT</label>
                                </div>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="fob_seller" name="fob_account"
                                        value="ON SELLER ACCOUNT" class="custom-control-input"
                                        {{ old('fob_account', $exportOrder->fob_account) == 'ON SELLER ACCOUNT' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="fob_seller">ON SELLER ACCOUNT</label>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PACKING TYPE</td>
                        <td style="width: 70%;">
                            <select name="packing_type" class="form-control select2">
                                <option value="">Select</option>
                                <option value="In Conatiner"
                                    {{ old('packing_type', $exportOrder->packing_type) == 'In Conatiner' ? 'selected' : '' }}>
                                    IN CONTAINER</option>
                                <option value="In Bulk"
                                    {{ old('packing_type', $exportOrder->packing_type) == 'In Bulk' ? 'selected' : '' }}>
                                    IN BULK</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">MODE OF TERM</td>
                        <td style="width: 70%;">
                            <select name="mode_of_term_id" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($modeofterms as $term)
                                    <option value="{{ $term->id }}"
                                        {{ old('mode_of_term_id', $exportOrder->mode_of_term_id) == $term->id ? 'selected' : '' }}>
                                        {{ $term->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">MODE OF TRANSPORT</td>
                        <td style="width: 70%;">
                            <select name="mode_of_transport_id" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($modeoftransport as $transport)
                                    <option value="{{ $transport->id }}"
                                        {{ old('mode_of_transport_id', $exportOrder->mode_of_transport_id) == $transport->id ? 'selected' : '' }}>
                                        {{ $transport->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">ORIGIN</td>
                        <td style="width: 70%;">
                            <select name="origin_country_id" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}"
                                        {{ old('origin_country_id', $exportOrder->origin_country_id) == $country->id ? 'selected' : '' }}>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PORT OF DISCHARGE</td>
                        <td style="width: 70%;">
                            <select name="port_of_discharge_id" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($ports as $port)
                                    <option value="{{ $port->id }}"
                                        {{ old('port_of_discharge_id', $exportOrder->port_of_discharge_id) == $port->id ? 'selected' : '' }}>
                                        {{ $port->name }},
                                        {{ $port->country?->name ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PORT OF LOADING</td>
                        <td style="width: 70%;">
                            <select name="port_of_loading_id" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($ports as $port)
                                    <option value="{{ $port->id }}"
                                        {{ old('port_of_loading_id', $exportOrder->port_of_loading_id) == $port->id ? 'selected' : '' }}>
                                        {{ $port->name }},
                                        {{ $port->country?->name ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">HS CODE</td>
                        <td style="width: 70%;">
                            {{-- Filled from the selected product's HS code and locked --}}
                            @php
                                $selectedHsCode = old('product_hs_code', $exportOrder->product_hs_code ?: ($exportOrder->product?->hs_code ?: $exportOrder->hsCode?->code));
                                $hsOptions = $hscodes->when($selectedHsCode && !$hscodes->contains($selectedHsCode), fn($c) => $c->push($selectedHsCode));
                            @endphp
                            <select name="product_hs_code" class="form-control select2" disabled>
                                <option value="">Select Product First</option>
                                @foreach ($hsOptions as $hs)
                                    <option value="{{ $hs }}" {{ $selectedHsCode == $hs ? 'selected' : '' }}>{{ $hs }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PARTIAL PAYMENT</td>
                        <td style="width: 70%;">
                            <select name="partial_payment" class="form-control select2">
                                <option value="">Select</option>
                                <option value="Yes"
                                    {{ old('partial_payment', $exportOrder->partial_payment) == 'Yes' ? 'selected' : '' }}>
                                    YES</option>
                                <option value="No"
                                    {{ old('partial_payment', $exportOrder->partial_payment) == 'No' ? 'selected' : '' }}>
                                    NO</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">TRANSHIPMENT</td>
                        <td style="width: 70%;">
                            <select name="transhipment" class="form-control select2">
                                <option value="">Select</option>
                                <option value="shall be permitted"
                                    {{ old('transhipment', $exportOrder->transhipment) == 'shall be permitted' ? 'selected' : '' }}>
                                    SHALL BE PERMITTED</option>
                                <option value="shall not be permitted"
                                    {{ old('transhipment', $exportOrder->transhipment) == 'shall not be permitted' ? 'selected' : '' }}>
                                    SHALL NOT BE PERMITTED</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PART SHIPMENT</td>
                        <td style="width: 70%;">
                            <select name="part_shipment" class="form-control select2">
                                <option value="">Select</option>
                                <option value="shall be permitted"
                                    {{ old('part_shipment', $exportOrder->part_shipment) == 'shall be permitted' ? 'selected' : '' }}>
                                    SHALL BE PERMITTED</option>
                                <option value="shall not be permitted"
                                    {{ old('part_shipment', $exportOrder->part_shipment) == 'shall not be permitted' ? 'selected' : '' }}>
                                    SHALL NOT BE PERMITTED</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">INSURANCE COVERED BY</td>
                        <td style="width: 70%;">
                            <select name="insurance_covered_by" class="form-control select2">
                                <option value="">Select</option>
                                <option value="Buyer"
                                    {{ old('insurance_covered_by', $exportOrder->insurance_covered_by) == 'Buyer' ? 'selected' : '' }}>
                                    BUYER</option>
                                <option value="Supplier"
                                    {{ old('insurance_covered_by', $exportOrder->insurance_covered_by) == 'Supplier' ? 'selected' : '' }}>
                                    SELLER</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">ADVANCE PAYMENT(%)</td>
                        <td style="width: 70%;">
                            <input type="number" name="advance_payment" class="form-control no-spin" max="100"
                                min="0" step="0.01"
                                value="{{ old('advance_payment', $exportOrder->advance_payment) }}">
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PAYMENT DAYS(no of days)
                        </td>
                        <td style="width: 70%;">
                            <input type="text" name="payment_days" class="form-control"
                                value="{{ old('payment_days', $exportOrder->payment_days) }}">
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">CURRENCY</td>
                        <td style="width: 70%;">
                            <select name="currency_id" id="currencySelect" class="form-control select2">
                                <option value="">Select</option>
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency->id }}" data-rate="{{ $currency->rate }}"
                                        {{ old('currency_id', $exportOrder->currency_id) == $currency->id ? 'selected' : '' }}>
                                        {{ $currency->currency_name }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="currency_rate" id="currencyRate"
                                value="{{ old('currency_rate', $exportOrder->currency_rate) }}">
                        </td>
                    </tr>
                </table>
            </div>


        </div>

        <!-- Packing Details -->
        <div class="col-md-12 mt-4" id="packingDetailsSection">
            <h6 class="header-heading-sepration d-flex justify-content-between align-items-center">Packing Details
                <button type="button" class="btn btn-sm btn-success" id="addPackingItem">Add Packing Row</button>
            </h6>

            <div id="packingItemsContainer">
                @foreach ($exportOrder->packingItems as $pIdx => $item)
                    <div class="packing-item border rounded bg-white mb-3 p-3" data-index="{{ $pIdx }}">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                            <h6 class="mb-0 font-weight-bold grey packing-row-title">Packing Row #{{ $pIdx + 1 }}
                            </h6>
                            <button type="button" class="btn btn-sm btn-danger remove-packing-item"><i
                                    class="ft-trash-2"></i> Remove Row</button>
                        </div>
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Brand:</label>
                                    <select name="packing_items[{{ $pIdx }}][brand_id]"
                                        class="form-control select2" required>
                                        <option value="">Select Brand</option>
                                        @foreach ($brands as $brand)
                                            <option value="{{ $brand->id }}"
                                                {{ $item->brand_id == $brand->id ? 'selected' : '' }}>
                                                {{ $brand->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Bag Type:</label>
                                    <select name="packing_items[{{ $pIdx }}][bag_type_id]"
                                        class="form-control select2" required>
                                        <option value="">Select Bag Type</option>
                                        @foreach ($bagTypes as $bt)
                                            <option value="{{ $bt->id }}"
                                                {{ $item->bag_type_id == $bt->id ? 'selected' : '' }}>
                                                {{ $bt->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Packing Type:</label>
                                    <select name="packing_items[{{ $pIdx }}][bag_packing_id]"
                                        class="form-control select2 bag-packing-id" required>
                                        <option value="">Select Packing</option>
                                        @foreach ($bagPackings as $packing)
                                            <option value="{{ $packing->id }}"
                                                {{ $item->bag_packing_id == $packing->id ? 'selected' : '' }}
                                                data-size="{{ $packing->value }}">
                                                {{ $packing->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Bag Condition:</label>
                                    <select name="packing_items[{{ $pIdx }}][bag_condition_id]"
                                        class="form-control select2" required>
                                        <option value="">Select Condition</option>
                                        @foreach ($bagConditions as $cond)
                                            <option value="{{ $cond->id }}"
                                                {{ $item->bag_condition_id == $cond->id ? 'selected' : '' }}>
                                                {{ $cond->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Bag Color:</label>
                                    <select name="packing_items[{{ $pIdx }}][bag_color_id]"
                                        class="form-control select2" required>
                                        <option value="">Select Color</option>
                                        @foreach ($bagColors as $color)
                                            <option value="{{ $color->id }}"
                                                {{ $item->bag_color_id == $color->id ? 'selected' : '' }}>
                                                {{ $color->color }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Thread Color:</label>
                                    <select name="packing_items[{{ $pIdx }}][thread_color_id]"
                                        class="form-control select2" required>
                                        <option value="">Select Color</option>
                                        @foreach ($threadColors as $color)
                                            <option value="{{ $color->id }}"
                                                {{ $item->thread_color_id == $color->id ? 'selected' : '' }}>
                                                {{ $color->color }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Stitching:</label>
                                    <select name="packing_items[{{ $pIdx }}][stitching_id]"
                                        class="form-control select2" required>
                                        <option value="">Select Stitching</option>
                                        @foreach ($stitchings as $stitching)
                                            <option value="{{ $stitching->id }}"
                                                {{ $item->stitching_id == $stitching->id ? 'selected' : '' }}>
                                                {{ $stitching->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Bag Size (kg):</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][bag_size]"
                                        class="form-control bag-size" step="0.01" value="{{ $item->bag_size }}"
                                        required readonly>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>No. of Bags:</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][no_of_bags]"
                                        class="form-control no_of_bags" value="{{ $item->no_of_bags }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Extra Bags %:</label>
                                    <input type="number"
                                        name="packing_items[{{ $pIdx }}][extra_bags_percentage]"
                                        class="form-control extra-bags-percentage"
                                        value="{{ $item->extra_bags_percentage ?? 0 }}" step="0.01" min="0" max="100">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Extra Bags:</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][extra_bags]"
                                        class="form-control extra-bags" value="{{ $item->extra_bags ?? 0 }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Empty Bags %:</label>
                                    <input type="number"
                                        name="packing_items[{{ $pIdx }}][empty_bags_percentage]"
                                        class="form-control empty-bags-percentage"
                                        value="{{ $item->empty_bags_percentage ?? 0 }}" step="0.01" min="0" max="100">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Empty Bags:</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][empty_bags]"
                                        class="form-control empty-bags" value="{{ $item->empty_bags ?? 0 }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Qty (MT):</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][metric_tons]"
                                        class="form-control metric-tons" step="0.001"
                                        value="{{ $item->metric_tons }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Total Bags:</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][total_bags]"
                                        class="form-control total-bags" value="{{ $item->total_bags ?? 0 }}"
                                        readonly>
                                </div>
                            </div>
                            <div class="col-md-2" style="display:none;">
                                <label>Total KGs:</label>
                                <input type="number" name="packing_items[{{ $pIdx }}][total_kgs]"
                                    class="form-control total-kgs" value="{{ $item->total_kgs }}" readonly>
                            </div>

                            <div class="col-md-2 col-stuffing">
                                <div class="form-group">
                                    <label>Stuffing/Cont (MT):</label>
                                    <input type="number"
                                        name="packing_items[{{ $pIdx }}][stuffing_in_container]"
                                        class="form-control stuffing" step="0.001" required
                                        value="{{ $item->stuffing_in_container }}">
                                </div>
                            </div>
                            <div class="col-md-2 col-containers">
                                <div class="form-group">
                                    <label>Containers:</label>
                                    <input type="number"
                                        name="packing_items[{{ $pIdx }}][no_of_containers]"
                                        class="form-control containers" value="{{ $item->no_of_containers }}"
                                        required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Rate/Ton:</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][rate]"
                                        class="form-control rate-per-ton" step="0.01"
                                        value="{{ $item->rate }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Amount:</label>
                                    <input type="number" name="packing_items[{{ $pIdx }}][amount]"
                                        class="form-control item-amount" value="{{ $item->amount }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Min Weight Empty Bags (G):</label>
                                    <input type="number"
                                        name="packing_items[{{ $pIdx }}][min_weight_empty_bags]"
                                        class="form-control" step="0.01" required
                                        value="{{ $item->min_weight_empty_bags ?? 0 }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group pi-marking">
                                    <label>Marking/labeling:</label>
                                    <div class="input-group">
                                        <input type="text" name="packing_items[{{ $pIdx }}][marking_labeling]" class="form-control pi-marking-text"
                                            placeholder="Marking / labeling" value="{{ $item->marking_labeling }}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary pi-marking-attach"
                                                title="Attach file (PDF, Docs, Excel, Pictures, TXT)">
                                                <i class="ft-paperclip"></i> Attach
                                            </button>
                                        </div>
                                    </div>
                                    <input type="file" name="packing_items[{{ $pIdx }}][attachment]" class="d-none pi-marking-file"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp,image/*">
                                    <input type="hidden" name="packing_items[{{ $pIdx }}][old_attachment]" class="pi-marking-old" value="{{ $item->attachment }}">
                                    @if ($item->attachment)
                                        <div class="pi-marking-current mt-1">
                                            <span class="badge badge-secondary py-1 px-2 d-inline-flex align-items-center">
                                                <i class="ft-paperclip mr-1"></i> Current:
                                                <a href="{{ asset($item->attachment) }}" target="_blank" class="text-white ml-1 text-truncate"
                                                    style="max-width: 200px;" title="View current file">{{ basename($item->attachment) }}</a>
                                                <a href="javascript:void(0)" class="text-white ml-2 font-weight-bold pi-marking-drop"
                                                    title="Remove current file" style="font-size: 15px; text-decoration: none; line-height: 1;">&times;</a>
                                            </span>
                                        </div>
                                    @endif
                                    <div class="pi-marking-preview mt-1" style="display: none;">
                                        <span class="badge badge-info py-1 px-2 d-inline-flex align-items-center">
                                            <i class="ft-file mr-1"></i>
                                            <span class="pi-marking-name text-truncate" style="max-width: 250px;"></span>
                                            <a href="javascript:void(0)" class="text-white ml-2 font-weight-bold pi-marking-remove"
                                                title="Remove attachment" style="font-size: 15px; text-decoration: none; line-height: 1;">&times;</a>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Master Packing Section -->
                        <div class="mt-4">
                            <div class="border rounded master-packing-box">
                                <div
                                    class="bg-light d-flex justify-content-between align-items-center py-2 px-2 border-bottom">
                                    <h6 class="mb-0 font-weight-bold">Master Packing #01</h6>
                                    <button type="button" class="btn btn-sm btn-info add-sub-packing-item"
                                        data-index="{{ $pIdx }}">
                                        <i class="ft-plus"></i> Add Master Packing Item
                                    </button>
                                </div>
                                <div class="p-0">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm mb-0 text-nowrap">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th style="min-width: 150px;">Bag Type</th>
                                                    <th style="min-width: 120px;">Bag Size</th>
                                                    <th style="min-width: 120px;">Packing Size (kg)</th>
                                                    <th style="min-width: 150px;">Primary Bags fit in master bag</th>
                                                    <th style="min-width: 90px;">No. of Bags</th>
                                                    <th style="min-width: 100px;">Empty Bags %</th>
                                                    <th style="min-width: 90px;">Empty Bags</th>
                                                    <th style="min-width: 100px;">Extra Bags %</th>
                                                    <th style="min-width: 90px;">Extra Bags</th>
                                                    <th style="min-width: 100px;">Empty Bag Weight (g)</th>
                                                    <th style="min-width: 90px;">Total Bags</th>
                                                    <th style="min-width: 120px;">Stitching</th>
                                                    <th style="min-width: 120px;">Bag Color</th>
                                                    <th style="min-width: 120px;">Brand</th>
                                                    <th style="min-width: 120px;">Thread Color</th>
                                                    <th style="min-width: 150px;">Attachment</th>
                                                    <th style="min-width: 80px;" class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody class="sub-packing-items-container"
                                                data-index="{{ $pIdx }}">
                                                @foreach ($item->subItems as $sIdx => $sub)
                                                    <tr class="sub-packing-item">
                                                        <td>
                                                            <select
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][bag_type_id]"
                                                                class="form-control form-control-sm select2">
                                                                <option value="">Select Bag Type</option>
                                                                @foreach ($bagTypes as $bt)
                                                                    <option value="{{ $bt->id }}"
                                                                        {{ $sub->bag_type_id == $bt->id ? 'selected' : '' }}>
                                                                        {{ $bt->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][bag_size_id]"
                                                                class="form-control form-control-sm select2 sub-bag-size-id">
                                                                <option value="">Select Bag Size</option>
                                                                @foreach ($bagSizes as $sz)
                                                                    <option value="{{ $sz->id }}"
                                                                        data-size="{{ $sz->size }}"
                                                                        {{ $sub->bag_size_id == $sz->id ? 'selected' : '' }}>
                                                                        {{ $sz->size }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][packing_size]"
                                                                class="form-control form-control-sm sub-packing-size"
                                                                value="{{ $sub->packing_size ?? 0 }}" min="0"
                                                                step="0.01"></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][no_of_primary_bags]"
                                                                class="form-control form-control-sm sub-no-of-primary-bags"
                                                                value="{{ $sub->no_of_primary_bags }}"></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][no_of_bags]"
                                                                class="form-control form-control-sm sub-no-of-bags"
                                                                value="{{ $sub->no_of_bags }}" readonly></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][empty_bags_percentage]"
                                                                class="form-control form-control-sm sub-empty-bags-percentage"
                                                                value="{{ $sub->empty_bags_percentage ?? 0 }}"
                                                                step="0.01" min="0" max="100"></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][empty_bags]"
                                                                class="form-control form-control-sm sub-empty-bags"
                                                                value="{{ $sub->empty_bags }}"></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][extra_bags_percentage]"
                                                                class="form-control form-control-sm sub-extra-bags-percentage"
                                                                value="{{ $sub->extra_bags_percentage ?? 0 }}"
                                                                step="0.01" min="0" max="100"></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][extra_bags]"
                                                                class="form-control form-control-sm sub-extra-bags"
                                                                value="{{ $sub->extra_bags }}"></td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][empty_bag_weight]"
                                                                class="form-control form-control-sm sub-empty-bag-weight"
                                                                step="0.01" value="{{ $sub->empty_bag_weight }}">
                                                        </td>
                                                        <td><input type="number"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][total_bags]"
                                                                class="form-control form-control-sm sub-total-bags"
                                                                value="{{ $sub->total_bags }}" readonly></td>
                                                        <td>
                                                            <select
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][stitching_id]"
                                                                class="form-control form-control-sm select2">
                                                                <option value="">Select</option>
                                                                @foreach ($stitchings as $st)
                                                                    <option value="{{ $st->id }}"
                                                                        {{ $sub->stitching_id == $st->id ? 'selected' : '' }}>
                                                                        {{ $st->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][bag_color_id]"
                                                                class="form-control form-control-sm select2">
                                                                <option value="">Select</option>
                                                                @foreach ($bagColors as $c)
                                                                    <option value="{{ $c->id }}"
                                                                        {{ $sub->bag_color_id == $c->id ? 'selected' : '' }}>
                                                                        {{ $c->color }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][brand_id]"
                                                                class="form-control form-control-sm select2">
                                                                <option value="">Select</option>
                                                                @foreach ($brands as $b)
                                                                    <option value="{{ $b->id }}"
                                                                        {{ $sub->brand_id == $b->id ? 'selected' : '' }}>
                                                                        {{ $b->name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][thread_color_id]"
                                                                class="form-control form-control-sm select2">
                                                                <option value="">Select</option>
                                                                @foreach ($threadColors as $tc)
                                                                    <option value="{{ $tc->id }}"
                                                                        {{ $sub->thread_color_id == $tc->id ? 'selected' : '' }}>
                                                                        {{ $tc->color }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input type="hidden"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][old_attachment]"
                                                                value="{{ $sub->attachment }}">
                                                            <input type="file"
                                                                name="packing_items[{{ $pIdx }}][sub_items][{{ $sIdx }}][attachment]"
                                                                class="form-control form-control-sm">
                                                            @if ($sub->attachment)
                                                                <small><a
                                                                        href="{{ asset('storage/' . $sub->attachment) }}"
                                                                        target="_blank">View File</a></small>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            <button type="button"
                                                                class="btn btn-sm btn-danger remove-sub-item"><i
                                                                    class="ft-x"></i></button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 mb-3">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Update Export Order</button>
        </div>
    </div>
</form>

<link href="{{ versioned_asset('management/vendor/summernote/0.8.20/summernote-lite.min.css') }}" rel="stylesheet">
<script src="{{ versioned_asset('management/vendor/summernote/0.8.20/summernote-lite.min.js') }}"></script>

<script>
    function initializeExportOrderEditForm() {
        if (typeof $.fn.select2 === 'undefined' || typeof $.fn.summernote === 'undefined') {
            setTimeout(initializeExportOrderEditForm, 200);
            return;
        }

        const $form = $('#ajaxSubmit');
        if ($form.data('eo-edit-initialized')) {
            return;
        }
        $form.data('eo-edit-initialized', true);

        $form.on('submit', function() {
            // Disabled fields are not submitted, so enable them only while the
            // form data is collected, then lock them again (e.g. after a validation error)
            let locked = $('select[name="buyer_id"], select[name="product_id"], select[name="product_hs_code"]').filter(':disabled');
            locked.prop('disabled', false);
            setTimeout(function() {
                locked.prop('disabled', true);
            }, 0);
        });

        function updateDocumentsList() {
            var items = [];
            $('.document-checkbox:checked').each(function() {
                items.push('<li>' + $(this).val() + '</li>');
            });

            if (items.length > 0) {
                $('#documents_to_be_provided').val('<ol>' + items.join('') + '</ol>');
            } else {
                $('#documents_to_be_provided').val('');
            }
        }

        $(document).on('change', '.document-checkbox', function() {
            updateDocumentsList();
        });

        var currentEditDocCountryId = $('select[name="origin_country_id"]').val();

        function loadDocumentsByCountryEdit(countryId) {
            if (countryId && countryId === currentEditDocCountryId) {
                return;
            }
            currentEditDocCountryId = countryId;

            var $checklist = $('.documents-checklist');
            if (!countryId) {
                $checklist.html(
                    '<p class="text-muted mb-0 small p-1">Please select an Origin Country to view required documents.</p>'
                    );
                updateDocumentsList();
                return;
            }

            $checklist.html(
                '<div class="text-center p-2 text-muted small"><i class="fa fa-spinner fa-spin"></i> Loading documents...</div>'
                );

            $.ajax({
                url: "{{ route('export-order.documents-by-country') }}",
                type: 'GET',
                data: {
                    country_id: countryId
                },
                success: function(response) {
                    var hasReq = response.re_documents && response.re_documents.length > 0;
                    var hasOpt = response.opt_documents && response.opt_documents.length > 0;

                    if (response.success && (hasReq || hasOpt)) {
                        var html = '';

                        // Required Documents
                        if (hasReq) {
                            html += '<div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Required Documents:</div>';
                            $.each(response.re_documents, function(index, doc) {
                                html += '<div class="custom-control custom-checkbox mb-1">';
                                html += '  <input type="checkbox" class="custom-control-input document-checkbox"';
                                html += '    id="doc_' + doc.id + '" value="' + doc.name + '" checked disabled>';
                                html += '  <label class="custom-control-label" for="doc_' + doc.id + '">' + doc.name + ' <small class="text-danger font-weight-bold ml-1">(Required)</small></label>';
                                html += '</div>';
                            });
                        }

                        // Optional Documents (uncheck by default on origin change)
                        if (hasOpt) {
                            if (hasReq) {
                                html += '<hr class="my-2">';
                            }
                            html += '<div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Optional Documents:</div>';
                            $.each(response.opt_documents, function(index, doc) {
                                html += '<div class="custom-control custom-checkbox mb-1">';
                                html += '  <input type="checkbox" class="custom-control-input document-checkbox"';
                                html += '    id="doc_' + doc.id + '" value="' + doc.name + '">';
                                html += '  <label class="custom-control-label" for="doc_' + doc.id + '">' + doc.name + ' <small class="text-muted ml-1">(Optional)</small></label>';
                                html += '</div>';
                            });
                        }

                        $checklist.html(html);
                    } else {
                        $checklist.html(
                            '<p class="text-muted mb-0 small p-1">No documents configured for this country.</p>'
                        );
                    }
                    updateDocumentsList();
                },
                error: function() {
                    $checklist.html('<p class="text-danger mb-0 small p-1">Failed to load documents.</p>');
                    updateDocumentsList();
                }
            });
        }

        $(document).on('change change.select2', 'select[name="origin_country_id"]', function() {
            loadDocumentsByCountryEdit($(this).val());
        });

        // Initialize on load to ensure hidden input matches checked boxes
        updateDocumentsList();

        const defaultCompanyId = '{{ auth()->user()->current_company_id }}';
        const savedBeneficiaryBankId =
            '{{ $exportOrder->customer_bank_type && $exportOrder->customer_bank_id ? $exportOrder->customer_bank_type . '_' . $exportOrder->customer_bank_id : '' }}';
        const savedCorrespondentBankId = '{{ old('correspondent_bank_id', $exportOrder->correspondent_bank_id) }}';

        $('#packingDetailsSection').insertAfter('#packingDetailsAnchor');

        const summernoteOptions = {
            placeholder: 'Enter details here...',
            tabsize: 2,
            height: 200,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        };

        $('#shipping_instructions, #other_condition, #force_majure, #application_law, #additional_info, #confidentiality')
            .summernote(summernoteOptions);

        // Initialize Select2
        $('.select2').select2({
            width: '100%'
        });

        // Lock fields if quotation or export soda is already selected (on load)
        if ($('#quotationSelect').val() || $('#exportSodaSelect').val()) {
            $('select[name="buyer_id"], select[name="product_id"]').prop('disabled', true).addClass('readonly-select');
        }

        function renderSpecificationsTable(specs) {
            if (!specs || specs.length === 0) {
                $('#productSpecs').html(
                    '<div class="alert bg-light-warning mb-2 alert-light-warning" role="alert"><i class="ft-info mr-1"></i><strong>No specifications found!</strong> No product specifications available for the selected product.</div>'
                );
                $('#specificationsSection').show();
                return;
            }

            let rows = '';
            specs.forEach(function(spec, index) {
                let typeId = spec.product_slab_type_id || spec.id || '';
                let specName = spec.spec_name || '';
                let uom = spec.uom || '';
                let val = (spec.spec_value !== undefined && spec.spec_value !== null) ? spec.spec_value : 0;
                let vType = (spec.value_type === 'max') ? 'max' : 'min';

                rows += `
                    <tr>
                        <td>
                            <strong>${specName}</strong>
                            <input type="hidden" name="specifications[${index}][product_slab_type_id]" value="${typeId}">
                            <input type="hidden" name="specifications[${index}][spec_name]" value="${specName}">
                            <input type="hidden" name="specifications[${index}][uom]" value="${uom}">
                        </td>
                        <td>
                            <fieldset>
                                <div class="input-group">
                                    <input type="text" name="specifications[${index}][spec_value]" value="${val}"
                                        class="form-control form-control-sm spec-value-input" placeholder="Enter value">
                                    <div class="input-group-prepend">
                                        <button class="btn btn-secondary" type="button">${uom || '-'}</button>
                                    </div>
                                </div>
                            </fieldset>
                        </td>
                        <td>
                            <select name="specifications[${index}][value_type]" class="form-control">
                                <option value="min" ${vType === 'min' ? 'selected' : ''}>Minimum</option>
                                <option value="max" ${vType === 'max' ? 'selected' : ''}>Maximum</option>
                            </select>
                        </td>
                    </tr>
                `;
            });

            let html = `
                <div class="specifications-table">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th width="50%">Specification Name</th>
                                    <th width="20%">Value</th>
                                    <th width="30%">UOM</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rows}
                            </tbody>
                        </table>
                    </div>
                </div>
                <style>
                    .specifications-table { margin-top: 15px; }
                    .specifications-table .table { font-size: 14px; }
                    .specifications-table .table td { vertical-align: middle; padding: 10px 8px; }
                    .spec-value-input { min-width: 120px; text-align: center; font-weight: 500; }
                </style>
            `;

            $('#productSpecs').html(html);
            $('#specificationsSection').show();
        }

        // Product selection
        // HS CODE follows the selected product (products.hs_code) and stays locked.
        // attr() is used, not data(), so a code like "1006.30" is not turned into a number.
        function syncProductHsCode() {
            const code = $('#productSelect').find(':selected').attr('data-hs-code') || '';
            const hsSelect = $('select[name="product_hs_code"]');
            if (code && hsSelect.find('option').filter(function() { return this.value === code; }).length === 0) {
                hsSelect.append(new Option(code, code));
            }
            hsSelect.val(code).trigger('change.select2');
        }
        $('#productSelect').on('change', syncProductHsCode);

        $('#productSelect').on('change', function() {
            var productId = $(this).val();
            var productName = $(this).find(':selected').text();
            if (productId) {
                $('#visualName').val(productName);
                if (window.pendingSpecs && window.pendingSpecs.length > 0) {
                    renderSpecificationsTable(window.pendingSpecs);
                    window.pendingSpecs = null;
                } else {
                    $.get("{{ route('get.product_specs.export', '') }}/" + productId, function(data) {
                        $('#productSpecs').html(data);
                        $('#specificationsSection').show();
                    });
                }
            } else {
                $('#visualName').val('');
                $('#specificationsSection').hide();
            }
        });

        function loadSodaDetails(sodaId) {
            if (!sodaId) return;
            $.get("{{ route('export-order.get-quotation-details', '') }}/" + sodaId, function(data) {
                clearFormFields();

                // Ensure quotation is selected from response if available
                if (data.quotation_id && $('#quotationSelect').val() != data.quotation_id) {
                    isFiltering = true;
                    $('#quotationSelect').val(data.quotation_id).trigger('change.select2');
                    isFiltering = false;
                }

                fillFormFromData(data);
            }).fail(function(xhr) {
                console.error("Error loading export soda details:", xhr);
            });
        }

        function clearFormFields() {
            $('select[name="buyer_id"]').val('').trigger('change').prop('disabled', false).removeClass(
                'readonly-select');
            $('#productSelect').val('').trigger('change').prop('disabled', false).removeClass('readonly-select');
            $('#visualName').val('');
            $('#companyId').val(defaultCompanyId);
            loadCompanyBanks(defaultCompanyId);

            $('input[name="shipment_delivery_date_from"]').val('');
            $('input[name="shipment_delivery_date_to"]').val('');

            $('select[name="incoterm_id"], select[name="packing_type"], select[name="mode_of_term_id"], select[name="mode_of_transport_id"], select[name="origin_country_id"], select[name="port_of_discharge_id"], select[name="port_of_loading_id"], select[name="product_hs_code"], select[name="partial_payment"], select[name="transhipment"], select[name="part_shipment"], select[name="insurance_covered_by"], select[name="currency_id"]')
                .val('').trigger('change');

            $('input[name="advance_payment"], input[name="payment_days"], input[name="currency_rate"], #currencyRate')
                .val('');
            $('#commission_percentage, #commission_amount_per_ton, #commission').val('');
            commissionMode = null;

            let container = $('#packingItemsContainer');
            let firstRow = container.find('.packing-item').first();
            container.find('.packing-item').not(':first').remove();
            firstRow.find('.sub-packing-items-container').empty();
            firstRow.find('input').not('[type="file"]').val(0);
            firstRow.find('input[type="file"]').val('');
            firstRow.find('.pi-marking-text, .pi-marking-old').val('');
            firstRow.find('.pi-marking-file').val('');
            firstRow.find('.pi-marking-preview').hide();
            firstRow.find('.pi-marking-current').remove();
            firstRow.find('select').val('').trigger('change.select2');

            reindexAll();
            calculateGrandTotals();
            togglePackingTypeColumns();

            $('#productSpecs').html(
                '<div class="alert bg-light-warning mb-2 alert-light-warning" role="alert"><i class="ft-info mr-1"></i><strong>No specifications found!</strong> Please select a commodity/product first!</div>'
            );
            $('#specificationsSection').hide();
        }

        function addPackingRowsFromData(items) {
            let container = $('#packingItemsContainer');
            let firstRow = container.find('.packing-item').first();

            // Remove all rows except the first
            container.find('.packing-item').not(':first').remove();

            items.forEach(function(item, index) {
                let row;
                if (index === 0) {
                    row = firstRow;
                } else {
                    row = firstRow.clone();
                    row.attr('data-index', index);
                    row.find('.packing-row-title').text('Packing Row #' + (index + 1));
                    row.find('.select2-container').remove();
                    // select2 ke clone hue attributes hatao (tabindex="-1" reh jaye to Tab dropdowns ko skip karta hai)
                    row.find('select').removeClass('select2-hidden-accessible')
                        .removeAttr('data-select2-id aria-hidden tabindex').show();
                    row.find('select option').removeAttr('data-select2-id');
                    row.find('.sub-packing-items-container').empty();
                    row.find('input').not('[type="file"]').val(0);
                    row.find('input[type="file"]').val('');
                    row.find('.pi-marking-text, .pi-marking-old').val('');
                    row.find('.pi-marking-file').val('');
                    row.find('.pi-marking-preview').hide();
                    row.find('.pi-marking-current').remove();
                    row.find('input[type="date"]').val('');
                    row.find('select').val('');
                    row.find('.sub-packing-items-container').empty().attr('data-index', index);
                    row.find('.add-sub-packing-item').attr('data-index', index);
                    row.appendTo(container);
                    row.find('.select2').select2({
                        width: '100%'
                    });
                }

                row.find('input[type="number"]').val(0);
                row.find('select').val('').trigger('change.select2');
                row.find('.sub-packing-items-container').empty();

                // Set select dropdowns
                if (item.brand_id)
                    row.find('select[name*="][brand_id]"]').first().val(item.brand_id).trigger(
                        'change.select2');
                if (item.bag_type_id)
                    row.find('select[name*="bag_type_id"]').val(item.bag_type_id).trigger('change.select2');
                if (item.bag_packing_id)
                    row.find('select[name*="bag_packing_id"]').val(item.bag_packing_id).trigger(
                        'change.select2');
                if (item.bag_condition_id)
                    row.find('select[name*="bag_condition_id"]').val(item.bag_condition_id).trigger(
                        'change.select2');
                if (item.bag_color_id)
                    row.find('select[name*="bag_color_id"]').first().val(item.bag_color_id).trigger(
                        'change.select2');
                if (item.thread_color_id)
                    row.find('select[name*="thread_color_id"]').first().val(item.thread_color_id).trigger(
                        'change.select2');
                if (item.stitching_id)
                    row.find('select[name*="stitching_id"]').first().val(item.stitching_id).trigger(
                        'change.select2');

                // Set numeric inputs
                if (item.bag_size) row.find('input.bag-size').val(item.bag_size);
                applyPackingSize(row, false);
                if (item.metric_tons) row.find('input.metric-tons').val(item.metric_tons);
                if (item.no_of_bags) row.find('input.no_of_bags').val(item.no_of_bags);
                if (item.extra_bags) row.find('input.extra-bags').val(item.extra_bags);
                if (item.empty_bags) row.find('input.empty-bags').val(item.empty_bags);
                if (item.extra_bags_percentage) row.find('input.extra-bags-percentage').val(item
                    .extra_bags_percentage);
                if (item.empty_bags_percentage) row.find('input.empty-bags-percentage').val(item
                    .empty_bags_percentage);
                if (item.stuffing_in_container) row.find('input.stuffing').val(item.stuffing_in_container);
                if (item.no_of_containers) row.find('input.containers').val(item.no_of_containers);
                if (item.rate) row.find('input.rate-per-ton').val(item.rate);
                if (item.min_weight_empty_bags) row.find('input[name*="[min_weight_empty_bags]"]').val(item
                    .min_weight_empty_bags);
                if (item.marking_labeling) row.find('.pi-marking-text').val(item.marking_labeling);

                row.find(
                    'input.metric-tons, input.bag-size, input.no_of_bags, .extra-bags, .empty-bags, .extra-bags-percentage, .empty-bags-percentage'
                ).trigger('input');
            });

            reindexAll();
            togglePackingTypeColumns();
        }

        function fillFormFromData(data) {
            // Basic fields
            $('#companyId').val(data.company_id || defaultCompanyId);
            loadCompanyBanks($('#companyId').val(), '', '');

            // Specifications set upfront so product change handler has access or renders directly
            if (data.specifications && data.specifications.length > 0) {
                window.pendingSpecs = data.specifications;
                renderSpecificationsTable(data.specifications);
            } else {
                window.pendingSpecs = null;
            }

            if (data.buyer_id) $('select[name="buyer_id"]').val(data.buyer_id).trigger('change').prop('disabled', true)
                .addClass('readonly-select');
            if (data.product_id) $('select[name="product_id"]').val(data.product_id).trigger('change').prop('disabled',
                true).addClass('readonly-select');
            if (data.visual_name) $('input[name="visual_name"], #visualName').val(data.visual_name);

            // Dates
            if (data.shipment_delivery_date_from) $('input[name="shipment_delivery_date_from"]').val(data
                .shipment_delivery_date_from);
            if (data.shipment_delivery_date_to) $('input[name="shipment_delivery_date_to"]').val(data
                .shipment_delivery_date_to);

            // Export sidebar dropdowns
            if (data.incoterm_id) $('select[name="incoterm_id"]').val(data.incoterm_id).trigger('change');
            if (data.packing_type) $('select[name="packing_type"]').val(data.packing_type).trigger('change');
            if (data.mode_of_term_id) $('select[name="mode_of_term_id"]').val(data.mode_of_term_id).trigger(
                'change.select2');
            if (data.mode_of_transport_id) $('select[name="mode_of_transport_id"]').val(data.mode_of_transport_id)
                .trigger('change.select2');
            if (data.origin_country_id) $('select[name="origin_country_id"]').val(data.origin_country_id).trigger(
                'change.select2');
            if (data.port_of_discharge_id) $('select[name="port_of_discharge_id"]').val(data.port_of_discharge_id)
                .trigger('change.select2');
            if (data.port_of_loading_id) $('select[name="port_of_loading_id"]').val(data.port_of_loading_id).trigger(
                'change.select2');
            if (data.partial_payment) $('select[name="partial_payment"]').val(data.partial_payment).trigger(
                'change.select2');
            if (data.transhipment) $('select[name="transhipment"]').val(data.transhipment).trigger('change.select2');
            if (data.part_shipment) $('select[name="part_shipment"]').val(data.part_shipment).trigger('change.select2');
            if (data.insurance_covered_by) $('select[name="insurance_covered_by"]').val(data.insurance_covered_by)
                .trigger('change.select2');

            // Export sidebar numeric fields
            if (data.advance_payment !== null && data.advance_payment !== undefined) $('input[name="advance_payment"]').val(data.advance_payment);
            if (data.payment_days !== null && data.payment_days !== undefined) $('input[name="payment_days"]').val(data.payment_days);
            if (data.currency_id) $('select[name="currency_id"]').val(data.currency_id).trigger('change.select2');
            if (data.currency_rate) $('input[name="currency_rate"], #currencyRate').val(data.currency_rate);

            // Packing rows
            if (data.packing_items && data.packing_items.length > 0) {
                addPackingRowsFromData(data.packing_items);
            }

            commissionMode = null;
            $('#commission_percentage').val(data.commission_percentage || 0);
            $('#commission_amount_per_ton').val(data.commission_amount_per_ton || 0);
            $('#commission').val(data.commission || 0);
            calculateGrandTotals();
            togglePackingTypeColumns();

            // Specifications
            if (data.specifications && data.specifications.length > 0) {
                window.pendingSpecs = data.specifications;
            }
        }

        // Clone all Export Soda options on load for filtering
        const allExportSodaOptions = $('#exportSodaSelect option').clone();
        let isFiltering = false;

        function filterSodaOptions(preserveSelection = false) {
            let selectedQuotationId = $('#quotationSelect').val();
            let exportSodaSelect = $('#exportSodaSelect');
            let currentSodaVal = exportSodaSelect.val();

            isFiltering = true;
            exportSodaSelect.empty().append('<option value="">Select Export Soda</option>');

            if (!selectedQuotationId) {
                // Show ALL export sodas when no quotation is selected
                allExportSodaOptions.each(function() {
                    if ($(this).val() !== "") {
                        exportSodaSelect.append($(this).clone());
                    }
                });
                exportSodaSelect.val(currentSodaVal).trigger('change.select2');
            } else {
                // Filter export sodas belonging to this quotation
                let matchingCount = 0;
                let singleSodaVal = null;

                allExportSodaOptions.each(function() {
                    let qId = $(this).data('quotation-id');
                    if ($(this).val() !== "" && qId == selectedQuotationId) {
                        exportSodaSelect.append($(this).clone());
                        matchingCount++;
                        if (!singleSodaVal) singleSodaVal = $(this).val();
                    }
                });

                // Check if quotation directly points to soda via data-soda-id
                let directSodaId = $('#quotationSelect option:selected').data('soda-id');
                if (directSodaId && exportSodaSelect.find(`option[value="${directSodaId}"]`).length === 0) {
                    allExportSodaOptions.each(function() {
                        if ($(this).val() == directSodaId) {
                            exportSodaSelect.append($(this).clone());
                            matchingCount++;
                            if (!singleSodaVal) singleSodaVal = directSodaId;
                        }
                    });
                }

                if (currentSodaVal && exportSodaSelect.find(`option[value="${currentSodaVal}"]`).length > 0) {
                    exportSodaSelect.val(currentSodaVal).trigger('change.select2');
                } else if (!preserveSelection && matchingCount === 1) {
                    // Auto-select the only matching soda and load details
                    exportSodaSelect.val(singleSodaVal).trigger('change.select2');
                    loadSodaDetails(singleSodaVal);
                } else {
                    exportSodaSelect.val('').trigger('change.select2');
                    // Pehle se selected sauda is quotation me nahi raha -> uski bhari hui details bhi saaf karo
                    // ('change.select2' sirf UI update karta hai, sauda ka 'change' handler nahi chalata)
                    if (currentSodaVal && !preserveSelection) clearFormFields();
                }
            }
            isFiltering = false;
        }

        // When Quotation is selected, filter Export Soda dropdown
        $('#quotationSelect').on('change', function() {
            if (isFiltering) return;
            filterSodaOptions(false);
        });

        // When Export Soda is selected, auto-select Quotation if needed, and fill form details
        $('#exportSodaSelect').on('change', function() {
            if (isFiltering) return;
            let sodaId = $(this).val();
            if (!sodaId) {
                clearFormFields();
                return;
            }

            // Auto-select linked Quotation if not selected or different
            let linkedQuotationId = $(this).find(':selected').data('quotation-id');
            let currentQuotationVal = $('#quotationSelect').val();

            if (linkedQuotationId && linkedQuotationId != currentQuotationVal) {
                isFiltering = true;
                $('#quotationSelect').val(linkedQuotationId).trigger('change.select2');
                isFiltering = false;
            }

            loadSodaDetails(sodaId);
        });

        // If quotation was selected on initial load, filter the soda options without wiping the loaded form
        if ($('#quotationSelect').val()) {
            filterSodaOptions(true);
        }

        // Packing Row Management
        $('#addPackingItem').click(function() {
            const container = $('#packingItemsContainer');
            const rowCount = container.find('.packing-item').length;
            const newRow = container.find('.packing-item').first().clone();

            newRow.attr('data-index', rowCount);
            newRow.find('.packing-row-title').text('Packing Row #' + (rowCount + 1));

            // Thorough Select2 Cleanup
            newRow.find('.select2-container').remove();
            newRow.find('select').each(function() {
                $(this).removeClass('select2-hidden-accessible');
                $(this).removeAttr('data-select2-id');
                $(this).removeAttr('aria-hidden');
                $(this).removeAttr('tabindex');
                $(this).val('');
                $(this).show();
                $(this).find('option').removeAttr('data-select2-id');
            });

            // Resets
            newRow.find('input[type="number"]').val(0);
            newRow.find('.bag-size').prop('readonly', true);
            newRow.find('input[type="text"], input[type="date"]').val('');
            newRow.find('input[type="hidden"]').val('');
            newRow.find('.pi-marking-text, .pi-marking-old').val('');
            newRow.find('.pi-marking-file').val('');
            newRow.find('.pi-marking-preview').hide();
            newRow.find('.pi-marking-current').remove();

            newRow.find('.sub-packing-items-container').empty().attr('data-index', rowCount);
            newRow.find('.add-sub-packing-item').attr('data-index', rowCount);

            container.append(newRow);

            // Re-index names and indices
            reindexAll();

            // Initialize Select2 on the new row AFTER re-indexing to ensure correct internal mapping
            newRow.find('.select2').select2({
                width: '100%'
            });
            togglePackingTypeColumns();
        });

        $(document).off('click', '.remove-packing-item').on('click', '.remove-packing-item', function() {
            if ($('.packing-item').length > 1) {
                $(this).closest('.packing-item').remove();
                reindexAll();
                calculateGrandTotals();
            } else {
                alert('At least one packing row is required.');
            }
        });

        // Master Packing (Sub-item) Management
        $(document).off('click', '.add-sub-packing-item').on('click', '.add-sub-packing-item', function() {
            const parentIndex = $(this).attr('data-index');
            const container = $(this).closest('.master-packing-box').find('.sub-packing-items-container');
            const subIndex = container.find('tr').length;

            const html = `
                <tr class="sub-packing-item">
                    <td>
                        <select name="packing_items[${parentIndex}][sub_items][${subIndex}][bag_type_id]" class="form-control form-control-sm select2">
                            <option value="">Select Bag Type</option>
                            @foreach ($bagTypes as $bt)
                                <option value="{{ $bt->id }}">{{ $bt->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="packing_items[${parentIndex}][sub_items][${subIndex}][bag_size_id]" class="form-control form-control-sm select2 sub-bag-size-id">
                            <option value="">Select Bag Size</option>
                            @foreach ($bagSizes as $sz)
                                <option value="{{ $sz->id }}" data-size="{{ $sz->size }}">{{ $sz->size }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][packing_size]" class="form-control form-control-sm sub-packing-size" value="0" min="0" step="0.01"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][no_of_primary_bags]" class="form-control form-control-sm sub-no-of-primary-bags" value="0"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][no_of_bags]" class="form-control form-control-sm sub-no-of-bags" value="0" readonly></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][empty_bags_percentage]" class="form-control form-control-sm sub-empty-bags-percentage" value="0" step="0.01" min="0" max="100"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][empty_bags]" class="form-control form-control-sm sub-empty-bags" value="0"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][extra_bags_percentage]" class="form-control form-control-sm sub-extra-bags-percentage" value="0" step="0.01" min="0" max="100"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][extra_bags]" class="form-control form-control-sm sub-extra-bags" value="0"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][empty_bag_weight]" class="form-control form-control-sm sub-empty-bag-weight" value="0" min="0" step="0.01"></td>
                    <td><input type="number" name="packing_items[${parentIndex}][sub_items][${subIndex}][total_bags]" class="form-control form-control-sm sub-total-bags" value="0" readonly></td>
                    <td>
                        <select name="packing_items[${parentIndex}][sub_items][${subIndex}][stitching_id]" class="form-control form-control-sm select2">
                            <option value="">Select</option>
                            @foreach ($stitchings as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="packing_items[${parentIndex}][sub_items][${subIndex}][bag_color_id]" class="form-control form-control-sm select2">
                            <option value="">Select</option>
                            @foreach ($bagColors as $c) <option value="{{ $c->id }}">{{ $c->color }}</option> @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="packing_items[${parentIndex}][sub_items][${subIndex}][brand_id]" class="form-control form-control-sm select2">
                            <option value="">Select</option>
                            @foreach ($brands as $b) <option value="{{ $b->id }}">{{ $b->name }}</option> @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="packing_items[${parentIndex}][sub_items][${subIndex}][thread_color_id]" class="form-control form-control-sm select2">
                            <option value="">Select</option>
                            @foreach ($threadColors as $tc) <option value="{{ $tc->id }}">{{ $tc->color }}</option> @endforeach
                        </select>
                    </td>
                    <td><input type="file" name="packing_items[${parentIndex}][sub_items][${subIndex}][attachment]" class="form-control form-control-sm"></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-danger remove-sub-item"><i class="ft-x"></i></button>
                    </td>
                </tr>
            `;

            const $html = $(html);
            container.append($html);
            $html.find('.select2').select2({
                width: '100%'
            });
            reindexAll();
        });

        $(document).off('click', '.remove-sub-item').on('click', '.remove-sub-item', function() {
            const row = $(this).closest('.packing-item');
            $(this).closest('tr').remove();
            reindexAll();
            calculateMainRow(row);
        });

        // Extra / Empty Bags % : 0 se kam ya 100 se zyada nahi (capture = calculation se pehle chalta hai)
        if (!window.__bagsPctClamp) {
            window.__bagsPctClamp = true;
            document.addEventListener('input', function(e) {
                var el = e.target;
                if (!el.matches || !el.matches('.extra-bags-percentage, .empty-bags-percentage, .sub-extra-bags-percentage, .sub-empty-bags-percentage')) return;
                var v = parseFloat(el.value);
                if (v > 100) el.value = 100;
                else if (v < 0) el.value = 0;
            }, true);
        }

        // Calculations (JobOrder Style)
        $(document).off('input',
            '.no_of_bags, .bag-size, .metric-tons, .extra-bags, .extra-bags-percentage, .empty-bags, .empty-bags-percentage, .rate-per-ton, .stuffing, .containers'
        ).on('input',
            '.no_of_bags, .bag-size, .metric-tons, .extra-bags, .extra-bags-percentage, .empty-bags, .empty-bags-percentage, .rate-per-ton, .stuffing, .containers',
            function() {
                let sourceField = null;
                if ($(this).hasClass('no_of_bags')) sourceField = 'no_of_bags';
                if ($(this).hasClass('bag-size')) sourceField = 'bag-size';
                if ($(this).hasClass('metric-tons')) sourceField = 'metric-tons';
                if ($(this).hasClass('stuffing')) sourceField = 'stuffing';
                if ($(this).hasClass('containers')) sourceField = 'containers';
                if ($(this).hasClass('empty-bags-percentage')) sourceField = 'empty-bags-percentage';
                if ($(this).hasClass('extra-bags-percentage')) sourceField = 'extra-bags-percentage';

                calculateMainRow($(this).closest('.packing-item'), sourceField);
            });

        $(document).off('input',
            '.sub-packing-size, .sub-no-of-primary-bags, .sub-no-of-bags, .sub-empty-bags, .sub-empty-bags-percentage, .sub-extra-bags, .sub-extra-bags-percentage'
        ).on('input',
            '.sub-packing-size, .sub-no-of-primary-bags, .sub-no-of-bags, .sub-empty-bags, .sub-empty-bags-percentage, .sub-extra-bags, .sub-extra-bags-percentage',
            function() {
                const subRow = $(this).closest('tr');
                const mainRow = $(this).closest('.packing-item');
                let source = 'manual';
                if ($(this).hasClass('sub-empty-bags-percentage')) source = 'empty-percentage';
                if ($(this).hasClass('sub-extra-bags-percentage')) source = 'extra-percentage';
                if ($(this).hasClass('sub-empty-bags')) source = 'empty-bags';
                if ($(this).hasClass('sub-extra-bags')) source = 'extra-bags';
                calculateSubItemNoOfBags(subRow, mainRow, source);
            });

        $(document).off('change', '.sub-bag-size-id').on('change', '.sub-bag-size-id', function() {
            const subRow = $(this).closest('tr');
            const mainRow = $(this).closest('.packing-item');
            calculateSubItemNoOfBags(subRow, mainRow);
        });

        // Bag Size (kg) comes from bag_packings.value and is locked.
        // If the selected packing has no value saved, the user can type it.
        window.applyPackingSize = function(row, isUserChange) {
            const select = row.find('.bag-packing-id');
            const value = select.find('option:selected').data('size');
            const input = row.find('.bag-size');
            if (value !== undefined && value !== null && value !== '') {
                input.val(value).prop('readonly', true);
            } else if (select.val()) {
                if (isUserChange) input.val(0);
                input.prop('readonly', false);
            } else {
                if (isUserChange) input.val(0);
                input.prop('readonly', true);
            }
        };

        $(document).off('change', '.bag-packing-id').on('change', '.bag-packing-id', function() {
            const row = $(this).closest('.packing-item');
            applyPackingSize(row, true);
            row.find('.bag-size').trigger('input');
        });

        // Existing rows: take the size from their packing, recalc only if it changed.
        // Deferred so every input handler below is bound first.
        setTimeout(function() {
            $('#packingItemsContainer .packing-item').each(function() {
                const row = $(this);
                const before = parseFloat(row.find('.bag-size').val()) || 0;
                applyPackingSize(row, false);
                if ((parseFloat(row.find('.bag-size').val()) || 0) !== before) {
                    row.find('.bag-size').trigger('input');
                }
            });
        }, 0);

        $(document).on('input', '.no_of_bags, .bag-size', function() {
            const mainRow = $(this).closest('.packing-item');
            mainRow.find('.sub-packing-item').each(function() {
                calculateSubItemNoOfBags($(this), mainRow);
            });
        });

        function calculateSubItemNoOfBags(subRow, mainRow, source = 'manual') {
            // Primary bags = Packing Size (kg) / main row Bag Size (kg)
            // e.g. 50 kg master bag / 1 kg primary bag = 50 bags
            const packingSize = parseFloat(subRow.find('.sub-packing-size').val()) || 0;
            const mainBagSize = parseFloat(mainRow.find('.bag-size').val()) || 0;
            if (packingSize > 0 && mainBagSize > 0) {
                // small epsilon so 50 / 0.1 gives 500, not 499
                subRow.find('.sub-no-of-primary-bags').val(Math.floor(packingSize / mainBagSize + 1e-9));
            }

            const noOfBagsMain = parseInt(mainRow.find('.no_of_bags').val()) || 0;
            const noOfPrimaryBags = parseInt(subRow.find('.sub-no-of-primary-bags').val()) || 0;

            if (noOfPrimaryBags > 0) {
                // If main no_of_bags exists, suggest a breakdown
                if (noOfBagsMain > 0) {
                    const suggestedBags = Math.floor(noOfBagsMain / noOfPrimaryBags);
                    subRow.find('.sub-no-of-bags').val(suggestedBags);
                }

                const noOfBags = parseInt(subRow.find('.sub-no-of-bags').val()) || 0;
                let emptyBags = parseInt(subRow.find('.sub-empty-bags').val()) || 0;
                let emptyPct = parseFloat(subRow.find('.sub-empty-bags-percentage').val()) || 0;
                let extraBags = parseInt(subRow.find('.sub-extra-bags').val()) || 0;
                let extraPct = parseFloat(subRow.find('.sub-extra-bags-percentage').val()) || 0;

                if (source === 'empty-percentage') {
                    emptyBags = Math.round((noOfBags * emptyPct) / 100);
                    subRow.find('.sub-empty-bags').val(emptyBags);
                } else if (source === 'empty-bags' || source === 'manual') {
                    emptyPct = noOfBags > 0 ? ((emptyBags / noOfBags) * 100).toFixed(2) : 0;
                    subRow.find('.sub-empty-bags-percentage').val(emptyPct);
                }

                if (source === 'extra-percentage') {
                    extraBags = Math.round((noOfBags * extraPct) / 100);
                    subRow.find('.sub-extra-bags').val(extraBags);
                } else if (source === 'extra-bags' || source === 'manual') {
                    extraPct = noOfBags > 0 ? ((extraBags / noOfBags) * 100).toFixed(2) : 0;
                    subRow.find('.sub-extra-bags-percentage').val(extraPct);
                }

                subRow.find('.sub-total-bags').val(noOfBags + emptyBags + extraBags);
            }
        }

        // Removed sumUpSubItemsToMain logic to avoid circular dependency

        function calculateMainRow(row, sourceField = null) {
            let noOfBags = parseInt(row.find('.no_of_bags').val()) || 0;
            let bagSize = parseFloat(row.find('.bag-size').val()) || 0;
            let metricTons = parseFloat(row.find('.metric-tons').val()) || 0;
            let stuffing = parseFloat(row.find('.stuffing').val()) || 0;
            let containers = parseInt(row.find('.containers').val()) || 0;
            var packingType = $('select[name="packing_type"]').val() || '';
            var isBulk = packingType.toLowerCase().indexOf('bulk') !== -1;

            if (sourceField === 'no_of_bags' || sourceField === 'bag-size') {
                metricTons = (noOfBags * bagSize) / 1000;
                row.find('.metric-tons').val(metricTons.toFixed(3));
            } else if (sourceField === 'metric-tons') {
                if (bagSize > 0) {
                    noOfBags = Math.round((metricTons * 1000) / bagSize);
                    row.find('.no_of_bags').val(noOfBags);
                }
            }

            if (!isBulk) {
                // Bi-directional Stuffing & Containers based on MT
                if (sourceField === 'metric-tons' || sourceField === 'no_of_bags' || sourceField === 'bag-size') {
                    if (stuffing > 0) {
                        containers = Math.ceil(metricTons / stuffing);
                        row.find('.containers').val(containers);
                    } else if (containers > 0) {
                        stuffing = metricTons / containers;
                        row.find('.stuffing').val(stuffing.toFixed(3));
                    }
                } else if (sourceField === 'stuffing') {
                    if (stuffing > 0) {
                        containers = Math.ceil(metricTons / stuffing);
                        row.find('.containers').val(containers);
                    }
                } else if (sourceField === 'containers') {
                    if (containers > 0) {
                        stuffing = metricTons / containers;
                        row.find('.stuffing').val(stuffing.toFixed(3));
                    }
                }
            } else {
                row.find('.stuffing, .containers').val(0);
            }

            let extraBags = parseInt(row.find('.extra-bags').val()) || 0;
            let extraPct = parseFloat(row.find('.extra-bags-percentage').val()) || 0;
            let emptyBags = parseInt(row.find('.empty-bags').val()) || 0;
            let emptyPct = parseFloat(row.find('.empty-bags-percentage').val()) || 0;

            if (sourceField === 'empty-bags-percentage') {
                emptyBags = Math.round((noOfBags * emptyPct) / 100);
                row.find('.empty-bags').val(emptyBags);
            } else {
                emptyPct = noOfBags > 0 ? ((emptyBags / noOfBags) * 100).toFixed(2) : 0;
                row.find('.empty-bags-percentage').val(emptyPct);
            }

            if (sourceField === 'extra-bags-percentage') {
                extraBags = Math.round((noOfBags * extraPct) / 100);
                row.find('.extra-bags').val(extraBags);
            } else {
                extraPct = noOfBags > 0 ? ((extraBags / noOfBags) * 100).toFixed(2) : 0;
                row.find('.extra-bags-percentage').val(extraPct);
            }

            if (sourceField === 'bag-size') {
                const size = parseFloat(row.find('.bag-size').val()) || 0;
                const packingSelect = row.find('.bag-packing-id');
                packingSelect.find('option').each(function() {
                    if (parseFloat($(this).data('size')) === size) {
                        packingSelect.val($(this).val()).trigger('change.select2');
                        return false;
                    }
                });
            }

            const totalBags = noOfBags + extraBags + emptyBags;

            row.find('.total-bags').val(totalBags);
            row.find('.total-kgs').val((metricTons * 1000).toFixed(2));

            // Sync with Sub Items
            row.find('.sub-packing-item').each(function() {
                calculateSubItemNoOfBags($(this), row);
            });

            // Financials
            const rate = parseFloat(row.find('.rate-per-ton').val()) || 0;
            const amount = metricTons * rate;
            row.find('.item-amount').val(amount.toFixed(2));

            const currencyRate = parseFloat($('#currencyRate').val()) || 1;
            row.find('.item-amount-pkr').val((amount * currencyRate).toFixed(2));

            // Grand Totals
            calculateGrandTotals();
        }

        // Which commission field the user typed last ("percentage" or "per_ton"); that one stays fixed.
        // Unknown (page load / sauda fill) = keep amount per ton, so a rounded % (0.33) cannot change it (2 -> 1.98).
        var commissionMode = null;

        function calculateGrandTotals() {
            let grandAmount = 0;
            let grandMT = 0;
            $('.packing-item').each(function() {
                grandAmount += parseFloat($(this).find('.item-amount').val()) || 0;
                grandMT += parseFloat($(this).find('.metric-tons').val()) || 0;
            });

            let percentage = parseFloat($('#commission_percentage').val()) || 0;
            let amtPerTon = parseFloat($('#commission_amount_per_ton').val()) || 0;

            let hasPercentage = percentage > 0;
            let hasPerTon = amtPerTon > 0;
            let usePercentage = commissionMode === 'percentage' ? hasPercentage
                : (commissionMode === 'per_ton' ? !hasPerTon : (hasPercentage && !hasPerTon));

            if (usePercentage) {
                let commission = (grandAmount * percentage) / 100;
                $('#commission').val(commission.toFixed(2));
                $('#commission_amount_per_ton').val(grandMT > 0 ? (commission / grandMT).toFixed(2) : 0);
            } else if (hasPerTon) {
                let commission = grandMT * amtPerTon;
                $('#commission').val(commission.toFixed(2));
                $('#commission_percentage').val(grandAmount > 0 ? ((commission / grandAmount) * 100).toFixed(2) : 0);
            }
        }

        $(document).on('input', '#commission_percentage, #commission_amount_per_ton', function() {
            commissionMode = this.id === 'commission_percentage' ? 'percentage' : 'per_ton';
            calculateGrandTotals();
        });

        function reindexAll() {
            $('#packingItemsContainer .packing-item').each(function(pIdx) {
                $(this).attr('data-index', pIdx);
                $(this).find('.packing-row-title').text('Packing Row #' + (pIdx + 1));
                $(this).find('.add-sub-packing-item').attr('data-index', pIdx);

                $(this).find('input, select, textarea').each(function() {
                    let name = $(this).attr('name');
                    if (name) {
                        if (name.includes('[sub_items]')) {
                            name = name.replace(/packing_items\[\d+\]/, `packing_items[${pIdx}]`);
                        } else {
                            name = name.replace(/packing_items\[\d+\]/, `packing_items[${pIdx}]`);
                        }
                        $(this).attr('name', name);
                    }
                });

                $(this).find('.sub-packing-items-container tr').each(function(sIdx) {
                    $(this).find('input, select, textarea').each(function() {
                        let name = $(this).attr('name');
                        if (name) {
                            name = name.replace(/\[sub_items\]\[\d+\]/, `[sub_items][${sIdx}]`);
                            $(this).attr('name', name);
                        }
                    });
                });
            });
        }

        // Currency handling
        $('#currencySelect').on('change', function() {
            let rate = $(this).find(':selected').data('rate') || '';
            $('#currencyRate').val(rate);
            $('.packing-item').each(function() {
                calculateMainRow($(this));
            });
        });

        // Incoterm FOB handling
        $('#incoterm_id').change(function() {
            var selectedOption = $(this).find('option:selected');
            var text = selectedOption.data('name') || '';

            if (text.toUpperCase().includes('FOB')) {
                $('#fob_account_tr').show();
                $('input[name="fob_account"]').prop('required', true);
            } else {
                $('#fob_account_tr').hide();
                $('input[name="fob_account"]').prop('required', false).prop('checked', false);
            }
        });

        // Initial setup for Incoterm required property
        if ($('#fob_account_tr').is(':visible')) {
            $('input[name="fob_account"]').prop('required', true);
        }

        // Bank Details
        function buildBankOption(bank, selectedValue = '', isBeneficiary = false) {
            const value = isBeneficiary ? `shipper_${bank.id}` : `${bank.id}`;
            const selected = value === selectedValue ? 'selected' : '';

            return `<option value="${value}" ${selected}
                data-title="${bank.account_title || ''}"
                data-bank="${bank.bank_name || ''}"
                data-branch="${bank.branch_name || ''}"
                data-branch-code="${bank.branch_code || ''}"
                data-account="${bank.account_number || ''}"
                data-iban="${bank.iban || ''}"
                data-swift-code="${bank.swift_code || ''}"
                data-bank-address="${bank.bank_address || ''}"
                data-description="${bank.description || ''}">
                ${bank.account_title || ''} - ${bank.bank_name || ''}
            </option>`;
        }

        function loadCompanyBanks(companyId, beneficiarySelected = savedBeneficiaryBankId, correspondentSelected =
            savedCorrespondentBankId) {
            $('#bankSelect').html('<option value="">-- Select Bank --</option>').trigger('change');
            $('#correspondentBankSelect').html('<option value="">-- Select Bank --</option>').trigger('change');

            if (!companyId) {
                $('#acc_title, #bank_name, #account_no, #ben_iban, #ben_swift_code, #ben_bank_address, #ben_description')
                    .val('');
                $('#cor_acc_title, #cor_bank_name, #cor_iban, #cor_account_no, #cor_swift_code, #cor_bank_address, #cor_description')
                    .val('');
                return;
            }

            $.get('{{ route('export-order.company-banks', '') }}/' + companyId, function(response) {
                let beneficiaryOptions = '<option value="">-- Select Bank --</option>';
                let correspondentOptions = '<option value="">-- Select Bank --</option>';

                response.forEach(function(bank) {
                    beneficiaryOptions += buildBankOption(bank, beneficiarySelected, true);
                    correspondentOptions += buildBankOption(bank, correspondentSelected, false);
                });

                $('#bankSelect').html(beneficiaryOptions);
                $('#correspondentBankSelect').html(correspondentOptions);

                if (!beneficiarySelected && response.length) {
                    $('#bankSelect').val(`shipper_${response[0].id}`);
                }
                if (!correspondentSelected && response.length) {
                    $('#correspondentBankSelect').val(`${response[0].id}`);
                }

                $('#bankSelect').trigger('change');
                $('#correspondentBankSelect').trigger('change');
            });
        }

        function loadCustomerConsignees(customerId) {
            // Only clear and hide if the buyer changed (not on initial load where we have data-attributes)
            // But actually we are using AJAX to populate, so it's safer to just handle it.
            // On initial load, the HTML already has the options with data attributes.
            // If the buyer is same as current, we might not want to re-fetch, but simple is fine.

            // To avoid clearing on initial load if buyer is same:
            let currentBuyerId = '{{ $exportOrder->buyer_id }}';
            if (customerId == currentBuyerId && $('#consigneeSelect option').length > 1) {
                return;
            }

            $('#consigneeSelect').html('<option value="">-- Select Consignee --</option>').trigger('change');
            $('#consigneeInfoSection').hide();

            if (!customerId) return;

            $.get('{{ route('export-order.customer-consignees', '') }}/' + customerId, function(response) {
                let options = '<option value="">-- Select Consignee --</option>';
                let selectedId = '{{ $exportOrder->consignee_id }}';
                response.forEach(function(cons) {
                    let selected = (selectedId == cons.id) ? 'selected' : '';
                    options += `<option value="${cons.id}" ${selected}
                        data-name="${cons.name}"
                        data-person="${cons.contact_person}"
                        data-contact="${cons.contact}"
                        data-email="${cons.email || ''}"
                        data-address="${cons.address}">
                        ${cons.name} (${cons.contact_person})
                    </option>`;
                });
                $('#consigneeSelect').html(options).trigger('change');
            });
        }

        $('select[name="buyer_id"]').on('change', function() {
            let customerId = $(this).val();
            loadCustomerConsignees(customerId);
        });

        $('#consigneeSelect').on('change', function() {
            let selected = $(this).find(':selected');
            if (!selected.val()) {
                $('#consigneeInfoSection').hide();
                return;
            }
            $('#cons_name').text(selected.data('name') || '');
            $('#cons_person').text(selected.data('person') || '');
            $('#cons_contact').text(selected.data('contact') || '');
            $('#cons_email').text(selected.data('email') || 'N/A');
            $('#cons_address').text(selected.data('address') || '');
            $('#consigneeInfoSection').fadeIn(300);
        });

        $('#bankSelect').on('change', function() {
            let selected = $(this).find(':selected');
            if (!selected.val()) {
                $('#acc_title, #bank_name, #account_no, #ben_iban, #ben_swift_code, #ben_bank_address, #ben_description')
                    .val('');
                return;
            }
            $('#acc_title').val(selected.data('title') || '');
            $('#bank_name').val(selected.data('bank') || '');
            $('#account_no').val(selected.data('account') || '');
            $('#ben_iban').val(selected.data('iban') || '');
            $('#ben_swift_code').val(selected.data('swift-code') || '');
            $('#ben_bank_address').val(selected.data('bank-address') || '');
            $('#ben_description').val(selected.data('description') || '');
        });

        $('#correspondentBankSelect').on('change', function() {
            let selected = $(this).find(':selected');
            if (!selected.val()) {
                $('#cor_acc_title, #cor_bank_name, #cor_iban, #cor_account_no, #cor_swift_code, #cor_bank_address, #cor_description')
                    .val('');
                return;
            }
            $('#cor_acc_title').val(selected.data('title') || '');
            $('#cor_bank_name').val(selected.data('bank') || '');
            $('#cor_iban').val(selected.data('iban') || '');
            $('#cor_account_no').val(selected.data('account') || '');
            $('#cor_swift_code').val(selected.data('swift-code') || '');
            $('#cor_bank_address').val(selected.data('bank-address') || '');
            $('#cor_description').val(selected.data('description') || '');
        });

        // Arrival Locations
        let selectedArrivalLocations = @json($exportOrder->arrival_location_ids ?? []);
        let selectedArrivalSubLocations = @json($exportOrder->arrival_sub_location_ids ?? []);
        selectedArrivalLocations = selectedArrivalLocations.map(String);
        selectedArrivalSubLocations = selectedArrivalSubLocations.map(String);

        function populateArrivalLocations(companyLocationIds, selectedIds = [], selectedSubIds = []) {
            $('#arrivalLocationSelect').empty().trigger('change');
            $('#arrivalSubLocationSelect').empty().trigger('change');
            if (!companyLocationIds || companyLocationIds.length === 0) return;
            $.post('/export/get-arrival-locations', {
                company_location_ids: companyLocationIds,
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(response) {
                let options = '';
                response.forEach(function(location) {
                    let locId = String(location.id);
                    options +=
                        `<option value="${locId}" ${selectedIds.includes(locId) ? 'selected' : ''}>${location.name}</option>`;
                });
                $('#arrivalLocationSelect').html(options).trigger('change');
                if (selectedIds.length > 0) populateArrivalSubLocations(selectedIds, selectedSubIds);
            });
        }

        function populateArrivalSubLocations(arrivalLocationIds, selectedIds = []) {
            $('#arrivalSubLocationSelect').empty().trigger('change');
            if (!arrivalLocationIds || arrivalLocationIds.length === 0) return;
            $.post('/export/get-arrival-sub-locations', {
                arrival_location_ids: arrivalLocationIds,
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(response) {
                let options = '';
                response.forEach(function(sub) {
                    let subId = String(sub.id);
                    options +=
                        `<option value="${subId}" ${selectedIds.includes(subId) ? 'selected' : ''}>${sub.name}</option>`;
                });
                $('#arrivalSubLocationSelect').html(options).trigger('change');
            });
        }

        $('#companyLocationSelect').on('change', function() {
            populateArrivalLocations($(this).val(), [], []);
        });
        $('#arrivalLocationSelect').on('change', function() {
            populateArrivalSubLocations($(this).val(), []);
        });

        $('select[name="incoterm_id"]').on('change', function() {
            var incotermText = $(this).find('option:selected').text().toUpperCase().trim();
            var packingType = $('select[name="packing_type"]').val() || '';
            packingType = packingType.toUpperCase().trim();

            if (incotermText === 'CIF') {
                $('select[name="insurance_covered_by"]').val('Supplier').trigger('change');
            } else if (incotermText === 'CNF' || incotermText === 'FOB') {
                $('select[name="insurance_covered_by"]').val('Buyer').trigger('change');
            }

            if (packingType === 'IN CONTAINER' || packingType === 'IN CONATINER') {
                $('#load_terms_section').hide();
                $('#load_terms_section input, #load_terms_section select').prop('required', false).val('');
                $('#discharge_terms_section').hide();
                $('#discharge_terms_section input, #discharge_terms_section select').prop('required', false)
                    .val('');
                return;
            }

            if (incotermText.includes('FOB')) {
                $('#load_terms_section').show();
                $('#load_terms_section input, #load_terms_section select').prop('required', true);
                $('#discharge_terms_section').hide();
                $('#discharge_terms_section input, #discharge_terms_section select').prop('required', false)
                    .val('');
            } else if (incotermText.includes('CIF') || incotermText.includes('CNF') || incotermText.includes(
                    'C&F')) {
                $('#discharge_terms_section').show();
                $('#discharge_terms_section input, #discharge_terms_section select').prop('required', true);
                $('#load_terms_section').hide();
                $('#load_terms_section input, #load_terms_section select').prop('required', false).val('');
            } else {
                $('#load_terms_section').show();
                $('#discharge_terms_section').show();
            }
        });

        function togglePackingTypeColumns() {
            var packingType = $('select[name="packing_type"]').val() || '';
            var isBulk = packingType.toLowerCase().indexOf('bulk') !== -1;

            if (isBulk) {
                $('.col-stuffing, .col-containers').hide();
                $('.col-stuffing input, .col-containers input').prop('required', false).val('0');
            } else {
                $('.col-stuffing, .col-containers').show();
                $('.col-stuffing input, .col-containers input').prop('required', true);
            }
        }

        // Add event listener for packing_type as well
        $('select[name="packing_type"]').on('change', function() {
            $('select[name="incoterm_id"]').trigger('change');
            togglePackingTypeColumns();
        });

        togglePackingTypeColumns();

        setTimeout(() => {
            $('select[name="incoterm_id"]').trigger('change');
            togglePackingTypeColumns();
        }, 100);

        // Initial Load
        loadCompanyBanks($('#companyId').val());
        if ($('#companyLocationSelect').val()) populateArrivalLocations($('#companyLocationSelect').val(),
            selectedArrivalLocations, selectedArrivalSubLocations);

        $('.packing-item').each(function() {
            calculateMainRow($(this));
        });

        let initialCommission = parseFloat($('#commission').val()) || 0;
        if (initialCommission > 0) {
            let grandAmount = 0;
            $('.packing-item').each(function() {
                grandAmount += parseFloat($(this).find('.item-amount').val()) || 0;
            });
            if (grandAmount > 0) $('#commission_percentage').val(((initialCommission / grandAmount) * 100).toFixed(2));
        }
    }

    // Marking / labeling file per packing row
    $(document).off('click.piMarking').on('click.piMarking', '.pi-marking-attach', function() {
        $(this).closest('.pi-marking').find('.pi-marking-file').trigger('click');
    });
    $(document).off('change.piMarking').on('change.piMarking', '.pi-marking-file', function() {
        var $box = $(this).closest('.pi-marking');
        var file = this.files && this.files[0];
        $box.find('.pi-marking-name').text(file ? file.name : '');
        $box.find('.pi-marking-preview').toggle(!!file);
    });
    $(document).off('click.piMarkingRemove').on('click.piMarkingRemove', '.pi-marking-remove', function(e) {
        e.preventDefault();
        var $box = $(this).closest('.pi-marking');
        $box.find('.pi-marking-file').val('');
        $box.find('.pi-marking-preview').hide();
    });
    $(document).off('click.piMarkingDrop').on('click.piMarkingDrop', '.pi-marking-drop', function(e) {
        e.preventDefault();
        var $box = $(this).closest('.pi-marking');
        $box.find('.pi-marking-old').val('');
        $box.find('.pi-marking-current').remove();
    });

    @if(!empty($isApprovedOrder))
        setTimeout(function() {
            $('#ajaxSubmit').find('input, select, textarea').not('[name="contract_status"], [name="cancel_reason"], [name="continue_reason"], [name="_token"], [name="_method"], #companyId, #listRefresh').each(function() {
                $(this).prop('disabled', true);
                $(this).css({'pointer-events': 'none', 'background-color': '#f8f9fa'});
            });
            $('#ajaxSubmit select:disabled').next('.select2-container').css({'pointer-events': 'none', 'opacity': '0.75'});
            $('.add-item-row, .remove-item-row, .add-sub-packing-item, .remove-sub-packing-item, .add-spec-row, .remove-spec-row, .pi-marking-attach, .pi-marking-remove, .pi-marking-drop').hide();
            $('.submitbutton').html('<i class="ft-check mr-1"></i> Update Contract Status');

            var wasCancelled = {{ $exportOrder->cancel ? '1' : '0' }};

            function handleContractStatusToggle() {
                var selectedVal = $('#contract_status_select').val();
                if (selectedVal === 'cancel') {
                    $('#cancel_reason_wrapper').slideDown(200);
                    $('#cancel_reason_input').prop('required', true);
                    $('#continue_reason_wrapper').slideUp(200);
                    $('#continue_reason_input').prop('required', false);
                } else if (selectedVal === 'continue') {
                    $('#cancel_reason_wrapper').slideUp(200);
                    $('#cancel_reason_input').prop('required', false);
                    if (wasCancelled == '1') {
                        $('#continue_reason_wrapper').slideDown(200);
                        $('#continue_reason_input').prop('required', true);
                    } else {
                        $('#continue_reason_wrapper').slideUp(200);
                        $('#continue_reason_input').prop('required', false);
                    }
                } else {
                    $('#cancel_reason_wrapper').slideUp(200);
                    $('#cancel_reason_input').prop('required', false);
                    $('#continue_reason_wrapper').slideUp(200);
                    $('#continue_reason_input').prop('required', false);
                }
            }

            $('#contract_status_select').on('change', handleContractStatusToggle);
            handleContractStatusToggle();
        }, 250);
    @endif

    initializeExportOrderEditForm();
</script>
