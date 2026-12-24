{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page tkf-view">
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

<!-- <form action="" method="POST" id="ajaxSubmit" autocomplete="off"> -->
    <!-- @csrf -->

    <input type="hidden" id="listRefresh" value="{{ route('sales.get.delivery-order.list') }}" />

    @if(in_array(strtolower($delivery_order->am_approval_status ?? ''), ['approved', 'rejected']))
        @php
            $isApproved = strtolower($delivery_order->am_approval_status) === 'approved';
            $alertClass = $isApproved ? 'alert-success' : 'alert-danger';
            $iconClass = $isApproved ? 'fa-check-circle' : 'fa-times-circle';
        @endphp
        <div class="alert {{ $alertClass }} px-3 py-2 mt-2 d-flex align-items-center justify-content-between" style="border-radius: 6px;">
            <div>
                <i class="fa {{ $iconClass }} me-2"></i>
                <strong>Status: {{ ucfirst($delivery_order->am_approval_status) }}</strong> - This Delivery Order has been finalized. Its status cannot be changed.
            </div>
        </div>
    @elseif(strtolower($delivery_order->am_approval_status ?? '') === 'reverted')
        <div class="alert alert-warning px-3 py-2 mt-2 d-flex align-items-center justify-content-between" style="border-radius: 6px;">
            <div>
                <i class="fa fa-undo me-2"></i>
                <strong>Status: Reverted</strong> - This Delivery Order has been reverted. It cannot be approved or rejected until changes are made and resubmitted to pending.
            </div>
            <span class="badge badge-warning text-dark px-2 py-1 text-uppercase">Reverted</span>
        </div>
    @endif

    @php
        $doRefundStats = function_exists('get_delivery_order_refund_stats') ? get_delivery_order_refund_stats($delivery_order->id) : null;
    @endphp
    @if(!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0)
        <div class="card border-info my-2 shadow-sm" style="border-left: 5px solid #00bcd4 !important; background: #f0f9ff; border-radius: 6px;">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-bold text-dark">
                        <i class="fa fa-info-circle text-info me-1"></i>
                        <strong>Payment Adjustments & Refunds Summary</strong>
                    </div>
                    <span class="badge badge-info px-2 py-1" style="font-size: 11px;">
                        Deliverable: {{ round($doRefundStats['remaining_allowed_bags'] ?? $doRefundStats['remaining_allowed_qty']) }} / {{ round($delivery_order->delivery_order_data->sum('no_of_bags') ?: $delivery_order->delivery_order_data->sum('qty')) }} Bags
                    </span>
                </div>
                <div class="row text-center text-md-start">
                    <div class="col-6 col-md-3 mb-1">
                        <small class="text-muted text-uppercase d-block fw-bold" style="font-size: 10px;">Original DO Value</small>
                        <span class="fw-bold text-dark" style="font-size: 15px;">Rs. {{ number_format($doRefundStats['total_value']) }}</span>
                    </div>
                    <div class="col-6 col-md-3 mb-1">
                        <small class="text-danger text-uppercase d-block fw-bold" style="font-size: 10px;">Adjusted / Refunded</small>
                        <span class="fw-bold text-danger" style="font-size: 15px;">- Rs. {{ number_format($doRefundStats['refunded_amount']) }}</span>
                        <small class="d-block text-muted" style="font-size: 10px;">
                            (DPV: Rs. {{ number_format($doRefundStats['dpv_amount']) }} | JV: Rs. {{ number_format($doRefundStats['jv_amount']) }})
                        </small>
                    </div>
                    <div class="col-6 col-md-3 mb-1">
                        <small class="text-success text-uppercase d-block fw-bold" style="font-size: 10px;">Net Deliverable Value</small>
                        <span class="fw-bold text-success" style="font-size: 15px;">Rs. {{ number_format($doRefundStats['remaining_allowed_value']) }}</span>
                    </div>
                    <div class="col-6 col-md-3 mb-1">
                        <small class="text-primary text-uppercase d-block fw-bold" style="font-size: 10px;">Net Deliverable Qty</small>
                        <span class="fw-bold text-primary" style="font-size: 15px;">{{ round($doRefundStats['remaining_allowed_bags'] ?? $doRefundStats['remaining_allowed_qty']) }} Bags</span>
                        <small class="d-block text-muted" style="font-size: 10px;">
                            ({{ round($doRefundStats['refunded_bags'] ?? $doRefundStats['refunded_qty']) }} Bags Adjusted)
                        </small>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row">
                <div class="col-12">
                    <h6 class="header-heading-sepration">General Information</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Do No:</label>
                        <input type="text" name="reference_no" id="reference_no" class="form-control"
                            value="{{ $delivery_order->reference_no }}" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">So No:</label>
                        <input type="text" class="form-control"
                            value="{{ $sale_order_of_delivery_order->reference_no }}" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {{-- DO date is saving in DB as dispatch date --}}
                        <label class="form-label">Do Date:</label> 
                        <input type="date" name="dispatch_date" id="dispatch_date" class="form-control"
                            value="{{ $delivery_order->dispatch_date }}" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Contract Type:</label>
                        <select name="sauda_type" id="sauda_type" class="form-control select2" disabled>
                            <option value="">Select Contract Type</option>
                            <option value="pohanch" @selected($delivery_order->sauda_type == 'pohanch')>Pohanch</option>
                            <option value="x-mill" @selected($delivery_order->sauda_type == 'x-mill')>X-mill</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Delivery Date:</label>
                        <input type="date" name="delivery_date" id="delivery_date" class="form-control"
                            value="{{ $delivery_order->delivery_date ?? $delivery_order->salesOrder->delivery_date }}" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Reference Number:</label>
                        <input type="text" name="ref_no" id="ref_no" class="form-control"
                            value="{{ $delivery_order->ref_no }}" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Withhold %:</label>
                        <input type="text" name="so_withhold_percentage" id="so_withhold_percentage" class="form-control"
                            value="{{ $delivery_order->so_withhold_percentage }}" readonly>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Amount to be Held:</label>
                        <input type="text" name="so_held_amount" id="so_held_amount" class="form-control"
                            value="{{ $delivery_order->so_held_amount }}" readonly>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Customer & Order Details</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Customer:</label>
                        <select name="customer_id" id="customer_id" class="form-control select2" disabled>
                            <option value="">Select Customer</option>
                            @foreach ($customers ?? [] as $customer)
                                <option value="{{ $customer->id }}" @selected($delivery_order->customer_id == $customer->id)>{{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Sale Orders:</label>
                        <select name="sale_order_id" id="sale_order" class="form-control select2" disabled>
                            <option value="">Select SO</option>
                            @foreach ($sales_orders as $sale_order)
                                <option value="{{ $sale_order->id }}" @selected($delivery_order->so_id == $sale_order->id)>
                                    {{ $sale_order->reference_no }}</option>
                            @endforeach
                            @if($sale_order_of_delivery_order && !$sales_orders->contains('id', $sale_order_of_delivery_order->id))
                                <option value="{{ $sale_order_of_delivery_order->id }}" selected>
                                    {{ $sale_order_of_delivery_order->reference_no }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                @if ($sale_order_of_delivery_order->pay_type_id == 10)
                    <div class="col-12 mt-3 advanced">
                        <h6 class="header-heading-sepration">Payment Details</h6>
                    </div>
                    <div class="col-md-3 advanced">
                        <div class="form-group">
                            <label class="form-label">Receipt Vouchers:</label>
                            <select name="receipt_vouchers[]" id="receipt_vouchers" class="form-control select2" disabled
                                multiple>
                                <option value="">Select Receipt Vouchers</option>
                                @foreach ($receipt_vouchers as $item)
                                    <option value="{{ $item->unified_id }}" selected>
                                        {{ $item->unified_text }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3 advanced">
                        <div class="form-group">
                            <label class="form-label">Advance Amount:</label>
                            <input type="number" step="any" name="advance_amount" id="advance_amount" class="form-control"
                                value="{{ $delivery_order->advance_amount > 0 ? $delivery_order->advance_amount : '' }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3 advanced">
                        <div class="form-group">
                            <label class="form-label">Withhold Amount:</label>
                            <input type="number" step="any" name="withhold_amount" id="withhold_amount" class="form-control"
                                value="{{ $delivery_order->withhold_amount }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3 advanced">
                        <div class="form-group">
                            <label class="form-label">Withhold Vouchers (RV / JV):</label>
                            <select name="withhold_for_rv[]" id="withhold_for_rv" class="form-control select2" multiple disabled>
                                @foreach ($receipt_vouchers as $item)
                                    <option value="{{ $item->unified_id }}" @selected($item->pivot->withhold_amount > 0)>
                                        RV: {{ $item->unified_text }}@if ($item->pivot->withhold_amount > 0) - Withheld: {{ number_format((float) $item->pivot->withhold_amount, 2) }}@endif</option>
                                @endforeach
                                @foreach ($journal_vouchers as $item)
                                    <option value="jv_{{ $item['id'] }}" @selected(!empty($item['is_withheld']))>
                                        JV: {{ $item['text'] }}@if (!empty($item['withheld_amount'])) - Withheld: {{ number_format((float) $item['withheld_amount'], 2) }}@endif</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-12 mt-2"></div>
                    <div class="col-md-3 advanced">
                        <div class="form-group">
                            <label class="form-label">Journal Vouchers:</label>
                            <select name="journal_vouchers[]" id="journal_vouchers" class="form-control select2" disabled multiple>
                                <option value="">Select Journal Vouchers</option>
                                @foreach ($journal_vouchers as $item)
                                    <option value="{{ $item['id'] }}" selected>
                                        {{ $item['text'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3 advanced">
                        <div class="form-group">
                            <label class="form-label">JV Amount:</label>
                            <input type="number" step="any" name="jv_amount" id="jv_amount" class="form-control"
                                value="{{ $delivery_order->jv_amount > 0 ? $delivery_order->jv_amount : '' }}" readonly>
                        </div>
                    </div>
                @endif

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Location Details</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Locations:</label>
                        <select name="location_id" id="locations" class="form-control select2" disabled>
                            <option value="">Select Locations</option>
                            <option value="{{ $delivery_order->location_id }}" selected>
                                {{ get_location_name_by_id($delivery_order->location_id) }}</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Factory:</label>
                        <select name="arrival_id[]" id="arrivals" class="form-control select2" disabled multiple>
                            <option value="">Select Factory </option>
                            @php
                                $selectedArrivalIds = $delivery_order->arrival_location_id ? explode(',', $delivery_order->arrival_location_id) : [];
                            @endphp
                            @foreach (get_arrivals_by($delivery_order->location_id) as $location)
                                <option value="{{ $location->id }}" @selected(in_array($location->id, $selectedArrivalIds))>
                                    {{ $location->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Section:</label>
                        <select name="storage_id[]" id="storages" class="form-control select2" disabled multiple>
                            <option value="">Select Section</option>
                            @php
                                $selectedSubArrivalIds = $delivery_order->sub_arrival_location_id ? explode(',', $delivery_order->sub_arrival_location_id) : [];
                                $arrivalIds = $delivery_order->arrival_location_id ? explode(',', $delivery_order->arrival_location_id) : [$delivery_order->arrival_location_id];
                            @endphp
                            @foreach (get_sub_arrivals_by_multiple($arrivalIds) as $location)
                                <option value="{{ $location->id }}" @selected(in_array($location->id, $selectedSubArrivalIds))>
                                    {{ $location->name }} ({{ $location->arrivalLocation->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Remarks</h6>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <textarea name="remarks" id="remarks" class="form-control" rows="3" readonly>{{ $delivery_order->remarks ?? '' }}</textarea>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row">
        <div class="col-md-3 offset-md-9 text-end mb-3">
            <div class="form-group">
                <label for="do_status" class="form-label">DO Status:</label>
                <select class="form-control" disabled>
                    <option value="active" {{ $delivery_order->do_status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="closed" {{ $delivery_order->do_status == 'closed' ? 'selected' : '' }}>Closed</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="table-responsive" style="overflow-x: auto; white-space: nowrap;">
                <table class="table table-bordered" id="salesInquiryTable" style="min-width:2000px;">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Bag Type</th>
                            <th>Packing</th>
                            <th>No of Bags</th>
                            <th>Quantity (Kg)</th>
                            <th>Rate per Kg</th>
                            <th>Rate per Mond</th>
                            <th>Amount</th>
                            <th>Brand</th>
                            <th>Desc</th>
                            <th style="display: none">Pack Size</th>
                            <th style="display: none">Action</th> <!-- Hidden Action column to match Create structure but keep consistent -->
                        </tr>
                    </thead>
                    <tbody id="soTableBody">
                        @foreach ($delivery_order->delivery_order_data as $index => $data)
                            <tr id="row_{{ $index }}">
                                <td>
                                    <input type="text" class="form-control"
                                        value="{{ getItem($data->item_id)?->name }}" readonly>
                                </td>
                                <td>
                                    <input type="text" class="form-control"
                                        value="{{ bag_type_name($data->bag_type) }}" readonly>
                                </td>
                                <td>
                                    <input type="text" class="form-control" value="{{ $data->bag_size }}"
                                        readonly>
                                </td>
                                <td>
                                    <input type="text" class="form-control" value="{{ $data->no_of_bags }}"
                                        readonly>
                                    @if(!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0)
                                        @php
                                            $itemQtyRatio = ($doRefundStats['total_qty'] ?? 0) > 0 ? ((float)$data->qty / (float)$doRefundStats['total_qty']) : 0;
                                            $rowAdjBags = round(($doRefundStats['refunded_bags'] ?? $doRefundStats['refunded_qty']) * $itemQtyRatio);
                                            $rowDelivBags = max(0, round((float)$data->no_of_bags - $rowAdjBags));
                                        @endphp
                                        <div class="mt-1">
                                            <span class="text-danger" style="font-size: 11px; font-weight: 600;">Adjusted: -{{ $rowAdjBags }} Bags</span><br>
                                            <span class="text-success" style="font-size: 12px; font-weight: bold;">Deliverable: {{ $rowDelivBags }} Bags</span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <input type="number" class="form-control" value="{{ round($data->qty) }}" readonly>
                                    @if(!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0)
                                        @php
                                            $rowAdjQty = round(($doRefundStats['refunded_qty'] ?? 0) * $itemQtyRatio);
                                            $rowDelivQty = max(0, round((float)$data->qty - $rowAdjQty));
                                        @endphp
                                        <div class="mt-1">
                                            <span class="text-danger" style="font-size: 11px; font-weight: 600;">Adjusted: -{{ $rowAdjQty }} KG</span><br>
                                            <span class="text-success" style="font-size: 12px; font-weight: bold;">Deliverable: {{ $rowDelivQty }} KG</span>
                                        </div>
                                    @endif
                                    <span style="font-size: 14px;;">Used Quantity:
                                        {{ round(delivery_order_qty_used($data->so_data_id))  }}</span>
                                    <br />
                                    <span style="font-size: 14px;">Balance:
                                        {{ round(delivery_order_qty_balance($data->so_data_id))  }}</span>
                                </td>
                                <td>
                                    <input type="number" class="form-control" value="{{ $data->rate }}" readonly>
                                </td>
                                <td>
                                    <input type="text" class="form-control"
                                        value="{{ $data->salesOrderData->rate_per_mond }}" readonly>
                                </td>
                                <td>
                                    <input type="number" class="form-control"
                                        value="{{ round($data->rate * ($data->qty ?? 0))  }}" readonly>
                                    @if(!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0)
                                        @php
                                            $rowTotalVal = (float)$data->rate * ((float)$data->qty ?? 0);
                                            $itemValRatio = ($doRefundStats['total_value'] ?? 0) > 0 ? ($rowTotalVal / (float)$doRefundStats['total_value']) : 0;
                                            $rowAdjAmt = round(($doRefundStats['refunded_amount'] ?? 0) * $itemValRatio);
                                            $rowNetVal = max(0, round($rowTotalVal - $rowAdjAmt));
                                        @endphp
                                        <div class="mt-1">
                                            <span class="text-danger" style="font-size: 11px; font-weight: 600;">Adjusted: -Rs. {{ number_format($rowAdjAmt) }}</span><br>
                                            <span class="text-success" style="font-size: 12px; font-weight: bold;">Net Deliverable: Rs. {{ number_format($rowNetVal) }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <input type="text" class="form-control"
                                        value="{{ getBrandById($data->brand_id)?->name ?? 'N/A' }}" readonly>
                                </td>
                                <td>
                                    <input type="text" class="form-control" value="{{ $data->description }}"
                                        readonly>
                                </td>
                                <td style="display: none">
                                    <input type="text" class="form-control" value="{{ $data->pack_size ?? 0 }}"
                                        readonly>
                                </td>
                                <td style="display: none">
                                    <button type="button" disabled class="btn btn-danger btn-sm">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <input type="hidden" id="rowCount" value="0">
    

    <div class="row bottom-button-bar">
        <div class="col-12 text-end">
            <button type="button" class="btn btn-info mr-2 me-2"
                onclick="openModal(this,'{{ route('sales.delivery-order.audit-logs', ['id' => $delivery_order->id]) }}','Audit Logs: Delivery Order #{{ $delivery_order->reference_no }}', false, '55%')">
                <i class="fa fa-history mr-1 me-1"></i> Audit Logs
            </button>
            <a type="button"
                class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            <!-- Save button removed for view -->
        </div>
    </div>
<!-- </form> -->

@php
    $doModule = $delivery_order->getApprovalModule();
    $doApprovalLogs = $doModule ? \App\Models\ApprovalsModule\ApprovalLog::where('record_id', $delivery_order->id)->where('module_id', $doModule->id)->with(['user', 'role'])->orderBy('created_at', 'desc')->get() : collect();
@endphp

<div class="approval-view-wrapper">
    <div class="row">
        <div class="col-12">
            <x-approval-status :model="$delivery_order" :list-refresh="route('sales.get.delivery-order.list')" />
        </div>
    </div>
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

@if ($doApprovalLogs->isNotEmpty())
    <div class="approval-table-wrapper" style="margin-top: 25px; padding-bottom: 10px !important;">
        <div class="card border" style="box-shadow: none; margin-bottom: 0 !important;">
            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-dark fw-bold" style="font-size: 14px;">
                    Approval History & Comments
                </h6>
                <span class="badge badge-info">{{ $doApprovalLogs->count() }} {{ \Illuminate\Support\Str::plural('Action', $doApprovalLogs->count()) }}</span>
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
                            @foreach ($doApprovalLogs as $index => $log)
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
    $(document).ready(function() {
        $('.select2').select2();
    });
</script>
</div>
