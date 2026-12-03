<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\ItemViewCounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicItemController extends Controller
{
    public function __construct(private readonly ItemViewCounter $views) {}

    public function show(Request $request, Item $item, ?string $slug = null): View|RedirectResponse
    {
        $item->loadMissing(['user', 'category.parent', 'area', 'images']);

        // Pending, rejected and sold listings, and listings from inactive
        // sellers, are indistinguishable from missing records to the public.
        abort_unless($item->isPubliclyVisible(), 404);

        $canonicalSlug = $item->publicSlug();

        if ($slug !== null && $slug !== $canonicalSlug) {
            return redirect()->route('items.show', [
                'item' => $item,
                'slug' => $canonicalSlug,
            ], 301);
        }

        $this->views->increment($item);

        $title = $item->title.' · '.config('app.name', 'Adama Second-Hand Market');
        $metaDescription = Str::limit(trim(strip_tags($item->description)), 155);
        $canonicalUrl = route('items.show', [
            'item' => $item,
            'slug' => $canonicalSlug,
        ]);

        return view('items.show', compact('item', 'title', 'metaDescription', 'canonicalUrl'));
    }
}
