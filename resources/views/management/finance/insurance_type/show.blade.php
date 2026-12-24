<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Name:</label>
            <input type="text" class="form-control" value="{{ $type->name }}" disabled>
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Description:</label>
            <textarea class="form-control" rows="3" disabled>{{ $type->description }}</textarea>
        </div>
    </div>
    <div class="col-md-12">
        <label>Status:</label>
        @include('management.finance.insurance_shared._status_badge', ['status' => $type->status])
    </div>
</div>
@include('management.finance.insurance_shared._form_buttons')
