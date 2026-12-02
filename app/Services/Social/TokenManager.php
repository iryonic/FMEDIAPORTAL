<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Log;

class TokenManager
{
    protected SocialAccountManager $accountManager;

    public function __construct(SocialAccountManager $accountManager)
    {
        $this->accountManager = $accountManager;
    }

    /**
     * Check and refresh tokens expiring within the next 7 days
     */
    public function refreshExpiringTokens(): array
    {
        $expiringAccounts = SocialAccount::whereIn('connection_status', ['connected', 'expiring'])
            ->whereNotNull('token_expires_at')
            ->where('token_expires_at', '<=', now()->addDays(7))
            ->get();

        $refreshed = 0;
        $failed = 0;

        foreach ($expiringAccounts as $account) {
            try {
                $service = $this->accountManager->getPlatform($account->platform_slug);
                if ($service->refreshToken($account)) {
                    $refreshed++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                Log::warning("Token refresh error for account {$account->id}: {$e->getMessage()}");
                $failed++;
            }
        }

        return [
            'total_checked' => $expiringAccounts->count(),
            'refreshed' => $refreshed,
            'failed' => $failed,
        ];
    }
}

