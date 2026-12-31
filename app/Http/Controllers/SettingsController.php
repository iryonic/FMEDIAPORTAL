<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdateContentPolicyRequest;
use App\Http\Requests\Settings\UpdateGeneralSettingsRequest;
use App\Http\Requests\Settings\UpdateIntegrationRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Http\Requests\Settings\UpdateWorkspaceNotificationsRequest;
use App\Jobs\PublishContentToSocialJob;
use App\Models\ActivityLog;
use App\Models\CaptionTemplate;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\HashtagTemplate;
use App\Models\MediaAsset;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\MediaProcessor;
use App\Services\Social\PublishingManager;
use App\Services\Social\R2StorageManager;
use App\Support\ShellCache;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const SUPPORTED_TIMEZONES = [
        'America/New_York',
        'America/Chicago',
        'America/Denver',
        'America/Los_Angeles',
        'Europe/London',
        'Europe/Paris',
        'Asia/Dubai',
        'Asia/Kolkata',
        'Asia/Singapore',
        'Asia/Tokyo',
        'Australia/Sydney',
        'UTC',
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route('settings.profile');
    }

    /**
     * Personal profile, security credentials, sessions, and personal alerts (All Roles).
     */
    public function profile(Request $request): View
    {
        $user = auth()->user();
        $timezones = self::SUPPORTED_TIMEZONES;
        $personalPrefs = [
            'notify_approvals' => $user->getNotificationPreference('notify_approvals', true),
            'notify_revisions' => $user->getNotificationPreference('notify_revisions', true),
            'notify_schedule' => $user->getNotificationPreference('notify_schedule', true),
            'notify_security' => $user->getNotificationPreference('notify_security', true),
        ];

        $recentSecurityEvents = ActivityLog::where('user_id', $user->id)
            ->whereIn('event', [
                'user_logged_in',
                'password_changed',
                'password_reset',
                'profile_updated',
                'sessions_revoked',
            ])
            ->latest()
            ->take(5)
            ->get();

        $activeSessionCount = 1;
        $activeSessions = [];
        $currentSessionId = $request->session()->getId();
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            $rows = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->limit(15)
                ->get();
            $activeSessionCount = max(1, $rows->count());
            foreach ($rows as $row) {
                $activeSessions[] = [
                    'id' => (string) $row->id,
                    'is_current' => (string) $row->id === $currentSessionId,
                    'ip' => (string) ($row->ip_address ?? 'Unknown IP'),
                    'device' => $this->summarizeUserAgent((string) ($row->user_agent ?? '')),
                    'last_active' => $row->last_activity ? Carbon::createFromTimestamp((int) $row->last_activity)->diffForHumans() : 'Just now',
                ];
            }
        }

        if (empty($activeSessions)) {
            $activeSessions[] = [
                'id' => $currentSessionId,
                'is_current' => true,
                'ip' => (string) ($request->ip() ?? 'Local'),
                'device' => $this->summarizeUserAgent((string) ($request->userAgent() ?? '')),
                'last_active' => 'Active now',
            ];
        }

        return view('settings.account', compact(
            'user',
            'timezones',
            'personalPrefs',
            'recentSecurityEvents',
            'activeSessionCount',
            'activeSessions'
        ));
    }

    private function summarizeUserAgent(string $ua): string
    {
        if ($ua === '') {
            return 'Browser session';
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Edg/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Web Browser',
        };
        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') && ! str_contains($ua, 'iPhone') && ! str_contains($ua, 'iPad') => 'macOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} on {$os}";
    }

    public function updateAvatar(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'avatar.required' => 'Please choose an image file to upload.',
            'avatar.image' => 'The profile photo must be a valid image file.',
            'avatar.mimes' => 'Supported formats: JPG, JPEG, PNG, or WebP.',
            'avatar.max' => 'Profile photo must be 4 MB or smaller.',
        ]);

        $user = auth()->user();
        $oldAvatar = $user->avatar;

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->forceFill(['avatar' => $path])->save();

        if ($oldAvatar && $oldAvatar !== $path && Storage::disk('public')->exists($oldAvatar)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'profile_updated',
            'description' => 'Updated personal profile photo.',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $freshUrl = $user->fresh()->local_avatar_url;

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile photo saved.',
                'avatar_url' => $freshUrl,
                'has_avatar' => $freshUrl !== null,
            ]);
        }

        return back()->with('success', 'Profile photo saved.');
    }

    public function destroyAvatar(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $oldAvatar = $user->avatar;
        $user->forceFill(['avatar' => null])->save();

        if ($oldAvatar && Storage::disk('public')->exists($oldAvatar)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'profile_updated',
            'description' => 'Removed personal profile photo.',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile photo removed.',
                'avatar_url' => null,
                'has_avatar' => false,
            ]);
        }

        return back()->with('success', 'Profile photo removed.');
    }

    public function revokeSession(Request $request, string $sessionId): RedirectResponse
    {
        $user = auth()->user();
        if ($sessionId === $request->session()->getId()) {
            return back()->with('error', 'Cannot revoke your current active session from here.');
        }

        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            $deleted = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', $sessionId)
                ->delete();

            if ($deleted > 0) {
                ActivityLog::create([
                    'user_id' => $user->id,
                    'event' => 'sessions_revoked',
                    'description' => 'Revoked an individual browser session.',
                    'subject_type' => User::class,
                    'subject_id' => $user->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                return back()->with('success', 'Selected device session signed out.');
            }
        }

        return back()->with('error', 'Session not found or already expired.');
    }

    public function exportAccountData(Request $request): JsonResponse
    {
        $user = auth()->user();
        $logs = ActivityLog::where('user_id', $user->id)
            ->latest()
            ->limit(50)
            ->get(['event', 'description', 'ip_address', 'created_at'])
            ->map(static fn ($l): array => [
                'event' => $l->event,
                'description' => $l->description,
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role_title' => $user->role_title,
                'roles' => $user->getRoleNames()->values()->all(),
                'phone' => $user->phone,
                'bio' => $user->bio,
                'timezone' => $user->timezone,
                'status' => $user->status,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'notification_preferences' => $user->notification_preferences ?? [],
            'recent_activity' => $logs,
        ];

        $filename = 'fmportal-account-'.Str::slug($user->name ?: 'user').'-'.now()->format('Y-m-d').'.json';

        return response()
            ->json($payload, 200, [
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $validated = $request->validated();

        $user->update([
            'name' => trim($validated['name']),
            'role_title' => isset($validated['role_title']) ? trim($validated['role_title']) : null,
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'bio' => isset($validated['bio']) ? trim($validated['bio']) : null,
            'timezone' => $validated['timezone'],
        ]);

        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->avatar;
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->forceFill(['avatar' => $path])->save();
            if ($oldAvatar && $oldAvatar !== $path && Storage::disk('public')->exists($oldAvatar)) {
                Storage::disk('public')->delete($oldAvatar);
            }
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'profile_updated',
            'description' => 'Updated personal profile & localization settings.',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $message = 'Your profile details have been updated.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $validated = $request->validated();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'password_changed',
            'description' => 'Account password was changed cleanly.',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $message = 'Password changed securely and session refreshed.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function updatePersonalPreferences(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        $prefs = [
            'notify_approvals' => $request->boolean('notify_approvals'),
            'notify_revisions' => $request->boolean('notify_revisions'),
            'notify_schedule' => $request->boolean('notify_schedule'),
            'notify_security' => $request->boolean('notify_security'),
        ];

        $user->forceFill(['notification_preferences' => $prefs])->save();

        $message = 'Personal alert preferences saved.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'session_password' => ['required', 'string', 'current_password'],
        ], [
            'session_password.current_password' => 'Enter your current password to revoke other sessions.',
        ]);

        $user = auth()->user();

        try {
            Auth::logoutOtherDevices($validated['session_password']);
        } catch (\Throwable $e) {
            report($e);
        }

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'sessions_revoked',
            'description' => 'Signed out all other active browser sessions.',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'All other active browser sessions have been signed out.');
    }

    /**
     * Workspace General, Localization & Security Policies (Super Admin Only).
     */
    public function general(): View
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'General company settings can only be managed by Super Admin.');
        }

        $appName = SystemSetting::get('app_name', 'Fmmedia');
        $companyName = SystemSetting::get('company_name', 'Fmmedia Network India Pvt. Ltd.');
        $companyEmail = SystemSetting::get('company_email', 'desk@fmmedia.in');
        $supportUrl = SystemSetting::get('support_url', '');
        $timezone = SystemSetting::get('app_timezone', 'Asia/Kolkata');
        $dateFormat = SystemSetting::get('date_format', 'd M Y');
        $timeFormat = SystemSetting::get('time_format', 'h:i A');
        $loginMaxAttempts = (int) SystemSetting::get('login_max_attempts', 5);
        $loginLockoutMinutes = (int) SystemSetting::get('login_lockout_minutes', 1);
        $enforceStrongPasswords = (bool) SystemSetting::get('enforce_strong_passwords', true);
        $autoApproveCreatorContent = SystemSetting::isAutoApproveEnabled();
        $requireApprovalForCreators = ! $autoApproveCreatorContent;
        $pendingApprovalsCount = Content::whereIn('status', ['submitted', 'under_review'])->count();
        $brandPrimaryColor = \App\Support\BrandTheme::normalize(SystemSetting::get('brand_primary_color', \App\Support\BrandTheme::DEFAULT_HEX));
        $brandPresets = \App\Support\BrandTheme::presets();
        $adminFontFamily = \App\Support\BrandTheme::normalizeFont(SystemSetting::get('admin_font_family', \App\Support\BrandTheme::DEFAULT_FONT));
        $adminFonts = \App\Support\BrandTheme::fonts();
        $pageTransitionConfig = \App\Support\BrandTheme::pageTransitionConfig('admin');
        $pageTransitionsEnabled = $pageTransitionConfig['enabled'];
        $pageTransitionStyle = $pageTransitionConfig['style'];
        $pageTransitionScope = $pageTransitionConfig['scope'];
        $pageTransitionStyles = \App\Support\BrandTheme::pageTransitionStyles();
        $defaultLandingRoute = (string) SystemSetting::get('default_landing_route', 'dashboard');
        $weekStartsOn = (string) SystemSetting::get('week_starts_on', 'monday');
        $sessionTimeoutMinutes = (int) SystemSetting::get('session_timeout_minutes', 120);
        $defaultScheduleLeadHours = (int) SystemSetting::get('default_schedule_lead_hours', 2);
        $workspaceBannerEnabled = (bool) SystemSetting::get('workspace_banner_enabled', false);
        $workspaceBannerMessage = (string) SystemSetting::get('workspace_banner_message', '');
        $workspaceBannerTone = (string) SystemSetting::get('workspace_banner_tone', 'info');
        $timezones = self::SUPPORTED_TIMEZONES;

        return view('settings.general', compact(
            'appName',
            'companyName',
            'companyEmail',
            'supportUrl',
            'timezone',
            'dateFormat',
            'timeFormat',
            'loginMaxAttempts',
            'loginLockoutMinutes',
            'enforceStrongPasswords',
            'autoApproveCreatorContent',
            'requireApprovalForCreators',
            'pendingApprovalsCount',
            'brandPrimaryColor',
            'brandPresets',
            'adminFontFamily',
            'adminFonts',
            'pageTransitionsEnabled',
            'pageTransitionStyle',
            'pageTransitionScope',
            'pageTransitionStyles',
            'defaultLandingRoute',
            'weekStartsOn',
            'sessionTimeoutMinutes',
            'defaultScheduleLeadHours',
            'workspaceBannerEnabled',
            'workspaceBannerMessage',
            'workspaceBannerTone',
            'timezones'
        ));
    }

    public function updateGeneral(UpdateGeneralSettingsRequest $request, PublishingManager $publishingManager): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $autoApprove = $request->boolean('auto_approve_creator_content');

        SystemSetting::set('app_name', $validated['app_name'], 'general');
        SystemSetting::set('company_name', $validated['company_name'], 'general');
        SystemSetting::set('company_email', $validated['company_email'], 'general');
        SystemSetting::set('support_url', $validated['support_url'] ?? '', 'general');
        SystemSetting::set('app_timezone', $validated['timezone'], 'general');
        SystemSetting::set('date_format', $validated['date_format'], 'general');
        SystemSetting::set('time_format', $validated['time_format'], 'general');
        SystemSetting::set('login_max_attempts', (int) $validated['login_max_attempts'], 'security');
        SystemSetting::set('login_lockout_minutes', (int) $validated['login_lockout_minutes'], 'security');
        SystemSetting::set('enforce_strong_passwords', $request->boolean('enforce_strong_passwords'), 'security');
        SystemSetting::set('auto_approve_creator_content', $autoApprove, 'content');
        SystemSetting::set('require_approval_for_creators', ! $autoApprove, 'content');

        $brandHex = null;
        if (! empty($validated['brand_primary_color'])) {
            $brandHex = \App\Support\BrandTheme::normalize($validated['brand_primary_color']);
            SystemSetting::set('brand_primary_color', $brandHex, 'general');
        }

        $adminFontKey = null;
        if (! empty($validated['admin_font_family'])) {
            $adminFontKey = \App\Support\BrandTheme::normalizeFont($validated['admin_font_family']);
            SystemSetting::set('admin_font_family', $adminFontKey, 'general');
        }

        if ($request->has('page_transitions_enabled') || $request->has('page_transitions_present')) {
            SystemSetting::set('page_transitions_enabled', $request->boolean('page_transitions_enabled') ? '1' : '0', 'general');
        }
        $savedTransitionStyle = null;
        if (! empty($validated['page_transition_style'])) {
            $savedTransitionStyle = \App\Support\BrandTheme::normalizeTransitionStyle($validated['page_transition_style']);
            SystemSetting::set('page_transition_style', $savedTransitionStyle, 'general');
        }
        $savedTransitionScope = null;
        if (! empty($validated['page_transition_scope'])) {
            $savedTransitionScope = \App\Support\BrandTheme::normalizeTransitionScope($validated['page_transition_scope']);
            SystemSetting::set('page_transition_scope', $savedTransitionScope, 'general');
        }

        if ($request->has('default_landing_route') && ! empty($validated['default_landing_route'])) {
            SystemSetting::set('default_landing_route', $validated['default_landing_route'], 'general');
        }
        if ($request->has('week_starts_on') && ! empty($validated['week_starts_on'])) {
            SystemSetting::set('week_starts_on', $validated['week_starts_on'], 'general');
        }
        if ($request->has('session_timeout_minutes') && $validated['session_timeout_minutes'] !== null) {
            SystemSetting::set('session_timeout_minutes', (int) $validated['session_timeout_minutes'], 'security');
        }
        if ($request->has('default_schedule_lead_hours') && $validated['default_schedule_lead_hours'] !== null) {
            SystemSetting::set('default_schedule_lead_hours', (int) $validated['default_schedule_lead_hours'], 'general');
        }
        if ($request->has('workspace_banner_enabled')) {
            SystemSetting::set('workspace_banner_enabled', $request->boolean('workspace_banner_enabled'), 'general');
        }
        if ($request->has('workspace_banner_message')) {
            SystemSetting::set('workspace_banner_message', trim((string) ($validated['workspace_banner_message'] ?? '')), 'general');
        }
        if ($request->has('workspace_banner_tone') && ! empty($validated['workspace_banner_tone'])) {
            SystemSetting::set('workspace_banner_tone', $validated['workspace_banner_tone'], 'general');
        }

        $clearedCount = 0;
        if ($autoApprove && $request->boolean('flush_pending_approvals')) {
            $clearedCount = $publishingManager->approvePendingBatch(auth()->user());
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'settings_updated',
            'description' => 'Updated general company identity, localization, security, and auto-approve policies ('.($autoApprove ? 'Auto-Approve ON' : 'Manual Approval Required').($clearedCount > 0 ? ", approved {$clearedCount} pending post(s)" : '').').',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = 'Workspace settings, security, and auto-approve policies saved.';
        if ($clearedCount > 0) {
            $msg .= " Approved and queued {$clearedCount} pending submission(s) for publishing.";
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'brand_primary_color' => $brandHex ?? \App\Support\BrandTheme::currentHex(),
                'admin_font_family' => $adminFontKey ?? \App\Support\BrandTheme::currentFont(),
                'page_transitions_enabled' => \App\Support\BrandTheme::pageTransitionConfig('admin')['enabled'],
                'page_transition_style' => $savedTransitionStyle ?? \App\Support\BrandTheme::pageTransitionConfig('admin')['style'],
                'page_transition_scope' => $savedTransitionScope ?? \App\Support\BrandTheme::pageTransitionConfig('admin')['scope'],
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * OAuth Credentials (Super Admin Only).
     */
    public function integrations(): View
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'OAuth and API configuration is restricted to Super Admin.');
        }

        $platforms = SocialPlatform::all();
        $creds = [];
        foreach ($platforms as $p) {
            $creds[$p->slug] = SystemSetting::get('oauth_'.$p->slug, []);
        }

        $connectedCountsBySlug = SocialAccount::query()
            ->selectRaw('platform_slug, COUNT(*) as total')
            ->groupBy('platform_slug')
            ->pluck('total', 'platform_slug')
            ->map(static fn ($c) => (int) $c)
            ->all();

        $setupGuides = [
            'instagram' => ['portal' => 'https://developers.facebook.com/apps/', 'scopes' => 'instagram_basic, instagram_content_publish, pages_show_list', 'note' => 'Link an Instagram Business/Creator account to a Facebook Page before authorizing.'],
            'facebook' => ['portal' => 'https://developers.facebook.com/apps/', 'scopes' => 'pages_manage_posts, pages_read_engagement, pages_show_list', 'note' => 'Add the exact callback URI under Facebook Login -> Valid OAuth Redirect URIs.'],
            'youtube' => ['portal' => 'https://console.cloud.google.com/apis/credentials', 'scopes' => 'youtube.upload, youtube.readonly', 'note' => 'Enable YouTube Data API v3 and add the callback URI to your OAuth 2.0 Web Client.'],
            'linkedin' => ['portal' => 'https://www.linkedin.com/developers/apps', 'scopes' => 'openid, profile, w_member_social, w_organization_social', 'note' => 'Verify your Company Page product access under the Products tab for org publishing.'],
            'twitter' => ['portal' => 'https://developer.x.com/en/portal/dashboard', 'scopes' => 'tweet.read, tweet.write, users.read, offline.access', 'note' => 'Enable OAuth 2.0 User Authentication Settings with Read & Write permissions.'],
            'tiktok' => ['portal' => 'https://developers.tiktok.com/apps/', 'scopes' => 'user.info.basic, video.publish, video.upload', 'note' => 'Register the Content Posting API product and confirm callback domain ownership.'],
            'whatsapp' => ['portal' => 'https://developers.facebook.com/apps/', 'scopes' => 'whatsapp_business_management, whatsapp_business_messaging', 'note' => 'Configure your WhatsApp Business Cloud API phone number ID and system user token.'],
            'threads' => ['portal' => 'https://developers.facebook.com/apps/', 'scopes' => 'threads_basic, threads_content_publish', 'note' => 'Add the Threads API use case inside your Meta developer app.'],
        ];

        return view('settings.integrations', compact('platforms', 'creds', 'connectedCountsBySlug', 'setupGuides'));
    }

    public function updateIntegrations(UpdateIntegrationRequest $request, string $platform): JsonResponse|RedirectResponse
    {
        $pModel = SocialPlatform::where('slug', $platform)->first();
        if (! $pModel) {
            abort(404, 'Integration platform not found.');
        }

        $validated = $request->validated();
        $existing = SystemSetting::get('oauth_'.$platform, []);
        if (! is_array($existing)) {
            $existing = [];
        }

        $secret = $existing['client_secret'] ?? null;
        if ($request->boolean('clear_client_secret')) {
            $secret = null;
        } elseif (! empty($validated['client_secret'])) {
            $secret = trim((string) $validated['client_secret']);
        }

        $payload = [
            'client_id' => isset($validated['client_id']) ? trim((string) $validated['client_id']) : null,
            'client_secret' => is_string($secret) ? trim($secret) : $secret,
            'redirect_uri' => ! empty($validated['redirect_uri'])
                ? trim((string) $validated['redirect_uri'])
                : url("/social/oauth/{$platform}/callback"),
            'app_id' => isset($validated['app_id']) ? trim((string) $validated['app_id']) : null,
        ];

        SystemSetting::set('oauth_'.$platform, $payload, 'integrations', isEncrypted: true);

        $pModel->setCredentialsEncrypted($payload);
        $pModel->save();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'integration_credentials_updated',
            'description' => "Updated encrypted OAuth credentials for {$platform} integration.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $message = ucfirst($platform).' API credentials updated securely.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'configured' => ! empty($payload['client_id']) && ! empty($payload['client_secret']),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Cloudflare R2 Object Storage Configuration & Migration (Super Admin Only).
     */
    public function storage(R2StorageManager $r2): View
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Cloud storage settings are restricted to Super Admin.');
        }

        $r2Config = $r2->getConfig();
        $isConfigured = $r2->isConfigured($r2Config);
        $isActive = $r2->isActive();
        $hasSecret = ! empty($r2Config['secret_access_key']);

        $localAssetsCount = MediaAsset::where('disk', 'public')->whereNull('purged_at')->count();
        $localAssetsBytes = (int) MediaAsset::where('disk', 'public')->whereNull('purged_at')->sum('file_size');
        $r2AssetsCount = MediaAsset::where('disk', 'r2')->whereNull('purged_at')->count();
        $r2AssetsBytes = (int) MediaAsset::where('disk', 'r2')->whereNull('purged_at')->sum('file_size');
        $r2Usage = $r2->getRealtimeUsage(queryRemoteBucket: false);

        return view('settings.storage', compact(
            'r2Config',
            'isConfigured',
            'isActive',
            'hasSecret',
            'localAssetsCount',
            'localAssetsBytes',
            'r2AssetsCount',
            'r2AssetsBytes',
            'r2Usage'
        ));
    }

    public function updateStorage(Request $request, R2StorageManager $r2): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Cloud storage settings are restricted to Super Admin.');
        }

        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'account_id' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_-]{4,120}\z/'],
            'access_key_id' => ['nullable', 'string', 'max:255'],
            'secret_access_key' => ['nullable', 'string', 'max:500'],
            'clear_secret_access_key' => ['nullable', 'boolean'],
            'bucket' => ['nullable', 'string', 'max:120'],
            'endpoint' => ['nullable', 'url:https', 'max:500'],
            'public_url' => ['nullable', 'url:https', 'max:500'],
            'path_prefix' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9\/_-]*\z/'],
            'quota_gb' => ['nullable', 'numeric', 'min:0.1', 'max:5000'],
            'block_on_quota_exceeded' => ['nullable', 'boolean'],
            'auto_purge_published_media' => ['nullable', 'boolean'],
            'auto_purge_delay_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
        ], [
            'account_id.regex' => 'Account ID must contain only letters, numbers, dashes, or underscores.',
            'endpoint.url' => 'S3 Endpoint URL must use HTTPS.',
            'public_url.url' => 'Public Bucket / CDN Base URL must use HTTPS.',
            'path_prefix.regex' => 'Path prefix may only contain letters, numbers, dashes, underscores, and slashes.',
        ]);

        try {
            $derivedEndpoint = trim((string) ($validated['endpoint'] ?? ''));
            if ($derivedEndpoint === '' && ! empty($validated['account_id'])) {
                $derivedEndpoint = 'https://'.trim((string) $validated['account_id']).'.r2.cloudflarestorage.com';
            }
            if ($derivedEndpoint !== '') {
                $r2->assertSafeRemoteEndpoint($derivedEndpoint);
            }
            if (! empty($validated['public_url'])) {
                $r2->assertSafeRemoteEndpoint($validated['public_url']);
            }
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => ['endpoint' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['endpoint' => $e->getMessage()])->withInput();
        }

        $enableR2 = $request->boolean('enabled');
        $clearSecret = $request->boolean('clear_secret_access_key');
        $existing = $r2->getConfig();
        $willHaveSecret = ! $clearSecret && (! empty($validated['secret_access_key']) || ! empty($existing['secret_access_key']));
        $willHaveEndpoint = ! empty($validated['endpoint']) || ! empty($validated['account_id']);

        if ($enableR2) {
            $missing = [];
            if (empty($validated['access_key_id'])) {
                $missing['access_key_id'] = 'Access Key ID is required when enabling Cloudflare R2.';
            }
            if (! $willHaveSecret) {
                $missing['secret_access_key'] = 'Secret Access Key is required when enabling Cloudflare R2.';
            }
            if (empty($validated['bucket'])) {
                $missing['bucket'] = 'R2 Bucket Name is required when enabling Cloudflare R2.';
            }
            if (! $willHaveEndpoint) {
                $missing['account_id'] = 'Enter either your Cloudflare Account ID or S3 Endpoint URL.';
            }
            if (empty($validated['public_url'])) {
                $missing['public_url'] = 'Public Bucket URL (r2.dev or custom domain) is required so website visitors and social APIs can load media.';
            }

            if (! empty($missing)) {
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => reset($missing),
                        'errors' => array_map(static fn ($m) => [$m], $missing),
                    ], 422);
                }

                return back()->withErrors($missing)->withInput();
            }
        }

        $payload = [
            'enabled' => $enableR2,
            'account_id' => $validated['account_id'] ?? '',
            'access_key_id' => $validated['access_key_id'] ?? '',
            'secret_access_key' => $validated['secret_access_key'] ?? '',
            'bucket' => $validated['bucket'] ?? '',
            'endpoint' => $validated['endpoint'] ?? '',
            'public_url' => $validated['public_url'] ?? '',
            'path_prefix' => $validated['path_prefix'] ?? '',
        ];

        if ($request->has('quota_gb') && $validated['quota_gb'] !== null) {
            $payload['quota_gb'] = (float) $validated['quota_gb'];
        }
        if ($request->has('block_on_quota_exceeded')) {
            $payload['block_on_quota_exceeded'] = $request->boolean('block_on_quota_exceeded');
        }
        if ($request->has('auto_purge_published_media')) {
            $payload['auto_purge_published_media'] = $request->boolean('auto_purge_published_media');
        }
        if ($request->has('auto_purge_delay_hours') && $validated['auto_purge_delay_hours'] !== null) {
            $payload['auto_purge_delay_hours'] = (int) $validated['auto_purge_delay_hours'];
        }

        $saved = $r2->saveConfig($payload, clearSecret: $clearSecret);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'storage_settings_updated',
            'description' => 'Updated Cloudflare R2 storage settings (Active disk: '.($saved['enabled'] ? 'Cloudflare R2' : 'Local public disk').').',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $message = $saved['enabled']
            ? 'Cloudflare R2 configuration saved and activated for all new media uploads.'
            : 'Cloudflare R2 credentials saved cleanly (Local public disk remains active).';

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'enabled' => (bool) $saved['enabled']]);
        }

        return back()->with('success', $message);
    }

    public function storageUsage(R2StorageManager $r2): JsonResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        return response()->json([
            'success' => true,
            'usage' => $r2->getRealtimeUsage(queryRemoteBucket: true),
        ]);
    }

    public function purgePublishedStorage(Request $request, R2StorageManager $r2): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        $result = $r2->purgePublishedMedia(manualSweep: true, actorId: auth()->id());

        $message = $result['purged_count'] > 0
            ? "Purged {$result['purged_count']} published R2 file(s), reclaiming {$result['freed_formatted']}."
            : 'No eligible published R2 files to purge right now (queued, failed, draft, and website/blog files are preserved).';

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'result' => $result,
                'usage' => $r2->getRealtimeUsage(queryRemoteBucket: false),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function testStorage(Request $request, R2StorageManager $r2): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'account_id' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_-]{4,120}\z/'],
            'access_key_id' => ['nullable', 'string', 'max:255'],
            'secret_access_key' => ['nullable', 'string', 'max:500'],
            'bucket' => ['nullable', 'string', 'max:120'],
            'endpoint' => ['nullable', 'url:https', 'max:500'],
            'public_url' => ['nullable', 'url:https', 'max:500'],
            'path_prefix' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9\/_-]*\z/'],
        ]);

        $overrides = array_filter([
            'account_id' => $validated['account_id'] ?? null,
            'access_key_id' => $validated['access_key_id'] ?? null,
            'secret_access_key' => $validated['secret_access_key'] ?? null,
            'bucket' => $validated['bucket'] ?? null,
            'endpoint' => $validated['endpoint'] ?? null,
            'public_url' => $validated['public_url'] ?? null,
            'path_prefix' => $validated['path_prefix'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $result = $r2->testConnection($overrides);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function migrateStorage(Request $request, R2StorageManager $r2): RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        $deleteLocal = $request->boolean('delete_local_after_transfer');
        $result = $r2->migrateLocalAssetsToR2(deleteLocalAfterTransfer: $deleteLocal, limit: 200);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'storage_migrated_to_r2',
            'description' => $result['message'].($deleteLocal ? ' (Local copies cleaned up)' : ' (Local copies kept)'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Editorial Categories, Hashtag/Caption Templates & Upload Policies (Admin & Super Admin).
     */
    public function content(): View
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Content settings are restricted to Admins.');
        }

        $categories = ContentCategory::withCount('contents')->get();
        $hashtagTemplates = HashtagTemplate::latest()->get();
        $captionTemplates = CaptionTemplate::latest()->get();
        $maxUploadSize = (int) SystemSetting::get('max_upload_size_mb', 100);
        $requireApprovalForCreators = (bool) SystemSetting::get('require_approval_for_creators', true);
        $autoAppendBrandHashtags = (bool) SystemSetting::get('auto_append_brand_hashtags', false);
        $defaultCategoryId = SystemSetting::get('default_category_id');
        $defaultContentType = (string) SystemSetting::get('default_content_type', 'image_post');
        $defaultHashtags = (string) SystemSetting::get('default_hashtags', '');
        $requireAltTextWarning = (bool) SystemSetting::get('require_alt_text_warning', true);
        $maxCarouselSlides = (int) SystemSetting::get('max_carousel_slides', 10);

        return view('settings.content', compact(
            'categories',
            'hashtagTemplates',
            'captionTemplates',
            'maxUploadSize',
            'requireApprovalForCreators',
            'autoAppendBrandHashtags',
            'defaultCategoryId',
            'defaultContentType',
            'defaultHashtags',
            'requireAltTextWarning',
            'maxCarouselSlides'
        ));
    }

    public function updateContentPolicy(UpdateContentPolicyRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        SystemSetting::set('max_upload_size_mb', (int) $validated['max_upload_size_mb'], 'content');
        SystemSetting::set('auto_append_brand_hashtags', $request->boolean('auto_append_brand_hashtags'), 'content');
        SystemSetting::set('default_category_id', $validated['default_category_id'] ?? null, 'content');

        if ($request->has('default_content_type') && ! empty($validated['default_content_type'])) {
            SystemSetting::set('default_content_type', $validated['default_content_type'], 'content');
        }
        if ($request->has('default_hashtags')) {
            SystemSetting::set('default_hashtags', trim((string) ($validated['default_hashtags'] ?? '')), 'content');
        }
        if ($request->has('require_alt_text_warning')) {
            SystemSetting::set('require_alt_text_warning', $request->boolean('require_alt_text_warning'), 'content');
        }
        if ($request->has('max_carousel_slides') && $validated['max_carousel_slides'] !== null) {
            SystemSetting::set('max_carousel_slides', (int) $validated['max_carousel_slides'], 'content');
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'content_policy_updated',
            'description' => 'Updated editorial limits and media upload threshold.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $message = 'Editorial and upload policies updated.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage content categories.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ContentCategory::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']).'-'.uniqid(),
            'color' => strtoupper($validated['color']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return back()->with('success', "Category '{$validated['name']}' created.");
    }

    public function updateCategory(Request $request, ContentCategory $category): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage content categories.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'color' => strtoupper($validated['color']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return back()->with('success', "Category '{$category->name}' updated.");
    }

    public function destroyCategory(ContentCategory $category): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can delete content categories.');
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category '{$name}' deleted.");
    }

    public function storeHashtagTemplate(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage hashtag sets.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'tags' => ['required', 'string', 'max:1000'],
            'group_name' => ['nullable', 'string', 'max:50'],
        ]);

        HashtagTemplate::create([
            'user_id' => auth()->id(),
            'name' => trim($validated['name']),
            'tags' => trim($validated['tags']),
            'group_name' => ! empty($validated['group_name']) ? trim($validated['group_name']) : 'General',
        ]);

        return back()->with('success', "Hashtag template '{$validated['name']}' saved.");
    }

    public function updateHashtagTemplate(Request $request, HashtagTemplate $template): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage hashtag sets.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'tags' => ['required', 'string', 'max:1000'],
            'group_name' => ['nullable', 'string', 'max:50'],
        ]);

        $template->update([
            'name' => trim($validated['name']),
            'tags' => trim($validated['tags']),
            'group_name' => ! empty($validated['group_name']) ? trim($validated['group_name']) : 'General',
        ]);

        return back()->with('success', "Hashtag set '{$template->name}' updated.");
    }

    public function destroyHashtagTemplate(HashtagTemplate $template): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can delete hashtag sets.');
        }

        $template->delete();

        return back()->with('success', 'Hashtag template deleted.');
    }

    public function storeCaptionTemplate(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage caption templates.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'content' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        CaptionTemplate::create([
            'user_id' => auth()->id(),
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'category' => ! empty($validated['category']) ? trim($validated['category']) : 'General',
        ]);

        return back()->with('success', "Caption template '{$validated['title']}' saved.");
    }

    public function updateCaptionTemplate(Request $request, CaptionTemplate $template): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage caption templates.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'content' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        $template->update([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'category' => ! empty($validated['category']) ? trim($validated['category']) : 'General',
        ]);

        return back()->with('success', "Caption template '{$template->title}' updated.");
    }

    public function destroyCaptionTemplate(CaptionTemplate $template): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can delete caption templates.');
        }

        $template->delete();

        return back()->with('success', 'Caption template deleted.');
    }

    /**
     * Workspace Workflow Alert Rules (Admin & Super Admin).
     */
    public function notifications(): View
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Workspace notification rules are restricted to Admins.');
        }

        $notifyOnSubmission = (bool) SystemSetting::get('notify_on_submission', true);
        $notifyOnApproval = (bool) SystemSetting::get('notify_on_approval', true);
        $notifyOnFailure = (bool) SystemSetting::get('notify_on_failure', true);
        $notifyOnTokenExpiry = (bool) SystemSetting::get('notify_on_token_expiry', true);
        $notifyOnSecurityEvents = (bool) SystemSetting::get('notify_on_security_events', true);
        $escalationEmail = (string) SystemSetting::get('escalation_email', '');
        $digestFrequency = (string) SystemSetting::get('digest_frequency', 'instant');
        $quietHoursEnabled = (bool) SystemSetting::get('quiet_hours_enabled', false);
        $quietHoursStart = (string) SystemSetting::get('quiet_hours_start', '22:00');
        $quietHoursEnd = (string) SystemSetting::get('quiet_hours_end', '07:00');
        $alertWebhookUrl = (string) SystemSetting::get('alert_webhook_url', '');
        $alertWebhookLabel = (string) SystemSetting::get('alert_webhook_label', '');

        return view('settings.notifications', compact(
            'notifyOnSubmission',
            'notifyOnApproval',
            'notifyOnFailure',
            'notifyOnTokenExpiry',
            'notifyOnSecurityEvents',
            'escalationEmail',
            'digestFrequency',
            'quietHoursEnabled',
            'quietHoursStart',
            'quietHoursEnd',
            'alertWebhookUrl',
            'alertWebhookLabel'
        ));
    }

    public function updateNotifications(UpdateWorkspaceNotificationsRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        SystemSetting::set('notify_on_submission', $request->boolean('notify_on_submission'), 'notifications');
        SystemSetting::set('notify_on_approval', $request->boolean('notify_on_approval'), 'notifications');
        SystemSetting::set('notify_on_failure', $request->boolean('notify_on_failure'), 'notifications');
        SystemSetting::set('notify_on_token_expiry', $request->boolean('notify_on_token_expiry'), 'notifications');
        SystemSetting::set('notify_on_security_events', $request->boolean('notify_on_security_events'), 'notifications');
        SystemSetting::set('escalation_email', $validated['escalation_email'] ?? '', 'notifications');

        if ($request->has('digest_frequency') && ! empty($validated['digest_frequency'])) {
            SystemSetting::set('digest_frequency', $validated['digest_frequency'], 'notifications');
        }
        if ($request->has('quiet_hours_enabled')) {
            SystemSetting::set('quiet_hours_enabled', $request->boolean('quiet_hours_enabled'), 'notifications');
        }
        if ($request->has('quiet_hours_start') && ! empty($validated['quiet_hours_start'])) {
            SystemSetting::set('quiet_hours_start', $validated['quiet_hours_start'], 'notifications');
        }
        if ($request->has('quiet_hours_end') && ! empty($validated['quiet_hours_end'])) {
            SystemSetting::set('quiet_hours_end', $validated['quiet_hours_end'], 'notifications');
        }
        if ($request->has('alert_webhook_url')) {
            SystemSetting::set('alert_webhook_url', trim((string) ($validated['alert_webhook_url'] ?? '')), 'notifications');
        }
        if ($request->has('alert_webhook_label')) {
            SystemSetting::set('alert_webhook_label', trim((string) ($validated['alert_webhook_label'] ?? '')), 'notifications');
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'notification_rules_updated',
            'description' => 'Updated workspace workflow notification triggers.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $message = 'Workspace alert preferences saved.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function sendTestAlert(Request $request): JsonResponse|RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Workspace notification rules are restricted to Admins.');
        }

        $user = auth()->user();
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\WorkspaceTestAlert',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => 'Test workspace alert delivered',
                'message' => 'Triggered by '.$user->name.' from Workspace Alerts settings at '.now()->format('H:i T').'.',
                'url' => route('settings.notifications'),
                'type' => 'success',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ShellCache::forgetUserUnread((int) $user->id);

        $msg = 'Test alert sent to your notification bell inbox.';
        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * System Health, Queue & Runtime Diagnostics (Super Admin Only).
     */
    public function system(): View
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'System diagnostics restricted to Super Admin.');
        }

        $failedJobsCount = PublishingJob::where('status', 'failed')->count();
        $queuedJobsCount = PublishingJob::where('status', 'queued')->count();
        $scheduledJobsCount = PublishingJob::where('status', 'scheduled')->count();
        $publishedJobsCount = PublishingJob::where('status', 'published')->count();
        $queueFailedTableCount = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $dbDriver = config('database.default');
        $sessionDriver = config('session.driver');
        $queueDriver = config('queue.default');
        $cacheDriver = config('cache.default');
        $mailDriver = config('mail.default');
        $phpVersion = PHP_VERSION;
        $laravelVersion = app()->version();

        $phpExtensions = [
            'curl' => extension_loaded('curl'),
            'openssl' => extension_loaded('openssl'),
            'mbstring' => extension_loaded('mbstring'),
            'pdo' => extension_loaded('pdo'),
            'fileinfo' => extension_loaded('fileinfo'),
            'gd / imagick' => extension_loaded('gd') || extension_loaded('imagick'),
            'zip' => extension_loaded('zip'),
            'intl' => extension_loaded('intl'),
        ];

        $phpLimits = [
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
            'post_max_size' => (string) ini_get('post_max_size'),
            'memory_limit' => (string) ini_get('memory_limit'),
            'max_execution_time' => ((string) ini_get('max_execution_time')).'s',
        ];

        $storageLinkOk = is_link(public_path('storage')) || is_dir(public_path('storage'));
        $ffmpegAvailable = app(MediaProcessor::class)->hasFfmpeg();
        $disabledFunctions = array_map(
            static fn (string $fn): string => strtolower(trim($fn)),
            explode(',', (string) ini_get('disable_functions'))
        );
        $diskFreeBytes = (\function_exists('disk_free_space') && ! in_array('disk_free_space', $disabledFunctions, true))
            ? @\disk_free_space(storage_path())
            : false;
        $diskTotalBytes = (\function_exists('disk_total_space') && ! in_array('disk_total_space', $disabledFunctions, true))
            ? @\disk_total_space(storage_path())
            : false;
        $diskFreeGb = is_numeric($diskFreeBytes) ? round($diskFreeBytes / 1073741824, 1) : null;
        $diskTotalGb = is_numeric($diskTotalBytes) ? round($diskTotalBytes / 1073741824, 1) : null;

        $dbStats = [
            'users' => User::count(),
            'contents' => Content::count(),
            'media_assets' => MediaAsset::count(),
            'social_accounts' => SocialAccount::count(),
            'sessions' => Schema::hasTable(config('session.table', 'sessions')) ? DB::table(config('session.table', 'sessions'))->count() : 0,
            'queue_failed' => $queueFailedTableCount,
        ];

        $recentSystemLogs = ActivityLog::with('user:id,name')->latest()->limit(8)->get();

        $diagnosticsReport = [
            'generated_at' => now()->toIso8601String(),
            'env' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'php' => $phpVersion,
            'laravel' => $laravelVersion,
            'drivers' => [
                'database' => $dbDriver,
                'cache' => $cacheDriver,
                'session' => $sessionDriver,
                'queue' => $queueDriver,
                'mail' => $mailDriver,
            ],
            'limits' => $phpLimits,
            'extensions' => $phpExtensions,
            'storage_symlink' => $storageLinkOk,
            'ffmpeg' => $ffmpegAvailable,
            'disk_free_gb' => $diskFreeGb,
            'disk_total_gb' => $diskTotalGb,
            'records' => $dbStats,
        ];

        return view('settings.system', compact(
            'failedJobsCount',
            'queuedJobsCount',
            'scheduledJobsCount',
            'publishedJobsCount',
            'queueFailedTableCount',
            'dbDriver',
            'sessionDriver',
            'queueDriver',
            'cacheDriver',
            'mailDriver',
            'phpVersion',
            'laravelVersion',
            'phpExtensions',
            'phpLimits',
            'storageLinkOk',
            'ffmpegAvailable',
            'diskFreeGb',
            'diskTotalGb',
            'dbStats',
            'recentSystemLogs',
            'diagnosticsReport'
        ));
    }

    public function warmCache(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        Artisan::call('view:cache');

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'cache_warmed',
            'description' => 'Pre-compiled Blade view templates from System Diagnostics.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Blade templates pre-compiled for faster page loads.');
    }

    public function clearCache(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        Artisan::call('optimize:clear');

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'cache_cleared',
            'description' => 'Cleared application framework, config, view, and route caches.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Application cache and route optimizations cleared successfully.');
    }

    public function retryFailedJobs(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        $failedJobs = PublishingJob::with('content')
            ->where('status', 'failed')
            ->get();

        $count = 0;
        foreach ($failedJobs as $job) {
            if (! $job->content || ! $job->socialAccount) {
                $job->update([
                    'status' => 'cancelled',
                    'locked_at' => null,
                    'error_message' => 'Parent content or social account no longer exists.',
                ]);

                continue;
            }

            $job->update([
                'status' => 'queued',
                'attempts' => 0,
                'locked_at' => null,
                'error_message' => null,
            ]);

            if ($job->content->status === 'failed') {
                $job->content->update(['status' => 'publishing']);
            }

            PublishContentToSocialJob::dispatch($job->id);
            $count++;
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'failed_jobs_requeued',
            'description' => "Re-queued {$count} failed publishing job(s) from System Diagnostics.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "{$count} failed publishing job(s) returned to the active queue.");
    }
}
