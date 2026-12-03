<?php

namespace Tests\Feature\Favorites;

use App\Enums\ItemCondition;
use App\Models\Favorite;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_favorite_an_item(): void
    {
        $user = User::factory()->create();
        $item = $this->listing(['title' => 'Favorite me']);

        $response = $this->actingAs($user)
            ->from(route('items.show', $item))
            ->post(route('favorites.store', $item));

        $response->assertRedirect(route('items.show', $item))
            ->assertSessionHas('status', __('favorites.messages.added'));

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_guest_cannot_favorite_an_item(): void
    {
        $item = $this->listing();

        $this->post(route('favorites.store', $item))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_duplicate_favorites_are_prevented(): void
    {
        $user = User::factory()->create();
        $item = $this->listing();

        $this->actingAs($user)->post(route('favorites.store', $item))->assertRedirect();
        $this->actingAs($user)->post(route('favorites.store', $item))
            ->assertRedirect()
            ->assertSessionHas('status', __('favorites.messages.already_saved'));

        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_user_can_remove_their_own_favorite(): void
    {
        $user = User::factory()->create();
        $item = $this->listing();

        Favorite::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);

        $response = $this->actingAs($user)
            ->from(route('favorites.index'))
            ->delete(route('favorites.destroy', $item));

        $response->assertRedirect(route('favorites.index'))
            ->assertSessionHas('status', __('favorites.messages.removed'));

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_user_cannot_remove_another_users_favorite(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $item = $this->listing();

        Favorite::create([
            'user_id' => $owner->id,
            'item_id' => $item->id,
        ]);

        $this->actingAs($attacker)
            ->delete(route('favorites.destroy', $item))
            ->assertRedirect()
            ->assertSessionHas('error', __('favorites.messages.not_favorited'));

        $this->assertDatabaseHas('favorites', [
            'user_id' => $owner->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_favorites_page_shows_only_the_current_users_available_favorites(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $saved = $this->listing([
            'title' => 'My saved bicycle',
            'price' => 3456.78,
            'is_negotiable' => true,
            'condition' => ItemCondition::LikeNew,
        ]);
        $notMine = $this->listing(['title' => 'Somebody elses saved camera']);

        Favorite::create(['user_id' => $user->id, 'item_id' => $saved->id]);
        Favorite::create(['user_id' => $otherUser->id, 'item_id' => $notMine->id]);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertOk()
            ->assertSeeText(__('favorites.heading'))
            ->assertSeeText($saved->title)
            ->assertSeeText('3,456.78')
            ->assertSeeText(__('marketplace.card.negotiable'))
            ->assertSeeText(__('listings.condition.'.$saved->condition->value))
            ->assertSeeText($saved->area->name_en)
            ->assertSeeText(__('favorites.remove'))
            ->assertDontSeeText($notMine->title);
    }

    public function test_hidden_and_unavailable_items_cannot_be_favorited(): void
    {
        $user = User::factory()->create();

        $pending = Item::factory()->create();
        $sold = Item::factory()->sold()->create();
        $rejected = Item::factory()->rejected('No')->create();

        $suspendedSeller = User::factory()->suspended()->create();
        $suspendedListing = Item::factory()->for($suspendedSeller)->active()->create();

        foreach ([$pending, $sold, $rejected, $suspendedListing] as $item) {
            $this->actingAs($user)
                ->post(route('favorites.store', $item))
                ->assertNotFound();
        }

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favorites_page_excludes_sold_hidden_and_inactive_seller_listings(): void
    {
        $user = User::factory()->create();

        $visible = $this->listing(['title' => 'Visible saved listing']);
        $sold = Item::factory()->sold()->create(['title' => 'Sold saved listing']);
        $pending = Item::factory()->create(['title' => 'Pending saved listing']);
        $rejected = Item::factory()->rejected('No')->create(['title' => 'Rejected saved listing']);

        $suspendedSeller = User::factory()->suspended()->create();
        $suspended = Item::factory()->for($suspendedSeller)->active()->create([
            'title' => 'Suspended seller saved listing',
        ]);

        foreach ([$visible, $sold, $pending, $rejected, $suspended] as $item) {
            Favorite::create(['user_id' => $user->id, 'item_id' => $item->id]);
        }

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertOk()
            ->assertSeeText($visible->title)
            ->assertSeeText(trans_choice('favorites.count', 1, ['count' => 1]))
            ->assertDontSeeText($sold->title)
            ->assertDontSeeText($pending->title)
            ->assertDontSeeText($rejected->title)
            ->assertDontSeeText($suspended->title);
    }

    public function test_sold_favorites_can_still_be_removed_safely(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->sold()->create();

        Favorite::create(['user_id' => $user->id, 'item_id' => $item->id]);

        $this->actingAs($user)
            ->delete(route('favorites.destroy', $item))
            ->assertRedirect()
            ->assertSessionHas('status', __('favorites.messages.removed'));

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_favorite_status_appears_on_item_cards(): void
    {
        $user = User::factory()->create();
        $item = $this->listing(['title' => 'Card status listing']);

        $this->actingAs($user)
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSeeText($item->title)
            ->assertSee('action="'.route('favorites.store', $item).'"', false)
            ->assertDontSee('name="_method" value="DELETE"', false)
            ->assertSee(__('favorites.card.add'), false);

        Favorite::create(['user_id' => $user->id, 'item_id' => $item->id]);

        $this->actingAs($user)
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('action="'.route('favorites.destroy', $item).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee(__('favorites.card.remove'), false);
    }

    public function test_guest_sees_a_login_prompt_on_item_cards(): void
    {
        $item = $this->listing(['title' => 'Guest card listing']);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee(__('favorites.card.login'), false)
            ->assertDontSee('action="'.route('favorites.store', $item).'"', false);
    }

    public function test_item_detail_page_offers_add_and_remove_favorite_actions(): void
    {
        $user = User::factory()->create();
        $item = $this->listing();

        $this->actingAs($user)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('action="'.route('favorites.store', $item).'"', false)
            ->assertSeeText(__('favorites.card.add'));

        Favorite::create(['user_id' => $user->id, 'item_id' => $item->id]);

        $this->actingAs($user)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('action="'.route('favorites.destroy', $item).'"', false)
            ->assertSeeText(__('favorites.card.remove'));
    }

    public function test_favorites_page_requires_authentication(): void
    {
        $this->get(route('favorites.index'))->assertRedirect(route('login'));
    }

    public function test_favorites_page_paginates_saved_listings(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 13) as $index) {
            $item = $this->listing(['title' => sprintf('Saved item %02d', $index)]);
            Favorite::create(['user_id' => $user->id, 'item_id' => $item->id]);
        }

        $firstPage = $this->actingAs($user)->get(route('favorites.index'));

        $firstPage->assertOk()
            ->assertSeeText('Saved item 13')
            ->assertSeeText('Saved item 02')
            ->assertDontSeeText('Saved item 01')
            ->assertSee('page=2', false);

        $this->actingAs($user)
            ->get(route('favorites.index', ['page' => 2]))
            ->assertOk()
            ->assertSeeText('Saved item 01')
            ->assertDontSeeText('Saved item 13');
    }

    public function test_favorite_interface_and_navigation_are_localized(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['locale' => 'am'])
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSeeText(__('favorites.heading', [], 'am'))
            ->assertSeeText(__('navigation.favorites', [], 'am'));

        $this->actingAs($user)
            ->withSession(['locale' => 'om'])
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSeeText(__('favorites.heading', [], 'om'))
            ->assertSeeText(__('navigation.favorites', [], 'om'));
    }

    public function test_deleting_an_item_cascades_its_favorites(): void
    {
        $user = User::factory()->create();
        $item = $this->listing();

        Favorite::create(['user_id' => $user->id, 'item_id' => $item->id]);

        $item->delete();

        $this->assertDatabaseCount('favorites', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function listing(array $overrides = []): Item
    {
        return Item::factory()->active()->create(array_merge([
            'title' => 'Saved marketplace listing',
            'price' => 1000,
            'is_negotiable' => false,
            'condition' => ItemCondition::Good,
        ], $overrides));
    }
}
