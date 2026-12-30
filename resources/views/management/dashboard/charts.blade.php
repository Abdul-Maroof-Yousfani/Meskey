{{-- Chart view of the dashboard: the same numbers as the count cards, drawn with Apache ECharts
     (public/management/assets/js/echarts, Apache-2.0). Each chart is a spec built below; the script at the
     bottom draws it. A bar, slice or column opens the same list as its count card. --}}
@php
    $charts = [];   // [title, subtitle, type (donut|polar|columns|hbar), series [[name, colorVar]], items [[label, [values], [urls], tone?]], unit?, wide?]
    $kpis = [];     // [title, value, note, icon, url, tone?]
    // JS for an onclick attribute: values as JSON strings, the attribute escaping is left to {{ }}
    $modalCall = fn($url, $title) => $url ? 'dcOpenList(this, ' . json_encode($url, JSON_UNESCAPED_SLASHES) . ', ' . json_encode($title, JSON_UNESCAPED_UNICODE) . ")" : null;

    if ($module === 'arrival') {
        $arr = fn($type, $extra = []) => route('dashboard.list-data') . '?' . http_build_query(array_merge([
            'type' => $type, 'from_date' => $fromDate, 'to_date' => $toDate, 'location_id' => $location_id ?? '',
        ], $extra));
        $n = fn($key) => (float) ($data[$key] ?? 0);
        $weighbridge = collect($data['weighbridge_pending_locationwise'] ?? []);
        $unloading = collect($data['unloading_pending_locationwise'] ?? []);

        $kpis = [
            ['Total Tickets', number_format($n('total_tickets')), 'In selected dates', 'ft-file-text', $arr('total_tickets')],
            ['Total Received', number_format($n('total_tickets_kgs')) . ' Kgs', 'Tickets net weight', 'ft-package', $arr('total_tickets_kgs')],
            ['Truck Out', number_format($n('truck_out')), 'Arrival slip generated', 'ft-log-out', $arr('truck_out')],
            ['Old Pending Trucks', number_format($n('old_pending_trucks')), 'Still in process', 'ft-clock', $arr('old_pending_trucks'), $n('old_pending_trucks') > 0 ? 'warning' : null],
        ];

        $charts[] = ['Ticket Status', 'Tickets in selected dates', 'donut', [['Tickets', '--dc-series-1']], [
            ['Completed', [$n('completed_tickets')], [$arr('completed_tickets')], 'good'],
            ['In Process', [$n('inprocess_tickets')], [null], 'warning'],
            ['Rejected', [$n('rejected_tickets')], [$arr('rejected_tickets')], 'critical'],
        ]];

        $charts[] = ['Needs Attention', 'Rejections and trucks waiting for a confirmation', 'polar', [['Trucks', '--dc-series-1']], [
            ['Full Rejected', [$n('rejected_tickets')], [$arr('rejected_tickets')], 'critical'],
            ['Half Rejected', [$n('half_rejected_tickets')], [$arr('half_rejected_tickets')], 'serious'],
            ['Truck at HO (Unverified)', [$n('truck_at_ho')], [$arr('truck_at_ho')], 'warning'],
            ['Bilty Return', [$n('truck_for_built_return')], [$arr('truck_for_built_return')], 'warning'],
        ]];

        $charts[] = ['Trucks Pending by Stage', 'Where trucks are waiting now, in process order', 'columns', [['Trucks', '--dc-series-1']], [
            ['Initial Sampling', [$n('initial_sampling_requested')], [$arr('initial_sampling_requested')]],
            ['Initial Re-Sampling', [$n('initial_re_sampling_requested')], [$arr('initial_re_sampling_requested')]],
            ['Inner Sampling', [$n('inner_sampling_requested')], [$arr('inner_sampling_requested')]],
            ['Inner Re-Sampling', [$n('inner_re_sampling_requested')], [$arr('inner_re_sampling_requested')]],
            ['Location Transfer', [$n('location_transfer_pending')], [$arr('location_transfer_pending')]],
            ['Freight Pending', [$n('freight_ready')], [$arr('freight_ready')]],
            ['1st Weighbridge', [(float) $weighbridge->sum('first_count')], [$arr('first_weighbridge_pending')]],
            ['Unloading', [(float) $unloading->sum('unloading_count')], [$arr('half_full_approve_pending')]],
            ['2nd Weighbridge', [(float) $weighbridge->sum('second_count')], [$arr('second_weighbridge_pending')]],
        ], null, true];

        if (count($purchasers)) {
            $charts[] = ['Purchaser Approval Pending', 'Sampling done, waiting for the purchaser', 'hbar',
                [['Initial Sampling', '--dc-series-1'], ['Inner Sampling', '--dc-series-2']],
                collect($purchasers)->map(fn($p) => [$p->name, [
                    (float) initialSamplingDonePurchaserwise($p->id, $fromDate, $toDate, $location_id ?? null),
                    (float) innerSamplingDonePurchaserwise($p->id, $fromDate, $toDate, $location_id ?? null),
                ], [
                    $arr('initial_sampling_done', ['purchaser_id' => $p->id]),
                    $arr('inner_sampling_pending_approval', ['purchaser_id' => $p->id]),
                ]])->all()];
        }

        // Locations with nothing waiting only add empty rows: leave them out and say how many
        // "Shikarpur Location" -> "Shikarpur": the word only takes room on the chart
        $place = fn($name) => trim(preg_replace('/\s*location\s*$/i', '', (string) $name)) ?: $name;
        $hiddenNote = fn($count) => $count ? ' (' . $count . ' location' . ($count > 1 ? 's' : '') . ' with none hidden)' : '';

        if ($unloading->isNotEmpty()) {
            $busy = $unloading->filter(fn($l) => ($l->unloading_count ?? 0) > 0);
            $charts[] = ['Unloading by Warehouse', 'Trucks waiting for half / full approval' . $hiddenNote($unloading->count() - $busy->count()), 'hbar', [['Trucks', '--dc-series-1']],
                $busy->map(fn($l) => [$place($l->location_name), [(float) $l->unloading_count], [
                    $arr('half_full_approve_pending', ['arrival_location_id' => $l->location_id]),
                ]])->sortByDesc(fn($i) => $i[1][0])->values()->all()];
        }

        if ($weighbridge->isNotEmpty()) {
            $busy = $weighbridge->filter(fn($l) => ($l->first_count ?? 0) + ($l->second_count ?? 0) > 0);
            $charts[] = ['Weighbridge Queue by Location', 'Trucks waiting to be weighed' . $hiddenNote($weighbridge->count() - $busy->count()), 'columns',
                [['1st Weighing', '--dc-series-1'], ['2nd Weighing', '--dc-series-2']],
                $busy->map(fn($l) => [$place($l->location_name), [(float) ($l->first_count ?? 0), (float) ($l->second_count ?? 0)], [
                    $arr('first_weighbridge_pending', ['arrival_location_id' => $l->location_id]),
                    $arr('second_weighbridge_pending', ['arrival_location_id' => $l->location_id]),
                ]])->values()->all(), null, true];
        }
    } elseif (in_array($module, ['sales', 'sales_trucks'])) {
        $listParams = http_build_query(array_filter([
            'from_date' => $fromDate, 'to_date' => $toDate, 'location_id' => $location_id ?? null,
        ]));
        $boxes = collect($salesBoxes)->collapse();
        $url = fn($type) => route('dashboard.sales.list-data') . '?type=' . $type . ($listParams ? '&' . $listParams : '');
        $v = fn($type) => (float) ($data[$type] ?? 0);
        $item = fn($type, $tone = null) => [$boxes[$type]['title'] ?? $type, [$v($type)], [$url($type)], $tone];
        $has = fn($type) => $boxes->has($type);

        if (!empty($salesBoxes['overview'])) {
            $kpis = [
                ['Dispatched Weight', number_format($v('dispatched_kgs') / 1000, 2) . ' MT', 'Net weight of dispatched trucks', 'ft-package', $url('dispatched_kgs')],
                ['Trucks Dispatched', number_format($v('trucks_dispatched')), '2nd weighing done', 'ft-truck', $url('trucks_dispatched')],
                ['Sale Orders', number_format($v('sale_orders')), 'Created in selected dates', 'ft-file-text', $url('sale_orders')],
                ['Sales Invoices', number_format($v('sales_invoices')), 'Created in selected dates', 'ft-file-plus', $url('sales_invoices')],
            ];
            $charts[] = ['Documents Created', 'Selected dates, from order to invoice', 'columns', [['Count', '--dc-series-1']],
                collect(['sale_orders', 'delivery_orders', 'trucks_dispatched', 'delivery_challans', 'sales_invoices'])
                    ->filter($has)->map(fn($t) => $item($t))->values()->all()];
        }

        if (!empty($salesBoxes['approval'])) {
            $charts[] = ['Approvals Pending', 'Waiting for approval now, most first', 'hbar', [['Pending', '--dc-series-1']],
                collect($salesBoxes['approval'])->keys()
                    ->map(fn($t) => $item($t, $t === 'sales_qc_rejection_pending' && $v($t) > 0 ? 'critical' : null))
                    ->sortByDesc(fn($i) => $i[1][0])->values()->all()];
        }

        if (!empty($salesBoxes['trucks'])) {
            $truckStages = collect(['truck_first_weighbridge', 'truck_sales_qc', 'truck_loading', 'truck_dispatch_qc', 'truck_second_weighbridge'])->filter($has);
            $inProcess = $truckStages->sum(fn($t) => $v($t));
            $kpis = [
                ['Trucks In Process', number_format($inProcess), 'Between 1st and 2nd weighing', 'ft-truck', null],
                ['Loading Program Pending', number_format($v('loading_program_pending')), 'Approved DOs', 'ft-list', $url('loading_program_pending')],
                ['Delivery Challan Pending', number_format($v('dc_pending')), 'Weighed trucks', 'ft-file', $url('dc_pending'), $v('dc_pending') > 0 ? 'warning' : null],
                ['Sales Invoice Pending', number_format($v('invoice_pending')), 'Approved DCs', 'ft-file-plus', $url('invoice_pending'), $v('invoice_pending') > 0 ? 'warning' : null],
            ];
            $charts[] = ['Trucks by Stage', 'Where trucks are now, in process order', 'columns', [['Trucks', '--dc-series-1']],
                $truckStages->map(fn($t) => $item($t))->values()->all()];
            $charts[] = ['Paperwork Pending', 'Documents still to be made', 'polar', [['Pending', '--dc-series-1']],
                collect(['loading_program_pending', 'dc_pending', 'invoice_pending'])->filter($has)->map(fn($t) => $item($t))->values()->all()];
        }
    }

    // Spec the script reads
    $specs = collect($charts)->map(fn($c) => [
        'title' => $c[0],
        'type' => $c[2],
        'series' => collect($c[3])->map(fn($s) => ['name' => $s[0], 'color' => $s[1]])->all(),
        'items' => collect($c[4])->map(fn($i) => ['label' => $i[0], 'values' => $i[1], 'urls' => $i[2], 'tone' => $i[3] ?? null])->all(),
    ])->all();
