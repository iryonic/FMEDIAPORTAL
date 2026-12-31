<?php

namespace Tests\Feature;

use App\Jobs\PublishContentToSocialJob;
use App\Models\Content;
use App\Models\ContentMedia;
use App\Models\ContentPlatformVariant;
use App\Models\MediaAsset;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\Platforms\TikTokService;
use App\Services\Social\PublishingManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentStudioUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    private function createStoredImage(User $user, string $name = 'slide.jpg', int $w = 1080, int $h = 1350): MediaAsset
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: 'jpg');
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        $path = 'uploads/test/'.uniqid().'_'.$name;
        Storage::disk('public')->put($path, 'fake-image-binary-bytes-'.$name);

        return MediaAsset::create([
            'user_id' => $user->id,
            'disk' => 'public',
            'filename' => basename($path),
            'original_name' => $name,
            'mime_type' => $mime,
            'file_size' => 102400,
            'path' => $path,
            'width' => $w,
            'height' => $h,
        ]);
    }

    private function createStoredVideo(User $user, string $name = 'clip.mp4', int $duration = 25, bool $vertical = true): MediaAsset
    {
        $path = 'uploads/test/'.uniqid().'_'.$name;
        Storage::disk('public')->put($path, 'fake-mp4-video-stream-'.$name);

        return MediaAsset::create([
            'user_id' => $user->id,
            'disk' => 'public',
            'filename' => basename($path),
            'original_name' => $name,
            'mime_type' => 'video/mp4',
            'file_size' => 524288,
            'path' => $path,
            'width' => $vertical ? 1080 : 1920,
            'height' => $vertical ? 1920 : 1080,
            'duration_seconds' => $duration,
            'tags' => $vertical ? ['reel'] : [],
        ]);
    }

    private function ensureConnectedLiveAccount(string $slug, array $overrides = []): SocialAccount
    {
        $platform = SocialPlatform::where('slug', $slug)->firstOrFail();
        $account = SocialAccount::where('platform_slug', $slug)->first();
        if (! $account || ! empty($overrides['force_new'])) {
            unset($overrides['force_new']);
            $account = SocialAccount::create(array_merge([
                'platform_id' => $platform->id,
                'platform_slug' => $slug,
                'account_id' => $slug.'_acc_'.uniqid(),
                'account_name' => ucfirst($slug).' Official',
                'account_username' => '@'.$slug.'_test',
                'connection_status' => 'connected',
                'capabilities' => ['text', 'single_image', 'multiple_images', 'video', 'links', 'stories', 'reels', 'media_write'],
                'token_expires_at' => now()->addDays(60),
            ], $overrides));
        } else {
            $account->update(array_merge([
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(60),
                'capabilities' => ['text', 'single_image', 'multiple_images', 'video', 'links', 'stories', 'reels', 'media_write'],
                'error_message' => null,
            ], $overrides));
        }

        SystemSetting::set('oauth_'.$slug, [
            'client_id' => 'test_client_'.$slug,
            'client_secret' => 'test_secret_'.$slug,
        ], 'oauth', isEncrypted: true);

        $account->setAccessTokenEncrypted('live_oauth_token_'.$slug.'_'.$account->id);
        $account->save();

        return $account;
    }

    public function test_content_studio_renders_formats_accounts_and_compatibility_endpoint_evaluates_matrix(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $pngSlide = $this->createStoredImage($admin, 'graphic.png', 1080, 1080);

        $this->actingAs($admin)->get('/content/create')
            ->assertStatus(200)
            ->assertSee('Choose content format')
            ->assertSee('Image post')
            ->assertSee('Video')
            ->assertSee('Story / Status')
            ->assertSee('Carousel')
            ->assertSee('Select publishing channels')
            ->assertSee('Unified')
            ->assertSee('Per account');

        // 1. Evaluate story_status across all seeded accounts
        $storyCheck = $this->actingAs($admin)->postJson(route('content.compatibility-check'), [
            'content_type' => 'story_status',
            'media_ids' => [$pngSlide->id],
            'default_caption' => '24h Story check',
        ])->assertOk()->json('evaluations');

        $bySlug = collect($storyCheck)->keyBy(function ($ev) {
            return SocialAccount::find($ev['account_id'])?->platform_slug;
        });

        $this->assertSame('supported', $bySlug['instagram']['compatibility']);
        $this->assertSame('supported', $bySlug['facebook']['compatibility']);
        $this->assertSame('manual_required', $bySlug['whatsapp']['compatibility']);
        $this->assertSame('whatsapp_status', $bySlug['whatsapp']['intended_format']);
        $this->assertSame('unsupported', $bySlug['youtube']['compatibility']);
        $this->assertSame('unsupported', $bySlug['linkedin']['compatibility']);
        $this->assertSame('unsupported', $bySlug['twitter']['compatibility']);
        $this->assertSame('unsupported', $bySlug['threads']['compatibility']);

        // 2. Evaluate image_post with PNG against TikTok & YouTube
        $imgCheck = $this->actingAs($admin)->postJson(route('content.compatibility-check'), [
            'content_type' => 'image_post',
            'media_ids' => [$pngSlide->id],
            'default_caption' => 'Image check',
        ])->assertOk()->json('evaluations');

        $imgBySlug = collect($imgCheck)->keyBy(fn ($ev) => SocialAccount::find($ev['account_id'])?->platform_slug);
        $this->assertSame('manual_required', $imgBySlug['youtube']['compatibility']);
        $this->assertSame('youtube_community', $imgBySlug['youtube']['intended_format']);
        $this->assertNotEmpty($imgBySlug['tiktok']['errors']); // PNG blocked for TikTok Photo Mode
    }

    public function test_multi_account_same_platform_isolation_and_per_account_variant_persistence(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $igPrimary = $this->ensureConnectedLiveAccount('instagram');
        $igSecond = $this->ensureConnectedLiveAccount('instagram', [
            'force_new' => true,
            'account_name' => 'Fmmedia Lifestyle',
            'account_username' => '@fm_lifestyle',
        ]);

        $s1 = $this->createStoredImage($admin, 'slide1.jpg', 1080, 1350);
        $s2 = $this->createStoredImage($admin, 'slide2.jpg', 1080, 1350);

        $this->actingAs($admin)->post('/content', [
            'title' => 'Dual Instagram Carousel Launch',
            'content_type' => 'carousel',
            'default_caption' => 'Master broadcast copy',
            'default_hashtags' => '#Fmmedia',
            'target_account_ids' => [$igPrimary->id, $igSecond->id],
            'media_ids' => [$s2->id, $s1->id],
            'slide_meta' => [
                $s2->id => ['caption' => 'First visual slide', 'alt' => 'Slide A alt', 'crop_preset' => '4:5'],
                $s1->id => ['caption' => 'Second visual slide', 'alt' => 'Slide B alt', 'crop_preset' => '4:5'],
            ],
            'variants' => [
                "account_{$igPrimary->id}" => [
                    'custom_caption' => 'Newsroom primary copy override',
                    'custom_hashtags' => '#NewsroomPrimary',
                    'settings' => ['location' => 'New Delhi', 'first_comment' => 'Primary link in bio'],
                ],
                "account_{$igSecond->id}" => [
                    'custom_caption' => 'Lifestyle secondary voice override',
                    'custom_hashtags' => '#LifestyleCulture',
                    'settings' => ['location' => 'Mumbai', 'first_comment' => 'Lifestyle link in bio'],
                ],
            ],
            'action' => 'publish_now',
        ])->assertSessionHasNoErrors()->assertRedirect(route('publishing.queue'));

        $content = Content::where('title', 'Dual Instagram Carousel Launch')->firstOrFail();
        $this->assertSame('carousel', $content->content_type);
        $this->assertSame([$igPrimary->id, $igSecond->id], array_map('intval', $content->target_account_ids));
        $this->assertSame([$s2->id, $s1->id], $content->media->pluck('id')->all());

        $firstPivot = ContentMedia::where('content_id', $content->id)->where('media_asset_id', $s2->id)->firstOrFail();
        $this->assertSame('Slide A alt', $firstPivot->slide_meta['alt']);
        $this->assertSame('4:5', $firstPivot->slide_meta['crop_preset']);

        $v1 = ContentPlatformVariant::where('content_id', $content->id)->where('social_account_id', $igPrimary->id)->firstOrFail();
        $v2 = ContentPlatformVariant::where('content_id', $content->id)->where('social_account_id', $igSecond->id)->firstOrFail();
        $this->assertSame('Newsroom primary copy override', $v1->custom_caption);
        $this->assertSame('Lifestyle secondary voice override', $v2->custom_caption);

        $jobs = PublishingJob::where('content_id', $content->id)->orderBy('social_account_id')->get();
        $this->assertCount(2, $jobs);
        $this->assertSame([$igPrimary->id, $igSecond->id], $jobs->pluck('social_account_id')->all());
    }

    public function test_story_status_blocks_unsupported_channels_and_whatsapp_status_never_fakes_publish(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $ig = $this->ensureConnectedLiveAccount('instagram');
        $fb = $this->ensureConnectedLiveAccount('facebook');
        $wa = $this->ensureConnectedLiveAccount('whatsapp');
        $yt = $this->ensureConnectedLiveAccount('youtube');

        $storyImg = $this->createStoredImage($admin, 'vertical-story.jpg', 1080, 1920);

        // 1. Unsupported channel (YouTube Story) must be blocked by server validation
        $this->actingAs($admin)->post('/content', [
            'title' => 'Blocked Story For YouTube',
            'content_type' => 'story_status',
            'target_account_ids' => [$yt->id],
            'media_ids' => [$storyImg->id],
            'action' => 'publish_now',
        ])->assertSessionHasErrors('target_account_ids');

        // 2. Story + Dedicated WhatsApp Status across IG, FB & WA
        Queue::fake([PublishContentToSocialJob::class]);
        $this->actingAs($admin)->post('/content', [
            'title' => 'Breaking Story & Status Bulletin',
            'content_type' => 'story_status',
            'default_caption' => 'Swipe up for the evening briefing',
            'target_account_ids' => [$ig->id, $fb->id, $wa->id],
            'media_ids' => [$storyImg->id],
            'action' => 'publish_now',
        ])->assertSessionHasNoErrors();

        $content = Content::where('title', 'Breaking Story & Status Bulletin')->firstOrFail();

        Http::fake([
            "https://graph.facebook.com/v21.0/{$ig->account_id}/media" => Http::response(['id' => 'ig_story_cont_1'], 200),
            "https://graph.facebook.com/v21.0/{$ig->account_id}/media_publish" => Http::response(['id' => 'ig_story_pub_1'], 200),
            "https://graph.facebook.com/v21.0/{$fb->account_id}/photos" => Http::response(['id' => 'fb_photo_1'], 200),
            "https://graph.facebook.com/v21.0/{$fb->account_id}/photo_stories" => Http::response(['post_id' => 'fb_story_1'], 200),
            'https://graph.facebook.com/v21.0/*' => Http::response(['status_code' => 'FINISHED'], 200),
        ]);

        $manager = app(PublishingManager::class);
        foreach (PublishingJob::where('content_id', $content->id)->get() as $job) {
            $manager->executeJob($job);
        }

        // CRITICAL ASSERTION: WhatsApp Status NEVER sends a Cloud /messages broadcast!
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/messages'));

        $igJob = PublishingJob::where('content_id', $content->id)->where('platform_slug', 'instagram')->firstOrFail();
        $fbJob = PublishingJob::where('content_id', $content->id)->where('platform_slug', 'facebook')->firstOrFail();
        $waJob = PublishingJob::where('content_id', $content->id)->where('platform_slug', 'whatsapp')->firstOrFail();

        $this->assertSame('published', $igJob->status);
        $this->assertSame('published', $fbJob->status);

        // Honest manual workflow: remains awaiting operator confirmation
        $this->assertSame('manual_action_required', $waJob->status);
        $this->assertSame('manual', $waJob->delivery_mode);
        $this->assertSame('whatsapp_status', $waJob->intended_format);
        $this->assertNotEmpty($waJob->manual_instructions);
        $this->assertNull($waJob->manual_confirmed_at);
        $this->assertSame('partially_published', $content->fresh()->status);

        // Operator confirms WhatsApp Status publication explicitly in Publishing Queue
        $this->actingAs($admin)->postJson(route('publishing.complete-manual', $waJob), [
            'external_post_url' => 'https://fmmedia.in/status-proof/evening-brief',
        ])->assertOk()->assertJson(['success' => true]);

        $waJob->refresh();
        $this->assertSame('published', $waJob->status);
        $this->assertSame($admin->id, (int) $waJob->manual_confirmed_by);
        $this->assertNotNull($waJob->manual_confirmed_at);
        $this->assertSame('published', $content->fresh()->status);
    }

    public function test_video_thumbnail_upload_and_native_video_publishing_adapters(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $video = $this->createStoredVideo($admin, 'feature-reel.mp4', 42, true);

        // Upload captured video frame / custom cover image via new endpoint
        $coverFile = UploadedFile::fake()->image('captured_frame.jpg', 1080, 1920);
        $thumbRes = $this->actingAs($admin)
            ->postJson(route('media.thumbnail', $video), ['thumbnail' => $coverFile])
            ->assertOk()
            ->assertJson(['success' => true]);

        $thumbAssetId = $thumbRes->json('thumbnail_asset.id');
        $this->assertNotNull($thumbAssetId);
        $this->assertNotNull($video->fresh()->thumbnail_path);

        $ig = $this->ensureConnectedLiveAccount('instagram');
        $yt = $this->ensureConnectedLiveAccount('youtube');
        $li = $this->ensureConnectedLiveAccount('linkedin');
        $tw = $this->ensureConnectedLiveAccount('twitter');
        $tt = $this->ensureConnectedLiveAccount('tiktok');

        Queue::fake([PublishContentToSocialJob::class]);
        $this->actingAs($admin)->post('/content', [
            'title' => 'AI Studios Short Dispatch',
            'content_type' => 'video_post',
            'default_caption' => 'Watch how automated workflows scale video desks.',
            'default_hashtags' => '#AIShort',
            'thumbnail_media_id' => $thumbAssetId,
            'studio_meta' => ['video_trim' => ['start' => 2, 'end' => 38]],
            'target_account_ids' => [$ig->id, $yt->id, $li->id, $tw->id, $tt->id],
            'media_ids' => [$video->id],
            'variants' => [
                "account_{$yt->id}" => ['settings' => ['post_type' => 'shorts', 'privacy' => 'public']],
            ],
            'action' => 'publish_now',
        ])->assertSessionHasNoErrors();

        $content = Content::where('title', 'AI Studios Short Dispatch')->firstOrFail();

        Http::fake([
            // Instagram Reels
            "https://graph.facebook.com/v21.0/{$ig->account_id}/media" => Http::response(['id' => 'ig_reel_1'], 200),
            "https://graph.facebook.com/v21.0/{$ig->account_id}/media_publish" => Http::response(['id' => 'ig_reel_pub_1'], 200),
            'https://graph.facebook.com/v21.0/*' => Http::response(['status_code' => 'FINISHED'], 200),
            // YouTube Resumable + Thumbnail
            'https://www.googleapis.com/upload/youtube/v3/videos*' => Http::response([], 200, ['Location' => 'https://upload.youtube.example/session_99']),
            'https://upload.youtube.example/session_99' => Http::response(['id' => 'yt_vid_999'], 200),
            'https://www.googleapis.com/upload/youtube/v3/thumbnails/set*' => Http::response(['items' => [['default' => ['url' => 'ok']]]], 200),
            // LinkedIn Videos REST
            'https://api.linkedin.com/rest/videos?action=initializeUpload' => Http::response([
                'value' => [
                    'video' => 'urn:li:video:555',
                    'uploadToken' => 'tok_555',
                    'uploadInstructions' => [['uploadUrl' => 'https://upload.linkedin.example/vid_555']],
                ],
            ], 200),
            'https://upload.linkedin.example/vid_555' => Http::response('', 200, ['ETag' => '"etag-555"']),
            'https://api.linkedin.com/rest/videos?action=finalizeUpload' => Http::response([], 200),
            'https://api.linkedin.com/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:999']),
            // X API v2 Media + Tweet
            'https://api.x.com/2/media/upload' => Http::response(['data' => ['id' => 'x_media_777']], 200),
            'https://api.twitter.com/2/tweets' => Http::response(['data' => ['id' => 'tweet_777']], 201),
            // TikTok Video Init
            'https://open.tiktokapis.com/v2/post/publish/video/init*' => Http::response(['data' => ['publish_id' => 'tt_pub_333']], 200),
        ]);

        $manager = app(PublishingManager::class);
        foreach (PublishingJob::where('content_id', $content->id)->get() as $job) {
            $manager->executeJob($job);
        }

        Http::assertSent(fn ($r) => str_contains($r->url(), 'thumbnails/set') && str_contains($r->url(), 'videoId=yt_vid_999'));
        Http::assertSent(fn ($r) => $r->url() === 'https://api.twitter.com/2/tweets' && ($r['media']['media_ids'][0] ?? null) === 'x_media_777');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'rest/videos?action=finalizeUpload'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'tiktokapis.com/v2/post/publish/video/init/'));

        $this->assertSame('published', $content->fresh()->status);
    }

    public function test_carousel_and_tiktok_photo_validation_across_instagram_facebook_linkedin_and_youtube_community(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $ig = $this->ensureConnectedLiveAccount('instagram');
        $fb = $this->ensureConnectedLiveAccount('facebook');
        $li = $this->ensureConnectedLiveAccount('linkedin');
        $yt = $this->ensureConnectedLiveAccount('youtube');
        $tt = $this->ensureConnectedLiveAccount('tiktok');

        $jpg1 = $this->createStoredImage($admin, 'card1.jpg', 1080, 1080);
        $jpg2 = $this->createStoredImage($admin, 'card2.jpg', 1080, 1080);

        Queue::fake([PublishContentToSocialJob::class]);
        $this->actingAs($admin)->post('/content', [
            'title' => 'Multi-Platform Photo Carousel',
            'content_type' => 'carousel',
            'default_caption' => 'Swipe through all key highlights.',
            'target_account_ids' => [$ig->id, $fb->id, $li->id, $yt->id, $tt->id],
            'media_ids' => [$jpg1->id, $jpg2->id],
            'action' => 'publish_now',
        ])->assertSessionHasNoErrors();

        $content = Content::where('title', 'Multi-Platform Photo Carousel')->firstOrFail();

        Http::fake([
            "https://graph.facebook.com/v21.0/{$ig->account_id}/media" => Http::sequence()
                ->push(['id' => 'ig_child_1'], 200)
                ->push(['id' => 'ig_child_2'], 200)
                ->push(['id' => 'ig_carousel_parent'], 200),
            "https://graph.facebook.com/v21.0/{$ig->account_id}/media_publish" => Http::response(['id' => 'ig_car_post_1'], 200),
            "https://graph.facebook.com/v21.0/{$fb->account_id}/photos" => Http::sequence()
                ->push(['id' => 'fb_p1'], 200)
                ->push(['id' => 'fb_p2'], 200),
            "https://graph.facebook.com/v21.0/{$fb->account_id}/feed" => Http::response(['id' => 'fb_car_post_1'], 200),
            'https://graph.facebook.com/v21.0/*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://api.linkedin.com/rest/images?action=initializeUpload' => Http::sequence()
                ->push(['value' => ['image' => 'urn:li:image:1', 'uploadUrl' => 'https://upload.linkedin.example/img1']], 200)
                ->push(['value' => ['image' => 'urn:li:image:2', 'uploadUrl' => 'https://upload.linkedin.example/img2']], 200),
            'https://upload.linkedin.example/*' => Http::response('', 200),
            'https://api.linkedin.com/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:ugcPost:carousel1']),
            'https://open.tiktokapis.com/v2/post/publish/content/init*' => Http::response(['data' => ['publish_id' => 'tt_photo_1']], 200),
        ]);

        $manager = app(PublishingManager::class);
        foreach (PublishingJob::where('content_id', $content->id)->get() as $job) {
            $manager->executeJob($job);
        }

        Http::assertSent(fn ($r) => str_contains($r->url(), 'tiktokapis.com/v2/post/publish/content/init/') && ($r['media_type'] ?? null) === 'PHOTO');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/feed') && count($r['attached_media'] ?? []) === 2);

        $ytJob = PublishingJob::where('content_id', $content->id)->where('platform_slug', 'youtube')->firstOrFail();
        $this->assertSame('manual_action_required', $ytJob->status);
        $this->assertSame('youtube_community_carousel', $ytJob->intended_format);
        $this->assertSame('partially_published', $content->fresh()->status);

        // Also confirm TikTok Photo API strictly rejects PNG if passed directly
        $png = $this->createStoredImage($admin, 'unsupported.png', 1080, 1080);
        $pngContent = Content::create([
            'user_id' => $admin->id,
            'content_type' => 'image_post',
            'title' => 'PNG Test For TikTok',
            'default_caption' => 'Testing PNG validation',
            'target_platforms' => ['tiktok'],
            'target_account_ids' => [$tt->id],
            'status' => 'publishing',
        ]);
        ContentMedia::create(['content_id' => $pngContent->id, 'media_asset_id' => $png->id, 'sort_order' => 0]);
        $pngJob = PublishingJob::create([
            'content_id' => $pngContent->id,
            'social_account_id' => $tt->id,
            'platform_slug' => 'tiktok',
            'status' => 'processing',
        ]);
        $ttResult = app(TikTokService::class)->publish($tt, $pngContent->fresh(['media']), $pngJob);
        $this->assertFalse($ttResult['success']);
        $this->assertStringContainsString('JPEG/WebP', $ttResult['error']);
    }
}
