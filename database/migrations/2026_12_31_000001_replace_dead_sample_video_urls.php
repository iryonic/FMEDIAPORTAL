<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $deadPrefix = 'commondatastorage.googleapis.com/gtv-videos-bucket/sample/';
        $replacementVideo = 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4';

        if (Schema::hasTable('media_assets')) {
            DB::table('media_assets')
                ->where('path', 'like', "%{$deadPrefix}%")
                ->update(['path' => $replacementVideo]);
        }

        if (Schema::hasTable('video_showcases')) {
            DB::table('video_showcases')
                ->where('video_url', 'like', "%{$deadPrefix}%")
                ->update(['video_url' => $replacementVideo]);
        }
    }

    public function down(): void
    {
        // Non-destructive data repair migration
    }
};
