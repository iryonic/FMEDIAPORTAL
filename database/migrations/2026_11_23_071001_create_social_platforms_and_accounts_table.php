<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique(); // instagram, facebook, linkedin, youtube, tiktok, twitter
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('oauth_supported')->default(true);
            $table->text('credentials')->nullable(); // encrypted JSON credentials (client_id, client_secret, redirect_uri, app_id)
            $table->text('scopes')->nullable();
            $table->longText('setup_guide')->nullable();
            $table->timestamps();
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained('social_platforms')->cascadeOnDelete();
            $table->string('platform_slug');
            $table->string('account_id')->index(); // external platform ID
            $table->string('account_name');
            $table->string('account_username')->nullable();
            $table->string('account_avatar')->nullable();
            $table->longText('access_token')->nullable(); // encrypted
            $table->longText('refresh_token')->nullable(); // encrypted
            $table->timestamp('token_expires_at')->nullable();
            $table->string('connection_status')->default('connected'); // connected, expiring, reauth_required, disconnected, error
            $table->json('capabilities')->nullable(); // e.g. ["single_image", "video", "carousel", "reels", "shorts", "text"]
            $table->json('metrics')->nullable(); // followers, posts_count, etc.
            $table->text('error_message')->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('social_platforms');
    }
};

