@php
    $companyName = $company->name ?? 'Company Name';
    $letterDate = $realization->realization_date;
    $receiptCurrency = $realization->currency ?: ($eforms->pluck('currency')->unique()->count() === 1 ? $eforms->first()['currency'] : null);
    $hasCharges = $lines->contains(fn ($line) => $line->charges !== null);
    $money = fn ($amount) => number_format((float) $amount, 2);
    $rateFormat = fn ($rate) => number_format((float) $rate, round((float) $rate, 2) == (float) $rate ? 2 : 4);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Realization Letter - {{ $eforms->pluck('reference')->implode(', ') }}</title>
    <style>
        @page { size: A4; margin: 16mm 18mm; }
        body { margin: 0; font-family: Arial, sans-serif; font-size: 14px; line-height: 1.5; color: #000; background: #fff; }
        .print-bar { padding: 10px; text-align: center; background: #eef2f7; border-bottom: 1px solid #cbd5e1; margin-bottom: 20px; }
        .print-btn { border: 0; background: #1d4ed8; color: #fff; padding: 8px 24px; font-weight: 700; cursor: pointer; font-size: 14px; }
        .letter { max-width: 760px; margin: 0 auto; padding: 0 20px 40px; }
        .letter-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 26px; }
        .letter-head img { max-width: 160px; max-height: 100px; }
        .letter-head .company-name { font-size: 20px; font-weight: 700; text-transform: uppercase; }
        .meta { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 22px; }
        .date { font-weight: 700; white-space: nowrap; }
        p { margin: 0 0 14px; }
        h4 { margin: 22px 0 8px; font-size: 14px; text-transform: uppercase; text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
        th { background: #f2f2f2; font-size: 13px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .adjustment { margin-bottom: 8px; text-align: justify; }
        .signature { margin-top: 60px; }
        .footer { margin-top: 50px; padding-top: 10px; border-top: 1px solid #000; font-size: 11px; line-height: 1.4; }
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

        <div class="meta">
            <div>
                The Manager,<br>
                {{ $bankLabel }}<br>
                {!! nl2br(e($bankAddress ?? '')) !!}
            </div>
            <div class="date">{{ $letterDate->format('F d, Y') }}</div>
        </div>

        <p>Dear Sir,</p>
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
                    <tr>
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
                        <td>{{ $line->booking ? ($line->booking->contract_no ?: $line->booking->booking_no) : 'Self' }}</td>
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
                    against E-Form/G. {{ $eforms[$adjustment->payment_intimation_id]->form_e_no ?? '' }}
                    in our {{ $adjustment['currency'] }} {{ $accountText }}@if (!empty($adjustment['detail'])), {{ lcfirst($adjustment['detail']) }}@endif.
                </p>
            @endforeach
        @endif

        <p style="margin-top: 26px;">Thanks &amp; Regards,</p>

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
