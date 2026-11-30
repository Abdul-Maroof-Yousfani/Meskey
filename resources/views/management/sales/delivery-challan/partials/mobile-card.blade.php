{{-- delivery-challan list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $status = strtolower($group['status'] ?? 'pending');
    $stage = $group['pending_stage'] ?? null;
    $user = auth()->user();
    $canList = canAccess('sales-delivery-challan-list');
    $canChange = canAccess('sales-delivery-challan-create') && in_array($group['status'], ['pending', 'reverted'])
        && ($user->id == $group['created_by_id'] || $user->user_type === 'super-admin' || $user->hasRole('Admin') || $user->hasRole('admin'));
    $gateOuts = $canList && $status === 'approved' ? array_values(array_filter($group['items'], fn ($i) => !empty($i['accepted_qc_id']))) : [];

    $card = [
        'no' => '#' . $group['so_no'],
        'status' => match (true) {
            $status === 'approved' => ['Approved', 'is-approved'],
            $status === 'rejected' => ['Rejected', 'is-rejected'],
            $status === 'reverted' => ['Reverted', ''],
            (bool) $stage => ['Pending Stage ' . $stage, 'is-pending'],
            default => ['Pending', 'is-pending'],
        },
        'date' => \Carbon\Carbon::parse($group['delivery_date'])->format('d M Y') . ', ' . \Carbon\Carbon::parse($group['created_at'])->format('h:i A'),
        'heading' => $group['customer']->name ?? '',
        'tags' => [($group['is_bardana'] ?? false) ? ['Bardana', 'is-warn'] : null],
        'grid' => ['Factory' => $group['factory_name'] ?? 'N/A'],
        'items' => array_map(fn ($row) => [
            'name' => getItem($row['item_data']->item_id)?->name,
            'desc' => $row['item_data']->description,
            'grid' => [
                'Qty' => round($row['item_data']->qty) . ' ' . ($row['item']->unitOfMeasure->name ?? ''),
                'Truck No' => $row['item_data']->truck_no ?: '--',
            ],
        ], $group['items']),
        'actions' => [
            $canList ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.get.delivery-challan.view', ['delivery_challan' => $group['id']]), 'title' => 'View Delivery Challan', 'width' => '60%'] : null,
            $canChange ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.delivery-challan.edit', ['delivery_challan' => $group['id']]), 'title' => 'Edit Delivery Challan', 'width' => '60%'] : null,
            ...array_map(fn ($i) => [
                'icon' => 'ft-file',
                'label' => 'Gate Out Pass' . (count($gateOuts) > 1 ? ' - ' . ($i['truck_no'] ?: '#' . $i['accepted_qc_id']) : ''),
                'url' => route('sales.get.dispatch-qc.gate-out', $i['accepted_qc_id']),
                'title' => 'Gate Out',
                'readonly' => true,
                'width' => '100%',
            ], $gateOuts),
            $canList ? ['icon' => 'fa fa-history', 'label' => 'Audit Logs', 'url' => route('sales.delivery-challan.audit-logs', ['id' => $group['id']]), 'title' => 'Audit Logs: Delivery Challan #' . $group['so_no'], 'width' => '55%'] : null,
            $canChange
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.delivery-challan.destroy', ['delivery_challan' => $group['id']]), 'list' => route('sales.get.delivery-challan.list')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
