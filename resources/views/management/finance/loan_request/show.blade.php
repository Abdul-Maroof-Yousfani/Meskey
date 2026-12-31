<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Request Date:</label>
            <input type="text" class="form-control" value="{{ $loanRequest->request_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:</label>
            <input type="text" class="form-control"
                value="{{ $loanRequest->bank->name ?? '-' }}{{ optional($loanRequest->bank)->short_name ? ' (' . $loanRequest->bank->short_name . ')' : '' }}"
                disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Type:</label>
            <input type="text" class="form-control" value="{{ $loanRequest->loan_type_label }}" disabled>
        </div>
    </div>

    @if ($loanRequest->loan_amount_usd !== null)
        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Amount In USD:</label>
                <input type="text" class="form-control" value="{{ number_format($loanRequest->loan_amount_usd, 2) }}" disabled>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Conversion Rate In PKR:</label>
                <input type="text" class="form-control" value="{{ number_format($loanRequest->conversion_rate, 4) }}" disabled>
            </div>
        </div>
    @endif

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Amount{{ $loanRequest->loan_amount_usd !== null ? ' In PKR' : '' }}:</label>
            <input type="text" class="form-control" value="{{ number_format($loanRequest->loan_amount, 2) }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Date:</label>
            <input type="text" class="form-control" value="{{ $loanRequest->loan_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Remarks:</label>
            <textarea class="form-control" rows="3" disabled>{{ $loanRequest->remarks }}</textarea>
        </div>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
