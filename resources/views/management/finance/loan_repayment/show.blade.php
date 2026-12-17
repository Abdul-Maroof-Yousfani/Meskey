<div class="row form-mar">
    <div class="col-md-6">
        <div class="form-group">
            <label>Payment Date:</label>
            <input type="text" class="form-control" value="{{ $repayment->payment_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Settlement Amount:</label>
            <input type="text" class="form-control" value="{{ number_format($repayment->amount, 2) }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="card border mb-2">
            <div class="card-body p-2">
                <h6 class="mb-2">Disbursement #{{ $disbursement->id }}</h6>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" width="50%">Bank</td><td class="text-right">{{ $disbursement->bank->name ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Disbursement Date</td><td class="text-right">{{ $disbursement->disbursement_date->format('d-m-Y') }}</td></tr>
                    <tr><td class="text-muted">Maturity Date</td><td class="text-right">{{ $disbursement->maturity_date->format('d-m-Y') }}</td></tr>
                    <tr><td class="text-muted">Loan Amount</td><td class="text-right">{{ number_format($disbursement->loan_amount, 2) }}</td></tr>
                    <tr><td class="text-muted">Interest Amount</td><td class="text-right">{{ number_format($disbursement->interest_amount, 2) }}</td></tr>
                    <tr><td class="text-muted">Total Payable</td><td class="text-right">{{ number_format($disbursement->total_payable, 2) }}</td></tr>
                    <tr><td class="text-muted">Total Paid</td><td class="text-right">{{ number_format($paid, 2) }}</td></tr>
                    <tr class="border-top">
                        <td><strong>Remaining</strong></td>
                        <td class="text-right"><strong>{{ number_format($disbursement->total_payable - $paid, 2) }}</strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-12">
        <h6 class="mb-1">Settlement History</h6>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="text-right">Amount</th>
                    <th class="text-right">Remaining</th>
                </tr>
            </thead>
            <tbody>
                @php $running = $disbursement->total_payable; @endphp
                @foreach ($history as $h)
                    @php $running -= (float) $h->amount; @endphp
                    <tr class="{{ $h->id == $repayment->id ? 'table-active' : '' }}">
                        <td>{{ $h->payment_date->format('d-m-Y') }}</td>
                        <td class="text-right">{{ number_format($h->amount, 2) }}</td>
                        <td class="text-right">{{ number_format($running, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
