{{-- sales-invoice list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $can = canAccess('sales-invoice');
    $canChange = $can && auth()->user()->id == $group['created_by_id']
        && ($group['status'] === 'pending' || ($group['status'] === 'reverted' && count($group['items']) > 0));
    $card = [
        'no' => '#' . $group['si_no'],
        'status' => [ucfirst($group['status']), ['approved' => 'is-approved', 'rejected' => 'is-rejected', 'pending' => 'is-pending'][strtolower($group['status'])] ?? ''],
        'date' => \Carbon\Carbon::parse($group['invoice_date'])->format('d M Y'),
        'heading' => $group['customer']->name ?? 'N/A',
        'items' => array_map(fn ($row) => [
            'name' => $row['item']->name ?? 'N/A',
            'desc' => $row['item_data']->line_desc,
            'grid' => [
                'Qty' => (string) ($row['item_data']->qty + 0),
                'Rate' => number_format($row['item_data']->rate, 2),
                'Net Amount' => number_format($row['item_data']->net_amount, 2),
            ],
        ], $group['items']),
        'chips' => count($group['items']) === 0 ? [['ft-info', 'No items']] : [],
        'actions' => [
            $can ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.get.sales-invoice.view', ['sales_invoice' => $group['id']]), 'title' => 'View Sales Invoice', 'width' => '100%'] : null,
            $canChange ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.sales-invoice.edit', ['sales_invoice' => $group['id']]), 'title' => 'Edit Sales Invoice', 'width' => '100%'] : null,
            $canChange ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.sales-invoice.destroy', ['sales_invoice' => $group['id']]), 'list' => route('sales.get.sales-invoice.list')] : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
