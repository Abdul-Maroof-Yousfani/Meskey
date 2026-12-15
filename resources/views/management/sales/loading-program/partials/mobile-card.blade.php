{{-- loading-program list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $tickets = $row->loadingProgramItems;
    $sos = $row->saleOrders->concat([$row->saleOrder])->filter()->unique('id');
    $dos = $row->deliveryOrders->concat([$row->deliveryOrder])->filter()->unique('id');
    $can = canAccess('sales-loading-program');
    // same rule as the table: a program with tickets can be edited until every ticket has its second weighbridge
    $canEdit = $can && ($tickets->isEmpty() || $row->loadingProgramItems()->whereDoesntHave('secondWeighbridge')->exists());

    $card = [
        'no' => $sos->pluck('reference_no')->filter()->implode(', '),
        'date' => $row->created_at->format('d-m-Y H:i'),
        'heading' => $sos->map(fn ($so) => $so->customer?->name)->filter()->unique()->implode(', '),
        'tags' => $dos->map(fn ($do) => ['DO ' . $do->do_no_with_ref . ($do->is_auto_created_from_so ? ' (Dummy)' : ''), 'is-inner'])->values()->all(),
        'grid' => ['Commodity' => $sos->map(fn ($so) => $so->sales_order_data->first()?->item?->name)->filter()->unique()->implode(', ')],
        'items' => $tickets->map(fn ($t) => [
            'name' => $t->transaction_number ?? 'N/A',
            // Sales QC rejected ticket: sirf light red highlight
            'class' => $t->isSalesQcRejected() ? 'qc-rejected-item' : '',
            'grid' => [
                'Truck No' => $t->truck_number,
                'Container No' => $t->container_number ?? '-',
                'Factory' => $t->arrivalLocation->name ?? 'N/A',
                'Gala' => $t->subArrivalLocation->name ?? 'N/A',
                'Suggested Qty' => (string) round($t->qty ?? 0),
            ],
        ])->all(),
        'chips' => $tickets->isEmpty() ? [['ft-info', 'No tickets added']] : [],
        'actions' => [
            $can ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.loading-program.show', $row->id), 'title' => 'View Loading Program', 'readonly' => true, 'width' => '90%'] : null,
            $canEdit ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.loading-program.edit', $row->id), 'title' => 'Edit Loading Program', 'width' => '90%'] : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
