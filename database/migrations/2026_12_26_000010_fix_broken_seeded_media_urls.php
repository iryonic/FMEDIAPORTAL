<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $brokenFragment = 'photo-1536240478700-b869070f9279';
        $fallbackThumb = '/images/studio-hero.jpg';
        $fallbackVideo = 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4';

        if (Schema::hasTable('media_assets')) {
            DB::table('media_assets')
                ->where('path', 'like', "%{$brokenFragment}%")
                ->update(['path' => $fallbackVideo]);

            DB::table('media_assets')
                ->where('thumbnail_path', 'like', "%{$brokenFragment}%")
                ->update(['thumbnail_path' => $fallbackThumb]);
        }

        if (Schema::hasTable('video_showcases')) {
            DB::table('video_showcases')
                ->where('thumbnail_url', 'like', "%{$brokenFragment}%")
                ->update(['thumbnail_url' => $fallbackThumb]);
        }
    }

    public function down(): void
    {
        // Non-destructive data repair migration
    }
};
