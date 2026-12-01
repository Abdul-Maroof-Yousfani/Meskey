<script>
    /*
     * Current stock in RM QC (from the stocks table: stock-in minus stock-out).
     * - Badge after the commodity name: stock of that commodity at the selected company location.
     * - "Location Stock" column: stock of that commodity at the row's Location / Sub Location.
     */
    window.rmQcStockUrl = '{{ route('job-order-rm-qc.stock') }}';

    window.rmQcFormatStock = function (qty) {
        return (parseFloat(qty) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    window.rmQcCompanyLocationId = function () {
        return $('#locationSelect').val() || $('[name="company_location_id"]').val() || '';
    };

    // Stock of one QC row for its Location / Sub Location
    window.updateRmQcRowStock = function ($row) {
        var $cell = $row.find('.row-location-stock');
        var commodityId = $row.closest('.commodity-table').data('commodity-id');
        var locationId = $row.find('select[name*="[location_id]"]').val() || '';
        var sublocationId = $row.find('select[name*="[sublocation_id]"]').val() || '';

        if (!commodityId || (!locationId && !sublocationId)) {
            $cell.text('-').removeClass('text-danger');
            return;
        }

        // Only the latest request of a row is applied
        var token = ($row.data('stockToken') || 0) + 1;
        $row.data('stockToken', token);
        $cell.html('<i class="ft-loader spinner"></i>');

        $.get(window.rmQcStockUrl, {
            product_id: commodityId,
            company_location_id: rmQcCompanyLocationId(),
            location_id: locationId,
            sublocation_id: sublocationId
        }, function (res) {
            if ($row.data('stockToken') !== token) return;
            var qty = parseFloat(res.location_stock) || 0;
            $cell.text(rmQcFormatStock(qty)).toggleClass('text-danger', qty <= 0);
        }).fail(function () {
            if ($row.data('stockToken') !== token) return;
            $cell.text('-');
        });
    };

    // Commodity stock badges + every row (e.g. after the company location changed)
    window.refreshRmQcStocks = function () {
        $('#qcCommoditiesSection .commodity-table').each(function () {
            var $table = $(this);
            $.get(window.rmQcStockUrl, {
                product_id: $table.data('commodity-id'),
                company_location_id: rmQcCompanyLocationId()
            }, function (res) {
                $table.find('.commodity-current-stock').text(rmQcFormatStock(res.commodity_stock));
            });
            $table.find('tbody tr.location-row').each(function () {
                updateRmQcRowStock($(this));
            });
        });
    };

    // Location / Sub Location picked in a row (run after the other handlers so the sub location reset is seen)
    $(document).off('change.rmQcStock', '.location-row select[name*="[location_id]"], .location-row select[name*="[sublocation_id]"]')
        .on('change.rmQcStock', '.location-row select[name*="[location_id]"], .location-row select[name*="[sublocation_id]"]', function () {
            var $row = $(this).closest('tr');
            setTimeout(function () { updateRmQcRowStock($row); }, 0);
        });

    // New row is a copy of the last one: clear its stock
    $(document).off('click.rmQcStock', '.add-location-row').on('click.rmQcStock', '.add-location-row', function () {
        var commodityId = $(this).data('commodity-id');
        setTimeout(function () {
            $('.commodity-table[data-commodity-id="' + commodityId + '"] tbody tr.location-row').last()
                .find('.row-location-stock').text('-').removeClass('text-danger');
        }, 0);
    });
</script>
