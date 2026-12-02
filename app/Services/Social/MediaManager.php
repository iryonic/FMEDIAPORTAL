<?php

namespace App\Services\Social;

use App\Models\MediaAsset;
use App\Models\MediaFolder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaManager
{
    protected R2StorageManager $r2Manager;

    public function __construct(?R2StorageManager $r2Manager = null)
    {
        $this->r2Manager = $r2Manager ?? app(R2StorageManager::class);
    }

    /**
     * Store an uploaded media asset (image, video, or vertical reel).
     */
    public function storeAsset(
        UploadedFile $file,
        ?int $folderId = null,
        ?int $userId = null,
        array $options = []
    ): MediaAsset {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $mime = $file->getMimeType() ?: $file->getClientMimeType();

        // Normalize common video extensions when system mime detection reports octet-stream
        $videoExtMap = [
            'mp4' => 'video/mp4',
            'm4v' => 'video/mp4',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
            'ogg' => 'video/ogg',
            'ogv' => 'video/ogg',
        ];
        if (isset($videoExtMap[$extension]) && !str_starts_with((string) $mime, 'video/')) {
            $mime = $videoExtMap[$extension];
        }

        $isImage = str_starts_with((string) $mime, 'image/');
        $isVideo = str_starts_with((string) $mime, 'video/');

        $width = isset($options['width']) ? (int) $options['width'] : null;
        $height = isset($options['height']) ? (int) $options['height'] : null;
        $thumbnailPath = $options['thumbnail_path'] ?? null;
        $fileSize = (int) ($file->getSize() ?: 0);

        if ($isImage && (!$width || !$height)) {
            $imageInfo = @getimagesize($file->getRealPath());
            if ($imageInfo) {
                $width = $imageInfo[0];
                $height = $imageInfo[1];
            }
        }

        $targetDisk = $options['disk'] ?? $this->r2Manager->getActiveDisk();
        $prefix = '';
        if ($targetDisk === 'r2') {
            $this->r2Manager->assertQuotaAllows($fileSize);
            $this->r2Manager->applyRuntimeConfig();
            $prefix = trim((string) ($this->r2Manager->getConfig()['path_prefix'] ?? ''), '/');
        }

        $filename = Str::random(24) . '.' . $extension;
        $subDir = ($prefix !== '' ? $prefix . '/' : '') . ($isVideo ? 'media/videos' : 'media/images');
        $path = $file->storeAs($subDir, $filename, $targetDisk);

        $tags = [];
        if (!empty($options['tags']) && is_array($options['tags'])) {
            $tags = array_values(array_unique(array_filter(array_map(
                fn ($t) => Str::lower(trim((string) $t)),
                $options['tags']
            ))));
        }

        $kind = $options['asset_kind'] ?? 'auto';
        if ($isVideo && $kind === 'reel' && !in_array('reel', $tags, true)) {
            $tags[] = 'reel';
            $width = $width ?? 1080;
            $height = $height ?? 1920;
        }

        if ($isVideo && !$folderId && in_array('reel', $tags, true)) {
            $reelFolder = MediaFolder::where('slug', 'shorts-reels')->first();
            $folderId = $reelFolder?->id;
        }

        return MediaAsset::create([
            'folder_id' => $folderId,
            'user_id' => $userId ?? auth()->id(),
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'disk' => $targetDisk,
            'path' => $path,
            'mime_type' => $mime,
            'file_size' => $fileSize,
            'width' => $width,
            'height' => $height,
            'duration_seconds' => isset($options['duration_seconds']) ? (int) $options['duration_seconds'] : null,
            'thumbnail_path' => $thumbnailPath,
            'alt_text' => $options['alt_text'] ?? null,
            'tags' => !empty($tags) ? $tags : null,
            'usage_count' => 0,
        ]);
    }

    /**
     * Delete an asset safely with usage check.
     */
    public function deleteAsset(MediaAsset $asset, bool $force = false): array
    {
        if ($asset->usage_count > 0 && !$force) {
            return [
                'success' => false,
                'message' => "This asset is currently linked to {$asset->usage_count} content post(s) and cannot be deleted safely.",
            ];
        }

        $diskName = $asset->disk ?: 'public';
        if ($asset->purged_at === null) {
            if ($diskName === 'r2') {
                $this->r2Manager->applyRuntimeConfig();
            }

            $storage = Storage::disk($diskName);
            if ($storage->exists($asset->path)) {
                $storage->delete($asset->path);
            }

            if ($asset->thumbnail_path && !str_starts_with($asset->thumbnail_path, 'http') && $storage->exists($asset->thumbnail_path)) {
                $storage->delete($asset->thumbnail_path);
            }
        }

        $asset->delete();

        return ['success' => true, 'message' => 'Media asset removed successfully.'];
    }
}
