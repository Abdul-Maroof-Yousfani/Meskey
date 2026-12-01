<script>
    /*
     * Location / Sub Location selects of the RM QC rows.
     * - Select2 on both selects (also on rows added with "Add More Location").
     * - Sub Location only lists the sub locations of the row's Location. The options are rebuilt from
     *   window.rmQcAllSublocations (hidden <option>s do not work with Select2).
     */
    @php
        $rmQcSublocationList = collect($sublocations ?? [])->map(function ($s) {
            return ['id' => $s->id, 'name' => $s->name, 'arrival_location_id' => $s->arrival_location_id];
        })->values();
    @endphp
    window.rmQcAllSublocations = @json($rmQcSublocationList);

    window.rmQcRowSelects = '.location-row select[name*="[location_id]"], .location-row select[name*="[sublocation_id]"]';

    // Fill the row's Sub Location with the sub locations of its Location; keepValue is kept when it belongs there
    window.rmQcFilterSublocations = function ($row, keepValue) {
        var $sub = $row.find('select[name*="[sublocation_id]"]');
        var locationId = String($row.find('select[name*="[location_id]"]').val() || '');
        var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };

        var html = '<option value="">' + (locationId ? 'Select Sub Location' : 'Select Location first') + '</option>';
        var found = false;
        (window.rmQcAllSublocations || []).forEach(function (s) {
            if (locationId === '' || String(s.arrival_location_id) !== locationId) return;
            if (keepValue != null && String(s.id) === String(keepValue)) found = true;
            html += '<option value="' + s.id + '" data-location-id="' + s.arrival_location_id + '">' + esc(s.name) + '</option>';
        });

        $sub.html(html).val(found ? String(keepValue) : '').trigger('change.select2');
    };

    // (Re)start Select2 on the row's Location / Sub Location selects
    window.rmQcInitRowSelect2 = function ($row) {
        $row.find('select[name*="[location_id]"], select[name*="[sublocation_id]"]').each(function () {
            var $select = $(this);
            if ($select.hasClass('select2-hidden-accessible') && $select.data('select2')) {
                $select.select2('destroy');
            }
            $select.select2({ width: '100%' });
        });
    };

    // Row copied with .clone(): drop the copied Select2 markup so Select2 can start on it fresh
    window.rmQcCleanClonedRow = function ($row) {
        $row.find('.select2-container').remove();
        $row.find('select')
            .removeClass('select2-hidden-accessible')
            .removeAttr('data-select2-id aria-hidden tabindex')
            .removeData('select2');
        $row.find('option').removeAttr('data-select2-id');
    };

    // Location changed in a row -> only its sub locations, nothing picked yet
    $(document).off('change.rmQcSubFilter', '.location-row select[name*="[location_id]"]')
        .on('change.rmQcSubFilter', '.location-row select[name*="[location_id]"]', function () {
            rmQcFilterSublocations($(this).closest('tr'), null);
        });

    // Rows on the page now: filter sub locations (keeping the saved one) and start Select2
    $('#qcCommoditiesSection .location-row').each(function () {
        var $row = $(this);
        if ($row.find('select[name*="[location_id]"]').hasClass('select2-hidden-accessible')) return;
        rmQcFilterSublocations($row, $row.find('select[name*="[sublocation_id]"]').val());
        rmQcInitRowSelect2($row);
    });
</script>
