<style>
    .rmqc-show-actions {
        margin-bottom: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }

    #rmQcPrintArea .rmqc-title {
        text-align: center;
        margin-bottom: 15px;
    }

    #rmQcPrintArea .rmqc-title h4 {
        margin: 0;
        font-weight: 700;
    }

    #rmQcPrintArea .rmqc-info td {
        padding: 4px 8px;
        font-size: 13px;
    }

    #rmQcPrintArea .table th,
    #rmQcPrintArea .table td {
        font-size: 12px;
        vertical-align: middle;
        padding: 5px 6px;
    }

    #rmQcPrintArea .rmqc-commodity-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 18px 0 6px;
    }

    #rmQcPrintArea .rmqc-commodity-head h6 {
        margin: 0;
        font-weight: 700;
    }

    #rmQcPrintArea .rmqc-signatures {
        display: flex;
        justify-content: space-between;
        margin-top: 60px;
    }

    #rmQcPrintArea .rmqc-signatures div {
        width: 28%;
        border-top: 1px solid #000;
        text-align: center;
        padding-top: 4px;
        font-size: 12px;
    }

    @media print {
        body * { visibility: hidden; }
        #rmQcPrintArea, #rmQcPrintArea * { visibility: visible; }
        #rmQcPrintArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .rmqc-show-actions { display: none !important; }
        #rmQcPrintArea .table th,
        #rmQcPrintArea .table td {
            border: 1px solid #000 !important;
            color: #000 !important;
            background: #fff !important;
        }
        #rmQcPrintArea .rmqc-commodity { page-break-inside: avoid; }
    }
</style>

<div class="rmqc-show-actions">
    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
        <i class="ft-printer"></i> Print
    </button>
    <a type="button" class="btn btn-danger btn-sm modal-sidebar-close position-relative top-1 closebutton">
        <i class="ft-x"></i> Close
    </a>
</div>

<div id="rmQcPrintArea">
    <div class="rmqc-title">
        <h4>Job Order Raw Material QC</h4>
    </div>

    <table class="table table-bordered rmqc-info">
        <tr>
            <td width="18%"><strong>QC No:</strong></td>
            <td width="32%">{{ $qc->qc_no }}</td>
            <td width="18%"><strong>QC Date:</strong></td>
            <td width="32%">{{ $qc->qc_date ? $qc->qc_date->format('d-m-Y') : '-' }}</td>
        </tr>
        <tr>
            <td><strong>Job Order No:</strong></td>
            <td>{{ $qc->jobOrder->job_order_no ?? '-' }}</td>
            <td><strong>Location:</strong></td>
            <td>{{ $qc->location->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Job Order Commodity:</strong></td>
            <td>{{ $qc->jobOrder->product->name ?? '-' }}</td>
            <td><strong>Total Sugg. QTY:</strong></td>
            <td>{{ number_format($grandTotalQty, 2) }} kgs ({{ number_format($grandTotalQty / 1000, 2) }} MT)</td>
        </tr>
    </table>

    @forelse($commodityGroups as $group)
        @php
            $specs = $group['specs'];
            $productPct = $grandTotalQty > 0 ? ($group['total_qty'] / $grandTotalQty) * 100 : 0;
        @endphp
        <div class="rmqc-commodity">
            <div class="rmqc-commodity-head">
                <h6>{{ $group['product']->name ?? 'N/A' }} <small>({{ number_format($productPct, 2) }}%)</small></h6>
                <span><strong>Current Stock:</strong> {{ number_format($group['current_stock'], 2) }} kgs</span>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Location</th>
                            <th>Sub Location</th>
                            <th class="text-right">Location Stock (kgs)</th>
                            <th class="text-right">Sugg. QTY (kgs)</th>
                            <th class="text-right">%</th>
                            @foreach($specs as $spec)
                                <th class="text-center">
                                    {{ $spec['spec_name'] }}
                                    @if($spec['uom'])<br><small>({{ $spec['uom'] }})</small>@endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group['items']->values() as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->arrivalLocation->name ?? '-' }}</td>
                                <td>{{ $item->arrivalSubLocation->name ?? '-' }}</td>
                                <td class="text-right">{{ number_format($group['item_stocks'][$item->id] ?? 0, 2) }}</td>
                                <td class="text-right">{{ number_format($item->suggested_quantity, 2) }}</td>
                                <td class="text-right">
                                    {{ number_format($grandTotalQty > 0 ? ($item->suggested_quantity / $grandTotalQty) * 100 : 0, 2) }}%
                                </td>
                                @foreach($specs as $spec)
                                    <td class="text-center">
                                        {{ $item->parameters->where('product_slab_type_id', $spec['id'])->first()->parameter_value ?? '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light">
                        <tr>
                            <td colspan="4"><strong>Weighted Avg.</strong></td>
                            <td class="text-right"><strong>{{ number_format($group['total_qty'], 2) }}</strong></td>
                            <td class="text-right"><strong>{{ number_format($productPct, 2) }}%</strong></td>
                            @foreach($specs as $spec)
                                <td class="text-center"><strong>{{ number_format($group['averages'][$spec['id']] ?? 0, 4) }}</strong></td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @empty
        <div class="alert alert-warning">No QC items found for this record.</div>
    @endforelse

    <div class="rmqc-signatures">
        <div>Prepared By</div>
        <div>QC Incharge</div>
        <div>Approved By</div>
    </div>
</div>

@if(request()->get('print'))
    <script>
        setTimeout(function () { window.print(); }, 500);
    </script>
@endif
