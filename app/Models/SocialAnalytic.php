<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAnalytic extends Model
{
    use HasFactory;

    protected $fillable = [
        'social_account_id',
        'platform_slug',
        'date',
        'impressions',
        'reach',
        'engagement',
        'likes',
        'comments',
        'shares',
        'views',
        'clicks',
        'followers_count',
    ];

    protected $casts = [
        'date' => 'date',
        'impressions' => 'integer',
        'reach' => 'integer',
        'engagement' => 'integer',
        'likes' => 'integer',
        'comments' => 'integer',
        'shares' => 'integer',
        'views' => 'integer',
        'clicks' => 'integer',
        'followers_count' => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }
}

