<?php

namespace App\Providers;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use App\Policies\ItemImagePolicy;
use App\Policies\ItemPolicy;
use App\Policies\UserPolicy;
use App\Services\AfroMessageOtpProvider;
use App\Services\Contracts\ItemImageProcessor;
use App\Services\Contracts\OtpProvider;
use App\Services\InterventionItemImageProcessor;
use App\Services\PassthroughItemImageProcessor;
use Illuminate\Support\Facades\Gate;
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
        // Authorization is explicit: only the seeded superadmin role passes.
        Gate::define('access-superadmin', fn (User $user): bool => $user->isSuperAdmin());

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(ItemImage::class, ItemImagePolicy::class);
    }
}
