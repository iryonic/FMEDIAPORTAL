<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('subtitle', 300)->nullable()->after('title');
            $table->string('cover_caption', 300)->nullable()->after('cover_image_url');
            $table->foreignId('video_asset_id')->nullable()->after('media_asset_id')->constrained('media_assets')->nullOnDelete();
            $table->string('video_url', 500)->nullable()->after('video_asset_id');
            $table->json('gallery_media_ids')->nullable()->after('video_url');
            $table->json('tags')->nullable()->after('gallery_media_ids');
            $table->string('format_label', 60)->default('Feature Article')->after('category_id');
            $table->string('location_tag', 120)->nullable()->after('format_label');
            $table->string('layout_style', 40)->default('standard')->after('location_tag');
            $table->string('accent_color', 20)->nullable()->after('layout_style');
            $table->boolean('is_breaking')->default(false)->after('is_featured')->index();
            $table->boolean('show_toc')->default(true)->after('is_breaking');
            $table->boolean('show_author_box')->default(true)->after('show_toc');
            $table->string('seo_title', 200)->nullable()->after('show_author_box');
            $table->string('seo_description', 400)->nullable()->after('seo_title');
            $table->unsignedBigInteger('views_count')->default(0)->after('read_time_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_asset_id');
            $table->dropColumn([
                'subtitle',
                'cover_caption',
                'video_url',
                'gallery_media_ids',
                'tags',
                'format_label',
                'location_tag',
                'layout_style',
                'accent_color',
                'is_breaking',
                'show_toc',
                'show_author_box',
                'seo_title',
                'seo_description',
                'views_count',
            ]);
        });
    }
};
