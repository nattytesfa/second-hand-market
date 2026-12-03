<?php

namespace App\Http\Controllers;

use App\Http\Requests\Listings\StoreItemImagesRequest;
use App\Models\Item;
use App\Models\ItemImage;
use App\Services\ItemImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class ItemImageController extends Controller
{
    public function store(StoreItemImagesRequest $request, Item $item, ItemImageService $images): RedirectResponse
    {
        /** @var list<UploadedFile> $files */
        $files = array_values($request->file('images', []));

        $images->storeMany(
            $item,
            $files,
            $request->filled('primary_image_index') ? $request->integer('primary_image_index') : null
        );

        return back()->with('status', __('listings.success.images_added'));
    }

    public function destroy(Item $item, ItemImage $image, ItemImageService $images): RedirectResponse
    {
        $this->authorize('delete', $image);

        if ($image->item_id !== $item->id) {
            abort(404);
        }

        $images->delete($item, $image);

        return back()->with('status', __('listings.success.image_removed'));
    }

    public function makePrimary(Item $item, ItemImage $image, ItemImageService $images): RedirectResponse
    {
        $this->authorize('setPrimary', $image);

        if ($image->item_id !== $item->id) {
            abort(404);
        }

        $images->makePrimary($item, $image);

        return back()->with('status', __('listings.success.primary_updated'));
    }
}
