<table class="table m-0">
    <thead>
        <tr>
            <th style="width: 25%;">Name</th>
            <th style="width: 35%;">Description</th>
            <th style="width: 10%;">Status</th>
            <th style="width: 15%;">Created</th>
            <th style="width: 10%;">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($powerSupplies as $row)
            <tr>
                <td>
                    <p class="m-0">{{ $row->name }}</p>
                    @if ($row->createdBy)
                        <small class="text-muted">By {{ $row->createdBy->name }}</small>
                    @endif
                </td>
                <td><small>{{ $row->description ?: 'N/A' }}</small></td>
                <td>
                    <label class="badge text-capitalize bg-light-{{ $row->status == 'inactive' ? 'danger' : 'success' }}">
                        {{ $row->status }}
                    </label>
                </td>
                <td>{!! dateFormatHtml($row->created_at) !!}</td>
                <td>
                    <a onclick="openModal(this,'{{ route('utility-report-variable.edit', $row->id) }}','Edit Utility Report Variable')"
                        class="info p-1 text-center mr-2 position-relative" title="Edit" style="cursor: pointer;">
                        <i class="ft-edit font-medium-3"></i>
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center py-5 text-muted">No utility report variable found</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $powerSupplies->links() }}
    </div>
</div>
