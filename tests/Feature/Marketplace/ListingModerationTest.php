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
use Tests\TestCase;

class ListingModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_pending_listings_queue(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create(['title' => 'Pending bicycle for sale']);
        Item::factory()->for($seller)->active()->create(['title' => 'Already approved item']);

        $this->actingAs($admin)
            ->get(route('admin.listings.pending'))
            ->assertOk()
            ->assertSeeText('Pending bicycle for sale')
            ->assertDontSeeText('Already approved item');
    }

    public function test_superadmin_can_view_the_pending_listings_queue(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $seller = User::factory()->create();
        Item::factory()->for($seller)->create(['title' => 'Superadmin review item']);

        $this->actingAs($superadmin)
            ->get(route('admin.listings.pending'))
            ->assertOk()
            ->assertSeeText('Superadmin review item');
    }

    public function test_normal_users_and_guests_cannot_access_moderation_pages(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create();

        $this->actingAs($user)
            ->get(route('admin.listings.pending'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.listings.show', $item))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('admin.listings.approve', $item))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('admin.listings.reject', $item), ['reason' => 'Not allowed'])
            ->assertForbidden();

        auth()->logout();

        $this->get(route('admin.listings.pending'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_approve_a_pending_listing(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create(['rejection_reason' => 'Old reason']);

        $this->actingAs($admin)
            ->patch(route('admin.listings.approve', $item))
            ->assertRedirect(route('admin.listings.pending'));

        $fresh = $item->fresh();

        $this->assertSame(ItemStatus::Active, $fresh->status);
        $this->assertNull($fresh->rejection_reason);
    }

    public function test_admin_can_reject_a_pending_listing_with_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create();

        $this->actingAs($admin)
            ->patch(route('admin.listings.reject', $item), [
                'reason' => 'Photos are too blurry to verify the item.',
            ])
            ->assertRedirect(route('admin.listings.pending'));

        $fresh = $item->fresh();

        $this->assertSame(ItemStatus::Rejected, $fresh->status);
        $this->assertSame('Photos are too blurry to verify the item.', $fresh->rejection_reason);
    }

    public function test_rejecting_a_listing_requires_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create();

        $this->actingAs($admin)
            ->from(route('admin.listings.show', $item))
            ->patch(route('admin.listings.reject', $item), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);
        $this->assertNull($item->fresh()->rejection_reason);
    }

    public function test_admins_cannot_approve_or_reject_their_own_listings(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->for($admin)->create();

        $this->actingAs($admin)
            ->patch(route('admin.listings.approve', $item))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.listings.reject', $item), ['reason' => 'Self rejection'])
            ->assertForbidden();

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);
    }

    public function test_sellers_cannot_approve_their_own_listings_or_modify_another_sellers_listing(): void
    {
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create();

        $this->actingAs($seller)
            ->patch(route('admin.listings.approve', $item))
            ->assertForbidden();

        $this->assertSame(ItemStatus::Pending, $item->fresh()->status);

        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('listings.edit', $item))
            ->assertForbidden();

        $this->actingAs($other)
            ->put(route('listings.update', $item), [
                'title' => 'Unauthorized listing change',
                'description' => str_repeat('Trying to change someone else listing. ', 3),
            ])
            ->assertForbidden();
    }

    public function test_seller_sees_rejection_reason_and_can_correct_and_resubmit(): void
    {
        $seller = User::factory()->create();
        $category = Category::factory()->create();
        $area = Area::factory()->create();
        $item = Item::factory()->for($seller)->rejected('Please add clearer photos.')->create([
            'category_id' => $category->id,
            'area_id' => $area->id,
        ]);
        ItemImage::factory()->primary()->for($item)->create();

        $this->actingAs($seller)
            ->get(route('listings.show', $item))
            ->assertOk()
            ->assertSeeText('Please add clearer photos.');

        $this->actingAs($seller)
            ->put(route('listings.update', $item), [
                'title' => 'Corrected listing title',
                'description' => str_repeat('Corrected description with full details. ', 3),
                'parent_category_id' => $category->id,
                'category_id' => null,
                'area_id' => $area->id,
                'price' => 750,
                'is_negotiable' => 0,
                'condition' => ItemCondition::Good->value,
                'reason_for_selling' => 'No longer needed',
                'purchase_year' => 2022,
                'attributes' => [],
            ])
            ->assertRedirect(route('listings.show', $item));

        $fresh = $item->fresh();

        $this->assertSame(ItemStatus::Pending, $fresh->status);
        $this->assertNull($fresh->rejection_reason);
        $this->assertSame('Corrected listing title', $fresh->title);
        $this->assertSame($seller->id, $fresh->user_id);
    }

    public function test_pending_and_rejected_listings_are_not_publicly_accessible(): void
    {
        $pending = Item::factory()->create();
        $rejected = Item::factory()->rejected('Not suitable')->create();

        $this->get(route('items.show', $pending))->assertNotFound();
        $this->get(route('items.show', $rejected))->assertNotFound();
    }
}
