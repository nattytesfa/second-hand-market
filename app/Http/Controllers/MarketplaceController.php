<?php

namespace App\Http\Controllers;

use App\Http\Requests\Marketplace\BrowseListingsRequest;
use App\Services\MarketplaceListingService;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(private readonly MarketplaceListingService $listings) {}

    public function home(): View
    {
        $options = $this->listings->filterOptions();
        $featuredItems = $this->listings->featured(8);
        $latestItems = $this->listings->latest(8, excludeFeatured: $featuredItems->isNotEmpty());

        if ($latestItems->isEmpty() && $featuredItems->isNotEmpty()) {
            $latestItems = $this->listings->latest(8);
        }

        $recentItems = $this->listings->latest(4);

        return view('marketplace.home', [
            'categories' => $options['categories'],
            'featuredItems' => $featuredItems,
            'latestItems' => $latestItems,
            'recentItems' => $recentItems,
            'title' => __('marketplace.meta.home_title'),
            'metaDescription' => __('marketplace.meta.home_description'),
            'canonical' => route('home'),
        ]);
    }

    public function index(BrowseListingsRequest $request): View
    {
        $filters = $this->listings->filtersFrom($request);
        $items = $this->listings->browse($filters);
        $options = $this->listings->filterOptions();

        $title = $filters['q'] !== null
            ? __('marketplace.meta.search_title', ['term' => $filters['q']])
            : __('marketplace.meta.browse_title');

        return view('marketplace.index', [
            'items' => $items,
            'filters' => $filters,
            'categories' => $options['categories'],
            'areas' => $options['areas'],
            'conditions' => $options['conditions'],
            'title' => $title,
            'metaDescription' => __('marketplace.meta.browse_description'),
            'canonical' => route('marketplace.index'),
        ]);
    }
}
