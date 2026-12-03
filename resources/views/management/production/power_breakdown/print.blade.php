@php
    // Number helpers to match the sheet format
    $plain = fn($v, $d = 4) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, $d, '.', ''), '0'), '.');
    $fixed = fn($v, $d = 2) => $v === null ? '' : number_format((float) $v, $d);
    $comma = fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $hm = function ($hours) {
        $mins = (int) round(((float) $hours) * 60);
        return intdiv($mins, 60) . ':' . str_pad($mins % 60, 2, '0', STR_PAD_LEFT);
    };
    $voucher = $powerBreakdown->productionVoucher;
    $breakItems = $plantBreakdowns->flatMap->items;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Power Breakdown - {{ $voucher->prod_no ?? $powerBreakdown->id }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; padding: 16px; font-family: Calibri, Arial, sans-serif; font-size: 12px; color: #000; background: #fff; }

        .pb-toolbar { margin-bottom: 12px; text-align: right; }
        .pb-toolbar button { padding: 6px 16px; border: 0; border-radius: 4px; background: #27489a; color: #fff; font-size: 13px; cursor: pointer; }

        .pb-head { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 6px; }
        .pb-head h2 { margin: 0; font-size: 16px; }
        .pb-head span { margin-left: 18px; }

        .pb-sheet { width: 100%; border-collapse: collapse; background: #d8e4bc; border: 1px solid #000; }
        .pb-sheet > tbody > tr > td { padding: 0; vertical-align: top; }
        .pb-side { width: 80px; vertical-align: middle !important; text-align: center; border-left: 1px solid #fff; }
        .pb-side span { color: #e00000; font-weight: bold; font-style: italic; text-decoration: underline; font-size: 12px; }

        .pb-grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .pb-grid td, .pb-grid th { border: 1px solid #000; padding: 4px 5px; height: 34px; }
        .pb-grid .pb-title td { height: 18px; padding: 1px; text-align: center; font-weight: normal; font-style: normal; }
        .pb-grid th { font-weight: bold; font-style: italic; text-align: center; vertical-align: middle; font-size: 11.5px; }
        .pb-grid th.pb-left { text-align: left; }
        .pb-grid .pb-vals td { font-weight: bold; font-style: italic; text-align: center; vertical-align: middle; }
        .pb-grid .pb-vals td.pb-right { text-align: right; }
        .pb-grid .pb-vals td.pb-small { text-align: right; vertical-align: bottom; font-size: 11px; }

        .pb-gap { height: 14px; }
        .pb-brk { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .pb-brk th, .pb-brk td { padding: 1px 6px; text-align: center; border-left: 1px solid #000; border-right: 1px solid #000; }
        .pb-brk thead th { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 32px; font-weight: bold; }
        .pb-brk tbody td { border-bottom: 1px solid #000; }
        .pb-brk tbody td.pb-type { text-align: right; font-weight: bold; padding-right: 20px; }
        .pb-brk tfoot td { border-top: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; }
        .pb-empty { padding: 8px; text-align: center; font-style: italic; border: 1px solid #000; }

        @media print {
            body { padding: 0; }
            .pb-toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="pb-toolbar"><button type="button" onclick="window.print()">Print</button></div>

    <div class="pb-head">
        <h2>Power Breakdown</h2>
        <div>
            <span><b>PV No:</b> {{ $voucher->prod_no ?? '-' }}</span>
            <span><b>Date:</b> {{ $powerBreakdown->date ? $powerBreakdown->date->format('d M Y') : '-' }}</span>
            <span><b>Produced Qty:</b> {{ $comma($powerBreakdown->total_produced_qty) }} kg</span>
        </div>
    </div>

    <table class="pb-sheet">
        <tbody>
            <tr>
                <td>
                    <table class="pb-grid">
                        <colgroup>
                            <col style="width:12%"><col style="width:14%"><col style="width:10.5%"><col style="width:10.5%">
                            <col style="width:9%"><col style="width:10%"><col style="width:9%"><col style="width:12.5%"><col style="width:12.5%">
                        </colgroup>
                        @forelse ($powerBreakdown->items as $item)
                            <tbody>
                                <tr class="pb-title"><td colspan="9">{{ $item->power_supply_name }}</td></tr>
                                <tr>
                                    <th>Start Units/Kwh</th>
                                    <th>End Units/Kwh</th>
                                    <th>Total Consumption/Kwh</th>
                                    <th>Total Consumption/Mwh</th>
                                    <th>Avg Unit Cost</th>
                                    <th>Total Ele + Solar Cost</th>
                                    <th>Total Prod/Kgs</th>
                                    <th>Per-Kg Cost</th>
                                    <th class="pb-left">Per-Ton Cost</th>
                                </tr>
                                <tr class="pb-vals">
                                    <td>{{ $plain($item->start_units) }}</td>
                                    <td>{{ $plain($item->end_units) }}</td>
                                    <td>{{ $plain($item->consumption_kwh, 2) }}</td>
                                    <td>{{ $fixed($item->consumption_mwh) }}</td>
                                    <td>{{ $plain($item->avg_unit_cost) }}</td>
                                    <td>{{ $plain($item->total_cost) }}</td>
                                    <td>{{ $comma($item->total_prod_kgs) }}</td>
                                    <td class="pb-right">{{ $fixed($item->per_kg_cost) }}</td>
                                    <td class="pb-small">{{ $fixed($item->per_ton_cost) }}</td>
                                </tr>
                            </tbody>
                        @empty
                            <tbody><tr><td colspan="9" class="pb-empty">No power supply data.</td></tr></tbody>
                        @endforelse
                    </table>

                    <div class="pb-gap"></div>

                    @if ($breakItems->isEmpty())
                        <div class="pb-empty">No plant breakdown recorded for this voucher.</div>
                    @else
                        <table class="pb-brk">
                            <thead>
                                <tr>
                                    <th style="width:25%">{{ $plantBreakdowns->first()->plant->name ?? 'Breakdown' }}</th>
                                    <th style="width:22%">From (00' hours)</th>
                                    <th style="width:24%">To (00' hours)</th>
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
                                        <td class="pb-type">{{ $type }} ({{ $typeCount[$type] }})</td>
                                        <td>{{ $b->from ? \Carbon\Carbon::parse($b->from)->format('h:i A') : '-' }}</td>
                                        <td>{{ $b->to ? \Carbon\Carbon::parse($b->to)->format('h:i A') : '-' }}</td>
                                        <td>{{ $hm($b->hours) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" style="text-align:right;padding-right:20px">Total</td>
                                    <td>{{ $hm($breakItems->sum('hours')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </td>
                <td class="pb-side"><span>Electric<br>Portion</span></td>
            </tr>
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
    </script>
</body>
</html>
