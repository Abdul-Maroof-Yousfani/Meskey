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
    // Other row ki currency (Form-E row ki currency Export Order se aati hai)
    $currencyOptions = \App\Http\Controllers\Export\PaymentIntimationController::currencyOptions(
        $deposits->pluck('currency_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all()
    );
@endphp
<style>
    .deposit-row .deposit-amount.is-over { border-color: #d32f2f; background-color: #fdecea; }

    /* Form-E amount / remaining strip (row ke neeche) */
    .fe-summary { margin-top: 8px; border: 1px solid #e3e8ef; border-radius: 6px; background: #f8fafc; padding: 8px 12px 10px; }
    .fe-summary.is-over { border-color: #f1b0b0; background: #fff5f5; }
    .fe-summary-items { display: flex; flex-wrap: wrap; gap: 6px 28px; }
    .fe-summary-item { display: flex; flex-direction: column; min-width: 120px; }
    .fe-summary-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: .03em; color: #8a94a6; font-weight: 600; }
    .fe-summary-value { font-size: 0.9rem; font-weight: 600; color: #2b3445; white-space: nowrap; }
    .fe-summary-sub { font-size: 0.7rem; color: #8a94a6; white-space: nowrap; }
    .fe-summary-item.is-remaining { margin-left: auto; text-align: right; }
    .fe-summary-item.is-remaining .fe-summary-value { font-size: 1rem; color: #1e8e3e; }
    .fe-summary.is-over .fe-summary-item.is-remaining .fe-summary-value { color: #d32f2f; }
    .fe-summary-bar { height: 5px; border-radius: 3px; background: #e3e8ef; margin-top: 8px; overflow: hidden; display: flex; }
    .fe-summary-bar span { display: block; height: 100%; }
    .fe-summary-bar .is-before { background: #90a4ae; }
    .fe-summary-bar .is-this { background: #3b82f6; }
    .fe-summary.is-over .fe-summary-bar .is-this { background: #d32f2f; }
    .fe-summary-note { font-size: 0.72rem; color: #8a94a6; margin-top: 6px; }
    @media (max-width: 767px) { .fe-summary-item.is-remaining { margin-left: 0; text-align: left; } }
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
                            {{-- Other: payment kisi Form-E ke against nahi (saved row ka export_form_e_id null) --}}
                            <option value="{{ \App\Http\Controllers\Export\PaymentIntimationController::OTHER_FORM_E }}" {{ $deposit && !$deposit->export_form_e_id ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>
                    {{-- Other row: currency (fixed to the Form-E currency when another row has a Form-E) --}}
                    @php $isOther = $deposit && !$deposit->export_form_e_id; @endphp
                    <div class="form-group mb-0 mt-1 deposit-currency-wrap {{ $isOther ? '' : 'd-none' }}">
                        <label class="form-label">Currency <span class="text-danger">*</span></label>
                        <select name="deposits[{{ $index }}][currency_id]" class="form-control select2 deposit-currency" style="width: 100%" {{ $isOther ? '' : 'disabled' }}>
                            <option value="">Select Currency</option>
                            @foreach ($currencyOptions as $currencyOption)
                                <option value="{{ $currencyOption->id }}" {{ $isOther && (int) $deposit->currency_id === (int) $currencyOption->id ? 'selected' : '' }}>{{ $currencyOption->currency_code ?: $currencyOption->currency_name }}</option>
                            @endforeach
                        </select>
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
                <div class="col-12"><div class="fe-summary d-none"></div></div>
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

        // Other: payment kisi Form-E ke against nahi (Form-E amount limit nahi lagti)
        const OTHER = @json(\App\Http\Controllers\Export\PaymentIntimationController::OTHER_FORM_E);

        // Currencies for the Other row: [{id, code}]
        const currencyList = @json($currencyOptions->map(fn ($c) => ['id' => $c->id, 'code' => $c->currency_code ?: $c->currency_name])->values());

        function currencyOptionsHtml() {
            const $wrap = $('<select>').append($('<option>').val('').text('Select Currency'));
            currencyList.forEach(c => $wrap.append($('<option>').val(c.id).text(c.code)));
            return $wrap.html();
        }

        function currencyCode(id) {
            const c = currencyList.find(c => String(c.id) === String(id));
            return c ? c.code : '';
        }

        // Currency of the first selected Form-E (Export Order), '' when no row has a Form-E with a currency
        function formECurrencyId() {
            let id = '';
            $('#depositContainer .deposit-form-e').each(function() {
                const fe = formEById($(this).val());
                if (!id && fe && fe.currency_id) id = String(fe.currency_id);
            });
            return id;
        }

        // Other row: currency select. With a Form-E in another row it is fixed to that Form-E's currency
        // (server sets the same); otherwise the user selects it.
        function syncOtherCurrency() {
            const fixedId = formECurrencyId();
            $('#depositContainer .deposit-row').each(function() {
                const $row = $(this);
                const isOther = $row.find('.deposit-form-e').val() === OTHER;
                const $wrap = $row.find('.deposit-currency-wrap');
                const $currency = $row.find('.deposit-currency');

                $wrap.toggleClass('d-none', !isOther);
                if (!$wrap.find('.deposit-currency-note').length) {
                    $wrap.append('<small class="text-muted d-block deposit-currency-note">Fixed to the currency of the selected Form-E</small>');
                }

                if (!isOther) {
                    $currency.prop('disabled', true);
                    return;
                }

                if (fixedId) {
                    if ($currency.val() !== fixedId) $currency.val(fixedId).trigger('change.select2');
                    $currency.prop('disabled', true);
                } else {
                    // No Form-E currency to follow: start with the first currency
                    if (!$currency.val() && currencyList.length) {
                        $currency.val(String(currencyList[0].id)).trigger('change.select2');
                    }
                    $currency.prop('disabled', isLocked);
                }
                $wrap.find('.deposit-currency-note').toggleClass('d-none', !fixedId);
            });
        }

        function formEOptionsHtml() {
            const $wrap = $('<select>').append($('<option>').val('').text('Select Form-E'));
            formEOptions.forEach(f => $wrap.append($('<option>').val(f.id).text(f.text)));
            $wrap.append($('<option>').val(OTHER).text('Other'));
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
                        </div>
                        <div class="form-group mb-0 mt-1 deposit-currency-wrap d-none">
                            <label class="form-label">Currency <span class="text-danger">*</span></label>
                            <select name="deposits[${depositIndex}][currency_id]" class="form-control select2 deposit-currency" style="width: 100%" disabled>${currencyOptionsHtml()}</select>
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
                    <div class="col-12"><div class="fe-summary d-none"></div></div>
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
        $('#depositContainer').on('change', '.deposit-currency', refreshAll);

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
            syncOtherCurrency();

            // total
            let total = 0;
            $('#depositContainer .deposit-amount').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $('#total_payment_deposit_display').val(total.toFixed(2));

            // currency (sab rows ke Form-E ki ek honi chahiye)
            const codes = [];
            $('#depositContainer .deposit-form-e').each(function() {
                let code;
                if ($(this).val() === OTHER) {
                    code = currencyCode($(this).closest('.deposit-row').find('.deposit-currency').val());
                    if (!code) return; // currency not selected yet
                } else {
                    const fe = formEById($(this).val());
                    if (!fe) return;
                    code = fe.currency || '';
                }
                if (!codes.includes(code)) codes.push(code);
            });
            if (codes.length) {
                $('#pi_currency_display').val(codes.map(c => c || 'No currency').join(', '));
            } else if (formEOptions.length) {
                $('#pi_currency_display').val('');
            }
            $('#pi_currency_warning').toggleClass('d-none', codes.length <= 1);

            // Har row ki apni strip. Ek Form-E kai rows me ho to upar se neeche chalta hisaab:
            // Already = pehle ki intimation + isi form ki upar wali rows (same Form-E), Remaining = is row ke baad
            const runningAbove = {}; // form_e_id => upar wali rows ka total
            $('#depositContainer .deposit-row').each(function() {
                const $row = $(this);
                const $box = $row.find('.fe-summary');
                const selected = $row.find('.deposit-form-e').val();
                const fe = formEById(selected);

                if (selected === OTHER) {
                    $row.find('.deposit-amount').removeClass('is-over');
                    $box.removeClass('d-none is-over').html(
                        '<div class="fe-summary-items">' +
                            '<div class="fe-summary-item">' +
                                '<span class="fe-summary-label">Other</span>' +
                                '<span class="fe-summary-sub">Payment not against any Form-E, no Form-E limit applies.</span>' +
                            '</div>' +
                            '<div class="fe-summary-item is-remaining">' +
                                '<span class="fe-summary-label">This Row</span>' +
                                '<span class="fe-summary-value text-dark">' + fmt(parseFloat($row.find('.deposit-amount').val()) || 0) + '</span>' +
                            '</div>' +
                        '</div>'
                    );
                    return;
                }

                if (!fe) {
                    $row.find('.deposit-amount').removeClass('is-over');
                    $box.addClass('d-none').empty();
                    return;
                }

                const rowAmount = parseFloat($row.find('.deposit-amount').val()) || 0;
                const aboveRows = runningAbove[fe.id] || 0;
                runningAbove[fe.id] = aboveRows + rowAmount;

                const cur = fe.currency ? ' ' + fe.currency : '';
                const total = Number(fe.total_amount) || 0;
                const before = (Number(fe.intimated) || 0) + aboveRows;     // is row se pehle
                const thisAmount = rowAmount;                                // sirf ye row
                const left = Math.round((Number(fe.remaining) - aboveRows - rowAmount) * 100) / 100;
                const over = left < 0;
                const pct = v => total > 0 ? Math.max(0, Math.min(100, v / total * 100)) : 0;

                $row.find('.deposit-amount').toggleClass('is-over', over);

                $box.toggleClass('is-over', over).removeClass('d-none').html(
                    '<div class="fe-summary-items">' +
                        '<div class="fe-summary-item">' +
                            '<span class="fe-summary-label">Form-E Amount</span>' +
                            '<span class="fe-summary-value">' + fmt(total) + cur + '</span>' +
                            '<span class="fe-summary-sub">' + fmt(fe.qty) + ' MT &times; ' + fmt(fe.rate) + '</span>' +
                        '</div>' +
                        '<div class="fe-summary-item">' +
                            '<span class="fe-summary-label">Already Intimated</span>' +
                            '<span class="fe-summary-value">' + fmt(before) + cur + '</span>' +
                            (aboveRows > 0 ? '<span class="fe-summary-sub">incl. ' + fmt(aboveRows) + cur + ' in rows above</span>' : '') +
                        '</div>' +
                        '<div class="fe-summary-item">' +
                            '<span class="fe-summary-label">This Row</span>' +
                            '<span class="fe-summary-value">' + fmt(thisAmount) + cur + '</span>' +
                        '</div>' +
                        '<div class="fe-summary-item is-remaining">' +
                            '<span class="fe-summary-label">' + (over ? 'Exceeds By' : 'Remaining') + '</span>' +
                            '<span class="fe-summary-value">' + fmt(over ? -left : left) + cur + '</span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="fe-summary-bar" title="Already intimated / this row">' +
                        '<span class="is-before" style="width:' + pct(before) + '%"></span>' +
                        '<span class="is-this" style="width:' + pct(Math.min(thisAmount, Math.max(0, total - before))) + '%"></span>' +
                    '</div>' +
                    (over ? '<div class="fe-summary-note text-danger">Payment cannot exceed the Form-E amount. Maximum allowed in this row: '
                        + fmt(Math.max(0, Number(fe.remaining) - aboveRows)) + cur + '</div>' : '')
                );
            });
        }

        // Koi Form-E amount se zyada ho to save hi na ho (server bhi check karta hai)
        function exceededFormEs() {
            const entered = enteredByFormE();
            return Object.keys(entered).map(formEById).filter(fe => fe && entered[fe.id] > Number(fe.remaining) + 0.009);
        }

        $('#depositContainer').closest('form').on('submit', function(e) {
            if (isLocked) return; // sirf status badal raha hai, server check karta hai

            // Other row (no Form-E in any row) needs its currency
            const missingCurrency = !formECurrencyId() && $('#depositContainer .deposit-row').filter(function() {
                return $(this).find('.deposit-form-e').val() === OTHER && !$(this).find('.deposit-currency').val();
            }).length > 0;
            if (missingCurrency) {
                e.preventDefault();
                e.stopImmediatePropagation();
                e.stopPropagation();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Currency required', text: 'Please select the currency for the Other row.' });
                } else {
                    alert('Please select the currency for the Other row.');
                }
                return;
            }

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
