{{-- A4 print page for sales documents. Each .page starts on a new sheet; the print dialog opens by itself. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>
    <style>
        @page {
            size: A4;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            color: #000;
            font-size: 12px;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            max-width: 800px;
            margin: 0 auto;
            padding: 15px;
            break-after: page;
        }

        .page:last-child {
            break-after: auto;
        }

        .header {
            display: flex;
            align-items: center;
            gap: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid #222;
        }

        .logo-container {
            flex: 0 0 85px;
            text-align: center;
        }

        .logo-container img {
            width: 100%;
            height: auto;
        }

        .logo-text {
            font-size: 8px;
            font-weight: bold;
            white-space: nowrap;
        }

        .company-info {
            font-size: 10px;
        }

        .title {
            margin: 12px 0;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .title-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .title-bar > * {
            flex: 1;
        }

        .copy-name span {
            display: inline-block;
            border: 2px solid #222;
            padding: 3px 14px;
            font-size: 13px;
            font-weight: bold;
        }

        .iso-code {
            text-align: right;
            font-size: 11px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        th,
        td {
            border: 1px solid #999;
            padding: 6px 9px;
            text-align: left;
            overflow-wrap: anywhere;
        }

        th {
            background: #f0f0f0;
            font-weight: 600;
        }

        tr {
            break-inside: avoid;
        }

        .details {
            table-layout: fixed;
        }

        .details th {
            width: 16%;
        }

        .details td {
            width: 34%;
        }

        .number {
            text-align: right;
        }

        .total td {
            font-weight: bold;
            background: #f0f0f0;
        }

        .signatures {
            table-layout: fixed;
            margin-top: 24px;
            break-inside: avoid;
        }

        .signatures th {
            text-align: center;
        }

        .signatures td {
            height: 60px;
        }

        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        @media print {
            .print-btn {
                display: none;
            }

            .page {
                max-width: 100%;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <button class="print-btn" onclick="window.print()">Print</button>

    <main>
        @yield('content')
    </main>

    <script>
        window.onload = function () {
            setTimeout(function () {
                window.print();
            }, 500);
        };
        window.onafterprint = function () {
            window.close();
        };
    </script>
</body>

</html>
