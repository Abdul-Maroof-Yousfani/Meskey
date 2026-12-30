{{-- Excel export of the whole filtered list, not only the page on screen: fetch the list with all=1
     into a hidden box, export that table, then drop it. --}}
<script>
    window.fbExportAll = function (button, listUrl, tableId, fileName) {
        var $btn = $(button);
        if ($btn.prop('disabled')) return;
        var html = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Exporting...');

        var data = $('#filterForm').serializeArray().filter(function (f) { return f.name !== 'page'; });
        data.push({ name: 'all', value: 1 });

        $.ajax({ url: listUrl, type: 'POST', data: $.param(data) })
            .done(function (response) {
                // Scripts are left out: the summary cards already show these totals
                var $box = $('<div class="d-none"></div>').appendTo('body');
                $box.append($($.parseHTML(response, document, false)));
                var exportId = tableId + '-export';
                $box.find('#' + tableId).attr('id', exportId);
                exportToExcel(exportId, fileName);
                $box.remove();
            })
            .fail(function (xhr, status, error) {
                if (typeof handleAjaxError === 'function') handleAjaxError(xhr, status, error);
            })
            .always(function () {
                $btn.prop('disabled', false).html(html);
            });
    };
</script>
