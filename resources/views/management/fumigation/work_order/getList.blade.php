<table class="table table-hover m-0">
    <thead class="thead-light">
        <tr>
            <th>Work Order No</th>
            <th>Date</th>
            <th>QC No</th>
            <th>Commodity</th>
            <th>Location</th>
            <th>Sub Location</th>
            <th>Fumigation By</th>
            <th>Type</th>
            <th>Company</th>
            <th>Inventory</th>
            <th>Dosage</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($workOrders as $wo)
            @php $ref = $wo->reference; @endphp
            <tr>
                <td>
                    <strong>{{ $wo->work_order_no }}</strong>
                    @if($wo->review)
                        <br><small class="text-muted" title="{{ $wo->review }}">{{ \Illuminate\Support\Str::limit($wo->review, 40) }}</small>
                    @endif
                </td>
                <td>{{ $wo->work_order_date ? $wo->work_order_date->format('M d, Y') : '-' }}</td>
                <td>
                    {{ $ref->qc->qc_no ?? '-' }}
                    @if(!empty($ref->qc->jobOrder))
                        <br><span class="badge badge-primary">{{ $ref->qc->jobOrder->job_order_no }}</span>
                    @endif
                </td>
                <td>{{ $ref->product->name ?? '-' }}</td>
                <td>{{ $ref->arrivalLocation->name ?? '-' }}</td>
                <td>{{ $ref->arrivalSubLocation->name ?? '-' }}</td>
                <td>
                    @if($wo->fumigation_by === 'external')
                        <span class="badge badge-warning">External</span>
                    @else
                        <span class="badge badge-success">Internal</span>
                    @endif
                </td>
                <td>{{ $wo->fumigation_type ? ucfirst($wo->fumigation_type) : '-' }}</td>
                <td>{{ $wo->fumigationCompany->name ?? '-' }}</td>
                <td>
                    @switch($wo->inventory_owner)
                        @case('own') Own @break
                        @case('fumigation_company') Fumigation Company @break
                        @default -
                    @endswitch
                </td>
                <td>{{ $wo->dosage ?: '-' }}</td>
                <td>
                    @php
                        $statusClass = [
                            'pending' => 'badge-warning',
                            'completed' => 'badge-success',
                            'approved' => 'badge-success',
                            'rejected' => 'badge-danger',
                            'cancelled' => 'badge-danger',
                        ][$wo->status] ?? 'badge-secondary';
                    @endphp
                    <span class="badge {{ $statusClass }}">{{ ucfirst($wo->status ?? 'pending') }}</span>
                </td>
                <td>
                    @if($wo->status === 'completed')
                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Completed work order cannot be edited">
                            <i class="ft-edit"></i> Edit
                        </button>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-primary" title="Edit"
                            onclick="openModal(this,'{{ route('fumigation.work-order.edit', $wo->id) }}','Edit Work Order',false,'90%')">
                            <i class="ft-edit"></i> Edit
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="13" class="text-center py-4">
                    <i class="ft-clipboard ft-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Work Order Found</h5>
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
