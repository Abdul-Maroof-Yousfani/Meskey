{{-- Company list mobile card. Keep in sync with getList actions. --}}
@php
    $card = [
        'no' => '#' . $row->id,
        'status' => $row->status == 1 ? ['Active', 'is-approved'] : ['In-active', 'is-rejected'],
        'date' => \Carbon\Carbon::parse($row->created_at)->format('d M Y, h:i A'),
        'heading' => $row->name,
        'grid' => [
            'Phone' => $row->phone,
            'NTN' => $row->ntn,
        ],
        'chips' => [
            ['ft-mail', $row->email],
            ['ft-map-pin', $row->address],
        ],
        'actions' => [
            canAccess('role-edit') ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('company.edit', $row->id), 'title' => 'Edit Company'] : null,
            canAccess('role-delete') ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('company.destroy', $row->id), 'list' => route('get.company')] : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
