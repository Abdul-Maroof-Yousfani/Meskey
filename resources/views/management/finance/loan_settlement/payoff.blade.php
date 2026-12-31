{{-- Payoff calculator: amount to close the loan in full on a chosen date.
     Same rule as settlements: unpaid markup + principal left x rate / 365 x days since the last settlement --}}
@php
    // USD loan: all figures in USD
    $isUsd = $schedule['usd'] !== null;
    $schedule = array_merge($schedule, $schedule['usd'] ?? []);
    $lastDate = \Carbon\Carbon::parse($schedule['last_date']);
    $today = \Carbon\Carbon::today();
    $defaultDate = $today->lt($lastDate) ? $lastDate : $today;
@endphp
<div class="payoff-calc" data-principal="{{ $schedule['principal_outstanding'] }}"
    data-unpaid="{{ $schedule['interest_unpaid'] }}" data-rate="{{ (float) $settlement->markup_rate }}"
    data-last-date="{{ $lastDate->format('Y-m-d') }}">
    <div class="row form-mar">
        <div class="col-md-12">
            <table class="table table-sm table-borderless mb-2">
                <tr><td class="text-muted" width="55%">Disbursement</td>
                    <td class="text-right">#{{ $settlement->id }} - {{ $settlement->bank->name ?? '-' }} ({{ $settlement->loan_type_short }})</td></tr>
                <tr><td class="text-muted">Loan Amount</td>
                    <td class="text-right">{{ $isUsd ? 'USD ' . number_format($settlement->loan_amount_usd, 2) : number_format($settlement->loan_amount, 2) }}</td></tr>
                <tr><td class="text-muted">Markup Rate</td>
                    <td class="text-right">{{ (float) $settlement->markup_rate }}% per year</td></tr>
                <tr><td class="text-muted">Disbursement / Maturity</td>
                    <td class="text-right">{{ $settlement->disbursement_date->format('d-m-Y') }} / {{ $settlement->maturity_date->format('d-m-Y') }}</td></tr>
                <tr><td class="text-muted">Paid So Far</td>
                    <td class="text-right">Principal {{ number_format($schedule['principal_paid_total'], 2) }},
                        Markup {{ number_format($schedule['interest_paid_total'], 2) }}</td></tr>
                <tr><td class="text-muted">Markup Counted Till</td>
                    <td class="text-right">{{ $lastDate->format('d-m-Y') }}
                        <small class="text-muted d-block">{{ count($schedule['rows']) ? 'last settlement' : 'disbursement date' }}</small></td></tr>
            </table>
        </div>

        <div class="col-md-12">
            <div class="form-group mb-1">
                <label>Payoff Date:</label>
                <input type="date" class="form-control pc-date" min="{{ $lastDate->format('Y-m-d') }}"
                    value="{{ $defaultDate->format('Y-m-d') }}">
            </div>
            <div class="mb-2">
                <button type="button" class="btn btn-sm btn-outline-primary pc-quick" data-date="{{ $defaultDate->format('Y-m-d') }}">Today</button>
                <button type="button" class="btn btn-sm btn-outline-primary pc-quick"
                    data-date="{{ $settlement->maturity_date->lt($lastDate) ? $lastDate->format('Y-m-d') : $settlement->maturity_date->format('Y-m-d') }}">Maturity</button>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card border mb-0">
                <div class="card-body p-2">
                    <h6 class="mb-2">Payable to Close the Loan{{ $isUsd ? ' (USD)' : '' }}</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" width="55%">Principal Left</td>
                            <td class="text-right">{{ number_format($schedule['principal_outstanding'], 2) }}</td></tr>
                        <tr><td class="text-muted">Unpaid Markup (till {{ $lastDate->format('d-m-Y') }})</td>
                            <td class="text-right">{{ number_format($schedule['interest_unpaid'], 2) }}</td></tr>
                        <tr><td class="text-muted">Markup for <span class="pc-days">0</span> day(s)</td>
                            <td class="text-right pc-new-markup">0.00</td></tr>
                        <tr class="border-top"><td><strong>Total Payoff</strong></td>
                            <td class="text-right"><strong class="pc-total font-medium-3">0.00</strong></td></tr>
                    </table>
                    <small class="text-muted d-block mt-1">
                        Make one settlement of this amount{{ $isUsd ? ' (USD x conversion rate of that day, in PKR)' : '' }} on this date with "Interest included" checked.
                        Markup grows every day: <span class="pc-per-day">0.00</span> per day on the principal left.
                    </small>
                </div>
            </div>
        </div>
    </div>
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.payoff-calc').last();
        const principal = parseFloat($wrap.data('principal')) || 0;
        const unpaid = parseFloat($wrap.data('unpaid')) || 0;
        const perDay = principal * (parseFloat($wrap.data('rate')) || 0) / 100 / 365;
        const lastDate = new Date($wrap.data('last-date') + 'T00:00:00');
        const fmt = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const round2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;

        // Same rounding as LoanSettlement::buildSchedule()
        function calc() {
            const value = $wrap.find('.pc-date').val();
            const date = value ? new Date(value + 'T00:00:00') : lastDate;
            const days = Math.max(0, Math.round((date - lastDate) / 86400000));
            const markupDue = round2(unpaid + perDay * days);

            $wrap.find('.pc-days').text(days);
            $wrap.find('.pc-new-markup').text(fmt(round2(markupDue - unpaid)));
            $wrap.find('.pc-total').text(fmt(round2(principal + markupDue)));
        }

        $wrap.find('.pc-per-day').text(fmt(perDay));
        $wrap.on('input change', '.pc-date', calc);
        $wrap.on('click', '.pc-quick', function() {
            $wrap.find('.pc-date').val($(this).data('date'));
            calc();
        });
        calc();
    });
</script>
