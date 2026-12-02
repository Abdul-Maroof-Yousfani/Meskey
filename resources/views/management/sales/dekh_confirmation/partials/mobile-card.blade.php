{{-- Dekh Confirmation list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $conf = $row->confirmation;
    $isCompleted = $conf && $conf->is_completed;
    $rawStatus = ($conf ? strtolower($conf->am_approval_status ?? '') : '') ?: strtolower($row->confirmation_approval_status ?? '');
    $vehicleNo = $conf?->vehicle_no ?? $row->vehicle_no;
    $inquiry = $row->salesInquiries?->first();
    $order = $row->salesOrders?->first();

    $approval = match (true) {
        $rawStatus === 'reverted' => ['Reverted', 'is-pending'],
        !$isCompleted => ['Awaiting Completion', ''],
        $rawStatus === 'approved' => ['Approved', 'is-approved'],
        $rawStatus === 'rejected' => ['Rejected', 'is-rejected'],
        default => [ucfirst($rawStatus ?: 'Pending'), 'is-pending'],
    };
    $completion = match (true) {
        $isCompleted => 'Completed' . ($conf->completed_at ? ', ' . \Carbon\Carbon::parse($conf->completed_at)->format('d M, h:i A') : ''),
        $rawStatus === 'reverted' => 'Pending (Reverted)',
        default => 'Pending',
    };

    $card = [
        'no' => '#' . $row->inspection_no,
        'status' => $approval,
        'date' => implode(', ', array_filter([
            $row->date ? \Carbon\Carbon::parse($row->date)->format('d M Y') : 'N/A',
            $row->created_at?->format('h:i A'),
        ])),
        'heading' => $row->party_name,
        'tags' => [
            $inquiry ? ['Inquiry ' . $inquiry->inquiry_no, 'is-auto'] : null,
            $order ? ['Order ' . $order->reference_no, 'is-inner'] : null,
        ],
        'grid' => [
            'Location' => $row->location?->name,
            'Factory' => $row->factory?->name ?: $row->items->first()?->factory?->name,
            'Completion' => $completion,
            'Vehicle No' => $vehicleNo ?: 'Not Assigned',
        ],
        'items' => $row->items->map(fn ($it) => [
            'name' => $it->item?->name,
            'grid' => array_filter([
                'Weight' => number_format($it->weight, 2) . ' kg',
                'Confirmation' => $isCompleted ? ($it->is_confirmed ? 'Confirmed' : 'Not Confirmed') : null,
            ]),
        ])->all(),
        'chips' => [
            ['ft-phone', $row->party_contact_no],
            ['ft-tag', filled($row->reference) ? 'Ref: ' . $row->reference : null],
        ],
        'actions' => [
            ['icon' => 'ft-eye', 'label' => 'View & Process', 'url' => route('sales.dekh-confirmation.view', $row->id), 'title' => 'Dekh Confirmation - #' . $row->inspection_no, 'width' => '85%'],
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
