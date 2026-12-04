{{--
    Production Voucher: QC of the selected Machine Plan (and of this voucher on edit), right below the plan card.
    One line each for Input, Output and Machine Analysis: how many QC requests were made and how many QC
    analyses were done, with a "View" button that opens the results (QC Checklist modal, read only).
    Optional: $qcVoucherId (edit). Refreshes whenever the plan card is drawn (plan loaded / changed).
--}}
@php $qcVoucherId = $qcVoucherId ?? null; @endphp

<div id="pvPlanQc" class="pv-plan-qc pv-acc-card" style="display: none;">
    {{-- Accordion header (card + header style shared with Job Order Details, see partials/accordion_script) --}}
    <div class="pv-plan-qc-title pv-acc-head pv-acc-toggle" data-acc-target="#pvPlanQcBody" data-acc-key="qc">
        <span><i class="ft-check-square mr-1 text-primary"></i> QC Analysis <small>(of this Machine Plan)</small></span>
        <span class="pv-acc-summary" id="pvPlanQcSummary"></span>
        <i class="ft-chevron-down pv-acc-icon"></i>
    </div>
    <div class="pv-plan-qc-rows pv-acc-body" id="pvPlanQcBody"></div>
</div>

<style>
    .pv-plan-qc-rows.pv-acc-body { padding: 4px 14px 8px; }
    /* View button tooltip (also on a disabled button: the wrapper takes the hover) */
    .pv-tip { position: relative; display: inline-block; }
    .pv-tip .btn:disabled { pointer-events: none; }
    .pv-tip::after {
        content: attr(data-tip); position: absolute; right: 0; bottom: calc(100% + 8px); z-index: 30;
        min-width: 200px; max-width: 280px; white-space: normal; text-align: left;
        background: #1f2d3d; color: #fff; font-size: 12px; font-weight: 500; line-height: 1.4;
        padding: 7px 10px; border-radius: 6px; box-shadow: 0 4px 14px rgba(0, 0, 0, .18);
        opacity: 0; visibility: hidden; transform: translateY(4px); transition: opacity .15s, transform .15s; pointer-events: none;
    }
    .pv-tip::before {
        content: ''; position: absolute; right: 18px; bottom: calc(100% + 3px); z-index: 30;
        border: 5px solid transparent; border-top-color: #1f2d3d;
        opacity: 0; visibility: hidden; transition: opacity .15s; pointer-events: none;
    }
    .pv-tip:hover::after, .pv-tip:hover::before { opacity: 1; visibility: visible; transform: translateY(0); }
    .pv-tip.is-done::after { background: #166534; } .pv-tip.is-done::before { border-top-color: #166534; }
    .pv-tip.is-partial::after { background: #92400e; } .pv-tip.is-partial::before { border-top-color: #92400e; }
    .pv-plan-qc-title small { font-weight: 400; color: #7b8794; }
    .pv-plan-qc-row { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding: 7px 0; border-top: 1px dashed #e5eaf1; }
    .pv-plan-qc-row:first-child { border-top: 0; }
    .pv-plan-qc-name { font-weight: 600; font-size: 13px; color: #1f2d3d; min-width: 140px; }
    .pv-plan-qc-counts { display: flex; gap: 8px; flex-wrap: wrap; flex: 1; }
    .pv-plan-qc-chip { font-size: 12px; font-weight: 600; border-radius: 12px; padding: 2px 10px; }
    .pv-plan-qc-chip.is-req { background: #eef4ff; color: #3466c2; }
    .pv-plan-qc-chip.is-done { background: #dcfce7; color: #15803d; }
    .pv-plan-qc-chip.is-pending { background: #fff4e5; color: #b45309; }
    .layout-dark .pv-plan-qc { background: #1a1a1a; border-color: #404040; }
    .layout-dark .pv-plan-qc-title, .layout-dark .pv-plan-qc-name { color: #e2e8f0; }
</style>

<script>
    (function () {
        var SUMMARY_URL = "{{ route('production-voucher.plan-qc-summary') }}";
        var VIEW_URL = "{{ route('production-voucher.plan-qc-view') }}";
        var VOUCHER_ID = "{{ $qcVoucherId }}";
        var TYPES = [
            { key: 'input', name: 'Input Analysis', short: 'Input', icon: 'ft-log-in' },
            { key: 'output', name: 'Output Analysis', short: 'Output', icon: 'ft-log-out' },
            { key: 'machine', name: 'Machine Analysis', short: 'Machine', icon: 'ft-cpu' }
        ];
        var reqNo = 0;

        function jq() { return window.jQuery; }
        function planId() {
            var sel = document.getElementById('machine_plan_setting_id');
            return sel && sel.value ? sel.value : '';
        }
        function query(extra) {
            var p = { plan_id: planId() };
            if (VOUCHER_ID) p.voucher_id = VOUCHER_ID;
            return jq().param(jq().extend(p, extra || {}));
        }

        window.pvRefreshPlanQc = function () {
            var $ = jq(), $box = $('#pvPlanQc');
            if (!$box.length) return;
            if (!planId() && !VOUCHER_ID) { $box.hide(); return; }
            var mine = ++reqNo;
            $.get(SUMMARY_URL + '?' + query(), function (res) {
                if (mine !== reqNo) return;
                var summary = [];
                var html = TYPES.map(function (t) {
                    var c = res[t.key] || { requests: 0, done: 0 };
                    var req = c.requests || 0, done = c.done || 0;
                    var pending = Math.max(req - done, 0);
                    summary.push('<span class="pv-acc-count' + (req && done >= req ? ' is-done' : (done ? ' is-partial' : '')) + '">'
                        + t.short + ' <b>' + done + '/' + req + '</b></span>');

                    // Hover text of the View button: has the QC been done yet?
                    var tip, tipClass = '';
                    if (!req && !done) tip = 'No QC request yet for ' + t.name + '.';
                    else if (!done) tip = 'QC not done yet: ' + req + ' request' + (req > 1 ? 's' : '') + ' pending.';
                    else if (pending) { tip = done + ' of ' + req + ' QC done, ' + pending + ' pending. Click to view the results.'; tipClass = ' is-partial'; }
                    else { tip = 'QC done' + (req ? ' (' + done + ' of ' + req + ')' : ' (' + done + ')') + '. Click to view the results.'; tipClass = ' is-done'; }

                    return '<div class="pv-plan-qc-row">' +
                        '<div class="pv-plan-qc-name"><i class="' + t.icon + ' mr-1"></i>' + t.name + '</div>' +
                        '<div class="pv-plan-qc-counts">' +
                            '<span class="pv-plan-qc-chip is-req">QC Requests: ' + req + '</span>' +
                            '<span class="pv-plan-qc-chip is-done">QC Done: ' + done + '</span>' +
                            (pending ? '<span class="pv-plan-qc-chip is-pending">Pending: ' + pending + '</span>' : '') +
                        '</div>' +
                        '<span class="pv-tip' + tipClass + '" data-tip="' + tip + '">' +
                            '<button type="button" class="btn btn-sm btn-outline-primary pv-plan-qc-view" data-type="' + t.key + '" data-title="' + t.name + '"' +
                                (done ? '' : ' disabled') + '><i class="ft-eye mr-1"></i> View</button>' +
                        '</span>' +
                    '</div>';
                }).join('');
                $box.find('.pv-plan-qc-rows').html(html);
                // shown in the accordion header while the section is collapsed
                $('#pvPlanQcSummary').html(summary.join(''));
                $box.show();
            }).fail(function () { if (mine === reqNo) $box.hide(); });
        };

        // Results open read only in the side panel
        document.addEventListener('DOMContentLoaded', function () {
            var $ = jq();
            $(document).off('click.pvPlanQc').on('click.pvPlanQc', '.pv-plan-qc-view', function () {
                var type = $(this).attr('data-type');
                openModal(this, VIEW_URL + '?' + query({ type: type }), $(this).attr('data-title') + ' – QC Results', true, '95%');
            });
        });

        // Refresh with the plan card (plan loaded for the plant / date, or another plan picked)
        var drawCard = window.pvRenderPlanCard;
        if (typeof drawCard === 'function' && !drawCard._pvPlanQc) {
            window.pvRenderPlanCard = function () {
                var r = drawCard.apply(this, arguments);
                window.pvRefreshPlanQc();
                return r;
            };
            window.pvRenderPlanCard._pvPlanQc = true;
            // keep the flag of an earlier wrapper (plan job orders) visible
            if (drawCard._pvJobOrders) window.pvRenderPlanCard._pvJobOrders = true;
        }
    })();
</script>
