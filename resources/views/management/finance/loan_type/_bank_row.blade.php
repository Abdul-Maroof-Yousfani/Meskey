{{-- $index: row key, $row: saved LoanTypeBank or null. Account options are filled by the script --}}
<div class="card border mb-1 lt-bank-row">
    <div class="card-body p-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <strong>Bank #<span class="lt-bank-no">1</span></strong>
            <button type="button" class="btn btn-sm btn-outline-danger lt-remove-bank" title="Remove">
                <i class="ft-x"></i>
            </button>
        </div>

        <div class="form-group mb-1">
            <label>Bank:</label>
            <select name="banks[{{ $index }}][master_bank_id]" class="form-control lt-select lt-bank">
                <option value="">Select Bank</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" {{ $row?->master_bank_id == $bank->id ? 'selected' : '' }}>
                        {{ $bank->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-1">
            <label>Liability Account:</label>
            <select name="banks[{{ $index }}][liability_account_id]" class="form-control lt-select lt-liability"
                data-saved="{{ $row?->liability_account_id }}">
                <option value="">Select Liability Account</option>
            </select>
        </div>

        <div class="form-group mb-1">
            <label>Markup Account:</label>
            <select name="banks[{{ $index }}][markup_account_id]" class="form-control lt-select lt-markup"
                data-saved="{{ $row?->markup_account_id }}">
                <option value="">Select Markup Account</option>
            </select>
        </div>
    </div>
</div>
