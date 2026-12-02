<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->timestamp('purged_at')->nullable()->after('usage_count');
            $table->index(['disk', 'purged_at'], 'media_assets_disk_purged_idx');
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropIndex('media_assets_disk_purged_idx');
            $table->dropColumn('purged_at');
        });
    }
};
