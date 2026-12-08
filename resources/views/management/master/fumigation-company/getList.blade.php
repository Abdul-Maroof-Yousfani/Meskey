<table class="table m-0">
    <thead>
        <tr>
            <th style="width: 15%;">Name</th>
            <th style="width: 25%;">Description</th>
            <th style="width: 15%;">Current Rate</th>
            <th style="width: 10%;">Status</th>
            <th style="width: 10%;">Created</th>
            <th style="width: 10%;">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($fumigationCompanies) != 0)
            @foreach ($fumigationCompanies as $key => $row)
                <tr>
                    <td>
                        <p class="m-0">
                            {{ $row->name }} <br>
                        </p>
                    </td>
                    <td>
                        <p class="m-0">
                            <small>{{ $row->description ?? 'N/A' }}</small>
                        </p>
                    </td>
                    <td>
                        @php
                            $currentRate = $currentRates[$row->id] ?? null;
                            $totalRates = (int) ($rateCounts[$row->id] ?? 0);
                        @endphp
                        @if ($currentRate)
                            <p class="m-0">{{ number_format($currentRate->rate, 2) }}</p>
                            <small class="text-muted">
                                {{ $currentRate->start_date->format('d-m-Y') }} to {{ $currentRate->end_date->format('d-m-Y') }}
                            </small>
                        @else
                            <small class="text-muted">No rate for today</small>
                        @endif
                        @if ($totalRates)
                            <br><small class="text-muted">{{ $totalRates }} rate(s)</small>
                        @endif
                    </td>
                    <td>
                        <label class="badge bg-light-{{ $row->status == 'inactive' ? 'primary' : 'success' }}">
                            {{ $row->status }}
                        </label>
                    </td>
                    <td>
                         {!! dateFormatHtml($row->created_at) !!}
                    </td>
                    <td>
                        @can('role-edit')
                            <a onclick="openModal(this,'{{ route('fumigation-company.edit', $row->id) }}','Edit Fumigation Company')"
                                class="info p-1 text-center mr-2 position-relative ">
                                <i class="ft-edit font-medium-3"></i>
                            </a>
                        @endcan
                        @can('role-delete')
                            <a onclick="deletemodal('{{ route('fumigation-company.destroy', $row->id) }}','{{ route('get.fumigation-company') }}')"
                                class="danger p-1 text-center mr-2 position-relative ">

                                <i class="ft-x font-medium-3"></i>
                            </a>
                        @endcan
                    </td>
                </tr>
            @endforeach
        @else
            <tr class="ant-table-placeholder">
                <td colspan="11" class="ant-table-cell text-center">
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
{{-- <div id="paginationLinks">
    {{ $roles->links() }}
</div> --}}



<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $fumigationCompanies->links() }}
    </div>
</div>
