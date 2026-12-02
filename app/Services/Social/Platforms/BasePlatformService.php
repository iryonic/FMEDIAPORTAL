<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Services\Social\Contracts\SocialPlatformInterface;

abstract class BasePlatformService implements SocialPlatformInterface
{
    protected ?SocialPlatform $platformModel = null;

    public function __construct()
    {
        $this->platformModel = SocialPlatform::where('slug', $this->getPlatformSlug())->first();
    }

    public function getCredentials(): array
    {
        // First check database encrypted settings
        $dbCreds = SystemSetting::get('oauth_' . $this->getPlatformSlug(), []);
        if (!empty($dbCreds) && !empty($dbCreds['client_id'])) {
            return $dbCreds;
        }

        // Then check platform model credentials
        if ($this->platformModel && !empty($this->platformModel->decrypted_credentials)) {
            return $this->platformModel->decrypted_credentials;
        }

        // Finally fallback to config/services.php or env
        return [
            'client_id' => config("services.{$this->getPlatformSlug()}.client_id") ?? env(strtoupper($this->getPlatformSlug()) . '_CLIENT_ID'),
            'client_secret' => config("services.{$this->getPlatformSlug()}.client_secret") ?? env(strtoupper($this->getPlatformSlug()) . '_CLIENT_SECRET'),
            'redirect_uri' => config("services.{$this->getPlatformSlug()}.redirect_uri") ?? url("/social/oauth/{$this->getPlatformSlug()}/callback"),
        ];
    }

    public function isConfigured(): bool
    {
        $creds = $this->getCredentials();
        return !empty($creds['client_id']) && !empty($creds['client_secret']);
    }

    public function getRedirectUri(): string
    {
        $creds = $this->getCredentials();
        return $creds['redirect_uri'] ?? url("/social/oauth/{$this->getPlatformSlug()}/callback");
    }
}

