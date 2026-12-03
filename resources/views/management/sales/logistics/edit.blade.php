@php
    $isExport = ($logistics->type ?? 'sale_order') === 'export_order';
    $fromLocationId = $logistics->location;
    $fromLocationName = '';
    if ($fromLocationId && is_numeric($fromLocationId)) {
        $fromLocationName = \App\Models\Master\CompanyLocation::find($fromLocationId)?->name;
    }
    if (!$fromLocationName && ($logistics->type ?? 'sale_order') === 'sale_order' && $logistics->saleOrder) {
        $firstLoc = $logistics->saleOrder->locations->first();
        if ($firstLoc) {
            $fromLocationId = $firstLoc->location_id;
            $fromLocationName = $firstLoc->companyLocation?->name;
        }
    } elseif (!$fromLocationName && ($logistics->type ?? 'sale_order') === 'export_order' && $logistics->exportOrder) {
        $firstLocId = collect($logistics->exportOrder->company_location_ids ?? [])->first();
        if ($firstLocId) {
            $fromLocationId = $firstLocId;
            $fromLocationName = \App\Models\Master\CompanyLocation::find($firstLocId)?->name;
        }
    }
@endphp
<form action="{{ route('sales.logistics.update', $logistics->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')

    <input type="hidden" id="listRefresh" value="{{ route('sales.get.logistics.list') }}" data-appenddiv="filteredData" />

    @if(in_array(strtolower($logistics->am_approval_status ?? ''), ['approved', 'rejected']))
        <div class="alert alert-warning px-3 py-2 mt-2 mb-3">
            <i class="fa fa-exclamation-triangle"></i> <strong>Note:</strong> This Logistics record has already been <strong>{{ ucfirst($logistics->am_approval_status) }}</strong> and cannot be updated.
        </div>
    @elseif(strtolower($logistics->am_approval_status ?? '') === 'reverted')
        <div class="alert alert-info px-3 py-2 mt-2 mb-3">
            <i class="fa fa-info-circle"></i> <strong>Notice:</strong> This Logistics record was <strong>Reverted</strong>. Updating and submitting this form will reset its status to <strong>Pending</strong> for re-approval.
        </div>
    @endif

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row mb-2">
                <div class="col-12">
                    <h6 class="header-heading-sepration">Selection Detail</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select name="type" id="type" class="form-control select2" required>
                            <option value="" selected>Select Type</option>
                            <option value="sale_order">Sale Order</option>
                            <option value="export_order">Export Order</option>
                        </select>
                    </div>
                </div>
            </div>

            <div id="document_info_container" style="display: none;">
                <div class="row">
                    <div class="col-12">
                        <h6 class="header-heading-sepration text-uppercase">Document Information</h6>
                    </div>
                
                    <div class="col-md-4" id="customer_container" style="display: none;">
                        <div class="form-group">
                            <label for="customer_id" class="text-uppercase">Customer (Buyer)</label>
                            <select name="customer_id" id="customer_id" class="form-control select2" style="width: 100%;">
                                <option value="">Select Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Row 1: Loading Request, Date, SO # -->
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="sale_order_id" class="text-uppercase" id="document_select_label">Loading Request (Sale Order)</label>
                            <select name="sale_order_id" id="sale_order_id" class="form-control select2 document-select" style="width: 100%;">
                                <option value="">Select Sale Order</option>
                            </select>
                            <select name="export_order_id" id="export_order_id" class="form-control select2 document-select" style="width: 100%; display: none;">
                                <option value="">Select Export Order</option>
                                @foreach($exportOrders as $order)
                                    <option value="{{ $order->id }}">
                                        {{ $order->voucher_no }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="loading_request" id="loading_request">
                        </div>
                    </div>

                    <!-- Date (readonly - pre-filled on selection) -->
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="date" class="text-uppercase">Date</label>
                            <input type="date" name="date" id="date" class="form-control" readonly required>
                        </div>
                    </div>

                    <!-- SO # (readonly) -->
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="so_no" class="text-uppercase" id="document_no_label">SO #</label>
                            <input type="text" name="so_no" id="so_no" class="form-control" readonly>
                        </div>
                    </div>

                    <!-- Row 2: Order Qty, Commodity, Trade Term -->
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="so_qty" class="text-uppercase" id="order_qty_label">Sales Order Qty (kg)</label>
                            <input type="number" name="so_qty" id="so_qty" class="form-control" readonly>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="commodity" class="text-uppercase">Commodity</label>
                            <input type="text" name="commodity" id="commodity" class="form-control" readonly>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="sauda_type" class="text-uppercase" id="trade_term_label">Sauda Type</label>
                            <input type="text" name="sauda_type" id="sauda_type" class="form-control" readonly>
                        </div>
                    </div>

                    <!-- Row 3: Locations -->
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="location" class="text-uppercase">From Location</label>
                            <select name="location" id="location" class="form-control select2" required style="width: 100%;">
                                <option value="">Select From Location</option>
                                @if($fromLocationId && $fromLocationName)
                                    <option value="{{ $fromLocationId }}" selected>{{ $fromLocationName }}</option>
                                @endif
                                @foreach($companyLocations as $loc)
                                    @if($loc->id != $fromLocationId)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <input type="hidden" name="hidden_location" id="hidden_location" value="{{ $fromLocationId }}">
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="factory" class="text-uppercase">Factory</label>
                            <select name="factory[]" id="factory" class="form-control select2" multiple style="width: 100%;">
                                @if($logistics->factory)
                                    @php
                                        $savedFactories = is_array($logistics->factory) ? $logistics->factory : array_map('trim', explode(',', $logistics->factory));
                                    @endphp
                                    @foreach($arrivalLocations as $factory)
                                        @if(in_array($factory->name, $savedFactories) || in_array($factory->id, $savedFactories))
                                            <option value="{{ $factory->name }}" selected>{{ $factory->name }}</option>
                                        @endif
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="to_location" class="text-uppercase" id="to_location_label">{{ $logistics->type === 'export_order' ? 'Port of Loading' : 'To Location' }}</label>
                            <div id="to_location_input_wrapper" style="{{ $logistics->type === 'export_order' ? 'display: none;' : '' }}">
                                <input type="text" {{ $logistics->type === 'export_order' ? 'disabled' : 'name=to_location' }} id="to_location_input" class="form-control" value="{{ $logistics->type !== 'export_order' ? $logistics->to_location : '' }}" placeholder="Enter To Location" {{ $logistics->type === 'export_order' ? '' : 'required' }}>
                            </div>
                            <div id="to_location_select_wrapper" style="{{ $logistics->type === 'export_order' ? '' : 'display: none;' }}">
                                <select {{ $logistics->type === 'export_order' ? 'name=to_location' : 'disabled' }} id="to_location_select" class="form-control select2" style="width: 100%;" {{ $logistics->type === 'export_order' ? 'required' : '' }}>
                                    <option value="">Select Port of Loading</option>
                                    @if($logistics->type === 'export_order' && $logistics->to_location)
                                        @php
                                            $port = \App\Models\Master\Port::find($logistics->to_location);
                                        @endphp
                                        @if($port)
                                            <option value="{{ $port->id }}" selected>{{ $port->name }}</option>
                                        @endif
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Customer -->
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="customer" class="text-uppercase">Customer</label>
                            <input type="text" name="customer" id="customer" class="form-control" readonly>
                        </div>
                    </div>

                    <div class="col-md-4" style="display: none;">
                        <div class="form-group">
                            <label for="delivery_address" class="text-uppercase">Delivery Address</label>
                            <input type="text" name="delivery_address" id="delivery_address" class="form-control" readonly>
                        </div>
                    </div>
                </div>

                <div class="row export-only-fields" style="display: none;">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="job_order" class="text-uppercase">Job Order</label>
                            <input type="text" name="job_order" id="job_order" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="return_port" class="text-uppercase">Return Port</label>
                            <input type="text" name="return_port" id="return_port" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="booking_no" class="text-uppercase">Booking No</label>
                            <input type="text" name="booking_no" id="booking_no" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="shipping_line" class="text-uppercase">Shipping Line</label>
                            <input type="text" name="shipping_line" id="shipping_line" class="form-control" readonly>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <h6 class="header-heading-sepration text-uppercase">Logistics Items</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="itemsTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>Rate Type</th>
                                    <th>Rate</th>
                                    <th id="partner_column_label">Transporter</th>
                                    <th id="qty_column_label">Qty</th>
                                    {{-- Brand / Packing Size (export order only) hata diye; DB columns nullable hain, zaroorat ho to yeh comments hata dein
                                    <th class="export-only-fields" style="display: none;">Brand</th>
                                    <th class="export-only-fields" style="display: none;">Packing Size</th>
                                    --}}
                                    <th width="50">Action</th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <tr class="item-row">
                                    <td>
                                        <select name="items[0][rate_type]" class="form-control" required>
                                            <option value="">Select Type</option>
                                            <option value="Per MT">Per MT</option>
                                            <option value="Per KG">Per KG</option>
                                            <option value="Per Truck" selected>Per Truck</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="items[0][rate]" class="form-control"
                                            step="0.01" required>
                                    </td>
                                    <td>
                                        <select name="items[0][transporter]" class="form-control transporter-select" required>
                                            <option value="">Select Transporter</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="items[0][qty]" class="form-control"
                                            step="0.01" required>
                                    </td>
                                    {{-- Brand / Packing Size (export order only) hata diye
                                    <td class="export-only-fields" style="display: none;">
                                        <select name="items[0][brand]" class="form-control brand-select">
                                            <option value="">Select Brand</option>
                                        </select>
                                    </td>
                                    <td class="export-only-fields" style="display: none;">
                                        <select name="items[0][packing_size]" class="form-control packing-size-select">
                                            <option value="">Select Size</option>
                                        </select>
                                    </td>
                                    --}}
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-danger remove-row"
                                            disabled>
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="7">
                                        <button type="button" class="btn btn-sm btn-info" id="addRow">
                                            <i class="fa fa-plus"></i> Add row
                                        </button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="eoTruckInfo" class="small mt-2" style="display: none;"></div>
                </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $logisticsModule = $logistics->getApprovalModule();
        $logisticsApprovalLogs = $logisticsModule ? \App\Models\ApprovalsModule\ApprovalLog::where('record_id', $logistics->id)->where('module_id', $logisticsModule->id)->with(['user', 'role'])->orderBy('created_at', 'desc')->get() : collect();
    @endphp

    @if ($logisticsApprovalLogs->isNotEmpty())
        <style>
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
        <div class="approval-table-wrapper mx-2" style="margin-top: 15px; margin-bottom: 25px;">
            <div class="card border" style="box-shadow: none; margin-bottom: 0 !important;">
                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-dark fw-bold" style="font-size: 14px;">
                        Approval History & Comments
                    </h6>
                    <span class="badge badge-info">{{ $logisticsApprovalLogs->count() }} {{ \Illuminate\Support\Str::plural('Action', $logisticsApprovalLogs->count()) }}</span>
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
                                @foreach ($logisticsApprovalLogs as $index => $log)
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
        </div>
    @endif

    <div class="row bottom-button-bar">
        <div class="col-12">
            <button type="button" class="btn btn-info mr-2 me-2"
                onclick="openModal(this,'{{ route('logistics.logistics.audit-logs', ['id' => $logistics->id]) }}','Audit Logs: Logistics #{{ $logistics->so_no }}', false, '55%')">
                <i class="fa fa-history mr-1 me-1"></i> Audit Logs
            </button>
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            @if(!in_array(strtolower($logistics->am_approval_status ?? ''), ['approved', 'rejected']))
                <button type="submit" class="btn btn-primary submitbutton">Update</button>
            @endif
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        // Initialize Select2 if available
        if ($.fn.select2) {
            $('.select2').select2({
                dropdownParent: $('#modal-sidebar')
            });
        }

        const saleToLocationOptions = @json($companyLocations->map(fn($location) => ['id' => $location->id, 'name' => $location->name])->values());
        const arrivalLocationsList = @json($arrivalLocations->map(fn($a) => ['id' => $a->name, 'name' => $a->name, 'location_id' => $a->company_location_id])->values());

        function updateFactoryDropdown(selectedValue = []) {
            const locationId = $('#location').val();
            const filteredLocations = arrivalLocationsList.filter(l => l.location_id == locationId);
            populateSelectOptions($('#factory'), filteredLocations, selectedValue, 'Select Factory', true);
        }

        $('#location').on('change', function() {
            if ($(this).val()) {
                $('#hidden_location').val($(this).val());
            }
            // Only update if it wasn't triggered programmatically with a specific value we want to preserve
            if (!$(this).data('setting-value')) {
                updateFactoryDropdown();
            }
        });


        // Export Order trucks (one per container): a logistic can't take more than the EO has left
        var eoTruckLimit = null;
        function setTruckLimit(limit) {
            eoTruckLimit = limit && limit.max > 0 ? limit : null;
            checkTruckLimit();
        }
        function checkTruckLimit() {
            var $info = $('#eoTruckInfo'), $qty = $('#itemsBody input[name$="[qty]"]');
            if (!eoTruckLimit || $('#type').val() !== 'export_order') {
                $info.hide();
                $qty.removeClass('is-invalid');
                return true;
            }
            var total = 0;
            $qty.each(function() { total += parseFloat($(this).val()) || 0; });
            var bad = total > eoTruckLimit.remaining + 0.0001;
            $qty.toggleClass('is-invalid', bad);
            $info.html('<i class="ft-truck mr-1"></i>Export Order trucks: <strong>' + eoTruckLimit.max + '</strong>' +
                (eoTruckLimit.used > 0 ? ' &nbsp;|&nbsp; Already used: <strong>' + eoTruckLimit.used + '</strong>' : '') +
                ' &nbsp;|&nbsp; Left: <strong>' + eoTruckLimit.remaining + '</strong>' +
                ' &nbsp;|&nbsp; This logistic: <strong>' + total + '</strong>' +
                (bad ? ' &nbsp;— more than the trucks left' : ''))
                .toggleClass('text-danger', bad).toggleClass('text-muted', !bad).show();
            return !bad;
        }
        $(document).off('input.eoTrucks change.eoTrucks', '#itemsBody input[name$="[qty]"]')
            .on('input.eoTrucks change.eoTrucks', '#itemsBody input[name$="[qty]"]', checkTruckLimit);
        $(document).off('click.eoTrucks', '#itemsBody .remove-row')
            .on('click.eoTrucks', '#itemsBody .remove-row', function() { setTimeout(checkTruckLimit, 0); });

        $('#ajaxSubmit').on('submit', function(e) {
            if (!checkTruckLimit()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                var msg = 'No. of Trucks is more than the trucks left on the Export Order (' + eoTruckLimit.remaining + ').';
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Validation Error', text: msg, confirmButtonColor: '#D95000' });
                else alert(msg);
                return false;
            }
            $('#location').prop('disabled', false);
        });

        function initTransporterSelect(selector) {
            const config = {
                table: 'transporters',
                column: 'company_name',
                idColumn: 'id',
                placeholder: 'Select Transporter'
            };

            $(selector).each(function () {
                const $select = $(this);
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }

                const selectedValue = $select.val();
                const selectedText = $select.find('option:selected').text();

                $select.empty().append(new Option(config.placeholder, '', !selectedValue, !selectedValue));

                if (selectedValue) {
                    $select.append(new Option(selectedText, selectedValue, true, true));
                }

                initializeDynamicSelect2($select, config.table, config.column, config.idColumn, false, false);
            });
        }

        let rowCount = 1;
        let currentBrands = [];
        let currentPackingSizes = [];

        function addRow(data = null) {
            let rateType = data ? data.rate_type : 'Per Truck';
            let rate = data ? data.rate : '';
            let transporterId = data ? data.transporter_id : '';
            let transporterName = data
                ? (data.transporter_name || data.transporter?.company_name || data.transporter?.name)
                : '';
            let qty = data ? data.qty : '';
            let brand = data ? data.brand : '';
            let packingSize = data ? data.packing_size : '';

            let selectValue = transporterId || transporterName;
            let selectText = transporterName || getPartnerPlaceholder();

            let brandOptionsHtml = '<option value="">Select Brand</option>';
            currentBrands.forEach(b => {
                brandOptionsHtml += `<option value="${b}" ${brand === b ? 'selected' : ''}>${b}</option>`;
            });

            let packingSizeOptionsHtml = '<option value="">Select Size</option>';
            currentPackingSizes.forEach(p => {
                packingSizeOptionsHtml += `<option value="${p}" ${packingSize === p ? 'selected' : ''}>${p}</option>`;
            });

            let isExport = $('#type').val() === 'export_order';
            let displayStyle = isExport ? '' : 'style="display: none;"';

            // <option value="Per MT" ${rateType === 'Per MT' ? 'selected' : ''}\u003ePer MT\u003c/option\u003e -- now enabled
            let newRow = `
                <tr class="item-row">
                    <td>
                        <select name="items[${rowCount}][rate_type]" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="Per MT" ${rateType === 'Per MT' ? 'selected' : ''}>Per MT</option>
                            <option value="Per KG" ${rateType === 'Per KG' ? 'selected' : ''}>Per KG</option>
                            <option value="Per Truck" ${rateType === 'Per Truck' ? 'selected' : ''}>Per Truck</option>
                        </select>
                    </td>
                    <td>
                        <input type="number" name="items[${rowCount}][rate]" class="form-control" step="0.01" value="${rate}" required>
                    </td>
                    <td>
                        <select name="items[${rowCount}][transporter]" class="form-control transporter-select" required>
                            ${selectValue ? `<option value="${selectValue}" selected>${selectText}</option>` : `<option value="">${getPartnerPlaceholder()}</option>`}
                        </select>
                    </td>
                    <td>
                        <input type="number" name="items[${rowCount}][qty]" class="form-control" step="0.01" value="${qty}" required>
                    </td>
                    {{-- Brand / Packing Size (export order only) hata diye
                    <td class="export-only-fields" ${displayStyle}>
                        <select name="items[${rowCount}][brand]" class="form-control brand-select">
                            ${brandOptionsHtml}
                        </select>
                    </td>
                    <td class="export-only-fields" ${displayStyle}>
                        <select name="items[${rowCount}][packing_size]" class="form-control packing-size-select">
                            ${packingSizeOptionsHtml}
                        </select>
                    </td>
                    --}}
                    <td class="text-center">
                        {{-- Fields hidden hain: purane record ki saved Brand / Packing Size update par null na ho --}}
                        <input type="hidden" name="items[${rowCount}][brand]" value="${$('<div>').text(brand || '').html().replace(/"/g, '&quot;')}">
                        <input type="hidden" name="items[${rowCount}][packing_size]" value="${$('<div>').text(packingSize || '').html().replace(/"/g, '&quot;')}">
                        <button type="button" class="btn btn-sm btn-danger remove-row">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            $('#itemsBody').append(newRow);
            
            // Re-initialize Select2 for the new row
            if ($.fn.select2) {
                initTransporterSelect('#itemsBody tr:last .transporter-select');
            }

            rowCount++;
            updateRemoveButtons();
        }

        function getPartnerPlaceholder() {
            return 'Select Transporter';
        }

        function populateSelectOptions($select, options, selectedValue, placeholder, isMultiple = false) {
            $select.empty();
            if (!isMultiple) {
                $select.append(new Option(placeholder, '', !selectedValue, !selectedValue));
            }

            let selectedArray = [];
            if (Array.isArray(selectedValue)) {
                selectedArray = selectedValue.map(String);
            } else if (typeof selectedValue === 'string' && selectedValue) {
                selectedArray = selectedValue.split(',').map(s => s.trim());
            }

            (options || []).forEach(function(option) {
                const isSelected = isMultiple
                    ? (selectedArray.includes(option.id.toString()) || selectedArray.includes(option.name.toString()))
                    : (selectedValue && option.id.toString() === selectedValue.toString());
                $select.append(new Option(option.name, option.id, isSelected, isSelected));
            });

            $select.trigger('change.select2');
        }

        function updateLocationFields(type, data, selectedLogistics = null) {
            const isExport = type === 'export_order';
            const savedFromLocation = selectedLogistics && selectedLogistics.location ? selectedLogistics.location : ($('#hidden_location').val() || '');
            const savedToLocation = selectedLogistics && selectedLogistics.to_location ? selectedLogistics.to_location : '';
            const savedFactory = selectedLogistics && selectedLogistics.factory ? selectedLogistics.factory : ($('#factory').val() || data.default_factories || []);
            let fromLocationValue = /^\d+$/.test(String(savedFromLocation)) ? savedFromLocation : (data.from_location_id || '');
            const toLocationValue = /^\d+$/.test(String(savedToLocation)) ? savedToLocation : (data.to_location_id || '');
            const fromLocationOptions = data.from_location_options && data.from_location_options.length > 0 ? data.from_location_options : (saleToLocationOptions || []);
            if (!fromLocationValue && fromLocationOptions.length > 0) {
                fromLocationValue = fromLocationOptions[0].id;
            }

            if (isExport) {
                $('#to_location_label').text('Port of Loading');
                $('#to_location_input_wrapper').hide();
                $('#to_location_input').prop('disabled', true).removeAttr('name').prop('required', false);
                $('#to_location_select_wrapper').show();
                $('#to_location_select').prop('disabled', false).attr('name', 'to_location').prop('required', true);
                populateSelectOptions(
                    $('#to_location_select'),
                    data.to_location_options || [],
                    toLocationValue,
                    'Select Port of Loading'
                );
            } else {
                $('#to_location_label').text('To Location');
                $('#to_location_select_wrapper').hide();
                $('#to_location_select').prop('disabled', true).removeAttr('name').prop('required', false);
                $('#to_location_input_wrapper').show();
                $('#to_location_input').prop('disabled', false).attr('name', 'to_location').prop('required', true);
                if (savedToLocation) {
                    $('#to_location_input').val(savedToLocation);
                }
            }
            populateSelectOptions(
                $('#location'),
                fromLocationOptions,
                fromLocationValue,
                'Select From Location'
            );
            $('#hidden_location').val(fromLocationValue);
            $('#location').prop('disabled', !isExport);
            $('#location').data('setting-value', true);
            updateFactoryDropdown(savedFactory);
            $('#location').data('setting-value', false);
        }

        function updateTypeUI(type, isInit = false) {
            const isExport = type === 'export_order';

            $('#document_select_label').text(isExport ? 'Loading Request (Export Order)' : 'Loading Request (Sale Order)');
            $('#document_no_label').text(isExport ? 'EO #' : 'SO #');
            $('#order_qty_label').text(isExport ? 'Export Order Qty (MT)' : 'Sales Order Qty (kg)');
            $('#trade_term_label').text(isExport ? 'Inco Term' : 'Sauda Type');
            $('#partner_column_label').text('Transporter');
            $('#qty_column_label').text(isExport ? 'No. of containers' : 'Qty');

            if (isExport) {
                $('.export-only-fields').show();
                $('#to_location_label').text('Port of Loading');
                $('#to_location_input_wrapper').hide();
                $('#to_location_input').prop('disabled', true).removeAttr('name').prop('required', false);
                $('#to_location_select_wrapper').show();
                $('#to_location_select').prop('disabled', false).attr('name', 'to_location').prop('required', true);
                if (!isInit) {
                    populateSelectOptions($('#to_location_select'), [], '', 'Select Port of Loading');
                }
            } else {
                $('.export-only-fields').hide();
                $('#to_location_label').text('To Location');
                $('#to_location_select_wrapper').hide();
                $('#to_location_select').prop('disabled', true).removeAttr('name').prop('required', false);
                $('#to_location_input_wrapper').show();
                $('#to_location_input').prop('disabled', false).attr('name', 'to_location').prop('required', true);
            }

            $('#sale_order_id').prop('required', !isExport).toggle(!isExport);
            $('#export_order_id').prop('required', isExport).toggle(isExport);
            $('#sale_order_id').next('.select2-container').toggle(!isExport);
            $('#export_order_id').next('.select2-container').toggle(isExport);
            
            $('#customer_container').toggle(!isExport);
            $('#customer_id').prop('required', !isExport);
            
            $('#to_location_label').text(isExport ? 'Port of Loading' : 'To Location');

            $('#itemsBody .transporter-select').each(function () {
                const currentText = $(this).find('option:selected').text();
                if (!$(this).val() || currentText === 'Select Transporter') {
                    $(this).empty().append(new Option(getPartnerPlaceholder(), '', true, true));
                }
            });

            if (!isInit) {
                populateSelectOptions($('#location'), [], '', 'Select From Location');
                $('#location').prop('disabled', !isExport);
            }
            initTransporterSelect('.transporter-select');
        }

        // Handle Type Selection
        $('#type').on('change', function(e, isInit) {
            let type = $(this).val();
            if (type === 'sale_order' || type === 'export_order') {
                $('#document_info_container').show();
                updateTypeUI(type, isInit);
                
                if (!isInit) {
                    $('#customer_id').val('').trigger('change', [true]);
                    $('#sale_order_id, #export_order_id').val('').trigger('change');

                    // Clear fields if no order selected
                    $('#date, #so_no, #so_qty, #commodity, #sauda_type').val('');
                    populateSelectOptions($('#location'), [], '', 'Select From Location');
                    $('#location').prop('disabled', type !== 'export_order');
                    $('#to_location_input').val('');
                    populateSelectOptions($('#to_location_select'), [], '', 'Select Port of Loading');
                    populateSelectOptions($('#factory'), [], [], 'Select Factory', true);
                    populateSelectOptions($('#section'), [], '', 'Select Section');
                }
            } else {
                $('#document_info_container').hide();
            }
        });

        // Filter Sale Orders by Customer via AJAX
        $('#customer_id').on('change', function(e, isInit) {
            get_sale_orders(isInit);
        });

        function get_sale_orders(isInit) {
            const customer_id = $('#customer_id').val();
            const $saleOrderSelect = $('#sale_order_id');
            const currentValue = $saleOrderSelect.val();

            $saleOrderSelect.empty();
            $saleOrderSelect.append('<option value="">Select Sale Order</option>');

            if (!customer_id) {
                if (!isInit) $saleOrderSelect.trigger('change');
                return;
            }

            $.ajax({
                url: '{{ route('sales.get.logistics.getSoAgainstCustomer') }}',
                method: 'GET',
                data: {
                    customer_id: customer_id
                },
                success: function(response) {
                    const data = response.processedData;
                    data.forEach(function(item) {
                        $saleOrderSelect.append(new Option(item.text, item.id));
                    });

                    if (window.preselectedSaleOrderId) {
                        $saleOrderSelect.val(window.preselectedSaleOrderId);
                        window.preselectedSaleOrderId = null;
                        $saleOrderSelect.trigger('change', [true]);
                    } else if (currentValue && $saleOrderSelect.find('option[value="' + currentValue + '"]').length > 0) {
                        $saleOrderSelect.val(currentValue);
                        if (!isInit) $saleOrderSelect.trigger('change');
                    } else {
                        if (!isInit) $saleOrderSelect.trigger('change');
                    }
                },
                error: function(err) {
                    console.error('Error fetching sale orders', err);
                    if (!isInit) $saleOrderSelect.trigger('change');
                }
            });
        }

        function fetchOrderDetails(orderId, type, loadingRequestText) {
            if (orderId) {
                $('.loader-container').show();
                let url = "{{ route('sales.logistics.getOrderDetails', ['id' => ':id']) }}";
                url = url.replace(':id', orderId);
                $.ajax({
                    url: url,
                    method: 'GET',
                    data: { type: type, is_edit: 1, logistics_id: {{ $logistics->id }} },
                    success: function(data) {
                        setTruckLimit(type === 'export_order' ? data.truck_limit : null);
                        setTimeout(checkTruckLimit, 0); // after the rows below are filled
                        $('#date').val(data.date);
                        $('#so_no').val(data.so_no);
                        $('#so_qty').val(data.so_qty);
                        $('#commodity').val(data.commodity);
                        $('#sauda_type').val(data.sauda_type);
                        $('#customer').val(data.customer);
                        $('#delivery_address').val(data.delivery_address);
                        updateLocationFields(type, data);
                        $('#loading_request').val(loadingRequestText);

                        if (type === 'export_order') {
                            $('#job_order').val(data.job_order || '');
                            $('#return_port').val(data.return_port || '');
                            $('#booking_no').val(data.booking_no || '');
                            $('#shipping_line').val(data.shipping_line || '');
                            currentBrands = data.brands || [];
                            currentPackingSizes = data.packing_sizes || [];
                        } else {
                            $('#job_order, #return_port, #booking_no, #shipping_line').val('');
                            currentBrands = [];
                            currentPackingSizes = [];
                        }

                        // Handle existing logistics data
                        if (data.logistics) {
                            if (data.logistics.type) {
                                $('#type').val(data.logistics.type).trigger('change', [true]);
                            }
                            $('#date').val(data.logistics.date);
                            if(data.logistics.delivery_address) $('#delivery_address').val(data.logistics.delivery_address);
                            if (data.logistics.type === 'export_order') {
                                $('#job_order').val(data.logistics.job_order || data.job_order || '');
                                $('#return_port').val(data.logistics.return_port || data.return_port || '');
                                $('#booking_no').val(data.logistics.booking_no || data.booking_no || '');
                                $('#shipping_line').val(data.logistics.shipping_line || data.shipping_line || '');
                            }
                            updateLocationFields(type, data, data.logistics);
                            
                            $('#itemsBody').empty();
                            rowCount = 0;
                            if (data.logistics.items && data.logistics.items.length > 0) {
                                data.logistics.items.forEach(item => {
                                    addRow(item);
                                });
                            } else {
                                addRow();
                            }
                        } else {
                            // Reset items if no existing logistics
                            $('#itemsBody').empty();
                            rowCount = 0;
                            addRow();
                        }

                        $('.loader-container').hide();
                    },
                    error: function() {
                        Swal.fire('Error', 'Failed to fetch order details', 'error');
                        $('.loader-container').hide();
                    }
                });
            } else {
                // Clear fields if no order selected
                $('#date, #so_no, #so_qty, #commodity, #sauda_type, #customer, #delivery_address, #loading_request').val('');
                $('#job_order, #return_port, #booking_no, #shipping_line').val('');
                currentBrands = [];
                currentPackingSizes = [];
                populateSelectOptions($('#location'), [], '', 'Select From Location');
                $('#location').prop('disabled', $('#type').val() !== 'export_order');
                $('#to_location_input').val('');
                populateSelectOptions($('#to_location_select'), [], '', 'Select Port of Loading');
                populateSelectOptions($('#factory'), [], [], 'Select Factory', true);
                $('#itemsBody').empty();
                rowCount = 0;
                addRow();
            }
        }

        $('#sale_order_id').on('change', function() {
            if ($('#type').val() !== 'sale_order') return;
            fetchOrderDetails($(this).val(), 'sale_order', $('#sale_order_id option:selected').text().trim());
        });

        $('#export_order_id').on('change', function() {
            if ($('#type').val() !== 'export_order') return;
            fetchOrderDetails($(this).val(), 'export_order', $('#export_order_id option:selected').text().trim());
        });

        $('#addRow').off('click').on('click', function() {
            addRow();
        });

        $(document).off('click', '.remove-row').on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
            updateRemoveButtons();
        });

        function updateRemoveButtons() {
            if ($('#itemsBody tr').length <= 1) {
                $('#itemsBody tr').find('.remove-row').prop('disabled', true);
            } else {
                $('#itemsBody tr').find('.remove-row').prop('disabled', false);
            }
        }

        initTransporterSelect('.transporter-select');
    });
</script>
<script>
    window.preselectedSaleOrderId = '{{ $logistics->sale_order_id }}';

    $(document).ready(function() {
        const docType = '{{ $logistics->type }}';
        $('#type').val(docType).trigger('change', [true]);
        
        if (docType === 'sale_order') {
            $('#customer_id').val('{{ $logistics->saleOrder->customer_id ?? "" }}').trigger('change', [true]);
        } else {
            $('#export_order_id').val('{{ $logistics->export_order_id }}').trigger('change', [true]);
        }
    });
</script>
