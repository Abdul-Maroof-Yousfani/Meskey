<style>
    tr.cd-fumigation-required > td {
        background-color: #ffe1e4 !important;
        color: #c0392b;
    }

    tr.cd-fumigation-required > td:first-child {
        border-left: 4px solid #ff586b;
    }
</style>

<table class="table table-hover m-0">
    <thead class="thead-light">
        <tr>
            <th>QC No</th>
            <th>Date</th>
            <th>Job Order</th>
            <th>Commodity</th>
            <th>Location</th>
            <th>Sub Location</th>
            <th class="text-right">Sugg. QTY (kgs)</th>
            <th class="text-right">%</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            @php
                $qc = $item->qc;
                $qcTotalQty = (float) $qc->items->sum('suggested_quantity');
                $percentage = $qcTotalQty > 0 ? ($item->suggested_quantity / $qcTotalQty) * 100 : 0;
            @endphp
            <tr class="{{ $item->fumigation_required ? 'cd-fumigation-required' : '' }}"
                title="{{ $item->fumigation_required ? 'Fumigation Required' : '' }}">
                <td><strong>{{ $qc->qc_no }}</strong></td>
                <td>{{ $qc->qc_date ? $qc->qc_date->format('M d, Y') : '-' }}</td>
                <td><span class="badge badge-primary">{{ $qc->jobOrder->job_order_no ?? 'N/A' }}</span></td>
                <td>{{ $item->product->name ?? '-' }}</td>
                <td>{{ $item->arrivalLocation->name ?? '-' }}</td>
                <td>{{ $item->arrivalSubLocation->name ?? '-' }}</td>
                <td class="text-right">
                    <strong>{{ number_format($item->suggested_quantity, 2) }}</strong>
                    <br><small class="text-muted">{{ number_format($item->suggested_quantity / 1000, 2) }} MT</small>
                </td>
                <td class="text-right">{{ number_format($percentage, 2) }}%</td>
                <td>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button"
                            onclick="openModal(this,'{{ route('fumigation.compliance-decision.show', $item->id) }}','View Raw Material QC',true,'90%')"
                            class="btn btn-outline-info" title="View">
                            <i class="ft-eye"></i> View
                        </button>
                        @if($item->fumigationWorkOrder)
                            <button type="button" class="btn btn-success" disabled
                                title="Work Order: {{ $item->fumigationWorkOrder->work_order_no }}">
                                <i class="ft-check-circle"></i> Generated
                            </button>
                        @elseif($item->fumigation_decision === \App\Models\Production\JobOrder\JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO)
                            <button type="button" class="btn btn-danger" disabled
                                title="Fumigation not required{{ $item->fumigation_decided_at ? ' (' . $item->fumigation_decided_at->format('d-m-Y h:i A') . ')' : '' }}">
                                <i class="ft-x-circle"></i> Marked No
                            </button>
                        @else
                            <button type="button" class="btn btn-outline-success" title="Generate"
                                onclick="openModal(this,'{{ route('fumigation.compliance-decision.generate', $item->id) }}','Generate Compliance Decision',false,'90%')">
                                <i class="ft-check"></i> Generate Job Order
                            </button>
                            <button type="button" class="btn btn-outline-danger cd-mark-no" title="No"
                                data-url="{{ route('fumigation.compliance-decision.no', $item->id) }}">
                                <i class="ft-x"></i> No
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center py-4">
                    <i class="ft-clipboard ft-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Raw Material QC Found</h5>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

@if (count($items) != 0)
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="float-right" id="paginationLinks">
                {{ $items->links() }}
            </div>
        </div>
    </div>
@endif
