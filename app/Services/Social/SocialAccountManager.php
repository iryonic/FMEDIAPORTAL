<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Services\Social\Contracts\SocialPlatformInterface;
use App\Services\Social\Platforms\FacebookService;
use App\Services\Social\Platforms\InstagramService;
use App\Services\Social\Platforms\LinkedInService;
use App\Services\Social\Platforms\ThreadsService;
use App\Services\Social\Platforms\TikTokService;
use App\Services\Social\Platforms\WhatsAppService;
use App\Services\Social\Platforms\XService;
use App\Services\Social\Platforms\YouTubeService;
use InvalidArgumentException;

class SocialAccountManager
{
    protected array $platforms = [];

    public function __construct()
    {
        $this->platforms = [
            'instagram' => InstagramService::class,
            'facebook' => FacebookService::class,
            'linkedin' => LinkedInService::class,
            'youtube' => YouTubeService::class,
            'tiktok' => TikTokService::class,
            'twitter' => XService::class,
            'threads' => ThreadsService::class,
            'whatsapp' => WhatsAppService::class,
        ];
    }

    public function getPlatform(string $slug): SocialPlatformInterface
    {
        $slug = strtolower($slug);
        if ($slug === 'x') {
            $slug = 'twitter';
        }

        if (!isset($this->platforms[$slug])) {
            throw new InvalidArgumentException("Unsupported platform: {$slug}");
        }

        return app($this->platforms[$slug]);
    }

    public function getAvailablePlatforms(): array
    {
        $dbPlatforms = SocialPlatform::all()->keyBy('slug');
        $accountsBySlug = SocialAccount::all()->groupBy('platform_slug');
        $result = [];

        foreach ($this->platforms as $slug => $class) {
            $service = app($class);
            $dbPlatform = $dbPlatforms->get($slug);
            $platformAccounts = $accountsBySlug->get($slug, collect());

            $result[$slug] = [
                'slug' => $slug,
                'name' => $service->getPlatformName(),
                'icon' => $dbPlatform->icon ?? $slug,
                'description' => $dbPlatform->description ?? '',
                'is_active' => $dbPlatform ? (bool)$dbPlatform->is_active : true,
                'is_configured' => $service->isConfigured(),
                'scopes' => $dbPlatform->scopes ?? [],
                'setup_guide' => $dbPlatform->setup_guide ?? '',
                'accounts_count' => $platformAccounts->count(),
                'connected_accounts' => $platformAccounts,
            ];
        }

        return $result;
    }

    public function checkAccountHealth(SocialAccount $account): array
    {
        $status = 'healthy';
        $issues = [];

        if (!$account->access_token) {
            $status = 'error';
            $issues[] = 'No access token available.';
        } elseif ($account->token_expires_at && $account->token_expires_at->isPast()) {
            $status = 'expired';
            $issues[] = 'Access token expired on ' . $account->token_expires_at->toFormattedDateString();
        } elseif ($account->token_expires_at && $account->token_expires_at->diffInDays(now()) < 5) {
            $status = 'expiring_soon';
            $issues[] = 'Access token expires in ' . $account->token_expires_at->diffInDays(now()) . ' days.';
        }

        if ($account->connection_status === 'error' || $account->connection_status === 'reauth_required') {
            $status = $account->connection_status;
            if ($account->error_message) {
                $issues[] = $account->error_message;
            }
        }

        return [
            'status' => $status,
            'is_healthy' => $status === 'healthy',
            'issues' => $issues,
        ];
    }
}

