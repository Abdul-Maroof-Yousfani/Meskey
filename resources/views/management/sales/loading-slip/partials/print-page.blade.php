{{-- One loading slip sheet. Used by the loading slip print and as the last page of the gate pass. --}}
@php
    $ticket = $loadingSlip->loadingProgramItem;
    $weighbridge = $loadingSlip->secondWeighbridge;

    // The slip only stores the first DO's qty, so a slip with several DOs takes it from the DOs
    $deliveryOrders = $ticket?->deliveryOrders ?? collect();
    $hasMultipleDos = $deliveryOrders->count() > 1;
    $doQty = $hasMultipleDos
        ? $deliveryOrders->sum(fn($do) => $do->delivery_order_data->sum('qty'))
        : ($loadingSlip->do_qty ?? 0);

    // Left and right field of each row
    $rows = [
        ['Ticket #', $ticket->transaction_number ?? '', 'Date', $loadingSlip->created_at->format('d-M-Y h:i A')],
        ['Party Name', $loadingSlip->customer ?? '', 'Truck No', $ticket->truck_number ?? ''],
        ['Commodity', $loadingSlip->commodity ?? '', 'Driver Name', $ticket->driver_name ?? ''],
        ['Brand', $loadingSlip->brand ?? $ticket->brand->name ?? '', 'Driver Contact', $ticket->contact_details ?? ''],
        ['Location', $ticket->arrivalLocation->name ?? '', 'Gaala', $ticket->subArrivalLocation->name ?? ''],
        ['First Weight', number_format($weighbridge->first_weight ?? 0), 'Second Weight', number_format($weighbridge->second_weight ?? 0)],
        ['Tare Weight', '0', 'Net Weight', number_format($weighbridge->net_weight ?? 0)],
        [$hasMultipleDos ? 'Total DO Qty' : 'DO Qty', number_format($doQty), 'Suggested Qty', number_format($ticket->qty ?? 0)],
        ['Bag Type', 'P.P', 'Empty Bags', '0'],
        ['Seal No', $loadingSlip->seal_no ?? '', 'Station', ''],
        ['Broker Name', '', '', ''],
    ];
@endphp

<div class="page">
    @include('management.sales.print.header', ['logoText' => 'Original / Duplicate'])

    <div class="title">Loading Account (Local)</div>

    @include('management.sales.print.details', ['rows' => $rows])

    @if ($hasMultipleDos)
        <table>
            <tr>
                <th>Delivery Order</th>
                <th class="number">DO Qty</th>
            </tr>
            @foreach ($deliveryOrders as $do)
                <tr>
                    <td>{{ $do->do_no_with_ref }}</td>
                    <td class="number">{{ number_format($do->delivery_order_data->sum('qty')) }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td>Total</td>
                <td class="number">{{ number_format($doQty) }}</td>
            </tr>
        </table>
    @endif

    @include('management.sales.print.details', [
        'rows' => [
            ['Stacks', $loadingSlip->no_of_bags ?? '', '', ''],
            ['Total Stacks', '1', 'Total Bags', $loadingSlip->no_of_bags ?? ''],
        ],
    ])
</div>
