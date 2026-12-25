<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Payments\OrderService;
use App\Services\Payments\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function index(Request $request, WalletService $walletService): View
    {
        $user = $request->user();
        $role = in_array($request->query('role'), ['buying', 'selling'], true) ? $request->query('role') : null;
        $status = $request->query('status');
        $validStatuses = [
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PAID_HELD,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
            Order::STATUS_REFUNDED,
            Order::STATUS_DISPUTED,
        ];
        $status = in_array($status, $validStatuses, true) ? $status : null;

        $orders = Order::query()
            ->where(fn ($query) => $query
                ->where('buyer_id', $user->id)
                ->orWhere('seller_id', $user->id))
            ->when($role === 'buying', fn ($query) => $query->where('buyer_id', $user->id))
            ->when($role === 'selling', fn ($query) => $query->where('seller_id', $user->id))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->with(['item.primaryImage', 'buyer', 'seller', 'escrow'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'role' => $role,
            'status' => $status,
            'statuses' => $validStatuses,
            'wallet' => $walletService->getOrCreateWallet($user, (string) config('chapa.currency', 'ETB')),
        ]);
    }

    public function show(Request $request, Order $order, OrderService $orders): View
    {
        $this->authorizeView($request, $order);

        // When returning from Chapa, confirm payment server-side (webhook may be delayed).
        if (
            $order->status === Order::STATUS_PENDING_PAYMENT
            && (int) $order->buyer_id === (int) $request->user()->id
        ) {
            try {
                $updated = $orders->refreshPaymentStatus($order);
                if ($updated->status === Order::STATUS_PAID_HELD) {
                    session()->flash('status', __('payments.messages.payment_held'));
                }
            } catch (\Throwable) {
                // Keep the page usable; webhook/expiry will reconcile.
            }
        }

        $order = $order->fresh(['item.primaryImage', 'buyer', 'seller', 'escrow', 'resolvedByAdmin']);

        return view('orders.show', [
            'order' => $order,
            'context' => $this->contextFor($request, $order),
        ]);
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
        ]);

        $result = $orders->createOrder($request->user(), (int) $data['item_id']);

        if ($result['checkout_url']) {
            return redirect()->away($result['checkout_url']);
        }

        return redirect()->route('orders.show', $result['order'])
            ->with('status', __('payments.messages.checkout_ready'));
    }

    public function confirmReceipt(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        try {
            $orders->confirmReceipt($request->user(), $order);
        } catch (RuntimeException $e) {
            return back()->with('error', __('payments.messages.action_failed', ['reason' => $e->getMessage()]));
        }

        return redirect()->route('orders.show', $order)
            ->with('status', __('payments.messages.receipt_confirmed'));
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        try {
            $orders->cancelOrder($request->user(), $order);
        } catch (RuntimeException $e) {
            return back()->with('error', __('payments.messages.action_failed', ['reason' => $e->getMessage()]));
        }

        return back()->with('status', __('payments.messages.order_cancelled'));
    }

    private function authorizeView(Request $request, Order $order): void
    {
        $user = $request->user();
        $isParty = in_array((int) $user->id, [(int) $order->buyer_id, (int) $order->seller_id], true);
        $isAdmin = $user->hasAdminAccess();

        abort_unless($isParty || $isAdmin, 403);
    }

    private function contextFor(Request $request, Order $order): string
    {
        if ($request->user()->hasAdminAccess()) {
            return 'admin';
        }

        return (int) $order->buyer_id === (int) $request->user()->id ? 'buyer' : 'seller';
    }
}
