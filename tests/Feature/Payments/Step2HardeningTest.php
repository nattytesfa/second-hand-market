<?php

namespace Tests\Feature\Payments;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Step2HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('chapa.enabled', false);
        config()->set('chapa.secretKey', null);
        config()->set('chapa.webhookSecret', null);
        config()->set('chapa.mode', null);
    }

    public function test_releasing_escrow_marks_item_sold(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->listing($seller);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $order = Order::findOrFail($create->json('order.id'));

        $this->postJson(route('api.payments.chapa.webhook'), [
            'tx_ref' => $order->payment_reference,
            'status' => 'success',
        ])->assertOk();

        $this->actingAs($buyer)->postJson(route('api.orders.confirm-receipt', $order))->assertOk();

        $this->assertSame(ItemStatus::Sold, $item->fresh()->status);
        $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertStatus(409);
    }

    public function test_admin_refund_calls_real_chapa_v2_refund(): void
    {
        config()->set('chapa.enabled', true);
        config()->set('chapa.secretKey', 'CHAPA_TEST_PRI_example');
        config()->set('chapa.webhookSecret', 'whsec_test');

        Http::fake([
            'api.chapa.global/v2/payments/hosted' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.global/CHREF1'],
            ]),
            'api.chapa.global/v2/payments/*/verify' => function ($request) {
                $segments = explode('/', trim((string) parse_url($request->url(), PHP_URL_PATH), '/'));

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'chapa_reference' => 'CHREF1',
                        'merchant_reference' => $segments[2] ?? null,
                        'amount' => 50000,
                        'currency' => 'ETB',
                        'status' => 'SUCCESS',
                    ],
                ]);
            },
            'api.chapa.global/v2/refunds' => Http::response([
                'status' => 'success',
                'message' => 'Refund created successfully',
                'data' => [
                    'chapa_reference' => 'REF123',
                    'payment_reference' => 'CHREF1',
                    'amount' => 50000,
                    'currency' => 'ETB',
                    'status' => 'PENDING',
                ],
            ]),
        ]);

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = $this->listing($seller, ['price' => 500.00]);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $txRef = $create->json('order.payment_reference');
        $order = Order::findOrFail($create->json('order.id'));

        $this->sendSignedWebhook([
            'webhook_type' => 'payment',
            'event' => 'payment.success',
            'status' => 'success',
            'merchant_reference' => $txRef,
            'amount' => '50000',
            'currency' => 'ETB',
        ])->assertOk();

        $this->actingAs($admin)->postJson(route('api.admin.orders.dispute', $order))->assertOk();
        $this->actingAs($admin)->postJson(route('api.admin.orders.refund', $order), ['note' => 'Damaged'])
            ->assertOk();

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertSame('REF123', $order->meta['chapa_refund_reference']);
        $this->assertDatabaseHas('wallet_transactions', [
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_REFUND,
        ]);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.chapa.global/v2/refunds'
            && $request->hasHeader('Authorization', 'Bearer CHAPA_TEST_PRI_example')
            && $request->hasHeader('Idempotency-Key', 'refund:order:'.$order->id)
            && $request['payment_reference'] === 'CHREF1'
            && $request['reason'] === 'Damaged');
    }

    public function test_failed_chapa_refund_does_not_mark_order_refunded(): void
    {
        config()->set('chapa.enabled', true);
        config()->set('chapa.secretKey', 'CHAPA_TEST_PRI_example');
        config()->set('chapa.webhookSecret', 'whsec_test');

        Http::fake([
            'api.chapa.global/v2/payments/hosted' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.global/CHREF2'],
            ]),
            'api.chapa.global/v2/payments/*/verify' => function ($request) {
                $segments = explode('/', trim((string) parse_url($request->url(), PHP_URL_PATH), '/'));

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'chapa_reference' => 'CHREF2',
                        'merchant_reference' => $segments[2] ?? null,
                        'amount' => 50000,
                        'currency' => 'ETB',
                        'status' => 'SUCCESS',
                    ],
                ]);
            },
            'api.chapa.global/v2/refunds' => Http::response([
                'status' => 'error',
                'message' => 'Payment already fully refunded',
            ], 400),
        ]);

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = $this->listing($seller, ['price' => 500.00]);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $txRef = $create->json('order.payment_reference');
        $order = Order::findOrFail($create->json('order.id'));

        $this->sendSignedWebhook([
            'webhook_type' => 'payment',
            'event' => 'payment.success',
            'status' => 'success',
            'merchant_reference' => $txRef,
            'amount' => '50000',
            'currency' => 'ETB',
        ])->assertOk();

        $this->actingAs($admin)->postJson(route('api.admin.orders.dispute', $order))->assertOk();
        $this->actingAs($admin)->postJson(route('api.admin.orders.refund', $order))
            ->assertStatus(502);

        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);
        $this->assertDatabaseMissing('wallet_transactions', [
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_REFUND,
        ]);
    }

    public function test_webhook_requires_signature_and_ignores_duplicate_delivery(): void
    {
        config()->set('chapa.webhookSecret', 'whsec_local');
        config()->set('chapa.mode', 'test');

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->listing($seller);
        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $order = Order::findOrFail($create->json('order.id'));

        $payload = [
            'webhook_type' => 'payment',
            'event' => 'payment.success',
            'status' => 'success',
            'mode' => 'test',
            'merchant_reference' => $order->payment_reference,
            'amount' => '100000',
            'currency' => 'ETB',
        ];

        $this->postJson(route('api.payments.chapa.webhook'), $payload)->assertStatus(400);

        $this->sendSignedWebhook($payload, 'whsec_local')->assertOk();
        $this->sendSignedWebhook($payload, 'whsec_local')->assertOk();

        $this->assertSame(Order::STATUS_PAID_HELD, $order->fresh()->status);
        $this->assertSame(1, WalletTransaction::query()
            ->where('order_id', $order->id)
            ->where('type', WalletTransaction::TYPE_HOLD)
            ->count());
        $this->assertSame(1, WebhookDelivery::query()->count());
    }

    public function test_webhook_cancellation_frees_item_for_new_order(): void
    {
        config()->set('chapa.webhookSecret', 'whsec_local');

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->listing($seller);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $order = Order::findOrFail($create->json('order.id'));

        $this->sendSignedWebhook([
            'webhook_type' => 'payment',
            'event' => 'payment.cancelled',
            'status' => 'cancelled',
            'merchant_reference' => $order->payment_reference,
        ], 'whsec_local')->assertOk();

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
    }

    public function test_expired_pending_orders_are_cancelled_and_freed(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->listing($seller);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();
        $order = Order::findOrFail($create->json('order.id'));
        $order->forceFill(['payment_expires_at' => now()->subSecond()])->save();

        $this->artisan('payments:expire-pending-orders')->assertSuccessful();
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);

        $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertCreated();

        // Buyer can also cancel an unpaid order explicitly.
        $latest = Order::query()->where('item_id', $item->id)->latest('id')->firstOrFail();
        $this->actingAs($buyer)->postJson(route('api.orders.cancel', $latest))->assertOk();
        $this->assertSame(Order::STATUS_CANCELLED, $latest->fresh()->status);
    }

    public function test_order_creation_rejects_inactive_item_or_seller(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->listing($seller, ['status' => ItemStatus::Pending]);

        $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertStatus(409);

        $item->forceFill(['status' => ItemStatus::Active])->save();
        $seller->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        $this->actingAs($buyer)->postJson(route('api.orders.store'), ['item_id' => $item->id])
            ->assertStatus(409);
    }

    private function sendSignedWebhook(array $payload, string $secret = 'whsec_test'): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);

        return $this->postJson(route('api.payments.chapa.webhook'), $payload, [
            'x-chapa-signature' => hash_hmac('sha256', $body, $secret),
        ]);
    }

    private function listing(User $seller, array $attributes = []): Item
    {
        return Item::factory()->create(array_merge([
            'user_id' => $seller->id,
            'status' => ItemStatus::Active,
            'condition' => ItemCondition::Good,
            'price' => 1000.00,
        ], $attributes));
    }
}
