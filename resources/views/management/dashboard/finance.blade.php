{{-- Finance dashboard: one collapsible section per finance area. Open / closed state is kept in the browser. --}}
@php
    $sections = array_filter([
        'loans' => canAccess('finance-stats-loan') ? ['Loans', 'ft-briefcase', true] : null,
        'payment_vouchers' => canAccess('payment-voucher') ? ['Payment Vouchers', 'ft-arrow-up-right', false] : null,
        'receipt_vouchers' => canAccess('receipt-voucher') ? ['Receipt Vouchers', 'ft-arrow-down-left', false] : null,
        'journal_vouchers' => canAccess('journal-voucher') ? ['Journal Vouchers', 'ft-book', false] : null,
        'forward_booking' => canAccess('forward-booking') ? ['Forward Booking', 'ft-trending-up', false] : null,
    ]);
@endphp
<div class="col-12 fd-root">
    @if (empty($sections))
        <div class="fd-section">
            <div class="fd-coming">You do not have permission to view any finance stats.</div>
        </div>
    @endif
    @foreach ($sections as $key => [$title, $icon, $ready])
        <div class="fd-section" data-section="{{ $key }}">
            <button type="button" class="fd-section-head" aria-expanded="false">
                <span><i class="{{ $icon }} mr-1"></i>{{ $title }}</span>
                <i class="ft-chevron-down fd-chevron"></i>
            </button>
            <div class="fd-section-body">
                @if ($key === 'loans')
                    @include('management.dashboard.finance._loans', ['loan' => $financeLoans])
                @else
                    <div class="fd-coming">Stats for {{ $title }} will be added here.</div>
                @endif
            </div>
        </div>
    @endforeach
</div>

<style>
    .fd-root {
        color-scheme: light;
        --fd-surface: #ffffff;
        --fd-text: #1f2937;
        --fd-text-2: #6b7280;
        --fd-grid: #e7e7e7;
        --fd-axis: #c2c2c2;
        --fd-border: #e5e7eb;
        --fd-series-1: #257de0;
        --fd-series-2: #f47230;
        --fd-track: #cce3fd;
        --fd-warning: #fbb315;
        --fd-critical: #dc3c3d;
    }
    body.layout-dark .fd-root {
        color-scheme: dark;
        --fd-surface: #2d2d2d;
        --fd-text: #efefef;
        --fd-text-2: #9c9c9c;
        --fd-grid: #3d3d3d;
        --fd-axis: #555555;
        --fd-border: #404040;
        --fd-series-1: #338ced;
        --fd-series-2: #e76624;
        --fd-track: #1f3b63;
    }
    .fd-section { background: var(--fd-surface); border: 1px solid var(--fd-border); border-radius: 12px; margin-bottom: 14px; box-shadow: 0 1px 3px rgba(0, 0, 0, .06); }
    .fd-section-head { width: 100%; display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; background: none; border: 0; font-size: 15px; font-weight: 700; color: var(--fd-text); cursor: pointer; text-align: left; }
    .fd-chevron { transition: transform .2s; color: var(--fd-text-2); }
    .fd-section.open .fd-chevron { transform: rotate(180deg); }
    .fd-section-body { display: none; padding: 0 18px 18px; }
    .fd-section.open .fd-section-body { display: block; }
    .fd-section.open .fd-section-head { border-bottom: 1px solid var(--fd-border); margin-bottom: 16px; }
    .fd-coming { color: var(--fd-text-2); padding: 18px 0 4px; text-align: center; }
</style>

<script>
    $(function() {
        const storeKey = 'finance-dashboard-open';
        let saved = null;
        try { saved = JSON.parse(localStorage.getItem(storeKey)); } catch (e) {}
        const open = Array.isArray(saved) ? saved : ['loans'];

        $('.fd-section').each(function() {
            const isOpen = open.includes($(this).data('section'));
            $(this).toggleClass('open', isOpen).find('.fd-section-head').attr('aria-expanded', isOpen);
        });
        // Charts of the sections opened above
        $(window).trigger('fd:resize');

        $('.fd-section-head').on('click', function() {
            const $section = $(this).closest('.fd-section').toggleClass('open');
            $(this).attr('aria-expanded', $section.hasClass('open'));
            localStorage.setItem(storeKey, JSON.stringify($('.fd-section.open').map((i, el) => $(el).data('section')).get()));
            // Charts are sized to their box: draw them once the section is visible
            $(window).trigger('fd:resize');
        });
    });
</script>
