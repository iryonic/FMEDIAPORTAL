<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPostMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'publishing_job_id',
        'external_post_id',
        'likes',
        'comments',
        'shares',
        'views',
        'impressions',
        'reach',
        'last_synced_at',
    ];

    protected $casts = [
        'likes' => 'integer',
        'comments' => 'integer',
        'shares' => 'integer',
        'views' => 'integer',
        'impressions' => 'integer',
        'reach' => 'integer',
        'last_synced_at' => 'datetime',
    ];

    public function publishingJob(): BelongsTo
    {
        return $this->belongsTo(PublishingJob::class);
    }
}

