<table class="table table-hover m-0">
    <thead class="thead-light">
        <tr>
            <th>Work Order No</th>
            <th>QC No</th>
            <th>Commodity</th>
            <th>Location</th>
            <th>Sub Location</th>
            <th>Fumigation Type</th>
            <th>Completed At</th>
            <th>Exposure Days</th>
            <th>Exposure End</th>
            <th>Time Remaining</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($workOrders as $wo)
            @php
                $ref = $wo->reference;
                // Seconds left until the exposure ends (negative once it has ended)
                $remaining = now()->diffInSeconds($wo->exposure_end_at, false);
                $rowClass = $remaining <= 0 ? 'ea-ended' : ($remaining <= 86400 ? 'ea-red' : ($remaining <= 259200 ? 'ea-orange' : 'ea-green'));
            @endphp
            <tr class="ea-row {{ $rowClass }}" data-remaining="{{ $remaining }}">
                <td><strong>{{ $wo->work_order_no }}</strong></td>
                <td>
                    {{ $ref->qc->qc_no ?? '-' }}
                    @if(!empty($ref->qc->jobOrder))
                        <br><span class="badge badge-primary">{{ $ref->qc->jobOrder->job_order_no }}</span>
                    @endif
                </td>
                <td>{{ $ref->product->name ?? '-' }}</td>
                <td>{{ $ref->arrivalLocation->name ?? '-' }}</td>
                <td>{{ $ref->arrivalSubLocation->name ?? '-' }}</td>
                <td>{{ $wo->fumigation_type ? ucfirst($wo->fumigation_type) : '-' }}</td>
                <td>
                    {{ $wo->completion_date ? $wo->completion_date->format('d-m-Y') : '-' }}
                    @if($wo->completion_time)
                        <br><small>{{ \Carbon\Carbon::parse($wo->completion_time)->format('h:i A') }}</small>
                    @endif
                </td>
                <td>{{ $wo->exposure_days ?? '-' }}</td>
                <td>
                    {{ $wo->exposure_end_at->format('d-m-Y') }}
                    <br><small>{{ $wo->exposure_end_at->format('h:i A') }}</small>
                </td>
                <td><span class="ea-timer">--:--:--</span></td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center py-4">
                    <i class="ft-clock ft-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Completed Work Order Found</h5>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

@if (count($workOrders) != 0)
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="float-right" id="paginationLinks">
                {{ $workOrders->links() }}
            </div>
        </div>
    </div>
@endif
