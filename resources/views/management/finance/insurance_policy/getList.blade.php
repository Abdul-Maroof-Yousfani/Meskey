<table class="table m-0">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Policy #</th>
            <th>Type</th>
            <th>Insurer</th>
            <th>Period</th>
            <th class="text-right">Assets</th>
            <th class="text-right">Sum Insured</th>
            <th class="text-right">Net Premium</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($policies as $key => $row)
            @php $cover = $row->cover_status; @endphp
            <tr>
                <td>{{ $policies->firstItem() + $key }}</td>
                <td>
                    {{ $row->policy_no }}
                    @if ($row->bank)
                        <br><small class="text-muted">Bank: {{ $row->bank->short_name ?: $row->bank->name }}</small>
                    @endif
                </td>
                <td>{{ $row->type->name ?? '-' }}</td>
                <td>{{ $row->insurer->name ?? '-' }}</td>
                <td class="text-nowrap">
                    {{ $row->period_from->format('d-m-Y') }}<br>{{ $row->period_to->format('d-m-Y') }}
                </td>
                <td class="text-right">{{ $row->items_count }}</td>
                <td class="text-right">{{ number_format($row->sum_insured, 2) }}</td>
                <td class="text-right">{{ number_format($row->net_premium, 2) }}</td>
                <td>
                    @include('management.finance.insurance_shared._status_badge', ['status' => $cover])
                    @if ($cover === 'expiring')
                        <br><small class="text-warning">{{ $row->days_left }} days left</small>
                    @endif
                    @if ($row->renewal)
                        <br><small class="text-muted">Renewed: {{ $row->renewal->policy_no }}</small>
                    @endif
                </td>
                <td class="text-nowrap">
                    @include('management.finance.insurance_shared._actions', ['route' => 'insurance-policy', 'id' => $row->id, 'title' => 'Policy', 'width' => '80%'])
                    @if (!$row->renewal && $row->status === 'active' && in_array($cover, ['expiring', 'expired']))
                        <a onclick="openModal(this,'{{ route('insurance-request.renew', $row->id) }}','Renewal Request',false,'70%')"
                            class="success p-1 text-center position-relative" style="cursor: pointer;" title="Renew (creates a request)">
                            <i class="ft-refresh-cw font-medium-3"></i>
                        </a>
                    @endif
                </td>
            </tr>
        @empty
            @include('management.finance.insurance_shared._empty_row', ['colspan' => 10])
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">{{ $policies->links() }}</div>
</div>
