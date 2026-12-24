<table class="table m-0">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Code</th>
            <th>Asset</th>
            <th>Category</th>
            <th>Location</th>
            <th class="text-right">Market Value</th>
            <th>Insurance Cover</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($assets as $key => $row)
            <tr>
                <td>{{ $assets->firstItem() + $key }}</td>
                <td>{{ $row->asset_code }}</td>
                <td>
                    {{ $row->name }}
                    @if ($row->registration_no)
                        <br><small class="text-muted">{{ $row->registration_no }}</small>
                    @endif
                </td>
                <td>{{ $row->category_label }}</td>
                <td>{{ $row->location->name ?? '-' }}</td>
                <td class="text-right">{{ number_format($row->market_value, 2) }}</td>
                <td>
                    @forelse ($row->activeCover as $cover)
                        <div><small>{{ $cover->policy->policy_no }} — {{ number_format($cover->sum_insured, 2) }}
                            (till {{ $cover->policy->period_to->format('d-m-Y') }})</small></div>
                    @empty
                        <span class="badge badge-danger">Not Insured</span>
                    @endforelse
                </td>
                <td>@include('management.finance.insurance_shared._status_badge', ['status' => $row->status])</td>
                <td class="text-nowrap">
                    @include('management.finance.insurance_shared._actions', ['route' => 'insurance-asset', 'id' => $row->id, 'title' => 'Asset'])
                </td>
            </tr>
        @empty
            @include('management.finance.insurance_shared._empty_row', ['colspan' => 9])
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">{{ $assets->links() }}</div>
</div>
