@extends('management.layouts.print-letter')

@php
    $currency = $booking->currency ?: 'USD';
    $rate = (float) $booking->rate;
@endphp

{{-- Text parts can be edited and saved on the letter (Edit Text); the table stays as booked. --}}
@letterContext('forward_booking', $booking->id)

@section('title', 'Booking Letter - ' . ($booking->contract_no ?: $booking->booking_no))

@section('content')
    <div class="lh-meta">
        @letterText('to', 'div', 'lh-to')
            To,<br>
            The Branch Manager,<br>
            {{ $booking->bank_label }},<br>
            {!! nl2br(e($booking->bank_address ?? '')) !!}
        @endLetterText
        @letterText('date', 'div', 'lh-date')
            {{ $booking->booking_date->format('F d, Y') }}
        @endLetterText
    </div>

    @letterText('subject', 'div', 'lh-subject')
        Subject: Forward Booking Against Export
    @endLetterText

    @letterText('body')
        <p>Dear Sir/Madam,</p>
        <p>
            This is to inform you that we have obtained export exchange forward cover from your treasury.
            The detail of the export forward obtained is as below:
        </p>
    @endLetterText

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
