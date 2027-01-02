<?php

namespace App\Support;

use App\Models\User;

class AccessControl
{
    /**
     * Granular functional permissions grouped for the Permission Sets workbench.
     *
     * @return array<int, array{key: string, label: string, description: string, items: array<int, array{key: string, label: string, description: string}>}>
     */
    public static function permissionGroups(): array
    {
        return [
            [
                'key' => 'content',
                'label' => 'Content & Studio',
                'description' => 'Drafting, editing, and managing posts inside Content Studio.',
                'items' => [
                    ['key' => 'content.view', 'label' => 'View content library', 'description' => 'Browse posts, drafts, and calendar items'],
                    ['key' => 'content.create', 'label' => 'Create new posts', 'description' => 'Open Content Studio and create drafts or submissions'],
                    ['key' => 'content.update', 'label' => 'Edit content', 'description' => 'Modify captions, slides, metadata, and drafts'],
                    ['key' => 'content.delete', 'label' => 'Delete content', 'description' => 'Remove posts and drafts permanently'],
                ],
            ],
            [
                'key' => 'publishing',
                'label' => 'Approvals & Publishing',
                'description' => 'Review queue governance, live broadcasting, and scheduling.',
                'items' => [
                    ['key' => 'content.approve', 'label' => 'Approve submissions', 'description' => 'Approve creator posts inside the review desk'],
                    ['key' => 'content.reject', 'label' => 'Reject or request edits', 'description' => 'Send posts back with revision notes'],
                    ['key' => 'content.publish', 'label' => 'Publish immediately', 'description' => 'Dispatch live posts and manage failed jobs'],
                    ['key' => 'content.schedule', 'label' => 'Schedule posts', 'description' => 'Queue broadcasts and drag-reschedule on the calendar'],
                ],
            ],
            [
                'key' => 'media',
                'label' => 'Media Library',
                'description' => 'Uploading, organizing, and deleting visual assets.',
                'items' => [
                    ['key' => 'media.upload', 'label' => 'Upload media', 'description' => 'Upload images, reels, and video files'],
                    ['key' => 'media.manage', 'label' => 'Manage all media', 'description' => 'Rename, organize folders, and delete shared assets'],
                ],
            ],
            [
                'key' => 'social_analytics',
                'label' => 'Social & Analytics',
                'description' => 'Connected channels and reporting insights.',
                'items' => [
                    ['key' => 'social_accounts.view', 'label' => 'View social accounts', 'description' => 'See connected pages and token health'],
                    ['key' => 'social_accounts.manage', 'label' => 'Manage social accounts', 'description' => 'Connect, disconnect, and reauthorize channels'],
                    ['key' => 'analytics.view', 'label' => 'View analytics & reports', 'description' => 'Access engagement metrics and export reports'],
                ],
            ],
            [
                'key' => 'team',
                'label' => 'Team & Governance',
                'description' => 'Staff directory, creator pipeline, and audit trail.',
                'items' => [
                    ['key' => 'users.view', 'label' => 'View team & logs', 'description' => 'See staff directory, creator pipeline, and audit logs'],
                    ['key' => 'users.create', 'label' => 'Invite team members', 'description' => 'Create new staff accounts'],
                    ['key' => 'users.update', 'label' => 'Edit team members', 'description' => 'Update profiles and toggle account status'],
                    ['key' => 'users.delete', 'label' => 'Remove team members', 'description' => 'Delete user accounts from the workspace'],
                    ['key' => 'creators.manage', 'label' => 'Manage creators', 'description' => 'Oversee creator accounts and pipeline output'],
                    ['key' => 'audit_logs.view', 'label' => 'View audit logs', 'description' => 'Inspect immutable activity history'],
                ],
            ],
            [
                'key' => 'cms',
                'label' => 'Website CMS & Editorial',
                'description' => 'Public-facing site content, legal pages, portfolio, videos, and blogs.',
                'items' => [
                    ['key' => 'cms.site', 'label' => 'Site management', 'description' => 'Edit homepage copy, branding, and site sections'],
                    ['key' => 'cms.legal', 'label' => 'Legal & policy pages', 'description' => 'Edit Privacy Policy and Terms templates'],
                    ['key' => 'cms.portfolio', 'label' => 'Portfolio showcase', 'description' => 'Create and edit portfolio case studies'],
                    ['key' => 'cms.videos', 'label' => 'Video showcase', 'description' => 'Manage featured videos and reels'],
                    ['key' => 'cms.blogs', 'label' => 'Blog articles', 'description' => 'Author and edit journal stories'],
                ],
            ],
            [
                'key' => 'settings',
                'label' => 'Settings & System',
                'description' => 'Workspace policies, OAuth keys, storage, and diagnostics.',
                'items' => [
                    ['key' => 'settings.content', 'label' => 'Content defaults', 'description' => 'Configure upload caps, categories, and templates'],
                    ['key' => 'settings.notifications', 'label' => 'Workspace alerts', 'description' => 'Manage digest cadence, quiet hours, and webhooks'],
                    ['key' => 'settings.manage', 'label' => 'System settings', 'description' => 'Access general policy, storage, and diagnostics'],
                    ['key' => 'integrations.manage', 'label' => 'OAuth credentials', 'description' => 'Edit encrypted API keys and callback URIs'],
                ],
            ],
            [
                'key' => 'blog_editor',
                'label' => 'Blog Editor Options',
                'description' => 'Choose which options and tools appear for each user inside /manage/blogs/create.',
                'items' => [
                    ['key' => 'blog_editor.publish', 'label' => 'Publish live & schedule', 'description' => 'Choose Published status, set publish date, and publish directly'],
                    ['key' => 'blog_editor.feature', 'label' => 'Feature & breaking flags', 'description' => 'Mark articles as Featured or Breaking news'],
                    ['key' => 'blog_editor.media_upload', 'label' => 'Inline photos & library', 'description' => 'Upload photos inside the article body and browse Media Library'],
                    ['key' => 'blog_editor.video_gallery', 'label' => 'Video & photo gallery', 'description' => 'Attach companion videos, external links, and gallery photos'],
                    ['key' => 'blog_editor.extra_blocks', 'label' => 'Extra page blocks', 'description' => 'Add Takeaways, Quotes, Stats, Timeline, FAQ, and reader page toggles'],
                    ['key' => 'blog_editor.spell_check', 'label' => 'Real-time spell & grammar check', 'description' => 'Show red/amber wavy underlines and Deep Check suggestions'],
                    ['key' => 'blog_editor.seo', 'label' => 'SEO, slug & link settings', 'description' => 'Edit custom slug, subheadline, SEO title/description & canonical URL'],
                    ['key' => 'blog_editor.metadata', 'label' => 'Article details & styling', 'description' => 'Edit format, cover caption, city, read time, layout & accent color'],
                    ['key' => 'blog_editor.formatting_advanced', 'label' => 'Advanced formatting tools', 'description' => 'Use HTML source, Find & replace, tables, callouts & dividers'],
                ],
            ],
        ];
    }

