<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class OrderManagementController extends Controller
{
    public function index(Request $request): View
    {
        $statuses = [
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PAID_HELD,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
            Order::STATUS_REFUNDED,
            Order::STATUS_DISPUTED,
        ];
        $status = $request->query('status');
        $status = in_array($status, $statuses, true) ? $status : null;

        $orders = Order::query()
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->with(['item.primaryImage', 'buyer', 'seller', 'escrow'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'held' => Order::query()->where('status', Order::STATUS_PAID_HELD)->count(),
            'disputed' => Order::query()->where('status', Order::STATUS_DISPUTED)->count(),
            'completed' => Order::query()->where('status', Order::STATUS_COMPLETED)->count(),
            'refunded' => Order::query()->where('status', Order::STATUS_REFUNDED)->count(),
        ];

        return view('admin.orders.index', compact('orders', 'status', 'statuses', 'stats'));
    }

    public function show(Order $order): View
    {
        $order->load(['item.primaryImage', 'buyer', 'seller', 'escrow', 'resolvedByAdmin']);

        return view('admin.orders.show', compact('order'));
    }

    public function dispute(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        try {
            $orders->markDisputed($order);
        } catch (RuntimeException $e) {
            return back()->with('error', __('payments.messages.action_failed', ['reason' => $e->getMessage()]));
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', __('payments.messages.marked_disputed'));
    }

    public function release(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $orders->releaseByAdmin($request->user(), $order, $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', __('payments.messages.action_failed', ['reason' => $e->getMessage()]));
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', __('payments.messages.released_to_seller'));
    }

    public function refund(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $orders->refundByAdmin($request->user(), $order, $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', __('payments.messages.refund_failed', ['reason' => $e->getMessage()]));
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', __('payments.messages.refund_created'));
    }
}
