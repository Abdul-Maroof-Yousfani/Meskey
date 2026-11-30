{{-- payment-intimation list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $decoded = json_decode($row->bank ?? '', true);
    $bankNames = match (true) {
        !empty($row->bank) => is_array($decoded) ? implode(', ', $decoded) : $row->bank,
        $row->deposits && $row->deposits->count() > 0 => $row->deposits->map(fn ($d) => $d->bank->bank_name ?? null)->filter()->unique()->implode(', '),
        default => $row->bank_relation->bank_name ?? null,
    };
    $card = [
        'no' => $row->sale_order->reference_no ?? 'N/A',
        'status' => [$row->status_label, ['verified' => 'is-approved', 'not_verified' => '', 'rejected' => 'is-rejected'][$row->status] ?? 'is-pending'],
        'heading' => $row->customer->name ?? 'N/A',
        'grid' => [
            'Payment Deposit' => number_format($row->payment_deposit, 2),
            'Bank' => $bankNames,
        ],
        'actions' => [
            ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.payment-intimation.show', $row->id), 'title' => 'View Payment Intimation', 'width' => '60%'],
            $row->canBeEdited() || canAccess('payment-intimation-status')
                ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.payment-intimation.edit', $row->id), 'title' => 'Edit Payment Intimation', 'width' => '60%']
                : null,
            canAccess('mange-payment-intimation') && (auth()->user()->user_type === 'super-admin' || $row->sale_order?->created_by == auth()->user()->id)
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.payment-intimation.destroy', $row->id), 'list' => route('sales.get.payment-intimation.list')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
