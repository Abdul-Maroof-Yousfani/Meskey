<div class="table-responsive">
    <table class="table table-bordered m-0" id="exportableTable">
        <thead class="thead-light">
            <tr>
                <th style="width: 60px;" class="text-center">#</th>
                <th>Customer</th>
                <th>Sale Order</th>
                <th class="text-right" style="width: 240px;">Remaining Withhold Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $row['customer'] }}</td>
                    <td>{{ $row['sale_order'] }}</td>
                    <td class="text-right font-weight-bold">{{ number_format($row['remaining'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center py-4 text-muted">No records found</td>
                </tr>
            @endforelse
        </tbody>
        @if ($rows->isNotEmpty())
            <tfoot style="background-color: #e0f2f1; border-top: 2px solid #004d40;">
                <tr style="color: #004d40;">
                    <td colspan="3"><strong>Grand Total:</strong></td>
                    <td class="text-right"><strong>{{ number_format($total, 2) }}</strong></td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
