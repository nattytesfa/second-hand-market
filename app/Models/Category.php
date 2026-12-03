<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedName;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasTranslatedName;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name_en',
        'name_am',
        'name_om',
        'slug',
        'parent_id',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function subcategories(): HasMany
    {
        return $this->children();
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * Attribute schema for this category, falling back to the parent main category.
     *
     * @return list<array{key: string, type: string, required?: bool}>
     */
    public function attributeSchema(): array
    {
        /** @var array{fields?: list<array{key: string, type: string, required?: bool}>}|null $schema */
        $schema = config("item_attributes.{$this->slug}");

        if (is_array($schema) && isset($schema['fields'])) {
            return $schema['fields'];
        }

        $this->loadMissing('parent');

        if ($this->parent) {
            return $this->parent->attributeSchema();
        }

        return [];
    }
}
