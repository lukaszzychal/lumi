<?php

return [
    // Public demo: one-click demo logins and the demo banner. Off for a real installation.
    'demo' => (bool) env('LUMI_DEMO', false),

    // Password of the public demo accounts. Public on purpose (docs/DEMO-ACCESS), used nowhere else.
    'demo_password' => 'lumi-demo',

    'sms' => [
        // sandbox: messages go to the demo outbox only; smsapi: switched-off stub for a real Polish provider.
        'gateway' => env('SMS_GATEWAY', 'sandbox'),
    ],

    // Stripe price ids (test mode) for each plan; empty until the sandbox is configured.
    'stripe_prices' => [
        'start' => env('STRIPE_PRICE_START'),
        'salon' => env('STRIPE_PRICE_SALON'),
        'siec' => env('STRIPE_PRICE_SIEC'),
    ],

    // Per-IP budget for one-click demo logins.
    'demo_logins_per_minute' => (int) env('LUMI_DEMO_LOGINS_PER_MINUTE', 30),

    // Private platform admin created by the seeder only when both are set (server .env, never in git).
    'admin_email' => env('LUMI_ADMIN_EMAIL'),
    'admin_password' => env('LUMI_ADMIN_PASSWORD'),
];
