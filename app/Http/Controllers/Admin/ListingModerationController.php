<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexListingsRequest;
use App\Http\Requests\Listings\RejectItemRequest;
use App\Models\Item;
use App\Services\ItemImageService;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ListingModerationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('moderateAny', Item::class);

        $items = Item::query()
            ->where('status', ItemStatus::Pending)
            ->with(['user', 'category.parent', 'area', 'primaryImage'])
            ->oldest()
            ->paginate(15);

        return view('admin.listings.pending', compact('items'));
    }

    public function all(IndexListingsRequest $request): View
    {
        $filters = $request->validated();

        $items = Item::query()
            ->with(['user', 'category.parent', 'area', 'primaryImage'])
            ->withCount('reports')
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $like = LikePattern::contains($term);

                $query->where(function (Builder $query) use ($like): void {
                    $query->whereRaw("items.title LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("items.description LIKE ? ESCAPE '!'", [$like]);
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.listings.index', [
            'items' => $items,
            'filters' => [
                'q' => $filters['q'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
            'statuses' => ItemStatus::cases(),
        ]);
    }

    public function show(Item $item): View
    {
        $this->authorize('review', $item);

        $item->load(['user', 'category.parent', 'area', 'images']);

        return view('admin.listings.show', compact('item'));
    }

    public function approve(Item $item): RedirectResponse
    {
        $this->authorize('approve', $item);

        $item->approve();

        return redirect()
            ->route('admin.listings.pending')
            ->with('status', __('moderation.approved'));
    }

    public function reject(RejectItemRequest $request, Item $item): RedirectResponse
    {
        $this->authorize('reject', $item);

        $item->reject($request->validated('reason'));

        return redirect()
            ->route('admin.listings.pending')
            ->with('status', __('moderation.rejected'));
    }

    public function destroy(Item $item, ItemImageService $images): RedirectResponse
    {
        $this->authorize('remove', $item);

        DB::transaction(function () use ($item, $images): void {
            $images->deleteAllForItem($item);
            $item->delete();
        });

        return redirect()
            ->route('admin.listings.index')
            ->with('status', __('admin.listings.removed'));
    }
}
