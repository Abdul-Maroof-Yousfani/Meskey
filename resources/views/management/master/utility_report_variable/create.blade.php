<form action="{{ route('utility-report-variable.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.utility-report-variable') }}" />
    <div class="row form-mar">
        <div class="col-12">
            <div class="form-group">
                <label>Name: <span class="text-danger">*</span></label>
                <input type="text" name="name" placeholder="e.g. WAPDA, Generator, Solar" class="form-control" maxlength="255" />
            </div>
        </div>
        <div class="col-12">
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" placeholder="Description" class="form-control" maxlength="500"></textarea>
            </div>
        </div>
        <div class="col-12">
            <div class="form-group">
                <label>Status:</label>
                <select class="form-control" name="status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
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
