<?php

namespace App\Services\Payments;

use Chapa\Chapa\Facades\Chapa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Chapa API v2 client for private keys (CHAPA_TEST_... / CHAPA_LIVE_...).
 *
 * Webhook signature verification reuses the official chapa/chapa-laravel
 * SDK (x-chapa-signature HMAC-SHA256 with CHAPA_WEBHOOK_SECRET).
 *
 * @see https://docs.chapa.global/docs/v2/getting-started
 * @see https://github.com/Chapa-Et/chapa-laravel
 */
class ChapaClient
{
    public function enabled(): bool
    {
        return (bool) config('chapa.enabled') && filled(config('chapa.secretKey'));
    }

    /**
     * Unique merchant reference, <= 20 characters as required by Chapa v2.
     */
    public function generateReference(?string $prefix = null): string
    {
        $prefix = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($prefix ?? 'ADM')) ?: 'ADM');
        $prefix = substr($prefix, 0, 6);

        return $prefix.Str::upper(Str::random(12));
    }

    /**
     * Initialize a v2 hosted checkout.
     *
     * @param array<string,mixed> $payload Our normalized payload:
     *        amount (decimal ETB), currency, tx_ref, return_url?, meta?, customization?
     * @return array<string,mixed>
     */
    public function initialize(array $payload): array
    {
        $this->ensureEnabled();

        $reference = (string) ($payload['tx_ref'] ?? $this->generateReference());
        $amountCents = $this->toCents((string) ($payload['amount'] ?? ''));

        $request = [
            'amount' => $amountCents,
            'currency' => (string) ($payload['currency'] ?? config('chapa.currency', 'ETB')),
            'merchant_reference' => $reference,
            'meta' => $payload['meta'] ?? [],
            'customization' => $payload['customization'] ?? [],
        ];

        $returnUrl = $payload['return_url'] ?? config('chapa.return_url');
        if (filled($returnUrl)) {
            $request['return_url'] = $returnUrl;
        }

        $response = Http::withToken((string) config('chapa.secretKey'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('chapa.timeout_seconds', 15))
            ->withHeader('Idempotency-Key', $reference)
            ->post($this->baseUrl().'/payments/hosted', $request);

        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || data_get($json, 'status') !== 'success') {
            throw new RuntimeException('Chapa initialize failed: '.json_encode($json));
        }

        return $json;
    }

    /**
     * Verify a payment by Chapa or merchant reference (v2).
     *
     * @return array<string,mixed>
     */
    public function verify(string $txRef): array
    {
        $this->ensureEnabled();

        $response = Http::withToken((string) config('chapa.secretKey'))
            ->acceptJson()
            ->timeout((int) config('chapa.timeout_seconds', 15))
            ->get($this->baseUrl().'/payments/'.rawurlencode($txRef).'/verify');

        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || data_get($json, 'status') !== 'success') {
            throw new RuntimeException('Chapa verify failed: '.json_encode($json));
        }

        return $json;
    }

    /**
     * Create a full refund for a successful Chapa v2 payment.
     *
     * @return array<string,mixed>
     */
    public function refund(string $paymentReference, string $idempotencyKey, ?string $merchantReference = null, ?string $reason = null): array
    {
        $this->ensureEnabled();

        $payload = [
            'payment_reference' => $paymentReference,
        ];

        if (filled($merchantReference)) {
            $payload['merchant_reference'] = substr($merchantReference, 0, 20);
        }

        if (filled($reason)) {
            $payload['reason'] = Str::limit($reason, 400, '');
        }

        $response = Http::withToken((string) config('chapa.secretKey'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('chapa.timeout_seconds', 15))
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post($this->baseUrl().'/refunds', $payload);

        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || data_get($json, 'status') !== 'success') {
            throw new RuntimeException('Chapa refund failed: '.json_encode($json));
        }

        return $json;
    }

    public function paymentSucceeded(array $verification, array $expected = []): bool
    {
        if (strtoupper((string) data_get($verification, 'data.status', '')) !== 'SUCCESS') {
            return false;
        }

        if (isset($expected['amount_cents'])) {
            // Chapa may charge a service fee on top of the item price
            // (e.g. 30750 cents total = 30000 cents item + 750 cents fee).
            // Only the net amount belongs in escrow; reject underpayment.
            $amountCents = (int) data_get($verification, 'data.amount', -1);
            $serviceFeeCents = (int) (data_get($verification, 'data.service_fee') ?? 0);

            if ($serviceFeeCents < 0 || ($amountCents - $serviceFeeCents) !== (int) $expected['amount_cents']) {
                return false;
            }
        }

        if (isset($expected['currency']) &&
            data_get($verification, 'data.currency') !== $expected['currency']) {
            return false;
        }

        if (isset($expected['reference']) &&
            data_get($verification, 'data.merchant_reference') !== $expected['reference']) {
            return false;
        }

        return true;
    }

    /**
     * Validate incoming webhook using the official SDK's x-chapa-signature check.
     */
    public function validateWebhook(Request $request): bool
    {
        $secret = (string) config('chapa.webhookSecret');
        if ($secret === '') {
            return false;
        }

        // Official SDK check (x-chapa-signature = HMAC-SHA256 of raw body),
        // plus a constant-time comparison as required by Chapa v2 docs.
        return (bool) Chapa::validateWebhook($request)
            && hash_equals(
                hash_hmac('sha256', $request->getContent(), $secret),
                (string) $request->header('x-chapa-signature')
            );
    }

    private function baseUrl(): string
    {
        $base = rtrim((string) config('chapa.base_url', 'https://api.chapa.global'), '/');

        return preg_replace('#/v[12]$#', '', $base).'/v2';
    }

    private function toCents(string $amount): int
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($amount), $matches)) {
            throw new RuntimeException('Invalid monetary amount.');
        }

        return ((int) $matches[1]) * 100 + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function ensureEnabled(): void
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Chapa is not configured.');
        }
    }
}
