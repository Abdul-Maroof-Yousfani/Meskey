<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:<span class="text-danger">*</span></label>
            <select name="master_bank_id" class="form-control select2">
                <option value="">Select Bank</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" {{ ($limit->master_bank_id ?? null) == $bank->id ? 'selected' : '' }}>
                        {{ $bank->name }}{{ $bank->short_name ? ' (' . $bank->short_name . ')' : '' }}
                    </option>
                @endforeach
            </select>
            @if ($banks->isEmpty())
                <small class="text-muted">All banks already have a limit. Add a bank in Master &gt; Manage Banks.</small>
            @endif
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Limit:<span class="text-danger">*</span></label>
            <input type="number" name="limit_amount" class="form-control" step="0.01" min="0"
                placeholder="Max loan from this bank" value="{{ $limit->limit_amount ?? '' }}" />
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.select2').select2();
    });
</script>
