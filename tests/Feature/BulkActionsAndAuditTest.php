<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\PortfolioProject;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\VideoShowcase;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BulkActionsAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_can_clear_activity_logs_with_scopes_while_admins_and_creators_are_blocked(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $oldLog = ActivityLog::create([
            'user_id' => $admin->id,
            'event' => 'old_event',
            'description' => 'Historical entry older than 40 days',
        ]);
        DB::table('activity_logs')->where('id', $oldLog->id)->update(['created_at' => now()->subDays(40)]);

        $recentLog = ActivityLog::create([
            'user_id' => $admin->id,
            'event' => 'recent_event',
            'description' => 'Recent entry from today',
        ]);

        // Admin & Creator cannot clear audit logs
        $this->actingAs($admin)->post('/activity-logs/clear', ['scope' => 'all'])->assertStatus(403);
        $this->actingAs($creator)->post('/activity-logs/clear', ['scope' => 'all'])->assertStatus(403);

        // Super Admin trims entries older than 30 days without touching recent ones
        $this->actingAs($superAdmin)
            ->post('/activity-logs/clear', ['scope' => 'older_30'])
            ->assertRedirect(route('activity.index'));

        $this->assertDatabaseMissing('activity_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $recentLog->id]);

        // Clearing 'all' wipes previous logs and writes a new audit entry of the purge
        $this->actingAs($superAdmin)
            ->post('/activity-logs/clear', ['scope' => 'all'])
            ->assertRedirect(route('activity.index'));

        $this->assertDatabaseMissing('activity_logs', ['id' => $recentLog->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'activity_logs_cleared']);
    }

    public function test_bulk_actions_work_end_to_end_across_content_publishing_team_notifications_and_cms(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator1 = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $creator2 = User::where('email', 'aaliya.bhat@fmmedia.in')->firstOrFail();

        // 1. Content bulk: Creator cannot delete another creator's post, can manage own
        $c1 = Content::create([
            'user_id' => $creator1->id,
            'title' => 'Creator1 Bulk Post',
            'default_caption' => 'Hello bulk',
            'status' => 'draft',
            'target_platforms' => ['twitter'],
        ]);
        $c2 = Content::create([
            'user_id' => $creator2->id,
            'title' => 'Creator2 Protected Post',
            'default_caption' => 'Protected',
            'status' => 'draft',
            'target_platforms' => ['twitter'],
        ]);

        $this->actingAs($creator1)->post('/content/bulk', [
            'action' => 'submit',
            'content_ids' => [$c1->id, $c2->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame('submitted', $c1->fresh()->status);
        $this->assertSame('draft', $c2->fresh()->status);

        $this->actingAs($superAdmin)->post('/content/bulk', [
            'action' => 'draft',
            'content_ids' => [$c1->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('draft', $c1->fresh()->status);

        $this->actingAs($superAdmin)->post('/content/bulk', [
            'action' => 'delete',
            'content_ids' => [$c1->id],
        ])->assertSessionHasNoErrors();
        $this->assertSoftDeleted('contents', ['id' => $c1->id]);

        // 2. Publishing queue/failed/published bulk
        $account = SocialAccount::where('platform_slug', 'twitter')->firstOrFail();
        $failedJob = PublishingJob::create([
            'content_id' => $c2->id,
            'social_account_id' => $account->id,
            'platform_slug' => 'twitter',
            'status' => 'failed',
            'error_message' => 'Temporary timeout',
        ]);
        $this->actingAs($superAdmin)->post('/publishing/bulk', [
            'action' => 'retry',
            'job_ids' => [$failedJob->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('queued', $failedJob->fresh()->status);

        $this->actingAs($superAdmin)->post('/publishing/bulk', [
            'action' => 'cancel',
            'job_ids' => [$failedJob->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $failedJob->fresh()->status);

        $this->actingAs($superAdmin)->post('/publishing/bulk', [
            'action' => 'duplicate',
            'job_ids' => [$failedJob->id],
        ])->assertRedirect(route('content.drafts'));
        $this->assertDatabaseHas('contents', [
            'title' => 'Creator2 Protected Post (Copy)',
            'status' => 'draft',
        ]);

        // 3. Team bulk: Super Admin can deactivate/activate creator, self protection holds
        $this->actingAs($superAdmin)->post('/team/bulk', [
            'action' => 'deactivate',
            'user_ids' => [$superAdmin->id, $creator2->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('active', $superAdmin->fresh()->status);
        $this->assertSame('inactive', $creator2->fresh()->status);

        $this->actingAs($superAdmin)->post('/team/bulk', [
            'action' => 'activate',
            'user_ids' => [$creator2->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('active', $creator2->fresh()->status);

        // 4. Notifications bulk (strictly scoped to current user)
        $notifId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notifId,
            'type' => 'App\\Notifications\\WorkspaceAlert',
            'notifiable_type' => User::class,
            'notifiable_id' => $superAdmin->id,
            'data' => json_encode(['title' => 'Bulk alert', 'message' => 'Test alert']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin)->post('/notifications/bulk', [
            'action' => 'mark_read',
            'notification_ids' => [$notifId],
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('notifications')->where('id', $notifId)->value('read_at'));

        $this->actingAs($superAdmin)->post('/notifications/bulk', [
            'action' => 'delete',
            'notification_ids' => [$notifId],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('notifications', ['id' => $notifId]);

        // 5. Portfolio & Video CMS bulk
        $proj = PortfolioProject::firstOrFail();
        $this->actingAs($creator1)->post('/manage/portfolio/bulk', [
            'action' => 'draft',
            'project_ids' => [$proj->id],
        ])->assertStatus(403);

        $this->actingAs($superAdmin)->post('/manage/portfolio/bulk', [
            'action' => 'draft',
            'project_ids' => [$proj->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('draft', $proj->fresh()->status);

        $vid = VideoShowcase::firstOrFail();
        $this->actingAs($superAdmin)->post('/manage/videos/bulk', [
            'action' => 'draft',
            'video_ids' => [$vid->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('draft', $vid->fresh()->status);
    }

    public function test_broken_unsplash_url_is_not_present_and_extension_based_uploads_accept_valid_media(): void
    {
        $this->assertDatabaseMissing('media_assets', [
            'thumbnail_path' => 'https://images.unsplash.com/photo-1536240478700-b869070f9279?w=400&auto=format&fit=crop&q=80',
        ]);

        Storage::fake('public');
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        $validMov = UploadedFile::fake()->create('reel_iphone.mov', 256, 'application/octet-stream');
        $this->actingAs($admin)->postJson('/media/upload', [
            'files' => [$validMov],
            'asset_kind' => 'reel',
        ])->assertStatus(200)->assertJson(['success' => true]);
    }
}
