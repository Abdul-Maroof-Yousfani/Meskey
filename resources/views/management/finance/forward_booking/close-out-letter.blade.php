@extends('management.layouts.print-letter')

@php
    $currency = $booking->currency ?: 'USD';
    $isExpired = \Carbon\Carbon::parse($booking->expiry_date)->endOfDay()->lt($closeOutDate->copy()->endOfDay());
    $remarks = rtrim(trim((string) $remarks), '.,; ');
    $contractRef = $booking->contract_no ?: $booking->booking_no;
@endphp

{{-- Text parts can be edited and saved on the letter (Edit Text). --}}
@letterContext('forward_booking_close_out', $booking->id)

@section('title', 'Close Out Letter - ' . $contractRef)

@section('content')
    <div class="lh-meta">
        @letterText('to', 'div', 'lh-to')
            To,<br>
            {{ $booking->bank_label }},<br>
            {!! nl2br(e($booking->bank_address ?? '')) !!}
        @endLetterText
        @letterText('date', 'div', 'lh-date')
            {{ $closeOutDate->format('F d, Y') }}
        @endLetterText
    </div>

    @letterText('subject', 'div', 'lh-subject')
        Subject: Request for Close Out &ndash; Forward Contract No. {{ $contractRef }}
    @endLetterText

    {{-- "Due to shipment delays, we have closed out ..." --}}
    @letterText('body')
        <p>Dear Sir/Madam,</p>
        <p>
            This is to inform you that an amount of {{ $currency }} {{ number_format($closeOutAmount, 2) }}
            under our forward contract ref. no. {{ $contractRef }}
            {{ $isExpired ? 'has expired' : 'remains unutilized' }}.
        </p>
        <p>
            {{ $remarks !== '' ? $remarks . ', we' : 'We' }} have closed out the said amount at the prevailing spot rate of {{ number_format($spotRate, 2) }}.
        </p>
        <p>Kindly proceed with the close out of the {{ $isExpired ? 'expired ' : '' }}forward booking and advise us on documentation required.</p>
    @endLetterText

    @include('management.layouts.partials.letter-signature')
@endsection
