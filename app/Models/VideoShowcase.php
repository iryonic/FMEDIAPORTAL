<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoShowcase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'media_asset_id',
        'thumbnail_asset_id',
        'title',
        'slug',
        'client_name',
        'category_label',
        'description',
        'video_url',
        'thumbnail_url',
        'duration',
        'status',
        'is_featured',
        'sort_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function thumbnailAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'thumbnail_asset_id');
    }

    public function getResolvedThumbnailUrlAttribute(): ?string
    {
        if ($this->thumbnailAsset && $this->thumbnailAsset->path && !str_starts_with((string) $this->thumbnailAsset->path, 'http')) {
            return $this->thumbnailAsset->url;
        }
        if ($this->thumbnail_url) {
            return \App\Services\SiteContentManager::normalizeLocalMediaUrl($this->thumbnail_url);
        }
        if ($this->thumbnailAsset && !$this->thumbnailAsset->is_purged) {
            return $this->thumbnailAsset->url;
        }
        if ($this->mediaAsset && !$this->mediaAsset->is_purged && $this->mediaAsset->has_thumbnail_image) {
            return $this->mediaAsset->thumbnail_url;
        }

        return null;
    }

    public function getResolvedVideoUrlAttribute(): ?string
    {
        if ($this->mediaAsset && $this->mediaAsset->path && !str_starts_with((string) $this->mediaAsset->path, 'http')) {
            return $this->mediaAsset->url;
        }
        if ($this->video_url) {
            return \App\Services\SiteContentManager::normalizeLocalMediaUrl($this->video_url);
        }
        return $this->mediaAsset?->url;
    }

    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        return \App\Services\SiteContentManager::parseYoutubeEmbedUrl($this->resolved_video_url);
    }
}
