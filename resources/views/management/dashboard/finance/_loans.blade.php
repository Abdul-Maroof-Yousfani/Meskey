{{-- Loans section of the Finance dashboard. $loan: App\Services\Finance\LoanDashboardService::getData() --}}
@php
    $t = $loan['totals'];
    $money = fn($v) => number_format((float) $v, 2);
    $disbursementUrl = route('loan-disbursement.index');
    $go = fn($url) => "loadPageContent('" . $url . "')";

    // [title, value, note, icon, tone, page to open]
    $cards = [
        ['Principal Outstanding', $money($t['principal']), $t['active_count'] . ' active loan(s)', 'ft-briefcase', null, $disbursementUrl],
        ['Markup Till Today', $money($t['markup_today']), 'Not paid yet, avg rate ' . $t['avg_rate'] . '%', 'ft-percent', null, $disbursementUrl],
        ['Payoff Today', $money($t['payoff_today']), 'Principal + markup', 'ft-dollar-sign', null, $disbursementUrl],
        ['Maturing in ' . \App\Models\Finance\LoanSettlement::DUE_SOON_DAYS . ' Days', $t['due_soon_count'], $money($t['due_soon_amount']) . ' payable', 'ft-clock', $t['due_soon_count'] ? 'warning' : null, $disbursementUrl],
        ['Overdue', $t['overdue_count'], $money($t['overdue_amount']) . ' payable', 'ft-alert-triangle', $t['overdue_count'] ? 'danger' : null, $disbursementUrl],
        ['RV Not Created', $t['pending_rv_count'], $money($t['pending_rv_amount']) . ' not received', 'ft-file-text', $t['pending_rv_count'] ? 'warning' : null, $disbursementUrl],
        ['RV Approval Pending', $t['rv_approval_count'], $money($t['rv_approval_amount']) . ' to approve', 'ft-check-square', $t['rv_approval_count'] ? 'warning' : null, route('receipt-voucher.index')],
        ['Requests Not Disbursed', $t['request_count'], $money($t['request_amount']) . ' remaining', 'ft-send', null, route('loan-request.index')],
        ['SBP Docs Pending', $t['pending_sbp_count'], 'Settled, documents due', 'ft-folder', $t['pending_sbp_count'] ? 'warning' : null, route('loan-document.index')],
        ['Disbursed in ' . $t['year'], $money($t['disbursed_year']), 'Loan amount', 'ft-download', null, $disbursementUrl],
        ['Principal Paid in ' . $t['year'], $money($t['principal_paid_year']), 'Settlements', 'ft-upload', null, route('loan-repayment.index')],
        ['Markup Paid in ' . $t['year'], $money($t['markup_paid_year']), 'Settlements', 'ft-trending-down', null, route('loan-repayment.index')],
    ];

    $trend = $loan['trend'];
@endphp

