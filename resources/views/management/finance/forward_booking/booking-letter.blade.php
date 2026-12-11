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
    <style>
        @page { size: A4; margin: 18mm 20mm; }
        body { margin: 0; font-family: Arial, sans-serif; font-size: 15px; line-height: 1.6; color: #000; background: #fff; }
        .print-bar { padding: 10px; text-align: center; background: #eef2f7; border-bottom: 1px solid #cbd5e1; margin-bottom: 20px; }
        .print-btn { border: 0; background: #1d4ed8; color: #fff; padding: 8px 24px; font-weight: 700; cursor: pointer; font-size: 14px; }
        .letter { max-width: 760px; margin: 0 auto; padding: 0 20px 40px; }
        .letter-head { min-height: 90px; margin-bottom: 6px; }
        .letter-head img { max-width: 170px; max-height: 110px; }
        .letter-head .company-name { font-size: 22px; font-weight: 700; text-transform: uppercase; }
        .date { margin-bottom: 26px; }
        .to { margin-bottom: 22px; }
        .subject { font-weight: 700; text-transform: uppercase; margin: 0 0 22px; }
        p { margin: 0 0 18px; text-align: justify; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0 34px; }
        th, td { border: 1px solid #000; padding: 8px 10px; text-align: center; white-space: nowrap; }
        th { font-weight: 600; }
        .signature { margin-top: 70px; }
        .footer { margin-top: 60px; padding-top: 10px; border-top: 1px solid #000; font-size: 11px; line-height: 1.4; }
        body.embed .letter { padding: 24px 28px; }
        @media print {
            .print-bar { display: none; }
            .letter, body.embed .letter { padding: 0; }
        }
    </style>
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

        <table>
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
