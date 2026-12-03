<?php

namespace Tests\Feature\Admin;

use App\Models\MarketplaceSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_superadmin_can_view_marketplace_settings(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->superAdmin()->create()] as $admin) {
            $this->actingAs($admin)
                ->get(route('admin.settings.edit'))
                ->assertOk()
                ->assertSeeText(__('admin.settings.heading'))
                ->assertSeeText(__('admin.settings.featured_title'));
        }

        $this->assertDatabaseCount('marketplace_settings', 1);
    }

    public function test_settings_use_configured_defaults_before_anything_is_saved(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('value="0.00"', false)
            ->assertSee('value="7"', false);

        $settings = MarketplaceSetting::current();

        $this->assertSame('0.00', $settings->featured_listing_price);
        $this->assertSame(7, $settings->featured_listing_duration_days);
    }

    public function test_admin_can_update_featured_listing_price_and_duration(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.settings.update'), [
                'featured_listing_price' => '149.50',
                'featured_listing_duration_days' => 30,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', __('admin.settings.saved'));

        $settings = MarketplaceSetting::current();

        $this->assertSame('149.50', $settings->featured_listing_price);
        $this->assertSame(30, $settings->featured_listing_duration_days);
    }

    public function test_zero_price_is_allowed(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.settings.update'), [
                'featured_listing_price' => '0',
                'featured_listing_duration_days' => 1,
            ])
            ->assertRedirect();

        $settings = MarketplaceSetting::current();

        $this->assertSame('0.00', $settings->featured_listing_price);
        $this->assertSame(1, $settings->featured_listing_duration_days);
    }

    public function test_settings_validation_rejects_invalid_values(): void
    {
        $admin = User::factory()->admin()->create();

        $invalidPayloads = [
            [['featured_listing_price' => '-1', 'featured_listing_duration_days' => 7], 'featured_listing_price'],
            [['featured_listing_price' => '10.999', 'featured_listing_duration_days' => 7], 'featured_listing_price'],
            [['featured_listing_price' => 'free', 'featured_listing_duration_days' => 7], 'featured_listing_price'],
            [['featured_listing_price' => '', 'featured_listing_duration_days' => 7], 'featured_listing_price'],
            [['featured_listing_price' => '10', 'featured_listing_duration_days' => 0], 'featured_listing_duration_days'],
            [['featured_listing_price' => '10', 'featured_listing_duration_days' => 366], 'featured_listing_duration_days'],
            [['featured_listing_price' => '10', 'featured_listing_duration_days' => '7.5'], 'featured_listing_duration_days'],
            [['featured_listing_price' => '10', 'featured_listing_duration_days' => ''], 'featured_listing_duration_days'],
        ];

        foreach ($invalidPayloads as [$payload, $invalidField]) {
            $this->actingAs($admin)
                ->from(route('admin.settings.edit'))
                ->patch(route('admin.settings.update'), $payload)
                ->assertSessionHasErrors($invalidField);
        }

        $settings = MarketplaceSetting::current();

        $this->assertSame('0.00', $settings->featured_listing_price);
        $this->assertSame(7, $settings->featured_listing_duration_days);
    }

    public function test_regular_users_cannot_view_or_update_marketplace_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('admin.settings.update'), [
                'featured_listing_price' => '99',
                'featured_listing_duration_days' => 14,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('marketplace_settings', 0);
    }

    public function test_settings_pages_are_localized(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'am'])
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSeeText(__('admin.settings.heading', [], 'am'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'om'])
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSeeText(__('admin.settings.heading', [], 'om'));
    }
}
