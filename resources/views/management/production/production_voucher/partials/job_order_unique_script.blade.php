{{--
    Top "Job Ord. 1, 2, 3" dropdowns (Head / B2 / BY Products): a Job Order picked in one is not offered
    in the other dropdowns of the same group. Freeing it (clear / change / remove) offers it again.
    Output table rows: "JO Packed in (KG)" (read-only, saved as actual_bag_size) holds the job order's packing size,
    and Qty (kg) is read-only on rows with a Job Order.
    Brand and Job Order of a row stay consistent: clearing the brand, or picking a brand the JO has no
    packing in, removes the JO; picking a JO switches the brand to one of the JO's brands.
    Used by create + edit.
--}}
<style>
    /* JO dropdowns of the output tables: options taken by another row are hidden, not just greyed */
    .pv-jo-dropdown .select2-results__option[aria-disabled="true"] { display: none; }
</style>
<script>
    (function () {
        var JO_SELECT = 'select[name="output_job_order_id[]"]';
        // Change handlers are bound with this selector: the page runs $(document).off('change', JO_SELECT), which
        // would also remove our handlers if they used the same selector string
        var JO_SELECT_BIND = 'tr ' + JO_SELECT;
        var TABLES = '#productionHeadProductsTable, #productionB2ProductsTable, #productionByProductsTable';

        // Select2 4.0.x caches each option's data (incl. "disabled"); keep that cache in step
        var s2Utils = null;
        try { s2Utils = $.fn.select2.amd.require('select2/utils'); } catch (e) { s2Utils = null; }

        function setOptionDisabled(option, disabled) {
            option.disabled = disabled;
            if (s2Utils && s2Utils.GetData) {
                var data = s2Utils.GetData(option, 'data');
                if (data) data.disabled = disabled;
            }
        }

        /*
         * One Job Order once in the top "Job Ord. 1, 2, 3 ..." dropdowns of a group (Head / B2 / BY Products):
         * a JO taken by another select of the group is hidden in this one and can't be picked.
         * Not for the table rows: a job order gets one row per packing item (and Copy duplicates a row),
         * so several rows of one table can rightly have the same JO.
         */
        var GROUP_SELECT = 'select.job-order-select';
        var SCOPES = [
            { select: GROUP_SELECT, scope: '.job-order-group', message: 'This Job Order is already selected in this group.' }
        ];
        $(document).off('select2:opening.pvJoUnique select2:open.pvJoUnique select2:selecting.pvJoUnique', JO_SELECT);

        function takenInScope($select, def) {
            var taken = {};
            $select.closest(def.scope).find(def.select).not($select).each(function () {
                var v = String($(this).val() || '');
                if (v) taken[v] = true;
            });
            return taken;
        }

        function refreshJobOrderChoices($select, def) {
            if (!$select.closest(def.scope).length) return;
            var own = String($select.val() || '');
            var taken = takenInScope($select, def);
            $select.find('option').each(function () {
                var v = String(this.value || '');
                setOptionDisabled(this, v !== '' && v !== own && !!taken[v]);
            });
        }

        SCOPES.forEach(function (def) {
            $(document)
                .off('select2:opening.pvJoUnique', def.select)
                .on('select2:opening.pvJoUnique', def.select, function () {
                    refreshJobOrderChoices($(this), def);
                })
                .off('select2:open.pvJoUnique', def.select)
                .on('select2:open.pvJoUnique', def.select, function () {
                    var s2 = $(this).data('select2');
                    if (s2 && s2.$dropdown) s2.$dropdown.find('.select2-dropdown').addClass('pv-jo-dropdown');
                })
                // Safety net: never let a taken JO be picked
                .off('select2:selecting.pvJoUnique', def.select)
                .on('select2:selecting.pvJoUnique', def.select, function (e) {
                    var data = e.params && e.params.args ? e.params.args.data : null;
                    var v = data && data.id ? String(data.id) : '';
                    if (v && takenInScope($(this), def)[v]) {
                        e.preventDefault();
                        if (window.toastr) toastr.warning(def.message);
                    }
                });
        });

        // Top group selects: a JO already in the group (set some other way) is cleared again
        $(document)
            .off('change.pvJoUnique', GROUP_SELECT)
            .on('change.pvJoUnique', GROUP_SELECT, function () {
                var $select = $(this), v = String($select.val() || '');
                if (v && takenInScope($select, SCOPES[0])[v]) {
                    $select.val('').trigger('change');
                    if (window.toastr) toastr.warning(SCOPES[0].message);
                }
            });

        $(document)
            .off('change.pvJoUnique', JO_SELECT_BIND)
            .on('change.pvJoUnique', JO_SELECT_BIND, function () {
                var $select = $(this);
                // "JO Packed in (KG)": the picked job order's packing size (stays as is when Packed in is edited)
                var $picked = $select.find('option:selected');
                var joSize = $select.val() ? $picked.attr('data-bag-size') : '';
                $select.closest('tr').find('.output-packed-display').val(joSize == null ? '' : joSize);
                syncOutputRow($select.closest('tr'));
            });

        /*
         * Qty (kg) is read-only when the row has a Job Order (it is No. of Bags x Packed in).
         * "JO Packed in (KG)" is only set from the job order (above), never from the Packed in field.
         */
        function syncOutputRow($row) {
            if (!$row.find('input[name="output_bag_size[]"]').length) return;
            var hasJo = !!$row.find(JO_SELECT).val();
            $row.find('input[name="output_qty[]"]')
                .prop('readonly', hasJo)
                .toggleClass('output-qty-locked', hasJo)
                .attr('title', hasJo ? 'Calculated from No. of Bags x Packed in (KG) because a Job Order is selected' : null);
        }

        function syncAllOutputRows() {
            $(TABLES).find('tbody tr').each(function () { syncOutputRow($(this)); });
        }

        $(document).off('input.pvPacked change.pvPacked', 'input[name="output_bag_size[]"]');

        /*
         * Brand <-> Job Order of an output row:
         *  - brand cleared                      -> the row's Job Order is removed
         *  - brand changed to one the JO has    -> Job Order stays
         *  - brand changed to one the JO lacks  -> Job Order is removed
         *  - JO picked whose brands don't include the row brand -> brand becomes the JO's brand
         * A JO's brands are the brands of its packing items (option data-brand-ids, else data-brand-id).
         */
        var BRAND_SELECT = 'select[name="output_brand_id[]"]';

        function joBrandIds($joSelect) {
            var $opt = $joSelect.find('option:selected');
            if (!$joSelect.val() || !$opt.length) return [];
            var ids = String($opt.attr('data-brand-ids') || '').split(',').map(function (x) { return $.trim(x); }).filter(Boolean);
            if (!ids.length && $opt.attr('data-brand-id')) ids = [String($opt.attr('data-brand-id'))];
            return ids;
        }

        $(document)
            .off('change.pvBrandJo', BRAND_SELECT)
            .on('change.pvBrandJo', BRAND_SELECT, function () {
                var $brand = $(this), $row = $brand.closest('tr');
                if (!$row.closest(TABLES).length) return;
                var $jo = $row.find(JO_SELECT);
                if (!$jo.val()) return;

                var brand = String($brand.val() || '');
                var joText = $.trim($jo.find('option:selected').text()).split(' ')[0];
                if (!brand) {
                    $jo.val('').trigger('change');
                    if (window.toastr) toastr.info('Brand removed, so Job Order ' + joText + ' was removed from this row.');
                    return;
                }
                var ids = joBrandIds($jo);
                if (ids.length && ids.indexOf(brand) === -1) {
                    $jo.val('').trigger('change');
                    if (window.toastr) toastr.warning('Job Order ' + joText + ' has no packing in brand ' + $.trim($brand.find('option:selected').text()) + ', so it was removed from this row.');
                }
            });

        // JO dropdown of a row lists only the job orders of the row's brand (all of them while no brand is set)
        function optionBrandIds(option) {
            var ids = String($(option).attr('data-brand-ids') || '').split(',').map(function (x) { return $.trim(x); }).filter(Boolean);
            if (!ids.length && $(option).attr('data-brand-id')) ids = [String($(option).attr('data-brand-id'))];
            return ids;
        }
        function refreshJoByBrand($jo) {
            var brand = String($jo.closest('tr').find(BRAND_SELECT).val() || '');
            $jo.find('option').each(function () {
                if (!this.value) { setOptionDisabled(this, false); return; }
                var ids = optionBrandIds(this);
                // a JO without brand info is always listed
                setOptionDisabled(this, !!brand && ids.length > 0 && ids.indexOf(brand) === -1);
            });
        }
        $(document)
            .off('select2:opening.pvJoBrand', JO_SELECT_BIND)
            .on('select2:opening.pvJoBrand', JO_SELECT_BIND, function () {
                if ($(this).closest(TABLES).length) refreshJoByBrand($(this));
            })
            .off('select2:open.pvJoBrand', JO_SELECT_BIND)
            .on('select2:open.pvJoBrand', JO_SELECT_BIND, function () {
                var s2 = $(this).data('select2');
                if (s2 && s2.$dropdown) s2.$dropdown.find('.select2-dropdown').addClass('pv-jo-dropdown');
            });

        // After a JO is picked (and the page has filled its values): make the row brand one of the JO's brands
        $(document)
            .off('change.pvJoBrand', JO_SELECT_BIND)
            .on('change.pvJoBrand', JO_SELECT_BIND, function () {
                var $jo = $(this);
                setTimeout(function () {
                    var $row = $jo.closest('tr'), $brand = $row.find(BRAND_SELECT);
                    if (!$jo.val() || !$brand.length || !$row.closest(TABLES).length) return;
                    var ids = joBrandIds($jo);
                    var current = String($brand.val() || '');
                    if (ids.length && ids.indexOf(current) === -1) {
                        var preferred = String($jo.find('option:selected').attr('data-brand-id') || '');
                        var next = ids.indexOf(preferred) !== -1 ? preferred : ids[0];
                        if ($brand.find('option[value="' + next + '"]').length) $brand.val(next).trigger('change');
                    }
                }, 0);
            });

        // Rows come and go (AJAX reloads, Add More, Copy, Remove): re-sync whenever the tables change
        var syncTimer = null;
        function scheduleSync() {
            clearTimeout(syncTimer);
            syncTimer = setTimeout(syncAllOutputRows, 30);
        }
        if (window.MutationObserver) {
            $(TABLES).each(function () {
                new MutationObserver(scheduleSync).observe(this, { childList: true, subtree: true });
            });
        }
        $(scheduleSync);
    })();
</script>
<style>
    /* Qty of a row with a Job Order: calculated, not typed */
    input.output-qty-locked[readonly] { background-color: #eef1f4; cursor: not-allowed; }
    .output-packed-display[readonly] { background-color: #f7f7f8; }
</style>
