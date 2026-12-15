@php
    $isEdit = $mode === 'edit';
    $bankOptions = $banks->map(fn ($bank) => [
        'id' => $bank->id,
        'label' => $bank->bank_name . ($bank->branch ? ' - ' . $bank->branch : '') . ($bank->account_no ? ' (' . $bank->account_no . ')' : ''),
    ])->values();
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<style>
    /* Nostro (charges) column: only shown on rows whose booking is with another bank than their E-Form */
    #fb-rate-lines:not(.fb-has-charges) .fb-charges-col { display: none; }
    #fb-rate-lines .fb-no-charges { color: #b0b8c4; }
    .forward-booking-drawer-form .fb-currency-badge { display: inline-block; min-width: 46px; padding: 2px 8px; border-radius: 4px; background: #eef4ff; color: #1d4ed8; font-weight: 700; font-size: 12px; text-align: center; }
</style>

<form class="forward-booking-drawer-form" id="ajaxSubmit" autocomplete="off" method="POST"
    action="{{ $isEdit ? route('forward-booking.realization.update', $realization->id) : route('forward-booking.realization.store') }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="fb-drawer-section-title">
        <span><i class="ft-check-square mr-1"></i> Realization Details</span>
        <small>Select Export Payment Intimations of one currency, then convert each of their E-Forms against forward bookings valid on the realization date (or Spot). Exchange rate lines and adjustments of an E-Form together cannot exceed what is left on that E-Form; the rest stays available for the next realization.</small>
    </div>

    {{-- Payment Detail --}}
    <div class="fb-drawer-panel">
        <div class="fb-panel-heading">Payment Detail</div>
        <div class="row">
            <div class="col-lg-7 form-group">
                <label for="fb-eforms">Export Payment Intimation <span class="text-danger">*</span></label>
                <select id="fb-eforms" class="form-control" multiple required></select>
                <small class="text-muted">Only verified intimations with an amount left are listed. After the first one, only the same currency can be added.</small>
            </div>
            <div class="col-lg-2 form-group">
                <label>Currency</label>
                <input type="text" id="fb-currency" class="form-control" value="" placeholder="From E-Form" readonly>
            </div>
            <div class="col-lg-3 form-group">
                <label for="fb-realization-date">Realization Date <span class="text-danger">*</span></label>
                <input id="fb-realization-date" name="realization_date" class="form-control" type="date" value="{{ $realizationDate }}" required>
                <small id="fb-date-bookings" class="text-muted">Only bookings whose Option to Expiry date covers this date are listed.</small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered fb-line-table" id="fb-eform-table">
                <colgroup>
                    <col style="width: 5%;">
                    <col style="width: 27%;">
                    <col style="width: 14%;">
                    <col style="width: 12%;">
                    <col style="width: 12%;">
                    <col style="width: 12%;">
                    <col style="width: 18%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">S.No</th>
                        <th>Payment Intimation / E-Form</th>
                        <th>Bank</th>
                        <th class="text-right">Remaining</th>
                        <th class="text-right">This Realization</th>
                        <th class="text-right">Left After</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot class="font-weight-bold">
                    <tr>
                        <td colspan="3" class="text-right">Total</td>
                        <td class="text-right" id="fb-eform-total">0.00</td>
                        <td class="text-right" id="fb-eform-used">0.00</td>
                        <td class="text-right" id="fb-eform-left">0.00</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Exchange Rate --}}
    <div class="fb-drawer-panel">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fb-panel-heading mb-0">Exchange Rate <span class="fb-currency-badge ml-1 fb-currency-text">-</span></div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="fb-add-rate-line"><i class="ft-plus mr-1"></i>Add More</button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered fb-line-table" id="fb-rate-lines">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">#</th>
                        <th style="width: 19%;">E-Form <span class="text-danger">*</span></th>
                        <th style="width: 26%;">Forward Booking <span class="text-danger">*</span></th>
                        <th style="width: 13%;">Amount <span class="text-danger">*</span></th>
                        <th style="width: 11%;">Exchange Rate <span class="text-danger">*</span></th>
                        <th style="width: 14%;">Exchange Rate Detail</th>
                        <th class="fb-charges-col" style="width: 10%;" title="Only when the booking bank is not the E-Form's bank">Nostro</th>
                        <th style="width: 4%;"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Adjustment Detail (optional) --}}
    <div class="fb-drawer-panel">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fb-panel-heading mb-0">Adjustment Detail <small class="text-muted font-weight-normal">(optional)</small></div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="fb-add-adjustment"><i class="ft-plus mr-1"></i>Add Adjustment</button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered fb-line-table" id="fb-adjustments">
                <colgroup>
                    <col style="width: 5%;">
                    <col style="width: 27%;">
                    <col style="width: 27%;">
                    <col style="width: 15%;">
                    <col style="width: 20%;">
                    <col style="width: 6%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>E-Form <span class="text-danger">*</span></th>
                        <th>Bank Account <span class="text-danger">*</span></th>
                        <th>Amount <span class="fb-currency-text"></span> <span class="text-danger">*</span></th>
                        <th>Detail</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="fb-no-adjustment">
                        <td colspan="6" class="text-center text-muted py-3">No adjustment. Use <strong>Add Adjustment</strong> to add a transfer request against an E-Form (it is deducted from that E-Form).</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="fb-totals">
            <div><span>Selected (remaining)</span><strong id="fb-total-eform">0.00</strong></div>
            <div><span>Converted</span><strong id="fb-total-lines">0.00</strong></div>
            <div><span>Nostro</span><strong id="fb-total-charges">0.00</strong></div>
            <div title="Deducted from the E-Form"><span>Adjustment</span><strong id="fb-total-adjustment">0.00</strong></div>
            <div><span>Left on E-Forms</span><strong id="fb-total-difference">0.00</strong></div>
        </div>
    </div>

    {{-- Overall remarks --}}
    <div class="fb-drawer-panel">
        <div class="form-group">
            <label for="fb-realization-remarks">Remarks</label>
            <textarea id="fb-realization-remarks" name="remarks" class="form-control" rows="3" maxlength="2000" placeholder="Overall remarks for this realization (optional)">{{ $realization->remarks }}</textarea>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
            @if ($isEdit)
                <a class="btn btn-info" target="_blank" title="Prints the saved realization" href="{{ route('forward-booking.realization-letter', ['id' => $realization->id]) }}"><i class="ft-printer mr-1"></i>Print Letter</a>
            @endif
            <button type="submit" class="btn btn-primary" id="fb-save-realization"><i class="ft-save mr-1"></i>{{ $isEdit ? 'Update Realization' : 'Save Realization' }}</button>
        </div>
    </div>
