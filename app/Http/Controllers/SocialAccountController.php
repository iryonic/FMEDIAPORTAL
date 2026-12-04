<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Services\Social\SocialAccountManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SocialAccountController extends Controller
{
    protected SocialAccountManager $accountManager;

    public function __construct(SocialAccountManager $accountManager)
    {
        $this->accountManager = $accountManager;
    }

    public function index(): View
    {
        Gate::authorize('viewAny', SocialAccount::class);

        $accounts = SocialAccount::with(['platform', 'connectedByUser'])->get();
        $availablePlatforms = $this->accountManager->getAvailablePlatforms();

        return view('social.accounts', compact('accounts', 'availablePlatforms'));
    }

    public function integrations(): View
    {
        // Only Super Admin can access OAuth credentials configuration
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Global OAuth integration credentials can only be configured by Super Admin.');
        }

        $platforms = $this->accountManager->getAvailablePlatforms();

        return view('social.integrations', compact('platforms'));
    }

    public function connect(Request $request, string $platform): RedirectResponse
    {
        Gate::authorize('connect', SocialAccount::class);

        try {
            $service = $this->accountManager->getPlatform($platform);
            $canonicalSlug = $service->getPlatformSlug();

            if (!$service->isConfigured()) {
                return redirect()->route('social.integrations')->with('error', "{$service->getPlatformName()} integration is not configured. Please enter your API Client ID and Secret first.");
            }

            $state = Str::random(40);
            session()->put("oauth_state_{$canonicalSlug}", $state);

            $authUrl = $service->getOAuthRedirectUrl($state);

            return redirect()->away($authUrl);
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not initiate connection: ' . $e->getMessage());
        }
    }

    public function callback(Request $request, string $platform): RedirectResponse
    {
        Gate::authorize('connect', SocialAccount::class);

        try {
            $service = $this->accountManager->getPlatform($platform);
            $canonicalSlug = $service->getPlatformSlug();
        } catch (\Throwable $e) {
            return redirect()->route('social.accounts')->with('error', 'Unsupported social platform requested.');
        }

        $code = $request->input('code');
        $state = $request->input('state');
        $savedState = session()->pull("oauth_state_{$canonicalSlug}");

        if (!$savedState || !$state || !hash_equals((string) $savedState, (string) $state)) {
            return redirect()->route('social.accounts')->with('error', 'OAuth state verification failed or expired. Please try connecting again.');
        }

        if (!$code) {
            $err = $request->input('error_description') ?? $request->input('error') ?? 'Authorisation was cancelled or denied.';
            return redirect()->route('social.accounts')->with('error', "OAuth connection cancelled: {$err}");
        }

        try {
            $accountData = $service->handleOAuthCallback($code);

            $platformModel = SocialPlatform::firstOrCreate(
                ['slug' => $canonicalSlug],
                ['name' => $service->getPlatformName(), 'is_active' => true]
            );

            $account = SocialAccount::updateOrCreate(
                [
                    'platform_slug' => $canonicalSlug,
                    'account_id' => $accountData['account_id'],
                ],
                [
                    'platform_id' => $platformModel->id,
                    'account_name' => Str::limit(trim((string) ($accountData['account_name'] ?? $service->getPlatformName())), 255, ''),
                    'account_username' => filled($accountData['account_username'] ?? null)
                        ? Str::limit(trim((string) $accountData['account_username']), 255, '')
                        : null,
                    'account_avatar' => filled($accountData['account_avatar'] ?? null)
                        ? trim((string) $accountData['account_avatar'])
                        : null,
                    'token_expires_at' => !empty($accountData['expires_in']) ? now()->addSeconds($accountData['expires_in']) : null,
                    'connection_status' => 'connected',
                    'capabilities' => $accountData['capabilities'] ?? [],
                    'metrics' => $accountData['metrics'] ?? null,
                    'error_message' => null,
                    'connected_by' => auth()->id(),
                    'last_synced_at' => now(),
                ]
            );

            if (!empty($accountData['access_token'])) {
                $account->setAccessTokenEncrypted($accountData['access_token']);
            }
            if (!empty($accountData['refresh_token'])) {
                $account->setRefreshTokenEncrypted($accountData['refresh_token']);
            }
            $account->save();

            // Retire seeded placeholder accounts on the same platform and migrate their pending/failed jobs to the live account
            $placeholderAccounts = SocialAccount::where('platform_slug', $canonicalSlug)
                ->where('id', '!=', $account->id)
                ->get()
                ->filter(fn (SocialAccount $other) => $other->isDemoPlaceholder());

            foreach ($placeholderAccounts as $placeholder) {
                PublishingJob::where('social_account_id', $placeholder->id)
                    ->whereIn('status', ['queued', 'scheduled', 'failed'])
                    ->update([
                        'social_account_id' => $account->id,
                        'status' => \Illuminate\Support\Facades\DB::raw("CASE WHEN status = 'scheduled' THEN 'scheduled' ELSE 'queued' END"),
                        'attempts' => 0,
                        'error_message' => null,
                        'locked_at' => null,
                    ]);

                $placeholder->update([
                    'connection_status' => 'disconnected',
                    'access_token' => null,
                    'refresh_token' => null,
                    'error_message' => null,
                ]);
            }

            ActivityLog::create([
                'user_id' => auth()->id(),
                'event' => 'social_account_connected',
                'description' => "Connected {$service->getPlatformName()} account '{$account->account_name}' (@{$account->account_username}).",
                'subject_type' => SocialAccount::class,
                'subject_id' => $account->id,
            ]);

            return redirect()->route('social.accounts')->with('success', "{$service->getPlatformName()} account successfully connected!");
        } catch (\Throwable $e) {
            return redirect()->route('social.accounts')->with('error', 'OAuth Connection Failed: ' . $e->getMessage());
        }
    }

    public function disconnect(SocialAccount $account): RedirectResponse
    {
        Gate::authorize('disconnect', $account);

        $name = $account->account_name;
        $platform = $account->platform_slug;

        $account->connection_status = 'disconnected';
        $account->access_token = null;
        $account->refresh_token = null;
        $account->save();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'social_account_disconnected',
            'description' => "Disconnected {$platform} account '{$name}'.",
            'subject_type' => SocialAccount::class,
            'subject_id' => $account->id,
        ]);

        return back()->with('success', "Account '{$name}' has been disconnected.");
    }

    public function reauthorize(SocialAccount $account): RedirectResponse
    {
        Gate::authorize('reauthorize', $account);
        return $this->connect(request(), $account->platform_slug);
    }
}

