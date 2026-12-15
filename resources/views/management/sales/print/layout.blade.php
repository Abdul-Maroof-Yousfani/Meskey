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

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            color: #000;
            font-size: 12px;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 10px;
            box-sizing: border-box;
            background: white;
            break-after: page;
        }

        .page:last-child {
            break-after: auto;
        }

        /* Company header */
        .header {
            display: flex;
            align-items: flex-start;
            margin-bottom: 5px;
        }

        .logo-container {
            width: 80px;
            text-align: center;
        }

        .logo-container img {
            width: 100%;
            height: auto;
        }

        .logo-text {
            font-size: 8px;
            margin-top: 2px;
            font-weight: bold;
        }

        .company-info {
            flex-grow: 1;
            padding-left: 15px;
        }

        .info-row {
            display: flex;
            margin-bottom: 2px;
        }

        .info-label {
            font-weight: bold;
            text-decoration: underline;
            min-width: 80px;
            font-size: 9px;
        }

        .info-content {
            font-size: 9px;
            padding-left: 5px;
        }

        .contact-details {
            font-size: 8.5px;
            margin-top: 5px;
            border-top: 1px solid #000;
            padding-top: 2px;
        }

        /* Gate pass */
        .iso-code {
            text-align: right;
            font-weight: bold;
            font-size: 11px;
            margin-top: -10px;
        }

        .pass-title-section {
            text-align: center;
            margin: 20px 0;
        }

        .pass-title {
            font-size: 18px;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .pass-subtitle {
            font-size: 14px;
            font-weight: bold;
            margin-top: 5px;
        }

        .main-content {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 40px;
            margin-top: 30px;
        }

        .field-row {
            display: flex;
            margin-bottom: 12px;
            align-items: baseline;
        }

        .field-row .field-label {
            font-weight: bold;
            min-width: 120px;
        }

        .field-row .field-value {
            flex-grow: 1;
        }

        /* Loading slip */
        .slip {
            font-size: 11px;
            line-height: normal;
        }

        .slip-title-container {
            text-align: right;
            margin-top: -15px;
        }

        .slip-title {
            display: inline-block;
            border: 1px solid #000;
            padding: 3px 15px;
            font-weight: bold;
            font-size: 11px;
            background-color: #fff;
        }

        .main-grid,
        .totals-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 10px;
        }

        .field-group {
            display: flex;
            align-items: center;
            margin-bottom: 4px;
        }

        .field-group .field-label {
            min-width: 90px;
            font-weight: bold;
        }

        .slip .field-value {
            flex-grow: 1;
            border: 1px solid #ccc;
            padding: 3px 8px;
            min-height: 14px;
            background-color: #fff;
        }

        .stacks-section {
            margin-top: 20px;
        }

        .section-title {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .do-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .do-table th,
        .do-table td {
            border: 1px solid #ccc;
            padding: 3px 8px;
            text-align: left;
        }

        .do-table .number {
            text-align: right;
        }

        .do-table .total td {
            font-weight: bold;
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
            z-index: 1000;
        }

        @media screen and (max-width: 767.98px) {
            .main-content {
                grid-template-columns: 1fr;
                gap: 0;
                margin-top: 15px;
            }

            .field-row .field-value {
                min-width: 0;
                word-break: break-word;
            }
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
