<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Payments\WalletService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request, WalletService $walletService): View
    {
        $user = $request->user();
        $wallet = $walletService->getOrCreateWallet($user, (string) config('chapa.currency', 'ETB'));

        $transactions = $wallet->transactions()
            ->with('order.item')
            ->latest()
            ->limit(6)
            ->get();

        $orders = $user->ordersAsBuyer()
            ->with(['item.primaryImage', 'seller', 'escrow'])
            ->latest('id')
            ->limit(5)
            ->get();

        $escrowHeld = (float) $walletService->heldBalanceForBuyer($user);
        $releasedTotal = (float) $wallet->transactions()
            ->where('type', \App\Models\WalletTransaction::TYPE_RELEASE)
            ->sum('amount');

        return view('wallet.index', compact('wallet', 'transactions', 'orders', 'escrowHeld', 'releasedTotal'));
    }

    public function transactions(Request $request, WalletService $walletService): View
    {
        $wallet = $walletService->getOrCreateWallet($request->user(), (string) config('chapa.currency', 'ETB'));

        $transactions = $wallet->transactions()
            ->with('order.item')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('wallet.transactions', compact('wallet', 'transactions'));
    }
}
