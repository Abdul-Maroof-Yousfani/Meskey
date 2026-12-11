{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page">
<form id="ajaxSubmit" class="form" method="POST" action="{{ route('export-payment-intimation.store') }}" autocomplete="off" enctype="multipart/form-data">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.export-payment-intimation.list') }}" />
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label" for="customer_id">Buyer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="customer_id" class="form-control select2" style="width: 100%" required>
                            <option value="">Select Buyer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->unique_no ? ' (' . $customer->unique_no . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label" for="form_e_ids">Form-E <span class="text-danger">*</span></label>
                        <select name="form_e_ids[]" id="form_e_ids" class="form-control select2" style="width: 100%" multiple
                            data-placeholder="Select Form-E" required>
                        </select>
                    </div>
                </div>

                @include('management.export.payment-intimation._deposits', ['banks' => $banks, 'deposits' => []])
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar mt-2">
        <div class="col-12 text-right">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%'
        });

        // Buyer -> us ke saare Form-E (multi-select)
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
