<?php

namespace App\Models;

use App\Support\ShellCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Content extends Model
{
    use HasFactory, SoftDeletes;

    public const CONTENT_TYPES = [
        'image_post' => 'Image Post',
        'video_post' => 'Video Post',
        'story_status' => 'Story / Status',
        'carousel' => 'Carousel Post',
    ];

    protected $fillable = [
        'user_id',
        'campaign_id',
        'category_id',
        'thumbnail_media_id',
        'content_type',
        'title',
        'default_caption',
        'default_hashtags',
        'internal_notes',
        'studio_meta',
        'target_platforms',
        'target_account_ids',
        'status',
        'scheduled_at',
        'published_at',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'target_platforms' => 'array',
        'target_account_ids' => 'array',
        'studio_meta' => 'array',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $flush = static fn () => ShellCache::forgetGlobal();
        static::saved($flush);
        static::deleted($flush);
        static::restored($flush);
    }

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

    public function thumbnailMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'thumbnail_media_id');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'content_media')
            ->withPivot(['sort_order', 'slide_meta'])
            ->orderBy('content_media.sort_order');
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

    public function resolveContentType(): string
    {
        $explicit = (string) ($this->content_type ?? '');
        if ($explicit !== '' && array_key_exists($explicit, self::CONTENT_TYPES)) {
            return $explicit;
        }

        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            if ($this->media->count() > 1 && $this->media->every(fn (MediaAsset $m) => $m->is_image)) {
                return 'carousel';
            }
            if ($this->media->contains(fn (MediaAsset $m) => $m->is_video)) {
                return 'video_post';
            }
        }

        return 'image_post';
    }

    // Legacy platform-slug helper preserved cleanly
    public function getVariant(string $platformSlug): ?ContentPlatformVariant
    {
        return $this->platformVariants
            ->first(fn (ContentPlatformVariant $v) => $v->platform_slug === $platformSlug && ! $v->social_account_id)
            ?? $this->platformVariants->firstWhere('platform_slug', $platformSlug);
    }

    public function getVariantForAccount(SocialAccount $account): ?ContentPlatformVariant
    {
        return $this->platformVariants->firstWhere('social_account_id', $account->id)
            ?? $this->getVariant($account->platform_slug);
    }

    public function getEffectiveCaption(string $platformSlug): string
    {
        $variant = $this->getVariant($platformSlug);
        if ($variant && ! empty($variant->custom_caption)) {
            return $variant->custom_caption;
        }

        return $this->default_caption ?? '';
    }

    public function getEffectiveCaptionForAccount(SocialAccount $account): string
    {
        $variant = $this->getVariantForAccount($account);
        if ($variant && ! empty($variant->custom_caption)) {
            return $variant->custom_caption;
        }

        return $this->default_caption ?? '';
    }

    public function getEffectiveHashtags(string $platformSlug): string
    {
        $variant = $this->getVariant($platformSlug);
        if ($variant && ! empty($variant->custom_hashtags)) {
            return $variant->custom_hashtags;
        }

        return $this->default_hashtags ?? '';
    }

    public function getEffectiveHashtagsForAccount(SocialAccount $account): string
    {
        $variant = $this->getVariantForAccount($account);
        if ($variant && ! empty($variant->custom_hashtags)) {
            return $variant->custom_hashtags;
        }

        return $this->default_hashtags ?? '';
    }

    public function getEffectiveTitleForAccount(SocialAccount $account): string
    {
        $variant = $this->getVariantForAccount($account);
        if ($variant && filled($variant->custom_title)) {
            return (string) $variant->custom_title;
        }

        return (string) $this->title;
    }

    public function getEffectiveSettingsForAccount(SocialAccount $account): array
    {
        $variant = $this->getVariantForAccount($account);

        return is_array($variant?->platform_settings) ? $variant->platform_settings : [];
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
