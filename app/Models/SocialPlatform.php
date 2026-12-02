<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialPlatform extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'is_active',
        'oauth_supported',
        'credentials',
        'scopes',
        'setup_guide',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'oauth_supported' => 'boolean',
        'scopes' => 'array',
    ];

    protected $hidden = [
        'credentials',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class, 'platform_id');
    }

    public function getDecryptedCredentialsAttribute(): array
    {
        if (empty($this->credentials)) {
            return [];
        }
        try {
            $decrypted = decrypt($this->credentials);
            return is_array($decrypted) ? $decrypted : json_decode($decrypted, true) ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function setCredentialsEncrypted(array $data): void
    {
        $this->credentials = encrypt($data);
    }
}

