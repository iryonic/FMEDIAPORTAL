<?php

namespace App\Services\Social;

use App\Models\ActivityLog;
use App\Models\BlogPost;
use App\Models\Content;
use App\Models\ContentPlatformVariant;
use App\Models\MediaAsset;
use App\Models\PortfolioProject;
use App\Models\SystemSetting;
use App\Models\VideoShowcase;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FileAttributes;

class R2StorageManager
{
    public const SETTING_KEY = 'r2_storage';

    protected ?string $lastAppliedHash = null;

    /**
     * Resolve effective Cloudflare R2 configuration from encrypted DB settings,
     * falling back cleanly to config('filesystems.disks.r2') / .env.
     *
     * Always reads the current setting row so long-lived processes (route-cached
     * controllers, queue workers, Octane, or multi-request suites) immediately reflect
     * storage toggles or quota/credential updates made elsewhere.
     */
    public function getConfig(bool $fresh = false): array
    {
        $db = [];
        try {
            if (Schema::hasTable('system_settings')) {
                $raw = SystemSetting::get(self::SETTING_KEY, []);
                if (is_array($raw)) {
                    $db = $raw;
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback during bootstrap/migrations before database is ready.
        }

        $envDisk = config('filesystems.disks.r2', []);

        $accountId = trim((string) ($db['account_id'] ?? env('R2_ACCOUNT_ID', '')));
        $endpoint = trim((string) ($db['endpoint'] ?? ($envDisk['endpoint'] ?? '')));
        if ($endpoint === '' && $accountId !== '') {
            $endpoint = "https://{$accountId}.r2.cloudflarestorage.com";
        }

        $accessKeyId = trim((string) ($db['access_key_id'] ?? ($envDisk['key'] ?? '')));
        $secretAccessKey = (string) ($db['secret_access_key'] ?? ($envDisk['secret'] ?? ''));
        $bucket = trim((string) ($db['bucket'] ?? ($envDisk['bucket'] ?? '')));
        $publicUrl = rtrim(trim((string) ($db['public_url'] ?? ($envDisk['url'] ?? ''))), '/');
        $pathPrefix = trim((string) ($db['path_prefix'] ?? ''), '/');
        $quotaGb = max(0.01, (float) ($db['quota_gb'] ?? 10.0));

        return [
            'enabled' => (bool) ($db['enabled'] ?? false),
            'account_id' => $accountId,
            'access_key_id' => $accessKeyId,
            'secret_access_key' => $secretAccessKey,
            'bucket' => $bucket,
            'endpoint' => rtrim($endpoint, '/'),
            'public_url' => $publicUrl,
            'path_prefix' => $pathPrefix,
            'region' => trim((string) ($db['region'] ?? ($envDisk['region'] ?? 'auto'))) ?: 'auto',
            'use_path_style_endpoint' => (bool) ($db['use_path_style_endpoint'] ?? ($envDisk['use_path_style_endpoint'] ?? true)),
            'quota_gb' => $quotaGb,
            'block_on_quota_exceeded' => array_key_exists('block_on_quota_exceeded', $db)
                ? (bool) $db['block_on_quota_exceeded']
                : true,
            'auto_purge_published_media' => (bool) ($db['auto_purge_published_media'] ?? false),
            'auto_purge_delay_hours' => max(0, (int) ($db['auto_purge_delay_hours'] ?? 0)),
        ];
    }

    public function isConfigured(?array $cfg = null): bool
    {
        $cfg ??= $this->getConfig();

        return $cfg['access_key_id'] !== ''
            && $cfg['secret_access_key'] !== ''
            && $cfg['bucket'] !== ''
            && $cfg['endpoint'] !== '';
    }

    public function isActive(): bool
    {
        $cfg = $this->getConfig();

        return $cfg['enabled'] && $this->isConfigured($cfg);
    }

    public function getActiveDisk(): string
    {
        return $this->isActive() ? 'r2' : 'public';
    }

    /**
     * Build Laravel Filesystem disk array compatible with Flysystem AwsS3V3Adapter.
     */
    public function buildDiskConfig(array $overrides = []): array
    {
        $cfg = array_merge($this->getConfig(), $overrides);

        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));
        $accountId = trim((string) ($cfg['account_id'] ?? ''));
        if ($endpoint === '' && $accountId !== '') {
            $endpoint = "https://{$accountId}.r2.cloudflarestorage.com";
        }

        return [
            'driver' => 's3',
            'key' => trim((string) ($cfg['access_key_id'] ?? '')),
            'secret' => (string) ($cfg['secret_access_key'] ?? ''),
            'region' => trim((string) ($cfg['region'] ?? 'auto')) ?: 'auto',
            'bucket' => trim((string) ($cfg['bucket'] ?? '')),
            'url' => rtrim(trim((string) ($cfg['public_url'] ?? '')), '/') ?: null,
            'endpoint' => rtrim($endpoint, '/'),
            'use_path_style_endpoint' => (bool) ($cfg['use_path_style_endpoint'] ?? true),
            'throw' => true,
            'report' => false,
        ];
    }

