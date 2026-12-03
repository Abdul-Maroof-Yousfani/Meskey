<table class="table jo-list-table m-0">
    <thead>
        <tr>
            <th width="18%">Job Order</th>
            <th width="14%">Product</th>
            <th width="14%">Location</th>
            <th width="12%" class="text-right">Order Qty</th>
            <th width="20%">Production Progress</th>
            <th width="9%" class="text-center">Status</th>
            <th width="13%" class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($job_orders as $job_order)
            @php
                $locationRows = $job_order->producedByLocation ?? [];
                $hasBreakdown = count($locationRows) > 0;

                $orderKgs = (float) $job_order->total_kgs;
                $producedKgs = (float) array_sum(array_column($locationRows, 'produced_qty'));
                $allocatedKgs = (float) array_sum(array_column($locationRows, 'allocated_qty'));
                $targetKgs = $allocatedKgs > 0 ? $allocatedKgs : $orderKgs;
                $progressPct = $targetKgs > 0 ? ($producedKgs / $targetKgs) * 100 : 0;

                if ($producedKgs <= 0) {
                    $statusLabel = 'Not Started';
                    $statusClass = 'secondary';
                } elseif ($progressPct >= 100) {
                    $statusLabel = 'Completed';
                    $statusClass = 'success';
                } else {
                    $statusLabel = 'In Progress';
                    $statusClass = 'info';
                }
                $barClass = $progressPct >= 100 ? 'jo-bar-done' : ($progressPct > 0 ? 'jo-bar-progress' : 'jo-bar-none');

                $locationNames = $job_order->packingItems
                    ->map(fn ($item) => $item->companyLocation->name ?? null)
                    ->filter()
                    ->unique()
                    ->values();
                if ($locationNames->isEmpty() && $job_order->companyLocation) {
                    $locationNames = collect([$job_order->companyLocation->name]);
                }

                $approval = strtolower($job_order->am_approval_status ?? '');
                $approvalClass = ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'][$approval] ?? 'light';
            @endphp

            <tr class="jo-row">
                {{-- Job order no, ref, dates --}}
                <td>
                    <div class="jo-no">{{ $job_order->job_order_no }}</div>
                    @if ($job_order->ref_no)
                        <div class="jo-sub">Ref: {{ $job_order->ref_no }}</div>
                    @endif
                    <div class="jo-sub">
                        <i class="ft-calendar"></i>
                        {{ $job_order->job_order_date ? \Carbon\Carbon::parse($job_order->job_order_date)->format('d M Y') : '-' }}
                        @if ($job_order->loading_date)
                            <span class="jo-dot">&middot;</span>
                            <span title="Loading date">Load {{ \Carbon\Carbon::parse($job_order->loading_date)->format('d M') }}</span>
                        @endif
                    </div>
                </td>

                {{-- Product --}}
                <td>
                    <span class="jo-product">{{ $job_order->product->name ?? 'N/A' }}</span>
                </td>

                {{-- Locations --}}
                <td>
                    @forelse ($locationNames as $locationName)
                        <span class="jo-chip">{{ $locationName }}</span>
                    @empty
                        <span class="text-muted">N/A</span>
                    @endforelse
                </td>

                {{-- Order quantity --}}
                <td class="text-right">
                    <div class="jo-qty">{{ number_format($orderKgs) }} <small>KG</small></div>
                    <div class="jo-sub">
                        {{ number_format($job_order->total_metric_tons, 1) }} MT
                        @if ($job_order->total_containers)
                            <span class="jo-dot">&middot;</span>
                            {{ $job_order->total_containers }} {{ \Illuminate\Support\Str::plural('container', $job_order->total_containers) }}
                        @endif
                    </div>
                </td>

                {{-- Production progress --}}
                <td>
                    <div class="d-flex justify-content-between jo-progress-label">
                        <span><strong>{{ number_format($producedKgs) }}</strong> / {{ number_format($targetKgs) }} KG</span>
                        <span class="font-weight-bold">{{ number_format($progressPct, 1) }}%</span>
                    </div>
                    <div class="progress jo-progress">
                        <div class="progress-bar {{ $barClass }}" role="progressbar"
                            style="width: {{ min($progressPct, 100) }}%"
                            aria-valuenow="{{ round($progressPct, 1) }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    @if ($hasBreakdown)
                        <a href="javascript:void(0)" class="jo-toggle"
                            onclick="toggleLocationDetails('location-details-row-{{ $job_order->id }}', this)">
                            <span>{{ count($locationRows) }} {{ \Illuminate\Support\Str::plural('location', count($locationRows)) }} breakdown</span>
                            <i class="ft-chevron-down chevron-icon"></i>
                        </a>
                    @endif
                </td>

                {{-- Status --}}
                <td class="text-center">
                    <span class="badge badge-pill badge-{{ $statusClass }} jo-status">{{ $statusLabel }}</span>
                    @if ($approval)
                        <div class="mt-1">
                            <span class="badge badge-{{ $approvalClass }} jo-approval text-capitalize" title="Approval status">{{ $approval }}</span>
                        </div>
                    @endif
                </td>

                {{-- Actions --}}
                <td class="text-right">
                    <div class="btn-group btn-group-sm jo-actions" role="group">
                        <button type="button" class="btn btn-outline-info" title="View"
                            onclick="openModal(this,'{{ route('job-orders.print', $job_order->id) }}','View Job Order',false,'99%')">
                            <i class="ft-eye"></i>
                        </button>
                        <button type="button" class="btn btn-outline-primary" title="Edit"
                            onclick="openModal(this,'{{ route('job-orders.edit', $job_order->id) }}','Edit Job Order',false,'99%')">
                            <i class="ft-edit"></i>
                        </button>
                        <button type="button" class="btn btn-outline-dark" title="Print View"
                            onclick="openModal(this,'{{ route('job-orders.print', $job_order->id) }}','Job Order View',true,'85%')">
                            <i class="ft-printer"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger" title="Delete"
                            onclick="deletemodal('{{ route('job-orders.destroy', $job_order->id) }}','{{ route('get.job_orders') }}')">
                            <i class="ft-trash-2"></i>
                        </button>
                    </div>
                </td>
            </tr>

            {{-- Location-wise breakdown (toggle) --}}
            @if ($hasBreakdown)
                <tr id="location-details-row-{{ $job_order->id }}" class="location-details-row" style="display: none;">
                    <td colspan="7" class="p-0">
                        <div class="jo-details">
                            <div class="row">
                                @foreach ($locationRows as $locationId => $data)
                                    @php
                                        $locPct = $data['allocated_qty'] > 0 ? ($data['produced_qty'] / $data['allocated_qty']) * 100 : 0;
                                        $locOutputs = $job_order->productionOutputs
                                            ->where('product_id', $job_order->product_id)
                                            ->filter(fn ($output) => $output->productionVoucher && $output->productionVoucher->location_id == $locationId);
                                        $remainingClass = $data['remaining_qty'] > 0 ? 'text-warning' : ($data['remaining_qty'] < 0 ? 'text-danger' : 'text-muted');
                                    @endphp
                                    <div class="col-lg-6 mb-2">
                                        <div class="jo-loc-card">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="jo-loc-name"><i class="ft-map-pin"></i> {{ $data['location_name'] }}</strong>
                                                <span class="font-weight-bold">{{ number_format($locPct, 1) }}%</span>
                                            </div>
                                            <div class="progress jo-progress mb-2">
                                                <div class="progress-bar {{ $locPct >= 100 ? 'jo-bar-done' : ($locPct > 0 ? 'jo-bar-progress' : 'jo-bar-none') }}" style="width: {{ min($locPct, 100) }}%"></div>
                                            </div>
                                            <div class="jo-loc-stats">
                                                <div><small>Allocated</small><strong>{{ number_format($data['allocated_qty'], 2) }}</strong></div>
                                                <div><small>Produced</small><strong class="text-success">{{ number_format($data['produced_qty'], 2) }}</strong></div>
                                                <div><small>Remaining</small><strong class="{{ $remainingClass }}">{{ number_format($data['remaining_qty'], 2) }}</strong></div>
                                            </div>

                                            @if ($locOutputs->count() > 0)
                                                <table class="table table-sm jo-voucher-table mb-0 mt-2">
                                                    <thead>
                                                        <tr>
                                                            <th>Production Voucher</th>
                                                            <th>Date</th>
                                                            <th class="text-right">Qty (KG)</th>
                                                            <th class="text-right">Bags</th>
                                                            <th>Brand</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($locOutputs as $output)
                                                            <tr>
                                                                <td>{{ $output->productionVoucher->prod_no ?? 'N/A' }}</td>
                                                                <td>{{ $output->productionVoucher->prod_date ? $output->productionVoucher->prod_date->format('d/m/Y') : 'N/A' }}</td>
                                                                <td class="text-right">{{ number_format($output->qty, 2) }}</td>
                                                                <td class="text-right">{{ $output->no_of_bags ?? '-' }}</td>
                                                                <td>{{ $output->brand->name ?? '-' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @else
                                                <div class="jo-sub mt-2">No production vouchers yet.</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </td>
                </tr>
            @endif
        @empty
            <tr>
                <td colspan="7" class="text-center py-5">
                    <i class="ft-briefcase text-muted" style="font-size: 2.5rem;"></i>
                    <h5 class="text-muted mt-2">No Job Orders Found</h5>
                    <p class="text-muted mb-3">
                        @if (request()->filled('search'))
                            Nothing matches "{{ request('search') }}". Try another job order or ref no.
                        @else
                            Get started by creating your first job order.
                        @endif
                    </p>
                    <a href="{{ route('job-orders.create') }}" onclick="loadPageContent('{{ route('job-orders.create') }}')" class="btn btn-primary">
                        <i class="ft-plus mr-1"></i> Create Job Order
                    </a>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

@if ($job_orders->total() > 0)
    <div class="mt-3" id="paginationLinks">
        {{ $job_orders->links() }}
    </div>
@endif

<style>
    .jo-list-table thead th {
        background: #f5f7fa;
        color: #6b7280;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        border-bottom: 1px solid #e5e7eb;
        border-top: 0;
        white-space: nowrap;
    }
    .jo-list-table td {
        vertical-align: middle;
        border-top: 1px solid #eef0f3;
        padding-top: 12px;
        padding-bottom: 12px;
    }
    .jo-row:hover > td { background: #fafbfd; }
    .jo-no { font-weight: 700; color: #1f2937; white-space: nowrap; }
    .jo-sub { font-size: 12px; color: #8a94a6; margin-top: 2px; }
    .jo-dot { margin: 0 3px; }
    .jo-product { font-weight: 600; color: #2563eb; }
    .jo-chip {
        display: inline-block;
        background: #eef2ff;
        color: #3730a3;
        border-radius: 12px;
        padding: 2px 10px;
        font-size: 12px;
        margin: 0 4px 4px 0;
        white-space: nowrap;
    }
    .jo-qty { font-weight: 700; color: #1f2937; }
    .jo-qty small { font-weight: 600; color: #8a94a6; }
    .jo-progress { height: 7px; border-radius: 4px; background: #e5e7eb !important; }
    /* Progress colours: 0% grey, in process orange, full green */
    .jo-progress .progress-bar.jo-bar-none { background-color: #9ca3af !important; }
    .jo-progress .progress-bar.jo-bar-progress { background-color: #f77e17 !important; }
    .jo-progress .progress-bar.jo-bar-done { background-color: #28a745 !important; }
    .jo-progress-label { font-size: 12px; color: #4b5563; margin-bottom: 4px; }
    .jo-toggle {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        margin-top: 6px;
        color: #2563eb;
        user-select: none;
    }

    .jo-status { font-size: 11px; padding: 5px 10px; }
    .jo-approval { font-size: 10px; }
    .jo-actions .btn { padding: 4px 8px; }
    .location-details-row > td { background: #f8fafc; }
    .jo-details { padding: 14px 16px 6px; border-left: 3px solid #2563eb; }
    .jo-loc-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 12px 14px;
        height: 100%;
    }
    .jo-loc-name { color: #374151; font-size: 13px; }
    .jo-loc-stats { display: flex; gap: 8px; }
    .jo-loc-stats > div {
        flex: 1;
        background: #f9fafb;
        border-radius: 4px;
        padding: 6px 8px;
    }
    .jo-loc-stats small { display: block; color: #8a94a6; font-size: 11px; }
    .jo-loc-stats strong { font-size: 13px; }
    .jo-voucher-table { font-size: 12px; }
    .jo-voucher-table th {
        background: #f9fafb;
        color: #6b7280;
        font-weight: 600;
        border-top: 0;
    }
</style>

<script>
    function toggleLocationDetails(detailsRowId, toggleElement) {
        const detailsRow = document.getElementById(detailsRowId);
        if (!detailsRow) return;
        const open = detailsRow.style.display === 'none' || !detailsRow.style.display;
        detailsRow.style.display = open ? 'table-row' : 'none';
        const chevron = toggleElement.querySelector('.chevron-icon');
        if (chevron) {
            chevron.classList.toggle('ft-chevron-up', open);
            chevron.classList.toggle('ft-chevron-down', !open);
        }
    }
</script>
