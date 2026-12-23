<?php

use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\ChapaWebhookController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/chapa/webhook', [ChapaWebhookController::class, 'handle'])
    ->name('api.payments.chapa.webhook');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/wallet', [WalletController::class, 'show'])->name('api.wallet.show');
    Route::get('/wallet/transactions', [WalletController::class, 'transactions'])->name('api.wallet.transactions');

    Route::post('/orders', [OrderController::class, 'store'])->name('api.orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('api.orders.show');
    Route::post('/orders/{order}/confirm-receipt', [OrderController::class, 'confirmReceipt'])->name('api.orders.confirm-receipt');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('api.orders.cancel');

    Route::middleware(['admin'])->prefix('admin/orders')->name('api.admin.orders.')->group(function (): void {
        Route::post('/{order}/dispute', [AdminOrderController::class, 'markDisputed'])->name('dispute');
        Route::post('/{order}/release', [AdminOrderController::class, 'release'])->name('release');
        Route::post('/{order}/refund', [AdminOrderController::class, 'refund'])->name('refund');
    });
});
