<table class="table m-0">
    <thead>
        <tr>
            <th class="col-sm-1">S no.</th>
            <th class="col-sm-4">Bank</th>
            <th class="col-sm-2 text-right">Loan Limit</th>
            <th class="col-sm-1 text-right">Securities</th>
            <th class="col-sm-2 text-right">Security Value</th>
            <th class="col-sm-2">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($limits) != 0)
            @foreach ($limits as $key => $row)
                <tr>
                    <td>{{ $limits->firstItem() + $key }}</td>
                    <td>{{ $row->bank->name ?? '-' }}{{ optional($row->bank)->short_name ? ' (' . $row->bank->short_name . ')' : '' }}</td>
                    <td class="text-right">{{ number_format($row->limit_amount, 2) }}</td>
                    <td class="text-right">{{ $row->securities_count }}</td>
                    <td class="text-right">{{ number_format((float) $row->securities_value, 2) }}</td>
                    <td class="text-nowrap">
                        <a onclick="openModal(this,'{{ route('bank-loan-limit.show', $row->id) }}','Show Bank Loan Limit')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-eye font-medium-3"></i>
                        </a>
                        <a onclick="openModal(this,'{{ route('bank-loan-limit.edit', $row->id) }}','Edit Bank Loan Limit')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-edit font-medium-3"></i>
                        </a>
                        <a onclick="deletemodal('{{ route('bank-loan-limit.destroy', $row->id) }}','{{ route('get.bank-loan-limit') }}')"
                            class="danger p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-x font-medium-3"></i>
                        </a>
                    </td>
                </tr>
            @endforeach
        @else
            <tr class="ant-table-placeholder">
                <td colspan="6" class="ant-table-cell text-center">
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
                        <p class="ant-empty-description">No data</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $limits->links() }}
    </div>
</div>
