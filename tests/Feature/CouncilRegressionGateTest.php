<?php

namespace Tests\Feature;

use App\Jobs\TrimMediaJob;
use App\Models\BlogPost;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Social\MediaProcessor;
use App\Support\ShellCache;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CouncilRegressionGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_role_dashboards_render_accurate_metrics_and_chart_series(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $account = SocialAccount::firstOrFail();
        $content = Content::firstOrFail();

        PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $account->id,
            'platform_slug' => $account->platform_slug,
            'delivery_mode' => 'api',
            'status' => 'published',
            'scheduled_at' => now()->subDays(2),
            'published_at' => now()->subDays(2),
        ]);

        PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $account->id,
            'platform_slug' => $account->platform_slug,
            'delivery_mode' => 'api',
            'status' => 'failed',
            'scheduled_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $saResponse = $this->actingAs($superAdmin)->get('/dashboard');
        $saResponse->assertStatus(200);
        $saResponse->assertViewHas('chartDates', fn ($dates) => count($dates) === 7);
        $saResponse->assertViewHas('chartPublished', fn ($series) => collect($series)->sum() >= 1);
        $saResponse->assertViewHas('chartFailed', fn ($series) => collect($series)->sum() >= 1);

        $adResponse = $this->actingAs($admin)->get('/dashboard');
        $adResponse->assertStatus(200);
        $adResponse->assertViewHas('chartDates', fn ($dates) => count($dates) === 7);
        $adResponse->assertViewHas('chartPublished', fn ($series) => collect($series)->sum() >= 1);

        $crResponse = $this->actingAs($creator)->get('/dashboard');
        $crResponse->assertStatus(200);
        $crResponse->assertSee('Idea Spark');

        // Verify database-backed cache hits with serializable_classes=false never produce __PHP_Incomplete_Class
        config(['cache.default' => 'database', 'cache.serializable_classes' => false]);
        Cache::forgetDriver(['database']);

        // Prime cache (request 1) and serve from serialized DB cache (request 2)
        $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);

        // Ensure self-healing recovery even if a legacy serialized Collection payload sits in cache
        $ver = ShellCache::dashboardVersion();
        Cache::put("shell:dashboard:prim:v{$ver}:super_admin_metrics", [
            'chartDates' => collect(['Mon']),
            'chartPublished' => collect([1]),
            'chartFailed' => collect([0]),
        ], 60);
        $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200);

        config(['cache.default' => 'array']);
        Cache::forgetDriver(['array']);
    }

    public function test_role_gated_navigation_routes_enforce_permissions(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $this->actingAs($creator)->get('/settings/general')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/integrations')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/storage')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/system')->assertStatus(403);
        $this->actingAs($creator)->get('/team')->assertStatus(403);
        $this->actingAs($creator)->get('/activity-logs')->assertStatus(403);

        $this->actingAs($creator)->get('/settings/account')->assertStatus(200);
        $this->actingAs($creator)->get('/content/create')->assertStatus(200);
        $this->actingAs($creator)->get('/media')->assertStatus(200);
        $this->actingAs($creator)->get('/publishing/queue')->assertStatus(200);
        $this->actingAs($creator)->get('/manage/blogs')->assertStatus(200);
    }

    public function test_composer_and_blog_routes_preserve_full_payload_roundtrip(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $account = SocialAccount::where('connection_status', 'connected')->firstOrFail();

        $this->actingAs($admin)->get('/content/create')->assertStatus(200);

        $storeRes = $this->actingAs($admin)->post('/content', [
            'title' => 'Council Gate Draft',
            'content_type' => 'image_post',
            'default_caption' => 'Regression gate test caption',
            'default_hashtags' => '#Fmmedia #Test',
            'target_account_ids' => [$account->id],
            'action' => 'draft',
            'variants' => [
                'account_'.$account->id => [
                    'custom_caption' => 'Tailored account caption',
                ],
            ],
        ]);
        $storeRes->assertRedirect();

        $saved = Content::where('title', 'Council Gate Draft')->firstOrFail();
        $this->assertSame('image_post', $saved->content_type);
        $this->assertDatabaseHas('content_platform_variants', [
            'content_id' => $saved->id,
            'social_account_id' => $account->id,
            'custom_caption' => 'Tailored account caption',
        ]);

        $this->actingAs($admin)->get("/content/{$saved->id}/edit")->assertStatus(200);

        $this->actingAs($admin)->get('/manage/blogs/create')->assertStatus(200);
        $blog = BlogPost::first();
        if ($blog) {
            $this->actingAs($admin)->get("/manage/blogs/{$blog->id}/edit")->assertStatus(200);
        }
    }

    public function test_publishing_queue_status_endpoint_returns_expected_json_contract(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        $res = $this->actingAs($admin)->getJson('/publishing/queue/status');
        $res->assertStatus(200)->assertJsonStructure([
            'success',
            'jobs',
            'stats' => ['queued', 'processing', 'scheduled', 'manual_pending', 'due'],
            'server_time',
        ]);
    }

    public function test_public_marketing_pages_render_without_regression(): void
    {
        Storage::fake('public');

        foreach (['/', '/work', '/videos', '/blogs', '/privacy-policy', '/terms-and-conditions'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_shell_cache_serves_warm_counts_and_invalidates_on_content_writes(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        $before = ShellCache::globalCounts();
        Content::create([
            'user_id' => $admin->id,
            'title' => 'Pending Invalidation Check',
            'default_caption' => 'Testing cache busting',
            'status' => 'submitted',
            'target_platforms' => ['instagram'],
        ]);

        $after = ShellCache::globalCounts();
        $this->assertSame($before['pending_count'] + 1, $after['pending_count']);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->get('/content')->assertStatus(200);
        $firstQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($admin)->get('/content')->assertStatus(200);
        $secondQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan($firstQueries, $secondQueries);
    }

    public function test_settings_async_json_endpoints_return_structured_responses(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        $this->actingAs($superAdmin)->postJson('/settings/account/profile', [
            'name' => 'Irfan Manzoor',
            'role_title' => 'Executive Producer',
            'timezone' => 'Asia/Kolkata',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($superAdmin)->postJson('/settings/general', [
            'app_name' => 'Fmmedia',
            'company_name' => 'Fmmedia Network India Pvt. Ltd.',
            'company_email' => 'desk@fmmedia.in',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'login_max_attempts' => 5,
            'login_lockout_minutes' => 1,
            'enforce_strong_passwords' => '1',
            'auto_approve_creator_content' => '0',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($superAdmin)->postJson('/settings/content/policy', [
            'max_upload_size_mb' => 120,
            'auto_append_brand_hashtags' => '1',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($superAdmin)->postJson('/settings/notifications', [
            'notify_on_submission' => '1',
            'notify_on_approval' => '1',
            'notify_on_failure' => '1',
            'escalation_email' => 'alerts@fmmedia.in',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($superAdmin)->postJson('/settings/integrations/facebook', [
            'client_id' => 'fb_test_client_123',
            'client_secret' => 'fb_test_secret_456',
        ])->assertStatus(200)->assertJson(['success' => true, 'configured' => true]);

        $this->actingAs($superAdmin)->postJson('/settings/storage', [
            'enabled' => '1',
        ])->assertStatus(422)->assertJsonStructure(['success', 'message', 'errors']);

        $this->actingAs($superAdmin)->postJson('/settings/storage', [
            'enabled' => '1',
            'account_id' => 'cf_acc_async_test',
            'access_key_id' => 'r2_key_test',
            'secret_access_key' => 'r2_secret_test',
            'bucket' => 'fmmedia-async',
            'public_url' => 'https://cdn.fmmedia.in',
            'quota_gb' => 10,
        ])->assertStatus(200)->assertJson(['success' => true, 'enabled' => true]);
    }

    public function test_composer_gates_video_trim_when_ffmpeg_unavailable_and_strips_trim_metadata(): void
    {
        Bus::fake([TrimMediaJob::class]);
        config(['services.ffmpeg.enabled' => false]);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $youtube = SocialAccount::where('platform_slug', 'youtube')->firstOrFail();
        $video = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'clip.mp4',
            'original_name' => 'clip.mp4',
            'disk' => 'public',
            'path' => 'media/videos/clip.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 1048576,
            'duration_seconds' => 30,
        ]);

        $createHtml = $this->actingAs($admin)->get('/content/create')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('FFmpeg clip trim window', $createHtml);

        $this->actingAs($admin)->post('/content', [
            'title' => 'No FFmpeg Video Draft',
            'content_type' => 'video_post',
            'default_caption' => 'Testing gate without binary',
            'media_ids' => [$video->id],
            'target_account_ids' => [$youtube->id],
            'action' => 'draft',
            'studio_meta' => [
                'story_focus' => 'story',
                'video_trim' => ['start' => 1, 'end' => 10],
            ],
        ])->assertRedirect();

        Bus::assertNotDispatched(TrimMediaJob::class);

        $saved = Content::where('title', 'No FFmpeg Video Draft')->firstOrFail();
        $this->assertArrayNotHasKey('video_trim', $saved->studio_meta ?? []);
    }

    public function test_composer_dispatches_trim_media_job_when_ffmpeg_available(): void
    {
        Bus::fake([TrimMediaJob::class]);
        $mockProcessor = \Mockery::mock(MediaProcessor::class);
        $mockProcessor->shouldReceive('hasFfmpeg')->andReturn(true);
        $this->app->instance(MediaProcessor::class, $mockProcessor);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $youtube = SocialAccount::where('platform_slug', 'youtube')->firstOrFail();
        $video = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'clip_ready.mp4',
            'original_name' => 'clip_ready.mp4',
            'disk' => 'public',
            'path' => 'media/videos/clip_ready.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 2097152,
            'duration_seconds' => 40,
        ]);

        $createHtml = $this->actingAs($admin)->get('/content/create')->assertStatus(200)->getContent();
        $this->assertStringContainsString('FFmpeg clip trim window', $createHtml);

        $this->actingAs($admin)->post('/content', [
            'title' => 'FFmpeg Trim Enabled Draft',
            'content_type' => 'video_post',
            'default_caption' => 'Testing trim dispatch',
            'media_ids' => [$video->id],
            'target_account_ids' => [$youtube->id],
            'action' => 'draft',
            'studio_meta' => [
                'video_trim' => ['start' => 2, 'end' => 12],
            ],
        ])->assertRedirect();

        $saved = Content::where('title', 'FFmpeg Trim Enabled Draft')->firstOrFail();
        $this->assertEquals(['start' => 2.0, 'end' => 12.0], $saved->studio_meta['video_trim'] ?? null);

        Bus::assertDispatched(TrimMediaJob::class, function (TrimMediaJob $job) use ($saved, $video) {
            return $job->contentId === $saved->id
                && $job->mediaAssetId === $video->id
                && $job->startSeconds === 2.0
                && $job->endSeconds === 12.0;
        });
    }

    public function test_role_permissions_matrix_endpoint_enforces_super_admin_only_and_syncs_permissions(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $creatorRole = Role::where('name', 'Creator')->firstOrFail();
        $superRole = Role::where('name', 'Super Admin')->firstOrFail();
        $perm = Permission::orderBy('name')->firstOrFail();

        $this->actingAs($creator)->postJson("/team/roles/{$creatorRole->id}/permissions", [
            'permissions' => [$perm->name],
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson("/team/roles/{$creatorRole->id}/permissions", [
            'permissions' => [$perm->name],
        ])->assertStatus(403);

        $this->actingAs($superAdmin)->postJson("/team/roles/{$superRole->id}/permissions", [
            'permissions' => [$perm->name],
        ])->assertStatus(422);

        $this->actingAs($superAdmin)->postJson("/team/roles/{$creatorRole->id}/permissions", [
            'permissions' => [$perm->name],
        ])->assertStatus(200)->assertJson([
            'success' => true,
            'permissions' => [$perm->name],
        ]);

        $this->assertTrue($creatorRole->fresh()->hasPermissionTo($perm->name));
    }

    public function test_content_studio_renders_six_step_workflow_with_separate_preview_and_publish_steps(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $html = $this->actingAs($creator)->get('/content/create')->assertStatus(200)->getContent();

        $this->assertStringContainsString('studioStep === 1', $html);
        $this->assertStringContainsString('studioStep === 2', $html);
        $this->assertStringContainsString('studioStep === 3', $html);
        $this->assertStringContainsString('studioStep === 4', $html);
        $this->assertStringContainsString('studioStep === 5', $html);
        $this->assertStringContainsString('studioStep === 6', $html);
    }
}
