@php
    $currency = $booking->currency;
    $rateFormat = fn ($rate) => number_format((float) $rate, round((float) $rate, 2) == (float) $rate ? 2 : 4);
    $realizedPercent = (float) $booking->amount > 0 ? min(100, round($booking->realized / (float) $booking->amount * 100, 1)) : 0;
    $letterUrl = route('forward-booking.booking-letter', $booking->id);
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<div class="forward-booking-drawer-form fb-booking-view">
    <div class="fb-drawer-section-title">
        <span class="d-flex flex-wrap align-items-center justify-content-between">
            <span><i class="ft-file-text mr-1"></i> {{ $booking->booking_no }}</span>
            <span class="badge {{ $booking->status_class }} px-2 py-1">{{ $booking->status_label }}</span>
        </span>
        <small>
            {{ $booking->contract_no ? 'Bank forward contract no. '.$booking->contract_no : 'No bank forward contract no.' }}
            @if ($booking->createdBy) &middot; Created by {{ $booking->createdBy->name }} on {{ $booking->created_at->format('d-M-Y') }} @endif
        </small>
    </div>

    {{-- Booking details --}}
    <div class="fb-drawer-panel">
        <div class="fb-panel-heading">Booking Details</div>
        <div class="row">
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>Bank</span>
                <strong>{{ $booking->bank_label }}</strong>
                @if ($booking->bankAccount?->account_no)
                    <small class="text-muted d-block">A/C {{ $booking->bankAccount->account_no }}</small>
                @endif
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>Booking Date</span>
                <strong>{{ $booking->booking_date->format('d-M-Y') }}</strong>
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>Option Date</span>
                <strong>{{ $booking->option_date->format('d-M-Y') }}</strong>
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>Expiry Date</span>
                <strong>{{ $booking->expiry_date->format('d-M-Y') }}</strong>
                @if (!$booking->is_closed_out && $booking->remaining > 0 && $booking->expiry_date->endOfDay()->isPast())
                    <span class="badge badge-danger ml-1">Expired</span>
                @endif
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>Booking Amount</span>
                <strong>{{ number_format((float) $booking->amount, 2) }} {{ $currency }}</strong>
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>PKR Conversion Rate</span>
                <strong>{{ $rateFormat($booking->rate) }}</strong>
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>PKR Equivalent</span>
                <strong>{{ number_format((float) $booking->amount * (float) $booking->rate, 2) }}</strong>
            </div>
            <div class="col-md-6 col-xl-3 fb-view-item">
                <span>Remarks</span>
                <strong class="font-weight-normal">{{ $booking->remarks ?: '-' }}</strong>
            </div>
        </div>
    </div>

    {{-- Realization summary --}}
    <div class="fb-drawer-panel">
        <div class="fb-panel-heading">Realization</div>
        <div class="fb-totals justify-content-start">
            <div><span>Realization (voucher pending)</span><strong>{{ number_format($booking->realization_pending, 2) }}</strong></div>
            <div><span>Received</span><strong>{{ number_format($booking->rv_total, 2) }}</strong></div>
            <div><span>Total Realized</span><strong>{{ number_format($booking->realized, 2) }}</strong></div>
            <div><span>Difference</span><strong class="{{ $booking->remaining > 0 && !$booking->is_closed_out ? 'text-danger' : '' }}">{{ number_format($booking->remaining, 2) }}</strong></div>
        </div>
        <div class="progress mb-3" style="height: 8px;" title="{{ $realizedPercent }}% realized">
            <div class="progress-bar bg-success" style="width: {{ $realizedPercent }}%;"></div>
        </div>

        @if ($lines->isNotEmpty())
            <table class="table table-bordered fb-line-table">
                <colgroup>
                    <col style="width: 5%;">
                    <col style="width: 33%;">
                    <col style="width: 13%;">
                    <col style="width: 15%;">
                    <col style="width: 12%;">
                    <col style="width: 22%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>E-Form</th>
                        <th>Date</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Rate</th>
                        <th>Close Out Voucher</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            @php
                                // The line's own E-Form (or "Other": deposit not against a Form-E), with the buyer
                                $eformName = $line->formE
                                    ? ($line->formE->form_e_no ?: 'Form-E #' . $line->formE->id)
                                    : ($line->payment_intimation_id ? 'Other' : ($line->realization->eforms->pluck('reference')->implode(', ') ?: '-'));
                                $buyer = $line->paymentIntimation?->customer?->name;
                            @endphp
                            <td>
                                {{ $eformName }}@if ($buyer) <span class="text-muted">|</span> <strong>{{ $buyer }}</strong>@endif
                                @if ($line->payment_intimation_id)<br><small class="text-muted">PI #{{ $line->payment_intimation_id }}</small>@endif
                            </td>
                            <td class="text-nowrap">{{ $line->realization->realization_date->format('d-M-Y') }}</td>
                            <td class="text-right text-nowrap">{{ number_format((float) $line->amount, 2) }}</td>
                            <td class="text-right">{{ $rateFormat($line->rate) }}</td>
                            <td>
                                {{-- Every line of this booking goes with the booking's own close out voucher --}}
                                @switch($booking->close_out_state)
                                    @case('posted')
                                        <span class="badge badge-success"><i class="ft-check mr-25"></i>{{ $booking->closeOutPaymentVoucher->unique_no }}</span>
                                        @break
                                    @case('pending')
                                        <span class="badge badge-warning">Voucher pending</span>
                                        @break
                                    @default
                                        <span class="badge badge-light border">Not closed out</span>
                                @endswitch
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="text-muted text-center mb-3">No realization recorded against this booking yet.</p>
        @endif
    </div>

    {{-- Close out --}}
    @if ($booking->is_closed_out)
        <div class="fb-drawer-panel">
            <div class="fb-panel-heading">Close Out</div>
            <div class="row">
                <div class="col-md-6 col-xl-3 fb-view-item">
                    <span>Close Out Date</span>
                    <strong>{{ $booking->close_out_date->format('d-M-Y') }}</strong>
                </div>
                <div class="col-md-6 col-xl-3 fb-view-item">
                    <span>Close Out Amount</span>
                    <strong>{{ number_format((float) $booking->close_out_amount, 2) }} {{ $currency }}</strong>
                </div>
                <div class="col-md-6 col-xl-3 fb-view-item">
                    <span>Spot Rate</span>
                    <strong>{{ $rateFormat($booking->close_out_spot_rate) }}</strong>
                </div>
                <div class="col-md-6 col-xl-3 fb-view-item">
                    <span>{{ $booking->close_out_profit_loss >= 0 ? 'Exchange Gain' : 'Exchange Loss' }}</span>
                    <strong class="{{ $booking->close_out_profit_loss >= 0 ? 'text-success' : 'text-danger' }}">PKR {{ number_format(abs((float) $booking->close_out_profit_loss), 2) }}</strong>
                </div>
                @if ($booking->close_out_remarks)
                    <div class="col-12 fb-view-item">
                        <span>Remarks</span>
                        <strong class="font-weight-normal">{{ $booking->close_out_remarks }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
            @if ($booking->is_closed_out)
                <button type="button" class="btn btn-secondary" onclick="fbPrintLetter('{{ route('forward-booking.close-out-letter', $booking->id) }}', 'Close Out Letter')"><i class="ft-printer mr-1"></i>Close Out Letter</button>
            @endif
            <button type="button" class="btn btn-primary" onclick="fbPrintLetter('{{ $letterUrl }}', 'Booking Letter')"><i class="ft-printer mr-1"></i>Print Booking Letter</button>
        </div>
    </div>
</div>

<style>
    .fb-booking-view .fb-view-item { margin-bottom: 14px; }
    .fb-booking-view .fb-view-item > span { display: block; margin-bottom: 2px; color: #5b6573; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .fb-booking-view .fb-view-item > strong { word-break: break-word; }
</style>
