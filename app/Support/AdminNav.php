<?php

namespace App\Support;

use App\Models\User;

class AdminNav
{
    public static function canSee(User $user, string $navKey): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($navKey === 'team.permissions') {
            return false;
        }

        $allowedMap = AccessControl::navPermissionsMap($user);

        return AccessControl::canSeeNav($user, $navKey, (bool) ($allowedMap[$navKey] ?? false));
    }

    /**
     * Build the single-source-of-truth navigation sections shared by desktop sidebar and mobile drawer.
     *
     * @param  array<string, bool>|null  $visibility
     * @return array<int, array<string, mixed>>
     */
    public static function sections(User $user, int $pendingCount, int $failedCount, int $unreadCount, ?array $visibility = null): array
    {
        $isSuperAdmin = $user->hasRole('Super Admin');
        $visibility ??= AccessControl::effectiveNav($user);

        $coreItems = array_values(array_filter([
            ! empty($visibility['dashboard']) ? [
                'route' => 'dashboard',
                'href' => route('dashboard'),
                'label' => 'Dashboard',
                'aria' => 'Dashboard',
                'icon' => 'layout-grid',
                'active' => request()->routeIs('dashboard'),
            ] : null,
            ! empty($visibility['content.create']) ? [
                'route' => 'content.create',
                'href' => route('content.create'),
                'label' => 'Content Studio',
                'aria' => 'Content Studio',
                'icon' => 'wand-2',
                'active' => request()->routeIs('content.create'),
            ] : null,
            ! empty($visibility['calendar.index']) ? [
                'route' => 'calendar.index',
                'href' => route('calendar.index'),
                'label' => 'Calendar',
                'aria' => 'Calendar',
                'icon' => 'calendar',
                'active' => request()->routeIs('calendar.*'),
            ] : null,
            ! empty($visibility['analytics.index']) ? [
                'route' => 'analytics.index',
                'href' => route('analytics.index'),
                'label' => 'Analytics',
                'aria' => 'Analytics',
                'icon' => 'bar-chart-2',
                'active' => request()->routeIs('analytics.*'),
            ] : null,
        ]));

        $pubItems = array_values(array_filter([
            ! empty($visibility['content.index']) ? [
                'route' => 'content.index',
                'href' => route('content.index'),
                'label' => 'All Content',
                'aria' => 'Content',
                'icon' => 'file-text',
                'active' => request()->routeIs('content.index') || request()->routeIs('content.edit'),
            ] : null,
            ! empty($visibility['content.drafts']) ? [
                'route' => 'content.drafts',
                'href' => route('content.drafts'),
                'label' => 'Drafts',
                'aria' => 'Drafts',
                'icon' => 'file-edit',
                'active' => request()->routeIs('content.drafts'),
            ] : null,
            ! empty($visibility['media.index']) ? [
                'route' => 'media.index',
                'href' => route('media.index'),
                'label' => 'Media Library',
                'aria' => 'Media',
                'icon' => 'image',
                'active' => request()->routeIs('media.*'),
            ] : null,
            ! empty($visibility['publishing.queue']) ? [
                'route' => 'publishing.queue',
                'href' => route('publishing.queue'),
                'label' => 'Publishing Queue',
                'aria' => 'Publishing Queue',
                'icon' => 'layers',
                'active' => request()->routeIs('publishing.queue'),
            ] : null,
            ! empty($visibility['publishing.published']) ? [
                'route' => 'publishing.published',
                'href' => route('publishing.published'),
                'label' => 'Published',
                'aria' => 'Published',
                'icon' => 'send',
                'active' => request()->routeIs('publishing.published'),
            ] : null,
            ! empty($visibility['publishing.failed']) ? [
                'route' => 'publishing.failed',
                'href' => route('publishing.failed'),
                'label' => 'Failed Jobs',
                'aria' => 'Failed',
                'icon' => 'alert-octagon',
                'tone' => 'danger',
                'badge' => $failedCount > 0 ? $failedCount : null,
                'badge_tone' => 'danger',
                'active' => request()->routeIs('publishing.failed'),
            ] : null,
            ! empty($visibility['approvals.index']) ? [
                'route' => 'approvals.index',
                'href' => route('approvals.index'),
                'label' => 'Approvals',
                'aria' => 'Approvals',
                'icon' => 'check-circle-2',
                'badge' => $pendingCount > 0 ? $pendingCount : null,
                'badge_tone' => 'primary',
                'active' => request()->routeIs('approvals.*'),
            ] : null,
        ]));

        $orgItems = array_values(array_filter([
            ! empty($visibility['social.accounts']) ? [
                'route' => 'social.accounts',
                'href' => route('social.accounts'),
                'label' => 'Social Accounts',
                'aria' => 'Social Accounts',
                'icon' => 'link-2',
                'active' => request()->routeIs('social.accounts'),
            ] : null,
            ! empty($visibility['social.integrations']) ? [
                'route' => 'social.integrations',
                'href' => route('social.integrations'),
                'label' => 'Integrations',
                'aria' => 'Integrations',
                'icon' => 'plug',
                'active' => request()->routeIs('social.integrations'),
            ] : null,
            ! empty($visibility['team.index']) ? [
                'route' => 'team.index',
                'href' => route('team.index'),
                'label' => 'Team Directory',
                'aria' => 'Team',
                'icon' => 'users',
                'active' => request()->routeIs('team.index'),
            ] : null,
            ! empty($visibility['team.creators']) ? [
                'route' => 'team.creators',
                'href' => route('team.creators'),
                'label' => 'Creator Pipeline',
                'aria' => 'Creators',
                'icon' => 'pen-tool',
                'active' => request()->routeIs('team.creators'),
            ] : null,
            $isSuperAdmin ? [
                'route' => 'team.permissions',
                'href' => route('team.permissions'),
                'label' => 'Permission Sets',
                'aria' => 'Permission Sets',
                'icon' => 'lock',
                'active' => request()->routeIs('team.permissions*'),
            ] : null,
            ! empty($visibility['activity.index']) ? [
                'route' => 'activity.index',
                'href' => route('activity.index'),
                'label' => 'Activity Logs',
                'aria' => 'Activity Logs',
                'icon' => 'shield-check',
                'active' => request()->routeIs('activity.*'),
            ] : null,
            ! empty($visibility['notifications.index']) ? [
                'route' => 'notifications.index',
                'href' => route('notifications.index'),
                'label' => 'Notifications',
                'aria' => 'Notifications',
                'icon' => 'bell',
                'badge' => $unreadCount > 0 ? $unreadCount : null,
                'badge_tone' => 'primary',
                'active' => request()->routeIs('notifications.*'),
            ] : null,
        ]));

        $cmsItems = array_values(array_filter([
            ! empty($visibility['manage.site.edit']) ? [
                'route' => 'manage.site.edit',
                'href' => route('manage.site.edit'),
                'label' => 'Site Management',
                'aria' => 'Site Management',
                'icon' => 'layout-template',
                'active' => request()->routeIs('manage.site.*'),
            ] : null,
            ! empty($visibility['manage.legal.edit']) ? [
                'route' => 'manage.legal.edit',
                'href' => route('manage.legal.edit'),
                'label' => 'Legal & Policy',
                'aria' => 'Legal',
                'icon' => 'scale',
                'active' => request()->routeIs('manage.legal.*'),
            ] : null,
            ! empty($visibility['manage.portfolio.index']) ? [
                'route' => 'manage.portfolio.index',
                'href' => route('manage.portfolio.index'),
                'label' => 'Portfolio',
                'aria' => 'Portfolio',
                'icon' => 'briefcase',
                'active' => request()->routeIs('manage.portfolio.*'),
            ] : null,
            ! empty($visibility['manage.videos.index']) ? [
                'route' => 'manage.videos.index',
                'href' => route('manage.videos.index'),
                'label' => 'Videos',
                'aria' => 'Videos',
                'icon' => 'film',
                'active' => request()->routeIs('manage.videos.*'),
            ] : null,
            ! empty($visibility['manage.blogs.index']) ? [
                'route' => 'manage.blogs.index',
                'href' => route('manage.blogs.index'),
                'label' => 'Blogs',
                'aria' => 'Blogs',
                'icon' => 'book-open',
                'active' => request()->routeIs('manage.blogs.*'),
            ] : null,
        ]));

        $settingsItems = array_values(array_filter([
            ! empty($visibility['settings.profile']) ? [
                'route' => 'settings.profile',
                'href' => route('settings.profile'),
                'label' => 'Account & Security',
                'aria' => 'Account Settings',
                'icon' => 'user-cog',
                'active' => request()->routeIs('settings.profile'),
            ] : null,
            ! empty($visibility['settings.content']) ? [
                'route' => 'settings.content',
                'href' => route('settings.content'),
                'label' => 'Content Defaults',
                'aria' => 'Content Settings',
                'icon' => 'hash',
                'active' => request()->routeIs('settings.content'),
            ] : null,
            ! empty($visibility['settings.notifications']) ? [
                'route' => 'settings.notifications',
                'href' => route('settings.notifications'),
                'label' => 'Workspace Alerts',
                'aria' => 'Notification Settings',
                'icon' => 'bell-ring',
                'active' => request()->routeIs('settings.notifications'),
            ] : null,
            ! empty($visibility['settings.general']) ? [
                'route' => 'settings.general',
                'href' => route('settings.general'),
                'label' => 'General & Policy',
                'aria' => 'General Settings',
                'icon' => 'sliders',
                'active' => request()->routeIs('settings.general'),
            ] : null,
            ! empty($visibility['settings.integrations']) ? [
                'route' => 'settings.integrations',
                'href' => route('settings.integrations'),
                'label' => 'OAuth Credentials',
                'aria' => 'Integration Settings',
                'icon' => 'key-round',
                'active' => request()->routeIs('settings.integrations'),
            ] : null,
            ! empty($visibility['settings.storage']) ? [
                'route' => 'settings.storage',
                'href' => route('settings.storage'),
                'label' => 'Cloud Storage (R2)',
                'aria' => 'Storage',
                'icon' => 'hard-drive',
                'active' => request()->routeIs('settings.storage'),
            ] : null,
            ! empty($visibility['settings.system']) ? [
                'route' => 'settings.system',
                'href' => route('settings.system'),
                'label' => 'Diagnostics',
                'aria' => 'System',
                'icon' => 'cpu',
                'active' => request()->routeIs('settings.system'),
            ] : null,
        ]));

        $sections = [
            [
                'key' => null,
                'label' => null,
                'mobile_label' => 'Workspace',
                'collapsible' => false,
                'is_current' => collect($coreItems)->contains('active', true),
                'items' => $coreItems,
            ],
            [
                'key' => 'publishing',
                'label' => 'Publishing',
                'mobile_label' => 'Create & Publish',
                'collapsible' => true,
                'is_current' => collect($pubItems)->contains('active', true),
                'collapsed_badge' => $failedCount > 0 ? ['count' => $failedCount, 'tone' => 'danger'] : ($pendingCount > 0 ? ['count' => $pendingCount, 'tone' => 'primary'] : null),
                'items' => $pubItems,
            ],
            [
                'key' => 'channels_team',
                'label' => 'Workspace',
                'mobile_label' => 'Team & Channels',
                'collapsible' => true,
                'is_current' => collect($orgItems)->contains('active', true),
                'collapsed_badge' => $unreadCount > 0 ? ['count' => $unreadCount, 'tone' => 'primary'] : null,
                'items' => $orgItems,
            ],
            [
                'key' => 'website',
                'label' => 'Website CMS',
                'mobile_label' => 'Website',
                'collapsible' => true,
                'is_current' => collect($cmsItems)->contains('active', true),
                'collapsed_count' => count($cmsItems),
                'items' => $cmsItems,
            ],
            [
                'key' => 'admin',
                'label' => 'Settings',
                'mobile_label' => 'Administration',
                'collapsible' => true,
                'is_current' => collect($settingsItems)->contains('active', true),
                'collapsed_count' => count($settingsItems),
                'items' => $settingsItems,
            ],
        ];

        return array_values(array_filter($sections, static fn (array $sec): bool => ! empty($sec['items'])));
    }

    /**
     * Build the mobile fixed bottom navigation bar synchronized with sidebar & permission sets.
     *
     * @param  array<int, array<string, mixed>>|null  $sections
     * @param  array<string, bool>|null  $visibility
     * @return array{visible: bool, items: array<int, array<string, mixed>>, show_more: bool, cols: int}
     */
    public static function mobileBottomItems(
        User $user,
        int $pendingCount,
        int $failedCount,
        int $unreadCount,
        ?array $sections = null,
        ?array $visibility = null
    ): array {
        $visibility ??= AccessControl::effectiveNav($user);
        $sections ??= self::sections($user, $pendingCount, $failedCount, $unreadCount, $visibility);

        $totalNavItems = 0;
        foreach ($sections as $sec) {
            $totalNavItems += count($sec['items'] ?? []);
        }

        if ($totalNavItems === 0) {
            return [
                'visible' => false,
                'items' => [],
                'show_more' => false,
                'cols' => 0,
            ];
        }

        $candidates = [
            'dashboard' => [
                'key' => 'dashboard',
                'href' => route('dashboard'),
                'label' => 'Home',
                'icon' => 'layout-grid',
                'active' => request()->routeIs('dashboard'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'content.index' => [
                'key' => 'content.index',
                'href' => route('content.index'),
                'label' => 'Content',
                'icon' => 'file-text',
                'active' => request()->routeIs('content.index', 'content.drafts', 'content.edit'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'content.create' => [
                'key' => 'content.create',
                'href' => route('content.create'),
                'label' => 'Create',
                'icon' => 'plus',
                'active' => request()->routeIs('content.create'),
                'is_cta' => true,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'calendar.index' => [
                'key' => 'calendar.index',
                'href' => route('calendar.index'),
                'label' => 'Calendar',
                'icon' => 'calendar',
                'active' => request()->routeIs('calendar.*'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'approvals.index' => [
                'key' => 'approvals.index',
                'href' => route('approvals.index'),
                'label' => 'Approvals',
                'icon' => 'check-circle-2',
                'active' => request()->routeIs('approvals.*'),
                'is_cta' => false,
                'badge' => $pendingCount > 0 ? $pendingCount : null,
                'badge_tone' => 'primary',
            ],
            'media.index' => [
                'key' => 'media.index',
                'href' => route('media.index'),
                'label' => 'Media',
                'icon' => 'image',
                'active' => request()->routeIs('media.*'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'publishing.queue' => [
                'key' => 'publishing.queue',
                'href' => route('publishing.queue'),
                'label' => 'Queue',
                'icon' => 'layers',
                'active' => request()->routeIs('publishing.queue'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'publishing.published' => [
                'key' => 'publishing.published',
                'href' => route('publishing.published'),
                'label' => 'Published',
                'icon' => 'send',
                'active' => request()->routeIs('publishing.published'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'publishing.failed' => [
                'key' => 'publishing.failed',
                'href' => route('publishing.failed'),
                'label' => 'Failed',
                'icon' => 'alert-octagon',
                'active' => request()->routeIs('publishing.failed'),
                'is_cta' => false,
                'badge' => $failedCount > 0 ? $failedCount : null,
                'badge_tone' => 'danger',
            ],
            'manage.blogs.index' => [
                'key' => 'manage.blogs.index',
                'href' => route('manage.blogs.index'),
                'label' => 'Blogs',
                'icon' => 'book-open',
                'active' => request()->routeIs('manage.blogs.*'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'manage.portfolio.index' => [
                'key' => 'manage.portfolio.index',
                'href' => route('manage.portfolio.index'),
                'label' => 'Portfolio',
                'icon' => 'briefcase',
                'active' => request()->routeIs('manage.portfolio.*'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'manage.videos.index' => [
                'key' => 'manage.videos.index',
                'href' => route('manage.videos.index'),
                'label' => 'Videos',
                'icon' => 'film',
                'active' => request()->routeIs('manage.videos.*'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'analytics.index' => [
                'key' => 'analytics.index',
                'href' => route('analytics.index'),
                'label' => 'Analytics',
                'icon' => 'bar-chart-2',
                'active' => request()->routeIs('analytics.*'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'social.accounts' => [
                'key' => 'social.accounts',
                'href' => route('social.accounts'),
                'label' => 'Channels',
                'icon' => 'link-2',
                'active' => request()->routeIs('social.accounts'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
            'notifications.index' => [
                'key' => 'notifications.index',
                'href' => route('notifications.index'),
                'label' => 'Alerts',
                'icon' => 'bell',
                'active' => request()->routeIs('notifications.*'),
                'is_cta' => false,
                'badge' => $unreadCount > 0 ? $unreadCount : null,
                'badge_tone' => 'primary',
            ],
            'settings.profile' => [
                'key' => 'settings.profile',
                'href' => route('settings.profile'),
                'label' => 'Account',
                'icon' => 'user-cog',
                'active' => request()->routeIs('settings.profile'),
                'is_cta' => false,
                'badge' => null,
                'badge_tone' => 'primary',
            ],
        ];

        $selected = [];
        $usedKeys = [];
        foreach ($candidates as $key => $item) {
            if (! empty($visibility[$key])) {
                $selected[] = $item;
                $usedKeys[$key] = true;
                if (count($selected) === 4) {
                    break;
                }
            }
        }

        if (count($selected) < 4) {
            foreach ($sections as $sec) {
                foreach ($sec['items'] ?? [] as $it) {
                    $routeKey = (string) ($it['route'] ?? '');
                    if ($routeKey !== '' && isset($usedKeys[$routeKey])) {
                        continue;
                    }
                    $selected[] = [
                        'key' => $routeKey,
                        'href' => $it['href'] ?? '#',
                        'label' => $it['aria'] ?? $it['label'] ?? 'Open',
                        'icon' => $it['icon'] ?? 'circle',
                        'active' => (bool) ($it['active'] ?? false),
                        'is_cta' => false,
                        'badge' => $it['badge'] ?? null,
                        'badge_tone' => $it['badge_tone'] ?? 'primary',
                    ];
                    if ($routeKey !== '') {
                        $usedKeys[$routeKey] = true;
                    }
                    if (count($selected) === 4) {
                        break 2;
                    }
                }
            }
        }

        // Visually center the '+' Create CTA when 3 or 4 items are present
        $ctaIndex = null;
        foreach ($selected as $idx => $item) {
            if (! empty($item['is_cta'])) {
                $ctaIndex = $idx;
                break;
            }
        }
        if ($ctaIndex !== null && count($selected) >= 3) {
            $ctaItem = $selected[$ctaIndex];
            array_splice($selected, $ctaIndex, 1);
            $targetPos = count($selected) >= 3 ? 2 : 1;
            array_splice($selected, $targetPos, 0, [$ctaItem]);
        }

        $showMore = $totalNavItems > count($selected);
        $cols = count($selected) + ($showMore ? 1 : 0);

        return [
            'visible' => $cols > 0,
            'items' => $selected,
            'show_more' => $showMore,
            'cols' => $cols,
        ];
    }
}
