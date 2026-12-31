<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_creator_can_create_draft(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        $response = $this->actingAs($creator)->post('/content', [
            'title' => 'New Draft for Product Launch',
            'default_caption' => 'Exciting news coming soon to our customers!',
            'default_hashtags' => '#Product #Launch',
            'target_platforms' => ['instagram', 'linkedin'],
            'action' => 'draft',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('contents', [
            'title' => 'New Draft for Product Launch',
            'status' => 'draft',
            'user_id' => $creator->id,
        ]);
    }

    public function test_creator_cannot_publish_directly(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        $response = $this->actingAs($creator)->post('/content', [
            'title' => 'Sneaky Direct Publish',
            'default_caption' => 'Trying to bypass editorial approval',
            'target_platforms' => ['twitter'],
            'action' => 'publish_now',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('contents', [
            'title' => 'Sneaky Direct Publish',
        ]);
    }

    public function test_creator_can_submit_for_admin_review(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        $response = $this->actingAs($creator)->post('/content', [
            'title' => 'Weekly Video Recap',
            'default_caption' => 'Here is our summary of what happened this week in tech.',
            'default_hashtags' => '#Recap',
            'target_platforms' => ['youtube', 'linkedin'],
            'action' => 'submit',
        ]);

        $response->assertRedirect('/content');
        $this->assertDatabaseHas('contents', [
            'title' => 'Weekly Video Recap',
            'status' => 'submitted',
        ]);
    }

    public function test_admin_can_approve_and_schedule_content(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $submittedPost = Content::where('status', 'submitted')->first();

        $futureDate = now()->addDays(2)->format('Y-m-d H:i:s');

        $response = $this->actingAs($admin)->post("/approvals/{$submittedPost->id}/approve", [
            'schedule_type' => 'scheduled',
            'scheduled_at' => $futureDate,
            'comments' => 'Looks great, approved for Thursday launch.',
        ]);

        $response->assertRedirect('/calendar');
        $submittedPost->refresh();
        $this->assertEquals('scheduled', $submittedPost->status);
        $this->assertEquals($admin->id, $submittedPost->approved_by);
    }

    public function test_admin_can_reject_submission_with_reason(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $submittedPost = Content::where('status', 'submitted')->first();

        $response = $this->actingAs($admin)->post("/approvals/{$submittedPost->id}/reject", [
            'reason' => 'Duplicate content already scheduled for this channel.',
        ]);

        $response->assertRedirect('/approvals');
        $submittedPost->refresh();
        $this->assertEquals('rejected', $submittedPost->status);
    }

    public function test_admin_can_request_revisions(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $submittedPost = Content::where('status', 'submitted')->first();

        $response = $this->actingAs($admin)->post("/approvals/{$submittedPost->id}/revision", [
            'comments' => 'Please add subtitles to the attached video clip.',
        ]);

        $response->assertRedirect('/approvals');
        $submittedPost->refresh();
        $this->assertEquals('revision_requested', $submittedPost->status);
    }

    public function test_composer_supports_video_upload_preselection_from_library_and_video_thumbnails(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $videoFile = UploadedFile::fake()->create('launch-reel.mp4', 500, 'video/mp4');

        $this->actingAs($admin)->post('/content', [
            'title' => 'Vertical Launch Reel Broadcast',
            'default_caption' => 'Behind the scenes reel from studio stage B.',
            'default_hashtags' => '#Reels #Production',
            'target_platforms' => ['instagram', 'facebook', 'youtube', 'tiktok'],
            'direct_files' => [$videoFile],
            'action' => 'submit',
        ])->assertRedirect('/content');

        $post = Content::where('title', 'Vertical Launch Reel Broadcast')->firstOrFail();
        $asset = $post->media()->firstOrFail();
        $this->assertTrue($asset->is_video);
        Storage::disk('public')->assertExists($asset->path);

        // Content index & approval cards show lightweight video posters without preload="metadata", while approval review mounts <video controls>
        $this->actingAs($admin)->get('/content')
            ->assertStatus(200)
            ->assertSee($asset->url, false)
            ->assertDontSee('<video src="'.$asset->url.'"', false);

        $this->actingAs($admin)->get('/approvals')
            ->assertStatus(200)
            ->assertSee($asset->url, false);

        $this->actingAs($admin)->get("/approvals/{$post->id}")
            ->assertStatus(200)
            ->assertSee('<video src="'.$asset->url.'"', false)
            ->assertSee('controls', false);

        $this->actingAs($admin)->get('/media')
            ->assertStatus(200)
            ->assertSee('Use in post')
            ->assertSee('Create post');

        $this->actingAs($admin)->get('/content/create?media_id='.$asset->id)
            ->assertStatus(200)
            ->assertSee('Reel / Short (9:16 vertical)')
            ->assertSee('"id":'.$asset->id, false);
    }

    public function test_enterprise_content_studio_variants_media_ordering_and_duplicate_flow(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        $slideA = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'slide-a.jpg',
            'original_name' => 'slide-a.jpg',
            'disk' => 'public',
            'path' => 'media/slide-a.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 2048,
        ]);
        $slideB = MediaAsset::create([
            'user_id' => $admin->id,
            'filename' => 'slide-b.jpg',
            'original_name' => 'slide-b.jpg',
            'disk' => 'public',
            'path' => 'media/slide-b.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 2048,
        ]);

        // Studio page renders enterprise utilities, connected channel handle badges, and peak slots
        $this->actingAs($admin)->get('/content/create')
            ->assertStatus(200)
            ->assertSee('Publishing options')
            ->assertSee('Promote blog')
            ->assertSee('UTM')
            ->assertSee('Trim Master to 280')
            ->assertSee('First Comment')
            ->assertSee('@fmmedia_in');

        // Store ordered carousel slides + multi-network overrides & native settings
        $this->actingAs($admin)->post('/content', [
            'title' => 'Enterprise Multi-Channel Report',
            'default_caption' => 'Full deep-dive analysis from our Srinagar and Delhi bureaus.',
            'default_hashtags' => '#IndiaNews #FMNews',
            'target_platforms' => ['instagram', 'linkedin', 'youtube', 'twitter'],
            'media_ids' => [$slideB->id, $slideA->id],
            'variants' => [
                'instagram' => [
                    'custom_caption' => 'Swipe through all slides from today\'s briefing.',
                    'settings' => [
                        'post_type' => 'feed',
                        'location' => 'Srinagar, India',
                        'first_comment' => 'Link in bio for full briefing.',
                    ],
                ],
                'linkedin' => [
                    'settings' => [
                        'visibility' => 'CONNECTIONS',
                        'disable_reshare' => '1',
                    ],
                ],
                'youtube' => [
                    'custom_title' => 'YT Override: Srinagar Policy Analysis',
                    'settings' => [
                        'privacy' => 'unlisted',
                        'category_id' => '25',
                        'made_for_kids' => '0',
                    ],
                ],
                'twitter' => [
                    'custom_caption' => 'Key takeaway in 60 seconds.',
                    'settings' => [
                        'reply_settings' => 'following',
                    ],
                ],
            ],
            'action' => 'draft',
        ])->assertRedirect();

        $content = Content::where('title', 'Enterprise Multi-Channel Report')->firstOrFail();

        // Carousel slide order (slideB = 0, slideA = 1) must persist cleanly
        $orderedMediaIds = $content->media()->pluck('media_assets.id')->all();
        $this->assertSame([$slideB->id, $slideA->id], $orderedMediaIds);

        // Variants & native settings persisted
        $ig = $content->getVariant('instagram');
        $this->assertSame('Srinagar, India', $ig?->platform_settings['location'] ?? null);
        $this->assertSame('Link in bio for full briefing.', $ig?->platform_settings['first_comment'] ?? null);

        $yt = $content->getVariant('youtube');
        $this->assertSame('YT Override: Srinagar Policy Analysis', $yt?->custom_title);
        $this->assertSame('unlisted', $yt?->platform_settings['privacy'] ?? null);
        $this->assertSame('25', $yt?->platform_settings['category_id'] ?? null);

        $li = $content->getVariant('linkedin');
        $this->assertSame('CONNECTIONS', $li?->platform_settings['visibility'] ?? null);

        // Edit page rehydrates variants & connected metadata
        $this->actingAs($admin)->get("/content/{$content->id}/edit")
            ->assertStatus(200)
            ->assertSee('YT Override: Srinagar Policy Analysis')
            ->assertSee('Srinagar, India');

        // Duplicate flow prefills create studio with cloned title, media, and variants
        $this->actingAs($admin)->get('/content/create?duplicate_from='.$content->id)
            ->assertStatus(200)
            ->assertSee('Duplicated Draft')
            ->assertSee('Enterprise Multi-Channel Report (Copy)')
            ->assertSee('YT Override: Srinagar Policy Analysis');
    }

    public function test_content_studio_supports_threads_and_whatsapp_selection_customization_and_settings(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        $media = MediaAsset::create([
            'user_id' => $superAdmin->id,
            'filename' => 'wa-th-clip.mp4',
            'original_name' => 'wa-th-clip.mp4',
            'disk' => 'public',
            'path' => 'media/videos/wa-th-clip.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 4096,
        ]);

        // Studio composer, Integrations, and Social Accounts all display Threads & WhatsApp
        $this->actingAs($superAdmin)->get('/content/create')
            ->assertStatus(200)
            ->assertSee('Threads')
            ->assertSee('WhatsApp')
            ->assertSee('Trim Master to 500')
            ->assertSee('Recipient Phone / Broadcast Target');

        $this->actingAs($superAdmin)->get('/settings/integrations')
            ->assertStatus(200)
            ->assertSee('Threads OAuth app')
            ->assertSee('WhatsApp OAuth app');

        $this->actingAs($superAdmin)->get('/social/accounts')
            ->assertStatus(200)
            ->assertSee('Fmmedia Threads')
            ->assertSee('Fmmedia WhatsApp Desk');

        // Create post targeting Threads + WhatsApp with channel-specific settings
        $this->actingAs($superAdmin)->post('/content', [
            'title' => 'Evening Flash Bulletin',
            'default_caption' => 'Full breakdown from our newsroom.',
            'default_hashtags' => '#IndiaNews',
            'target_platforms' => ['threads', 'whatsapp'],
            'media_ids' => [$media->id],
            'variants' => [
                'threads' => [
                    'custom_caption' => 'Quick Threads update from Srinagar desk.',
                    'settings' => [
                        'topic_tag' => 'India News',
                        'reply_control' => 'accounts_you_follow',
                        'link_attachment' => 'https://fmmedia.in/blogs/flash',
                    ],
                ],
                'whatsapp' => [
                    'custom_caption' => 'Breaking Update: Watch our evening dispatch video.',
                    'settings' => [
                        'recipient' => '+91 98104 00108',
                        'broadcast_mode' => 'media_caption',
                        'cta_url' => 'https://fmmedia.in/blogs/flash',
                    ],
                ],
            ],
            'action' => 'draft',
        ])->assertRedirect();

        $saved = Content::where('title', 'Evening Flash Bulletin')->firstOrFail();
        $this->assertSame(['threads', 'whatsapp'], $saved->target_platforms);

        $th = $saved->getVariant('threads');
        $this->assertSame('Quick Threads update from Srinagar desk.', $th?->custom_caption);
        $this->assertSame('India News', $th?->platform_settings['topic_tag'] ?? null);
        $this->assertSame('accounts_you_follow', $th?->platform_settings['reply_control'] ?? null);

        $wa = $saved->getVariant('whatsapp');
        $this->assertSame('Breaking Update: Watch our evening dispatch video.', $wa?->custom_caption);
        $this->assertSame('+91 98104 00108', $wa?->platform_settings['recipient'] ?? null);
        $this->assertSame('https://fmmedia.in/blogs/flash', $wa?->platform_settings['cta_url'] ?? null);

        $this->actingAs($superAdmin)->get("/content/{$saved->id}/edit")
            ->assertStatus(200)
            ->assertSee('India News')
            ->assertSee('+91 98104 00108');
    }

    public function test_composer_synchronous_action_sync_and_draft_to_publish_transition(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        // Composer renders synchronous hidden ref bindings backed by extracted content-studio.js
        $this->actingAs($admin)->get('/content/create')
            ->assertStatus(200)
            ->assertSee('x-ref="actionInput"', false);
        $this->assertStringContainsString(
            'this.$refs.actionInput.value = action',
            file_get_contents(resource_path('js/content-studio.js'))
        );

        // Create a draft first
        $this->actingAs($admin)->post('/content', [
            'title' => 'Transition Draft Post',
            'default_caption' => 'Ready to transition out of draft.',
            'target_platforms' => ['twitter'],
            'action' => 'draft',
        ])->assertRedirect();

        $draft = Content::where('title', 'Transition Draft Post')->firstOrFail();
        $this->assertSame('draft', $draft->status);

        // Editing the draft with publish_now transitions it out of draft and enqueues publishing jobs
        $res = $this->actingAs($admin)->put("/content/{$draft->id}", [
            'title' => 'Transition Draft Post',
            'default_caption' => 'Ready to transition out of draft.',
            'target_platforms' => ['twitter'],
            'action' => 'publish_now',
        ]);

        $res->assertRedirect('/publishing/queue');
        $draft->refresh();
        $this->assertNotSame('draft', $draft->status);
    }
}
