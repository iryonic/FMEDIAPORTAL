<?php

namespace App\Support;

use App\Models\Content;
use App\Models\User;

class AdminNav
{
    /**
     * Build the single-source-of-truth navigation sections shared by desktop sidebar and mobile drawer.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function sections(User $user, int $pendingCount, int $failedCount, int $unreadCount): array
    {
        $isSuperAdmin = $user->hasRole('Super Admin');
        $isAdminOrSuper = $user->hasAnyRole(['Super Admin', 'Admin']);

        $coreItems = array_values(array_filter([
            AccessControl::canSeeNav($user, 'dashboard', true) ? [
                'route' => 'dashboard',
                'href' => route('dashboard'),
                'label' => 'Dashboard',
                'aria' => 'Dashboard',
                'icon' => 'layout-grid',
                'active' => request()->routeIs('dashboard'),
            ] : null,
            AccessControl::canSeeNav($user, 'content.create', $user->can('content.create')) ? [
                'route' => 'content.create',
                'href' => route('content.create'),
                'label' => 'Content Studio',
                'aria' => 'Content Studio',
                'icon' => 'wand-2',
                'active' => request()->routeIs('content.create'),
            ] : null,
            AccessControl::canSeeNav($user, 'calendar.index', true) ? [
                'route' => 'calendar.index',
                'href' => route('calendar.index'),
                'label' => 'Calendar',
                'aria' => 'Calendar',
                'icon' => 'calendar',
                'active' => request()->routeIs('calendar.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'analytics.index', $user->can('analytics.view')) ? [
                'route' => 'analytics.index',
                'href' => route('analytics.index'),
                'label' => 'Analytics',
                'aria' => 'Analytics',
                'icon' => 'bar-chart-2',
                'active' => request()->routeIs('analytics.*'),
            ] : null,
        ]));

        $pubItems = array_values(array_filter([
            AccessControl::canSeeNav($user, 'content.index', true) ? [
                'route' => 'content.index',
                'href' => route('content.index'),
                'label' => 'All Content',
                'aria' => 'Content',
                'icon' => 'file-text',
                'active' => request()->routeIs('content.index') || request()->routeIs('content.edit'),
            ] : null,
            AccessControl::canSeeNav($user, 'content.drafts', true) ? [
                'route' => 'content.drafts',
                'href' => route('content.drafts'),
                'label' => 'Drafts',
                'aria' => 'Drafts',
                'icon' => 'file-edit',
                'active' => request()->routeIs('content.drafts'),
            ] : null,
            AccessControl::canSeeNav($user, 'media.index', true) ? [
                'route' => 'media.index',
                'href' => route('media.index'),
                'label' => 'Media Library',
                'aria' => 'Media',
                'icon' => 'image',
                'active' => request()->routeIs('media.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'publishing.queue', true) ? [
                'route' => 'publishing.queue',
                'href' => route('publishing.queue'),
                'label' => 'Publishing Queue',
                'aria' => 'Publishing Queue',
                'icon' => 'layers',
                'active' => request()->routeIs('publishing.queue'),
            ] : null,
            AccessControl::canSeeNav($user, 'publishing.published', true) ? [
                'route' => 'publishing.published',
                'href' => route('publishing.published'),
                'label' => 'Published',
                'aria' => 'Published',
                'icon' => 'send',
                'active' => request()->routeIs('publishing.published'),
            ] : null,
            AccessControl::canSeeNav($user, 'publishing.failed', $user->can('content.publish')) ? [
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
            AccessControl::canSeeNav($user, 'approvals.index', $user->can('approve', Content::class)) ? [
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
            AccessControl::canSeeNav($user, 'social.accounts', $user->can('social_accounts.view')) ? [
                'route' => 'social.accounts',
                'href' => route('social.accounts'),
                'label' => 'Social Accounts',
                'aria' => 'Social Accounts',
                'icon' => 'link-2',
                'active' => request()->routeIs('social.accounts'),
            ] : null,
            AccessControl::canSeeNav($user, 'social.integrations', $user->can('social_accounts.view') && $user->can('settings.manage')) ? [
                'route' => 'social.integrations',
                'href' => route('social.integrations'),
                'label' => 'Integrations',
                'aria' => 'Integrations',
                'icon' => 'plug',
                'active' => request()->routeIs('social.integrations'),
            ] : null,
            AccessControl::canSeeNav($user, 'team.index', $user->can('users.view')) ? [
                'route' => 'team.index',
                'href' => route('team.index'),
                'label' => 'Team Directory',
                'aria' => 'Team',
                'icon' => 'users',
                'active' => request()->routeIs('team.index'),
            ] : null,
            AccessControl::canSeeNav($user, 'team.creators', $user->can('users.view')) ? [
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
            AccessControl::canSeeNav($user, 'activity.index', $user->can('users.view')) ? [
                'route' => 'activity.index',
                'href' => route('activity.index'),
                'label' => 'Activity Logs',
                'aria' => 'Activity Logs',
                'icon' => 'shield-check',
                'active' => request()->routeIs('activity.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'notifications.index', true) ? [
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
            AccessControl::canSeeNav($user, 'manage.site.edit', $isAdminOrSuper) ? [
                'route' => 'manage.site.edit',
                'href' => route('manage.site.edit'),
                'label' => 'Site Management',
                'aria' => 'Site Management',
                'icon' => 'layout-template',
                'active' => request()->routeIs('manage.site.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'manage.legal.edit', $isAdminOrSuper) ? [
                'route' => 'manage.legal.edit',
                'href' => route('manage.legal.edit'),
                'label' => 'Legal & Policy',
                'aria' => 'Legal',
                'icon' => 'scale',
                'active' => request()->routeIs('manage.legal.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'manage.portfolio.index', true) ? [
                'route' => 'manage.portfolio.index',
                'href' => route('manage.portfolio.index'),
                'label' => 'Portfolio',
                'aria' => 'Portfolio',
                'icon' => 'briefcase',
                'active' => request()->routeIs('manage.portfolio.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'manage.videos.index', true) ? [
                'route' => 'manage.videos.index',
                'href' => route('manage.videos.index'),
                'label' => 'Videos',
                'aria' => 'Videos',
                'icon' => 'film',
                'active' => request()->routeIs('manage.videos.*'),
            ] : null,
            AccessControl::canSeeNav($user, 'manage.blogs.index', true) ? [
                'route' => 'manage.blogs.index',
                'href' => route('manage.blogs.index'),
                'label' => 'Blogs',
                'aria' => 'Blogs',
                'icon' => 'book-open',
                'active' => request()->routeIs('manage.blogs.*'),
            ] : null,
        ]));

        $settingsItems = array_values(array_filter([
            AccessControl::canSeeNav($user, 'settings.profile', true) ? [
                'route' => 'settings.profile',
                'href' => route('settings.profile'),
                'label' => 'Account & Security',
                'aria' => 'Account Settings',
                'icon' => 'user-cog',
                'active' => request()->routeIs('settings.profile'),
            ] : null,
            AccessControl::canSeeNav($user, 'settings.content', $isAdminOrSuper) ? [
                'route' => 'settings.content',
                'href' => route('settings.content'),
                'label' => 'Content Defaults',
                'aria' => 'Content Settings',
                'icon' => 'hash',
                'active' => request()->routeIs('settings.content'),
            ] : null,
            AccessControl::canSeeNav($user, 'settings.notifications', $isAdminOrSuper) ? [
                'route' => 'settings.notifications',
                'href' => route('settings.notifications'),
                'label' => 'Workspace Alerts',
                'aria' => 'Notification Settings',
                'icon' => 'bell-ring',
                'active' => request()->routeIs('settings.notifications'),
            ] : null,
            AccessControl::canSeeNav($user, 'settings.general', $isSuperAdmin) ? [
                'route' => 'settings.general',
                'href' => route('settings.general'),
                'label' => 'General & Policy',
                'aria' => 'General Settings',
                'icon' => 'sliders',
                'active' => request()->routeIs('settings.general'),
            ] : null,
            AccessControl::canSeeNav($user, 'settings.integrations', $isSuperAdmin) ? [
                'route' => 'settings.integrations',
                'href' => route('settings.integrations'),
                'label' => 'OAuth Credentials',
                'aria' => 'Integration Settings',
                'icon' => 'key-round',
                'active' => request()->routeIs('settings.integrations'),
            ] : null,
            AccessControl::canSeeNav($user, 'settings.storage', $isSuperAdmin) ? [
                'route' => 'settings.storage',
                'href' => route('settings.storage'),
                'label' => 'Cloud Storage (R2)',
                'aria' => 'Storage',
                'icon' => 'hard-drive',
                'active' => request()->routeIs('settings.storage'),
            ] : null,
            AccessControl::canSeeNav($user, 'settings.system', $isSuperAdmin) ? [
                'route' => 'settings.system',
                'href' => route('settings.system'),
                'label' => 'Diagnostics',
                'aria' => 'System',
                'icon' => 'cpu',
                'active' => request()->routeIs('settings.system'),
            ] : null,
        ]));

        return [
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
    }
}
