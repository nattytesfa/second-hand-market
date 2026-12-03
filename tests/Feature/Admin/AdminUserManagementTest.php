<?php

namespace Tests\Feature\Admin;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_browse_search_and_filter_users(): void
    {
        $admin = User::factory()->admin()->create();
        $matching = User::factory()->create([
            'name' => 'Abebe Searchable',
            'phone' => '0911111111',
            'role' => User::ROLE_USER,
        ]);
        $suspended = User::factory()->suspended()->create([
            'name' => 'Suspended Target',
            'phone' => '0922222222',
        ]);
        User::factory()->admin()->create(['name' => 'Other Administrator']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeText($matching->name)
            ->assertSeeText($suspended->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'Abebe']))
            ->assertOk()
            ->assertSeeText($matching->name)
            ->assertDontSeeText($suspended->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['status' => User::STATUS_SUSPENDED]))
            ->assertOk()
            ->assertSeeText($suspended->name)
            ->assertDontSeeText($matching->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => User::ROLE_ADMIN]))
            ->assertOk()
            ->assertSeeText('Other Administrator')
            ->assertDontSeeText($matching->name);
    }

    public function test_user_directory_paginates_results(): void
    {
        $admin = User::factory()->admin()->create();

        User::factory()->count(25)->create();

        $firstPage = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $secondPage = $this->actingAs($admin)->get(route('admin.users.index', ['page' => 2]))->assertOk();

        $this->assertSame(20, $firstPage->viewData('users')->perPage());
        $this->assertSame(2, $secondPage->viewData('users')->lastPage());
        $this->assertCount(6, $secondPage->viewData('users')->items());
    }

    public function test_admin_can_view_a_user_profile_with_moderation_counts(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Profile Subject']);
        User::factory()->create(); // Another account so the list is not empty.
        Report::factory()->create(['reported_user_id' => $user->id]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSeeText('Profile Subject')
            ->assertSeeText(__('admin.users.reports_against'))
            ->assertSeeText(__('admin.users.items_count'));
    }

    public function test_regular_users_cannot_access_user_management_routes(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.show', $target))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('admin.users.status', $target), ['status' => User::STATUS_SUSPENDED])
            ->assertForbidden();

        $this->assertSame(User::STATUS_ACTIVE, $target->fresh()->status);
    }

    public function test_admin_can_suspend_reactivate_and_ban_a_regular_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user), ['status' => User::STATUS_SUSPENDED])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(User::STATUS_SUSPENDED, $user->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user), ['status' => User::STATUS_ACTIVE])
            ->assertRedirect();

        $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user), ['status' => User::STATUS_BANNED])
            ->assertRedirect();

        $this->assertSame(User::STATUS_BANNED, $user->fresh()->status);
    }

    public function test_account_status_changes_require_a_valid_status(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.status', $user), ['status' => 'deleted'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.status', $user), [])
            ->assertSessionHasErrors('status');

        $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->status);
    }

    public function test_admins_cannot_change_their_own_status(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), ['status' => User::STATUS_SUSPENDED])
            ->assertForbidden();

        $this->assertSame(User::STATUS_ACTIVE, $admin->fresh()->status);
    }

    public function test_admins_cannot_manage_other_admins_or_superadmins(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $superadmin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $otherAdmin), ['status' => User::STATUS_SUSPENDED])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $superadmin), ['status' => User::STATUS_SUSPENDED])
            ->assertForbidden();

        $this->assertSame(User::STATUS_ACTIVE, $otherAdmin->fresh()->status);
        $this->assertSame(User::STATUS_ACTIVE, $superadmin->fresh()->status);
    }

    public function test_superadmins_can_manage_admins_but_not_other_superadmins_or_themselves(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $otherSuperadmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($superadmin)
            ->patch(route('admin.users.status', $admin), ['status' => User::STATUS_SUSPENDED])
            ->assertRedirect();

        $this->assertSame(User::STATUS_SUSPENDED, $admin->fresh()->status);

        $this->actingAs($superadmin)
            ->patch(route('admin.users.status', $superadmin), ['status' => User::STATUS_BANNED])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->patch(route('admin.users.status', $otherSuperadmin), ['status' => User::STATUS_BANNED])
            ->assertForbidden();

        $this->assertSame(User::STATUS_ACTIVE, $superadmin->fresh()->status);
        $this->assertSame(User::STATUS_ACTIVE, $otherSuperadmin->fresh()->status);
    }

    public function test_superadmin_can_promote_and_demote_a_regular_user(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $user = User::factory()->create();

        $this->actingAs($superadmin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.role', $user), ['role' => User::ROLE_ADMIN])
            ->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHas('status');

        $this->assertSame(User::ROLE_ADMIN, $user->fresh()->role);

        $this->actingAs($superadmin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.role', $user), ['role' => User::ROLE_USER])
            ->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHas('status');

        $this->assertSame(User::ROLE_USER, $user->fresh()->role);
    }

    public function test_role_changes_require_a_valid_manageable_role(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $user = User::factory()->create();

        $this->actingAs($superadmin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.role', $user), ['role' => 'deleted'])
            ->assertSessionHasErrors('role');

        $this->actingAs($superadmin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.role', $user), ['role' => User::ROLE_SUPERADMIN])
            ->assertSessionHasErrors('role');

        $this->actingAs($superadmin)
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.role', $user), [])
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_USER, $user->fresh()->role);
    }

    public function test_superadmin_cannot_change_their_own_role_or_another_superadmin_role(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $otherSuperadmin = User::factory()->superAdmin()->create();

        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $superadmin), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $otherSuperadmin), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();

        $this->assertSame(User::ROLE_SUPERADMIN, $superadmin->fresh()->role);
        $this->assertSame(User::ROLE_SUPERADMIN, $otherSuperadmin->fresh()->role);
    }

    public function test_admins_and_regular_users_cannot_change_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $target), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('admin.users.role', $target), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();

        $this->assertSame(User::ROLE_USER, $target->fresh()->role);
    }

    public function test_role_form_is_only_visible_to_superadmins_for_manageable_accounts(): void
    {
        $superadmin = User::factory()->superAdmin()->create();
        $otherSuperadmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($superadmin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSeeText(__('admin.users.role_actions'));

        $this->actingAs($superadmin)
            ->get(route('admin.users.show', $admin))
            ->assertOk()
            ->assertSeeText(__('admin.users.role_actions'));

        $this->actingAs($superadmin)
            ->get(route('admin.users.show', $superadmin))
            ->assertOk()
            ->assertDontSeeText(__('admin.users.role_actions'));

        $this->actingAs($superadmin)
            ->get(route('admin.users.show', $otherSuperadmin))
            ->assertOk()
            ->assertDontSeeText(__('admin.users.role_actions'));

        $this->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertDontSeeText(__('admin.users.role_actions'));

        $this->actingAs($user)
            ->get(route('admin.users.show', $user))
            ->assertForbidden();
    }

    public function test_user_management_pages_are_localized(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'am'])
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeText(__('admin.users.heading', [], 'am'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'om'])
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeText(__('admin.users.heading', [], 'om'));
    }
}
