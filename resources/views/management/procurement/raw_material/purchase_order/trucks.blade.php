{{--
    Trucks (arrival tickets) of a purchase order: contract header, summary boxes + ticket table.
    Opened in the side modal from the purchase order listing and the ticket contracts table.

    To use it somewhere else:
        @include('management.procurement.raw_material.purchase_order.trucks', ['tickets' => $tickets])

    $tickets: collection of ArrivalTicket with
        unique_no, truck_no, bilty_no, net_weight, arrived_net_weight,
        first_qc_status, second_qc_status, arrival_slip_status, is_ticket_verified, created_at
    $purchaseOrder (optional): shows the contract #, commodity, supplier and truck progress on top
--}}
@php
    $tickets = collect($tickets ?? []);

    // Rejected in 1st or 2nd QC wins over everything else
    $truckStatus = function ($ticket) {
        if ($ticket->first_qc_status === 'rejected' || $ticket->second_qc_status === 'rejected') {
            return 'rejected';
        }
        return $ticket->arrival_slip_status === 'generated' ? 'completed' : 'in_process';
    };

    $totalTrucks = $tickets->count();
    $rejectedTrucks = $tickets->filter(fn($ticket) => $truckStatus($ticket) === 'rejected')->count();
    $completedTrucks = $tickets->filter(fn($ticket) => $truckStatus($ticket) === 'completed')->count();
    $inProcessTrucks = $totalTrucks - $rejectedTrucks - $completedTrucks;
    $loadedKgs = (float) $tickets->sum('net_weight');
    $totalKgs = (float) $tickets->sum('arrived_net_weight');

    // Trucks received vs ordered (only when the contract has a truck count)
    $orderedTrucks = isset($purchaseOrder) ? (float) ($purchaseOrder->no_of_trucks ?? 0) : 0;
    $receivedTrucks = $totalTrucks - $rejectedTrucks;
    $truckPct = $orderedTrucks > 0 ? ($receivedTrucks / $orderedTrucks) * 100 : 0;
    $truckBar = $truckPct >= 100 ? 'ats-bar-done' : ($truckPct > 0 ? 'ats-bar-progress' : 'ats-bar-none');
@endphp

