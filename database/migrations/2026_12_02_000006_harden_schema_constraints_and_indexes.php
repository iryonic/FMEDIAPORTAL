<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Prevent cascading destruction of company posts & audit history when an employee is deleted
        Schema::table('contents', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        Schema::table('contents', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('content_approvals', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);
        });
        Schema::table('content_approvals', function (Blueprint $table) {
            $table->unsignedBigInteger('reviewer_id')->nullable()->change();
            $table->foreign('reviewer_id')->references('id')->on('users')->nullOnDelete();
        });

        // 2. Widen URL & reading-time columns to match validated controller limits cleanly
        Schema::table('portfolio_projects', function (Blueprint $table) {
            $table->string('cover_url', 500)->nullable()->change();
        });

        Schema::table('video_showcases', function (Blueprint $table) {
            $table->string('video_url', 500)->nullable()->change();
            $table->string('thumbnail_url', 500)->nullable()->change();
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('cover_image_url', 500)->nullable()->change();
            $table->string('video_url', 500)->nullable()->change();
            $table->unsignedSmallInteger('read_time_minutes')->default(3)->change();
            $table->index(['status', 'published_at'], 'blog_posts_status_pub_idx');
        });

        Schema::table('publishing_jobs', function (Blueprint $table) {
            $table->string('external_post_url', 500)->nullable()->change();
        });

        // 3. Add performance indexes for filtered queries and audit logs
        Schema::table('media_assets', function (Blueprint $table) {
            $table->index('mime_type', 'media_assets_mime_type_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['subject_type', 'subject_id'], 'activity_logs_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_subject_idx');
        });

        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropIndex('media_assets_mime_type_idx');
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropIndex('blog_posts_status_pub_idx');
        });
    }
};
