{{--
    Label / value details: 4-column table on desktop + print, tile cards on mobile.
    $fields = [['label' => 'Ticket No', 'value' => 'escaped html', 'full' => false], ...]
    'full' => true: the value takes the whole line (e.g. Remarks).
    CSS: .cd-info / .cd-tiles in fumigation_request/show.blade.php
--}}
@php
    // Table rows: two fields per row, a full field gets its own row
    $tableRows = [];
    $pending = [];
    foreach ($fields as $field) {
        if (!empty($field['full'])) {
            if ($pending) { $tableRows[] = $pending; $pending = []; }
            $tableRows[] = [$field];
            continue;
        }
        $pending[] = $field;
        if (count($pending) === 2) { $tableRows[] = $pending; $pending = []; }
    }
    if ($pending) { $tableRows[] = $pending; }
@endphp

{{-- Desktop + print --}}
<table class="table table-bordered cd-info mb-0">
    @foreach ($tableRows as $row)
        <tr>
            @if (count($row) === 1)
                <td width="18%"><strong>{{ $row[0]['label'] }}:</strong></td>
                <td colspan="3">{!! $row[0]['value'] !!}</td>
            @else
                @foreach ($row as $field)
                    <td width="18%"><strong>{{ $field['label'] }}:</strong></td>
                    <td width="32%">{!! $field['value'] !!}</td>
                @endforeach
            @endif
        </tr>
    @endforeach
</table>

{{-- Mobile: tiles, 2 per line --}}
<div class="cd-tiles">
    @foreach ($fields as $field)
        <div class="cd-tile {{ !empty($field['full']) ? 'is-full' : '' }}">
            <div class="cd-tile-label">{{ $field['label'] }}</div>
            <div class="cd-tile-val">{!! $field['value'] !!}</div>
        </div>
    @endforeach
</div>
