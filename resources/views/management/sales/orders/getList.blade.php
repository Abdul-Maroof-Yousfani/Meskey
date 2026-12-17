{{-- resources/views/management/procurement/store/sales_inquiry/getList.blade.php --}}

<div class="tk-table-wrap">
<table class="table table-hover m-0">
    <thead class="bg-light">
        <tr>
            <th width="8%">So No</th>
            <th width="8%">Sale Inquiry No</th>
            <th width="12%">Customer</th>
            <th width="8%">Sell By</th>
            <th width="12%">Location</th>
            <th width="15%">Item Description</th>
            <th width="8%" class="text-right">Min Qty</th>
            <th width="8%" class="text-right">Max Qty</th>

            <th width="8%" class="text-right">Rate (kg)</th>
            <th width="8%" class="text-right">Rate (mond)</th>
            <th width="8%" class="text-right">Amount</th>
            <th width="8%">Delivery Date</th>
            <th width="8%">Status</th>
            <th width="7%">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse($groupedSalesOrders as $group)
            @php $isFirstRow = true; @endphp
            @foreach($group['items'] as $itemRow)
                <tr>
                    {{-- Inquiry No & Customer - Show only on first row --}}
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

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle text-center font-weight-bold">
                            {{ $group["inquiry_no"] }}
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle" style="background-color: #e3f2fd;">
                            <strong>{{ get_customer_name($group["customer_id"]) }}</strong>

                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle">
                            {{ $group['sale_order']->parent_user->name ?? 'N/A' }}
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle">
                            {{ $group['sale_order']->locations->pluck('companyLocation.name')->implode(', ') }}
                        </td>
                    @endif


                    {{-- Item Details --}}
                    <td class="align-middle" style="background-color: #f8fff8;">
                        <strong>{{ $itemRow['item']->name ?? 'N/A' }}</strong>
                        @if($itemRow['item_data']->description ?? null)
                            <br><small class="text-muted">{{ Str::limit($itemRow['item_data']->description, 60) }}</small>
                        @endif
                    </td>



                    <td class="text-right align-middle">
                        {{ round($itemRow['item_data']->minimum_qty ?? 0) }}
                        <small class="text-muted">{{ $itemRow['item']->unitOfMeasure->name ?? '' }}</small>
                    </td>
                    <td class="text-right align-middle">
                        {{ round($itemRow['item_data']->qty ?? 0) }}
                        <small class="text-muted">{{ $itemRow['item']->unitOfMeasure->name ?? '' }}</small>
                    </td>
                    <td class="text-right align-middle">
                        {{ number_format($itemRow['item_data']->rate, 2) }}
                    </td>

                    <td class="text-right align-middle">
                        {{ number_format($itemRow['item_data']->rate_per_mond, 2) }}
                    </td>

                    <td class="text-right align-middle">
                        {{ round($itemRow["item_data"]->rate * $itemRow["item_data"]->qty) }}
                    </td>

                    {{-- Date & Status - Show only on first row --}}
                    @if($isFirstRow)
                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            {{ \Carbon\Carbon::parse($group['delivery_date'])->format('d M Y') }}
                            <br>
                            <small class="text-muted">{{ \Carbon\Carbon::parse($group['created_at'])->format('h:i A') }}</small>
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            @php
                                $status = strtolower($group['status'] ?? 'pending');
                                $stage = strtolower($group['so_approval_stage'] ?? 'stage_1_pending');
                            @endphp

                            @if($status === 'approved')
                                <span class="badge badge-success px-3 py-2">
                                    Approved
                                </span>
                            @elseif($status === 'rejected' || $stage === 'rejected')
                                <span class="badge badge-danger px-3 py-2">
                                    Rejected
                                </span>
                            @elseif($status === 'reverted' || $stage === 'reverted')
                                <span class="badge badge-secondary px-3 py-2" style="background-color: #6c757d;">
                                    Reverted
                                </span>
                            @elseif($stage === 'headoffice_pending')
                                <span class="badge badge-info px-3 py-2" style="background-color: #17a2b8;" title="Stage 1 Approved - Awaiting Head Office Final Approval">
                                    Pending HO
                                </span>
                            @else
                                <span class="badge badge-warning px-3 py-2" title="Awaiting Stage 1 (Branch / Parent) Approval">
                                    Pending (Stage 1)
                                </span>
                            @endif
                            @if($group['is_closed'] ?? false)
                                <div class="mt-1">
                                    <span class="badge badge-danger px-2 py-1" title="{{ ucfirst(str_replace('-', ' ', $group['contract_status'] ?? 'closed')) }}">
                                        <i class="ft-slash"></i> Closed
                                    </span>
                                </div>
                            @endif
                            @if($group['has_pending_amendment'] ?? false)
                                <div class="mt-1">
                                    <span class="badge badge-info px-2 py-1" title="Delivery Date Amendment Pending: {{ $group['pending_amendment']['delivery_date'] ?? '' }}">
                                        <i class="ft-clock"></i> Date Amendment
                                    </span>
                                </div>
                            @endif
                            @if($group['is_bardana'] ?? false)
                                <div class="mt-1">
                                    <span class="badge badge-warning text-white px-2 py-1 font-weight-bold" style="background-color: #f39c12; color: #ffffff !important;" title="Bardana Order">
                                        Bardana
                                    </span>
                                </div>
                            @endif
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            <div class="btn-group" role="group">

                                @if(canAccess('sale-order-list') || (auth()->check() && (auth()->user()->can('sale-order-list'))))
                                <a class="btn btn-sm btn-info"
                                    onclick="openModal(this,'{{ route('sales.sale-order.view', ['id' => $group['id']]) }}','View Sales Order', false, '90%')"
                                    title="View" style="margin-right: 10px;">
                                    <i class="ft-eye"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-info"
                                    onclick="openModal(this,'{{ route('sales.sale-order.audit-logs', ['id' => $group['id']]) }}','Audit Logs: Sales Order #{{ $group['so_no'] }}', false, '55%')"
                                    title="Audit Logs" style="margin-right: 10px; background-color: #17a2b8; border-color: #17a2b8; color: #fff;">
                                    <i class="fa fa-history"></i>
                                </button>
                                @endif
                                @canAccess('sale-order-list')
                                <button type="button" class="btn btn-sm btn-secondary"
                                    onclick="openModal(this,'{{ route('sales.sale-order.do-stats', ['id' => $group['id']]) }}','Delivery Order Stats - SO #{{ $group['so_no'] }}', false, '80%')"
                                    title="DO Stats" style="margin-right: 10px;">
                                    <i class="ft-bar-chart-2"></i>
                                </button>
                                @endcanAccess
                                @php
                                    $isLockedPendingHO = ($stage === 'headoffice_pending');
                                @endphp
                                @if(canAccess('sale-order-create') || (auth()->check() && auth()->user()->can('sale-order-create')))
                                    @if(!$isLockedPendingHO)
                                        <button
                                            onclick="openModal(this,'{{ route('sales.sale-order.edit', ['sale_order' => $group['id']]) }}','Edit Sale Order',false, '90%')"
                                            class="btn btn-sm btn-warning" title="Edit" style="margin-right: 10px;">
                                            <i class="ft-edit"></i>
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-secondary"
                                            onclick="openModal(this,'{{ route('sales.sale-order.edit', ['sale_order' => $group['id']]) }}','Edit Sale Order',false, '90%')"
                                            title="Stage 1 Approved. Locked pending Head Office approval." style="margin-right: 10px; opacity: 0.7;">
                                            <i class="ft-lock"></i>
                                        </button>
                                    @endif
                                    @if(($status === 'pending' && $stage === 'stage_1_pending') || $status === 'reverted' || $stage === 'reverted')
                                        <button
                                            onclick="deletemodal('{{ route('sales.sale-order.destroy', ['sale_order' => $group['id']]) }}', '{{ route('sales.get.sales-order.list') }}')"
                                            type="button" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="ft-trash-2"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
                @php $isFirstRow = false @endphp
            @endforeach
        @empty
            <tr>
                <td colspan="14" class="text-center py-5">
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
                        <p class="text-muted mt-3">No Sale Order found</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

{{-- MOBILE: cards (mobile-ui.css section 6 + 23), desktop: table above --}}
<div class="tkc-list">
    @forelse ($groupedSalesOrders as $groupCard)
        @include('management.sales.orders.partials.mobile-card', ['group' => $groupCard])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No Sale Order found</div>
    @endforelse
</div>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $SalesOrders->links() }}
    </div>
</div>