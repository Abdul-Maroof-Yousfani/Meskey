{{-- $rows: [[left label, left value, right label, right value]]. Without a right label the left value takes the full row. --}}
<table class="details">
    @foreach ($rows as [$leftLabel, $leftValue, $rightLabel, $rightValue])
        <tr>
            <th>{{ $leftLabel }}</th>
            @if ($rightLabel === '')
                <td colspan="3">{{ $leftValue }}</td>
            @else
                <td>{{ $leftValue }}</td>
                <th>{{ $rightLabel }}</th>
                <td>{{ $rightValue }}</td>
            @endif
        </tr>
    @endforeach
</table>
