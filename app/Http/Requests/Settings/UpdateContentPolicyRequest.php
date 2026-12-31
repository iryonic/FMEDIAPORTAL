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
            'default_content_type' => ['nullable', 'string', 'in:image_post,video_post,story_status,carousel'],
            'default_hashtags' => ['nullable', 'string', 'max:500'],
            'require_alt_text_warning' => ['nullable', 'boolean'],
            'max_carousel_slides' => ['nullable', 'integer', 'min:2', 'max:20'],
        ];
    }
}
