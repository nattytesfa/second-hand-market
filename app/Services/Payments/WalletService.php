<?php

namespace App\Services\Payments;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderEscrow;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WalletService
{
    public function __construct(private readonly ChapaClient $chapa)
    {
    }

    public function getOrCreateWallet(User $user, string $currency = 'ETB'): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['currency' => $currency, 'balance' => 0]
        );
    }

    /**
     * Total amount currently held in escrow for purchases made by this user.
     */
    public function heldBalanceForBuyer(User $user): string
    {
        $cents = 0;
        OrderEscrow::query()
            ->where('buyer_id', $user->id)
            ->where('status', OrderEscrow::STATUS_HELD)
            ->get(['amount'])
            ->each(fn (OrderEscrow $escrow) => $cents += $this->toMinorUnits((string) $escrow->amount));

        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /**
     * Hold funds in escrow for a paid order. Idempotent by order/reference.
     */
    public function holdForOrder(Order $order): OrderEscrow
    {
        return DB::transaction(function () use ($order): OrderEscrow {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_PAID_HELD && $lockedOrder->escrow) {
                return $lockedOrder->escrow;
            }

            if ($lockedOrder->status !== Order::STATUS_PENDING_PAYMENT) {
                throw new RuntimeException('Order is not payable.');
            }

            $lockedOrder->status = Order::STATUS_PAID_HELD;
            $lockedOrder->paid_at = $lockedOrder->paid_at ?? now();
            $lockedOrder->save();

            $escrow = OrderEscrow::query()->firstOrCreate(
                ['order_id' => $lockedOrder->id],
                [
                    'buyer_id' => $lockedOrder->buyer_id,
                    'seller_id' => $lockedOrder->seller_id,
                    'amount' => $lockedOrder->amount,
                    'currency' => $lockedOrder->currency,
                    'status' => OrderEscrow::STATUS_HELD,
                    'held_at' => now(),
                ]
            );

            $this->recordTransaction(
                user: $lockedOrder->buyer,
                order: $lockedOrder,
                type: WalletTransaction::TYPE_HOLD,
                amount: $lockedOrder->amount,
                currency: $lockedOrder->currency,
                reference: 'hold:order:'.$lockedOrder->id,
                description: 'Escrow hold for order #'.$lockedOrder->id,
                meta: ['escrow_id' => $escrow->id]
            );

            return $escrow->fresh();
        });
    }

    /**
     * Buyer confirms receipt: release escrow to seller wallet. Idempotent.
     */
    public function releaseToSeller(Order $order, User $actor, bool $adminResolution = false): Order
    {
        return DB::transaction(function () use ($order, $actor, $adminResolution): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->with('escrow')->firstOrFail();
            $escrow = OrderEscrow::query()->where('order_id', $lockedOrder->id)->lockForUpdate()->first();

            if ($lockedOrder->status === Order::STATUS_COMPLETED) {
                return $lockedOrder;
            }

            if (! $escrow || ! in_array($lockedOrder->status, [Order::STATUS_PAID_HELD, Order::STATUS_DISPUTED], true) || $escrow->status !== OrderEscrow::STATUS_HELD) {
                throw new RuntimeException('Order is not releasable.');
            }

            $isBuyer = (int) $lockedOrder->buyer_id === (int) $actor->id;
            $isAdmin = method_exists($actor, 'isAdmin') ? ($actor->isAdmin() || $actor->isSuperAdmin()) : false;
            if (! $adminResolution && ! $isBuyer) {
                throw new RuntimeException('Only buyer can confirm receipt.');
            }
            if ($adminResolution && ! $isAdmin) {
                throw new RuntimeException('Only admin can resolve release.');
            }

            $sellerWallet = $this->getOrCreateWallet($lockedOrder->seller, $lockedOrder->currency);
            $sellerWallet = Wallet::query()->whereKey($sellerWallet->id)->lockForUpdate()->firstOrFail();

            $reference = 'release:order:'.$lockedOrder->id;
            $existing = WalletTransaction::query()->where('reference', $reference)->first();
            if (! $existing) {
                $sellerWallet->balance = $this->addMoney((string) $sellerWallet->balance, (string) $lockedOrder->amount);
                $sellerWallet->save();

                WalletTransaction::query()->create([
                    'wallet_id' => $sellerWallet->id,
                    'user_id' => $lockedOrder->seller_id,
                    'order_id' => $lockedOrder->id,
                    'type' => WalletTransaction::TYPE_RELEASE,
                    'amount' => $lockedOrder->amount,
                    'currency' => $lockedOrder->currency,
                    'status' => WalletTransaction::STATUS_COMPLETED,
                    'reference' => $reference,
                    'description' => 'Escrow release for order #'.$lockedOrder->id,
                    'meta' => ['released_by' => $actor->id, 'admin_resolution' => $adminResolution],
                ]);
            }

            $escrow->status = OrderEscrow::STATUS_RELEASED;
            $escrow->released_at = now();
            $escrow->released_by_user_id = $actor->id;
            $escrow->release_reference = $reference;
            $escrow->save();

            $lockedOrder->status = Order::STATUS_COMPLETED;
            $lockedOrder->buyer_confirmed_at = $lockedOrder->buyer_confirmed_at ?? ($isBuyer ? now() : null);
            $lockedOrder->released_at = now();
            if ($adminResolution) {
                $lockedOrder->resolved_by_admin_id = $actor->id;
            }
            $lockedOrder->save();

            $item = Item::query()->whereKey($lockedOrder->item_id)->lockForUpdate()->first();
            if ($item && $item->status !== ItemStatus::Sold) {
                $item->markSold();
            }

            return $lockedOrder->fresh(['escrow']);
        });
    }

    /**
     * Admin refund resolution: creates a real Chapa v2 refund when configured,
     * then marks the escrow and order refunded with a ledger marker.
     */
    public function refundByAdmin(Order $order, User $admin, ?string $note = null): Order
    {
        $snapshot = DB::transaction(function () use ($order): array {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->with('escrow')->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_REFUNDED) {
                return ['already_refunded' => true, 'order' => $lockedOrder];
            }
            if (! $lockedOrder->escrow || ! in_array($lockedOrder->status, [Order::STATUS_PAID_HELD, Order::STATUS_DISPUTED], true)) {
                throw new RuntimeException('Order is not refundable.');
            }

            return [
                'already_refunded' => false,
                'order_id' => $lockedOrder->id,
                'payment_reference' => $lockedOrder->provider_transaction_id,
                'merchant_reference' => $lockedOrder->payment_reference,
            ];
        });

        if ($snapshot['already_refunded']) {
            return $snapshot['order'];
        }

        $chapaRefund = null;
        if ($this->chapa->enabled()) {
            $paymentReference = $snapshot['payment_reference'];
            if (! $paymentReference) {
                $verification = $this->chapa->verify((string) $snapshot['merchant_reference']);
                $paymentReference = data_get($verification, 'data.chapa_reference');
                if (! $paymentReference) {
                    throw new RuntimeException('Cannot resolve Chapa payment reference for refund.');
                }
                $order->forceFill(['provider_transaction_id' => $paymentReference])->save();
            }

            $chapaRefund = $this->chapa->refund(
                paymentReference: (string) $paymentReference,
                idempotencyKey: 'refund:order:'.$snapshot['order_id'],
                merchantReference: 'RF'.$snapshot['order_id'],
                reason: $note
            );
        }

        return DB::transaction(function () use ($order, $admin, $note, $chapaRefund): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->with('escrow')->firstOrFail();
            $escrow = OrderEscrow::query()->where('order_id', $lockedOrder->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_REFUNDED) {
                return $lockedOrder;
            }
            if (! in_array($lockedOrder->status, [Order::STATUS_PAID_HELD, Order::STATUS_DISPUTED], true)) {
                throw new RuntimeException('Order is not refundable.');
            }

            $refundMeta = $chapaRefund
                ? [
                    'chapa_refund_reference' => data_get($chapaRefund, 'data.chapa_reference'),
                    'chapa_refund_status' => data_get($chapaRefund, 'data.status'),
                    'chapa_refund' => $chapaRefund,
                ]
                : [];

            $escrow->status = OrderEscrow::STATUS_REFUNDED;
            $escrow->refunded_at = now();
            $escrow->refunded_by_user_id = $admin->id;
            $escrow->save();

            $lockedOrder->status = Order::STATUS_REFUNDED;
            $lockedOrder->refunded_at = now();
            $lockedOrder->resolved_by_admin_id = $admin->id;
            $lockedOrder->resolution_note = $note;
            $lockedOrder->meta = array_merge($lockedOrder->meta ?? [], $refundMeta);
            $lockedOrder->save();

            $this->recordTransaction(
                user: $lockedOrder->buyer,
                order: $lockedOrder,
                type: WalletTransaction::TYPE_REFUND,
                amount: $lockedOrder->amount,
                currency: $lockedOrder->currency,
                reference: 'refund:order:'.$lockedOrder->id,
                description: 'Escrow refund for order #'.$lockedOrder->id,
                meta: array_merge(['admin_id' => $admin->id, 'note' => $note], $refundMeta)
            );

            return $lockedOrder->fresh(['escrow']);
        });
    }

    /**
     * Cancel an unpaid order so the item becomes available again.
     */
    public function cancelPendingOrder(Order $order, string $reason = 'cancelled'): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status !== Order::STATUS_PENDING_PAYMENT) {
                return $lockedOrder;
            }

            $lockedOrder->status = Order::STATUS_CANCELLED;
            $lockedOrder->cancelled_at = now();
            $lockedOrder->meta = array_merge($lockedOrder->meta ?? [], ['cancellation_reason' => $reason]);
            $lockedOrder->save();

            return $lockedOrder;
        });
    }

    /**
     * Expire stale unpaid orders (for one item or all items).
     */
    public function expirePendingOrders(?int $itemId = null): int
    {
        $ttl = max(1, (int) config('chapa.pending_order_ttl_minutes', 30));
        $cutoff = now()->subMinutes($ttl);

        return DB::transaction(function () use ($itemId, $cutoff): int {
            $query = Order::query()
                ->where('status', Order::STATUS_PENDING_PAYMENT)
                ->where(function ($q) use ($cutoff): void {
                    $q->where('payment_expires_at', '<=', now())
                        ->orWhere(function ($q) use ($cutoff): void {
                            $q->whereNull('payment_expires_at')->where('created_at', '<=', $cutoff);
                        });
                })
                ->lockForUpdate();

            if ($itemId !== null) {
                $query->where('item_id', $itemId);
            }

            $orders = $query->get();
            foreach ($orders as $order) {
                $order->status = Order::STATUS_CANCELLED;
                $order->cancelled_at = now();
                $order->meta = array_merge($order->meta ?? [], ['cancellation_reason' => 'payment_expired']);
                $order->save();
            }

            return $orders->count();
        });
    }

    /**
     * Exact two-decimal money addition in integer minor units (no bcmath).
     */
    private function addMoney(string $left, string $right): string
    {
        $sum = $this->toMinorUnits($left) + $this->toMinorUnits($right);

        return sprintf('%d.%02d', intdiv($sum, 100), abs($sum % 100));
    }

    private function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($amount), $matches)) {
            throw new RuntimeException('Invalid monetary amount.');
        }

        return ((int) $matches[1]) * 100 + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function recordTransaction(User $user, Order $order, string $type, $amount, string $currency, string $reference, string $description, array $meta = []): WalletTransaction
    {
        $wallet = $this->getOrCreateWallet($user, $currency);
        $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

        $existing = WalletTransaction::query()->where('reference', $reference)->first();
        if ($existing) {
            return $existing;
        }

        return WalletTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'type' => $type,
            'amount' => $amount,
            'currency' => $currency,
            'status' => WalletTransaction::STATUS_COMPLETED,
            'reference' => $reference ?: (string) Str::uuid(),
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}
