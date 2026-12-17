{{-- loading-slip list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $qc = $row->loadingProgramItem->dispatchQc ?? null;
    // edited after the rejected QC = waiting for QC again
    $reopened = $qc && $qc->status === 'reject' && $row->logs->where('dispatch_qc_id', $qc->id)->isNotEmpty();
    $can = canAccess('loading-slip');
    $canChange = $can && (!$qc || $qc->status == 'reject');
    // Sale Order / saare DO close: update() rokta hai, is liye Edit nahi
    $locked = $can && $row->operationLockReason() !== null;
    $card = [
        'no' => '#' . ($row->loadingProgramItem->transaction_number ?? 'N/A'),
        'status' => match (true) {
            !$qc || $reopened => ['QC: Pending', 'is-pending'],
            $qc->status === 'accept' => ['QC: Accepted', 'is-approved'],
            $qc->status === 'reject' => ['QC: Rejected', 'is-rejected'],
            default => ['QC: ' . ucfirst($qc->status), ''],
        },
        'date' => $row->created_at->format('d-m-Y H:i'),
        'heading' => $row->customer ?? 'N/A',
        'grid' => [
            'Commodity' => $row->commodity,
            'Brand' => $row->brand ?? $row->loadingProgramItem->brand->name ?? 'N/A',
            'No. of Bags' => $row->no_of_bags,
            'Kilogram' => number_format($row->kilogram, 2),
        ],
        'chips' => [['ft-truck', $row->loadingProgramItem->truck_number ?? null]],
        'actions' => [
            $can ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.loading-slip.show', $row->id), 'title' => 'View Loading Slip', 'readonly' => true] : null,
            !$locked && ($canChange || ($can && $row->mustReduceForClosedDeliveryOrder()))
                ? ['icon' => 'ft-edit', 'label' => $canChange ? 'Edit' : 'Edit (DO closed, reduce slip)', 'url' => route('sales.loading-slip.edit', $row->id), 'title' => 'Edit Loading Slip']
                : null,
            $can ? ['icon' => 'ft-printer', 'label' => 'Print', 'href' => route('sales.loading-slip.print', $row->id)] : null,
            $canChange
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.loading-slip.destroy', $row->id), 'list' => route('sales.get.loading-slip')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