    /**
     * Navigation menu items grouped to match the sidebar & mobile drawer.
     *
     * @return array<int, array{key: string, label: string, description: string, items: array<int, array{key: string, label: string, description: string, icon: string}>}>
     */
    public static function navGroups(): array
    {
        return [
            [
                'key' => 'core',
                'label' => 'Core Workspace',
                'description' => 'Top-level daily navigation shortcuts.',
                'items' => [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'description' => 'Main role home screen', 'icon' => 'layout-grid'],
                    ['key' => 'content.create', 'label' => 'Content Studio', 'description' => 'Post creation wizard', 'icon' => 'wand-2'],
                    ['key' => 'calendar.index', 'label' => 'Calendar', 'description' => 'Editorial schedule view', 'icon' => 'calendar'],
                    ['key' => 'analytics.index', 'label' => 'Analytics', 'description' => 'Performance & reports', 'icon' => 'bar-chart-2'],
                ],
            ],
            [
                'key' => 'publishing',
                'label' => 'Publishing Menu',
                'description' => 'Studio library, media, queues, and approvals.',
                'items' => [
                    ['key' => 'content.index', 'label' => 'All Content', 'description' => 'Searchable content table', 'icon' => 'file-text'],
                    ['key' => 'content.drafts', 'label' => 'Drafts', 'description' => 'Unfinished saved posts', 'icon' => 'file-edit'],
                    ['key' => 'media.index', 'label' => 'Media Library', 'description' => 'Images and video assets', 'icon' => 'image'],
                    ['key' => 'publishing.queue', 'label' => 'Publishing Queue', 'description' => 'Scheduled & pending jobs', 'icon' => 'layers'],
                    ['key' => 'publishing.published', 'label' => 'Published', 'description' => 'Live delivered history', 'icon' => 'send'],
                    ['key' => 'publishing.failed', 'label' => 'Failed Jobs', 'description' => 'Errors & retry controls', 'icon' => 'alert-octagon'],
                    ['key' => 'approvals.index', 'label' => 'Approvals', 'description' => 'Editorial review queue', 'icon' => 'check-circle-2'],
                ],
            ],
            [
                'key' => 'workspace',
                'label' => 'Workspace Menu',
                'description' => 'Social accounts, staff directory, and alerts.',
                'items' => [
                    ['key' => 'social.accounts', 'label' => 'Social Accounts', 'description' => 'Connected channel list', 'icon' => 'link-2'],
                    ['key' => 'social.integrations', 'label' => 'Integrations', 'description' => 'OAuth platform apps', 'icon' => 'plug'],
                    ['key' => 'team.index', 'label' => 'Team Directory', 'description' => 'Members & roles', 'icon' => 'users'],
                    ['key' => 'team.creators', 'label' => 'Creator Pipeline', 'description' => 'Creator output overview', 'icon' => 'pen-tool'],
                    ['key' => 'activity.index', 'label' => 'Activity Logs', 'description' => 'Workspace audit stream', 'icon' => 'shield-check'],
                    ['key' => 'notifications.index', 'label' => 'Notifications', 'description' => 'Personal alert inbox', 'icon' => 'bell'],
                ],
            ],
            [
                'key' => 'cms',
                'label' => 'Website CMS Menu',
                'description' => 'Public site management links.',
                'items' => [
                    ['key' => 'manage.site.edit', 'label' => 'Site Management', 'description' => 'Homepage & site copy', 'icon' => 'layout-template'],
                    ['key' => 'manage.legal.edit', 'label' => 'Legal & Policy', 'description' => 'Terms & privacy editor', 'icon' => 'scale'],
                    ['key' => 'manage.portfolio.index', 'label' => 'Portfolio', 'description' => 'Project case studies', 'icon' => 'briefcase'],
                    ['key' => 'manage.videos.index', 'label' => 'Videos', 'description' => 'Featured video catalog', 'icon' => 'film'],
                    ['key' => 'manage.blogs.index', 'label' => 'Blogs', 'description' => 'Journal articles', 'icon' => 'book-open'],
                ],
            ],
            [
                'key' => 'settings',
                'label' => 'Settings Menu',
                'description' => 'Account and workspace administration links.',
                'items' => [
                    ['key' => 'settings.profile', 'label' => 'Account & Security', 'description' => 'Personal profile & password', 'icon' => 'user-cog'],
                    ['key' => 'settings.content', 'label' => 'Content Defaults', 'description' => 'Categories & templates', 'icon' => 'hash'],
                    ['key' => 'settings.notifications', 'label' => 'Workspace Alerts', 'description' => 'Digest & webhook settings', 'icon' => 'bell-ring'],
                    ['key' => 'settings.general', 'label' => 'General & Policy', 'description' => 'Brand theme & security rules', 'icon' => 'sliders'],
                    ['key' => 'settings.integrations', 'label' => 'OAuth Credentials', 'description' => 'Encrypted API secrets', 'icon' => 'key-round'],
                    ['key' => 'settings.storage', 'label' => 'Cloud Storage (R2)', 'description' => 'Bucket & quota shield', 'icon' => 'hard-drive'],
                    ['key' => 'settings.system', 'label' => 'Diagnostics', 'description' => 'Runtime health & cache', 'icon' => 'cpu'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::permissionGroups() as $group) {
            foreach ($group['items'] as $item) {
                $keys[] = $item['key'];
            }
        }

        return $keys;
    }

    /**
     * @return array<int, string>
     */
    public static function allNavKeys(): array
    {
        $keys = [];
        foreach (self::navGroups() as $group) {
            foreach ($group['items'] as $item) {
                $keys[] = $item['key'];
            }
        }

        return $keys;
    }

    /**
     * Default quick-fill presets for Super Admin, Admin, and Creator roles.
     *
     * @return array<string, array{label: string, summary: string, permissions: array<int, string>, nav: array<int, string>}>
     */
    public static function rolePresets(): array
    {
        $allPerms = self::allPermissionKeys();
        $allNav = self::allNavKeys();

        return [
            'Super Admin' => [
                'label' => 'Super Admin',
                'summary' => 'All permissions & every menu',
                'permissions' => $allPerms,
                'nav' => $allNav,
            ],
            'Admin' => [
                'label' => 'Admin',
                'summary' => 'Editorial, publish, CMS & alerts',
                'permissions' => [
                    'content.view', 'content.create', 'content.update', 'content.delete',
                    'content.approve', 'content.reject', 'content.publish', 'content.schedule',
                    'media.upload', 'media.manage',
                    'social_accounts.view', 'analytics.view',
                    'users.view', 'creators.manage', 'audit_logs.view',
                    'cms.site', 'cms.legal', 'cms.portfolio', 'cms.videos', 'cms.blogs',
                    'settings.content', 'settings.notifications',
                    'blog_editor.publish', 'blog_editor.feature', 'blog_editor.media_upload',
                    'blog_editor.video_gallery', 'blog_editor.extra_blocks', 'blog_editor.spell_check',
                    'blog_editor.seo', 'blog_editor.metadata', 'blog_editor.formatting_advanced',
                ],
                'nav' => [
                    'dashboard', 'content.create', 'calendar.index', 'analytics.index',
                    'content.index', 'content.drafts', 'media.index', 'publishing.queue', 'publishing.published', 'publishing.failed', 'approvals.index',
                    'social.accounts', 'team.index', 'team.creators', 'activity.index', 'notifications.index',
                    'manage.site.edit', 'manage.legal.edit', 'manage.portfolio.index', 'manage.videos.index', 'manage.blogs.index',
                    'settings.profile', 'settings.content', 'settings.notifications',
                ],
            ],
            'Creator' => [
                'label' => 'Creator',
                'summary' => 'Focused studio & drafts only',
                'permissions' => [
                    'content.view', 'content.create', 'content.update', 'media.upload',
                    'cms.portfolio', 'cms.videos', 'cms.blogs',
                    'blog_editor.media_upload', 'blog_editor.spell_check',
                ],
                'nav' => [
                    'dashboard', 'content.create', 'calendar.index',
                    'content.index', 'content.drafts', 'media.index', 'publishing.queue', 'publishing.published',
                    'notifications.index',
                    'manage.portfolio.index', 'manage.videos.index', 'manage.blogs.index',
                    'settings.profile',
                ],
            ],
        ];
    }

    public static function hasCustomOverrides(User $user): bool
    {
        return (is_array($user->permission_overrides) && count($user->permission_overrides) > 0)
            || (is_array($user->nav_permissions) && count($user->nav_permissions) > 0);
    }

    /**
     * Resolve effective boolean state for every functional permission key.
     *
     * @return array<string, bool>
     */
    public static function effectivePermissions(User $user): array
    {
        $isSuper = $user->hasRole('Super Admin');
        $isAdmin = $user->hasRole('Admin');
        $overrides = is_array($user->permission_overrides) ? $user->permission_overrides : [];

        $rolePreset = $isSuper
            ? self::rolePresets()['Super Admin']['permissions']
            : ($isAdmin ? self::rolePresets()['Admin']['permissions'] : self::rolePresets()['Creator']['permissions']);

        $result = [];
        foreach (self::allPermissionKeys() as $key) {
            if ($isSuper) {
                $result[$key] = true;

                continue;
            }
            if (array_key_exists($key, $overrides)) {
                $result[$key] = (bool) $overrides[$key];

                continue;
            }
            // Fallback to Spatie role permission when present, else preset defaults for extended keys (cms.*, settings.*, blog_editor.*)
            if (str_starts_with($key, 'cms.') || str_starts_with($key, 'blog_editor.') || str_starts_with($key, 'settings.content') || str_starts_with($key, 'settings.notifications')) {
                $result[$key] = in_array($key, $rolePreset, true);
            } else {
                try {
                    $result[$key] = $user->spatieHasPermissionTo($key);
                } catch (\Throwable) {
                    $result[$key] = in_array($key, $rolePreset, true);
                }
            }
        }

        return $result;
    }

    /**
     * Authoritative role + functional permission gate for every sidebar, drawer,
     * mobile bottom bar, and topbar navigation key (independent of nav_permissions overrides).
     *
     * @return array<string, bool>
     */
    public static function navPermissionsMap(User $user): array
    {
        $isSuper = $user->hasRole('Super Admin');
        $isAdminOrSuper = $user->hasAnyRole(['Super Admin', 'Admin']);

        if ($isSuper) {
            return array_fill_keys(self::allNavKeys(), true);
        }

        $effPerms = self::effectivePermissions($user);
        $canViewContent = (bool) ($effPerms['content.view'] ?? false);
        $canCreateContent = (bool) ($effPerms['content.create'] ?? false);
        $canPublishContent = (bool) ($effPerms['content.publish'] ?? false);
        $canScheduleContent = (bool) ($effPerms['content.schedule'] ?? false);
        $canAccessMedia = (bool) (($effPerms['media.upload'] ?? false) || ($effPerms['media.manage'] ?? false));

        return [
            'dashboard' => true,
            'content.create' => $canCreateContent,
            'calendar.index' => $canViewContent || $canScheduleContent,
            'analytics.index' => (bool) ($effPerms['analytics.view'] ?? false),
            'content.index' => $canViewContent,
            'content.drafts' => $canViewContent,
            'media.index' => $canAccessMedia,
            'publishing.queue' => $canViewContent || $canPublishContent || $canScheduleContent,
            'publishing.published' => $canViewContent || $canPublishContent || $canScheduleContent,
            'publishing.failed' => $isAdminOrSuper && $canPublishContent,
            'approvals.index' => (bool) ($effPerms['content.approve'] ?? false),
            'social.accounts' => $isAdminOrSuper && (bool) ($effPerms['social_accounts.view'] ?? false),
            'social.integrations' => false,
            'team.index' => $isAdminOrSuper && (bool) ($effPerms['users.view'] ?? false),
            'team.creators' => $isAdminOrSuper && (bool) ($effPerms['users.view'] ?? false),
            'activity.index' => $isAdminOrSuper && (bool) ($effPerms['audit_logs.view'] ?? false),
            'notifications.index' => true,
            'manage.site.edit' => $isAdminOrSuper && (bool) ($effPerms['cms.site'] ?? false),
            'manage.legal.edit' => $isAdminOrSuper && (bool) ($effPerms['cms.legal'] ?? false),
            'manage.portfolio.index' => (bool) ($effPerms['cms.portfolio'] ?? false),
            'manage.videos.index' => (bool) ($effPerms['cms.videos'] ?? false),
            'manage.blogs.index' => (bool) ($effPerms['cms.blogs'] ?? false),
            'settings.profile' => true,
            'settings.content' => $isAdminOrSuper && (bool) ($effPerms['settings.content'] ?? false),
            'settings.notifications' => $isAdminOrSuper && (bool) ($effPerms['settings.notifications'] ?? false),
            'settings.general' => false,
            'settings.integrations' => false,
            'settings.storage' => false,
            'settings.system' => false,
        ];
    }

    /**
     * Resolve effective boolean visibility for every sidebar/mobile nav key.
     *
     * @return array<string, bool>
     */
    public static function effectiveNav(User $user): array
    {
        $isSuper = $user->hasRole('Super Admin');
        $allowedMap = self::navPermissionsMap($user);
        $overrides = is_array($user->nav_permissions) ? $user->nav_permissions : [];

        $result = [];
        foreach (self::allNavKeys() as $key) {
            if ($isSuper) {
                $result[$key] = true;

                continue;
            }

            if (! ($allowedMap[$key] ?? false)) {
                $result[$key] = false;

                continue;
            }

            $result[$key] = array_key_exists($key, $overrides)
                ? (bool) $overrides[$key]
                : true;
        }

        return $result;
    }

    public static function canSeeNav(User $user, string $navKey, bool $allowedByPermission): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if (! $allowedByPermission) {
            return false;
        }

        $overrides = is_array($user->nav_permissions) ? $user->nav_permissions : [];
        if (array_key_exists($navKey, $overrides)) {
            return (bool) $overrides[$navKey];
        }

        return true;
    }

    /**
     * Resolve per-user feature flags for /manage/blogs/create & /edit.
     *
     * @return array<string, bool>
     */
    public static function blogEditorOptions(User $user): array
    {
        $eff = self::effectivePermissions($user);

        return [
            'publish' => (bool) ($eff['blog_editor.publish'] ?? false),
            'feature' => (bool) ($eff['blog_editor.feature'] ?? false),
            'media_upload' => (bool) ($eff['blog_editor.media_upload'] ?? false),
            'video_gallery' => (bool) ($eff['blog_editor.video_gallery'] ?? false),
            'extra_blocks' => (bool) ($eff['blog_editor.extra_blocks'] ?? false),
            'spell_check' => (bool) ($eff['blog_editor.spell_check'] ?? false),
            'seo' => (bool) ($eff['blog_editor.seo'] ?? false),
            'metadata' => (bool) ($eff['blog_editor.metadata'] ?? false),
            'formatting_advanced' => (bool) ($eff['blog_editor.formatting_advanced'] ?? false),
        ];
    }
}
