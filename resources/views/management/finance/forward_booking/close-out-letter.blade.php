@php
    $currency = $booking->currency ?: 'USD';
    $companyName = $company->name ?? 'Company Name';
    $isExpired = \Carbon\Carbon::parse($booking->expiry_date)->endOfDay()->lt($closeOutDate->copy()->endOfDay());
    $remarks = trim((string) $remarks);
    $contractRef = $booking->contract_no ?: $booking->booking_no;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Close Out Letter - {{ $contractRef }}</title>
    @include('management.finance.forward_booking.partials.letter-styles')
</head>
<body>
    <div class="print-bar">
        <button class="print-btn" onclick="window.print()">Print Letter</button>
    </div>

    <div class="letter">
        <div class="letter-head">
            @if ($company && $company->logo)
                <img src="{{ image_path($company->logo) }}" alt="{{ $companyName }}">
            @else
                <div class="company-name">{{ $companyName }}</div>
            @endif
        </div>

        <div class="meta">
            <div>
                <strong>To,</strong><br><br>
                {{ $booking->bank_label }}<br>
                {!! nl2br(e($booking->bank_address ?? '')) !!}
            </div>
            <div class="date">{{ $closeOutDate->format('F d, Y') }}</div>
        </div>

        <div class="subject">Subject: Request for Close Out &ndash; Forward Contract No. {{ $contractRef }}</div>

        <p>Dear Sir/Madam,</p>

        <p>
            This is to inform you that an amount of {{ $currency }} {{ number_format($closeOutAmount, 2) }}
            under our forward contract ref. no. {{ $contractRef }}
            {{ $isExpired ? 'has expired' : 'remains unutilized' }}.
        </p>

        <p>
            @if ($remarks !== '')
                {{ \Illuminate\Support\Str::finish($remarks, '.') }}
            @endif
            We have closed out the said amount at the prevailing spot rate of {{ number_format($spotRate, 2) }}.
        </p>

        <p>Kindly proceed with the close out of the {{ $isExpired ? 'expired ' : '' }}forward booking and advise us on documentation required.</p>

        <p>Thanks &amp; Regards,</p>

        <div class="signature">
            ______________________<br>
            For &amp; on Behalf of,<br>
            {{ $companyName }}
        </div>

        @if ($company && ($company->address || $company->phone || $company->email))
            <div class="footer">
                @if ($company->address)<div>{{ $company->address }}</div>@endif
                <div>
                    @if ($company->phone)Tel: {{ $company->phone }}@endif
                    @if ($company->phone && $company->email) &nbsp;|&nbsp; @endif
                    @if ($company->email)Email: {{ $company->email }}@endif
                </div>
            </div>
        @endif
    </div>
</body>
</html>
