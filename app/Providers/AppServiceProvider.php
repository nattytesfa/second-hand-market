<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Report;
use App\Models\User;
use App\Policies\ConversationPolicy;
use App\Policies\ItemImagePolicy;
use App\Policies\ItemPolicy;
use App\Policies\ReportPolicy;
use App\Policies\UserPolicy;
use App\Models\ExchangeOffer;
use App\Policies\ExchangeOfferPolicy;
use App\Services\AfroMessageOtpProvider;
use App\Services\Contracts\ItemImageProcessor;
use App\Services\Contracts\OtpProvider;
use App\Services\InterventionItemImageProcessor;
use App\Services\PassthroughItemImageProcessor;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OtpProvider::class, AfroMessageOtpProvider::class);

        $this->app->bind(ItemImageProcessor::class, function () {
            if (extension_loaded('gd') || extension_loaded('imagick')) {
                return new InterventionItemImageProcessor;
            }

            // Constrained hosts without GD/Imagick still store unique files;
            // production should enable php-gd for Intervention resizing.
            return new PassthroughItemImageProcessor;
        });
    }

    public function boot(): void
    {
        // Send signed-in visitors away from guest-only screens using the same
        // role-aware landing page as a fresh login.
        RedirectIfAuthenticated::redirectUsing(function (Request $request): string {
            $user = $request->user();

            return $user ? route($user->landingRoute()) : route('home');
        });

        // Authorization is explicit: only the seeded superadmin role passes.
        Gate::define('access-superadmin', fn (User $user): bool => $user->isSuperAdmin());

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(ItemImage::class, ItemImagePolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(ExchangeOffer::class, ExchangeOfferPolicy::class);

        // Chat and report endpoints are rate limited per authenticated user
        // (or per IP for guests, though the routes require authentication).
        RateLimiter::for('messages', fn (Request $request): Limit => Limit::perMinute(
            (int) config('chat.rate_limits.messages', 20)
        )->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('conversations', fn (Request $request): Limit => Limit::perMinute(
            (int) config('chat.rate_limits.conversations', 10)
        )->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('reports', fn (Request $request): Limit => Limit::perMinute(
            (int) config('chat.rate_limits.reports', 10)
        )->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('chat-poll', fn (Request $request): Limit => Limit::perMinute(
            (int) config('chat.rate_limits.poll', 120)
        )->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }
}
