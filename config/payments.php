<?php

return [
    'gateways' => [
        'credit_card' => [
            'key' => env('PAYMENT_CREDIT_CARD_KEY'),
            'secret' => env('PAYMENT_CREDIT_CARD_SECRET'),
        ],
        'paypal' => [
            'key' => env('PAYMENT_PAYPAL_KEY'),
            'secret' => env('PAYMENT_PAYPAL_SECRET'),
        ],
    ],
];
