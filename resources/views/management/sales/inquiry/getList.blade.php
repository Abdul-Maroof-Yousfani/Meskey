{{-- resources/views/management/procurement/store/sales_inquiry/getList.blade.php --}}

<div class="tk-table-wrap">
<table class="table table-hover m-0">
    <thead class="bg-light">
        <tr>
            <th width="12%">Inquiry No</th>
            <th width="18%">Customer</th>
            <th width="25%">Item Description</th>
            <th width="10%" class="text-right">Qty</th>
            <th width="10%" class="text-right">Rate</th>
            <th width="10%">Date</th>
            <th width="8%">Status</th>
            <th width="7%">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse($groupedInquiries as $group)
            @php $isFirstRow = true; @endphp
            @if (count($group['items']) > 0)
                @foreach ($group['items'] as $itemRow)
                    <tr>
                        {{-- Inquiry No & Customer - Show only on first row --}}
                        @if ($isFirstRow)
                            <td rowspan="{{ $group['rowspan'] }}" class="align-middle text-center font-weight-bold"
                                style="background-color: #e3f2fd;">
                                <div class="p-2">
                                    #{{ $group['inquiry_no'] }}
                                    @if(isset($group['pre_sale_inspection']) && $group['pre_sale_inspection'])
                                        <br>
                                        <span class="badge badge-info mt-1" style="font-size: 10px;" title="Pre Sale Dekh: {{ $group['pre_sale_inspection']->inspection_no }}">
                                            <i class="ft-search"></i> #{{ $group['pre_sale_inspection']->inspection_no }}
                                        </span>
                                    @endif
                                    <br>
                                    <small class="text-muted">
                                        {{ \Carbon\Carbon::parse($group['created_at'])->format('d M Y') }}
                                    </small>
                                </div>
                            </td>

                            <td rowspan="{{ $group['rowspan'] }}" class="align-middle" style="background-color: #e3f2fd;">
                                <strong>{{ $group['customer'] ? get_customer_name($group['customer']) : 'N/A' }}</strong>
                                <br>
                                <small class="text-muted">
                                    {{ $group['contact_person'] }}<br>
                                    <em>{{ ucfirst($group['contract_type']) }}</em>
                                </small>
                            </td>
                        @endif

                        {{-- Item Details --}}
                        <td class="align-middle" style="background-color: #f8fff8;">
                            <strong>{{ $itemRow['item']->name ?? 'N/A' }}</strong>
                            @if ($itemRow['item_data']->description)
                                <br><small class="text-muted">{{ Str::limit($itemRow['item_data']->description, 60) }}</small>
                            @endif
                        </td>

                        <td class="text-right align-middle">
                            {{ round($itemRow['item_data']->qty) }}
                            <small class="text-muted">{{ $itemRow['item']->unitOfMeasure->name ?? '' }}</small>
                        </td>

                        <td class="text-right align-middle">
                            {{ number_format($itemRow['item_data']->rate, 2) }}<span class="text-muted">/kg</span>
                            <br>
                            {{ number_format($itemRow['item_data']->rate_per_mond, 2) }}<span class="text-muted">/mond</span>
                        </td>

                        {{-- Date & Status - Show only on first row --}}
                        @if ($isFirstRow)
                            <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                                {{ \Carbon\Carbon::parse($group['date'])->format('d M Y') }}
                                <br>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($group['created_at'])->format('h:i A') }}</small>
                            </td>

                            <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                                @php
                                    $status = strtolower($group['status'] ?? 'pending');
                                    $stage = strtolower($group['si_approval_stage'] ?? 'stage_1_pending');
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
                            </td>

                            <td rowspan="{{ $group['rowspan'] }}" class="text-center align-middle">
                                @php
                                    $canEdit = (auth()->user()->id == $group['created_by_id']) 
                                        || (auth()->user()->user_type == 'admin') 
                                        || (method_exists(auth()->user(), 'hasAnyRole') && auth()->user()->hasAnyRole(['Admin', 'Super Admin', 'admin', 'super-admin']));
                                    $isLockedPendingHO = ($stage === 'headoffice_pending');
                                @endphp
                                <div class="btn-group" role="group">
                                    @canAccess('sales-inquiry-list')
                                    <a class="btn btn-sm btn-info"
                                        onclick="openModal(this,'{{ route('sales.sales-inquiry.view', ['sales_inquiry' => $group['id']]) }}','View Sales Inquiry', false, '90%')"
                                        title="View" style="margin-right: 10px;">
                                        <i class="ft-eye"></i>
                                    </a>
                                    @endcanAccess

                                    @canAccess('sales-inquiry-create')
                                    @if ($canEdit && !$isLockedPendingHO && $status !== 'approved' && $status !== 'rejected')
                                        <button
                                            onclick="openModal(this,'{{ route('sales.sales-inquiry.edit', ['sales_inquiry' => $group['id']]) }}','Edit Sales Inquiry', false, '90%')"
                                            class="btn btn-sm btn-warning" title="Edit" style="margin-right: 10px;">
                                            <i class="ft-edit"></i>
                                        </button>
                                    @elseif ($canEdit && $isLockedPendingHO)
                                        <button type="button" class="btn btn-sm btn-secondary"
                                            onclick="openModal(this,'{{ route('sales.sales-inquiry.edit', ['sales_inquiry' => $group['id']]) }}','Edit Sales Inquiry', false, '90%')"
                                            title="Stage 1 Approved. Locked pending Head Office approval." style="margin-right: 10px; opacity: 0.7;">
                                            <i class="ft-lock"></i>
                                        </button>
                                    @endif

                                    @if (auth()->user()->id == $group['created_by_id'])
                                        @if (($status === 'pending' && $stage === 'stage_1_pending') || $status === 'reverted' || $stage === 'reverted')
                                            <button
                                                onclick="deletemodal('{{ route('sales.sales-inquiry.destroy', ['sales_inquiry' => $group['id']]) }}', '{{ route('sales.get.sales-inquiry.list') }}')"
                                                type="button" class="btn btn-sm btn-danger" title="Delete">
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
            @else
                {{-- No items, show single row --}}
                <tr>
                    <td class="align-middle text-center font-weight-bold" style="background-color: #e3f2fd;">
                        <div class="p-2">
                            #{{ $group['inquiry_no'] }}
                            <br>
                            <small class="text-muted">
                                {{ \Carbon\Carbon::parse($group['created_at'])->format('d M Y') }}
                            </small>
                        </div>
                    </td>

                    <td class="align-middle" style="background-color: #e3f2fd;">
                        <strong>{{ get_customer_name($group['customer']) }}</strong>
                        <br>
                        <small class="text-muted">
                            {{ $group['contact_person'] }}<br>
                            <em>{{ ucfirst($group['contract_type']) }}</em>
                        </small>
                    </td>

                    <td class="align-middle text-center text-muted" colspan="3">
                        <em>No items</em>
                    </td>

                    <td class="text-center align-middle">
                        {{ \Carbon\Carbon::parse($group['date'])->format('d M Y') }}
                        <br>
                        <small class="text-muted">{{ \Carbon\Carbon::parse($group['created_at'])->format('h:i A') }}</small>
                    </td>

                    <td class="text-center align-middle">
                        @php
                            $status = strtolower($group['status'] ?? 'pending');
                            $stage = strtolower($group['si_approval_stage'] ?? 'stage_1_pending');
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
                    </td>

                    <td class="text-center align-middle">
                        @php
                            $canEdit = (auth()->user()->id == $group['created_by_id']) 
                                || (auth()->user()->user_type == 'admin') 
                                || (method_exists(auth()->user(), 'hasAnyRole') && auth()->user()->hasAnyRole(['Admin', 'Super Admin', 'admin', 'super-admin']));
                            $isLockedPendingHO = ($stage === 'headoffice_pending');
                        @endphp
                        <div class="btn-group" role="group">
                            @canAccess('sales-inquiry-list')
                            <a class="btn btn-sm btn-info"
                                onclick="openModal(this,'{{ route('sales.sales-inquiry.view', ['sales_inquiry' => $group['id']]) }}','View Sales Inquiry', false, '90%')"
                                title="View" style="margin-right: 10px;">
                                <i class="ft-eye"></i>
                            </a>
                            @endcanAccess

                            @canAccess('sales-inquiry-create')
                            @if ($canEdit && !$isLockedPendingHO && $status !== 'approved' && $status !== 'rejected')
                                <button
                                    onclick="openModal(this,'{{ route('sales.sales-inquiry.edit', ['sales_inquiry' => $group['id']]) }}','Edit Sales Inquiry', false, '90%')"
                                    class="btn btn-sm btn-warning" title="Edit" style="margin-right: 10px;">
                                    <i class="ft-edit"></i>
                                </button>
                            @elseif ($canEdit && $isLockedPendingHO)
                                <button type="button" class="btn btn-sm btn-secondary"
                                    onclick="openModal(this,'{{ route('sales.sales-inquiry.edit', ['sales_inquiry' => $group['id']]) }}','Edit Sales Inquiry', false, '90%')"
                                    title="Stage 1 Approved. Locked pending Head Office approval." style="margin-right: 10px; opacity: 0.7;">
                                    <i class="ft-lock"></i>
                                </button>
                            @endif

                            @if (auth()->user()->id == $group['created_by_id'])
                                @if (($status === 'pending' && $stage === 'stage_1_pending') || $status === 'reverted' || $stage === 'reverted')
                                    <button
                                        onclick="deletemodal('{{ route('sales.sales-inquiry.destroy', ['sales_inquiry' => $group['id']]) }}', '{{ route('sales.get.sales-inquiry.list') }}')"
                                        type="button" class="btn btn-sm btn-danger" title="Delete">
                                        <i class="ft-trash-2"></i>
                                    </button>
                                @endif
                            @endif
                            @endcanAccess
                        </div>
                    </td>
                </tr>
            @endif
        @empty
            <tr>
                <td colspan="8" class="text-center py-5">
                    <div class="my-5">
                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7">
                                </ellipse>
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
                        <p class="text-muted mt-3">No sales inquiries found</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

{{-- MOBILE: cards (mobile-ui.css section 6 + 23), desktop: table above --}}
<div class="tkc-list">
    @forelse ($groupedInquiries as $groupCard)
        @include('management.sales.inquiry.partials.mobile-card', ['group' => $groupCard])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No sales inquiries found</div>
    @endforelse
</div>


<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $inquiries->links() }}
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