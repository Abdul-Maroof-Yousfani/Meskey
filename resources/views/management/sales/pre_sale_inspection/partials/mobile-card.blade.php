{{-- Pre Sale Dekh list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $status = strtolower($row->am_approval_status ?? 'pending');
    $canChange = !in_array($status, ['approved', 'rejected']) && canAccess('dekh-create');
    $factory = $row->factory ?? $row->arrivalLocation;
    $inquiry = $row->salesInquiries?->first();
    $order = $row->salesOrders?->first();

    $card = [
        'no' => '#' . $row->inspection_no,
        'status' => [ucfirst($status), match ($status) {
            'approved' => 'is-approved',
            'rejected' => 'is-rejected',
            'reverted' => '',
            default => 'is-pending',
        }],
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
            'Factory' => $factory?->name,
        ],
        'items' => $row->items->map(fn ($it) => [
            'name' => $it->item?->name,
            'grid' => array_filter([
                'Weight' => number_format($it->weight, 2) . ' kg',
                'Factory' => $it->factory?->name,
                'Section' => $it->section?->name,
            ]),
        ])->all(),
        'chips' => [
            ['ft-phone', $row->party_contact_no],
            ['ft-tag', filled($row->reference) ? 'Ref: ' . $row->reference : null],
            ['ft-message-square', filled($row->remarks) ? Str::limit($row->remarks, 45) : null],
        ],
        'actions' => [
            ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.pre-sale-inspection.view', $row->id), 'title' => 'View Pre Sale Dekh', 'width' => '80%'],
            $canChange
                ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('sales.pre-sale-inspection.edit', $row->id), 'title' => 'Edit Pre Sale Dekh', 'width' => '80%']
                : null,
            $canChange
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.pre-sale-inspection.destroy', $row->id), 'list' => route('sales.get.pre-sale-inspection.list')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
