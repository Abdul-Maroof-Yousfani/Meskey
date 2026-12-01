@if($FirstWeighbridges->count() > 0)
<div class="tk-table-wrap">
    <table class="table table-striped">
        <thead>
            <tr>
                <th class="col-sm-1">Ticket No.</th>
                <th class="col-sm-1">Truck No.</th>
                <th class="col-sm-2">Customer</th>
                <th class="col-sm-2">Commodity</th>
                <th class="col-sm-1">Weight</th>
                <th class="col-sm-2">Created</th>
                <th class="col-sm-1">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($FirstWeighbridges as $firstWeighbridge)
                @php
                    $loadingProgramItem = $firstWeighbridge->loadingProgramItem;
                    $deliveryOrder = $loadingProgramItem?->deliveryOrders?->first();
                    $saleOrder = $loadingProgramItem?->saleOrders?->first();
                @endphp
                <tr>
                    <td>
                        {{ $loadingProgramItem?->transaction_number ?? 'N/A' }}
                    </td>
                    <td>
                        {{ $loadingProgramItem?->truck_number ?? 'N/A' }}
                    </td>
                    <td>
                        {{ $deliveryOrder?->customer?->name ?? $saleOrder?->customer?->name ?? 'N/A' }}
                    </td>
                    <td>
                        {{ $deliveryOrder?->delivery_order_data?->first()?->item?->name ?? $saleOrder?->sales_order_data?->first()?->item?->name ?? 'N/A' }}
                    </td>
                    <td>
                        {{ $firstWeighbridge->first_weight ?? 'N/A' }}
                    </td>
                    <td>
                        {{ $firstWeighbridge->created_at->format('d-m-Y H:i') }}
                    </td>
                    <td>
                        @canAccess('sales-first-weighbridge')
                        <a onclick="openModal(this,'{{ route('sales.first-weighbridge.edit', $firstWeighbridge->id) }}','View First Weighbridge', true)"
                            class="info p-1 text-center mr-2 position-relative">
                            <i class="ft-eye font-medium-3"></i>
                        </a>
                        @endcanAccess
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- MOBILE: cards (mobile-ui.css section 6 + 23), desktop: table above --}}
<div class="tkc-list">
    @forelse ($FirstWeighbridges as $rowCard)
        @include('management.sales.first-weighbridge.partials.mobile-card', ['row' => $rowCard])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No First Weighbridges found</div>
    @endforelse
</div>

    <!-- Pagination -->
    <div class="row d-flex" id="paginationLinks">
        <div class="col-md-12 text-right">
            {{ $FirstWeighbridges->links() }}
        </div>
    </div>
@else
    <div class="text-center py-5">
        <h5 class="text-muted">No First Weighbridges found</h5>
    </div>
@endif