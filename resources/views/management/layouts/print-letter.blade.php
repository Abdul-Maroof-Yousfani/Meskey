{{--
    Master print layout: company letterhead (header + footer on every printed page).

    Use from any module:
        @extends('management.layouts.print-letter')
        @section('title', 'Close Out Letter')
        @section('content')
            ... letter body ...
            @include('management.layouts.partials.letter-signature')
        @endsection

    Optional: $company (defaults to the current company), $embed (true = no print bar, e.g. inside an iframe),
    @push('letter-styles') for page-specific CSS.
    Header/footer text: config/letterhead.php
--}}
@php
    $letterhead = \App\Support\Letterhead::for($company ?? null);
    $embed = $embed ?? false;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Letter')</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e9edf2; color: #000; font-family: Calibri, Carlito, "Segoe UI", Arial, sans-serif; font-size: 14px; line-height: 1.55;
            -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body.embed { background: #fff; }

        /* Print button (screen only) */
        .lh-print-bar { padding: 10px; text-align: center; background: #f8fafc; border-bottom: 1px solid #cbd5e1; margin-bottom: 18px; }
        .lh-print-btn { border: 0; background: #1d4ed8; color: #fff; padding: 8px 26px; font-weight: 700; font-size: 13px; cursor: pointer; border-radius: 4px; }

        /* A4 sheet on screen */
        .lh-sheet { width: 210mm; min-height: 297mm; margin: 0 auto 24px; background: #fff; box-shadow: 0 2px 14px rgba(0, 0, 0, .18);
            display: flex; flex-direction: column; }
        body.embed .lh-sheet { box-shadow: none; margin-bottom: 0; }

        /* ---------- Header ---------- */
        .lh-header { width: 100%; background: #fff; }
        .lh-topbar { height: 3mm; background: linear-gradient(to bottom, #a3a3a3, #5f5f5f); }
        .lh-brand { padding: 6mm 22mm 0; display: inline-block; text-align: center; }
        .lh-brand img { display: block; margin: 0 auto 1mm; max-height: 20mm; max-width: 60mm; }
        .lh-brand .lh-name { font-size: 20px; font-weight: 800; text-transform: uppercase; color: #4a4a4a; letter-spacing: .5px; line-height: 1.1; font-family: Arial, sans-serif; }
        .lh-brand .lh-subname { font-size: 11px; color: #4a4a4a; font-family: Arial, sans-serif; }
        .lh-rule { margin: 3mm 12mm 0; border-top: 1px dotted #9a9a9a; }

        /* ---------- Footer ---------- */
        .lh-footer { width: 100%; background: #fff; padding-top: 3mm; }
        .lh-footer-cols { display: flex; justify-content: space-between; align-items: flex-end; gap: 6mm; padding: 0 12mm; }
        .lh-address { font-size: 9.5px; line-height: 1.38; color: #222; }
        .lh-address div { position: relative; padding-left: 11px; }
        .lh-address div::before { content: ""; position: absolute; left: 0; top: 2px; width: 7px; height: 7px; background: #4a4a4a; }
        .lh-address div:nth-child(n+5)::before { background: #7a7a7a; }
        .lh-address div:nth-child(n+7)::before { background: #a8a8a8; }
        .lh-address .lh-title { font-weight: 700; }
        .lh-cert { text-align: center; font-size: 11px; font-weight: 700; letter-spacing: .6px; color: #222; }
        .lh-cert img { max-height: 13mm; margin: 0 1.5mm 1.5mm; vertical-align: bottom; }
        .lh-bottombar { height: 6mm; margin-top: 3mm;
            background:
                repeating-linear-gradient(120deg, #fff 0 2px, transparent 2px 7px) right / 24mm 100% no-repeat,
                linear-gradient(to bottom, #8c8c8c, #2f2f2f); }

        /* ---------- Body ---------- */
        .lh-body { width: 100%; border-collapse: collapse; flex: 1; }
        .lh-body > thead > tr > td, .lh-body > tbody > tr > td, .lh-body > tfoot > tr > td { padding: 0; border: 0; }
        .lh-header-space, .lh-footer-space { display: none; }
        .lh-content { padding: 10mm 22mm 8mm; }

        /* Letter content */
        .lh-content p { margin: 0 0 12px; text-align: justify; }
        .lh-content .lh-meta { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; margin-bottom: 18px; }
        .lh-content .lh-date { white-space: nowrap; }
        .lh-content .lh-to { line-height: 1.75; }
        .lh-content .lh-subject { font-weight: 700; margin: 0 0 16px; }
        .lh-content h4 { margin: 16px 0 6px; font-size: 14px; text-transform: uppercase; text-decoration: underline; page-break-after: avoid; }
        .lh-content table { width: 100%; border-collapse: collapse; margin: 4px 0 16px; font-size: 12.5px; }
        .lh-content table thead { display: table-header-group; }
        .lh-content table tr { page-break-inside: avoid; }
        .lh-content table th, .lh-content table td { border: 1px solid #000; padding: 5px 8px; vertical-align: middle; text-align: left; }
        .lh-content table th { background: #f2f2f2; font-weight: 700; }
        .lh-content table.table-center th, .lh-content table.table-center td { text-align: center; white-space: nowrap; }
        .lh-content tr.total td { font-weight: 700; background: #fafafa; }
        .lh-content .text-right { text-align: right !important; }
        .lh-content .text-center { text-align: center !important; }
        .lh-content .nowrap { white-space: nowrap; }
        .lh-signature { margin-top: 10px; page-break-inside: avoid; }
        .lh-signature .lh-sign-space { height: 20mm; }

        /* ---------- Print: header and footer repeat on every page ---------- */
        @media print {
            body, body.embed { background: #fff; }
            .lh-print-bar { display: none; }
            .lh-sheet { width: auto; min-height: 0; margin: 0; box-shadow: none; display: block; }
            .lh-header { position: fixed; top: 0; left: 0; right: 0; }
            .lh-footer { position: fixed; bottom: 0; left: 0; right: 0; }
            .lh-header-space { display: block; height: 46mm; }
            .lh-footer-space { display: block; height: 44mm; }
            .lh-content { padding: 4mm 22mm 0; }
        }
    </style>
    @stack('letter-styles')
</head>
<body class="{{ $embed ? 'embed' : '' }}">
    @unless ($embed)
        <div class="lh-print-bar">
            <button type="button" class="lh-print-btn" onclick="window.print()">Print Letter</button>
        </div>
    @endunless

    <div class="lh-sheet">
        <header class="lh-header">
            <div class="lh-topbar"></div>
            <div class="lh-brand">
                @if ($letterhead['logo'])
                    <img src="{{ $letterhead['logo'] }}" alt="{{ $letterhead['short_name'] }}">
                @endif
                @if (!empty($letterhead['brand_title']) || !$letterhead['logo'])
                    <div class="lh-name">{{ $letterhead['brand_title'] ?? $letterhead['short_name'] }}</div>
                @endif
                @if (!empty($letterhead['brand_subtitle']))
                    <div class="lh-subname">{{ $letterhead['brand_subtitle'] }}</div>
                @endif
            </div>
            <div class="lh-rule"></div>
        </header>

        {{-- thead / tfoot spacers keep the content clear of the fixed header and footer on every printed page --}}
        <table class="lh-body">
            <thead><tr><td><div class="lh-header-space"></div></td></tr></thead>
            <tbody><tr><td><main class="lh-content">@yield('content')</main></td></tr></tbody>
            <tfoot><tr><td><div class="lh-footer-space"></div></td></tr></tfoot>
        </table>

        <footer class="lh-footer">
            <div class="lh-footer-cols">
                <div class="lh-address">
                    @if (!empty($letterhead['head_office']['lines']))
                        <div class="lh-title">{{ $letterhead['head_office']['title'] ?? '' }}</div>
                        @foreach ($letterhead['head_office']['lines'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    @endif
                </div>
                <div class="lh-cert">
                    @foreach ($letterhead['certification']['logos'] ?? [] as $logo)
                        <img src="{{ asset($logo) }}" alt="">
                    @endforeach
                    @if (!empty($letterhead['certification']['text']))
                        <div>{{ $letterhead['certification']['text'] }}</div>
                    @endif
                </div>
                <div class="lh-address">
                    @if (!empty($letterhead['factory']['lines']))
                        <div class="lh-title">{{ $letterhead['factory']['title'] ?? '' }}</div>
                        @foreach ($letterhead['factory']['lines'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    @endif
                </div>
            </div>
            <div class="lh-bottombar"></div>
        </footer>
    </div>
</body>
</html>