@endphp

<div class="col-12 dc-root dash-charts">
    @if ($kpis)
        @php $accents = ['blue', 'aqua', 'violet', 'orange']; @endphp
        <div class="dc-kpis">
            @foreach ($kpis as $k => $kpi)
                @php [$title, $value, $note, $icon, $kpiUrl] = $kpi; $tone = $kpi[5] ?? null; @endphp
                <div class="dc-kpi dc-accent-{{ $tone ?: $accents[$k % 4] }} {{ $kpiUrl ? '' : 'dc-static' }}"
                    @if ($kpiUrl) role="button" tabindex="0" onclick="{{ $modalCall($kpiUrl, $title) }}" @endif>
                    <div class="dc-kpi-top">
                        <span class="dc-kpi-icon"><i class="{{ $icon }}"></i></span>
                        <span class="dc-kpi-title">{{ $title }}</span>
                    </div>
                    <div class="dc-kpi-value">{{ $value }}</div>
                    <div class="dc-kpi-note">
                        @if ($tone)
                            <i class="ft-alert-circle dc-kpi-flag"></i>
                        @endif
                        {{ $note }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if (empty($specs))
        <div class="dc-card dc-empty">No charts for this dashboard.</div>
    @else
        <div class="dc-grid">
            @foreach ($charts as $i => $c)
                @php $spec = $specs[$i]; @endphp
                <section class="dc-card {{ !empty($c[6]) ? 'dc-wide' : '' }}" aria-label="{{ $c[0] }}">
                    <header class="dc-card-head">
                        <h6 class="dc-title">{{ $c[0] }}</h6>
                        <div class="dc-subtitle">{{ $c[1] }}</div>
                    </header>

                    <div class="dc-chart dc-chart-{{ $spec['type'] }}" data-chart='@json($spec)' role="img"
                        aria-label="{{ $c[0] }}: {{ collect($spec['items'])->map(fn($r) => $r['label'] . ' ' . implode(' / ', array_map('number_format', $r['values'])))->implode(', ') }}"></div>

                    @php
                        $multi = count($spec['series']) > 1;
                        $totals = collect($spec['series'])->keys()->map(fn($k) => collect($spec['items'])->sum(fn($r) => $r['values'][$k] ?? 0))->all();
                        $grand = array_sum($totals);
                        // Same colour as the chart: status tone, else the series colour
                        $swatch = fn($row, $k = 0) => !$multi && $row['tone'] ? 'var(--dc-' . $row['tone'] . ')' : 'var(' . $spec['series'][$k]['color'] . ')';
                        $rowTitle = fn($row, $k) => $c[0] . ' - ' . $row['label'] . ($multi ? ' (' . $spec['series'][$k]['name'] . ')' : '');
                    @endphp
                    <details class="dc-table-view">
                        <summary><i class="ft-list"></i><span class="dc-show">Show table</span><span class="dc-hide">Hide table</span><i class="ft-chevron-down dc-chev"></i></summary>

                        {{-- Desktop: table --}}
                        <div class="dc-tbl-wrap">
                            <table class="dc-tbl">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        @foreach ($spec['series'] as $s)
                                            <th class="dc-num">
                                                @if ($multi)<i class="dc-dot" style="background: var({{ $s['color'] }})"></i>@endif{{ $s['name'] }}
                                            </th>
                                        @endforeach
                                        @unless ($multi)
                                            <th class="dc-share-col">Share</th>
                                        @endunless
                                        <th class="dc-act-col"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($spec['items'] as $row)
                                        @php $first = collect($row['urls'])->filter()->keys()->first(); @endphp
                                        <tr>
                                            <td class="dc-name">
                                                @unless ($multi)<i class="dc-dot" style="background: {{ $swatch($row) }}"></i>@endunless{{ $row['label'] }}
                                            </td>
                                            @foreach ($row['values'] as $k => $value)
                                                <td class="dc-num">
                                                    @if ($multi && !empty($row['urls'][$k]) && $value > 0)
                                                        <a href="javascript:void(0)" class="dc-num-link" title="Open list"
                                                            onclick="{{ $modalCall($row['urls'][$k], $rowTitle($row, $k)) }}">{{ number_format($value) }}</a>
                                                    @else
                                                        {{ number_format($value) }}
                                                    @endif
                                                </td>
                                            @endforeach
                                            @unless ($multi)
                                                @php $pct = $grand > 0 ? round($row['values'][0] / $grand * 100) : 0; @endphp
                                                <td class="dc-share-col">
                                                    <div class="dc-share">
                                                        <span class="dc-share-track"><span class="dc-share-fill" style="width: {{ $pct }}%; background: {{ $swatch($row) }}"></span></span>
                                                        <span class="dc-share-pct">{{ $pct }}%</span>
                                                    </div>
                                                </td>
                                            @endunless
                                            <td class="dc-act-col">
                                                @if ($first !== null && !$multi)
                                                    <button type="button" class="dc-view" onclick="{{ $modalCall($row['urls'][$first], $rowTitle($row, $first)) }}">
                                                        <i class="ft-eye"></i> View
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ count($spec['series']) + 3 }}" class="dc-none">Nothing waiting right now.</td></tr>
                                    @endforelse
                                </tbody>
                                @if (count($spec['items']) > 1)
                                    <tfoot>
                                        <tr>
                                            <td>Total</td>
                                            @foreach ($totals as $t)
                                                <td class="dc-num">{{ number_format($t) }}</td>
                                            @endforeach
                                            @unless ($multi)
                                                <td class="dc-share-col"><span class="dc-share-pct">100%</span></td>
                                            @endunless
                                            <td class="dc-act-col"></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>

                        {{-- Mobile: the same tkc cards as the box list (mobile-ui.css section 6) --}}
                        <div class="tkc-list dc-tkc-list">
                            @forelse ($spec['items'] as $row)
                                @php $first = collect($row['urls'])->filter()->keys()->first(); @endphp
                                <div class="tkc dc-tkc">
                                    <div class="tkc-main" @if ($first !== null && !$multi) role="button" tabindex="0" onclick="{{ $modalCall($row['urls'][$first], $rowTitle($row, $first)) }}" @endif>
                                        <div class="tkc-top">
                                            <div class="tkc-no dc-tkc-name">
                                                @unless ($multi)<i class="dc-dot" style="background: {{ $swatch($row) }}"></i>@endunless{{ $row['label'] }}
                                            </div>
                                            <span class="dc-tkc-total">{{ number_format(array_sum($row['values'])) }}</span>
                                        </div>
                                        <div class="tkc-grid">
                                            @if ($multi)
                                                @foreach ($row['values'] as $k => $value)
                                                    <div @if (!empty($row['urls'][$k]) && $value > 0) class="dc-tkc-cell" role="button" tabindex="0" onclick="{{ $modalCall($row['urls'][$k], $rowTitle($row, $k)) }}" @endif>
                                                        <span class="tkc-label"><i class="dc-dot" style="background: var({{ $spec['series'][$k]['color'] }})"></i>{{ $spec['series'][$k]['name'] }}</span>
                                                        <span class="tkc-val">{{ number_format($value) }}</span>
                                                    </div>
                                                @endforeach
                                            @else
                                                @php $pct = $grand > 0 ? round($row['values'][0] / $grand * 100) : 0; @endphp
                                                <div>
                                                    <span class="tkc-label">Share</span>
                                                    <span class="tkc-val">{{ $pct }}% of {{ number_format($grand) }}</span>
                                                </div>
                                                <div>
                                                    <span class="tkc-label">List</span>
                                                    <span class="tkc-val">{!! $first !== null ? '<span class="dc-tkc-open">Tap to view <i class="ft-chevron-right"></i></span>' : '—' !!}</span>
                                                </div>
                                            @endif
                                        </div>
                                        @unless ($multi)
                                            <div class="dc-share-track dc-tkc-bar"><span class="dc-share-fill" style="width: {{ $pct }}%; background: {{ $swatch($row) }}"></span></div>
                                        @endunless
                                    </div>
                                </div>
                            @empty
                                <div class="tkc-empty"><i class="ft-inbox"></i> Nothing waiting right now.</div>
                            @endforelse
                        </div>
                    </details>
                </section>
            @endforeach
        </div>
    @endif
