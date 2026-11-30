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

<form action="{{ route('sales.sales-inquiry.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf

    <input type="hidden" id="listRefresh" value="{{ route('sales.get.sales-inquiry.list') }}" />
    @php
        $selectedFactories = old('arrival_location_id', []);
        $selectedSections = old('arrival_sub_location_id', []);
    @endphp
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row">
                <div class="col-12">
                    <h6 class="header-heading-sepration">General Information</h6>
                </div>
                <div class="col-md-12 mb-2">
                    <div class="form-group">
                        <label class="form-label">Pre Sale Dekh: <small class="text-muted">(Optional)</small></label>
                        <select name="pre_sale_inspection_id" id="pre_sale_inspection_id" class="form-control select2">
                            <option value="">Select Pre Sale Dekh</option>
                            @foreach ($preSaleInspections ?? [] as $psi)
                                @php
                                    $itemNames = $psi->items && $psi->items->count() > 0 
                                        ? $psi->items->map(fn($pi) => ($pi->item?->name ?? 'N/A').' ('.number_format($pi->weight, 2).'kg)')->implode(', ')
                                        : ($psi->item?->name ?? 'No Item');
                                @endphp
                                <option value="{{ $psi->id }}">
                                    #{{ $psi->inspection_no }} - {{ $psi->party_name }} ({{ $itemNames }}){{ $psi->reference ? ' [Ref: '.$psi->reference.']' : '' }} - {{ $psi->date ? $psi->date->format('d M Y') : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Inquiry Number: <span class="text-danger">*</span></label>
                        <input type="text" name="reference_no" id="reference_no" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Inquiry Date: <span class="text-danger">*</span></label>
                        <input type="date" name="inquiry_date" onchange="getNumber(); validateExpiry()"
                            id="inquiry_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Contract Type: <span class="text-danger">*</span></label>
                        <select name="contract_type" id="contract_type" class="form-control select2">
                            <option value="">Select Contract Type</option>
                            <option value="x-mill">X-Mill</option>
                            <option value="pohanch">Pohanch</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Delivery Date: <span class="text-danger">*</span></label>
                        <input type="date" name="required_date" id="required_date" onchange="validateExpiry()"
                            class="form-control">
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Customer Details</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Customer: <span class="text-danger">*</span></label>
                        <select name="customer" id="customer" class="form-control select2 required">
                            <option value="">Select Customer</option>
                            @foreach ($customers ?? [] as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Contact Person:</label>
                        <input type="text" name="contact_person" id="contact_person" class="form-control">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Reference Number:</label>
                        <input type="text" name="reference_number" id="reference_number" class="form-control">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Token Money:</label>
                        <input type="number" name="token_money" id="token_money" class="form-control" step="0.01"
                            min="0">
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Location Details</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Locations: <span class="text-danger">*</span></label>
                        <select name="locations[]" id="locations" class="form-control select2" multiple>
                            @foreach (get_locations() as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Factory:</label>
                        <select name="arrival_location_id[]" id="arrival_location_id" class="form-control select2"
                            multiple>
                            {{-- @foreach ($arrivalLocations as $factory)
                                <option value="{{ $factory->id }}" data-company="{{ $factory->company_location_id }}"
                                    @selected(in_array($factory->id, $selectedFactories))>{{ $factory->name }}</option>
                            @endforeach --}}
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Section:</label>
                        <select name="arrival_sub_location_id[]" id="arrival_sub_location_id"
                            class="form-control select2" multiple>
                            {{-- @foreach ($arrivalSubLocations as $section)
                                <option value="{{ $section->id }}" data-factory="{{ $section->arrival_location_id }}"
                                    @selected(in_array($section->id, $selectedSections))>{{ $section->name }}</option>
                            @endforeach --}}
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Remarks</h6>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <textarea name="remarks" id="remarks" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row form-mar">
        {{-- <div class="col-12 text-right mb-2">
            <button type="button" style="float: right" class="btn btn-sm btn-primary" onclick="addRow()" id="addRowBtn">
                <i class="fa fa-plus"></i>&nbsp; Add New Item
            </button>
        </div> --}}

        <div class="col-md-12">
            <div class="table-responsive" style="overflow-x: auto; white-space: nowrap;">
                <table class="table table-bordered" id="salesInquiryTable" style="min-width: 1500px;">
                    <thead>
                        <tr>
                            <th class="required col-3">Items</th>
                            <th class="required col-1">Bag Type</th>
                            <th class="required col-1">Packing</th>
                            <th class="required col-1">No of Bags</th>
                            <th class="required col-1">Minimum Qty (kg)</th>
                            <th class="required col-1">Maximum Qty (kg)</th>
                            <th class="required col-1">Rate per Kg</th>
                            <th class="required col-1">Rate per Mond</th>
                            <th class="required col-1">Brands</th>
                            <th style="display: none">Pack Size</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody id="salesInquiryBody">
                        <tr id="row_0">
                            <td>
                                <select name="item_id[]" id="item_id_0" class="form-control select2">
                                    <option value="">Select Item</option>
                                    @foreach ($items ?? [] as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="bag_type[]" id="bag_type_0" class="form-control select2">
                                    <option value="">Select Bag Type</option>
                                    @foreach ($bag_types ?? [] as $bag_type)
                                        <option value="{{ $bag_type->id }}">{{ $bag_type->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="bag_size[]" id="bag_size_0" class="form-control bag_size select2"
                                    onchange="calc(this)">
                                    <option value="">Select Packing</option>
                                    @foreach ($packings as $packing)
                                        <option value="{{ $packing }}">{{ $packing }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" name="no_of_bags[]" id="no_of_bags_0" class="form-control no_of_bags"
                                    readonly>
                            </td>
                            <td>
                                <input type="number" name="minimum_qty[]" id="minimum_qty_0"
                                    class="form-control minimum_qty" step="0.01" min="0">
                            </td>
                            <td>
                                <input type="number" name="qty[]" id="qty_0" class="form-control qty" step="0.01"
                                    min="0" onkeyup="calc(this)" onchange="calc(this)">
                            </td>
                            <td>
                                <input onkeyup="calculateRates(this)" type="number" name="rate[]" id="rate_0"
                                    class="form-control rate_per_kg" step="0.01" min="0">
                            </td>
                            <td>
                                <input onkeyup="calculateRates(this)" type="number" name="rate_per_mond[]"
                                    id="rate_per_mond_0" class="form-control rate_per_mond" step="0.01" min="0">
                            </td>
                            <td>
                                <select name="brand_id[]" id="brand_id_0" class="form-control select2">
                                    <option value="">Select Brand</option>
                                    @foreach (getAllBrands() ?? [] as $brand)
                                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="display: none;">
                                <input type="text" value="0" name="pack_size[]" id="pack_size_0" class="form-control"
                                    step="0.01" min="0">
                            </td>
                            <td>
                                <input type="text" name="desc[]" id="desc_0" class="form-control">
                            </td>
                        </tr>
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
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

<script>
    salesInquiryRowIndex = 1;

    function calculateForRatePerKg(mond) {
        return mond / 40;
    }

    function calculateForRatePerMond(kg) {
        return kg * 40;
    }

    function calculateRates(el) {
        if (!$(el).val()) {
            return;
        }

        if ($(el).hasClass("rate_per_kg")) {
            $(el).closest("tr").find(".rate_per_mond").val(calculateForRatePerMond($(el).val()));
        } else {
            $(el).closest("tr").find(".rate_per_kg").val(calculateForRatePerKg($(el).val()));
        }
    }

    $(document).ready(function () {
        $('.select2').select2();

        const factories = @json($arrivalLocations);
        const sections = @json($arrivalSubLocations);
        const initialFactories = @json($selectedFactories ?? []);
        const initialSections = @json($selectedSections ?? []);

        function populateFactories() {
            const selectedLocations = ($('#locations').val() || []).map(String);
            const currentValues = ($('#arrival_location_id').val() || initialFactories || []).map(String);
            $('#arrival_location_id').empty();

            if (selectedLocations.length === 0) {
                $('#arrival_location_id').val([]).trigger('change.select2');
                return;
            }

            const validValues = [];
            factories
                .filter(f => selectedLocations.includes(String(f.company_location_id)))
                .forEach(f => {
                    $('#arrival_location_id').append(`<option value="${f.id}" data-company="${f.company_location_id}">${f.name} (${f.company_location ? f.company_location.name : ''})</option>`);
                    if (currentValues.includes(String(f.id))) {
                        validValues.push(String(f.id));
                    }
                });

            $('#arrival_location_id').val(validValues).trigger('change.select2');
        }

        function populateSections() {
            const factoryIds = ($('#arrival_location_id').val() || []).map(String);
            const currentSections = ($('#arrival_sub_location_id').val() || initialSections || []).map(String);
            $('#arrival_sub_location_id').empty();

            if (factoryIds.length === 0) {
                $('#arrival_sub_location_id').val([]).trigger('change.select2');
                return;
            }

            const validSections = [];
            sections
                .filter(s => factoryIds.includes(String(s.arrival_location_id)))
                .forEach(s => {
                    $('#arrival_sub_location_id').append(`<option value="${s.id}" data-factory="${s.arrival_location_id}">${s.name} (${s.arrival_location ? s.arrival_location.name : ''})</option>`);
                    if (currentSections.includes(String(s.id))) {
                        validSections.push(String(s.id));
                    }
                });

            $('#arrival_sub_location_id').val(validSections).trigger('change.select2');
        }

        $('#locations').on('change', function () {
            populateFactories();
            populateSections();
        });

        let isInitialLoad = true;

        $('#customer').on('change', function () {
            const customerId = $(this).val();
            let selectedLocations = $('#locations').val() || [];

            $('#locations, #arrival_location_id, #arrival_sub_location_id').prop('disabled', true).trigger('change.select2');

            if (!isInitialLoad) {
                $('#locations').empty().trigger('change.select2');
                $('#arrival_location_id').empty().trigger('change.select2');
                $('#arrival_sub_location_id').empty().trigger('change.select2');
                selectedLocations = [];
            }

            if (customerId) {
                if (!isInitialLoad) {
                    Swal.fire({
                        title: 'Fetching Locations...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                }
                $.ajax({
                    url: "{{ route('sales.get-customer-locations') }}",
                    method: "GET",
                    data: { customer_id: customerId },
                    success: function (res) {
                        $('#locations').empty();
                        res.forEach(loc => {
                            const isSelected = selectedLocations.includes(String(loc.id));
                            $('#locations').append(`<option value="${loc.id}" ${isSelected ? 'selected' : ''}>${loc.name}</option>`);
                        });
                        $('#locations').trigger('change.select2');
                        populateFactories();
                        populateSections();
                        isInitialLoad = false;
                        if (Swal.isVisible()) {
                            Swal.close();
                        }
                    },
                    complete: function () {
                        $('#locations, #arrival_location_id, #arrival_sub_location_id').prop('disabled', false).trigger('change.select2');
                        if (Swal.isVisible()) {
                            Swal.close();
                        }
                    }
                });
            } else {
                $('#locations').empty().trigger('change.select2');
                $('#arrival_location_id').empty().trigger('change.select2');
                $('#arrival_sub_location_id').empty().trigger('change.select2');
                $('#locations, #arrival_location_id, #arrival_sub_location_id').prop('disabled', false).trigger('change.select2');
                if (!isInitialLoad) {
                    isInitialLoad = false;
                }
            }
        });

        $('#arrival_location_id').on('change', function () {
            populateSections();
        });

        populateFactories();
        populateSections();
        $('#customer').trigger('change');
        $('#inquiry_date').trigger('change');
    });

    function calc(el) {
        const element = $(el).closest("tr");
        const bag_size = parseFloat($(element).find(".bag_size").val());
        const qty = parseFloat($(element).find(".qty").val());
        const no_of_bags = $(element).find(".no_of_bags");

        if (isNaN(bag_size) || isNaN(qty)) {
            no_of_bags.val('');
            return;
        }

        // Per requirement: No of bags = bag size * quantity
        const result = (qty / bag_size).toFixed();
        no_of_bags.val(result);
    }

    function validateExpiry() {
        const inquiryDate = $('#inquiry_date').val();
        const requiredDate = $('#required_date').val();

        if (inquiryDate && requiredDate) {
            const reqYear = parseInt(requiredDate.split('-')[0]);
            if (reqYear < 1000) return; // Wait until a full year is entered

            if (inquiryDate > requiredDate) {
                $('#required_date').val('');
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Date!',
                    text: 'Delivery date cannot be earlier than inquiry date.',
                    confirmButtonText: 'OK'
                });
            }
        }
    }

    function addRow() {
        let index = salesInquiryRowIndex++;
        let row = `
                <tr id="row_${index}">
                    <tr id="row_0">
                            <td>
                                <select name="item_id[]" id="item_id_${index}" class="form-control select2">
                                    <option value="">Select Item</option>
                                    @foreach ($items ?? [] as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="bag_type[]" id="bag_type_${index}" class="form-control select2">
                                    <option value="">Select Bag Type</option>
                                    @foreach ($bag_types ?? [] as $bag_type)
                                        <option value="{{ $bag_type->id }}">{{ $bag_type->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="bag_size[]" id="bag_size_${index}"
                                    class="form-control bag_size select2" onchange="calc(this)">
                                    <option value="">Select Packing</option>
                                    @foreach ($packings as $packing)
                                        <option value="{{ $packing }}">{{ $packing }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" name="no_of_bags[]" id="no_of_bags_${index}"
                                    class="form-control no_of_bags" readonly>
                            </td>
                            <td>
                                <input type="number" name="minimum_qty[]" id="minimum_qty_${index}" class="form-control minimum_qty" step="0.01" min="0">
                            </td>
                            <td>
                                <input type="number" name="qty[]" id="qty_${index}" class="form-control qty"
                                    step="0.01" min="0" onkeyup="calc(this)" onchange="calc(this)">
                            </td>
                            <td>
                                <input onkeyup="calculateRates(this)" type="number" name="rate[]" id="rate_${index}" class="form-control rate_per_kg"
                                    step="0.01" min="0">
                            </td>
                            <td>
                                <input onkeyup="calculateRates(this)" type="number" name="rate_per_mond[]" id="rate_per_mond_${index}" class="form-control rate_per_mond"
                                    step="0.01" min="0">
                            </td>
                            <td>
                                <select name="brand_id[]" id="brand_id_${index}" class="form-control select2">
                                    <option value="">Select Brand</option>
                                    @foreach (getAllBrands() ?? [] as $brand)
                                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="display: none;">
                                <input type="text" value="0" name="pack_size[]" id="pack_size_${index}"
                                    class="form-control" step="0.01" min="0">
                            </td>
                            <td>
                                <input type="text" name="desc[]" id="desc_${index}" class="form-control">
                            </td>
                            <td>
                                <button type="button" disabled class="btn btn-danger btn-sm removeRowBtn"
                                    style="width:60px;">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                </tr>
    `;
        $('#salesInquiryBody').append(row);
        $(`#item_id_${index}`).select2();
        $(`#bag_type_${index}`).select2();
        $(`#bag_size_${index}`).select2();
        $(`#brand_id_${index}`).select2();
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
            success: function (res) {
                $("#reference_no").val(res.inquiry_no)
            },
            error: function (error) {
                // Handle errors here
                $('.loader-container').hide();
                console.error("Error:", error);
            }
        });
    }
</script>
</div>
