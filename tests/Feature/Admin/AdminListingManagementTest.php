<?php

namespace Tests\Feature\Admin;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminListingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_browse_search_and_filter_all_listings(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $pending = Item::factory()->for($seller)->create(['title' => 'Pending bicycle']);
        $active = Item::factory()->for($seller)->active()->create(['title' => 'Active refrigerator']);
        $rejected = Item::factory()->for($seller)->rejected('Bad photos')->create(['title' => 'Rejected sofa']);

        $this->actingAs($admin)
            ->get(route('admin.listings.index'))
            ->assertOk()
            ->assertSeeText('Pending bicycle')
            ->assertSeeText('Active refrigerator')
            ->assertSeeText('Rejected sofa');

        $this->actingAs($admin)
            ->get(route('admin.listings.index', ['q' => 'Refrigerator']))
            ->assertOk()
            ->assertSeeText('Active refrigerator')
            ->assertDontSeeText('Pending bicycle');

        $this->actingAs($admin)
            ->get(route('admin.listings.index', ['status' => ItemStatus::Active->value]))
            ->assertOk()
            ->assertSeeText('Active refrigerator')
            ->assertDontSeeText('Pending bicycle')
            ->assertDontSeeText('Rejected sofa');

        $this->actingAs($admin)
            ->get(route('admin.listings.index', ['status' => ItemStatus::Rejected->value]))
            ->assertOk()
            ->assertSeeText('Rejected sofa')
            ->assertDontSeeText($active->title);
    }

    public function test_listing_directory_paginates_results(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();

        Item::factory()->count(25)->for($seller)->create();

        $firstPage = $this->actingAs($admin)->get(route('admin.listings.index'))->assertOk();
        $secondPage = $this->actingAs($admin)->get(route('admin.listings.index', ['page' => 2]))->assertOk();

        $this->assertSame(20, $firstPage->viewData('items')->perPage());
        $this->assertSame(2, $secondPage->viewData('items')->lastPage());
        $this->assertCount(5, $secondPage->viewData('items')->items());
    }

    public function test_admin_can_open_a_listing_for_moderation_review(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create(['title' => 'Reviewable listing']);

        $this->actingAs($admin)
            ->get(route('admin.listings.show', $item))
            ->assertOk()
            ->assertSeeText('Reviewable listing')
            ->assertSeeText(__('moderation.approve'))
            ->assertSeeText(__('admin.listings.remove'));
    }

    public function test_admin_can_remove_another_sellers_listing_and_its_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();
        ItemImage::factory()->primary()->for($item)->create();

        $this->assertDatabaseCount('item_images', 1);

        $this->actingAs($admin)
            ->delete(route('admin.listings.destroy', $item))
            ->assertRedirect(route('admin.listings.index'))
            ->assertSessionHas('status', __('admin.listings.removed'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseCount('item_images', 0);
    }

    public function test_removed_listings_disappear_from_the_public_marketplace(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create(['title' => 'Soon removed listing']);

        $this->get(route('items.show', $item))->assertOk();

        $this->actingAs($admin)
            ->delete(route('admin.listings.destroy', $item))
            ->assertRedirect();

        $this->get(route('items.show', $item))->assertNotFound();
    }

    public function test_admins_cannot_remove_their_own_listings(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->for($admin)->active()->create();

        $this->actingAs($admin)
            ->delete(route('admin.listings.destroy', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_regular_users_cannot_access_admin_listing_management(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->create();

        $this->actingAs($user)->get(route('admin.listings.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.listings.show', $item))->assertForbidden();
        $this->actingAs($user)->delete(route('admin.listings.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_existing_approve_and_reject_flow_remains_available(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $toApprove = Item::factory()->for($seller)->create();
        $toReject = Item::factory()->for($seller)->create();

        $this->actingAs($admin)
            ->patch(route('admin.listings.approve', $toApprove))
            ->assertRedirect(route('admin.listings.pending'));

        $this->actingAs($admin)
            ->patch(route('admin.listings.reject', $toReject), ['reason' => 'Photos are unclear.'])
            ->assertRedirect(route('admin.listings.pending'));

        $this->assertSame(ItemStatus::Active, $toApprove->fresh()->status);
        $this->assertSame(ItemStatus::Rejected, $toReject->fresh()->status);
        $this->assertSame('Photos are unclear.', $toReject->fresh()->rejection_reason);
    }

    public function test_listing_management_pages_are_localized(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'am'])
            ->get(route('admin.listings.index'))
            ->assertOk()
            ->assertSeeText(__('admin.listings.heading', [], 'am'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'om'])
            ->get(route('admin.listings.index'))
            ->assertOk()
            ->assertSeeText(__('admin.listings.heading', [], 'om'));
    }
}
