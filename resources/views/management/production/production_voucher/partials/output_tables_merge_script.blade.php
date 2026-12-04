{{--
    Output tables (Head / B2 / By Products): when only the job order selection changes, the tables are
    MERGED instead of rebuilt, so what was typed in the other rows stays:
      - rows of a job order that is no longer selected are removed,
      - rows of a newly selected job order are added (an untouched product row it replaces is removed),
      - a product left without any row gets its plain row back,
      - the other rows keep their values; only their Job Order dropdown options are refreshed.
    Head product / location / by-product changes still rebuild the tables (mode 'full', the default).
    The page's table loaders call pvApplyTableHtml(target, html, mode) instead of target.html(html).
    Used by create + edit.
--}}
<script>
    (function () {
        var PRODUCT = 'select[name="output_product_id[]"], input[name="output_product_id[]"]';
        var JO = 'select[name="output_job_order_id[]"]';

        function dataRows($tbody) {
            return $tbody.children('tr').not('.commodity-total-row, .table-success, .ant-table-placeholder, .b2-total-row, .by-total-row');
        }
        function productOf($row) { return String($row.find(PRODUCT).first().val() || ''); }
        function jobOrderOf($row) { return String($row.find(JO).first().val() || ''); }
        function isSaved($row) { return $row.find('input[name="output_id[]"]').length > 0; }
        function isUntouched($row) {
            var filled = false;
            $row.find('input[name="output_no_of_bags[]"], input[name="output_qty[]"]').each(function () {
                if (parseFloat($(this).val()) > 0) filled = true;
            });
            return !filled && !$.trim($row.find('textarea[name="output_remarks[]"]').val() || '');
        }
        function selectedJobOrderIds() {
            var ids = [];
            $('select.job-order-select').each(function () {
                var v = $(this).val();
                if (v && ids.indexOf(String(v)) === -1) ids.push(String(v));
            });
            return ids;
        }

        // Strip select2 artifacts from server rows before they are inserted (select2 is set up again by the caller)
        function cleanRow($row) {
            $row.find('.select2-container').remove();
            $row.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
            $row.find('option').removeAttr('data-select2-id');
            return $row;
        }

        window.pvApplyTableHtml = function ($target, html, tablesMode) {
            var mode = tablesMode || 'full';
            var $tbody = $target.find('tbody').first();
            var curRows = $tbody.length ? dataRows($tbody) : $();

            if (mode !== 'merge' || !curRows.length) {
                $target.html(html);
                return;
            }

            var $new = $('<div>').html(html);
            var $newTbody = $new.find('tbody').first();
            if (!$newTbody.length) { $target.html(html); return; }
            var newRows = dataRows($newTbody);
            var selected = selectedJobOrderIds();

            // 1. rows of job orders that are no longer selected
            curRows.each(function () {
                var jo = jobOrderOf($(this));
                if (jo && selected.indexOf(jo) === -1) $(this).remove();
            });

            var $anchor = $tbody.children('tr.commodity-total-row, tr.table-success, tr.ant-table-placeholder').first();
            function insert($row) {
                cleanRow($row);
                if ($anchor.length) $anchor.before($row); else $tbody.append($row);
            }

            // 2. rows of newly selected job orders
            var curJobOrders = {};
            dataRows($tbody).each(function () { var jo = jobOrderOf($(this)); if (jo) curJobOrders[jo] = true; });
            var added = newRows.filter(function () {
                var jo = jobOrderOf($(this));
                return jo && !curJobOrders[jo] && selected.indexOf(jo) !== -1;
            });
            var addedProducts = {};
            added.each(function () { addedProducts[productOf($(this))] = true; });
            // an untouched plain row of the same product is replaced by the job order rows (as a full reload would)
            dataRows($tbody).each(function () {
                var $r = $(this);
                if (!jobOrderOf($r) && !isSaved($r) && addedProducts[productOf($r)] && isUntouched($r)) $r.remove();
            });
            // job order rows go with the other job order rows (after the last one), not below the plain rows
            added.each(function () {
                var $row = cleanRow($(this));
                var $lastJo = dataRows($tbody).filter(function () { return !!jobOrderOf($(this)); }).last();
                var $firstRow = dataRows($tbody).first();
                if ($lastJo.length) $lastJo.after($row);
                else if ($firstRow.length) $firstRow.before($row);
                else insert($row);
            });

            // 3. a product left without any row gets its plain (no job order) row back
            var hasProduct = {};
            dataRows($tbody).each(function () { hasProduct[productOf($(this))] = true; });
            newRows.each(function () {
                var $r = $(this), p = productOf($r);
                if (p && !jobOrderOf($r) && !isSaved($r) && !hasProduct[p]) { insert($r); hasProduct[p] = true; }
            });

            // 4. Job Order dropdowns of the kept rows: options of the current selection, value kept
            var optionsByProduct = {};
            newRows.each(function () {
                var p = productOf($(this)), $sel = $(this).find(JO).first();
                if (p && $sel.length && !optionsByProduct[p]) optionsByProduct[p] = $sel.html();
            });
            dataRows($tbody).each(function () {
                var $sel = $(this).find(JO).first(), p = productOf($(this));
                if (!$sel.length || !optionsByProduct[p]) return;
                var val = String($sel.val() || '');
                var $opts = $('<select>').html(optionsByProduct[p]);
                if (val && !$opts.find('option[value="' + val + '"]').length) return; // keep a row's own choice
                $sel.html(optionsByProduct[p]);
                $sel.find('option').removeAttr('data-select2-id').prop('selected', false);
                $sel.val(val);
            });

            // 5. empty-state row / total row
            var any = dataRows($tbody).length > 0;
            $tbody.children('tr.ant-table-placeholder').toggleClass('d-none', any);
            $tbody.children('tr.commodity-total-row, tr.table-success').toggleClass('d-none', !any);
        };
    })();
</script>
