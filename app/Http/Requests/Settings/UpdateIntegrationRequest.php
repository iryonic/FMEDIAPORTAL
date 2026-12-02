<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIntegrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Super Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:500'],
            'clear_client_secret' => ['nullable', 'boolean'],
            'redirect_uri' => ['nullable', 'url', 'max:500'],
            'app_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
