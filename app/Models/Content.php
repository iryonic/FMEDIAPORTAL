<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Content extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'campaign_id',
        'category_id',
        'title',
        'default_caption',
        'default_hashtags',
        'internal_notes',
        'target_platforms',
        'status',
        'scheduled_at',
        'published_at',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'target_platforms' => 'array',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ContentCategory::class, 'category_id');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'content_media')->withPivot('sort_order')->orderBy('content_media.sort_order');
    }

    public function platformVariants(): HasMany
    {
        return $this->hasMany(ContentPlatformVariant::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ContentApproval::class)->latest();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ContentStatusHistory::class)->latest();
    }

    public function publishingJobs(): HasMany
    {
        return $this->hasMany(PublishingJob::class);
    }

    // Helper to get platform-specific variant or fallback to default
    public function getVariant(string $platformSlug): ?ContentPlatformVariant
    {
        return $this->platformVariants->firstWhere('platform_slug', $platformSlug);
    }

    public function getEffectiveCaption(string $platformSlug): string
    {
        $variant = $this->getVariant($platformSlug);
        if ($variant && !empty($variant->custom_caption)) {
            return $variant->custom_caption;
        }
        return $this->default_caption ?? '';
    }

    public function getEffectiveHashtags(string $platformSlug): string
    {
        $variant = $this->getVariant($platformSlug);
        if ($variant && !empty($variant->custom_hashtags)) {
            return $variant->custom_hashtags;
        }
        return $this->default_hashtags ?? '';
    }

    // Status helpers
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return in_array($this->status, ['submitted', 'under_review']);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}

