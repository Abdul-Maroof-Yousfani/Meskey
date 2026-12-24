<table class="table m-0">
    <thead>
        <tr>
            <th class="col-sm-1">S no.</th>
            <th class="col-sm-3">Name</th>
            <th class="col-sm-4">Description</th>
            <th class="col-sm-1 text-right">Policies</th>
            <th class="col-sm-1">Status</th>
            <th class="col-sm-2">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($types as $key => $row)
            <tr>
                <td>{{ $types->firstItem() + $key }}</td>
                <td>{{ $row->name }}</td>
                <td>{{ $row->description ?: '-' }}</td>
                <td class="text-right">{{ $row->policies_count }}</td>
                <td>@include('management.finance.insurance_shared._status_badge', ['status' => $row->status])</td>
                <td class="text-nowrap">
                    @include('management.finance.insurance_shared._actions', ['route' => 'insurance-type', 'id' => $row->id, 'title' => 'Insurance Type'])
                </td>
            </tr>
        @empty
            @include('management.finance.insurance_shared._empty_row', ['colspan' => 6])
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">{{ $types->links() }}</div>
</div>
