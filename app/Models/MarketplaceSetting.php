<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'featured_listing_price',
        'featured_listing_duration_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'featured_listing_price' => 'decimal:2',
            'featured_listing_duration_days' => 'integer',
        ];
    }

    /**
     * Marketplace settings are a singleton row. Defaults come from config so
     * a fresh install still renders a usable settings screen.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'featured_listing_price' => config('marketplace.featured.price', 0),
            'featured_listing_duration_days' => config('marketplace.featured.duration_days', 7),
        ]);
    }
}
