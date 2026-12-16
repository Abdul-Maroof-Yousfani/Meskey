@extends('management.layouts.print-letter')

@php
    $currency = $booking->currency ?: 'USD';
    $rate = (float) $booking->rate;
@endphp

@section('title', 'Booking Letter - ' . ($booking->contract_no ?: $booking->booking_no))

@section('content')
    <div class="lh-meta">
        <div class="lh-to">
            To,<br>
            The Branch Manager,<br>
            {{ $booking->bank_label }},<br>
            {!! nl2br(e($booking->bank_address ?? '')) !!}
        </div>
        <div class="lh-date">{{ $booking->booking_date->format('F d, Y') }}</div>
    </div>

    <div class="lh-subject">Subject: Forward Booking Against Export</div>

    <p>Dear Sir/Madam,</p>

    <p>
        This is to inform you that we have obtained export exchange forward cover from your treasury.
        The detail of the export forward obtained is as below:
    </p>

    <table class="table-center">
        <thead>
            <tr>
                <th>Date</th>
                <th>{{ $currency }} Amount</th>
                <th>Option Date</th>
                <th>Expiry Date</th>
                <th>Rate</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $booking->booking_date->format('F d, Y') }}</td>
                <td>{{ number_format((float) $booking->amount, 2) }}</td>
                <td>{{ strtoupper($booking->option_date->format('d-M-Y')) }}</td>
                <td>{{ strtoupper($booking->expiry_date->format('d-M-Y')) }}</td>
                <td>{{ number_format($rate, round($rate, 2) == $rate ? 2 : 4) }}</td>
            </tr>
        </tbody>
    </table>

    @include('management.layouts.partials.letter-signature', ['closing' => 'Thanking you,'])
@endsection
