<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Models\PortfolioProject;
use App\Models\User;
use App\Models\VideoShowcase;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryAndUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    public function test_advanced_media_library_supports_video_and_reel_uploads_filters_metadata_and_bulk(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();
        $folder = MediaFolder::firstOrFail();

        // Direct AJAX multi-file upload of an image + a vertical 9:16 reel MP4
        $image = UploadedFile::fake()->image('campaign-banner.jpg', 1200, 675);
        $reel = UploadedFile::fake()->create('studio-reel.mp4', 2048, 'video/mp4');

        $uploadRes = $this->actingAs($creator)->postJson('/media/upload', [
            'files' => [$image, $reel],
            'folder_id' => $folder->id,
            'asset_kind' => 'reel',
            'tags' => 'launch, vertical',
        ]);

        $uploadRes->assertStatus(200)
            ->assertJson(['success' => true]);

        $uploadedReel = MediaAsset::where('original_name', 'studio-reel.mp4')->firstOrFail();
        $this->assertTrue($uploadedReel->is_video);
        $this->assertTrue($uploadedReel->is_reel);
        $this->assertFalse($uploadedReel->has_thumbnail_image);
        Storage::disk('public')->assertExists($uploadedReel->path);

        // Filtering /media by type=reel and sort=largest
        $this->actingAs($creator)->get('/media?type=reel&sort=largest')
            ->assertStatus(200)
            ->assertSee('studio-reel.mp4');

        // Metadata update (PATCH /media/{asset})
        $this->actingAs($creator)->patch("/media/{$uploadedReel->id}", [
            'original_name' => 'Studio Reel Master Cut.mp4',
            'alt_text' => '9:16 vertical reel cut',
            'folder_id' => $folder->id,
            'tags' => 'reel, master',
            'mark_as_reel' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Studio Reel Master Cut.mp4', $uploadedReel->fresh()->original_name);

        // Bulk move & bulk delete unused
        $imageAsset = MediaAsset::where('original_name', 'campaign-banner.jpg')->firstOrFail();
        $this->actingAs($admin)->post('/media/bulk', [
            'action' => 'move',
            'asset_ids' => [$imageAsset->id],
            'target_folder_id' => $folder->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/media/bulk', [
            'action' => 'delete',
            'asset_ids' => [$imageAsset->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('media_assets', ['id' => $imageAsset->id]);
    }

    public function test_direct_system_uploads_work_across_content_portfolio_videos_and_blogs(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();

        // 1. Direct video upload inside Content Studio post creation
        $directPostVideo = UploadedFile::fake()->create('social-reel-direct.mov', 1500, 'video/quicktime');
        $this->actingAs($admin)->post('/content', [
            'title' => 'Direct Upload Post With Reel',
            'default_caption' => 'Shot straight to studio queue.',
            'target_platforms' => ['instagram', 'tiktok'],
            'action' => 'draft',
            'direct_files' => [$directPostVideo],
        ])->assertSessionHasNoErrors();

        $post = Content::where('title', 'Direct Upload Post With Reel')->firstOrFail();
        $this->assertCount(1, $post->media);
        $this->assertSame('social-reel-direct.mov', $post->media->first()->original_name);

        // 2. Direct cover upload inside Portfolio creation
        $portfolioCover = UploadedFile::fake()->image('portfolio-shoot.jpg', 1600, 1000);
        $this->actingAs($admin)->post('/manage/portfolio', [
            'title' => 'Direct Uploaded Portfolio Case',
            'client_name' => 'Studio Client',
            'discipline' => 'Brand Campaign',
            'summary' => 'Direct uploaded hero visual campaign.',
            'status' => 'published',
            'cover_file' => $portfolioCover,
        ])->assertSessionHasNoErrors();

        $project = PortfolioProject::where('title', 'Direct Uploaded Portfolio Case')->firstOrFail();
        $this->assertNotNull($project->media_asset_id);
        Storage::disk('public')->assertExists($project->mediaAsset->path);

        // 3. Direct video/reel + poster upload inside Videos Showcase creation
        $showcaseReel = UploadedFile::fake()->create('hero-vertical-reel.webm', 1800, 'video/webm');
        $showcasePoster = UploadedFile::fake()->image('reel-poster.png', 1080, 1920);
        $this->actingAs($admin)->post('/manage/videos', [
            'title' => 'Direct Uploaded Studio Reel',
            'category_label' => 'Reel (9:16)',
            'duration' => '00:38',
            'status' => 'published',
            'video_file' => $showcaseReel,
            'thumbnail_file' => $showcasePoster,
        ])->assertSessionHasNoErrors();

        $video = VideoShowcase::where('title', 'Direct Uploaded Studio Reel')->firstOrFail();
        $this->assertNotNull($video->media_asset_id);
        $this->assertNotNull($video->thumbnail_asset_id);
        $this->assertTrue($video->mediaAsset->is_reel);

        // 4. Direct cover upload inside Blog Article creation
        $blogCover = UploadedFile::fake()->image('journal-hero.webp', 1600, 900);
        $this->actingAs($admin)->post('/manage/blogs', [
            'title' => 'Direct Uploaded Blog Cover Story',
            'body' => 'Long-form studio narrative covering multi-camera lighting setups and audio mastering across shoots.',
            'status' => 'published',
            'cover_file' => $blogCover,
        ])->assertSessionHasNoErrors();

        $blog = BlogPost::where('title', 'Direct Uploaded Blog Cover Story')->firstOrFail();
        $this->assertNotNull($blog->media_asset_id);
        Storage::disk('public')->assertExists($blog->mediaAsset->path);
    }

    public function test_chunked_video_upload_assembles_cleanly_and_enforces_rules(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();
        $uploadId = 'chunk_test_60mb_001';

        $part0 = UploadedFile::fake()->createWithContent('big-film.mp4', str_repeat('A', 1024));
        $part1 = UploadedFile::fake()->createWithContent('big-film.mp4', str_repeat('B', 1024));
        $part2 = UploadedFile::fake()->createWithContent('big-film.mp4', str_repeat('C', 512));

        $this->actingAs($creator)->postJson('/media/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 3,
            'original_name' => 'big-film.mp4',
            'mime_type' => 'video/mp4',
            'total_size' => 2560,
            'asset_kind' => 'video',
            'chunk' => $part0,
        ])->assertStatus(200)->assertJson(['success' => true, 'completed' => false]);

        $this->actingAs($creator)->postJson('/media/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk_index' => 1,
            'total_chunks' => 3,
            'original_name' => 'big-film.mp4',
            'mime_type' => 'video/mp4',
            'total_size' => 2560,
            'asset_kind' => 'video',
            'chunk' => $part1,
        ])->assertStatus(200)->assertJson(['success' => true, 'completed' => false]);

        $finalRes = $this->actingAs($creator)->postJson('/media/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk_index' => 2,
            'total_chunks' => 3,
            'original_name' => 'big-film.mp4',
            'mime_type' => 'video/mp4',
            'total_size' => 2560,
            'asset_kind' => 'video',
            'chunk' => $part2,
        ]);

        $finalRes->assertStatus(200)->assertJson(['success' => true, 'completed' => true]);

        $assembled = MediaAsset::where('original_name', 'big-film.mp4')->firstOrFail();
        $this->assertTrue($assembled->is_video);
        $this->assertSame(2560, $assembled->file_size);
        Storage::disk('public')->assertExists($assembled->path);
        $this->assertDirectoryDoesNotExist(storage_path('app/chunks/' . $creator->id . '_' . $uploadId));
        $this->assertEmpty(glob(storage_path('app/chunks/' . $creator->id . '_' . $uploadId . '*')));

        // Disallowed extension must be rejected immediately
        $badChunk = UploadedFile::fake()->create('exploit.php', 10);
        $this->actingAs($creator)->postJson('/media/upload-chunk', [
            'upload_id' => 'bad_upload_001',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'exploit.php',
            'total_size' => 100,
            'chunk' => $badChunk,
        ])->assertStatus(422);

        // Total size above studio setting (100 MB default) must be rejected immediately
        $oversizeChunk = UploadedFile::fake()->create('huge.mp4', 100);
        $this->actingAs($creator)->postJson('/media/upload-chunk', [
            'upload_id' => 'oversize_001',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'huge.mp4',
            'total_size' => 250 * 1024 * 1024,
            'chunk' => $oversizeChunk,
        ])->assertStatus(422);
    }

    public function test_cloudflare_r2_active_uploads_public_urls_deletes_and_local_to_r2_migration(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        Storage::fake('r2');

        // 1. Upload an initial local photo before enabling R2
        $localImg = UploadedFile::fake()->image('legacy-local-desk.jpg', 1200, 800);
        $this->actingAs($superAdmin)->postJson('/media/upload', [
            'files' => [$localImg],
        ])->assertStatus(200);

        $localAsset = MediaAsset::where('original_name', 'legacy-local-desk.jpg')->firstOrFail();
        $this->assertSame('public', $localAsset->disk);
        Storage::disk('public')->assertExists($localAsset->path);
        $this->assertStringContainsString('/storage/', $localAsset->url);

        // 2. Configure & activate Cloudflare R2 bucket via Super Admin settings
        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'account_id' => 'cf_acc_test_999',
            'bucket' => 'fmmedia-assets',
            'access_key_id' => 'r2_access_abc',
            'secret_access_key' => 'r2_secret_xyz',
            'public_url' => 'https://media.fmmedia.in',
            'path_prefix' => 'prod',
        ])->assertSessionHasNoErrors();

        // 3. New uploads (image + 9:16 video reel) now go directly to R2 disk and resolve via CDN URL
        $r2Image = UploadedFile::fake()->image('r2-cover.png', 1600, 900);
        $r2Reel = UploadedFile::fake()->create('r2-vertical-reel.mp4', 1024, 'video/mp4');

        $this->actingAs($superAdmin)->postJson('/media/upload', [
            'files' => [$r2Image, $r2Reel],
            'asset_kind' => 'reel',
        ])->assertStatus(200);

        $uploadedImg = MediaAsset::where('original_name', 'r2-cover.png')->firstOrFail();
        $uploadedReel = MediaAsset::where('original_name', 'r2-vertical-reel.mp4')->firstOrFail();

        $this->assertSame('r2', $uploadedImg->disk);
        $this->assertSame('r2', $uploadedReel->disk);
        $this->assertStringStartsWith('prod/media/images/', $uploadedImg->path);
        $this->assertStringStartsWith('prod/media/videos/', $uploadedReel->path);
        Storage::disk('r2')->assertExists($uploadedImg->path);
        Storage::disk('r2')->assertExists($uploadedReel->path);
        $this->assertSame('https://media.fmmedia.in/' . $uploadedImg->path, $uploadedImg->url);

        // Media library page indicates active R2 backend cleanly
        $this->actingAs($superAdmin)->get('/media')
            ->assertStatus(200)
            ->assertSee('Cloudflare R2 (fmmedia-assets)');

        // 4. Migrate existing local assets to R2 and optionally remove local copies
        $this->actingAs($superAdmin)->post('/settings/storage/migrate', [
            'delete_local_after_transfer' => '1',
        ])->assertSessionHasNoErrors();

        $migratedLocal = $localAsset->fresh();
        $this->assertSame('r2', $migratedLocal->disk);
        Storage::disk('r2')->assertExists($migratedLocal->path);
        Storage::disk('public')->assertMissing($migratedLocal->path);
        $this->assertSame('https://media.fmmedia.in/' . $migratedLocal->path, $migratedLocal->url);

        // 5. Deleting an unused R2 asset removes object from Cloudflare R2 disk
        $deletePath = $uploadedImg->path;
        $this->actingAs($superAdmin)->delete("/media/{$uploadedImg->id}")
            ->assertSessionHasNoErrors();

        Storage::disk('r2')->assertMissing($deletePath);
        $this->assertDatabaseMissing('media_assets', ['id' => $uploadedImg->id]);
    }

    public function test_r2_quota_blocks_exceeding_cap_and_auto_purges_only_fully_published_social_media(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        Storage::fake('r2');

        // Configure R2 with 0.1 GB (~107.37 MB) ceiling, upload blocker ON, auto-purge ON (0h delay)
        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'account_id' => 'cf_acc_quota_101',
            'bucket' => 'fmmedia-quota-bucket',
            'access_key_id' => 'r2_key_101',
            'secret_access_key' => 'r2_secret_101',
            'public_url' => 'https://media.fmmedia.in',
            'path_prefix' => 'prod',
            'quota_gb' => '0.1',
            'block_on_quota_exceeded' => '1',
            'auto_purge_published_media' => '1',
            'auto_purge_delay_hours' => '0',
        ])->assertSessionHasNoErrors();

        // Upload a social video (~4 KB real file on fake R2 disk)
        $socialVideo = UploadedFile::fake()->create('social-broadcast.mp4', 4, 'video/mp4');
        $this->actingAs($creator)->postJson('/media/upload', [
            'files' => [$socialVideo],
            'asset_kind' => 'video',
        ])->assertStatus(200);

        $videoAsset = MediaAsset::where('original_name', 'social-broadcast.mp4')->firstOrFail();
        Storage::disk('r2')->assertExists($videoAsset->path);

        // Attach to a multi-channel social post that already published on channel #1 but has channel #2 still queued
        $linkedinAccount = \App\Models\SocialAccount::where('platform_slug', 'linkedin')->firstOrFail();
        $twitterAccount = \App\Models\SocialAccount::where('platform_slug', 'twitter')->firstOrFail();

        $content = Content::create([
            'user_id' => $creator->id,
            'title' => 'Multi-Channel R2 Broadcast',
            'default_caption' => 'Simultaneous news broadcast',
            'status' => 'publishing',
            'target_platforms' => ['linkedin', 'twitter'],
        ]);
        $content->media()->attach($videoAsset->id, ['sort_order' => 0]);
        $videoAsset->increment('usage_count');

        $job1 = \App\Models\PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $linkedinAccount->id,
            'platform_slug' => 'linkedin',
            'status' => 'queued',
            'scheduled_at' => now(),
        ]);
        $job2 = \App\Models\PublishingJob::create([
            'content_id' => $content->id,
            'social_account_id' => $twitterAccount->id,
            'platform_slug' => 'twitter',
            'status' => 'queued',
            'scheduled_at' => now(),
        ]);

        // Also upload a protected cover image used both in a published post AND a BlogPost
        $blogCover = UploadedFile::fake()->image('website-blog-hero.jpg', 1200, 630);
        $this->actingAs($creator)->postJson('/media/upload', [
            'files' => [$blogCover],
        ])->assertStatus(200);
        $blogAsset = MediaAsset::where('original_name', 'website-blog-hero.jpg')->firstOrFail();

        $publishedPost = Content::create([
            'user_id' => $creator->id,
            'title' => 'Blog Cross-Post',
            'default_caption' => 'Read the full story',
            'status' => 'published',
            'published_at' => now(),
            'target_platforms' => ['linkedin'],
        ]);
        $publishedPost->media()->attach($blogAsset->id, ['sort_order' => 0]);
        $blogAsset->increment('usage_count');

        BlogPost::create([
            'user_id' => $creator->id,
            'media_asset_id' => $blogAsset->id,
            'title' => 'Persistent Website Story',
            'slug' => 'persistent-website-story',
            'excerpt' => 'Summary',
            'body' => '<p>Body</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        // Stub PublishingManager's SocialAccountManager platform call cleanly for job1 and job2
        $fakePlatform = $this->createMock(\App\Services\Social\Contracts\SocialPlatformInterface::class);
        $fakePlatform->method('publish')->willReturn([
            'success' => true,
            'external_id' => 'ext_publish_ok',
            'url' => 'https://example.com/posts/ok',
            'response' => ['ok' => true],
        ]);

        $mockAccountManager = $this->createMock(\App\Services\Social\SocialAccountManager::class);
        $mockAccountManager->method('getPlatform')->willReturn($fakePlatform);
        $publishingManager = new \App\Services\Social\PublishingManager($mockAccountManager);

        // Execute ONLY Job 1 -> Job 2 is still queued -> asset MUST NOT be purged yet!
        $publishingManager->executeJob($job1);
        $this->assertSame('partially_published', $content->fresh()->status);
        $this->assertNull($videoAsset->fresh()->purged_at);
        Storage::disk('r2')->assertExists($videoAsset->path);

        // Real-time usage endpoints report live fake bucket stats cleanly before quota is hit
        $usageJson = $this->actingAs($superAdmin)->getJson('/settings/storage/usage')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->json('usage');
        $this->assertTrue($usageJson['live_bucket']['success']);
        $this->assertSame(2, $usageJson['live_bucket']['objects']);

        $this->actingAs($creator)->getJson('/media/storage-usage?live=1')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Simulate heavy pending R2 backlog hitting 0.1 GB cap so next upload is blocked cleanly
        $videoAsset->update(['file_size' => 108_000_000]);

        $blockedFile = UploadedFile::fake()->image('over-quota.jpg', 800, 800);
        $this->actingAs($creator)->postJson('/media/upload', [
            'files' => [$blockedFile],
        ])->assertStatus(422)
          ->assertJsonPath('success', false);
        $this->assertDatabaseMissing('media_assets', ['original_name' => 'over-quota.jpg']);

        // Now finish Job 2 -> ALL channels are published -> social video is auto-purged from R2 & space freed!
        $publishingManager->executeJob($job2->fresh());
        $this->assertSame('published', $content->fresh()->status);
        $this->assertNotNull($videoAsset->fresh()->purged_at);
        $this->assertTrue($videoAsset->fresh()->is_purged);
        Storage::disk('r2')->assertMissing($videoAsset->path);

        // Blog cover image MUST NOT have been purged (website asset stays protected!)
        $this->assertNull($blogAsset->fresh()->purged_at);
        Storage::disk('r2')->assertExists($blogAsset->path);

        // Purged asset disappears from Media Library grid, and quota headroom is restored so new upload succeeds!
        $this->actingAs($creator)->get('/media')
            ->assertStatus(200)
            ->assertDontSee('social-broadcast.mp4')
            ->assertSee('website-blog-hero.jpg');

        $afterPurgeFile = UploadedFile::fake()->image('post-cleanup-upload.jpg', 800, 800);
        $this->actingAs($creator)->postJson('/media/upload', [
            'files' => [$afterPurgeFile],
        ])->assertStatus(200);
        $this->assertDatabaseHas('media_assets', ['original_name' => 'post-cleanup-upload.jpg']);
    }
}
