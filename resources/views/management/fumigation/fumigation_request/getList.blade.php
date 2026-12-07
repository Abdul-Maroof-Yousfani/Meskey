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
            <th>QC / Request No</th>
            <th>Date</th>
            <th>Job Order</th>
            <th>Commodity</th>
            <th>Location</th>
            <th>Sub Location</th>
            <th>Gala</th>
            <th class="text-right">Sugg. QTY (kgs)</th>
            <th class="text-right">%</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            @php
                // $item = fumigation request; $ref = its RM QC row (null for a custom request)
                $ref = $item->reference;
                $qc = $ref?->qc;
                $qty = $item->qty;
                $qcTotalQty = $qc ? (float) $qc->items->sum('suggested_quantity') : 0;
                $percentage = $qcTotalQty > 0 ? ($qty / $qcTotalQty) * 100 : null;
                $fumigationRequired = (bool) ($ref->fumigation_required ?? false);
            @endphp
            <tr class="{{ $fumigationRequired ? 'cd-fumigation-required' : '' }}"
                title="{{ $fumigationRequired ? 'Fumigation Required' : '' }}">
                <td>
                    @if($item->isCustom())
                        <strong>{{ $item->request_no ?? '-' }}</strong>
                        <br><span class="badge badge-info">Custom</span>
                        @if($item->createdBy)
                            <br><small class="text-muted">By {{ $item->createdBy->name }}</small>
                        @endif
                    @else
                        <strong>{{ $qc->qc_no ?? '-' }}</strong>
                    @endif
                </td>
                <td>
                    @php $rowDate = $item->isCustom() ? ($item->request_date ?? $item->created_at) : $qc?->qc_date; @endphp
                    {{ $rowDate ? $rowDate->format('M d, Y') : '-' }}
                </td>
                <td><span class="badge badge-primary">{{ $qc->jobOrder->job_order_no ?? 'N/A' }}</span></td>
                <td>{{ $item->commodity->name ?? '-' }}</td>
                <td>{{ $item->location->name ?? '-' }}</td>
                <td>{{ $item->sub_location->name ?? '-' }}</td>
                <td>{{ $item->gala->name ?? '-' }}</td>
                <td class="text-right">
                    @if($qty !== null)
                        <strong>{{ number_format($qty, 2) }}</strong>
                        <br><small class="text-muted">{{ number_format($qty / 1000, 2) }} MT</small>
                    @else
                        -
                    @endif
                </td>
                <td class="text-right">{{ $percentage !== null ? number_format($percentage, 2) . '%' : '-' }}</td>
                <td>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button"
                            onclick="openModal(this,'{{ route('fumigation.request.show', $item->id) }}','View Fumigation Request',true,'90%')"
                            class="btn btn-outline-info" title="View">
                            <i class="ft-eye"></i> View
                        </button>
                        @if($item->fumigationWorkOrder)
                            <button type="button" class="btn btn-success" disabled
                                title="Work Order: {{ $item->fumigationWorkOrder->work_order_no }}">
                                <i class="ft-check-circle"></i> Generated
                            </button>
                        @elseif($item->isMarkedNo())
                            <button type="button" class="btn btn-danger" disabled
                                title="Fumigation not required{{ $item->fumigation_decided_at ? ' (' . $item->fumigation_decided_at->format('d-m-Y h:i A') . ')' : '' }}">
                                <i class="ft-x-circle"></i> Marked No
                            </button>
                        @elseif($canDecide)
                            {{-- Generate / No only for the decision maker; others see View and the status --}}
                            <button type="button" class="btn btn-outline-success" title="Generate"
                                onclick="openModal(this,'{{ route('fumigation.request.generate', $item->id) }}','Generate Work Order',false,'90%')">
                                <i class="ft-check"></i> Generate Job Order
                            </button>
                            <button type="button" class="btn btn-outline-danger cd-mark-no" title="No"
                                data-url="{{ route('fumigation.request.no', $item->id) }}">
                                <i class="ft-x"></i> No
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center py-4">
                    <div class="text-center my-5" style="position: sticky; left: 0;">
                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse>
                                <g fill-rule="nonzero" stroke="#d9d9d9">
                                    <path d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z"></path>
                                    <path d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z" fill="#fafafa"></path>
                                </g>
                            </g>
                        </svg>
                        <p>No records found</p>
                    </div>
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
