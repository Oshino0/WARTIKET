<?php

$production = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [
    // false = Sandbox, true = Production. Keys differ per environment: never mix them.
    'is_production' => $production,

    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),   // safe for the browser (snap.js)
    'server_key' => env('MIDTRANS_SERVER_KEY'),   // server only. Never expose to the frontend.

    // Endpoints follow the environment flag automatically.
    'snap_url' => $production
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
    'api_url' => $production
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com',
    'snap_js_url' => $production
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',

    'timeout' => 20,

    // Estimasi fee per payment_type. Cocokkan dengan tarif di kontrak/MAP akun Anda.
    // vat = PPN 11% ditambahkan di atas tarif.
    'fees' => [
        'bank_transfer' => ['flat' => 4000, 'percent' => 0, 'vat' => true],
        'echannel' => ['flat' => 4000, 'percent' => 0, 'vat' => true],
        'qris' => ['flat' => 0, 'percent' => 0.7, 'vat' => false],
        'gopay' => ['flat' => 0, 'percent' => 2, 'vat' => false],
        'shopeepay' => ['flat' => 0, 'percent' => 2, 'vat' => false],
        'credit_card' => ['flat' => 2000, 'percent' => 2.9, 'vat' => true],
        'cstore' => ['flat' => 5000, 'percent' => 0, 'vat' => true],
    ],
];
