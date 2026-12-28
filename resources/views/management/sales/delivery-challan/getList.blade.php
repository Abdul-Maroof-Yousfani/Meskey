{{-- resources/views/management/procurement/store/sales_inquiry/getList.blade.php --}}

<div class="tk-table-wrap">
<table class="table table-hover m-0">
    <thead class="bg-light">
        <tr>
            <th width="10%">Do No</th>
            <th width="13%">Customer</th>
            <th width="11%">Factory</th>
            <th width="18%">Item Description</th>
            <th width="9%" class="text-right">Qty</th>
            <th width="10%">Truck No</th>
            <!-- <th width="10%" class="text-right">Rate</th> -->
            <!-- <th width="10%" class="text-right">Amount</th> -->
            <th width="9%" class="text-center">Date</th>
            <th width="8%">Status</th>
            <th width="12%">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse($groupedDeliveryChallans as $group)
            @php $isFirstRow = true; @endphp
            @foreach($group['items'] as $itemRow)
                <tr>
                    {{-- Inquiry No & Customer & Factory - Show only on first row --}}
                    @if($isFirstRow)
                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle text-center font-weight-bold"
                            style="background-color: #e3f2fd;">
                            <div class="p-2">
                                #{{ $group['so_no'] }}
                                <br>
                                <small class="text-muted">
                                    {{ \Carbon\Carbon::parse($group['created_at'])->format('d M Y') }}
                                </small>
                            </div>
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle" style="background-color: #e3f2fd;">
                            <strong>{{ get_customer_name($group["customer_id"]) }}</strong>

                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle">
                            {{ $group['factory_name'] ?? 'N/A' }}
                        </td>
                    @endif

                    <td class="align-middle" style="background-color: #f8fff8;">
                        <strong>{{ getItem($itemRow["item_data"]->item_id)?->name ?? 'N/A' }}</strong>
                        @if($itemRow['item_data']->description)
                            <br><small class="text-muted">{{ Str::limit($itemRow['item_data']->description, 60) }}</small>
                        @endif
                    </td>

                    <td class="text-right align-middle">
                        {{ round($itemRow['item_data']->qty) }}
                        <small class="text-muted">{{ $itemRow['item']->unitOfMeasure->name ?? '' }}</small>
                    </td>

                    <td class="align-middle">
                        @if(!empty($itemRow['item_data']->truck_no))
                            <span class="badge badge-light border font-weight-bold" style="font-size: 0.85em; letter-spacing: 0.5px;">
                                {{ $itemRow['item_data']->truck_no }}
                            </span>
                        @else
                            <span class="text-muted">--</span>
                        @endif
                    </td>

                    <!-- <td class="text-right align-middle">
                                        {{ number_format($itemRow['item_data']->rate, 2) }}
                                    </td>

                                    <td class="text-right align-middle">
                                        {{ round($itemRow["item_data"]->rate * $itemRow["item_data"]->qty) }}
                                    </td> -->

                    {{-- Date & Status - Show only on first row --}}
                    @if($isFirstRow)
                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            {{ $group['delivery_date'] ? \Carbon\Carbon::parse($group['delivery_date'])->format('d M Y') : '-' }}
                            <br>
                            <small class="text-muted">{{ \Carbon\Carbon::parse($group['created_at'])->format('h:i A') }}</small>
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            @php
                                $status = strtolower($group['status'] ?? 'pending');
                                $stage = $group['pending_stage'] ?? null;
                            @endphp

                            @if($status === 'approved')
                                <span class="badge badge-success px-3 py-2">
                                    Approved
                                </span>
                            @elseif($status === 'rejected')
                                <span class="badge badge-danger px-3 py-2">
                                    Rejected
                                </span>
                            @elseif($status === 'reverted')
                                <span class="badge badge-secondary px-3 py-2" style="background-color: #6c757d;">
                                    Reverted
                                </span>
                            @elseif($stage && $stage > 1)
                                <span class="badge badge-info px-3 py-2" style="background-color: #17a2b8;" title="Stage {{ $stage - 1 }} Approved - Awaiting Stage {{ $stage }} Approval">
                                    Pending Stage {{ $stage }}
                                </span>
                            @elseif($stage == 1)
                                <span class="badge badge-warning px-3 py-2" title="Awaiting Stage 1 Approval">
                                    Pending Stage 1
                                </span>
                            @else
                                <span class="badge badge-warning px-3 py-2">
                                    Pending
                                </span>
                            @endif
                            @if($group['is_bardana'] ?? false)
                                <div class="mt-1">
                                    <span class="badge badge-warning text-white px-2 py-1 font-weight-bold" style="background-color: #f39c12; color: #ffffff !important;" title="Bardana Deduction Applied">
                                        Bardana
                                    </span>
                                </div>
                            @endif
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            <div class="btn-group" role="group">

                                @canAccess('sales-delivery-challan-list')
                                <a class="btn btn-sm btn-info"
                                    onclick="openModal(this,'{{ route('sales.get.delivery-challan.view', ['delivery_challan' => $group['id']]) }}','View Delivery Challan', false, '60%')"
                                    title="View" style="margin-right: 10px;">
                                    <i class="ft-eye"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-info"
                                    onclick="openModal(this,'{{ route('sales.delivery-challan.audit-logs', ['id' => $group['id']]) }}','Audit Logs: Delivery Challan #{{ $group['so_no'] }}', false, '55%')"
                                    title="Audit Logs" style="margin-right: 10px; background-color: #17a2b8; border-color: #17a2b8; color: #fff;">
                                    <i class="fa fa-history"></i>
                                </button>

                                {{-- Gate Out Pass (3 copies) and Loading Slip print separately --}}
                                @if(strtolower($group['status']) === 'approved' && collect($group['items'])->pluck('accepted_qc_id')->filter()->isNotEmpty())
                                    <a href="{{ route('sales.delivery-challan.gate-pass', [$group['id'], 'only' => 'gate-pass']) }}" target="_blank"
                                        class="btn btn-sm btn-success" title="Gate Out Pass" style="margin-right: 10px;">
                                        <i class="ft-printer"></i>
                                    </a>
                                    <a href="{{ route('sales.delivery-challan.gate-pass', [$group['id'], 'only' => 'loading-slip']) }}" target="_blank"
                                        class="btn btn-sm btn-primary" title="Loading Slip" style="margin-right: 10px;">
                                        <i class="ft-file-text"></i>
                                    </a>
                                @endif
                                @endcanAccess

                                @canAccess('sales-delivery-challan-create')
                                @if(auth()->user()->id == $group['created_by_id'] || auth()->user()->user_type === 'super-admin' || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('admin'))
                                    @if($group['status'] === 'pending' || $group['status'] === 'reverted')

                                        <button
                                            onclick="openModal(this,'{{ route('sales.delivery-challan.edit', ['delivery_challan' => $group['id']]) }}','Edit Delivery Challan', false, '60%')"
                                            class="btn btn-sm btn-warning" title="Edit" style="margin-right: 10px;">
                                            <i class="ft-edit"></i>
                                        </button>


                                        <button
                                            onclick="deletemodal('{{ route('sales.delivery-challan.destroy', ['delivery_challan' => $group['id']]) }}', '{{ route('sales.get.delivery-challan.list') }}')"
                                            type="button" onclick="confirmDelete(this.closest('form'))" class="btn btn-sm btn-danger"
                                            title="Delete">
                                            <i class="ft-trash-2"></i>
                                        </button>
                                    @endif
                                @endif
                                @endcanAccess
                            </div>
                        </td>
                    @endif
                </tr>
                @php $isFirstRow = false @endphp
            @endforeach
        @empty
            <tr>
                <td colspan="9" class="text-center py-5">
                    <div class="my-5">
                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse>
                                <g fill-rule="nonzero" stroke="#d9d9d9">
                                    <path
                                        d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z">
                                    </path>
                                    <path
                                        d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z"
                                        fill="#fafafa"></path>
                                </g>
                            </g>
                        </svg>
                        <p class="text-muted mt-3">No Delivery Challan found</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

{{-- MOBILE: cards (mobile-ui.css section 6 + 23), desktop: table above --}}
<div class="tkc-list">
    @forelse ($groupedDeliveryChallans as $groupCard)
        @include('management.sales.delivery-challan.partials.mobile-card', ['group' => $groupCard])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No Delivery Challan found</div>
    @endforelse
</div>


<!-- Pagination -->
<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $DeliveryChallans->links() }}
    </div>
</div>

<script>
    function confirmDelete(form) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This inquiry will be deleted permanently!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    }
</script>