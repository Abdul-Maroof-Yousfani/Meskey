{{-- receiving-request list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $dc = $row->deliveryChallan;
    $canList = canAccess('receiving-request-list');
    $card = [
        'no' => 'DC# ' . ($row->dc_no ?? 'N/A'),
        'status' => [ucfirst($row->am_approval_status), ['approved' => 'is-approved', 'rejected' => 'is-rejected', 'pending' => 'is-pending'][strtolower($row->am_approval_status ?? '')] ?? ''],
        'date' => $row->dc_date ? $row->dc_date->format('d M Y') : 'N/A',
        'heading' => $dc->customer->name ?? 'N/A',
        'grid' => [
            'DO#' => $dc && $dc->delivery_order->count() > 0 ? $dc->delivery_order->pluck('reference_no')->implode(', ') : ($dc->reference_number ?? 'N/A'),
            'Commodity' => $row->items->map(fn ($i) => $i->product?->name ?? $i->item_name ?? 'Unknown')->unique()->filter()->implode(', '),
        ],
        'chips' => [['ft-truck', $row->truck_number]],
        'actions' => [
            $canList ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.receiving-request.view', $row->id), 'title' => 'View Receiving Request', 'width' => '80%'] : null,
            canAccess('receiving-request-create') && $row->am_approval_status !== 'approved'
                ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.receiving-request.edit', $row->id), 'title' => 'Edit Receiving Request', 'width' => '80%']
                : null,
            $canList ? ['icon' => 'fa fa-history', 'label' => 'Audit Logs', 'url' => route('sales.receiving-request.audit-logs', $row->id), 'title' => 'Audit Logs: Receiving Request #' . $row->dc_no, 'width' => '55%'] : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
