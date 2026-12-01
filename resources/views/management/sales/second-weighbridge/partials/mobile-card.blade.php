{{-- second-weighbridge list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $card = [
        'no' => '#' . ($row->loadingSlip->loadingProgramItem->transaction_number ?? 'N/A'),
        'date' => $row->created_at->format('d-m-Y H:i'),
        'heading' => $row->loadingSlip->commodity ?? 'N/A',
        'grid' => ['Net Weight' => $row->net_weight],
        'actions' => [
            canAccess('sales-second-weighbridge')
                ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.second-weighbridge.edit', $row->id), 'title' => 'View Second Weighbridge', 'readonly' => true]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
