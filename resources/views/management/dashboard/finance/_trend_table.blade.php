{{-- Table view of a trend chart. $columns: [heading => values per month] --}}
<details class="fd-table-view">
    <summary>Table view</summary>
    <div class="table-responsive">
        <table class="table table-sm fd-table mb-0 mt-1">
            <thead>
                <tr>
                    <th>Month</th>
                    @foreach ($columns as $heading => $values)
                        <th class="text-right">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($trend['labels'] as $i => $label)
                    <tr>
                        <td>{{ $label }}</td>
                        @foreach ($columns as $values)
                            <td class="text-right">{{ number_format($values[$i], 2) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>
