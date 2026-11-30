{{-- sales-qc list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $card = [
        'no' => '#' . ($row->loadingProgramItem->transaction_number ?? 'N/A'),
        'status' => match (true) {
            $row->status !== 'reject' => ['Accepted', 'is-approved'],
            ($row->am_approval_status ?? 'pending') === 'pending' => ['Pending for Approval', 'is-pending'],
            default => ['Rejected', 'is-rejected'],
        },
        'date' => $row->created_at->format('d-m-Y H:i'),
        'heading' => $row->commodity ?? 'N/A',
        'chips' => [['ft-truck', $row->loadingProgramItem->truck_number ?? null]],
        'actions' => [
            canAccess('sales-qc')
                ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.sales-qc.show', $row->id), 'title' => 'View Sales QC', 'readonly' => true]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
