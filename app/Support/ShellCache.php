<?php

namespace App\Support;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;

class ShellCache
{
    public const GLOBAL_KEY = 'shell:global_counts';

    public const DASHBOARD_VERSION_KEY = 'shell:dashboard_version';

    /**
     * Fetch cached shell badge counts used by the workspace sidebar & topbar.
     *
     * @return array{pending_count: int, failed_count: int, connected_channels: int, total_channels: int}
     */
    public static function globalCounts(): array
    {
        return Cache::remember(self::GLOBAL_KEY, 120, static function (): array {
            $pendingCount = (int) Content::whereIn('status', ['submitted', 'under_review'])->count();
            $failedCount = (int) PublishingJob::where('status', 'failed')->count();

            $channelStats = SocialAccount::selectRaw(
                'COUNT(*) as total_count, SUM(CASE WHEN connection_status = ? THEN 1 ELSE 0 END) as connected_count',
                ['connected']
            )->first();

            return [
                'pending_count' => $pendingCount,
                'failed_count' => $failedCount,
                'connected_channels' => (int) ($channelStats->connected_count ?? 0),
                'total_channels' => (int) ($channelStats->total_count ?? 0),
            ];
        });
    }

    public static function unreadNotificationsCount(User $user): int
    {
        $key = self::userUnreadKey((int) $user->id);

        return (int) Cache::remember($key, 90, static fn (): int => (int) $user->unreadNotifications()->count());
    }

    public static function userUnreadKey(int $userId): string
    {
        return "shell:unread_notifications:{$userId}";
    }

    public static function forgetUserUnread(int $userId): void
    {
        Cache::forget(self::userUnreadKey($userId));
    }

    public static function dashboardVersion(): int
    {
        return (int) Cache::rememberForever(self::DASHBOARD_VERSION_KEY, static fn (): int => 1);
    }

    public static function rememberDashboard(string $scope, Closure $resolver): mixed
    {
        $ver = self::dashboardVersion();
        $key = "shell:dashboard:prim:v{$ver}:{$scope}";

        $cached = Cache::get($key);
        if ($cached !== null && ! self::containsIncompleteObject($cached)) {
            return $cached;
        }

        if ($cached !== null) {
            Cache::forget($key);
        }

        $value = $resolver();
        Cache::put($key, $value, 60);

        return $value;
    }

    /**
     * Guard against __PHP_Incomplete_Class payloads when cache stores disallow PHP class unserialization.
     */
    private static function containsIncompleteObject(mixed $value): bool
    {
        if (is_object($value)) {
            return true;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if (self::containsIncompleteObject($item)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function forgetGlobal(): void
    {
        Cache::forget(self::GLOBAL_KEY);
        Cache::forget('site_content_manager:all');
        self::bumpDashboardVersion();
    }

    public static function bumpDashboardVersion(): void
    {
        $next = self::dashboardVersion() + 1;
        Cache::forever(self::DASHBOARD_VERSION_KEY, $next);
    }
}
