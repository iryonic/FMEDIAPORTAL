<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPlatformVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_id',
        'social_account_id',
        'platform_slug',
        'custom_title',
        'custom_caption',
        'custom_hashtags',
        'media_ids',
        'platform_settings',
    ];

    protected $casts = [
        'social_account_id' => 'integer',
        'media_ids' => 'array',
        'platform_settings' => 'array',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
