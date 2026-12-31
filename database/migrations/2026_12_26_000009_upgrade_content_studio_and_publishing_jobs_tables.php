<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->string('content_type', 32)->nullable()->default(null)->after('category_id')->index();
            $table->json('target_account_ids')->nullable()->after('target_platforms');
            $table->foreignId('thumbnail_media_id')->nullable()->after('category_id')->constrained('media_assets')->nullOnDelete();
            $table->json('studio_meta')->nullable()->after('internal_notes');
        });

        Schema::table('content_media', function (Blueprint $table) {
            $table->json('slide_meta')->nullable()->after('sort_order');
        });

        Schema::table('content_platform_variants', function (Blueprint $table) {
            $table->foreignId('social_account_id')->nullable()->after('content_id')->constrained('social_accounts')->nullOnDelete();
        });

        Schema::table('publishing_jobs', function (Blueprint $table) {
            $table->string('delivery_mode', 32)->default('api')->after('platform_slug');
            $table->string('intended_format', 40)->nullable()->after('delivery_mode');
            $table->text('manual_instructions')->nullable()->after('error_message');
            $table->timestamp('manual_confirmed_at')->nullable()->after('published_at');
            $table->foreignId('manual_confirmed_by')->nullable()->after('manual_confirmed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('publishing_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manual_confirmed_by');
            $table->dropColumn(['delivery_mode', 'intended_format', 'manual_instructions', 'manual_confirmed_at']);
        });

        Schema::table('content_platform_variants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('social_account_id');
        });

        Schema::table('content_media', function (Blueprint $table) {
            $table->dropColumn('slide_meta');
        });

        Schema::table('contents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('thumbnail_media_id');
            $table->dropColumn(['content_type', 'target_account_ids', 'studio_meta']);
        });
    }
};
