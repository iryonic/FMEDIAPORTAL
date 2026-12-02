<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HashtagTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'tags',
        'group_name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

