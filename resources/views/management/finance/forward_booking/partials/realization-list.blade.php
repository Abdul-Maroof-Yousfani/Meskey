{{-- Realization list loaded by AJAX (ForwardBookingRealizationController@getList). --}}
@php
    $currencies = $realizations->pluck('currency')->filter()->unique();
    $summary = [
        'received' => $realizations->sum('received_total'),
        'converted' => $realizations->sum('converted_total'),
        'other' => $realizations->sum('nostro_total'),
        'adjustment' => $realizations->sum('adjustment_total'),
        'pkr' => $realizations->sum('pkr_total'),
    ];
@endphp
<table class="table table-hover m-0" id="fb-real-table">
    <thead>
        <tr>
            <th>Date</th>
            <th>E-Form / Advance Payment Detail</th>
            <th>Forward Booking</th>
            <th class="text-right">Received</th>
            <th class="text-right">Converted</th>
            <th class="text-right" title="Bank charges when the booking bank is not the E-Form's bank">Nostro</th>
            <th class="text-right" title="Transfer requests, deducted from the E-Form">Adjustment</th>
            <th class="text-right" title="Average of the exchange rate lines">Rate</th>
            <th class="text-right">PKR Value</th>
            <th>Receipt Voucher</th>
            <th class="text-center">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($realizations as $realization)
            @php
                $currency = $realization->currency ?: $realization->eforms->first()?->currency;
            @endphp
            <tr>
                <td class="text-nowrap">
                    <strong>{{ $realization->realization_date->format('d-M-Y') }}</strong>
                    <br><small class="text-muted">{{ $currency }}</small>
                </td>
                <td>
                    @foreach ($realization->eforms as $eform)
                        <div class="{{ $loop->last ? '' : 'mb-1' }}">
                            {{ $eform->reference }}
                            <small class="text-muted">({{ number_format($eform->amount, 2) }})</small>
                            <br><small class="text-muted">{{ $eform->sub_reference }}</small>
                        </div>
                    @endforeach
                    @if ($realization->remarks)
                        <small class="d-block text-info mt-1" title="{{ $realization->remarks }}"><i class="ft-message-square mr-1"></i>{{ \Illuminate\Support\Str::limit($realization->remarks, 60) }}</small>
                    @endif
                </td>
                <td>
                    @foreach ($realization->lines as $line)
                        <div class="text-nowrap {{ $loop->last ? '' : 'mb-1' }}">
                            @if ($line->booking)
                                {{ $line->booking->booking_no }}
                            @else
                                <span class="badge badge-info">Spot</span>
                            @endif
                            <small class="text-muted">{{ number_format($line->amount, 2) }} @ {{ number_format((float) $line->rate, round((float) $line->rate, 2) == (float) $line->rate ? 2 : 4) }}</small>
                        </div>
                    @endforeach
                </td>
                <td class="text-right text-nowrap">{{ number_format($realization->received_total, 2) }}</td>
                <td class="text-right text-nowrap">{{ number_format($realization->converted_total, 2) }}</td>
                <td class="text-right text-nowrap">{{ number_format($realization->nostro_total, 2) }}</td>
                <td class="text-right text-nowrap">{{ number_format($realization->adjustment_total, 2) }}</td>
                <td class="text-right">{{ $realization->average_rate !== null ? number_format($realization->average_rate, round($realization->average_rate, 2) == $realization->average_rate ? 2 : 4) : '-' }}</td>
                <td class="text-right text-nowrap font-weight-bold">{{ number_format($realization->pkr_total, 2) }}</td>
                <td>
                    @if ($realization->rv_label)
                        <span class="badge badge-success">{{ $realization->rv_label }}</span>
                    @else
                        <span class="badge badge-light border">RV pending</span>
                    @endif
                </td>
                <td class="text-center text-nowrap">
                    <button type="button" class="btn btn-sm btn-primary" title="View realization &amp; print letter"
                        onclick="openModal(this, '{{ route('forward-booking.realization.show', $realization->id) }}', 'View Realization {{ $realization->realization_date->format('d-M-Y') }}', true, '80%')"><i class="ft-eye"></i></button>
                    @if ($realization->is_editable)
                        <button type="button" class="btn btn-sm btn-warning" title="Edit realization"
                            onclick="openModal(this, '{{ route('forward-booking.realization-modal', ['mode' => 'edit', 'id' => $realization->id]) }}', 'Edit Booking Realization', false, '90%')"><i class="ft-edit"></i></button>
                    @endif
                    <a class="btn btn-sm btn-info" title="Print realization letter" target="_blank"
                        href="{{ route('forward-booking.realization-letter', ['id' => $realization->id]) }}"><i class="ft-printer"></i></a>
                    @if ($realization->is_editable)
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete realization"
                            onclick="fbDelete('{{ route('forward-booking.realization.destroy', $realization->id) }}')"><i class="ft-trash-2"></i></button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="11" class="text-center text-muted py-4">No realization matches the filters.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<script>
    // Summary cards show the realizations of this list; currency only when they all share one.
    (function () {
        var summary = @json($summary);
        Object.keys(summary).forEach(function (key) {
            $('.fb-stat-value[data-stat="' + key + '"]').text(Number(summary[key]).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        });
        $('.fb-stat-currency').text(@json($currencies->count() === 1 ? $currencies->first() : ''));
    })();
</script>