    /**
     * Push current R2 configuration into Laravel runtime config without clobbering
     * test doubles unless $forceForget is true (e.g. immediately after saving credentials).
     */
    public function applyRuntimeConfig(bool $forceForget = false): void
    {
        $diskConfig = $this->buildDiskConfig();
        $configHash = md5((string) json_encode($diskConfig));
        config(['filesystems.disks.r2' => $diskConfig]);

        if ($forceForget || ($this->lastAppliedHash !== null && $this->lastAppliedHash !== $configHash)) {
            try {
                $isFakeLocal = app('filesystem')->disk('r2') instanceof LocalFilesystemAdapter;
                if (!$isFakeLocal) {
                    Storage::forgetDisk('r2');
                }
            } catch (\Throwable $e) {
                Storage::forgetDisk('r2');
            }
        }

        $this->lastAppliedHash = $configHash;
    }

    /**
     * Build a public URL for a stored path on Cloudflare R2.
     */
    public function publicUrlForPath(string $path): string
    {
        $cleanPath = ltrim(trim($path), '/');
        if ($cleanPath === '') {
            return '';
        }

        $cfg = $this->getConfig();

        if ($cfg['public_url'] !== '') {
            return $cfg['public_url'] . '/' . $cleanPath;
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Guard external R2 endpoints against SSRF (loopback, private, link-local, non-HTTPS).
     */
    public function assertSafeRemoteEndpoint(string $url): void
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
            throw new \InvalidArgumentException('Cloudflare R2 URLs must use HTTPS with a valid public hostname.');
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new \InvalidArgumentException('Private or internal hostnames are not allowed for Cloudflare R2 endpoints.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP)
            ? [$host]
            : (app()->runningUnitTests() ? [] : (@gethostbynamel($host) ?: []));

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \InvalidArgumentException('Cloudflare R2 endpoints must not target loopback, private, or link-local IP ranges.');
            }
        }
    }

    /**
     * Save R2 configuration securely in encrypted SystemSetting storage.
     */
    public function saveConfig(array $input, bool $clearSecret = false): array
    {
        $existing = $this->getConfig(fresh: true);

        $secret = $existing['secret_access_key'] ?? '';
        if ($clearSecret) {
            $secret = '';
        } elseif (!empty($input['secret_access_key'])) {
            $secret = (string) $input['secret_access_key'];
        }

        $accountId = trim((string) ($input['account_id'] ?? ''));
        $endpoint = rtrim(trim((string) ($input['endpoint'] ?? '')), '/');
        if ($endpoint === '' && $accountId !== '') {
            $endpoint = "https://{$accountId}.r2.cloudflarestorage.com";
        }

        $payload = [
            'enabled' => (bool) ($input['enabled'] ?? false),
            'account_id' => $accountId,
            'access_key_id' => trim((string) ($input['access_key_id'] ?? '')),
            'secret_access_key' => $secret,
            'bucket' => trim((string) ($input['bucket'] ?? '')),
            'endpoint' => $endpoint,
            'public_url' => rtrim(trim((string) ($input['public_url'] ?? '')), '/'),
            'path_prefix' => trim((string) ($input['path_prefix'] ?? ''), '/'),
            'region' => 'auto',
            'use_path_style_endpoint' => (bool) ($input['use_path_style_endpoint'] ?? true),
            'quota_gb' => array_key_exists('quota_gb', $input)
                ? max(0.01, (float) $input['quota_gb'])
                : ($existing['quota_gb'] ?? 10.0),
            'block_on_quota_exceeded' => array_key_exists('block_on_quota_exceeded', $input)
                ? (bool) $input['block_on_quota_exceeded']
                : ($existing['block_on_quota_exceeded'] ?? true),
            'auto_purge_published_media' => array_key_exists('auto_purge_published_media', $input)
                ? (bool) $input['auto_purge_published_media']
                : ($existing['auto_purge_published_media'] ?? false),
            'auto_purge_delay_hours' => array_key_exists('auto_purge_delay_hours', $input)
                ? max(0, (int) $input['auto_purge_delay_hours'])
                : ($existing['auto_purge_delay_hours'] ?? 0),
        ];

        SystemSetting::set(self::SETTING_KEY, $payload, 'storage', isEncrypted: true);
        $this->applyRuntimeConfig(forceForget: true);

        return $payload;
    }

