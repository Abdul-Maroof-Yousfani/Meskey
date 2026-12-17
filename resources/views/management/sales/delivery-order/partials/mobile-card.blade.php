{{-- delivery-order list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
{{-- $refund = get_delivery_order_refund_stats() of this DO, already calculated by the table in getList --}}
@php
    $status = strtolower($group['status'] ?? 'pending');
    $do = $group['sale_order'] ?? null;
    $closed = $do?->do_status === 'closed';
    $user = auth()->user();
    $canList = canAccess('sales-delivery-order-list');
    $canChange = canAccess('sales-delivery-order-create') && $do && !$closed
        && ($user->id == $group['created_by_id'] || $user->user_type === 'super-admin' || $user->hasRole('Admin') || $user->hasRole('admin'));
    $hasRefund = !empty($refund) && ($refund['refunded_amount'] ?? 0) > 0;

    $items = array_map(function ($row) use ($refund, $hasRefund) {
        $qty = (float) $row['item_data']->qty;
        $amount = (float) ($row['item_data']->rate * $row['item_data']->qty);
        $grid = [
            'Qty' => (string) round($qty),
            'Rate' => number_format($row['item_data']->rate, 2) . '/KG',
            'Amount' => number_format($amount, 0),
        ];
        if ($hasRefund) {
            $adjQty = ($refund['total_qty'] ?? 0) > 0 ? round(($refund['refunded_qty'] ?? 0) * ($qty / (float) $refund['total_qty'])) : 0;
            $adjAmount = ($refund['total_value'] ?? 0) > 0 ? round(($refund['refunded_amount'] ?? 0) * ($amount / (float) $refund['total_value'])) : 0;
            $grid['Net Qty'] = (string) max(0, round($qty - $adjQty));
            $grid['Net Amount'] = 'Rs. ' . number_format(max(0, round($amount - $adjAmount)));
        }
        return ['name' => getItem($row['item_data']->item_id)?->name, 'desc' => $row['item_data']->description, 'grid' => $grid];
    }, $group['items']);

    $card = [
        'no' => '#' . $group['so_no'],
        'status' => [ucwords($group['status']), ['approved' => 'is-approved', 'rejected' => 'is-rejected', 'reverted' => ''][$status] ?? 'is-pending'],
        'date' => \Carbon\Carbon::parse($group['created_at'])->format('d M Y, h:i A'),
        'heading' => $group['customer']->name ?? '',
        'tags' => [
            $do?->is_auto_created_from_so ? ['Dummy DO', 'is-auto'] : null,
            $closed ? ['Closed', 'is-danger'] : null,
        ],
        'grid' => [
            'SO No' => $do->salesOrder->reference_no ?? 'N/A',
            'Sell By' => $do->salesOrder->parent_user->name ?? 'N/A',
            'Delivery Date' => \Carbon\Carbon::parse($group['delivery_date'])->format('d M Y'),
        ],
        'items' => $items,
        'actions' => [
            $canList ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.get.delivery-order.view', ['id' => $group['id']]), 'title' => 'View Delivery Order', 'width' => '90%'] : null,
            $canChange && !$do->is_auto_created_from_so
                ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.delivery-order.edit', ['delivery_order' => $group['id']]), 'title' => 'Edit Delivery Order', 'width' => '90%']
                : null,
            $canList ? ['icon' => 'ft-bar-chart-2', 'label' => 'DO Stats', 'url' => route('sales.delivery-order.stats', ['id' => $group['id']]), 'title' => 'Delivery Order Stats - DO #' . $group['sale_order']->reference_no, 'width' => '80%'] : null,
            $canList ? ['icon' => 'fa fa-history', 'label' => 'Audit Logs', 'url' => route('sales.delivery-order.audit-logs', ['id' => $group['id']]), 'title' => 'Audit Logs: Delivery Order #' . $group['sale_order']->reference_no, 'width' => '55%'] : null,
            $canChange && in_array($group['status'], ['pending', 'reverted'])
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.delivery-order.destroy', ['delivery_order' => $group['id']]), 'list' => route('sales.get.delivery-order.list')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
