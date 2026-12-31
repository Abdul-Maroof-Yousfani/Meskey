@php
    // USD loan: balances are shown in USD
    $isUsd = $schedule['usd'] !== null;
    $figures = $schedule['usd'] ?? $schedule;
    $unit = $isUsd ? 'USD ' : '';
    $exchange = collect($schedule['rows'])->first(fn ($row) => $row['repayment']->id == $repayment->id)['exchange_diff'];
@endphp
<div class="row form-mar">
    <div class="col-md-4">
        <div class="form-group">
            <label>Payment Date:</label>
            <input type="text" class="form-control" value="{{ $repayment->payment_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Settlement Amount{{ $isUsd ? ' In PKR' : '' }}:</label>
            <input type="text" class="form-control" value="{{ number_format($repayment->amount, 5) }}" disabled>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Interest Included:</label>
            <input type="text" class="form-control" value="{{ $repayment->includes_interest ? 'Yes' : 'No' }}" disabled>
        </div>
    </div>

    @if ($isUsd)
        <div class="col-md-4">
            <div class="form-group">
                <label>Conversion Rate In PKR:</label>
                <input type="text" class="form-control" value="{{ number_format($repayment->conversion_rate, 4) }}" disabled>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Settlement Amount In USD:</label>
                <input type="text" class="form-control" value="{{ number_format($repayment->amount_usd, 5) }}" disabled>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>{{ $exchange < 0 ? 'Exchange Gain' : 'Exchange Loss' }} In PKR:</label>
                <input type="text" class="form-control" value="{{ number_format(abs($exchange), 5) }}" disabled>
            </div>
        </div>
    @endif

    <div class="col-md-8">
        <div class="form-group">
            <label>Paid From (Bank Account):</label>
            <input type="text" class="form-control" disabled
                value="{{ $repayment->bankAccount ? $repayment->bankAccount->account_title . ($repayment->bankAccount->account_no ? ' (' . $repayment->bankAccount->account_no . ')' : '') : 'Loan receiving account' }}">
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Payment Voucher No:</label>
            <input type="text" class="form-control" value="{{ $repayment->paymentVoucher->unique_no ?? ($repayment->isPosted() ? $repayment->voucher_no : '-') }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        @if ($repayment->paymentVoucher)
            @php $pvStatus = $repayment->paymentVoucher->am_approval_status ?: 'pending'; @endphp
            <div class="alert alert-{{ $pvStatus === 'approved' ? 'success' : 'warning' }} mb-2 py-1">
                Payment Voucher <strong>{{ $repayment->paymentVoucher->unique_no }}</strong> is created for this settlement.
                {{ $pvStatus === 'approved' ? 'It is approved and posted to the ledger.' : 'Status: ' . ucfirst($pvStatus) . '. The ledger is posted when it is approved.' }}
            </div>
        @elseif ($rejectedPv)
            <div class="alert alert-danger mb-2 py-1">
                Payment Voucher <strong>{{ $rejectedPv->unique_no }}</strong> was
                rejected{{ $rejection?->user ? ' by ' . $rejection->user->name : '' }}{{ $rejection ? ' on ' . $rejection->created_at->format('d-m-Y') : '' }}.
                @if ($rejection?->comments)
                    Reason: {{ $rejection->comments }}.
                @endif
                Create a new one below, or edit the settlement first if it needs a change.
            </div>
        @elseif (!$repayment->isPosted())
            <div class="alert alert-warning mb-2 py-1">This settlement has no payment voucher, so it is not in the ledger. Create one below.</div>
        @endif
    </div>

    <div class="col-md-12">
        <div class="card border mb-2">
            <div class="card-body p-2">
                <h6 class="mb-2">Disbursement #{{ $disbursement->id }}</h6>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" width="55%">Bank</td><td class="text-right">{{ $disbursement->bank->name ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Disbursement / Maturity</td><td class="text-right">{{ $disbursement->disbursement_date->format('d-m-Y') }} / {{ $disbursement->maturity_date->format('d-m-Y') }}</td></tr>
                    <tr><td class="text-muted">Loan Amount</td><td class="text-right">{{ $isUsd ? 'USD ' . number_format($disbursement->loan_amount_usd, 2) . ' @ ' . (float) $disbursement->conversion_rate . ' = PKR ' : '' }}{{ number_format($disbursement->loan_amount, 2) }}</td></tr>
                    <tr><td class="text-muted">Markup Rate (per annum)</td><td class="text-right">{{ (float) $disbursement->markup_rate }}%</td></tr>
                    <tr><td class="text-muted">Principal Paid</td><td class="text-right">{{ $unit . number_format($figures['principal_paid_total'], 5) }}</td></tr>
                    <tr><td class="text-muted">Interest Paid</td><td class="text-right">{{ $unit . number_format($figures['interest_paid_total'], 5) }}</td></tr>
                    <tr class="border-top"><td><strong>Principal Remaining</strong></td><td class="text-right"><strong>{{ $unit . number_format($figures['principal_outstanding'], 5) }}</strong></td></tr>
                    @if ($isUsd)
                        <tr><td class="text-muted">Principal Remaining In PKR (@ {{ (float) $disbursement->conversion_rate }})</td><td class="text-right">{{ number_format($schedule['principal_outstanding'], 5) }}</td></tr>
                    @endif
                    <tr><td class="text-muted">Interest Till {{ \Carbon\Carbon::parse($schedule['end_date'])->format('d-m-Y') }} (projected)</td><td class="text-right">{{ $unit . number_format($figures['interest_till_end'], 5) }}</td></tr>
                    <tr class="border-top"><td><strong>Total Remaining (projected)</strong></td><td class="text-right"><strong>{{ $unit . number_format($figures['remaining_till_end'], 5) }}</strong></td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-12">
        <h6 class="mb-1">Settlement History{{ $isUsd ? ' (USD)' : '' }}</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="text-right">Days</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Interest</th>
                        <th class="text-right">Principal</th>
                        <th class="text-right">Principal Left</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($schedule['rows'] as $row)
                        @php
                            $h = $row['repayment'];
                            $f = $row['usd'] ?? $row;
                        @endphp
                        <tr class="{{ $h->id == $repayment->id ? 'table-active' : '' }}">
                            <td>{{ $h->payment_date->format('d-m-Y') }}{!! $h->includes_interest ? ' <small class="text-muted">(int.)</small>' : '' !!}</td>
                            <td class="text-right">{{ $row['days'] }}</td>
                            <td class="text-right">{{ number_format($isUsd ? $h->amount_usd : $h->amount, 5) }}
                                @if ($isUsd)<small class="text-muted d-block">PKR {{ number_format($h->amount, 5) }} @ {{ (float) $h->conversion_rate }}</small>@endif
                            </td>
                            <td class="text-right">{{ number_format($f['interest_paid'], 5) }}</td>
                            <td class="text-right">{{ number_format($f['principal_paid'], 5) }}</td>
                            <td class="text-right">{{ number_format($f['principal_after'], 5) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@if ($repayment->paymentVoucher || $repayment->isPosted())
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
        </div>
    </div>
@else
    <form action="{{ route('loan-repayment.payment-voucher', $repayment->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
        @csrf
        <input type="hidden" id="listRefresh" value="{{ route('get.loan-repayment') }}" />
        <div class="row bottom-button-bar">
            <div class="col-12">
                <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
                <button type="submit" class="btn btn-primary submitbutton">Create Payment Voucher</button>
            </div>
        </div>
    </form>
@endif
