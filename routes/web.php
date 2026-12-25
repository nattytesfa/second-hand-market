<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExchangeManagementController;
use App\Http\Controllers\Admin\ListingModerationController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\ReportManagementController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\ExchangeOfferController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemImageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicItemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

// Available to guests and authenticated users; session-backed and CSRF protected.
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

// Buyer/public pages. Admin and superadmin accounts are restricted to the admin area.
Route::middleware('buyer.only')->group(function () {
    Route::get('/', [MarketplaceController::class, 'home'])->name('home');
    Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');

    // Public item detail page. Hidden listings respond with 404 from the controller.
    Route::get('/items/{item}/{slug?}', [PublicItemController::class, 'show'])
        ->whereNumber('item')
        ->name('items.show');

    Route::middleware(['auth', 'account.active'])->group(function () {
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->middleware('phone.verified')->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update'])->name('profile.update');

        // Wallet, orders and escrow actions are session-authenticated and CSRF protected.
        Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
        Route::get('/wallet/transactions', [WalletController::class, 'transactions'])->name('wallet.transactions');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('/orders', [OrderController::class, 'store'])
            ->middleware('phone.verified')
            ->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->whereNumber('order')
            ->name('orders.show');
        Route::post('/orders/{order}/confirm-receipt', [OrderController::class, 'confirmReceipt'])
            ->whereNumber('order')
            ->name('orders.confirm-receipt');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->whereNumber('order')
            ->name('orders.cancel');

        // Favorites are a buyer feature and do not require phone verification.
        Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
        Route::post('/favorites/{item}', [FavoriteController::class, 'store'])
            ->whereNumber('item')
            ->name('favorites.store');
        Route::delete('/favorites/{item}', [FavoriteController::class, 'destroy'])
            ->whereNumber('item')
            ->name('favorites.destroy');

        // Inbox, conversation history and reporting only require an active
        // account. Starting a conversation and sending messages additionally
        // require a verified phone, matching listing creation rules.
        Route::get('/inbox', [ConversationController::class, 'index'])->name('conversations.index');
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])
            ->whereNumber('conversation')
            ->name('conversations.show');
        Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'poll'])
            ->whereNumber('conversation')
            ->middleware('throttle:chat-poll')
            ->name('conversations.messages.poll');

        Route::post('/items/{item}/chat', [ConversationController::class, 'start'])
            ->whereNumber('item')
            ->middleware(['phone.verified', 'throttle:conversations'])
            ->name('conversations.start');

        Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store'])
            ->whereNumber('conversation')
            ->middleware(['phone.verified', 'throttle:messages'])
            ->name('conversations.messages.store');

        Route::post('/items/{item}/report', [ReportController::class, 'storeItem'])
            ->whereNumber('item')
            ->middleware('throttle:reports')
            ->name('reports.item');
        Route::post('/users/{user}/report', [ReportController::class, 'storeUser'])
            ->whereNumber('user')
            ->middleware('throttle:reports')
            ->name('reports.user');
        Route::post('/conversations/{conversation}/report', [ReportController::class, 'storeConversation'])
            ->whereNumber('conversation')
            ->middleware('throttle:reports')
            ->name('reports.conversation');

        // Item exchange offers (swap instead of buy).
        Route::get('/exchanges', [ExchangeOfferController::class, 'index'])->name('exchanges.index');
        Route::post('/items/{item}/exchange-offers', [ExchangeOfferController::class, 'store'])
            ->whereNumber('item')
            ->middleware(['phone.verified', 'throttle:conversations'])
            ->name('exchange-offers.store');
        Route::post('/exchange-offers/{exchangeOffer}/accept', [ExchangeOfferController::class, 'accept'])
            ->whereNumber('exchangeOffer')
            ->middleware('phone.verified')
            ->name('exchange-offers.accept');
        Route::post('/exchange-offers/{exchangeOffer}/decline', [ExchangeOfferController::class, 'decline'])
            ->whereNumber('exchangeOffer')
            ->middleware('phone.verified')
            ->name('exchange-offers.decline');
        Route::post('/exchange-offers/{exchangeOffer}/cancel', [ExchangeOfferController::class, 'cancel'])
            ->whereNumber('exchangeOffer')
            ->middleware('phone.verified')
            ->name('exchange-offers.cancel');

        Route::middleware('phone.verified')->group(function () {
            Route::get('/listings', [ItemController::class, 'index'])->name('listings.index');
            Route::get('/listings/create', [ItemController::class, 'create'])->name('listings.create');
            Route::post('/listings', [ItemController::class, 'store'])->name('listings.store');
            Route::get('/listings/{item}', [ItemController::class, 'show'])->name('listings.show');
            Route::get('/listings/{item}/edit', [ItemController::class, 'edit'])->name('listings.edit');
            Route::match(['put', 'patch'], '/listings/{item}', [ItemController::class, 'update'])->name('listings.update');
            Route::delete('/listings/{item}', [ItemController::class, 'destroy'])->name('listings.destroy');
            Route::post('/listings/{item}/sold', [ItemController::class, 'markSold'])->name('listings.sold');

            Route::post('/listings/{item}/images', [ItemImageController::class, 'store'])->name('listings.images.store');
            Route::delete('/listings/{item}/images/{image}', [ItemImageController::class, 'destroy'])->name('listings.images.destroy');
            Route::patch('/listings/{item}/images/{image}/primary', [ItemImageController::class, 'makePrimary'])->name('listings.images.primary');
        });
    });
});

