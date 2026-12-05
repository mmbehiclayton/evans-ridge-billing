<?php
// Copy to config.php and edit. config.php is never committed.
return [
    'base_url'    => 'https://receipts.evans-ridge.com', // used in the QR code
    'force_https' => true,                               // false only for local testing
    'db_path'     => __DIR__ . '/storage/app.sqlite',

    'company' => [
        'name'    => 'Evans Ridge Real Estate',          // confirm the legal name
        'address' => 'Naivasha, Nakuru County, Kenya',
        'phone'   => '+254 710 452 343',
        'email'   => 'info@evans-ridge.com',             // confirm the address
        'kra_pin' => '',
        'logo'    => '',                                 // blank uses public/assets/logo.png if present
        // Brand colours default to those on evans-ridge.com. Uncomment to override.
        // 'primary' => '#061539',
        // 'accent'  => '#cf9724',
        'receipt_note' => 'This is a payment receipt. It is not a tax invoice.',
    ],

    'smtp' => [
        'host'       => '',                              // e.g. mail.evans-ridge.com
        'port'       => 465,
        'secure'     => 'ssl',                           // 'ssl' (465) or 'tls' (587)
        'username'   => '',
        'password'   => '',
        'from_email' => 'receipts@evans-ridge.com',
        'from_name'  => 'Evans Ridge Real Estate',
    ],
];
