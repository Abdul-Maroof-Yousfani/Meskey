<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Type:</label>
            <input type="text" class="form-control" value="{{ $loanType->name }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Short Name:</label>
            <input type="text" class="form-control" value="{{ $loanType->short_name }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Description:</label>
            <textarea class="form-control" rows="3" disabled>{{ $loanType->description }}</textarea>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Closes On:</label>
            <input type="text" class="form-control" value="{{ $loanType->closes_on_label }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Status:</label>
            <input type="text" class="form-control" value="{{ ucfirst($loanType->status) }}" disabled>
        </div>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
