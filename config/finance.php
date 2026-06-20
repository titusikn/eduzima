<?php

return [
    'currency' => env('FINANCE_CURRENCY', 'NGN'),
    'currency_symbol' => env('FINANCE_CURRENCY_SYMBOL', '₦'),

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'enabled' => env('PAYSTACK_ENABLED', false),
    ],

    'flutterwave' => [
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY'),
        'enabled' => env('FLUTTERWAVE_ENABLED', false),
    ],

    // Parent school fees: bank transfer by default. Set SCHOOL_FEE_ONLINE_PAYMENTS=true to allow Paystack/Flutterwave.
    'school_fee_online_payments' => env('SCHOOL_FEE_ONLINE_PAYMENTS', false),
];
