{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page">
<form id="ajaxSubmit" class="form" method="POST" action="{{ route('export-payment-intimation.update', $payment_intimation->id) }}" autocomplete="off" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.export-payment-intimation.list') }}" />
    @php
        $isVerified = $payment_intimation->status === 'verified';
        $isLocked = $isVerified || !$payment_intimation->canBeManaged();
        $selectedFormEIds = $payment_intimation->formEs->pluck('id')->map(fn ($id) => (int) $id)->all();
        // Saved Form-E jo ab buyer ki list me na hon, wo bhi dikhen
        $formEOptions = collect($formEs);
        foreach ($payment_intimation->formEs as $savedFormE) {
            if (!$formEOptions->contains('id', $savedFormE->id)) {
                $savedCurrency = $savedFormE->exportOrder?->currency;
                $formEOptions->push([
                    'id' => $savedFormE->id,
                    'text' => $savedFormE->form_e_no ?: ('Form-E #' . $savedFormE->id),
                    'currency' => $savedCurrency ? ($savedCurrency->currency_code ?: $savedCurrency->currency_name) : null,
                    'bank_id' => \App\Http\Controllers\Export\PaymentIntimationController::formEBankId($savedFormE),
                ]);
            }
        }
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
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label" for="form_e_ids">Form-E <span class="text-danger">*</span></label>
                        <select name="form_e_ids[]" id="form_e_ids" class="form-control select2" style="width: 100%" multiple
                            data-placeholder="Select Form-E" required>
                            @foreach ($formEOptions as $option)
                                <option value="{{ $option['id'] }}" data-currency="{{ $option['currency'] ?? '' }}" data-bank-id="{{ $option['bank_id'] ?? '' }}" {{ in_array((int) $option['id'], $selectedFormEIds, true) ? 'selected' : '' }}>{{ $option['text'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @include('management.export.payment-intimation._deposits', ['banks' => $banks, 'deposits' => $payment_intimation->deposits, 'isLocked' => $isLocked, 'currency' => $payment_intimation->export_currency])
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

        // Buyer badla -> us ke Form-E (pehle selected hat jate hain)
        $('#customer_id').on('change', function() {
            const customer_id = $(this).val();
            const $formEs = $('#form_e_ids');
            $formEs.empty().trigger('change');

            if (customer_id) {
                $.ajax({
                    url: '{{ route('get.export-payment-intimation.form-es') }}',
                    type: 'GET',
                    data: { customer_id: customer_id },
                    success: function(response) {
                        response.forEach(function(formE) {
                            $formEs.append($(new Option(formE.text, formE.id, false, false)).attr('data-currency', formE.currency || '').attr('data-bank-id', formE.bank_id || ''));
                        });
                        $formEs.trigger('change');
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                    }
                });
            }
        });
    });
</script>
</div>
