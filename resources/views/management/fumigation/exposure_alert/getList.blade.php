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
            <th>Approval Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($workOrders as $wo)
            @php
                $req = $wo->fumigationRequest;
                $ref = $req?->reference;
                // Seconds left until the exposure ends (negative once it has ended)
                $remaining = now()->diffInSeconds($wo->exposure_end_at, false);
                $rowClass = $remaining <= 0 ? 'ea-ended' : ($remaining <= 86400 ? 'ea-red' : ($remaining <= 259200 ? 'ea-orange' : 'ea-green'));
            @endphp
            <tr class="ea-row {{ $rowClass }}" data-remaining="{{ $remaining }}">
                <td>
                    <strong>{{ $wo->work_order_no }}</strong>
                    @include('management.fumigation.partials.work_order_links')
                </td>
                <td>
                    {{ $req?->isArrivalTicket() ? 'Ticket: ' . ($ref->unique_no ?? '-') : ($ref->qc->qc_no ?? '-') }}
                    @if(!empty($ref->qc->jobOrder))
                        <br><span class="badge badge-primary">{{ $ref->qc->jobOrder->job_order_no }}</span>
                    @endif
                </td>
                <td>{{ $req?->commodity?->name ?? '-' }}</td>
                <td>{{ $req?->sub_location?->name ?? '-' }}</td>
                <td>{{ $req?->gala?->name ?? '-' }}</td>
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
                <td>
                    {{-- Approval applies to an un-success result only --}}
                    @php
                        $approvalClass = [
                            'pending' => 'badge-warning',
                            'approved' => 'badge-success',
                            'reverted' => 'badge-info',
                            'rejected' => 'badge-danger',
                        ][$wo->exposure_approval_status] ?? null;
                    @endphp
                    @if($approvalClass)
                        <span class="badge {{ $approvalClass }}">{{ ucfirst($wo->exposure_approval_status) }}</span>
                    @else
                        -
                    @endif
                </td>
                <td>
                    {{-- Manage: Edit; view only: same popup read only --}}
                    @if($canManage)
                        <button type="button" class="btn btn-sm btn-outline-primary" title="Edit"
                            onclick="openModal(this,'{{ route('fumigation.exposure-alert.edit', $wo->id) }}','Edit Exposure Alert')">
                            <i class="ft-edit"></i> Edit
                        </button>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-info" title="View"
                            onclick="openModal(this,'{{ route('fumigation.exposure-alert.edit', $wo->id) }}','View Exposure Alert')">
                            <i class="ft-eye"></i> View
                        </button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="12" class="text-center py-4">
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
