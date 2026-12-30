{{-- Realization list loaded by AJAX (ForwardBookingRealizationController@getList). --}}
@php
    $currencies = $all->pluck('currency')->filter()->unique();
    $summary = [
        'received' => $all->sum('received_total'),
        'converted' => $all->sum('converted_total'),
        'other' => $all->sum('nostro_total'),
        'adjustment' => $all->sum('adjustment_total'),
        'pkr' => $all->sum('pkr_total'),
    ];
@endphp
<table class="table table-hover m-0" id="fb-real-table">
    <thead>
        <tr>
            <th class="text-center">S No.</th>
            <th>Date</th>
            <th>Currency</th>
            <th>E-Form / Advance Payment Detail</th>
            <th>Forward Booking</th>
            <th class="text-right">Received</th>
            <th class="text-right">Converted</th>
            <th class="text-right" title="Bank charges when the booking bank is not the E-Form's bank">Nostro</th>
            <th class="text-right" title="Transfer requests, deducted from the E-Form">Adjustment</th>
            <th class="text-right" title="Average of the exchange rate lines">Rate</th>
            <th class="text-right">PKR Value</th>
            <th title="Close out voucher of each forward booking in the realization">Close Out Voucher</th>
            <th class="text-center no-export">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($realizations as $realization)
            @php
                $currency = $realization->currency ?: $realization->eforms->first()?->currency;
            @endphp
            <tr>
                <td class="text-center text-muted">{{ $realizations->firstItem() + $loop->index }}</td>
                <td class="text-nowrap"><strong>{{ $realization->realization_date->format('d-M-Y') }}</strong></td>
                <td>{{ $currency }}</td>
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
                <td>@include('management.finance.forward_booking.partials.close-out-status')</td>
                <td class="text-center text-nowrap no-export">
                    <button type="button" class="btn btn-sm btn-primary" title="View realization &amp; print letter"
                        onclick="openModal(this, '{{ route('forward-booking.realization.show', $realization->id) }}', 'View Realization {{ $realization->realization_date->format('d-M-Y') }}', true, '80%')"><i class="ft-eye"></i></button>
                    @if ($realization->is_editable)
                        <button type="button" class="btn btn-sm btn-warning" title="Edit realization"
                            onclick="openModal(this, '{{ route('forward-booking.realization-modal', ['mode' => 'edit', 'id' => $realization->id]) }}', 'Edit Booking Realization', false, '90%')"><i class="ft-edit"></i></button>
                    @endif
                    <a class="btn btn-sm btn-info" title="Print realization letter" target="_blank"
                        href="{{ route('forward-booking.realization-letter', ['id' => $realization->id]) }}"
                        onclick="fbPrintLetter(this.href, 'Realization Letter'); return false;"><i class="ft-printer"></i></a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="13" class="text-center text-muted py-4">No realization matches the filters.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex mt-1" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $realizations->links() }}
    </div>
</div>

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
