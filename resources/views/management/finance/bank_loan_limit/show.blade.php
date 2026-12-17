<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:</label>
            <input type="text" class="form-control" disabled
                value="{{ $limit->bank->name ?? '-' }}{{ optional($limit->bank)->short_name ? ' (' . $limit->bank->short_name . ')' : '' }}">
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Limit:</label>
            <input type="text" class="form-control" value="{{ number_format($limit->limit_amount, 2) }}" disabled>
        </div>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
