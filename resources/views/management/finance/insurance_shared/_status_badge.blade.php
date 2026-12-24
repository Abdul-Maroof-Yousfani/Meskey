@php
    $badges = [
        'active' => ['success', 'Active'],
        'inactive' => ['secondary', 'Inactive'],
        'expiring' => ['warning', 'Expiring'],
        'expired' => ['danger', 'Expired'],
        'upcoming' => ['info', 'Upcoming'],
        'cancelled' => ['secondary', 'Cancelled'],
        'intimated' => ['info', 'Intimated'],
        'under_survey' => ['warning', 'Under Survey'],
        'approved' => ['primary', 'Approved'],
        'settled' => ['success', 'Settled'],
        'rejected' => ['danger', 'Rejected'],
    ];
    [$color, $text] = $badges[$status] ?? ['secondary', ucfirst($status)];
@endphp
<span class="badge badge-{{ $color }}">{{ $text }}</span>
