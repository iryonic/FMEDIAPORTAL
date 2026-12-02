<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('color')->default('#D7F36A');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('color')->default('#8B82C7');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('active'); // planning, active, paused, completed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('content_categories')->nullOnDelete();
            $table->string('title');
            $table->longText('default_caption')->nullable();
            $table->text('default_hashtags')->nullable();
            $table->text('internal_notes')->nullable();
            $table->json('target_platforms')->nullable(); // e.g. ["instagram", "facebook", "linkedin", "x"]
            $table->string('status')->default('draft')->index(); // draft, submitted, under_review, approved, rejected, revision_requested, scheduled, publishing, published, partially_published, failed, cancelled
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('content_platform_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->string('platform_slug');
            $table->string('custom_title')->nullable(); // e.g. for YouTube
            $table->longText('custom_caption')->nullable();
            $table->text('custom_hashtags')->nullable();
            $table->json('media_ids')->nullable();
            $table->json('platform_settings')->nullable(); // visibility, comment controls, etc.
            $table->timestamps();
        });

        Schema::create('content_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained('media_assets')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('content_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('action'); // approved, rejected, revision_requested
            $table->text('reason')->nullable();
            $table->text('comments')->nullable();
            $table->timestamps();
        });

        Schema::create('content_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status');
            $table->string('to_status');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_status_histories');
        Schema::dropIfExists('content_approvals');
        Schema::dropIfExists('content_media');
        Schema::dropIfExists('content_platform_variants');
        Schema::dropIfExists('contents');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('content_categories');
    }
};

