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
                           
<form action="{{ route('sales.delivery-order.update', ['delivery_order' => $delivery_order->id]) }}" method="POST"
    id="ajaxSubmit" autocomplete="off">
    @csrf
    {{ method_field('PUT') }}
    <input type="hidden" id="listRefresh" value="{{ route('sales.get.delivery-order.list') }}" />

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
                    <h6 class="header-heading-sepration">Customer & Order Details</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Customer:</label>
                        <select name="customer_id" id="customer_id" onchange="get_sale_orders(); get_journal_vouchers()"
                            class="form-control select2">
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
                        <select name="sale_order_id" id="sale_order"
                            onchange="get_so_detail(), get_receipt_vouchers(), get_journal_vouchers(), get_so_items(), check_so_type(); validate_expiry()"
                            class="form-control select2">
                            <option value="">Select SO</option>
                            @foreach ($sale_orders as $sale_order)
                                <option value="{{ $sale_order->id }}" data-type="{{ $sale_order->pay_type_id }}" @selected($delivery_order->so_id == $sale_order->id)>
                                    {{ $sale_order->reference_no }}</option>
                            @endforeach
                            @if($sale_order_of_delivery_order && !$sale_orders->contains('id', $sale_order_of_delivery_order->id))
                                <option value="{{ $sale_order_of_delivery_order->id }}" data-type="{{ $sale_order_of_delivery_order->pay_type_id }}" selected>
                                    {{ $sale_order_of_delivery_order->reference_no }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">General Information</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Do No:</label>
                        <input type="text" name="reference_no" id="reference_no"
                            value="{{ $delivery_order->reference_no }}" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {{-- DO date is saving in DB as dispatch_date --}}
                        <label class="form-label">Do Date:</label>
                        <input type="date" name="dispatch_date" readonly onchange="getNumber(); validate_expiry()" id="dispatch_date"
                            value="{{ $delivery_order->dispatch_date }}" class="form-control">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Contract Type:</label>
                        <input type="hidden" name="sauda_type" id="sauda_type_hidden"
                            value="{{ $delivery_order->sauda_type }}">
                        <select name="sauda_type" id="sauda_type" class="form-control select2" disabled>
                            <option value="">Select Sauda Type</option>
                            <option value="pohanch" @selected($delivery_order->sauda_type == 'pohanch')>Pohanch</option>
                            <option value="x-mill" @selected($delivery_order->sauda_type == 'x-mill')>X-mill</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Delivery Date:</label>
                        <input type="date" name="delivery_date" id="delivery_date"
                            value="{{  $delivery_order->delivery_date ?? $delivery_order->salesOrder->delivery_date }}" class="form-control" readonly style="background-color: #e9ecef; pointer-events: none;">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Reference Number:</label>
                        <input type="text" name="ref_no" id="ref_no" class="form-control"
                            value="{{ $delivery_order->ref_no }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">Withhold %:</label>
                        <input type="number" step="any" min="0" max="100" name="so_withhold_percentage" id="so_withhold_percentage" 
                            value="{{ $delivery_order->so_withhold_percentage }}"
                            class="form-control" onkeyup="calculate_so_withhold()" onchange="calculate_so_withhold()">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">Amount to be Held:</label>
                        <input type="number" step="any" name="so_held_amount" id="so_held_amount" 
                            value="{{ $delivery_order->so_held_amount }}"
                            class="form-control" readonly>
                    </div>
                </div>
                

                <div class="col-12 mt-3 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <h6 class="header-heading-sepration">Payment Details</h6>
                </div>
                <div class="col-md-3 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">Receipt Vouchers:</label>
                        <select name="receipt_vouchers[]" id="receipt_vouchers"
                            onchange="keepSavedQty = false; add_advance_amount();" class="form-control select2"
                            multiple>
                            <option value="">Select Receipt Vouchers</option>

                            @foreach ($receipt_vouchers as $item)
                                @php
                                    $isSelected = false;
                                    if (str_starts_with($item->unified_id, 'adv_')) {
                                        $adv_id = str_replace('adv_', '', $item->unified_id);
                                        $isSelected = $delivery_order->receipt_vouchers->where('pivot.receipt_voucher_advance_id', $adv_id)->isNotEmpty();
                                    } else {
                                        $rv_id = str_replace('rv_', '', $item->unified_id);
                                        $isSelected = $delivery_order->receipt_vouchers->whereNull('pivot.receipt_voucher_advance_id')->where('id', $rv_id)->isNotEmpty();
                                    }
                                @endphp
                                <option value="{{ $item->unified_id }}"
                                    data-amount="{{ $item->remaining_amount }}"
                                    data-date="{{ $item->date }}"
                                    @selected($isSelected)>
                                    {{ $item->unified_text }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">Advance Amount:</label>
                        <input type="number" step="any" name="advance_amount" 
                            value="{{ $delivery_order->advance_amount }}" id="advance_amount" class="form-control"
                            readonly>
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">Withhold %:</label>
                        <input type="number" step="any" id="withhold_percentage" value="10"
                            class="form-control" onkeyup="keepSavedQty = false; calculate_withhold_by_percentage(this)" onchange="keepSavedQty = false; calculate_withhold_by_percentage(this)">
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">Withhold Amount:</label>
                        <input type="number" step="any" name="withhold_amount" value="{{ $delivery_order->withhold_amount }}"
                            id="withhold_amount"
                            class="form-control" onkeyup="keepSavedQty = false; calculate_percentage_by_withhold(this)" onchange="keepSavedQty = false; calculate_percentage_by_withhold(this)">
                    </div>
                </div>
                <div class="col-md-3 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">Withhold Vouchers (RV / JV):</label>
                        <select name="withhold_for_rv[]" id="withhold_for_rv" onchange="if (!this.disabled && !withholdRebuilding) { withholdPicked = $(this).val() || []; } validate_withhold_voucher()" class="form-control select2" multiple
                            @disabled($delivery_order->withhold_amount <= 0)>
                                @foreach ($receipt_vouchers as $item)
                                    @php
                                        $pivotRow = null;
                                        if (str_starts_with($item->unified_id, 'adv_')) {
                                            $adv_id = str_replace('adv_', '', $item->unified_id);
                                            $pivotRow = $delivery_order->receipt_vouchers->where('pivot.receipt_voucher_advance_id', $adv_id)->first();
                                        } else {
                                            $rv_id = str_replace('rv_', '', $item->unified_id);
                                            $pivotRow = $delivery_order->receipt_vouchers->whereNull('pivot.receipt_voucher_advance_id')->where('id', $rv_id)->first();
                                        }
                                        $isWithheld = $pivotRow && $pivotRow->pivot->withhold_amount > 0;
                                    @endphp
                                    <option value="{{ $item->unified_id }}"
                                        data-amount="{{ $item->remaining_amount }}"
                                        @selected($isWithheld)>
                                        RV: {{ $item->unified_text }}
                                    </option>
                                @endforeach
                                @if(isset($journal_vouchers))
                                    @foreach ($journal_vouchers as $jv)
                                        @if($jv['is_selected'])
                                            <option value="jv_{{ $jv['id'] }}"
                                                data-amount="{{ $jv['amount'] }}"
                                                @selected(!empty($jv['is_withheld']))>
                                                JV: {{ $jv['text'] }}
                                            </option>
                                        @endif
                                    @endforeach
                                @endif
                            </select>
                            <small id="withhold_cover_hint" class="form-text"></small>
                        </div>
                    </div>

                    <div class="col-md-3 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">Journal Vouchers:</label>
                        <select name="journal_vouchers[]" id="journal_vouchers" onchange="keepSavedQty = false; add_advance_amount()" class="form-control select2" multiple>
                            <!-- Options will be populated via AJAX and pre-selected JVs from backend -->
                            @if(isset($journal_vouchers))
                                @foreach ($journal_vouchers as $jv)
                                    <option value="jv_{{ $jv['id'] }}" data-amount="{{ $jv['amount'] }}" @selected($jv['is_selected'])>
                                        {{ $jv['text'] }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: {{ $sale_order_of_delivery_order->pay_type_id == 10 ? 'block' : 'none' }}">
                    <div class="form-group">
                        <label class="form-label">JV Amount:</label>
                        <input type="number" step="any" name="jv_amount" onchange="" id="jv_amount" class="form-control"
                            value="{{ isset($journal_vouchers) ? collect($journal_vouchers)->where('is_selected', true)->sum('amount') : '' }}"
                            readonly>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Location Details</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Locations:</label>
                        <select name="location_id" id="locations" onchange="selectLocation(this)"
                            class="form-control select2">
                            <option value="">Select Locations</option>
                            @foreach (getSaleOrderLocation($delivery_order->so_id) as $location)
                                <option value="{{ $location->location_id }}" @selected($location->location_id == $delivery_order->location_id)>
                                    {{ getLocation($location->location_id)?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Factory:</label>
                        <select name="arrival_id[]" id="arrivals" onchange="selectStorage(this)"
                            class="form-control select2" multiple @if (!$delivery_order->arrival_location_id) disabled @endif>
                            <option value="">Select Factory</option>
                            @php
                                $selectedArrivalIds = $delivery_order->arrival_location_id ? explode(',', $delivery_order->arrival_location_id) : [];
                            @endphp
                            @foreach (get_arrivals_by($delivery_order->location_id) as $location)
                                <option value="{{ $location->id }}" @selected(in_array($location->id, $selectedArrivalIds))>
                                    {{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Section:</label>
                        <select name="storage_id[]" id="storages" class="form-control select2" multiple>
                            <option value="">Select Section</option>
                            @php
                                $selectedSubArrivalIds = $delivery_order->sub_arrival_location_id ? explode(',', $delivery_order->sub_arrival_location_id) : [];
                                $arrivalIds = $delivery_order->arrival_location_id ? explode(',', $delivery_order->arrival_location_id) : [$delivery_order->arrival_location_id];
                            @endphp
                            @foreach (getSaleOrderSubArrival($delivery_order->so_id) as $location)
                                <option value="{{ $location->arrival_sub_location_id }}" @selected(in_array($location->arrival_sub_location_id, $selectedSubArrivalIds))>
                                    {{ subArrivalLocationId($location->arrival_sub_location_id)?->name }} ({{ subArrivalLocationId($location->arrival_sub_location_id)?->arrivalLocation?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Remarks</h6>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <textarea name="remarks" id="remarks" class="form-control" rows="3">{{ $delivery_order->line_desc }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row form-mar">
        <div class="col-12 text-right mb-2">
            <div class="form-group" style="float: right; width: 200px; text-align: left;">
                <label>DO Status:</label>
                <select name="do_status" id="do_status" class="form-control" onchange="checkDoStatus(this)" {{ $delivery_order->do_status == 'closed' ? 'disabled' : '' }}>
                    <option value="active" {{ $delivery_order->do_status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="closed" {{ $delivery_order->do_status == 'closed' ? 'selected' : '' }}>Closed</option>
                </select>
            </div>
        </div>
        <div class="col-md-12">
            <div class="table-responsive" style="overflow-x: auto; white-space: nowrap;">
                <table class="table table-bordered" id="salesInquiryTable" style="min-width:2000px;">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Bag Type</th>
                            <th>Pack Size</th>
                            <th>No of Bags</th>
                            <th>Quantity (Kg)</th>
                            <th>Rate Per KG</th>
                            <th>Rate Per Mond</th>
                            <th>Amount</th>
                            <th>Brand</th>
                            <th>Desc</th>
                            <th style="display: none;">Pack Size</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="soTableBody">
                        @foreach ($delivery_order->delivery_order_data as $index => $data)
                            @php
                                $balance = delivery_order_balance($data->so_data_id);
                                $allowed_value = (int) $balance;
                            @endphp

                            <tr id="row_{{ $index }}">
                                <td>
                                    <input type="hidden" name="item_id[]" value="{{ $data->item_id }}">
                                    <select name="item_id_display[]" id="item_id_{{ $index }}"
                                        class="form-control select2" disabled>
                                        <option value="">Select Item</option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}" @selected($item->id == $data->item_id)>
                                                {{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" id="bag_type_display_{{ $index }}"
                                        value="{{ bag_type_name($data->bag_type) }}" class="form-control" readonly>

                                    <input type="hidden" name="bag_type[]" value="{{ $data->bag_type }}">

                                    <input type="hidden" name="so_data_id[]" id="so_data_id_{{ $index }}"
                                        value="{{ $data->so_data_id }}">
                                </td>
                                <td>
                                    <input type="text" name="bag_size[]" id="bag_size_{{ $index }}"
                                        value="{{ $data->bag_size }}" oninput="calc(this)"
                                        class="form-control bag_size" step="0.01" min="0" readonly>
                                </td>
                                @php
                                    $used_quantity = $data->no_of_bags - $balance;
                                    $total_quantity = $data->no_of_bags;
                                @endphp
                                <td>
                                    <input type="hidden" class="allowed_value" value="{{ $allowed_value }}" />
                                    <input type="text" style="margin-bottom: 10px;" name="no_of_bags[]"
                                        id="no_of_bags_{{ $index }}"
                                        value="{{ round(($data->qty ?? 0) / $data->bag_size) }}" readonly
                                        class="form-control no_of_bags" step="0.01" min="0">
                                </td>
                                <td>
                                    <input type="text" name="qty[]" id="qty_{{ $index }}"
                                        value="{{ round($data->qty) }}" class="form-control qty" step="0.01" data-balance="{{ delivery_order_balance($data->so_data_id) + $data->no_of_bags }}"
                                        data-qty-balance="{{ delivery_order_qty_balance($data->so_data_id) + $data->qty }}"
                                        min="0" onkeyup="check_balance(this, 'no_of_bags_{{ $index }}')"
                                        onchange="check_balance(this, 'no_of_bags_{{ $index }}')" oninput="calc(this)" @readonly($delivery_order->salesOrder->pay_type_id == 10 && in_array($delivery_order->am_approval_status, ['approved', 'rejected']))>
                                     
                                    <input type="hidden" name="current_qty[]" id="current_qty_{{ $index }}" value="{{ round($data->qty) }}">
 
                                    <span style="font-size: 14px;;">Used Quantity:
                                        <span class="used-qty">{{ round(delivery_order_qty_used($data->so_data_id))  }}</span></span>
                                    <br />
                                    <span style="font-size: 14px;">Balance:
                                        {{ round(delivery_order_qty_balance($data->so_data_id))  }}</span>
                                     
                                    </td>
                                <td>
                                    <input type="text" name="rate[]" id="rate_{{ $index }}"
                                        value="{{ $data->rate }}" onkeyup="calc(this)" class="form-control rate"
                                        step="0.01" min="0" readonly>
                                </td>
                                 <td>
                                    <input type="text" name="rate_per_mond[]" id="rate_per_mond_{{ $index }}"
                                        value="{{ $data->salesOrderData->rate_per_mond }}" onkeyup="calc(this)" class="form-control rate_per_mond"
                                        step="0.01" min="0" readonly>
                                </td>
                                <td>
                                    <input type="text" name="amount[]" id="amount_{{ $index }}"
                                        value="{{ round($data->rate * ($data->qty ?? 0))  }}" class="form-control amount"
                                        readonly>
                                </td>
                                <td>
                                    <input type="text" 
                                        value="{{ getBrandById($data->brand_id)?->name ?? 'N/A' }}" class="form-control "
                                        readonly>

                                    <input type="hidden" 
                                        value="{{ $data->brand_id }}" name="brand_id[]" id="brand_id_{{ $index }}" class="form-control"
                                        readonly>  
                                </td>
                                <td>
                                    <input type="text" name="desc[]" id="desc_{{ $index }}"
                                        value="{{ $data->description }}" class="form-control">
                                </td>
                                <td style="display: none;">
                                    <input type="text" name="pack_size[]" id="pack_size_{{ $index }}"
                                        class="form-control pack_size" value="{{ $data->pack_size ?? 0 }}" readonly>
                                </td>
                                <td>
                                    <button type="button" disabled class="btn btn-danger btn-sm removeRowBtn"
                                        style="width:60px;">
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

    @php
        $doModule = $delivery_order->getApprovalModule();
        $doApprovalLogs = $doModule ? \App\Models\ApprovalsModule\ApprovalLog::where('record_id', $delivery_order->id)->where('module_id', $doModule->id)->with(['user', 'role'])->orderBy('created_at', 'desc')->get() : collect();
    @endphp

    @if ($doApprovalLogs->isNotEmpty())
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
        </div>
    @endif

    <div class="row bottom-button-bar">
        <div class="col-12 text-end">
            <button type="button" class="btn btn-info mr-2 me-2"
                onclick="openModal(this,'{{ route('sales.delivery-order.audit-logs', ['id' => $delivery_order->id]) }}','Audit Logs: Delivery Order #{{ $delivery_order->reference_no }}', false, '55%')">
                <i class="fa fa-history mr-1 me-1"></i> Audit Logs
            </button>
            <a type="button"
                class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>


<script>
    salesInquiryRowIndex = 1;

var isInitialLoad = true;
var so_amount = 0; // Global variable for sale order amount
var isAdvancedPayment = false; // Track if current SO has advance payment
// A pending / reverted DO can still be changed: its qty stays editable
var qtyEditable = @json(!in_array($delivery_order->am_approval_status, ['approved', 'rejected']));
// While the page opens, keep the saved qty (only cut it down if the advance no longer covers it)
var keepSavedQty = qtyEditable;
// Withhold vouchers picked by the user, kept while the voucher lists reload
var withholdPicked = $("#withhold_for_rv").val() || [];
var withholdRebuilding = false;

$(document).ready(function() {
    $('.select2').select2();
    applySaudaType(`{{ strtolower($delivery_order->sauda_type) }}`);
    // Initialize location options based on current sale order locations
    get_so_detail();
    update_delivery_date_min();

    // Calculate initial percentage after a small delay to ensure so_amount is loaded
    setTimeout(function() {
        if (isAdvancedPayment) {
            calculate_percentage_by_withhold(document.getElementById('withhold_amount'));
        }
    }, 500);
});

function validate_expiry(el) {
    // Validation code
}

function check_so_type() {
    const type = $("#sale_order").find("option:selected").data("type");
    if (type == 10) {
        $(".advanced").show();
        isAdvancedPayment = true;
    } else {
        $(".advanced").hide();
        isAdvancedPayment = false;
        // Reset advance related fields when non-advance SO is selected
        $("#advance_amount").val(0);
        $("#withhold_amount").val(0);
        $("#withhold_percentage").val(10);
        $("#receipt_vouchers").val(null).trigger('change.select2');
        // Reset withhold_for_rv
        let withholdSelect = $("#withhold_for_rv");
        withholdSelect.empty();
        withholdSelect.prop("disabled", true);
        withholdSelect.trigger('change.select2');
    }
}

function applySaudaType(saudaType) {
    const normalized = (saudaType || '').toLowerCase();
    $('#sauda_type').val(normalized).trigger('change');
    $('#sauda_type_hidden').val(normalized);
    $('#sauda_type').prop('disabled', true);
}

function updateLocations(locations) {
    const select = $("#locations");
    const current = select.val();
    select.empty();
    select.append('<option value="">Select Locations</option>');

    (locations || []).forEach(loc => {
        select.append(`<option value="${loc.id}">${loc.text}</option>`);
    });

    const desired = current || initialLocationId || '';
    if (desired && (locations || []).find?.(l => String(l.id) === String(desired))) {
        select.val(String(desired));
    } else {
        select.val(desired ? String(desired) : '');
    }

    select.prop('disabled', false);
    select.select2();

    // Reset dependent dropdowns
    $("#arrivals").empty().append('<option value="">Select Factory</option>').prop('disabled', true).trigger(
        'change.select2');
    $("#storages").empty().append('<option value="">Select Section</option>').prop('disabled', true).trigger(
        'change.select2');
}

function is_allowed(el) {
    const allowed_value = $(el).closest("tr").find(".allowed_value").val();
    const written_value = $(el).val();
    if (parseFloat(written_value) > parseFloat(allowed_value)) {
        Swal.fire({
            icon: 'warning',
            title: 'Limit Exceeded',
            text: 'Cannot proceed more than ' + allowed_value,
        });

        $(el).val(allowed_value);
    }
}

function selectLocation(el, isInit = false) {
    const company = $(el).val();
    const allowedFactories = soFactoryMap[String(company)] || [];

    if (allowedFactories.length > 0) {
        $("#arrivals").empty();
        allowedFactories.forEach(loc => {
            const option = new Option(loc.text, loc.id);
            $(option).attr("selected", "selected")
            $("#arrivals").append(option);
        });

        if (!initialArrivalApplied && initialArrivalId) {
            const initialArrivalIds = initialArrivalId.split(',').map(id => id.trim());
            initialArrivalApplied = true;
            selectStorage(document.getElementById("arrivals"), true);
        } else if (!isInit) {
            const allFactoryIds = allowedFactories.map(loc => String(loc.id));
            selectAllStorages(allFactoryIds);
        }
    } else {
        $("#arrivals").prop("disabled", false);
        $.ajax({
            url: "{{ route('sales.get.arrival-locations') }}",
            method: "GET",
            data: {
                location_id: company
            },
            dataType: "json",
            success: function(res) {
                $("#arrivals").empty();

                res.forEach(loc => {
                    $("#arrivals").append(`
                    <option value="${loc.id}" selected>
                        ${loc.text}
                    </option>
                `);
                });

                $("#arrivals").select2();

                if (!initialArrivalApplied && initialArrivalId) {
                    const initialArrivalIds = initialArrivalId.split(',').map(id => id.trim());
                    initialArrivalApplied = true;
                    selectStorage(document.getElementById("arrivals"), true);
                } else if (!isInit) {
                    const allFactoryIds = res.map(loc => String(loc.id));
                    $("#storages").empty().prop("disabled", true).trigger('change.select2');
                }
            },
            error: function(error) {

            }
        });
    }
}

function selectStorage(el, isInit = false) {
    const arrivals = $(el).val();
    if (!arrivals || arrivals.length === 0) {
        $("#storages").prop("disabled", true);
        $("#storages").empty();
        return;
    }

    const factoryIds = Array.isArray(arrivals) ? arrivals : [arrivals];
    selectAllStorages(factoryIds, isInit);
}

function selectAllStorages(factoryIds, isInit = false) {
    $("#storages").prop("disabled", false).empty();
    
    let allSections = [];
    factoryIds.forEach(factoryId => {
        const sections = soSectionMap[String(factoryId)] || [];
        sections.forEach(section => {
            if (!allSections.find(s => s.id === section.id)) {
                allSections.push(section);
            }
        });
    });

    if (allSections.length > 0) {
        allSections.forEach(section => {
            $("#storages").append(`<option value="${section.id}">${section.text}</option>`);
        });
        
        if (!initialStorageApplied && initialStorageId && isInit) {
            const initialStorageIds = initialStorageId.split(',').map(id => id.trim());
            $("#storages").val($("#storages option").map((_,o) => o.value).get()).trigger('change.select2');
            initialStorageApplied = true;
        } else if (!isInit) {
            const allSectionIds = allSections.map(s => String(s.id));
            $("#storages").val($("#storages option").map((_,o) => o.value).get()).trigger('change.select2');
        }
    } else {
        $("#storages").empty().prop("disabled", true).trigger('change.select2');
    }
}

isEdit = true;
sum = 0;
remaining_amount = 0;
soFactoryMap = {};
soSectionMap = {};
initialLocationId = "{{ $delivery_order->location_id }}";
initialArrivalId = "{{ $delivery_order->arrival_location_id }}";
initialStorageId = "{{ $delivery_order->sub_arrival_location_id }}";
initialArrivalApplied = false;
initialStorageApplied = false;

function add_advance_amount() {
    // ✅ Only proceed if advanced payment is enabled
    if (!isAdvancedPayment) {
        return;
    }

    let selectedAmounts = $("#receipt_vouchers option:selected")
        .map(function() {
            return $(this).data("amount");
        }).get();

    let selectedJVAmounts = $("#journal_vouchers option:selected")
        .map(function() {
            return $(this).data("amount");
        }).get();

    let sum = 0;
    let rv_sum = 0;
    let jv_sum = 0;
    
    selectedAmounts.forEach(selectedAmount => {
        rv_sum += parseFloat(selectedAmount);
        sum += parseFloat(selectedAmount);
    });

    selectedJVAmounts.forEach(selectedAmount => {
        jv_sum += parseFloat(selectedAmount);
        sum += parseFloat(selectedAmount);
    });

    if (sum > 0) {
        $("#advance_amount").val(rv_sum > 0 ? Math.round(rv_sum) : "");
        $("#jv_amount").val(jv_sum > 0 ? Math.round(jv_sum) : "");
        
        // SO Amount
        let totalAmount = parseFloat(so_amount) || 0;
        if (totalAmount === 0) {
            let do_amount = 0;
            $(".amount").each(function() {
                do_amount += parseFloat($(this).val()) || 0;
            });
            totalAmount = do_amount;
        }
        
        // Withhold percentage se withhold calculate karo
        let percentage = parseFloat($("#withhold_percentage").val()) || 10;
        let calculatedWithhold = (totalAmount * (percentage / 100));
        
        // ✅ Agar withhold advance se zyada hai toh advance ke barabar set karo
        if (calculatedWithhold > sum) {
            calculatedWithhold = sum;
            if (totalAmount > 0) {
                const newPercentage = (sum / totalAmount) * 100;
                $("#withhold_percentage").val(newPercentage.toFixed(2));
            }
        }
        
        $("#withhold_amount").val(Math.round(calculatedWithhold));
        change_withhold_amount();
    } else {
        $("#advance_amount").val("");
        $("#jv_amount").val("");
        $("#withhold_amount").val("0");
        $("#withhold_percentage").val("10");
        change_withhold_amount();
    }

    update_delivery_date_min();
}

function calculate_withhold_by_percentage(el) {
    let percentage = parseFloat($(el).val()) || 0;
    if (percentage > 100) percentage = 100;
    if (percentage < 0) percentage = 0;
    $(el).val(percentage);

    let totalAmount = parseFloat(so_amount) || 0;
    if (totalAmount === 0) {
        let do_amount = 0;
        $(".amount").each(function () {
            do_amount += parseFloat($(this).val()) || 0;
        });
        totalAmount = do_amount;
    }

    const withhold = (totalAmount * (percentage / 100)).toFixed(0);
    $("#withhold_amount").val(withhold);
    
    change_withhold_amount();
}

function calculate_percentage_by_withhold(el) {
    let withhold = parseFloat($(el).val()) || 0;
    
    let totalAmount = parseFloat(so_amount) || 0;
    if (totalAmount === 0) {
        let do_amount = 0;
        $(".amount").each(function () {
            do_amount += parseFloat($(this).val()) || 0;
        });
        totalAmount = do_amount;
    }

    if (totalAmount > 0) {
        if (withhold > totalAmount) {
            withhold = totalAmount;
            $(el).val(totalAmount);
        }
        if (withhold < 0) {
            withhold = 0;
            $(el).val(0);
        }
        const percentage = (withhold / totalAmount) * 100;
        $("#withhold_percentage").val(percentage.toFixed(2));
    } else {
        $(el).val(0);
        $("#withhold_percentage").val(0);
    }
    
    change_withhold_amount();
}

function change_withhold_amount() {
    const withhold = parseFloat($("#withhold_amount").val()) || 0;
    const advance = parseFloat($("#advance_amount").val()) || 0;
    const jv_amount = parseFloat($("#jv_amount").val()) || 0;

    let totalAmount = parseFloat(so_amount) || 0;
    if (totalAmount === 0) {
        let do_amount = 0;
        $(".amount").each(function () {
            do_amount += parseFloat($(this).val()) || 0;
        });
        totalAmount = do_amount;
    }

    const maxQty = maxDoQty();
    const hasAdvance = !(advance === 0 && jv_amount === 0 && withhold === 0);

    if (maxQty !== null) {
        const currentQty = parseFloat($("#qty_0").val()) || 0;
        // Advance / withhold changed: fill qty like the create page. While the page opens, keep the saved qty.
        const qtyVal = (keepSavedQty && currentQty <= maxQty) ? currentQty : maxQty;
        set_qty(qtyVal);
    }
    $("#qty_0").prop("readonly", hasAdvance && !qtyEditable);

    update_withhold_for_rv();
}

// Most qty this DO can take: what the advance covers after withhold, and never more than the SO balance
function maxDoQty() {
    const withhold = parseFloat($("#withhold_amount").val()) || 0;
    const advance = parseFloat($("#advance_amount").val()) || 0;
    const jv_amount = parseFloat($("#jv_amount").val()) || 0;
    const qtyBalance = parseFloat($("#qty_0").data("qty-balance"));
    const rate = parseFloat($("#rate_0").val() || $("#rate_per_mond_0").val()) || 0;

    if (rate <= 0) {
        return null;
    }
    if (advance === 0 && jv_amount === 0 && withhold === 0) {
        return isNaN(qtyBalance) ? null : qtyBalance;
    }

    let remaining_amount = (advance + jv_amount) - withhold;
    if (remaining_amount < 0) remaining_amount = 0;
    let qtyVal = remaining_amount / rate;
    if (!isNaN(qtyBalance) && qtyVal > qtyBalance) {
        qtyVal = qtyBalance;
    }
    // Hamesha neeche round (27384.95 -> 27384) taake amount advance se zyada na ho.
    // Pehle 6 decimal pe round taake 199.99999999 jaisa float error 199 na ban jaye.
    return Math.floor(Math.round(qtyVal * 1e6) / 1e6);
}

function set_qty(qtyVal) {
    const rate = parseFloat($("#rate_0").val() || $("#rate_per_mond_0").val()) || 0;
    const bag_size = parseFloat($("#bag_size_0").val()) || 0;
    $("#qty_0").val(qtyVal);
    $("#amount_0").val((rate * parseFloat(qtyVal)).toFixed(0));
    if (bag_size > 0) {
        const no_of_bags = Math.round(parseFloat(qtyVal) / bag_size);
        $("#no_of_bags_0").val(isNaN(no_of_bags) ? 0 : no_of_bags);
    }
}

// Typed qty can be lowered freely, but not above what the advance / SO balance allows
function check_balance(el, bagsId) {
    const maxQty = isAdvancedPayment ? maxDoQty() : parseFloat($(el).data("qty-balance"));
    const qtyVal = parseFloat($(el).val()) || 0;
    if (maxQty !== null && !isNaN(maxQty) && qtyVal > maxQty) {
        Swal.fire({
            icon: 'warning',
            title: 'Limit Exceeded',
            text: 'Quantity cannot be more than ' + maxQty + ' (covered by the advance after withhold / remaining SO balance).',
        });
        $(el).val(maxQty);
        calc(el);
    }
}

// Pending / reverted DO: the selected RVs may have less money now (a JV / DPV / other DO used it), so take today's amounts
function refresh_advance_from_vouchers() {
    let rv_sum = 0;
    $("#receipt_vouchers option:selected").each(function () {
        if ($(this).val()) {
            rv_sum += parseFloat($(this).data("amount")) || 0;
        }
    });
    const jv_sum = parseFloat($("#jv_amount").val()) || 0;
    $("#advance_amount").val(rv_sum > 0 ? Math.round(rv_sum) : 0);

    const withhold = parseFloat($("#withhold_amount").val()) || 0;
    if (withhold > rv_sum + jv_sum) {
        $("#withhold_amount").val(Math.round(rv_sum + jv_sum));
    }
}

function update_withhold_for_rv() {
    // ✅ Only proceed if advanced payment is enabled
    if (!isAdvancedPayment) {
        let withholdSelect = $("#withhold_for_rv");
        withholdSelect.empty();
        withholdSelect.prop("disabled", true);
        withholdSelect.trigger('change.select2');
        validate_withhold_voucher();
        return;
    }

    const withhold = parseFloat($("#withhold_amount").val()) || 0;
    const receipt_vouchers = $("#receipt_vouchers");
    const journal_vouchers = $("#journal_vouchers");
    let withholdSelect = $("#withhold_for_rv");

    withholdSelect.empty();

    // Get selected receipt vouchers and add them to withhold_for_rv
    $("#receipt_vouchers option:selected").each(function() {
        const val = $(this).val();
        const text = $(this).text();
        const amount = parseFloat($(this).data('amount')) || 0;
        
        if (val) {
            withholdSelect.append(
                `<option value="${val}" data-amount="${amount}">RV: ${text}</option>`
            );
        }
    });

    // Get selected journal vouchers and add them to withhold_for_rv
    $("#journal_vouchers option:selected").each(function() {
        const val = $(this).val();
        const text = $(this).text();
        const amount = parseFloat($(this).data('amount')) || 0;
        
        if (val) {
            withholdSelect.append(
                `<option value="${val}" data-amount="${amount}">JV: ${text}</option>`
            );
        }
    });

    const hasSelectedVouchers = (receipt_vouchers.val() && receipt_vouchers.val().length > 0) ||
                                (journal_vouchers.val() && journal_vouchers.val().length > 0);

    if (withhold > 0 && hasSelectedVouchers) {
        // Pick again what the user had picked, if those vouchers are still in the list
        withholdSelect.val(withholdPicked.filter(v => withholdSelect.find(`option[value="${v}"]`).length > 0));
        withholdSelect.prop("disabled", false);
    } else {
        withholdSelect.val(null);
        withholdSelect.prop("disabled", true);
    }

    withholdRebuilding = true;
    withholdSelect.trigger('change.select2');
    withholdRebuilding = false;
    validate_withhold_voucher();
}

// Withhold is split over the picked vouchers in list order: each one gives up to its balance
function withhold_cover() {
    const withhold = parseFloat($("#withhold_amount").val()) || 0;
    let covered = 0;
    $("#withhold_for_rv option:selected").each(function () {
        covered += parseFloat($(this).data("amount")) || 0;
    });
    return { withhold: withhold, covered: Math.min(covered, withhold) };
}

function validate_withhold_voucher() {
    const hint = $("#withhold_cover_hint");
    const { withhold, covered } = withhold_cover();

    if ($("#withhold_for_rv").prop("disabled") || withhold <= 0) {
        hint.text("").removeClass("text-danger text-success");
        return true;
    }

    const ok = covered + 0.01 >= withhold;
    hint.text("Covered: " + covered.toLocaleString() + " / " + withhold.toLocaleString() + (ok ? "" : " (select more vouchers)"))
        .toggleClass("text-danger", !ok)
        .toggleClass("text-success", ok);
    return ok;
}

function update_delivery_date_min() {
    let maxDate = "";
    $("#receipt_vouchers option:selected").each(function() {
        let date = $(this).data("date");
        if (date && (!maxDate || date > maxDate)) {
            maxDate = date;
        }
    });
    
    if (maxDate) {
        $("#delivery_date").attr("min", maxDate);
        if ($("#delivery_date").val() && $("#delivery_date").val() < maxDate) {
            $("#delivery_date").val(maxDate);
            Swal.fire({
                icon: 'info',
                title: 'Delivery Date Adjusted',
                text: 'Delivery date cannot be before the latest receipt voucher date (' + maxDate + ').',
                confirmButtonText: 'OK'
            });
        }
    }
}

function addRow() {
    let index = salesInquiryRowIndex++;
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
            <select name="bag_type[]" id="bag_type_${index}" class="form-control select2">
                <option value="">Select Bag Type</option>
                @foreach ($bag_types ?? [] as $bag_type)
                    <option value="{{ $bag_type->id }}">{{ $bag_type->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="so_data_id[]" value="">
        </td>
        <td>
            <input type="text" name="bag_size[]" id="bag_size_${index}" class="form-control bag_size" onkeyup="calc(this)" step="0.01" min="0">
        </td>
        <td>
            <input type="text" name="no_of_bags[]" id="no_of_bags_${index}" class="form-control no_of_bags" step="0.01" min="0" readonly>
        </td>
        <td>
            <input type="text" name="qty[]" id="qty_${index}" class="form-control qty" step="0.01" min="0" oninput="calc(this)">
            <input type="hidden" name="current_qty[]" value="0">
        </td>
        <td>
            <input type="text" name="rate[]" id="rate_${index}" onkeyup="calc(this)" class="form-control rate" step="0.01" min="0">
        </td>
        <td>
            <input type="text" name="rate_per_mond[]" id="rate_per_mond_${index}" onkeyup="calc(this)" class="form-control rate_per_mond" step="0.01" min="0">
        </td>
        <td>
            <input type="text" name="amount[]" id="amount_${index}" class="form-control amount" readonly>
        </td>
        <td>
            <select name="brand_id[]" id="brand_id_${index}" class="form-control select2">
                <option value="">Select Brand</option>
                @foreach (getAllBrands() ?? [] as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="text" name="desc[]" id="desc_${index}" class="form-control">
        </td>
        <td style="display: none;">
            <input type="text" name="pack_size[]" id="pack_size_${index}" value="0" class="form-control pack_size" readonly>
        </td>
        <td>
            <button type="button" class="btn btn-danger btn-sm removeRowBtn" onclick="removeRow(${index})" style="width:60px;">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    </tr>
`;
    $('#soTableBody').append(row);
    $(`#item_id_${index}`).select2();
    $(`#bag_type_${index}`).select2();
    $(`#brand_id_${index}`).select2();
}

function removeRow(index) {
    $('#row_' + index).remove();
}

function calc(el) {
    const element = $(el).closest("tr");
    const bag_size = $(element).find(".bag_size");
    const no_of_bags = $(element).find(".no_of_bags");
    const qty = $(element).find(".qty");
    const rate = $(element).find(".rate");
    const amount = $(element).find(".amount");

    const balance = parseFloat(no_of_bags.data("balance")) || parseFloat($(element).find(".allowed_value").val()) ||
        null;
    // const qtyBalance = parseFloat(qty.data("qty-balance"));

    let qtyVal = parseFloat(qty.val()) || 0;

    // if (!isNaN(qtyBalance) && qtyVal > qtyBalance) {
    //     Swal.fire({
    //         icon: 'warning',
    //         title: 'Limit Exceeded',
    //         text: 'Quantity cannot exceed available balance (' + qtyBalance + ').',
    //     });
    //     qtyVal = qtyBalance;
    //     qty.val(qtyBalance);
    // }

    if (bag_size.val() && qty.val()) {
        let bagsResult = Math.round(parseFloat(parseFloat(qty.val() / bag_size.val())));

        // if (balance && bagsResult > balance) {
        //     bagsResult = balance;
        //     const limitedQty = parseFloat(balance) * parseFloat(bag_size.val());
        //     qty.val(Math.round(limitedQty));
        // }

        no_of_bags.val(bagsResult);
    } else {
        no_of_bags.val('');
    }

    qtyVal = parseFloat(qty.val()) || 0;
    const rateVal = parseFloat(rate.val()) || 0;
    amount.val((qtyVal * rateVal).toFixed(0));
    
    calculate_so_withhold();

    // Qty typed by the user: keep it (check_balance caps it), don't refill it from the advance
    if (isAdvancedPayment && qty.is(el)) {
        update_withhold_for_rv();
        return;
    }

    // ✅ Update withhold calculations when amount changes
    if (isAdvancedPayment) {
        const withholdAmount = parseFloat($("#withhold_amount").val()) || 0;
        if (withholdAmount > 0) {
            calculate_percentage_by_withhold(document.getElementById('withhold_amount'));
        }
        change_withhold_amount();
    }
}

function validateBagsBeforeSubmit() {
    let valid = true;
    $("#soTableBody tr").each(function() {
        const row = $(this);
        const no_of_bags = row.find(".no_of_bags");
        const bag_size = row.find(".bag_size");
        const qty = row.find(".qty");
        const balance = parseFloat(no_of_bags.data("balance")) || parseFloat(row.find(".allowed_value")
            .val()) || null;

        if (balance) {
            if (bag_size.val() && qty.val()) {
                const bagsResult = Math.round(parseFloat(bag_size.val()) * parseFloat(qty.val()));
                if (bagsResult > balance) {
                    // valid = false;
                    // Swal.fire({
                    //     icon: 'warning',
                    //     title: 'Limit Exceeded',
                    //     text: 'No of bags cannot exceed available balance (' + balance + ').',
                    // });
                    // return false;
                }
            }
        }
    });
    return valid;
}

$("#ajaxSubmit").on("submit", function(e) {
    if (!validateBagsBeforeSubmit()) {
        e.preventDefault();
    }
    // Approved / rejected DO only changes its status, the withhold is not saved again
    if (qtyEditable && !validate_withhold_voucher()) {
        e.preventDefault();
        e.stopPropagation();
        const { withhold, covered } = withhold_cover();
        Swal.fire({
            icon: 'error',
            title: 'Withhold Not Covered',
            text: 'Selected withhold vouchers cover only ' + covered.toLocaleString() + ' of ' + withhold.toLocaleString() + '. Please select more vouchers.',
            confirmButtonText: 'OK'
        });
    }
});

function get_sale_orders() {
    const customer_id = $("#customer_id").val();
    
    if (!customer_id) {
        $("#sale_order").empty().append('<option value="" selected>Select Sale Order</option>').trigger('change');
        return;
    }

    $.ajax({
        url: "{{ route('sales.get.delivery-order.getSoAgainstCustomer') }}",
        method: "GET",
        data: {
            customer_id: customer_id,
            delivery_order_id: "{{ $delivery_order->id }}"
        },
        dataType: "json",
        success: function(res) {
            const data = res.processedData;
            $("#sale_order").empty();

            // Add default "Select Sale Order" option first
            $("#sale_order").append('<option value="" selected>Select Sale Order</option>');

            data.forEach(item => {
                $("#sale_order").append(`
                    <option value="${item.id}" 
                            data-type="${item.type || ''}">
                        ${item.text}
                    </option>
                `);
            });

            $("#sale_order").select2();
        },
        error: function(error) {

        }
    });
}

function getNumber() {
    $.ajax({
        url: "{{ route('sales.get.delivery-order.getnumber') }}",
        method: "GET",
        data: {
            contract_date: $("#dispatch_date").val()
        },
        dataType: "json",
        success: function(res) {
            $("#reference_no").val(res.so_no)
        },
        error: function(error) {
            $('.loader-container').hide();
            console.error("Error:", error);
        }
    });
}

function get_so_detail() {
    const soId = $("#sale_order").val();
    if (!soId) {
        applySaudaType('');
        updateLocations([]);
        soFactoryMap = {};
        soSectionMap = {};
        $("#delivery_date").val('').prop("readonly", true);
        isAdvancedPayment = false;
        $(".advanced").hide();
        return;
    }

    $.ajax({
        url: "{{ route('sales.get.delivery-order.details') }}",
        method: "GET",
        data: {
            so_id: soId,
        },
        dataType: "json",
        success: function(res) {
            applySaudaType(res.sauda_type);
            if (!isEdit) {
                updateLocations(res.locations || []);
            }
            soFactoryMap = res.factory_map || {};
            soSectionMap = res.section_map || {};

            so_amount = res.so_amount || 0;
            
            // ✅ Check if this is an advance payment SO
            const payType = $("#sale_order").find("option:selected").data("type");
            if (payType == 10) {
                isAdvancedPayment = true;
                $(".advanced").show();
            } else {
                isAdvancedPayment = false;
                $(".advanced").hide();
                $("#advance_amount").val(0);
                $("#withhold_amount").val(0);
                $("#withhold_percentage").val(10);
                $("#receipt_vouchers").val(null).trigger('change.select2');
                let withholdSelect = $("#withhold_for_rv");
                withholdSelect.empty();
                withholdSelect.prop("disabled", true);
                withholdSelect.trigger('change.select2');
            }
            
            setTimeout(calculate_so_withhold, 100);
            
            setTimeout(function() {
                if (isAdvancedPayment) {
                    if (qtyEditable) {
                        refresh_advance_from_vouchers();
                    }
                    const withholdAmount = parseFloat($("#withhold_amount").val()) || 0;
                    if (withholdAmount > 0 || qtyEditable) {
                        calculate_percentage_by_withhold(document.getElementById('withhold_amount'));
                    }
                }
            }, 200);

            $("#locations").val(String(initialLocationId || ''));

            if (!isInitialLoad) {
                $("#delivery_date").val(res.delivery_date);
            }

            if (res.remarks !== null && res.remarks !== undefined) {
                $("#remarks").val(res.remarks);
            }
            isInitialLoad = false;
            $("#delivery_date").prop("readonly", true);
        },
        error: function(error) {
            $('.loader-container').hide();
            console.error("Error:", error);
        }
    });
}

function get_receipt_vouchers() {
    if (!isAdvancedPayment) {
        let select = $("#receipt_vouchers");
        select.empty();
        select.append(
            `<option value='' data-amount="0">Select Receipt Voucher</option>`
        );
        select.trigger('change.select2');
        return;
    }

    const customer_id = $("#customer_id").val();
    const sale_order_id = $("#sale_order").val();

    if (!customer_id) {
        let select = $("#receipt_vouchers");
        select.empty();
        select.append(
            `<option value='' data-amount="0">Select Receipt Voucher</option>`
        );
        select.trigger('change.select2');
        add_advance_amount();
        return;
    }

    $.ajax({
        url: "{{ route('sales.get.delivery-order.getRvAgainstSo') }}",
        method: "GET",
        data: {
            customer_id: customer_id,
            sale_order_id: sale_order_id,
            delivery_order_id: "{{ $delivery_order->id }}"
        },
        dataType: "json",
        success: function(res) {
            let select = $("#receipt_vouchers");
            let selectedValues = select.val() || [];
            select.empty();
            select.append(
                `<option value='' data-amount="0">Select Receipt Voucher</option>`
            );

            res.forEach(item => {
                select.append(
                    `<option value="${item.id}"
                            data-amount="${item.amount}">
                        ${item.text}
                    </option>`
                );
            });

            select.val(selectedValues).trigger('change.select2');
            add_advance_amount();

            // Rebuilt from the selected RV / JV; the user's picks are kept in withholdPicked
            update_withhold_for_rv();
        },
        error: function(error) {
            $('.loader-container').hide();
            console.error("Error:", error);
        }
    });
}

function get_journal_vouchers() {
    const customer_id = $("#customer_id").val();
    const sale_order_id = $("#sale_order").val();

    if (!customer_id || !sale_order_id) {
        let select = $("#journal_vouchers");
        select.empty();
        select.append(
            `<option value='' data-amount="0">Select Journal Voucher</option>`
        );
        select.trigger('change.select2');
        add_advance_amount();
        return;
    }

    $.ajax({
        url: "{{ route('sales.get.delivery-order.getJvAgainstCustomer') }}",
        method: "GET",
        data: {
            customer_id: customer_id,
            sale_order_id: sale_order_id,
            delivery_order_id: "{{ $delivery_order->id }}"
        },
        dataType: "json",
        success: function (res) {
            let select = $("#journal_vouchers");
            let selectedValues = select.val() || [];
            
            // Remove options that are not selected (to update remaining options via AJAX)
            select.find('option:not(:selected)').remove();

            res.forEach(item => {
                // Check if this option already exists (was pre-selected from backend)
                if (select.find(`option[value="${item.id}"]`).length === 0) {
                    select.append(
                        `<option value="${item.id}"
                                data-amount="${item.amount}"
                                data-date="${item.date}">
                            ${item.text}
                        </option>`
                    );
                }
            });

            select.val(selectedValues).trigger('change.select2');
            add_advance_amount();
        },
        error: function (error) {
            console.error("Error:", error);
        }
    });
}

function get_so_items() {
    const soId = $("#sale_order").val();
    if (!soId) {
        $('#soTableBody').empty();
        return;
    }

    $.ajax({
        url: "{{ route('sales.get.delivery-order.getSoItems') }}",
        method: "GET",
        data: {
            so_id: soId,
            delivery_order_id: "{{ $delivery_order->id }}"
        },
        dataType: "html",
        success: function(res) {
            $('#soTableBody').empty();
            $('#soTableBody').html(res);
            
            setTimeout(function() {
                calculate_so_withhold();
                if (isAdvancedPayment) {
                    const withholdAmount = parseFloat($("#withhold_amount").val()) || 0;
                    if (withholdAmount > 0) {
                        calculate_percentage_by_withhold(document.getElementById('withhold_amount'));
                    }
                }
            }, 300);
        },
        error: function(error) {
            $('.loader-container').hide();
            console.error("Error:", error);
        }
    });
}

function calculate_so_withhold() {
    let percentage = parseFloat($("#so_withhold_percentage").val());
    if (isNaN(percentage)) percentage = 0;

    if (percentage < 0) {
        percentage = 0;
        $("#so_withhold_percentage").val(0);
    } else if (percentage > 100) {
        percentage = 100;
        $("#so_withhold_percentage").val(100);
    }

    const heldAmount = (so_amount * (percentage / 100)).toFixed(2);
    $("#so_held_amount").val(heldAmount);
}

function calculate_so_percentage() {
    let held = parseFloat($("#so_held_amount").val()) || 0;

    if (so_amount > 0) {
        if (held > so_amount) {
            held = so_amount;
            $("#so_held_amount").val(so_amount);
        }
        if (held < 0) {
            held = 0;
            $("#so_held_amount").val(0);
        }
        const percentage = (held / so_amount) * 100;
        $("#so_withhold_percentage").val(percentage.toFixed(2));
    } else {
        $("#so_held_amount").val(0);
        $("#so_withhold_percentage").val(0);
    }
}

$('.select2').on('select2:open', function (e) {
    $(document).off('scroll.select2');
    $(window).off('scroll.select2');
    $('*').off('scroll.select2');
});

function checkDoStatus(selectElement) {
    if (selectElement.value === 'closed') {
        Swal.fire({
            title: 'Are you sure?',
            text: "Closing this Delivery Order stops its trucks at their current step. Qty that has reached Second Weighbridge or a Delivery Challan will still go. This action cannot be reversed later.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, close it!'
        }).then((result) => {
            if (!result.isConfirmed) {
                // Revert to active
                selectElement.value = 'active';
            }
        });
    }
}
    </script>
</div>

{{-- Approved / rejected DO ka sirf status badalta hai (close), wahan check nahi --}}
@unless(in_array(strtolower($delivery_order->am_approval_status ?? ''), ['approved', 'rejected']))
    @include('management.sales.delivery-order.partials.withhold-check')
@endunless
