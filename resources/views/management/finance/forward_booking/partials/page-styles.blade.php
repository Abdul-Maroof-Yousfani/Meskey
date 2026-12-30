<style>
    .forward-booking-page .page-title + small { display: block; margin-top: 2px; }

    .forward-booking-page .fb-stat {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 78px;
        padding: 12px 14px;
        background: #fff;
        border: 1px solid #e4e8ee;
        border-left: 4px solid var(--fb-tone);
        border-radius: 6px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
    }

    .forward-booking-page .fb-stat > i {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 38px;
        height: 38px;
        border-radius: 50%;
        font-size: 18px;
        color: var(--fb-tone);
        background: var(--fb-tone-soft);
    }

    .forward-booking-page .fb-stat span { display: block; color: #6b7785; font-size: 12px; }
    .forward-booking-page .fb-stat strong { display: block; margin-top: 2px; font-size: 18px; color: #1f2d3d; }
    .forward-booking-page .fb-stat strong small { font-size: 11px; font-weight: 500; color: #6b7785; }

    .forward-booking-page .fb-stat-primary { --fb-tone: #3b7ddd; --fb-tone-soft: #e8f0fc; }
    .forward-booking-page .fb-stat-warning { --fb-tone: #f0a500; --fb-tone-soft: #fff4dc; }
    .forward-booking-page .fb-stat-success { --fb-tone: #28a745; --fb-tone-soft: #e3f5e8; }
    .forward-booking-page .fb-stat-danger { --fb-tone: #dc3545; --fb-tone-soft: #fbe5e7; }
    .forward-booking-page .fb-stat-info { --fb-tone: #17a2b8; --fb-tone-soft: #e0f4f7; }

    .forward-booking-page .card-header .form-label { font-size: 12px; color: #6b7785; margin-bottom: 4px; }
    .forward-booking-page .table th { vertical-align: middle; white-space: nowrap; font-size: 12px; text-transform: uppercase; color: #5b6573; }
    .forward-booking-page .table td { vertical-align: middle; }
    .forward-booking-page .table .btn-sm + .btn-sm { margin-left: 4px; }
</style>

<script>
    function fbLetterUrl(url, query) {
        return url + (url.indexOf('?') === -1 ? '?' : '&') + query;
    }

    // Every letter print asks first: edit the text (saved per record) and print, or print straight away.
    window.fbPrintLetter = function (url, title) {
        Swal.fire({
            title: title || 'Print Letter',
            html: 'Do you want to edit the letter text before printing?<br><small class="text-muted">Direct Print uses the text saved for this letter, otherwise the default text.</small>',
            icon: 'question',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: '<i class="ft-edit-3 mr-1"></i> Edit & Print',
            denyButtonText: '<i class="ft-printer mr-1"></i> Direct Print',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#3b7ddd',
            denyButtonColor: '#28a745',
            reverseButtons: false
        }).then(function (result) {
            if (result.isConfirmed) {
                window.open(fbLetterUrl(url, 'edit=1'), '_blank');
            } else if (result.isDenied) {
                fbDirectPrint(url);
            }
        });
    };

    // Loads the letter in a hidden frame and opens the print dialog straight away.
    window.fbDirectPrint = function (url) {
        $('#fb-print-frame').remove();
        $('<iframe>', { id: 'fb-print-frame', title: 'Letter' })
            .css({ position: 'fixed', right: 0, bottom: 0, width: 0, height: 0, border: 0 })
            .on('load', function () {
                try {
                    this.contentWindow.focus();
                    this.contentWindow.print();
                } catch (e) {
                    window.open(url, '_blank');
                }
            })
            .attr('src', fbLetterUrl(url, 'embed=1'))
            .appendTo('body');
    };

    // Delete a booking (master user only). It first asks what goes with it: if realizations or a
    // close out voucher exist, the popup lists them, as they are deleted with the booking.
    window.fbDeleteBooking = function (infoUrl, url) {
        var esc = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
        var money = function (n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

        Swal.fire({ title: 'Checking...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });

        $.get(infoUrl).done(function (info) {
            var html = '';
            if (info.has_data) {
                html += '<div style="text-align:left;font-size:14px">'
                    + '<p class="text-danger mb-1"><strong>Data exists for booking ' + esc(info.booking_no) + '. It will be deleted with the booking:</strong></p><ul style="padding-left:18px;margin:0">';
                if (info.closed_out) {
                    html += '<li>Close out' + (info.voucher ? ' and payment voucher <strong>' + esc(info.voucher) + '</strong> with its ledger entries' : ' (voucher not posted)') + '</li>';
                }
                info.realizations.forEach(function (r) {
                    html += '<li>Realization #' + r.id + ' of ' + esc(r.date) + ': ' + money(r.amount) + ' ' + esc(r.currency || '')
                        + (r.deleted ? ' <small class="text-muted">(already deleted)</small>' : '')
                        + (r.eforms ? ', ' + r.eforms + ' E-Form' + (r.eforms > 1 ? 's' : '') : '')
                        + (r.adjustments ? ', ' + r.adjustments + ' adjustment' + (r.adjustments > 1 ? 's' : '') : '')
                        + (r.other_bookings.length ? '<br><small class="text-danger">Also removes its lines of: ' + r.other_bookings.map(esc).join(', ') + '</small>' : '')
                        + '</li>';
                });
                html += '</ul><p class="mt-1 mb-0">This cannot be undone.</p></div>';
            } else {
                html = 'Booking <strong>' + esc(info.booking_no) + '</strong> will be deleted. This cannot be undone.';
            }

            Swal.fire({
                title: info.has_data ? 'Delete booking and its data?' : 'Are you sure?',
                html: html,
                icon: 'warning',
                width: info.has_data ? 600 : undefined,
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: info.has_data ? 'Yes, delete all' : 'Yes, delete it!'
            }).then(function (result) {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: { _method: 'DELETE', _token: $('meta[name="csrf-token"]').attr('content') }
                }).done(function (resp) {
                    Swal.fire('Deleted!', resp.message || 'Booking deleted.', 'success').then(function () {
                        var run = window.filterRunners && window.filterRunners.filterForm;
                        if (typeof run === 'function') run();
                        else window.location.reload();
                    });
                }).fail(function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Cannot delete', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong.' });
                });
            });
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'Cannot delete', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong.' });
        });
    };

    // Delete a realization, then reload the list (or the page if there is no list runner).
    window.fbDelete = function (url) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: url,
                method: 'POST',
                data: { _method: 'DELETE', _token: $('meta[name="csrf-token"]').attr('content') },
                success: function (resp) {
                    Swal.fire('Deleted!', resp.message || 'Record deleted.', 'success').then(function () {
                        var run = window.filterRunners && window.filterRunners.filterForm;
                        if (typeof run === 'function') run();
                        else window.location.reload();
                    });
                },
                error: function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Cannot delete', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong.' });
                }
            });
        });
    };
</script>
