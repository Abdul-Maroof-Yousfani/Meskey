{{-- "Select All | Clear All" at the top of every Arrival Locations dropdown (Assign Company + Edit Company modals).
     Bound on the document, so it keeps working however often the dropdowns are rebuilt. --}}
<style>
    .arrival-select-all { display: flex; justify-content: space-between; padding: 6px 10px; border-bottom: 1px solid #e5e7eb; background: #f8f9fa; font-size: 13px; }
    .arrival-select-all a { cursor: pointer; font-weight: 600; text-decoration: none; }
    .arrival-select-all a:hover { text-decoration: underline; }
    .arrival-select-all a[data-act="none"] { color: #dc3545; }
</style>
<script>
    (function () {
        function arrivalValues($select) {
            return $select.find('option').filter(function () {
                return this.getAttribute('value') !== null && this.value !== '' && !this.disabled;
            }).map(function () { return this.value; }).get();
        }

        $(document)
            .off('select2:open.arrivalSelectAll', 'select.arrival-select')
            .on('select2:open.arrivalSelectAll', 'select.arrival-select', function () {
                const $select = $(this);
                const select2 = $select.data('select2');
                if (!select2 || !select2.$dropdown) return;

                const $panel = select2.$dropdown.find('.select2-dropdown');
                $panel.find('.arrival-select-all').remove();
                if (!arrivalValues($select).length) return;

                const $bar = $('<div class="arrival-select-all">' +
                    '<a data-act="all">Select All</a>' +
                    '<a data-act="none">Clear All</a>' +
                    '</div>');
                // mousedown would close the dropdown before the click lands
                $bar.on('mousedown', function (e) { e.preventDefault(); });
                $bar.on('click', 'a', function (e) {
                    e.preventDefault();
                    const all = $(this).data('act') === 'all';
                    $select.val(all ? arrivalValues($select) : []).trigger('change');
                    $select.select2('close');
                });
                $panel.prepend($bar);
            });
    })();
</script>
