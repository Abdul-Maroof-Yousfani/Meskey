{{--
    Form-E wise rows: Form-E, Bank, Payment Deposit, Attachment.
    Har Form-E ka amount (qty x rate) aur remaining row me dikhta hai; remaining se zyada save nahi hota (server bhi check karta hai).
    $banks, $deposits (saved, edit), $formEOptions (controller formEOptions), $excludeId (edit: is intimation ki id), $isLocked
--}}
@php
    $deposits = collect($deposits ?? []);
    $isLocked = $isLocked ?? false;
    $formEOptions = collect($formEOptions ?? []);
    $excludeId = $excludeId ?? null;
@endphp
<style>
    .deposit-row .fe-amount-info { font-size: 0.75rem; line-height: 1.35; margin-top: 4px; }
    .deposit-row .fe-amount-info .fe-remaining { font-weight: 600; }
    .deposit-row .fe-amount-info.fe-over .fe-remaining { color: #d32f2f; }
    .deposit-row .deposit-amount.is-over { border-color: #d32f2f; background-color: #fdecea; }
</style>

<div class="col-md-12 mt-2 mb-2">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <label class="form-label font-weight-bold mb-0">Form-E, Bank & Payment Deposit <span class="text-danger">*</span></label>
        @if(!$isLocked)
        <button type="button" class="btn btn-primary btn-sm" id="addDepositBtn">
            <i class="ft-plus"></i> Add
        </button>
        @endif
    </div>
    <div id="depositContainer">
        @foreach($deposits->isEmpty() ? [null] : $deposits as $index => $deposit)
            <div class="row deposit-row align-items-start mb-2">
                <div class="col-md-3">
                    @if($deposit)
                        <input type="hidden" name="deposits[{{ $index }}][id]" value="{{ $deposit->id }}">
                    @endif
                    <div class="form-group mb-0">
                        <label class="form-label">Form-E <span class="text-danger">*</span></label>
                        <select name="deposits[{{ $index }}][form_e_id]" class="form-control select2 deposit-form-e" style="width: 100%" required>
                            <option value="">Select Form-E</option>
                            @foreach ($formEOptions as $option)
                                <option value="{{ $option['id'] }}" {{ $deposit && (int) $deposit->export_form_e_id === (int) $option['id'] ? 'selected' : '' }}>{{ $option['text'] }}</option>
                            @endforeach
                        </select>
                        <small class="fe-amount-info d-block text-muted"></small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label class="form-label">Bank <span class="text-danger">*</span></label>
                        <select name="deposits[{{ $index }}][bank_id]" class="form-control select2 deposit-bank" style="width: 100%" required>
                            <option value="">Select Bank</option>
                            @foreach ($banks as $bank)
                                <option value="{{ $bank->id }}" {{ $deposit && $deposit->bank_id == $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }} - {{ $bank->account_no }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group mb-0">
                        <label class="form-label">Payment Deposit <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" class="form-control deposit-amount" name="deposits[{{ $index }}][payment_deposit]" value="{{ $deposit->payment_deposit ?? '' }}" required placeholder="Enter amount">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label class="form-label">Attachment</label>
                        <input type="file" class="form-control" name="deposits[{{ $index }}][attachment]">
                        @if($deposit && $deposit->attachment)
                            <small class="mt-1 d-block"><a href="{{ asset($deposit->attachment) }}" target="_blank">View Current Attachment</a></small>
                        @endif
                    </div>
                </div>
                <div class="col-md-1 text-center" style="padding-top: 24px;">
                    <button type="button" class="btn btn-danger btn-sm remove-deposit-btn {{ $isLocked || $deposits->count() <= 1 ? 'd-none' : '' }}" title="Remove Row">
                        <i class="ft-trash-2"></i>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="col-md-6">
    <div class="form-group">
        <label class="form-label">Total Payment Deposit</label>
        <input type="text" class="form-control" id="total_payment_deposit_display" readonly value="0.00" style="background-color: #f8f9fa; font-weight: bold;">
    </div>
</div>
<div class="col-md-6">
    <div class="form-group">
        <label class="form-label">Currency <small class="text-muted">(from Export Order of the Form-E)</small></label>
        <input type="text" class="form-control" id="pi_currency_display" readonly value="{{ $currency ?? '' }}"
            placeholder="Select Form-E" style="background-color: #f8f9fa; font-weight: bold;">
        <small class="text-danger d-none" id="pi_currency_warning">Selected Form-E have different currencies. Please select Form-E of one currency.</small>
    </div>
</div>

<script>
    $(document).ready(function() {
        let depositIndex = {{ max(1, $deposits->count()) }};
        const isLocked = @json($isLocked);
        const formEsUrl = @json(route('get.export-payment-intimation.form-es'));
        const excludeId = @json($excludeId);
        const bankOptions = `<option value="">Select Bank</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ e($bank->bank_name) }} - {{ e($bank->account_no) }}</option>@endforeach`;

        // Buyer ke Form-E: [id, text, currency, bank_id, qty, rate, total_amount, intimated, remaining]
        // remaining = Form-E amount - pehle ki intimation (edit me ye wali nahi ginni)
        let formEOptions = @json($formEOptions->values());

        function formEById(id) {
            return formEOptions.find(f => String(f.id) === String(id)) || null;
        }

        function fmt(n) {
            return (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function formEOptionsHtml() {
            const $wrap = $('<select>').append($('<option>').val('').text('Select Form-E'));
            formEOptions.forEach(f => $wrap.append($('<option>').val(f.id).text(f.text)));
            return $wrap.html();
        }

        // ---------- rows ----------
        $('#addDepositBtn').on('click', function() {
            let $row = $(`
                <div class="row deposit-row align-items-start mb-2">
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Form-E <span class="text-danger">*</span></label>
                            <select name="deposits[${depositIndex}][form_e_id]" class="form-control select2 deposit-form-e" style="width: 100%" required>${formEOptionsHtml()}</select>
                            <small class="fe-amount-info d-block text-muted"></small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Bank <span class="text-danger">*</span></label>
                            <select name="deposits[${depositIndex}][bank_id]" class="form-control select2 deposit-bank" style="width: 100%" required>${bankOptions}</select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="form-label">Payment Deposit <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" class="form-control deposit-amount" name="deposits[${depositIndex}][payment_deposit]" required placeholder="Enter amount">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Attachment</label>
                            <input type="file" class="form-control" name="deposits[${depositIndex}][attachment]">
                        </div>
                    </div>
                    <div class="col-md-1 text-center" style="padding-top: 24px;">
                        <button type="button" class="btn btn-danger btn-sm remove-deposit-btn" title="Remove Row">
                            <i class="ft-trash-2"></i>
                        </button>
                    </div>
                </div>
            `);
            $('#depositContainer').append($row);
            $row.find('.select2').select2({ width: '100%' });
            depositIndex++;
            updateRemoveButtons();
            refreshAll();
        });

        $('#depositContainer').on('click', '.remove-deposit-btn', function() {
            $(this).closest('.deposit-row').remove();
            updateRemoveButtons();
            refreshAll();
        });

        $('#depositContainer').on('input', '.deposit-amount', refreshAll);

        $('#depositContainer').on('change', '.deposit-form-e', function() {
            autoSelectBank($(this).closest('.deposit-row'));
            refreshAll();
        });

        function updateRemoveButtons() {
            if (isLocked) return;
            let rows = $('#depositContainer .deposit-row');
            rows.find('.remove-deposit-btn').toggleClass('d-none', rows.length <= 1);
        }

        // ---------- total, currency, Form-E amount / remaining ----------
        function enteredByFormE() {
            const sums = {};
            $('#depositContainer .deposit-row').each(function() {
                const feId = $(this).find('.deposit-form-e').val();
                if (!feId) return;
                sums[feId] = (sums[feId] || 0) + (parseFloat($(this).find('.deposit-amount').val()) || 0);
            });
            return sums;
        }

        function refreshAll() {
            // total
            let total = 0;
            $('#depositContainer .deposit-amount').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $('#total_payment_deposit_display').val(total.toFixed(2));

            // currency (sab rows ke Form-E ki ek honi chahiye)
            const codes = [];
            $('#depositContainer .deposit-form-e').each(function() {
                const fe = formEById($(this).val());
                if (!fe) return;
                const code = fe.currency || '';
                if (!codes.includes(code)) codes.push(code);
            });
            if (codes.length) {
                $('#pi_currency_display').val(codes.map(c => c || 'No currency').join(', '));
            } else if (formEOptions.length) {
                $('#pi_currency_display').val('');
            }
            $('#pi_currency_warning').toggleClass('d-none', codes.length <= 1);

            // har row: Form-E amount + remaining (is form ki saari rows us Form-E ki minus karke)
            const entered = enteredByFormE();
            $('#depositContainer .deposit-row').each(function() {
                const $row = $(this);
                const $info = $row.find('.fe-amount-info');
                const fe = formEById($row.find('.deposit-form-e').val());

                if (!fe) {
                    $info.removeClass('fe-over').html('');
                    $row.find('.deposit-amount').removeClass('is-over');
                    return;
                }

                const cur = fe.currency ? ' ' + fe.currency : '';
                const left = Math.round((Number(fe.remaining) - (entered[fe.id] || 0)) * 100) / 100;
                const over = left < 0;

                $info.toggleClass('fe-over', over).html(
                    'Amount: <b>' + fmt(fe.total_amount) + cur + '</b> (' + fmt(fe.qty) + ' MT &times; ' + fmt(fe.rate) + ')' +
                    (Number(fe.intimated) > 0 ? '<br>Already intimated: ' + fmt(fe.intimated) + cur : '') +
                    '<br><span class="fe-remaining">' + (over
                        ? 'Exceeds remaining by ' + fmt(-left) + cur
                        : 'Remaining: ' + fmt(left) + cur) + '</span>'
                );
                $row.find('.deposit-amount').toggleClass('is-over', over);
            });
        }

        // Koi Form-E amount se zyada ho to save hi na ho (server bhi check karta hai)
        function exceededFormEs() {
            const entered = enteredByFormE();
            return Object.keys(entered).map(formEById).filter(fe => fe && entered[fe.id] > Number(fe.remaining) + 0.009);
        }

        $('#depositContainer').closest('form').on('submit', function(e) {
            if (isLocked) return; // sirf status badal raha hai, server check karta hai
            const over = exceededFormEs();
            if (!over.length) return;

            e.preventDefault();
            e.stopImmediatePropagation();
            e.stopPropagation(); // global #ajaxSubmit handler tak na jaye

            const entered = enteredByFormE();
            const msg = over.map(fe => (fe.text.split(' | ')[0]) + ': remaining ' + fmt(fe.remaining) + (fe.currency ? ' ' + fe.currency : '')
                + ', entered ' + fmt(entered[fe.id])).join('<br>');
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Amount exceeds Form-E', html: 'Payment cannot exceed the Form-E amount.<br>' + msg });
            } else {
                alert('Payment cannot exceed the Form-E amount.\n' + msg.replace(/<br>/g, '\n'));
            }
        });

        // ---------- Bank: Form-E ke Export Order ka Beneficiary Bank ----------
        // Sirf khali ya pehle auto-select hua bank bharta hai; user ka chuna hua bank nahi badalta.
        let autoSettingBank = false;

        function autoSelectBank($row) {
            const $select = $row.find('.deposit-bank');
            if ($select.prop('disabled') || ($select.val() && !$select.data('auto-bank'))) return;

            const fe = formEById($row.find('.deposit-form-e').val());
            const bankId = fe && fe.bank_id ? String(fe.bank_id) : '';
            if (bankId && !$select.find('option[value="' + bankId + '"]').length) return; // inactive bank

            autoSettingBank = true;
            $select.val(bankId).trigger('change');
            autoSettingBank = false;
            $select.data('auto-bank', !!bankId);
        }

        $('#depositContainer').on('change', '.deposit-bank', function() {
            if (!autoSettingBank) $(this).removeData('auto-bank');
        });

        // ---------- Buyer badla -> us ke Form-E har row me (pehle chune hue hat jate hain) ----------
        $('#customer_id').on('change', function() {
            const customerId = $(this).val();
            formEOptions = [];
            resetFormESelects();

            if (!customerId) return;

            $.ajax({
                url: formEsUrl,
                type: 'GET',
                data: { customer_id: customerId, exclude_id: excludeId || '' },
                success: function(response) {
                    formEOptions = response || [];
                    resetFormESelects();
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                }
            });
        });

        function resetFormESelects() {
            const html = formEOptionsHtml();
            $('#depositContainer .deposit-form-e').each(function() {
                $(this).html(html).val('').trigger('change.select2');
            });
            refreshAll();
        }

        refreshAll();
    });
</script>