    /**
     * Test live Cloudflare R2 read/write/delete connectivity cleanly.
     */
    public function testConnection(array $overrides = []): array
    {
        $saved = $this->getConfig(fresh: true);
        $merged = array_merge($saved, array_filter($overrides, fn ($v) => $v !== null && $v !== ''));
        if (!array_key_exists('endpoint', $overrides) || trim((string) ($overrides['endpoint'] ?? '')) === '') {
            $acct = trim((string) ($merged['account_id'] ?? ''));
            if ($acct !== '' && empty($overrides['endpoint'])) {
                $merged['endpoint'] = "https://{$acct}.r2.cloudflarestorage.com";
            }
        }

        $diskConfig = $this->buildDiskConfig($merged);
        if (empty($diskConfig['key']) || empty($diskConfig['secret']) || empty($diskConfig['bucket']) || empty($diskConfig['endpoint'])) {
            return [
                'success' => false,
                'latency_ms' => null,
                'message' => 'Enter Access Key ID, Secret Access Key, Bucket Name, and Account ID / Endpoint first.',
            ];
        }

        try {
            $this->assertSafeRemoteEndpoint((string) $diskConfig['endpoint']);
        } catch (\InvalidArgumentException $e) {
            return [
                'success' => false,
                'latency_ms' => null,
                'message' => $e->getMessage(),
            ];
        }

        $probeKey = ($merged['path_prefix'] ? trim($merged['path_prefix'], '/') . '/' : '')
            . '_healthcheck/r2-probe-' . Str::random(12) . '.txt';
        $probeBody = 'fmmedia-r2-healthcheck-' . now()->toIso8601String();
        $startedAt = microtime(true);

        try {
            $disk = $this->buildTransientDisk($diskConfig);
            $disk->put($probeKey, $probeBody);
            $readBack = $disk->get($probeKey);
            $disk->delete($probeKey);

            if ($readBack !== $probeBody) {
                return [
                    'success' => false,
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'message' => 'R2 uploaded probe file, but read verification did not match.',
                ];
            }

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $publicWarning = empty($diskConfig['url'])
                ? ' Note: Add a Public Bucket URL (r2.dev or custom domain) before enabling R2 for public media.'
                : '';

            return [
                'success' => true,
                'latency_ms' => $latencyMs,
                'message' => "Connected to R2 bucket '{$diskConfig['bucket']}' cleanly (write/read/delete verified in {$latencyMs} ms).{$publicWarning}",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'message' => 'R2 connection failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Transfer existing local 'public' disk assets to Cloudflare R2 cleanly.
     */
    public function migrateLocalAssetsToR2(bool $deleteLocalAfterTransfer = false, int $limit = 100): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'migrated' => 0,
                'skipped' => 0,
                'failed' => 0,
                'message' => 'Configure and save Cloudflare R2 credentials before migrating local assets.',
            ];
        }

        $this->applyRuntimeConfig();

        $assets = MediaAsset::where('disk', 'public')->whereNull('purged_at')->orderBy('id')->take($limit)->get();
        $migrated = 0;
        $skipped = 0;
        $failed = 0;

        $r2Disk = Storage::disk('r2');
        $localDisk = Storage::disk('public');
        $quotaError = null;

        foreach ($assets as $asset) {
            try {
                if (str_starts_with($asset->path, 'http://') || str_starts_with($asset->path, 'https://')) {
                    $skipped++;
                    continue;
                }

                if (!$localDisk->exists($asset->path)) {
                    $skipped++;
                    continue;
                }

                if (!$r2Disk->exists($asset->path)) {
                    $this->assertQuotaAllows((int) $asset->file_size);

                    $stream = $localDisk->readStream($asset->path);
                    if ($stream === false) {
                        $failed++;
                        continue;
                    }
                    try {
                        $r2Disk->writeStream($asset->path, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }

                if (!$r2Disk->exists($asset->path)) {
                    $failed++;
                    continue;
                }

                // Transfer companion thumbnail if stored on local disk
                if ($asset->thumbnail_path && !str_starts_with($asset->thumbnail_path, 'http') && $localDisk->exists($asset->thumbnail_path)) {
                    if (!$r2Disk->exists($asset->thumbnail_path)) {
                        $thumbStream = $localDisk->readStream($asset->thumbnail_path);
                        if ($thumbStream !== false) {
                            try {
                                $r2Disk->writeStream($asset->thumbnail_path, $thumbStream);
                            } finally {
                                if (is_resource($thumbStream)) {
                                    fclose($thumbStream);
                                }
                            }
                        }
                    }
                }

                $asset->update(['disk' => 'r2']);
                $migrated++;

                if ($deleteLocalAfterTransfer) {
                    $escapedPath = $this->escapeLikeValue((string) $asset->path);
                    $hasRawUrlRef = $asset->path && (
                        SystemSetting::whereIn('group', ['public_site', 'general'])
                            ->where('value', 'like', "%/storage/{$escapedPath}%")
                            ->exists()
                        || BlogPost::where('body', 'like', "%/storage/{$escapedPath}%")->exists()
                    );

                    if (!$hasRawUrlRef) {
                        $localDisk->delete($asset->path);
                        if ($asset->thumbnail_path && !str_starts_with($asset->thumbnail_path, 'http') && $localDisk->exists($asset->thumbnail_path)) {
                            $localDisk->delete($asset->thumbnail_path);
                        }
                    }
                }
            } catch (\RuntimeException $quotaException) {
                $quotaError = $quotaException->getMessage();
                $failed++;
                break;
            } catch (\Throwable $e) {
                $failed++;
            }
        }

        return [
            'success' => $failed === 0 && $quotaError === null,
            'migrated' => $migrated,
            'skipped' => $skipped,
            'failed' => $failed,
            'message' => $quotaError
                ? "Migration paused after {$migrated} asset(s): {$quotaError}"
                : "Migration finished: {$migrated} moved to R2, {$skipped} skipped, {$failed} failed.",
        ];
    }

    protected function buildTransientDisk(array $diskConfig): Filesystem
    {
        return Storage::build($diskConfig);
    }

    /**
     * Format byte count cleanly for quota meters and messages.
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return max(0, $bytes) . ' B';
    }

    /**
     * Calculate active R2 usage (DB tracked + optional live Cloudflare bucket scan),
     * remaining free-tier headroom, and safely purgeable published files.
     */
    public function getRealtimeUsage(bool $queryRemoteBucket = false): array
    {
        $cfg = $this->getConfig();
        $quotaGb = (float) ($cfg['quota_gb'] ?? 10.0);
        $quotaBytes = max(1, (int) round($quotaGb * 1073741824));

        $r2Query = MediaAsset::where('disk', 'r2')->whereNull('purged_at');
        $dbR2Bytes = (int) (clone $r2Query)->sum('file_size');
        $dbR2Count = (int) (clone $r2Query)->count();

        $localQuery = MediaAsset::where('disk', 'public')->whereNull('purged_at');
        $localBytes = (int) (clone $localQuery)->sum('file_size');
        $localCount = (int) (clone $localQuery)->count();

        $purgedQuery = MediaAsset::whereNotNull('purged_at');
        $purgedCount = (int) (clone $purgedQuery)->count();
        $reclaimedBytes = (int) (clone $purgedQuery)->sum('file_size');

        $liveBucket = null;
        if ($queryRemoteBucket && $this->isConfigured($cfg)) {
            $liveBucket = $this->fetchLiveBucketStats();
        }

        $effectiveBytes = ($liveBucket && ($liveBucket['success'] ?? false))
            ? (int) $liveBucket['bytes']
            : $dbR2Bytes;
        $percentUsed = min(100.0, round(($effectiveBytes / $quotaBytes) * 100, 1));
        $remainingBytes = max(0, $quotaBytes - $effectiveBytes);

        $tone = $percentUsed >= 90 ? 'critical' : ($percentUsed >= 75 ? 'warning' : 'healthy');
        $purgeable = $this->getPurgeablePublishedAssets(respectDelay: false);

        return [
            'is_active' => $this->isActive(),
            'is_configured' => $this->isConfigured($cfg),
            'quota_gb' => $quotaGb,
            'quota_bytes' => $quotaBytes,
            'quota_formatted' => $this->formatBytes($quotaBytes),
            'db_r2_bytes' => $dbR2Bytes,
            'db_r2_count' => $dbR2Count,
            'local_bytes' => $localBytes,
            'local_count' => $localCount,
            'purged_count' => $purgedCount,
            'reclaimed_bytes' => $reclaimedBytes,
            'reclaimed_formatted' => $this->formatBytes($reclaimedBytes),
            'effective_bytes' => $effectiveBytes,
            'effective_formatted' => $this->formatBytes($effectiveBytes),
            'remaining_bytes' => $remainingBytes,
            'remaining_formatted' => $this->formatBytes($remainingBytes),
            'percent_used' => $percentUsed,
            'tone' => $tone,
            'purgeable_count' => $purgeable->count(),
            'purgeable_bytes' => (int) $purgeable->sum('file_size'),
            'purgeable_formatted' => $this->formatBytes((int) $purgeable->sum('file_size')),
            'live_bucket' => $liveBucket,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Query the Cloudflare R2 bucket via S3 ListObjectsV2 (Flysystem listContents)
     * to compute exact object count and total byte size in real time.
     */
    protected function fetchLiveBucketStats(): array
    {
        $this->applyRuntimeConfig();
        $startedAt = microtime(true);

        try {
            $totalBytes = 0;
            $objectCount = 0;

            foreach (Storage::disk('r2')->listContents('', true) as $item) {
                if ($item instanceof FileAttributes) {
                    $objectCount++;
                    $totalBytes += (int) ($item->fileSize() ?? 0);
                }
            }

            return [
                'success' => true,
                'bytes' => $totalBytes,
                'formatted' => $this->formatBytes($totalBytes),
                'objects' => $objectCount,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'bytes' => null,
                'formatted' => null,
                'objects' => null,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Prevent exceeding configured R2 free-tier quota before uploading new assets.
     */
    public function assertQuotaAllows(int $incomingBytes): void
    {
        $cfg = $this->getConfig();
        if (!($cfg['block_on_quota_exceeded'] ?? true)) {
            return;
        }

        $quotaBytes = max(1, (int) round(((float) ($cfg['quota_gb'] ?? 10.0)) * 1073741824));
        $currentBytes = (int) MediaAsset::where('disk', 'r2')->whereNull('purged_at')->sum('file_size');

        if (($currentBytes + max(0, $incomingBytes)) > $quotaBytes && ($cfg['auto_purge_published_media'] ?? false)) {
            $this->purgePublishedMedia(manualSweep: false);
            $currentBytes = (int) MediaAsset::where('disk', 'r2')->whereNull('purged_at')->sum('file_size');
        }

        if (($currentBytes + max(0, $incomingBytes)) > $quotaBytes) {
            $usedFmt = $this->formatBytes($currentBytes);
            $limitFmt = $this->formatBytes($quotaBytes);

            throw new \RuntimeException(
                "Cloudflare R2 storage limit reached ({$usedFmt} of {$limitFmt} used). Purge published media or raise the quota in Settings > Cloud storage (R2)."
            );
        }
    }

    /**
     * Escape SQL LIKE wildcard characters safely.
     */
    public function escapeLikeValue(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /**
     * Check whether an asset (or its URL/thumbnail) is referenced by any Public Site CMS slot,
     * Blog article, Portfolio project, or Video showcase item.
     */
    public function isAssetReferencedInPublicSiteOrShowcase(MediaAsset $asset): bool
    {
        if (PortfolioProject::where('media_asset_id', $asset->id)
            ->orWhereHas('content', fn ($q) => $q->whereHas('media', fn ($mq) => $mq->where('media_assets.id', $asset->id)))
            ->exists()) {
            return true;
        }
        if (VideoShowcase::where('media_asset_id', $asset->id)->orWhere('thumbnail_asset_id', $asset->id)->exists()) {
            return true;
        }
        if (BlogPost::where('media_asset_id', $asset->id)->orWhere('video_asset_id', $asset->id)->exists()) {
            return true;
        }

        $escapedPath = $asset->path ? $this->escapeLikeValue($asset->path) : '';
        $escapedThumb = ($asset->thumbnail_path && !str_starts_with($asset->thumbnail_path, 'http'))
            ? $this->escapeLikeValue($asset->thumbnail_path)
            : '';

        if ($escapedPath !== '') {
            if (PortfolioProject::where('cover_url', 'like', "%{$escapedPath}%")->exists()) {
                return true;
            }
            if (VideoShowcase::where('video_url', 'like', "%{$escapedPath}%")->orWhere('thumbnail_url', 'like', "%{$escapedPath}%")->exists()) {
                return true;
            }
            if (BlogPost::where('cover_image_url', 'like', "%{$escapedPath}%")->orWhere('video_url', 'like', "%{$escapedPath}%")->exists()) {
                return true;
            }
        }

        $blogsWithExtras = BlogPost::query()
            ->where(function ($q) use ($escapedPath, $escapedThumb) {
                $q->where(function ($gq) {
                    $gq->whereNotNull('gallery_media_ids')
                        ->where('gallery_media_ids', '!=', '[]')
                        ->where('gallery_media_ids', '!=', '');
                });
                if ($escapedPath !== '') {
                    $q->orWhere('body', 'like', "%{$escapedPath}%");
                }
                if ($escapedThumb !== '') {
                    $q->orWhere('body', 'like', "%{$escapedThumb}%");
                }
            })
            ->get(['id', 'gallery_media_ids', 'body']);

        foreach ($blogsWithExtras as $b) {
            $galIds = array_map('intval', is_array($b->gallery_media_ids) ? $b->gallery_media_ids : []);
            if (in_array((int) $asset->id, $galIds, true)) {
                return true;
            }
            if ($asset->path && str_contains((string) $b->body, $asset->path)) {
                return true;
            }
            if ($asset->thumbnail_path && str_contains((string) $b->body, $asset->thumbnail_path)) {
                return true;
            }
        }

        if ($escapedPath !== '' && SystemSetting::whereIn('group', ['public_site', 'general'])->where('value', 'like', "%{$escapedPath}%")->exists()) {
            return true;
        }
        if ($escapedThumb !== '' && SystemSetting::whereIn('group', ['public_site', 'general'])->where('value', 'like', "%{$escapedThumb}%")->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether an R2 MediaAsset is completely done publishing and safe to delete
     * without affecting queued/scheduled/draft posts or any live website/blog showcase.
     */
    public function isEligibleForPublishedPurge(MediaAsset $asset, bool $respectDelay = false): bool
    {
        if ($asset->purged_at !== null || $asset->disk !== 'r2') {
            return false;
        }

        $contents = $asset->contents()->with('publishingJobs')->get();
        if ($contents->isEmpty()) {
            return false;
        }

        $delayHours = max(0, (int) ($this->getConfig()['auto_purge_delay_hours'] ?? 0));

        foreach ($contents as $post) {
            if ($post->status !== 'published') {
                return false;
            }

            if ($post->publishingJobs->contains(fn ($j) => in_array($j->status, ['queued', 'processing', 'scheduled', 'failed'], true))) {
                return false;
            }

            if ($respectDelay && $delayHours > 0) {
                if (!$post->published_at || $post->published_at->gt(now()->subHours($delayHours))) {
                    return false;
                }
            }
        }

        // Also guard platform variants referencing this asset on any non-published content
        $variantsWithAsset = ContentPlatformVariant::with('content')
            ->whereNotNull('media_ids')
            ->where('media_ids', '!=', '[]')
            ->get(['id', 'content_id', 'media_ids']);
        foreach ($variantsWithAsset as $variant) {
            $ids = array_map('intval', is_array($variant->media_ids) ? $variant->media_ids : []);
            if (in_array((int) $asset->id, $ids, true) && $variant->content && $variant->content->status !== 'published') {
                return false;
            }
        }

        if ($this->isAssetReferencedInPublicSiteOrShowcase($asset)) {
            return false;
        }

        return true;
    }

    /**
     * Collect all R2 assets currently safe to purge after publishing.
     */
    public function getPurgeablePublishedAssets(bool $respectDelay = false): Collection
    {
        return MediaAsset::where('disk', 'r2')
            ->whereNull('purged_at')
            ->whereHas('contents', fn ($q) => $q->where('status', 'published'))
            ->orderBy('id')
            ->get()
            ->filter(fn (MediaAsset $asset) => $this->isEligibleForPublishedPurge($asset, $respectDelay))
            ->values();
    }

    /**
     * Delete remote binary file + thumbnail from R2 while keeping audit/post history metadata.
     */
    public function purgeAssetFile(MediaAsset $asset): int
    {
        $claimed = MediaAsset::where('id', $asset->id)
            ->whereNull('purged_at')
            ->update(['purged_at' => now()]);

        if ($claimed === 0) {
            return 0;
        }

        $asset->refresh();

        $diskName = $asset->disk ?: 'r2';
        if ($diskName === 'r2') {
            $this->applyRuntimeConfig();
        }

        $disk = Storage::disk($diskName);
        if ($asset->path && $disk->exists($asset->path)) {
            $disk->delete($asset->path);
        }

        if ($asset->thumbnail_path && !str_starts_with($asset->thumbnail_path, 'http') && $disk->exists($asset->thumbnail_path)) {
            $disk->delete($asset->thumbnail_path);
        }

        return (int) $asset->file_size;
    }

    /**
     * Purge published social assets (triggered automatically after publish or manually via button).
     */
    public function purgePublishedMedia(?Content $triggerContent = null, bool $manualSweep = false, ?int $actorId = null): array
    {
        $cfg = $this->getConfig();
        if (!$manualSweep && !($cfg['auto_purge_published_media'] ?? false)) {
            return ['purged_count' => 0, 'freed_bytes' => 0, 'freed_formatted' => '0 B'];
        }

        $candidates = $triggerContent
            ? $triggerContent->media()->where('disk', 'r2')->whereNull('purged_at')->get()
            : $this->getPurgeablePublishedAssets(respectDelay: !$manualSweep);

        $purgedCount = 0;
        $freedBytes = 0;

        foreach ($candidates as $asset) {
            if ($triggerContent && !$this->isEligibleForPublishedPurge($asset, respectDelay: !$manualSweep)) {
                continue;
            }
            if ($asset->purged_at !== null) {
                continue;
            }
            $freedBytes += $this->purgeAssetFile($asset);
            $purgedCount++;
        }

        if ($purgedCount > 0) {
            $freedFmt = $this->formatBytes($freedBytes);
            ActivityLog::create([
                'user_id' => $actorId ?? auth()->id(),
                'event' => $manualSweep ? 'r2_published_media_purged' : 'r2_media_auto_purged',
                'description' => ($manualSweep ? 'Manually purged ' : 'Auto-purged ') . "{$purgedCount} published R2 media file(s) ({$freedFmt} freed).",
            ]);
        }

        return [
            'purged_count' => $purgedCount,
            'freed_bytes' => $freedBytes,
            'freed_formatted' => $this->formatBytes($freedBytes),
        ];
    }
}
