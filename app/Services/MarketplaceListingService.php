<?php

namespace App\Services;

use App\Enums\ItemCondition;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class MarketplaceListingService
{
    public const PER_PAGE = 12;

    /**
     * Relations required by every marketplace item card. Eager loading here
     * prevents N+1 queries on the homepage, browse page and detail page.
     *
     * @var list<string>
     */
    public const CARD_RELATIONS = [
        'primaryImage',
        'category.parent',
        'area',
    ];

    /**
     * @return Builder<Item>
     */
    public function baseQuery(): Builder
    {
        $query = Item::query()
            ->publiclyVisible()
            ->with(self::CARD_RELATIONS);

        // Cards render heart state. Load only the signed-in user's favorite
        // rows so the whole result set still costs a single query.
        if (($userId = auth()->id()) !== null) {
            $query->with([
                'favorites' => fn ($favorites) => $favorites
                    ->where('user_id', $userId),
            ]);
        }

        return $query;
    }

    /**
     * @return Collection<int, Item>
     */
    public function featured(int $limit = 8): Collection
    {
        return $this->baseQuery()
            ->currentlyFeatured()
            ->orderByDesc('featured_until')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Item>
     */
    public function latest(int $limit = 8, bool $excludeFeatured = false): Collection
    {
        $query = $this->baseQuery();

        if ($excludeFeatured) {
            $query->notCurrentlyFeatured();
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function browse(array $filters): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        $this->applyFilters($query, $filters);

        return $this->applySort($query, (string) ($filters['sort'] ?? 'newest'))
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Similar listings share the item's category (or its parent category) and
     * use the same public visibility rules as every other catalogue query.
     *
     * @return Collection<int, Item>
     */
    public function similar(Item $item, int $limit = 4): Collection
    {
        $item->loadMissing('category');

        $query = $this->baseQuery()->whereKeyNot($item->getKey());

        if ($item->category !== null) {
            $parentId = $item->category->parent_id ?? $item->category->id;

            $query->whereHas('category', function (Builder $category) use ($parentId): void {
                $category->where('id', $parentId)
                    ->orWhere('parent_id', $parentId);
            });
        } else {
            $query->where('category_id', $item->category_id);
        }

        return $this->applySort($query, 'newest')
            ->limit($limit)
            ->get();
    }

    /**
     * Convert raw query input into safe, allow-listed filter values. Invalid
     * values are omitted rather than trusted or surfaced as database input.
     *
     * @return array{
     *     q: ?string,
     *     category: ?int,
     *     subcategory: ?int,
     *     condition: list<string>,
     *     area: ?int,
     *     price_min: ?float,
     *     price_max: ?float,
     *     negotiable: ?bool,
     *     sort: string
     * }
     */
    public function filtersFrom(Request $request): array
    {
        $filters = [
            'q' => $this->normalizeSearch($this->queryValue($request, ['q', 'search'])),
            'category' => $this->positiveInt($this->queryValue($request, ['category', 'category_id', 'main_category'])),
            'subcategory' => $this->positiveInt($this->queryValue($request, ['subcategory', 'subcategory_id'])),
            'condition' => $this->normalizeCondition($request->query('condition')),
            'area' => $this->positiveInt($this->queryValue($request, [
                'neighborhood',
                'kebele',
                'sub_city',
                'area',
                'area_id',
            ])),
            'price_min' => $this->normalizePrice($this->queryValue($request, ['price_min', 'min_price'])),
            'price_max' => $this->normalizePrice($this->queryValue($request, ['price_max', 'max_price'])),
            'negotiable' => $this->normalizeBoolean($request->query('negotiable')),
            'sort' => $this->normalizeSort($request->query('sort')),
        ];

        if ($filters['price_min'] !== null
            && $filters['price_max'] !== null
            && $filters['price_min'] > $filters['price_max']) {
            $filters['price_min'] = null;
            $filters['price_max'] = null;
        }

        return $filters;
    }

    /**
     * @return array{categories: Collection<int, Category>, areas: Collection<int, Area>, conditions: list<ItemCondition>}
     */
    public function filterOptions(): array
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with([
                'children' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('name_en'),
            ])
            ->orderBy('name_en')
            ->get();

        $areas = Area::query()
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', fn (Builder $parent): Builder => $parent
                        ->where('is_active', true));
            })
            ->with('parent')
            ->orderByRaw("CASE areas.type WHEN 'sub_city' THEN 0 WHEN 'kebele' THEN 1 ELSE 2 END")
            ->orderBy('name_en')
            ->get();

        return [
            'categories' => $categories,
            'areas' => $areas,
            'conditions' => ItemCondition::cases(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (is_string($filters['q'] ?? null) && $filters['q'] !== '') {
            $this->applySearch($query, $filters['q']);
        }

        if (($categoryId = $filters['category'] ?? null) !== null) {
            $categoryExists = Category::query()
                ->whereKey($categoryId)
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->exists();

            if ($categoryExists) {
                $query->whereHas('category', function (Builder $category) use ($categoryId): void {
                    $category->where('id', $categoryId)
                        ->orWhere('parent_id', $categoryId);
                });
            }
        }

        if (($subcategoryId = $filters['subcategory'] ?? null) !== null) {
            $subcategoryExists = Category::query()
                ->whereKey($subcategoryId)
                ->whereNotNull('parent_id')
                ->where('is_active', true)
                ->exists();

            if ($subcategoryExists) {
                $query->where('category_id', $subcategoryId);
            }
        }

        if (($conditions = $filters['condition'] ?? []) !== []) {
            $query->whereIn('condition', $conditions);
        }

        if (($areaId = $filters['area'] ?? null) !== null) {
            $this->applyAreaFilter($query, $areaId);
        }

        if (($min = $filters['price_min'] ?? null) !== null) {
            $query->where('price', '>=', $min);
        }

        if (($max = $filters['price_max'] ?? null) !== null) {
            $query->where('price', '<=', $max);
        }

        if (($negotiable = $filters['negotiable'] ?? null) !== null) {
            $query->where('is_negotiable', $negotiable);
        }
    }

    private function applySearch(Builder $query, string $term): void
    {
        // "!" is used as an explicit SQL ESCAPE character so user supplied
        // % and _ are treated as literal characters, never wildcards.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $like = '%'.$escaped.'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->whereRaw("items.title LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("items.description LIKE ? ESCAPE '!'", [$like]);
        });
    }

    private function applyAreaFilter(Builder $query, int $areaId): void
    {
        $areaExists = Area::query()
            ->whereKey($areaId)
            ->where('is_active', true)
            ->exists();

        if (! $areaExists) {
            return;
        }

        // Selecting a sub-city or kebele also includes its active descendants
        // without loading the hierarchy into application memory.
        $query->whereHas('area', function (Builder $area) use ($areaId): void {
            $area->where('id', $areaId)
                ->orWhere('parent_id', $areaId)
                ->orWhereIn('parent_id', Area::query()->select('id')->where('parent_id', $areaId));
        });
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query
                ->orderBy('price')
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
            'price_desc' => $query
                ->orderByDesc('price')
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
            default => $query
                ->featuredFirst()
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        };
    }

    private function normalizeSearch(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = strip_tags($value);
        $value = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value);
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        if (mb_strlen($value) < 2) {
            return null;
        }

        return mb_substr($value, 0, 100);
    }

    /**
     * @return list<string>
     */
    private function normalizeCondition(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];
        $allowed = ItemCondition::values();

        return array_values(array_unique(array_filter(
            $values,
            fn (mixed $candidate): bool => is_string($candidate) && in_array($candidate, $allowed, true)
        )));
    }

    private function normalizePrice(mixed $value): ?float
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $price = filter_var($value, FILTER_VALIDATE_FLOAT);

        if ($price === false || ! is_finite($price) || $price < 0) {
            return null;
        }

        $maximum = (float) config('marketplace.listing.price_max', 999_999_999.99);

        return $price <= $maximum ? (float) $price : null;
    }

    private function normalizeBoolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1 ? true : ($value === 0 ? false : null);
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    private function normalizeSort(mixed $value): string
    {
        if (! is_string($value)) {
            return 'newest';
        }

        $sort = match ($value) {
            'price_asc', 'price_low_high', 'price-low-high' => 'price_asc',
            'price_desc', 'price_high_low', 'price-high-low' => 'price_desc',
            default => 'newest',
        };

        return $sort;
    }

    /**
     * @param  list<string>  $keys
     */
    private function queryValue(Request $request, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = $request->query($key);

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function positiveInt(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $integer === false ? null : (int) $integer;
    }
}
