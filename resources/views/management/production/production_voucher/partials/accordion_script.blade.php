{{--
    Collapsible (accordion) sections of the Production Voucher form: QC Analysis and Packing Items.
    A header with class "pv-acc-toggle" opens / closes the element named in data-acc-target;
    its open / closed state is remembered in this browser (data-acc-key). While closed, the header's
    ".pv-acc-summary" is shown (e.g. the QC counts done / requests). Used by create + edit.
--}}
<style>
    /* Card + highlighted header band shared by QC Analysis and Job Order Details (keep both the same) */
    .pv-acc-card { border: 1px solid #c7d7f2; border-radius: 10px; background: #fff; margin-bottom: 12px; overflow: visible; }
    .pv-acc-head {
        margin: 0; font-weight: 700; font-size: 14px; color: #1f3f7a; letter-spacing: .2px;
        background: linear-gradient(90deg, #dbe8ff 0%, #eef4ff 100%);
        border-left: 4px solid #3466c2; border-radius: 9px 9px 0 0; padding: 9px 14px;
    }
    .pv-acc-head.is-collapsed { border-radius: 9px; }
    .pv-acc-head > span > i { color: #3466c2 !important; }
    .pv-acc-head small { font-weight: 500; color: #4b6aa6; }
    .pv-acc-head:hover { background: linear-gradient(90deg, #cfe0ff 0%, #e6efff 100%); }
    .pv-acc-body { padding: 8px 14px 10px; }
    .layout-dark .pv-acc-card { background: #1a1a1a; border-color: #404040; }
    .layout-dark .pv-acc-head { background: linear-gradient(90deg, #1b2d4d 0%, #13263a 100%); color: #cfe3f7; }

    .pv-acc-toggle { cursor: pointer; user-select: none; display: flex !important; align-items: center; gap: 10px; }
    .pv-acc-toggle .pv-acc-icon { margin-left: auto; transition: transform .2s; font-size: 16px; color: #64748b; }
    .pv-acc-toggle.is-collapsed .pv-acc-icon { transform: rotate(-90deg); }
    .pv-acc-toggle:hover .pv-acc-icon { color: #3466c2; }
    .pv-acc-summary { display: none; flex-wrap: wrap; gap: 6px; font-weight: 500; }
    .pv-acc-toggle.is-collapsed .pv-acc-summary { display: inline-flex; }
    .pv-acc-count { font-size: 12px; border-radius: 12px; padding: 1px 9px; background: #eef1f4; color: #475569; }
    .pv-acc-count b { font-weight: 700; }
    .pv-acc-count.is-done { background: #dcfce7; color: #15803d; }
    .pv-acc-count.is-partial { background: #fff4e5; color: #b45309; }
</style>
<script>
    (function () {
        var KEY = 'pvAccordion:';
        function stateOf(key) { try { return localStorage.getItem(KEY + key); } catch (e) { return null; } }
        function saveState(key, collapsed) { try { localStorage.setItem(KEY + key, collapsed ? 'closed' : 'open'); } catch (e) {} }

        function apply($toggle, collapsed, animate) {
            var $ = window.jQuery, $target = $($toggle.attr('data-acc-target'));
            $toggle.toggleClass('is-collapsed', collapsed).attr('aria-expanded', collapsed ? 'false' : 'true');
            if (animate) { collapsed ? $target.stop(true, true).slideUp(150) : $target.stop(true, true).slideDown(150); }
            else { $target.toggle(!collapsed); }
        }

        document.addEventListener('DOMContentLoaded', function () {
            var $ = window.jQuery;
            // Restore the remembered state of each section
            $('.pv-acc-toggle').each(function () {
                var $t = $(this);
                $t.attr({ role: 'button', tabindex: '0' });
                apply($t, stateOf($t.attr('data-acc-key')) === 'closed', false);
            });
            $(document).off('.pvAcc')
                .on('click.pvAcc', '.pv-acc-toggle', function (e) {
                    if ($(e.target).closest('button, a, input, select').length) return; // buttons inside the header keep working
                    var $t = $(this), collapsed = !$t.hasClass('is-collapsed');
                    apply($t, collapsed, true);
                    saveState($t.attr('data-acc-key'), collapsed);
                })
                .on('keydown.pvAcc', '.pv-acc-toggle', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
                });
        });
    })();
</script>
