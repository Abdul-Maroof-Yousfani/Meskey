{{--
    Fumigation request - mobile card (only < 768px; desktop shows the table).
    Included from getList.blade.php inside the $items loop. CSS: mobile-ui.css section 6 (tkc-*).
    NOTE: if a column / action changes in the table, change it here too.
    Needs: $item, $ref, $qc, $qty, $percentage, $fumigationRequired, $rowDate, $status, $canDecide
--}}
@php
    $statusPill = ['pending' => ['is-pending', 'Pending'], 'generated' => ['is-approved', 'Work Order'], 'no' => ['is-no', 'Not Required']][$status];
    $tint = $status === 'no' ? 'tkc-tint-grey' : ($fumigationRequired ? 'tkc-tint-red' : '');
@endphp

<div class="tkc {{ $tint }}">
    <div class="tkc-main" role="button" tabindex="0"
        onclick="openModal(this,'{{ route('fumigation.request.show', $item->id) }}','View Fumigation Request',true,'90%')">

        <div class="tkc-top">
            <div class="tkc-no">{{ $item->hasOwnDetails() ? ($item->request_no ?? '-') : ($qc->qc_no ?? '-') }}</div>
            <span class="tkc-qc {{ $statusPill[0] }}">{{ $statusPill[1] }}</span>
        </div>

        <div class="tkc-date">
            <i class="ft-calendar"></i>
            {{ $rowDate ? $rowDate->format('d M Y') : '-' }}
            @if($item->isCustom() && $item->createdBy)
                &middot; {{ $item->createdBy->name }}
            @endif
        </div>

        <div class="tkc-commodity">{{ $item->commodity->name ?? '-' }}</div>

        <div class="tkc-tags">
            @if($item->isArrivalTicket())
                <span class="tkc-tag is-warn"><i class="ft-truck"></i> Ticket {{ $ref->unique_no ?? '-' }}</span>
            @elseif($item->isCustom())
                <span class="tkc-tag is-auto"><i class="ft-edit-3"></i> Custom</span>
            @else
                <span class="tkc-tag"><i class="ft-clipboard"></i> {{ $qc->jobOrder->job_order_no ?? 'RM QC' }}</span>
            @endif
            @if($fumigationRequired && $status !== 'no')
                <span class="tkc-tag is-danger">
                    <i class="ft-alert-triangle"></i> {{ $item->isArrivalTicket() ? 'Live Insects' : 'Fumigation Required' }}
                </span>
            @endif
        </div>

        <div class="tkc-grid">
            <div>
                <span class="tkc-label">Location</span>
                <span class="tkc-val">{{ $item->location->name ?? '-' }}</span>
            </div>
            <div>
                <span class="tkc-label">Quantity</span>
                <span class="tkc-val">
                    {{ $qty !== null ? number_format($qty / 1000, 2) . ' MT' : '-' }}
                    @if($percentage !== null)
                        <small class="text-muted">({{ number_format($percentage, 2) }}%)</small>
                    @endif
                </span>
            </div>
            <div>
                <span class="tkc-label">Sub Location</span>
                <span class="tkc-val">{{ $item->sub_location->name ?? '-' }}</span>
            </div>
            <div>
                <span class="tkc-label">Gala</span>
                <span class="tkc-val">{{ $item->gala->name ?? '-' }}</span>
            </div>
        </div>

        @if($status === 'generated')
            <div class="tkc-chips">
                <span class="tkc-chip"><i class="ft-check-circle"></i>{{ $item->fumigationWorkOrder->work_order_no }}</span>
            </div>
        @elseif($status === 'no' && $item->fumigation_decided_at)
            <div class="tkc-chips">
                <span class="tkc-chip"><i class="ft-slash"></i>{{ $item->fumigation_decided_at->format('d M Y, h:i A') }}</span>
            </div>
        @endif
    </div>

    <div class="tkc-actions">
        <button type="button" class="tkc-btn" title="View"
            onclick="openModal(this,'{{ route('fumigation.request.show', $item->id) }}','View Fumigation Request',true,'90%')">
            <i class="ft-eye"></i><span>View</span>
        </button>
        @if($status === 'pending' && $canDecide)
            <button type="button" class="tkc-btn fr-tkc-success" title="Generate Work Order"
                onclick="openModal(this,'{{ route('fumigation.request.generate', $item->id) }}','Generate Work Order',false,'90%')">
                <i class="ft-check"></i><span>Generate</span>
            </button>
            <button type="button" class="tkc-btn tkc-btn-danger cd-mark-no" title="Fumigation not required"
                data-url="{{ route('fumigation.request.no', $item->id) }}">
                <i class="ft-x"></i><span>No</span>
            </button>
        @endif
    </div>
</div>
