{{-- Utility variable sections (one per utility report variable) + plant breakdowns of the voucher --}}
@php
    $fmt = fn($v, $d = 2) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, $d, '.', ''), '0'), '.');
    $hm = function ($hours) {
        $mins = (int) round(((float) $hours) * 60);
        return intdiv($mins, 60) . ':' . str_pad($mins % 60, 2, '0', STR_PAD_LEFT);
    };
@endphp

<div class="pb-voucher-strip">
    <span><small>Production Voucher</small>{{ $voucher->prod_no }}</span>
    <span><small>Date</small>{{ $voucher->prod_date ? \Carbon\Carbon::parse($voucher->prod_date)->format('d M Y') : '-' }}</span>
    <span><small>Total Produced Qty</small><b class="pb-produced" data-qty="{{ $producedQty }}">{{ number_format($producedQty, 2) }}</b> kg</span>
</div>

{{-- Live check: sum of Total Prod/Kgs vs produced qty (filled by pbCalcSum) --}}
<div class="pb-qty-box" data-qty="{{ $producedQty }}">
    <div class="pb-qty-stats">
        <span><small>Produced Qty</small><b class="pb-q-total">{{ number_format($producedQty, 2) }}</b> kg</span>
        <span><small>Allocated (all sections)</small><b class="pb-q-used">0</b> kg</span>
        <span class="pb-q-left-wrap"><small class="pb-q-left-label">Remaining</small><b class="pb-q-left">0</b> kg</span>
    </div>
    <div class="pb-qty-bar"><i></i></div>
    <div class="pb-qty-msg"></div>
    <ul class="pb-qty-list"></ul>
</div>

@forelse ($powerSupplies as $i => $supply)
    @php
        $item = $savedItems->get($supply->id);
        // Section is open only when switched on (saved rows open by default on edit);
        // Total Prod/Kgs gets the remaining qty when a section is switched on
        $on = (bool) $item;
        $prod = $item ? $item->total_prod_kgs : null;
    @endphp
    <div class="pb-section {{ $on ? 'is-on' : '' }}" data-name="{{ $supply->name }}">
        <label class="pb-section-title">
            <span class="pb-switch">
                <input type="checkbox" class="pb-toggle" {{ $on ? 'checked' : '' }}>
                <i></i>
            </span>
            <span class="pb-title-text">{{ $supply->name }}</span>
            @if ($supply->status === 'inactive')
                <span class="badge badge-light ml-1">Inactive</span>
            @endif
        </label>
        <div class="table-responsive pb-body" @unless ($on) style="display:none" @endunless>
            <table class="table pb-table mb-0">
                <thead>
                    <tr>
                        <th>Start Units/Kwh <span class="text-danger">*</span></th>
                        <th>End Units/Kwh <span class="text-danger">*</span></th>
                        <th>Total Consumption/Kwh <span class="text-danger">*</span></th>
                        <th>Total Consumption/Mwh</th>
                        <th>Avg Unit Cost <span class="text-danger">*</span></th>
                        <th>Total Ele + Solar Cost</th>
                        <th>Total Prod/Kgs <span class="text-danger">*</span></th>
                        <th>Per-Kg Cost</th>
                        <th>Per-Ton Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="pb-row">
                        <td>
                            <input type="hidden" name="items[{{ $i }}][plant_power_supply_id]" value="{{ $supply->id }}">
                            <input type="number" step="any" min="0" class="form-control pb-start" required
                                name="items[{{ $i }}][start_units]" value="{{ $fmt($item?->start_units) }}">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control pb-end" required
                                name="items[{{ $i }}][end_units]" value="{{ $fmt($item?->end_units) }}">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control pb-kwh" required
                                name="items[{{ $i }}][consumption_kwh]" value="{{ $fmt($item?->consumption_kwh) }}"
                                title="Auto from End - Start, or type it when there are no meter units">
                        </td>
                        <td><input type="text" class="form-control pb-mwh pb-calc" readonly tabindex="-1"></td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control pb-rate" required
                                name="items[{{ $i }}][avg_unit_cost]" value="{{ $fmt($item?->avg_unit_cost, 4) }}">
                        </td>
                        <td><input type="text" class="form-control pb-cost pb-calc" readonly tabindex="-1"></td>
                        <td>
                            <input type="number" step="any" min="0" max="{{ $producedQty }}" class="form-control pb-prod" required
                                name="items[{{ $i }}][total_prod_kgs]" value="{{ $fmt($prod) }}">
                        </td>
                        <td><input type="text" class="form-control pb-perkg pb-calc" readonly tabindex="-1"></td>
                        <td><input type="text" class="form-control pb-perton pb-calc" readonly tabindex="-1"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-warning mb-3">
        No active Utility Report Variable found. Please add one from Manage Product &gt; Utility Report Variables.
    </div>
@endforelse

{{-- Plant breakdowns (load shedding etc.) of this voucher --}}
<div class="pb-section pb-breakdown">
    <div class="pb-section-title">Breakdown</div>
    @php $breakItems = $plantBreakdowns->flatMap->items; @endphp
    @if ($breakItems->isEmpty())
        <div class="pb-empty">No plant breakdown recorded for this voucher.</div>
    @else
        <div class="table-responsive">
            <table class="table pb-table mb-0">
                <thead>
                    <tr>
                        <th class="text-left">{{ $plantBreakdowns->first()->plant->name ?? 'Breakdown' }}</th>
                        <th>From (00' hours)</th>
                        <th>To (00' hours)</th>
                        <th>Total (hours)</th>
                    </tr>
                </thead>
                <tbody>
                    @php $typeCount = []; @endphp
                    @foreach ($breakItems as $b)
                        @php
                            $type = $b->breakdownType->name ?? 'Breakdown';
                            $typeCount[$type] = ($typeCount[$type] ?? 0) + 1;
                        @endphp
                        <tr>
                            <td class="text-left font-weight-bold">{{ $type }} ({{ $typeCount[$type] }})</td>
                            <td>{{ $b->from ? \Carbon\Carbon::parse($b->from)->format('h:i A') : '-' }}</td>
                            <td>{{ $b->to ? \Carbon\Carbon::parse($b->to)->format('h:i A') : '-' }}</td>
                            <td>{{ $hm($b->hours) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th class="text-left" colspan="3">Total</th>
                        <th>{{ $hm($breakItems->sum('hours')) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
