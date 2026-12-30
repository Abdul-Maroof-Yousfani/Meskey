<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migrations</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; background: #f4f6f9; color: #1f2937; margin: 0; padding: 24px; }
        .wrap { max-width: 1000px; margin: 0 auto; }
        h1 { font-size: 22px; margin: 0 0 16px; }
        .card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); padding: 16px 20px; margin-bottom: 16px; }
        .alert { border-left: 5px solid; }
        .alert.success { border-color: #16a34a; background: #f0fdf4; }
        .alert.already { border-color: #2563eb; background: #eff6ff; }
        .alert.failed  { border-color: #dc2626; background: #fef2f2; }
        .alert.skipped { border-color: #9ca3af; background: #f9fafb; }
        .btn-run { padding: 8px 14px; border: 0; border-radius: 6px; background: #16a34a; color: #fff; font-size: 14px; cursor: pointer; }
        .btn-run:hover { background: #15803d; }
        .btn-run:disabled { background: #9ca3af; cursor: not-allowed; }
        td.chk, th.chk { width: 32px; }
        .alert h2 { font-size: 16px; margin: 0 0 6px; }
        .alert .name { font-family: Consolas, monospace; font-size: 13px; color: #4b5563; word-break: break-all; }
        pre { background: #111827; color: #e5e7eb; padding: 12px; border-radius: 6px; overflow-x: auto; font-size: 12px; white-space: pre-wrap; margin: 10px 0 0; }
        .toolbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 12px; }
        .toolbar input { flex: 1; min-width: 220px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .toolbar select { padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .counts { font-size: 13px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #eef0f3; }
        th { background: #f9fafb; font-size: 12px; text-transform: uppercase; color: #6b7280; }
        td.mig { font-family: Consolas, monospace; font-size: 13px; word-break: break-all; }
        tr.current { background: #fffbeb; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .badge.ran { background: #dcfce7; color: #166534; }
        .badge.pending { background: #fef3c7; color: #92400e; }
        .btn { display: inline-block; padding: 5px 12px; border: 0; border-radius: 6px; cursor: pointer; background: #2563eb; color: #fff; text-decoration: none; font-size: 13px; white-space: nowrap; }
        .btn:hover { background: #1d4ed8; }
        .muted { color: #9ca3af; font-size: 13px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Migrations</h1>

    @php
        $titles = ['success' => 'Success', 'already' => 'Already run', 'failed' => 'Failed', 'skipped' => 'Skipped'];
        $resultNames = collect($results)->pluck('name')->all();
    @endphp
    @foreach ($results as $result)
        <div class="card alert {{ $result['status'] }}">
            <h2>{{ $titles[$result['status']] }}</h2>
            <div class="name">{{ $result['name'] }}</div>
            <div style="margin-top:6px">{{ $result['message'] }}</div>
            @if (trim($result['output']) !== '')
                <pre>{{ trim($result['output']) }}</pre>
            @endif
        </div>
    @endforeach

    <form class="card" method="POST" action="{{ url('migrate-specific') }}" id="runForm">
        @csrf
        @php
            $ranCount = $migrations->whereNotNull('batch')->count();
            $pendingCount = $migrations->count() - $ranCount;
        @endphp
        <div class="toolbar">
            <input type="text" id="search" placeholder="Search migration...">
            <select id="filter">
                <option value="all">All</option>
                <option value="pending">Pending</option>
                <option value="ran">Ran</option>
            </select>
            <button type="submit" class="btn-run" id="runSelected" disabled>Run Selected (0)</button>
            <span class="counts">Total: {{ $migrations->count() }} &middot; Ran: {{ $ranCount }} &middot; Pending: {{ $pendingCount }}</span>
        </div>

        <table>
            <thead>
            <tr>
                <th class="chk"><input type="checkbox" id="checkAll" title="Select all visible pending"></th>
                <th>Migration</th>
                <th>Status</th>
                <th>Batch</th>
                <th></th>
            </tr>
            </thead>
            <tbody id="rows">
            @foreach ($migrations as $m)
                @php $isRan = $m['batch'] !== null; @endphp
                <tr data-name="{{ strtolower($m['name']) }}" data-status="{{ $isRan ? 'ran' : 'pending' }}"
                    class="{{ in_array($m['name'], $resultNames) ? 'current' : '' }}">
                    <td class="chk">
                        @unless ($isRan)
                            <input type="checkbox" class="row-check" name="names[]" value="{{ $m['name'] }}">
                        @endunless
                    </td>
                    <td class="mig">{{ $m['name'] }}</td>
                    <td>
                        @if ($isRan)
                            <span class="badge ran">Ran</span>
                        @else
                            <span class="badge pending">Pending</span>
                        @endif
                    </td>
                    <td>{{ $m['batch'] ?? '-' }}</td>
                    <td>
                        @if ($isRan)
                            <span class="muted">Done</span>
                        @else
                            {{-- Runs only this one (POST to its own URL); the checked boxes are ignored there --}}
                            <button type="submit" class="btn" data-single
                                formaction="{{ url('migrate-specific/' . $m['name']) }}"
                                onclick="return confirm('Run {{ $m['name'] }}?')">Run</button>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </form>
</div>

<script>
    (function () {
        var search = document.getElementById('search');
        var filter = document.getElementById('filter');
        var rows = document.querySelectorAll('#rows tr');

        function apply() {
            var q = search.value.toLowerCase().trim();
            var f = filter.value;
            rows.forEach(function (tr) {
                var okName = !q || tr.dataset.name.indexOf(q) !== -1;
                var okStatus = f === 'all' || tr.dataset.status === f;
                tr.style.display = okName && okStatus ? '' : 'none';
            });
        }

        var checkAll = document.getElementById('checkAll');
        var runBtn = document.getElementById('runSelected');
        var checks = document.querySelectorAll('.row-check');

        function visibleChecks() {
            return Array.prototype.filter.call(checks, function (c) { return c.closest('tr').style.display !== 'none'; });
        }

        function refresh() {
            var n = document.querySelectorAll('.row-check:checked').length;
            runBtn.textContent = 'Run Selected (' + n + ')';
            runBtn.disabled = n === 0;
            var vis = visibleChecks();
            var on = vis.filter(function (c) { return c.checked; }).length;
            checkAll.checked = vis.length > 0 && on === vis.length;
            checkAll.indeterminate = on > 0 && on < vis.length;
        }

        checkAll.addEventListener('change', function () {
            visibleChecks().forEach(function (c) { c.checked = checkAll.checked; });
            refresh();
        });
        checks.forEach(function (c) { c.addEventListener('change', refresh); });

        document.getElementById('runForm').addEventListener('submit', function (e) {
            // A row's own Run button already asked; it runs only that migration
            if (e.submitter && e.submitter.hasAttribute('data-single')) return;
            var n = document.querySelectorAll('.row-check:checked').length;
            if (!n || !confirm('Run ' + n + ' selected migration(s)?')) { e.preventDefault(); return; }
            runBtn.disabled = true;
            runBtn.textContent = 'Running...';
        });

        search.addEventListener('input', function () { apply(); refresh(); });
        filter.addEventListener('change', function () { apply(); refresh(); });
    })();
</script>
</body>
</html>
