<form action="{{ route('utility-report-variable.update', $powerSupply->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.utility-report-variable') }}" />
    <div class="row form-mar">
        <div class="col-12">
            <div class="form-group">
                <label>Name: <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ $powerSupply->name }}" placeholder="Name" class="form-control" maxlength="255" />
            </div>
        </div>
        <div class="col-12">
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" placeholder="Description" class="form-control" maxlength="500">{{ $powerSupply->description }}</textarea>
            </div>
        </div>
        <div class="col-12">
            <div class="form-group">
                <label>Status:</label>
                <select name="status" class="form-control">
                    <option value="active" {{ $powerSupply->status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $powerSupply->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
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
