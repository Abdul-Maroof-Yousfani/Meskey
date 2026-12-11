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
    // Delete a booking / realization, then reload the page.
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
                        window.location.reload();
                    });
                },
                error: function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Cannot delete', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong.' });
                }
            });
        });
    };
</script>
