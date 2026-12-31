<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentMedia extends Model
{
    use HasFactory;

    protected $table = 'content_media';

    protected $fillable = [
        'content_id',
        'media_asset_id',
        'sort_order',
        'slide_meta',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'slide_meta' => 'array',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }
}
