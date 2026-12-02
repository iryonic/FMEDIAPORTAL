<?php

use App\Models\SocialPlatform;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            [
                'slug' => 'threads',
                'name' => 'Threads',
                'icon' => 'at-sign',
                'description' => 'Meta Threads Publishing API v1.0 for 500-char news updates, single images, videos, and multi-item carousels.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['threads_basic', 'threads_content_publish', 'threads_manage_replies', 'threads_manage_insights'],
                'setup_guide' => 'Requires Meta Developer App with Threads API enabled and an active Instagram/Threads profile.',
            ],
            [
                'slug' => 'whatsapp',
                'name' => 'WhatsApp',
                'icon' => 'message-circle',
                'description' => 'WhatsApp Business Cloud API v21.0 for direct image, video, reel, and alert dispatches.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['whatsapp_business_management', 'whatsapp_business_messaging', 'business_management'],
                'setup_guide' => 'Requires Meta Business App with WhatsApp Cloud API phone number ID and messaging permissions.',
            ],
        ];

        foreach ($rows as $row) {
            SocialPlatform::updateOrCreate(['slug' => $row['slug']], $row);
        }
    }

    public function down(): void
    {
        SocialPlatform::whereIn('slug', ['threads', 'whatsapp'])->delete();
    }
};