</div>

<style>
    .dc-root {
        color-scheme: light;
        --dc-surface: #ffffff;
        --dc-text: #1f2937;
        --dc-text-2: #6b7280;
        --dc-grid: #eef0f4;
        --dc-axis: #d5d9e0;
        --dc-track: #f1f4f9;
        --dc-border: #e8ebf1;
        --dc-accent: #26499b;
        --dc-series-1: #257de0;
        --dc-series-1-soft: #84b9f3;
        --dc-series-2: #f47230;
        --dc-series-2-soft: #f9a77d;
        --dc-good: #0aac23;
        --dc-warning: #fbb315;
        --dc-serious: #f18a59;
        --dc-critical: #dc3c3d;
        --dc-shadow: 0 1px 2px rgba(16, 24, 40, .04), 0 4px 16px rgba(16, 24, 40, .06);
    }
    body.layout-dark .dc-root {
        color-scheme: dark;
        --dc-surface: #2d2d2d;
        --dc-text: #efefef;
        --dc-text-2: #a3a3a3;
        --dc-grid: #3a3a3a;
        --dc-axis: #4a4a4a;
        --dc-track: #383838;
        --dc-border: #3f3f3f;
        --dc-accent: #9db4f0;
        --dc-series-1: #338ced;
        --dc-series-1-soft: #1b64be;
        --dc-series-2: #e76624;
        --dc-series-2-soft: #a8481a;
        --dc-shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 4px 16px rgba(0, 0, 0, .25);
    }

    /* ---- KPI tiles ---- */
    .dc-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .dc-kpi { --tone: var(--dc-series-1); position: relative; overflow: hidden; background: var(--dc-surface); border: 1px solid var(--dc-border);
        border-radius: 14px; padding: 16px 18px 14px; box-shadow: var(--dc-shadow); cursor: pointer; transition: transform .2s ease, box-shadow .2s ease; }
    .dc-kpi::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, var(--tone), transparent); }
    .dc-kpi::after { content: ''; position: absolute; right: -36px; top: -36px; width: 110px; height: 110px; border-radius: 50%;
        background: radial-gradient(circle, color-mix(in srgb, var(--tone) 16%, transparent), transparent 70%); pointer-events: none; }
    .dc-kpi:hover { transform: translateY(-3px); box-shadow: 0 10px 28px rgba(16, 24, 40, .12); }
    .dc-kpi:focus-visible { outline: 2px solid var(--dc-accent); outline-offset: 2px; }
    .dc-kpi.dc-static { cursor: default; }
    .dc-kpi.dc-static:hover { transform: none; box-shadow: var(--dc-shadow); }
    .dc-accent-blue { --tone: #257de0; }
    .dc-accent-aqua { --tone: #00b894; }
    .dc-accent-violet { --tone: #6a4ce2; }
    .dc-accent-orange { --tone: #f47230; }
    .dc-accent-warning { --tone: #f2a600; }
    .dc-accent-critical { --tone: #dc3c3d; }
    .dc-kpi-top { display: flex; align-items: center; gap: 10px; }
    .dc-kpi-icon { flex: 0 0 auto; width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;
        font-size: 16px; color: var(--tone); background: color-mix(in srgb, var(--tone) 13%, transparent); }
    .dc-kpi-title { font-size: 12px; font-weight: 600; letter-spacing: .3px; text-transform: uppercase; color: var(--dc-text-2); line-height: 1.25; }
    .dc-kpi-value { font-size: 1.85rem; font-weight: 700; letter-spacing: -.5px; line-height: 1.1; color: var(--dc-text); margin: 12px 0 4px; word-break: break-word; }
    .dc-kpi-note { font-size: 12px; color: var(--dc-text-2); }
    .dc-kpi-flag { color: var(--tone); margin-right: 2px; }

    /* ---- Chart cards ---- */
    .dc-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
    .dc-card { background: var(--dc-surface); border: 1px solid var(--dc-border); border-radius: 14px; padding: 18px 20px 14px;
        box-shadow: var(--dc-shadow); min-width: 0; display: flex; flex-direction: column; }
    .dc-wide { grid-column: 1 / -1; }
    .dc-empty { color: var(--dc-text-2); text-align: center; padding: 28px; }
    .dc-card-head { margin-bottom: 4px; }
    .dc-title { margin: 0; font-size: 15px; font-weight: 700; color: var(--dc-text); }
    .dc-subtitle { font-size: 12px; color: var(--dc-text-2); margin-top: 3px; }
    .dc-chart { position: relative; width: 100%; height: 300px; flex: 0 0 auto; }
    .dc-chart-columns { height: 330px; }
    /* ---- Table view ---- */
    .dc-table-view { margin-top: 8px; }
    .dc-table-view summary { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border: 1px solid var(--dc-border); border-radius: 999px;
        font-size: 12px; font-weight: 600; color: var(--dc-text-2); cursor: pointer; list-style: none; user-select: none; transition: color .15s, border-color .15s, background .15s; }
    .dc-table-view summary::-webkit-details-marker { display: none; }
    .dc-table-view summary:hover { color: var(--dc-accent); border-color: color-mix(in srgb, var(--dc-accent) 40%, transparent); }
    .dc-table-view summary:focus { outline: none; }
    .dc-table-view summary:focus-visible { outline: 2px solid var(--dc-accent); outline-offset: 2px; }
    .dc-table-view .dc-hide, .dc-table-view[open] .dc-show { display: none; }
    .dc-table-view[open] .dc-hide { display: inline; }
    .dc-table-view[open] summary { color: var(--dc-accent); background: color-mix(in srgb, var(--dc-accent) 8%, transparent); border-color: transparent; }
    .dc-chev { transition: transform .2s ease; }
    .dc-table-view[open] .dc-chev { transform: rotate(180deg); }

    .dc-tbl-wrap { margin-top: 10px; border: 1px solid var(--dc-border); border-radius: 12px; overflow: hidden; overflow-x: auto; }
    .dc-tbl { width: 100%; border-collapse: collapse; font-size: 13px; color: var(--dc-text); }
    .dc-tbl th { padding: 10px 14px; background: var(--dc-track); font-size: 11px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase;
        color: var(--dc-text-2); white-space: nowrap; text-align: left; }
    .dc-tbl td { padding: 10px 14px; border-top: 1px solid var(--dc-border); vertical-align: middle; }
    .dc-tbl tbody tr { transition: background .12s; }
    .dc-tbl tbody tr:hover { background: color-mix(in srgb, var(--dc-accent) 5%, transparent); }
    .dc-tbl tfoot td { font-weight: 700; background: var(--dc-track); }
    .dc-tbl .dc-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .dc-tbl td.dc-num { font-weight: 600; }
    .dc-tbl .dc-name { font-weight: 500; }
    .dc-tbl .dc-none { text-align: center; color: var(--dc-text-2); padding: 18px; }
    .dc-dot { display: inline-block; width: 9px; height: 9px; border-radius: 3px; margin-right: 8px; vertical-align: 0; flex: 0 0 auto; }
    .dc-share-col { width: 34%; min-width: 150px; }
    .dc-act-col { width: 1%; text-align: right; white-space: nowrap; }
    .dc-share { display: flex; align-items: center; gap: 10px; }
    .dc-share-track { position: relative; flex: 1; height: 6px; border-radius: 999px; background: var(--dc-track); overflow: hidden; }
    .dc-tbl tbody .dc-share-track { background: color-mix(in srgb, var(--dc-text-2) 14%, transparent); }
    .dc-share-fill { position: absolute; inset: 0 auto 0 0; border-radius: 999px; }
    .dc-share-pct { min-width: 36px; text-align: right; font-size: 12px; font-weight: 600; color: var(--dc-text-2); font-variant-numeric: tabular-nums; }
    .dc-view { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border: 1px solid var(--dc-border); border-radius: 8px;
        background: transparent; color: var(--dc-accent); font-size: 12px; font-weight: 600; cursor: pointer; transition: background .15s, border-color .15s; }
    .dc-view:hover { background: color-mix(in srgb, var(--dc-accent) 8%, transparent); border-color: transparent; }
    .dc-num-link { color: var(--dc-accent); font-weight: 700; text-decoration: none; border-bottom: 1px dashed currentColor; }
    .dc-num-link:hover { text-decoration: none; color: var(--dc-accent); opacity: .8; }

    /* Mobile cards: tkc styling comes from mobile-ui.css; only what charts add is here */
    .dc-tkc-list { margin-top: 10px; }
    .dc-tkc .tkc-main { cursor: default; }
    .dc-tkc .tkc-main[role="button"] { cursor: pointer; }
    .dc-tkc-name { display: flex; align-items: center; min-width: 0; }
    .dc-tkc-total { font-size: 18px; font-weight: 700; color: var(--dc-text); font-variant-numeric: tabular-nums; }
    .dc-tkc-cell { cursor: pointer; border-radius: 8px; }
    .dc-tkc-cell:active { background: rgba(39, 72, 154, .05); }
    .dc-tkc-open { color: var(--dc-accent); font-weight: 600; }
    .dc-tkc-bar { margin-top: 12px; flex: none; }
    body.layout-dark .dc-root .tkc { background: var(--dc-surface); border-color: var(--dc-border); }
    body.layout-dark .dc-root .tkc-val, body.layout-dark .dc-root .tkc-no { color: var(--dc-text); }

    @media (max-width: 767.98px) {
        .dc-tbl-wrap { display: none; }
        .dc-tkc-list .tkc:last-child { margin-bottom: 0; }
    }

    @media (max-width: 1199.98px) {
        .dc-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 991.98px) {
        .dc-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 767.98px) {
        .dc-kpis { gap: 10px; }
        .dc-kpi { padding: 12px 14px; }
        .dc-kpi-value { font-size: 1.35rem; margin-top: 10px; }
        .dc-kpi-icon { width: 30px; height: 30px; font-size: 14px; }
        .dc-card { padding: 14px 14px 10px; }
        .dc-chart-columns { height: 300px; }
    }
    /* ---- While the chart library downloads, or if it fails ---- */
    .dc-lib-loading .dc-chart::after, .dc-lib-failed .dc-chart::after { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
        font-size: 12px; color: var(--dc-text-2); }
    .dc-lib-loading .dc-chart::after { content: "Loading chart…"; animation: dc-pulse 1.2s ease-in-out infinite alternate; }
    .dc-lib-failed .dc-chart::after { content: "Chart could not load. Switch to Counts and back, or refresh."; }
    @keyframes dc-pulse { from { opacity: .45; } }
    /* ---- Loader while a list opens ---- */
    .dc-busy { position: relative; pointer-events: none; }
    .dc-loader { position: absolute; inset: 0; z-index: 5; border-radius: inherit; display: flex; align-items: center; justify-content: center;
        gap: 10px; font-size: 12px; font-weight: 600; color: var(--dc-text-2);
        background: color-mix(in srgb, var(--dc-surface) 78%, transparent); backdrop-filter: blur(1.5px); animation: dc-fade .15s ease-out; }
    .dc-loader i { width: 28px; height: 28px; border-radius: 50%; border: 3px solid var(--dc-border); border-top-color: var(--dc-series-1);
        animation: dc-spin .7s linear infinite; }
    .dc-kpi .dc-loader i, .dc-tkc .dc-loader i { width: 22px; height: 22px; }
    @keyframes dc-spin { to { transform: rotate(360deg); } }
    @keyframes dc-fade { from { opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .dc-loader i { animation-duration: 2s; } }
</style>

<script>
    // Open a dashboard list in the side drawer, with a loader on the card until the list arrives.
    // openModal() writes a spinner into its button and later resets that button's HTML; on a chart
    // box this swapped the live chart for a frozen copy, so it gets a throwaway element instead.
    window.dcOpenList = function(el, url, title) {
        const target = el.closest('.dc-kpi, .dc-tkc, .dc-card') || el;
        if (target.classList.contains('dc-busy')) return;
        target.classList.add('dc-busy');
        target.setAttribute('aria-busy', 'true');
        const loader = document.createElement('span');
        loader.className = 'dc-loader';
        loader.setAttribute('role', 'status');
        loader.innerHTML = '<i aria-hidden="true"></i>' + (target.classList.contains('dc-card') ? 'Loading list…' : '');
        target.appendChild(loader);
        const done = () => {
            loader.remove();
            target.classList.remove('dc-busy');
            target.removeAttribute('aria-busy');
            $(document).off('ajaxComplete', onComplete);
            clearTimeout(timer);
        };
        const onComplete = (e, xhr, settings) => { if (settings && settings.url === url) done(); };
        const timer = setTimeout(done, 30000);
        $(document).on('ajaxComplete', onComplete);
        openModal(document.createElement('span'), url, title, true, '85%');
    };

    $(function() {
        const root = document.querySelector('.dc-root');
        if (!root) return;

        // ECharts is about 1 MB: fetch it only when the chart view is shown, so the count view
        // (and the rest of the page) never waits for it
        const libSrc = @json(versioned_asset('management/assets/js/echarts/6.1.0/echarts.min.js'));
        let libState = 'idle';
        function boot() {
            if (libState !== 'idle') return;
            if (window.echarts) { libState = 'ready'; init(); return; }
            libState = 'loading';
            root.classList.remove('dc-lib-failed');
            root.classList.add('dc-lib-loading');
            const s = document.createElement('script');
            s.src = libSrc;
            s.async = true;
            s.onload = () => { libState = 'ready'; root.classList.remove('dc-lib-loading'); init(); };
            s.onerror = () => { libState = 'idle'; s.remove(); root.classList.remove('dc-lib-loading'); root.classList.add('dc-lib-failed'); };
            document.head.appendChild(s);
        }
        // The Counts / Charts switch calls this; init() replaces it with the redraw
        window.dashboardChartsDraw = boot;
        // Start the download as soon as the pointer heads for the Charts button
        const chartsBtn = document.querySelector('.dash-view-btn[data-view="charts"]');
        if (chartsBtn) ['pointerenter', 'focus'].forEach(ev => chartsBtn.addEventListener(ev, boot, { once: true }));
        if ((document.getElementById('dashboardViews') || {}).getAttribute?.('data-dash-view') === 'charts') boot();

        function init() {

            const fmt = (v) => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
            const charts = new Map();

            function palette() {
                const style = getComputedStyle(root);
                const css = (n) => style.getPropertyValue(n).trim();
                return {
                    surface: css('--dc-surface'), text: css('--dc-text'), text2: css('--dc-text-2'), grid: css('--dc-grid'),
                    axis: css('--dc-axis'), track: css('--dc-track'), border: css('--dc-border'),
                    series: [[css('--dc-series-1'), css('--dc-series-1-soft')], [css('--dc-series-2'), css('--dc-series-2-soft')]],
                    tone: (t) => css('--dc-' + t),
                };
            }

            // Soft top-to-bottom (or left-to-right) gradient from the strong to the soft step of one hue
            const gradient = (from, to, horizontal) => new echarts.graphic.LinearGradient(0, 0, horizontal ? 1 : 0, horizontal ? 0 : 1,
                [{ offset: 0, color: horizontal ? to : from }, { offset: 1, color: horizontal ? from : to }]);

            function colorOf(cfg, item, k, p, horizontal) {
                if (item.tone && cfg.series.length === 1) return p.tone(item.tone);
                const [strong, soft] = p.series[k] || p.series[0];
                return gradient(strong, soft, horizontal);
            }

            function tooltip(p, trigger) {
                return {
                    trigger,
                    confine: true,
                    backgroundColor: p.surface,
                    borderColor: p.border,
                    borderWidth: 1,
                    padding: [8, 12],
                    textStyle: { color: p.text, fontSize: 12 },
                    extraCssText: 'border-radius:10px;box-shadow:0 8px 24px rgba(16,24,40,.16);',
                    axisPointer: { type: 'shadow', shadowStyle: { color: p.grid, opacity: .55 } },
                };
            }

            function legend(cfg, p, top) {
                return cfg.series.length > 1 ? {
                    top: top || 0, right: 6, icon: 'roundRect', itemWidth: 12, itemHeight: 12, itemGap: 16,
                    textStyle: { color: p.text2, fontSize: 12 },
                } : undefined;
            }

            const base = (p) => ({
                backgroundColor: 'transparent',
                textStyle: { fontFamily: 'inherit' },
                animationDuration: 900,
                animationEasing: 'cubicOut',
                animationDurationUpdate: 500,
            });

            function donut(cfg, p, w, h) {
                const narrow = w < 460;
                const total = cfg.items.reduce((s, i) => s + i.values[0], 0);
                const center = narrow ? ['50%', '42%'] : ['34%', '52%'];
                const cx = w * parseFloat(center[0]) / 100, cy = h * parseFloat(center[1]) / 100;
                return {
                    ...base(p),
                    tooltip: { ...tooltip(p, 'item'), formatter: (x) => `${x.marker} ${x.name}<br><b>${fmt(x.value)}</b> &nbsp;(${x.percent}%)` },
                    graphic: [
                        { type: 'text', x: cx, y: cy - 10, silent: true, style: { text: fmt(total), fill: p.text, fontSize: 26, fontWeight: 700, align: 'center', verticalAlign: 'middle' } },
                        { type: 'text', x: cx, y: cy + 16, silent: true, style: { text: cfg.series[0].name, fill: p.text2, fontSize: 12, align: 'center', verticalAlign: 'middle' } },
                    ],
                    legend: {
                        orient: narrow ? 'horizontal' : 'vertical', ...(narrow ? { bottom: 0, left: 'center' } : { right: '4%', top: 'middle' }),
                        icon: 'circle', itemWidth: 10, itemHeight: 10, itemGap: narrow ? 14 : 18,
                        formatter: (name) => {
                            const it = cfg.items.find(i => i.label === name);
                            const v = it ? it.values[0] : 0;
                            const pct = total ? Math.round(v / total * 100) : 0;
                            // Narrow: one short line per item, spaces keep the parts apart
                            return narrow ? `{n|${name}} {v|${fmt(v)}} {p|(${pct}%)}` : `{n|${name}}{v|${fmt(v)}}{p|${pct}%}`;
                        },
                        textStyle: { rich: {
                            n: { color: p.text2, fontSize: 12, width: narrow ? undefined : 90, padding: [0, 6, 0, 0] },
                            v: { color: p.text, fontSize: 13, fontWeight: 700, width: narrow ? undefined : 52, align: narrow ? 'left' : 'right', padding: [0, 4, 0, narrow ? 0 : 4] },
                            p: { color: p.text2, fontSize: 11 },
                        } },
                    },
                    series: [{
                        type: 'pie', radius: ['58%', '80%'], center, padAngle: 2, minAngle: 3, avoidLabelOverlap: true,
                        itemStyle: { borderRadius: 8, borderColor: p.surface, borderWidth: 2 },
                        label: { show: false },
                        emphasis: { scaleSize: 6, itemStyle: { shadowBlur: 16, shadowColor: 'rgba(0,0,0,.18)' } },
                        animationType: 'scale', animationEasing: 'cubicOut',
                        data: cfg.items.map(i => ({ name: i.label, value: i.values[0], itemStyle: { color: i.tone ? p.tone(i.tone) : p.series[0][0] } })),
                    }],
                };
            }

            // Radial bars: one ring per item over a 270° track, names in the open quarter
            function polar(cfg, p, w, h) {
                const max = Math.max(1, ...cfg.items.map(i => i.values[0]));
                const trackMax = max * 1.15;
                return {
                    ...base(p),
                    tooltip: { ...tooltip(p, 'item'), formatter: (x) => x.seriesIndex === 0 ? '' : `${x.marker} ${x.name}<br><b>${fmt(x.value)}</b>` },
                    polar: { radius: ['22%', '86%'], center: ['50%', '54%'] },
                    angleAxis: { max: trackMax / 0.75, startAngle: 90, show: false },
                    radiusAxis: {
                        type: 'category', data: cfg.items.map(i => i.label), inverse: true, z: 10,
                        axisLine: { show: false }, axisTick: { show: false },
                        axisLabel: {
                            interval: 0, align: 'right', margin: 8,
                            formatter: (name, idx) => {
                                const room = Math.floor((w / 2 - 50) / 6.5);
                                const n = name.length > room ? name.slice(0, Math.max(4, room - 1)).trimEnd() + '…' : name;
                                return `{n|${n}}  {v|${fmt(cfg.items[idx].values[0])}}`;
                            },
                            rich: { n: { color: p.text2, fontSize: 12 }, v: { color: p.text, fontWeight: 700, fontSize: 12 } },
                        },
                    },
                    series: [
                        { type: 'bar', coordinateSystem: 'polar', silent: true, barWidth: '62%', roundCap: true, z: 1, animation: false,
                            itemStyle: { color: p.track }, data: cfg.items.map(() => trackMax), tooltip: { show: false } },
                        { type: 'bar', coordinateSystem: 'polar', barWidth: '62%', barGap: '-100%', roundCap: true, z: 2,
                            name: cfg.series[0].name, animationDelay: (i) => i * 90,
                            emphasis: { focus: 'self', itemStyle: { shadowBlur: 12, shadowColor: 'rgba(0,0,0,.18)' } },
                            data: cfg.items.map((i) => ({ value: i.values[0], name: i.label,
                                itemStyle: { color: i.tone ? p.tone(i.tone) : p.series[0][0] } })) },
                    ],
                };
            }

            function columns(cfg, p, w) {
                const n = cfg.items.length;
                const multi = cfg.series.length > 1;
                const band = (w - 60) / Math.max(1, n);
                const rotate = band < 74 ? 35 : 0;
                return {
                    ...base(p),
                    tooltip: { ...tooltip(p, 'axis'), formatter: (xs) => `<div style="color:${p.text2};margin-bottom:4px">${xs[0].name}</div>` +
                        xs.map(x => `${x.marker} <b>${fmt(x.value)}</b> &nbsp;${x.seriesName}`).join('<br>') },
                    legend: legend(cfg, p),
                    grid: { left: 4, right: 8, top: multi ? 40 : 26, bottom: 4, containLabel: true },
                    xAxis: {
                        type: 'category', data: cfg.items.map(i => i.label),
                        axisLine: { lineStyle: { color: p.axis } }, axisTick: { show: false },
                        axisLabel: { color: p.text2, fontSize: 12, interval: 0, rotate, hideOverlap: false,
                            width: rotate ? 110 : Math.max(50, band - 8), overflow: 'break', lineHeight: 15 },
                    },
                    yAxis: {
                        type: 'value', minInterval: 1, splitNumber: 4,
                        axisLabel: { color: p.text2, fontSize: 11 },
                        splitLine: { lineStyle: { color: p.grid, type: [4, 4] } },
                    },
                    series: cfg.series.map((s, k) => ({
                        type: 'bar', name: s.name, barMaxWidth: multi ? 26 : 44, barGap: '25%',
                        showBackground: !multi, backgroundStyle: { color: p.track, borderRadius: [10, 10, 0, 0] },
                        itemStyle: { borderRadius: [10, 10, 0, 0], color: p.series[k][0] },
                        label: { show: true, position: 'top', distance: 6, color: p.text, fontSize: 12, fontWeight: 700,
                            formatter: (x) => (multi && !x.value) ? '' : fmt(x.value) },
                        emphasis: { focus: multi ? 'series' : 'none', itemStyle: { shadowBlur: 14, shadowColor: 'rgba(37,125,224,.35)' } },
                        animationDelay: (i) => i * 70 + k * 120,
                        data: cfg.items.map(i => ({ value: i.values[k], itemStyle: { color: colorOf(cfg, i, k, p, false) } })),
                    })),
                };
            }

            function hbars(cfg, p, w) {
                const multi = cfg.series.length > 1;
                return {
                    ...base(p),
                    tooltip: { ...tooltip(p, 'axis'), formatter: (xs) => `<div style="color:${p.text2};margin-bottom:4px">${xs[0].name}</div>` +
                        xs.map(x => `${x.marker} <b>${fmt(x.value)}</b> &nbsp;${x.seriesName}`).join('<br>') },
                    legend: legend(cfg, p),
                    grid: { left: 4, right: 46, top: multi ? 36 : 6, bottom: 4, containLabel: true },
                    xAxis: { type: 'value', show: false, max: (v) => Math.max(1, v.max) },
                    yAxis: {
                        type: 'category', inverse: true, data: cfg.items.map(i => i.label),
                        axisLine: { show: false }, axisTick: { show: false },
                        axisLabel: { color: p.text, fontSize: 12, width: Math.min(170, w * 0.34), overflow: 'truncate', margin: 12 },
                    },
                    series: cfg.series.map((s, k) => ({
                        type: 'bar', name: s.name, barMaxWidth: multi ? 12 : 16, barGap: '40%',
                        showBackground: true, backgroundStyle: { color: p.track, borderRadius: 10 },
                        itemStyle: { borderRadius: 10, color: p.series[k][0] },
                        label: { show: true, position: 'right', distance: 8, color: p.text, fontSize: 12, fontWeight: 700,
                            formatter: (x) => (multi && !x.value) ? '' : fmt(x.value) },
                        emphasis: { focus: multi ? 'series' : 'none' },
                        animationDelay: (i) => i * 60 + k * 100,
                        data: cfg.items.map(i => ({ value: i.values[k], itemStyle: { color: colorOf(cfg, i, k, p, true) } })),
                    })),
                };
            }

            const builders = { donut, polar, columns, hbar: hbars };

            // Columns too narrow for their names (mobile) read better as horizontal bars
            const kindOf = (cfg, w) => cfg.type === 'columns' && (w - 60) / Math.max(1, cfg.items.length) < 64 ? 'hbar' : cfg.type;

            function heightFor(cfg, kind) {
                if (kind !== 'hbar') return null;
                const per = cfg.series.length > 1 ? 52 : 40;
                return Math.max(160, cfg.items.length * per + (cfg.series.length > 1 ? 50 : 16));
            }

            // Hide the tooltip and undo the hover highlight / blur on every series
            function clearHover(chart) {
                if (!chart || chart.isDisposed()) return;
                // Never let this stop the click from opening the list
                try {
                    chart.dispatchAction({ type: 'hideTip' });
                    const n = (chart.getOption().series || []).length;
                    for (let i = 0; i < n; i++) chart.dispatchAction({ type: 'downplay', seriesIndex: i });
                } catch (err) {}
            }

            function render(box, replay) {
                const cfg = JSON.parse(box.dataset.chart);
                if (!box.clientWidth) return;
                const kind = kindOf(cfg, box.clientWidth);
                const h = heightFor(cfg, kind);
                box.style.height = h ? h + 'px' : '';

                let chart = charts.get(box);
                if (!chart) {
                    chart = echarts.init(box, null, { renderer: 'svg' });
                    charts.set(box, chart);
                    chart.on('click', (e) => {
                        if (cfg.type === 'polar' && e.seriesIndex === 0) return;
                        const k = cfg.type === 'polar' ? 0 : (e.seriesIndex || 0);
                        const item = cfg.items[e.dataIndex];
                        const url = item && item.urls[k];
                        if (!url) return;
                        const title = cfg.title + ' - ' + item.label + (cfg.series.length > 1 ? ' (' + cfg.series[k].name + ')' : '');
                        dcOpenList(box, url, title);
                        // The drawer covers the chart, so ECharts never sees the mouse leave: clear hover once it opens
                        setTimeout(() => clearHover(chart), 0);
                        setTimeout(() => clearHover(chart), 300);
                    });
                    box.addEventListener('mouseleave', () => clearHover(chart));
                }

                if (!cfg.items.length) {
                    chart.clear();
                    chart.setOption({ title: { text: 'Nothing waiting right now', left: 'center', top: 'middle',
                        textStyle: { color: palette().text2, fontSize: 13, fontWeight: 400 } } });
                    return;
                }

                chart.resize();
                const option = builders[kind](cfg, palette(), box.clientWidth, box.clientHeight);
                // Pointer only where a list can open
                (option.series || []).forEach((s, k) => s.cursor = cfg.items.some(i => i.urls[cfg.type === 'polar' ? 0 : k]) ? 'pointer' : 'default');
                if (replay) chart.clear();
                chart.setOption(option, true);
            }

            const boxes = () => root.querySelectorAll('.dc-chart');
            const renderAll = (replay) => boxes().forEach(b => render(b, replay));

            // The Counts / Charts switch calls this: draw with the entry animation again
            window.dashboardChartsDraw = () => requestAnimationFrame(() => renderAll(true));

            // Hidden charts have no size: draw or resize when the box gets one
            if (window.ResizeObserver) {
                const seen = new WeakMap();
                const observer = new ResizeObserver(entries => entries.forEach(entry => {
                    const w = Math.round(entry.contentRect.width);
                    if (!w || seen.get(entry.target) === w) return;
                    const first = !seen.has(entry.target);
                    seen.set(entry.target, w);
                    const chart = charts.get(entry.target);
                    // Layout depends on width (donut legend, label rotation): rebuild, not just resize
                    if (chart && !first) { chart.resize(); render(entry.target, false); } else render(entry.target, true);
                }));
                boxes().forEach(b => observer.observe(b));
            } else {
                $(window).on('resize', () => charts.forEach(c => c.resize()));
            }

            // Day / night / space switch changes the colours
            // and the list drawer opening or closing leaves a hover behind: clear it
            const themeMode = () => ['layout-dark', 'layout-space'].filter(c => document.body.classList.contains(c)).join(' ');
            let lastMode = themeMode();
            let lastDrawer = document.body.classList.contains('drawer-opened');
            new MutationObserver(() => {
                const mode = themeMode();
                if (mode !== lastMode) { lastMode = mode; renderAll(false); }
                const drawer = document.body.classList.contains('drawer-opened');
                if (drawer !== lastDrawer) { lastDrawer = drawer; charts.forEach(c => clearHover(c)); }
            }).observe(document.body, { attributes: true, attributeFilter: ['class'] });

            // Cards and cells that open a list work from the keyboard too
            root.querySelectorAll('.dc-kpi[role="button"], .dc-tkc [role="button"]').forEach(k => k.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); k.click(); }
            }));
            renderAll(true);
        }
    });
</script>
