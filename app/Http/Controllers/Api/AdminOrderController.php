<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AdminOrderController extends Controller
{
    public function markDisputed(Request $request, Order $order): JsonResponse
    {
        if ($order->status !== Order::STATUS_PAID_HELD) {
            abort(409, 'Only held orders can be disputed.');
        }

        $order->status = Order::STATUS_DISPUTED;
        $order->save();

        return response()->json(['order' => $order->fresh(['escrow'])]);
    }

    public function release(Request $request, Order $order, WalletService $wallet): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $wallet->releaseToSeller($order, $request->user(), true);
        if ($data['note'] ?? null) {
            $updated->resolution_note = $data['note'];
            $updated->save();
        }

        return response()->json([
            'order' => $updated->load('escrow'),
            'message' => 'Dispute resolved: escrow released to seller.',
        ]);
    }

    public function refund(Request $request, Order $order, WalletService $wallet): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $wallet->refundByAdmin($order, $request->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => 'Refund could not be processed.',
                'error' => $e->getMessage(),
            ], 502);
        }

        return response()->json([
            'order' => $updated->load('escrow'),
            'message' => 'Dispute resolved: refund created and escrow marked refunded.',
        ]);
    }
}
