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
use App\Support\ShellCache;
use App\View\Composers\AdminShellComposer;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        // Super Admin gate bypass + per-user explicit permission overrides (grant or revoke)
        Gate::before(function (User $user, string $ability) {
            if ($user->hasRole('Super Admin')) {
                return true;
            }

            if (is_array($user->permission_overrides) && array_key_exists($ability, $user->permission_overrides)) {
                return (bool) $user->permission_overrides[$ability];
            }

            return null;
        });

        // Register Policies
        Gate::policy(Content::class, ContentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(SocialAccount::class, SocialAccountPolicy::class);
        Gate::policy(MediaAsset::class, MediaAssetPolicy::class);

        // Cached shell view composer avoids per-request uncached sidebar queries
        View::composer('layouts.app', AdminShellComposer::class);

        Event::listen(NotificationSent::class, static function (NotificationSent $event): void {
            if ($event->notifiable instanceof User) {
                ShellCache::forgetUserUnread((int) $event->notifiable->id);
            }
        });

        // Apply saved Cloudflare R2 disk configuration at boot when database settings exist.
        try {
            app(R2StorageManager::class)->applyRuntimeConfig();
        } catch (\Throwable $e) {
            // Safe no-op prior to initial migrations or CLI setup commands.
        }
    }
}
