<?php

return [
    'terms_version' => env('PBRC_TERMS_VERSION', '2026-12-10'),
    'privacy_version' => env('PBRC_PRIVACY_VERSION', '2026-12-10'),
    'retention_days' => 90,
    'gateway_estimates' => [
        'qris' => ['percent' => env('PBRC_GATEWAY_QRIS_PERCENT'), 'fixed' => env('PBRC_GATEWAY_QRIS_FIXED')],
        'gopay' => ['percent' => env('PBRC_GATEWAY_GOPAY_PERCENT'), 'fixed' => env('PBRC_GATEWAY_GOPAY_FIXED')],
        'shopeepay' => ['percent' => env('PBRC_GATEWAY_SHOPEEPAY_PERCENT'), 'fixed' => env('PBRC_GATEWAY_SHOPEEPAY_FIXED')],
        'bank_transfer' => ['percent' => env('PBRC_GATEWAY_VA_PERCENT'), 'fixed' => env('PBRC_GATEWAY_VA_FIXED')],
        'echannel' => ['percent' => env('PBRC_GATEWAY_VA_PERCENT'), 'fixed' => env('PBRC_GATEWAY_VA_FIXED')],
        'cstore' => ['percent' => env('PBRC_GATEWAY_CSTORE_PERCENT'), 'fixed' => env('PBRC_GATEWAY_CSTORE_FIXED')],
        'credit_card' => ['percent' => env('PBRC_GATEWAY_CARD_PERCENT'), 'fixed' => env('PBRC_GATEWAY_CARD_FIXED')],
    ],
];
