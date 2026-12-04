{{--
    Utility Report sheet (power units / cost per supply + plant breakdowns), printed at the end of the
    production voucher print. Moved here from the old utility-report print page.

    Needs: $productionVoucher, $powerBreakdown (with items), $plantBreakdowns (with items.breakdownType, plant)
    Styles are scoped under .pbu so they do not touch the mill production report.
--}}
@php
    $pbuPlain = fn($v, $d = 4) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, $d, '.', ''), '0'), '.');
    $pbuFixed = fn($v, $d = 2) => $v === null ? '' : number_format((float) $v, $d);
    $pbuComma = fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $pbuHm = function ($hours) {
        $mins = (int) round(((float) $hours) * 60);
        return intdiv($mins, 60) . ':' . str_pad($mins % 60, 2, '0', STR_PAD_LEFT);
    };
    $pbuBreakItems = $plantBreakdowns->flatMap->items;
@endphp

<style>
    .pbu { margin-top: 14px; min-width: 860px; font-family: Calibri, Arial, sans-serif; font-size: 12px; color: #000; background: #fff; page-break-before: always; }
    .pbu * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pbu .pbu-head { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 6px; }
    .pbu .pbu-head h2 { margin: 0; font-size: 16px; }
    .pbu .pbu-head span { margin-left: 18px; }

    .pbu table { margin: 0; }
    .pbu .pbu-sheet { width: 100%; border-collapse: collapse; background: #d8e4bc; border: 1px solid #000; }
    .pbu .pbu-sheet > tbody > tr > td { padding: 0; vertical-align: top; border: 0; height: auto; }

    .pbu .pbu-grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .pbu .pbu-grid td, .pbu .pbu-grid th { border: 1px solid #000; padding: 4px 5px; height: 34px; }
    .pbu .pbu-grid .pbu-title td { height: 18px; padding: 1px; text-align: center; font-weight: normal; font-style: normal; }
    .pbu .pbu-grid th { font-weight: bold; font-style: italic; text-align: center; vertical-align: middle; font-size: 11.5px; }
    .pbu .pbu-grid th.pbu-left { text-align: left; }
    .pbu .pbu-grid .pbu-vals td { font-weight: bold; font-style: italic; text-align: center; vertical-align: middle; }
    .pbu .pbu-grid .pbu-vals td.pbu-right { text-align: right; }
    .pbu .pbu-grid .pbu-vals td.pbu-small { text-align: right; vertical-align: bottom; font-size: 11px; }

    .pbu .pbu-gap { height: 14px; }
    .pbu .pbu-brk { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .pbu .pbu-brk th, .pbu .pbu-brk td { padding: 1px 6px; text-align: center; border: 0; border-left: 1px solid #000; border-right: 1px solid #000; height: auto; }
    .pbu .pbu-brk thead th { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 32px; font-weight: bold; }
    .pbu .pbu-brk tbody td { border-bottom: 1px solid #000; }
    .pbu .pbu-brk tbody td.pbu-type { text-align: right; font-weight: bold; padding-right: 20px; }
    .pbu .pbu-brk tfoot td { border-top: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; }
    .pbu .pbu-empty { padding: 8px; text-align: center; font-style: italic; border: 1px solid #000; }
</style>

<div class="pbu">
    <div class="pbu-head">
        <h2>Utility Report</h2>
        <div>
            <span><b>PV No:</b> {{ $productionVoucher->prod_no ?? '-' }}</span>
            <span><b>Date:</b> {{ $powerBreakdown->date ? \Carbon\Carbon::parse($powerBreakdown->date)->format('d M Y') : '-' }}</span>
            <span><b>Produced Qty:</b> {{ $pbuComma($powerBreakdown->total_produced_qty) }} kg</span>
        </div>
    </div>

    <table class="pbu-sheet">
        <tbody>
            <tr>
                <td>
                    <table class="pbu-grid">
                        <colgroup>
                            <col style="width:12%"><col style="width:14%"><col style="width:10.5%"><col style="width:10.5%">
                            <col style="width:9%"><col style="width:10%"><col style="width:9%"><col style="width:12.5%"><col style="width:12.5%">
                        </colgroup>
                        @forelse ($powerBreakdown->items as $item)
                            <tbody>
                                <tr class="pbu-title"><td colspan="9">{{ $item->power_supply_name }}</td></tr>
                                <tr>
                                    <th>Start Units/Kwh</th>
                                    <th>End Units/Kwh</th>
                                    <th>Total Consumption/Kwh</th>
                                    <th>Total Consumption/Mwh</th>
                                    <th>Avg Unit Cost</th>
                                    <th>Total Ele + Solar Cost</th>
                                    <th>Total Prod/Kgs</th>
                                    <th>Per-Kg Cost</th>
                                    <th class="pbu-left">Per-Ton Cost</th>
                                </tr>
                                <tr class="pbu-vals">
                                    <td>{{ $pbuPlain($item->start_units) }}</td>
                                    <td>{{ $pbuPlain($item->end_units) }}</td>
                                    <td>{{ $pbuPlain($item->consumption_kwh, 2) }}</td>
                                    <td>{{ $pbuFixed($item->consumption_mwh) }}</td>
                                    <td>{{ $pbuPlain($item->avg_unit_cost) }}</td>
                                    <td>{{ $pbuPlain($item->total_cost) }}</td>
                                    <td>{{ $pbuComma($item->total_prod_kgs) }}</td>
                                    <td class="pbu-right">{{ $pbuFixed($item->per_kg_cost) }}</td>
                                    <td class="pbu-small">{{ $pbuFixed($item->per_ton_cost) }}</td>
                                </tr>
                            </tbody>
                        @empty
                            <tbody><tr><td colspan="9" class="pbu-empty">No utility data.</td></tr></tbody>
                        @endforelse
                    </table>

                    <div class="pbu-gap"></div>

                    @if ($pbuBreakItems->isEmpty())
                        <div class="pbu-empty">No plant breakdown recorded for this voucher.</div>
                    @else
                        <table class="pbu-brk">
                            <thead>
                                <tr>
                                    <th style="width:25%">{{ $plantBreakdowns->first()->plant->name ?? 'Breakdown' }}</th>
                                    <th style="width:22%">From (00' hours)</th>
                                    <th style="width:24%">To (00' hours)</th>
                                    <th>Total (hours)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $pbuTypeCount = []; @endphp
                                @foreach ($pbuBreakItems as $b)
                                    @php
                                        $pbuType = $b->breakdownType->name ?? 'Breakdown';
                                        $pbuTypeCount[$pbuType] = ($pbuTypeCount[$pbuType] ?? 0) + 1;
                                    @endphp
                                    <tr>
                                        <td class="pbu-type">{{ $pbuType }} ({{ $pbuTypeCount[$pbuType] }})</td>
                                        <td>{{ $b->from ? \Carbon\Carbon::parse($b->from)->format('h:i A') : '-' }}</td>
                                        <td>{{ $b->to ? \Carbon\Carbon::parse($b->to)->format('h:i A') : '-' }}</td>
                                        <td>{{ $pbuHm($b->hours) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" style="text-align:right;padding-right:20px">Total</td>
                                    <td>{{ $pbuHm($pbuBreakItems->sum('hours')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</div>
