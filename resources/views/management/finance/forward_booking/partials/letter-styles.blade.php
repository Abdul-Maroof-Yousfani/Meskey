{{-- One look for every Forward Booking / Booking Realization letter (booking, realization, close out). --}}
<style>
    @page { size: A4; margin: 15mm 18mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.5; color: #000; background: #fff;
        -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    .print-bar { padding: 10px; text-align: center; background: #eef2f7; border-bottom: 1px solid #cbd5e1; margin-bottom: 20px; }
    .print-btn { border: 0; background: #1d4ed8; color: #fff; padding: 8px 24px; font-weight: 700; cursor: pointer; font-size: 13px; border-radius: 4px; }

    .letter { max-width: 760px; margin: 0 auto; padding: 0 20px 40px; }
    .letter-head { display: flex; justify-content: space-between; align-items: flex-start; min-height: 80px; margin-bottom: 22px; }
    .letter-head img { max-width: 160px; max-height: 100px; }
    .letter-head .company-name { font-size: 18px; font-weight: 700; text-transform: uppercase; }

    .meta { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; margin-bottom: 20px; }
    .date { font-weight: 700; white-space: nowrap; }
    .to { margin-bottom: 20px; }
    .subject { font-weight: 700; text-transform: uppercase; margin: 0 0 16px; }

    p { margin: 0 0 12px; text-align: justify; }
    h4 { margin: 18px 0 6px; font-size: 13px; text-transform: uppercase; text-decoration: underline; page-break-after: avoid; }

    /* Tables */
    table { width: 100%; border-collapse: collapse; margin: 4px 0 16px; font-size: 12px; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    th, td { border: 1px solid #000; padding: 5px 8px; vertical-align: middle; text-align: left; }
    th { background: #f2f2f2; font-weight: 700; }
    table.table-center th, table.table-center td { text-align: center; white-space: nowrap; }
    tr.total td { font-weight: 700; background: #fafafa; }
    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
    .nowrap { white-space: nowrap; }

    .adjustment { margin-bottom: 6px; }
    .signature { margin-top: 50px; page-break-inside: avoid; }
    .footer { margin-top: 40px; padding-top: 8px; border-top: 1px solid #000; font-size: 10px; line-height: 1.4; text-align: center; }

    body.embed .letter { padding: 24px 28px; }
    @media print {
        .print-bar { display: none; }
        .letter, body.embed .letter { max-width: none; padding: 0; }
    }
</style>
