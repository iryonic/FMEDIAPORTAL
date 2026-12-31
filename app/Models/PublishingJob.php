<?php

namespace App\Models;

use App\Support\ShellCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PublishingJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_id',
        'social_account_id',
        'platform_slug',
        'delivery_mode', // api, manual
        'intended_format', // e.g. instagram_story, whatsapp_status, facebook_story, carousel, youtube_shorts
        'status', // scheduled, queued, processing, manual_action_required, published, failed, cancelled
        'scheduled_at',
        'published_at',
        'manual_confirmed_at',
        'manual_confirmed_by',
        'attempts',
        'max_attempts',
        'external_post_id',
        'external_post_url',
        'error_message',
        'manual_instructions',
        'response_payload',
        'locked_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'manual_confirmed_at' => 'datetime',
        'locked_at' => 'datetime',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'response_payload' => 'array',
    ];

    protected static function booted(): void
    {
        $flush = static fn () => ShellCache::forgetGlobal();
        static::saved($flush);
        static::deleted($flush);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function manualConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manual_confirmed_by');
    }

    public function metrics(): HasOne
    {
        return $this->hasOne(SocialPostMetric::class);
    }
}
