{{-- Finance dashboard: tabs on top, one per finance area; the selected tab's details show below.
     The selected tab is kept in the browser. --}}
@php
    $sections = array_filter([
        'loans' => canAccess('finance-stats-loan') ? ['Loans', 'ft-briefcase'] : null,
        'payment_vouchers' => canAccess('payment-voucher') ? ['Payment Vouchers', 'ft-arrow-up-right'] : null,
        'receipt_vouchers' => canAccess('receipt-voucher') ? ['Receipt Vouchers', 'ft-arrow-down-left'] : null,
        'journal_vouchers' => canAccess('journal-voucher') ? ['Journal Vouchers', 'ft-book'] : null,
        'forward_booking' => canAccess('forward-booking') ? ['Forward Booking', 'ft-trending-up'] : null,
    ]);
    $first = array_key_first($sections);
@endphp
<div class="col-12 fd-root">
    @if (empty($sections))
        <div class="fd-panel">
            <div class="fd-coming">You do not have permission to view any finance stats.</div>
        </div>
    @else
        <div class="fd-tabs" role="tablist" aria-label="Finance dashboard">
            @foreach ($sections as $key => [$title, $icon])
                <button type="button" class="fd-tab {{ $key === $first ? 'active' : '' }}" role="tab"
                    id="fd-tab-{{ $key }}" data-section="{{ $key }}" aria-controls="fd-panel-{{ $key }}"
                    aria-selected="{{ $key === $first ? 'true' : 'false' }}" tabindex="{{ $key === $first ? 0 : -1 }}">
                    <i class="{{ $icon }}"></i>{{ $title }}
                </button>
            @endforeach
        </div>

        @foreach ($sections as $key => [$title, $icon])
            <div class="fd-panel {{ $key === $first ? 'active' : '' }}" role="tabpanel" id="fd-panel-{{ $key }}"
                data-section="{{ $key }}" aria-labelledby="fd-tab-{{ $key }}">
                @if ($key === 'loans')
                    @include('management.dashboard.finance._loans', ['loan' => $financeLoans])
                @else
                    <div class="fd-coming">Stats for {{ $title }} will be added here.</div>
                @endif
            </div>
        @endforeach
    @endif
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
        --fd-accent: #26499b;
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
        --fd-accent: #9db4f0;
        --fd-series-1: #338ced;
        --fd-series-2: #e76624;
        --fd-track: #1f3b63;
    }
    /* Tabs scroll sideways when they do not fit (mobile) */
    .fd-tabs { display: flex; gap: 6px; overflow-x: auto; padding: 6px; margin-bottom: 14px; background: var(--fd-surface);
        border: 1px solid var(--fd-border); border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, .06); scrollbar-width: thin; }
    .fd-tab { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border: 0; border-radius: 8px;
        background: transparent; color: var(--fd-text-2); font-size: 14px; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background .15s, color .15s; }
    .fd-tab:hover { background: rgba(38, 73, 155, .07); color: var(--fd-text); }
    .fd-tab.active { background: #26499b; color: #ffffff; }
    .fd-tab:focus { outline: none; }
    .fd-tab:focus-visible { outline: 2px solid var(--fd-accent); outline-offset: 2px; }
    .fd-panel { display: none; background: var(--fd-surface); border: 1px solid var(--fd-border); border-radius: 12px; padding: 18px;
        margin-bottom: 14px; box-shadow: 0 1px 3px rgba(0, 0, 0, .06); }
    .fd-panel.active { display: block; }
    .fd-coming { color: var(--fd-text-2); padding: 18px 0; text-align: center; }
</style>

<script>
    $(function() {
        const storeKey = 'finance-dashboard-tab';
        const $tabs = $('.fd-tab');

        function select(key, focus) {
            const $tab = $tabs.filter('[data-section="' + key + '"]');
            if (!$tab.length) return;

            $tabs.removeClass('active').attr({ 'aria-selected': 'false', tabindex: -1 });
            $tab.addClass('active').attr({ 'aria-selected': 'true', tabindex: 0 });
            $('.fd-panel').removeClass('active').filter('[data-section="' + key + '"]').addClass('active');
            if (focus) $tab.trigger('focus');
            localStorage.setItem(storeKey, key);
            // Charts are sized to their box: draw them once the panel is visible
            $(window).trigger('fd:resize');
        }

        $tabs.on('click', function() {
            select($(this).data('section'));
        });

        // Left / right arrows move between tabs
        $tabs.on('keydown', function(e) {
            const i = $tabs.index(this);
            const next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: $tabs.length - 1 }[e.key];
            if (next === undefined) return;
            e.preventDefault();
            select($tabs.eq((next + $tabs.length) % $tabs.length).data('section'), true);
        });

        select(localStorage.getItem(storeKey) || $tabs.first().data('section'));
    });
</script>
