@php $amt = fn ($v) => $v !== null ? number_format($v, 2) : '-'; @endphp
<table class="table m-0">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Claim #</th>
            <th>Policy #</th>
            <th>Asset</th>
            <th>Incident Date</th>
            <th class="text-right">Claimed</th>
            <th class="text-right">Approved</th>
            <th class="text-right">Settled</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($claims as $key => $row)
            <tr>
                <td>{{ $claims->firstItem() + $key }}</td>
                <td>
                    {{ $row->claim_no }}
                    @if ($row->insurer_claim_ref)
                        <br><small class="text-muted">Ref: {{ $row->insurer_claim_ref }}</small>
                    @endif
                </td>
                <td>
                    {{ $row->policy->policy_no ?? '-' }}
                    <br><small class="text-muted">{{ $row->policy->insurer->name ?? '' }}</small>
                </td>
                <td>{{ $row->asset->name ?? '-' }}</td>
                <td>{{ $row->incident_date->format('d-m-Y') }}</td>
                <td class="text-right">{{ $amt($row->claim_amount) }}</td>
                <td class="text-right">{{ $amt($row->approved_amount) }}</td>
                <td class="text-right">{{ $amt($row->settled_amount) }}</td>
                <td>@include('management.finance.insurance_shared._status_badge', ['status' => $row->status])</td>
                <td class="text-nowrap">
                    @include('management.finance.insurance_shared._actions', ['route' => 'insurance-claim', 'id' => $row->id, 'title' => 'Claim', 'width' => '70%'])
                </td>
            </tr>
        @empty
            @include('management.finance.insurance_shared._empty_row', ['colspan' => 10])
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">{{ $claims->links() }}</div>
</div>
