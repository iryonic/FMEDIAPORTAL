<?php

namespace App\Providers;

use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\SocialAccount;
use App\Models\User;
use App\Policies\ContentPolicy;
use App\Policies\MediaAssetPolicy;
use App\Policies\SocialAccountPolicy;
use App\Policies\UserPolicy;
use App\Services\Social\R2StorageManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Super Admin gate bypass
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        // Register Policies
        Gate::policy(Content::class, ContentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(SocialAccount::class, SocialAccountPolicy::class);
        Gate::policy(MediaAsset::class, MediaAssetPolicy::class);

        // Apply saved Cloudflare R2 disk configuration at boot when database settings exist.
        try {
            app(R2StorageManager::class)->applyRuntimeConfig();
        } catch (\Throwable $e) {
            // Safe no-op prior to initial migrations or CLI setup commands.
        }
    }
}
