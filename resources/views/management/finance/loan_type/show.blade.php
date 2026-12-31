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
            <label>Loan Currency:</label>
            <input type="text" class="form-control" value="{{ $loanType->currency ?: 'PKR' }}" disabled>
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

    <div class="col-md-12">
        <h6 class="border-top pt-2 mb-1">Banks &amp; Accounts</h6>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr>
                    <th>Bank</th>
                    <th>Liability Account</th>
                    <th>Markup Account</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loanType->banks as $row)
                    <tr>
                        <td>{{ $row->masterBank?->name ?? '-' }}</td>
                        <td>{{ $row->liabilityAccount ? $row->liabilityAccount->name . ' (' . $row->liabilityAccount->hierarchy_path . ')' : '-' }}</td>
                        <td>{{ $row->markupAccount ? $row->markupAccount->name . ' (' . $row->markupAccount->hierarchy_path . ')' : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted">No bank added</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
