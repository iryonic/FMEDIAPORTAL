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
            'brand_primary_color' => ['nullable', 'string', 'regex:/^#?([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'admin_font_family' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\App\Support\BrandTheme::fonts()))],
            'page_transitions_enabled' => ['nullable', 'boolean'],
            'page_transition_style' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\App\Support\BrandTheme::pageTransitionStyles()))],
            'page_transition_scope' => ['nullable', 'string', 'in:both,admin,public'],
            'default_landing_route' => ['nullable', 'string', 'in:dashboard,content.index,calendar.index,approvals.index'],
            'week_starts_on' => ['nullable', 'string', 'in:monday,sunday'],
            'session_timeout_minutes' => ['nullable', 'integer', 'min:15', 'max:1440'],
            'default_schedule_lead_hours' => ['nullable', 'integer', 'min:1', 'max:72'],
            'workspace_banner_enabled' => ['nullable', 'boolean'],
            'workspace_banner_message' => ['nullable', 'string', 'max:280'],
            'workspace_banner_tone' => ['nullable', 'string', 'in:info,warning,success'],
        ];
    }
}
