<?php

namespace Tests\Feature\Marketplace;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_verified_user_can_create_a_listing(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $response = $this->actingAs($user)->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
            'attributes' => [
                'brand' => 'Samsung',
                'model' => 'A54',
                'storage' => '128GB',
            ],
            'images' => [
                $this->fakeImage('phone1.jpg'),
                $this->fakeImage('phone2.jpg'),
            ],
            'primary_image_index' => 1,
        ]));

        $item = Item::sole();

        $response->assertRedirect(route('listings.show', $item));
        $this->assertSame(ItemStatus::Pending, $item->status);
        $this->assertFalse($item->is_featured);
        $this->assertSame($user->id, $item->user_id);
        $this->assertSame($child->id, $item->category_id);
        $this->assertSame(2, $item->images()->count());
        $this->assertTrue($item->images()->reorder('id')->skip(1)->first()->is_primary);
        $this->assertEquals('Samsung', $item->attributes['brand']);
        Storage::disk('public')->assertExists($item->images()->first()->path);
    }

    public function test_unverified_user_cannot_create_a_listing(): void
    {
        $user = User::factory()->unverified()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area))
            ->assertRedirect(route('otp.create', absolute: false));

        $this->assertSame(0, Item::count());
    }

    public function test_suspended_or_banned_user_cannot_create_a_listing(): void
    {
        [$parent, $child, $area] = $this->seedCatalog();

        foreach ([User::factory()->suspended(), User::factory()->banned()] as $factory) {
            $user = $factory->create();

            $this->actingAs($user)
                ->post(route('listings.store'), $this->validPayload($parent, $child, $area))
                ->assertRedirect(route('login', absolute: false));

            $this->assertGuest();
            $this->assertSame(0, Item::count());
        }
    }

    public function test_invalid_category_is_rejected(): void
    {
        $user = User::factory()->create();
        [, , $area] = $this->seedCatalog();
        $inactive = Category::factory()->inactive()->create(['parent_id' => null]);

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), [
                'title' => 'Valid listing title',
                'description' => str_repeat('Detailed description text. ', 4),
                'parent_category_id' => $inactive->id,
                'area_id' => $area->id,
                'price' => 1000,
                'condition' => ItemCondition::Good->value,
                'images' => [$this->fakeImage('a.jpg')],
            ])
            ->assertSessionHasErrors('parent_category_id');
    }

    public function test_invalid_area_is_rejected(): void
    {
        $user = User::factory()->create();
        [$parent, $child] = $this->seedCatalog();
        $inactiveArea = Area::factory()->inactive()->create();

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $inactiveArea))
            ->assertSessionHasErrors('area_id');
    }

    public function test_invalid_price_is_rejected(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'price' => 0,
            ]))
            ->assertSessionHasErrors('price');
    }

    public function test_invalid_purchase_year_is_rejected(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'purchase_year' => 1900,
            ]))
            ->assertSessionHasErrors('purchase_year');

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'purchase_year' => (int) date('Y') + 1,
            ]))
            ->assertSessionHasErrors('purchase_year');

        $this->assertSame(0, Item::count());
    }

    public function test_title_and_description_lengths_are_enforced(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'title' => 'abc',
            ]))
            ->assertSessionHasErrors('title');

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'description' => 'too short',
            ]))
            ->assertSessionHasErrors('description');

        $this->assertSame(0, Item::count());
    }

    public function test_category_specific_attributes_are_validated(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $missingRequired = $this->validPayload($parent, $child, $area, [
            'attributes' => ['model' => 'A54'],
        ]);

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $missingRequired)
            ->assertSessionHasErrors('attributes.brand');

        $unknown = $this->validPayload($parent, $child, $area, [
            'attributes' => ['brand' => 'Samsung', 'model' => 'A54', 'hacked' => 'yes'],
        ]);

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $unknown)
            ->assertSessionHasErrors('attributes');

        $this->assertSame(0, Item::count());
    }

    public function test_attributes_are_rejected_for_categories_without_a_schema(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create([
            'slug' => 'miscellaneous-no-schema',
            'parent_id' => null,
            'is_active' => true,
        ]);
        $area = Area::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($category, null, $area, [
                'category_id' => null,
                'attributes' => ['unexpected' => 'value'],
            ]))
            ->assertSessionHasErrors('attributes');

        $this->assertSame(0, Item::count());
    }

    public function test_create_page_renders_for_a_verified_user(): void
    {
        $user = User::factory()->create();
        $this->seedCatalog();

        $this->actingAs($user)
            ->get(route('listings.create'))
            ->assertOk()
            ->assertSee(__('listings.create'));
    }

    public function test_invalid_image_is_rejected(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'images' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('images.0');
    }

    public function test_maximum_image_count_is_enforced(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $images = [];
        for ($i = 0; $i < 9; $i++) {
            $images[] = $this->fakeImage("img{$i}.jpg");
        }

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'images' => $images,
            ]))
            ->assertSessionHasErrors('images');
    }

    public function test_multiple_image_upload_and_primary_selection(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
            'images' => [
                $this->fakeImage('a.jpg'),
                $this->fakeImage('b.jpg'),
                $this->fakeImage('c.jpg'),
            ],
            'primary_image_index' => 2,
        ]))->assertRedirect();

        $item = Item::sole();
        $this->assertSame(3, $item->images()->count());
        $this->assertTrue($item->images()->reorder('id')->skip(2)->first()->is_primary);
        $this->assertSame(1, $item->images()->where('is_primary', true)->count());
    }

    public function test_adding_images_beyond_the_total_limit_is_rejected(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->create();

        for ($i = 0; $i < 8; $i++) {
            ItemImage::factory()->for($item)->create();
        }

        $this->actingAs($user)
            ->from(route('listings.edit', $item))
            ->post(route('listings.images.store', $item), [
                'images' => [$this->fakeImage('extra.jpg')],
            ])
            ->assertSessionHasErrors('images');

        $this->assertSame(8, $item->images()->count());
    }

    public function test_the_last_image_cannot_be_removed(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->create();
        $image = ItemImage::factory()->primary()->for($item)->create();

        $this->actingAs($user)
            ->from(route('listings.edit', $item))
            ->delete(route('listings.images.destroy', [$item, $image]))
            ->assertSessionHasErrors('images');

        $this->assertDatabaseHas('item_images', ['id' => $image->id]);
    }

    public function test_updating_a_rejected_listing_resubmits_it_for_review(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();
        $item = Item::factory()->for($user)->rejected('Needs clearer photos')->create([
            'category_id' => $child->id,
            'area_id' => $area->id,
        ]);

        $payload = $this->validPayload($parent, $child, $area, [
            'title' => 'Corrected listing title',
        ]);
        unset($payload['images'], $payload['primary_image_index']);

        $this->actingAs($user)
            ->put(route('listings.update', $item), $payload)
            ->assertRedirect(route('listings.show', $item));

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);
        $this->assertNull($item->fresh()->rejection_reason);
    }

    public function test_owner_can_view_edit_and_delete_own_listing(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->create();
        ItemImage::factory()->primary()->for($item)->create();
        ItemImage::factory()->for($item)->create();

        $this->actingAs($user)->get(route('listings.show', $item))->assertOk();
        $this->actingAs($user)->get(route('listings.edit', $item))->assertOk();

        $this->actingAs($user)
            ->delete(route('listings.destroy', $item))
            ->assertRedirect(route('listings.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseMissing('item_images', ['item_id' => $item->id]);
    }

    public function test_unauthorized_user_cannot_edit_or_delete_another_listing(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $item = Item::factory()->for($owner)->create();
        ItemImage::factory()->primary()->for($item)->create();

        $this->actingAs($other)->get(route('listings.edit', $item))->assertForbidden();
        $this->actingAs($other)->put(route('listings.update', $item), [
            'title' => 'Hacked title value',
            'description' => str_repeat('Unauthorized edit attempt text. ', 3),
        ])->assertForbidden();
        $this->actingAs($other)->delete(route('listings.destroy', $item))->assertForbidden();
    }

    public function test_user_can_mark_own_listing_as_sold(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->active()->create();

        $this->actingAs($user)
            ->post(route('listings.sold', $item))
            ->assertRedirect(route('listings.show', $item));

        $this->assertSame(ItemStatus::Sold, $item->fresh()->status);
    }

    public function test_user_cannot_set_status_or_featured_via_mass_assignment(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();

        $this->actingAs($user)
            ->from(route('listings.create'))
            ->post(route('listings.store'), $this->validPayload($parent, $child, $area, [
                'status' => ItemStatus::Active->value,
                'is_featured' => 1,
                'featured_until' => now()->addWeek()->toDateTimeString(),
            ]))
            ->assertSessionHasErrors(['status', 'is_featured', 'featured_until']);

        $this->assertSame(0, Item::count());
    }

    public function test_image_removal_and_primary_update(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->create();
        $first = ItemImage::factory()->primary()->for($item)->create(['path' => 'marketplace/items/1/a.jpg']);
        $second = ItemImage::factory()->for($item)->create(['path' => 'marketplace/items/1/b.jpg']);

        Storage::disk('public')->put($first->path, 'fake');
        Storage::disk('public')->put($second->path, 'fake');

        $this->actingAs($user)
            ->patch(route('listings.images.primary', [$item, $second]))
            ->assertRedirect();

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);

        $this->actingAs($user)
            ->delete(route('listings.images.destroy', [$item, $first]))
            ->assertRedirect();

        $this->assertDatabaseMissing('item_images', ['id' => $first->id]);
        Storage::disk('public')->assertMissing($first->path);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_images_from_another_listing_cannot_be_manipulated(): void
    {
        $user = User::factory()->create();
        $own = Item::factory()->for($user)->create();
        $other = Item::factory()->create();
        $foreignImage = ItemImage::factory()->primary()->for($other)->create();

        $this->actingAs($user)
            ->delete(route('listings.images.destroy', [$own, $foreignImage]))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('listings.images.primary', [$own, $foreignImage]))
            ->assertForbidden();
    }

    public function test_editing_an_approved_listing_returns_it_to_pending(): void
    {
        $user = User::factory()->create();
        [$parent, $child, $area] = $this->seedCatalog();
        $item = Item::factory()->for($user)->active()->create([
            'category_id' => $child->id,
            'area_id' => $area->id,
            'title' => 'Original approved title',
            'description' => str_repeat('Original approved description. ', 3),
            'price' => 2000,
            'condition' => ItemCondition::Good,
            'attributes' => ['brand' => 'Samsung', 'model' => 'A54'],
        ]);
        ItemImage::factory()->primary()->for($item)->create();

        $payload = $this->validPayload($parent, $child, $area, [
            'title' => 'Changed approved title',
            'description' => str_repeat('Changed approved description. ', 3),
            'price' => 2500,
            'attributes' => [
                'brand' => 'Samsung',
                'model' => 'A55',
            ],
        ]);
        unset($payload['images'], $payload['primary_image_index']);

        $this->actingAs($user)
            ->put(route('listings.update', $item), $payload)
            ->assertRedirect(route('listings.show', $item));

        $fresh = $item->fresh();
        $this->assertSame(ItemStatus::Pending, $fresh->status);
        $this->assertSame('Changed approved title', $fresh->title);
        $this->assertSame('2500.00', $fresh->price);
    }

    public function test_adding_images_to_active_listing_requires_reapproval(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->for($user)->active()->create();
        ItemImage::factory()->primary()->for($item)->create();

        $this->actingAs($user)
            ->post(route('listings.images.store', $item), [
                'images' => [$this->fakeImage('extra.jpg')],
            ])
            ->assertRedirect();

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);
        $this->assertSame(2, $item->images()->count());
    }

    /**
     * Build a valid JPEG upload without requiring ext-gd in the test host.
     */
    private function fakeImage(string $name = 'image.jpg'): UploadedFile
    {
        $jpeg = base64_decode(
            '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////'
            .'2wBDAf//////////////////////////////////////////////////////////////////////////////////////'
            .'wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oA'
            .'DAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAA'
            .'AAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAA'
            .'AAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAA'
            .'ABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/EH//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEC'
            .'AQE/EH//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/EH//2Q=='
        );

        return UploadedFile::fake()->createWithContent($name, $jpeg);
    }

    /**
     * @return array{0: Category, 1: Category, 2: Area}
     */
    private function seedCatalog(): array
    {
        $parent = Category::factory()->create([
            'slug' => 'phones-tablets',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $child = Category::factory()->childOf($parent)->create([
            'slug' => 'smartphones',
            'is_active' => true,
        ]);

        $area = Area::factory()->create(['is_active' => true]);

        return [$parent, $child, $area];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(Category $parent, ?Category $child, Area $area, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Valid listing title',
            'description' => str_repeat('Detailed description text. ', 4),
            'parent_category_id' => $parent->id,
            'category_id' => $child?->id,
            'area_id' => $area->id,
            'price' => 1500.50,
            'is_negotiable' => 1,
            'condition' => ItemCondition::Good->value,
            'reason_for_selling' => 'Upgrading',
            'purchase_year' => 2021,
            'attributes' => [
                'brand' => 'Samsung',
                'model' => 'A54',
            ],
            'images' => [
                $this->fakeImage('listing.jpg'),
            ],
        ], $overrides);
    }
}
