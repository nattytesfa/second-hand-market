<?php

namespace App\Services\Payments;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Shared order lifecycle used by both the session-authenticated web UI and
 * the JSON API, so buyer and admin actions behave identically everywhere.
 */
class OrderService
{
    public function __construct(
        private readonly ChapaClient $chapa,
        private readonly WalletService $wallet,
    ) {}

    public function isChapaEnabled(): bool
    {
        return $this->chapa->enabled();
    }

    /**
     * @return array{order: Order, checkout_url: ?string}
     */
    public function createOrder(User $buyer, int $itemId): array
    {
        $order = DB::transaction(function () use ($buyer, $itemId): Order {
            // Free the item from stale unpaid orders before checking availability.
            $this->wallet->expirePendingOrders($itemId);

            $item = Item::query()->whereKey($itemId)->lockForUpdate()->with('user')->firstOrFail();

            if ($item->status !== ItemStatus::Active) {
                abort(409, 'Item is not available for purchase.');
            }
            if ($item->user?->status !== User::STATUS_ACTIVE) {
                abort(409, 'Seller account is not active.');
            }
            if ((int) $item->user_id === (int) $buyer->id) {
                abort(422, 'You cannot buy your own item.');
            }

            $activeOrder = Order::query()
                ->where('item_id', $item->id)
                ->whereIn('status', [Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAID_HELD, Order::STATUS_DISPUTED])
                ->lockForUpdate()
                ->first();

            if ($activeOrder) {
                if ((int) $activeOrder->buyer_id === (int) $buyer->id) {
                    return $activeOrder;
                }

                abort(409, 'Item already has an active order.');
            }

            $txRef = $this->chapa->generateReference('ADAMA');

            return Order::query()->create([
                'item_id' => $item->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $item->user_id,
                'amount' => $item->price,
                'currency' => config('chapa.currency', 'ETB'),
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_provider' => Order::PROVIDER_CHAPA,
                'payment_reference' => $txRef,
                'payment_expires_at' => now()->addMinutes((int) config('chapa.pending_order_ttl_minutes', 30)),
                'meta' => ['item_title' => $item->title],
            ]);
        });

        // Reuse an existing unpaid order for the same buyer/item instead of failing.
        if ($order->status === Order::STATUS_PENDING_PAYMENT) {
            if (filled($order->provider_checkout_url)) {
                return ['order' => $order, 'checkout_url' => $order->provider_checkout_url];
            }
        } else {
            return ['order' => $order, 'checkout_url' => null];
        }

        $checkout = null;
        if ($this->chapa->enabled()) {
            $returnUrl = config('chapa.return_url') ?: route('orders.show', $order);
            if (! is_string($returnUrl) || ! str_starts_with($returnUrl, 'https://')) {
                $returnUrl = null; // Chapa requires https callback/return URLs; local http URLs are omitted.
            }

            $payload = [
                'amount' => (string) $order->amount,
                'currency' => $order->currency,
                'tx_ref' => $order->payment_reference,
                'customization' => [
                    'title' => 'Marketplace Order',
                    'description' => 'Payment for order #'.$order->id,
                ],
                'meta' => [
                    'order_id' => $order->id,
                    'item_id' => $order->item_id,
                    'buyer_id' => $order->buyer_id,
                    'seller_id' => $order->seller_id,
                ],
            ];

            if ($returnUrl) {
                $payload['return_url'] = $returnUrl;
            }

            try {
                $response = $this->chapa->initialize($payload);
                $checkout = data_get($response, 'data.checkout_url');
                $order->provider_checkout_url = $checkout;
                $order->meta = array_merge($order->meta ?? [], ['chapa_initialize' => $response]);
                $order->save();
            } catch (Throwable $e) {
                $this->wallet->cancelPendingOrder($order, 'chapa_initialize_failed');
                report($e);

                $message = 'Could not start Chapa checkout. Please try again.';
                if (config('app.debug')) {
                    $message .= ' ('.$e->getMessage().')';
                }

                abort(502, $message);
            }
        }

        return ['order' => $order->fresh(), 'checkout_url' => $checkout];
    }

    /**
     * Confirm payment with Chapa (used as a safe fallback when the buyer returns
     * before the webhook arrives). Idempotent.
     */
    public function refreshPaymentStatus(Order $order): Order
    {
        $order->refresh();
        if ($order->status !== Order::STATUS_PENDING_PAYMENT || ! $this->chapa->enabled()) {
            return $order;
        }

        $verification = $this->chapa->verify($order->payment_reference);
        $expected = [
            'amount_cents' => (int) round(((float) $order->amount) * 100),
            'currency' => $order->currency,
            'reference' => $order->payment_reference,
        ];

        if (! $this->chapa->paymentSucceeded($verification, $expected)) {
            return $order;
        }

        $order->provider_transaction_id = data_get($verification, 'data.chapa_reference') ?: $order->provider_transaction_id;
        $order->meta = array_merge($order->meta ?? [], ['chapa_verify' => $verification]);
        $order->save();

        $this->wallet->holdForOrder($order);

        return $order->fresh(['escrow']);
    }

    public function confirmReceipt(User $buyer, Order $order): Order
    {
        if ((int) $order->buyer_id !== (int) $buyer->id) {
            abort(403, 'Only the buyer can confirm receipt.');
        }

        return $this->wallet->releaseToSeller($order, $buyer, false);
    }

    public function cancelOrder(User $actor, Order $order): Order
    {
        $isBuyer = (int) $order->buyer_id === (int) $actor->id;
        $isAdmin = method_exists($actor, 'isAdmin') && ($actor->isAdmin() || $actor->isSuperAdmin());
        if (! $isBuyer && ! $isAdmin) {
            abort(403, 'Only the buyer or an admin can cancel this order.');
        }

        if ($order->status !== Order::STATUS_PENDING_PAYMENT) {
            abort(409, 'Only unpaid orders can be cancelled.');
        }

        return $this->wallet->cancelPendingOrder($order, $isAdmin ? 'admin_cancelled' : 'buyer_cancelled');
    }

    public function markDisputed(Order $order): Order
    {
        if ($order->status !== Order::STATUS_PAID_HELD) {
            abort(409, 'Only held orders can be disputed.');
        }

        $order->status = Order::STATUS_DISPUTED;
        $order->save();

        return $order->fresh(['escrow']);
    }

    public function releaseByAdmin(User $admin, Order $order, ?string $note = null): Order
    {
        $updated = $this->wallet->releaseToSeller($order, $admin, true);
        if ($note !== null && $note !== '') {
            $updated->resolution_note = $note;
            $updated->save();
        }

        return $updated->load('escrow');
    }

    public function refundByAdmin(User $admin, Order $order, ?string $note = null): Order
    {
        return $this->wallet->refundByAdmin($order, $admin, $note);
    }
}
