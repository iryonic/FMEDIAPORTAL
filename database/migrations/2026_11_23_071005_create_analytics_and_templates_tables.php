<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caption_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->longText('content');
            $table->string('category')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
        });

        Schema::create('hashtag_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('tags'); // space or comma separated tags, e.g. #marketing #growth
            $table->string('group_name')->nullable();
            $table->timestamps();
        });

        Schema::create('social_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->string('platform_slug')->index();
            $table->date('date')->index();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('reach')->default(0);
            $table->unsignedBigInteger('engagement')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('followers_count')->default(0);
            $table->timestamps();

            $table->unique(['social_account_id', 'date']);
        });

        Schema::create('social_post_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publishing_job_id')->constrained('publishing_jobs')->cascadeOnDelete();
            $table->string('external_post_id')->nullable()->index();
            $table->unsignedInteger('likes')->default(0);
            $table->unsignedInteger('comments')->default(0);
            $table->unsignedInteger('shares')->default(0);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('reach')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_post_metrics');
        Schema::dropIfExists('social_analytics');
        Schema::dropIfExists('hashtag_templates');
        Schema::dropIfExists('caption_templates');
    }
};