<div class="fd-loans">
    {{-- KPI cards --}}
    <div class="dashboard-cards-grid fd-cards mb-2">
        @foreach ($cards as [$title, $value, $note, $icon, $tone, $url])
            <div class="dashboard-card fd-card {{ $tone ? 'bg-' . $tone . '-light' : '' }} {{ $url ? '' : 'fd-static' }}"
                @if ($url) onclick="{{ $go($url) }}" @endif>
                <div class="card-icon"><i class="{{ $icon }} {{ $tone ? 'text-' . $tone : '' }}"></i></div>
                <div class="card-number fd-number {{ $tone ? 'text-' . $tone : '' }}">{{ $value }}</div>
                <div class="card-title mb-0">{{ $title }}</div>
                <div class="fd-note">
                    @if ($tone)
                        <i class="ft-alert-circle"></i>
                    @endif
                    {{ $note }}
                </div>
            </div>
        @endforeach
    </div>

    {{-- Bank limits --}}
    <div class="fd-block">
        <div class="fd-block-head">
            <h6>Bank Limits</h6>
            <span class="fd-muted">Used = principal outstanding + requested amount not yet disbursed</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm fd-table mb-0">
                <thead>
                    <tr>
                        <th>Bank</th>
                        <th class="text-right">Limit</th>
                        <th class="text-right">Used</th>
                        <th class="text-right">Available</th>
                        <th style="min-width: 190px;">Utilization</th>
                        <th class="text-right">Active Loans</th>
                        <th class="text-right">Principal</th>
                        <th class="text-right">Markup Till Today</th>
                        <th>Next Maturity</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loan['banks'] as $b)
                        @php
                            $pct = $b['used_pct'];
                            $state = $pct === null ? null : ($pct > 100 ? 'over' : ($pct >= 80 ? 'high' : 'ok'));
                        @endphp
                        <tr>
                            <td>{{ $b['name'] }}</td>
                            <td class="text-right">{{ $b['limit'] === null ? 'No limit' : $money($b['limit']) }}</td>
                            <td class="text-right">{{ $money($b['used']) }}</td>
                            <td class="text-right {{ ($b['available'] ?? 0) < 0 ? 'text-danger' : '' }}">
                                {{ $b['available'] === null ? '-' : $money($b['available']) }}</td>
                            <td>
                                @if ($pct === null)
                                    <span class="fd-muted">Set a limit in Bank Loan Limit</span>
                                @else
                                    <div class="fd-meter" role="img"
                                        aria-label="{{ $b['name'] }}: {{ $pct }}% of limit used">
                                        <div class="fd-meter-track">
                                            <div class="fd-meter-fill fd-meter-{{ $state }}" style="width: {{ min(100, $pct) }}%"></div>
                                        </div>
                                        <span class="fd-meter-figure">{{ $pct }}%</span>
                                    </div>
                                    @if ($state === 'over')
                                        <small class="fd-flag fd-flag-over"><i class="ft-alert-triangle"></i> Over limit</small>
                                    @elseif ($state === 'high')
                                        <small class="fd-flag fd-flag-high"><i class="ft-alert-circle"></i> Near limit</small>
                                    @endif
                                @endif
                            </td>
                            <td class="text-right">{{ $b['active_count'] }}</td>
                            <td class="text-right">{{ $money($b['principal']) }}</td>
                            <td class="text-right">{{ $money($b['markup_today']) }}</td>
                            <td>{{ $b['next_maturity'] ? $b['next_maturity']->format('d-m-Y') : '-' }}</td>
                        </tr>
                    @empty
                        @include('management.dashboard.finance._empty_row', ['colspan' => 9])
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Monthly trend --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="fd-block">
                <div class="fd-block-head">
                    <h6>Loan Received vs Principal Paid</h6>
                    <span class="fd-muted">Last {{ \App\Services\Finance\LoanDashboardService::TREND_MONTHS }} months</span>
                </div>
                <div class="fd-legend">
                    <span><i class="fd-swatch" style="background: var(--fd-series-1)"></i>Loan received</span>
                    <span><i class="fd-swatch" style="background: var(--fd-series-2)"></i>Principal paid</span>
                </div>
                <div class="fd-chart" data-chart="{{ json_encode([
                    'labels' => $trend['labels'],
                    'series' => [
                        ['name' => 'Loan received', 'color' => '--fd-series-1', 'values' => $trend['disbursed']],
                        ['name' => 'Principal paid', 'color' => '--fd-series-2', 'values' => $trend['principal_paid']],
                    ],
                ]) }}"></div>
                @include('management.dashboard.finance._trend_table', [
                    'columns' => ['Loan Received' => $trend['disbursed'], 'Principal Paid' => $trend['principal_paid']],
                ])
            </div>
        </div>
        <div class="col-lg-5">
            <div class="fd-block">
                <div class="fd-block-head">
                    <h6>Markup Paid</h6>
                    <span class="fd-muted">Last {{ \App\Services\Finance\LoanDashboardService::TREND_MONTHS }} months</span>
                </div>
                <div class="fd-chart" data-chart="{{ json_encode([
                    'labels' => $trend['labels'],
                    'series' => [['name' => 'Markup paid', 'color' => '--fd-series-1', 'values' => $trend['markup_paid']]],
                ]) }}"></div>
                @include('management.dashboard.finance._trend_table', ['columns' => ['Markup Paid' => $trend['markup_paid']]])
            </div>
        </div>
    </div>

    {{-- Maturities --}}
    <div class="fd-block">
        <div class="fd-block-head">
            <h6>Maturities</h6>
            <span class="fd-muted">Overdue and maturing in the next {{ \App\Services\Finance\LoanDashboardService::UPCOMING_DAYS }} days</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm fd-table mb-0">
                <thead>
                    <tr>
                        <th>Disbursement</th>
                        <th>Bank</th>
                        <th>Loan Type</th>
                        <th>Maturity</th>
                        <th>Days Left</th>
                        <th class="text-right">Rate %</th>
                        <th class="text-right">Principal</th>
                        <th class="text-right">Markup Till Today</th>
                        <th class="text-right">Payoff Today</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loan['upcoming'] as $l)
                        @php $d = $l['model']; @endphp
                        <tr>
                            <td>#{{ $d->id }}</td>
                            <td>{{ $d->bank->name ?? '-' }}</td>
                            <td>{{ $d->loan_type_short }}</td>
                            <td>{{ $d->maturity_date->format('d-m-Y') }}</td>
                            <td>
                                @if ($l['days_left'] < 0)
                                    <span class="badge badge-danger"><i class="ft-alert-triangle"></i> Overdue {{ abs($l['days_left']) }} day(s)</span>
                                @elseif ($l['days_left'] <= \App\Models\Finance\LoanSettlement::DUE_SOON_DAYS)
                                    <span class="badge badge-warning"><i class="ft-clock"></i> {{ $l['days_left'] === 0 ? 'Today' : $l['days_left'] . ' day(s)' }}</span>
                                @else
                                    {{ $l['days_left'] }} days
                                @endif
                            </td>
                            <td class="text-right">{{ (float) $d->markup_rate }}</td>
                            <td class="text-right">{{ $money($l['principal']) }}</td>
                            <td class="text-right">{{ $money($l['markup_today']) }}</td>
                            <td class="text-right font-weight-bold">{{ $money($l['payoff_today']) }}</td>
                            <td class="text-nowrap">
                                <a onclick="openModal(this,'{{ route('loan-disbursement.payoff', $d->id) }}','Payoff Calculator')"
                                    class="info p-1" style="cursor: pointer;" title="Payoff Calculator">
                                    <i class="ft-percent"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        @include('management.dashboard.finance._empty_row', ['colspan' => 10, 'text' => 'No loan is overdue or maturing soon'])
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- By loan type --}}
    <div class="fd-block mb-0">
        <div class="fd-block-head">
            <h6>Active Loans by Type</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm fd-table mb-0">
                <thead>
                    <tr>
                        <th>Loan Type</th>
                        <th class="text-right">Active Loans</th>
                        <th class="text-right">Principal</th>
                        <th style="min-width: 170px;">Share of Principal</th>
                        <th class="text-right">Markup Till Today</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loan['types'] as $type)
                        <tr>
                            <td>{{ $type['name'] }}</td>
                            <td class="text-right">{{ $type['active_count'] }}</td>
                            <td class="text-right">{{ $money($type['principal']) }}</td>
                            <td>
                                <div class="fd-meter" role="img" aria-label="{{ $type['name'] }}: {{ $type['share_pct'] }}% of principal">
                                    <div class="fd-meter-track">
                                        <div class="fd-meter-fill fd-meter-ok" style="width: {{ $type['share_pct'] }}%"></div>
                                    </div>
                                    <span class="fd-meter-figure">{{ $type['share_pct'] }}%</span>
                                </div>
                            </td>
                            <td class="text-right">{{ $money($type['markup_today']) }}</td>
                        </tr>
                    @empty
                        @include('management.dashboard.finance._empty_row', ['colspan' => 5])
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="fd-tooltip" role="tooltip"></div>

