<form action="{{ route('master-bank.update', $bank->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.master-bank') }}" />

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Bank Name:<span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ $bank->name }}" placeholder="e.g. Habib Bank Limited"
                    class="form-control" maxlength="255" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Short Name:</label>
                <input type="text" name="short_name" value="{{ $bank->short_name }}" placeholder="e.g. HBL"
                    class="form-control" maxlength="50" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" placeholder="Description" class="form-control" rows="3" maxlength="1000">{{ $bank->description }}</textarea>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Status:<span class="text-danger">*</span></label>
                <select name="status" class="form-control">
                    <option value="active" {{ $bank->status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $bank->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
    </div>
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Update</button>
        </div>
    </div>
</form>
