<?php

namespace App\Models;

use App\Support\ShellCache;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    use HasRoles {
        hasPermissionTo as public spatieHasPermissionTo;
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_title',
        'status',
        'avatar',
        'phone',
        'bio',
        'timezone',
        'notification_preferences',
        'permission_overrides',
        'nav_permissions',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        $flush = static function (self $user): void {
            ShellCache::forgetGlobal();
            ShellCache::forgetUserUnread((int) $user->id);
        };
        static::saved($flush);
        static::deleted($flush);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'permission_overrides' => 'array',
            'nav_permissions' => 'array',
        ];
    }

    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $permName = is_string($permission)
            ? $permission
            : ($permission instanceof \Spatie\Permission\Contracts\Permission ? $permission->name : null);

        if ($permName !== null && ! $this->hasRole('Super Admin')) {
            $overrides = is_array($this->permission_overrides) ? $this->permission_overrides : [];
            if (array_key_exists($permName, $overrides)) {
                return (bool) $overrides[$permName];
            }
        }

        return $this->spatieHasPermissionTo($permission, $guardName);
    }

    public function getNotificationPreference(string $key, bool $default = true): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return array_key_exists($key, $prefs) ? (bool) $prefs[$key] : $default;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin') || $this->hasRole('Super Admin');
    }

    public function isCreator(): bool
    {
        return $this->hasRole('Creator');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasAvatar(): bool
    {
        if (! $this->avatar) {
            return false;
        }

        return is_file(public_path('storage/'.$this->avatar))
            || \Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar);
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        $initials = '';
        foreach (array_slice(array_filter($parts), 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'U';
    }

    public function getLocalAvatarUrlAttribute(): ?string
    {
        if (! $this->hasAvatar()) {
            return null;
        }

        $publicFile = public_path('storage/'.$this->avatar);
        $version = is_file($publicFile) ? filemtime($publicFile) : ($this->updated_at?->timestamp ?? 1);

        return asset('storage/'.$this->avatar).'?v='.$version;
    }

    public function getAvatarUrlAttribute(): string
    {
        $local = $this->local_avatar_url;
        if ($local !== null) {
            return $local;
        }

        $name = urlencode($this->name);
        $brand = ltrim(\App\Support\BrandTheme::currentHex(), '#');
        $fg = ltrim(\App\Support\BrandTheme::onColor(\App\Support\BrandTheme::currentHex()), '#');

        return "https://ui-avatars.com/api/?name={$name}&background={$brand}&color={$fg}&bold=true";
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ContentApproval::class, 'reviewer_id');
    }

    public function mediaAssets(): HasMany
    {
        return $this->hasMany(MediaAsset::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
