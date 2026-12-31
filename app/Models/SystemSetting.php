<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        $flush = static fn () => Cache::forget('site_content_manager:all');
        static::saved($flush);
        static::deleted($flush);
    }

    protected $fillable = [
        'key',
        'value',
        'group',
        'is_encrypted',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    public function toArray(): array
    {
        $array = parent::toArray();
        if ($this->is_encrypted) {
            $array['value'] = '[REDACTED]';
        }

        return $array;
    }

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        if (! $setting) {
            return $default;
        }

        $rawValue = $setting->value;
        if ($setting->is_encrypted && ! empty($rawValue)) {
            try {
                $rawValue = decrypt($rawValue);
            } catch (\Throwable $e) {
                return $default;
            }
        }

        if (! is_string($rawValue)) {
            return $rawValue ?? $default;
        }

        $decoded = json_decode($rawValue, true);

        return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $rawValue;
    }

    public static function set(string $key, $value, string $group = 'general', bool $isEncrypted = false): self
    {
        $storedValue = is_array($value)
            ? json_encode($value)
            : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        if ($isEncrypted) {
            $storedValue = encrypt($storedValue);
        }

        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'group' => $group,
                'is_encrypted' => $isEncrypted,
            ]
        );
    }

    public static function isAutoApproveEnabled(): bool
    {
        return (bool) static::get('auto_approve_creator_content', false)
            || ! (bool) static::get('require_approval_for_creators', true);
    }
}
