<?php

namespace Tests\Feature\Marketplace;

use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Category;
use Database\Seeders\AreaSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_seeder_creates_main_categories_and_subcategories(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertSame(10, Category::query()->whereNull('parent_id')->count());
        $this->assertGreaterThan(10, Category::query()->whereNotNull('parent_id')->count());

        $phones = Category::query()->where('slug', 'phones-tablets')->first();
        $this->assertNotNull($phones);
        $this->assertSame('Phones & Tablets', $phones->name_en);
        $this->assertSame('ስልኮች እና ታብሌቶች', $phones->name_am);
        $this->assertSame('Bilbilaalee fi Taabileetota', $phones->name_om);
        $this->assertTrue($phones->children()->where('slug', 'smartphones')->exists());
    }

    public function test_category_seeder_is_idempotent_and_preserves_manual_edits(): void
    {
        $this->seed(CategorySeeder::class);

        $category = Category::query()->where('slug', 'furniture')->firstOrFail();
        $category->update([
            'name_en' => 'Manually Edited Furniture',
            'is_active' => false,
        ]);

        $countAfterFirst = Category::count();

        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertSame($countAfterFirst, Category::count());
        $this->assertSame('Manually Edited Furniture', $category->fresh()->name_en);
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_area_seeder_creates_sample_hierarchy(): void
    {
        $this->seed(AreaSeeder::class);

        $this->assertSame(3, Area::query()->where('type', AreaType::SubCity)->count());
        $this->assertGreaterThan(0, Area::query()->where('type', AreaType::Kebele)->count());
        $this->assertGreaterThan(0, Area::query()->where('type', AreaType::Neighborhood)->count());

        $subCity = Area::query()
            ->where('name_en', '[SAMPLE] Adama Sub-City North')
            ->first();

        $this->assertNotNull($subCity);
        $this->assertTrue($subCity->children()->exists());
        $this->assertStringContainsString('[SAMPLE]', $subCity->name_en);
    }

    public function test_area_seeder_is_idempotent_and_preserves_manual_edits(): void
    {
        $this->seed(AreaSeeder::class);

        $area = Area::query()
            ->where('name_en', '[SAMPLE] Adama Sub-City North')
            ->firstOrFail();

        $area->update([
            'name_am' => 'Edited Amharic Name',
            'is_active' => false,
        ]);

        $countAfterFirst = Area::count();

        $this->seed(AreaSeeder::class);
        $this->seed(AreaSeeder::class);

        $this->assertSame($countAfterFirst, Area::count());
        $this->assertSame('Edited Amharic Name', $area->fresh()->name_am);
        $this->assertFalse($area->fresh()->is_active);
    }

    public function test_database_seeder_registers_marketplace_seeders(): void
    {
        config()->set('services.superadmin', [
            'name' => null,
            'phone' => null,
            'password' => null,
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Category::count());
        $this->assertGreaterThan(0, Area::count());
    }
}
