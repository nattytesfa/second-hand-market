<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_users_can_authenticate_using_their_phone_number(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_admins_are_sent_to_the_admin_dashboard_after_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'phone' => $admin->phone,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_international_phone_format_can_be_used_to_log_in(): void
    {
        $user = User::factory()->create(['phone' => '0912345678']);

        $this->post('/login', [
            'phone' => '+251912345678',
            'password' => 'password',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_users_skip_the_login_screen(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('home', absolute: false));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_invalid_phone_format_is_rejected_before_authentication(): void
    {
        $this->post('/login', [
            'phone' => 'not-a-phone',
            'password' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_unverified_users_are_sent_to_phone_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('otp.create', absolute: false));
    }

    public function test_session_id_is_regenerated_after_login(): void
    {
        $user = User::factory()->create();
        $sessionId = $this->app['session']->getId();

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertNotSame($sessionId, $this->app['session']->getId());
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'phone' => $user->phone,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('phone');
        }

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_guests_cannot_access_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login', absolute: false));
        $this->get('/profile')->assertRedirect(route('login', absolute: false));
    }

    public function test_suspended_users_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_banned_users_cannot_log_in(): void
    {
        $user = User::factory()->banned()->create();

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
