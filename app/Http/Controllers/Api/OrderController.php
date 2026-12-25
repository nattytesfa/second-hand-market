<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
        ]);

        $result = $orders->createOrder($request->user(), (int) $data['item_id']);

        return response()->json([
            'order' => $result['order'],
            'checkout_url' => $result['checkout_url'],
            'chapa_enabled' => $orders->isChapaEnabled(),
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrderView($request, $order);
        $order->load(['item', 'escrow', 'buyer', 'seller']);

        return response()->json(['order' => $order]);
    }

    public function confirmReceipt(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $updated = $orders->confirmReceipt($request->user(), $order);

        return response()->json([
            'order' => $updated->load('escrow'),
            'message' => 'Receipt confirmed. Escrow released to seller wallet.',
        ]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $updated = $orders->cancelOrder($request->user(), $order);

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
