<?php

namespace Tests\Feature\Payments;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\ChapaClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChapaSdkTest extends TestCase
{
    use RefreshDatabase;

    public function test_v2_client_initializes_and_verifies_payment(): void
    {
        config()->set('chapa.enabled', true);
        config()->set('chapa.secretKey', 'CHAPA_TEST_PRI_example');

        Http::fake([
            'api.chapa.global/v2/payments/hosted' => Http::response([
                'status' => 'success',
                'message' => 'Payment initiated successfully',
                'data' => ['checkout_url' => 'https://checkout.chapa.global/CH0Vn2VASWCi'],
            ]),
            'api.chapa.global/v2/payments/*/verify' => Http::response([
                'status' => 'success',
                'message' => 'Payment verification result',
                'data' => [
                    'chapa_reference' => 'CH0Vn2VASWCi',
                    'merchant_reference' => 'ADMTEST12345678',
                    'amount' => 10000,
                    'currency' => 'ETB',
                    'status' => 'SUCCESS',
                ],
            ]),
        ]);

        $client = app(ChapaClient::class);

        $init = $client->initialize([
            'tx_ref' => 'ADMTEST12345678',
            'amount' => '100.00',
            'currency' => 'ETB',
        ]);
        $this->assertSame('https://checkout.chapa.global/CH0Vn2VASWCi', data_get($init, 'data.checkout_url'));

        $verify = $client->verify('ADMTEST12345678');
        $this->assertTrue($client->paymentSucceeded($verify, [
            'amount_cents' => 10000,
            'currency' => 'ETB',
            'reference' => 'ADMTEST12345678',
        ]));

        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer CHAPA_TEST_PRI_example')
            && $request->hasHeader('Idempotency-Key', 'ADMTEST12345678')
            && $request['amount'] === 10000);
    }

    public function test_payment_succeeded_allows_chapa_service_fee_but_rejects_underpayment(): void
    {
        $client = app(ChapaClient::class);

        $withFee = [
            'status' => 'success',
            'data' => [
                'status' => 'SUCCESS',
                'amount' => 30750,
                'service_fee' => 750,
                'currency' => 'ETB',
                'merchant_reference' => 'ADMTEST12345678',
            ],
        ];

        $this->assertTrue($client->paymentSucceeded($withFee, [
            'amount_cents' => 30000,
            'currency' => 'ETB',
            'reference' => 'ADMTEST12345678',
        ]));

        $underpaid = $withFee;
        $underpaid['data']['amount'] = 30000; // net 29250 < 30000
        $this->assertFalse($client->paymentSucceeded($underpaid, [
            'amount_cents' => 30000,
            'currency' => 'ETB',
            'reference' => 'ADMTEST12345678',
        ]));
    }

    public function test_official_sdk_validates_webhook_signature(): void
    {
        config()->set('chapa.webhookSecret', 'whsec_test');

        $payload = json_encode(['merchant_reference' => 'ADMTEST12345678', 'event' => 'payment.success']);
        $signature = hash_hmac('sha256', $payload, 'whsec_test');

        $valid = Request::create('/api/payments/chapa/webhook', 'POST', [], [], [], [
            'HTTP_X_CHAPA_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $invalid = Request::create('/api/payments/chapa/webhook', 'POST', [], [], [], [
            'HTTP_X_CHAPA_SIGNATURE' => 'bad',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $client = app(ChapaClient::class);
        $this->assertTrue($client->validateWebhook($valid));
        $this->assertFalse($client->validateWebhook($invalid));
    }

    public function test_order_checkout_and_webhook_use_chapa_v2(): void
    {
        config()->set('chapa.enabled', true);
        config()->set('chapa.secretKey', 'CHAPA_TEST_PRI_example');
        config()->set('chapa.webhookSecret', 'whsec_test');

        Http::fake([
            'api.chapa.global/v2/payments/hosted' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.global/CH0Vn2VASWCi'],
            ]),
            'api.chapa.global/v2/payments/*/verify' => function ($request) {
                $segments = explode('/', trim((string) parse_url($request->url(), PHP_URL_PATH), '/'));

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'chapa_reference' => 'CH0Vn2VASWCi',
                        'merchant_reference' => $segments[2] ?? null,
                        'amount' => 75000,
                        'currency' => 'ETB',
                        'status' => 'SUCCESS',
                    ],
                ]);
            },
        ]);

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = Item::factory()->create([
            'user_id' => $seller->id,
            'status' => ItemStatus::Active,
            'condition' => ItemCondition::Good,
            'price' => 750.00,
        ]);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();

        $this->assertSame('https://checkout.chapa.global/CH0Vn2VASWCi', $create->json('checkout_url'));
        $txRef = $create->json('order.payment_reference');
        $this->assertLessThanOrEqual(20, strlen($txRef));
        $order = Order::findOrFail($create->json('order.id'));

        $payload = json_encode([
            'webhook_type' => 'payment',
            'event' => 'payment.success',
            'status' => 'success',
            'merchant_reference' => $txRef,
            'chapa_reference' => 'CH0Vn2VASWCi',
            'amount' => '75000',
            'currency' => 'ETB',
        ]);
        $signature = hash_hmac('sha256', $payload, 'whsec_test');

        $this->postJson(route('api.payments.chapa.webhook'), json_decode($payload, true), [
            'x-chapa-signature' => $signature,
        ])->assertOk();

        $this->assertSame(Order::STATUS_PAID_HELD, $order->fresh()->status);
        $this->assertSame('CH0Vn2VASWCi', $order->fresh()->provider_transaction_id);
    }

    public function test_webhook_holds_only_item_price_when_chapa_adds_service_fee(): void
    {
        config()->set('chapa.enabled', true);
        config()->set('chapa.secretKey', 'CHAPA_TEST_PRI_example');
        config()->set('chapa.webhookSecret', 'whsec_test');

        Http::fake([
            'api.chapa.global/v2/payments/hosted' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.global/CH0Vn2VASWCi'],
            ]),
            'api.chapa.global/v2/payments/*/verify' => function ($request) {
                $segments = explode('/', trim((string) parse_url($request->url(), PHP_URL_PATH), '/'));

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'chapa_reference' => 'HCSVjD8NoZl5',
                        'merchant_reference' => $segments[2] ?? null,
                        'amount' => 30750,
                        'service_fee' => 750,
                        'currency' => 'ETB',
                        'status' => 'SUCCESS',
                    ],
                ]);
            },
        ]);

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = Item::factory()->create([
            'user_id' => $seller->id,
            'status' => ItemStatus::Active,
            'condition' => ItemCondition::Good,
            'price' => 300.00,
        ]);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $txRef = $create->json('order.payment_reference');

        $payload = json_encode([
            'webhook_type' => 'payment',
            'event' => 'payment.success',
            'status' => 'success',
            'merchant_reference' => $txRef,
            'chapa_reference' => 'HCSVjD8NoZl5',
            'amount' => '30750',
            'service_fee' => '750',
            'currency' => 'ETB',
        ]);

        $this->postJson(route('api.payments.chapa.webhook'), json_decode($payload, true), [
            'x-chapa-signature' => hash_hmac('sha256', $payload, 'whsec_test'),
        ])->assertOk();

        $order = Order::where('payment_reference', $txRef)->firstOrFail();
        $this->assertSame(Order::STATUS_PAID_HELD, $order->status);
        $this->assertSame('300.00', (string) $order->escrow->amount);
    }
}
