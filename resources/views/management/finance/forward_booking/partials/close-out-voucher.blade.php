{{--
    Close out voucher of a closed out forward booking. Not posted yet: "Generate Voucher" builds the entries
    (fbCloseOutVoucher.current()) and is the place to post them to the ledger later.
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
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<div class="forward-booking-drawer-form fb-voucher" id="fb-voucher"
    data-booking-id="{{ $booking->id }}" data-currency="{{ $currency }}" data-bank="{{ $booking->bank_label }}">
    <div class="fb-drawer-section-title">
        <span class="d-flex flex-wrap align-items-center justify-content-between">
            <span><i class="ft-file-text mr-1"></i> Close Out Voucher</span>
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
                <input id="fb-v-amount" class="form-control fb-v-calc" type="number" step="0.01" min="0" value="{{ round($closeOutAmount, 2) }}">
            </div>
            <div class="col-md-4 form-group mb-md-0">
                <label for="fb-v-forward">Forward Rate (PKR / {{ $currency }})</label>
                <input id="fb-v-forward" class="form-control fb-v-calc" type="number" step="0.0001" min="0" value="{{ (float) $booking->rate }}">
            </div>
            <div class="col-md-4 form-group mb-0">
                <label for="fb-v-spot">Spot Rate (PKR / {{ $currency }})</label>
                <input id="fb-v-spot" class="form-control fb-v-calc" type="number" step="0.0001" min="0" value="{{ $spotRate }}" placeholder="0.00">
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
                <label class="fb-v-scenario is-active">
                    <input type="radio" name="fb_v_scenario" value="total" checked>
                    <span class="fb-v-scenario-title">Total Amount</span>
                    <small>Two entries: the close out at spot rate and the settlement at forward rate. Gain / loss is what is left in Exchange Gain / Loss.</small>
                </label>
            </div>
            <div class="col-md-6">
                <label class="fb-v-scenario">
                    <input type="radio" name="fb_v_scenario" value="difference">
                    <span class="fb-v-scenario-title">Difference Amount</span>
                    <small>One entry for the gain or loss only (rate difference &times; amount).</small>
                </label>
            </div>
        </div>
    </div>

    {{-- Voucher lines --}}
    <div class="fb-drawer-panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <span class="fb-summary-label">Voucher Entries</span>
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
            <button type="button" class="btn btn-primary" id="fb-v-generate"><i class="ft-check-circle mr-1"></i>Generate Voucher</button>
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
            return { bank: $root.data('bank') || 'Bank', exchange: 'Exchange Gain / Loss' };
        }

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

        // Ledger posting comes later: send fbCloseOutVoucher.current() to the server here.
        $('#fb-v-generate').on('click', function () {
            if (!current) return;
            Swal.fire({ icon: 'info', title: 'Voucher ready', text: 'Posting the voucher to the ledger will be added later.' });
        });

        window.fbCloseOutVoucher = { current: function () { return current; } };

        render();
    })();
</script>
