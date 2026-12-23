<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\WebhookDelivery;
use App\Services\Payments\ChapaClient;
use App\Services\Payments\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChapaWebhookController extends Controller
{
    private const FAILURE_EVENTS = [
        'payment.failed',
        'payment.cancelled',
        'payment.incomplete',
        'payment.blocked',
    ];

    public function handle(Request $request, ChapaClient $chapa, WalletService $wallet): JsonResponse
    {
        $secret = (string) config('chapa.webhookSecret');

        // Fail closed: never accept unsigned webhooks once Chapa is enabled.
        if ($secret === '' && $chapa->enabled()) {
            Log::error('Chapa webhook rejected: CHAPA_WEBHOOK_SECRET is not configured.');

            return response()->json(['message' => 'Webhook secret is not configured.'], 503);
        }
        if ($secret !== '' && ! $chapa->validateWebhook($request)) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $type = (string) ($request->input('webhook_type') ?? 'payment');
        $event = (string) ($request->input('event') ?? '');
        $status = strtolower((string) ($request->input('status') ?? data_get($request->all(), 'data.status', '')));
        $mode = $request->input('mode');
        $configuredMode = config('chapa.mode');

        if (filled($configuredMode) && filled($mode) && strtolower((string) $mode) !== strtolower((string) $configuredMode)) {
            return response()->json(['message' => 'Webhook mode mismatch.'], 400);
        }

        $txRef = (string) (
            $request->input('merchant_reference')
            ?? $request->input('tx_ref')
            ?? $request->input('trx_ref')
            ?? data_get($request->all(), 'data.merchant_reference')
            ?? data_get($request->all(), 'data.tx_ref')
            ?? ''
        );

        if ($type !== 'payment' || $txRef === '') {
            return response()->json(['message' => 'Unsupported event or missing reference.'], 400);
        }

        $order = Order::query()->where('payment_reference', $txRef)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        // Replay protection scoped to the authenticated raw body.
        $deliveryHash = hash('sha256', $secret."\n".$request->getContent());
        if (WebhookDelivery::query()->where('delivery_hash', $deliveryHash)->exists()) {
            return response()->json(['message' => 'Duplicate delivery ignored.', 'order_id' => $order->id]);
        }

        $isFailure = in_array($event, self::FAILURE_EVENTS, true)
            || ($event === '' && in_array($status, ['failed', 'cancelled', 'incomplete', 'blocked'], true));

        if ($isFailure) {
            if ($order->status === Order::STATUS_PENDING_PAYMENT) {
                $wallet->cancelPendingOrder($order, 'chapa_'.($event ?: $status));
            }

            $this->recordDelivery($deliveryHash, $type, $event, $order->id);

            return response()->json(['message' => 'Payment failure event recorded.', 'order_id' => $order->id]);
        }

        $expected = [
            'amount_cents' => (int) round(((float) $order->amount) * 100),
            'currency' => $order->currency,
            'reference' => $order->payment_reference,
        ];

        $verified = false;
        if ($chapa->enabled()) {
            if ($event !== '' && $status !== 'success') {
                return response()->json(['message' => 'Payment not verified.', 'order_id' => $order->id], 202);
            }

            try {
                $verification = $chapa->verify($txRef);
                $verified = $chapa->paymentSucceeded($verification, $expected);
                if ($verified) {
                    $order->provider_transaction_id = data_get($verification, 'data.chapa_reference')
                        ?: $order->provider_transaction_id;
                    $order->meta = array_merge($order->meta ?? [], ['chapa_verify' => $verification]);
                    $order->save();
                }
            } catch (\Throwable $e) {
                Log::warning('Chapa verification failed', ['tx_ref' => $txRef, 'error' => $e->getMessage()]);
            }
        } else {
            // No credentials configured: only accept an explicit success signal for local wiring.
            $verified = $status === 'success'
                && ($event === '' || $event === 'payment.success')
                && (! $request->has('amount') || (int) $request->input('amount') === $expected['amount_cents']);
        }

        if (! $verified) {
            // Do not record the delivery so Chapa's retry can succeed later.
            return response()->json(['message' => 'Payment not verified.', 'order_id' => $order->id], 202);
        }

        $escrow = $wallet->holdForOrder($order);
        $this->recordDelivery($deliveryHash, $type, $event, $order->id);

        return response()->json([
            'message' => 'Payment verified and held in escrow.',
            'order_id' => $order->id,
            'escrow_id' => $escrow->id,
        ]);
    }

    private function recordDelivery(string $deliveryHash, string $type, string $event, int $orderId): void
    {
        DB::table('webhook_deliveries')->insertOrIgnore([
            'delivery_hash' => $deliveryHash,
            'webhook_type' => $type,
            'event' => $event !== '' ? $event : null,
            'order_id' => $orderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
