{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page">
<form id="ajaxSubmit" class="form" method="POST" action="{{ route('export-payment-intimation.update', $payment_intimation->id) }}" autocomplete="off" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.export-payment-intimation.list') }}" />
    @php
        $isVerified = $payment_intimation->status === 'verified';
        $isLocked = $isVerified || !$payment_intimation->canBeManaged();
        // Purani row jis ka Form-E save nahi tha (pehle Form-E upar multi-select me hote the)
        $hasRowWithoutFormE = $payment_intimation->deposits->contains(fn ($dep) => !$dep->export_form_e_id);
    @endphp
    @if($isVerified)
        <div class="alert alert-info">This payment intimation is verified and can no longer be edited.</div>
    @elseif($isLocked)
        <div class="alert alert-info">Only the user who created this payment intimation can edit it. You can change the status only.</div>
    @endif
    {{-- Locked: every input, select and button inside is disabled --}}
    <fieldset id="paymentIntimationFields" {{ $isLocked ? 'disabled' : '' }}>
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label" for="customer_id">Buyer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="customer_id" class="form-control select2" style="width: 100%" required>
                            <option value="">Select Buyer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" {{ $payment_intimation->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->name }}{{ $customer->unique_no ? ' (' . $customer->unique_no . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if($hasRowWithoutFormE && !$isLocked)
                    <div class="col-md-12">
                        <div class="alert alert-warning py-1">Please select the Form-E in every row.</div>
                    </div>
                @endif

                {{-- Form-E har row me. Remaining me is intimation ki apni amount nahi ginni (excludeId) --}}
                @include('management.export.payment-intimation._deposits', [
                    'banks' => $banks,
                    'deposits' => $payment_intimation->deposits,
                    'formEOptions' => $formEs,
                    'excludeId' => $payment_intimation->id,
                    'isLocked' => $isLocked,
                    'currency' => $payment_intimation->export_currency,
                ])
            </div>
        </div>
    </div>
    </fieldset>

    {{-- Outside the fieldset: a verifier who did not create the record can change only this --}}
    @if($payment_intimation->canChangeStatus())
    <div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
            <select name="status" id="status" class="form-control select2" style="width: 100%" required {{ $isVerified ? 'disabled' : '' }}>
                @foreach (\App\Models\Sales\PaymentIntimation::STATUSES as $value => $label)
                    <option value="{{ $value }}" {{ ($payment_intimation->status ?? 'pending') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    </div>
    @endif

    <div class="row bottom-button-bar mt-2">
        <div class="col-12 text-right">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            @if(!$isVerified)
            <button type="submit" class="btn btn-primary submitbutton">Update</button>
            @endif
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        // select2 ignores a disabled fieldset, so disable the selects themselves
        $('#paymentIntimationFields:disabled select').prop('disabled', true);

        $('.select2').select2({
            width: '100%'
        });
        // Buyer badla -> Form-E: _deposits partial me
    });
</script>
</div>
