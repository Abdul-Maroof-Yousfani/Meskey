{{-- resources/views/management/procurement/store/sales_inquiry/getList.blade.php --}}

<div class="tk-table-wrap">
            <table class="table table-hover m-0">
                <thead class="bg-light">
                    <tr>
                        <th width="10%">Do No</th>
                        <th width="10%">So No</th>
                        <th width="16%">Customer</th>
                        <th width="8%">Sell By</th>
                        <th width="14%">Item Description</th>
                        <th width="8%" class="text-right">Qty</th>
                        <th width="8%" class="text-right">Rate</th>
                        <th width="10%" class="text-right">Amount</th>
                        <th width="10%">Delivery Date</th>
                        <th width="8%">Status</th>
                        <th width="6%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groupedDeliveryOrders as $group)
                        @php $isFirstRow = true; @endphp
                        @foreach($group['items'] as $itemRow)
                            <tr>
                                {{-- Inquiry No & Customer - Show only on first row --}}
                                @if($isFirstRow)
                                    <td rowspan="{{ $group['rowspan'] }}" class="align-middle text-center font-weight-bold" style="background-color: #e3f2fd;">
                                        <div class="p-2">
                                            #{{ $group['so_no'] }}
                                            @if(isset($group['sale_order']) && $group['sale_order']->is_auto_created_from_so)
                                                <span class="badge badge-primary" style="font-size: 0.7rem;">Dummy DO</span>
                                            @endif
                                            @if(isset($group['sale_order']) && $group['sale_order']->do_status === 'closed')
                                                <br><span class="badge badge-danger" style="font-size: 0.7rem; margin-top: 2px;">Closed</span>
                                            @endif
                                            <br>
                                            <small class="text-muted">
                                                {{ \Carbon\Carbon::parse($group['created_at'])->format('d M Y') }}
                                            </small>
                                        </div>
                                    </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle text-center font-weight-bold"
                            style="background-color: #fce4ec;">
                            <!-- <div class="p-2"> -->
                            {{ $group['sale_order']->salesOrder->reference_no ?? 'N/A' }}
                            <!-- </div> -->
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle" style="background-color: #e3f2fd;">
                            <strong>{{ get_customer_name($group["customer_id"]) }}</strong>

                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="align-middle">
                            {{ $group['sale_order']->salesOrder->parent_user->name ?? 'N/A' }}
                        </td>
                    @endif

                    {{-- Item Details --}}
                    <td class="align-middle" style="background-color: #f8fff8;">
                        <strong>{{ getItem($itemRow["item_data"]->item_id)?->name ?? 'N/A' }}</strong>
                        @if($itemRow['item_data']->description)
                            <br><small class="text-muted">{{ Str::limit($itemRow['item_data']->description, 60) }}</small>
                        @endif
                    </td>

                    @php
                        $doRefundStats = function_exists('get_delivery_order_refund_stats') ? get_delivery_order_refund_stats($group['id']) : null;
                            $doRefunds[$group['id']] = $doRefundStats; // used by the mobile card
                        $rowAdjQty = 0;
                        $rowNetQty = (float) $itemRow['item_data']->qty;
                        $rowAdjAmt = 0;
                        $rowNetAmt = (float) ($itemRow["item_data"]->rate * $itemRow["item_data"]->qty);
                        if (!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0) {
                            $itemQtyRatio = ($doRefundStats['total_qty'] ?? 0) > 0 ? ((float)$itemRow['item_data']->qty / (float)$doRefundStats['total_qty']) : 0;
                            $rowAdjQty = round(($doRefundStats['refunded_qty'] ?? 0) * $itemQtyRatio);
                            $rowNetQty = max(0, round((float)$itemRow['item_data']->qty - $rowAdjQty));

                            $itemValRatio = ($doRefundStats['total_value'] ?? 0) > 0 ? ($rowNetAmt / (float)$doRefundStats['total_value']) : 0;
                            $rowAdjAmt = round(($doRefundStats['refunded_amount'] ?? 0) * $itemValRatio);
                            $rowNetAmt = max(0, round($rowNetAmt - $rowAdjAmt));
                        }
                    @endphp
                    <td class="text-right align-middle">
                        {{ round($itemRow['item_data']->qty) }}
                        <small class="text-muted">{{ $itemRow['item']->unitOfMeasure->name ?? '' }}</small>
                        @if(!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0)
                            <br>
                            <span class="badge badge-success" style="font-size: 0.72rem;" title="Adjusted: -{{ $rowAdjQty }} {{ $itemRow['item']->unitOfMeasure->name ?? 'KG' }}">
                                Net: {{ $rowNetQty }}
                            </span>
                        @endif
                    </td>

                    <td class="text-right align-middle">
                        {{ number_format($itemRow['item_data']->rate, 2) }}/KG
                        {{-- {{ number_format($itemRow['item_data']->rate_per_mond, 2) }}<span class="text-muted">/Mond</span>
                        --}}
                    </td>

                    <td class="text-right align-middle">
                        {{ number_format($itemRow["item_data"]->rate * $itemRow["item_data"]->qty, 0) }}
                        @if(!empty($doRefundStats) && ($doRefundStats['refunded_amount'] ?? 0) > 0)
                            <br>
                            <span class="badge badge-info" style="font-size: 0.72rem; font-weight: 600;" title="Adjusted/Refunded: -Rs. {{ number_format($rowAdjAmt) }}">
                                Net: Rs. {{ number_format($rowNetAmt) }}
                            </span>
                        @endif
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
                                $status = $group['status'];
                                $badge = match (strtolower($status)) {
                                    'approved' => 'badge-success',
                                    'rejected' => 'badge-danger',
                                    'reverted' => 'badge-secondary',
                                    default => 'badge-warning',
                                };
                            @endphp
                            <span class="badge {{ $badge }} ">
                                {{ ucwords($status) }}
                            </span>
                        </td>

                        <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                            <div class="btn-group" role="group">
                                @canAccess('sales-delivery-order-list')
                                <a class="btn btn-sm btn-info"
                                    onclick="openModal(this,'{{ route('sales.get.delivery-order.view', ['id' => $group['id']]) }}','View Delivery Order', false, '90%')"
                                    title="View" style="margin-right: 10px;">
                                    <i class="ft-eye"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-info"
                                    onclick="openModal(this,'{{ route('sales.delivery-order.audit-logs', ['id' => $group['id']]) }}','Audit Logs: Delivery Order #{{ $group['sale_order']->reference_no }}', false, '55%')"
                                    title="Audit Logs" style="margin-right: 10px; background-color: #17a2b8; border-color: #17a2b8; color: #fff;">
                                    <i class="fa fa-history"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-secondary"
                                    onclick="openModal(this,'{{ route('sales.delivery-order.stats', ['id' => $group['id']]) }}','Delivery Order Stats - DO #{{ $group['sale_order']->reference_no }}', false, '80%')"
                                    title="DO Stats" style="margin-right: 10px;">
                                    <i class="ft-bar-chart-2"></i>
                                </button>
                                @endcanAccess
                                @canAccess('sales-delivery-order-create')
                                @if(auth()->user()->id == $group['created_by_id'] || auth()->user()->user_type === 'super-admin' || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('admin'))
                                    @if(isset($group['sale_order']) && $group['sale_order']->do_status !== 'closed')
                                        @if(!$group['sale_order']->is_auto_created_from_so)
                                            <button
                                                onclick="openModal(this,'{{ route('sales.delivery-order.edit', ['delivery_order' => $group['id']]) }}','Edit Delivery Order', false, '90%')"
                                                class="btn btn-sm btn-warning" title="Edit" style="margin-right: 10px;">
                                                <i class="ft-edit"></i>
                                            </button>
                                        @endif

                                        @if($group['status'] === 'pending' || $group['status'] === 'reverted')
                                        <button
                                            onclick="deletemodal('{{ route('sales.delivery-order.destroy', ['delivery_order' => $group['id']]) }}', '{{ route('sales.get.delivery-order.list') }}')"
                                            type="button" onclick="confirmDelete(this.closest('form'))" class="btn btn-sm btn-danger"
                                            title="Delete">
                                            <i class="ft-trash-2"></i>
                                        </button>
                                        @endif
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
                <td colspan="11" class="text-center py-5">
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
                        <p class="text-muted mt-3">No Delivery Order found</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

{{-- MOBILE: cards (mobile-ui.css section 6 + 23), desktop: table above --}}
<div class="tkc-list">
    @forelse ($groupedDeliveryOrders as $groupCard)
        @include('management.sales.delivery-order.partials.mobile-card', ['group' => $groupCard, 'refund' => $doRefunds[$groupCard['id']] ?? null])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No Delivery Order found</div>
    @endforelse
</div>


<!-- Pagination -->
<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $DeliveryOrders->links() }}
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