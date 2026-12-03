{{-- Utility report form styles + live calculations (create / edit) --}}
<style>
    .pb-form .pb-voucher-strip { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .pb-form .pb-voucher-strip span { display: inline-flex; flex-direction: column; padding: 8px 14px; border-radius: 10px; background: #eef4ff; border: 1px solid #dbe5fb; font-weight: 600; color: #1e293b; }
    .pb-form .pb-voucher-strip small { font-size: 10.5px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
    .pb-form .pb-produced { color: #27489a; }

    .pb-form .pb-qty-box { margin-bottom: 14px; padding: 10px 14px; border-radius: 10px; border: 1px solid #bbf7d0; background: #f0fdf4; transition: background .2s, border-color .2s; }
    .pb-form .pb-qty-stats { display: flex; flex-wrap: wrap; gap: 8px 26px; }
    .pb-form .pb-qty-stats span { display: inline-flex; flex-direction: column; font-weight: 600; color: #1e293b; }
    .pb-form .pb-qty-stats small { font-size: 10.5px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
    .pb-form .pb-qty-stats b { font-size: 16px; }
    .pb-form .pb-q-left { color: #16a34a; }
    .pb-form .pb-qty-bar { height: 6px; margin: 8px 0 6px; border-radius: 6px; background: #dcfce7; overflow: hidden; }
    .pb-form .pb-qty-bar i { display: block; height: 100%; width: 0; background: #16a34a; transition: width .25s; }
    .pb-form .pb-qty-msg { font-size: 12.5px; font-weight: 600; color: #15803d; }
    .pb-form .pb-qty-list { margin: 4px 0 0; padding-left: 18px; font-size: 12px; color: #991b1b; }
    .pb-form .pb-qty-list:empty { display: none; }
    .pb-form .pb-qty-box.is-error { background: #fef2f2; border-color: #fca5a5; }
    .pb-form .pb-qty-box.is-error .pb-q-left, .pb-form .pb-qty-box.is-error .pb-qty-msg { color: #dc2626; }
    .pb-form .pb-qty-box.is-error .pb-qty-bar { background: #fee2e2; }
    .pb-form .pb-qty-box.is-error .pb-qty-bar i { background: #dc2626; }

    .pb-form .pb-section { margin-bottom: 14px; border: 1px solid #c9dcb9; border-radius: 10px; overflow: hidden; background: #f4f9ef; }
    .pb-form .pb-section-title { position: relative; display: flex; align-items: center; justify-content: center; gap: 6px; margin: 0; padding: 8px 64px; font-weight: 700; color: #2f4a1f; background: #e2efd6; border-bottom: 1px solid #c9dcb9; cursor: pointer; user-select: none; }
    .pb-form .pb-section:not(.is-on) { border-color: #dbe1e8; background: #f8fafc; }
    .pb-form .pb-section:not(.is-on) .pb-section-title { color: #64748b; background: #f1f5f9; border-bottom: 0; }

    /* On / off switch per utility variable */
    .pb-form .pb-switch { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); line-height: 0; }
    .pb-form .pb-switch input { position: absolute; opacity: 0; width: 0; height: 0; }
    .pb-form .pb-switch i { position: relative; display: block; width: 38px; height: 20px; border-radius: 20px; background: #cbd5e1; transition: background .2s; }
    .pb-form .pb-switch i::after { content: ''; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: left .2s; }
    .pb-form .pb-switch input:checked + i { background: #16a34a; }
    .pb-form .pb-switch input:checked + i::after { left: 20px; }
    .pb-form .pb-switch input:focus-visible + i { box-shadow: 0 0 0 3px rgba(22, 163, 74, .25); }
    .pb-form .pb-switch input:disabled + i { opacity: .6; cursor: not-allowed; }
    .pb-form .pb-table { min-width: 980px; background: transparent; }
    .pb-form .pb-table th { padding: 8px 6px; font-size: 12px; font-weight: 700; font-style: italic; text-align: center; vertical-align: middle; color: #1e293b; border-color: #d4e3c6; white-space: normal; }
    .pb-form .pb-table td { padding: 6px; text-align: center; vertical-align: middle; border-color: #d4e3c6; }
    .pb-form .pb-table .form-control { height: 34px; padding: 4px 8px; text-align: right; font-weight: 600; border-color: #cfdcc4; border-radius: 6px; }
    /* Read-only (auto calculated) fields look grey */
    .pb-form .pb-table .form-control[readonly] { background: #eceff3; color: #475569; border-color: #d5dbe3; cursor: not-allowed; box-shadow: none; }
    .pb-form .pb-table .form-control.is-invalid { border-color: #dc3545; }
    .pb-form .pb-breakdown .pb-table { min-width: 620px; }
    .pb-form .pb-breakdown tfoot th { font-style: normal; background: #e9f3df; }
    .pb-form .pb-empty { padding: 14px; text-align: center; color: #64748b; }

    .layout-dark .pb-form .pb-voucher-strip span { background: #13263a; border-color: #23406a; color: #e2e8f0; }
    .layout-dark .pb-form .pb-section { background: #1a1f17; border-color: #34452a; }
    .layout-dark .pb-form .pb-section-title { background: #24301d; color: #cfe5bd; border-color: #34452a; }
    .layout-dark .pb-form .pb-table th, .layout-dark .pb-form .pb-table td { color: #e2e8f0; border-color: #34452a; }
    .layout-dark .pb-form .pb-table .form-control { background: #222; border-color: #3c4a33; color: #e2e8f0; }
    .layout-dark .pb-form .pb-table .form-control[readonly] { background: #2d3136; color: #aab4c0; border-color: #3a4048; }
    .layout-dark .pb-form .pb-section:not(.is-on) { background: #1c1f23; border-color: #33383f; }
    .layout-dark .pb-form .pb-section:not(.is-on) .pb-section-title { background: #24282d; color: #94a3b8; }
    .layout-dark .pb-form .pb-switch i { background: #4b5563; }
    .layout-dark .pb-form .pb-breakdown tfoot th { background: #24301d; }
    .layout-dark .pb-form .pb-qty-box { background: #142218; border-color: #24533a; }
    .layout-dark .pb-form .pb-qty-box.is-error { background: #2a1416; border-color: #7f1d1d; }
    .layout-dark .pb-form .pb-qty-stats span { color: #e2e8f0; }
    .layout-dark .pb-form .pb-qty-list { color: #fca5a5; }
</style>

<script>
    (function () {
        function n(v) { var x = parseFloat(v); return isNaN(x) ? null : x; }
        function show(v, d) { return v === null || !isFinite(v) ? '' : Number(v.toFixed(d)).toLocaleString('en-US', { maximumFractionDigits: d }); }

        // One section row: kwh = end - start, mwh = kwh / 1000, cost = kwh x rate, per kg = cost / prod, per ton = per kg x 1000
        window.pbCalcRow = function ($row) {
            var start = n($row.find('.pb-start').val());
            var end = n($row.find('.pb-end').val());
            var $kwh = $row.find('.pb-kwh');
            var $prod = $row.find('.pb-prod');

            if (start !== null && end !== null) {
                $kwh.val(+(end - start).toFixed(2)).prop('readonly', true);
                $row.find('.pb-end').toggleClass('is-invalid', end < start);
            } else {
                $kwh.prop('readonly', false);
                $row.find('.pb-end').removeClass('is-invalid');
            }

            var kwh = n($kwh.val());
            var rate = n($row.find('.pb-rate').val());
            var prod = n($prod.val());

            var cost = kwh !== null && rate !== null ? kwh * rate : null;
            var perKg = cost !== null && prod ? cost / prod : null;

            $row.find('.pb-mwh').val(show(kwh !== null ? kwh / 1000 : null, 4));
            $row.find('.pb-cost').val(show(cost, 4));
            $row.find('.pb-perkg').val(show(perKg, 4));
            $row.find('.pb-perton').val(show(perKg !== null ? perKg * 1000 : null, 2));
        };

        // Sum of Total Prod/Kgs across sections must not exceed the voucher produced qty
        window.pbCalcSum = function () {
            var $box = $('.pb-form .pb-qty-box').last();
            if (!$box.length) return;

            var total = n($box.data('qty')) || 0;
            var used = 0, parts = [];
            $('.pb-form .pb-section.is-on').each(function () {
                var $p = $(this).find('.pb-prod');
                var v = n($p.val());
                if ($p.length && v) { used += v; parts.push({ name: $(this).data('name'), qty: v }); }
            });

            var over = used - total > 0.0001;
            var left = total - used;
            var pct = total > 0 ? Math.min(100, used / total * 100) : (used > 0 ? 100 : 0);

            $box.toggleClass('is-error', over);
            $box.find('.pb-q-used').text(show(used, 2) || '0');
            $box.find('.pb-q-left-label').text(over ? 'Exceeded By' : 'Remaining');
            $box.find('.pb-q-left').text(show(Math.abs(left), 2) || '0');
            $box.find('.pb-qty-bar i').css('width', pct + '%');

            var msg;
            if (over) {
                msg = 'Error: Total Prod/Kgs of all sections (' + show(used, 2) + ' kg) is more than the produced qty ('
                    + show(total, 2) + ' kg). Please reduce it by ' + show(-left, 2) + ' kg.';
            } else if (left > 0.0001) {
                msg = show(left, 2) + ' kg is still available to allocate.';
            } else {
                msg = 'Full produced qty is allocated.';
            }
            $box.find('.pb-qty-msg').text(msg);

            // Section-wise breakdown, shown only while exceeding
            var $list = $box.find('.pb-qty-list').empty();
            if (over) {
                parts.forEach(function (p) { $('<li>').text(p.name + ': ' + show(p.qty, 2) + ' kg').appendTo($list); });
            }

            // Mark prod inputs red (single value over qty, or sum over qty)
            $('.pb-form .pb-section.is-on .pb-prod').each(function () {
                var v = n($(this).val());
                $(this).toggleClass('is-invalid', v !== null && ((v - total > 0.0001) || (over && v > 0)));
            });
        };

        // Open / close one utility variable section; closed sections are disabled so they are not submitted
        window.pbSetSection = function ($sec, on, animate) {
            var $body = $sec.find('.pb-body');
            $sec.toggleClass('is-on', on);
            $body.find('input').prop('disabled', !on);
            if (!on) $body.find('input').removeClass('is-invalid pb-empty-err');
            if (animate) { on ? $body.stop(true, true).slideDown(180) : $body.stop(true, true).slideUp(180); }
            else { $body.toggle(on); }
        };

        window.pbCalcAll = function () {
            $('.pb-form .pb-section').has('.pb-toggle').each(function () {
                pbSetSection($(this), $(this).find('.pb-toggle').is(':checked'), false);
            });
            $('.pb-form .pb-row').each(function () { pbCalcRow($(this)); });
            pbCalcSum();
        };

        $(document).off('change.pb').on('change.pb', '.pb-form .pb-toggle', function () {
            var $sec = $(this).closest('.pb-section');
            var on = this.checked;
            pbSetSection($sec, on, true);

            // Prefill Total Prod/Kgs with the qty still left
            var $prod = $sec.find('.pb-prod');
            if (on && $.trim($prod.val()) === '') {
                var total = n($('.pb-form .pb-qty-box').last().data('qty')) || 0, used = 0;
                $('.pb-form .pb-section.is-on').not($sec).find('.pb-prod').each(function () { used += n($(this).val()) || 0; });
                $prod.val(+Math.max(0, total - used).toFixed(2));
            }
            pbCalcRow($sec.find('.pb-row'));
            pbCalcSum();
        });

        $(document).off('input.pb').on('input.pb', '.pb-form .pb-row input', function () {
            // Clear the "required" mark once something is typed
            $(this).closest('.pb-row').find('.pb-empty-err').filter(function () { return $.trim(this.value) !== ''; })
                .removeClass('is-invalid pb-empty-err');
            pbCalcRow($(this).closest('.pb-row'));
            pbCalcSum();
        });

        // Block save while Total Prod/Kgs is over the voucher qty or End < Start
        // (bound on the form itself so it runs before the global #ajaxSubmit handler on document)
        $('.pb-form').last().off('submit.pb').on('submit.pb', function (e) {
            pbCalcAll();

            // At least one utility variable must be switched on
            if ($(this).find('.pb-toggle').length && !$(this).find('.pb-toggle:checked').length) {
                e.preventDefault();
                e.stopPropagation();
                Swal.fire({ icon: 'warning', title: 'No utility variable selected', text: 'Please turn on at least one utility variable and fill its values.' });
                return false;
            }

            // Required fields left empty (open sections only)
            var $empty = $(this).find('.pb-row input[required]:not(:disabled)').filter(function () { return $.trim(this.value) === ''; });
            $(this).find('.pb-row input[required]').removeClass('pb-empty-err');
            if ($empty.length) {
                e.preventDefault();
                e.stopPropagation();
                $empty.addClass('is-invalid pb-empty-err');
                Swal.fire({ icon: 'warning', title: 'Required fields', text: 'Please fill all fields of the utility variables that are turned on.' });
                $empty.first().trigger('focus');
                return false;
            }

            if ($(this).find('.pb-row .is-invalid').length) {
                e.preventDefault();
                e.stopPropagation();
                var $box = $(this).find('.pb-qty-box');
                Swal.fire({
                    icon: 'warning',
                    title: 'Please check the values',
                    text: $box.hasClass('is-error')
                        ? $box.find('.pb-qty-msg').text()
                        : 'Total Prod/Kgs cannot be more than the produced qty, and End Units cannot be less than Start Units.',
                });
                if ($box.length && $box[0].scrollIntoView) $box[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
        });
    })();
</script>
