<?php

namespace Tests\Feature\Payments;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletEscrowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep local wiring tests independent of .env Chapa credentials.
        config()->set('chapa.enabled', false);
        config()->set('chapa.secretKey', null);
        config()->set('chapa.webhookSecret', null);
    }

    public function test_buyer_payment_webhook_holds_and_confirm_receipt_releases_to_seller_wallet(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $item = $this->listing($seller, ['price' => 1250.50]);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), [
            'item_id' => $item->id,
        ])->assertCreated();

        $orderId = $create->json('order.id');
        $txRef = $create->json('order.payment_reference');
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $create->json('order.status'));

        // Same buyer reuses their existing pending order; a different buyer is rejected.
        $this->actingAs($buyer)->postJson(route('api.orders.store'), [
            'item_id' => $item->id,
        ])->assertCreated()->assertJsonPath('order.id', $orderId);

        $otherBuyer = User::factory()->create();
        $this->actingAs($otherBuyer)->postJson(route('api.orders.store'), [
            'item_id' => $item->id,
        ])->assertStatus(409);

        $this->postJson(route('api.payments.chapa.webhook'), [
            'tx_ref' => $txRef,
            'status' => 'success',
        ])->assertOk();

        $order = Order::findOrFail($orderId);
        $this->assertSame(Order::STATUS_PAID_HELD, $order->status);
        $this->assertSame('held', $order->escrow->status);

        $this->actingAs($buyer)
            ->postJson(route('api.orders.confirm-receipt', $order))
            ->assertOk();

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertSame('released', $order->fresh()->escrow->status);
        $this->assertSame('1250.50', (string) $seller->wallet()->firstOrFail()->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $seller->id,
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_RELEASE,
            'amount' => 1250.50,
        ]);

        // Idempotent confirmation does not double credit.
        $this->actingAs($buyer)
            ->postJson(route('api.orders.confirm-receipt', $order))
            ->assertOk();
        $this->assertSame('1250.50', (string) $seller->wallet()->firstOrFail()->balance);
    }

    public function test_admin_can_resolve_held_order_by_release_or_refund(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = $this->listing($seller, ['price' => 500.00]);

        $create = $this->actingAs($buyer)->postJson(route('api.orders.store'), [
            'item_id' => $item->id,
        ])->assertCreated();
        $order = Order::findOrFail($create->json('order.id'));

        $this->postJson(route('api.payments.chapa.webhook'), [
            'tx_ref' => $order->payment_reference,
            'status' => 'success',
        ])->assertOk();

        $this->actingAs($admin)
            ->postJson(route('api.admin.orders.dispute', $order))
            ->assertOk();
        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);

        $this->actingAs($admin)
            ->postJson(route('api.admin.orders.refund', $order), ['note' => 'Item damaged'])
            ->assertOk();

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertSame('refunded', $order->escrow->status);
        $this->assertSame($admin->id, $order->resolved_by_admin_id);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $buyer->id,
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_REFUND,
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
