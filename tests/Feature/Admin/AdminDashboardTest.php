<?php

namespace Tests\Feature\Admin;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_dashboard_with_marketplace_statistics(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create(['name' => 'Visible Seller']);
        Item::factory()->for($seller)->active()->create(['title' => 'Visible active listing']);
        Item::factory()->for($seller)->create(['title' => 'Visible pending listing']);
        Report::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText(__('admin.dashboard.heading'))
            ->assertSeeText('Visible Seller')
            ->assertSeeText('Visible active listing')
            ->assertSeeText('Visible pending listing')
            ->assertSeeText(__('admin.reports.statuses.'.Report::STATUS_PENDING))
            ->assertSeeText(__('admin.dashboard.stats.pending_reports'));
    }

    public function test_superadmin_can_view_the_dashboard(): void
    {
        $superadmin = User::factory()->superAdmin()->create();

        $this->actingAs($superadmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText(__('admin.dashboard.heading'));
    }

    public function test_regular_users_cannot_view_the_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_suspended_and_banned_admins_lose_access(): void
    {
        foreach ([User::STATUS_SUSPENDED, User::STATUS_BANNED] as $status) {
            $admin = User::factory()->admin()->create(['status' => $status]);

            $this->actingAs($admin)
                ->get(route('admin.dashboard'))
                ->assertRedirect(route('login'));

            $this->assertGuest();
        }
    }

    public function test_dashboard_is_rendered_in_the_selected_language(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'am'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText(__('admin.dashboard.heading', [], 'am'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'om'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText(__('admin.dashboard.heading', [], 'om'));
    }

    public function test_dashboard_stat_cards_link_to_filtered_admin_screens(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        Item::factory()->for($seller)->create();
        Item::factory()->for($seller)->active()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.listings.pending'), false)
            ->assertSee(route('admin.listings.index', ['status' => ItemStatus::Active->value]), false)
            ->assertSee(route('admin.users.index', ['status' => User::STATUS_SUSPENDED]), false)
            ->assertSee(route('admin.reports.index', ['status' => Report::STATUS_PENDING]), false);
    }
}
