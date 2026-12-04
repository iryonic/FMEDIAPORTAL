<?php

namespace Tests\Feature;

use App\Jobs\PublishContentToSocialJob;
use App\Models\Content;
use App\Models\ContentMedia;
use App\Models\MediaAsset;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\ContentPlatformVariant;
use App\Services\Social\Platforms\FacebookService;
use App\Services\Social\Platforms\LinkedInService;
use App\Services\Social\Platforms\ThreadsService;
use App\Services\Social\Platforms\WhatsAppService;
use App\Services\Social\Platforms\YouTubeService;
use App\Services\Social\PublishingManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublishingEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dispatching_content_creates_independent_destination_jobs(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $manager = app(PublishingManager::class);

        $content = Content::create([
            'user_id' => $admin->id,
            'title' => 'Multi-Destination Test Broadcast',
            'default_caption' => 'Testing publishing pipeline',
            'target_platforms' => ['instagram', 'facebook', 'linkedin'],
            'status' => 'approved',
            'scheduled_at' => now()->addHour(),
        ]);

        $result = $manager->dispatchContent($content, immediate: false);

        $this->assertTrue($result['success']);
        $this->assertEquals(3, $result['jobs_count']);

        // Verify independent destination jobs were created
        $this->assertDatabaseHas('publishing_jobs', [
            'content_id' => $content->id,
            'platform_slug' => 'instagram',
            'status' => 'scheduled',
        ]);
        $this->assertDatabaseHas('publishing_jobs', [
            'content_id' => $content->id,
            'platform_slug' => 'facebook',
            'status' => 'scheduled',
        ]);
        $this->assertDatabaseHas('publishing_jobs', [
            'content_id' => $content->id,
            'platform_slug' => 'linkedin',
            'status' => 'scheduled',
        ]);
    }

    public function test_failed_publishing_job_can_be_retried(): void
    {
        Queue::fake([PublishContentToSocialJob::class]);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $failedJob = PublishingJob::where('status', 'failed')->first();

        $response = $this->actingAs($admin)->post("/publishing/{$failedJob->id}/retry");

        $response->assertRedirect();
        $failedJob->refresh();
        $this->assertEquals('queued', $failedJob->status);
        $this->assertNull($failedJob->error_message);
        Queue::assertPushed(PublishContentToSocialJob::class);
    }

    public function test_creator_cannot_retry_or_cancel_jobs(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();
        $failedJob = PublishingJob::where('status', 'failed')->first();

        $response = $this->actingAs($creator)->post("/publishing/{$failedJob->id}/retry");
        $response->assertStatus(403);
    }

    public function test_facebook_service_publishes_attached_videos_to_videos_endpoint(): void
    {
        SystemSetting::set('oauth_facebook', [
            'client_id' => 'fb_test_client',
            'client_secret' => 'fb_test_secret',
        ], 'oauth', isEncrypted: true);

        Http::fake([
            'https://graph-video.facebook.com/*' => Http::response(['id' => 'fb_vid_98765'], 200),
        ]);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $account = SocialAccount::where('platform_slug', 'facebook')->firstOrFail();
        $account->setAccessTokenEncrypted('fb_valid_token_abc');
        $account->save();

        $asset = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'reel-test.mp4',
            'original_name' => 'reel-test.mp4',
            'disk' => 'public',
            'path' => 'media/videos/reel-test.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 102400,
        ]);

        $content = Content::create([
            'user_id' => $admin->id,
            'title' => 'Facebook Reel Dispatch',
            'default_caption' => 'Watch our latest release reel.',
            'default_hashtags' => '#Release',
            'target_platforms' => ['facebook'],
            'status' => 'publishing',
        ]);

        ContentMedia::create([
            'content_id' => $content->id,
            'media_asset_id' => $asset->id,
            'sort_order' => 0,
        ]);

        $job = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $account->id,
            'platform_slug' => 'facebook',
            'status' => 'queued',
        ]);

        $result = app(FacebookService::class)->publish($account, $content->fresh(['media']), $job);

        $this->assertTrue($result['success']);
        $this->assertSame('fb_vid_98765', $result['external_id']);

        Http::assertSent(function ($request) use ($account, $asset) {
            return str_contains($request->url(), "graph-video.facebook.com/v21.0/{$account->account_id}/videos")
                && ($request['file_url'] ?? '') === $asset->url;
        });
    }

    public function test_youtube_and_linkedin_services_apply_platform_variant_settings_during_publish(): void
    {
        SystemSetting::set('oauth_youtube', [
            'client_id' => 'yt_test_client',
            'client_secret' => 'yt_test_secret',
        ], 'oauth', isEncrypted: true);

        SystemSetting::set('oauth_linkedin', [
            'client_id' => 'li_test_client',
            'client_secret' => 'li_test_secret',
        ], 'oauth', isEncrypted: true);

        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('media/videos/yt-dispatch.mp4', 'youtube-binary-video-stream');

        Http::fake([
            'https://www.googleapis.com/upload/youtube/v3/videos*' => Http::response(['status' => 'ok'], 200, [
                'Location' => 'https://upload.youtube.test/session-123',
            ]),
            'https://upload.youtube.test/*' => Http::response(['id' => 'yt_real_vid_999'], 200),
            'https://api.linkedin.com/rest/posts' => Http::response(['id' => 'urn:li:share:998877'], 201, [
                'x-restli-id' => 'urn:li:share:998877',
            ]),
        ]);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        $ytAccount = SocialAccount::where('platform_slug', 'youtube')->firstOrFail();
        $ytAccount->setAccessTokenEncrypted('yt_valid_token');
        $ytAccount->save();

        $liAccount = SocialAccount::where('platform_slug', 'linkedin')->firstOrFail();
        $liAccount->setAccessTokenEncrypted('li_valid_token');
        $liAccount->save();

        $video = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'yt-dispatch.mp4',
            'original_name' => 'yt-dispatch.mp4',
            'disk' => 'public',
            'path' => 'media/videos/yt-dispatch.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 512000,
        ]);

        $content = Content::create([
            'user_id' => $admin->id,
            'title' => 'Master Headline Fallback',
            'default_caption' => 'Original briefing notes.',
            'default_hashtags' => '#IndiaNews',
            'target_platforms' => ['youtube', 'linkedin'],
            'status' => 'publishing',
        ]);

        ContentMedia::create([
            'content_id' => $content->id,
            'media_asset_id' => $video->id,
            'sort_order' => 0,
        ]);

        ContentPlatformVariant::create([
            'content_id' => $content->id,
            'platform_slug' => 'youtube',
            'custom_title' => 'Custom YouTube News Title',
            'platform_settings' => [
                'privacy' => 'unlisted',
                'category_id' => '25',
                'made_for_kids' => '1',
            ],
        ]);

        ContentPlatformVariant::create([
            'content_id' => $content->id,
            'platform_slug' => 'linkedin',
            'custom_caption' => 'Executive summary for LinkedIn followers.',
            'platform_settings' => [
                'visibility' => 'CONNECTIONS',
                'disable_reshare' => '1',
            ],
        ]);

        $freshContent = $content->fresh(['media', 'platformVariants']);

        $ytJob = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $ytAccount->id,
            'platform_slug' => 'youtube',
            'status' => 'queued',
        ]);
        $ytRes = app(YouTubeService::class)->publish($ytAccount, $freshContent, $ytJob);
        $this->assertTrue($ytRes['success']);

        $liJob = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $liAccount->id,
            'platform_slug' => 'linkedin',
            'status' => 'queued',
        ]);
        $liRes = app(LinkedInService::class)->publish($liAccount, $freshContent, $liJob);
        $this->assertTrue($liRes['success']);
        $this->assertSame('urn:li:share:998877', $liRes['external_id']);

        Http::assertSent(function ($request) {
            if (str_contains($request->url(), 'googleapis.com/upload/youtube/v3/videos')) {
                return ($request['snippet']['title'] ?? '') === 'Custom YouTube News Title'
                    && ($request['snippet']['categoryId'] ?? '') === '25'
                    && ($request['status']['privacyStatus'] ?? '') === 'unlisted'
                    && ($request['status']['selfDeclaredMadeForKids'] ?? false) === true;
            }

            if (str_contains($request->url(), 'api.linkedin.com/rest/posts')) {
                return str_contains($request['commentary'] ?? '', 'Executive summary for LinkedIn followers.')
                    && ($request['visibility'] ?? '') === 'CONNECTIONS'
                    && ($request['isReshareDisabledByAuthor'] ?? false) === true;
            }

            return false;
        });
    }

    public function test_threads_and_whatsapp_services_validate_and_publish_media_and_text_payloads(): void
    {
        SystemSetting::set('oauth_threads', [
            'client_id' => 'th_client',
            'client_secret' => 'th_secret',
        ], 'oauth', isEncrypted: true);

        SystemSetting::set('oauth_whatsapp', [
            'client_id' => 'wa_client',
            'client_secret' => 'wa_secret',
        ], 'oauth', isEncrypted: true);

        Http::fake([
            'https://graph.threads.net/v1.0/*/threads_publish' => Http::response(['id' => 'th_pub_5512'], 200),
            'https://graph.threads.net/v1.0/*/threads' => Http::sequence()
                ->push(['id' => 'th_child_1'], 200)
                ->push(['id' => 'th_child_2'], 200)
                ->push(['id' => 'th_carousel_container'], 200),
            'https://graph.facebook.com/v21.0/*/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.HBgMOTE5ODEwNDAwMTA4FQIA']],
            ], 200),
        ]);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $thAccount = SocialAccount::where('platform_slug', 'threads')->firstOrFail();
        $thAccount->setAccessTokenEncrypted('th_valid_token');
        $thAccount->save();

        $waAccount = SocialAccount::where('platform_slug', 'whatsapp')->firstOrFail();
        $waAccount->setAccessTokenEncrypted('wa_valid_token');
        $waAccount->save();

        $img = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'slide1.jpg',
            'original_name' => 'slide1.jpg',
            'disk' => 'public',
            'path' => 'media/images/slide1.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 10240,
        ]);
        $vid = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'dispatch.mp4',
            'original_name' => 'dispatch.mp4',
            'disk' => 'public',
            'path' => 'media/videos/dispatch.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 20480,
        ]);

        $content = Content::create([
            'user_id' => $admin->id,
            'title' => 'Threads & WhatsApp Dual Dispatch',
            'default_caption' => 'Field dispatch live now.',
            'default_hashtags' => '#IndiaNews',
            'target_platforms' => ['threads', 'whatsapp'],
            'status' => 'publishing',
        ]);

        ContentMedia::create(['content_id' => $content->id, 'media_asset_id' => $img->id, 'sort_order' => 0]);
        ContentMedia::create(['content_id' => $content->id, 'media_asset_id' => $vid->id, 'sort_order' => 1]);

        ContentPlatformVariant::create([
            'content_id' => $content->id,
            'platform_slug' => 'threads',
            'custom_caption' => 'Threads carousel post from field desk.',
            'platform_settings' => [
                'reply_control' => 'mentioned_only',
                'topic_tag' => 'Newsroom',
            ],
        ]);

        ContentPlatformVariant::create([
            'content_id' => $content->id,
            'platform_slug' => 'whatsapp',
            'custom_caption' => 'Watch full dispatch now.',
            'platform_settings' => [
                'recipient' => '+91 98104 00108',
                'cta_url' => 'https://fmmedia.in/blogs/live',
            ],
        ]);

        $fresh = $content->fresh(['media', 'platformVariants']);

        // Validation passes cleanly
        $this->assertSame([], app(ThreadsService::class)->validateContent($fresh));
        $this->assertSame([], app(WhatsAppService::class)->validateContent($fresh));

        // Threads carousel publish
        $thJob = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $thAccount->id,
            'platform_slug' => 'threads',
            'status' => 'queued',
        ]);
        $thRes = app(ThreadsService::class)->publish($thAccount, $fresh, $thJob);
        $this->assertTrue($thRes['success']);
        $this->assertSame('th_pub_5512', $thRes['external_id']);

        // WhatsApp video publish (prefers video asset when attached)
        $waJob = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $waAccount->id,
            'platform_slug' => 'whatsapp',
            'status' => 'queued',
        ]);
        $waRes = app(WhatsAppService::class)->publish($waAccount, $fresh, $waJob);
        $this->assertTrue($waRes['success']);
        $this->assertSame('wamid.HBgMOTE5ODEwNDAwMTA4FQIA', $waRes['external_id']);

        Http::assertSent(function ($request) use ($vid) {
            if (str_contains($request->url(), '/threads_publish')) {
                return ($request['creation_id'] ?? '') === 'th_carousel_container';
            }

            if (str_contains($request->url(), '/messages')) {
                return ($request['messaging_product'] ?? '') === 'whatsapp'
                    && ($request['to'] ?? '') === '919810400108'
                    && ($request['type'] ?? '') === 'video'
                    && ($request['video']['link'] ?? '') === $vid->url
                    && str_contains($request['video']['caption'] ?? '', 'https://fmmedia.in/blogs/live');
            }

            return false;
        });
    }

    public function test_publishing_queue_live_status_and_process_endpoint_execute_due_jobs_with_rbac(): void
    {
        SystemSetting::set('oauth_facebook', [
            'client_id' => 'fb_test_client',
            'client_secret' => 'fb_test_secret',
        ], 'oauth', isEncrypted: true);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['id' => 'fb_live_post_777'], 200),
        ]);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $fbAccount = SocialAccount::where('platform_slug', 'facebook')->firstOrFail();
        $fbAccount->setAccessTokenEncrypted('fb_valid_token_live');
        $fbAccount->save();

        // Due queued job belonging to admin
        $content = Content::create([
            'user_id' => $admin->id,
            'title' => 'Queue Live Execution Post',
            'default_caption' => 'Testing live progress bar dispatch.',
            'target_platforms' => ['facebook'],
            'status' => 'publishing',
        ]);

        $dueJob = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $fbAccount->id,
            'platform_slug' => 'facebook',
            'status' => 'queued',
            'scheduled_at' => now()->subMinute(),
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        // Future scheduled job belonging to admin
        $futureContent = Content::create([
            'user_id' => $admin->id,
            'title' => 'Future Scheduled Broadcast',
            'default_caption' => 'Waiting until schedule window.',
            'target_platforms' => ['facebook'],
            'status' => 'scheduled',
            'scheduled_at' => now()->addHours(2),
        ]);

        $futureJob = PublishingJob::create([
            'content_id' => $futureContent->id,
            'social_account_id' => $fbAccount->id,
            'platform_slug' => 'facebook',
            'status' => 'scheduled',
            'scheduled_at' => now()->addHours(2),
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        // Queue page renders live runner & Delivery progress UX
        $this->actingAs($admin)->get('/publishing/queue')
            ->assertStatus(200)
            ->assertSee('Delivery progress')
            ->assertSee('publishingQueueMonitor')
            ->assertSee('Queue Live Execution Post');

        // Live status endpoint returns progress metadata
        $statusRes = $this->actingAs($admin)->getJson('/publishing/queue/status?tracked_ids=' . $dueJob->id);
        $statusRes->assertStatus(200)
            ->assertJsonPath('stats.queued', 1)
            ->assertJsonPath('jobs.0.progress_percent', 28);

        // Creator cannot process Admin's queued job
        $this->actingAs($creator)->postJson("/publishing/{$dueJob->id}/process")->assertStatus(403);

        // Future scheduled job cannot be executed without force=1
        $this->actingAs($admin)->postJson("/publishing/{$futureJob->id}/process")
            ->assertStatus(422)
            ->assertJson(['skipped' => true]);

        // Executing the due job via process endpoint transitions it cleanly to published (100%)
        $processRes = $this->actingAs($admin)->postJson("/publishing/{$dueJob->id}/process");
        $processRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('job.status', 'published')
            ->assertJsonPath('job.progress_percent', 100)
            ->assertJsonPath('job.attempts', 1);

        $this->assertSame('published', $dueJob->fresh()->status);
        $this->assertSame('published', $content->fresh()->status);
    }

    public function test_oauth_callback_replaces_seeded_demo_placeholder_and_migrates_pending_jobs(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        SystemSetting::set('oauth_facebook', [
            'client_id' => '2070361113583927',
            'client_secret' => 'meta_secret_real',
            'redirect_uri' => 'https://fmmedianetwork.com/social/oauth/facebook/callback',
        ], 'oauth', isEncrypted: true);

        $demoFb = SocialAccount::where('platform_slug', 'facebook')->firstOrFail();
        $this->assertTrue($demoFb->isDemoPlaceholder());

        $content = Content::create([
            'user_id' => $superAdmin->id,
            'title' => 'Social hub',
            'default_caption' => 'Waiting for real Page OAuth',
            'target_platforms' => ['facebook'],
            'status' => 'failed',
        ]);

        $failedJob = PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $demoFb->id,
            'platform_slug' => 'facebook',
            'status' => 'failed',
            'attempts' => 1,
            'max_attempts' => 3,
            'error_message' => 'Facebook API Error: Invalid OAuth access token - Cannot parse access token',
        ]);

        Http::fake([
            'https://graph.facebook.com/v21.0/oauth/access_token*' => Http::response(['access_token' => 'real_long_user_token'], 200),
            'https://graph.facebook.com/v21.0/me/accounts*' => Http::response([
                'data' => [[
                    'id' => '99887766554433',
                    'name' => 'FM Media Live Page',
                    'access_token' => 'EAAGRealFacebookPageToken123',
                ]],
            ], 200),
        ]);

        $this->actingAs($superAdmin)
            ->withSession(['oauth_state_facebook' => 'valid_fb_state_123'])
            ->get('/social/oauth/facebook/callback?code=auth_code_xyz&state=valid_fb_state_123')
            ->assertRedirect(route('social.accounts'));

        $realFb = SocialAccount::where('account_id', '99887766554433')->firstOrFail();
        $this->assertFalse($realFb->isDemoPlaceholder());
        $this->assertSame('connected', $realFb->connection_status);

        // Old demo row retired and failed job migrated cleanly onto the real connected Facebook Page
        $this->assertSame('disconnected', $demoFb->fresh()->connection_status);
        $migratedJob = $failedJob->fresh();
        $this->assertSame($realFb->id, $migratedJob->social_account_id);
        $this->assertSame('queued', $migratedJob->status);
        $this->assertSame(0, $migratedJob->attempts);
        $this->assertNull($migratedJob->error_message);

        // If Meta later rejects a token (error code 190), FacebookService flags reauth_required clearly
        Http::fake([
            'https://graph.facebook.com/v21.0/99887766554433/feed' => Http::response([
                'error' => [
                    'message' => 'Invalid OAuth access token - Cannot parse access token',
                    'type' => 'OAuthException',
                    'code' => 190,
                ],
            ], 400),
        ]);

        $failRes = app(FacebookService::class)->publish($realFb, $content, $migratedJob);
        $this->assertFalse($failRes['success']);
        $this->assertStringContainsString('Re-authorize your Facebook Page in Social Accounts', $failRes['error']);
        $this->assertSame('reauth_required', $realFb->fresh()->connection_status);
    }

    public function test_oauth_callback_persists_long_signed_cdn_avatar_urls_in_text_column(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        $this->assertSame('text', Schema::getColumnType('social_accounts', 'account_avatar'));

        SystemSetting::set('oauth_facebook', [
            'client_id' => '2222784738269490',
            'client_secret' => 'meta_secret_test',
            'redirect_uri' => 'https://fmmedianetwork.com/social/oauth/facebook/callback',
        ], 'integrations', isEncrypted: true);

        $longAvatarUrl = 'https://scontent-bom2-2.xx.fbcdn.net/v/t39.30808-1/257102953_107642041737153_3550185008477166875_n.jpg?'
            . 'stp=cp0_dst-jpg_s50x50_tt6&_nc_cat=110&_nc_map=urlgen_bucketless&ccb=1-7&_nc_sid=f907e8'
            . '&_nc_ohc=rD7IDP592TUQ7kNvwFAwhM8&_nc_oc=' . str_repeat('AbCdEf1234567890', 12)
            . '&_nc_zt=24&_nc_ht=scontent-bom2-2.xx&edm=AGaHXAAEAAAA&_nc_gid=E6m6gNKl10WeM0a5FT6HQg'
            . '&_nc_tpa=Q5bMBQJ8f6AGiBb8yevJOra_liYUw9aRTj_nmRF5yX9GolgeDW2lLnt7lMxNqkLdhlWRZJ-cD0LoRaPDMw'
            . '&oh=00_AQXetzv8RE5OSg3W3G0tTWpBRVJMnOUC3BhFdvqnin8img&oe=6B188310';

        $this->assertGreaterThan(500, strlen($longAvatarUrl));

        Http::fake([
            'https://graph.facebook.com/v21.0/oauth/access_token*' => Http::response(['access_token' => 'user_long_lived_token'], 200),
            'https://graph.facebook.com/v21.0/me/accounts*' => Http::response([
                'data' => [[
                    'id' => '107641868403837',
                    'name' => 'Hackmaniac',
                    'access_token' => 'EAAGPageTokenLongAvatarTest',
                    'picture' => [
                        'data' => [
                            'url' => $longAvatarUrl,
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($superAdmin)
            ->withSession(['oauth_state_facebook' => 'valid_long_avatar_state'])
            ->get('/social/oauth/facebook/callback?code=auth_code_long&state=valid_long_avatar_state')
            ->assertRedirect(route('social.accounts'));

        $connected = SocialAccount::where('account_id', '107641868403837')->firstOrFail();
        $this->assertSame('Hackmaniac', $connected->account_name);
        $this->assertSame($longAvatarUrl, $connected->account_avatar);
    }
}
