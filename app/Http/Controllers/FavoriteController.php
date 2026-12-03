<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Item;
use App\Services\MarketplaceListingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * Show only the signed-in user's favorites whose listings are still part
     * of the public catalogue. Sold, hidden and rejected listings remain in
     * the database but are never rendered here.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $favorites = $user->favorites()
            ->whereHas('item', fn (Builder $query): Builder => $query->publiclyVisible())
            ->with([
                'item' => fn ($query) => $query
                    ->publiclyVisible()
                    ->with(MarketplaceListingService::CARD_RELATIONS),
            ])
            ->latest('id')
            ->paginate(MarketplaceListingService::PER_PAGE)
            ->withQueryString();

        return view('favorites.index', [
            'favorites' => $favorites,
        ]);
    }

    public function store(Request $request, Item $item): RedirectResponse
    {
        // Browsers may only favorite listings that are currently public.
        abort_unless($item->isPubliclyVisible(), 404);

        $user = $request->user();

        try {
            $favorite = Favorite::query()->firstOrCreate([
                'user_id' => $user->getKey(),
                'item_id' => $item->getKey(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A concurrent request won the race. The unique constraint kept
            // the data correct, so treat the operation as a success.
            return back()->with('status', __('favorites.messages.already_saved'));
        }

        return back()->with(
            'status',
            $favorite->wasRecentlyCreated
                ? __('favorites.messages.added')
                : __('favorites.messages.already_saved')
        );
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        // Ownership comes exclusively from the authenticated session. The
        // browser can only name an item, never somebody else's favorite row.
        $deleted = $request->user()
            ->favorites()
            ->where('item_id', $item->getKey())
            ->delete();

        if ($deleted === 0) {
            return back()->with('error', __('favorites.messages.not_favorited'));
        }

        return back()->with('status', __('favorites.messages.removed'));
    }
}
