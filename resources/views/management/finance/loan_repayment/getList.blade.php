<table class="table m-0">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Payment Date</th>
            <th>Disbursement</th>
            <th>Bank</th>
            <th class="text-right">Loan Amount</th>
            <th class="text-right">Amount Paid</th>
            <th class="text-right">Interest</th>
            <th class="text-right">Principal</th>
            <th class="text-right">Principal Left</th>
            <th>Payment Voucher</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($repayments) != 0)
            @foreach ($repayments as $key => $row)
                @php
                    $d = $row->disbursement;
                    $s = $scheduleRows[$row->id];
                    $usd = $s['usd']; // null for a PKR loan
                @endphp
                <tr>
                    <td>{{ $repayments->firstItem() + $key }}</td>
                    <td>{{ $row->payment_date->format('d-m-Y') }}</td>
                    <td>#{{ $d->id }} <small class="text-muted">({{ $d->disbursement_date->format('d-m-Y') }})</small></td>
                    <td>{{ $d->bank->name ?? '-' }}</td>
                    <td class="text-right">{{ number_format($d->loan_amount, 2) }}
                        @if ($usd)<small class="text-muted d-block">USD {{ number_format($d->loan_amount_usd, 2) }}</small>@endif
                    </td>
                    <td class="text-right">{{ number_format($row->amount, 5) }}
                        @if ($usd)<small class="text-muted d-block">USD {{ number_format($row->amount_usd, 5) }} @ {{ (float) $row->conversion_rate }}</small>@endif
                    </td>
                    <td class="text-right">{{ number_format($row->interest_amount, 5) }}
                        @if ($usd)<small class="text-muted d-block">USD {{ number_format($usd['interest_paid'], 5) }}</small>@endif
                    </td>
                    <td class="text-right">{{ number_format($row->principal_amount, 5) }}
                        @if ($usd)<small class="text-muted d-block">USD {{ number_format($usd['principal_paid'], 5) }}</small>@endif
                    </td>
                    <td class="text-right">{{ number_format($s['principal_after'], 5) }}
                        @if ($usd)<small class="text-muted d-block">USD {{ number_format($usd['principal_after'], 5) }}</small>@endif
                    </td>
                    <td>
                        @if ($row->paymentVoucher)
                            @php $pvStatus = $row->paymentVoucher->am_approval_status ?: 'pending'; @endphp
                            {{ $row->paymentVoucher->unique_no }}
                            <span class="badge badge-{{ $pvStatus === 'approved' ? 'success' : ($pvStatus === 'reverted' ? 'secondary' : 'warning') }} d-table">{{ ucfirst($pvStatus) }}</span>
                        @elseif ($row->rejectedPaymentVoucher)
                            {{ $row->rejectedPaymentVoucher->unique_no }}
                            <span class="badge badge-danger d-table">PV Rejected</span>
                        @elseif ($row->isPosted())
                            {{ $row->voucher_no }}
                            <span class="badge badge-success d-table">Posted</span>
                        @else
                            <span class="badge badge-secondary">No PV</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a onclick="openModal(this,'{{ route('loan-repayment.show', $row->id) }}','Show Settlement')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-eye font-medium-3"></i>
                        </a>
                        @if (!$row->paymentVoucher && !$row->isPosted())
                            <a onclick="openModal(this,'{{ route('loan-repayment.show', $row->id) }}','Create Payment Voucher')"
                                class="success p-1 text-center position-relative" style="cursor: pointer;" title="Create Payment Voucher">
                                <i class="ft-file-plus font-medium-3"></i>
                            </a>
                        @endif
                        @if (!$row->isLocked())
                            <a onclick="openModal(this,'{{ route('loan-repayment.edit', $row->id) }}','Edit Settlement')"
                                class="info p-1 text-center position-relative" style="cursor: pointer;">
                                <i class="ft-edit font-medium-3"></i>
                            </a>
                            <a onclick="deletemodal('{{ route('loan-repayment.destroy', $row->id) }}','{{ route('get.loan-repayment') }}')"
                                class="danger p-1 text-center position-relative" style="cursor: pointer;">
                                <i class="ft-x font-medium-3"></i>
                            </a>
                        @endif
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

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $repayments->links() }}
    </div>
</div>
