{{-- Manage Logs: one tab per running machine; verified voucher logs are read-only. --}}
@php
    $byMachine = $plan->items->groupBy('production_machine_id');
    $onMachines = $byMachine->filter(fn ($slots, $machineId) => $plan->machineIsEnabled((int) $machineId))->values();
    $offMachines = $byMachine->reject(fn ($slots, $machineId) => $plan->machineIsEnabled((int) $machineId));
    // Every machine of the plan gets a tab: green = ON (logs can be entered), red = OFF
    $allMachines = $byMachine->sortKeys()->values();
    $primaryJobOrders = $plan->primaryJobOrderList ?? $plan->primaryJobOrders();
    $hm = fn ($t) => $t ? substr($t, 0, 5) : '';
    $plantItems = $plantBreakdown?->items ?? collect();
@endphp

<form action="{{ route('machine-plan-setting.save-logs', $plan->id) }}" method="POST" id="ajaxSubmit" class="mpl-logs-form" autocomplete="off">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.machine-plan-setting') }}" />

    {{-- ?view=1 (e.g. opened from a Production Voucher): read only, no add / remove buttons --}}
    {{-- $viewOnly: ?view=1, or the user may not update this plan's logs (MachinePlanSettingController::logs) --}}
    <div class="mpl {{ ($viewOnly ?? request()->boolean('view')) ? 'mpl-view-only' : '' }}">
        <!-- Plan summary -->
        <div class="mpl-summary">
            <div class="mpl-stat">
                <span class="mpl-stat-icon"><i class="ft-file-text"></i></span>
                <div>
                    <div class="mpl-label">Primary Job Order{{ $primaryJobOrders->count() > 1 ? 's' : '' }}</div>
                    @forelse($primaryJobOrders as $pjo)
                        <div class="mpl-value">{{ $pjo->job_order_no }}</div>
                        <div class="mpl-sub">{{ $pjo->product->name ?? '' }}</div>
                    @empty
                        <div class="mpl-value">--</div>
                    @endforelse
                    @if($plan->secondaryJobOrderList?->isNotEmpty())
                        <div class="mpl-sub">Secondary: <strong>{{ $plan->secondaryJobOrderList->pluck('job_order_no')->implode(', ') }}</strong></div>
                    @endif
                </div>
            </div>
            <div class="mpl-stat">
                <span class="mpl-stat-icon"><i class="ft-calendar"></i></span>
                <div>
                    <div class="mpl-label">Date</div>
                    <div class="mpl-value">{{ $plan->date->format('d-m-Y') }}</div>
                    <div class="mpl-sub">{{ $plan->date->format('l') }}</div>
                </div>
            </div>
            <div class="mpl-stat">
                <span class="mpl-stat-icon"><i class="ft-cpu"></i></span>
                <div>
                    <div class="mpl-label">Plant</div>
                    <div class="mpl-value">{{ $plan->plant->name ?? '--' }}</div>
                    <div class="mpl-sub">{{ $plan->companyLocation->name ?? '' }}{{ $plan->plant?->arrivalLocation ? ' / ' . $plan->plant->arrivalLocation->name : '' }}</div>
                </div>
            </div>
            <div class="mpl-stat">
                <span class="mpl-stat-icon"><i class="ft-clipboard"></i></span>
                <div>
                    <div class="mpl-label">Voucher</div>
                    <div class="mpl-value">{{ $plan->productionVoucher->prod_no ?? 'Not linked' }}</div>
                    <div class="mpl-sub">{{ $plan->user->name ?? '' }}</div>
                </div>
            </div>
            @if($plan->remarks)
                <div class="mpl-summary-remarks"><i class="ft-message-square mr-1"></i>{{ $plan->remarks }}</div>
            @endif
        </div>

        <!-- Machines: one tab each -->
        <div class="mpl-section-title">
            <span><i class="fa fa-cogs mr-1"></i> Machine Logs</span>
            <small>Correct the slot time if needed, and add breakdowns inside the slot.</small>
        </div>

        @if($allMachines->isEmpty())
            <div class="mpl-empty-box"><i class="ft-power"></i> No machine in this plan.</div>
        @else
            @php
                // Open the first running machine
                $firstOnId = optional($onMachines->first())->first()?->production_machine_id;
                $activeId = $firstOnId ?? $allMachines->first()->first()->production_machine_id;
            @endphp
            <ul class="nav mpl-tabs" role="tablist">
                @foreach($allMachines as $slots)
                    @php
                        $machineId = $slots->first()->production_machine_id;
                        $isOn = $plan->machineIsEnabled((int) $machineId);
                        $count = $isOn ? $slots->sum(fn ($s) => $s->breakdowns->count()) : 0;
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ $machineId == $activeId ? 'active' : '' }} {{ $isOn ? 'is-machine-on' : 'is-machine-off' }}"
                           data-toggle="tab" href="#mpl_tab_{{ $machineId }}" role="tab" title="{{ $isOn ? 'ON in this plan' : 'OFF in this plan' }}">
                            <span class="mpl-dot {{ $isOn ? 'is-on' : '' }}"></span> {{ $slots->first()->machine->name ?? '--' }}
                            <span class="mpl-state-badge {{ $isOn ? 'is-on' : '' }}">{{ $isOn ? 'ON' : 'OFF' }}</span>
                            <span class="mpl-tab-count {{ $count ? '' : 'd-none' }}">{{ $count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content">
                @foreach($offMachines as $slots)
                    <div class="tab-pane fade {{ $slots->first()->production_machine_id == $activeId ? 'show active' : '' }}" id="mpl_tab_{{ $slots->first()->production_machine_id }}" role="tabpanel">
                        <div class="mpl-off-box"><i class="ft-power"></i> <strong>{{ $slots->first()->machine->name ?? 'This machine' }}</strong> is <strong>OFF</strong> in this plan, so it has no logs. Switch it on from Edit to plan it.</div>
                    </div>
                @endforeach
                @foreach($onMachines as $slots)
                    <div class="tab-pane fade {{ $slots->first()->production_machine_id == $activeId ? 'show active' : '' }}" id="mpl_tab_{{ $slots->first()->production_machine_id }}" role="tabpanel">
                        @foreach($slots as $slot)
                            <div class="mpl-slot" data-item="{{ $slot->id }}">
                                <div class="mpl-slot-head">
                                    <div class="mpl-slot-title">Time Slot {{ $slots->count() > 1 ? $loop->iteration : '' }}</div>
                                    <div class="mpl-slot-time">
                                        <div class="mpl-field">
                                            <label>Start</label>
                                            <input type="time" class="form-control mpl-slot-start" name="slots[{{ $slot->id }}][start_time]" value="{{ $hm($slot->start_time) }}" required>
                                        </div>
                                        <span class="mpl-arrow"><i class="ft-arrow-right"></i></span>
                                        <div class="mpl-field">
                                            <label>End</label>
                                            <input type="time" class="form-control mpl-slot-end" name="slots[{{ $slot->id }}][end_time]" value="{{ $hm($slot->end_time) }}" required>
                                        </div>
                                    </div>
                                    <div class="mpl-chips">
                                        <span class="mpl-chip mpl-chip-total" title="Slot time"><i class="ft-clock"></i> <b class="mpl-total">0h 0m</b></span>
                                        <span class="mpl-chip mpl-chip-down" title="Breakdown time"><i class="ft-alert-triangle"></i> <b class="mpl-down">0h 0m</b></span>
                                        <span class="mpl-chip mpl-chip-run" title="Running time (slot minus breakdowns)"><i class="ft-play"></i> <b class="mpl-run">0h 0m</b></span>
                                    </div>
                                </div>

                                <div class="mpl-grid mpl-grid-bd mpl-grid-head">
                                    <span>From</span><span>To</span><span>Duration</span><span>Reason</span><span>Other Remarks</span><span></span>
                                </div>
                                <div class="mpl-rows">
                                    @foreach($slot->breakdowns->sortBy('from')->values() as $i => $bd)
                                        <div class="mpl-grid mpl-grid-bd mpl-row">
                                            <div class="mpl-cell mpl-c-from" data-label="From"><input type="time" class="form-control mpl-from" name="breakdowns[{{ $slot->id }}][{{ $i }}][from]" value="{{ $hm($bd->from) }}"></div>
                                            <div class="mpl-cell mpl-c-to" data-label="To"><input type="time" class="form-control mpl-to" name="breakdowns[{{ $slot->id }}][{{ $i }}][to]" value="{{ $hm($bd->to) }}"></div>
                                            <div class="mpl-cell mpl-c-dur" data-label="Duration"><span class="mpl-dur"></span></div>
                                            <div class="mpl-cell mpl-c-type" data-label="Reason">
                                                <select class="form-control mpl-reason" name="breakdowns[{{ $slot->id }}][{{ $i }}][breakdown_type_id]">
                                                    <option value="">Select Reason</option>
                                                    @foreach($breakdownTypes as $type)
                                                        <option value="{{ $type->id }}" @selected($bd->breakdown_type_id == $type->id)>{{ $type->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mpl-cell mpl-c-rem" data-label="Other Remarks"><input type="text" class="form-control" name="breakdowns[{{ $slot->id }}][{{ $i }}][remarks]" value="{{ $bd->remarks }}" placeholder="Other remarks"></div>
                                            <div class="mpl-cell mpl-c-del"><button type="button" class="mpl-remove" title="Remove"><i class="ft-trash-2"></i></button></div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mpl-none {{ $slot->breakdowns->isEmpty() ? '' : 'd-none' }}">No breakdown in this slot.</div>
                                <button type="button" class="mpl-add-btn mpl-add"><i class="ft-plus"></i> Add Breakdown</button>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif


        <!-- Plant breakdown (whole day) -->
        <div class="mpl-section-title mt-4">
            <span><i class="ft-zap-off mr-1"></i> Plant Breakdown</span>
            <small>Whole-plant stops on {{ $plan->date->format('d-m-Y') }}, shared by all job order plans of {{ $plan->plant->name ?? 'this plant' }} on this date.</small>
        </div>
        <div class="mpl-plant">
            <div class="mpl-grid mpl-grid-head">
                <span>Type</span><span>From</span><span>To</span><span>Duration</span><span>Remarks</span><span></span>
            </div>
            <div id="mpl_plant_rows">
                @foreach($plantItems as $i => $bd)
                    <div class="mpl-grid mpl-row">
                        <div class="mpl-cell mpl-c-type" data-label="Type">
                            <select class="form-control" name="plant_breakdowns[{{ $i }}][breakdown_type_id]">
                                <option value="">Select Type</option>
                                @foreach($breakdownTypes as $type)
                                    <option value="{{ $type->id }}" @selected($bd->breakdown_type_id == $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mpl-cell mpl-c-from" data-label="From"><input type="time" class="form-control mpl-from" name="plant_breakdowns[{{ $i }}][from]" value="{{ $hm($bd->from) }}"></div>
                        <div class="mpl-cell mpl-c-to" data-label="To"><input type="time" class="form-control mpl-to" name="plant_breakdowns[{{ $i }}][to]" value="{{ $hm($bd->to) }}"></div>
                        <div class="mpl-cell mpl-c-dur" data-label="Duration"><span class="mpl-dur"></span></div>
                        <div class="mpl-cell mpl-c-rem" data-label="Remarks"><input type="text" class="form-control" name="plant_breakdowns[{{ $i }}][remarks]" value="{{ $bd->remarks }}" placeholder="Remarks"></div>
                        <div class="mpl-cell mpl-c-del"><button type="button" class="mpl-remove" title="Remove"><i class="ft-trash-2"></i></button></div>
                    </div>
                @endforeach
            </div>
            <div class="mpl-none {{ $plantItems->isEmpty() ? '' : 'd-none' }}" id="mpl_plant_none">No plant breakdown on this date.</div>
            <button type="button" class="mpl-add-btn" id="mpl_add_plant"><i class="ft-plus"></i> Add Plant Breakdown</button>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <a type="button" class="btn btn-danger modal-sidebar-close closebutton">Close</a>
            @unless ($viewOnly ?? false)
                <button type="submit" class="btn btn-primary submitbutton"><i class="ft-save mr-1"></i> Save Logs</button>
            @endunless
        </div>
    </div>
</form>

<template id="mpl_plant_template">
    <div class="mpl-grid mpl-row">
        <div class="mpl-cell mpl-c-type" data-label="Type">
            <select class="form-control" name="plant_breakdowns[__i__][breakdown_type_id]">
                <option value="">Select Type</option>
                @foreach($breakdownTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mpl-cell mpl-c-from" data-label="From"><input type="time" class="form-control mpl-from" name="plant_breakdowns[__i__][from]"></div>
        <div class="mpl-cell mpl-c-to" data-label="To"><input type="time" class="form-control mpl-to" name="plant_breakdowns[__i__][to]"></div>
        <div class="mpl-cell mpl-c-dur" data-label="Duration"><span class="mpl-dur"></span></div>
        <div class="mpl-cell mpl-c-rem" data-label="Remarks"><input type="text" class="form-control" name="plant_breakdowns[__i__][remarks]" placeholder="Remarks"></div>
        <div class="mpl-cell mpl-c-del"><button type="button" class="mpl-remove" title="Remove"><i class="ft-trash-2"></i></button></div>
    </div>
</template>

<template id="mpl_machine_template">
    <div class="mpl-grid mpl-grid-bd mpl-row">
        <div class="mpl-cell mpl-c-from" data-label="From"><input type="time" class="form-control mpl-from" name="breakdowns[__item__][__i__][from]"></div>
        <div class="mpl-cell mpl-c-to" data-label="To"><input type="time" class="form-control mpl-to" name="breakdowns[__item__][__i__][to]"></div>
        <div class="mpl-cell mpl-c-dur" data-label="Duration"><span class="mpl-dur"></span></div>
        <div class="mpl-cell mpl-c-type" data-label="Reason">
            <select class="form-control mpl-reason" name="breakdowns[__item__][__i__][breakdown_type_id]">
                <option value="">Select Reason</option>
                @foreach($breakdownTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mpl-cell mpl-c-rem" data-label="Other Remarks"><input type="text" class="form-control" name="breakdowns[__item__][__i__][remarks]" placeholder="Other remarks"></div>
        <div class="mpl-cell mpl-c-del"><button type="button" class="mpl-remove" title="Remove"><i class="ft-trash-2"></i></button></div>
    </div>
</template>

@include('management.production.machine_plan_setting.partials.styles')

<script>
    (function () {
        // This form (also when opened over another page that has its own #ajaxSubmit form, e.g. Production Voucher)
        var $form = $('form.mpl-logs-form').last();
        var readOnly = @json($viewOnly ?? request()->boolean('view'));
        var counter = 1000; // new rows get indexes that never clash with saved ones

        if (readOnly) {
            $form.find('input:not([type="hidden"]), select').prop('disabled', true);
            $form.find('.mpl-add-btn, .mpl-remove, .mpl-slot-remove').prop('disabled', true).hide();
        }

        function minutes(start, end) {
            if (!start || !end) return 0;
            var s = start.split(':'), e = end.split(':');
            var diff = (e[0] * 60 + +e[1]) - (s[0] * 60 + +s[1]);
            return diff < 0 ? diff + 1440 : diff;
        }
        function fmt(min) { return Math.floor(min / 60) + 'h ' + (min % 60) + 'm'; }

        function refreshRow($row) {
            var min = minutes($row.find('.mpl-from').val(), $row.find('.mpl-to').val());
            $row.find('.mpl-dur').text(min ? fmt(min) : '');
        }
        // Slot chips: slot time, breakdown time, running time
        function refreshSlot($slot) {
            var total = minutes($slot.find('.mpl-slot-start').val(), $slot.find('.mpl-slot-end').val());
            var down = 0;
            $slot.find('.mpl-row').each(function () { down += minutes($(this).find('.mpl-from').val(), $(this).find('.mpl-to').val()); });
            $slot.find('.mpl-total').text(fmt(total));
            $slot.find('.mpl-down').text(fmt(down));
            $slot.find('.mpl-run').text(fmt(Math.max(total - down, 0)));
        }
        function toggleEmpty($container) {
            var $rows = $container.find('.mpl-rows, #mpl_plant_rows').first();
            var has = $rows.children().length > 0;
            $container.find('.mpl-none').toggleClass('d-none', has);
            $container.find('.mpl-grid-head').toggle(has);
        }
        function refreshTabCount($pane) {
            if (!$pane.length) return;
            var count = $pane.find('.mpl-row').length;
            $('a[href="#' + $pane.attr('id') + '"] .mpl-tab-count').text(count).toggleClass('d-none', !count);
        }

        // Reason dropdowns as select2 (rows are added on the fly)
        function initReasons($scope) {
            $scope.find('select.mpl-reason').each(function () {
                if (!$(this).data('select2')) $(this).select2({ width: '100%', placeholder: 'Select Reason', allowClear: true });
            });
        }

        function machineRow(itemId, i) {
            return $('#mpl_machine_template').html().replace(/__item__/g, itemId).replace(/__i__/g, i);
        }

        $form.off('.mpl')
            .on('click.mpl', '.mpl-add', function () {
                var $slot = $(this).closest('.mpl-slot');
                $slot.find('.mpl-rows').append(machineRow($slot.data('item'), counter++));
                initReasons($slot);
                toggleEmpty($slot);
                refreshTabCount($slot.closest('.tab-pane'));
                $slot.find('.mpl-rows .mpl-row:last .mpl-from').focus();
            })
            .on('click.mpl', '#mpl_add_plant', function () {
                $('#mpl_plant_rows').append($('#mpl_plant_template').html().replace(/__i__/g, counter++));
                toggleEmpty($('.mpl-plant'));
            })
            .on('click.mpl', '.mpl-remove', function () {
                var $row = $(this).closest('.mpl-row');
                var $box = $row.closest('.mpl-slot, .mpl-plant');
                $row.remove();
                toggleEmpty($box);
                if ($box.hasClass('mpl-slot')) {
                    refreshSlot($box);
                    refreshTabCount($box.closest('.tab-pane'));
                }
            })
            .on('change.mpl input.mpl', '.mpl-from, .mpl-to', function () {
                refreshRow($(this).closest('.mpl-row'));
                var $slot = $(this).closest('.mpl-slot');
                if ($slot.length) refreshSlot($slot);
            })
            .on('change.mpl input.mpl', '.mpl-slot-start, .mpl-slot-end', function () { refreshSlot($(this).closest('.mpl-slot')); });

        $form.find('.mpl-row').each(function () { refreshRow($(this)); });
        $form.find('.mpl-slot').each(function () { refreshSlot($(this)); toggleEmpty($(this)); });
        initReasons($form);
        toggleEmpty($('.mpl-plant'));
    })();
</script>
