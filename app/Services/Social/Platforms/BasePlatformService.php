<?php

namespace App\Services\Social\Platforms;

use App\Models\MediaAsset;
use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Services\Social\Contracts\SocialPlatformInterface;
use App\Services\Social\R2StorageManager;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class BasePlatformService implements SocialPlatformInterface
{
    protected ?SocialPlatform $platformModel = null;

    protected bool $platformLoaded = false;

    protected function getPlatformModel(): ?SocialPlatform
    {
        if (! $this->platformLoaded) {
            $this->platformLoaded = true;
            $this->platformModel = SocialPlatform::where('slug', $this->getPlatformSlug())->first();
        }

        return $this->platformModel;
    }

    protected function httpClient(int $timeout = 15): PendingRequest
    {
        return Http::timeout($timeout)->connectTimeout(5);
    }

    public function getCredentials(): array
    {
        // First check database encrypted settings (only when complete with secret)
        $dbCreds = SystemSetting::get('oauth_'.$this->getPlatformSlug(), []);
        if (is_array($dbCreds) && ! empty($dbCreds['client_id']) && ! empty($dbCreds['client_secret'])) {
            return $this->trimCredentials($dbCreds);
        }

        // Then check platform model credentials
        $platformModel = $this->getPlatformModel();
        if ($platformModel && ! empty($platformModel->decrypted_credentials)) {
            $mCreds = $platformModel->decrypted_credentials;
            if (! empty($mCreds['client_id']) && ! empty($mCreds['client_secret'])) {
                return $this->trimCredentials($mCreds);
            }
        }

        // Finally fallback to config/services.php or env
        return $this->trimCredentials([
            'client_id' => config("services.{$this->getPlatformSlug()}.client_id") ?? env(strtoupper($this->getPlatformSlug()).'_CLIENT_ID'),
            'client_secret' => config("services.{$this->getPlatformSlug()}.client_secret") ?? env(strtoupper($this->getPlatformSlug()).'_CLIENT_SECRET'),
            'redirect_uri' => config("services.{$this->getPlatformSlug()}.redirect_uri") ?? url("/social/oauth/{$this->getPlatformSlug()}/callback"),
        ]);
    }

    private function trimCredentials(array $creds): array
    {
        foreach (['client_id', 'client_secret', 'redirect_uri', 'app_id'] as $key) {
            if (isset($creds[$key]) && is_string($creds[$key])) {
                $creds[$key] = trim($creds[$key]);
            }
        }

        return $creds;
    }

    public function isConfigured(): bool
    {
        $creds = $this->getCredentials();

        return ! empty($creds['client_id']) && ! empty($creds['client_secret']);
    }

    public function getRedirectUri(): string
    {
        $creds = $this->getCredentials();

        return $creds['redirect_uri'] ?? url("/social/oauth/{$this->getPlatformSlug()}/callback");
    }

    /**
     * Safely read an attached MediaAsset binary from its active storage disk (public or R2).
     *
     * @return array{binary: string, size: int, mime: string}|null
     */
    protected function readMediaBinary(MediaAsset $asset): ?array
    {
        $diskName = $asset->disk ?: 'public';
        if ($diskName === 'r2') {
            app(R2StorageManager::class)->applyRuntimeConfig();
        }

        $disk = Storage::disk($diskName);
        if (! $asset->path || ! $disk->exists($asset->path)) {
            return null;
        }

        $binary = (string) $disk->get($asset->path);
        $size = (int) ($disk->size($asset->path) ?: strlen($binary) ?: $asset->file_size);

        return [
            'binary' => $binary,
            'size' => $size,
            'mime' => (string) ($asset->mime_type ?: ($asset->is_video ? 'video/mp4' : 'image/jpeg')),
        ];
    }
}
