{{-- sales-return list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $status = strtolower($group['status'] ?? 'pending');
    $canList = canAccess('sales-return-list');
    $canChange = canAccess('sales-return-create') && auth()->user()->id == $group['created_by_id'] && in_array($status, ['pending', 'reverted']);
    $card = [
        'no' => '#' . $group['sr_no'],
        'status' => [ucfirst($status), ['approved' => 'is-approved', 'rejected' => 'is-rejected', 'pending' => 'is-pending'][$status] ?? ''],
        'date' => \Carbon\Carbon::parse($group['created_at'])->format('d M Y'),
        'heading' => get_customer_name($group['customer_id']),
        'items' => array_map(function ($row) {
            $data = $row['item_data'];
            $amount = ($data->net_amount ?? 0) > 0 ? $data->net_amount : ($data->amount ?? 0);

            return [
                'name' => $row['item']->name ?? 'N/A',
                'desc' => $data->description ?? null,
                'grid' => [
                    'Qty' => number_format($data->quantity ?? 0, 2) . ' ' . ($row['item']->unitOfMeasure->name ?? ''),
                    'Rate' => number_format($data->rate ?? 0, 2),
                    'Amount' => number_format($amount, 2),
                ],
            ];
        }, $group['items']),
        'actions' => [
            $canList ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.sales-return.view', ['id' => $group['id']]), 'title' => 'View Sale Return', 'width' => '100%'] : null,
            $canList ? ['icon' => 'fa fa-history', 'label' => 'Audit Logs', 'url' => route('sales.sales-return.audit-logs', ['id' => $group['id']]), 'title' => 'Audit Logs: Sales Return #' . $group['sr_no'], 'width' => '55%'] : null,
            $canChange ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.sales-return.edit', ['sales_return' => $group['id']]), 'title' => 'Edit Sale Return', 'width' => '100%'] : null,
            $canChange ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.sales-return.destroy', ['sales_return' => $group['id']]), 'list' => route('sales.get.sales-return.list')] : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