<style>
    /* Contract header */
    .ats-head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-left: 4px solid #2563eb;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 12px;
    }
    .ats-head .ats-contract { font-size: 15px; font-weight: 700; color: #1f2937; }
    .ats-head .ats-meta { font-size: 12px; color: #6b7280; margin-top: 2px; }
    .ats-head .ats-meta i { margin-right: 2px; }
    .ats-head .ats-meta span + span { margin-left: 12px; }
    .ats-head .ats-trucks { min-width: 220px; }
    .ats-head .ats-trucks-label { display: flex; justify-content: space-between; font-size: 12px; color: #4b5563; margin-bottom: 4px; }

    .ats-progress { height: 7px; border-radius: 4px; background: #e5e7eb !important; margin: 0; }
    .ats-progress .progress-bar.ats-bar-none { background-color: #9ca3af !important; }
    .ats-progress .progress-bar.ats-bar-progress { background-color: #f77e17 !important; }
    .ats-progress .progress-bar.ats-bar-done { background-color: #28a745 !important; }

    /* Summary boxes */
    .ats-boxes {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 12px;
    }
    .ats-box {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 10px 12px;
        background: #fff;
        border-top: 3px solid #cbd5e1;
    }
    .ats-box .ats-label {
        font-size: 11px;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: .3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ats-box .ats-value { font-size: 18px; font-weight: 700; line-height: 1.3; color: #1f2937; white-space: nowrap; }
    .ats-box .ats-value small { font-size: 11px; font-weight: 600; color: #9ca3af; }
    .ats-box.ats-primary { border-top-color: #2563eb; }
    .ats-box.ats-success { border-top-color: #28a745; }
    .ats-box.ats-success .ats-value { color: #15803d; }
    .ats-box.ats-warning { border-top-color: #f77e17; }
    .ats-box.ats-warning .ats-value { color: #c2410c; }
    .ats-box.ats-danger { border-top-color: #ff4961; }
    .ats-box.ats-danger .ats-value { color: #e11d48; }

    /* Desktop table */
    .ats-table thead th {
        background: #f5f7fa;
        color: #6b7280;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        border-bottom: 1px solid #e5e7eb;
        border-top: 0;
        white-space: nowrap;
        padding: 9px 10px;
    }
    .ats-table td { vertical-align: middle; border-top: 1px solid #eef0f3; padding: 9px 10px; font-size: 13px; }
    .ats-table tbody tr:hover > td { background: #fafbfd; }
    .ats-table tr.ats-row-rejected > td { background: #fff5f5; }
    .ats-table tfoot th { background: #f8fafc; border-top: 2px solid #e5e7eb; font-size: 13px; padding: 9px 10px; }
    .ats-table .ats-ticket { font-weight: 700; color: #1f2937; }
    .ats-table .ats-sub { font-size: 12px; color: #8a94a6; }
    .ats-pill {
        display: inline-block;
        border-radius: 12px;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }
    .ats-pill-completed { background: #dcfce7; color: #15803d; }
    .ats-pill-in_process { background: #ffedd5; color: #c2410c; }
    .ats-pill-rejected { background: #ffe4e6; color: #be123c; }
    .ats-table-wrap { border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; }

    /* Instagram style blue tick for verified tickets */
    .ats-verified {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 15px;
        height: 15px;
        margin-left: 4px;
        border-radius: 50%;
        background: #1d9bf0;
        color: #fff;
        font-size: 9px;
        vertical-align: middle;
    }

    .tkc-truck-cards { display: none; }

    @media (max-width: 991.98px) {
        .ats-boxes { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }

    @media (max-width: 767.98px) {
        .tkc-truck-cards { display: block !important; }
        .tkc-truck-cards .tkc { margin-bottom: 10px; }
        .truck-table-wrap { display: none !important; }
        .ats-boxes { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ats-box { padding: 8px 10px; }
        .ats-box .ats-value { font-size: 15px; }
        .ats-head .ats-trucks { min-width: 100%; }
    }
</style>

@isset($purchaseOrder)
    <div class="ats-head">
        <div>
            <div class="ats-contract">Contract # {{ $purchaseOrder->contract_no }}</div>
            <div class="ats-meta">
                <span><i class="ft-box"></i> {{ $purchaseOrder->product->name ?? 'N/A' }}</span>
                @if ($purchaseOrder->supplier)
                    <span><i class="ft-user"></i> {{ $purchaseOrder->supplier->name ?? $purchaseOrder->supplier->company_name ?? '' }}</span>
                @endif
            </div>
        </div>
        @if ($orderedTrucks > 0)
            <div class="ats-trucks">
                <div class="ats-trucks-label">
                    <span>Trucks received <strong>{{ $receivedTrucks + 0 }}</strong> / {{ $orderedTrucks + 0 }}</span>
                    <strong>{{ number_format($truckPct, 1) }}%</strong>
                </div>
                <div class="progress ats-progress">
                    <div class="progress-bar {{ $truckBar }}" style="width: {{ min($truckPct, 100) }}%"></div>
                </div>
            </div>
        @endif
    </div>
@endisset

<div class="ats-boxes">
    <div class="ats-box ats-primary">
        <div class="ats-label">Total Trucks</div>
        <div class="ats-value">{{ $totalTrucks }}</div>
    </div>
    <div class="ats-box ats-success">
        <div class="ats-label">Completed</div>
        <div class="ats-value">{{ $completedTrucks }}</div>
    </div>
    <div class="ats-box ats-warning">
        <div class="ats-label">In Process</div>
        <div class="ats-value">{{ $inProcessTrucks }}</div>
    </div>
    <div class="ats-box ats-danger">
        <div class="ats-label">Rejected Trucks</div>
        <div class="ats-value">{{ $rejectedTrucks }}</div>
    </div>
    <div class="ats-box">
        <div class="ats-label">Total KGs (Arrived)</div>
        <div class="ats-value">{{ number_format($totalKgs, 2) }}</div>
    </div>
</div>

{{-- ===== MOBILE: Truck Cards (sirf mobile par dikhenge) ===== --}}
<div class="tkc-list tkc-truck-cards">
    @forelse ($tickets as $ticket)
        @php
            $status = $truckStatus($ticket);
            $isRej = ($status === 'rejected');
            $statusClass = match ($status) {
                'rejected' => 'is-rejected',
                'completed' => 'is-approved',
                default => 'is-pending',
            };
            $statusLabel = match ($status) {
                'rejected' => 'Rejected',
                'completed' => 'Completed',
                default => 'In Process',
            };
            $diffWeight = (float) $ticket->arrived_net_weight - (float) $ticket->net_weight;
        @endphp
        <div class="tkc {{ $isRej ? 'tkc-tint-red is-rejected' : '' }}">
            <div class="tkc-main" style="padding: 12px 14px;">
                <div class="tkc-top">
                    <div class="tkc-no">
                        #{{ $ticket->unique_no ?? 'N/A' }}
                        @if ($ticket->is_ticket_verified == 1)
                            <span class="ats-verified" title="Verified"><i class="fa fa-check"></i></span>
                        @endif
                    </div>
                    <span class="tkc-qc {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="tkc-date">
                    <i class="ft-clock"></i>
                    {{ $ticket->created_at ? $ticket->created_at->format('d M Y, h:i A') : 'N/A' }}
                </div>

                <div class="tkc-chips mb-2">
                    <span class="tkc-chip"><i class="ft-truck"></i> {{ $ticket->truck_no ?? 'N/A' }}</span>
                    <span class="tkc-chip"><i class="ft-file-text"></i> {{ $ticket->bilty_no ?? 'N/A' }}</span>
                </div>

                <div class="tkc-grid">
                    <div>
                        <span class="tkc-label">Loaded Weight</span>
                        <span class="tkc-val">{{ number_format((float) $ticket->net_weight, 2) }} kg</span>
                    </div>
                    <div>
                        <span class="tkc-label">Arrived Weight</span>
                        <span class="tkc-val font-weight-bold">{{ number_format((float) $ticket->arrived_net_weight, 2) }} kg</span>
                    </div>
                    <div>
                        <span class="tkc-label">Weight Diff</span>
                        <span class="tkc-val {{ $diffWeight < 0 ? 'text-danger' : ($diffWeight > 0 ? 'text-success' : 'text-muted') }}">
                            {{ ($diffWeight > 0 ? '+' : '') . number_format($diffWeight, 2) }} kg
                        </span>
                    </div>
                    <div>
                        <span class="tkc-label">Status</span>
                        <span class="tkc-val">{{ $statusLabel }}</span>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i> No trucks found</div>
    @endforelse
</div>

{{-- ===== DESKTOP: Table (mobile par cards dikhte hain) ===== --}}
<div class="tk-table-wrap truck-table-wrap ats-table-wrap">
    <div class="table-responsive">
        <table class="table ats-table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Arrival Ticket</th>
                    <th>Truck No</th>
                    <th>Bilty No</th>
                    <th class="text-right">Loaded (kg)</th>
                    <th class="text-right">Arrived (kg)</th>
                    <th class="text-right">Diff (kg)</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    @php
                        $status = $truckStatus($ticket);
                        $statusLabel = ['rejected' => 'Rejected', 'completed' => 'Completed'][$status] ?? 'In Process';
                        $hasArrived = (float) $ticket->arrived_net_weight > 0;
                        $diffWeight = (float) $ticket->arrived_net_weight - (float) $ticket->net_weight;
                    @endphp
                    <tr class="{{ $status === 'rejected' ? 'ats-row-rejected' : '' }}">
                        <td class="text-muted">{{ $loop->iteration }}</td>
                        <td class="text-nowrap">
                            <span class="ats-ticket">{{ $ticket->unique_no ?? 'N/A' }}</span>
                            @if ($ticket->is_ticket_verified == 1)
                                <span class="ats-verified" title="Verified"><i class="fa fa-check"></i></span>
                            @endif
                            <div class="ats-sub">
                                <i class="ft-clock"></i>
                                {{ $ticket->created_at ? $ticket->created_at->format('d M Y, h:i A') : 'N/A' }}
                            </div>
                        </td>
                        <td class="text-nowrap"><i class="ft-truck text-muted"></i> {{ $ticket->truck_no ?? 'N/A' }}</td>
                        <td>{{ $ticket->bilty_no ?? 'N/A' }}</td>
                        <td class="text-right">{{ number_format((float) $ticket->net_weight, 2) }}</td>
                        <td class="text-right font-weight-bold">{{ number_format((float) $ticket->arrived_net_weight, 2) }}</td>
                        <td class="text-right {{ !$hasArrived ? 'text-muted' : ($diffWeight < 0 ? 'text-danger' : ($diffWeight > 0 ? 'text-success' : 'text-muted')) }}">
                            {{ $hasArrived ? ($diffWeight > 0 ? '+' : '') . number_format($diffWeight, 2) : '-' }}
                        </td>
                        <td class="text-center">
                            <span class="ats-pill ats-pill-{{ $status }}">{{ $statusLabel }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="ft-inbox" style="font-size: 1.6rem;"></i>
                            <div class="mt-1">No trucks found</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($tickets->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-right">Total</th>
                        <th class="text-right">{{ number_format($loadedKgs, 2) }}</th>
                        <th class="text-right">{{ number_format($totalKgs, 2) }}</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
