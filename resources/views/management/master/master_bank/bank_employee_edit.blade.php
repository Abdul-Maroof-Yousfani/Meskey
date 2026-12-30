<form action="{{ route('master-bank-employee.update', $employee->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.master-bank') }}" />

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Bank:</label>
                <input type="text" class="form-control" value="{{ $employee->bank->name }}" disabled />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Name:<span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ $employee->name }}" class="form-control" maxlength="255"
                    placeholder="Employee Name" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Number:</label>
                <input type="text" name="phone" value="{{ $employee->phone }}" class="form-control" maxlength="30"
                    placeholder="e.g. 0300-1234567" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Designation:</label>
                <input type="text" name="designation" value="{{ $employee->designation }}" class="form-control"
                    maxlength="255" placeholder="e.g. Branch Manager" />
            </div>
        </div>
    </div>
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>
