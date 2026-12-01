{{-- first-weighbridge list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $lpItem = $row->loadingProgramItem;
    $do = $lpItem?->deliveryOrders?->first();
    $so = $lpItem?->saleOrders?->first();
    $card = [
        'no' => '#' . ($lpItem?->transaction_number ?? 'N/A'),
        'date' => $row->created_at->format('d-m-Y H:i'),
        'heading' => $do?->customer?->name ?? $so?->customer?->name ?? 'N/A',
        'grid' => [
            'Commodity' => $do?->delivery_order_data?->first()?->item?->name ?? $so?->sales_order_data?->first()?->item?->name ?? 'N/A',
            'Weight' => $row->first_weight,
        ],
        'chips' => [['ft-truck', $lpItem?->truck_number]],
        'actions' => [
            canAccess('sales-first-weighbridge')
                ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.first-weighbridge.edit', $row->id), 'title' => 'View First Weighbridge', 'readonly' => true]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
