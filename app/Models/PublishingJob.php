<?php

namespace App\Models;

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
        'status', // scheduled, queued, processing, published, failed, cancelled
        'scheduled_at',
        'published_at',
        'attempts',
        'max_attempts',
        'external_post_id',
        'external_post_url',
        'error_message',
        'response_payload',
        'locked_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'locked_at' => 'datetime',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'response_payload' => 'array',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function metrics(): HasOne
    {
        return $this->hasOne(SocialPostMetric::class);
    }
}