<style>
    .fd-cards .fd-card { padding-bottom: 14px; }
    .fd-cards .fd-static { cursor: default; }
    .fd-cards .fd-static:hover { transform: none; box-shadow: 0 1px 3px rgba(0, 0, 0, .1); }
    .fd-number { font-size: 1.35rem; padding-right: 46px; word-break: break-word; }
    .fd-note { font-size: 12px; color: var(--fd-text-2); margin-top: 6px; }
    .fd-block { border: 1px solid var(--fd-border); border-radius: 10px; padding: 14px; margin-bottom: 14px; background: var(--fd-surface); }
    .fd-block-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 6px; margin-bottom: 10px; }
    .fd-block-head h6 { margin: 0; font-weight: 700; color: var(--fd-text); }
    .fd-muted { font-size: 12px; color: var(--fd-text-2); }
    .fd-table th { font-size: 11px; text-transform: uppercase; color: var(--fd-text-2); font-weight: 600; white-space: nowrap; border-top: 0; }
    .fd-table td { vertical-align: middle; font-variant-numeric: tabular-nums; }
    .fd-meter { display: flex; align-items: center; gap: 8px; }
    .fd-meter-track { flex: 1; height: 8px; border-radius: 4px; background: var(--fd-track); overflow: hidden; }
    .fd-meter-fill { height: 100%; border-radius: 4px; }
    .fd-meter-ok { background: var(--fd-series-1); }
    .fd-meter-high { background: var(--fd-warning); }
    .fd-meter-over { background: var(--fd-critical); }
    .fd-meter-figure { min-width: 48px; text-align: right; font-size: 12px; font-variant-numeric: tabular-nums; color: var(--fd-text); }
    .fd-flag { display: block; font-weight: 600; margin-top: 2px; }
    .fd-flag-over { color: var(--fd-critical); }
    .fd-flag-high { color: #92400e; }
    body.layout-dark .fd-flag-high { color: var(--fd-warning); }
    .fd-legend { display: flex; gap: 16px; font-size: 12px; color: var(--fd-text-2); margin-bottom: 4px; }
    .fd-swatch { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 6px; vertical-align: -1px; }
    .fd-chart { position: relative; width: 100%; }
    .fd-chart svg { display: block; width: 100%; overflow: visible; }
    .fd-chart path, .fd-chart text, .fd-chart line { pointer-events: none; }
    .fd-chart .fd-hit:focus { outline: none; }
    .fd-chart .fd-hit:focus-visible { outline: 2px solid var(--fd-series-1); }
    .fd-table-view summary { font-size: 12px; color: var(--fd-text-2); cursor: pointer; margin-top: 6px; }
    .fd-tooltip { position: fixed; z-index: 2000; pointer-events: none; display: none; background: var(--fd-surface, #fff); color: var(--fd-text, #1f2937);
        border: 1px solid var(--fd-border, #e5e7eb); border-radius: 8px; padding: 8px 10px; font-size: 12px; box-shadow: 0 4px 14px rgba(0, 0, 0, .15); min-width: 150px; }
    .fd-tooltip .fd-tip-title { color: var(--fd-text-2, #6b7280); margin-bottom: 4px; }
    .fd-tooltip .fd-tip-row { display: flex; align-items: center; gap: 8px; }
    .fd-tooltip .fd-tip-key { width: 12px; height: 2px; border-radius: 1px; }
    .fd-tooltip .fd-tip-value { font-weight: 700; font-variant-numeric: tabular-nums; }
</style>

<script>
    $(function() {
        const NS = 'http://www.w3.org/2000/svg';
        const $tip = $('.fd-tooltip').last().appendTo('.fd-root');
        const full = (v) => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const compact = (v) => {
            const a = Math.abs(v);
            if (a >= 1e9) return +(v / 1e9).toFixed(1) + 'B';
            if (a >= 1e6) return +(v / 1e6).toFixed(1) + 'M';
            if (a >= 1e4) return +(v / 1e3).toFixed(0) + 'K';
            return v.toLocaleString('en-US');
        };
        // Column label: short for large amounts, exact below 10,000
        const barLabel = (v) => Math.abs(v) >= 1e4 ? compact(v) : full(v);

        // Round axis top and step to clean numbers
        function niceScale(max) {
            if (max <= 0) return { top: 1, step: 0.25 };
            const raw = max / 4;
            const mag = Math.pow(10, Math.floor(Math.log10(raw)));
            const step = [1, 2, 2.5, 5, 10].map(m => m * mag).find(s => s >= raw);
            return { top: step * Math.ceil(max / step), step };
        }

        function el(name, attrs, parent) {
            const node = document.createElementNS(NS, name);
            Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
            parent && parent.appendChild(node);
            return node;
        }

        // Column with a 4px rounded top and a square base
        function columnPath(x, y, w, h) {
            const r = Math.min(4, w / 2, h);
            return `M${x},${y + h}V${y + r}Q${x},${y} ${x + r},${y}H${x + w - r}Q${x + w},${y} ${x + w},${y + r}V${y + h}Z`;
        }

        function showTip(evt, label, series, i) {
            $tip.empty().append($('<div class="fd-tip-title">').text(label));
            series.forEach(s => {
                const $row = $('<div class="fd-tip-row">');
                $row.append($('<span class="fd-tip-key">').css('background', s.resolved));
                $row.append($('<span class="fd-tip-value">').text(full(s.values[i])));
                $row.append($('<span>').text(s.name));
                $tip.append($row);
            });
            const rect = evt.target.getBoundingClientRect();
            const left = Math.min(window.innerWidth - $tip.outerWidth() - 8, rect.left + rect.width / 2 + 8);
            $tip.css({ display: 'block', left: Math.max(8, left), top: Math.max(8, rect.top + 8) });
        }

        function draw(box) {
            const cfg = JSON.parse(box.dataset.chart);
            const style = getComputedStyle(box);
            const css = (name) => style.getPropertyValue(name).trim();
            const series = cfg.series.map(s => {
                const max = Math.max(...s.values);
                return { ...s, resolved: css(s.color), peak: max > 0 ? s.values.indexOf(max) : -1 };
            });
            const width = box.clientWidth;
            if (!width) return;

            // Top margin leaves room for the value label over the highest column
            const m = { top: 22, right: 6, bottom: 26, left: 52 };
            const plotH = 190;
            const height = m.top + plotH + m.bottom;
            const plotW = width - m.left - m.right;
            const n = cfg.labels.length;
            const band = plotW / n;
            const gap = 2;
            const barW = Math.max(3, Math.min(24, (band * 0.7 - gap * (series.length - 1)) / series.length));
            const groupW = barW * series.length + gap * (series.length - 1);
            const max = Math.max(0, ...series.flatMap(s => s.values));
            const { top, step } = niceScale(max);
            const y = (v) => m.top + plotH - (v / top) * plotH;

            box.innerHTML = '';
            const svg = el('svg', { viewBox: `0 0 ${width} ${height}`, height, role: 'img',
                'aria-label': series.map(s => s.name).join(' and ') + ' by month' }, box);

            // Hairline grid and tick labels
            for (let v = 0; v <= top + step / 2; v += step) {
                el('line', { x1: m.left, x2: width - m.right, y1: y(v), y2: y(v),
                    stroke: v === 0 ? css('--fd-axis') : css('--fd-grid'), 'stroke-width': 1 }, svg);
                const t = el('text', { x: m.left - 8, y: y(v) + 4, 'text-anchor': 'end', 'font-size': 11, fill: css('--fd-text-2') }, svg);
                t.textContent = compact(v);
            }

            // Every other month label when the bands are narrow
            const every = band < 34 ? 2 : 1;
            cfg.labels.forEach((label, i) => {
                const cx = m.left + band * i + band / 2;
                if ((n - 1 - i) % every === 0) {
                    const t = el('text', { x: cx, y: height - 8, 'text-anchor': 'middle', 'font-size': 11, fill: css('--fd-text-2') }, svg);
                    t.textContent = label;
                }

                series.forEach((s, k) => {
                    const v = s.values[i];
                    if (v > 0) {
                        const h = Math.max(1, plotH - (y(v) - m.top));
                        const x = cx - groupW / 2 + k * (barW + gap);
                        el('path', { d: columnPath(x, m.top + plotH - h, barW, h), fill: s.resolved }, svg);

                        // Value on the highest column of each series; with two series the labels lean apart
                        if (i === s.peak) {
                            const anchor = series.length === 1 ? 'middle' : (k === 0 ? 'end' : 'start');
                            const lx = anchor === 'middle' ? x + barW / 2 : (k === 0 ? x + barW : x);
                            const t = el('text', { x: lx, y: m.top + plotH - h - 6, 'text-anchor': anchor,
                                'font-size': 11, 'font-weight': 600, fill: css('--fd-text') }, svg);
                            t.textContent = barLabel(v);
                        }
                    }
                });

                // Whole month band is the hover / focus target
                const hit = el('rect', { x: m.left + band * i, y: m.top, width: band, height: plotH, fill: 'transparent',
                    class: 'fd-hit', tabindex: 0, 'aria-label': label + ': ' + series.map(s => s.name + ' ' + full(s.values[i])).join(', ') }, svg);
                const show = (e) => { hit.setAttribute('fill', css('--fd-grid')); hit.setAttribute('fill-opacity', '0.45'); showTip(e, label, series, i); };
                const hide = () => { hit.setAttribute('fill', 'transparent'); $tip.hide(); };
                hit.addEventListener('pointermove', show);
                hit.addEventListener('focus', show);
                hit.addEventListener('pointerleave', hide);
                hit.addEventListener('blur', hide);
                svg.insertBefore(hit, svg.firstChild.nextSibling);
            });
        }

        const drawAll = () => document.querySelectorAll('.fd-chart').forEach(draw);
        let timer = null;
        $(window).on('resize fd:resize', () => { clearTimeout(timer); timer = setTimeout(drawAll, 80); });

        // A chart in a closed section has no width: draw it again once it is shown or resized
        if (window.ResizeObserver) {
            const seen = new WeakMap();
            const observer = new ResizeObserver(entries => entries.forEach(entry => {
                const w = Math.round(entry.contentRect.width);
                if (w && seen.get(entry.target) !== w) {
                    seen.set(entry.target, w);
                    draw(entry.target);
                }
            }));
            document.querySelectorAll('.fd-chart').forEach(box => observer.observe(box));
        }
        drawAll();
    });
</script>
