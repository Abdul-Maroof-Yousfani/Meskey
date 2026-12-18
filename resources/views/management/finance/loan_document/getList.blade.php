<table class="table m-0">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Disbursement</th>
            <th>Bank</th>
            <th>Loan Type</th>
            <th class="text-right">Loan Amount</th>
            <th class="text-right">Total Paid</th>
            <th>Settled On</th>
            <th class="text-center">Documents</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($disbursements) != 0)
            @foreach ($disbursements as $key => $d)
                <tr>
                    <td>{{ $disbursements->firstItem() + $key }}</td>
                    <td>#{{ $d->id }} <small class="text-muted">({{ $d->disbursement_date->format('d-m-Y') }})</small></td>
                    <td>{{ $d->bank->name ?? '-' }}</td>
                    <td>{{ $d->loan_type_short }}</td>
                    <td class="text-right">{{ number_format($d->loan_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($d->total_paid, 2) }}</td>
                    <td>{{ \Carbon\Carbon::parse($d->settled_on)->format('d-m-Y') }}</td>
                    <td class="text-center">
                        @if ($d->documents_count)
                            <span class="badge badge-success">{{ $d->documents_count }}</span>
                        @else
                            <span class="badge badge-light">0</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-{{ $d->status['badge'] }}">{{ $d->status['label'] }}</span>
                    </td>
                    <td class="text-nowrap">
                        <a onclick="openModal(this,'{{ route('loan-document.show', $d->id) }}','SBP Documents - Disbursement #{{ $d->id }}')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;"
                            title="{{ $d->is_close ? 'View documents' : 'Upload documents' }}">
                            <i class="{{ $d->is_close ? 'ft-eye' : 'ft-upload' }} font-medium-3"></i>
                        </a>
                    </td>
                </tr>
            @endforeach
        @else
            <tr class="ant-table-placeholder">
                <td colspan="10" class="ant-table-cell text-center">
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
                        <p class="ant-empty-description">No fully settled disbursement</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $disbursements->links() }}
    </div>
</div>
