<?php

namespace Tests\Feature\Marketplace;

use App\Enums\ItemCondition;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicItemPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_active_listing_details_are_publicly_visible(): void
    {
        [$item, $child, $area, $seller] = $this->activeListing();
        $primary = ItemImage::factory()->primary()->for($item)->create();
        $secondary = ItemImage::factory()->for($item)->create();
        Storage::disk('public')->put($primary->path, 'image');
        Storage::disk('public')->put($secondary->path, 'image');

        $response = $this->get(route('items.show', [
            'item' => $item,
            'slug' => $item->publicSlug(),
        ]));

        $response->assertOk()
            ->assertSeeText($item->title)
            ->assertSeeText($item->description)
            ->assertSeeText('12,345.67')
            ->assertSeeText('ETB')
            ->assertSeeText(__('listings.public.negotiable'))
            ->assertSeeText(__('listings.condition.'.$item->condition->value))
            ->assertSeeText($child->parent->name_en)
            ->assertSeeText($child->name_en)
            ->assertSeeText($area->name_en)
            ->assertSeeText($item->reason_for_selling)
            ->assertSeeText((string) $item->purchase_year)
            ->assertSeeText($seller->name)
            ->assertSeeText(__('listings.public.phone_verified'))
            ->assertSeeText(__('listings.fields.published'))
            ->assertSee($primary->url)
            ->assertSee($secondary->url);
    }

    public function test_pending_rejected_sold_and_featured_unapproved_listings_are_hidden(): void
    {
        $pending = Item::factory()->create();
        $rejected = Item::factory()->rejected('Not allowed')->create();
        $sold = Item::factory()->sold()->create();
        $featuredPending = Item::factory()->create(['is_featured' => true]);
        $featuredRejected = Item::factory()->rejected('No')->create(['is_featured' => true]);

        $this->get(route('items.show', $pending))->assertNotFound();
        $this->get(route('items.show', $rejected))->assertNotFound();
        $this->get(route('items.show', $sold))->assertNotFound();
        $this->get(route('items.show', $featuredPending))->assertNotFound();
        $this->get(route('items.show', $featuredRejected))->assertNotFound();
    }

    public function test_listings_from_suspended_or_banned_sellers_are_hidden(): void
    {
        foreach ([User::factory()->suspended(), User::factory()->banned()] as $factory) {
            $seller = $factory->create();
            $item = Item::factory()->for($seller)->active()->create();

            $this->get(route('items.show', $item))->assertNotFound();
        }
    }

    public function test_deleted_listings_return_404(): void
    {
        $item = Item::factory()->active()->create();
        $item->delete();

        $this->get(route('items.show', $item))->assertNotFound();
    }

    public function test_view_counter_increments_once_per_session_and_ignores_browser_input(): void
    {
        $item = Item::factory()->active()->create(['views' => 0]);

        $this->get(route('items.show', $item).'?views=999')->assertOk();
        $this->assertSame(1, $item->fresh()->views);

        $this->get(route('items.show', $item))->assertOk();
        $this->assertSame(1, $item->fresh()->views);
    }

    public function test_hidden_listings_do_not_increment_views(): void
    {
        $pending = Item::factory()->create(['views' => 5]);
        $rejected = Item::factory()->rejected('No')->create(['views' => 7]);
        $sold = Item::factory()->sold()->create(['views' => 9]);

        $this->get(route('items.show', $pending))->assertNotFound();
        $this->get(route('items.show', $rejected))->assertNotFound();
        $this->get(route('items.show', $sold))->assertNotFound();

        $this->assertSame(5, $pending->fresh()->views);
        $this->assertSame(7, $rejected->fresh()->views);
        $this->assertSame(9, $sold->fresh()->views);
    }

    public function test_readable_slug_redirects_to_the_canonical_url(): void
    {
        $item = Item::factory()->active()->create(['title' => 'Canonical listing title']);

        $canonical = route('items.show', [
            'item' => $item,
            'slug' => $item->publicSlug(),
        ]);

        $this->get(route('items.show', [
            'item' => $item,
            'slug' => 'stale-listing-title',
        ]))->assertRedirect($canonical);

        $this->get($canonical)->assertOk();
    }

    public function test_public_page_exposes_basic_seo_metadata(): void
    {
        $item = Item::factory()->active()->create([
            'title' => 'SEO metadata listing',
            'description' => str_repeat('Search engines should index this listing description. ', 2),
        ]);

        $this->get(route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]))
            ->assertOk()
            ->assertSee('SEO metadata listing')
            ->assertSee('name="description"', false)
            ->assertSee('rel="canonical"', false);
    }

    public function test_public_page_supports_amharic_and_afaan_oromo(): void
    {
        [$item, $child] = $this->activeListing();

        $this->withSession(['locale' => 'am'])
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSeeText(__('listings.public.phone_verified', [], 'am'))
            ->assertSeeText($child->name_am);

        $this->withSession(['locale' => 'om'])
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSeeText(__('listings.public.phone_verified', [], 'om'))
            ->assertSeeText($child->name_om);
    }

    /**
     * @return array{0: Item, 1: Category, 2: Area, 3: User}
     */
    private function activeListing(): array
    {
        $parent = Category::factory()->create([
            'name_en' => 'Electronics',
            'name_am' => 'ኤሌክትሮኒክስ',
            'name_om' => 'Elektirooniksii',
            'parent_id' => null,
        ]);

        $child = Category::factory()->childOf($parent)->create([
            'name_en' => 'Mobile phones',
            'name_am' => 'ሞባይል ስልኮች',
            'name_om' => 'Bilbila harkaa',
        ]);

        $area = Area::factory()->create([
            'name_en' => 'Adama Bole',
            'name_am' => 'አዳማ ቦሌ',
            'name_om' => 'Adaamaa Boolee',
        ]);

        $seller = User::factory()->create(['name' => 'Abebe Seller']);

        $item = Item::factory()->for($seller)->active()->create([
            'category_id' => $child->id,
            'area_id' => $area->id,
            'title' => 'Samsung Galaxy A54 in great condition',
            'description' => 'A well maintained phone with original charger and box included.',
            'price' => 12345.67,
            'is_negotiable' => true,
            'condition' => ItemCondition::LikeNew,
            'reason_for_selling' => 'Upgrading to a newer model',
            'purchase_year' => 2023,
        ]);

        return [$item, $child, $area, $seller];
    }
}
