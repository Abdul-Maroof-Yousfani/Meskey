{{-- $index: row key, $row: saved LoanTypeBank or null, $locked: bank has an active loan of this type.
     Account options are filled by the script --}}
@php
    $field = fn($name) => $locked ? '' : 'name="banks[' . $index . '][' . $name . ']"';
@endphp
<div class="card border mb-1 lt-bank-row">
    <div class="card-body p-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <strong>Bank #<span class="lt-bank-no">1</span></strong>
            @if ($locked)
                <span class="badge badge-warning">Active Loan</span>
            @else
                <button type="button" class="btn btn-sm btn-outline-danger lt-remove-bank" title="Remove">
                    <i class="ft-x"></i>
                </button>
            @endif
        </div>

        @if ($locked)
            {{-- Disabled dropdowns are not submitted, so the saved values are sent from here --}}
            @foreach (['master_bank_id', 'liability_account_id', 'markup_account_id'] as $name)
                <input type="hidden" name="banks[{{ $index }}][{{ $name }}]" value="{{ $row->{$name} }}" />
            @endforeach
            <small class="text-muted d-block mb-1">This bank has a loan of this type that is not closed yet, so it
                cannot be changed or removed.</small>
        @endif

        <div class="form-group mb-1">
            <label>Bank:</label>
            <select {!! $field('master_bank_id') !!} class="form-control lt-select lt-bank" @disabled($locked)>
                <option value="">Select Bank</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" {{ $row?->master_bank_id == $bank->id ? 'selected' : '' }}>
                        {{ $bank->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-1">
            <label>Liability Account:</label>
            <select {!! $field('liability_account_id') !!} class="form-control lt-select lt-liability" @disabled($locked)
                data-saved="{{ $row?->liability_account_id }}">
                <option value="">Select Liability Account</option>
            </select>
        </div>

        <div class="form-group mb-1">
            <label>Markup Account:</label>
            <select {!! $field('markup_account_id') !!} class="form-control lt-select lt-markup" @disabled($locked)
                data-saved="{{ $row?->markup_account_id }}">
                <option value="">Select Markup Account</option>
            </select>
        </div>
    </div>
</div>
