<table class="table m-0">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Request #</th>
            <th>Date</th>
            <th>Type</th>
            <th>Insurer</th>
            <th class="text-right">Assets</th>
            <th class="text-right">Sum Insured</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($requests as $key => $row)
            <tr>
                <td>{{ $requests->firstItem() + $key }}</td>
                <td>
                    {{ $row->request_no }}
                    @if ($row->renewedFrom)
                        <br><small class="text-muted">Renewal of {{ $row->renewedFrom->policy_no }}</small>
                    @endif
                </td>
                <td>{{ $row->request_date->format('d-m-Y') }}</td>
                <td>{{ $row->type->name ?? '-' }}</td>
                <td>{{ $row->insurer->name ?? '-' }}</td>
                <td class="text-right">{{ $row->items_count }}</td>
                <td class="text-right">{{ number_format($row->sum_insured, 2) }}</td>
                <td>
                    @if ($row->policy)
                        <span class="badge badge-success">Policy Created</span>
                        <br><small class="text-muted">{{ $row->policy->policy_no }}</small>
                    @else
                        <span class="badge badge-warning">Pending</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    <a onclick="openModal(this,'{{ route('insurance-request.show', $row->id) }}','Show Insurance Request',false,'70%')"
                        class="info p-1 text-center position-relative" style="cursor: pointer;" title="View">
                        <i class="ft-eye font-medium-3"></i>
                    </a>
                    @unless ($row->policy)
                        <a onclick="openModal(this,'{{ route('insurance-request.edit', $row->id) }}','Edit Insurance Request',false,'70%')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;" title="Edit">
                            <i class="ft-edit font-medium-3"></i>
                        </a>
                        <a onclick="openModal(this,'{{ route('insurance-policy.create', ['request_id' => $row->id]) }}','Create Policy',false,'80%')"
                            class="success p-1 text-center position-relative" style="cursor: pointer;" title="Create Policy">
                            <i class="ft-file-plus font-medium-3"></i>
                        </a>
                        <a onclick="deletemodal('{{ route('insurance-request.destroy', $row->id) }}','{{ route('get.insurance-request') }}')"
                            class="danger p-1 text-center position-relative" style="cursor: pointer;" title="Delete">
                            <i class="ft-x font-medium-3"></i>
                        </a>
                    @endunless
                </td>
            </tr>
        @empty
            @include('management.finance.insurance_shared._empty_row', ['colspan' => 9])
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">{{ $requests->links() }}</div>
</div>
