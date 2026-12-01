{{-- logistics-bill list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $dc = $row->deliveryChallan;
    $isXmill = str_replace(['-', ' ', '_'], '', strtolower($dc->sauda_type ?? '')) === 'xmill';
    $commodities = $row->items->map(fn ($i) => $i->product?->name ?? $i->item_name ?? 'Unknown')->unique()->filter()->implode(', ');
    if (!$commodities && $dc) {
        $commodities = $dc->delivery_challan_data->map(fn ($d) => $d->item?->name ?? $d->product?->name ?? 'Unknown')->unique()->filter()->implode(', ');
    }
    $can = canAccess('logistics');
    $card = [
        'no' => 'DC# ' . ($row->dc_no ?? 'N/A'),
        'status' => ['Approved', 'is-approved'],
        'date' => $row->dc_date ? $row->dc_date->format('d M Y') : 'N/A',
        'heading' => $dc->customer->name ?? 'N/A',
        'tags' => [$isXmill ? ['X-Mill', 'is-auto'] : ['Pohanch']],
        'grid' => [
            'DO#' => $dc && $dc->delivery_order->count() > 0 ? $dc->delivery_order->pluck('reference_no')->implode(', ') : ($dc->reference_number ?? 'N/A'),
            'Commodity' => $commodities,
        ],
        'chips' => [['ft-truck', $row->truck_number]],
        'actions' => [
            $can ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.logistics-bill.view', $row->id), 'title' => 'View Logistics Bill', 'width' => '80%'] : null,
            $can ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.logistics-bill.edit', $row->id), 'title' => 'Edit Logistics Bill', 'width' => '80%'] : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
