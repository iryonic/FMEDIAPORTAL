<?php

namespace Tests\Feature;

use App\Jobs\PublishContentToSocialJob;
use App\Models\BlogPost;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialAnalytic;
use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SiteContentManager;
use App\Services\Social\Platforms\LinkedInService;
use App\Services\Social\Platforms\XService;
use App\Services\Social\PublishingManager;
use App\Services\Social\R2StorageManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_blog_sanitizer_blocks_fm_root_xss_bypass_and_future_posts_stay_hidden(): void
    {
        $clean = BlogPost::sanitizeRichBody(
            '<p>Lead</p><script id="fm-root">alert(1)</script><img id="fm-root" src="javascript:alert(2)"><a href="//evil.com/phish">phish</a>'
        );

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('//evil.com', $clean);

        // Future-scheduled blog article must not appear on public blog listing or show page
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Embargoed Future Story',
            'slug' => 'embargoed-future-story',
            'body' => '<p>Embargoed copy</p>',
            'status' => 'published',
            'published_at' => now()->addDays(3),
        ]);

        $this->get('/blogs')->assertStatus(200)->assertDontSee('Embargoed Future Story');
        $this->get('/blogs/embargoed-future-story')->assertStatus(404);

        // Soft-deleted blog slug reuse must not cause duplicate-key 500 error
        $deleted = BlogPost::where('slug', 'embargoed-future-story')->firstOrFail();
        $deleted->delete();

        $this->actingAs($admin)->post('/manage/blogs', [
            'title' => 'Embargoed Future Story',
            'body' => 'Fresh body paragraph with plenty of characters to pass validation.',
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('blog_posts', [
            'title' => 'Embargoed Future Story',
            'slug' => 'embargoed-future-story-2',
        ]);
    }

    public function test_cms_blocks_javascript_urls_and_public_home_never_leaks_private_uploads(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'confidential-internal-embargo.jpg',
            'original_name' => 'confidential-internal-embargo.jpg',
            'disk' => 'public',
            'path' => 'media/images/confidential-internal-embargo.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 12345,
        ]);

        $this->get('/')->assertStatus(200)->assertDontSee('confidential-internal-embargo.jpg');

        $this->assertNull(SiteContentManager::sanitizeSafeUrl('javascript:alert(document.cookie)'));
        $this->assertNull(SiteContentManager::sanitizeSafeUrl('//attacker.test/evil.jpg'));

        $this->actingAs($admin)->put('/manage/site', [
            'app_name' => 'Fmmedia',
            'company_name' => 'Fmmedia Network',
            'company_email' => 'desk@fmmedia.in',
            'site_footer_tagline' => 'Tagline',
            'site_footer_copyright' => 'Fmmedia',
            'site_work_title_main' => 'Our',
            'site_work_title_accent' => 'Work',
            'site_videos_title_main' => 'Our',
            'site_videos_title_accent' => 'Videos',
            'site_journal_title_main' => 'Our',
            'site_journal_title_accent' => 'Journal',
            'site_hero_line_1' => 'Line 1',
            'site_hero_line_2' => 'Line 2',
            'site_hero_line_3' => 'Line 3',
            'site_hero_subtitle' => 'Subtitle',
            'site_hero_cta_primary' => 'Work',
            'site_hero_cta_secondary' => 'Watch',
            'site_about_title_1' => 'About',
            'site_about_title_2' => 'Studio',
            'site_about_kicker' => 'About',
            'site_about_lead' => 'Lead',
            'site_about_body' => 'Body',
            'site_about_focus_label' => 'Focus',
            'site_about_focus_value' => 'Digital',
            'site_about_workflow_label' => 'Workflow',
            'site_about_workflow_value' => 'Multi-platform',
            'site_services_title' => 'Services',
            'site_services_intro' => 'Intro',
            'services' => [
                ['title' => 'Svc', 'description' => 'Desc', 'cta_label' => 'Go', 'link_url' => 'javascript:alert(1)'],
            ],
            'site_work_section_title_main' => 'Work',
            'site_work_section_title_accent' => 'Showcase',
            'site_work_section_cta' => 'All',
            'site_videos_section_title' => 'Videos',
            'site_videos_section_cta' => 'Watch',
            'site_stats_title' => 'Stats',
            'site_stat_1_label' => '1',
            'site_stat_2_label' => '2',
            'site_stat_3_label' => '3',
            'site_stat_4_label' => '4',
            'site_process_title_1' => 'Our',
            'site_process_title_2' => 'Process',
            'site_process_intro' => 'Process intro',
            'process_stages' => [
                ['num' => '01', 'title' => 'Plan', 'description' => 'Plan step'],
            ],
            'site_testimonials_title' => 'Testimonials',
            'site_studio_title_1' => 'The',
            'site_studio_title_2' => 'Studio',
            'site_studio_intro' => 'Studio intro',
            'site_studio_cta_url' => 'javascript:alert(2)',
            'site_studio_team_title' => 'Team',
            'site_studio_journal_title' => 'Journal',
            'site_studio_journal_cta' => 'Read',
            'site_contact_title_1' => 'Start',
            'site_contact_title_2' => 'Project',
            'site_contact_body' => 'Contact body',
        ])->assertSessionHasErrors(['services.0.link_url', 'site_studio_cta_url']);
    }

    public function test_upload_pipeline_blocks_svg_xss_and_polyglot_client_extensions(): void
    {
        Storage::fake('public');
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        // SVG XSS disguised as .jpg in chunked upload must fail with 422
        $svgChunk = UploadedFile::fake()->createWithContent(
            'evil.jpg',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'
        );
        $this->actingAs($creator)->postJson('/media/upload-chunk', [
            'upload_id' => 'svg_xss_test_01',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'evil.jpg',
            'mime_type' => 'image/jpeg',
            'total_size' => strlen('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'),
            'chunk' => $svgChunk,
        ])->assertStatus(422);

        // GIF polyglot named .html in standard upload must fail validation cleanly
        $htmlGif = UploadedFile::fake()->createWithContent('payload.html', "GIF89a<script>alert(1)</script>");
        $this->actingAs($creator)->postJson('/media/upload', [
            'files' => [$htmlGif],
        ])->assertStatus(422);

        $this->assertDatabaseMissing('media_assets', ['original_name' => 'evil.jpg']);
        $this->assertDatabaseMissing('media_assets', ['original_name' => 'payload.html']);
    }

    public function test_r2_purge_protects_public_site_settings_and_blocks_ssrf_endpoints(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        Storage::fake('r2');

        // SSRF attempts blocked on storage test and update
        $this->actingAs($superAdmin)->postJson('/settings/storage/test', [
            'endpoint' => 'https://127.0.0.1:9000',
            'bucket' => 'test',
            'access_key_id' => 'k',
            'secret_access_key' => 's',
        ])->assertStatus(422);

        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'endpoint' => 'https://169.254.169.254/latest/meta-data',
            'bucket' => 'test',
            'access_key_id' => 'k',
            'secret_access_key' => 's',
            'public_url' => 'https://media.fmmedia.in',
        ])->assertSessionHasErrors('endpoint');

        // R2 asset used inside public_site system settings must NEVER be purged after social publishing
        Storage::disk('r2')->put('media/images/site-hero.jpg', 'hero-bytes');
        $heroAsset = MediaAsset::create([
            'user_id' => $creator->id,
            'filename' => 'site-hero.jpg',
            'original_name' => 'site-hero.jpg',
            'disk' => 'r2',
            'path' => 'media/images/site-hero.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 10240,
            'usage_count' => 1,
        ]);

        SiteContentManager::set('site_hero_image', 'https://media.fmmedia.in/media/images/site-hero.jpg', 'public_site');

        $post = Content::create([
            'user_id' => $creator->id,
            'title' => 'Hero Feature Post',
            'default_caption' => 'Hero launch',
            'status' => 'published',
            'published_at' => now(),
            'target_platforms' => ['twitter'],
        ]);
        $post->media()->attach($heroAsset->id, ['sort_order' => 0]);

        $result = app(R2StorageManager::class)->purgePublishedMedia(manualSweep: true);
        $this->assertSame(0, $result['purged_count']);
        $this->assertNull($heroAsset->fresh()->purged_at);
        Storage::disk('r2')->assertExists('media/images/site-hero.jpg');
    }

    public function test_oauth_state_s256_pkce_and_refresh_token_decryption(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        // CSRF OAuth state mismatch must reject callback cleanly
        $this->actingAs($superAdmin)->get('/social/oauth/linkedin/callback?code=abc&state=forged_state')
            ->assertRedirect(route('social.accounts'))
            ->assertSessionHas('error');

        // XService uses S256 PKCE instead of plain/'challenge'
        SystemSetting::set('oauth_twitter', [
            'client_id' => 'x_client_test',
            'client_secret' => 'x_secret_test',
            'redirect_uri' => 'https://fmmedianetwork.com/social/oauth/twitter/callback',
        ], 'integrations', isEncrypted: true);

        $authUrl = app(XService::class)->getOAuthRedirectUrl('state_xyz');
        $this->assertStringContainsString('code_challenge_method=S256', $authUrl);
        $this->assertStringNotContainsString('code_challenge=challenge', $authUrl);

        // LinkedIn refresh uses refresh_token (NOT access_token) and persists rotated refresh_token
        SystemSetting::set('oauth_linkedin', [
            'client_id' => 'li_client_test',
            'client_secret' => 'li_secret_test',
            'redirect_uri' => 'https://fmmedianetwork.com/social/oauth/linkedin/callback',
        ], 'integrations', isEncrypted: true);

        Http::fake([
            'https://www.linkedin.com/oauth/v2/accessToken' => Http::response([
                'access_token' => 'new_li_access_999',
                'refresh_token' => 'rotated_li_refresh_999',
                'expires_in' => 5184000,
            ], 200),
        ]);

        $liAccount = SocialAccount::where('platform_slug', 'linkedin')->firstOrFail();
        $liAccount->setAccessTokenEncrypted('old_access_only_111');
        $liAccount->setRefreshTokenEncrypted('real_refresh_secret_222');
        $liAccount->save();

        $ok = app(LinkedInService::class)->refreshToken($liAccount);
        $this->assertTrue($ok);

        Http::assertSent(fn ($req) => ($req['refresh_token'] ?? '') === 'real_refresh_secret_222');
        $this->assertSame('new_li_access_999', $liAccount->fresh()->decrypted_token);
        $this->assertSame('rotated_li_refresh_999', $liAccount->fresh()->decrypted_refresh_token);
    }

    public function test_scheduled_dispatch_soft_delete_safety_and_retry_failed_jobs(): void
    {
        Queue::fake([PublishContentToSocialJob::class]);

        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $twitter = SocialAccount::where('platform_slug', 'twitter')->firstOrFail();

        // Due scheduled job gets claimed & dispatched by scheduler command
        $dueContent = Content::create([
            'user_id' => $superAdmin->id,
            'title' => 'Due Scheduled Broadcast',
            'default_caption' => 'Scheduled time arrived',
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinutes(5),
            'target_platforms' => ['twitter'],
        ]);
        $dueJob = PublishingJob::create([
            'content_id' => $dueContent->id,
            'social_account_id' => $twitter->id,
            'platform_slug' => 'twitter',
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinutes(5),
        ]);

        Artisan::call('publishing:dispatch-scheduled');

        $this->assertSame('queued', $dueJob->fresh()->status);
        $this->assertSame('publishing', $dueContent->fresh()->status);
        Queue::assertPushed(PublishContentToSocialJob::class);

        // Soft-deleting content cancels active jobs cleanly and executeJob handles orphaned content gracefully
        $this->actingAs($superAdmin)->delete("/content/{$dueContent->id}")->assertRedirect(route('content.index'));
        $this->assertSame('cancelled', $dueJob->fresh()->status);

        $orphanedRes = app(PublishingManager::class)->executeJob($dueJob->fresh());
        $this->assertFalse($orphanedRes['success']);

        // Failed job retry endpoint resets attempts and dispatches job
        $failedJob = PublishingJob::where('status', 'failed')->firstOrFail();
        $failedJob->update(['attempts' => 3]);

        $this->actingAs($superAdmin)->post('/settings/system/retry-failed-jobs')->assertSessionHasNoErrors();
        $this->assertSame('queued', $failedJob->fresh()->status);
        $this->assertSame(0, $failedJob->fresh()->attempts);
    }

    public function test_rbac_sole_super_admin_protection_csv_escaping_and_secret_hiding(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $otherDraft = Content::create([
            'user_id' => $superAdmin->id,
            'title' => 'Confidential Executive Draft',
            'default_caption' => 'Top secret embargo notes',
            'internal_notes' => 'CONFIDENTIAL EMBARGO UNTIL FRIDAY',
            'status' => 'draft',
            'target_platforms' => ['linkedin'],
        ]);

        // Creator blocked from analytics, failed queue, and duplicating another user's draft
        $this->actingAs($creator)->get('/analytics')->assertStatus(403);
        $this->actingAs($creator)->get('/analytics/reports')->assertStatus(403);
        $this->actingAs($creator)->get('/publishing/failed')->assertStatus(403);
        $this->actingAs($creator)->get("/content/create?duplicate_from={$otherDraft->id}")->assertStatus(403);

        // Sole Super Admin cannot demote or delete themselves
        $this->actingAs($superAdmin)->put("/team/{$superAdmin->id}", [
            'name' => $superAdmin->name,
            'email' => $superAdmin->email,
            'role' => 'Creator',
            'status' => 'active',
        ])->assertSessionHas('error');
        $this->assertTrue($superAdmin->fresh()->hasRole('Super Admin'));

        $this->actingAs($superAdmin)->delete("/team/{$superAdmin->id}")->assertSessionHas('error');

        // Malformed ?role[] query on /team does not throw 500
        $this->actingAs($superAdmin)->get('/team?role=NonExistentRole')->assertStatus(200);

        // CSV Formula injection escaping
        $maliciousAccount = SocialAccount::where('platform_slug', 'twitter')->firstOrFail();
        $maliciousAccount->update(['account_name' => '=CMD|\' /C calc\'!A0']);
        $todayMetric = SocialAnalytic::where('social_account_id', $maliciousAccount->id)
            ->whereDate('date', now()->toDateString())
            ->first();
        if ($todayMetric) {
            $todayMetric->update([
                'platform_slug' => 'twitter',
                'impressions' => 500,
                'reach' => 400,
                'engagement' => 50,
                'likes' => 30,
                'comments' => 10,
                'shares' => 10,
            ]);
        } else {
            SocialAnalytic::create([
                'social_account_id' => $maliciousAccount->id,
                'date' => now()->startOfDay(),
                'platform_slug' => 'twitter',
                'impressions' => 500,
                'reach' => 400,
                'engagement' => 50,
                'likes' => 30,
                'comments' => 10,
                'shares' => 10,
            ]);
        }

        $csvRes = $this->actingAs($superAdmin)->get('/analytics/reports');
        $csvRes->assertStatus(200);
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString("'=CMD", $csvBody);

        // Model secret redaction checks
        $platform = SocialPlatform::firstOrFail();
        $platform->setCredentialsEncrypted(['client_secret' => 'secret_123']);
        $platform->save();
        $this->assertArrayNotHasKey('credentials', $platform->toArray());

        $encryptedSetting = SystemSetting::set('test_secret_key', ['api_key' => 'shh'], 'security', isEncrypted: true);
        $this->assertSame('[REDACTED]', $encryptedSetting->toArray()['value']);
    }
}
