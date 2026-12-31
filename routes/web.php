<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminSearchController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContentApprovalController;
use App\Http\Controllers\ContentCalendarController;
use App\Http\Controllers\ContentStudioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MediaLibraryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PublishingQueueController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShowcaseManagementController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// Public Media Company Website & Portfolio Showcase
Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/work', [PublicSiteController::class, 'work'])->name('public.work');
Route::get('/videos', [PublicSiteController::class, 'videos'])->name('public.videos');
Route::get('/blog', [PublicSiteController::class, 'blogIndex'])->name('public.blog.index');
Route::get('/blog/{slug}', [PublicSiteController::class, 'blogShow'])->name('public.blog.show');
Route::get('/blogs', [PublicSiteController::class, 'blogIndex'])->name('public.blogs.index');
Route::get('/blogs/{slug}', [PublicSiteController::class, 'blogShow'])->name('public.blogs.show');
Route::get('/privacy-policy', [PublicSiteController::class, 'privacy'])->name('public.privacy');
Route::redirect('/privacy', '/privacy-policy', 301);
Route::get('/terms-and-conditions', [PublicSiteController::class, 'terms'])->name('public.terms');
Route::redirect('/terms', '/terms-and-conditions', 301);

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Authenticated Application Routes
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [AdminSearchController::class, 'index'])->name('admin.search');

    // Publishing & Content Studio
    Route::prefix('content')->name('content.')->group(function () {
        Route::get('/', [ContentStudioController::class, 'index'])->name('index');
        Route::get('/create', [ContentStudioController::class, 'create'])->name('create');
        Route::post('/compatibility-check', [ContentStudioController::class, 'checkCompatibility'])->name('compatibility-check');
        Route::post('/bulk', [ContentStudioController::class, 'bulkAction'])->name('bulk');
        Route::post('/', [ContentStudioController::class, 'store'])->name('store');
        Route::get('/drafts', [ContentStudioController::class, 'drafts'])->name('drafts');
        Route::get('/{content}/edit', [ContentStudioController::class, 'edit'])->name('edit');
        Route::put('/{content}', [ContentStudioController::class, 'update'])->name('update');
        Route::delete('/{content}', [ContentStudioController::class, 'destroy'])->name('destroy');
    });

    // Content Approvals (Admin & Super Admin)
    Route::prefix('approvals')->name('approvals.')->group(function () {
        Route::get('/', [ContentApprovalController::class, 'index'])->name('index');
        Route::post('/bulk-approve', [ContentApprovalController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/toggle-auto-approve', [ContentApprovalController::class, 'toggleAutoApprove'])->name('toggle-auto-approve');
        Route::get('/{content}', [ContentApprovalController::class, 'show'])->name('show');
        Route::post('/{content}/approve', [ContentApprovalController::class, 'approve'])->name('approve');
        Route::post('/{content}/reject', [ContentApprovalController::class, 'reject'])->name('reject');
        Route::post('/{content}/revision', [ContentApprovalController::class, 'requestRevision'])->name('revision');
    });

    // Publishing Queue & History
    Route::prefix('publishing')->name('publishing.')->group(function () {
        Route::get('/queue', [PublishingQueueController::class, 'index'])->name('queue');
        Route::get('/queue/status', [PublishingQueueController::class, 'status'])->name('queue.status');
        Route::post('/process-queued', [PublishingQueueController::class, 'processQueued'])->name('process-queued');
        Route::post('/bulk', [PublishingQueueController::class, 'bulkAction'])->name('bulk');
        Route::get('/published', [PublishingQueueController::class, 'published'])->name('published');
        Route::get('/failed', [PublishingQueueController::class, 'failed'])->name('failed');
        Route::post('/{job}/process', [PublishingQueueController::class, 'processJob'])->name('process');
        Route::post('/{job}/complete-manual', [PublishingQueueController::class, 'completeManual'])->name('complete-manual');
        Route::post('/{job}/retry', [PublishingQueueController::class, 'retry'])->name('retry');
        Route::post('/{job}/cancel', [PublishingQueueController::class, 'cancel'])->name('cancel');
    });

    // Content Calendar
    Route::prefix('calendar')->name('calendar.')->group(function () {
        Route::get('/', [ContentCalendarController::class, 'index'])->name('index');
        Route::get('/events', [ContentCalendarController::class, 'events'])->name('events');
        Route::post('/{content}/reschedule', [ContentCalendarController::class, 'reschedule'])->name('reschedule');
    });

    // Media Library
    Route::prefix('media')->name('media.')->group(function () {
        Route::get('/', [MediaLibraryController::class, 'index'])->name('index');
        Route::post('/upload', [MediaLibraryController::class, 'upload'])->name('upload');
        Route::post('/upload-chunk', [MediaLibraryController::class, 'uploadChunk'])->name('upload-chunk');
        Route::post('/{asset}/thumbnail', [MediaLibraryController::class, 'updateThumbnail'])->name('thumbnail');
        Route::patch('/{asset}', [MediaLibraryController::class, 'update'])->name('update');
        Route::post('/bulk', [MediaLibraryController::class, 'bulkAction'])->name('bulk');
        Route::post('/folder', [MediaLibraryController::class, 'storeFolder'])->name('folder.store');
        Route::delete('/{asset}', [MediaLibraryController::class, 'destroy'])->name('destroy');
        Route::get('/api/list', [MediaLibraryController::class, 'jsonList'])->name('api.list');
        Route::get('/storage-usage', [MediaLibraryController::class, 'storageUsage'])->name('storage-usage');
    });

    // Social Accounts & Integrations
    Route::prefix('social')->name('social.')->group(function () {
        Route::get('/accounts', [SocialAccountController::class, 'index'])->name('accounts');
        Route::get('/integrations', [SocialAccountController::class, 'integrations'])->name('integrations');
        Route::get('/oauth/{platform}/connect', [SocialAccountController::class, 'connect'])->name('connect');
        Route::get('/oauth/{platform}/callback', [SocialAccountController::class, 'callback'])->name('callback');
        Route::post('/accounts/{account}/disconnect', [SocialAccountController::class, 'disconnect'])->name('disconnect');
        Route::post('/accounts/{account}/reauthorize', [SocialAccountController::class, 'reauthorize'])->name('reauthorize');
    });

    // Analytics & Reports
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
        Route::get('/reports', [AnalyticsController::class, 'reports'])->name('reports');
    });

    // Team & Creator Management
    Route::prefix('team')->name('team.')->group(function () {
        Route::get('/', [TeamController::class, 'index'])->name('index');
        Route::get('/creators', [TeamController::class, 'creators'])->name('creators');
        Route::middleware('role:Super Admin')->group(function () {
            Route::get('/permissions', [TeamController::class, 'permissions'])->name('permissions');
            Route::put('/permissions/{user}', [TeamController::class, 'updateUserPermissions'])->name('permissions.update');
            Route::delete('/permissions/{user}/reset', [TeamController::class, 'resetUserPermissions'])->name('permissions.reset');
            Route::post('/roles/{role}/permissions', [TeamController::class, 'updateRolePermissions'])->name('roles.permissions.update');
        });
        Route::post('/bulk', [TeamController::class, 'bulkAction'])->name('bulk');
        Route::post('/', [TeamController::class, 'store'])->name('store');
        Route::put('/{user}', [TeamController::class, 'update'])->name('update');
        Route::post('/{user}/toggle-status', [TeamController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{user}/reset-password', [TeamController::class, 'resetPassword'])->name('reset-password');
        Route::delete('/{user}', [TeamController::class, 'destroy'])->name('destroy');
    });

    // Activity Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::post('/activity-logs/clear', [ActivityLogController::class, 'clear'])
        ->middleware('role:Super Admin')
        ->name('activity.clear');

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/bulk', [NotificationController::class, 'bulkAction'])->name('bulk');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
    });

    // Media Company Website CMS (Portfolio, Videos, Blogs)
    Route::prefix('manage')->name('manage.')->group(function () {
        Route::get('/portfolio', [ShowcaseManagementController::class, 'portfolioIndex'])->name('portfolio.index');
        Route::post('/portfolio', [ShowcaseManagementController::class, 'storePortfolio'])->name('portfolio.store');
        Route::put('/portfolio/{project}', [ShowcaseManagementController::class, 'updatePortfolio'])->name('portfolio.update');
        Route::delete('/portfolio/{project}', [ShowcaseManagementController::class, 'destroyPortfolio'])->name('portfolio.destroy');

        Route::get('/videos', [ShowcaseManagementController::class, 'videosIndex'])->name('videos.index');
        Route::post('/videos', [ShowcaseManagementController::class, 'storeVideo'])->name('videos.store');
        Route::put('/videos/{video}', [ShowcaseManagementController::class, 'updateVideo'])->name('videos.update');
        Route::delete('/videos/{video}', [ShowcaseManagementController::class, 'destroyVideo'])->name('videos.destroy');

        Route::get('/blogs', [ShowcaseManagementController::class, 'blogsIndex'])->name('blogs.index');
        Route::get('/blogs/create', [ShowcaseManagementController::class, 'createBlog'])->name('blogs.create');
        Route::post('/blogs/grammar-check', [ShowcaseManagementController::class, 'blogGrammarCheck'])->middleware('throttle:30,1')->name('blogs.grammar-check');
        Route::post('/blogs', [ShowcaseManagementController::class, 'storeBlog'])->name('blogs.store');
        Route::get('/blogs/{blog}/edit', [ShowcaseManagementController::class, 'editBlog'])->name('blogs.edit');
        Route::put('/blogs/{blog}', [ShowcaseManagementController::class, 'updateBlog'])->name('blogs.update');
        Route::get('/blogs/{blog}/preview', [ShowcaseManagementController::class, 'previewBlog'])->name('blogs.preview');
        Route::post('/blogs/{blog}/duplicate', [ShowcaseManagementController::class, 'duplicateBlog'])->name('blogs.duplicate');
        Route::delete('/blogs/{blog}', [ShowcaseManagementController::class, 'destroyBlog'])->name('blogs.destroy');

        Route::middleware('role:Super Admin|Admin')->group(function () {
            Route::post('/portfolio/bulk', [ShowcaseManagementController::class, 'bulkPortfolioAction'])->name('portfolio.bulk');
            Route::post('/videos/bulk', [ShowcaseManagementController::class, 'bulkVideoAction'])->name('videos.bulk');
            Route::post('/blogs/settings', [ShowcaseManagementController::class, 'updateBlogSettings'])->name('blogs.settings');
            Route::post('/blogs/bulk', [ShowcaseManagementController::class, 'bulkBlogAction'])->name('blogs.bulk');
            Route::patch('/blogs/{blog}/quick', [ShowcaseManagementController::class, 'quickToggleBlog'])->name('blogs.quick');
            Route::get('/site', [ShowcaseManagementController::class, 'siteEdit'])->name('site.edit');
            Route::put('/site', [ShowcaseManagementController::class, 'siteUpdate'])->name('site.update');
            Route::get('/legal', [ShowcaseManagementController::class, 'legalEdit'])->name('legal.edit');
            Route::put('/legal', [ShowcaseManagementController::class, 'legalUpdate'])->name('legal.update');
            Route::post('/legal/preview', [ShowcaseManagementController::class, 'legalPreview'])->name('legal.preview');
            Route::post('/legal/reset/{type}', [ShowcaseManagementController::class, 'legalReset'])->name('legal.reset');
        });
    });

    // Settings (Role-Based Access Control enforced per group & controller)
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');

        // Personal Account, Password Security & Personal Alerts (All active roles)
        Route::get('/account', [SettingsController::class, 'profile'])->name('profile');
        Route::post('/account/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
        Route::post('/account/avatar', [SettingsController::class, 'updateAvatar'])->name('avatar.update');
        Route::delete('/account/avatar', [SettingsController::class, 'destroyAvatar'])->name('avatar.destroy');
        Route::post('/account/password', [SettingsController::class, 'updatePassword'])->name('password.update');
        Route::post('/account/preferences', [SettingsController::class, 'updatePersonalPreferences'])->name('preferences.update');
        Route::post('/account/logout-others', [SettingsController::class, 'logoutOtherDevices'])->name('sessions.logout-others');
        Route::delete('/account/sessions/{sessionId}', [SettingsController::class, 'revokeSession'])->name('sessions.revoke');
        Route::get('/account/export', [SettingsController::class, 'exportAccountData'])->name('account.export');

        // Editorial Content Library & Workspace Workflow Alerts (Admin & Super Admin)
        Route::middleware('role:Super Admin|Admin')->group(function () {
            Route::get('/content', [SettingsController::class, 'content'])->name('content');
            Route::post('/content/policy', [SettingsController::class, 'updateContentPolicy'])->name('content.policy');
            Route::post('/categories', [SettingsController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [SettingsController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [SettingsController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/hashtags', [SettingsController::class, 'storeHashtagTemplate'])->name('hashtags.store');
            Route::put('/hashtags/{template}', [SettingsController::class, 'updateHashtagTemplate'])->name('hashtags.update');
            Route::delete('/hashtags/{template}', [SettingsController::class, 'destroyHashtagTemplate'])->name('hashtags.destroy');
            Route::post('/captions', [SettingsController::class, 'storeCaptionTemplate'])->name('captions.store');
            Route::put('/captions/{template}', [SettingsController::class, 'updateCaptionTemplate'])->name('captions.update');
            Route::delete('/captions/{template}', [SettingsController::class, 'destroyCaptionTemplate'])->name('captions.destroy');
            Route::get('/notifications', [SettingsController::class, 'notifications'])->name('notifications');
            Route::post('/notifications', [SettingsController::class, 'updateNotifications'])->name('notifications.update');
            Route::post('/notifications/test-alert', [SettingsController::class, 'sendTestAlert'])->name('notifications.test-alert');
        });

        // Organization Governance, OAuth Credentials & System Diagnostics (Super Admin Only)
        Route::middleware('role:Super Admin')->group(function () {
            Route::get('/general', [SettingsController::class, 'general'])->name('general');
            Route::post('/general', [SettingsController::class, 'updateGeneral'])->name('general.update');
            Route::get('/integrations', [SettingsController::class, 'integrations'])->name('integrations');
            Route::post('/integrations/{platform}', [SettingsController::class, 'updateIntegrations'])->name('integrations.update');
            Route::get('/storage', [SettingsController::class, 'storage'])->name('storage');
            Route::post('/storage', [SettingsController::class, 'updateStorage'])->name('storage.update');
            Route::get('/storage/usage', [SettingsController::class, 'storageUsage'])->name('storage.usage');
            Route::post('/storage/test', [SettingsController::class, 'testStorage'])->name('storage.test');
            Route::post('/storage/migrate', [SettingsController::class, 'migrateStorage'])->name('storage.migrate');
            Route::post('/storage/purge-published', [SettingsController::class, 'purgePublishedStorage'])->name('storage.purge-published');
            Route::get('/system', [SettingsController::class, 'system'])->name('system');
            Route::post('/system/clear-cache', [SettingsController::class, 'clearCache'])->name('system.clear-cache');
            Route::post('/system/warm-cache', [SettingsController::class, 'warmCache'])->name('system.warm-cache');
            Route::post('/system/retry-failed-jobs', [SettingsController::class, 'retryFailedJobs'])->name('system.retry-failed');
        });
    });
});
