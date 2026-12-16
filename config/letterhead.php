<?php

/*
|--------------------------------------------------------------------------
| Company letterhead (header / footer of printed letters)
|--------------------------------------------------------------------------
| Used by the master print layout: resources/views/management/layouts/print-letter.blade.php
| Logo comes from the company record (Company > logo).
|
| "default" applies to every company; "companies" can override any key per company id,
| e.g. 'companies' => [2 => ['legal_name' => '...', 'factory' => [...]]].
*/

return [
    'default' => [
        // Full name under the signature ("For & on Behalf of, ...").
        'legal_name' => 'Meskay & Femtee Trading Company (Private) Limited',

        // Header: logo (path under public/, used when the company has no logo file) with the name under it.
        'logo' => 'management/app-assets/img/meskay-logo.png',
        'brand_title' => 'MESKAY & FEMTEE',
        'brand_subtitle' => 'Trading Company (Pvt) Ltd.',

        'head_office' => [
            'title' => 'Head Office:',
            'lines' => [
                'Saima Trade Tower,',
                'Tower B, Room # 1511, 1512 & 1513,',
                'I.I. Chundrigar Road, Karachi-Pakistan.',
                'Tel: +92-21-32214981-82,',
                '32275349/50/51 Fax: +92-21-32275352',
                'E-mail: info@mft.com.pk',
                'Web: www.mft.com.pk',
            ],
        ],

        'factory' => [
            'title' => 'Factory:',
            'lines' => [
                'Plot No. A-43,',
                'Eastern Industrial Zone,',
                'Port Qasim,',
                'Karachi - Pakistan.',
            ],
        ],

        // Middle of the footer. Logos are paths under public/ (e.g. 'images/letterhead/bureau-veritas.png').
        'certification' => [
            'text' => 'ISO 9001:2008 APPROVED',
            'logos' => [],
        ],
    ],

    'companies' => [
        // 2 => ['legal_name' => 'Other Company (Pvt) Ltd'],
    ],

    /*
    | Letters whose text can be edited and saved (@letterContext type => model of the record).
    | Saving checks that the record exists (for the current company when the model has forCurrentCompany).
    */
    'editable_types' => [
        'forward_booking' => App\Models\Finance\ForwardBooking::class,
        'forward_booking_close_out' => App\Models\Finance\ForwardBooking::class,
        'forward_booking_realization' => App\Models\Finance\ForwardBookingRealization::class,
    ],
];
