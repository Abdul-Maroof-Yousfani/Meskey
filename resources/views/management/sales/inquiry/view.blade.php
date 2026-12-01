{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page">
<style>
    html,
    body {
        overflow-x: hidden;
    }

    .amount-info-box {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        background-color: #f8f9fa;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .amount-info-box .form-group {
        margin-bottom: 10px;
    }

    .amount-info-box .form-group:last-child {
        margin-bottom: 0;
    }

    .amount-info-box .form-label {
        font-weight: 600;
        font-size: 13px;
    }
</style>

<form action="{{ route('sales.sales-inquiry.update', ['sales_inquiry' => $sales_inquiry->id]) }}" method="POST"
    id="ajaxSubmit2" autocomplete="off">
    @csrf
    {{ method_field('PUT') }}

    <input type="hidden" id="listRefresh" value="{{ route('sales.get.sales-inquiry.list') }}" />
    @php
        $selectedFactories = $sales_inquiry->factories?->pluck('arrival_location_id')->toArray() ?? [];
        if (empty($selectedFactories) && $sales_inquiry->arrival_location_id) {
            $selectedFactories = [$sales_inquiry->arrival_location_id];
        }
        $selectedSections = $sales_inquiry->sections?->pluck('arrival_sub_location_id')->toArray() ?? [];
        if (empty($selectedSections) && $sales_inquiry->arrival_sub_location_id) {
            $selectedSections = [$sales_inquiry->arrival_sub_location_id];
        }
    @endphp
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row">
                <div class="col-12">
                    <h6 class="header-heading-sepration">General Information</h6>
                </div>
                @if($sales_inquiry->preSaleInspection)
                    <div class="col-md-12 mb-2">
                        <div class="alert alert-info py-2 px-3 mb-2">
                            <i class="ft-link mr-1"></i> <strong>Linked Pre Sale Dekh:</strong>
                            #{{ $sales_inquiry->preSaleInspection->inspection_no }} &mdash; {{ $sales_inquiry->preSaleInspection->party_name }} ({{ $sales_inquiry->preSaleInspection->date ? $sales_inquiry->preSaleInspection->date->format('d M Y') : '' }})
                        </div>
                    </div>
                @endif
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Inquiry Number:</label>
                        <input type="text" name="reference_no" id="reference_no" value="{{ $sales_inquiry->inquiry_no }}"
                            class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Inquiry Date:</label>
                        <input type="date" name="inquiry_date" onchange="getNumber()" id="inquiry_date"
                            value="{{ $sales_inquiry->date }}" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Contract Type:</label>
                        <select name="contract_type" id="contract_type" class="form-control select2" disabled>
                            <option value="">Select Contract Type</option>
                            <option value="x-mill" @selected($sales_inquiry->contract_type == 'x-mill')>X-Mill</option>
                            <option value="pohanch" @selected($sales_inquiry->contract_type == 'pohanch')>Pohanch</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Delivery Date:</label>
                        <input type="date" name="required_date" id="required_date"
                            value="{{ $sales_inquiry->required_date }}" class="form-control" readonly>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Customer Details</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Customer:</label>
                        <select name="customer" id="customer" class="form-control select2" disabled>
                            <option value="">Select Customer</option>
                            @foreach ($customers ?? [] as $customer)
                                <option value="{{ $customer->id }}" @selected($customer->id == $sales_inquiry->customer)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Contact Person:</label>
                        <input type="text" name="contact_person" id="contact_person"
                            value="{{ $sales_inquiry->contact_person }}" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Reference Number:</label>
                        <input type="text" name="reference_number" id="reference_number"
                            value="{{ $sales_inquiry->reference_number }}" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Token Money:</label>
                        <input type="number" name="token_money" id="token_money" value="{{ $sales_inquiry->token_money }}" class="form-control" step="0.01" min="0" readonly>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Location Details</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Locations:</label>
                        <select name="locations[]" id="locations" class="form-control select2" multiple disabled>
                            @foreach (get_locations() as $location)
                                <option value="{{ $location->id }}" @selected(in_array($location->id, $sales_inquiry->locations->pluck('location_id')->toArray()))>{{ $location->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Factory:</label>
                        <select name="arrival_location_id[]" id="arrival_location_id" class="form-control select2" multiple disabled>
                            @foreach ($arrivalLocations as $factory)
                                <option value="{{ $factory->id }}" data-company="{{ $factory->company_location_id ?? '' }}" @selected(in_array($factory->id, $selectedFactories))>{{ $factory->name }} ({{ $factory->companyLocation->name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Section:</label>
                        <select name="arrival_sub_location_id[]" id="arrival_sub_location_id" class="form-control select2" multiple disabled>
                            @foreach ($arrivalSubLocations as $section)
                                <option value="{{ $section->id }}" data-factory="{{ $section->arrival_location_id }}" @selected(in_array($section->id, $selectedSections))>{{ $section->name }} - ({{ $section->arrivalLocation->name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Remarks</h6>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <textarea name="remarks" id="remarks" class="form-control" rows="3" readonly>{{ $sales_inquiry->remarks }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row form-mar">
  

        <div class="col-md-12">
            <div class="table-responsive" style="overflow-x: auto; white-space: nowrap;">
                <table class="table table-bordered" id="salesInquiryTable" style="min-width: 1500px;">
                    <thead>
                        <tr>
                            <th class="col-3">Item</th>
                            <th class="col-1">Bag Type</th>
                            <th class="col-1">Packing</th>
                            <th class="col-1">No of Bags</th>
                            <th class="col-1">Minimum Qty (kg)</th>
                            <th class="col-1">Maximum Qty (kg)</th>
                            <th class="col-1">Rate per Kg</th>
                            <th class="col-1">Rate per Mond</th>
                            <th class="col-1">Brands</th>
                            <th style="display: none;">Pack Size</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody id="salesInquiryBody">
                        @php
                            $i = 0;
                        @endphp
                        @foreach ($sales_inquiry->sales_inquiry_data as $index => $data)
                            <tr id="row_{{ $index }}">
                                <td>
                                    <select name="item_id[]" id="item_id_{{ $i }}"
                                        class="form-control select2" disabled>
                                        <option value="">Select Item</option>
                                        @foreach ($items ?? [] as $item)
                                            <option value="{{ $item->id }}" @selected($data->item_id == $item->id)>
                                                {{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="bag_type[]" id="bag_type_{{ $i }}" class="form-control select2" disabled>
                                        <option value="">Select Bag Type</option>
                                        @foreach ($bag_types ?? [] as $bag_type)
                                            <option value="{{ $bag_type->id }}" @selected($bag_type->id == $data->bag_type)>
                                                {{ $bag_type->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="bag_size[]" id="bag_size_{{ $i }}"
                                        class="form-control bag_size select2" disabled>
                                        <option value="">Select Packing</option>
                                        @foreach ($packings as $packing)
                                            <option value="{{ $packing }}"
                                                @selected($data->bag_size == $packing)>{{ $packing }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="no_of_bags[]" id="no_of_bags_{{ $i }}"
                                        value="{{ $data->no_of_bags }}" class="form-control no_of_bags"
                                        readonly>
                                </td>
                                <td>
                                    <input type="number" name="minimum_qty[]" id="minimum_qty_{{ $i }}"
                                        value="{{ round($data->minimum_qty) }}" class="form-control minimum_qty" step="0.01"
                                        min="0" readonly>
                                </td>
                                <td>
                                    <input type="number" name="qty[]" id="qty_{{ $i }}"
                                        value="{{ round($data->qty) }}" class="form-control qty" step="0.01"
                                        min="0" readonly>
                                </td>
                                <td>
                                    <input type="number" name="rate[]" id="rate_{{ $i }}"
                                        value="{{ $data->rate }}" class="form-control" step="0.01"
                                        min="0" readonly>
                                </td>
                                 <td>
                                    <input type="number" name="rate_per_mond[]" id="rate_{{ $i }}"
                                        value="{{ $data->rate_per_mond }}" class="form-control" step="0.01"
                                        min="0" readonly>
                                </td>
                                <td>
                                    <select name="brand_id[]" id="brand_id_{{ $i }}" class="form-control select2" disabled>
                                        <option value="">Select Brand</option>
                                        @foreach (getAllBrands() ?? [] as $brand)
                                            <option value="{{ $brand->id }}" @selected($data->brand_id == $brand->id)>{{ $brand->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="display: none">
                                    <input type="text" value="0" name="pack_size[]" value="{{ $data->pack_size }}" id="pack_size_{{ $i }}" class="form-control"
                                        step="0.01" min="0" readonly>
                                </td>
                                <td>
                                    <input type="text" name="desc[]" id="desc_{{ $i }}"
                                        value="{{ $data->description }}" class="form-control" readonly>
                                </td>
                            </tr>
                            @php
                                $i++;
                            @endphp
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <input type="hidden" id="rowCount" value="0">

    <div class="row bottom-button-bar">
        <div class="col-12 text-end">
            <a type="button"
                class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            {{-- <button type="submit" class="btn btn-primary submitbutton">Save</button> --}}
        </div>
    </div>
</form>
@php
    $siModule = $sales_inquiry->getApprovalModule();
    $siApprovalLogs = $siModule ? \App\Models\ApprovalsModule\ApprovalLog::where('record_id', $sales_inquiry->id)->where('module_id', $siModule->id)->with(['user', 'role'])->orderBy('created_at', 'desc')->get() : collect();
@endphp

<div class="approval-view-wrapper">
    <x-approval-status :model="$sales_inquiry" :list-refresh="route('sales.get.sales-inquiry.list')" />
</div>

<style>
    .approval-view-wrapper .alert-primary,
    .approval-view-wrapper .alert-warning {
        display: none !important;
    }
    .current-status-tag {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 9px;
        font-weight: 700;
        color: #047857;
        background-color: #ecfdf5;
        border: 1px solid #a7f3d0;
        padding: 1px 7px;
        border-radius: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        line-height: 1.4;
    }
    .current-status-dot {
        width: 5px;
        height: 5px;
        background-color: #10b981;
        border-radius: 50%;
        display: inline-block;
    }
</style>

@if ($siApprovalLogs->isNotEmpty())
    <div class="approval-table-wrapper" style="margin-top: 25px; padding-bottom: 10px !important;">
        <div class="card border" style="box-shadow: none; margin-bottom: 0 !important;">
            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-dark fw-bold" style="font-size: 14px;">
                    Approval History & Comments
                </h6>
                <span class="badge badge-info">{{ $siApprovalLogs->count() }} {{ \Illuminate\Support\Str::plural('Action', $siApprovalLogs->count()) }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;" class="text-center">#</th>
                                <th style="min-width: 160px; width: 22%;">User</th>
                                <th style="min-width: 150px; width: 18%;" class="text-center">Action</th>
                                <th style="min-width: 160px; width: 20%;">Date & Time</th>
                                <th style="min-width: 300px; width: 40%;">Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($siApprovalLogs as $index => $log)
                                @php
                                    $badgeClass = match($log->action) {
                                        'approved' => 'badge-success',
                                        'rejected' => 'badge-danger',
                                        'reverted' => 'badge-warning',
                                        'partial_approved' => 'badge-info',
                                        default => 'badge-secondary'
                                    };
                                @endphp
                                <tr>
                                    <td class="text-center align-middle">{{ $index + 1 }}</td>
                                    <td class="align-middle">
                                        <strong>{{ $log->user->name ?? 'N/A' }}</strong>
                                        @if ($log->user_id === auth()->id())
                                            <span class="badge badge-primary ms-1" style="font-size: 10px;">You</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="badge {{ $badgeClass }} text-uppercase px-2 py-1" style="font-size: 11px;">
                                            {{ str_replace('_', ' ', $log->action) }}
                                        </span>
                                        @if ($loop->first)
                                            <div class="mt-1">
                                                <span class="current-status-tag">
                                                    <span class="current-status-dot"></span> Current
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        {{ $log->created_at ? $log->created_at->format('d M, Y h:i A') : 'N/A' }}
                                    </td>
                                    <td class="align-middle">
                                        @if (!empty(trim($log->comments ?? '')))
                                            <span class="text-dark">{{ $log->comments }}</span>
                                        @else
                                            <span class="text-muted fst-italic">No comments</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div style="height: 60px; width: 100%; clear: both;"></div>
    </div>
@endif

<script>
    salesInquiryRowIndex = "{{ $i }}";

    $(document).ready(function() {
        $('.select2').select2();
    });

    function addRow() {
        let index = "{{ $i }}";
        let row = `
        <tr id="row_${index}">
            <td>
                <select name="item_id[]" id="item_id_${index}" class="form-control select2">
                    <option value="">Select Item</option>
                    @foreach ($items ?? [] as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <input type="number" name="qty[]" id="qty_${index}" class="form-control" step="0.01" min="0">
            </td>
            <td>
                <input type="number" name="rate[]" id="rate_${index}" class="form-control" step="0.01" min="0">
            </td>
            <td>
                <input type="text" name="desc[]" id="desc_${index}" class="form-control">
            </td>
            <td>
                <button type="button" class="btn btn-danger btn-sm removeRowBtn" onclick="removeRow(${index})" style="width:60px;">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
        $('#salesInquiryBody').append(row);
        $(`#item_id_${index}`).select2();
        $('#row_0 .removeRowBtn').prop('disabled', true);
        $('.removeRowBtn').not('#row_0 .removeRowBtn').prop('disabled', false);
    }

    function removeRow(index) {
        $('#row_' + index).remove();
        if ($('#salesInquiryBody tr').length === 1) {
            $('#row_0 .removeRowBtn').prop('disabled', true);
        }
    }


    function getNumber() {
        $.ajax({
            url: "{{ route('sales.get.sales-number') }}",
            method: "GET",
            data: {
                contract_date: $("#inquiry_date").val()
            },
            dataType: "json",
            success: function(res) {
                $("#reference_no").val(res.inquiry_no)
            },
            error: function(error) {
                // Handle errors here
                $('.loader-container').hide();
                console.error("Error:", error);
            }
        });
    }
</script>
</div>
