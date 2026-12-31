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
            'digest_frequency' => ['nullable', 'string', 'in:instant,hourly,daily,weekly'],
            'quiet_hours_enabled' => ['nullable', 'boolean'],
            'quiet_hours_start' => ['nullable', 'date_format:H:i'],
            'quiet_hours_end' => ['nullable', 'date_format:H:i'],
            'alert_webhook_url' => ['nullable', 'url:https', 'max:500'],
            'alert_webhook_label' => ['nullable', 'string', 'max:60'],
        ];
    }
}
