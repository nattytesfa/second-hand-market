<?php

namespace App\Models;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'is_negotiable' => false,
        'is_featured' => false,
        'views' => 0,
    ];

    /**
     * Privileged fields (status, featured, views, rejection) are intentionally
     * absent so browser submissions cannot mass-assign them.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'area_id',
        'title',
        'description',
        'price',
        'is_negotiable',
        'condition',
        'reason_for_selling',
        'purchase_year',
        'attributes',
    ];

    /**
     * Fields that require moderation reapproval when changed on an active listing.
     *
     * @var list<string>
     */
    public const SUBSTANTIVE_FIELDS = [
        'category_id',
        'area_id',
        'title',
        'description',
        'price',
        'is_negotiable',
        'condition',
        'reason_for_selling',
        'purchase_year',
        'attributes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_negotiable' => 'boolean',
            'condition' => ItemCondition::class,
            'attributes' => 'array',
            'status' => ItemStatus::class,
            'is_featured' => 'boolean',
            'featured_until' => 'datetime',
            'views' => 'integer',
            'purchase_year' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Item $item): void {
            $item->images()->get()->each->delete();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ItemImage::class)->where('is_primary', true);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Cards can render favorite state without a query when callers eager load
     * the current user's favorites. The fallback keeps single-item pages safe.
     */
    public function isFavoritedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->relationLoaded('favorites')) {
            return $this->favorites->contains(
                fn (Favorite $favorite): bool => (int) $favorite->user_id === (int) $user->getKey()
            );
        }

        return $this->favorites()
            ->where('user_id', $user->getKey())
            ->exists();
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    /**
     * Only approved listings from active sellers are part of the public catalog.
     * Featured status is deliberately not part of the criteria: it can never
     * bypass moderation.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ItemStatus::Active)
            ->whereHas('user', fn (Builder $seller): Builder => $seller
                ->where('status', User::STATUS_ACTIVE));
    }

    /**
     * A listing is featured only while its paid feature window is open. A
     * missing or expired featured_until never grants featured priority.
     */
    public function scopeCurrentlyFeatured(Builder $query): Builder
    {
        return $query
            ->where('is_featured', true)
            ->whereNotNull('featured_until')
            ->where('featured_until', '>', now());
    }

    public function scopeNotCurrentlyFeatured(Builder $query): Builder
    {
        return $query->where(function (Builder $query): Builder {
            return $query
                ->where('is_featured', false)
                ->orWhereNull('featured_until')
                ->orWhere('featured_until', '<=', now());
        });
    }

    /**
     * Pins currently featured listings above ordinary results without changing
     * the order inside each group. Callers append the final sort afterwards.
     */
    public function scopeFeaturedFirst(Builder $query): Builder
    {
        return $query->orderByRaw(
            'CASE WHEN items.is_featured = ? AND items.featured_until IS NOT NULL AND items.featured_until > ? THEN 1 ELSE 0 END DESC',
            [true, now()]
        );
    }

    public function isCurrentlyFeatured(): bool
    {
        return $this->is_featured
            && $this->featured_until !== null
            && $this->featured_until->isFuture();
    }

    public function isPubliclyVisible(): bool
    {
        if ($this->status !== ItemStatus::Active) {
            return false;
        }

        $seller = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        return $seller?->isActive() === true;
    }

    /**
     * Stable, human-readable URL segment derived from the title. The ID in the
     * route remains the source of truth; the slug is only decorative.
     */
    public function publicSlug(): string
    {
        return Str::slug($this->title) ?: 'item-'.$this->getKey();
    }

    public function approve(): void
    {
        $this->forceFill([
            'status' => ItemStatus::Active,
            'rejection_reason' => null,
        ])->save();
    }

    public function reject(string $reason): void
    {
        $this->forceFill([
            'status' => ItemStatus::Rejected,
            'rejection_reason' => $reason,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $incoming
     */
    public function hasSubstantiveChanges(array $incoming): bool
    {
        foreach (self::SUBSTANTIVE_FIELDS as $field) {
            if (! array_key_exists($field, $incoming)) {
                continue;
            }

            $current = $this->getAttribute($field);
            $next = $incoming[$field];

            if ($field === 'attributes') {
                if ($this->normalizeComparable($current) !== $this->normalizeComparable($next)) {
                    return true;
                }

                continue;
            }

            if ($field === 'price') {
                // Compare at currency precision without requiring ext-bcmath.
                if (number_format((float) $current, 2, '.', '') !== number_format((float) $next, 2, '.', '')) {
                    return true;
                }

                continue;
            }

            if ($field === 'condition' && $current instanceof ItemCondition) {
                $current = $current->value;
            }

            if ($field === 'is_negotiable') {
                $current = (bool) $current;
                $next = (bool) $next;
            }

            if ($current != $next) {
                return true;
            }
        }

        return false;
    }

    public function returnToPendingForModeration(): void
    {
        $this->forceFill([
            'status' => ItemStatus::Pending,
            'rejection_reason' => null,
        ])->save();
    }

    public function markSold(): void
    {
        $this->forceFill([
            'status' => ItemStatus::Sold,
        ])->save();
    }

    private function normalizeComparable(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            ksort($value);

            return json_encode($value) ?: '';
        }

        return (string) $value;
    }
}
