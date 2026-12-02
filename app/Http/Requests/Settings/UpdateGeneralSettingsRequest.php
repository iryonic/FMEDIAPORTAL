<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGeneralSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Super Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'min:2', 'max:100'],
            'company_name' => ['required', 'string', 'min:2', 'max:150'],
            'company_email' => ['required', 'email', 'max:150'],
            'support_url' => ['nullable', 'url', 'max:255'],
            'timezone' => ['required', 'string', 'timezone'],
            'date_format' => ['required', 'string', 'in:M d, Y,d M Y,Y-m-d,m/d/Y,d/m/Y'],
            'time_format' => ['required', 'string', 'in:h:i A,H:i'],
            'login_max_attempts' => ['required', 'integer', 'min:3', 'max:15'],
            'login_lockout_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'enforce_strong_passwords' => ['nullable', 'boolean'],
            'auto_approve_creator_content' => ['nullable', 'boolean'],
            'require_approval_for_creators' => ['nullable', 'boolean'],
        ];
    }
}
