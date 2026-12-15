@php
    $currency = $booking->currency ?: 'USD';
    $companyName = $company->name ?? 'Company Name';
    $rate = (float) $booking->rate;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Letter - {{ $booking->contract_no ?: $booking->booking_no }}</title>
    @include('management.finance.forward_booking.partials.letter-styles')
</head>
<body class="{{ ($embed ?? false) ? 'embed' : '' }}">
    @unless ($embed ?? false)
    <div class="print-bar">
        <button class="print-btn" onclick="window.print()">Print Letter</button>
    </div>
    @endunless

    <div class="letter">
        <div class="letter-head">
            @if ($company && $company->logo)
                <img src="{{ image_path($company->logo) }}" alt="{{ $companyName }}">
            @else
                <div class="company-name">{{ $companyName }}</div>
            @endif
        </div>

        <div class="date">{{ $booking->booking_date->format('F d, Y') }}</div>

        <div class="to">
            Branch Manager,<br>
            {{ $booking->bank_label }}
            @if ($booking->bank_address)
                <br>{!! nl2br(e($booking->bank_address)) !!}
            @endif
        </div>

        <p>Dear Sir,</p>

        <div class="subject">Subject: Forward Booking Against Export</div>

        <p>
            This is to inform you that we had obtained export exchange forward cover from your treasury.
            The detail of export forward obtain is as below:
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

        <p>Thanking you</p>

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