// The "admin" middleware already allows both admins and superadmins and
// terminates sessions for inactive accounts. Every controller action also
// checks a policy ability so authorization is enforced at both layers.
Route::middleware(['auth', 'account.active', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserManagementController::class, 'show'])->whereNumber('user')->name('users.show');
        Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])
            ->whereNumber('user')
            ->name('users.status');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])
            ->whereNumber('user')
            ->name('users.role');

        // "/listings/pending" must be registered before the {item} binding.
        Route::get('/listings', [ListingModerationController::class, 'all'])->name('listings.index');
        Route::get('/listings/pending', [ListingModerationController::class, 'index'])->name('listings.pending');
        Route::get('/listings/{item}', [ListingModerationController::class, 'show'])->whereNumber('item')->name('listings.show');
        Route::patch('/listings/{item}/approve', [ListingModerationController::class, 'approve'])->whereNumber('item')->name('listings.approve');
        Route::patch('/listings/{item}/reject', [ListingModerationController::class, 'reject'])->whereNumber('item')->name('listings.reject');
        Route::delete('/listings/{item}', [ListingModerationController::class, 'destroy'])->whereNumber('item')->name('listings.destroy');

        Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderManagementController::class, 'show'])
            ->whereNumber('order')
            ->name('orders.show');
        Route::post('/orders/{order}/dispute', [OrderManagementController::class, 'dispute'])
            ->whereNumber('order')
            ->name('orders.dispute');
        Route::post('/orders/{order}/release', [OrderManagementController::class, 'release'])
            ->whereNumber('order')
            ->name('orders.release');
        Route::post('/orders/{order}/refund', [OrderManagementController::class, 'refund'])
            ->whereNumber('order')
            ->name('orders.refund');

        Route::get('/exchanges', [ExchangeManagementController::class, 'index'])->name('exchanges.index');
        Route::get('/exchanges/{exchangeOffer}', [ExchangeManagementController::class, 'show'])
            ->whereNumber('exchangeOffer')
            ->name('exchanges.show');
        Route::post('/exchanges/{exchangeOffer}/cancel', [ExchangeManagementController::class, 'cancel'])
            ->whereNumber('exchangeOffer')
            ->name('exchanges.cancel');

        Route::get('/reports', [ReportManagementController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [ReportManagementController::class, 'show'])->whereNumber('report')->name('reports.show');
        Route::patch('/reports/{report}/status', [ReportManagementController::class, 'updateStatus'])
            ->whereNumber('report')
            ->name('reports.status');

        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::patch('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

// Superadmin-only routes belong in groups using the "superadmin" alias.
require __DIR__.'/auth.php';
