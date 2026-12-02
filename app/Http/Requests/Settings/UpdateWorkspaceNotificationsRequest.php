<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkspaceNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['Super Admin', 'Admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'notify_on_submission' => ['nullable', 'boolean'],
            'notify_on_approval' => ['nullable', 'boolean'],
            'notify_on_failure' => ['nullable', 'boolean'],
            'notify_on_token_expiry' => ['nullable', 'boolean'],
            'notify_on_security_events' => ['nullable', 'boolean'],
            'escalation_email' => ['nullable', 'email', 'max:150'],
        ];
    }
}
