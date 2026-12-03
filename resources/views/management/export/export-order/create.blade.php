                <link href="{{ versioned_asset('management/vendor/summernote/0.8.20/summernote-lite.min.css') }}" rel="stylesheet">
                <script src="{{ versioned_asset('management/vendor/summernote/0.8.20/summernote-lite.min.js') }}"></script>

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

                <form action="{{ route('export-order.store') }}" method="POST" id="ajaxSubmit" autocomplete="off"
                    enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="listRefresh" value="{{ route('get.export-order') }}" />
                    <input type="hidden" name="company_id" id="companyId"
                        value="{{ auth()->user()->current_company_id }}">

                    <div class="row form-mar">
                        <div class="col-8">
                            <!-- Basic Information -->
                            <div class="col-md-12">
                                <h6 class="header-heading-sepration">Basic Information</h6>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Quotation#:</label>
                                            <select name="quotation_id" id="quotationSelect"
                                                class="form-control select2">
                                                <option value="">Select Quotation</option>
                                                @foreach ($quotations as $quotation)
                                                    @php
                                                        $linkedSodaId = $quotation->linked_soda_id ?? '';
                                                    @endphp
                                                    <option value="{{ $quotation->id }}"
                                                        data-soda-id="{{ $linkedSodaId }}">
                                                        {{ $quotation->buyer->name ?? 'N/A' }}
                                                        ({{ $quotation->product->name ?? '' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Export Soda#: <span class="text-danger" id="exportSodaRequiredStar" style="display:none;">*</span></label>
                                            <select name="export_soda_id" id="exportSodaSelect"
                                                class="form-control select2">
                                                <option value="">Select Export Soda</option>
                                                @foreach ($exportSodas as $soda)
                                                    @php
                                                        $linkedQuotationId = $soda->linked_quotation_id ?? '';
                                                    @endphp
                                                    <option value="{{ $soda->id }}"
                                                        data-quotation-id="{{ $linkedQuotationId }}">
                                                        {{ $soda->buyer->name ?? 'N/A' }}
                                                        ({{ $soda->product->name ?? '' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <fieldset>
                                            <label>Contract No#:</label>
                                            <div class="input-group">
                                                <div class="input-group-prepend">
                                                    <button class="btn btn-primary" type="button">Contract No#</button>
                                                </div>
                                                <input type="text" readonly name="voucher_no" class="form-control"
                                                    placeholder="Select date to generate...">
                                            </div>
                                        </fieldset>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Contract Date:</label>
                                            <input type="date" name="voucher_date" max="{{ date('Y-m-d') }}"
                                                class="form-control">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Reference No#:</label>
                                            <input type="text" name="contract_no" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Reference Date:</label>
                                            <input type="date" name="voucher_heading" class="form-control"
                                                value="{{ date('Y-m-d') }}">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Positive Tolerance:</label>
                                            <input type="number" name="positive_tolerance" class="form-control"
                                                value="0">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Negative Tolerance:</label>
                                            <input type="number" name="negative_tolerance" class="form-control"
                                                value="0">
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
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Shipment Delivery Date From:</label>
                                            <input type="date" name="shipment_delivery_date_from"
                                                class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label> Shipment DeliveryDate To:</label>
                                            <input type="date" name="shipment_delivery_date_to"
                                                class="form-control">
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
                                                    required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Discharge Term Type:</label>
                                                <select name="discharge_term_type" class="form-control" required
                                                    onchange="document.getElementById('discharge_value_label').innerText = this.value ? this.value + ' Value:' : 'Term Value:'">
                                                    <option value="">Select Term</option>
                                                    <option value="SHEX EIU">SHEX EIU</option>
                                                    <option value="SHEX UU">SHEX UU</option>
                                                    <option value="SHINC">SHINC</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label id="discharge_value_label">Term Value:</label>
                                                <input type="text" name="discharge_shex_eiu" class="form-control"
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
                                                    required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Load Term Type:</label>
                                                <select name="load_term_type" class="form-control" required
                                                    onchange="document.getElementById('load_value_label').innerText = this.value ? this.value + ' Value:' : 'Term Value:'">
                                                    <option value="">Select Term</option>
                                                    <option value="SHEX EIU">SHEX EIU</option>
                                                    <option value="SHEX UU">SHEX UU</option>
                                                    <option value="SHINC">SHINC</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label id="load_value_label">Term Value:</label>
                                                <input type="text" name="minimum_daily_shex_eiu"
                                                    class="form-control" required>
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
                                                <select name="fumigation_by[]" class="form-control select2" multiple
                                                    required>
                                                    @foreach ($fumigationCompanies as $company)
                                                        <option value="{{ $company->id }}">{{ $company->name }}
                                                        </option>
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
                                                        <option value="{{ $fType }}" {{ old('fumigation_type') == $fType ? 'selected' : '' }}>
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
                                                    value="{{ old('fumigation_dosage') }}"
                                                    placeholder="Fumigation Dosage">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Inspection By:</label>
                                                <select name="inspection_by[]" class="form-control select2" multiple
                                                    required>
                                                    @foreach ($inspectionCompanies as $company)
                                                        <option value="{{ $company->id }}">{{ $company->name }}
                                                        </option>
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
                                                        <option value="{{ $gafta->id }}">{{ $gafta->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Arbitration Country</label>
                                                <select class="form-control select2" name="shipment_country[]"
                                                    multiple style="width: 100%;">
                                                    @foreach ($shipmentCountries as $country)
                                                        <option value="{{ $country->id }}">{{ $country->name }}
                                                        </option>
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
                                            <select name="consignee_id" id="consigneeSelect"
                                                class="form-control select2">
                                                <option value="">-- Select Consignee --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div id="consigneeInfoSection" class="col-md-12"
                                        style="display:none; margin-bottom: 20px;">
                                        <div class="card bg-light border-0 shadow-sm"
                                            style="border-radius: 8px; background-color: #e0e0e0;">
                                            <div class="card-body p-3">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <p class="mb-1"><small
                                                                class="text-black-50 d-block">Name</small><strong
                                                                id="cons_name"></strong></p>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <p class="mb-1"><small class="text-black-50 d-block">Contact
                                                                Person</small><strong id="cons_person"></strong></p>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <p class="mb-1"><small
                                                                class="text-black-50 d-block">Contact</small><strong
                                                                id="cons_contact"></strong></p>
                                                    </div>
                                                    <div class="col-md-6 mt-2">
                                                        <p class="mb-1"><small
                                                                class="text-black-50 d-block">Email</small><strong
                                                                id="cons_email"></strong></p>
                                                    </div>
                                                    <div class="col-md-12 mt-2">
                                                        <p class="mb-0"><small
                                                                class="text-black-50 d-block">Address</small><span
                                                                id="cons_address"></span></p>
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
                                    <select name="product_id" class="form-control select2" id="productSelect">
                                        <option value="">Select Product</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}" data-hs-code="{{ $product->hs_code }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mt-2">
                                    <label>Visual Name:</label>
                                    <input type="text" name="visual_name" id="visualName" class="form-control"
                                        placeholder="Enter visual name for product...">
                                </div>
                            </div>


                            <!-- Specifications Section -->
                            <div class="col-md-12" id="specificationsSection" style="display: none;">
                                <h6 class="header-heading-sepration">Specifications</h6>
                                <div id="productSpecs">
                                    <div class="alert bg-light-warning mb-2 alert-light-warning" role="alert">
                                        <i class="ft-info mr-1"></i>
                                        <strong>No specifications found!</strong> Please select a commodity/product
                                        first!
                                    </div>
                                </div>
                            </div>



                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Other Specification:</label>
                                    <textarea name="other_specifications" class="form-control" rows="4"></textarea>
                                </div>
                            </div>

                            <div id="packingDetailsAnchor"></div>

                            {{-- bank details  --}}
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
                                                <small class="text-muted">Shipper/company bank details will be
                                                    auto-selected here.</small>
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
                                                <input type="text" id="ben_swift_code" class="form-control"
                                                    disabled>
                                            </div>

                                            <div class="col-md-6 mt-2">
                                                <label>Bank Address:</label>
                                                <input type="text" id="ben_bank_address" class="form-control"
                                                    disabled>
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
                                                <small class="text-muted">Shipper/company bank details will be
                                                    auto-selected here as well.</small>
                                            </div>

                                            {{-- Auto Filled Fields --}}
                                            <div class="col-md-6 mt-2">
                                                <label>Account Title:</label>
                                                <input type="text" id="cor_acc_title" class="form-control"
                                                    disabled>
                                            </div>

                                            <div class="col-md-6 mt-2">
                                                <label>Bank Name:</label>
                                                <input type="text" id="cor_bank_name" class="form-control"
                                                    disabled>
                                            </div>

                                            <div class="col-md-6 mt-2">
                                                <label>IBAN:</label>
                                                <input type="text" id="cor_iban" class="form-control" disabled>
                                            </div>

                                            <div class="col-md-6 mt-2">
                                                <label>Account No:</label>
                                                <input type="text" id="cor_account_no" class="form-control"
                                                    disabled>
                                            </div>

                                            <div class="col-md-6 mt-2">
                                                <label>SWIFT Code:</label>
                                                <input type="text" id="cor_swift_code" class="form-control"
                                                    disabled>
                                            </div>

                                            <div class="col-md-6 mt-2">
                                                <label>Bank Address:</label>
                                                <input type="text" id="cor_bank_address" class="form-control"
                                                    disabled>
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
                                <textarea name="shipping_instructions" id="shipping_instructions" class="form-control"></textarea>
                            </div>


                            {{-- doucments to be povided --}}
                            <div class="col-md-12 mb-3">
                                <label>Documents to be provided:</label>
                                <div class="documents-checklist"
                                    style="max-height: 200px; overflow-y: auto; border: 1px solid #d9d9d9; padding: 10px; border-radius: 4px;">
                                    @php
                                        $selectedOriginCountry = old('origin_country_id');
                                        $initialReqDocs = $selectedOriginCountry
                                            ? $documentLists->filter(function ($doc) use ($selectedOriginCountry) {
                                                return $doc->port && $doc->port->country_id == $selectedOriginCountry && $doc->is_required;
                                            })->unique('name')
                                            : collect();
                                        $reqNames = $initialReqDocs->pluck('name')->toArray();
                                        $initialOptDocs = $selectedOriginCountry
                                            ? $documentLists->filter(function ($doc) use ($reqNames) {
                                                return !in_array($doc->name, $reqNames);
                                            })->unique('name')
                                            : collect();
                                        $oldDocsVal = old('documents_to_be_provided', '');
                                    @endphp
                                    @if ($selectedOriginCountry && ($initialReqDocs->isNotEmpty() || $initialOptDocs->isNotEmpty()))
                                        @if ($initialReqDocs->isNotEmpty())
                                            <div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Required Documents:</div>
                                            @foreach ($initialReqDocs as $doc)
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
                                        @if ($initialOptDocs->isNotEmpty())
                                            @if ($initialReqDocs->isNotEmpty())
                                                <hr class="my-2">
                                            @endif
                                            <div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Documents:</div>
                                            @foreach ($initialOptDocs as $doc)
                                                @php
                                                    $isOptChecked = strpos($oldDocsVal, $doc->name) !== false;
                                                @endphp
                                                <div class="custom-control custom-checkbox mb-1">
                                                    <input type="checkbox" class="custom-control-input document-checkbox"
                                                        id="doc_{{ $doc->id }}" value="{{ $doc->name }}"
                                                        {{ $isOptChecked ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="doc_{{ $doc->id }}">
                                                        {{ $doc->name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        @endif
                                    @else
                                        <p class="text-muted mb-0 small p-1">Please select an Origin Country to view required documents.</p>
                                    @endif
                                </div>
                                <input type="hidden" name="documents_to_be_provided" id="documents_to_be_provided"
                                    value="{{ old('documents_to_be_provided', '') }}">
                            </div>

                            <div class="row p-2">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Other Condition:</label>
                                        <textarea name="other_condition" id="other_condition" class="form-control" rows="3">{{ old('other_condition', '<ol><li>PARTIAL - ALLOWED / TRANSSHIPMENT ALLOWED</li><li>ALL DISCHARGING COSTS INCLUDING TERMINAL HANDLING CHARGES, LEVIES, AND TAXES ON THE CARGO AT DISCHARGING PORT ARE FOR BUYER\'S ACCOUNT.</li><li>SELLER TO REMAIN OWNER OF THE GOODS UNTIL FULL PAYMENT IS AFFECTED. ALL BANKING CHARGES OUT SIDE CHINA FOR SELLER\'S ACCOUNT.</li><li>BUYER AND SELLER AGREE TO CONSIDER THE CONTRACT AS FULLY CONFIDENTIAL AND AGREE NOT TO DISCLOSE ANY OF ITS CONTENTS TO THIRD PARTY.</li><li>14 FREE DAYS DETENTION AT DESTINATION.</li><li>IF PAYMENT DELAYS, WE RESERVE THE RIGHT TO CHARGE INTEREST AND CLAIM PENALTY IMPOSED BY SBP (IF ANY)</li></ol>') }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Force Majure:</label>
                                        <textarea name="force_majure" id="force_majure" class="form-control" rows="3">{{ old('force_majure', 'FORCE MAJURE CONDITIONS SHALL BE GOVERNED IN ACCORDANANCE WITH THE PROVISIONS OF GAFTA RULE NO. 120, INCLUDING ANY AMENDMENTS THERETO APPLICABLE AT THE TIME OF EXECUTION OF THE CONTRACT. ANY EVENT BEYOND THE REASONABLE CONTROL OF THE AFFECTED PARTY, PREVENTING OR DELAYING THE FULFILLMENT OF CONTRACTUAL OBLIGATIONS, SHALL BE TREATED AS FORCE MAJURE IN ACCORDANCE WITH THE SAID RULE.') }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Governing Law:</label>
                                        <textarea name="application_law" id="application_law" class="form-control" rows="3">{{ old('application_law', 'THIS CONTRACT SHALL BE GOVERNED BY ENGLISH LAW.') }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Confidentiality:</label>
                                        <textarea name="confidentiality" id="confidentiality" class="form-control summernote" rows="3">{{ old('confidentiality', 'BUYER AND SELLER AGREE TO CONSIDER THE CONTRACT AS FULLY CONFIDENTIAL AND AGREE NOT TO DISCLOSE ANY OF ITS CONTENTS TO THIRD PARTY.') }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Additional Info:</label>
                                        <textarea name="additional_info" id="additional_info" class="form-control" rows="3"></textarea>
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
                                                    <option value="{{ $broker->id }}">{{ $broker->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Commission (%):</label>
                                            <input type="number" id="commission_percentage"
                                                name="commission_percentage" class="form-control" step="0.01"
                                                min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Amt/Ton:</label>
                                            <input type="number" id="commission_amount_per_ton"
                                                name="commission_amount_per_ton" class="form-control" step="0.01"
                                                min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Total Commission:</label>
                                            <input type="number" id="commission" name="commission"
                                                class="form-control" step="0.01" readonly>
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
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">INCOTERMS
                                        </td>
                                        <td style="width: 70%;">
                                            <select name="incoterm_id" id="incoterm_id" class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($incoterms as $incoterm)
                                                    <option value="{{ $incoterm->id }}"
                                                        data-name="{{ $incoterm->name }}">{{ $incoterm->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr id="fob_account_tr" style="display: none;">
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">THC</td>
                                        <td style="width: 70%;">
                                            <div class="d-flex">
                                                <div class="custom-control custom-radio mr-2">
                                                    <input type="radio" id="fob_buyer" name="fob_account"
                                                        value="ON BUYER ACCOUNT" class="custom-control-input">
                                                    <label class="custom-control-label" for="fob_buyer">ON BUYER
                                                        ACCOUNT</label>
                                                </div>
                                                <div class="custom-control custom-radio">
                                                    <input type="radio" id="fob_seller" name="fob_account"
                                                        value="ON SELLER ACCOUNT" class="custom-control-input">
                                                    <label class="custom-control-label" for="fob_seller">ON SELLER
                                                        ACCOUNT</label>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PACKING TYPE
                                        </td>
                                        <td style="width: 70%;">
                                            <select name="packing_type" class="form-control select2">
                                                <option value="">Select</option>
                                                <option value="In Conatiner">IN CONTAINER</option>
                                                <option value="In Bulk">IN BULK</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">MODE OF TERM
                                        </td>
                                        <td style="width: 70%;">
                                            <select name="mode_of_term_id" class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($modeofterms as $term)
                                                    <option value="{{ $term->id }}">{{ $term->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">MODE OF
                                            TRANSPORT</td>
                                        <td style="width: 70%;">
                                            <select name="mode_of_transport_id" class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($modeoftransport as $transport)
                                                    <option value="{{ $transport->id }}">{{ $transport->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">ORIGIN</td>
                                        <td style="width: 70%;">
                                            <select name="origin_country_id" id="origin_country_id"
                                                class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($countries as $country)
                                                    <option value="{{ $country->id }}"
                                                        {{ old('origin_country_id') == $country->id ? 'selected' : '' }}>
                                                        {{ $country->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PORT OF
                                            DISCHARGE</td>
                                        <td style="width: 70%;">
                                            <select name="port_of_discharge_id" class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($ports as $port)
                                                    <option value="{{ $port->id }}">{{ $port->name }},
                                                        {{ $port->country?->name ?? '' }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PORT OF
                                            LOADING</td>
                                        <td style="width: 70%;">
                                            <select name="port_of_loading_id" class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($ports as $port)
                                                    <option value="{{ $port->id }}">{{ $port->name }},
                                                        {{ $port->country?->name ?? '' }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">HS CODE</td>
                                        <td style="width: 70%;">
                                            {{-- Filled from the selected product's HS code and locked --}}
                                            <select name="product_hs_code" class="form-control select2" disabled>
                                                <option value="">Select Product First</option>
                                                @foreach ($hscodes as $hs)
                                                    <option value="{{ $hs }}">{{ $hs }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PARTIAL
                                            PAYMENT</td>
                                        <td style="width: 70%;">
                                            <select name="partial_payment" class="form-control select2">
                                                <option value="">Select</option>
                                                <option value="Yes">YES</option>
                                                <option value="No">NO</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">TRANSHIPMENT
                                        </td>
                                        <td style="width: 70%;">
                                            <select name="transhipment" class="form-control select2">
                                                <option value="">Select</option>
                                                <option value="shall be permitted">SHALL BE PERMITTED</option>
                                                <option value="shall not be permitted">SHALL NOT BE PERMITTED</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PART
                                            SHIPMENT</td>
                                        <td style="width: 70%;">
                                            <select name="part_shipment" class="form-control select2">
                                                <option value="">Select</option>
                                                <option value="shall be permitted">SHALL BE PERMITTED</option>
                                                <option value="shall not be permitted">SHALL NOT BE PERMITTED</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">INSURANCE
                                            COVERED BY</td>
                                        <td style="width: 70%;">
                                            <select name="insurance_covered_by" class="form-control select2">
                                                <option value="">Select</option>
                                                <option value="Buyer">BUYER</option>
                                                <option value="Supplier">SELLER</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">ADVANCE
                                            PAYMENT(%)</td>
                                        <td style="width: 70%;">
                                            <input type="number" name="advance_payment" class="form-control no-spin"
                                                max="100" min="0" step="0.01">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">PAYMENT
                                            DAYS(no of days)
                                        </td>
                                        <td style="width: 70%;">
                                            <input type="text" name="payment_days" class="form-control">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%; font-weight: bold; vertical-align: middle;">CURRENCY
                                        </td>
                                        <td style="width: 70%;">
                                            <select name="currency_id" id="currencySelect"
                                                class="form-control select2">
                                                <option value="">Select</option>
                                                @foreach ($currencies as $currency)
                                                    <option value="{{ $currency->id }}"
                                                        data-rate="{{ $currency->rate }}">
                                                        {{ $currency->currency_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="currency_rate" id="currencyRate">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Packing Details -->
                        <div class="col-md-12 mt-4" id="packingDetailsSection">
                            <h6 class="header-heading-sepration d-flex justify-content-between align-items-center">
                                Packing Details
                                <button type="button" class="btn btn-sm btn-success" id="addPackingItem">
                                    <i class="ft-plus"></i> Add Packing Row
                                </button>
                            </h6>

                            <div id="packingItemsContainer">
                                <div class="packing-item border rounded bg-white mb-3 p-3" data-index="0">
                                    <div
                                        class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                        <h6 class="mb-0 font-weight-bold grey">Packing Row #1</h6>
                                        <button type="button" class="btn btn-sm btn-danger remove-packing-item">
                                            <i class="ft-trash-2"></i> Remove Row
                                        </button>
                                    </div>
                                    <!-- <div class=""> -->
                                    <div class="row">
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Brand:</label>
                                                <select name="packing_items[0][brand_id]" class="form-control select2"
                                                    required>
                                                    <option value="">Select Brand</option>
                                                    @foreach ($brands as $brand)
                                                        <option value="{{ $brand->id }}">{{ $brand->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Bag Type:</label>
                                                <select name="packing_items[0][bag_type_id]"
                                                    class="form-control select2" required>
                                                    <option value="">Select Bag Type</option>
                                                    @foreach ($bagTypes as $bagType)
                                                        <option value="{{ $bagType->id }}">{{ $bagType->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Packing Type:</label>
                                                <select name="packing_items[0][bag_packing_id]"
                                                    class="form-control select2 bag-packing-id" required>
                                                    <option value="">Select Packing</option>
                                                    @foreach ($bagPackings as $packing)
                                                        <option value="{{ $packing->id }}"
                                                            data-size="{{ $packing->value }}">
                                                            {{ $packing->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Bag Condition:</label>
                                                <select name="packing_items[0][bag_condition_id]"
                                                    class="form-control select2" required>
                                                    <option value="">Select Condition</option>
                                                    @foreach ($bagConditions as $cond)
                                                        <option value="{{ $cond->id }}">{{ $cond->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Bag Color:</label>
                                                <select name="packing_items[0][bag_color_id]"
                                                    class="form-control select2" required>
                                                    <option value="">Select Color</option>
                                                    @foreach ($bagColors as $color)
                                                        <option value="{{ $color->id }}">{{ $color->color }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Thread Color:</label>
                                                <select name="packing_items[0][thread_color_id]"
                                                    class="form-control select2" required>
                                                    <option value="">Select Color</option>
                                                    @foreach ($threadColors as $color)
                                                        <option value="{{ $color->id }}">{{ $color->color }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Stitching:</label>
                                                <select name="packing_items[0][stitching_id]"
                                                    class="form-control select2" required>
                                                    <option value="">Select Stitching</option>
                                                    @foreach ($stitchings as $stitching)
                                                        <option value="{{ $stitching->id }}">{{ $stitching->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Bag Size (kg):</label>
                                                <input type="number" name="packing_items[0][bag_size]"
                                                    class="form-control bag-size" step="0.01" value="0"
                                                    required min="0.01" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>No. of Bags:</label>
                                                <input type="number" name="packing_items[0][no_of_bags]"
                                                    class="form-control no_of_bags" value="0" required
                                                    min="1">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Extra Bags %:</label>
                                                <input type="number" name="packing_items[0][extra_bags_percentage]"
                                                    class="form-control extra-bags-percentage" value="0"
                                                    step="0.01" min="0" max="100">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Extra Bags:</label>
                                                <input type="number" name="packing_items[0][extra_bags]"
                                                    class="form-control extra-bags" value="0">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Empty Bags %:</label>
                                                <input type="number" name="packing_items[0][empty_bags_percentage]"
                                                    class="form-control empty-bags-percentage" value="0"
                                                    step="0.01" min="0" max="100">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Empty Bags:</label>
                                                <input type="number" name="packing_items[0][empty_bags]"
                                                    class="form-control empty-bags" value="0">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Qty (MT):</label>
                                                <input type="number" name="packing_items[0][metric_tons]"
                                                    class="form-control metric-tons" step="0.001" value="0"
                                                    required min="0.001">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Total Bags:</label>
                                                <input type="number" name="packing_items[0][total_bags]"
                                                    class="form-control total-bags" value="0" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2" style="display:none;">
                                            <label>Total KGs:</label>
                                            <input type="number" name="packing_items[0][total_kgs]"
                                                class="form-control total-kgs" value="0" readonly>
                                        </div>

                                        <div class="col-md-2 col-stuffing">
                                            <div class="form-group">
                                                <label>Stuffing/Cont (MT):</label>
                                                <input type="number" name="packing_items[0][stuffing_in_container]"
                                                    class="form-control stuffing" step="0.001" value="0"
                                                    required>
                                            </div>
                                        </div>
                                        <div class="col-md-2 col-containers">
                                            <div class="form-group">
                                                <label>Containers:</label>
                                                <input type="number" name="packing_items[0][no_of_containers]"
                                                    class="form-control containers" value="0" required>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Rate/Ton:</label>
                                                <input type="number" name="packing_items[0][rate]"
                                                    class="form-control rate-per-ton" step="0.01" value="0"
                                                    required min="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Amount:</label>
                                                <input type="number" name="packing_items[0][amount]"
                                                    class="form-control item-amount" value="0" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Min Weight Empty Bags (G):</label>
                                                <input type="number" name="packing_items[0][min_weight_empty_bags]"
                                                    class="form-control" step="0.01" value="0" required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group pi-marking">
                                                <label>Marking/labeling:</label>
                                                <div class="input-group">
                                                    <input type="text" name="packing_items[0][marking_labeling]" class="form-control pi-marking-text"
                                                        placeholder="Marking / labeling">
                                                    <div class="input-group-append">
                                                        <button type="button" class="btn btn-outline-primary pi-marking-attach"
                                                            title="Attach file (PDF, Docs, Excel, Pictures, TXT)">
                                                            <i class="ft-paperclip"></i> Attach
                                                        </button>
                                                    </div>
                                                </div>
                                                <input type="file" name="packing_items[0][attachment]" class="d-none pi-marking-file"
                                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp,image/*">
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
                                        <div class="card border-info shadow-none">
                                            <div
                                                class="card-header bg-light-info d-flex justify-content-between align-items-center py-1">
                                                <h6 class="mb-0 font-weight-bold">Master Packing #01</h6>
                                                <button type="button"
                                                    class="btn btn-sm btn-info add-sub-packing-item" data-index="0">
                                                    <i class="ft-plus"></i> Add Master Packing Item
                                                </button>
                                            </div>
                                            <div class="card-body p-0">
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm mb-0 text-nowrap">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="min-width: 150px;">Bag Type</th>
                                                                <th style="min-width: 120px;">Bag Size</th>
                                                                <th style="min-width: 120px;">Packing Size (kg)</th>
                                                                <th style="min-width: 150px;">Primary Bags fit in
                                                                    master bag</th>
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
                                                                <th style="min-width: 80px;" class="text-center">
                                                                    Action</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="sub-packing-items-container" data-index="0">
                                                            <!-- Dynamic sub-items here -->
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- </div> -->
                                </div>
                            </div>
                        </div>

                    </div>
                    </div>

                    <div class="row bottom-button-bar">
                        <div class="col-12 mb-3">
                            <a type="button"
                                class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
                            <button type="submit" class="btn btn-primary submitbutton">Save Export Order</button>
                        </div>
                    </div>
                </form>


                <script>
                    function initializeExportOrderForm() {
                        // Double check libraries
                        if (typeof $.fn.select2 === 'undefined' || typeof $.fn.summernote === 'undefined') {
                            setTimeout(initializeExportOrderForm, 200);
                            return;
                        }

                        $(document).ready(function() {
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

                            var currentDocCountryId = null;

                            function loadDocumentsByCountry(countryId) {
                                if (countryId && countryId === currentDocCountryId) {
                                    return;
                                }
                                currentDocCountryId = countryId;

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
                                                html += '<div class="text-muted font-weight-bold small text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Documents:</div>';
                                                $.each(response.opt_documents, function(index, doc) {
                                                    html += '<div class="custom-control custom-checkbox mb-1">';
                                                    html += '  <input type="checkbox" class="custom-control-input document-checkbox"';
                                                    html += '    id="doc_' + doc.id + '" value="' + doc.name + '">';
                                                    html += '  <label class="custom-control-label" for="doc_' + doc.id + '">' + doc.name + '</label>';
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
                                        $checklist.html(
                                            '<p class="text-danger mb-0 small p-1">Failed to load documents.</p>'
                                            );
                                        updateDocumentsList();
                                    }
                                });
                            }

                            $(document).on('change change.select2', 'select[name="origin_country_id"]', function() {
                                loadDocumentsByCountry($(this).val());
                            });

                            // Initialize on load
                            updateDocumentsList();
                            var initialOriginCountry = $('select[name="origin_country_id"]').val();
                            if (initialOriginCountry) {
                                loadDocumentsByCountry(initialOriginCountry);
                            }
                            const defaultCompanyId = $('#companyId').val();

                            $('#packingDetailsSection').insertAfter('#packingDetailsAnchor');

                            // Initialize Summernote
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

                            // Voucher Number based on date
                            $('input[name="voucher_date"]').on('change', function() {
                                let selectedDate = $(this).val();
                                if (!selectedDate) {
                                    $('input[name="voucher_no"]').val('');
                                    return;
                                }
                                getUniversalNumber({
                                    table: 'export_orders',
                                    prefix: 'EXPORT',
                                    column: 'voucher_no',
                                    with_date: 1,
                                    custom_date: selectedDate,
                                    date_format: 'm-Y',
                                    serial_at_end: 1,
                                }, function(no) {
                                    $('input[name="voucher_no"]').val(no);
                                });
                            });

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
                                    let val = (spec.spec_value !== undefined && spec.spec_value !== null) ? spec
                                        .spec_value : 0;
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
                                        $.get("{{ route('get.product_specs.export', '') }}/" + productId, function(
                                            data) {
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
                                $.get("{{ route('export-order.get-exportsoda-details', '') }}/" + sodaId, function(data) {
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
                                // Basic fields
                                $('select[name="buyer_id"]').val('').trigger('change').prop('disabled', false).removeClass(
                                    'readonly-select');
                                $('#productSelect').val('').trigger('change').prop('disabled', false).removeClass(
                                    'readonly-select');
                                $('#visualName').val('');
                                $('#companyId').val(defaultCompanyId);
                                loadCompanyBanks(defaultCompanyId);


                                // Dates
                                $('input[name="shipment_delivery_date_from"]').val('');
                                $('input[name="shipment_delivery_date_to"]').val('');

                                // Export sidebar dropdowns
                                $('select[name="incoterm_id"], select[name="packing_type"], select[name="mode_of_term_id"], select[name="mode_of_transport_id"], select[name="origin_country_id"], select[name="port_of_discharge_id"], select[name="port_of_loading_id"], select[name="product_hs_code"], select[name="partial_payment"], select[name="transhipment"], select[name="part_shipment"], select[name="insurance_covered_by"], select[name="currency_id"]')
                                    .val('').trigger('change');

                                // Export sidebar numeric fields
                                $('input[name="advance_payment"], input[name="payment_days"], input[name="currency_rate"], #currencyRate')
                                    .val('');
                                $('#commission_percentage, #commission_amount_per_ton, #commission').val('');
                                commissionMode = null;

                                // Packing rows
                                let container = $('#packingItemsContainer');
                                let firstRow = container.find('.packing-item').first();
                                container.find('.packing-item').not(':first').remove();

                                // Reset first row
                                // Sub-items pehle hatao; file input ko sirf '' set ho sakta hai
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

                                // Specifications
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
                                        row.find('.card-header h6').text('Packing Row #' + (index + 1));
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
                                        container.append(row);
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
                                        row.find('select[name*="bag_type_id"]').val(item.bag_type_id).trigger(
                                            'change.select2');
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
                                        row.find('select[name*="thread_color_id"]').first().val(item.thread_color_id)
                                        .trigger('change.select2');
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
                                    if (item.stuffing_in_container) row.find('input.stuffing').val(item
                                        .stuffing_in_container);
                                    if (item.no_of_containers) row.find('input.containers').val(item.no_of_containers);
                                    if (item.rate) row.find('input.rate-per-ton').val(item.rate);
                                    if (item.min_weight_empty_bags) row.find('input[name*="[min_weight_empty_bags]"]')
                                        .val(item.min_weight_empty_bags);
                                    if (item.marking_labeling) row.find('.pi-marking-text').val(item.marking_labeling);
                                    if (item.inspection_by && Array.isArray(item.inspection_by)) {
                                        row.find('select[name*="[inspection_by]"]').val(item.inspection_by).trigger(
                                            'change.select2');
                                    }
                                    if (item.fumigation_company_id && Array.isArray(item.fumigation_company_id)) {
                                        row.find('select[name*="[fumigation_company_id]"]').val(item
                                            .fumigation_company_id).trigger('change.select2');
                                    }

                                    row.find('input.metric-tons, input.bag-size, input.no_of_bags').trigger('input');
                                });

                                reindexAll();
                                togglePackingTypeColumns();
                            }

                            function fillFormFromData(data) {
                                // Basic fields
                                $('#companyId').val(data.company_id || defaultCompanyId);
                                loadCompanyBanks($('#companyId').val());

                                // Specifications set upfront so product change handler has access or renders directly
                                if (data.specifications && data.specifications.length > 0) {
                                    window.pendingSpecs = data.specifications;
                                    renderSpecificationsTable(data.specifications);
                                } else {
                                    window.pendingSpecs = null;
                                }

                                if (data.buyer_id) $('select[name="buyer_id"]').val(data.buyer_id).trigger('change').prop(
                                    'disabled', true).addClass('readonly-select');
                                if (data.product_id) $('select[name="product_id"]').val(data.product_id).trigger('change').prop(
                                    'disabled', true).addClass('readonly-select');
                                if (data.visual_name) $('input[name="visual_name"], #visualName').val(data.visual_name);

                                // Dates
                                if (data.shipment_delivery_date_from) $('input[name="shipment_delivery_date_from"]').val(data
                                    .shipment_delivery_date_from);
                                if (data.shipment_delivery_date_to) $('input[name="shipment_delivery_date_to"]').val(data
                                    .shipment_delivery_date_to);

                                // Export sidebar dropdowns
                                if (data.incoterm_id) $('select[name="incoterm_id"]').val(data.incoterm_id).trigger('change');
                                if (data.packing_type) $('select[name="packing_type"]').val(data.packing_type).trigger(
                                    'change');
                                if (data.mode_of_term_id) $('select[name="mode_of_term_id"]').val(data.mode_of_term_id).trigger(
                                    'change.select2');
                                if (data.mode_of_transport_id) $('select[name="mode_of_transport_id"]').val(data
                                    .mode_of_transport_id).trigger('change.select2');
                                if (data.origin_country_id) $('select[name="origin_country_id"]').val(data.origin_country_id)
                                    .trigger('change.select2');
                                if (data.port_of_discharge_id) $('select[name="port_of_discharge_id"]').val(data
                                    .port_of_discharge_id).trigger('change.select2');
                                if (data.port_of_loading_id) $('select[name="port_of_loading_id"]').val(data.port_of_loading_id)
                                    .trigger('change.select2');
                                if (data.partial_payment) $('select[name="partial_payment"]').val(data.partial_payment).trigger(
                                    'change.select2');
                                if (data.transhipment) $('select[name="transhipment"]').val(data.transhipment).trigger(
                                    'change.select2');
                                if (data.part_shipment) $('select[name="part_shipment"]').val(data.part_shipment).trigger(
                                    'change.select2');
                                if (data.insurance_covered_by) $('select[name="insurance_covered_by"]').val(data
                                    .insurance_covered_by).trigger('change.select2');

                                // Export sidebar numeric fields
                                if (data.advance_payment !== null && data.advance_payment !== undefined) $('input[name="advance_payment"]').val(data.advance_payment);
                                if (data.payment_days !== null && data.payment_days !== undefined) $('input[name="payment_days"]').val(data.payment_days);
                                if (data.currency_id) $('select[name="currency_id"]').val(data.currency_id).trigger(
                                    'change.select2');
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

                            // Export Soda is required once a quotation is selected
                            function toggleExportSodaRequired() {
                                let hasQuotation = !!$('#quotationSelect').val();
                                $('#exportSodaRequiredStar').toggle(hasQuotation);
                                $('#exportSodaSelect').prop('required', hasQuotation);
                            }
                            $('#quotationSelect').on('change change.select2', toggleExportSodaRequired);
                            toggleExportSodaRequired();

                            // When Quotation is selected, filter Export Soda dropdown
                            $('#quotationSelect').on('change', function() {
                                if (isFiltering) return;
                                let selectedQuotationId = $(this).val();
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
                                    if (directSodaId && exportSodaSelect.find(`option[value="${directSodaId}"]`)
                                        .length === 0) {
                                        allExportSodaOptions.each(function() {
                                            if ($(this).val() == directSodaId) {
                                                exportSodaSelect.append($(this).clone());
                                                matchingCount++;
                                                if (!singleSodaVal) singleSodaVal = directSodaId;
                                            }
                                        });
                                    }

                                    if (currentSodaVal && exportSodaSelect.find(`option[value="${currentSodaVal}"]`)
                                        .length > 0) {
                                        exportSodaSelect.val(currentSodaVal).trigger('change.select2');
                                    } else if (matchingCount === 1) {
                                        // Auto-select the only matching soda and load details
                                        exportSodaSelect.val(singleSodaVal).trigger('change.select2');
                                        loadSodaDetails(singleSodaVal);
                                    } else {
                                        exportSodaSelect.val('').trigger('change.select2');
                                        // Pehle se selected sauda is quotation me nahi raha -> uski bhari hui details bhi saaf karo
                                        // ('change.select2' sirf UI update karta hai, sauda ka 'change' handler nahi chalata)
                                        if (currentSodaVal) clearFormFields();
                                    }
                                }
                                isFiltering = false;
                            });

                            // When Export Soda is selected, auto-select Quotation if needed, and fill form details
                            $('#exportSodaSelect').on('change', function() {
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

                            // Packing Row Management
                            $('#addPackingItem').click(function() {
                                const container = $('#packingItemsContainer');
                                const rowCount = container.find('.packing-item').length;
                                const newRow = container.find('.packing-item').first().clone();

                                newRow.attr('data-index', rowCount);
                                newRow.find('.card-header h6').text('Packing Row #' + (rowCount + 1));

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

                                newRow.appendTo(container);

                                // Re-index names and indices
                                reindexAll();

                                // Initialize Select2 on the new row AFTER re-indexing to ensure correct internal mapping
                                newRow.find('.select2').select2({
                                    width: '100%'
                                });
                                togglePackingTypeColumns();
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
                                    if ($(this).hasClass('extra-bags')) sourceField = 'extra-bags';
                                    if ($(this).hasClass('empty-bags')) sourceField = 'empty-bags';

                                    calculateMainRow($(this).closest('.packing-item'), sourceField);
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
                                calculateSubItemNoOfBags(subRow, mainRow, 'manual');
                            });

                            $(document).off('click', '.remove-sub-item').on('click', '.remove-sub-item', function() {
                                const row = $(this).closest('.packing-item');
                                $(this).closest('tr').remove();
                                reindexAll();
                                calculateMainRow(row);
                            });

                            $(document).off('click', '.add-sub-packing-item').on('click', '.add-sub-packing-item', function() {
                                const parentIndex = $(this).attr('data-index');
                                const container = $(this).closest('.card').find('.sub-packing-items-container');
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

                            $(document).off('click', '.remove-packing-item').on('click', '.remove-packing-item', function() {
                                if ($('.packing-item').length > 1) {
                                    $(this).closest('.packing-item').remove();
                                    reindexAll();
                                    calculateGrandTotals();
                                } else {
                                    alert('At least one packing row is required.');
                                }
                            });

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
                                    if (sourceField === 'metric-tons' || sourceField === 'no_of_bags' || sourceField ===
                                        'bag-size') {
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

                                // Re-sync grand totals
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

                                // Commission logic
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
                                    $('#commission_percentage').val(grandAmount > 0 ? ((commission / grandAmount) * 100)
                                        .toFixed(2) : 0);
                                }
                            }

                            $(document).on('input', '#commission_percentage, #commission_amount_per_ton', function() {
                                commissionMode = this.id === 'commission_percentage' ? 'percentage' : 'per_ton';
                                calculateGrandTotals();
                            });

                            function reindexAll() {
                                $('#packingItemsContainer .packing-item').each(function(pIdx) {
                                    $(this).attr('data-index', pIdx);
                                    $(this).find('.card-header h6').text('Packing Row #' + (pIdx + 1));
                                    $(this).find('.add-sub-packing-item').attr('data-index', pIdx);

                                    $(this).find('input, select, textarea').each(function() {
                                        let name = $(this).attr('name');
                                        if (name) {
                                            // Correctly replace parent index and preserve sub_items structure
                                            if (name.includes('[sub_items]')) {
                                                name = name.replace(/packing_items\[\d+\]/,
                                                    `packing_items[${pIdx}]`);
                                            } else {
                                                name = name.replace(/packing_items\[\d+\]/,
                                                    `packing_items[${pIdx}]`);
                                            }
                                            $(this).attr('name', name);
                                        }
                                    });

                                    $(this).find('.sub-packing-items-container tr').each(function(sIdx) {
                                        $(this).find('input, select, textarea').each(function() {
                                            let name = $(this).attr('name');
                                            if (name) {
                                                name = name.replace(/\[sub_items\]\[\d+\]/,
                                                    `[sub_items][${sIdx}]`);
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

                            function loadCompanyBanks(companyId, beneficiarySelected = '', correspondentSelected = '') {
                                $('#bankSelect').html('<option value="">-- Select Bank --</option>').trigger('change');
                                $('#correspondentBankSelect').html('<option value="">-- Select Bank --</option>').trigger(
                                    'change');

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
                                        correspondentOptions += buildBankOption(bank, correspondentSelected,
                                            false);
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

                            $('select[name="buyer_id"]').on('change', function() {
                                let customerId = $(this).val();

                                $('#consigneeSelect').html('<option value="">-- Select Consignee --</option>').trigger(
                                    'change');
                                $('#consigneeInfoSection').hide();

                                if (!customerId) return;

                                $.get('{{ route('export-order.customer-consignees', '') }}/' + customerId, function(
                                    response) {
                                    let options = '<option value="">-- Select Consignee --</option>';
                                    response.forEach(function(cons) {
                                        options += `<option value="${cons.id}" 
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
                                    $('#load_terms_section input, #load_terms_section select').prop('required', false)
                                        .val('');
                                    $('#discharge_terms_section').hide();
                                    $('#discharge_terms_section input, #discharge_terms_section select').prop(
                                        'required', false).val('');
                                    return;
                                }

                                if (incotermText.includes('FOB')) {
                                    $('#load_terms_section').show();
                                    $('#load_terms_section input, #load_terms_section select').prop('required', true);
                                    $('#discharge_terms_section').hide();
                                    $('#discharge_terms_section input, #discharge_terms_section select').prop(
                                        'required', false).val('');
                                } else if (incotermText.includes('CIF') || incotermText.includes('CNF') || incotermText
                                    .includes('C&F')) {
                                    $('#discharge_terms_section').show();
                                    $('#discharge_terms_section input, #discharge_terms_section select').prop(
                                        'required', true);
                                    $('#load_terms_section').hide();
                                    $('#load_terms_section input, #load_terms_section select').prop('required', false)
                                        .val('');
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

                            loadCompanyBanks(defaultCompanyId);
                        });
                    }

                    $('#ajaxSubmit').on('submit', function() {
                        // Disabled fields are not submitted, so enable them only while the
                        // form data is collected, then lock them again (e.g. after a validation error)
                        let locked = $('select[name="buyer_id"], select[name="product_id"], select[name="product_hs_code"]').filter(':disabled');
                        locked.prop('disabled', false);
                        setTimeout(function() {
                            locked.prop('disabled', true);
                        }, 0);
                    });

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

                    // Direct call and ready call to ensure initialization in all scenarios (AJAX/Normal)
                    initializeExportOrderForm();
                </script>
