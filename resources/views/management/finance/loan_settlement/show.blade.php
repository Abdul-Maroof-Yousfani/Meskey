@php
    $lr = $settlement->loanRequest;
    $calc = \App\Models\Finance\LoanSettlement::calculate(
        (float) $settlement->loan_amount,
        (float) $settlement->markup_rate,
        $settlement->disbursement_date->format('Y-m-d'),
        $settlement->maturity_date->format('Y-m-d')
    );
@endphp
<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Request:</label>
            <input type="text" class="form-control" disabled
                value="{{ $lr ? '#' . $lr->id . ' - ' . ($lr->bank->name ?? '-') . ' - ' . number_format($lr->loan_amount, 2) . ' (' . $lr->request_date->format('d-m-Y') . ')' : 'No Request' }}">
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:</label>
            <input type="text" class="form-control" value="{{ $settlement->bank->name ?? '-' }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Type:</label>
            <input type="text" class="form-control" value="{{ $settlement->loan_type_label }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Amount:</label>
            <input type="text" class="form-control" value="{{ number_format($settlement->loan_amount, 2) }}" disabled>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Disbursement Date:</label>
            <input type="text" class="form-control" value="{{ $settlement->disbursement_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Maturity Date:</label>
            <input type="text" class="form-control" value="{{ $settlement->maturity_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Markup Rate (% per annum):</label>
            <input type="text" class="form-control" value="{{ (float) $settlement->markup_rate }}%" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="card border mb-0">
            <div class="card-body p-2">
                <h6 class="mb-2">Calculation</h6>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" width="50%">Principal</td><td class="text-right">{{ number_format($settlement->loan_amount, 2) }}</td></tr>
                    <tr><td class="text-muted">Markup Rate</td><td class="text-right">{{ (float) $settlement->markup_rate }}%</td></tr>
                    <tr><td class="text-muted">Annual Markup (Principal x Rate)</td><td class="text-right">{{ number_format($calc['annual_markup'], 2) }}</td></tr>
                    <tr><td class="text-muted">Per Day (Annual Markup / 365)</td><td class="text-right">{{ number_format($calc['per_day'], 4) }}</td></tr>
                    <tr><td class="text-muted">Days</td><td class="text-right">{{ $settlement->days }}</td></tr>
                    <tr><td class="text-muted">Interest Amount</td><td class="text-right">{{ number_format($settlement->interest_amount, 2) }}</td></tr>
                    <tr class="border-top"><td><strong>Total Payable</strong></td><td class="text-right"><strong>{{ number_format($settlement->total_payable, 2) }}</strong></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
