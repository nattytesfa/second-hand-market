<?php

namespace Tests\Feature\Marketplace;

use App\Enums\AreaType;
use App\Enums\ItemCondition;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceBrowsingTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private Category $phones;

    private Category $smartphones;

    private Category $furniture;

    private Category $sofas;

    private Area $subCity;

    private Area $kebele;

    private Area $neighborhood;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create(['name' => 'Market Seller']);

        $this->phones = Category::factory()->create(['name_en' => 'Phones & Tablets']);
        $this->smartphones = Category::factory()->childOf($this->phones)->create(['name_en' => 'Smartphones']);
        $this->furniture = Category::factory()->create(['name_en' => 'Furniture']);
        $this->sofas = Category::factory()->childOf($this->furniture)->create(['name_en' => 'Sofas & Chairs']);

        $this->subCity = Area::factory()->create([
            'name_en' => 'Adama North',
            'type' => AreaType::SubCity,
        ]);
        $this->kebele = Area::factory()->kebele($this->subCity)->create(['name_en' => 'Kebele 01']);
        $this->neighborhood = Area::factory()->neighborhood($this->kebele)->create(['name_en' => 'Neighborhood A']);
    }

    public function test_homepage_shows_only_approved_active_listings(): void
    {
        $active = $this->listing(['title' => 'Approved used smartphone']);
        $pending = Item::factory()->for($this->seller)->create([
            'title' => 'Pending secret smartphone',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);
        $rejected = Item::factory()->for($this->seller)->rejected('No')->create([
            'title' => 'Rejected secret smartphone',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);
        $sold = Item::factory()->for($this->seller)->sold()->create([
            'title' => 'Sold secret smartphone',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);

        $suspendedSeller = User::factory()->suspended()->create();
        Item::factory()->for($suspendedSeller)->active()->create([
            'title' => 'Suspended seller smartphone',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeText($active->title)
            ->assertDontSeeText($pending->title)
            ->assertDontSeeText($rejected->title)
            ->assertDontSeeText($sold->title)
            ->assertDontSeeText('Suspended seller smartphone');
    }

    public function test_listing_cards_show_required_marketplace_details(): void
    {
        $featured = $this->listing([
            'title' => 'Featured office chair',
            'price' => 4200,
            'is_negotiable' => true,
            'condition' => ItemCondition::LikeNew,
            'is_featured' => true,
            'featured_until' => now()->addDays(3),
        ]);

        $response = $this->get(route('marketplace.index'));

        $response->assertOk()
            ->assertSeeText($featured->title)
            ->assertSeeText('4,200.00')
            ->assertSeeText('ETB')
            ->assertSeeText(__('marketplace.card.featured'))
            ->assertSeeText(__('marketplace.card.negotiable'))
            ->assertSeeText(__('listings.condition.like_new'))
            ->assertSeeText($this->kebele->name_en)
            ->assertSeeText(__('marketplace.card.published'))
            ->assertSeeText($featured->created_at->translatedFormat('M j, Y'));
    }

    public function test_search_matches_title_and_description_and_ignores_hidden_listings(): void
    {
        $titleMatch = $this->listing([
            'title' => 'Vintage road bicycle',
            'description' => 'A well kept bicycle for daily commuting.',
        ]);
        $descriptionMatch = $this->listing([
            'title' => 'Travel backpack',
            'description' => 'Includes original charger and box for the bicycle light.',
        ]);
        $other = $this->listing([
            'title' => 'Office desk',
            'description' => 'Solid wooden desk with two drawers.',
        ]);
        $pending = Item::factory()->for($this->seller)->create([
            'title' => 'Secret bicycle in storage',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);

        $this->get(route('marketplace.index', ['q' => 'bicy']))
            ->assertOk()
            ->assertSeeText($titleMatch->title)
            ->assertSeeText($descriptionMatch->title)
            ->assertDontSeeText($other->title);

        $this->get(route('marketplace.index', ['q' => 'charger']))
            ->assertOk()
            ->assertSeeText($descriptionMatch->title)
            ->assertDontSeeText($titleMatch->title)
            ->assertDontSeeText($pending->title);
    }

    public function test_search_escapes_like_wildcards(): void
    {
        $literal = $this->listing([
            'title' => 'Camera lens 100% working',
            'description' => 'Clean glass with no scratches.',
        ]);
        $wildcardTrap = $this->listing([
            'title' => 'Camera bag 1000 pieces',
            'description' => 'Bulk camera bag stock.',
        ]);

        $this->get(route('marketplace.index', ['q' => '100%']))
            ->assertOk()
            ->assertSeeText($literal->title)
            ->assertDontSeeText($wildcardTrap->title);
    }

    public function test_search_length_is_handled_gracefully(): void
    {
        $listing = $this->listing(['title' => 'A normal listing']);

        // Too-short input is ignored so users are not bounced back (e.g. from home search).
        $this->get(route('marketplace.index', ['q' => 'a']))
            ->assertOk()
            ->assertSeeText($listing->title)
            ->assertDontSeeText(__('marketplace.errors.search_min'));

        // Overly long input is safely truncated instead of causing a validation redirect.
        $this->get(route('marketplace.index', ['q' => str_repeat('a', 101)]))
            ->assertOk()
            ->assertDontSeeText(__('marketplace.errors.search_max'));
    }

    public function test_category_and_subcategory_filters(): void
    {
        $phone = $this->listing(['title' => 'Phone filter item']);
        $sofa = $this->listing([
            'title' => 'Sofa filter item',
            'category_id' => $this->sofas->id,
            'area_id' => $this->neighborhood->id,
        ]);

        $this->get(route('marketplace.index', ['category' => $this->phones->id]))
            ->assertOk()
            ->assertSeeText($phone->title)
            ->assertDontSeeText($sofa->title);

        $this->get(route('marketplace.index', ['subcategory' => $this->sofas->id]))
            ->assertOk()
            ->assertSeeText($sofa->title)
            ->assertDontSeeText($phone->title);
    }

    public function test_price_condition_and_negotiable_filters(): void
    {
        $cheap = $this->listing([
            'title' => 'Cheap new phone',
            'price' => 100,
            'condition' => ItemCondition::New,
            'is_negotiable' => false,
        ]);
        $middle = $this->listing([
            'title' => 'Middle good phone',
            'price' => 500,
            'condition' => ItemCondition::Good,
            'is_negotiable' => true,
        ]);
        $expensive = $this->listing([
            'title' => 'Expensive fair phone',
            'price' => 1000,
            'condition' => ItemCondition::Fair,
            'is_negotiable' => false,
        ]);

        $this->get(route('marketplace.index', ['price_min' => 400]))
            ->assertOk()
            ->assertSeeText($middle->title)
            ->assertSeeText($expensive->title)
            ->assertDontSeeText($cheap->title);

        $this->get(route('marketplace.index', ['price_max' => 600]))
            ->assertOk()
            ->assertSeeText($cheap->title)
            ->assertSeeText($middle->title)
            ->assertDontSeeText($expensive->title);

        $this->get(route('marketplace.index', ['condition' => ItemCondition::Good->value]))
            ->assertOk()
            ->assertSeeText($middle->title)
            ->assertDontSeeText($cheap->title)
            ->assertDontSeeText($expensive->title);

        $this->get(route('marketplace.index', ['negotiable' => '1']))
            ->assertOk()
            ->assertSeeText($middle->title)
            ->assertDontSeeText($cheap->title)
            ->assertDontSeeText($expensive->title);

        $this->get(route('marketplace.index', ['negotiable' => '0']))
            ->assertOk()
            ->assertSeeText($cheap->title)
            ->assertSeeText($expensive->title)
            ->assertDontSeeText($middle->title);
    }

    public function test_area_filter_includes_hierarchy_descendants(): void
    {
        $inSubCity = $this->listing([
            'title' => 'Sub-city direct item',
            'area_id' => $this->subCity->id,
        ]);
        $inKebele = $this->listing([
            'title' => 'Kebele item',
            'area_id' => $this->kebele->id,
        ]);
        $inNeighborhood = $this->listing([
            'title' => 'Neighborhood item',
            'area_id' => $this->neighborhood->id,
        ]);

        $otherSubCity = Area::factory()->create([
            'name_en' => 'Adama South',
            'type' => AreaType::SubCity,
        ]);
        $outside = $this->listing([
            'title' => 'Outside area item',
            'area_id' => $otherSubCity->id,
        ]);

        $this->get(route('marketplace.index', ['area' => $this->subCity->id]))
            ->assertOk()
            ->assertSeeText($inSubCity->title)
            ->assertSeeText($inKebele->title)
            ->assertSeeText($inNeighborhood->title)
            ->assertDontSeeText($outside->title);

        $this->get(route('marketplace.index', ['area' => $this->kebele->id]))
            ->assertOk()
            ->assertSeeText($inKebele->title)
            ->assertSeeText($inNeighborhood->title)
            ->assertDontSeeText($inSubCity->title)
            ->assertDontSeeText($outside->title);

        $this->get(route('marketplace.index', ['area' => $this->neighborhood->id]))
            ->assertOk()
            ->assertSeeText($inNeighborhood->title)
            ->assertDontSeeText($inKebele->title)
            ->assertDontSeeText($inSubCity->title);
    }

    public function test_combined_filters_are_applied_together(): void
    {
        $match = $this->listing([
            'title' => 'Matching combined item',
            'price' => 800,
            'condition' => ItemCondition::Good,
            'is_negotiable' => true,
            'area_id' => $this->neighborhood->id,
        ]);
        $wrongCondition = $this->listing([
            'title' => 'Wrong condition item',
            'price' => 800,
            'condition' => ItemCondition::Fair,
            'is_negotiable' => true,
            'area_id' => $this->neighborhood->id,
        ]);
        $wrongArea = $this->listing([
            'title' => 'Wrong area item',
            'price' => 800,
            'condition' => ItemCondition::Good,
            'is_negotiable' => true,
            'area_id' => $this->subCity->id,
        ]);
        $wrongPrice = $this->listing([
            'title' => 'Wrong price item',
            'price' => 2000,
            'condition' => ItemCondition::Good,
            'is_negotiable' => true,
            'area_id' => $this->neighborhood->id,
        ]);

        $this->get(route('marketplace.index', [
            'category' => $this->phones->id,
            'subcategory' => $this->smartphones->id,
            'condition' => ItemCondition::Good->value,
            'area' => $this->kebele->id,
            'negotiable' => '1',
            'price_min' => 500,
            'price_max' => 1000,
        ]))
            ->assertOk()
            ->assertSeeText($match->title)
            ->assertDontSeeText($wrongCondition->title)
            ->assertDontSeeText($wrongArea->title)
            ->assertDontSeeText($wrongPrice->title);
    }

    public function test_sorting_by_price_and_invalid_sort_fallback(): void
    {
        $low = $this->listing(['title' => 'Low price item', 'price' => 100]);
        $mid = $this->listing(['title' => 'Mid price item', 'price' => 200]);
        $high = $this->listing(['title' => 'High price item', 'price' => 300]);

        $this->get(route('marketplace.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$low->title, $mid->title, $high->title]);

        $this->get(route('marketplace.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([$high->title, $mid->title, $low->title]);

        // Arbitrary column names are never passed through; invalid values fall
        // back to the safe newest-first order.
        $this->get(route('marketplace.index', ['sort' => 'price; DROP TABLE items']))
            ->assertOk()
            ->assertSeeInOrder([$high->title, $mid->title, $low->title]);
    }

    public function test_pagination_preserves_search_terms(): void
    {
        foreach (range(1, 13) as $index) {
            $this->listing(['title' => sprintf('Widget paged item %02d', $index)]);
        }

        $firstPage = $this->get(route('marketplace.index', ['q' => 'widget']));
        $firstPage->assertOk()
            ->assertSeeText('Widget paged item 13')
            ->assertDontSeeText('Widget paged item 01')
            ->assertSee('q=widget', false)
            ->assertSee('page=2', false);

        $this->get(route('marketplace.index', ['q' => 'widget', 'page' => 2]))
            ->assertOk()
            ->assertSeeText('Widget paged item 01')
            ->assertDontSeeText('Widget paged item 13');
    }

    public function test_featured_listings_are_ordered_first_and_expired_features_are_not_prioritized(): void
    {
        $validFeatured = $this->listing([
            'title' => 'Valid featured listing',
            'is_featured' => true,
            'featured_until' => now()->addDays(2),
            'created_at' => now()->subDays(5),
        ]);
        $expiredFeatured = $this->listing([
            'title' => 'Expired featured listing',
            'is_featured' => true,
            'featured_until' => now()->subDay(),
            'created_at' => now()->subDays(2),
        ]);
        $ordinary = $this->listing([
            'title' => 'Ordinary newest listing',
            'created_at' => now(),
        ]);
        $noWindow = $this->listing([
            'title' => 'Featured without a window',
            'is_featured' => true,
            'featured_until' => null,
            'created_at' => now()->subDays(3),
        ]);
        Item::factory()->for($this->seller)->create([
            'title' => 'Pending featured listing',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
            'is_featured' => true,
            'featured_until' => now()->addWeek(),
        ]);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSeeInOrder([
                $validFeatured->title,
                $ordinary->title,
                $expiredFeatured->title,
                $noWindow->title,
            ])
            ->assertDontSeeText('Pending featured listing');

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([$validFeatured->title, $ordinary->title]);
    }

    public function test_filter_options_only_include_active_categories_and_areas(): void
    {
        Category::factory()->inactive()->create(['name_en' => 'Inactive category option']);
        Area::factory()->inactive()->create(['name_en' => 'Inactive area option']);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSeeText($this->phones->name_en)
            ->assertDontSeeText('Inactive category option')
            ->assertDontSeeText('Inactive area option');
    }

    public function test_invalid_filter_values_are_ignored_safely(): void
    {
        $item = $this->listing(['title' => 'Survives invalid filters', 'price' => 150]);

        $this->get(route('marketplace.index', [
            'category' => 999999,
            'subcategory' => 999999,
            'area' => 999999,
            'condition' => 'not-a-condition',
            'negotiable' => 'maybe',
            'price_min' => 'abc',
            'price_max' => '-5',
            'sort' => 'unsafe-column',
        ]))
            ->assertOk()
            ->assertSeeText($item->title);
    }

    public function test_empty_state_is_shown_when_no_listings_match(): void
    {
        $this->listing(['title' => 'Only listing in catalogue']);

        $this->get(route('marketplace.index', ['q' => 'nothing-matches-this']))
            ->assertOk()
            ->assertSeeText(__('marketplace.results.empty_title'))
            ->assertSeeText(__('marketplace.results.clear_filters'))
            ->assertDontSeeText('Only listing in catalogue');
    }

    public function test_common_filter_parameter_aliases_are_supported(): void
    {
        $match = $this->listing(['title' => 'Alias filter item', 'price' => 750]);

        $this->get(route('marketplace.index', [
            'search' => 'alias',
            'min_price' => 500,
            'max_price' => 1000,
            'sort' => 'price_low_high',
        ]))
            ->assertOk()
            ->assertSeeText($match->title);
    }

    public function test_similar_listings_show_only_publicly_visible_items_in_the_same_category(): void
    {
        $item = $this->listing(['title' => 'Main item for similar listings']);
        $sameSubcategory = $this->listing([
            'title' => 'Similar same subcategory',
            'category_id' => $this->smartphones->id,
        ]);
        $siblingSubcategory = $this->listing([
            'title' => 'Similar sibling subcategory',
            'category_id' => Category::factory()->childOf($this->phones)->create()->id,
        ]);
        Item::factory()->for($this->seller)->create([
            'title' => 'Pending similar item',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);
        Item::factory()->for($this->seller)->sold()->create([
            'title' => 'Sold similar item',
            'category_id' => $this->smartphones->id,
            'area_id' => $this->kebele->id,
        ]);
        $differentCategory = $this->listing([
            'title' => 'Different category item',
            'category_id' => $this->sofas->id,
            'area_id' => $this->neighborhood->id,
        ]);

        $response = $this->get(route('items.show', ['item' => $item]));

        $response->assertOk()
            ->assertSeeText(__('marketplace.detail.similar_title'))
            ->assertSeeText($sameSubcategory->title)
            ->assertSeeText($siblingSubcategory->title)
            ->assertDontSeeText('Pending similar item')
            ->assertDontSeeText('Sold similar item')
            ->assertDontSeeText($differentCategory->title);
    }

    public function test_marketplace_interface_is_translated_in_all_supported_languages(): void
    {
        $this->listing();

        $this->withSession(['locale' => 'am'])
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSeeText(__('marketplace.search.label', [], 'am'))
            ->assertSeeText(__('marketplace.filters.apply', [], 'am'));

        $this->withSession(['locale' => 'om'])
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSeeText(__('marketplace.search.label', [], 'om'))
            ->assertSeeText(__('marketplace.filters.apply', [], 'om'));

        $this->withSession(['locale' => 'am'])
            ->get('/')
            ->assertOk()
            ->assertSeeText(__('marketplace.home.heading', [], 'am'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function listing(array $overrides = []): Item
    {
        return Item::factory()
            ->for($this->seller)
            ->active()
            ->create(array_merge([
                'category_id' => $this->smartphones->id,
                'area_id' => $this->kebele->id,
                'title' => 'Marketplace listing',
                'description' => 'A complete marketplace listing description.',
                'price' => 1000,
                'is_negotiable' => false,
                'condition' => ItemCondition::Good,
            ], $overrides));
    }
}
