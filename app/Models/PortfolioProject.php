<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content_id',
        'media_asset_id',
        'title',
        'slug',
        'client_name',
        'discipline',
        'summary',
        'deliverables',
        'cover_url',
        'metrics_highlight',
        'status',
        'is_featured',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function getResolvedCoverUrlAttribute(): ?string
    {
        if ($this->cover_url) {
            return \App\Services\SiteContentManager::normalizeLocalMediaUrl($this->cover_url);
        }
        if ($this->mediaAsset) {
            return $this->mediaAsset->url;
        }
        return $this->content?->media->first()?->url;
    }
}
