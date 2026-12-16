@extends('management.layouts.print-letter')

@php
    $letterDate = $realization->realization_date;
    $receiptCurrency = $realization->currency ?: ($eforms->pluck('currency')->unique()->count() === 1 ? $eforms->first()['currency'] : null);
    $hasCharges = $lines->contains(fn ($line) => $line->charges !== null);
    $money = fn ($amount) => number_format((float) $amount, 2);
    $rateFormat = fn ($rate) => number_format((float) $rate, round((float) $rate, 2) == (float) $rate ? 2 : 4);
@endphp

@section('title', 'Realization Letter - ' . $eforms->pluck('reference')->implode(', '))

@section('content')
    <div class="lh-meta">
        <div class="lh-to">
            To,<br>
            The Manager,<br>
            {{ $bankLabel }},<br>
            {!! nl2br(e($bankAddress ?? '')) !!}
        </div>
        <div class="lh-date">{{ $letterDate->format('F d, Y') }}</div>
    </div>

    <div class="lh-subject">Subject: Adjustment of Export Proceeds</div>

    <p>Dear Sir/Madam,</p>
    <p>Please note below information for adjustment of our Export Proceed:</p>

    <h4>Payment Detail:</h4>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 50px;">S.No</th>
                <th>E-Form / Advance Payment Detail</th>
                <th class="text-right" style="width: 160px;">Amount{{ $receiptCurrency ? ' '.$receiptCurrency : '' }}</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($eforms as $eform)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $eform['reference'] }}<br>{{ $eform['sub_reference'] }}</td>
                    <td class="text-right nowrap">{{ $eform['currency'] }} {{ $money($eform['amount']) }}</td>
                    <td>{{ strtoupper($eform['remarks'] ?? '') }}</td>
                </tr>
            @endforeach
            @if ($receiptCurrency)
                <tr class="total">
                    <td colspan="2" class="text-center"><strong>Total Amount Received</strong></td>
                    <td class="text-right nowrap"><strong>{{ $receiptCurrency }} {{ $money($eforms->sum('amount')) }}</strong></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <h4>Exchange Rate:</h4>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 50px;">S.No</th>
                <th class="text-right">Amount</th>
                <th class="text-right">Exchange Rate</th>
                <th>Exchange Rate Detail</th>
                <th>Forward Contract No.</th>
                @if ($hasCharges)<th class="text-right">Nostro</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-right nowrap">{{ $line->booking?->currency ?? $receiptCurrency }} {{ $money($line['amount']) }}</td>
                    <td class="text-right">{{ $rateFormat($line->rate) }}</td>
                    <td>{{ $line['rate_detail'] }}</td>
                    <td>{{ $line->booking ? ($line->booking->contract_no ?: $line->booking->booking_no) : 'Spot' }}</td>
                    @if ($hasCharges)<td class="text-right nowrap">{{ $line->charges !== null ? $money($line->charges) : '-' }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($adjustments->isNotEmpty())
        <h4>Adjustment Detail:</h4>
        @foreach ($adjustments as $adjustment)
            @php
                $bankAccount = $adjustment->bankAccount;
                $accountText = $bankAccount
                    ? trim(($bankAccount->account_title ? $bankAccount->account_title.' ' : '').'A/C # '.$bankAccount->account_no.' ('.$bankAccount->bank_name.')')
                    : 'account';
            @endphp
            <p class="adjustment">
                {{ $adjustments->count() > 1 ? $loop->iteration.'. ' : '' }}Please transfer {{ $adjustment['currency'] }} {{ $money($adjustment['amount']) }}/-
                against E-Form/G. {{ $adjustment->formE?->form_e_no ?? ($eforms[$adjustment->payment_intimation_id]->form_e_no ?? '') }}
                in our {{ $adjustment['currency'] }} {{ $accountText }}@if (!empty($adjustment['detail'])), {{ lcfirst($adjustment['detail']) }}@endif.
            </p>
        @endforeach
    @endif

    @include('management.layouts.partials.letter-signature')
@endsection
