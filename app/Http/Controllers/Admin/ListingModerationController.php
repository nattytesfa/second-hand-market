<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Listings\RejectItemRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
