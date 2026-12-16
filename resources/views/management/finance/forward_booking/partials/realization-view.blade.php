@php
    $currency = $realization->currency ?: $realization->eforms->first()?->currency;
    $money = fn ($amount) => number_format((float) $amount, 2);
    $rateFormat = fn ($rate) => number_format((float) $rate, round((float) $rate, 2) == (float) $rate ? 2 : 4);
    $bankText = fn ($bank) => $bank ? trim($bank->bank_name . ($bank->branch ? ' - ' . $bank->branch : '')) : '-';
    $hasNostro = $realization->lines->contains(fn ($line) => $line->charges !== null);
    $eforms = $realization->eforms->keyBy('payment_intimation_id');
    $buyers = collect($buyers ?? []);
    // E-Form of a line / adjustment: its Form-E, or "Other" (deposit not against a Form-E)
    $eformName = fn ($row) => $row->formE
        ? ($row->formE->form_e_no ?: 'Form-E #' . $row->formE->id)
        : ($row->payment_intimation_id ? 'Other' : '-');
    $letterUrl = route('forward-booking.realization-letter', $realization->id);
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<div class="forward-booking-drawer-form fb-realization-view">
    <div class="fb-drawer-section-title">
        <span class="d-flex flex-wrap align-items-center justify-content-between">
            <span><i class="ft-check-square mr-1"></i> Realization of {{ $realization->realization_date->format('d-M-Y') }}</span>
            @if ($realization->rv_label)
                <span class="badge badge-success px-2 py-1">{{ $realization->rv_label }}</span>
            @else
                <span class="badge badge-light border px-2 py-1">RV pending</span>
            @endif
        </span>
        <small>
            {{ $currency }} &middot; {{ $realization->eforms->count() }} E-Form(s), {{ $realization->lines->count() }} exchange rate line(s)
            @if ($realization->createdBy) &middot; Created by {{ $realization->createdBy->name }} on {{ $realization->created_at->format('d-M-Y') }} @endif
        </small>
    </div>

    <div class="fb-totals justify-content-start">
        <div><span>Received (used)</span><strong>{{ $money($realization->received_total) }} <small>{{ $currency }}</small></strong></div>
        <div><span>Converted</span><strong>{{ $money($realization->converted_total) }}</strong></div>
        <div><span>Nostro</span><strong>{{ $money($realization->nostro_total) }}</strong></div>
        <div><span>Adjustment (letter only)</span><strong>{{ $money($realization->adjustment_total) }}</strong></div>
        <div><span>PKR Value</span><strong>{{ $money($realization->pkr_total) }}</strong></div>
    </div>

    {{-- Payment Detail --}}
    <div class="fb-drawer-panel">
        <div class="fb-panel-heading">Payment Detail</div>
        <table class="table table-bordered fb-line-table">
            <colgroup>
                <col style="width: 5%;">
                <col style="width: 33%;">
                <col style="width: 20%;">
                <col style="width: 14%;">
                <col style="width: 14%;">
                <col style="width: 14%;">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>E-Form / Advance Payment Detail</th>
                    <th>Bank</th>
                    <th class="text-right">PI Amount</th>
                    <th class="text-right">Used Here</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($realization->eforms as $eform)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        @php $buyer = $buyers->get($eform->payment_intimation_id); @endphp
                        <td>
                            {{ $eform->reference }}@if ($buyer) <span class="text-muted">|</span> <strong>{{ $buyer }}</strong>@endif
                            {{-- sub reference starts with the buyer, already shown above --}}
                            <br><small class="text-muted">{{ $buyer ? \Illuminate\Support\Str::after($eform->sub_reference, $buyer . ' | ') : $eform->sub_reference }}</small>
                        </td>
                        <td>{{ $bankText($eform->bankAccount) }}</td>
                        <td class="text-right text-nowrap">{{ $eform->total_amount !== null ? $money($eform->total_amount) : '-' }}</td>
                        <td class="text-right text-nowrap font-weight-bold">{{ $money($eform->amount) }}</td>
                        <td>{{ $eform->remarks ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Exchange Rate --}}
    <div class="fb-drawer-panel">
        <div class="fb-panel-heading">Exchange Rate</div>
        <table class="table table-bordered fb-line-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">#</th>
                    <th style="width: 17%;">E-Form</th>
                    <th style="width: 22%;">Forward Booking</th>
                    <th class="text-right" style="width: 12%;">Amount</th>
                    <th class="text-right" style="width: 10%;">Rate</th>
                    <th class="text-right" style="width: 13%;">PKR</th>
                    <th style="width: 13%;">Rate Detail</th>
                    @if ($hasNostro)
                        <th class="text-right" style="width: 9%;">Nostro</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($realization->lines as $line)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>
                            {{ $eformName($line) }}@if ($buyers->get($line->payment_intimation_id)) <span class="text-muted">|</span> <strong>{{ $buyers->get($line->payment_intimation_id) }}</strong>@endif
                            @if ($line->payment_intimation_id)<br><small class="text-muted">PI #{{ $line->payment_intimation_id }}</small>@endif
                        </td>
                        <td>
                            @if ($line->booking)
                                {{ $line->booking->booking_no }}{{ $line->booking->contract_no ? ' | '.$line->booking->contract_no : '' }}
                                <br><small class="text-muted">{{ $line->booking->bank_label }}</small>
                            @else
                                <span class="badge badge-info">Spot</span>
                            @endif
                        </td>
                        <td class="text-right text-nowrap">{{ $money($line->amount) }}</td>
                        <td class="text-right">{{ $rateFormat($line->rate) }}</td>
                        <td class="text-right text-nowrap">{{ $money((float) $line->amount * (float) $line->rate) }}</td>
                        <td>{{ $line->rate_detail ?: '-' }}</td>
                        @if ($hasNostro)
                            <td class="text-right text-nowrap">{{ $line->charges !== null ? $money($line->charges) : '-' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Adjustment --}}
    @if ($realization->adjustments->isNotEmpty())
        <div class="fb-drawer-panel">
            <div class="fb-panel-heading">Adjustment Detail</div>
            <table class="table table-bordered fb-line-table">
                <colgroup>
                    <col style="width: 5%;">
                    <col style="width: 25%;">
                    <col style="width: 30%;">
                    <col style="width: 15%;">
                    <col style="width: 25%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>E-Form</th>
                        <th>Bank Account</th>
                        <th class="text-right">Amount</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($realization->adjustments as $adjustment)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                {{ $eformName($adjustment) }}@if ($buyers->get($adjustment->payment_intimation_id)) <span class="text-muted">|</span> <strong>{{ $buyers->get($adjustment->payment_intimation_id) }}</strong>@endif
                                <br><small class="text-muted">PI #{{ $adjustment->payment_intimation_id }}</small>
                            </td>
                            <td>
                                {{ $bankText($adjustment->bankAccount) }}
                                @if ($adjustment->bankAccount?->account_no)
                                    <br><small class="text-muted">A/C {{ $adjustment->bankAccount->account_no }}</small>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">{{ $money($adjustment->amount) }}</td>
                            <td>{{ $adjustment->detail ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($realization->remarks)
        <div class="fb-drawer-panel">
            <div class="fb-panel-heading">Remarks</div>
            <p style="white-space: pre-line;">{{ $realization->remarks }}</p>
        </div>
    @endif

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
            <button type="button" class="btn btn-primary" onclick="fbPrintLetter('{{ $letterUrl }}', 'Realization Letter')"><i class="ft-printer mr-1"></i>Print Realization Letter</button>
        </div>
    </div>
</div>
