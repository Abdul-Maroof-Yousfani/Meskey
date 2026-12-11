{{-- Shared look for the Forward Booking drawer forms (booking, realization, close out). --}}
<style>
    .forward-booking-drawer-form { padding: 4px 6px 0; }
    .forward-booking-drawer-form .fb-drawer-section-title { display: flex; flex-direction: column; gap: 2px; padding: 0 2px 12px; margin-bottom: 16px; border-bottom: 1px solid #e8edf3; font-weight: 700; font-size: 15px; }
    .forward-booking-drawer-form .fb-drawer-section-title small { color: #8492a6; font-size: 12px; font-weight: 400; }
    .forward-booking-drawer-form .fb-drawer-panel { padding: 16px 16px 4px; margin-bottom: 16px; background: #fff; border: 1px solid #e6ebf2; border-radius: 8px; }
    .forward-booking-drawer-form .fb-panel-heading { margin-bottom: 14px; font-weight: 700; text-transform: uppercase; font-size: 12px; letter-spacing: .3px; color: #34495e; }
    .forward-booking-drawer-form .fb-panel-heading small { text-transform: none; letter-spacing: 0; }
    .forward-booking-drawer-form .form-group { margin-bottom: 14px; }
    .forward-booking-drawer-form label { margin-bottom: 5px; color: #5b6573; font-size: 11px; font-weight: 600; text-transform: uppercase; }

    /* Line tables (payment detail, exchange rate, adjustment): fixed columns, no sideways scroll */
    .forward-booking-drawer-form .fb-line-table { width: 100%; table-layout: fixed; margin-bottom: 14px; }
    .forward-booking-drawer-form .fb-line-table th { padding: 8px; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #5b6573; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; background: #f5f7fa; }
    .forward-booking-drawer-form .fb-line-table td { padding: 8px; vertical-align: top; }
    .forward-booking-drawer-form .fb-line-table td.fb-cell-middle { vertical-align: middle; }
    .forward-booking-drawer-form .fb-line-table .form-control { min-width: 0; }
    .forward-booking-drawer-form .fb-line-table .fb-line-hint { display: block; margin-top: 4px; font-size: 11px; }
    .forward-booking-drawer-form .fb-line-table tfoot td { background: #fafbfc; }

    /* Select2 inside the drawer: same height as the other inputs */
    .forward-booking-drawer-form .select2-container { width: 100% !important; }
    .forward-booking-drawer-form .select2-container .select2-selection--single { height: calc(1.5em + .75rem + 2px); display: flex; align-items: center; }
    .forward-booking-drawer-form .select2-container .select2-selection--single .select2-selection__rendered { width: 100%; padding-right: 28px; line-height: 1.5; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .forward-booking-drawer-form .select2-container .select2-selection--single .select2-selection__arrow { height: 100%; }
    .forward-booking-drawer-form .select2-container .select2-selection--multiple { min-height: calc(1.5em + .75rem + 2px); }

    .forward-booking-drawer-form .fb-totals { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-bottom: 14px; }
    .forward-booking-drawer-form .fb-totals > div { flex: 0 1 190px; padding: 8px 12px; background: #f7f9fc; border: 1px solid #e6ebf2; border-radius: 6px; text-align: right; }
    .forward-booking-drawer-form .fb-totals span { display: block; color: #5b6573; font-size: 11px; text-transform: uppercase; }
    .forward-booking-drawer-form .fb-totals strong { font-size: 16px; }

    /* Buttons stay visible at the bottom of the drawer */
    .forward-booking-drawer-form .bottom-button-bar { position: sticky; bottom: 0; z-index: 5; margin: 8px -6px 0; padding: 12px 6px; background: #fff; border-top: 1px solid #e8edf3; }
    .forward-booking-drawer-form .bottom-button-bar .btn + .btn { margin-left: 6px; }
</style>

<script>
    // Searchable select inside the drawer (dropdown attached to the drawer so it is not hidden behind it).
    window.fbSelect2 = window.fbSelect2 || function ($elements, options) {
        if (!$.fn.select2) return;
        $elements.each(function () {
            var $select = $(this);
            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }
            $select.select2($.extend({
                width: '100%',
                dropdownParent: $('#modal-sidebar').length ? $('#modal-sidebar') : $(document.body),
                placeholder: $select.find('option[value=""]').first().text() || 'Select',
                allowClear: false
            }, options || {}));
        });
    };
</script>
