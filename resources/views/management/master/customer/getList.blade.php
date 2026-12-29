@canAccess('customer-list')
<table class="table m-0">
    <thead>
        <tr>
            <th class="col-sm-1">S No. </th>
            <th class="col-sm-2">Customer </th>
            <th class="col-sm-2">Father Name </th>
            <th class="col-sm-2">Company </th>
            <th class="col-sm-2">COA Hierarchy </th>
            <th class="col-sm-1">Type </th>
            <th class="col-sm-1">Status</th>
            <th class="col-sm-2">Address</th>
            <th class="col-sm-1">Created</th>
            <th class="col-sm-1">Action</th>
        </tr>
    </thead>
    <tbody>
        
        @if (count($Customers) != 0)
            @foreach ($Customers as $key => $row)
                <tr>
                    <td>
                        <p class="m-0">
                            {{ $row->unique_no }}

                        </p>
                    </td>
                    <td>
                        <p class="m-0">
                            {{ $row->owner_name }} <br>
                            {{-- <small>{{ $row->email ?? '--' }}</small> <br> --}}
                        </p>
                    </td>
                    <td>
                        <p class="m-0">{{ $row->father_name ?: '--' }}</p>
                    </td>
                    <td>
                        <p class="m-0">
                            {{ $row->company_name }} <br>
                            {{-- <small>{{ $row->company_mobile_no ?? '--' }}</small> <br> --}}
                        </p>
                    </td>
                    <td>
                        <p class="m-0">
                            @if ($row->account && $row->account->hierarchy_path)
                                <span class="badge badge-info" title="{{ $row->account->name }}">
                                    {{ $row->account->hierarchy_path }}
                                </span>
                                @if ($row->account->unique_no)
                                    <br><small class="text-muted">{{ $row->account->unique_no }}</small>
                                @endif
                            @elseif ($row->account)
                                <small class="text-muted">{{ $row->account->unique_no ?? '--' }}</small>
                            @else
                                <span class="text-muted">--</span>
                            @endif
                        </p>
                    </td>
                    <td>
                        <p class="m-0">
                            {{ ucfirst($row->type ?? '--') }}
                        </p>
                    </td>
                    <td>
                        <p class="m-0">
                            <span
                                class="badge {{ strtolower($row->status ?? 'active') === 'active' ? 'badge-success' : 'badge-danger' }}">
                                {{ ucfirst($row->status ?? 'active') }}
                            </span>
                        </p>
                    </td>
                    <td>
                        <p class="m-0">
                            <small> {{ $row->address ?? '--' }}</small>
                        </p>
                    </td>
                    <td>
                        {!! dateFormatHtml($row->created_at) !!}
                    </td>
                    <td>
                        <a class="primary p-1 text-center position-relative mr-1" style="cursor: pointer;" title="View Audit Logs"
                            onclick="openModal(this,'{{ route('customer.audit-logs', $row->id) }}','Audit Logs: {{ $row->company_name ?? $row->name }} ({{ $row->unique_no }})', false, '55%')">
                            <i class="fa fa-history font-medium-3"></i></a>

                        @canAccess('customer-edit')
                            <a onclick="openModal(this,'{{ route('customer.edit', $row->id) }}','Edit Customer')"
                                class="info p-1 text-center mr-2 position-relative ">
                                <i class="ft-edit font-medium-3"></i>
                            </a>
                        @endcan

                        {{-- @can('role-delete')
                        <a onclick="deletemodal('{{ route('customer.destroy', $row->id) }}','{{ route('get.customer') }}')"
                            class="danger p-1 text-center mr-2 position-relative ">

                            <i class="ft-x font-medium-3"></i>
                        </a>
                        @endcan --}}
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td colspan="10" class="text-center py-5">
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
                        <p class="text-muted mt-3">No customers found</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>


<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $Customers->links() }}
    </div>
</div>
@endcanAccess