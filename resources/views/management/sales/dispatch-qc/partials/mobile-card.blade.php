{{-- dispatch-qc list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $card = [
        'no' => '#' . ($row->loadingProgramItem->transaction_number ?? 'N/A'),
        'status' => [ucfirst($row->status), $row->status == 'accept' ? 'is-approved' : 'is-rejected'],
        'date' => $row->created_at->format('d-m-Y H:i'),
        'heading' => $row->commodity ?? 'N/A',
        'chips' => [['ft-truck', $row->loadingProgramItem->truck_number ?? null]],
        'actions' => [
            canAccess('dispatch-qc')
                ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.dispatch-qc.show', $row->id), 'title' => 'View Dispatch QC', 'readonly' => true]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
