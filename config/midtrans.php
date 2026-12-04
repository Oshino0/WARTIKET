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
];
