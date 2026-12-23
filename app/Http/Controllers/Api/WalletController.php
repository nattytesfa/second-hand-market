<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payments\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request, WalletService $walletService): JsonResponse
    {
        $wallet = $walletService->getOrCreateWallet($request->user(), (string) config('chapa.currency', 'ETB'));

        return response()->json([
            'wallet' => $wallet,
        ]);
    }

    public function transactions(Request $request, WalletService $walletService): JsonResponse
    {
        $wallet = $walletService->getOrCreateWallet($request->user(), (string) config('chapa.currency', 'ETB'));

        $transactions = $wallet->transactions()
            ->latest()
            ->limit(100)
            ->get();

        return response()->json([
            'wallet_id' => $wallet->id,
            'transactions' => $transactions,
        ]);
    }
}
