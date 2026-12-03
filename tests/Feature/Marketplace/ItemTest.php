<?php

namespace Tests\Feature\Marketplace;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_belongs_to_user_category_and_area(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $area = Area::factory()->create();

        $item = Item::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'Used Samsung Phone',
        ]);

        $this->assertTrue($item->user->is($user));
        $this->assertTrue($item->category->is($category));
        $this->assertTrue($item->area->is($area));
        $this->assertTrue($user->items->contains($item));
        $this->assertTrue($category->items->contains($item));
        $this->assertTrue($area->items->contains($item));
    }

    public function test_json_attributes_are_stored_and_retrieved(): void
    {
        $attributes = [
            'brand' => 'Samsung',
            'model' => 'Galaxy A54',
            'storage' => '128GB',
            'ram' => '8GB',
            'color' => 'Black',
        ];

        $item = Item::factory()->withAttributes($attributes)->create();

        // MySQL may reorder JSON object keys; compare values, not key order.
        $this->assertEquals($attributes, $item->fresh()->attributes);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
        ]);

        $raw = DB::table('items')->where('id', $item->id)->value('attributes');
        $this->assertIsString($raw);
        $this->assertEquals($attributes, json_decode($raw, true));
    }

    public function test_item_condition_values_are_cast_to_enum(): void
    {
        foreach (ItemCondition::cases() as $condition) {
            $item = Item::factory()->create(['condition' => $condition]);

            $this->assertSame($condition, $item->fresh()->condition);
            $this->assertContains($condition->value, ItemCondition::values());
        }
    }

    public function test_listing_status_values_are_cast_to_enum(): void
    {
        foreach (ItemStatus::cases() as $status) {
            $item = Item::factory()->create(['status' => $status]);

            $this->assertSame($status, $item->fresh()->status);
            $this->assertContains($status->value, ItemStatus::values());
        }
    }

    public function test_item_casts_price_and_feature_flags(): void
    {
        $item = Item::factory()->create([
            'price' => '12500.50',
            'is_negotiable' => true,
            'is_featured' => true,
            'featured_until' => now()->addWeek(),
            'views' => 42,
        ]);

        $fresh = $item->fresh();

        $this->assertSame('12500.50', $fresh->price);
        $this->assertTrue($fresh->is_negotiable);
        $this->assertTrue($fresh->is_featured);
        $this->assertNotNull($fresh->featured_until);
        $this->assertSame(42, $fresh->views);
        $this->assertSame(ItemStatus::Pending, Item::factory()->make()->status);
    }

    public function test_foreign_key_constraints_reject_invalid_relations(): void
    {
        $category = Category::factory()->create();
        $area = Area::factory()->create();

        try {
            Item::factory()->create([
                'user_id' => 999_999,
                'category_id' => $category->id,
                'area_id' => $area->id,
            ]);
            $this->fail('Expected foreign key violation for invalid user_id.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('foreign', strtolower($exception->getMessage()));
        }

        $user = User::factory()->create();

        try {
            Item::factory()->create([
                'user_id' => $user->id,
                'category_id' => 999_999,
                'area_id' => $area->id,
            ]);
            $this->fail('Expected foreign key violation for invalid category_id.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('foreign', strtolower($exception->getMessage()));
        }

        try {
            Item::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'area_id' => 999_999,
            ]);
            $this->fail('Expected foreign key violation for invalid area_id.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('foreign', strtolower($exception->getMessage()));
        }
    }

    public function test_category_attribute_schema_is_available_for_phase_two_two(): void
    {
        $category = Category::factory()->create(['slug' => 'phones-tablets']);
        $schema = $category->attributeSchema();

        $this->assertNotEmpty($schema);
        $this->assertSame('brand', $schema[0]['key']);
        $this->assertSame(
            ['brand', 'model', 'storage', 'ram', 'color'],
            array_column($schema, 'key')
        );
    }
}
