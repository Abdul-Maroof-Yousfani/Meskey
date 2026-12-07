<form action="{{ route('export-loading-program-complete.update', $loadingProgram->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.export-loading-program-complete') }}" />
    
    @php
        $mainCompanyLocationId = $loadingProgram->company_location_id ?: (is_array($loadingProgram->company_locations) ? $loadingProgram->company_locations[0] ?? null : null);
    @endphp

    <div class="row form-mar">
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>Company Location:</label>
                <select class="form-control select2" name="main_company_location_id" id="main_company_location_id" disabled>
                    <option value="">Select Company Location</option>
                    @foreach (get_locations() as $loc)
                        <option value="{{ $loc->id }}" @selected($mainCompanyLocationId == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>Export Order:</label>
                <select class="form-control select2" name="export_order_id[]" id="export_order_id" multiple disabled>
                    @foreach ($ExportOrders as $eo)
                        <option value="{{ $eo->id }}" @selected($loadingProgram->exportOrders->contains($eo->id))>
                            {{ $eo->voucher_no ?? $eo->contract_no ?? 'EO-' . $eo->id }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label id="delivery_order_label">Delivery Order: <span id="delivery_order_required_mark"
                        class="text-danger">*</span></label>
                <select class="form-control select2" name="delivery_order_id[]" id="delivery_order_id" multiple disabled>
                    @foreach($loadingProgram->deliveryOrders as $do)
                        <option value="{{ $do->id }}" selected>{{ $do->reference_no }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>Vessel Name:</label>
                <input type="text" name="vessel_name" class="form-control" value="{{ $loadingProgram->vessel_name }}" placeholder="Enter Vessel Name" readonly>
            </div>
        </div>
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>S. Bill No:</label>
                <input type="text" name="s_bill_no" id="s_bill_no" class="form-control" readonly
                    value="{{ $sBillNo ?? '' }}" placeholder="Enter S. Bill No"> 
            </div>
        </div>
        <input type="hidden" id="is_delivery_order_optional" value="0">
        <input type="hidden" id="do_balance_qty" value="{{ $doBalanceQty }}">
    </div>

    <div class="row" id="exportOrderDataContainer" style="display: none;">
        {{-- Populated via AJAX --}}
    </div>

    <div class="row" id="locationContainer" style="display: none;">
        <style>
            .select2-container {
                width: 100% !important;
            }

            .select2-container .select2-selection--multiple {
                width: 100% !important;
            }
        </style>
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>Company Location</label>
                <select class="form-control select2 w-100" name="company_locations[]" id="company_locations" multiple
                    disabled style="width: 100% !important;">
                    <option value="">Select Company Location</option>
                    @foreach(get_locations() as $loc)
                        <option value="{{ $loc->id }}" @selected($loadingProgram->company_location_id == $loc->id || (is_array($loadingProgram->company_locations) && in_array($loc->id, $loadingProgram->company_locations)))>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>Arrival Location</label>
                <select class="form-control select2 w-100" name="arrival_locations[]" id="arrival_locations" multiple
                    disabled style="width: 100% !important;">
                    @foreach($arrivalLocations as $loc)
                        <option value="{{ $loc['id'] }}" selected>{{ $loc['text'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-4 col-md-4">
            <div class="form-group">
                <label>Sub Arrival Location</label>
                <select class="form-control select2 w-100" name="sub_arrival_locations[]" id="sub_arrival_locations"
                    multiple disabled style="width: 100% !important;">
                    @foreach($subArrivalLocations as $loc)
                        <option value="{{ $loc['id'] }}" selected>{{ $loc['text'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row" id="lineItemsContainer" style="display: none;">
        <style>
            #itemsTable {
                width: 100% !important;
            }
            #itemsTable th, #itemsTable td {
                padding: 8px 4px !important;
                vertical-align: middle !important;
            }
        </style>
        <div class="col-12">
            <h6 class="header-heading-sepration">
                Loading Program Items
                <button type="button" class="btn btn-sm btn-primary float-right" id="addItemBtn">Add Item</button>
            </h6>
            {{-- WhatsApp message paste: har truck TRU: se shuru, baqi prefix kisi bhi order me --}}
            <div class="border rounded p-2 mb-2" id="whatsappPasteBox" style="background:#fbfbfb;">
                <label class="mb-1"><b>Paste Trucks (WhatsApp Message)</b></label>
                <div class="mb-2" style="color:#333; font-size:13px; line-height:1.6;">
                    <div>Start every truck with <b>TRU:</b>. The other lines of that truck can come in any order.</div>
                    <div>
                        <b>Required:</b> <b>TRU:</b> Truck Number, <b>CON:</b> Container Number, <b>BER:</b> Berth No
                        &nbsp;|&nbsp;
                        <b>Optional:</b> <b>PH:</b> Phone, <b>CNIC:</b> CNIC, <b>NAM:</b> Driver Name
                    </div>
                    <div>Enter the Marking and Qty in the table after the trucks are added.</div>
                </div>
                <textarea id="whatsappTrucksText" class="form-control form-control-sm" rows="6" autocomplete="off"
                    placeholder="TRU: ABC-123&#10;CON: ABCD1234567&#10;BER: 1&#10;PH: 03001234567&#10;CNIC: 12345-1234567-1&#10;NAM: Driver Name&#10;&#10;TRU: XYZ-456&#10;CON: WXYZ7654321&#10;BER: 2"></textarea>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-success" id="parseTrucksBtn">Parse &amp; Add Trucks</button>
                    <button type="button" class="btn btn-sm btn-light" id="clearTrucksTextBtn">Clear</button>
                </div>
                <div id="parseTrucksResult" class="mt-2" style="display:none;"></div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="itemsTable">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 11%">Truck Number *</th>
                            <th style="width: 10%">Container Number *</th>
                            <th style="width: 7%">Berth No *</th>
                            <th style="width: 8%">S.Bill No</th>
                            <th style="width: 9%">Driver Name</th>
                            <th style="width: 9%">Contact Details</th>
                            <th style="width: 9%">Driver CNIC</th>
                            <th style="width: 12%">Transporter</th>
                            @if ($markingOptions->isNotEmpty())
                                <th style="width: 15%">Marking *</th>
                            @endif
                            <th style="width: 8%">Qty (MT)</th>
                            <th style="width: 5%">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="itemsList">
                        @forelse($loadingProgram->loadingProgramItems as $index => $item)
                            <tr class="item-row" data-index="{{ $index }}">
                                <td>
                                        <input type="text" name="loading_program_items[{{ $index }}][truck_number]"
                                        class="form-control form-control-sm" required
                                        value="{{ $item->truck_number }}" @disabled($item->exportFirstWeighbridge)>
                                    <input type="hidden" name="loading_program_items[{{ $index }}][id]" value="{{ $item->id }}">
                                    <input type="hidden" name="loading_program_items[{{ $index }}][transaction_number]"
                                        value="{{ $item->transaction_number }}">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[{{ $index }}][container_number]" required
                                        class="form-control form-control-sm" value="{{ $item->container_number }}" @disabled($item->exportFirstWeighbridge)>
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[{{ $index }}][berth_no]" required
                                        class="form-control form-control-sm" value="{{ $item->berth_no }}" @disabled($item->exportFirstWeighbridge)>
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm item-sbill-display"
                                        value="{{ $item->s_bill_no ?? '' }}" readonly
                                        style="background:#f8f9fa; color:#555;" tabindex="-1">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[{{ $index }}][driver_name]"
                                        class="form-control form-control-sm" value="{{ $item->driver_name }}" @disabled($item->exportFirstWeighbridge)>
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[{{ $index }}][contact_details]"
                                        class="form-control form-control-sm" value="{{ $item->contact_details }}" @disabled($item->exportFirstWeighbridge)>
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[{{ $index }}][driver_cnic]"
                                        class="form-control form-control-sm" value="{{ $item->driver_cnic }}" @disabled($item->exportFirstWeighbridge)>
                                </td>
                                <td>
                                    @php
                                        // Weighed rows keep their saved transporter; others take the logistics transporter
                                        $lockToLogistics = $logisticsTransporterId && !$item->exportFirstWeighbridge;
                                        $rowTransporterId = $lockToLogistics ? $logisticsTransporterId : $item->transporter_id;
                                    @endphp
                                    <select name="loading_program_items[{{ $index }}][transporter_id]" class="form-control form-control-sm select2 transporter-select {{ $lockToLogistics ? 'autofill-locked' : '' }}" @disabled($item->exportFirstWeighbridge || $lockToLogistics)>
                                        <option value="">Select Transporter</option>
                                        @foreach($Transporters as $transporter)
                                            <option value="{{ $transporter->id }}" @selected($rowTransporterId == $transporter->id)>{{ $transporter->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                @if ($markingOptions->isNotEmpty())
                                    @php
                                        // Saved markings: nayi list, warna purani single marking
                                        $savedMarkingIds = collect(explode(',', (string) ($item->export_delivery_order_packing_item_ids ?: $item->export_delivery_order_packing_item_id)))
                                            ->map(fn ($id) => (int) $id)->filter()->unique()->values();
                                    @endphp
                                    <td>
                                        <select name="loading_program_items[{{ $index }}][export_delivery_order_packing_item_ids][]" multiple
                                            data-placeholder="Select Marking"
                                            class="form-control form-control-sm select2 marking-select {{ $item->exportFirstWeighbridge ? 'marking-fixed' : '' }}"
                                            @disabled($item->exportFirstWeighbridge)>
                                            @if ($item->exportFirstWeighbridge)
                                                {{-- Weighed truck: sirf saved markings, badal nahi sakte --}}
                                                @foreach ($savedMarkingIds as $savedId)
                                                    @php $savedMarking = $markingOptions->firstWhere('id', $savedId); @endphp
                                                    <option value="{{ $savedId }}" selected>{{ $savedMarking['label'] ?? ($item->marking_labeling ?: 'Marking') }}</option>
                                                @endforeach
                                            @else
                                                @foreach ($markingOptions as $option)
                                                    <option value="{{ $option['id'] }}" @selected($savedMarkingIds->contains($option['id']))>{{ $option['label'] }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </td>
                                @endif
                                <td>
                                    <input type="number" name="loading_program_items[{{ $index }}][qty]"
                                        class="form-control form-control-sm item-qty" step="0.001" min="0"
                                        value="{{ $item->qty ?? 0 }}" @disabled($item->exportFirstWeighbridge)>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-danger remove-item-btn" @disabled($item->exportFirstWeighbridge)>
                                        <i class="ft-trash-2"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="item-row" data-index="0">
                                <td>
                                    <input type="text" name="loading_program_items[0][truck_number]"
                                        class="form-control form-control-sm" required value="">
                                    <input type="hidden" name="loading_program_items[0][id]" value="">
                                    <input type="hidden" name="loading_program_items[0][transaction_number]" value="">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[0][container_number]" required
                                        class="form-control form-control-sm" value="">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[0][berth_no]" required
                                        class="form-control form-control-sm" value="">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm item-sbill-display"
                                        value="{{ $loadingProgram->s_bill_no ?? '' }}" readonly
                                        style="background:#f8f9fa; color:#555;" tabindex="-1">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[0][driver_name]"
                                        class="form-control form-control-sm" value="">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[0][contact_details]"
                                        class="form-control form-control-sm" value="">
                                </td>
                                <td>
                                    <input type="text" name="loading_program_items[0][driver_cnic]"
                                        class="form-control form-control-sm" value="">
                                </td>
                                <td>
                                    <select name="loading_program_items[0][transporter_id]" class="form-control form-control-sm select2 transporter-select {{ $logisticsTransporterId ? 'autofill-locked' : '' }}" @disabled($logisticsTransporterId)>
                                        <option value="">Select Transporter</option>
                                        @foreach($Transporters as $transporter)
                                            <option value="{{ $transporter->id }}" @selected($logisticsTransporterId == $transporter->id)>{{ $transporter->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                @if ($markingOptions->isNotEmpty())
                                    <td>
                                        <select name="loading_program_items[0][export_delivery_order_packing_item_ids][]" multiple
                                            data-placeholder="Select Marking"
                                            class="form-control form-control-sm select2 marking-select">
                                            @foreach ($markingOptions as $option)
                                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endif
                                <td>
                                    <input type="number" name="loading_program_items[0][qty]"
                                        class="form-control form-control-sm item-qty" step="0.001" min="0"
                                        value="0">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-danger remove-item-btn">
                                        <i class="ft-trash-2"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group">
                <label>Remark:</label>
                <textarea name="remark" placeholder="Remarks" class="form-control">{{ $loadingProgram->remark }}</textarea>
            </div>
        </div>
    </div>
    <div class="row mt-2">
        <div class="col-12">
            <div class="alert alert-danger" id="qty-balance-alert" style="display:none;"></div>
        </div>
    </div>
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save &amp; Complete</button>
        </div>
    </div>
</form>

<script>
    window.isUpdatingUI = false;
    window.isSelectingEO = false;
    
    $(document).ready(function() {
        $('.select2').select2({ width: '100%' });

        // Transporter from the export order's logistics (null when none)
        const logisticsTransporterId = @json($logisticsTransporterId);
        // DO packing rows (marking) with the qty left on each
        const markingOptions = @json($markingOptions);

        // Locked transporter selects are disabled, so enable them for the submit and lock them again right after
        $('#ajaxSubmit').on('submit', function(e) {
            // Duplicate truck / container: warning aur save nahi
            const duplicateErrors = tableDuplicateErrors();
            if (duplicateErrors.length) {
                e.preventDefault();
                e.stopImmediatePropagation();
                showErrorList('Duplicate Truck / Container', duplicateErrors);
                return false;
            }
            const markingError = checkMarkings();
            if (markingError) {
                e.preventDefault();
                e.stopImmediatePropagation();
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Validation Error', text: markingError, confirmButtonColor: '#D95000' });
                else alert(markingError);
                return false;
            }
            const $locked = $(this).find('select.autofill-locked');
            $locked.prop('disabled', false);
            setTimeout(function() {
                $locked.prop('disabled', true).trigger('change.select2');
            }, 0);
        });

        // Initial state logic
        const initialEOIds = $('#export_order_id').val();
        const initialDOIds = $('#delivery_order_id').val();
        
        if (initialEOIds && initialEOIds.length > 0) {
            get_export_order(initialEOIds, $('#main_company_location_id').val(), true);
        }

        if (initialDOIds && initialDOIds.length > 0) {
            $('#exportOrderDataContainer').show();
            $('#locationContainer').show();
            $('#lineItemsContainer').show();
            syncDOSelectionState(initialDOIds);
        }

        $('#main_company_location_id').change(function() {
            if (window.isUpdatingUI) return;
            const locationId = $(this).val();
            const $eoSelect = $('#export_order_id');
            const $doSelect = $('#delivery_order_id');
            
            window.isUpdatingUI = true;
            $eoSelect.empty().prop('disabled', true).trigger('change.select2');
            $doSelect.empty().prop('disabled', true).trigger('change.select2');
            $('#exportOrderDataContainer').html('').hide();
            $('#lineItemsContainer').hide();
            $('#locationContainer').hide();
            window.isUpdatingUI = false;

            if (locationId) {
                $.ajax({
                    url: '{{ route('fetch.export.orders.by.location') }}',
                    type: 'GET',
                    data: { location_id: locationId },
                    success: function(response) {
                        if (response.success) {
                            window.isUpdatingUI = true;
                            $eoSelect.append('<option value="">Select Export Order</option>');
                            response.export_orders.forEach(eo => {
                                $eoSelect.append(`<option value="${eo.id}">${eo.reference_no}</option>`);
                            });
                            $eoSelect.prop('disabled', false).trigger('change.select2');
                            window.isUpdatingUI = false;
                        }
                    }
                });
            }
        });

        $('#export_order_id').change(function() {
            if (window.isUpdatingUI) return;
            var export_order_ids = $(this).val();
            const $doSelect = $('#delivery_order_id');
            const company_location_id = $('#main_company_location_id').val();

            if (export_order_ids && export_order_ids.length > 0) {
                window.isSelectingEO = true;
                $doSelect.prop('disabled', false);
                get_export_order(export_order_ids, company_location_id);
            } else {
                window.isUpdatingUI = true;
                $('#exportOrderDataContainer').html('').hide();
                $('#delivery_order_id').empty().prop('disabled', true).trigger('change.select2');
                $('#lineItemsContainer').hide();
                $('#locationContainer').hide();
                window.isUpdatingUI = false;
            }
        });

        $('#delivery_order_id').change(function() {
            if (window.isUpdatingUI) return;
            var delivery_order_ids = $(this).val() || [];
            
            if (delivery_order_ids.length > 0) {
                $.ajax({
                    url: '{{ route('get.delivery-orders.by.export-order.loading.edit') }}',
                    type: 'GET',
                    data: { 
                        export_order_id: $('#export_order_id').val(),
                        company_location_id: $('#main_company_location_id').val(),
                        loading_program_id: '{{ $loadingProgram->id }}'
                    },
                    success: function(response) {
                        if (response.success && response.delivery_orders) {
                            window.allFetchedDOs = response.delivery_orders;
                            syncDOSelectionState(delivery_order_ids, response.delivery_orders);
                        }
                    }
                });
                $('#locationContainer').show();
                $('#lineItemsContainer').show();
            } else {
                hideDODetailsAndLocations();
            }
        });

        function syncDOSelectionState(selectedIds) {
            if (window.isUpdatingUI) return;
            window.isUpdatingUI = true;
            
            var selectedDOs = [];
            if (window.allFetchedDOs) {
                selectedDOs = window.allFetchedDOs.filter(function(d) {
                    return selectedIds.includes(d.id.toString());
                });
            }

            if (selectedIds.length > 0) {
                $('#exportOrderDataContainer').show();
                var $wrapper = $('#delivery_order_details_wrapper');
                if ($wrapper.length) {
                    $wrapper.show();
                    $('.do-tab-item, .do-pane').hide().removeClass('show active');
                    selectedIds.forEach(function(id, idx) {
                        var $tab = $('.do-tab-item[data-do-id="' + id + '"]');
                        var $pane = $('.do-pane[data-do-id="' + id + '"]');
                        $tab.show();
                        $pane.show();
                        if (idx === 0) {
                            $tab.find('a').addClass('active');
                            $pane.addClass('show active');
                        } else {
                            $tab.find('a').removeClass('active');
                        }
                    });
                }
                $('#locationContainer').show();
                $('#lineItemsContainer').show();
                populateLocationFields(selectedDOs);
                window.isUpdatingUI = false;
            } else {
                hideDODetailsAndLocations();
            }
        }

        function populateLocationFields(deliveryOrders) {
            window.isUpdatingUI = true;
            let selA = []; let selS = []; let selC = [];
            deliveryOrders.forEach(d => {
                if (d.locations) d.locations.forEach(l => {
                    if (l.company_location_id && !selC.includes(l.company_location_id.toString())) selC.push(l.company_location_id.toString());
                    if (l.arrival_location_ids) l.arrival_location_ids.split(',').forEach(id => { if (id.trim() && !selA.includes(id.trim())) selA.push(id.trim()); });
                    if (l.sub_arrival_location_ids) l.sub_arrival_location_ids.split(',').forEach(id => { if (id.trim() && !selS.includes(id.trim())) selS.push(id.trim()); });
                });
            });

            $('#company_locations, #arrival_locations, #sub_arrival_locations').prop('disabled', false);
            $('#company_locations').empty(); 
            @json(get_locations()).forEach(l => { if (selC.includes(l.id.toString())) $('#company_locations').append(new Option(l.name, l.id, true, true)); });
            
            $('#arrival_locations').empty();
            deliveryOrders.forEach(d => {
                if (d.locations) d.locations.forEach(l => {
                    if (l.arrival_locations) l.arrival_locations.forEach(al => $('#arrival_locations').append(new Option(al.name, al.id, true, true)));
                });
            });

            $('#sub_arrival_locations').empty();
            deliveryOrders.forEach(d => {
                if (d.locations) d.locations.forEach(l => {
                    if (l.sub_arrival_locations) l.sub_arrival_locations.forEach(sal => $('#sub_arrival_locations').append(new Option(sal.name, sal.id, true, true)));
                });
            });

            $('#company_locations').val(selC).trigger('change.select2');
            $('#company_locations, #arrival_locations, #sub_arrival_locations').prop('disabled', true);
            window.isUpdatingUI = false;
        }

        function hideDODetailsAndLocations() {
            window.isUpdatingUI = true;
            $('#exportOrderDataContainer').hide();
            $('#delivery_order_details_wrapper').hide();
            $('#locationContainer').hide();
            $('#lineItemsContainer').hide();
            window.isUpdatingUI = false;
        }

        let itemIndex = {{ max(1, $loadingProgram->loadingProgramItems->count()) }};
        $('#addItemBtn').click(function() {
            addItemRow(itemIndex);
            itemIndex++;
        });

        function get_export_order(export_order_ids, company_location_id, isInitial = false) {
            $.ajax({
                url: '{{ route('get.export-order.related.data') }}',
                type: 'GET',
                data: { 
                    export_order_id: export_order_ids,
                    company_location_id: company_location_id,
                    loading_program_id: '{{ $loadingProgram->id }}'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        window.isUpdatingUI = true;
                        $('#exportOrderDataContainer').html(response.html).show();
                        $('.select2').select2({ width: '100%' });

                        if (response.delivery_orders) {
                            window.allFetchedDOs = response.delivery_orders;
                        }

                        if (response.export_orders) {
                            window.allFetchedEOs = response.export_orders;
                        }

                        const currentDOs = $('#delivery_order_id').val() || [];
                        $('#delivery_order_id').empty();
                        (response.delivery_orders || []).forEach(doItem => {
                            $('#delivery_order_id').append(new Option(doItem.reference_no, doItem.id, false, currentDOs.includes(doItem.id.toString())));
                        });
                        $('#delivery_order_id').val(currentDOs).trigger('change.select2');
                        window.isUpdatingUI = false;
                        if (currentDOs.length > 0) syncDOSelectionState(currentDOs);
                    }
                },
                complete: function() { window.isSelectingEO = false; }
            });
        }

        // data: paste se aayi values (optional). skipCheck: bulk add me balance check aakhir me ek baar
        function addItemRow(index, data = {}, skipCheck = false) {
            const transporterOptions = `@foreach($Transporters as $transporter)<option value="{{ $transporter->id }}">{{ $transporter->name }}</option>@endforeach`;
            const itemHtml = `
                <tr class="item-row" data-index="${index}">
                    <td><input type="text" name="loading_program_items[${index}][truck_number]" class="form-control form-control-sm" required></td>
                    <td><input type="text" name="loading_program_items[${index}][container_number]" class="form-control form-control-sm" required></td>
                    <td><input type="text" name="loading_program_items[${index}][berth_no]" class="form-control form-control-sm" required></td>
                    <td><input type="text" class="form-control form-control-sm item-sbill-display" value="${$('#s_bill_no').val()}" readonly style="background:#f8f9fa; color:#555;" tabindex="-1"></td>
                    <td><input type="text" name="loading_program_items[${index}][driver_name]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="loading_program_items[${index}][contact_details]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="loading_program_items[${index}][driver_cnic]" class="form-control form-control-sm"></td>
                    <td><select name="loading_program_items[${index}][transporter_id]" class="form-control form-control-sm select2 transporter-select"><option value="">Select Transporter</option>${transporterOptions}</select></td>
                    ${markingOptions.length ? `<td><select name="loading_program_items[${index}][export_delivery_order_packing_item_ids][]" multiple data-placeholder="Select Marking" class="form-control form-control-sm select2 marking-select"></select></td>` : ''}
                    <td><input type="number" name="loading_program_items[${index}][qty]" class="form-control form-control-sm item-qty" step="0.001" min="0" value="0"></td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-item-btn"><i class="ft-trash-2"></i></button></td>
                </tr>
            `;
            $('#itemsList').append(itemHtml);
            const $newRow = $('#itemsList tr.item-row').last();
            // Marking options (label text safe tareeqe se)
            const $markingSel = $newRow.find('select.marking-select');
            markingOptions.forEach(o => $markingSel.append(new Option(o.label, o.id, false, false)));
            // Values .val() se (HTML me nahi jodte, taake message ka koi bhi text safe rahe)
            ['truck_number', 'container_number', 'berth_no', 'driver_name', 'contact_details', 'driver_cnic'].forEach(function(field) {
                if (data[field]) $newRow.find(`input[name="loading_program_items[${index}][${field}]"]`).val(data[field]);
            });
            // New rows also get the export order's logistics transporter, locked
            if (logisticsTransporterId) {
                $newRow.find('.transporter-select').val(logisticsTransporterId)
                    .prop('disabled', true).addClass('autofill-locked');
            }
            $newRow.find('.select2').select2({ width: '100%' });
            if (!skipCheck) checkQtyBalance();
        }

        // --- Marking (DO packing rows, multi-select). Truck ki qty uski markings me order se bharti hai
        // (pehli marking ka bacha MT pehle, phir agli) - backend jaisa. Sirf ek marking ho to auto-select aur lock ---
        function markingRows() {
            return $('#itemsList tr.item-row').filter(function() {
                return $(this).find('select.marking-select:not(.marking-fixed)').length > 0;
            });
        }

        const round3 = v => Math.round(v * 1000) / 1000;

        // Har editable truck par kam se kam ek marking aur marking ka MT kaafi ho; returns the first problem (or '')
        function checkMarkings() {
            if (!markingOptions.length) return '';
            const single = markingOptions.length === 1;
            const left = {};
            markingOptions.forEach(o => { left[o.id] = parseFloat(o.remaining) || 0; });

            // 1) Har row ki qty markings me order se bharo
            const rows = [];
            let error = '';
            markingRows().each(function() {
                const $row = $(this), $sel = $row.find('select.marking-select'), $qty = $row.find('.item-qty');
                if (single && !$sel.hasClass('marking-auto')) {
                    // Locked like the logistics transporter (re-enabled on submit)
                    $sel.val([String(markingOptions[0].id)]).prop('disabled', true)
                        .addClass('autofill-locked marking-auto').trigger('change.select2');
                }
                const ids = ($sel.val() || []).map(String);
                const qty = round3(parseFloat($qty.val()) || 0);
                const available = round3(ids.reduce((sum, id) => sum + Math.max(0, left[id] || 0), 0));
                const split = {};
                let need = qty;
                ids.forEach(id => {
                    const take = round3(Math.min(need, Math.max(0, left[id] || 0)));
                    if (take > 0) { split[id] = take; left[id] = round3(left[id] - take); need = round3(need - take); }
                });
                const over = ids.length > 0 && need > 0.0005;
                $qty.toggleClass('is-invalid', over);
                if (!error && !ids.length) error = 'Please select the Marking for every truck.';
                if (!error && over) {
                    const labels = ids.map(id => (markingOptions.find(o => String(o.id) === id) || {}).label).join('", "');
                    error = 'Marking "' + labels + '" has only ' + available.toFixed(3) + ' MT left. You have entered ' + qty.toFixed(3) + ' MT.';
                }
                rows.push({ $sel: $sel, split: split });
            });

            // 2) Dropdown me har marking ka "MT left" (doosri rows ka liya hua minus); khatam marking disabled
            rows.forEach(function(r) {
                let changed = false;
                r.$sel.find('option').each(function() {
                    const o = markingOptions.find(m => String(m.id) === this.value);
                    if (!o) return;
                    const rowLeft = Math.max(0, round3((left[o.id] || 0) + (r.split[this.value] || 0)));
                    const text = o.label + ' - ' + rowLeft.toFixed(3) + ' MT left';
                    const disable = rowLeft <= 0.0005 && !this.selected;
                    if (this.text !== text || this.disabled !== disable) {
                        this.text = text;
                        this.disabled = disable;
                        changed = true;
                    }
                });
                if (changed) r.$sel.trigger('change.select2');
            });
            return error;
        }

        $(document).on('change', 'select.marking-select', function() {
            checkQtyBalance();
        });

        // --- Qty Balance Validation ---
        const doBalance = parseFloat($('#do_balance_qty').val()) || 0;

        function checkQtyBalance() {
            const markingError = checkMarkings();
            if (markingError && markingError.indexOf('Please select') !== 0) {
                $('#qty-balance-alert').html('<i class="fa fa-exclamation-triangle mr-1"></i> ' + $('<div>').text(markingError).html()).show();
                $('.submitbutton').attr('disabled', true);
                return;
            }
            let totalQty = 0;
            $('.item-qty:not([disabled])').each(function() {
                totalQty += parseFloat($(this).val()) || 0;
            });
            totalQty = Math.round(totalQty * 1000) / 1000;
            const balance = Math.round(doBalance * 1000) / 1000;

            if (totalQty > balance) {
                $('#qty-balance-alert').html(
                    `<i class="fa fa-exclamation-triangle mr-1"></i> Total Qty <b>${totalQty.toFixed(3)} MT</b> exceeds DO Balance <b>${balance.toFixed(3)} MT</b>.`
                ).show();
                $('.submitbutton').attr('disabled', true);
            } else {
                $('#qty-balance-alert').hide();
                $('.submitbutton').attr('disabled', false);
            }
        }

        $(document).on('input change', '.item-qty', checkQtyBalance);
        $(document).on('click', '.remove-item-btn', function() {
            $(this).closest('tr').remove();
            checkQtyBalance();
        });

        // --- WhatsApp paste: message se trucks ---
        // Same export order ke doosre loading programs ke containers: { NORMALIZED: program id }
        const usedContainers = @json($usedContainers);
        // Logistics se is program me kitne trucks aa sakte hain (null = koi limit nahi)
        const truckLimit = @json($truckLimit);

        const PASTE_PREFIXES = {
            TRU: 'truck_number', CON: 'container_number', BER: 'berth_no',
            PH: 'contact_details', CNIC: 'driver_cnic', NAM: 'driver_name'
        };
        const FIELD_LABELS = {
            truck_number: 'Truck Number (TRU:)', container_number: 'Container Number (CON:)', berth_no: 'Berth No (BER:)',
            contact_details: 'Phone (PH:)', driver_cnic: 'CNIC (CNIC:)', driver_name: 'Driver Name (NAM:)'
        };
        const REQUIRED_FIELDS = ['truck_number', 'container_number', 'berth_no'];

        // Compare ke liye: spaces hata kar uppercase (backend jaisa)
        function normCode(value) {
            return String(value || '').replace(/\s+/g, '').toUpperCase();
        }

        function escapeHtml(text) {
            return $('<div>').text(String(text)).html();
        }

        function showErrorList(title, list) {
            const html = '<div style="text-align:left; max-height:300px; overflow:auto;"><ul class="pl-3 mb-0">'
                + list.map(m => '<li>' + escapeHtml(m) + '</li>').join('') + '</ul></div>';
            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: title, html: html, confirmButtonColor: '#D95000' });
            else alert(title + '\n\n' + list.join('\n'));
        }

        function rowField($row, field) {
            return $.trim($row.find(`input[name$="[${field}]"]`).val() || '');
        }

        // Row jis me kuch bhi nahi bhara (default khali row) - paste par hat jati hai
        function isBlankRow($row) {
            if ($row.find('input[name$="[id]"]').val()) return false;
            if (parseFloat($row.find('.item-qty').val()) || 0) return false;
            let blank = true;
            $row.find('input[type="text"][name]').each(function() {
                if ($.trim($(this).val())) blank = false;
            });
            return blank;
        }

        function usedContainerError(container) {
            return usedContainers && usedContainers[container]
                ? `Container ${container} is already in Loading Program #${usedContainers[container]} of the same Export Order.`
                : '';
        }

        // Table ki saari rows (locked bhi): truck / container dobara, ya container doosre program me
        function tableDuplicateErrors() {
            const errors = [], trucks = {}, containers = {};
            $('#itemsList tr.item-row').each(function(i) {
                const $row = $(this), rowNo = i + 1;
                const truck = normCode(rowField($row, 'truck_number'));
                const container = normCode(rowField($row, 'container_number'));
                let bad = false;
                if (truck) {
                    if (trucks[truck]) { errors.push(`Truck ${truck} is entered more than once (row ${trucks[truck]} and row ${rowNo}).`); bad = true; }
                    else trucks[truck] = rowNo;
                }
                if (container) {
                    if (containers[container]) { errors.push(`Container ${container} is entered more than once (row ${containers[container]} and row ${rowNo}).`); bad = true; }
                    else {
                        containers[container] = rowNo;
                        const usedError = usedContainerError(container);
                        if (usedError) { errors.push(`Row ${rowNo}: ${usedError}`); bad = true; }
                    }
                }
                $row.toggleClass('table-danger', bad);
            });
            return errors;
        }

        // Message -> { trucks: [{line, data}], errors: [], ignored: [] }
        function parseWhatsappTrucks(text) {
            const trucks = [], errors = [], ignored = [];
            let current = null;

            String(text || '').split(/\r?\n/).forEach(function(rawLine, i) {
                const lineNo = i + 1;
                // WhatsApp ke chhupe characters (direction marks, zero-width) hatao
                let line = rawLine.replace(/[​-‏‪-‮⁦-⁩﻿ ]/g, ' ').trim();
                // Copy kiye message ka header: "[07/12/26, 10:15 am] Naveed: TRU: ..."
                line = line.replace(/^\[[^\]]{4,40}\]\s*[^:]{1,60}:\s*/, '').trim();
                if (!line) return;

                const match = line.match(/^[*_~\s]*(TRU|CON|BER|PH|CNIC|NAM)[*_~\s]*:\s*(.*)$/i);
                if (!match) {
                    // Sirf numbering ("1:", "2)", "3.", "4-") chup chaap ignore
                    if (!/^\d+\s*[:.)\-]?$/.test(line)) ignored.push(`Line ${lineNo}: ${line}`);
                    return;
                }

                const field = PASTE_PREFIXES[match[1].toUpperCase()];
                let value = match[2].replace(/^[*_~\s]+|[*_~\s]+$/g, '');
                if (field === 'truck_number' || field === 'container_number') value = normCode(value);

                if (field === 'truck_number') {
                    current = { line: lineNo, data: {} };
                    trucks.push(current);
                } else if (!current) {
                    errors.push(`Line ${lineNo}: "${line}" comes before any TRU: line.`);
                    return;
                }

                if (Object.prototype.hasOwnProperty.call(current.data, field)) {
                    errors.push(`Line ${lineNo}: ${FIELD_LABELS[field]} is given twice for the truck at line ${current.line}. Is a TRU: line missing?`);
                    return;
                }
                current.data[field] = value;
            });

            if (!trucks.length && !errors.length) errors.push('No truck found. Every truck must start with TRU:');

            // Required fields
            trucks.forEach(function(t, i) {
                const name = `Truck ${i + 1} (line ${t.line}${t.data.truck_number ? ', ' + t.data.truck_number : ''})`;
                REQUIRED_FIELDS.forEach(function(field) {
                    if (!t.data[field]) errors.push(`${name}: ${FIELD_LABELS[field]} is missing.`);
                });
            });

            // Duplicates: message ke andar, table me pehle se, aur container doosre program me
            const tableTrucks = {}, tableContainers = {};
            $('#itemsList tr.item-row').each(function(i) {
                const truck = normCode(rowField($(this), 'truck_number'));
                const container = normCode(rowField($(this), 'container_number'));
                if (truck) tableTrucks[truck] = i + 1;
                if (container) tableContainers[container] = i + 1;
            });
            const seenTrucks = {}, seenContainers = {};
            trucks.forEach(function(t) {
                const truck = t.data.truck_number, container = t.data.container_number;
                if (truck) {
                    if (seenTrucks[truck]) errors.push(`Truck ${truck} is in the message twice (line ${seenTrucks[truck]} and line ${t.line}).`);
                    else seenTrucks[truck] = t.line;
                    if (tableTrucks[truck]) errors.push(`Truck ${truck} (line ${t.line}) is already in the table (row ${tableTrucks[truck]}).`);
                }
                if (container) {
                    if (seenContainers[container]) errors.push(`Container ${container} is in the message twice (line ${seenContainers[container]} and line ${t.line}).`);
                    else seenContainers[container] = t.line;
                    if (tableContainers[container]) errors.push(`Container ${container} (line ${t.line}) is already in the table (row ${tableContainers[container]}).`);
                    const usedError = usedContainerError(container);
                    if (usedError) errors.push(`Line ${t.line}: ${usedError}`);
                }
            });

            // Logistics truck limit (kam chal sakte hain, zyada nahi)
            if (truckLimit !== null && trucks.length) {
                const keptRows = $('#itemsList tr.item-row').filter(function() { return !isBlankRow($(this)); }).length;
                const total = keptRows + trucks.length;
                if (total > truckLimit) {
                    errors.push(`Logistics allows only ${truckLimit} truck(s) for this Loading Program. Table has ${keptRows} and the message has ${trucks.length} (total ${total}).`);
                }
            }

            return { trucks: trucks, errors: errors, ignored: ignored };
        }

        $('#parseTrucksBtn').on('click', function() {
            const $result = $('#parseTrucksResult');
            const parsed = parseWhatsappTrucks($('#whatsappTrucksText').val());

            if (parsed.errors.length) {
                $result.hide();
                showErrorList('Trucks not added (' + parsed.errors.length + ' problem' + (parsed.errors.length > 1 ? 's' : '') + ')', parsed.errors);
                return;
            }

            // Khali default row hatao, phir har truck ki row
            $('#itemsList tr.item-row').filter(function() { return isBlankRow($(this)); }).remove();
            parsed.trucks.forEach(function(t) {
                addItemRow(itemIndex, t.data, true);
                itemIndex++;
            });
            syncSBillNo();
            checkQtyBalance();
            $('#whatsappTrucksText').val('');

            let html = '<div class="alert alert-success mb-1 py-1"><i class="fa fa-check mr-1"></i> <b>' + parsed.trucks.length
                + '</b> truck(s) added. Please select Marking and enter Qty for each truck.</div>';
            if (parsed.ignored.length) {
                html += '<div class="alert alert-warning mb-0 py-1"><b>' + parsed.ignored.length + ' line(s) without a prefix were ignored:</b><ul class="pl-3 mb-0">'
                    + parsed.ignored.map(m => '<li>' + escapeHtml(m) + '</li>').join('') + '</ul></div>';
            }
            $result.html(html).show();
        });

        $('#clearTrucksTextBtn').on('click', function() {
            $('#whatsappTrucksText').val('');
            $('#parseTrucksResult').hide().html('');
        });

        // Row hatane / truck-container badalne par purana red highlight saaf
        $(document).on('input', '#itemsList input[name$="[truck_number]"], #itemsList input[name$="[container_number]"]', function() {
            $(this).closest('tr').removeClass('table-danger');
        });

        // --- S.Bill No Sync: header input → all item rows (readonly) ---
        function syncSBillNo() {
            const val = $('#s_bill_no').val();
            $('.item-sbill-display').val(val);
        }
        $('#s_bill_no').on('input', syncSBillNo);
        // On page load, sync existing rows
        syncSBillNo();
        checkQtyBalance();
    });
</script>
