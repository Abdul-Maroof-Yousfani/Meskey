{{--
    Production Voucher: the Machine Plan this voucher is for.
    - Picker (#machine_plan_setting_id): shown only when the plant has more than one plan on the date.
    - Card (#voucherPlanCard): details of the selected plan (job orders, ON / OFF machines, time, breakdowns)
      with a "View Plan Logs" button (opens the plan's Manage Logs, view only).
    Options come from ProductionDayPlanService::planOptions(); each <option> carries its data in data-plan.
    Optional: $planOptions (edit: server-rendered), $selectedPlanId.
    JS API: window.pvRenderPlanPicker(response) after loading machines; window.pvRenderPlanCard().
--}}
@php
    $planOptions = $planOptions ?? [];
    $selectedPlanId = $selectedPlanId ?? null;
@endphp

<div id="voucherPlanPicker" class="pv-plan-picker" style="{{ count($planOptions) > 1 ? '' : 'display: none !important;' }}">
    <label for="machine_plan_setting_id" class="pv-plan-label"><i class="ft-layers mr-1"></i> Machine Plan</label>
    <select name="machine_plan_setting_id" id="machine_plan_setting_id" class="form-control">
        @foreach($planOptions as $planOption)
            <option value="{{ $planOption['id'] }}" data-plan="{{ json_encode($planOption) }}" {{ $planOption['available'] ? '' : 'disabled' }}
                {{ $selectedPlanId == $planOption['id'] ? 'selected' : '' }}>
                {{ $planOption['label'] }}
            </option>
        @endforeach
    </select>
    <small class="pv-plan-note"><i class="ft-info mr-1"></i>This plant has several plans on this date: pick the plan this voucher is for (each plan gets its own voucher).</small>
</div>

<div id="voucherPlanCard" class="pv-plan-card" style="display: none;"></div>

<style>
    /* Picker: full width, select2 with search */
    .pv-plan-picker { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
    .pv-plan-label { margin: 0; font-size: 12.5px; font-weight: 600; color: #475569; }
    .pv-plan-picker .select2-container .select2-selection--single { height: 40px; border-radius: 8px; }
    .pv-plan-picker .select2-container .select2-selection__rendered { line-height: 38px; font-weight: 600; }
    .pv-plan-picker .select2-container .select2-selection__arrow { height: 38px; }
    .pv-plan-note { color: #64748b; font-size: 12px; }

    /* Card of the selected plan */
    .pv-plan-card { margin-bottom: 16px; border: 1px solid #dbe4f0; border-radius: 12px; background: #fff; box-shadow: 0 1px 3px rgba(16, 24, 40, .05); overflow: hidden; }
    .pv-plan-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding: 12px 16px; border-bottom: 1px solid #e3ebf7; background: linear-gradient(90deg, #eef4ff 0%, #f8fbff 100%); }
    .pv-plan-title { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; font-size: 14.5px; font-weight: 700; color: #1f3f7a; }
    .pv-plan-title > i { width: 30px; height: 30px; border-radius: 8px; background: #fff; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(16, 24, 40, .08); }
    .pv-plan-time { padding: 3px 10px; border-radius: 12px; background: #fff; color: #3466c2; font-size: 12px; font-weight: 600; }
    .pv-plan-status { padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
    .pv-plan-status.is-open { background: #dcfce7; color: #15803d; }
    .pv-plan-status.is-linked { background: #e0e7ff; color: #3730a3; }
    .pv-plan-status.is-done { background: #fee2e2; color: #b91c1c; }
    .pv-plan-logs-btn { border-radius: 8px; font-weight: 600; }
    .pv-plan-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; padding: 14px 16px; }
    .pv-plan-grid > div { padding: 10px 12px; border: 1px solid #eef2f7; border-radius: 10px; background: #f8fafc; }
    .pv-plan-field-label { margin-bottom: 6px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: #7b8794; }
    .pv-plan-jo { font-size: 13px; font-weight: 600; color: #1f2d3d; line-height: 1.35; }
    .pv-plan-jo + .pv-plan-jo { margin-top: 6px; }
    .pv-plan-jo small { display: block; font-weight: 400; color: #64748b; }
    .pv-plan-chip { display: inline-flex; align-items: center; gap: 4px; margin: 0 4px 4px 0; padding: 3px 9px; border-radius: 12px; font-size: 12px; font-weight: 600; }
    .pv-plan-chip.is-on { background: #dcfce7; color: #15803d; }
    .pv-plan-chip.is-off { background: #fee2e2; color: #b91c1c; }
    .pv-plan-muted { color: #94a3b8; font-size: 12px; }

    .layout-dark .pv-plan-card { background: #1e1e24; border-color: #33343d; }
    .layout-dark .pv-plan-head { background: #1b2433; border-color: #2c4a6b; }
    .layout-dark .pv-plan-title > i, .layout-dark .pv-plan-time { background: #26272e; }
    .layout-dark .pv-plan-grid > div { background: #26272e; border-color: #33343d; }
    .layout-dark .pv-plan-title, .layout-dark .pv-plan-jo { color: #e2e8f0; }
</style>

<script>
    (function () {
        function esc(t) { return $('<div>').text(t == null ? '' : t).html(); }

        function jobOrderList(list) {
            if (!list || !list.length) return '<span class="pv-plan-muted">—</span>';
            return list.map(function (j) {
                return '<div class="pv-plan-jo">' + esc(j.no) + (j.product ? '<small>' + esc(j.product) + '</small>' : '') + '</div>';
            }).join('');
        }

        // Card of the selected plan
        window.pvRenderPlanCard = function () {
            var $card = $('#voucherPlanCard');
            var $opt = $('#machine_plan_setting_id option:selected');
            var plan = $opt.length ? $opt.data('plan') : null;
            if (!plan || typeof plan !== 'object') { $card.hide().empty(); return; }

            var status = !plan.available
                ? '<span class="pv-plan-status is-done">Completed' + (plan.voucher_no ? ' – ' + esc(plan.voucher_no) : '') + '</span>'
                : (plan.voucher_no ? '<span class="pv-plan-status is-linked">Linked – ' + esc(plan.voucher_no) + '</span>' : '<span class="pv-plan-status is-open">Open</span>');
            var machines = (plan.machines_on || []).map(function (m) { return '<span class="pv-plan-chip is-on"><i class="ft-power"></i> ' + esc(m) + '</span>'; }).join('')
                + (plan.machines_off || []).map(function (m) { return '<span class="pv-plan-chip is-off"><i class="ft-power"></i> ' + esc(m) + '</span>'; }).join('');

            $card.html(
                '<div class="pv-plan-head">' +
                    '<div class="pv-plan-title"><i class="ft-layers text-primary"></i> Machine Plan #' + esc(plan.id) + ' ' + status +
                        (plan.times ? '<span class="pv-plan-time"><i class="ft-clock"></i> ' + esc(plan.times) + '</span>' : '') + '</div>' +
                    '<button type="button" class="btn btn-sm btn-primary pv-plan-logs-btn"><i class="ft-clipboard mr-1"></i> View Plan Logs</button>' +
                '</div>' +
                '<div class="pv-plan-grid">' +
                    '<div><div class="pv-plan-field-label">Primary Job Orders</div>' + jobOrderList(plan.primary_job_orders) + '</div>' +
                    '<div><div class="pv-plan-field-label">Secondary Job Orders</div>' + jobOrderList(plan.secondary_job_orders) + '</div>' +
                    '<div><div class="pv-plan-field-label">Machines (green = ON, red = OFF)</div>' + (machines || '<span class="pv-plan-muted">—</span>') + '</div>' +
                    '<div><div class="pv-plan-field-label">Breakdowns</div><div class="pv-plan-jo">' + (plan.breakdowns || 0) + '</div>' +
                        (plan.remarks ? '<div class="pv-plan-field-label mt-1">Remarks</div><div class="pv-plan-muted">' + esc(plan.remarks) + '</div>' : '') + '</div>' +
                '</div>'
            ).show();
            $card.find('.pv-plan-logs-btn').data('url', plan.logs_url).data('title', 'Machine Plan #' + plan.id + ' – Logs');
        };

        // Fill the picker from the get-machines-by-plant response; the picker shows only for several plans
        window.pvRenderPlanPicker = function (response) {
            var plans = (response && response.plans) || [];
            var $sel = $('#machine_plan_setting_id');
            $sel.empty();
            $.each(plans, function (i, p) {
                $sel.append($('<option></option>').val(p.id).text(p.label).prop('disabled', !p.available).data('plan', p));
            });
            if (response && response.machine_plan_setting) {
                $sel.val(response.machine_plan_setting.id);
            } else if (plans.length > 1) {
                // several plans and none chosen yet: ask for one instead of showing the first as picked
                $sel.prepend($('<option value="">Select Machine Plan</option>')).val('');
            }
            $sel.trigger('change.select2');
            $('#voucherPlanPicker').attr('style', plans.length > 1 ? '' : 'display: none !important;');
            window.pvRenderPlanCard();
        };

        // Logs of the plan, view only (opened over the voucher)
        $(document).off('click.pvPlanLogs').on('click.pvPlanLogs', '.pv-plan-logs-btn', function () {
            var url = $(this).data('url');
            if (url) openModal(this, url, $(this).data('title') || 'Machine Plan Logs', true, '95%');
        });

        $(document).off('change.pvPlanCard', '#machine_plan_setting_id').on('change.pvPlanCard', '#machine_plan_setting_id', function () { window.pvRenderPlanCard(); });
        $(function () {
            $('#machine_plan_setting_id').select2({ width: '100%' });
            window.pvRenderPlanCard();
        });
    })();
</script>