</form>

<script>
    (function () {
        var SELF = 'self';
        var EFORMS = @json($eforms);
        var SELECTED_EFORMS = @json($selectedEforms);
        var BOOKINGS = @json($bookings);
        var BANKS = @json($bankOptions);
        var INITIAL_LINES = @json($lines);
        var INITIAL_ADJUSTMENTS = @json($adjustments);

        var eformById = {};
        EFORMS.forEach(function (e) { eformById[String(e.payment_intimation_id)] = e; });
        var bookingById = {};
        BOOKINGS.forEach(function (b) { bookingById[String(b.id)] = b; });

        var $eforms = $('#fb-eforms');
        var $date = $('#fb-realization-date');
        var $lineTable = $('#fb-rate-lines');
        var $lineBody = $lineTable.find('tbody');
        var $adjBody = $('#fb-adjustments tbody');
        var remarksById = {};

        var money = function (value) {
            return (parseFloat(value) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        var round2 = function (value) { return Math.round((parseFloat(value) || 0) * 100) / 100; };
        var esc = function (value) { return $('<div>').text(value == null ? '' : value).html(); };
        var option = function (value, text) { return $('<option>', { value: value, text: text }); };

        // ---------- Payment Detail ----------
        EFORMS.forEach(function (e) {
            remarksById[e.payment_intimation_id] = e.remarks || '';
            option(e.payment_intimation_id,
                e.reference + ' | ' + e.sub_reference + ' | ' + e.bank_label + ' | ' + e.currency + ' ' + money(e.available) + ' left of ' + money(e.total))
                .prop('selected', SELECTED_EFORMS.indexOf(e.payment_intimation_id) !== -1)
                .appendTo($eforms);
        });

        function selectedEforms() {
            return ($eforms.val() || []).map(function (id) { return eformById[String(id)]; }).filter(Boolean);
        }

        // The first selected E-Form fixes the currency of the whole form.
        function currentCurrency() {
            var selected = selectedEforms();
            return selected.length ? selected[0].currency : '';
        }

        function lockCurrency() {
            var currency = currentCurrency();
            $eforms.find('option').each(function () {
                var e = eformById[$(this).val()];
                $(this).prop('disabled', !!currency && e.currency !== currency && !this.selected);
            });
            $('#fb-currency').val(currency);
            $('.fb-currency-text').text(currency || '-');
        }

        // Form-Es of the selected intimations, each with its intimation: { key, form_e_no, total, available, eform }.
        function selectedFormEs() {
            var list = [];
            selectedEforms().forEach(function (e) {
                (e.form_es || []).forEach(function (f) {
                    list.push($.extend({}, f, { eform: e }));
                });
            });
            return list;
        }

        function formEByKey(key) {
            return selectedFormEs().filter(function (f) { return f.key === String(key || ''); })[0] || null;
        }

        // One row per Form-E of each selected intimation; the intimation's remarks span its Form-E rows.
        function renderEforms() {
            var eforms = selectedEforms();
            var $tbody = $('#fb-eform-table tbody').empty();
            var no = 0;

            if (!eforms.length) {
                $tbody.append('<tr><td colspan="7" class="text-center text-muted py-3">Select Export Payment Intimations to see their E-Forms and remaining amount.</td></tr>');
            }

            eforms.forEach(function (e, index) {
                var formEs = e.form_es || [];
                formEs.forEach(function (f, i) {
                    no++;
                    $tbody.append(
                        '<tr data-key="' + esc(f.key) + '" data-pi-id="' + e.payment_intimation_id + '">' +
                            '<td class="text-center fb-cell-middle">' + no + '</td>' +
                            '<td class="fb-cell-middle"><strong>' + esc(f.form_e_no) + '</strong><br><small class="text-muted">PI #' + e.payment_intimation_id + ' | ' + esc(e.sub_reference) + '</small></td>' +
                            '<td class="fb-cell-middle">' + esc(e.bank_label) + '</td>' +
                            '<td class="text-right fb-cell-middle text-nowrap">' + money(f.available) +
                                (f.total > f.available ? '<br><small class="text-muted">of ' + money(f.total) + '</small>' : '') + '</td>' +
                            '<td class="text-right fb-cell-middle text-nowrap fb-eform-used">0.00</td>' +
                            '<td class="text-right fb-cell-middle text-nowrap fb-eform-left">0.00</td>' +
                            (i === 0
                                ? '<td class="fb-cell-middle" rowspan="' + formEs.length + '">' +
                                    '<input type="hidden" name="eforms[' + index + '][payment_intimation_id]" value="' + e.payment_intimation_id + '">' +
                                    '<input type="text" class="form-control fb-eform-remarks" maxlength="255" placeholder="e.g. Full rice payment received"' +
                                    ' name="eforms[' + index + '][remarks]" data-pi-id="' + e.payment_intimation_id + '" value="' + esc(remarksById[e.payment_intimation_id]) + '"></td>'
                                : '') +
                        '</tr>'
                    );
                });
            });
        }

        $('#fb-eform-table').on('input', '.fb-eform-remarks', function () {
            remarksById[$(this).data('pi-id')] = $(this).val();
        });

        // E-Form choices on lines and adjustments: the Form-Es of the intimations selected above (picked by itself when only one).
        function fillEformSelect($select, selectedKey) {
            var formEs = selectedFormEs();
            var current = String(selectedKey != null ? selectedKey : ($select.val() || ''));
            if (!formEs.some(function (f) { return f.key === current; })) current = '';
            if (!current && formEs.length === 1) current = formEs[0].key;

            $select.empty().append(option('', 'Select E-Form'));
            formEs.forEach(function (f) {
                option(f.key, f.form_e_no + ' | PI #' + f.eform.payment_intimation_id + ' | Left ' + money(f.available))
                    .prop('selected', f.key === current)
                    .appendTo($select);
            });
            $select.trigger('change.select2');
        }

        // ---------- Exchange Rate ----------
        // Bookings in the form's currency and whose Option to Expiry date covers the realization date; "Spot" = rate without a booking.
        function bookingFits(b) {
            var currency = currentCurrency();
            var date = $date.val();
            return (!currency || b.currency === currency) && (!date || (date >= b.from && date <= b.to));
        }

        // Under the date: how many bookings (of the form's currency) cover the realization date.
        function showDateBookings() {
            var date = $date.val();
            var $hint = $('#fb-date-bookings').removeClass('text-muted text-danger text-success');
            if (!date) {
                $hint.addClass('text-muted').text('Select a date to list the bookings valid on it.');
                return;
            }
            var count = BOOKINGS.filter(function (b) { return bookingFits(b) && b.available > 0; }).length;
            $hint.addClass(count ? 'text-success' : 'text-danger').text(count
                ? count + ' forward booking(s) (Option to Expiry) cover this date.'
                : 'No forward booking (Option to Expiry) covers this date' + (currentCurrency() ? ' for ' + currentCurrency() : '') + ': use Spot.');
        }

        function fillBookingSelect($select, selectedId) {
            var $row = $select.closest('tr');
            var current = String(selectedId != null ? selectedId : ($select.val() || ''));
            $select.empty().append(option('', 'Select booking'));
            option(SELF, 'Spot (no forward booking)').prop('selected', current === SELF).appendTo($select);

            BOOKINGS.forEach(function (b) {
                // Fully realized / closed out bookings stay only on the line that already uses them.
                if (!bookingFits(b) || (b.available <= 0 && String(b.id) !== current)) return;
                option(b.id, b.label + ' | ' + b.bank_label + ' | Available ' + money(b.available) + ' ' + b.currency + ' | ' + b.period)
                    .prop('selected', String(b.id) === current)
                    .appendTo($select);
            });

            // The booking picked before no longer fits the currency/date: it is cleared, say why.
            var dropped = current && current !== SELF && bookingById[current] && !$select.find('option[value="' + current + '"]').length;
            $row.data('dropped-booking', dropped ? bookingById[current].label : (current ? null : $row.data('dropped-booking')));
            $select.trigger('change.select2');
        }

        function lineRowHtml() {
            return '<tr class="fb-rate-line">' +
                '<td class="fb-line-no fb-cell-middle text-center"></td>' +
                '<td><select class="form-control fb-line-eform" data-field="eform_key" required></select></td>' +
                '<td><select class="form-control fb-line-booking" data-field="forward_booking_id" required></select><small class="text-muted fb-line-hint"></small></td>' +
                '<td><input type="number" class="form-control fb-line-amount" data-field="amount" min="0.01" step="0.01" placeholder="0.00" required></td>' +
                '<td><input type="number" class="form-control fb-line-rate" data-field="rate" min="0.0001" step="0.0001" placeholder="0.00" required></td>' +
                '<td><input type="text" class="form-control fb-line-rate-detail" data-field="rate_detail" maxlength="255" placeholder="e.g. FX2622500064"></td>' +
                '<td class="fb-charges-col fb-cell-middle"><input type="number" class="form-control fb-line-charges" data-field="charges" min="0" step="0.01" placeholder="0.00"><span class="fb-no-charges">-</span></td>' +
                '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger fb-remove-rate-line" title="Remove line"><i class="ft-trash-2"></i></button></td>' +
            '</tr>';
        }

        function addLine(data) {
            data = data || {};
            var $row = $(lineRowHtml()).appendTo($lineBody);
            fillEformSelect($row.find('.fb-line-eform'), data.eform_key || '');
            fillBookingSelect($row.find('.fb-line-booking'), data.forward_booking_id != null ? data.forward_booking_id : '');
            $row.find('.fb-line-amount').val(data.amount || '');
            $row.find('.fb-line-rate').val(data.rate || '');
            $row.find('.fb-line-rate-detail').val(data.rate_detail || '');
            $row.find('.fb-line-charges').val(data.charges != null ? data.charges : '');
            fbSelect2($row.find('select'));
            fillLine($row);
            return $row;
        }

        // Hint, booking rate and the Nostro cell follow the row's booking and E-Form.
        function fillLine($row) {
            var bookingId = String($row.find('.fb-line-booking').val() || '');
            var booking = bookingById[bookingId];
            var formE = formEByKey($row.find('.fb-line-eform').val());
            var eform = formE ? formE.eform : null;
            var dropped = $row.data('dropped-booking');
            var $hint = $row.find('.fb-line-hint').removeClass('text-danger');

            // A forward booking fixes the exchange rate (its booked rate, locked); Spot is typed.
            var $rate = $row.find('.fb-line-rate');
            $rate.prop('readonly', !!booking).toggleClass('bg-light', !!booking)
                .attr('title', booking ? 'Booked rate of ' + booking.label : '');
            if (booking) {
                $rate.val(booking.rate);
            }

            if (bookingId === SELF) {
                $hint.text('Spot: type the exchange rate.');
            } else if (booking) {
                $hint.text('Booking rate ' + money(booking.rate) + ' | ' + booking.bank_label);
            } else if (dropped) {
                $hint.text(dropped + ' is not valid for this currency / date. Select again.').addClass('text-danger');
            } else {
                $hint.text('');
            }

            var needsCharges = !!(booking && eform && Number(booking.bank_id || 0) !== Number(eform.bank_id || 0));
            $row.toggleClass('fb-needs-charges', needsCharges);
            $row.find('.fb-line-charges').toggle(needsCharges).prop('disabled', !needsCharges);
            $row.find('.fb-no-charges').toggle(!needsCharges);
            $lineTable.toggleClass('fb-has-charges', $lineBody.find('.fb-needs-charges').length > 0);
        }

        // Picking a booking fills the amount: what is left on the booking after the other lines,
        // capped at what is left on the row's E-Form after its other lines and its adjustments.
        function autofillAmount($row, onlyIfEmpty) {
            var booking = bookingById[String($row.find('.fb-line-booking').val() || '')];
            if (!booking || (onlyIfEmpty && $row.find(".fb-line-amount").val())) return;

            var key = String($row.find('.fb-line-eform').val() || '');
            var formE = formEByKey(key);
            var bookingLeft = booking.available;
            var eformLeft = formE ? formE.available : null;

            $lineBody.find('.fb-rate-line').not($row).each(function () {
                var amount = parseFloat($(this).find('.fb-line-amount').val()) || 0;
                var charge = $(this).hasClass('fb-needs-charges') ? (parseFloat($(this).find('.fb-line-charges').val()) || 0) : 0;
                if (String($(this).find('.fb-line-booking').val() || '') === String(booking.id)) bookingLeft -= amount;
                if (formE && String($(this).find('.fb-line-eform').val() || '') === key) eformLeft -= amount + charge;
            });
            if (formE) {
                // Adjustments and Nostro on this row also come out of the E-Form.
                $adjBody.find('.fb-adjustment-row').each(function () {
                    if (String($(this).find('.fb-adj-eform').val() || '') === key) eformLeft -= parseFloat($(this).find('.fb-adj-amount').val()) || 0;
                });
                if ($row.hasClass('fb-needs-charges')) eformLeft -= parseFloat($row.find('.fb-line-charges').val()) || 0;
            }

            var amount = round2(Math.max(eformLeft === null ? bookingLeft : Math.min(bookingLeft, eformLeft), 0));
            $row.find('.fb-line-amount').val(amount > 0 ? amount.toFixed(2) : '');
        }

        function renumber($body, rowSelector, numberSelector) {
            $body.find(rowSelector).each(function (index) {
                $(this).find(numberSelector).text(index + 1);
            });
        }

        function refreshLineButtons() {
            renumber($lineBody, '.fb-rate-line', '.fb-line-no');
            $lineBody.find('.fb-remove-rate-line').prop('disabled', $lineBody.find('.fb-rate-line').length === 1);
        }

        // ---------- Adjustment Detail ----------
        function addAdjustment(data) {
            data = data || {};
            var $bank = $('<select class="form-control fb-adj-bank" data-field="bank_id" required></select>').append(option('', 'Select bank account'));
            BANKS.forEach(function (bank) {
                option(bank.id, bank.label).prop('selected', Number(bank.id) === Number(data.bank_id)).appendTo($bank);
            });

            var $row = $('<tr class="fb-adjustment-row">' +
                '<td class="fb-adj-no fb-cell-middle text-center"></td>' +
                '<td><select class="form-control fb-adj-eform" data-field="eform_key" required></select></td>' +
                '<td class="fb-adj-bank-cell"></td>' +
                '<td><input type="number" class="form-control fb-adj-amount" data-field="amount" min="0.01" step="0.01" placeholder="0.00" required></td>' +
                '<td><input type="text" class="form-control fb-adj-detail" data-field="detail" maxlength="255" placeholder="e.g. Agent commission, retention account"></td>' +
                '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger fb-remove-adjustment" title="Remove adjustment"><i class="ft-trash-2"></i></button></td>' +
            '</tr>');
            $row.find('.fb-adj-bank-cell').append($bank);
            $row.find('.fb-adj-amount').val(data.amount || '');
            $row.find('.fb-adj-detail').val(data.detail || '');
            $adjBody.find('.fb-no-adjustment').before($row);

            fillEformSelect($row.find('.fb-adj-eform'), data.eform_key || '');
            fbSelect2($row.find('select'));
            refreshAdjustments();
        }

        function refreshAdjustments() {
            $adjBody.find('.fb-no-adjustment').toggle($adjBody.find('.fb-adjustment-row').length === 0);
            renumber($adjBody, '.fb-adjustment-row', '.fb-adj-no');
        }

        // ---------- Totals & validation ----------
        function setError($input, message) {
            if (!$input || !$input.length) return;
            $input.toggleClass('is-invalid', !!message).attr('title', message || '');
            $input.get(0).setCustomValidity(message || '');
        }

        function recalc() {
            var eforms = selectedEforms();
            var usedByKey = {};
            var lastInputByKey = {};
            var usedByBooking = {};
            var converted = 0, charges = 0, adjusted = 0;

            $lineBody.find('.fb-line-amount').add($adjBody.find('.fb-adj-amount')).each(function () { setError($(this), ''); });

            $lineBody.find('.fb-rate-line').each(function () {
                var $row = $(this);
                var amount = parseFloat($row.find('.fb-line-amount').val()) || 0;
                var charge = $row.hasClass('fb-needs-charges') ? (parseFloat($row.find('.fb-line-charges').val()) || 0) : 0;
                var key = String($row.find('.fb-line-eform').val() || '');
                var bookingId = String($row.find('.fb-line-booking').val() || '');

                converted += amount;
                charges += charge;
                if (key) {
                    usedByKey[key] = (usedByKey[key] || 0) + amount + charge;
                    lastInputByKey[key] = $row.find('.fb-line-amount');
                }
                if (bookingById[bookingId]) {
                    usedByBooking[bookingId] = (usedByBooking[bookingId] || 0) + amount;
                }
            });

            // Adjustments come out of their E-Form too.
            $adjBody.find('.fb-adjustment-row').each(function () {
                var amount = parseFloat($(this).find('.fb-adj-amount').val()) || 0;
                var key = String($(this).find('.fb-adj-eform').val() || '');
                adjusted += amount;
                if (key) {
                    usedByKey[key] = (usedByKey[key] || 0) + amount;
                    lastInputByKey[key] = $(this).find('.fb-adj-amount');
                }
            });

            // Lines on one booking together stay within its available amount.
            $lineBody.find('.fb-rate-line').each(function () {
                var booking = bookingById[String($(this).find('.fb-line-booking').val() || '')];
                if (booking && usedByBooking[booking.id] > booking.available + 0.001) {
                    setError($(this).find('.fb-line-amount'), 'Exceeds ' + booking.label + ' available amount (' + money(booking.available) + ')');
                }
            });

            // Each Form-E: its lines (amount + Nostro) and adjustments stay within its remaining amount.
            var totalAvailable = 0, totalUsed = 0;
            eforms.forEach(function (e) {
                var piUsed = 0, piLast = null;

                (e.form_es || []).forEach(function (f) {
                    var used = round2(usedByKey[f.key] || 0);
                    var left = round2(f.available - used);
                    var $tr = $('#fb-eform-table tr[data-key="' + f.key + '"]');

                    totalAvailable += f.available;
                    totalUsed += used;
                    piUsed += used;
                    if (lastInputByKey[f.key]) piLast = lastInputByKey[f.key];
                    $tr.find('.fb-eform-used').text(money(used)).toggleClass('text-danger', used <= 0);
                    $tr.find('.fb-eform-left').text(money(left)).toggleClass('text-danger', left < 0);

                    if (left < 0 && lastInputByKey[f.key] && !lastInputByKey[f.key].hasClass('is-invalid')) {
                        setError(lastInputByKey[f.key], 'More than ' + f.form_e_no + ' remaining amount (' + money(f.available) + ')');
                    }
                });

                // The intimation as a whole also stays within what is left of it.
                if (round2(piUsed) > round2(e.available) && piLast && !piLast.hasClass('is-invalid')) {
                    setError(piLast, 'More than PI #' + e.payment_intimation_id + ' remaining amount (' + money(e.available) + ')');
                }
            });

            var difference = round2(totalAvailable - totalUsed);
            $('#fb-eform-total, #fb-total-eform').text(money(totalAvailable));
            $('#fb-eform-used').text(money(totalUsed));
            $('#fb-eform-left').text(money(difference));
            $('#fb-total-lines').text(money(converted));
            $('#fb-total-charges').text(money(charges));
            $('#fb-total-adjustment').text(money(adjusted));
            $('#fb-total-difference').text(money(difference)).toggleClass('text-danger', difference < 0);
        }

        // E-Forms or date changed: currency lock, then the E-Form and booking choices on every row.
        function refreshAll() {
            lockCurrency();
            renderEforms();
            showDateBookings();
            $lineBody.find('.fb-rate-line').each(function () {
                fillEformSelect($(this).find('.fb-line-eform'));
                fillBookingSelect($(this).find('.fb-line-booking'));
                fillLine($(this));
                autofillAmount($(this), true);
            });
            $adjBody.find('.fb-adj-eform').each(function () { fillEformSelect($(this)); });
            recalc();
        }

        // ---------- Events ----------
        $eforms.on('change', refreshAll);
        $date.on('change', refreshAll);

        $('#fb-add-rate-line').on('click', function () {
            addLine();
            refreshLineButtons();
            recalc();
        });

        $lineBody.on('click', '.fb-remove-rate-line', function () {
            if ($lineBody.find('.fb-rate-line').length > 1) {
                $(this).closest('.fb-rate-line').remove();
                $lineTable.toggleClass('fb-has-charges', $lineBody.find('.fb-needs-charges').length > 0);
                refreshLineButtons();
                recalc();
            }
        });

        $lineBody.on('change', '.fb-line-booking, .fb-line-eform', function () {
            var $row = $(this).closest('.fb-rate-line');
            var isBooking = $(this).hasClass('fb-line-booking');
            if (isBooking) $row.removeData('dropped-booking');
            // Spot picked: amount, rate and rate detail start empty, to be typed.
            if (isBooking && $(this).val() === SELF) {
                $row.find('.fb-line-amount, .fb-line-rate, .fb-line-rate-detail').val('');
            }
            fillLine($row);
            autofillAmount($row, !isBooking);
            recalc();
        });
        $lineBody.on('input change', '.fb-line-amount, .fb-line-charges', recalc);

        $('#fb-add-adjustment').on('click', function () {
            addAdjustment();
            recalc();
        });

        $adjBody.on('click', '.fb-remove-adjustment', function () {
            $(this).closest('.fb-adjustment-row').remove();
            refreshAdjustments();
            recalc();
        });
        $adjBody.on('input change', '.fb-adj-amount, .fb-adj-eform', recalc);

        // Rows are added/removed freely, so their input names (lines[0][amount] ...) are set just before submit.
        // Bound on the form itself, so it runs before the shared #ajaxSubmit handler on document.
        $('#ajaxSubmit').on('submit', function () {
            [[$lineBody.find('.fb-rate-line'), 'lines'], [$adjBody.find('.fb-adjustment-row'), 'adjustments']].forEach(function (group) {
                group[0].each(function (index) {
                    $(this).find('[data-field]').each(function () {
                        $(this).attr('name', group[1] + '[' + index + '][' + $(this).data('field') + ']');
                    });
                });
            });
        });

        // ---------- Init ----------
        lockCurrency();
        renderEforms();
        showDateBookings();
        INITIAL_LINES.forEach(function (line) { addLine(line); });
        $lineBody.find(".fb-rate-line").each(function () { autofillAmount($(this), true); });
        INITIAL_ADJUSTMENTS.forEach(function (adjustment) { addAdjustment(adjustment); });
        refreshLineButtons();
        refreshAdjustments();
        recalc();

        fbSelect2($eforms, { placeholder: 'Search and select E-Forms', closeOnSelect: false });
    })();
</script>
