{{-- Ticket tracking drawer: truck position on the road + stage timeline --}}
@php
    $current = $stages[$currentIndex];
    $statusText = $allDone ? 'Completed' : ($rejected ? 'Rejected at Initial QC' : 'At ' . $current['title']);
    $statusClass = $allDone ? 'is-done' : ($rejected ? 'is-rejected' : 'is-current');
    $lastCount = count($stages) - 1;
    $prevTime = null;
@endphp

<div class="tkt-track">
    {{-- Summary --}}
    <div class="tkt-hero">
        <div class="tkt-hero-top">
            <div>
                <div class="tkt-hero-no">#{{ $ticket->unique_no }}</div>
                <div class="tkt-hero-sub">
                    {{ $ticket->product->name ?? 'N/A' }}
                    @if ($ticket->accounts_of_name)
                        &middot; {{ $ticket->accounts_of_name }}
                    @endif
                </div>
            </div>
            <span class="tkt-status {{ $statusClass }}">
                <span class="tkt-status-dot"></span>{{ $statusText }}
            </span>
        </div>

        <div class="tkt-hero-meta">
            <span><i class="fa fa-truck tkt-flip"></i> {{ $ticket->truck_no ?: '-' }}</span>
            <span><i class="ft-file-text"></i> Bilty {{ $ticket->bilty_no ?: '-' }}</span>
            <span><i class="ft-map"></i> {{ $ticket->location->name ?? '-' }}</span>
        </div>

        {{-- Road with moving truck --}}
        <div class="tkt-road-wrap">
            <div class="tkt-road">
                <div class="tkt-road-fill" data-progress="{{ $progress }}"></div>
                @foreach ($stages as $i => $s)
                    <span class="tkt-stop is-{{ $s['state'] }}" style="left: {{ round($i / $lastCount * 100, 3) }}%;"
                        title="{{ $s['title'] }}"></span>
                @endforeach
                <div class="tkt-truck {{ $allDone || $rejected ? '' : 'is-moving' }} {{ $rejected ? 'is-stopped' : '' }}"
                    data-progress="{{ $progress }}">
                    <i class="fa fa-truck tkt-flip"></i>
                </div>
            </div>
            <div class="tkt-road-ends">
                <span>Gate In</span>
                <span class="tkt-progress-text"><b class="tkt-count" data-to="{{ $progress }}">0</b>% complete</span>
                <span>Arrival Slip</span>
            </div>
        </div>
    </div>

    {{-- Timeline --}}
    <ol class="tkt-timeline">
        @foreach ($stages as $i => $s)
            @php
                $time = $s['time'] ?? null;
                $took = $time && $prevTime && $time->gte($prevTime) ? $time->diffForHumans($prevTime, true) : null;
                if ($time) {
                    $prevTime = $time;
                }
                $label = [
                    'done' => 'Done',
                    'current' => 'In Progress',
                    'pending' => 'Pending',
                    'rejected' => 'Rejected',
                    'skipped' => 'Not Required',
                    'stopped' => 'Stopped',
                    'optional' => 'If Required',
                ][$s['state']];
                if ($s['state'] === 'current' && !empty($s['status']) && $s['status'] !== 'pending') {
                    $label = ucfirst($s['status']);
                }
            @endphp
            <li class="tkt-step is-{{ $s['state'] }}" style="--d: {{ $i * 90 }}ms;">
                <div class="tkt-step-icon">
                    @if ($s['state'] === 'done')
                        <i class="ft-check"></i>
                    @elseif ($s['state'] === 'rejected')
                        <i class="ft-x"></i>
                    @elseif ($s['state'] === 'current')
                        <i class="fa fa-truck tkt-flip"></i>
                    @else
                        <i class="{{ $s['icon'] }}"></i>
                    @endif
                </div>
                <div class="tkt-step-body">
                    <div class="tkt-step-head">
                        <span class="tkt-step-title">{{ $s['title'] }}</span>
                        <span class="tkt-step-badge">{{ $label }}</span>
                    </div>

                    @if ($time && in_array($s['state'], ['done', 'rejected', 'current']))
                        <div class="tkt-step-time">
                            <i class="ft-clock"></i> {{ $time->format('d M Y, h:i A') }}
                            @if ($s['by'])
                                <span class="tkt-sep">&middot;</span> <i class="ft-user"></i> {{ $s['by'] }}
                            @endif
                            @if ($took && $i > 0)
                                <span class="tkt-took">+{{ $took }}</span>
                            @endif
                        </div>
                    @endif

                    @if (count($s['details']) && $s['state'] !== 'pending')
                        <div class="tkt-step-details">
                            @foreach ($s['details'] as $k => $v)
                                <span><small>{{ $k }}</small>{{ $v }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if ($s['state'] === 'current')
                        <div class="tkt-step-note">The truck is at this stage now.</div>
                    @elseif ($s['state'] === 'rejected' && $i === 1)
                        <div class="tkt-step-note is-danger">
                            Bilty return: {{ $ticket->bilty_return_confirmation ? 'Confirmed' : 'Pending confirmation' }}
                        </div>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</div>

<style>
    .tkt-track { --tkt-blue: #27489a; --tkt-green: #16a34a; --tkt-red: #dc2626; --tkt-grey: #cbd5e1; color: #334155; }

    /* Summary card */
    .tkt-hero { padding: 18px; border-radius: 14px; background: linear-gradient(135deg, #f5f8ff, #ffffff); border: 1px solid #e3e9f5; box-shadow: 0 2px 10px rgba(39, 72, 154, .06); animation: tktFadeUp .45s ease both; }
    .tkt-hero-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
    .tkt-hero-no { font-size: 20px; font-weight: 700; color: #1e293b; }
    .tkt-hero-sub { font-size: 13px; color: #64748b; margin-top: 2px; }
    .tkt-hero-meta { display: flex; flex-wrap: wrap; gap: 8px 16px; margin-top: 12px; font-size: 13px; color: #475569; }
    .tkt-hero-meta i { color: var(--tkt-blue); margin-right: 4px; }

    .tkt-status { display: inline-flex; align-items: center; gap: 7px; padding: 6px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .tkt-status.is-current { background: #eef3ff; color: var(--tkt-blue); }
    .tkt-status.is-done { background: #dcfce7; color: #15803d; }
    .tkt-status.is-rejected { background: #fee2e2; color: #b91c1c; }
    .tkt-status-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .tkt-status.is-current .tkt-status-dot { animation: tktPulse 1.4s infinite; }

    /* Road + truck */
    .tkt-road-wrap { margin-top: 22px; padding: 0 14px; }
    .tkt-road { position: relative; height: 10px; border-radius: 999px; background: repeating-linear-gradient(90deg, #e2e8f0 0 14px, #edf1f6 14px 24px); }
    .tkt-road-fill { position: absolute; left: 0; top: 0; bottom: 0; width: 0; border-radius: inherit; background: linear-gradient(90deg, #5b7fd6, var(--tkt-blue)); transition: width 1.6s cubic-bezier(.22, .9, .3, 1); }
    .tkt-road-fill::after { content: ''; position: absolute; inset: 0; border-radius: inherit; background: repeating-linear-gradient(90deg, rgba(255, 255, 255, .35) 0 8px, transparent 8px 20px); animation: tktRoad 1s linear infinite; }
    .tkt-stop { position: absolute; top: 50%; width: 14px; height: 14px; margin: -7px 0 0 -7px; border-radius: 50%; background: #fff; border: 3px solid var(--tkt-grey); z-index: 1; transition: border-color .3s; }
    .tkt-stop.is-done, .tkt-stop.is-skipped { border-color: var(--tkt-blue); background: var(--tkt-blue); }
    .tkt-stop.is-current { border-color: var(--tkt-blue); }
    .tkt-stop.is-rejected { border-color: var(--tkt-red); background: var(--tkt-red); }
    .tkt-truck { position: absolute; left: 0; bottom: 6px; z-index: 2; transform: translateX(-50%); font-size: 24px; color: var(--tkt-blue); line-height: 1; transition: left 1.6s cubic-bezier(.22, .9, .3, 1); filter: drop-shadow(0 3px 3px rgba(39, 72, 154, .25)); }
    .tkt-truck.is-moving i { display: inline-block; animation: tktBump .5s ease-in-out infinite alternate; }
    .tkt-truck.is-stopped { color: var(--tkt-red); }
    .tkt-road-ends { display: flex; justify-content: space-between; margin: 8px -14px 0; font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: .4px; }
    .tkt-progress-text { color: #475569; text-transform: none; letter-spacing: 0; font-size: 12px; }
    .tkt-progress-text b { color: var(--tkt-blue); }

    /* Timeline */
    .tkt-timeline { list-style: none; margin: 20px 0 0; padding: 0; }
    .tkt-step { position: relative; display: flex; gap: 14px; padding-bottom: 18px; opacity: 0; animation: tktFadeUp .45s ease forwards; animation-delay: calc(var(--d) + 250ms); }
    .tkt-step:last-child { padding-bottom: 0; }
    .tkt-step::before { content: ''; position: absolute; left: 17px; top: 38px; bottom: 2px; width: 2px; background: #e2e8f0; }
    .tkt-step::after { content: ''; position: absolute; left: 17px; top: 38px; width: 2px; height: 0; background: var(--tkt-blue); animation: tktLine .5s ease forwards; animation-delay: calc(var(--d) + 450ms); }
    .tkt-step:not(.is-done):not(.is-skipped)::after, .tkt-step:last-child::before, .tkt-step:last-child::after { display: none; }

    .tkt-step-icon { position: relative; z-index: 1; flex-shrink: 0; width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; background: #f1f5f9; color: #94a3b8; border: 2px solid #e2e8f0; }
    .tkt-step.is-done .tkt-step-icon { background: var(--tkt-blue); border-color: var(--tkt-blue); color: #fff; }
    .tkt-step.is-skipped .tkt-step-icon { background: #eef3ff; border-color: #c7d5f5; color: #7b93c9; }
    .tkt-step.is-current .tkt-step-icon { background: #fff; border-color: var(--tkt-blue); color: var(--tkt-blue); box-shadow: 0 0 0 0 rgba(39, 72, 154, .45); animation: tktRing 1.6s infinite; }
    .tkt-step.is-current .tkt-step-icon i { animation: tktBump .5s ease-in-out infinite alternate; }
    .tkt-step.is-rejected .tkt-step-icon { background: var(--tkt-red); border-color: var(--tkt-red); color: #fff; }

    .tkt-step-body { flex: 1; min-width: 0; padding: 9px 12px; border-radius: 10px; border: 1px solid transparent; }
    .tkt-step.is-current .tkt-step-body { background: #f5f8ff; border-color: #dbe5fb; }
    .tkt-step.is-rejected .tkt-step-body { background: #fef2f2; border-color: #fecaca; }
    .tkt-step-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
    .tkt-step-title { font-size: 14px; font-weight: 600; color: #1e293b; }
    .tkt-step.is-pending .tkt-step-title, .tkt-step.is-stopped .tkt-step-title, .tkt-step.is-optional .tkt-step-title { color: #94a3b8; font-weight: 500; }
    .tkt-step-badge { font-size: 11px; font-weight: 600; padding: 2px 9px; border-radius: 999px; background: #f1f5f9; color: #64748b; }
    .tkt-step.is-done .tkt-step-badge { background: #dcfce7; color: #15803d; }
    .tkt-step.is-current .tkt-step-badge { background: var(--tkt-blue); color: #fff; }
    .tkt-step.is-rejected .tkt-step-badge { background: var(--tkt-red); color: #fff; }
    .tkt-step.is-skipped .tkt-step-badge { background: #eef3ff; color: #5b74ad; }
    .tkt-step.is-optional .tkt-step-icon { border-style: dashed; }

    .tkt-step-time { margin-top: 4px; font-size: 12px; color: #64748b; }
    .tkt-step-time i { font-size: 11px; margin-right: 2px; }
    .tkt-sep { margin: 0 4px; color: #cbd5e1; }
    .tkt-took { margin-left: 6px; padding: 1px 7px; border-radius: 6px; background: #f1f5f9; color: #475569; font-size: 11px; }
    .tkt-step-details { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .tkt-step-details span { display: inline-flex; flex-direction: column; padding: 5px 10px; border-radius: 8px; background: #f8fafc; border: 1px solid #edf1f6; font-size: 12.5px; font-weight: 600; color: #1e293b; }
    .tkt-step-details small { font-size: 10px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .3px; }
    .tkt-step-note { margin-top: 8px; font-size: 12px; color: var(--tkt-blue); font-weight: 500; }
    .tkt-step-note.is-danger { color: #b91c1c; }

    @keyframes tktFadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    @keyframes tktLine { to { height: calc(100% - 38px); } }
    @keyframes tktRing { 0% { box-shadow: 0 0 0 0 rgba(39, 72, 154, .45); } 70% { box-shadow: 0 0 0 10px rgba(39, 72, 154, 0); } 100% { box-shadow: 0 0 0 0 rgba(39, 72, 154, 0); } }
    @keyframes tktPulse { 50% { opacity: .35; } }
    /* fa-truck faces left: flip it to face the road direction */
    .tkt-flip { display: inline-block; transform: scaleX(-1); }
    @keyframes tktBump { from { transform: scaleX(-1) translateY(0); } to { transform: scaleX(-1) translateY(-2px); } }
    @keyframes tktRoad { to { background-position: 20px 0; } }

    @media (prefers-reduced-motion: reduce) {
        .tkt-track *, .tkt-track *::before, .tkt-track *::after { animation: none !important; transition: none !important; opacity: 1 !important; }
        .tkt-step::after { height: calc(100% - 38px); }
    }

    /* Dark mode */
    .layout-dark .tkt-track { color: #cbd5e1; }
    .layout-dark .tkt-hero { background: linear-gradient(135deg, #1b2233, #1a1a1a); border-color: #2c3445; }
    .layout-dark .tkt-hero-no, .layout-dark .tkt-step-title, .layout-dark .tkt-step-details span { color: #e2e8f0; }
    .layout-dark .tkt-hero-meta, .layout-dark .tkt-progress-text { color: #a3aab5; }
    .layout-dark .tkt-road { background: repeating-linear-gradient(90deg, #2c2c2c 0 14px, #333 14px 24px); }
    .layout-dark .tkt-stop { background: #1a1a1a; border-color: #444; }
    .layout-dark .tkt-truck, .layout-dark .tkt-hero-meta i { color: #8fb0f5; }
    .layout-dark .tkt-step::before { background: #333; }
    .layout-dark .tkt-step-icon { background: #262626; border-color: #3a3a3a; color: #777; }
    .layout-dark .tkt-step.is-current .tkt-step-icon { background: #13263a; color: #8fb0f5; }
    .layout-dark .tkt-step.is-current .tkt-step-body { background: #13263a; border-color: #23406a; }
    .layout-dark .tkt-step.is-rejected .tkt-step-body { background: #2a1414; border-color: #5c2020; }
    .layout-dark .tkt-step-details span, .layout-dark .tkt-step-badge, .layout-dark .tkt-took { background: #222; border-color: #333; color: #cbd5e1; }
    .layout-dark .tkt-step.is-done .tkt-step-badge { background: #12351f; color: #86efac; }
</style>

<script>
    (function () {
        // Drive the truck and fill the road after the drawer opens
        var root = document.querySelectorAll('.tkt-track');
        root = root[root.length - 1];
        if (!root) return;
        var truck = root.querySelector('.tkt-truck');
        var fill = root.querySelector('.tkt-road-fill');
        var count = root.querySelector('.tkt-count');
        var target = parseFloat(truck.getAttribute('data-progress')) || 0;

        setTimeout(function () {
            truck.style.left = target + '%';
            fill.style.width = target + '%';
        }, 200);

        // Count up the percentage
        var start = null;
        function tick(ts) {
            if (!start) start = ts;
            var p = Math.min((ts - start) / 1600, 1);
            count.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(tick);
        }
        setTimeout(function () { requestAnimationFrame(tick); }, 200);
    })();
</script>
