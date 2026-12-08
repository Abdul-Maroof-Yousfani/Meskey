{{-- One row per plan = one plant (with all its primary job orders). Manage Logs adds breakdowns; Edit changes machines / times. --}}

{{-- ===== MOBILE: cards (wahi $machinePlanSettings, koi extra query nahi) - mobile-ui.css section 6 ===== --}}
<div class="tkc-list">
    @forelse ($machinePlanSettings as $row)
        @include('management.production.machine_plan_setting.partials.mobile-card', ['row' => $row])
    @empty
        <div class="tkc-empty">
            <i class="ft-inbox"></i>
            No machine plans found
        </div>
    @endforelse
</div>

{{-- ===== DESKTOP: table (mobile par chhupa; pagination dono par) ===== --}}
<div class="tk-table-wrap">
<table class="table m-0 mps-list">
    <thead>
        <tr>
            <th>Date</th>
            <th>Primary Job Order</th>
            <th>Plant</th>
            <th>Running Machines</th>
            <th>Breakdowns</th>
            <th>Voucher</th>
            <th>Created By</th>
            <th class="text-right">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($machinePlanSettings as $row)
            @php
                $onItems = $row->items->groupBy('production_machine_id')
                    ->filter(fn ($slots) => $slots->contains(fn ($slot) => (bool) $slot->is_enabled))
                    ->flatten();
                $breakdowns = $row->items->flatMap->breakdowns;
            @endphp
            <tr>
                <td class="text-nowrap">{{ $row->date->format('d-m-Y') }}</td>
                <td>
                    @forelse($row->primaryJobOrderList ?? collect() as $pjo)
                        <div class="{{ $loop->first ? '' : 'mt-1' }}">
                            <strong>{{ $pjo->job_order_no }}</strong>
                            <div class="text-muted small">{{ $pjo->product->name ?? '' }}</div>
                        </div>
                    @empty
                        <span class="text-muted">--</span>
                    @endforelse
                    @if($row->secondaryJobOrderList?->isNotEmpty())
                        <div class="small mt-1"><span class="text-muted">Secondary:</span> {{ $row->secondaryJobOrderList->pluck('job_order_no')->implode(', ') }}</div>
                    @endif
                </td>
                <td>
                    {{ $row->plant->name ?? '--' }}
                    <div class="text-muted small">{{ $row->companyLocation->name ?? ($row->plant->companyLocation->name ?? '') }}{{ $row->plant?->arrivalLocation ? ' / ' . $row->plant->arrivalLocation->name : '' }}</div>
                </td>
                <td>
                    @forelse($onItems->groupBy('production_machine_id') as $slots)
                        <div class="small text-nowrap">
                            <strong>{{ $slots->first()->machine->name ?? '--' }}</strong>
                            <span class="text-muted">
                                {{ $slots->filter(fn ($s) => $s->start_time && $s->end_time)->map(fn ($s) => date('h:i A', strtotime($s->start_time)) . ' - ' . date('h:i A', strtotime($s->end_time)))->implode(', ') ?: 'no time' }}
                            </span>
                        </div>
                    @empty
                        <span class="text-muted small">No machine on</span>
                    @endforelse
                </td>
                <td>
                    @if($breakdowns->isNotEmpty())
                        <span class="badge badge-warning">{{ $breakdowns->count() }} &bull; {{ number_format($breakdowns->sum('hours'), 2) }} hrs</span>
                    @else
                        <span class="text-muted small">None</span>
                    @endif
                </td>
                <td>
                    @if($row->productionVoucher)
                        {{ $row->productionVoucher->prod_no }}
                    @else
                        <span class="text-muted small">--</span>
                    @endif
                </td>
                <td>
                    {{ $row->user->name ?? '--' }}
                    @if($row->remarks)
                        <div class="text-muted small" title="{{ $row->remarks }}">{{ \Illuminate\Support\Str::limit($row->remarks, 40) }}</div>
                    @endif
                </td>
                <td class="text-right text-nowrap">
                    {{-- Actions menu: moved to <body> while open (index.blade.php script) so it is never cut --}}
                    <div class="mps-actions d-inline-block">
                        <button type="button" class="btn btn-sm btn-light mps-actions-btn" aria-haspopup="true" title="Actions">
                            <i class="ft-more-vertical"></i>
                        </button>
                        <div class="dropdown-menu mps-actions-menu">
                            <div class="mps-menu-title">Plan #{{ $row->id }}</div>
                            <a class="dropdown-item" href="javascript:;"
                               onclick="openModal(this,'{{ route('machine-plan-setting.logs', $row->id) }}','Manage Logs - {{ $row->plant->name ?? 'Plan #' . $row->id }} ({{ $row->date->format('d-m-Y') }})',false,'95%')">
                                <span class="mps-menu-icon is-logs"><i class="ft-clipboard"></i></span> Manage Logs
                            </a>
                            {{-- Edit / delete: permission, the user's plant, and its Production Voucher not verified --}}
                            @if (\App\Services\Production\ProductionAccessService::canEditPlan($row))
                                <a class="dropdown-item" href="javascript:;"
                                   onclick="openModal(this,'{{ route('machine-plan-setting.edit', $row->id) }}','Edit Machine Plan',false,'95%')">
                                    <span class="mps-menu-icon is-edit"><i class="ft-edit"></i></span> Edit
                                </a>
                            @endif
                            @if (\App\Services\Production\ProductionAccessService::canDeletePlan($row))
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item is-danger" href="javascript:;"
                                   onclick="deletemodal('{{ route('machine-plan-setting.destroy', $row->id) }}','{{ route('get.machine-plan-setting') }}')">
                                    <span class="mps-menu-icon is-delete"><i class="ft-trash-2"></i></span> Delete
                                </a>
                            @endif
                            @if ($row->productionVoucher && $row->productionVoucher->isVerified())
                                <div class="dropdown-divider"></div>
                                <div class="px-2 py-1 small text-muted"><i class="ft-lock"></i> Voucher verified: only logs can be updated</div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center text-muted py-4">No machine plans found.</td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $machinePlanSettings->links() }}
    </div>
</div>
