{{-- Row with settlements opens to show them (same pattern as Export Order > Delivery Orders) --}}
<style>
    .ld-row.has-child{cursor:pointer}
    .ld-table tbody tr.ld-row.open,.ld-table tbody tr.ld-row.open:hover{background:#dbe3ff}
    .ld-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .ld-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .ld-caret{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:5px;background:#eef1fe;color:#4a6cf7;font-size:11px;margin-right:4px;transition:transform .2s}
    .ld-row.open .ld-caret{transform:rotate(90deg)}
    .ld-count{display:inline-flex;align-items:center;margin-top:4px;font-size:11px;font-weight:700;color:#4a6cf7;white-space:nowrap}
    .ld-table tbody tr.ld-child:hover{background:transparent}
    .ld-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .ld-table tbody tr.ld-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .ld-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .ld-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .ld-sub-table{width:100%;margin:0}
    .ld-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .ld-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
    .ld-sub-table tfoot td{font-weight:700;background:#f8fafc;border-top:1px solid #eef0f4}
    .ld-muted{font-size:11.5px;color:#94a3b8}
    /* Maturity near / passed (open loans with RV) */
    .ld-table tbody tr.ld-due-soon>td{background:#fff3cd}
    .ld-table tbody tr.ld-overdue>td{background:#f8d7da}
    .ld-due-note{display:block;font-size:11px;font-weight:700}
    .ld-due-soon .ld-due-note{color:#856404}
    .ld-overdue .ld-due-note{color:#721c24}
    /* Night and space: dark surfaces, light text */
    body.layout-dark .ld-table tbody tr.ld-row.open,body.layout-dark .ld-table tbody tr.ld-row.open:hover,
    body.layout-dark .ld-table tbody tr.ld-child.open>td{background:rgba(255,255,255,.08)}
    body.layout-dark .ld-table tbody tr.ld-row.open>td{color:#f1f2f8}
    body.layout-dark .ld-caret{background:rgba(255,255,255,.12)}
    body.layout-dark .ld-child-box{background:var(--dk-surface,#1b1b1f);box-shadow:none}
    html body.layout-dark .ld-table .ld-sub-table thead th{background:var(--dk-raised,#2c2c31);border-color:var(--dk-line,#474748);color:#c9ccda}
    html body.layout-dark .ld-table .ld-sub-table tbody td{border-color:var(--dk-line,#474748);color:#e4e6f0}
    html body.layout-dark .ld-table .ld-sub-table tfoot td{background:var(--dk-raised,#2c2c31);border-color:var(--dk-line,#474748);color:#fff}
    body.layout-dark .ld-muted{color:#aab0c4}
    body.layout-dark .ld-table tbody tr.ld-due-soon>td{background:rgba(255,193,7,.16)}
    body.layout-dark .ld-table tbody tr.ld-overdue>td{background:rgba(220,53,69,.22)}
    body.layout-dark .ld-due-soon .ld-due-note{color:#ffd76a}
    body.layout-dark .ld-overdue .ld-due-note{color:#ffb3bf}
    body.layout-dark #filteredData{scrollbar-color:#6b6e8f transparent}
</style>
<table class="table m-0 ld-table">
    <thead>
        <tr>
            <th>S no.</th>
            <th>Request</th>
            <th>Bank</th>
            <th>Loan Type</th>
            <th class="text-right">Loan Amount</th>
            <th>Disbursement</th>
            <th>Maturity</th>
            <th class="text-right">Rate %</th>
            <th class="text-right">Days</th>
            <th class="text-right">Interest</th>
            <th class="text-right">Total Payable</th>
            <th class="text-right" title="Principal left to pay">Balance</th>
            <th class="text-right" title="Total paid in settlements">Settlement Amount</th>
            <th class="text-right" title="Principal left + interest till maturity">Remaining</th>
            <th>Status</th>
            <th>RV Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($settlements) != 0)
            @foreach ($settlements as $key => $row)
                @php
                    $schedule = $row->buildSchedule($row->repayments);
                    $status = $row->loanStatus($schedule);
                    $paidRows = $schedule['rows'];
                    // "Days after RV": from the RV date (disbursement date if no RV yet)
                    $rvDate = $row->receiptVoucher?->rv_date ?? $row->disbursement_date;
                    $alert = $row->maturityAlert($status);
                @endphp
                <tr class="ld-row {{ count($paidRows) ? 'has-child' : '' }} {{ $alert['class'] ?? '' }}" data-child="ld-child-{{ $row->id }}">
                    <td>{{ $settlements->firstItem() + $key }}</td>
                    <td>
                        {{ $row->loan_request_id ? '#' . $row->loan_request_id : '-' }}
                        @if (count($paidRows))
                            <div class="ld-count"><span class="ld-caret"><i class="ft-chevron-right"></i></span>{{ count($paidRows) }} Settlement{{ count($paidRows) > 1 ? 's' : '' }}</div>
                        @endif
                    </td>
                    <td>{{ $row->bank->name ?? '-' }}</td>
                    <td>{{ $row->loan_type_short }}</td>
                    <td class="text-right">{{ number_format($row->loan_amount, 2) }}</td>
                    <td>{{ $row->disbursement_date->format('d-m-Y') }}</td>
                    <td>
                        {{ $row->maturity_date->format('d-m-Y') }}
                        @if ($alert)
                            <span class="ld-due-note">{{ $alert['text'] }}</span>
                        @endif
                    </td>
                    <td class="text-right">{{ (float) $row->markup_rate }}</td>
                    <td class="text-right">{{ $row->days }}</td>
                    <td class="text-right">{{ number_format($row->interest_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($row->total_payable, 2) }}</td>
                    @foreach ([
                        [$schedule['principal_outstanding'], $schedule['usd']['principal_outstanding'] ?? null],
                        [$row->repayments->sum('amount'), $schedule['usd'] ? $row->repayments->sum('amount_usd') : null],
                        [$schedule['remaining_till_end'], $schedule['usd']['remaining_till_end'] ?? null],
                    ] as [$pkr, $usd])
                        <td class="text-right text-nowrap">{{ number_format($pkr, 2) }}
                            @if ($usd !== null)<small class="text-muted d-block">USD {{ number_format($usd, 2) }}</small>@endif
                        </td>
                    @endforeach
                    <td>
                        <span class="badge badge-{{ $status['badge'] }}">{{ $status['label'] }}</span>
                    </td>
                    <td class="text-nowrap">
                        @if ($rv = $row->receiptVoucher ?? $row->rejectedReceiptVoucher)
                            @php
                                $rvStatus = strtolower($rv->am_approval_status ?: 'pending');
                                $rvBadge = ['approved' => 'success', 'rejected' => 'danger', 'reverted' => 'secondary'][$rvStatus] ?? 'warning';
                            @endphp
                            <span class="badge badge-{{ $rvBadge }}">{{ ucwords($rvStatus) }}</span>
                            <small class="text-muted d-block">{{ $rv->unique_no }}</small>
                        @else
                            <span class="badge badge-secondary">Not Created</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a onclick="openModal(this,'{{ route('loan-disbursement.show', $row->id) }}','Show Loan Disbursement')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-eye font-medium-3"></i>
                        </a>
                        @if ($row->receiptVoucher && $status['key'] === 'open')
                            <a onclick="openModal(this,'{{ route('loan-disbursement.payoff', $row->id) }}','Payoff Calculator')"
                                class="info p-1 text-center position-relative" style="cursor: pointer;" title="Payoff Calculator">
                                <i class="ft-percent font-medium-3"></i>
                            </a>
                        @endif
                        @if ($row->receiptVoucher)
                            {{-- RV already created: button disabled --}}
                            <button type="button" class="btn btn-sm btn-success py-0 px-1 mr-1" disabled
                                title="Receipt Voucher: {{ $row->receiptVoucher->unique_no }}">
                                RV <i class="ft-check"></i>
                            </button>
                        @else
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1 mr-1"
                                title="{{ $row->rejectedReceiptVoucher ? 'Receipt Voucher ' . $row->rejectedReceiptVoucher->unique_no . ' was rejected. Create a new one' : 'Create Receipt Voucher' }}"
                                onclick="openModal(this,'{{ route('loan-disbursement.show', $row->id) }}','Create Receipt Voucher')">
                                RV
                            </button>
                            <a onclick="openModal(this,'{{ route('loan-disbursement.edit', $row->id) }}','Edit Loan Disbursement')"
                                class="info p-1 text-center position-relative" style="cursor: pointer;">
                                <i class="ft-edit font-medium-3"></i>
                            </a>
                            <a onclick="deletemodal('{{ route('loan-disbursement.destroy', $row->id) }}','{{ route('get.loan-disbursement') }}')"
                                class="danger p-1 text-center position-relative" style="cursor: pointer;">
                                <i class="ft-x font-medium-3"></i>
                            </a>
                        @endif
                    </td>
                </tr>
                @if (count($paidRows))
                    <tr class="ld-child" id="ld-child-{{ $row->id }}">
                        <td colspan="17">
                            <div class="ld-child-box">
                                <div class="ld-child-title">
                                    <i class="ft-check-square mr-1"></i>Settlements ({{ count($paidRows) }})
                                    <span class="ld-muted text-capitalize ml-1" style="letter-spacing:0">
                                        {{ $row->receiptVoucher ? 'RV ' . $row->receiptVoucher->unique_no . ' on ' . $rvDate->format('d-m-Y') : 'No RV yet, days counted from disbursement ' . $rvDate->format('d-m-Y') }}
                                    </span>
                                </div>
                                <table class="ld-sub-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Settlement Date</th>
                                            <th class="text-right">Days after RV</th>
                                            <th class="text-right">Amount Paid</th>
                                            <th class="text-right">Markup</th>
                                            <th class="text-right">Principal</th>
                                            <th class="text-right">Principal Left</th>
                                            <th class="text-center">View</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($paidRows as $i => $p)
                                            @php
                                                $rep = $p['repayment'];
                                                $payDate = \Carbon\Carbon::parse($rep->payment_date)->startOfDay();
                                                $daysAfterRv = (int) $rvDate->copy()->startOfDay()->diffInDays($payDate, false);
                                            @endphp
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td>{{ $payDate->format('d-m-Y') }}</td>
                                                <td class="text-right">{{ $daysAfterRv }} <span class="ld-muted">day{{ abs($daysAfterRv) == 1 ? '' : 's' }}</span></td>
                                                <td class="text-right">{{ number_format($rep->amount, 2) }}
                                                    @if ($p['usd'])<span class="ld-muted d-block">USD {{ number_format($rep->amount_usd, 2) }} @ {{ (float) $rep->conversion_rate }}</span>@endif
                                                </td>
                                                <td class="text-right">{{ number_format($p['interest_paid'], 2) }}</td>
                                                <td class="text-right">{{ number_format($p['principal_paid'], 2) }}</td>
                                                <td class="text-right">{{ number_format($p['principal_after'], 2) }}
                                                    @if ($p['usd'])<span class="ld-muted d-block">USD {{ number_format($p['usd']['principal_after'], 2) }}</span>@endif
                                                </td>
                                                <td class="text-center">
                                                    <a onclick="openModal(this,'{{ route('loan-repayment.show', $rep->id) }}','Show Settlement')"
                                                        class="info p-1" style="cursor: pointer;" title="View Settlement">
                                                        <i class="ft-eye font-medium-3"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="3">Total</td>
                                            <td class="text-right">{{ number_format(collect($paidRows)->sum(fn($p) => (float) $p['repayment']->amount), 2) }}</td>
                                            <td class="text-right">{{ number_format($schedule['interest_paid_total'], 2) }}</td>
                                            <td class="text-right">{{ number_format($schedule['principal_paid_total'], 2) }}</td>
                                            <td class="text-right">{{ number_format($schedule['principal_outstanding'], 2) }}</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </td>
                    </tr>
                @endif
            @endforeach
        @else
            <tr class="ant-table-placeholder">
                <td colspan="17" class="ant-table-cell text-center">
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
        {{ $settlements->links() }}
    </div>
</div>

<script>
    // Click a disbursement row to open its settlements (buttons / links in the row still work)
    $(document).off('click.ldChild').on('click.ldChild', '.ld-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        var opening = $(this).hasClass('open');
        var $child = $('#' + $(this).data('child'));
        if (opening) $child.addClass('open');
        $child.find('.ld-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>
