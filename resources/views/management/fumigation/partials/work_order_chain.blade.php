{{-- Re-fumigation chain of $workOrder, oldest first; shown only when there is more than one work order --}}
@php $chain = $workOrder->workOrderChain(); @endphp
@if($chain->count() > 1)
    <h6 class="header-heading-sepration">Fumigation History</h6>
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 6px;">
        @foreach($chain as $index => $wo)
            @if($index > 0)
                <i class="ft-arrow-right text-muted"></i>
            @endif
            @php
                $resultLabel = \App\Models\Fumigation\FumigationWorkOrder::EXPOSURE_RESULTS[$wo->exposure_result] ?? null;
            @endphp
            <span class="badge {{ $wo->id === $workOrder->id ? 'badge-primary' : 'badge-light border' }} p-2"
                title="{{ $index === 0 ? 'Original work order' : 'Re-fumigation of ' . ($chain[$index - 1]->work_order_no ?? '-') }}">
                {{ $wo->work_order_no }}
                <small class="d-block mt-1">
                    {{ $index === 0 ? 'Original' : 'Re-fumigation ' . $index }}
                    @if($resultLabel) &middot; {{ $resultLabel }} @endif
                </small>
            </span>
        @endforeach
    </div>
@endif
