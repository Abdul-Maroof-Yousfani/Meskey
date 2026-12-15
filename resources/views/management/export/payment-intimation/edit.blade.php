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

    {{-- Status: buttons se (confirm popup), save ke saath nahi jata --}}
    @php
        $currentStatus = $payment_intimation->status ?: 'pending';
        $statusButtons = [
            'pending' => ['class' => 'warning', 'icon' => 'ft-clock', 'hint' => 'Payment not received yet'],
            'not_verified' => ['class' => 'secondary', 'icon' => 'ft-help-circle', 'hint' => 'Payment received, not verified yet'],
            'verified' => ['class' => 'success', 'icon' => 'ft-check-circle', 'hint' => 'Payment received and confirmed'],
            'rejected' => ['class' => 'danger', 'icon' => 'ft-x-circle', 'hint' => 'Amount is released, a new intimation can be made'],
        ];
    @endphp
    <div class="row">
        <div class="col-md-12">
            <div class="pi-status-box" id="piStatusBox"
                data-url="{{ route('export-payment-intimation.status', $payment_intimation->id) }}"
                data-status="{{ $currentStatus }}">
                <div class="pi-status-head">
                    <span class="form-label mb-0 font-weight-bold">Status</span>
                    <span class="badge badge-{{ $statusButtons[$currentStatus]['class'] ?? 'warning' }} pi-status-current">{{ $payment_intimation->status_label }}</span>
                </div>
                @if($payment_intimation->canChangeStatus() && !$isVerified)
                    <div class="pi-status-buttons">
                        @foreach (\App\Models\Sales\PaymentIntimation::STATUSES as $value => $label)
                            @php $btn = $statusButtons[$value] ?? ['class' => 'primary', 'icon' => 'ft-circle', 'hint' => '']; @endphp
                            <button type="button"
                                class="btn btn-sm pi-status-btn {{ $currentStatus === $value ? 'btn-' . $btn['class'] . ' is-current' : 'btn-outline-' . $btn['class'] }}"
                                data-status="{{ $value }}" data-label="{{ $label }}" data-class="{{ $btn['class'] }}"
                                title="{{ $btn['hint'] }}" {{ $currentStatus === $value ? 'disabled' : '' }}>
                                <i class="{{ $btn['icon'] }}"></i> {{ $label }}
                            </button>
                        @endforeach
                    </div>
                @elseif($isVerified)
                    <small class="text-muted">Verified is final, the status can no longer be changed.</small>
                @endif
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar mt-2">
        <div class="col-12 text-right">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            @if(!$isLocked)
            <button type="submit" class="btn btn-primary submitbutton">Update</button>
            @endif
        </div>
    </div>
</form>

<style>
    .pi-status-box { border: 1px solid #e3e8ef; border-radius: 6px; background: #f8fafc; padding: 10px 12px; margin-bottom: 10px; }
    .pi-status-head { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
    .pi-status-head .pi-status-current { font-size: 0.78rem; padding: 4px 10px; }
    .pi-status-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
    .pi-status-buttons .pi-status-btn { display: inline-flex; align-items: center; gap: 5px; font-weight: 600; padding: 5px 12px; border-radius: 4px; }
    .pi-status-buttons .pi-status-btn.is-current { opacity: 1; cursor: default; box-shadow: 0 0 0 2px rgba(0, 0, 0, .08); }
    .swal2-container { z-index: 100000 !important; }
</style>

<script>
    $(document).ready(function() {
        // select2 ignores a disabled fieldset, so disable the selects themselves
        $('#paymentIntimationFields:disabled select').prop('disabled', true);

        $('.select2').select2({
            width: '100%'
        });
        // Buyer badla -> Form-E: _deposits partial me

        // ---------- Status buttons: confirm -> sirf status badalta hai ----------
        const $statusBox = $('#piStatusBox');
        const statusClasses = { pending: 'warning', not_verified: 'secondary', verified: 'success', rejected: 'danger' };

        $statusBox.on('click', '.pi-status-btn', function() {
            const $btn = $(this);
            if ($btn.hasClass('is-current')) return;

            const status = $btn.data('status');
            const label = $btn.data('label');
            const notes = {
                verified: 'Payment will be marked as received and confirmed. After this the intimation can no longer be edited.',
                rejected: 'Its amount will be released on the Form-E and a new intimation can be made.',
                not_verified: 'Payment received, but not verified yet.',
                pending: 'Payment not received yet.'
            };

            $(document).off('focusin.bs.modal focusin.modal'); // modal focus-trap

            Swal.fire({
                icon: status === 'rejected' ? 'warning' : 'question',
                title: 'Change status to "' + label + '"?',
                text: notes[status] || '',
                showCancelButton: true,
                confirmButtonText: 'Yes, change',
                cancelButtonText: 'Cancel',
                confirmButtonColor: { pending: '#ff9800', not_verified: '#6c757d', verified: '#28a745', rejected: '#dc3545' }[status] || '#3085d6',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: function() {
                    return new Promise(function(resolve) {
                        $.ajax({
                            url: $statusBox.data('url'),
                            type: 'POST',
                            data: { status: status },
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            success: resolve,
                            error: function(xhr) {
                                const res = xhr.responseJSON || {};
                                let msg = res.error || res.message || 'Something went wrong';
                                if (res.errors) msg = Object.values(res.errors).map(e => e[0]).join('<br>');
                                Swal.showValidationMessage(msg);
                                resolve(false);
                            }
                        });
                    });
                }
            }).then(function(result) {
                if (!result.isConfirmed || !result.value) return;
                const res = result.value;

                // buttons + badge update
                $statusBox.data('status', res.status);
                $statusBox.find('.pi-status-current')
                    .attr('class', 'badge badge-' + (statusClasses[res.status] || 'warning') + ' pi-status-current')
                    .text(res.status_label);
                $statusBox.find('.pi-status-btn').each(function() {
                    const $b = $(this);
                    const cls = $b.data('class');
                    const isCurrent = $b.data('status') === res.status;
                    $b.removeClass('btn-' + cls + ' btn-outline-' + cls + ' is-current')
                        .addClass(isCurrent ? 'btn-' + cls + ' is-current' : 'btn-outline-' + cls)
                        .prop('disabled', isCurrent);
                });

                // Verified final: status buttons aur form band
                if (res.status === 'verified') {
                    $statusBox.find('.pi-status-buttons').replaceWith('<small class="text-muted">Verified is final, the status can no longer be changed.</small>');
                    $('#paymentIntimationFields').prop('disabled', true).find('select').prop('disabled', true);
                    $('.submitbutton').remove();
                }

                // list refresh
                const listUrl = $('#listRefresh').val();
                if (listUrl && $('#filteredData').length && typeof filterationCommon === 'function') {
                    filterationCommon(listUrl);
                }

                Swal.fire({ icon: 'success', title: 'Status changed', text: res.success, timer: 1600, showConfirmButton: false });
            });
        });
    });
</script>
</div>
