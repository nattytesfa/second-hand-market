<?php

namespace App\Http\Controllers\Api;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\ChapaClient;
use App\Services\Payments\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class OrderController extends Controller
{
    public function store(Request $request, ChapaClient $chapa, WalletService $wallet): JsonResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
        ]);

        $buyer = $request->user();

        $order = DB::transaction(function () use ($data, $buyer, $chapa, $wallet): Order {
            // Free the item from stale unpaid orders before checking availability.
            $wallet->expirePendingOrders((int) $data['item_id']);

            $item = Item::query()->whereKey($data['item_id'])->lockForUpdate()->with('user')->firstOrFail();

            if ($item->status !== ItemStatus::Active) {
                abort(409, 'Item is not available for purchase.');
            }
            if ($item->user?->status !== User::STATUS_ACTIVE) {
                abort(409, 'Seller account is not active.');
            }
            if ((int) $item->user_id === (int) $buyer->id) {
                abort(422, 'You cannot buy your own item.');
            }

            $activeExists = Order::query()
                ->where('item_id', $item->id)
                ->whereIn('status', [Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAID_HELD, Order::STATUS_DISPUTED])
                ->lockForUpdate()
                ->exists();

            if ($activeExists) {
                abort(409, 'Item already has an active order.');
            }

            $txRef = $chapa->generateReference('ADAMA');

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

        $checkout = null;
        if ($chapa->enabled()) {
            $payload = [
                'amount' => (string) $order->amount,
                'currency' => $order->currency,
                'tx_ref' => $order->payment_reference,
                'return_url' => config('chapa.return_url'),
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

            try {
                $response = $chapa->initialize($payload);
                $checkout = data_get($response, 'data.checkout_url');
                $order->provider_checkout_url = $checkout;
                $order->meta = array_merge($order->meta ?? [], ['chapa_initialize' => $response]);
                $order->save();
            } catch (Throwable $e) {
                $wallet->cancelPendingOrder($order, 'chapa_initialize_failed');
                report($e);

                abort(502, 'Could not start Chapa checkout. Please try again.');
            }
        }

        return response()->json([
            'order' => $order->fresh(),
            'checkout_url' => $checkout,
            'chapa_enabled' => $chapa->enabled(),
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrderView($request, $order);
        $order->load(['item', 'escrow', 'buyer', 'seller']);

        return response()->json(['order' => $order]);
    }

    public function confirmReceipt(Request $request, Order $order, WalletService $wallet): JsonResponse
    {
        $user = $request->user();
        if ((int) $order->buyer_id !== (int) $user->id) {
            abort(403, 'Only the buyer can confirm receipt.');
        }

        $updated = $wallet->releaseToSeller($order, $user, false);

        return response()->json([
            'order' => $updated->load('escrow'),
            'message' => 'Receipt confirmed. Escrow released to seller wallet.',
        ]);
    }

    public function cancel(Request $request, Order $order, WalletService $wallet): JsonResponse
    {
        $user = $request->user();
        $isBuyer = (int) $order->buyer_id === (int) $user->id;
        $isAdmin = method_exists($user, 'isAdmin') && ($user->isAdmin() || $user->isSuperAdmin());
        if (! $isBuyer && ! $isAdmin) {
            abort(403, 'Only the buyer or an admin can cancel this order.');
        }

        if ($order->status !== Order::STATUS_PENDING_PAYMENT) {
            abort(409, 'Only unpaid orders can be cancelled.');
        }

        $updated = $wallet->cancelPendingOrder($order, $isAdmin ? 'admin_cancelled' : 'buyer_cancelled');

        return response()->json([
            'order' => $updated,
            'message' => 'Order cancelled.',
        ]);
    }

    private function authorizeOrderView(Request $request, Order $order): void
    {
        $user = $request->user();
        $isParty = in_array((int) $user->id, [(int) $order->buyer_id, (int) $order->seller_id], true);
        $isAdmin = method_exists($user, 'isAdmin') && ($user->isAdmin() || $user->isSuperAdmin());
        if (! $isParty && ! $isAdmin) {
            abort(403);
        }
    }
}
