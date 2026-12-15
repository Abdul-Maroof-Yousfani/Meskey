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

    $leftFields = [
        'Ticket #' => $ticket->transaction_number ?? '',
        'Commodity' => $loadingSlip->commodity ?? '',
        'Brand' => $loadingSlip->brand ?? $ticket->brand->name ?? '',
        'Second Weight' => number_format($weighbridge->second_weight ?? 0),
        'Location' => $ticket->arrivalLocation->name ?? '',
        'Truck No' => $ticket->truck_number ?? '',
        'Seal No' => $loadingSlip->seal_no ?? '',
        'Empty Bags' => '0',
        'Broker Name' => '',
        'Bag Type' => 'P.P',
    ];
    $rightFields = [
        'Date' => $loadingSlip->created_at->format('d-M-Y h:i A'),
        'Driver Name' => $ticket->driver_name ?? '',
        'Driver Contact' => $ticket->contact_details ?? '',
        'First Weight' => number_format($weighbridge->first_weight ?? 0),
        'Gaala' => $ticket->subArrivalLocation->name ?? '',
        'Tare Weight' => '0',
        'Net Weight' => number_format($weighbridge->net_weight ?? 0),
        'Party Name' => $loadingSlip->customer ?? '',
        ($hasMultipleDos ? 'Total DO Qty' : 'DO Qty') => number_format($doQty),
        'Suggested Qty' => number_format($ticket->qty ?? 0),
        'Station' => '',
    ];
@endphp

<div class="page slip">
    @include('management.sales.print.header')

    <div class="slip-title-container">
        <div class="slip-title">Loading Account (Local)</div>
    </div>

    <div class="main-grid">
        @foreach ([$leftFields, $rightFields] as $fields)
            <div>
                @foreach ($fields as $label => $value)
                    <div class="field-group">
                        <div class="field-label">{{ $label }}</div>
                        <div class="field-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    @if ($hasMultipleDos)
        <table class="do-table">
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

    <div class="stacks-section">
        <div class="section-title">Stacks</div>
        <div class="field-value">{{ $loadingSlip->no_of_bags ?? '' }}</div>
    </div>

    <div class="totals-grid">
        <div>
            <div class="field-group">
                <div class="field-label">Total Stacks</div>
                <div class="field-value">1</div>
            </div>
            <div class="field-group">
                <div class="field-label">Total Bags</div>
                <div class="field-value">{{ $loadingSlip->no_of_bags ?? '' }}</div>
            </div>
        </div>
        <div></div>
    </div>
</div>
