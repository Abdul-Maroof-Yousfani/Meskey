@extends('management.layouts.print-letter')

@php
    $currency = $booking->currency ?: 'USD';
    $isExpired = \Carbon\Carbon::parse($booking->expiry_date)->endOfDay()->lt($closeOutDate->copy()->endOfDay());
    $remarks = rtrim(trim((string) $remarks), '.,; ');
    $contractRef = $booking->contract_no ?: $booking->booking_no;
@endphp

@section('title', 'Close Out Letter - ' . $contractRef)

@section('content')
    <div class="lh-meta">
        <div class="lh-to">
            To,<br>
            {{ $booking->bank_label }},<br>
            {!! nl2br(e($booking->bank_address ?? '')) !!}
        </div>
        <div class="lh-date">{{ $closeOutDate->format('F d, Y') }}</div>
    </div>

    <div class="lh-subject">Subject: Request for Close Out &ndash; Forward Contract No. {{ $contractRef }}</div>

    <p>Dear Sir/Madam,</p>

    <p>
        This is to inform you that an amount of {{ $currency }} {{ number_format($closeOutAmount, 2) }}
        under our forward contract ref. no. {{ $contractRef }}
        {{ $isExpired ? 'has expired' : 'remains unutilized' }}.
    </p>

    {{-- "Due to shipment delays, we have closed out ..." --}}
    <p>
        {{ $remarks !== '' ? $remarks . ', we' : 'We' }} have closed out the said amount at the prevailing spot rate of {{ number_format($spotRate, 2) }}.
    </p>

    <p>Kindly proceed with the close out of the {{ $isExpired ? 'expired ' : '' }}forward booking and advise us on documentation required.</p>

    @include('management.layouts.partials.letter-signature')
@endsection
