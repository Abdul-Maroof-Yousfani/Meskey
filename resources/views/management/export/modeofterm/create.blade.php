@include('management.export.modeofterm.partials.styles')

<form action="{{ route('modeofterms.store') }}" method="POST" id="ajaxSubmit" autocomplete="off" class="mot-form">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.modes') }}" />

    <div class="mot-form-title"><i class="ft-file-text"></i> Mode Of Term Details</div>

    <div class="row">
        <div class="col-12 col-md-6">
            <div class="form-group">
                <label>Company: <span class="text-danger">*</span></label>
                <select name="company" class="form-control select2">
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="form-group">
                <label>Status: <span class="text-danger">*</span></label>
                <select class="form-control select2" name="status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="col-12">
            <div class="form-group">
                <label class="form-label">Name: <span class="text-danger">*</span></label>
                <input type="text" name="name" placeholder="e.g. Advance Payment, LC at Sight" class="form-control" />
            </div>
        </div>

        <div class="col-12">
            <div class="form-group">
                <label class="form-label">Description:</label>
                <textarea name="description" placeholder="Description" class="form-control" rows="4"></textarea>
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar mt-2">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        $('.select2').select2();
    });
</script>
