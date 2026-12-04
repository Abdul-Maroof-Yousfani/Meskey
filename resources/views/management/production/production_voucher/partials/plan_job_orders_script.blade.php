{{--
    Create voucher: when a Machine Plan is loaded (plant / date / plan picked), its job orders are selected
    in the "Job Ord." dropdowns: primary (head) job orders in Head Products, B2 ones in B2 Products and
    By ones in BY Products. They stay editable. Picking another plan puts that plan's job orders instead.
    If no Head Product is chosen yet (or the plan's job orders are not in its family), the Head Product is
    set to the product of the plan's first primary job order so the job order lists can be filled.
    Needs the page's loadJobOrdersByLocation(), autoSelectByProduct(), triggerOutputTablesReload().
--}}
<script>
    (function () {
        var appliedPlanId = null;
        var GROUP_OF = { head: 'head', b2: 'b2', by: 'by' };

        function groupSelects(group) {
            return $('.job-order-group[data-category="' + group + '"] select.job-order-select');
        }
        function inList(group, id) {
            return groupSelects(group).first().find('option[value="' + id + '"]').length > 0;
        }
        function setHeadProduct(productId) {
            var $p = $('#product_id');
            if (!productId || !$p.find('option[value="' + productId + '"]').length) return false;
            $p.val(String(productId)).trigger('change.select2');
            if (typeof autoSelectByProduct === 'function') autoSelectByProduct();
            return true;
        }
        function loadLists() {
            var xhr = (typeof loadJobOrdersByLocation === 'function') ? loadJobOrdersByLocation() : null;
            var d = $.Deferred();
            if (xhr && typeof xhr.always === 'function') xhr.always(function () { d.resolve(); }); else d.resolve();
            return d.promise();
        }

        // Put the ids into the group's dropdowns (adding dropdowns when there are more job orders than slots)
        function fillGroup(group, ids) {
            var $group = $('.job-order-group[data-category="' + group + '"]');
            var available = ids.filter(function (id) { return inList(group, id); });
            while (groupSelects(group).length < available.length && $group.find('.add-job-order-select').length) {
                $group.find('.add-job-order-select').first().trigger('click');
            }
            groupSelects(group).each(function (i) {
                $(this).val(available[i] !== undefined ? String(available[i]) : '').trigger('change.select2');
            });
            return ids.filter(function (id) { return available.indexOf(id) === -1; });
        }

        function apply(plan) {
            var heads = (plan.primary_job_orders || []);
            var secs = (plan.secondary_job_orders || []);
            var byGroup = { head: [], b2: [], by: [] };
            heads.concat(secs).forEach(function (j) { var g = GROUP_OF[j.type] || 'head'; if (byGroup[g].indexOf(String(j.id)) === -1) byGroup[g].push(String(j.id)); });
            var names = {};
            heads.concat(secs).forEach(function (j) { names[String(j.id)] = j.no; });

            window.isPopulatingJobOrders = true;
            var missing = [];
            try {
                ['head', 'b2', 'by'].forEach(function (g) { missing = missing.concat(fillGroup(g, byGroup[g])); });
            } finally {
                window.isPopulatingJobOrders = false;
            }

            if (missing.length && window.toastr) {
                toastr.warning('These job orders of Machine Plan #' + plan.id + ' are not available for the selected location / head product: '
                    + missing.map(function (id) { return names[id] || ('#' + id); }).join(', '));
            }
            // Production inputs from the RM QC of these job orders (its listener is on the selects' change event;
            // a native event reaches it whichever of the page's two jQuery copies bound it), then build the
            // output tables once
            var first = $('select.job-order-select').filter(function () { return !!this.value; }).get(0);
            if (first) {
                window.isPopulatingJobOrders = true; // the select's own onchange must not start a merge reload
                try { first.dispatchEvent(new Event('change', { bubbles: true })); } finally { window.isPopulatingJobOrders = false; }
            }
            if (typeof triggerOutputTablesReload === 'function') triggerOutputTablesReload(50, 'full');
        }

        // Plan data of the selected option (plan_picker keeps it on the option: _pvPlan, or data-plan)
        function selectedPlan() {
            var sel = document.getElementById('machine_plan_setting_id');
            if (!sel || sel.selectedIndex < 0 || !sel.value) return null;
            var opt = sel.options[sel.selectedIndex];
            if (opt._pvPlan) return opt._pvPlan;
            try { return JSON.parse(opt.getAttribute('data-plan') || 'null'); } catch (e) { return null; }
        }

        window.pvApplyPlanJobOrders = function () {
            var plan = selectedPlan();
            if (!plan || typeof plan !== 'object' || !plan.id) return;
            if (String(plan.id) === String(appliedPlanId)) return; // already applied: the user's changes stay
            appliedPlanId = plan.id;

            var heads = plan.primary_job_orders || [];
            if (!heads.length && !(plan.secondary_job_orders || []).length) return;
            var planHeadProduct = heads.length ? heads[0].product_id : null;
            var switched = false;

            if (!$('#product_id').val() && planHeadProduct) switched = setHeadProduct(planHeadProduct);

            loadLists().then(function () {
                var headIds = heads.map(function (j) { return String(j.id); });
                var anyHeadListed = headIds.some(function (id) { return inList('head', id); });
                // The plan's job orders belong to another product family: follow the plan's head product
                if (headIds.length && !anyHeadListed && !switched && planHeadProduct
                    && String($('#product_id').val()) !== String(planHeadProduct) && setHeadProduct(planHeadProduct)) {
                    loadLists().then(function () { apply(plan); });
                } else {
                    apply(plan);
                }
            });
        };

        // Run whenever the plan card is drawn (plan loaded for the plant / date, or another plan picked)
        var drawCard = window.pvRenderPlanCard;
        if (typeof drawCard === 'function' && !drawCard._pvJobOrders) {
            window.pvRenderPlanCard = function () {
                var r = drawCard.apply(this, arguments);
                window.pvApplyPlanJobOrders();
                return r;
            };
            window.pvRenderPlanCard._pvJobOrders = true;
        }
    })();
</script>
