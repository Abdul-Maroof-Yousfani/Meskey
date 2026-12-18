{{--
    Close out voucher of a closed out forward booking. "Generate Voucher" creates a Direct Payment Voucher
    (bank payment voucher paid from the booking's bank; date filled with the close out date and can be changed, cheque optional)
    and posts the chosen scenario's entries under its PV number, against its Ref Bill No
    (App\Services\Finance\ForwardBookingLedgerService). Then the voucher is locked until "Reverse"
    removes its entries and the payment voucher.
    Two ways to book the close out of a forward booking:
      Total Amount      : Dr Exchange Gain/Loss  @ spot   | Cr Bank
                          Dr Bank                @ forward | Cr Exchange Gain/Loss
      Difference Amount : gain -> Dr Bank / Cr Exchange Gain/Loss, loss -> Dr Exchange Gain/Loss / Cr Bank
    Gain/loss = (forward rate - spot rate) x close out amount (same as the close out).
--}}
@php
    $currency = $booking->currency ?: 'USD';
    $closeOutAmount = (float) ($booking->close_out_amount ?? $booking->remaining);
    $spotRate = $booking->close_out_spot_rate !== null ? (float) $booking->close_out_spot_rate : null;
    $voucherDate = $booking->close_out_date ? \Carbon\Carbon::parse($booking->close_out_date) : now();
    $posted = (bool) $booking->close_out_voucher_posted_at;
    $postedBy = $postedBy ?? null;
    $postedScenario = $booking->close_out_voucher_scenario ?: 'total';
    $ledger = \App\Services\Finance\ForwardBookingLedgerService::class;
    $paymentVoucher = $paymentVoucher ?? null;
    // PV number: the posted payment voucher's, else the next bank payment voucher number of the close out date
    $voucherNo = $paymentVoucher?->unique_no ?? ($posted ? '-' : $ledger::nextPvNumber($voucherDate));
    // Ledger account of the booking's bank: default "Payment From" of the direct payment voucher
    $bankLedger = $booking->bankAccount?->account_id ? \App\Models\Master\Account\Account::find($booking->bankAccount->account_id) : null;
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<div class="forward-booking-drawer-form fb-voucher" id="fb-voucher"
    data-booking-id="{{ $booking->id }}" data-currency="{{ $currency }}" data-bank="{{ $booking->bank_label }}">
    <div class="fb-drawer-section-title">
        <span class="d-flex flex-wrap align-items-center justify-content-between">
            <span><i class="ft-file-text mr-1"></i> Close Out Voucher <small class="text-muted ml-1 fb-v-pv-no-text">{{ $voucherNo }}</small></span>
            @if ($posted)
                <span class="badge badge-success px-2 py-1" title="Posted {{ $booking->close_out_voucher_posted_at->format('d-M-Y h:i A') }}{{ $postedBy ? ' by ' . $postedBy : '' }}">
                    <i class="ft-check mr-1"></i>Posted &middot; {{ $booking->close_out_voucher_posted_at->format('d-M-Y') }}{{ $postedBy ? ' · ' . $postedBy : '' }}
                </span>
            @else
                <span class="badge badge-light border px-2 py-1">Not posted</span>
            @endif
        </span>
        <small>Book the exchange gain or loss of the close out, either on the total amount or on the difference only.</small>
    </div>

    {{-- Booking and close out --}}
    <div class="fb-drawer-panel mb-3">
        <div class="row">
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Booking / Contract No.</div>
                <div class="fb-summary-value">{{ $booking->booking_no }}</div>
                <small class="text-muted">{{ $booking->contract_no }}</small>
            </div>
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Bank</div>
                <div class="fb-summary-value">{{ $booking->bank_label }}</div>
            </div>
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Close Out Date</div>
                <div class="fb-summary-value">{{ $voucherDate->format('d-M-Y') }}</div>
            </div>
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Booked Amount</div>
                <div class="fb-summary-value">{{ number_format((float) $booking->amount, 2) }} {{ $currency }}</div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 form-group mb-md-0">
                <label for="fb-v-amount">Close Out Amount ({{ $currency }})</label>
                <input id="fb-v-amount" class="form-control fb-v-calc bg-light" type="number" step="0.01" min="0" value="{{ round($closeOutAmount, 2) }}" readonly title="From the saved close out">
            </div>
            <div class="col-md-4 form-group mb-md-0">
                <label for="fb-v-forward">Forward Rate (PKR / {{ $currency }})</label>
                <input id="fb-v-forward" class="form-control fb-v-calc bg-light" type="number" step="0.0001" min="0" value="{{ (float) $booking->rate }}" readonly title="Rate of the forward booking">
            </div>
            <div class="col-md-4 form-group mb-0">
                <label for="fb-v-spot">Spot Rate (PKR / {{ $currency }})</label>
                <input id="fb-v-spot" class="form-control fb-v-calc bg-light" type="number" step="0.0001" min="0" value="{{ $spotRate }}" placeholder="0.00" readonly title="From the saved close out">
            </div>
        </div>
    </div>

    {{-- Result of the close out --}}
    <div class="fb-v-figures mb-3">
        <div class="fb-v-figure">
            <span>At forward rate</span>
            <strong id="fb-v-forward-pkr">0.00</strong>
            <small id="fb-v-forward-note">&nbsp;</small>
        </div>
        <div class="fb-v-figure">
            <span>At spot rate</span>
            <strong id="fb-v-spot-pkr">0.00</strong>
            <small id="fb-v-spot-note">&nbsp;</small>
        </div>
        <div class="fb-v-figure">
            <span>Rate difference</span>
            <strong id="fb-v-diff-rate">0.00</strong>
            <small>forward &minus; spot</small>
        </div>
        <div class="fb-v-figure fb-v-result" id="fb-v-result">
            <span id="fb-v-result-label">Exchange Gain / Loss</span>
            <strong id="fb-v-result-amount">PKR 0.00</strong>
            <small id="fb-v-result-note">Enter the spot rate</small>
        </div>
    </div>

    {{-- How to book it --}}
    <div class="fb-drawer-panel mb-3">
        <label class="fb-summary-label d-block mb-2">Voucher Scenario</label>
        <div class="row">
            <div class="col-md-6 mb-2 mb-md-0">
                <label class="fb-v-scenario">
                    <input type="radio" name="fb_v_scenario" value="total" {{ $postedScenario === 'total' ? 'checked' : '' }} {{ $posted ? 'disabled' : '' }}>
                    <span class="fb-v-scenario-title">Total Amount</span>
                    <small>Two entries: the close out at spot rate and the settlement at forward rate. Gain / loss is what is left in Exchange Gain / Loss.</small>
                </label>
            </div>
            <div class="col-md-6">
                <label class="fb-v-scenario">
                    <input type="radio" name="fb_v_scenario" value="difference" {{ $postedScenario === 'difference' ? 'checked' : '' }} {{ $posted ? 'disabled' : '' }}>
                    <span class="fb-v-scenario-title">Difference Amount</span>
                    <small>One entry for the gain or loss only (rate difference &times; amount).</small>
                </label>
            </div>
        </div>
    </div>

    {{-- Direct Payment Voucher: the entries are posted under this PV number --}}
    <div class="fb-drawer-panel mb-3 fb-v-pv">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <span class="fb-summary-label"><i class="ft-credit-card mr-1"></i>Direct Payment Voucher</span>
            <small class="text-muted">Ledger entries are posted against this PV number</small>
        </div>
        {{-- Fixed: bank payment voucher from the booking's bank. Date: the close out date, can be changed. Cheque: optional --}}
        <div class="row">
            <div class="col-md-4 form-group">
                <label for="fb-v-pv-type">Voucher Type</label>
                <select id="fb-v-pv-type" class="form-control bg-light" disabled>
                    <option value="bank_payment_voucher" selected>Bank Payment Voucher</option>
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label for="fb-v-pv-date">Date <span class="text-danger">*</span></label>
                <input type="date" id="fb-v-pv-date" class="form-control" value="{{ ($paymentVoucher?->pv_date ?? $voucherDate)->format('Y-m-d') }}" title="Filled with the close out date; can be changed" {{ $posted ? 'disabled' : '' }}>
            </div>
            <div class="col-md-4 form-group">
                <label for="fb-v-pv-no">PV Number</label>
                <input type="text" id="fb-v-pv-no" class="form-control bg-light fb-v-pv-no" value="{{ $voucherNo }}" disabled title="{{ $posted ? 'Posted payment voucher' : 'Assigned when the voucher is generated' }}">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="fb-v-pv-account">Payment From (Bank)</label>
                <select id="fb-v-pv-account" class="form-control bg-light" disabled>
                    @if ($bankLedger)
                        <option value="{{ $bankLedger->id }}" selected>{{ $bankLedger->name }} ({{ $bankLedger->hierarchy_path ?: $bankLedger->unique_no }})</option>
                    @else
                        <option value="" selected>No ledger account</option>
                    @endif
                </select>
                @unless ($bankLedger)
                    <small class="text-danger">The booking's bank ({{ $booking->bank_label }}) has no ledger account.</small>
                @endunless
            </div>
            <div class="col-md-6 form-group">
                <label for="fb-v-pv-ref">Ref Bill No</label>
                <input type="text" id="fb-v-pv-ref" class="form-control bg-light" value="{{ $paymentVoucher?->ref_bill_no ?? $ledger::refBillNo($booking) }}" disabled>
            </div>
        </div>
        {{-- Cheque No / Cheque Date hidden: not used for close out vouchers (sent empty) --}}
        <div class="row d-none">
            <div class="col-md-6 form-group">
                <label for="fb-v-pv-cheque">Cheque No <small class="text-muted">(optional)</small></label>
                <input type="text" id="fb-v-pv-cheque" class="form-control" placeholder="Optional" maxlength="255" value="{{ $paymentVoucher?->cheque_no }}" {{ $posted ? 'disabled' : '' }}>
            </div>
            <div class="col-md-6 form-group">
                <label for="fb-v-pv-cheque-date">Cheque Date <small class="text-muted">(optional)</small></label>
                <input type="date" id="fb-v-pv-cheque-date" class="form-control" value="{{ $paymentVoucher?->cheque_date?->format('Y-m-d') }}" {{ $posted ? 'disabled' : '' }}>
            </div>
        </div>
        <div class="form-group mb-0">
            <label for="fb-v-pv-remarks">Remarks</label>
            <textarea id="fb-v-pv-remarks" rows="2" class="form-control bg-light" disabled>{{ $paymentVoucher?->remarks ?? $ledger::pvRemarks($booking) }}</textarea>
        </div>
    </div>

    {{-- Voucher lines --}}
    <div class="fb-drawer-panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <span class="fb-summary-label">Voucher Entries <span class="text-muted text-nowrap" style="text-transform:none">&middot; PV <span class="fb-v-pv-no-text">{{ $voucherNo }}</span></span></span>
            <span class="badge badge-light border" id="fb-v-balance">Not balanced</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0 fb-v-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 44px;">#</th>
                        <th>Account</th>
                        <th>Detail</th>
                        <th class="text-right" style="width: 160px;">Debit (PKR)</th>
                        <th class="text-right" style="width: 160px;">Credit (PKR)</th>
                    </tr>
                </thead>
                <tbody id="fb-v-lines">
                    <tr><td colspan="5" class="text-center text-muted py-3">Enter the spot rate to see the entries.</td></tr>
                </tbody>
                <tfoot>
                    <tr class="fb-v-total">
                        <td colspan="3" class="text-right">Total</td>
                        <td class="text-right" id="fb-v-total-dr">0.00</td>
                        <td class="text-right" id="fb-v-total-cr">0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="fb-v-net mt-2" id="fb-v-net"></div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
            @if ($posted)
                <button type="button" class="btn btn-outline-danger" id="fb-v-reverse" data-url="{{ route('forward-booking.close-out-voucher.reverse', $booking->id) }}" title="Remove this voucher's ledger entries, so it can be posted again"><i class="ft-rotate-ccw mr-1"></i>Reverse</button>
                <button type="button" class="btn btn-success" disabled><i class="ft-check mr-1"></i>Posted</button>
            @else
                <button type="button" class="btn btn-primary" id="fb-v-generate" data-url="{{ route('forward-booking.close-out-voucher.post', $booking->id) }}"><i class="ft-check-circle mr-1"></i>Generate Voucher</button>
            @endif
        </div>
    </div>
</div>

<style>
    .fb-voucher .fb-summary-label { color: #5b6573; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .fb-voucher .fb-summary-value { font-weight: 700; }
    .fb-v-figures { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 991px) { .fb-v-figures { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .fb-v-figure { padding: 10px 12px; background: #fff; border: 1px solid #e4e8ee; border-radius: 6px; }
    .fb-v-figure span { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #6b7785; }
    .fb-v-figure strong { display: block; margin-top: 2px; font-size: 17px; color: #1f2d3d; }
    .fb-v-figure small { display: block; font-size: 11px; color: #8a94a6; }
    .fb-v-result { background: #f7f9fc; border-style: dashed; }
    .fb-v-result.is-gain { background: #e9f7ee; border-color: #9fd8b2; }
    .fb-v-result.is-gain strong { color: #1e8e3e; }
    .fb-v-result.is-loss { background: #fdeeee; border-color: #f1b0b0; }
    .fb-v-result.is-loss strong { color: #d32f2f; }
    .fb-v-scenario { display: block; height: 100%; margin: 0; padding: 10px 12px 10px 36px; position: relative; border: 1px solid #dfe5ec; border-radius: 6px; cursor: pointer; background: #fff; }
    .fb-v-scenario input { position: absolute; left: 12px; top: 13px; }
    .fb-v-scenario-title { display: block; font-weight: 700; color: #1f2d3d; }
    .fb-v-scenario small { display: block; margin-top: 2px; color: #6b7785; font-size: 12px; text-transform: none; letter-spacing: 0; font-weight: 400; }
    .fb-v-scenario-title { text-transform: none; letter-spacing: 0; font-size: 14px; }
    .fb-v-scenario.is-active { border-color: #3b7ddd; background: #f2f7fe; box-shadow: 0 0 0 1px #3b7ddd inset; }
    .fb-v-table th { font-size: 11px; text-transform: uppercase; color: #5b6573; background: #f7f9fc; white-space: nowrap; }
    .fb-v-table td { vertical-align: middle; }
    .fb-v-table .fb-v-entry-head td { background: #fbfcfe; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #6b7785; }
    .fb-v-table .fb-v-total td { font-weight: 700; background: #f7f9fc; }
    .fb-v-net { font-size: 13px; }
    .fb-v-pv .fb-v-pv-no { font-weight: 700; letter-spacing: .3px; }
</style>

<script>
    (function () {
        var $root = $('#fb-voucher');
        var currency = $root.data('currency');
        var money = function (v) { return Math.abs(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        var rate = function (v) { return Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 4 }); };
        var esc = function (s) { return $('<div>').text(s).html(); };
        var current = null; // voucher shown now (null until balanced)
        // Accounts of the entries: the booking bank and Exchange Gain / Loss
        function accounts() {
            var paymentFrom = $('#fb-v-pv-account').val() ? $.trim($('#fb-v-pv-account option:selected').text()) : '';
            return { bank: paymentFrom || $root.data('bank') || 'Bank', exchange: 'Exchange Gain / Loss' };
        }

        // PV number follows the voucher date (next bank payment voucher of that date; given for real on posting)
        $('#fb-v-pv-date').on('change', function () {
            var date = $(this).val();
            if (!date) return;
            $.post('{{ route('payment-voucher.generate-pv-number') }}', {
                _token: $('meta[name="csrf-token"]').attr('content'),
                voucher_type: 'bank_payment_voucher',
                pv_date: date
            }, function (resp) {
                if (!resp.success) return;
                $('#fb-v-pv-no').val(resp.pv_number || '');
                $('.fb-v-pv-no-text').text(resp.pv_number || '');
            });
        });

        // Entries: [{ title, lines: [{ account, detail, dr, cr }] }]
        function entries(scenario, amount, forward, spot) {
            var acc = accounts();
            var atForward = Math.round(amount * forward * 100) / 100;
            var atSpot = Math.round(amount * spot * 100) / 100;
            var diff = Math.round((atForward - atSpot) * 100) / 100;

            if (scenario === 'total') {
                return [
                    { title: 'Close out at spot rate', lines: [
                        { account: acc.exchange, detail: money(amount) + ' ' + currency + ' @ ' + rate(spot), dr: atSpot, cr: 0 },
                        { account: acc.bank, detail: money(amount) + ' ' + currency + ' @ ' + rate(spot), dr: 0, cr: atSpot }
                    ] },
                    { title: 'Settlement at forward rate', lines: [
                        { account: acc.bank, detail: money(amount) + ' ' + currency + ' @ ' + rate(forward), dr: atForward, cr: 0 },
                        { account: acc.exchange, detail: money(amount) + ' ' + currency + ' @ ' + rate(forward), dr: 0, cr: atForward }
                    ] }
                ];
            }

            if (diff === 0) return [];
            var detail = money(amount) + ' ' + currency + ' × ' + rate(Math.abs(forward - spot)) + ' (' + rate(forward) + ' − ' + rate(spot) + ')';
            return [{ title: diff > 0 ? 'Exchange gain' : 'Exchange loss', lines: diff > 0
                ? [{ account: acc.bank, detail: detail, dr: diff, cr: 0 }, { account: acc.exchange, detail: detail, dr: 0, cr: diff }]
                : [{ account: acc.exchange, detail: detail, dr: -diff, cr: 0 }, { account: acc.bank, detail: detail, dr: 0, cr: -diff }]
            }];
        }

        function render() {
            var amount = parseFloat($('#fb-v-amount').val()) || 0;
            var forward = parseFloat($('#fb-v-forward').val()) || 0;
            var spot = parseFloat($('#fb-v-spot').val()) || 0;
            var scenario = $('input[name="fb_v_scenario"]:checked').val();
            var ready = amount > 0 && forward > 0 && spot > 0;

            $('.fb-v-scenario').each(function () { $(this).toggleClass('is-active', $(this).find('input').is(':checked')); });

            var atForward = amount * forward, atSpot = amount * spot, diff = Math.round((atForward - atSpot) * 100) / 100;
            $('#fb-v-forward-pkr').text('PKR ' + money(atForward));
            $('#fb-v-forward-note').text(money(amount) + ' ' + currency + ' × ' + rate(forward));
            $('#fb-v-spot-pkr').text('PKR ' + money(atSpot));
            $('#fb-v-spot-note').text(money(amount) + ' ' + currency + ' × ' + rate(spot));
            $('#fb-v-diff-rate').text(ready ? (forward - spot >= 0 ? '+' : '−') + rate(Math.abs(forward - spot)) : '0.00');

            var $result = $('#fb-v-result').removeClass('is-gain is-loss');
            if (!ready) {
                $('#fb-v-result-label').text('Exchange Gain / Loss');
                $('#fb-v-result-amount').text('PKR 0.00');
                $('#fb-v-result-note').text('Enter the spot rate');
            } else {
                $result.addClass(diff >= 0 ? 'is-gain' : 'is-loss');
                $('#fb-v-result-label').text(diff >= 0 ? 'Exchange Gain' : 'Exchange Loss');
                $('#fb-v-result-amount').text(diff >= 0 ? 'PKR ' + money(diff) : '(PKR ' + money(diff) + ')');
                $('#fb-v-result-note').text(diff >= 0 ? 'Spot below forward rate' : 'Spot above forward rate');
            }

            var list = ready ? entries(scenario, amount, forward, spot) : [];
            var html = '', n = 0, dr = 0, cr = 0;
            list.forEach(function (entry) {
                html += '<tr class="fb-v-entry-head"><td colspan="5">' + esc(entry.title) + '</td></tr>';
                entry.lines.forEach(function (line) {
                    n++; dr += line.dr; cr += line.cr;
                    html += '<tr><td class="text-center">' + n + '</td>'
                        + '<td' + (line.cr ? ' style="padding-left:28px"' : '') + '>' + esc(line.account) + '</td>'
                        + '<td class="text-muted">' + esc(line.detail) + '</td>'
                        + '<td class="text-right">' + (line.dr ? money(line.dr) : '') + '</td>'
                        + '<td class="text-right">' + (line.cr ? money(line.cr) : '') + '</td></tr>';
                });
            });
            if (!list.length) {
                html = '<tr><td colspan="5" class="text-center text-muted py-3">'
                    + (ready ? 'No gain or loss: the spot rate equals the forward rate.' : 'Enter the spot rate to see the entries.') + '</td></tr>';
            }
            $('#fb-v-lines').html(html);
            $('#fb-v-total-dr').text(money(dr));
            $('#fb-v-total-cr').text(money(cr));

            var balanced = list.length && Math.abs(dr - cr) < 0.005;
            $('#fb-v-generate').prop('disabled', !balanced);

            // Voucher as shown, for posting to the ledger
            current = !balanced ? null : {
                booking_id: $root.data('booking-id'),
                scenario: scenario,
                amount: amount,
                forward_rate: forward,
                spot_rate: spot,
                gain_loss: diff,
                total_debit: Math.round(dr * 100) / 100,
                total_credit: Math.round(cr * 100) / 100,
                lines: list.reduce(function (all, entry) {
                    return all.concat(entry.lines.map(function (line) {
                        return { entry: entry.title, account: line.account, detail: line.detail, debit: line.dr, credit: line.cr };
                    }));
                }, [])
            };
            $('#fb-v-balance').attr('class', 'badge ' + (balanced ? 'badge-success' : 'badge-light border')).text(balanced ? 'Balanced' : 'Not balanced');

            // Net effect on Exchange Gain / Loss in the total scenario
            $('#fb-v-net').html(ready && scenario === 'total' && list.length
                ? 'Exchange Gain / Loss: Dr ' + money(atSpot) + ' &minus; Cr ' + money(atForward) + ' = <strong class="'
                    + (diff >= 0 ? 'text-success' : 'text-danger') + '">' + (diff >= 0 ? 'Gain' : 'Loss') + ' PKR ' + money(diff) + '</strong>'
                : '');
        }

        $root.on('input change', '.fb-v-calc, input[name="fb_v_scenario"]', render);

        // Post / reverse, then close the modal and reload the booking list
        function send(url, method, data, done) {
            $.ajax({
                url: url,
                method: 'POST',
                data: $.extend({ _token: $('meta[name="csrf-token"]').attr('content'), _method: method }, data || {}),
                success: function (resp) {
                    Swal.fire({ icon: 'success', title: 'Done', text: resp.message }).then(function () {
                        $root.find('.modal-sidebar-close').first().trigger('click');
                        if (window.filterRunners && window.filterRunners.filterForm) window.filterRunners.filterForm(true);
                    });
                },
                error: function (xhr) {
                    var json = xhr.responseJSON || {};
                    var text = json.errors ? Object.values(json.errors).flat().join(' ') : (json.message || 'Something went wrong.');
                    Swal.fire({ icon: 'error', title: 'Not posted', text: text });
                },
                complete: done
            });
        }

        $('#fb-v-generate').on('click', function () {
            if (!current) return;
            if (!$('#fb-v-pv-date').val()) {
                Swal.fire({ icon: 'warning', title: 'Date required', text: 'Select the date of the payment voucher.' });
                $('#fb-v-pv-date').trigger('focus');
                return;
            }
            var $btn = $(this);
            var scenarioName = $('input[name="fb_v_scenario"]:checked').closest('.fb-v-scenario').find('.fb-v-scenario-title').text();
            Swal.fire({
                icon: 'question',
                title: 'Post close out voucher?',
                html: '<b>' + scenarioName + '</b>: ' + money(current.total_debit) + ' Dr / ' + money(current.total_credit) + ' Cr (PKR).<br><small class="text-muted">After posting, the voucher is locked; use Reverse to change it.</small>',
                showCancelButton: true,
                confirmButtonText: 'Post to Ledger'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $btn.prop('disabled', true);
                send($btn.data('url'), 'POST', { scenario: current.scenario, pv_date: $('#fb-v-pv-date').val(), cheque_no: $.trim($('#fb-v-pv-cheque').val()), cheque_date: $('#fb-v-pv-cheque-date').val() }, function () { $btn.prop('disabled', false); });
            });
        });

        $('#fb-v-reverse').on('click', function () {
            var $btn = $(this);
            Swal.fire({
                icon: 'warning',
                title: 'Reverse close out voucher?',
                text: 'Its ledger entries will be removed, and the voucher can be posted again.',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, reverse'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $btn.prop('disabled', true);
                send($btn.data('url'), 'DELETE', {}, function () { $btn.prop('disabled', false); });
            });
        });

        window.fbCloseOutVoucher = { current: function () { return current; } };

        render();
    })();
</script>
