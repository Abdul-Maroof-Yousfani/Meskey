<style>
    .fr-table { border-collapse: separate; border-spacing: 0; }
    .fr-table thead th {
        background: #f6f8fb; color: #5b6b82; font-size: 11.5px; font-weight: 700; text-transform: uppercase;
        letter-spacing: .4px; border-top: 0; border-bottom: 1px solid #e3e8f0; padding: 10px 12px; white-space: nowrap;
    }
    .fr-table tbody td { padding: 12px; vertical-align: middle; border-top: 1px solid #edf1f6; font-size: 13px; }
    .fr-table tbody tr { transition: background .12s; }
    .fr-table tbody tr:hover { background: #f8faff; }
    .fr-table tbody td:first-child { border-left: 4px solid transparent; }

    /* Left colour strip = status */
    .fr-table tr.fr-st-pending td:first-child { border-left-color: #f4b400; }
    .fr-table tr.fr-st-generated td:first-child { border-left-color: #28a745; }
    .fr-table tr.fr-st-no td:first-child { border-left-color: #9aa5b5; }
    .fr-table tr.fr-st-no td { color: #8592a6; }
    .fr-table tr.fr-required td:first-child { border-left-color: #ff586b; }
    .fr-table tr.fr-required { background: #fff7f8; }
    .fr-table tr.fr-required:hover { background: #fff0f2; }

    .fr-no { font-weight: 700; color: #1f3f7a; font-size: 13.5px; }
    .fr-meta { font-size: 11.5px; color: #8592a6; margin-top: 2px; }
    .fr-meta i { margin-right: 3px; }

    .fr-chip {
        display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 20px;
        font-size: 11px; font-weight: 600; line-height: 1.5; white-space: nowrap;
    }
    .fr-chip-qc { background: #e8f0ff; color: #3466c2; }
    .fr-chip-ticket { background: #fff4dc; color: #a86b00; }
    .fr-chip-custom { background: #e6f7f9; color: #0f8a9c; }
    .fr-chip-required { background: #ffe5e8; color: #d6334a; }

    .fr-commodity { font-weight: 600; color: #2d3a4f; }
    .fr-loc { font-weight: 600; color: #2d3a4f; }
    .fr-loc-path { font-size: 11.5px; color: #8592a6; margin-top: 2px; }
    .fr-loc-path i { font-size: 10px; margin: 0 2px; }

    .fr-qty { font-weight: 700; color: #2d3a4f; white-space: nowrap; }
    .fr-qty-kg { font-size: 11.5px; color: #8592a6; white-space: nowrap; }
    .fr-pct { display: flex; align-items: center; justify-content: flex-end; gap: 6px; margin-top: 4px; }
    .fr-pct-bar { width: 60px; height: 5px; border-radius: 5px; background: #e9eef5; overflow: hidden; }
    .fr-pct-bar span { display: block; height: 100%; background: #3466c2; border-radius: 5px; }
    .fr-pct small { font-size: 11px; color: #5b6b82; font-weight: 600; }

    .fr-status { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .fr-status-pending { background: #fff6dc; color: #a86b00; }
    .fr-status-generated { background: #e3f6e8; color: #1e7e34; }
    .fr-status-no { background: #eef1f5; color: #6b7a90; }

    .fr-actions { display: flex; justify-content: flex-end; gap: 6px; flex-wrap: nowrap; }
    .fr-actions .btn { padding: 5px 10px; font-size: 12px; border-radius: 6px; white-space: nowrap; }

    .layout-dark .fr-table thead th { background: #222; color: #b8c2d0; border-color: #404040; }
    .layout-dark .fr-table tbody td { border-color: #333; }
    .layout-dark .fr-table tbody tr:hover { background: #262a31; }
    .layout-dark .fr-table tr.fr-required { background: #2d1e21; }
    .layout-dark .fr-no { color: #8fb4ff; }
    .layout-dark .fr-commodity, .layout-dark .fr-loc, .layout-dark .fr-qty { color: #e2e8f0; }

    /* Mobile cards: base styles in mobile-ui.css section 6 (tkc-*) */
    @media (max-width: 767.98px) {
        .tkc-qc.is-no { color: #6b7a90; background: #eef1f5; }
        .tkc .fr-tkc-success { color: #1e7e34; background: rgba(40, 167, 69, .12); }
        .tkc-actions .cd-mark-no { margin-left: auto; }
    }
</style>

@php
    // Row values worked out once; used by both the mobile cards and the desktop table
    $rows = $items->map(function ($item) {
        // $ref = source (RM QC row / arrival ticket; null for a custom request)
        $ref = $item->reference;
        $qc = $item->hasOwnDetails() ? null : $ref?->qc;
        $qty = $item->qty;
        $qcTotalQty = $qc ? (float) $qc->items->sum('suggested_quantity') : 0;

        return [
            'item' => $item,
            'ref' => $ref,
            'qc' => $qc,
            'qty' => $qty,
            'percentage' => $qcTotalQty > 0 ? ($qty / $qcTotalQty) * 100 : null,
            // Arrival ticket rows come from live insects, so they always need fumigation
            'fumigationRequired' => $item->isArrivalTicket() || (bool) ($ref->fumigation_required ?? false),
            'rowDate' => $item->hasOwnDetails() ? ($item->request_date ?? $item->created_at) : $qc?->qc_date,
            'status' => $item->fumigationWorkOrder ? 'generated' : ($item->isMarkedNo() ? 'no' : 'pending'),
        ];
    });
@endphp

{{-- ===== MOBILE: cards ===== --}}
<div class="tkc-list">
    @forelse ($rows as $row)
        @include('management.fumigation.fumigation_request.partials.mobile-card', $row + ['canDecide' => $canDecide])
    @empty
        <div class="tkc-empty">
            <i class="ft-inbox"></i>
            No fumigation requests found
        </div>
    @endforelse
</div>

{{-- ===== DESKTOP: table (mobile shows only its pagination) ===== --}}
<div class="tk-table-wrap">
<table class="table fr-table m-0">
    <thead>
        <tr>
            <th>Request</th>
            <th>Commodity</th>
            <th>Location</th>
            <th class="text-right">Quantity</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            @php extract($row); @endphp
            <tr class="fr-st-{{ $status }} {{ $fumigationRequired && $status !== 'no' ? 'fr-required' : '' }}">
                {{-- Request: number, source and date --}}
                <td>
                    @if($item->isArrivalTicket())
                        <div class="fr-no">{{ $item->request_no ?? '-' }}</div>
                        <div class="mt-1"><span class="fr-chip fr-chip-ticket"><i class="ft-truck"></i> Ticket {{ $ref->unique_no ?? '-' }}</span></div>
                    @elseif($item->isCustom())
                        <div class="fr-no">{{ $item->request_no ?? '-' }}</div>
                        <div class="mt-1"><span class="fr-chip fr-chip-custom"><i class="ft-edit-3"></i> Custom</span></div>
                    @else
                        <div class="fr-no">{{ $qc->qc_no ?? '-' }}</div>
                        <div class="mt-1">
                            <span class="fr-chip fr-chip-qc"><i class="ft-clipboard"></i> {{ $qc->jobOrder->job_order_no ?? 'RM QC' }}</span>
                        </div>
                    @endif
                    <div class="fr-meta">
                        <i class="ft-calendar"></i>{{ $rowDate ? $rowDate->format('d M, Y') : '-' }}
                        @if($item->isCustom() && $item->createdBy)
                            &middot; <i class="ft-user"></i>{{ $item->createdBy->name }}
                        @endif
                    </div>
                </td>

                {{-- Commodity --}}
                <td>
                    <div class="fr-commodity">{{ $item->commodity->name ?? '-' }}</div>
                    @if($fumigationRequired && $status !== 'no')
                        <div class="mt-1">
                            <span class="fr-chip fr-chip-required">
                                <i class="ft-alert-triangle"></i> {{ $item->isArrivalTicket() ? 'Live Insects' : 'Fumigation Required' }}
                            </span>
                        </div>
                    @endif
                </td>

                {{-- Location > Sub location > Gala --}}
                <td>
                    <div class="fr-loc"><i class="ft-map-pin text-muted mr-1"></i>{{ $item->location->name ?? '-' }}</div>
                    <div class="fr-loc-path">
                        {{ $item->sub_location->name ?? '-' }}
                        <i class="ft-chevron-right"></i>
                        {{ $item->gala->name ?? '-' }}
                    </div>
                </td>

                {{-- Quantity (MT + kgs) and share of the QC --}}
                <td class="text-right">
                    @if($qty !== null)
                        <div class="fr-qty">{{ number_format($qty / 1000, 2) }} MT</div>
                        <div class="fr-qty-kg">{{ number_format($qty, 2) }} kgs</div>
                        @if($percentage !== null)
                            <div class="fr-pct" title="Share of the QC total">
                                <div class="fr-pct-bar"><span style="width: {{ min(100, round($percentage, 2)) }}%"></span></div>
                                <small>{{ number_format($percentage, 2) }}%</small>
                            </div>
                        @endif
                    @else
                        -
                    @endif
                </td>

                {{-- Status --}}
                <td>
                    @if($status === 'generated')
                        <span class="fr-status fr-status-generated"><i class="ft-check-circle"></i> Work Order</span>
                        <div class="fr-meta">{{ $item->fumigationWorkOrder->work_order_no }}</div>
                    @elseif($status === 'no')
                        <span class="fr-status fr-status-no"><i class="ft-slash"></i> Not Required</span>
                        @if($item->fumigation_decided_at)
                            <div class="fr-meta">{{ $item->fumigation_decided_at->format('d M, Y h:i A') }}</div>
                        @endif
                    @else
                        <span class="fr-status fr-status-pending"><i class="ft-clock"></i> Pending</span>
                    @endif
                </td>

                {{-- Actions: Generate / No only for the decision maker --}}
                <td>
                    <div class="fr-actions">
                        <button type="button" class="btn btn-outline-info" title="View"
                            onclick="openModal(this,'{{ route('fumigation.request.show', $item->id) }}','View Fumigation Request',true,'90%')">
                            <i class="ft-eye"></i>
                        </button>
                        @if($status === 'pending' && $canDecide)
                            <button type="button" class="btn btn-success" title="Generate Work Order"
                                onclick="openModal(this,'{{ route('fumigation.request.generate', $item->id) }}','Generate Work Order',false,'90%')">
                                <i class="ft-check mr-1"></i> Generate
                            </button>
                            <button type="button" class="btn btn-outline-danger cd-mark-no" title="Fumigation not required"
                                data-url="{{ route('fumigation.request.no', $item->id) }}">
                                <i class="ft-x"></i> No
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center py-4">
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
                        <p class="text-muted mb-0">No fumigation requests found</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

@if (count($items) != 0)
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="float-right" id="paginationLinks">
                {{ $items->links() }}
            </div>
        </div>
    </div>
@endif
