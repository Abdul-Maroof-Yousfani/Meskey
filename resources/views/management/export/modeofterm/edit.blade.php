@include('management.export.modeofterm.partials.styles')

<form action="{{ route('modeofterms.update', $mode->id) }}" method="POST" id="ajaxSubmit" autocomplete="off" class="mot-form">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.modes') }}" />

    <div class="mot-form-title"><i class="ft-edit-2"></i> Edit Mode Of Term</div>

    <div class="row">
        <div class="col-12 col-md-6">
            <div class="form-group">
                <label>Company: <span class="text-danger">*</span></label>
                <select name="company" class="form-control select2">
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" {{ $mode->company_id == $company->id ? 'selected' : '' }}>
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="form-group">
                <label>Status: <span class="text-danger">*</span></label>
                <select class="form-control select2" name="status">
                    <option value="active" {{ $mode->status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $mode->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        <div class="col-12">
            <div class="form-group">
                <label class="form-label">Name: <span class="text-danger">*</span></label>
                <input type="text" name="name" placeholder="Name" class="form-control" value="{{ $mode->name }}" />
            </div>
        </div>

        <div class="col-12">
            <div class="form-group">
                <label class="form-label">Description:</label>
                <textarea name="description" placeholder="Description" class="form-control" rows="4">{{ $mode->description }}</textarea>
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar mt-2">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Update</button>
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        $('.select2').select2();
    });
</script>
