<style>
    .cd-show-actions {
        margin-bottom: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }

    #cdPrintArea .cd-title {
        text-align: center;
        margin-bottom: 15px;
    }

    #cdPrintArea .cd-title h4 {
        margin: 0;
        font-weight: 700;
    }

    #cdPrintArea .cd-info td {
        padding: 4px 8px;
        font-size: 13px;
    }

    #cdPrintArea .table th,
    #cdPrintArea .table td {
        font-size: 12px;
        vertical-align: middle;
        padding: 5px 6px;
    }

    /* Card + highlighted header band, same as the Production Voucher "Job Order Details" */
    .cd-card { border: 1px solid #c7d7f2; border-radius: 10px; background: #fff; margin-bottom: 12px; }
    .cd-card-head {
        margin: 0; font-weight: 700; font-size: 14px; color: #1f3f7a; letter-spacing: .2px;
        background: linear-gradient(90deg, #dbe8ff 0%, #eef4ff 100%);
        border-left: 4px solid #3466c2; border-radius: 9px 9px 0 0; padding: 9px 14px;
    }
    .cd-card-head > span > i { color: #3466c2 !important; }
    .cd-card-head small { font-weight: 500; color: #4b6aa6; }
    .cd-card-body { padding: 8px 14px 10px; }
    .cd-card-head.is-collapsed { border-radius: 9px; }
    .cd-card-head:hover { background: linear-gradient(90deg, #cfe0ff 0%, #e6efff 100%); }
    .cd-card-toggle { cursor: pointer; user-select: none; display: flex !important; align-items: center; gap: 10px; }
    .cd-card-toggle .cd-card-icon { margin-left: auto; transition: transform .2s; font-size: 16px; color: #64748b; }
    .cd-card-toggle.is-collapsed .cd-card-icon { transform: rotate(-90deg); }
    .cd-card-toggle:hover .cd-card-icon { color: #3466c2; }
    .layout-dark .cd-card { background: #1a1a1a; border-color: #404040; }
    .layout-dark .cd-card-head { background: linear-gradient(90deg, #1b2d4d 0%, #13263a 100%); color: #cfe3f7; }

    /* Details: table on desktop + print, tiles (partials/info-grid) on mobile */
    .cd-tiles { display: none; }
    @media screen and (max-width: 767.98px) {
        .cd-card { border-radius: 16px; border-color: #e3eaf6; box-shadow: 0 2px 10px rgba(20, 30, 70, .05); overflow: hidden; }
        .cd-card-head, .cd-card-head.is-collapsed { font-size: 13px; padding: 10px 14px; border-radius: 0; }
        .cd-card-body { padding: 12px; }

        #cdPrintArea .cd-info { display: none; }
        .cd-tiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .cd-tile { min-width: 0; padding: 9px 11px; border-radius: 10px; background: #f5f7fc; }
        .cd-tile.is-full { grid-column: 1 / -1; }
        .cd-tile-label {
            margin-bottom: 3px; font-size: 10.5px; font-weight: 600; letter-spacing: .3px;
            text-transform: uppercase; color: #8592a6;
        }
        .cd-tile-val { font-size: 13px; font-weight: 600; color: #2d3a4f; overflow-wrap: anywhere; }
        .cd-tile-val small { font-weight: 500; }

        .layout-dark .cd-card { border-color: #333; box-shadow: none; }
        .layout-dark .cd-tile { background: #232328; }
        .layout-dark .cd-tile-label { color: #9aa3b2; }
        .layout-dark .cd-tile-val { color: #e2e8f0; }
    }

    @media print {
        body * { visibility: hidden; }
        #cdPrintArea, #cdPrintArea * { visibility: visible; }
        #cdPrintArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .cd-show-actions { display: none !important; }
        .cd-card-body { display: block !important; }
        .cd-card-icon { display: none !important; }
        #cdPrintArea .table th,
        #cdPrintArea .table td {
            border: 1px solid #000 !important;
            color: #000 !important;
            background: #fff !important;
        }
    }
</style>

<div class="cd-show-actions">
    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
        <i class="ft-printer"></i> Print
    </button>
    <a type="button" class="btn btn-danger btn-sm modal-sidebar-close position-relative top-1 closebutton">
        <i class="ft-x"></i> Close
    </a>
</div>

<div id="cdPrintArea">
    @if(!$item)
        {{-- Custom / arrival ticket request: details saved on the request itself --}}
        <div class="cd-card">
            <h6 class="cd-card-head"><span><i class="ft-file-text mr-1"></i> Fumigation Request
                @if($fumigationRequest->isArrivalTicket())
                    <span class="badge badge-warning ml-1">Arrival Ticket</span>
                @endif
            </span></h6>
            <div class="cd-card-body">
                @php
                    $fr = $fumigationRequest;
                    $fields = [];
                    if ($fr->isArrivalTicket()) {
                        $fields[] = ['label' => 'Ticket No', 'value' => e($fr->reference->unique_no ?? '-')];
                        $fields[] = ['label' => 'Truck No', 'value' => e($fr->reference->truck_no ?? '-')];
                    }
                    $fields[] = ['label' => 'Request No', 'value' => e($fr->request_no ?? '-')];
                    $fields[] = ['label' => 'Request Date', 'value' => $fr->request_date ? $fr->request_date->format('d-m-Y') : '-'];
                    $fields[] = ['label' => 'Location', 'value' => e($fr->location->name ?? '-')];
                    $fields[] = ['label' => 'Sub Location', 'value' => e($fr->sub_location->name ?? '-')];
                    $fields[] = ['label' => 'Gala', 'value' => e($fr->gala->name ?? '-')];
                    $fields[] = ['label' => 'Commodity', 'value' => e($fr->commodity->name ?? '-')];
                    $fields[] = ['label' => 'QTY', 'value' => $fr->qty !== null
                        ? number_format($fr->qty / 1000, 2) . ' MT <small class="text-muted">(' . number_format($fr->qty, 2) . ' kgs)</small>'
                        : '-'];
                    $fields[] = ['label' => 'Requested By', 'value' => e($fr->createdBy->name ?? '-')
                        . ($fr->created_at ? '<br><small class="text-muted">' . $fr->created_at->format('d-m-Y h:i A') . '</small>' : '')];
                    $fields[] = ['label' => 'Remarks', 'value' => e($fr->remarks ?: '-'), 'full' => true];
                @endphp
                @include('management.fumigation.fumigation_request.partials.info-grid', ['fields' => $fields])
            </div>
        </div>
    @else
    <div class="cd-card">
    <h6 class="cd-card-head cd-card-toggle is-collapsed" role="button" tabindex="0">
        <span><i class="ft-file-text mr-1"></i> Job Order Raw Material QC</span>
        <i class="ft-chevron-down cd-card-icon"></i>
    </h6>
    <div class="cd-card-body" style="display: none;">
    @include('management.fumigation.fumigation_request.partials.info-grid', ['fields' => [
        ['label' => 'QC No', 'value' => e($qc->qc_no)],
        ['label' => 'QC Date', 'value' => $qc->qc_date ? $qc->qc_date->format('d-m-Y') : '-'],
        ['label' => 'Job Order No', 'value' => e($qc->jobOrder->job_order_no ?? '-')],
        ['label' => 'Company Location', 'value' => e($qc->location->name ?? '-')],
        ['label' => 'Job Order Commodity', 'value' => e($qc->jobOrder->product->name ?? '-')],
        ['label' => 'Commodity', 'value' => e($item->product->name ?? '-')],
        ['label' => 'Location', 'value' => e($item->arrivalLocation->name ?? '-')],
        ['label' => 'Sub Location', 'value' => e($item->arrivalSubLocation->name ?? '-')],
        ['label' => 'Location Stock', 'value' => number_format($locationStock, 2) . ' kgs'],
        ['label' => 'Sugg. QTY', 'value' => number_format($item->suggested_quantity, 2) . ' kgs'
            . ' (' . number_format($item->suggested_quantity / 1000, 2) . ' MT) &mdash; '
            . number_format($percentage, 2) . '%'],
    ]])

    <h6 class="mt-3 mb-2"><strong>QC Parameters</strong></h6>
    <div class="table-responsive">
        <table class="table table-bordered table-sm">
            <thead class="thead-dark">
                <tr>
                    <th>#</th>
                    <th>Parameter</th>
                    <th class="text-center">UOM</th>
                    <th class="text-center">Value</th>
                </tr>
            </thead>
            <tbody>
                @forelse($specs as $i => $spec)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $spec['spec_name'] }}</td>
                        <td class="text-center">{{ $spec['uom'] ?: '-' }}</td>
                        <td class="text-center">
                            {{ $item->parameters->where('product_slab_type_id', $spec['id'])->first()->parameter_value ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">No QC parameters found for this commodity.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>
    </div>
    @endif
</div>

<script>
    // Open / close the card (closed by default)
    $(document).off('.cdCard')
        .on('click.cdCard', '.cd-card-toggle', function () {
            var $head = $(this);
            $head.toggleClass('is-collapsed');
            $head.next('.cd-card-body').stop(true, true).slideToggle(200);
        })
        .on('keydown.cdCard', '.cd-card-toggle', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
        });
</script>

@if(!empty($generate))
    <form action="{{ route('fumigation.request.work-order.store') }}" method="POST" id="ajaxSubmit"
        class="cd-generate mt-3" autocomplete="off">
        @csrf
        <input type="hidden" id="listRefresh" value="{{ route('get.fumigation.request') }}">
        <input type="hidden" name="fumigation_request_id" value="{{ $fumigationRequest->id }}">

        <h6 class="mb-2"><strong>Generate Job Order</strong></h6>
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="work_order_date">Work Order Date</label>
                    <input type="date" class="form-control" id="work_order_date" name="work_order_date"
                        value="{{ $workOrderDate }}" required>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="work_order_no">Work Order No</label>
                    <input type="text" class="form-control" id="work_order_no" value="{{ $workOrderNo }}" disabled>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="dosage">Dosage</label>
                    <input type="text" class="form-control" id="dosage" name="dosage" maxlength="100"
                        placeholder="Enter dosage">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="quantity_mt">MT</label>
                    <input type="number" class="form-control" id="quantity_mt" name="quantity_mt" min="0" step="1"
                        placeholder="0" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="fumigation_by">Fumigation By</label>
                    <select class="form-control" id="fumigation_by" name="fumigation_by">
                        <option value="">Select</option>
                        <option value="internal">Internal (Ourselves)</option>
                        <option value="external">External</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="fumigation_type">Fumigation Type</label>
                    <select class="form-control" id="fumigation_type" name="fumigation_type">
                        <option value="">Select Type</option>
                        @foreach($fumigationTypes as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-3 external-fumigation-field" style="display: none;">
                <div class="form-group">
                    <label for="fumigation_company_id">Fumigation Company</label>
                    <select class="form-control" id="fumigation_company_id" name="fumigation_company_id">
                        <option value="">Select Company</option>
                        @foreach($fumigationCompanies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-3 external-fumigation-field" style="display: none;">
                <div class="form-group">
                    <label for="inventory_owner">Inventory</label>
                    <select class="form-control" id="inventory_owner" name="inventory_owner">
                        <option value="">Select Inventory</option>
                        <option value="own">Own Inventory</option>
                        <option value="fumigation_company">Fumigation Company Inventory</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="form-group">
                    <label for="review">Review</label>
                    <textarea class="form-control" id="review" name="review" rows="3"
                        placeholder="Enter review"></textarea>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12 text-right">
                <button type="submit" class="btn btn-primary" id="saveFumigationWorkOrder">
                    Save
                </button>
            </div>
        </div>
    </form>

    <script>
        // New number whenever the date changes (the final number is made again on save)
        $('#work_order_date').on('change', function () {
            $.get(@json(route('fumigation.request.work-order-number')), { work_order_date: $(this).val() })
                .done(function (res) {
                    if (res.success) $('#work_order_no').val(res.work_order_no);
                });
        });

        $('#fumigation_by').on('change', function () {
            var isExternal = $(this).val() === 'external';
            $('.external-fumigation-field').toggle(isExternal);
            if (!isExternal) {
                $('#fumigation_company_id').val('');
                $('#inventory_owner').val('');
            }
        });
    </script>
@endif
