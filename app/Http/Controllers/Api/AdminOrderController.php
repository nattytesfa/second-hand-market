<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AdminOrderController extends Controller
{
    public function markDisputed(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        return response()->json(['order' => $orders->markDisputed($order)]);
    }

    public function release(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $orders->releaseByAdmin($request->user(), $order, $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => 'Order could not be released.',
                'error' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'order' => $updated,
            'message' => 'Dispute resolved: escrow released to seller.',
        ]);
    }

    public function refund(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $orders->refundByAdmin($request->user(), $order, $data['note'] ?? null);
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
