<form action="{{ route('loan-type.update', $loanType->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.loan-type') }}" />

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Type:<span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ $loanType->name }}" placeholder="e.g. EFS Part I (Transaction Based)"
                    class="form-control" maxlength="150" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Short Name:</label>
                <input type="text" name="short_name" value="{{ $loanType->short_name }}" placeholder="e.g. EFS Part I"
                    class="form-control" maxlength="50" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" placeholder="Description" class="form-control" rows="3" maxlength="1000">{{ $loanType->description }}</textarea>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Currency:<span class="text-danger">*</span></label>
                <select name="currency" class="form-control">
                    @foreach (\App\Models\Finance\LoanType::CURRENCIES as $value => $label)
                        <option value="{{ $value }}" @selected(($loanType->currency ?: \App\Models\Finance\LoanType::CURRENCY_PKR) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Closes On:<span class="text-danger">*</span></label>
                <select name="closes_on" class="form-control">
                    @foreach (\App\Models\Finance\LoanType::CLOSES_ON as $value => $label)
                        <option value="{{ $value }}" {{ ($loanType->closes_on ?: 'settlement') == $value ? 'selected' : '' }}>
                            {{ $label }}</option>
                    @endforeach
                </select>
                <small class="text-muted">After Settlement: closed when nothing is left to pay. After SBP Documentation:
                    after settlement it also needs SBP documents, then closed.</small>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Status:<span class="text-danger">*</span></label>
                <select name="status" class="form-control">
                    <option value="active" {{ $loanType->status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $loanType->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        @include('management.finance.loan_type._bank_accounts')
    </div>
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Update</button>
        </div>
    </div>
</form>
