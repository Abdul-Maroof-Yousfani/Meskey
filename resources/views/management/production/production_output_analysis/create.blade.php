@extends('management.layouts.master')
@section('title')
    Create Production Output Analysis
@endsection
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <h4 class="mb-0">Create Production Output Analysis</h4>
                        <a href="{{ route('production-output-analysis.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="ft-arrow-left mr-1"></i> Back to List
                        </a>
                    </div>
                    <div class="card-body">
                    <form action="{{ route('production-output-analysis.store') }}" method="POST" id="ajaxSubmit" autocomplete="off" class="poa-page">
                        @csrf
                        {{-- After save: stay on a fresh create page --}}
                        <input type="hidden" id="url" value="{{ route('production-output-analysis.create') }}">
                        @php $hasRequest = isset($analysisRequest) && $analysisRequest; @endphp

                        <!-- Header Information -->
                        <div class="poa-card">
                            <div class="poa-card-head">
                                <span class="poa-card-icon"><i class="ft-clipboard"></i></span>
                                <div>
                                    <div class="poa-card-title">Output Analysis Information</div>
                                    <div class="poa-card-sub">Pick the analysis request; the job order, product and checklist follow it.</div>
                                </div>
                            </div>

                            <div class="poa-grid">
                                <div class="poa-field">
                                    <label>Date</label>
                                    <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" readonly>
                                </div>
                                <div class="poa-field">
                                    <label>Analysis Request <span class="text-danger">*</span></label>
                                    <select name="analysis_request_id" id="analysis_request_id" class="form-control select2" required>
                                        <option value="">Select Analysis Request</option>
                                        @foreach($analysisRequests as $req)
                                            <option value="{{ $req->id }}"
                                                data-company-location-id="{{ $req->company_location_id }}"
                                                data-company-location-name="{{ $req->companyLocation?->name }}"
                                                data-arrival-location-id="{{ $req->arrival_location_id }}"
                                                data-arrival-location-name="{{ $req->arrivalLocation?->name }}"
                                                data-plant-id="{{ $req->plant_id }}"
                                                data-plant-name="{{ $req->plant?->name }}"
                                                data-job-order-id="{{ $req->job_order_id ?? ($req->jobOrderIdsForAnalysis()[0] ?? '') }}"
                                                data-job-order-no="{{ $req->voucher_display }}"
                                                data-product-id="{{ $req->suggestedProductId() }}"
                                                data-request-date="{{ $req->request_date?->format('Y-m-d') }}"
                                                data-alert-no="{{ $req->outputAlert?->alert_no }}"
                                                data-alert-remarks="{{ $req->outputAlert?->remarks }}"
                                                data-alert-by="{{ $req->outputAlert ? trim(($req->outputAlert->remarkedBy?->name ?? '') . ' ' . ($req->outputAlert->remarked_at?->format('d-m-Y h:i A') ?? '')) : '' }}"
                                                @selected(isset($analysisRequest) && $analysisRequest->id == $req->id)>
                                                {{ $req->request_no }} - {{ $req->companyLocation?->name }} (Plant: {{ $req->plant?->name ?? 'N/A' }}) - {{ $req->request_date->format('d-m-Y') }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <!-- Shown until an Analysis Request is selected -->
                                <div class="poa-field poa-span-2 {{ $hasRequest ? 'd-none' : '' }}" id="oa_select_request_msg">
                                    <div class="oa-select-request">
                                        <i class="ft-info"></i>
                                        <span>Please select an <strong>Analysis Request</strong> first.</span>
                                    </div>
                                </div>
                                <div class="poa-field oa-needs-request {{ $hasRequest ? '' : 'd-none' }}">
                                    <label>Job Order <span class="text-danger">*</span></label>
                                    <select name="job_order_id" id="job_order_id" class="form-control select2" required>
                                        <option value="">Select Job Order</option>
                                        @foreach($jobOrders as $jo)
                                            <option value="{{ $jo->id }}" @selected(isset($selectedJobOrderId) && $selectedJobOrderId == $jo->id)>
                                                {{ $jo->job_order_no }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="poa-field oa-needs-request {{ $hasRequest ? '' : 'd-none' }}">
                                    <label>Product (Commodity) <span class="text-danger">*</span>
                                        <i id="product_fixed_badge" class="ft-lock text-warning ml-1 {{ isset($fixedProduct) && $fixedProduct ? '' : 'd-none' }}" title="Fixed from Job Order"></i>
                                    </label>
                                    <select name="product_id" id="product_id" class="form-control select2" required {{ isset($fixedProduct) && $fixedProduct ? 'disabled' : '' }}>
                                        <option value="">Select Product</option>
                                        @foreach($products as $product)
                                            @php
                                                $isSelected = false;
                                                if (isset($fixedProduct) && $fixedProduct) {
                                                    $isSelected = ($fixedProduct->id == $product->id);
                                                } elseif (isset($analysisRequest) && $analysisRequest->suggestedProductId() == $product->id) {
                                                    $isSelected = true;
                                                }
                                            @endphp
                                            <option value="{{ $product->id }}" @selected($isSelected)>{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="hidden_product_id" id="hidden_product_id" value="{{ $fixedProduct?->id ?? '' }}" {{ isset($fixedProduct) && $fixedProduct ? '' : 'disabled' }}>
                                </div>
                            </div>

                            <!-- Selected Request Details Summary -->
                            <div id="request_details_box" class="poa-request {{ $hasRequest ? '' : 'd-none' }}">
                                <div class="poa-tiles">
                                    <div class="poa-tile">
                                        <span class="poa-tile-icon is-blue"><i class="ft-cpu"></i></span>
                                        <div class="poa-tile-body">
                                            <div class="poa-tile-label">Plant</div>
                                            <div class="poa-tile-value" id="req_disp_plant">{{ $analysisRequest->plant?->name ?? '' }}</div>
                                        </div>
                                    </div>
                                    <div class="poa-tile">
                                        <span class="poa-tile-icon is-green"><i class="ft-map-pin"></i></span>
                                        <div class="poa-tile-body">
                                            <div class="poa-tile-label">Location</div>
                                            <div class="poa-tile-value" id="req_disp_location">{{ $analysisRequest->companyLocation?->name ?? '' }}</div>
                                        </div>
                                    </div>
                                    <div class="poa-tile">
                                        <span class="poa-tile-icon is-cyan"><i class="ft-navigation"></i></span>
                                        <div class="poa-tile-body">
                                            <div class="poa-tile-label">Arrival</div>
                                            <div class="poa-tile-value" id="req_disp_arrival">{{ $analysisRequest->arrivalLocation?->name ?? '' }}</div>
                                        </div>
                                    </div>
                                    <div class="poa-tile {{ $hasRequest && $analysisRequest->voucher_display ? '' : 'd-none' }}" id="req_disp_jo_wrapper">
                                        <span class="poa-tile-icon is-amber"><i class="ft-file-text"></i></span>
                                        <div class="poa-tile-body">
                                            <div class="poa-tile-label">Voucher</div>
                                            <div class="poa-tile-value" id="req_disp_jo">{{ $analysisRequest?->voucher_display ?? '' }}</div>
                                        </div>
                                    </div>
                                </div>
                                @php $selAlert = isset($analysisRequest) ? $analysisRequest?->outputAlert : null; @endphp
                                <div id="req_alert_remarks" class="poa-alert {{ $selAlert?->remarks ? '' : 'd-none' }}">
                                    <span class="poa-alert-icon"><i class="ft-alert-triangle"></i></span>
                                    <div class="poa-alert-body">
                                        <div class="poa-alert-title">Re-check for QC Alert <span id="req_alert_no">{{ $selAlert?->alert_no }}</span></div>
                                        <div class="poa-alert-text" id="req_alert_text">{{ $selAlert?->remarks }}</div>
                                        <small class="poa-alert-by" id="req_alert_by">{{ $selAlert ? trim(($selAlert->remarkedBy?->name ?? '') . ' ' . ($selAlert->remarked_at?->format('d-m-Y h:i A') ?? '')) : '' }}</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Hidden Location, Factory Location, Plant dropdowns -->
                            <div class="d-none">
                                <select name="location_id" id="location_id">
                                    <option value="">Select Location</option>
                                    @foreach($companyLocations as $location)
                                        <option value="{{ $location->id }}" @selected($preSelectedLocationId == $location->id)>
                                            {{ $location->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <select name="arrival_location_id" id="arrival_location_id">
                                    <option value="">Select Factory Location</option>
                                    @if(isset($initialArrivalLocations))
                                        @foreach($initialArrivalLocations as $arr)
                                            <option value="{{ $arr->id }}" @selected(isset($analysisRequest) && $analysisRequest->arrival_location_id == $arr->id)>
                                                {{ $arr->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                <select name="plant_id" id="plant_id">
                                    <option value="">Select Plant</option>
                                    @if(isset($initialPlants))
                                        @foreach($initialPlants as $pl)
                                            <option value="{{ $pl->id }}" @selected(isset($analysisRequest) && $analysisRequest->plant_id == $pl->id)>
                                                {{ $pl->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <!-- Milling & Stitching -->
                        <div class="poa-card oa-needs-request {{ $hasRequest ? '' : 'd-none' }}">
                            <div class="poa-card-head">
                                <span class="poa-card-icon is-purple"><i class="ft-layers"></i></span>
                                <div>
                                    <div class="poa-card-title">Milling &amp; Stitching</div>
                                    <div class="poa-card-sub">Tap to choose one option in each group.</div>
                                </div>
                            </div>

                            @php
                                $poaChoiceGroups = [
                                    ['label' => 'Milling Degree', 'name' => 'milling_degree', 'id' => 'poa_milling_', 'options' => [
                                        'silky polish' => 'Silky Polish',
                                        'double polish' => 'Double Polish',
                                        'single mill polish' => 'Single Mill Polish',
                                        'reasonably well milled' => 'Reasonably Well Milled',
                                    ]],
                                    ['label' => 'Stitching', 'name' => 'inner_stitching', 'id' => 'poa_inner_stitch_', 'options' => ['double' => 'Double', 'single' => 'Single']],
                                    ['label' => 'Outer Stitching', 'name' => 'outer_stitching', 'id' => 'poa_outer_stitch_', 'options' => ['double' => 'Double', 'single' => 'Single']],
                                ];
                            @endphp
                            <div class="poa-choice-groups">
                                @foreach($poaChoiceGroups as $group)
                                    <div class="poa-choice-group {{ $loop->first ? 'is-wide' : '' }}">
                                        <div class="poa-choice-label">{{ $group['label'] }}</div>
                                        <div class="poa-choices">
                                            @foreach($group['options'] as $value => $text)
                                                <label class="poa-choice" for="{{ $group['id'] . str_replace(' ', '_', $value) }}">
                                                    <input type="radio" id="{{ $group['id'] . str_replace(' ', '_', $value) }}" name="{{ $group['name'] }}" value="{{ $value }}" @checked($loop->first)>
                                                    <span><i class="ft-check"></i>{{ $text }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- QC Checklist Section -->
                        <div class="poa-card oa-needs-request {{ $hasRequest ? '' : 'd-none' }}">
                            <div class="poa-card-head">
                                <span class="poa-card-icon is-green"><i class="ft-check-square"></i></span>
                                <div>
                                    <div class="poa-card-title">QC Checklist</div>
                                    <div class="poa-card-sub">Enter the result for each parameter.</div>
                                </div>
                                <div class="poa-legend">
                                    <span><i class="is-ok"></i>Within spec</span>
                                    <span><i class="is-warn"></i>Above spec</span>
                                </div>
                            </div>

                            <input type="hidden" name="items[0][time]" value="{{ date('H:i:s') }}">
                            <input type="hidden" name="items[0][unit_id]" value="{{ $units->first()?->id ?? '' }}">

                            <div class="qc-checklist-container" id="qcChecklistContainer">
                                @forelse($productSlabTypes as $productSlabType)
                                    <div class="form-group row qc-slab-row">
                                        <label class="col-md-3 label-control">
                                            {{ $productSlabType->name }}
                                        </label>
                                        <div class="col-md-9">
                                            <div class="input-group">
                                                <input type="number" step="any" min="0" required
                                                       name="items[0][params][{{ $productSlabType->id }}]"
                                                       class="form-control"
                                                       placeholder="{{ $productSlabType->qc_symbol }}">
                                                <div class="input-group-append">
                                                    <span class="input-group-text">{{ $productSlabType->qc_symbol }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="alert alert-warning m-2">
                                        No Slabs Found
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Remarks Section -->
                        <div class="poa-card oa-needs-request {{ $hasRequest ? '' : 'd-none' }}">
                            <div class="poa-field mb-0">
                                <label>Remarks</label>
                                <textarea name="remarks" class="form-control" rows="3" placeholder="Enter Remarks"></textarea>
                            </div>
                        </div>

                        <div class="row bottom-button-bar">
                            <div class="col-12 text-right">
                                <a href="{{ route('production-output-analysis.index') }}" class="btn btn-danger">Close</a>
                                <button type="submit" class="btn btn-primary submitbutton oa-needs-request {{ $hasRequest ? '' : 'd-none' }}">Save Analysis</button>
                            </div>
                        </div>
                    </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
@include('management.production.production_output_analysis.partials.form_styles')

@include('management.production.partials.analysis_product_options_script')
<script>
    $(document).ready(function() {
        function initSelect2(el) {
            if ($.fn.select2) {
                $(el).select2({ width: '100%' });
            }
        }
        initSelect2('.select2');

        if ($('#location_id').val()) {
            $('#location_id').trigger('change');
        }

        function renderQcChecklist(slabs) {
            let container = $('#qcChecklistContainer');
            container.empty();
            if (!slabs || slabs.length === 0) {
                container.html('<div class="alert alert-warning m-2">No Slabs Found</div>');
                return;
            }

            let html = '';
            slabs.forEach(function(slab) {
                let symbol = slab.qc_symbol ? slab.qc_symbol : '%';
                html += `
                    <div class="form-group row qc-slab-row">
                        <label class="col-md-3 label-control">
                            ${slab.name}
                        </label>
                        <div class="col-md-9">
                            <div class="input-group">
                                <input type="number" step="any" min="0" required
                                       name="items[0][params][${slab.id}]" 
                                       class="form-control" 
                                       placeholder="${symbol}">
                                <div class="input-group-append">
                                    <span class="input-group-text">${symbol}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            container.html(html);
        }

        function loadSlabsForProduct(productId) {
            if(!productId) return;
            $.ajax({
                url: "{{ route('production-output-analysis.get-slabs') }}",
                type: "GET",
                data: { product_id: productId },
                success: function(response) {
                    renderQcChecklist(response);
                }
            });
        }

        $('#product_id').on('change', function() {
            let productId = $(this).val();
            loadSlabsForProduct(productId);
        });

        // Handle Analysis Request Selection
        $('#analysis_request_id').on('change', function() {
            let reqId = $(this).val();

            // Nothing but the request select until a request is chosen
            $('.oa-needs-request').toggleClass('d-none', !reqId);
            $('#oa_select_request_msg').toggleClass('d-none', !!reqId);
            let dateVal = $('input[name="date"]').val();

            if (reqId) {
                let $opt = $(this).find(':selected');
                let compLocId = $opt.data('company-location-id');
                let arrivalLocId = $opt.data('arrival-location-id');
                let plantId = $opt.data('plant-id');
                let jobOrderId = $opt.data('job-order-id');
                let compLocName = $opt.data('company-location-name');
                let arrivalLocName = $opt.data('arrival-location-name');
                let plantName = $opt.data('plant-name');
                let jobOrderNo = $opt.data('job-order-no');
                let defaultProductId = $opt.data('product-id');

                $('#location_id').val(compLocId);
                $('#arrival_location_id').val(arrivalLocId);
                $('#plant_id').val(plantId);

                $('#req_disp_location').text(compLocName || '');
                $('#req_disp_arrival').text(arrivalLocName || '');
                $('#req_disp_plant').text(plantName || '');
                if (jobOrderId) {
                    // Full change so the product and specs get fixed to this job order
                    $('#job_order_id').val(jobOrderId).trigger('change');
                }
                if (jobOrderNo) {
                    $('#req_disp_jo').text(jobOrderNo);
                    $('#req_disp_jo_wrapper').removeClass('d-none');
                } else {
                    $('#req_disp_jo_wrapper').addClass('d-none');
                }
                $('#request_details_box').removeClass('d-none');

                // Request made from a QC Alert: show the remarks given on that alert
                let alertRemarks = $opt.attr('data-alert-remarks') || '';
                $('#req_alert_no').text($opt.attr('data-alert-no') || '');
                $('#req_alert_text').text(alertRemarks);
                $('#req_alert_by').text($opt.attr('data-alert-by') || '');
                $('#req_alert_remarks').toggleClass('d-none', !alertRemarks);

                $.ajax({
                    url: "{{ route('production-output-analysis.check-fixed-product') }}",
                    type: "GET",
                    data: {
                        analysis_request_id: reqId,
                        arrival_location_id: arrivalLocId,
                        plant_id: plantId,
                        date: dateVal,
                        exclude_id: "",
                        exclude_type: 'analysis'
                    },
                    success: function(res) {
                        // A selected Job Order already fixes the product and specs
                        if ($('#job_order_id').val()) {
                            return;
                        }
                        if (res.is_fixed && res.product_id) {
                            window.ensureAnalysisProductOption($('#product_id'), res.product_id, res.product_name);
                            $('#product_id').val(res.product_id).trigger('change.select2');
                            $('#product_id').prop('disabled', true);
                            $('#hidden_product_id').val(res.product_id).prop('disabled', false);
                            $('#product_fixed_badge').removeClass('d-none');
                            $('#product_fixed_help').removeClass('d-none');
                            loadSlabsForProduct(res.product_id);
                        } else {
                            $('#product_id').prop('disabled', false);
                            $('#hidden_product_id').val('').prop('disabled', true);
                            $('#product_fixed_badge').addClass('d-none');
                            $('#product_fixed_help').addClass('d-none');

                            let targetProd = res.suggested_product_id || defaultProductId;
                            if (targetProd) {
                                $('#product_id').val(targetProd).trigger('change');
                            }
                        }
                    }
                });
            } else {
                $('#location_id').val('');
                $('#arrival_location_id').val('');
                $('#plant_id').val('');
                $('#request_details_box').addClass('d-none');
                $('#req_alert_remarks').addClass('d-none');
                $('#product_id').prop('disabled', false);
                $('#hidden_product_id').val('').prop('disabled', true);
                $('#product_fixed_badge').addClass('d-none');
                $('#product_fixed_help').addClass('d-none');
            }
        });

        // Ensure product_id is sent on form submit even if disabled
        $('#ajaxSubmit').on('submit', function() {
            $('#product_id').prop('disabled', false);
            $('#hidden_product_id').prop('disabled', true);
        });

        if ($('#analysis_request_id').val()) {
            $('#analysis_request_id').trigger('change');
        } else if ($('#product_id').val()) {
            $('#product_id').trigger('change');
        }
    });
</script>
@include('management.production.production_output_analysis.partials.job_order_lock_script')
@endsection
