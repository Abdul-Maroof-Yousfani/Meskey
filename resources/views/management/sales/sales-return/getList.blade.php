{{-- resources/views/management/procurement/store/sales_inquiry/getList.blade.php --}}

<div class="tk-table-wrap">
            <table class="table table-hover m-0">
                <thead class="bg-light">
                    <tr>
                        <th width="12%">So No</th>
                        <th width="18%">Customer</th>
                        <th width="25%">Item Description</th>
                        <th width="10%" class="text-right">Qty</th>
                        <th width="10%" class="text-right">Rate</th>
                        <th width="10%" class="text-right">Amount</th>
                        <th width="8%">Status</th>
                        <th width="7%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groupedSalesReturns as $group)
                        @php $isFirstRow = true; @endphp
                        @foreach($group['items'] as $itemRow)
                            <tr>
                                {{-- Inquiry No & Customer - Show only on first row --}}
                                @if($isFirstRow)
                                    <td rowspan="{{ $group['rowspan'] }}" class="align-middle text-center font-weight-bold" style="background-color: #e3f2fd;">
                                        <div class="p-2">
                                            #{{ $group['sr_no'] }}
                                            <br>
                                            <small class="text-muted">
                                                {{ \Carbon\Carbon::parse($group['created_at'])->format('d M Y') }}
                                            </small>
                                        </div>
                                    </td>


                                    <td rowspan="{{ $group['rowspan'] }}" class="align-middle" style="background-color: #e3f2fd;">
                                        <strong>{{ get_customer_name($group["customer_id"]) }}</strong>
                                        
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
                                    {{ number_format($itemRow['item_data']->quantity ?? 0, 2) }}
                                    <small class="text-muted">{{ $itemRow['item']->unitOfMeasure->name ?? '' }}</small>
                                </td>

                                <td class="text-right align-middle">
                                    {{ isset($itemRow['item_data']) ? number_format($itemRow['item_data']->rate, 2) : ''}}
                                </td>

                                <td class="text-right align-middle">
                                    {{ isset($itemRow["item_data"]) ? number_format(($itemRow["item_data"]->net_amount > 0 ? $itemRow["item_data"]->net_amount : $itemRow["item_data"]->amount), 2) : '' }}
                                </td>

                                {{-- Date & Status - Show only on first row --}}
                                @if($isFirstRow)
                                    
                                    <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                                        @php
                                            $status = $group['status'];
                                            $badge = match(strtolower($status)) {
                                                'approved' => 'badge-success',
                                                'rejected' => 'badge-danger',
                                                'pending'  => 'badge-warning',
                                                default    => 'badge-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }} px-3 py-2">
                                            {{ ucfirst($status) }}
                                        </span>
                                    </td>

                                    <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                                        <div class="btn-group" role="group">
                                            @canAccess('sales-return-list')
                                            <a 
                                               class="btn btn-sm btn-info" onclick="openModal(this,'{{ route('sales.sales-return.view', ['id' => $group['id']]) }}','View Sale Return', false, '100%')" title="View" style="margin-right: 10px;">
                                                <i class="ft-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm"
                                                onclick="openModal(this,'{{ route('sales.sales-return.audit-logs', ['id' => $group['id']]) }}','Audit Logs: Sales Return #{{ $group['sr_no'] }}', false, '55%')"
                                                title="Audit Logs" style="margin-right: 10px; background-color: #17a2b8; border-color: #17a2b8; color: #fff;">
                                                <i class="fa fa-history"></i>
                                            </button>
                                            @endcanAccess
                                            @canAccess('sales-return-create')
                                            @if(auth()->user()->id == $group['created_by_id'])
                                                @if($group['status'] === 'pending' || $group['status'] === 'reverted')
                                                <button 
                                                    onclick="openModal(this,'{{ route('sales.sales-return.edit', ['sales_return' => $group['id']]) }}','Edit Sale Return', false, '100%')"
                                                    class="btn btn-sm btn-warning" title="Edit" style="margin-right: 10px;">
                                                    <i class="ft-edit"></i>
                                                </button>

                                                
                                            <button onclick="deletemodal('{{ route('sales.sales-return.destroy', ['sales_return' => $group['id']]) }}', '{{ route('sales.get.sales-return.list') }}')" type="button"
                                                    class="btn btn-sm btn-danger" title="Delete">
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
                            <td colspan="10" class="text-center py-5">
                                <div class="my-5">
                                    <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                                        <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                            <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse>
                                            <g fill-rule="nonzero" stroke="#d9d9d9">
                                                <path d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z"></path>
                                                <path d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z" fill="#fafafa"></path>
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
    @forelse ($groupedSalesReturns as $groupCard)
        @include('management.sales.sales-return.partials.mobile-card', ['group' => $groupCard])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No Sales Return found</div>
    @endforelse
</div>
   
<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $SaleReturns->links() }}
    </div>
</div>