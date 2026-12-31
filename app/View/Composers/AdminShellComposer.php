<?php

namespace App\View\Composers;

use App\Models\Content;
use App\Services\SiteContentManager;
use App\Support\AdminNav;
use App\Support\ShellCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminShellComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $siteData = SiteContentManager::all();
        $existing = $view->getData();

        $siteName = $existing['siteName']
            ?? ($existing['appName'] ?? ($siteData['app_name'] ?? config('app.name', 'SocialHub')));
        $supportUrl = $siteData['support_url'] ?? '';

        if (! $user) {
            $view->with(compact('siteData', 'siteName', 'supportUrl'));

            return;
        }

        $counts = ShellCache::globalCounts();
        $unreadCount = ShellCache::unreadNotificationsCount($user);
        $pendingCount = $user->can('approve', Content::class) ? $counts['pending_count'] : 0;
        $failedCount = $user->can('content.publish') ? $counts['failed_count'] : 0;

        $isSuperAdmin = $user->hasRole('Super Admin');
        $isAdminOrSuper = $user->hasAnyRole(['Super Admin', 'Admin']);
        $connectedChannelCount = $counts['connected_channels'];
        $totalChannelCount = $counts['total_channels'];
        $roleLabel = $user->getRoleNames()->first() ?? 'Member';
        $navSections = AdminNav::sections($user, $pendingCount, $failedCount, $unreadCount);

        $view->with([
            'siteData' => $siteData,
            'siteName' => $siteName,
            'supportUrl' => $supportUrl,
            'unreadCount' => $unreadCount,
            'pendingCount' => $pendingCount,
            'failedCount' => $failedCount,
            'isSuperAdmin' => $isSuperAdmin,
            'isAdminOrSuper' => $isAdminOrSuper,
            'connectedChannelCount' => $connectedChannelCount,
            'totalChannelCount' => $totalChannelCount,
            'roleLabel' => $roleLabel,
            'navSections' => $navSections,
        ]);
    }
}
