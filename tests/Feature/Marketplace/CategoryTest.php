<?php

namespace Tests\Feature\Marketplace;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_category_can_be_created(): void
    {
        $category = Category::factory()->create([
            'name_en' => 'Phones & Tablets',
            'name_am' => 'ስልኮች እና ታብሌቶች',
            'name_om' => 'Bilbilaalee fi Taabileetota',
            'slug' => 'phones-tablets',
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'slug' => 'phones-tablets',
            'is_active' => true,
            'parent_id' => null,
        ]);
    }

    public function test_parent_child_category_relationships(): void
    {
        $parent = Category::factory()->create(['slug' => 'electronics']);
        $child = Category::factory()->childOf($parent)->create(['slug' => 'tvs']);

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->contains($child));
        $this->assertTrue($parent->subcategories->contains($child));
        $this->assertTrue($parent->isRoot());
        $this->assertFalse($child->isRoot());
    }

    public function test_translated_names_follow_application_locale(): void
    {
        $category = Category::factory()->create([
            'name_en' => 'Furniture',
            'name_am' => 'ፈርኒቸር',
            'name_om' => 'Meeshaalee Manaa',
        ]);

        app()->setLocale('en');
        $this->assertSame('Furniture', $category->translatedName());
        $this->assertSame('Furniture', $category->name);

        app()->setLocale('am');
        $this->assertSame('ፈርኒቸር', $category->translatedName());
        $this->assertSame('ፈርኒቸር', $category->name);

        app()->setLocale('om');
        $this->assertSame('Meeshaalee Manaa', $category->translatedName());

        $this->assertSame('ፈርኒቸር', $category->translatedName('am'));
        $this->assertSame('Furniture', $category->translatedName('fr'));
    }

    public function test_category_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'vehicles']);

        $this->expectException(QueryException::class);

        Category::factory()->create(['slug' => 'vehicles']);
    }

    public function test_inactive_categories_are_supported(): void
    {
        $category = Category::factory()->inactive()->create();

        $this->assertFalse($category->is_active);
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }
}
