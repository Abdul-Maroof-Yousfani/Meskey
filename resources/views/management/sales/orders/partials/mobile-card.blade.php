{{-- orders list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $status = strtolower($group['status'] ?? 'pending');
    $stage = strtolower($group['so_approval_stage'] ?? 'stage_1_pending');
    $badge = match (true) {
        $status === 'approved' => ['Approved', 'is-approved'],
        $status === 'rejected' || $stage === 'rejected' => ['Rejected', 'is-rejected'],
        $status === 'reverted' || $stage === 'reverted' => ['Reverted', ''],
        $stage === 'headoffice_pending' => ['Pending HO', 'is-pending'],
        default => ['Pending (Stage 1)', 'is-pending'],
    };
    $locked = $stage === 'headoffice_pending';
    $canList = canAccess('sale-order-list') || auth()->user()->can('sale-order-list');
    $canCreate = canAccess('sale-order-create') || auth()->user()->can('sale-order-create');

    $card = [
        'no' => '#' . $group['so_no'],
        'status' => $badge,
        'date' => \Carbon\Carbon::parse($group['created_at'])->format('d M Y, h:i A'),
        'heading' => get_customer_name($group['customer_id']),
        'tags' => [
            ($group['is_closed'] ?? false) ? ['Closed', 'is-danger'] : null,
            ($group['has_pending_amendment'] ?? false) ? ['Date Amendment', 'is-auto'] : null,
            ($group['is_bardana'] ?? false) ? ['Bardana', 'is-warn'] : null,
        ],
        'grid' => [
            'Delivery Date' => \Carbon\Carbon::parse($group['delivery_date'])->format('d M Y'),
            'Sale Inquiry' => $group['inquiry_no'],
            'Sell By' => $group['sale_order']->parent_user->name ?? 'N/A',
        ],
        'items' => array_map(fn ($row) => [
            'name' => $row['item']->name ?? 'N/A',
            'desc' => $row['item_data']->description ?? null,
            'grid' => [
                'Min Qty' => round($row['item_data']->minimum_qty ?? 0) . ' ' . ($row['item']->unitOfMeasure->name ?? ''),
                'Max Qty' => round($row['item_data']->qty ?? 0) . ' ' . ($row['item']->unitOfMeasure->name ?? ''),
                'Rate (kg)' => number_format($row['item_data']->rate, 2),
                'Rate (mond)' => number_format($row['item_data']->rate_per_mond, 2),
                'Amount' => (string) round($row['item_data']->rate * $row['item_data']->qty),
            ],
        ], $group['items']),
        'chips' => [['ft-map-pin', $group['sale_order']->locations->pluck('companyLocation.name')->implode(', ')]],
        'actions' => [
            $canList
                ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.sale-order.view', ['id' => $group['id']]), 'title' => 'View Sales Order', 'width' => '90%']
                : null,
            $canCreate
                ? ['icon' => $locked ? 'ft-lock' : 'ft-edit', 'label' => $locked ? 'Edit (locked, pending HO)' : 'Edit', 'url' => route('sales.sale-order.edit', ['sale_order' => $group['id']]), 'title' => 'Edit Sale Order', 'width' => '90%']
                : null,
            canAccess('sale-order-list')
                ? ['icon' => 'ft-bar-chart-2', 'label' => 'DO Stats', 'url' => route('sales.sale-order.do-stats', ['id' => $group['id']]), 'title' => 'Delivery Order Stats - SO #' . $group['so_no'], 'width' => '80%']
                : null,
            $canList
                ? ['icon' => 'fa fa-history', 'label' => 'Audit Logs', 'url' => route('sales.sale-order.audit-logs', ['id' => $group['id']]), 'title' => 'Audit Logs: Sales Order #' . $group['so_no'], 'width' => '55%']
                : null,
            $canCreate && (($status === 'pending' && $stage === 'stage_1_pending') || $status === 'reverted' || $stage === 'reverted')
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.sale-order.destroy', ['sale_order' => $group['id']]), 'list' => route('sales.get.sales-order.list')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
