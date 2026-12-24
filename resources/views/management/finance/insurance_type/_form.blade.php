<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Name:<span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" maxlength="150"
                placeholder="e.g. Fire & Allied Perils, Stock, Motor, Marine" value="{{ $type->name ?? '' }}" />
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Description:</label>
            <textarea name="description" class="form-control" rows="3">{{ $type->description ?? '' }}</textarea>
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Status:<span class="text-danger">*</span></label>
            <select name="status" class="form-control">
                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $val => $label)
                    <option value="{{ $val }}" {{ ($type->status ?? 'active') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
