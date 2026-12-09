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
            @php $req = $wo->fumigationRequest; $ref = $req?->reference; @endphp
            <tr>
                <td>
                    <strong>{{ $wo->work_order_no }}</strong>
                    @include('management.fumigation.partials.work_order_links')
                    @if($wo->review)
                        <br><small class="text-muted" title="{{ $wo->review }}">{{ \Illuminate\Support\Str::limit($wo->review, 40) }}</small>
                    @endif
                </td>
                <td>{{ $wo->work_order_date ? $wo->work_order_date->format('M d, Y') : '-' }}</td>
                <td>
                    {{ $req?->isArrivalTicket() ? 'Ticket: ' . ($ref->unique_no ?? '-') : ($ref->qc->qc_no ?? '-') }}
                    @if(!empty($ref->qc->jobOrder))
                        <br><span class="badge badge-primary">{{ $ref->qc->jobOrder->job_order_no }}</span>
                    @endif
                </td>
                <td>{{ $req?->commodity?->name ?? '-' }}</td>
                <td>{{ $req?->sub_location?->name ?? '-' }}</td>
                <td>{{ $req?->gala?->name ?? '-' }}</td>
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
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-info" title="View"
                            onclick="openModal(this,'{{ route('fumigation.work-order.show', $wo->id) }}','View Work Order',true,'90%')">
                            <i class="ft-eye"></i> View
                        </button>
                        {{-- Edit only with the manage permission --}}
                        @if($canManage)
                            @if($wo->status === 'completed')
                                <button type="button" class="btn btn-outline-secondary" disabled title="Completed work order cannot be edited">
                                    <i class="ft-edit"></i> Edit
                                </button>
                            @else
                                <button type="button" class="btn btn-outline-primary" title="Edit"
                                    onclick="openModal(this,'{{ route('fumigation.work-order.edit', $wo->id) }}','Edit Work Order',false,'90%')">
                                    <i class="ft-edit"></i> Edit
                                </button>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="13" class="text-center py-4">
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

@if (count($workOrders) != 0)
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="float-right" id="paginationLinks">
                {{ $workOrders->links() }}
            </div>
        </div>
    </div>
@endif
