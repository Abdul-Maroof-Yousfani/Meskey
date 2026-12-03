<table class="table m-0">
    <thead>
        <tr>
            <th>Date</th>
            <th>Production Voucher</th>
            <th>Produced Qty</th>
            <th>Power Supplies</th>
            <th>Total Cost</th>
            <th>User</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($powerBreakdowns as $row)
            <tr>
                <td>{{ $row->date ? $row->date->format('d M Y') : '-' }}</td>
                <td>{{ $row->productionVoucher->prod_no ?? 'N/A' }}</td>
                <td>{{ number_format($row->total_produced_qty, 2) }} kg</td>
                <td>
                    @forelse ($row->items as $item)
                        <span class="badge badge-light mr-1 mb-1">
                            {{ $item->power_supply_name }}: {{ number_format((float) $item->consumption_kwh, 2) }} Kwh
                        </span>
                    @empty
                        <small class="text-muted">-</small>
                    @endforelse
                </td>
                <td>{{ number_format((float) $row->items->sum('total_cost'), 2) }}</td>
                <td>{{ $row->createdBy->name ?? '-' }}</td>
                <td>
                    <a onclick="openModal(this,'{{ route('power-breakdown.edit', $row->id) }}','View Power Breakdown',true,'90%')"
                        class="info p-1 text-center mr-2 position-relative" title="View" style="cursor: pointer;">
                        <i class="ft-eye font-medium-3"></i>
                    </a>
                    <a onclick="openModal(this,'{{ route('power-breakdown.edit', $row->id) }}','Edit Power Breakdown',false,'90%')"
                        class="warning p-1 text-center mr-2 position-relative" title="Edit" style="cursor: pointer;">
                        <i class="ft-edit font-medium-3"></i>
                    </a>
                    <a onclick="deletemodal('{{ route('power-breakdown.destroy', $row->id) }}','{{ route('get.power-breakdown') }}')"
                        class="danger p-1 text-center mr-2 position-relative" title="Delete" style="cursor: pointer;">
                        <i class="ft-x font-medium-3"></i>
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center py-5 text-muted">No power breakdown found</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $powerBreakdowns->links() }}
    </div>
</div>
