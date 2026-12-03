<?php

namespace App\Http\Controllers;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Http\Requests\Listings\StoreItemRequest;
use App\Http\Requests\Listings\UpdateItemRequest;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use App\Services\ItemImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Item::class);

        $items = $request->user()
            ->items()
            ->with(['category', 'area', 'primaryImage'])
            ->latest()
            ->paginate(12);

        return view('listings.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Item::class);

        return view('listings.create', $this->formData());
    }

    public function store(StoreItemRequest $request, ItemImageService $images): RedirectResponse
    {
        $item = DB::transaction(function () use ($request, $images) {
            $item = $request->user()->items()->create($request->listingPayload());

            // Status is never taken from input; model default is pending.
            $item->forceFill([
                'status' => ItemStatus::Pending,
                'is_featured' => false,
                'featured_until' => null,
                'views' => 0,
            ])->save();

            /** @var list<UploadedFile> $files */
            $files = array_values($request->file('images', []));
            $images->storeMany(
                $item,
                $files,
                $request->filled('primary_image_index') ? $request->integer('primary_image_index') : null
            );

            return $item;
        });

        return redirect()
            ->route('listings.show', $item)
            ->with('status', __('listings.success.created'));
    }

    public function show(Item $item): View
    {
        $this->authorize('view', $item);

        $item->load(['category.parent', 'area', 'images']);

        return view('listings.show', compact('item'));
    }

    public function edit(Item $item): View
    {
        $this->authorize('update', $item);

        $item->load(['category.parent', 'images']);

        return view('listings.edit', array_merge($this->formData(), [
            'item' => $item,
        ]));
    }

    public function update(UpdateItemRequest $request, Item $item, ItemImageService $images): RedirectResponse
    {
        $this->authorize('update', $item);

        DB::transaction(function () use ($request, $item, $images) {
            $wasRejected = $item->status === ItemStatus::Rejected;
            $payload = $request->listingPayload();
            $needsReapproval = $item->status === ItemStatus::Active
                && $item->hasSubstantiveChanges($payload);

            $item->fill($payload)->save();

            if ($request->hasFile('images')) {
                /** @var list<UploadedFile> $files */
                $files = array_values($request->file('images', []));
                $primaryIndex = $request->filled('primary_image_index')
                    ? $request->integer('primary_image_index')
                    : null;

                // Image changes on an active listing are requeued inside the service.
                $images->storeMany($item, $files, $primaryIndex);

                if ($wasRejected) {
                    $item->returnToPendingForModeration();
                }

                return;
            }

            if ($needsReapproval || $wasRejected) {
                $item->returnToPendingForModeration();
            }
        });

        return redirect()
            ->route('listings.show', $item)
            ->with('status', __('listings.success.updated'));
    }

    public function destroy(Item $item, ItemImageService $images): RedirectResponse
    {
        $this->authorize('delete', $item);

        DB::transaction(function () use ($item, $images) {
            $images->deleteAllForItem($item);
            $item->delete();
        });

        return redirect()
            ->route('listings.index')
            ->with('status', __('listings.success.deleted'));
    }

    public function markSold(Item $item): RedirectResponse
    {
        $this->authorize('markSold', $item);

        $item->markSold();

        return redirect()
            ->route('listings.show', $item)
            ->with('status', __('listings.success.marked_sold'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('name_en')])
            ->orderBy('name_en')
            ->get();

        $areas = Area::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name_en')
            ->get();

        $attributeSchemas = [];

        foreach ($categories as $category) {
            $attributeSchemas[$category->id] = $category->attributeSchema();

            foreach ($category->children as $child) {
                $attributeSchemas[$child->id] = $child->attributeSchema();
            }
        }

        return [
            'categories' => $categories,
            'areas' => $areas,
            'conditions' => ItemCondition::cases(),
            'attributeSchemas' => $attributeSchemas,
            'maxImages' => (int) config('marketplace.images.max_per_item', 8),
        ];
    }
}
