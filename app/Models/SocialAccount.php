<?php

namespace App\Models;

use App\Support\ShellCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform_id',
        'platform_slug',
        'account_id',
        'account_name',
        'account_username',
        'account_avatar',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'connection_status',
        'capabilities',
        'metrics',
        'error_message',
        'connected_by',
        'last_synced_at',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'capabilities' => 'array',
        'metrics' => 'array',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected static function booted(): void
    {
        $flush = static fn () => ShellCache::forgetGlobal();
        static::saved($flush);
        static::deleted($flush);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(SocialPlatform::class, 'platform_id');
    }

    public function connectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function publishingJobs(): HasMany
    {
        return $this->hasMany(PublishingJob::class);
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(SocialAnalytic::class);
    }

    public function getDecryptedTokenAttribute(): ?string
    {
        if (! $this->access_token) {
            return null;
        }
        try {
            return decrypt($this->access_token);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getDecryptedRefreshTokenAttribute(): ?string
    {
        if (! $this->refresh_token) {
            return null;
        }
        try {
            return decrypt($this->refresh_token);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function setAccessTokenEncrypted(?string $token): void
    {
        $this->access_token = $token ? encrypt($token) : null;
    }

    public function setRefreshTokenEncrypted(?string $token): void
    {
        $this->refresh_token = $token ? encrypt($token) : null;
    }

    public function isConnected(): bool
    {
        return $this->connection_status === 'connected';
    }

    public function isDemoPlaceholder(): bool
    {
        $token = $this->decrypted_token;

        return $token === null || str_starts_with($token, 'mock_access_token_');
    }
}
