<?php

namespace Tests\Feature\Payments;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        config()->set('chapa.enabled', false);
        config()->set('chapa.secretKey', null);
        config()->set('chapa.webhookSecret', null);
        config()->set('chapa.mode', null);
    }

    public function test_buyer_can_start_chapa_checkout_from_item_page(): void
    {
        config()->set('chapa.enabled', true);
        config()->set('chapa.secretKey', 'CHAPUBK_test');
        config()->set('chapa.base_url', 'https://api.chapa.global');

        Http::fake([
            'https://api.chapa.global/v2/payments/hosted' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.co/test-checkout'],
            ], 200),
        ]);

        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller, ['price' => 300.00]);

        $response = $this->actingAs($buyer)->post(route('orders.store'), [
            'item_id' => $item->id,
        ]);

        $response->assertRedirect('https://checkout.chapa.co/test-checkout');

        $order = Order::query()->firstOrFail();
        $this->assertSame($buyer->id, $order->buyer_id);
        $this->assertSame($seller->id, $order->seller_id);
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertSame('https://checkout.chapa.co/test-checkout', $order->provider_checkout_url);
    }

    public function test_buyer_sees_pay_with_chapa_on_active_item_page(): void
    {
        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller);

        $this->actingAs($buyer)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee(__('payments.actions.buy_now'))
            ->assertSee(route('orders.store'), false);
    }

    public function test_buyer_can_view_wallet_and_transactions(): void
    {
        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller, ['price' => 150.00]);

        $order = $this->createHeldOrder($buyer, $item);

        $this->actingAs($buyer)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee(__('payments.title.wallet'))
            ->assertSee('150.00');

        $this->actingAs($buyer)
            ->get(route('wallet.transactions'))
            ->assertOk()
            ->assertSee(__('payments.title.transactions'))
            ->assertSee('150.00');
    }

    public function test_buyer_can_confirm_receipt_from_web_ui(): void
    {
        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller, ['price' => 150.00]);
        $order = $this->createHeldOrder($buyer, $item);

        $this->actingAs($buyer)
            ->post(route('orders.confirm-receipt', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status', __('payments.messages.receipt_confirmed'));

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertSame(ItemStatus::Sold, $item->fresh()->status);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $seller->id,
            'balance' => 150.00,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $seller->id,
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_RELEASE,
        ]);
    }

    public function test_buyer_can_cancel_unpaid_order_from_web_ui(): void
    {
        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller);

        $order = $this->actingAs($buyer)->post(route('orders.store'), ['item_id' => $item->id]);
        $order->assertRedirect();
        $pending = Order::query()->firstOrFail();

        $this->actingAs($buyer)
            ->from(route('orders.show', $pending))
            ->post(route('orders.cancel', $pending))
            ->assertRedirect(route('orders.show', $pending))
            ->assertSessionHas('status', __('payments.messages.order_cancelled'));

        $this->assertSame(Order::STATUS_CANCELLED, $pending->fresh()->status);
    }

    public function test_admin_can_view_and_resolve_held_order(): void
    {
        $admin = $this->verifiedAdmin();
        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller, ['price' => 200.00]);
        $order = $this->createHeldOrder($buyer, $item);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('#'.$order->id)
            ->assertSee($item->title);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($item->title)
            ->assertSee($buyer->name);

        $this->actingAs($admin)
            ->post(route('admin.orders.dispute', $order))
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.orders.release', $order), ['note' => 'Seller delivered as described.'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status', __('payments.messages.released_to_seller'));

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertSame($admin->id, $order->resolved_by_admin_id);
        $this->assertSame('Seller delivered as described.', $order->resolution_note);
        $this->assertDatabaseHas('wallets', ['user_id' => $seller->id, 'balance' => 200.00]);
    }

    public function test_admin_can_refund_disputed_order_from_web_ui(): void
    {
        $admin = $this->verifiedAdmin();
        $seller = $this->verifiedUser();
        $buyer = $this->verifiedUser();
        $item = $this->listing($seller, ['price' => 200.00]);
        $order = $this->createHeldOrder($buyer, $item);

        $this->actingAs($admin)->post(route('admin.orders.dispute', $order));

        $this->actingAs($admin)
            ->post(route('admin.orders.refund', $order), ['note' => 'Item not delivered.'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status', __('payments.messages.refund_created'));

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertSame($admin->id, $order->resolved_by_admin_id);
        $this->assertSame('Item not delivered.', $order->resolution_note);
        $this->assertDatabaseMissing('wallet_transactions', [
            'user_id' => $seller->id,
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_RELEASE,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $buyer->id,
            'order_id' => $order->id,
            'type' => WalletTransaction::TYPE_REFUND,
        ]);
    }

    private function createHeldOrder(User $buyer, Item $item): Order
    {
        $this->actingAs($buyer)->post(route('orders.store'), ['item_id' => $item->id])->assertRedirect();
        $order = Order::query()->firstOrFail();

        $this->postJson(route('api.payments.chapa.webhook'), [
            'tx_ref' => $order->payment_reference,
            'status' => 'success',
            'reference' => 'CHAPA-UI-'.$order->id,
        ])->assertOk();

        return $order->fresh();
    }

    private function listing(User $seller, array $overrides = []): Item
    {
        return Item::factory()->create(array_merge([
            'user_id' => $seller->id,
            'title' => 'Desk lamp',
            'description' => 'Works well and clean.',
            'price' => 500.00,
            'condition' => ItemCondition::Good,
            'status' => ItemStatus::Active,
        ], $overrides));
    }

    private function verifiedUser(): User
    {
        return User::factory()->create(['phone_verified_at' => now()]);
    }

    private function verifiedAdmin(): User
    {
        return User::factory()->create([
            'phone_verified_at' => now(),
            'role' => User::ROLE_ADMIN,
        ]);
    }
}
