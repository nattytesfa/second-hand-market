<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chapa API v2 (CHAPA_TEST_... / CHAPA_LIVE_... private keys)
    |--------------------------------------------------------------------------
    |
    | ChapaClient calls v2 endpoints directly because the official
    | chapa/chapa-laravel package targets v1. Its webhook signature helper is
    | still reused for x-chapa-signature validation. Keep CHAPA_ENABLED=false
    | until real keys are set in .env.
    |
    */

    'enabled' => (bool) env('CHAPA_ENABLED', false),

    // Keys expected by Chapa\Chapa\Chapa (chapa/chapa-laravel).
    'secretKey' => env('CHAPA_SECRET_KEY'),
    'webhookSecret' => env('CHAPA_WEBHOOK_SECRET'),

    // Kept as aliases for code using snake_case config lookups.
    'secret_key' => env('CHAPA_SECRET_KEY'),
    'public_key' => env('CHAPA_PUBLIC_KEY'),
    'webhook_secret' => env('CHAPA_WEBHOOK_SECRET'),

    'base_url' => rtrim((string) env('CHAPA_BASE_URL', 'https://api.chapa.global'), '/'),

    'currency' => env('CHAPA_CURRENCY', 'ETB'),

    // Legacy v1 field; v2 does not call callback_url (use webhooks instead).
    'callback_url' => env('CHAPA_CALLBACK_URL'),

    // HTTPS URL the customer returns to after the Chapa receipt (v2).
    'return_url' => env('CHAPA_RETURN_URL'),

    // Server-to-server webhook endpoint registered with Chapa.
    'webhook_url' => env('CHAPA_WEBHOOK_URL'),

    // Optional: reject webhooks whose "mode" does not match this environment.
    'mode' => env('CHAPA_MODE'),

    // Minutes before an unpaid order is considered expired and freed.
    'pending_order_ttl_minutes' => (int) env('CHAPA_PENDING_ORDER_TTL_MINUTES', 30),

    // Days to retain authenticated webhook delivery hashes for replay protection.
    'webhook_delivery_retention_days' => (int) env('CHAPA_WEBHOOK_DELIVERY_RETENTION_DAYS', 7),

    'timeout_seconds' => (int) env('CHAPA_TIMEOUT_SECONDS', 15),

];
