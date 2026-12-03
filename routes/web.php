<?php

use App\Http\Controllers\Admin\ListingModerationController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemImageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Public item detail page. Hidden listings respond with 404 from the controller.
Route::get('/items/{item}/{slug?}', [PublicItemController::class, 'show'])
    ->whereNumber('item')
    ->name('items.show');

// Available to guests and authenticated users; session-backed and CSRF protected.
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware('phone.verified')->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update'])->name('profile.update');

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

// Listing moderation. The "admin" middleware already allows both admins and
// superadmins and terminates sessions for inactive accounts.
Route::middleware(['auth', 'account.active', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/listings/pending', [ListingModerationController::class, 'index'])->name('listings.pending');
        Route::get('/listings/{item}', [ListingModerationController::class, 'show'])->whereNumber('item')->name('listings.show');
        Route::patch('/listings/{item}/approve', [ListingModerationController::class, 'approve'])->whereNumber('item')->name('listings.approve');
        Route::patch('/listings/{item}/reject', [ListingModerationController::class, 'reject'])->whereNumber('item')->name('listings.reject');
    });

// Superadmin-only routes belong in groups using the "superadmin" alias.
// Full admin dashboards and statistics belong to Phase 4.
require __DIR__.'/auth.php';
