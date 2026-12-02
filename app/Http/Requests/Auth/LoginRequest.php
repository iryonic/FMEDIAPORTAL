<?php

namespace App\Http\Requests\Auth;

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Please enter your company email address.',
            'email.email' => 'Please enter a valid email address format.',
            'password.required' => 'Please enter your password.',
        ];
    }

    /**
     * Authenticate credentials with brute-force lockout protection.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => Str::lower(trim((string) $this->input('email'))),
            'password' => (string) $this->input('password'),
        ];

        if (!Auth::attempt($credentials, $this->boolean('remember'))) {
            $decayMinutes = max(1, (int) SystemSetting::get('login_lockout_minutes', 1));
            RateLimiter::hit($this->throttleKey(), $decayMinutes * 60);

            ActivityLog::create([
                'user_id' => null,
                'event' => 'login_failed',
                'description' => "Failed sign-in attempt for email '{$credentials['email']}'.",
                'ip_address' => $this->ip(),
                'user_agent' => $this->userAgent(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        $maxAttempts = max(3, (int) SystemSetting::get('login_max_attempts', 5));

        if (!RateLimiter::tooManyAttempts($this->throttleKey(), $maxAttempts)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        ActivityLog::create([
            'user_id' => null,
            'event' => 'login_rate_limited',
            'description' => "Blocked sign-in due to repeated failed attempts for '{$this->input('email')}'.",
            'ip_address' => $this->ip(),
            'user_agent' => $this->userAgent(),
        ]);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ])->status(429);
    }

    public function throttleKey(): string
    {
        return 'login:' . Str::transliterate(Str::lower(trim((string) $this->input('email'))) . '|' . $this->ip());
    }
}
