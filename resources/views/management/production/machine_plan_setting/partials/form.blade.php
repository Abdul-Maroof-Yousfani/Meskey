{{--
    Machine Plan Setting form (create + edit), same look as Manage Logs:
    one tab per machine (ON/OFF switch, time slot, inner breakdowns) and the Overall Plant Breakdown.
    Create: several primary job orders x several plants -> one plan per job order and plant.
    Each selected plant has its own block (its machines + its overall plant breakdown).
    Optional secondary job order is saved on every plan.
    Edit: one primary job order, one plant.
    Expects: $companyLocations, $plants, $breakdownTypes; optional $plan (edit), $selectedLocationId
--}}
@php
    $plan = $plan ?? null;
    $isEdit = (bool) $plan;
    $locationId = $isEdit ? ($selectedLocationId ?? null) : optional($companyLocations->first())->id;
    $isLocked = $isEdit && $plan->isLocked();
    $plantOptions = $plants->map(fn ($p) => [
        'id' => $p->id,
        'location_id' => $p->company_location_id,
        'text' => trim(($p->arrivalLocation->name ?? '') . ' - ' . $p->name, ' -'),
    ])->values();
@endphp

<form action="{{ $isEdit ? route('machine-plan-setting.update', $plan->id) : route('machine-plan-setting.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <input type="hidden" id="listRefresh" value="{{ route('get.machine-plan-setting') }}" />

    <div class="mpl">
        @if($isLocked)
            <div class="mpl-locked"><i class="ft-lock mr-1"></i> Production Voucher <strong>{{ $plan->productionVoucher->prod_no ?? '' }}</strong> of this plan is completed. Its machine times can only be changed from that voucher.</div>
        @endif

        <!-- Plan details -->
        <div class="mpl-section-title">
            <span><i class="ft-file-text mr-1"></i> Plan Details</span>
            <small>{{ $isEdit ? 'This plan holds its primary job orders for one plant.' : 'Pick primary job orders and plants: one plan is saved for each plant, holding all the selected job orders.' }}</small>
        </div>
        <div class="mpl-card mpl-details">
            <div class="row">
                <div class="col-md-3">
                    <label class="mpl-field-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" id="date" class="form-control" value="{{ $isEdit ? $plan->date->format('Y-m-d') : date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="mpl-field-label">Location <span class="text-danger">*</span></label>
                    <select name="company_location_id" id="company_location_id" class="form-control" required>
                        <option value="">Select Location</option>
                        @foreach($companyLocations as $location)
                            <option value="{{ $location->id }}" @selected($locationId == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="mpl-field-label">Primary Job Orders <span class="text-danger">*</span></label>
                    <select name="job_order_ids[]" id="mps_job_orders" class="form-control" multiple required
                            data-selected='@json($isEdit ? $plan->primaryJobOrderIds() : [])'
                            data-placeholder="Select one or more Primary Job Orders">
                    </select>
                    <div class="mpl-hint" id="mps_job_order_hint">Job orders of the selected location.</div>
                </div>
                <div class="col-md-6 mt-2">
                    <label class="mpl-field-label">Secondary Job Orders</label>
                    <select name="secondary_job_order_ids[]" id="mps_secondary_job_order" class="form-control" multiple
                            data-selected='@json($isEdit ? $plan->secondaryJobOrderIds() : [])' data-placeholder="Select Secondary Job Orders (optional)">
                    </select>
                    <div class="mpl-hint">Optional. Job orders picked as primary are not listed here. {{ $isEdit ? 'Saved on this plan.' : 'Saved on the plan of every selected plant.' }}</div>
                </div>
                <div class="col-md-6 mt-2">
                    <label class="mpl-field-label">{{ $isEdit ? 'Plant' : 'Plants' }} <span class="text-danger">*</span></label>
                    <select name="{{ $isEdit ? 'plant_id' : 'plant_ids[]' }}" id="plant_id" class="form-control" {{ $isEdit ? '' : 'multiple' }} required
                            data-selected='@json($isEdit ? [$plan->plant_id] : [])'
                            data-placeholder="{{ $isEdit ? 'Select Plant' : 'Select one or more Plants' }}">
                    </select>
                    @unless($isEdit)
                        <div class="mpl-hint">One plan is saved for each plant (with all the selected job orders).</div>
                    @endunless
                </div>
                <div class="col-md-12 mt-2">
                    <label class="mpl-field-label">Remarks</label>
                    <input type="text" name="remarks" class="form-control" value="{{ $plan->remarks ?? '' }}" placeholder="Optional remarks">
                </div>
            </div>
        </div>

        <!-- One block per selected plant: its machines and its overall plant breakdown -->
        <div id="mps_plants">
            <div class="mpl-empty-box mt-4"><i class="ft-cpu"></i> Select a plant to load its machines</div>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <a type="button" class="btn btn-danger modal-sidebar-close closebutton">Close</a>
            @unless($isLocked)
                <button type="submit" class="btn btn-primary submitbutton"><i class="ft-save mr-1"></i> {{ $isEdit ? 'Update Plan' : 'Save Plan' }}</button>
            @endunless
        </div>
    </div>
</form>

<style>
    .mpl { padding: 0 2px; }
    .mpl-locked { background: #fff4e5; border: 1px solid #f5d29a; color: #8a5a00; border-radius: 8px; padding: 10px 12px; margin-bottom: 14px; font-size: 13px; }
    .mpl-section-title { display: flex; flex-direction: column; margin-bottom: 10px; }
    .mpl-section-title span { font-weight: 700; font-size: 14px; color: #1f2d3d; }
    .mpl-section-title small { color: #8492a6; font-size: 12px; }
    .mpl-card, .mpl-plant { border: 1px solid #e5eaf1; border-radius: 10px; padding: 14px; background: #fff; }
    .mpl-field-label { display: block; margin: 0 0 4px; font-size: 10.5px; font-weight: 600; color: #7b8794; text-transform: uppercase; letter-spacing: .4px; }
    .mpl-details .form-control { height: 38px; }
    .mpl-hint { font-size: 12px; color: #8492a6; margin-top: 4px; }

    /* Tabs */
    .mpl-tabs { gap: 6px; border-bottom: 2px solid #e5eaf1; margin-bottom: 12px; flex-wrap: wrap; }
    .mpl-tabs .nav-link { border: 0; border-bottom: 2px solid transparent; margin-bottom: -2px; color: #64748b; font-weight: 600; padding: 8px 14px; display: flex; align-items: center; gap: 6px; border-radius: 0; }
    .mpl-tabs .nav-link:hover { color: #3466c2; }
    .mpl-tabs .nav-link.active { color: #3466c2; border-bottom-color: #3466c2; background: transparent; }
    .mpl-dot { width: 9px; height: 9px; border-radius: 50%; background: #ef4444; display: inline-block; box-shadow: 0 0 0 3px rgba(239, 68, 68, .15); }
    .mpl-dot.is-on { background: #22c55e; box-shadow: 0 0 0 3px rgba(34, 197, 94, .15); }
    /* Machine tabs: green = ON, red = OFF */
    .mpl-tabs .nav-link.is-machine-on, .mpl-tabs .nav-link.is-machine-on.active { color: #15803d; }
    .mpl-tabs .nav-link.is-machine-off, .mpl-tabs .nav-link.is-machine-off.active { color: #dc2626; }
    .mpl-tabs .nav-link.is-machine-on.active { border-bottom-color: #22c55e; }
    .mpl-tabs .nav-link.is-machine-off.active { border-bottom-color: #ef4444; }
    .mpl-tab-count { background: #f59e0b; color: #fff; font-size: 11px; font-weight: 700; border-radius: 10px; min-width: 20px; height: 20px; padding: 0 6px; display: inline-flex; align-items: center; justify-content: center; }

    /* Machine switch bar */
    .mpl-machine-bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #f8fafc; border: 1px solid #e5eaf1; border-radius: 10px; padding: 10px 14px; margin-bottom: 10px; }
    /* machine bar colours: see ON / OFF toggle below */
    .mpl-machine-name { font-weight: 700; color: #1f2d3d; }
    .mpl-machine-state { font-size: 12px; color: #64748b; }
    /* ON / OFF toggle */
    .mps-onoff { position: relative; display: inline-flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; user-select: none; }
    .mps-onoff input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
    .mps-onoff-on, .mps-onoff-off { font-size: 12px; font-weight: 700; letter-spacing: .5px; color: #b6bdc8; transition: color .2s; }
    .mps-onoff-track { position: relative; width: 52px; height: 28px; border-radius: 28px; background: #ef4444; box-shadow: inset 0 1px 3px rgba(0, 0, 0, .2); transition: background .2s; }
    .mps-onoff-knob { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: left .2s; }
    .mps-onoff:not(.is-on) .mps-onoff-off { color: #dc2626; }
    .mps-onoff.is-on .mps-onoff-track { background: #22c55e; }
    .mps-onoff.is-on .mps-onoff-knob { left: 27px; }
    .mps-onoff.is-on .mps-onoff-on { color: #16a34a; }
    .mps-onoff input:focus-visible + .mps-onoff-off + .mps-onoff-track { outline: 2px solid #3466c2; outline-offset: 2px; }
    .mps-onoff input:disabled ~ .mps-onoff-track { opacity: .5; cursor: not-allowed; }
    .mpl-machine-bar:not(.is-on) { background: #fef2f2; border-color: #fecaca; }
    .mpl-machine-bar.is-on { background: #f0fdf4; border-color: #bbf7d0; }
    .mpl-machine-body.is-off { opacity: .45; pointer-events: none; }

    /* Slot card */
    .mpl-slot { border: 1px solid #e5eaf1; border-radius: 10px; padding: 14px; margin-bottom: 12px; background: #fff; }
    .mpl-slot-head { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; padding-bottom: 12px; margin-bottom: 10px; border-bottom: 1px dashed #e5eaf1; }
    .mpl-slot-title { font-weight: 700; color: #1f2d3d; align-self: center; min-width: 80px; }
    .mpl-slot-time { display: flex; align-items: flex-end; gap: 8px; }
    .mpl-field label { display: block; margin: 0 0 3px; font-size: 10.5px; font-weight: 600; color: #7b8794; text-transform: uppercase; letter-spacing: .4px; }
    .mpl-field .form-control { height: 36px; width: 150px; }
    .mpl-arrow { color: #94a3b8; padding-bottom: 8px; }
    .mpl-chips { display: flex; gap: 6px; flex-wrap: wrap; margin-left: auto; align-self: center; align-items: center; }
    .mpl-chip { font-size: 12px; border-radius: 14px; padding: 4px 10px; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
    .mpl-chip b { font-weight: 700; }
    .mpl-chip-total { background: #eef4ff; color: #3466c2; }
    .mpl-chip-down { background: #fff4e5; color: #b45309; }
    .mpl-chip-run { background: #e8f7ee; color: #1e7e44; }
    .mpl-slot-remove { border: 0; background: none; color: #dc3545; padding: 2px 6px; }

    /* Breakdown grids */
    .mpl-grid { display: grid; gap: 8px; align-items: center; }
    .mpl-grid-machine { grid-template-columns: 150px 150px 80px minmax(0, 1fr) 34px; }
    .mpl-grid-plant { grid-template-columns: minmax(130px, 200px) 150px 150px 80px minmax(0, 1fr) 34px; }
    .mpl-grid-head { font-size: 10.5px; font-weight: 600; color: #7b8794; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 4px; }
    .mpl-row { margin-bottom: 8px; }
    .mpl-row .form-control { height: 36px; }
    .mpl-dur { font-size: 12.5px; font-weight: 700; color: #b45309; }
    .mpl-remove { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #fde2e2; background: #fff5f5; color: #dc3545; display: inline-flex; align-items: center; justify-content: center; }
    .mpl-remove:hover { background: #dc3545; color: #fff; }
    .mpl-none { color: #94a3b8; font-size: 12.5px; font-style: italic; padding: 4px 0 8px; }
    .mpl-add-btn { width: 100%; border: 1px dashed #b6c8e6; background: #f7faff; color: #3466c2; border-radius: 8px; padding: 7px; font-size: 13px; font-weight: 600; }
    .mpl-add-btn:hover { background: #eef4ff; border-color: #3466c2; }
    .mpl-empty-box { text-align: center; color: #94a3b8; border: 1px dashed #d5dde8; border-radius: 10px; padding: 20px; }
    .mpl .is-invalid { border-color: #dc3545 !important; }
    .mps-plant-block { border-top: 2px solid #e5eaf1; margin-top: 22px; padding-top: 14px; }
    .mps-plant-head { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; background: #eef4ff; color: #1f3f7a; border-radius: 8px; padding: 8px 12px; margin-bottom: 12px; font-weight: 700; }
    .mps-plant-head .mpl-hint { margin: 0; font-weight: 400; }
    .layout-dark .mps-plant-block { border-color: #404040; }
    .layout-dark .mps-plant-head { background: #13263a; color: #cfe3f7; }

    @media (max-width: 991px) {
        .mpl-grid-head { display: none !important; }
        .mpl-grid-machine, .mpl-grid-plant { grid-template-columns: 1fr 1fr; }
        .mpl-chips { margin-left: 0; }
    }

    .layout-dark .mpl-card, .layout-dark .mpl-slot, .layout-dark .mpl-plant { background: #1a1a1a; border-color: #404040; }
    .layout-dark .mpl-section-title span, .layout-dark .mpl-slot-title, .layout-dark .mpl-machine-name { color: #e2e8f0; }
    .layout-dark .mpl-tabs, .layout-dark .mpl-slot-head { border-color: #404040; }
    .layout-dark .mpl-machine-bar { background: #222; border-color: #404040; }
    .layout-dark .mpl-machine-bar.is-on { background: #13263a; border-color: #2c4a6b; }
    .layout-dark .mpl-add-btn { background: #13263a; border-color: #2c4a6b; color: #8ab4ff; }
    .layout-dark .mpl-remove { background: #2a1515; border-color: #5c2626; }
</style>

<script>
    (function () {
        var plants = @json($plantOptions);
        var breakdownTypes = @json($breakdownTypes->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values());
        var isEdit = {{ $isEdit ? 'true' : 'false' }};
        var planId = {{ $isEdit ? (int) $plan->id : 'null' }};
        var originalPlantId = {{ $isEdit ? (int) $plan->plant_id : 'null' }};
        var isLocked = {{ $isLocked ? 'true' : 'false' }};
        var $form = $('#ajaxSubmit');
        var $location = $('#company_location_id'), $plant = $('#plant_id'), $jo = $('#mps_job_orders'),
            $sec = $('#mps_secondary_job_order'), $plantsBox = $('#mps_plants');

        function esc(t) { return $('<div>').text(t == null ? '' : t).html(); }
        function toMin(t) { if (!t) return null; var p = t.split(':'); return +p[0] * 60 + +p[1]; }
        function minutes(start, end) {
            var s = toMin(start), e = toMin(end);
            if (s === null || e === null) return 0;
            return e - s < 0 ? e - s + 1440 : e - s;
        }
        function fmt(min) { return Math.floor(min / 60) + 'h ' + (min % 60) + 'm'; }

        // ---------- Location -> plants + job orders ----------
        function selectedPlants() {
            return [].concat($plant.val() || []).filter(Boolean).map(String);
        }
        function plantName(id) {
            var p = plants.filter(function (x) { return String(x.id) === String(id); })[0];
            return p ? p.text : ('Plant #' + id);
        }

        function fillPlants(selectedIds) {
            var locId = $location.val();
            selectedIds = (selectedIds || []).map(String);
            $plant.empty();
            if (isEdit) $plant.append('<option value="">' + (locId ? 'Select Plant' : 'Select Location First') + '</option>');
            plants.forEach(function (p) {
                if (String(p.location_id) === String(locId)) {
                    $plant.append($('<option>', { value: p.id, text: p.text, selected: selectedIds.indexOf(String(p.id)) !== -1 }));
                }
            });
            var $opts = $plant.find('option[value!=""]');
            if (!selectedIds.length && $opts.length === 1) $opts.prop('selected', true);
            $plant.trigger('change.select2');
        }

        function loadJobOrders() {
            var locId = $location.val();
            var keep = [].concat($jo.val() || []).filter(Boolean);
            if (!keep.length) keep = $jo.data('selected') || [];
            var keepSec = [].concat($sec.val() || []).filter(Boolean);
            if (!keepSec.length) keepSec = $sec.data('selected') || [];
            keepSec = keepSec.map(String);
            $jo.empty();
            $sec.empty();
            if (!locId) { $jo.trigger('change'); $sec.trigger('change.select2'); return; }
            $.get('{{ route('machine-plan-setting.job-orders-by-location') }}', { company_location_id: locId }, function (res) {
                // (multiple select: no empty option)
                (res.jobOrders || []).forEach(function (j) {
                    var cat = j.category_id == null ? '' : String(j.category_id);
                    $jo.append($('<option>', { value: j.id, text: j.text, selected: keep.map(String).indexOf(String(j.id)) !== -1 })
                        .attr('data-category', cat).attr('data-category-name', j.category_name || ''));
                    $sec.append($('<option>', { value: j.id, text: j.text, selected: keepSec.indexOf(String(j.id)) !== -1 }));
                });
                $sec.trigger('change.select2');
                $jo.trigger('change');
            });
        }

        // Secondary job orders never include a primary one: primaries are hidden from the secondary list
        // and a job order that becomes primary is quietly taken out of the secondaries
        function primaryIds() {
            return [].concat($jo.val() || []).map(String);
        }
        function secTemplateResult(data) {
            if (data.loading || !data.id) return data.text;
            return primaryIds().indexOf(String(data.id)) === -1 ? data.text : null;
        }
        function checkSecondary() {
            var prim = primaryIds();
            var sec = [].concat($sec.val() || []).map(String);
            var kept = sec.filter(function (id) { return prim.indexOf(id) === -1; });
            if (kept.length !== sec.length) $sec.val(kept).trigger('change.select2');
            var s2 = $sec.data('select2');
            if (s2 && s2.isOpen()) s2.trigger('query', { term: s2.$container.find('.select2-search__field').val() || '' });
        }

        // Category of the first selected job order; only job orders of that category can be added
        var joCategory = null;
        function restrictJobOrdersToCategory() {
            // create and edit: several job orders of one main category
            var $selected = $jo.find('option:selected');
            if (!$selected.length) {
                joCategory = null;
            } else if (joCategory === null || !$selected.filter(function () { return $(this).attr('data-category') === joCategory; }).length) {
                joCategory = $selected.first().attr('data-category');
            }
            // Drop any selected job order of another category
            var dropped = false;
            $selected.each(function () {
                if (joCategory !== null && $(this).attr('data-category') !== joCategory) { $(this).prop('selected', false); dropped = true; }
            });
            if (dropped) $jo.trigger('change.select2');
        }
        function joCategoryOf(data) {
            return data && data.element ? $(data.element).attr('data-category') : undefined;
        }
        // Hide job orders of other categories from the dropdown (returning null hides the row in Select2)
        function joTemplateResult(data) {
            if (joCategory === null || data.loading || !data.id) return data.text;
            return joCategoryOf(data) === joCategory ? data.text : null;
        }

        function updateJobOrderHint() {
            // create and edit
            restrictJobOrdersToCategory();
            var joCount = ($jo.val() || []).length, plantCount = Math.max(selectedPlants().length, 1);
            var catName = joCategory !== null ? ($jo.find('option:selected').first().attr('data-category-name') || 'No Category') : '';
            var catNote = catName ? ' Only <strong>' + esc(catName) + '</strong> job orders can be added.' : '';
            // One plan per plant, holding all the selected job orders
            $('#mps_job_order_hint').html(joCount > 1 || (!isEdit && plantCount > 1)
                ? '<i class="ft-info text-primary"></i> ' + (isEdit ? 'This plan' : '<strong>' + plantCount + ' plan' + (plantCount > 1 ? 's' : '') + '</strong> (one per plant)') +
                  ' will hold all <strong>' + joCount + ' job order' + (joCount > 1 ? 's' : '') + '</strong>.' + catNote
                : 'Job orders of the selected location.' + catNote);
        }

        // ---------- Machines (one tab each) ----------
        function breakdownRow(machineId, slotIdx, bd) {
            bd = bd || {};
            return '<div class="mpl-grid mpl-grid-machine mpl-row">' +
                '<input type="time" class="form-control mpl-from" name="slot_breakdown_from[' + machineId + '][' + slotIdx + '][]" value="' + (bd.from || '') + '">' +
                '<input type="time" class="form-control mpl-to" name="slot_breakdown_to[' + machineId + '][' + slotIdx + '][]" value="' + (bd.to || '') + '">' +
                '<span class="mpl-dur"></span>' +
                '<input type="text" class="form-control mpl-remarks" name="slot_breakdown_remarks[' + machineId + '][' + slotIdx + '][]" value="' + esc(bd.remarks) + '" placeholder="Reason / remarks">' +
                '<button type="button" class="mpl-remove" title="Remove"><i class="ft-trash-2"></i></button>' +
                '</div>';
        }

        function slotHtml(machineId, slotIdx, slot, slotCount) {
            var rows = (slot.breakdowns || []).map(function (bd) { return breakdownRow(machineId, slotIdx, bd); }).join('');
            return '<div class="mpl-slot" data-machine="' + machineId + '">' +
                '<div class="mpl-slot-head">' +
                    '<div class="mpl-slot-title">Time Slot ' + (slotCount > 1 ? (slotIdx + 1) : '') + '</div>' +
                    '<div class="mpl-slot-time">' +
                        '<div class="mpl-field"><label>Start</label><input type="time" class="form-control mpl-slot-start" name="machine_start_time[' + machineId + '][]" value="' + (slot.start_time || '') + '"></div>' +
                        '<span class="mpl-arrow"><i class="ft-arrow-right"></i></span>' +
                        '<div class="mpl-field"><label>End</label><input type="time" class="form-control mpl-slot-end" name="machine_end_time[' + machineId + '][]" value="' + (slot.end_time || '') + '"></div>' +
                    '</div>' +
                    '<div class="mpl-chips">' +
                        '<span class="mpl-chip mpl-chip-total" title="Slot time"><i class="ft-clock"></i> <b class="mpl-total">0h 0m</b></span>' +
                        '<span class="mpl-chip mpl-chip-down" title="Breakdown time"><i class="ft-alert-triangle"></i> <b class="mpl-down">0h 0m</b></span>' +
                        '<span class="mpl-chip mpl-chip-run" title="Running time (slot minus breakdowns)"><i class="ft-play"></i> <b class="mpl-run">0h 0m</b></span>' +
                        (slotCount > 1 ? '<button type="button" class="mpl-slot-remove" title="Remove this slot"><i class="ft-x"></i></button>' : '') +
                    '</div>' +
                '</div>' +
                '<div class="mpl-grid mpl-grid-machine mpl-grid-head"><span>From</span><span>To</span><span>Duration</span><span>Remarks</span><span></span></div>' +
                '<div class="mpl-rows">' + rows + '</div>' +
                '<div class="mpl-none">No inner breakdown in this slot.</div>' +
                '<button type="button" class="mpl-add-btn mpl-add"><i class="ft-plus"></i> Add Inner Breakdown</button>' +
            '</div>';
        }

        function renderMachines($box, list) {
            var tabs = '', panes = '';
            list.forEach(function (m, i) {
                var slots = (m.slots && m.slots.length) ? m.slots : [{}];
                tabs += '<li class="nav-item"><a class="nav-link' + (i === 0 ? ' active' : '') + '" data-toggle="tab" href="#mps_tab_' + m.id + '" role="tab">' +
                    '<span class="mpl-dot' + (m.is_enabled ? ' is-on' : '') + '"></span> ' + esc(m.name) +
                    ' <span class="mpl-tab-count d-none"></span></a></li>';
                panes += '<div class="tab-pane fade' + (i === 0 ? ' show active' : '') + '" id="mps_tab_' + m.id + '" role="tabpanel" data-machine="' + m.id + '">' +
                    '<input type="hidden" name="all_machine_ids[]" value="' + m.id + '">' +
                    '<div class="mpl-machine-bar' + (m.is_enabled ? ' is-on' : '') + '">' +
                        '<div><div class="mpl-machine-name"><i class="fa fa-cogs text-primary mr-1"></i>' + esc(m.name) + '</div>' +
                        '<div class="mpl-machine-state">Total: <b class="mpl-machine-total">0h 0m</b></div></div>' +
                        // ON / OFF toggle (the checkbox inside is what gets submitted)
                        '<label class="mps-onoff' + (m.is_enabled ? ' is-on' : '') + '" for="machine_' + m.id + '" title="Switch the machine on / off">' +
                            '<input type="checkbox" class="mpl-toggle" id="machine_' + m.id + '" name="production_machine_id[]" value="' + m.id + '"' + (m.is_enabled ? ' checked' : '') + '>' +
                            '<span class="mps-onoff-off">OFF</span>' +
                            '<span class="mps-onoff-track"><span class="mps-onoff-knob"></span></span>' +
                            '<span class="mps-onoff-on">ON</span>' +
                        '</label>' +
                    '</div>' +
                    '<div class="mpl-machine-body">' + slots.map(function (s, si) { return slotHtml(m.id, si, s, slots.length); }).join('') + '</div>' +
                '</div>';
            });
            $box.html('<ul class="nav mpl-tabs" role="tablist">' + tabs + '</ul><div class="tab-content">' + panes + '</div>');
            $box.find('.tab-pane').each(function () { applyMachineState($(this)); refreshMachine($(this)); });
        }

        // ---------- One block per selected plant ----------
        var plantState = {}; // plantId -> { source: key of the shown settings, req: latest request no. }

        function plantBlock(plantId) {
            return $plantsBox.find('.mps-plant-block[data-plant="' + plantId + '"]');
        }

        function plantBlockHtml(plantId) {
            return '<div class="mps-plant-block" data-plant="' + plantId + '">' +
                '<div class="mps-plant-head"><span><i class="ft-home mr-1"></i>' + esc(plantName(plantId)) + '</span><span class="mpl-hint mps-shift-text"></span></div>' +
                '<div class="mpl-section-title"><span><i class="fa fa-cogs mr-1"></i> Machine Settings</span>' +
                    '<small>Switch on the machines that run, set their time slot and add inner breakdowns.</small></div>' +
                (isEdit ? '' : '<div class="mpl-hint mb-1 mps-machine-source" style="display: none;"></div>') +
                '<div class="mps-machines"><div class="mpl-empty-box"><i class="fa fa-spinner fa-spin"></i> Loading machines...</div></div>' +
                '<div class="mpl-section-title mt-4"><span><i class="ft-zap-off mr-1"></i> Overall Plant Breakdown</span>' +
                    '<small>Whole-plant stops on this date, shared by all job order plans of this plant on this date.</small></div>' +
                '<div class="mpl-plant">' +
                    '<div class="mpl-grid mpl-grid-plant mpl-grid-head"><span>Type</span><span>From</span><span>To</span><span>Duration</span><span>Remarks</span><span></span></div>' +
                    '<div class="mpl-plant-rows"></div>' +
                    '<div class="mpl-none mpl-plant-none">No plant breakdown on this date.</div>' +
                    '<button type="button" class="mpl-add-btn mpl-add-plant"><i class="ft-plus"></i> Add Plant Breakdown</button>' +
                '</div>' +
            '</div>';
        }

        // Add blocks for newly selected plants, drop blocks of plants no longer selected (others keep their edits)
        function syncPlantBlocks() {
            var ids = selectedPlants();
            $plantsBox.find('.mps-plant-block').each(function () {
                if (ids.indexOf(String($(this).data('plant'))) === -1) {
                    delete plantState[$(this).data('plant')];
                    $(this).remove();
                }
            });
            $plantsBox.find('.mpl-empty-box.mps-no-plant').remove();
            if (!ids.length) {
                $plantsBox.html('<div class="mpl-empty-box mt-4 mps-no-plant"><i class="ft-cpu"></i> Select a plant to load its machines</div>');
                return;
            }
            $plantsBox.children(':not(.mps-plant-block)').remove();
            ids.forEach(function (id) {
                if (plantBlock(id).length) return;
                $plantsBox.append(plantBlockHtml(id));
                plantState[id] = { source: null, req: 0 };
                loadMachinesFor(id, false);
                loadPlantBreakdownsFor(id);
            });
        }

        function showMachineSource($block, source) {
            var $hint = $block.find('.mps-machine-source');
            if (isEdit || !source) { $hint.html('').hide(); return; }
            if (source.type === 'plan') {
                $hint.html('<i class="ft-copy text-primary"></i> Settings loaded from the last Machine Plan of <strong>' + esc(source.job_order_no) + '</strong>' + (source.date ? ' (' + esc(source.date) + ')' : '') + ' on this plant.').show();
            } else {
                $hint.html('<i class="ft-sliders text-muted"></i> Master settings: required machines on, plant shift time.').show();
            }
        }

        // Create: job orders in the order they were selected. The first one that already has a
        // Machine Plan on this plant gives the machine settings (its last plan); otherwise master.
        var joOrder = [];
        function syncJoOrder() {
            var sel = [].concat($jo.val() || []).filter(Boolean).map(String);
            joOrder = joOrder.filter(function (id) { return sel.indexOf(id) !== -1; });
            sel.forEach(function (id) { if (joOrder.indexOf(id) === -1) joOrder.push(id); });
        }

        // Machines of one plant. Create: the first selected job order that already has a plan on this
        // plant gives the settings (its last plan), otherwise master. Edit: the plan's own settings.
        // onlyIfSourceChanged: called on job order change; keeps the user's edits unless the source changes
        function loadMachinesFor(plantId, onlyIfSourceChanged) {
            var $block = plantBlock(plantId), state = plantState[plantId];
            if (!$block.length || !state) return;
            var $box = $block.find('.mps-machines');
            if (!onlyIfSourceChanged) {
                state.source = null;
                $box.html('<div class="mpl-empty-box"><i class="fa fa-spinner fa-spin"></i> Loading machines...</div>');
            }
            var params = { plant_id: plantId };
            if (isEdit) {
                if (String(plantId) === String(originalPlantId)) params.plan_id = planId;
            } else {
                syncJoOrder();
                if (joOrder.length) params.job_order_ids = joOrder;
            }

            var reqNo = ++state.req;
            $.get('{{ route('getMachinesByPlant') }}', params, function (res) {
                if (plantState[plantId] !== state || reqNo !== state.req) return; // block removed or a newer request is on its way
                var key = res.source ? res.source.key : 'master';
                if (onlyIfSourceChanged && key === state.source) return; // same source: keep what is on screen
                state.source = key;

                $block.find('.mps-shift-text').html(res.shift ? '<i class="ft-clock"></i> Plant shift: ' + res.shift.start_time + ' - ' + res.shift.end_time : '');
                showMachineSource($block, res.source);
                if (!res.machines || !res.machines.length) {
                    $box.html('<div class="mpl-empty-box">No active machines found for this plant</div>');
                    return;
                }
                renderMachines($box, res.machines);
                if (isLocked) lockForm();
            }).fail(function () { if (plantState[plantId] === state && reqNo === state.req) toastr.error('Error loading machines of ' + plantName(plantId)); });
        }

        function loadMachines(onlyIfSourceChanged) {
            selectedPlants().forEach(function (id) { loadMachinesFor(id, onlyIfSourceChanged); });
        }

        // OFF machine: its inputs are disabled, so only ON machines send times and breakdowns
        function applyMachineState($pane) {
            var on = $pane.find('.mpl-toggle').is(':checked');
            $pane.find('.mpl-machine-bar').toggleClass('is-on', on).find('.mps-onoff').toggleClass('is-on', on);
            $pane.find('.mpl-machine-body').toggleClass('is-off', !on).find('input, button').prop('disabled', !on);
            $('a[href="#' + $pane.attr('id') + '"]').toggleClass('is-machine-on', on).toggleClass('is-machine-off', !on).find('.mpl-dot').toggleClass('is-on', on);
        }

        /*
         * Create with several plants: switching a machine ON/OFF on the FIRST plant does the same on the
         * other plants' machine with the same name (no same-name machine: that plant is not changed).
         * Changes made on the other plants stay their own.
         */
        function machineNameOf($pane) {
            return $.trim($pane.find('.mpl-machine-name').text()).toLowerCase();
        }
        function copyToOtherPlants($pane, on) {
            if (isEdit) return;
            var $blocks = $plantsBox.find('.mps-plant-block');
            var $first = $blocks.first();
            if ($blocks.length < 2 || !$pane.closest('.mps-plant-block').is($first)) return;

            var name = machineNameOf($pane);
            if (!name) return;
            $blocks.slice(1).each(function () {
                // Only a machine with the same name; a plant without it is left as it is
                var $target = $(this).find('.tab-pane').filter(function () { return machineNameOf($(this)) === name; }).first();
                if (!$target.length) return;
                $target.find('.mpl-toggle').prop('checked', on);
                applyMachineState($target);
            });
        }

        function refreshSlot($slot) {
            var total = minutes($slot.find('.mpl-slot-start').val(), $slot.find('.mpl-slot-end').val()), down = 0;
            $slot.find('.mpl-row').each(function () {
                var m = minutes($(this).find('.mpl-from').val(), $(this).find('.mpl-to').val());
                $(this).find('.mpl-dur').text(m ? fmt(m) : '');
                down += m;
            });
            $slot.find('.mpl-total').text(fmt(total));
            $slot.find('.mpl-down').text(fmt(down));
            $slot.find('.mpl-run').text(fmt(Math.max(total - down, 0)));
            var has = $slot.find('.mpl-row').length > 0;
            $slot.find('.mpl-none').toggle(!has);
            $slot.find('.mpl-grid-head').toggle(has);
        }

        function refreshMachine($pane) {
            var total = 0, count = 0;
            $pane.find('.mpl-slot').each(function () {
                refreshSlot($(this));
                total += minutes($(this).find('.mpl-slot-start').val(), $(this).find('.mpl-slot-end').val());
                count += $(this).find('.mpl-row').length;
            });
            $pane.find('.mpl-machine-total').text(fmt(total));
            $('a[href="#' + $pane.attr('id') + '"] .mpl-tab-count').text(count).toggleClass('d-none', !count);
        }

        // Slot indexes go into the breakdown field names, so renumber after a slot is removed
        function reindexSlots($pane) {
            var machineId = $pane.data('machine');
            $pane.find('.mpl-slot').each(function (idx) {
                $(this).find('.mpl-from').attr('name', 'slot_breakdown_from[' + machineId + '][' + idx + '][]');
                $(this).find('.mpl-to').attr('name', 'slot_breakdown_to[' + machineId + '][' + idx + '][]');
                $(this).find('.mpl-remarks').attr('name', 'slot_breakdown_remarks[' + machineId + '][' + idx + '][]');
            });
        }

        // Inner breakdowns: inside the slot, To after From, no overlap (a slot may cross midnight)
        function validateSlot($slot, $changed) {
            var pS = toMin($slot.find('.mpl-slot-start').val()), pE = toMin($slot.find('.mpl-slot-end').val());
            if (pS !== null && pE !== null && pE < pS) pE += 1440;
            var taken = [];
            $slot.find('.mpl-row').each(function () {
                var $f = $(this).find('.mpl-from'), $t = $(this).find('.mpl-to');
                $f.removeClass('is-invalid'); $t.removeClass('is-invalid');
                var f = toMin($f.val()), t = toMin($t.val());
                if (f === null || t === null) return;
                if (pS !== null && pE > 1440) { if (f < pS) f += 1440; if (t < pS) t += 1440; }
                var msg = null;
                if (t <= f) msg = 'Breakdown To must be after From.';
                else if (pS !== null && pE !== null && (f < pS || t > pE)) msg = 'Breakdown (' + $f.val() + ' - ' + $t.val() + ') must be within the slot time.';
                else taken.forEach(function (r) { if (Math.max(f, r[0]) < Math.min(t, r[1])) msg = 'Breakdown (' + $f.val() + ' - ' + $t.val() + ') overlaps another breakdown.'; });
                if (msg) {
                    $f.addClass('is-invalid'); $t.addClass('is-invalid');
                    if ($changed && ($changed.is($f) || $changed.is($t))) toastr.warning(msg);
                } else {
                    taken.push([f, t]);
                }
            });
        }

        // ---------- Plant breakdown ----------
        // Row of a plant's overall breakdown: fields are keyed by the plant (breakdown_type_id[plant][] ...)
        function plantRow(plantId, item) {
            item = item || {};
            var opts = '<option value="">Select Type</option>' + breakdownTypes.map(function (t) {
                return '<option value="' + t.id + '"' + (String(item.breakdown_type_id) === String(t.id) ? ' selected' : '') + '>' + esc(t.name) + '</option>';
            }).join('');
            return '<div class="mpl-grid mpl-grid-plant mpl-row">' +
                '<select class="form-control" name="breakdown_type_id[' + plantId + '][]">' + opts + '</select>' +
                '<input type="time" class="form-control mpl-from" name="from[' + plantId + '][]" value="' + (item.from ? item.from.substring(0, 5) : '') + '">' +
                '<input type="time" class="form-control mpl-to" name="to[' + plantId + '][]" value="' + (item.to ? item.to.substring(0, 5) : '') + '">' +
                '<span class="mpl-dur"></span>' +
                '<input type="text" class="form-control" name="breakdown_remarks[' + plantId + '][]" value="' + esc(item.remarks) + '" placeholder="Remarks">' +
                '<button type="button" class="mpl-remove" title="Remove"><i class="ft-trash-2"></i></button>' +
                '</div>';
        }

        function refreshPlant($block) {
            var $rows = $block.find('.mpl-plant-rows .mpl-row');
            $rows.each(function () {
                var m = minutes($(this).find('.mpl-from').val(), $(this).find('.mpl-to').val());
                $(this).find('.mpl-dur').text(m ? fmt(m) : '');
            });
            $block.find('.mpl-plant-none').toggle(!$rows.length);
            $block.find('.mpl-plant .mpl-grid-head').toggle($rows.length > 0);
        }

        function validatePlant($block, $changed) {
            var taken = [];
            $block.find('.mpl-plant-rows .mpl-row').each(function () {
                var $f = $(this).find('.mpl-from'), $t = $(this).find('.mpl-to');
                $f.removeClass('is-invalid'); $t.removeClass('is-invalid');
                var f = toMin($f.val()), t = toMin($t.val());
                if (f === null || t === null) return;
                var msg = null;
                if (t <= f) msg = 'Plant breakdown To must be after From.';
                else taken.forEach(function (r) { if (Math.max(f, r[0]) < Math.min(t, r[1])) msg = 'Plant breakdown (' + $f.val() + ' - ' + $t.val() + ') overlaps another row.'; });
                if (msg) {
                    $f.addClass('is-invalid'); $t.addClass('is-invalid');
                    if ($changed && ($changed.is($f) || $changed.is($t))) toastr.warning(msg);
                } else {
                    taken.push([f, t]);
                }
            });
        }

        // A plant's breakdown for the day (shared by all plans of that plant + date)
        function loadPlantBreakdownsFor(plantId) {
            var $block = plantBlock(plantId), date = $('#date').val();
            var $rows = $block.find('.mpl-plant-rows').empty();
            if (!date || !$block.length) { refreshPlant($block); return; }
            $.get('{{ route('getBreakdownsByPlantAndDate') }}', { date: date, plant_id: plantId }, function (res) {
                if (!plantBlock(plantId).length) return;
                $rows.html((res.items || []).map(function (item) { return plantRow(plantId, item); }).join(''));
                refreshPlant($block);
                if (isLocked) lockForm();
            });
        }

        function loadPlantBreakdowns() {
            selectedPlants().forEach(loadPlantBreakdownsFor);
        }

        function lockForm() {
            $form.find('input:not([type="hidden"]), select').prop('disabled', true);
            $form.find('.mpl-add-btn, .mpl-remove, .mpl-slot-remove').remove();
        }

        // ---------- Events (namespaced: the drawer is opened many times) ----------
        $form.off('.mpf')
            .on('change.mpf', '.mpl-toggle', function () {
                var $pane = $(this).closest('.tab-pane');
                applyMachineState($pane);
                copyToOtherPlants($pane, $(this).is(':checked'));
            })
            .on('change.mpf input.mpf', '.mpl-slot .mpl-slot-start, .mpl-slot .mpl-slot-end, .mpl-slot .mpl-from, .mpl-slot .mpl-to', function (e) {
                var $slot = $(this).closest('.mpl-slot');
                refreshMachine($slot.closest('.tab-pane'));
                if (e.type === 'change') validateSlot($slot, $(this));
            })
            .on('click.mpf', '.mpl-slot .mpl-add', function () {
                var $slot = $(this).closest('.mpl-slot'), $pane = $slot.closest('.tab-pane');
                $slot.find('.mpl-rows').append(breakdownRow($pane.data('machine'), $pane.find('.mpl-slot').index($slot), {}));
                refreshMachine($pane);
                $slot.find('.mpl-rows .mpl-row:last .mpl-from').focus();
            })
            .on('click.mpf', '.mpl-slot .mpl-remove', function () {
                var $slot = $(this).closest('.mpl-slot');
                $(this).closest('.mpl-row').remove();
                validateSlot($slot);
                refreshMachine($slot.closest('.tab-pane'));
            })
            .on('click.mpf', '.mpl-slot-remove', function () {
                var $pane = $(this).closest('.tab-pane');
                $(this).closest('.mpl-slot').remove();
                reindexSlots($pane);
                refreshMachine($pane);
            })
            .on('click.mpf', '.mpl-add-plant', function () {
                var $block = $(this).closest('.mps-plant-block');
                $block.find('.mpl-plant-rows').append(plantRow($block.data('plant')));
                refreshPlant($block);
            })
            .on('click.mpf', '.mpl-plant-rows .mpl-remove', function () {
                var $block = $(this).closest('.mps-plant-block');
                $(this).closest('.mpl-row').remove();
                validatePlant($block);
                refreshPlant($block);
            })
            .on('change.mpf input.mpf', '.mpl-plant-rows .mpl-from, .mpl-plant-rows .mpl-to', function (e) {
                var $block = $(this).closest('.mps-plant-block');
                refreshPlant($block);
                if (e.type === 'change') validatePlant($block, $(this));
            });

        $location.off('.mpf').on('change.mpf', function () {
            $plantsBox.empty();
            plantState = {};
            fillPlants([]);
            loadJobOrders();
            syncPlantBlocks();
            updateJobOrderHint();
        });
        // New plants get their block (machines + breakdown); plants already shown keep their edits
        $plant.off('.mpf').on('change.mpf', function () { syncPlantBlocks(); updateJobOrderHint(); });
        $('#date').off('.mpf').on('change.mpf', loadPlantBreakdowns);
        $jo.off('.mpf').on('change.mpf', function () {
            updateJobOrderHint();
            checkSecondary();
            // Create: reload machines only if the settings source (old job order's last plan / master) changes
            if (!isEdit) loadMachines(true);
        });
        $sec.off('.mpf').on('change.mpf', checkSecondary);

        // ---------- Init ----------
        $location.select2({ width: '100%' });
        $plant.select2({ width: '100%', placeholder: $plant.data('placeholder'), closeOnSelect: isEdit });
        $sec.select2({ width: '100%', placeholder: $sec.data('placeholder'), closeOnSelect: false, templateResult: secTemplateResult });
        // Never let a primary job order be picked as secondary (it is hidden from the list as well)
        $sec.off('select2:selecting.mpf').on('select2:selecting.mpf', function (e) {
            var data = e.params && e.params.args ? e.params.args.data : null;
            if (data && primaryIds().indexOf(String(data.id)) !== -1) e.preventDefault();
        });
        $jo.select2({ width: '100%', placeholder: $jo.data('placeholder'), closeOnSelect: false, templateResult: joTemplateResult });
        // Block picking a job order of another product category (e.g. Wheat after Irri)
        $jo.off('select2:selecting.mpf').on('select2:selecting.mpf', function (e) {
            if (joCategory === null) return;
            var data = e.params && e.params.args ? e.params.args.data : null;
            if (joCategoryOf(data) !== joCategory) {
                e.preventDefault();
                if (window.toastr) toastr.warning('Only job orders of the same product category can be selected together.');
            }
        });
        // Re-render the open dropdown so the list follows the current category
        $jo.off('select2:select.mpf select2:unselect.mpf').on('select2:select.mpf select2:unselect.mpf', function () {
            restrictJobOrdersToCategory();
            var s2 = $jo.data('select2');
            if (s2 && s2.isOpen()) s2.trigger('query', { term: s2.$container.find('.select2-search__field').val() || '' });
        });

        fillPlants($plant.data('selected') || []);
        loadJobOrders();
        syncPlantBlocks();
    })();
</script>
