{{-- inquiry list - MOBILE card (< 768px). Markup: management/sales/partials/mobile-card. Column / action changed in getList? Change it here too. --}}
@php
    $status = strtolower($group['status'] ?? 'pending');
    $stage = strtolower($group['si_approval_stage'] ?? 'stage_1_pending');
    $badge = match (true) {
        $status === 'approved' => ['Approved', 'is-approved'],
        $status === 'rejected' || $stage === 'rejected' => ['Rejected', 'is-rejected'],
        $status === 'reverted' || $stage === 'reverted' => ['Reverted', ''],
        $stage === 'headoffice_pending' => ['Pending HO', 'is-pending'],
        default => ['Pending (Stage 1)', 'is-pending'],
    };
    $user = auth()->user();
    $canEdit = $user->id == $group['created_by_id'] || $user->user_type == 'admin'
        || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Admin', 'Super Admin', 'admin', 'super-admin']));
    $locked = $stage === 'headoffice_pending';
    $canCreate = canAccess('sales-inquiry-create');
    $psi = $group['pre_sale_inspection'] ?? null;

    $card = [
        'no' => '#' . $group['inquiry_no'],
        'status' => $badge,
        'date' => \Carbon\Carbon::parse($group['date'])->format('d M Y') . ', ' . \Carbon\Carbon::parse($group['created_at'])->format('h:i A'),
        'heading' => $group['customer'] ? get_customer_name($group['customer']) : 'N/A',
        'tags' => [
            filled($group['contract_type']) ? [ucfirst($group['contract_type'])] : null,
            $psi ? ['Dekh #' . $psi->inspection_no, 'is-auto'] : null,
        ],
        'items' => array_map(fn ($row) => [
            'name' => $row['item']->name ?? 'N/A',
            'desc' => $row['item_data']->description,
            'grid' => [
                'Qty' => round($row['item_data']->qty) . ' ' . ($row['item']->unitOfMeasure->name ?? ''),
                'Rate' => number_format($row['item_data']->rate, 2) . '/kg',
                'Rate (Mond)' => number_format($row['item_data']->rate_per_mond, 2),
            ],
        ], $group['items']),
        'chips' => [
            ['ft-user', $group['contact_person']],
            ['ft-info', count($group['items']) === 0 ? 'No items' : null],
        ],
        'actions' => [
            canAccess('sales-inquiry-list')
                ? ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('sales.sales-inquiry.view', ['sales_inquiry' => $group['id']]), 'title' => 'View Sales Inquiry', 'width' => '90%']
                : null,
            $canCreate && $canEdit && ($locked || !in_array($status, ['approved', 'rejected']))
                ? ['icon' => $locked ? 'ft-lock' : 'ft-edit', 'label' => $locked ? 'Edit (locked, pending HO)' : 'Edit', 'url' => route('sales.sales-inquiry.edit', ['sales_inquiry' => $group['id']]), 'title' => 'Edit Sales Inquiry', 'width' => '90%']
                : null,
            $canCreate && $user->id == $group['created_by_id'] && (($status === 'pending' && $stage === 'stage_1_pending') || $status === 'reverted' || $stage === 'reverted')
                ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('sales.sales-inquiry.destroy', ['sales_inquiry' => $group['id']]), 'list' => route('sales.get.sales-inquiry.list')]
                : null,
        ],
    ];
@endphp

@include('management.sales.partials.mobile-card', ['card' => $card])
