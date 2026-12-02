<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MediaAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'folder_id',
        'user_id',
        'filename',
        'original_name',
        'disk',
        'path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'duration_seconds',
        'thumbnail_path',
        'alt_text',
        'tags',
        'usage_count',
        'purged_at',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'duration_seconds' => 'integer',
        'tags' => 'array',
        'usage_count' => 'integer',
        'purged_at' => 'datetime',
    ];

    protected $appends = [
        'url',
        'thumbnail_url',
        'is_image',
        'is_video',
        'has_thumbnail_image',
        'is_reel',
        'is_purged',
        'formatted_size',
        'aspect_label',
    ];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_media')->withPivot('sort_order');
    }

    private function resolveDiskUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $this->is_purged) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return (string) \App\Services\SiteContentManager::normalizeLocalMediaUrl($path);
        }

        if ($this->disk === 'r2') {
            return app(\App\Services\Social\R2StorageManager::class)->publicUrlForPath($path);
        }

        if ($this->disk && $this->disk !== 'public') {
            try {
                return \Illuminate\Support\Facades\Storage::disk($this->disk)->url($path);
            } catch (\Throwable $e) {
                // Fall back to standard local public storage URL if custom disk cannot build URL.
            }
        }

        return asset('storage/' . $path);
    }

    public function getUrlAttribute(): string
    {
        if ($this->is_purged) {
            return '';
        }

        return $this->resolveDiskUrl((string) $this->path);
    }

    public function getThumbnailUrlAttribute(): string
    {
        if ($this->is_purged) {
            return '';
        }

        if ($this->thumbnail_path) {
            return $this->resolveDiskUrl((string) $this->thumbnail_path);
        }

        return $this->url;
    }

    public function getHasThumbnailImageAttribute(): bool
    {
        return $this->is_image || !empty($this->thumbnail_path);
    }

    public function getIsPurgedAttribute(): bool
    {
        return $this->purged_at !== null;
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function getIsVideoAttribute(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
    }

    public function getIsReelAttribute(): bool
    {
        if (!$this->is_video) {
            return false;
        }

        $tags = array_map('strtolower', array_filter(is_array($this->tags) ? $this->tags : [], 'is_string'));
        if (array_intersect($tags, ['reel', 'reels', 'short', 'shorts', 'vertical'])) {
            return true;
        }

        if ($this->height && $this->width && $this->height > $this->width) {
            return true;
        }

        return false;
    }

    public function getAspectLabelAttribute(): string
    {
        if ($this->is_reel) {
            return 'Reel 9:16';
        }
        if ($this->is_video) {
            return 'Video';
        }
        if ($this->width && $this->height) {
            if ($this->height > $this->width) {
                return 'Portrait';
            }
            if ($this->width === $this->height) {
                return 'Square 1:1';
            }
            return 'Landscape';
        }
        return 'Image';
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } elseif ($bytes > 1) {
            return $bytes . ' bytes';
        } elseif ($bytes == 1) {
            return $bytes . ' byte';
        }
        return '0 bytes';
    }
}
