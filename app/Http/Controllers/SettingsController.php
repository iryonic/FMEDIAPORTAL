<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdateContentPolicyRequest;
use App\Http\Requests\Settings\UpdateGeneralSettingsRequest;
use App\Http\Requests\Settings\UpdateIntegrationRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Http\Requests\Settings\UpdateWorkspaceNotificationsRequest;
use App\Models\ActivityLog;
use App\Models\CaptionTemplate;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\HashtagTemplate;
use App\Models\MediaAsset;
use App\Models\PublishingJob;
use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\PublishingManager;
use App\Services\Social\R2StorageManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        if (config('session.driver') === 'database') {
            $activeSessionCount = max(1, DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->count());
        }

        return view('settings.account', compact(
            'user',
            'timezones',
            'personalPrefs',
            'recentSecurityEvents',
            'activeSessionCount'
        ));
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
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

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'profile_updated',
            'description' => "Updated personal profile & localization settings.",
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Your profile details have been updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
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
            'description' => "Account password was changed cleanly.",
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Password changed securely and session refreshed.');
    }

    public function updatePersonalPreferences(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $prefs = [
            'notify_approvals' => $request->boolean('notify_approvals'),
            'notify_revisions' => $request->boolean('notify_revisions'),
            'notify_schedule' => $request->boolean('notify_schedule'),
            'notify_security' => $request->boolean('notify_security'),
        ];

        $user->forceFill(['notification_preferences' => $prefs])->save();

        return back()->with('success', 'Personal alert preferences saved.');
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
        if (!auth()->user()->hasRole('Super Admin')) {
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
        $requireApprovalForCreators = !$autoApproveCreatorContent;
        $pendingApprovalsCount = Content::whereIn('status', ['submitted', 'under_review'])->count();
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
            'timezones'
        ));
    }

    public function updateGeneral(UpdateGeneralSettingsRequest $request, PublishingManager $publishingManager): RedirectResponse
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
        SystemSetting::set('require_approval_for_creators', !$autoApprove, 'content');

        $clearedCount = 0;
        if ($autoApprove && $request->boolean('flush_pending_approvals')) {
            $clearedCount = $publishingManager->approvePendingBatch(auth()->user());
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'settings_updated',
            'description' => 'Updated general company identity, localization, security, and auto-approve policies (' . ($autoApprove ? 'Auto-Approve ON' : 'Manual Approval Required') . ($clearedCount > 0 ? ", approved {$clearedCount} pending post(s)" : '') . ').',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = 'Workspace settings, security, and auto-approve policies saved.';
        if ($clearedCount > 0) {
            $msg .= " Approved and queued {$clearedCount} pending submission(s) for publishing.";
        }

        return back()->with('success', $msg);
    }

    /**
     * OAuth Credentials (Super Admin Only).
     */
    public function integrations(): View
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'OAuth and API configuration is restricted to Super Admin.');
        }

        $platforms = SocialPlatform::all();
        $creds = [];
        foreach ($platforms as $p) {
            $creds[$p->slug] = SystemSetting::get('oauth_' . $p->slug, []);
        }

        return view('settings.integrations', compact('platforms', 'creds'));
    }

    public function updateIntegrations(UpdateIntegrationRequest $request, string $platform): RedirectResponse
    {
        $pModel = SocialPlatform::where('slug', $platform)->first();
        if (!$pModel) {
            abort(404, 'Integration platform not found.');
        }

        $validated = $request->validated();
        $existing = SystemSetting::get('oauth_' . $platform, []);
        if (!is_array($existing)) {
            $existing = [];
        }

        $secret = $existing['client_secret'] ?? null;
        if ($request->boolean('clear_client_secret')) {
            $secret = null;
        } elseif (!empty($validated['client_secret'])) {
            $secret = trim((string) $validated['client_secret']);
        }

        $payload = [
            'client_id' => isset($validated['client_id']) ? trim((string) $validated['client_id']) : null,
            'client_secret' => is_string($secret) ? trim($secret) : $secret,
            'redirect_uri' => !empty($validated['redirect_uri'])
                ? trim((string) $validated['redirect_uri'])
                : url("/social/oauth/{$platform}/callback"),
            'app_id' => isset($validated['app_id']) ? trim((string) $validated['app_id']) : null,
        ];

        SystemSetting::set('oauth_' . $platform, $payload, 'integrations', isEncrypted: true);

        $pModel->setCredentialsEncrypted($payload);
        $pModel->save();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'integration_credentials_updated',
            'description' => "Updated encrypted OAuth credentials for {$platform} integration.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', ucfirst($platform) . ' API credentials updated securely.');
    }

    /**
     * Cloudflare R2 Object Storage Configuration & Migration (Super Admin Only).
     */
    public function storage(R2StorageManager $r2): View
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Cloud storage settings are restricted to Super Admin.');
        }

        $r2Config = $r2->getConfig();
        $isConfigured = $r2->isConfigured($r2Config);
        $isActive = $r2->isActive();
        $hasSecret = !empty($r2Config['secret_access_key']);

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

    public function updateStorage(Request $request, R2StorageManager $r2): RedirectResponse
    {
        if (!auth()->user()->hasRole('Super Admin')) {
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
            if ($derivedEndpoint === '' && !empty($validated['account_id'])) {
                $derivedEndpoint = 'https://' . trim((string) $validated['account_id']) . '.r2.cloudflarestorage.com';
            }
            if ($derivedEndpoint !== '') {
                $r2->assertSafeRemoteEndpoint($derivedEndpoint);
            }
            if (!empty($validated['public_url'])) {
                $r2->assertSafeRemoteEndpoint($validated['public_url']);
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['endpoint' => $e->getMessage()])->withInput();
        }

        $enableR2 = $request->boolean('enabled');
        $clearSecret = $request->boolean('clear_secret_access_key');
        $existing = $r2->getConfig();
        $willHaveSecret = !$clearSecret && (!empty($validated['secret_access_key']) || !empty($existing['secret_access_key']));
        $willHaveEndpoint = !empty($validated['endpoint']) || !empty($validated['account_id']);

        if ($enableR2) {
            $missing = [];
            if (empty($validated['access_key_id'])) {
                $missing['access_key_id'] = 'Access Key ID is required when enabling Cloudflare R2.';
            }
            if (!$willHaveSecret) {
                $missing['secret_access_key'] = 'Secret Access Key is required when enabling Cloudflare R2.';
            }
            if (empty($validated['bucket'])) {
                $missing['bucket'] = 'R2 Bucket Name is required when enabling Cloudflare R2.';
            }
            if (!$willHaveEndpoint) {
                $missing['account_id'] = 'Enter either your Cloudflare Account ID or S3 Endpoint URL.';
            }
            if (empty($validated['public_url'])) {
                $missing['public_url'] = 'Public Bucket URL (r2.dev or custom domain) is required so website visitors and social APIs can load media.';
            }

            if (!empty($missing)) {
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
            'description' => 'Updated Cloudflare R2 storage settings (Active disk: ' . ($saved['enabled'] ? 'Cloudflare R2' : 'Local public disk') . ').',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', $saved['enabled']
            ? 'Cloudflare R2 configuration saved and activated for all new media uploads.'
            : 'Cloudflare R2 credentials saved cleanly (Local public disk remains active).');
    }

    public function storageUsage(R2StorageManager $r2): JsonResponse
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        return response()->json([
            'success' => true,
            'usage' => $r2->getRealtimeUsage(queryRemoteBucket: true),
        ]);
    }

    public function purgePublishedStorage(Request $request, R2StorageManager $r2): JsonResponse|RedirectResponse
    {
        if (!auth()->user()->hasRole('Super Admin')) {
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
        if (!auth()->user()->hasRole('Super Admin')) {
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
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        $deleteLocal = $request->boolean('delete_local_after_transfer');
        $result = $r2->migrateLocalAssetsToR2(deleteLocalAfterTransfer: $deleteLocal, limit: 200);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'storage_migrated_to_r2',
            'description' => $result['message'] . ($deleteLocal ? ' (Local copies cleaned up)' : ' (Local copies kept)'),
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
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Content settings are restricted to Admins.');
        }

        $categories = ContentCategory::withCount('contents')->get();
        $hashtagTemplates = HashtagTemplate::latest()->get();
        $captionTemplates = CaptionTemplate::latest()->get();
        $maxUploadSize = (int) SystemSetting::get('max_upload_size_mb', 100);
        $requireApprovalForCreators = (bool) SystemSetting::get('require_approval_for_creators', true);
        $autoAppendBrandHashtags = (bool) SystemSetting::get('auto_append_brand_hashtags', false);
        $defaultCategoryId = SystemSetting::get('default_category_id');

        return view('settings.content', compact(
            'categories',
            'hashtagTemplates',
            'captionTemplates',
            'maxUploadSize',
            'requireApprovalForCreators',
            'autoAppendBrandHashtags',
            'defaultCategoryId'
        ));
    }

    public function updateContentPolicy(UpdateContentPolicyRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        SystemSetting::set('max_upload_size_mb', (int) $validated['max_upload_size_mb'], 'content');
        SystemSetting::set('auto_append_brand_hashtags', $request->boolean('auto_append_brand_hashtags'), 'content');
        SystemSetting::set('default_category_id', $validated['default_category_id'] ?? null, 'content');

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'content_policy_updated',
            'description' => 'Updated editorial limits and media upload threshold.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Editorial and upload policies updated.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can manage content categories.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ContentCategory::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']) . '-' . uniqid(),
            'color' => strtoupper($validated['color']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return back()->with('success', "Category '{$validated['name']}' created.");
    }

    public function destroyCategory(ContentCategory $category): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can delete content categories.');
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category '{$name}' deleted.");
    }

    public function storeHashtagTemplate(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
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
            'group_name' => !empty($validated['group_name']) ? trim($validated['group_name']) : 'General',
        ]);

        return back()->with('success', "Hashtag template '{$validated['name']}' saved.");
    }

    public function destroyHashtagTemplate(HashtagTemplate $template): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only Admins can delete hashtag sets.');
        }

        $template->delete();

        return back()->with('success', 'Hashtag template deleted.');
    }

    public function storeCaptionTemplate(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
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
            'category' => !empty($validated['category']) ? trim($validated['category']) : 'General',
        ]);

        return back()->with('success', "Caption template '{$validated['title']}' saved.");
    }

    public function destroyCaptionTemplate(CaptionTemplate $template): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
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
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Workspace notification rules are restricted to Admins.');
        }

        $notifyOnSubmission = (bool) SystemSetting::get('notify_on_submission', true);
        $notifyOnApproval = (bool) SystemSetting::get('notify_on_approval', true);
        $notifyOnFailure = (bool) SystemSetting::get('notify_on_failure', true);
        $notifyOnTokenExpiry = (bool) SystemSetting::get('notify_on_token_expiry', true);
        $notifyOnSecurityEvents = (bool) SystemSetting::get('notify_on_security_events', true);
        $escalationEmail = (string) SystemSetting::get('escalation_email', '');

        return view('settings.notifications', compact(
            'notifyOnSubmission',
            'notifyOnApproval',
            'notifyOnFailure',
            'notifyOnTokenExpiry',
            'notifyOnSecurityEvents',
            'escalationEmail'
        ));
    }

    public function updateNotifications(UpdateWorkspaceNotificationsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        SystemSetting::set('notify_on_submission', $request->boolean('notify_on_submission'), 'notifications');
        SystemSetting::set('notify_on_approval', $request->boolean('notify_on_approval'), 'notifications');
        SystemSetting::set('notify_on_failure', $request->boolean('notify_on_failure'), 'notifications');
        SystemSetting::set('notify_on_token_expiry', $request->boolean('notify_on_token_expiry'), 'notifications');
        SystemSetting::set('notify_on_security_events', $request->boolean('notify_on_security_events'), 'notifications');
        SystemSetting::set('escalation_email', $validated['escalation_email'] ?? '', 'notifications');

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'notification_rules_updated',
            'description' => 'Updated workspace workflow notification triggers.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Workspace alert preferences saved.');
    }

    /**
     * System Health, Queue & Runtime Diagnostics (Super Admin Only).
     */
    public function system(): View
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'System diagnostics restricted to Super Admin.');
        }

        $failedJobsCount = PublishingJob::where('status', 'failed')->count();
        $queuedJobsCount = PublishingJob::where('status', 'queued')->count();
        $scheduledJobsCount = PublishingJob::where('status', 'scheduled')->count();
        $publishedJobsCount = PublishingJob::where('status', 'published')->count();
        $dbDriver = config('database.default');
        $sessionDriver = config('session.driver');
        $queueDriver = config('queue.default');
        $phpVersion = PHP_VERSION;
        $laravelVersion = app()->version();

        return view('settings.system', compact(
            'failedJobsCount',
            'queuedJobsCount',
            'scheduledJobsCount',
            'publishedJobsCount',
            'dbDriver',
            'sessionDriver',
            'queueDriver',
            'phpVersion',
            'laravelVersion'
        ));
    }

    public function clearCache(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasRole('Super Admin')) {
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
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized.');
        }

        $failedJobs = PublishingJob::with('content')
            ->where('status', 'failed')
            ->get();

        $count = 0;
        foreach ($failedJobs as $job) {
            if (!$job->content || !$job->socialAccount) {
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

            \App\Jobs\PublishContentToSocialJob::dispatch($job->id);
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
