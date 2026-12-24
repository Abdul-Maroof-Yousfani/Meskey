<table class="table m-0">
    <thead>
        <tr>
            <th class="col-sm-1">S no.</th>
            <th class="col-sm-3">Insurance Company</th>
            <th class="col-sm-4">Expense Account</th>
            <th class="col-sm-1 text-right">Policies</th>
            <th class="col-sm-1">Status</th>
            <th class="col-sm-2">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($companies as $key => $row)
            <tr>
                <td>{{ $companies->firstItem() + $key }}</td>
                <td>{{ $row->name }}<br><small class="text-muted">{{ $row->unique_no }}</small></td>
                <td>
                    @if ($row->expenseAccount)
                        {{ $row->expenseAccount->name }}<br><small class="text-muted">{{ $row->expenseAccount->unique_no }}</small>
                    @else
                        <span class="badge badge-warning">Not set</span>
                    @endif
                </td>
                <td class="text-right">
                    {{ $row->insurance_policies_count }}
                    @if ($row->active_policies_count)
                        <br><small class="text-success">{{ $row->active_policies_count }} active</small>
                    @endif
                </td>
                <td>@include('management.finance.insurance_shared._status_badge', ['status' => $row->status])</td>
                <td class="text-nowrap">
                    @include('management.finance.insurance_shared._actions', [
                        'route' => 'insurance-company', 'id' => $row->id, 'title' => 'Insurance Company',
                        'editable' => !$row->active_policies_count,
                        'lockedTitle' => 'Has active policies, cannot be edited',
                    ])
                </td>
            </tr>
        @empty
            @include('management.finance.insurance_shared._empty_row', ['colspan' => 6])
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">{{ $companies->links() }}</div>
</div>
