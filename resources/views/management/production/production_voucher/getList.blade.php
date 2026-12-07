<table class="table pv-list-table m-0">
    <thead>
        <tr>
            <th width="17%">Production Voucher</th>
            <th width="15%">Job Order</th>
            <th width="11%">Location</th>
            <th width="13%" class="text-right">Produced Qty</th>
            <th width="20%">Job Order Progress</th>
            <th width="10%" class="text-center">Status</th>
            <th width="14%" class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($productionVouchers as $voucher)
            @php
                $jobOrderRows = $voucher->producedByJobOrder ?? [];
                $hasBreakdown = count($jobOrderRows) > 0;

                $allocatedKgs = (float) array_sum(array_column($jobOrderRows, 'allocated_qty'));
                $producedKgs = (float) array_sum(array_column($jobOrderRows, 'produced_qty'));
                $progressPct = $allocatedKgs > 0 ? ($producedKgs / $allocatedKgs) * 100 : 0;
                $barClass = $progressPct >= 100 ? 'pv-bar-done' : ($progressPct > 0 ? 'pv-bar-progress' : 'pv-bar-none');

                $jobOrderList = ($voucher->jobOrders && $voucher->jobOrders->count() > 0)
                    ? $voucher->jobOrders
                    : collect([$voucher->jobOrder])->filter();

                $statusClass = [
                    'active' => 'success',
                    'completed' => 'success',
                    'qc_completed' => 'success',
                    'approved' => 'info',
                ][$voucher->status] ?? 'secondary';
                // e.g. qc_completed -> QC Completed
                $statusLabel = preg_replace('/\bQc\b/', 'QC', \Illuminate\Support\Str::headline((string) $voucher->status));

                $approval = strtolower($voucher->am_approval_status ?? '');
                $approvalClass = [
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'pending' => 'warning',
                    'reverted' => 'info',
                ][$approval] ?? 'secondary';
                // awaiting: approval starts after verification + Quality Check + Utility Report
                $approvalLabel = $approval === 'awaiting' ? 'Approval not started' : ($approval === 'pending' ? 'Approval pending' : $approval);
            @endphp

            <tr class="pv-row">
                {{-- Voucher no, date, supervisor --}}
                <td>
                    <div class="pv-no">{{ $voucher->prod_no }}</div>
                    <div class="pv-sub">
                        <i class="ft-calendar"></i>
                        {{ $voucher->prod_date ? \Carbon\Carbon::parse($voucher->prod_date)->format('d M Y') : '-' }}
                    </div>
                    @if ($voucher->supervisor)
                        <div class="pv-sub" title="Supervisor"><i class="ft-user"></i> {{ $voucher->supervisor->name }}</div>
                    @endif
                </td>

                {{-- Job orders --}}
                <td>
                    @forelse ($jobOrderList as $jobOrder)
                        <span class="pv-chip pv-chip-jo">{{ $jobOrder->job_order_no }}</span>
                    @empty
                        <span class="text-muted">N/A</span>
                    @endforelse
                </td>

                {{-- Location --}}
                <td>
                    @if ($voucher->location)
                        <span class="pv-chip">{{ $voucher->location->name }}</span>
                    @else
                        <span class="text-muted">N/A</span>
                    @endif
                </td>

                {{-- Produced quantity + FG rate --}}
                <td class="text-right">
                    <div class="pv-qty">{{ number_format($voucher->produced_qty_kg, 2) }} <small>KG</small></div>
                    <div class="pv-sub">{{ number_format($voucher->produced_qty_kg / 1000, 2) }} MT</div>
                    @if ($voucher->finished_good_rate > 0)
                        <span class="pv-rate"
                            title="Finished Good Unit Rate: PKR {{ number_format($voucher->finished_good_rate, 4) }}/kg | Net Cost: PKR {{ number_format($voucher->net_finished_good_cost, 2) }}">
                            PKR {{ number_format($voucher->finished_good_rate, 2) }}/kg
                        </span>
                    @endif
                </td>

                {{-- Job order progress --}}
                <td>
                    @if ($hasBreakdown)
                        <div class="d-flex justify-content-between pv-progress-label">
                            <span><strong>{{ number_format($producedKgs) }}</strong> / {{ number_format($allocatedKgs) }} KG</span>
                            <span class="font-weight-bold">{{ number_format($progressPct, 1) }}%</span>
                        </div>
                        <div class="progress pv-progress">
                            <div class="progress-bar {{ $barClass }}" role="progressbar"
                                style="width: {{ min($progressPct, 100) }}%"
                                aria-valuenow="{{ round($progressPct, 1) }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <a href="javascript:void(0)" class="pv-toggle"
                            onclick="toggleJobOrderDetails('job-order-details-row-{{ $voucher->id }}', this)">
                            <span>{{ count($jobOrderRows) }} job order {{ \Illuminate\Support\Str::plural('breakdown', count($jobOrderRows)) }}</span>
                            <i class="ft-chevron-down chevron-icon"></i>
                        </a>
                    @else
                        <span class="text-muted">No production data</span>
                    @endif
                </td>

                {{-- Status --}}
                <td class="text-center">
                    @if ($voucher->status)
                        <span class="badge badge-pill badge-{{ $statusClass }} pv-status">{{ $statusLabel }}</span>
                    @endif
                    @if ($approval)
                        <div class="mt-1">
                            <span class="badge badge-{{ $approvalClass }} pv-approval text-capitalize"
                                title="{{ $approval === 'awaiting' ? 'Goes to approval when the voucher is verified and its Quality Check and Utility Report are done' : 'Approval status' }}">{{ $approvalLabel }}</span>
                        </div>
                    @endif
                    <div class="mt-1">
                        @if ($voucher->isVerified())
                            <span class="badge badge-success pv-verify"
                                title="Verified{{ $voucher->verifiedBy ? ' by ' . $voucher->verifiedBy->name : '' }}{{ $voucher->verified_at ? ' on ' . $voucher->verified_at->format('d-m-Y h:i A') : '' }}">
                                <i class="ft-check-circle"></i> Verified
                            </span>
                        @else
                            <span class="badge badge-warning pv-verify" title="Waiting for the plant's verification">
                                <i class="ft-clock"></i> Verify Pending
                            </span>
                        @endif
                    </div>
                </td>

                {{-- Actions --}}
                <td class="text-right">
                    <div class="btn-group btn-group-sm pv-actions" role="group">
                        <button type="button" class="btn btn-outline-info" title="View Production Voucher"
                            onclick="openModal(this, '{{ route('production-voucher.show', $voucher->id) }}', 'View Production Voucher', false, '95%')">
                            <i class="ft-eye"></i>
                        </button>
                        <button type="button" class="btn btn-outline-warning" title="QC Checklist / Performed Analysis"
                            onclick="openModal(this, '{{ route('production-voucher.analysis-qc-view', $voucher->id) }}', 'QC Checklist - {{ $voucher->prod_no }}', false, '50%')">
                            <i class="ft-check-square"></i>
                        </button>
                        {{-- Edit / delete: edit permission, the user's plant, and not with the approvers / approved --}}
                        @if (\App\Services\Production\ProductionAccessService::canEditVoucher($voucher))
                            <button type="button" class="btn btn-outline-primary" title="Edit"
                                onclick="window.location.href='{{ route('production-voucher.edit', $voucher->id) }}'">
                                <i class="ft-edit"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" title="Delete"
                                onclick="deletemodal('{{ route('production-voucher.destroy', $voucher->id) }}','{{ route('get.production-voucher') }}')">
                                <i class="ft-trash-2"></i>
                            </button>
                        @elseif (\App\Services\Production\ProductionAccessService::isInApproval($voucher))
                            <button type="button" class="btn btn-outline-secondary" disabled
                                title="{{ $approval === 'approved' ? 'Approved: it can no longer be changed' : 'With the approvers: it can be changed after an approver reverts it' }}">
                                <i class="ft-lock"></i>
                            </button>
                        @endif
                    </div>
                </td>
            </tr>

            {{-- Job order-wise breakdown (toggle) --}}
            @if ($hasBreakdown)
                <tr id="job-order-details-row-{{ $voucher->id }}" class="job-order-details-row" style="display: none;">
                    <td colspan="7" class="p-0">
                        <div class="pv-details">
                            <div class="row">
                                @foreach ($jobOrderRows as $jobOrderId => $data)
                                    @php
                                        $allocated = (float) ($data['allocated_qty'] ?? 0);
                                        $produced = (float) ($data['produced_qty'] ?? 0);
                                        $remaining = isset($data['remaining_qty']) ? (float) $data['remaining_qty'] : $allocated - $produced;
                                        $joPct = $allocated > 0 ? ($produced / $allocated) * 100 : 0;
                                        $remainingClass = $remaining > 0 ? 'text-warning' : ($remaining < 0 ? 'text-danger' : 'text-muted');
                                    @endphp
                                    <div class="col-lg-6 mb-2">
                                        <div class="pv-jo-card">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="pv-jo-name">
                                                    <i class="ft-briefcase"></i> {{ $data['job_order_no'] }}
                                                    @if (!empty($data['job_order_ref_no']))
                                                        <small class="text-muted">({{ $data['job_order_ref_no'] }})</small>
                                                    @endif
                                                </strong>
                                                <span class="font-weight-bold">{{ number_format($joPct, 1) }}%</span>
                                            </div>
                                            <div class="progress pv-progress mb-2">
                                                <div class="progress-bar {{ $joPct >= 100 ? 'pv-bar-done' : ($joPct > 0 ? 'pv-bar-progress' : 'pv-bar-none') }}"
                                                    style="width: {{ min($joPct, 100) }}%"></div>
                                            </div>
                                            <div class="pv-jo-stats">
                                                <div><small>Allocated</small><strong>{{ number_format($allocated, 2) }}</strong></div>
                                                <div><small>Produced</small><strong class="text-success">{{ number_format($produced, 2) }}</strong></div>
                                                <div><small>Remaining</small><strong class="{{ $remainingClass }}">{{ number_format($remaining, 2) }}</strong></div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if ($voucher->finished_good_rate > 0)
                                <div class="pv-cost">
                                    <div><small>Raw Material Cost</small><strong>PKR {{ number_format($voucher->raw_material_cost, 2) }}</strong></div>
                                    <div><small>Milling Overheads</small><strong>+ PKR {{ number_format($voucher->milling_cost, 2) }}</strong></div>
                                    <div><small>By-Product Recovery</small><strong class="text-danger">- PKR {{ number_format($voucher->by_product_cost, 2) }}</strong></div>
                                    <div><small>Net FG Cost</small><strong class="text-success">PKR {{ number_format($voucher->net_finished_good_cost, 2) }}</strong></div>
                                    <div><small>FG Rate</small><strong class="text-success">PKR {{ number_format($voucher->finished_good_rate, 2) }} / KG</strong></div>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @endif
        @empty
            <tr>
                <td colspan="7" class="text-center py-5">
                    <i class="ft-clipboard text-muted" style="font-size: 2.5rem;"></i>
                    <h5 class="text-muted mt-2">No Production Voucher Found</h5>
                    @if (\App\Services\Production\ProductionAccessService::canCreateVoucher())
                        <p class="text-muted mb-3">Get started by creating your first production voucher.</p>
                        <button onclick="openModal(this,'{{ route('production-voucher.create') }}','Create Production Voucher',false,'90%')" class="btn btn-primary">
                            <i class="ft-plus mr-1"></i> Create Production Voucher
                        </button>
                    @endif
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

@if ($productionVouchers->total() > 0)
    <div class="mt-3" id="paginationLinks">
        {{ $productionVouchers->links() }}
    </div>
@endif

<style>
    .pv-list-table thead th {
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
    .pv-list-table td {
        vertical-align: middle;
        border-top: 1px solid #eef0f3;
        padding-top: 12px;
        padding-bottom: 12px;
    }
    .pv-row:hover > td { background: #fafbfd; }
    .pv-no { font-weight: 700; color: #1f2937; white-space: nowrap; }
    .pv-sub { font-size: 12px; color: #8a94a6; margin-top: 2px; }
    .pv-chip {
        display: inline-block;
        background: #eef2ff;
        color: #3730a3;
        border-radius: 12px;
        padding: 2px 10px;
        font-size: 12px;
        margin: 0 4px 4px 0;
        white-space: nowrap;
    }
    .pv-chip-jo { background: #e0f2fe; color: #075985; font-weight: 600; }
    .pv-qty { font-weight: 700; color: #1f2937; white-space: nowrap; }
    .pv-qty small { font-weight: 600; color: #8a94a6; }
    .pv-rate {
        display: inline-block;
        margin-top: 4px;
        background: #ecfdf5;
        color: #047857;
        border-radius: 4px;
        padding: 1px 6px;
        font-size: 11px;
        font-weight: 600;
    }
    .pv-progress { height: 7px; border-radius: 4px; background: #e5e7eb !important; }
    /* Progress colours: 0% grey, in process orange, full green */
    .pv-progress .progress-bar.pv-bar-none { background-color: #9ca3af !important; }
    .pv-progress .progress-bar.pv-bar-progress { background-color: #f77e17 !important; }
    .pv-progress .progress-bar.pv-bar-done { background-color: #28a745 !important; }
    .pv-progress-label { font-size: 12px; color: #4b5563; margin-bottom: 4px; }
    .pv-toggle {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        margin-top: 6px;
        color: #2563eb;
        user-select: none;
    }
    .pv-status { font-size: 11px; padding: 5px 10px; }
    .pv-approval { font-size: 10px; }
    .pv-verify { font-size: 10px; white-space: nowrap; }
    .pv-actions .btn { padding: 4px 8px; }
    .job-order-details-row > td { background: #f8fafc; }
    .pv-details { padding: 14px 16px 8px; border-left: 3px solid #2563eb; }
    .pv-jo-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 12px 14px;
        height: 100%;
    }
    .pv-jo-name { color: #374151; font-size: 13px; }
    .pv-jo-stats { display: flex; gap: 8px; }
    .pv-jo-stats > div,
    .pv-cost > div {
        flex: 1;
        background: #f9fafb;
        border-radius: 4px;
        padding: 6px 8px;
    }
    .pv-jo-stats small,
    .pv-cost small { display: block; color: #8a94a6; font-size: 11px; }
    .pv-jo-stats strong,
    .pv-cost strong { font-size: 13px; }
    .pv-cost {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        background: #fff;
        border: 1px solid #a7f3d0;
        border-left: 4px solid #10b981;
        border-radius: 6px;
        padding: 10px;
        margin-bottom: 8px;
    }
    .pv-cost > div { min-width: 150px; }
</style>

<script>
    function toggleJobOrderDetails(detailsRowId, toggleElement) {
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
