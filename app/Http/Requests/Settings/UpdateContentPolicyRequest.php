<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContentPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['Super Admin', 'Admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'max_upload_size_mb' => ['required', 'integer', 'min:5', 'max:512'],
            'require_approval_for_creators' => ['nullable', 'boolean'],
            'auto_append_brand_hashtags' => ['nullable', 'boolean'],
            'default_category_id' => ['nullable', 'integer', 'exists:content_categories,id'],
        ];
    }
}
