<?php

namespace Tests\Feature;

use App\Models\PublishingJob;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_password_visibility_toggles_render_across_all_password_forms(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();

        $loginHtml = $this->get('/login')->assertStatus(200)->getContent();
        $this->assertStringContainsString('aria-pressed="visible.toString()"', $loginHtml);

        $resetHtml = $this->get('/reset-password/sample-token?email=zeeshan.khan@fmmedia.in')->assertStatus(200)->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($resetHtml, 'aria-pressed="visible.toString()"'));

        $accountHtml = $this->actingAs($superAdmin)->get('/settings/account')->assertStatus(200)->getContent();
        $this->assertGreaterThanOrEqual(4, substr_count($accountHtml, 'aria-pressed="visible.toString()"'));

        $teamHtml = $this->actingAs($superAdmin)->get('/team')->assertStatus(200)->getContent();
        $this->assertStringContainsString('create_password', $teamHtml);
        $this->assertStringContainsString('aria-pressed="visible.toString()"', $teamHtml);
    }

    public function test_security_headers_and_login_rate_limiting_work(): void
    {
        $response = $this->get('/login');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'irfan.manzoor@fmmedia.in',
                'password' => 'WrongPass123!',
            ]);
        }

        $throttled = $this->post('/login', [
            'email' => 'irfan.manzoor@fmmedia.in',
            'password' => 'WrongPass123!',
        ]);

        $throttled->assertStatus(302);
        $throttled->assertSessionHasErrors('email');
        $this->assertGuest();

        $jsonThrottled = $this->postJson('/login', [
            'email' => 'irfan.manzoor@fmmedia.in',
            'password' => 'WrongPass123!',
        ]);
        $jsonThrottled->assertStatus(429);
        $this->assertGuest();
    }

    public function test_password_reset_rejects_invalid_tokens_and_accepts_valid_tokens(): void
    {
        $user = User::where('email', 'towseef.dar@fmmedia.in')->first();

        $badReset = $this->post('/reset-password', [
            'token' => 'forged-invalid-token',
            'email' => $user->email,
            'password' => 'NewStrong99!',
            'password_confirmation' => 'NewStrong99!',
        ]);

        $badReset->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('Password123!', $user->fresh()->password));

        $validToken = Password::createToken($user);

        $goodReset = $this->post('/reset-password', [
            'token' => $validToken,
            'email' => $user->email,
            'password' => 'NewStrong99!',
            'password_confirmation' => 'NewStrong99!',
        ]);

        $goodReset->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewStrong99!', $user->fresh()->password));
    }

    public function test_settings_role_based_access_control_matrix(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        // Creator: personal settings allowed; editorial/admin/super-admin settings blocked
        $this->actingAs($creator)->get('/settings')->assertRedirect(route('settings.profile'));
        $this->actingAs($creator)->get('/settings/account')->assertStatus(200);
        $this->actingAs($creator)->get('/settings/content')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/notifications')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/general')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/integrations')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/storage')->assertStatus(403);
        $this->actingAs($creator)->get('/settings/system')->assertStatus(403);
        $this->actingAs($creator)->post('/settings/categories', [
            'name' => 'Unauthorized',
            'color' => '#FFD426',
        ])->assertStatus(403);

        // Creator cannot create team members or self-reset via admin endpoint
        $this->actingAs($creator)->post('/team', [
            'name' => 'Rogue User',
            'email' => 'rogue@socialhub.internal',
            'role' => 'Creator',
            'password' => 'Password123!',
        ])->assertStatus(403);

        $this->actingAs($creator)->post("/team/{$creator->id}/reset-password")->assertStatus(403);

        // Admin: account + content + workspace alerts allowed; super-admin routes blocked
        $this->actingAs($admin)->get('/settings/account')->assertStatus(200);
        $this->actingAs($admin)->get('/settings/content')->assertStatus(200);
        $this->actingAs($admin)->get('/settings/notifications')->assertStatus(200);
        $this->actingAs($admin)->get('/settings/general')->assertStatus(403);
        $this->actingAs($admin)->get('/settings/integrations')->assertStatus(403);
        $this->actingAs($admin)->get('/settings/storage')->assertStatus(403);
        $this->actingAs($admin)->get('/settings/system')->assertStatus(403);

        // Super Admin: all settings sections accessible
        foreach (['/settings/account', '/settings/content', '/settings/notifications', '/settings/general', '/settings/integrations', '/settings/storage', '/settings/system'] as $uri) {
            $this->actingAs($superAdmin)->get($uri)->assertStatus(200);
        }
    }

    public function test_account_profile_password_and_oauth_secret_preservation(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();

        // Creator updates own profile, preferences, and password cleanly
        $this->actingAs($creator)->post('/settings/account/profile', [
            'name' => 'Updated Creator Name',
            'role_title' => 'Senior Video Creator',
            'phone' => '+1 555 222 1111',
            'bio' => 'Produces product reels and launches.',
            'timezone' => 'Europe/London',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated Creator Name', $creator->fresh()->name);
        $this->assertSame('Europe/London', $creator->fresh()->timezone);

        $this->actingAs($creator)->post('/settings/account/preferences', [
            'notify_approvals' => '1',
            'notify_revisions' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($creator->fresh()->getNotificationPreference('notify_schedule'));
        $this->assertTrue($creator->fresh()->getNotificationPreference('notify_approvals'));

        // Wrong current password blocked with inline validation error
        $this->actingAs($creator)->post('/settings/account/password', [
            'current_password' => 'WrongOld123!',
            'password' => 'FreshPass99!',
            'password_confirmation' => 'FreshPass99!',
        ])->assertSessionHasErrors('current_password');

        // Correct current password updates securely
        $this->actingAs($creator)->post('/settings/account/password', [
            'current_password' => 'Password123!',
            'password' => 'FreshPass99!',
            'password_confirmation' => 'FreshPass99!',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('FreshPass99!', $creator->fresh()->password));

        // Super Admin OAuth integration saves & preserves existing secret when blank
        $this->actingAs($superAdmin)->post('/settings/integrations/instagram', [
            'client_id' => 'ig-app-123',
            'client_secret' => 'top-secret-ig-key',
            'redirect_uri' => 'https://example.com/callback',
        ])->assertSessionHasNoErrors();

        $this->actingAs($superAdmin)->post('/settings/integrations/instagram', [
            'client_id' => 'ig-app-456',
            'client_secret' => '',
            'redirect_uri' => 'https://example.com/callback',
        ])->assertSessionHasNoErrors();

        $stored = SystemSetting::get('oauth_instagram', []);
        $this->assertSame('ig-app-456', $stored['client_id']);
        $this->assertSame('top-secret-ig-key', $stored['client_secret']);

        // Failed jobs retry endpoint
        PublishingJob::where('status', 'failed')->count();
        $this->actingAs($superAdmin)->post('/settings/system/retry-failed-jobs')->assertSessionHasNoErrors();
        $this->assertSame(0, PublishingJob::where('status', 'failed')->count());
    }

    public function test_custom_minimalist_error_pages_render_for_403_and_404(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        $notFound = $this->actingAs($creator)->get('/non-existent-route-check');
        $notFound->assertStatus(404);
        $notFound->assertSee('404');
        $notFound->assertSee('Page Not Found');
        $notFound->assertSee('sh-err-card', false);

        $forbidden = $this->actingAs($creator)->get('/settings/general');
        $forbidden->assertStatus(403);
        $forbidden->assertSee('403');
        $forbidden->assertSee('Forbidden');
        $forbidden->assertSee('sh-err-card', false);

        foreach ([
            '401' => 'Unauthorized',
            '419' => 'Page Expired',
            '429' => 'Too Many Requests',
            '500' => 'Server Error',
            '503' => 'Service Unavailable',
        ] as $code => $name) {
            $rendered = view("errors.{$code}")->render();
            $this->assertStringContainsString($code, $rendered);
            $this->assertStringContainsString($name, $rendered);
            $this->assertStringContainsString('sh-err-card', $rendered);
        }
    }

    public function test_indian_seeder_profiles_and_defaults_are_populated(): void
    {
        $irfan = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $zeeshan = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $towseef = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $aaliya = User::where('email', 'aaliya.bhat@fmmedia.in')->firstOrFail();

        $this->assertSame('Irfan Manzoor', $irfan->name);
        $this->assertTrue($irfan->hasRole('Super Admin'));
        $this->assertStringStartsWith('+91 ', $irfan->phone);
        $this->assertSame('Asia/Kolkata', $irfan->timezone);

        $this->assertSame('Zeeshan Khan', $zeeshan->name);
        $this->assertTrue($zeeshan->hasRole('Admin'));
        $this->assertStringStartsWith('+91 ', $zeeshan->phone);

        $this->assertSame('Towseef Dar', $towseef->name);
        $this->assertTrue($towseef->hasRole('Creator'));
        $this->assertStringStartsWith('+91 ', $towseef->phone);

        $this->assertSame('Aaliya Bhat', $aaliya->name);
        $this->assertTrue($aaliya->hasRole('Creator'));
        $this->assertSame('desk@fmmedia.in', SystemSetting::get('company_email'));
        $this->assertSame('Asia/Kolkata', SystemSetting::get('app_timezone'));
    }

    public function test_super_admin_auto_approve_setting_governs_creator_content_and_blogs(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        // Only Super Admin can manage general & auto-approve settings
        $this->assertFalse(SystemSetting::isAutoApproveEnabled());
        $this->actingAs($admin)->post('/settings/general', [
            'app_name' => 'Fmmedia',
            'company_name' => 'Fmmedia Network India',
            'company_email' => 'desk@fmmedia.in',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'login_max_attempts' => 5,
            'login_lockout_minutes' => 1,
            'auto_approve_creator_content' => '1',
        ])->assertStatus(403);

        // Super Admin enables Auto-Approve globally
        $this->actingAs($superAdmin)->post('/settings/general', [
            'app_name' => 'Fmmedia',
            'company_name' => 'Fmmedia Network India Pvt. Ltd.',
            'company_email' => 'desk@fmmedia.in',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'login_max_attempts' => 5,
            'login_lockout_minutes' => 1,
            'enforce_strong_passwords' => '1',
            'auto_approve_creator_content' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(SystemSetting::isAutoApproveEnabled());

        // Creator social submission now auto-approves immediately without Admin gate
        $this->actingAs($creator)->post('/content', [
            'title' => 'Auto-Approved Creator Social Dispatch',
            'default_caption' => 'Breaking weather advisory across Jammu & Kashmir highways.',
            'target_platforms' => ['linkedin', 'twitter'],
            'action' => 'submit',
        ])->assertRedirect(route('publishing.queue'));

        $post = \App\Models\Content::where('title', 'Auto-Approved Creator Social Dispatch')->firstOrFail();
        $this->assertSame('publishing', $post->status);
        $this->assertNotNull($post->approved_at);
        $this->assertDatabaseHas('content_approvals', [
            'content_id' => $post->id,
            'action' => 'approved',
            'reason' => 'Auto-approved per Super Admin policy',
        ]);

        // Creator blog article publishes immediately when Auto-Approve is ON
        $this->actingAs($creator)->post('/manage/blogs', [
            'title' => 'Creator Auto-Published Ground Dispatch',
            'body' => '<p>This dispatch from Srinagar published automatically under Super Admin policy.</p>',
            'status' => 'published',
        ])->assertRedirect(route('manage.blogs.index'));

        $this->assertSame(
            'published',
            \App\Models\BlogPost::where('title', 'Creator Auto-Published Ground Dispatch')->value('status')
        );
        $this->get('/blogs')->assertSee('Creator Auto-Published Ground Dispatch');

        // Turning Auto-Approve OFF restores manual review gate cleanly
        $this->actingAs($superAdmin)->post('/settings/general', [
            'app_name' => 'Fmmedia',
            'company_name' => 'Fmmedia Network India Pvt. Ltd.',
            'company_email' => 'desk@fmmedia.in',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'login_max_attempts' => 5,
            'login_lockout_minutes' => 1,
            'enforce_strong_passwords' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(SystemSetting::isAutoApproveEnabled());
        $this->actingAs($creator)->post('/content', [
            'title' => 'Blocked Direct Publish Again',
            'default_caption' => 'Should be blocked when auto-approve is off.',
            'target_platforms' => ['twitter'],
            'action' => 'publish_now',
        ])->assertStatus(403);
    }

    public function test_super_admin_can_configure_test_and_preserve_cloudflare_r2_settings(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        // Enabling R2 with missing required credentials fails cleanly with field errors
        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'account_id' => '',
            'bucket' => '',
            'access_key_id' => '',
            'secret_access_key' => '',
            'public_url' => '',
        ])->assertSessionHasErrors(['account_id', 'bucket', 'access_key_id', 'secret_access_key', 'public_url']);

        // Save valid R2 credentials and auto-derive S3 endpoint from Account ID
        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'account_id' => 'cf9876543210abc',
            'bucket' => 'fmmedia-prod',
            'access_key_id' => 'r2_key_001',
            'secret_access_key' => 'r2_super_secret_xyz',
            'public_url' => 'https://media.fmmedia.in/',
            'path_prefix' => '/newsroom/',
        ])->assertSessionHasNoErrors();

        $saved = app(\App\Services\Social\R2StorageManager::class)->getConfig();
        $this->assertTrue($saved['enabled']);
        $this->assertSame('https://cf9876543210abc.r2.cloudflarestorage.com', $saved['endpoint']);
        $this->assertSame('https://media.fmmedia.in', $saved['public_url']);
        $this->assertSame('newsroom', $saved['path_prefix']);
        $this->assertSame('r2_super_secret_xyz', $saved['secret_access_key']);

        // Updating non-secret fields with blank secret preserves encrypted secret key
        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'account_id' => 'cf9876543210abc',
            'bucket' => 'fmmedia-prod-v2',
            'access_key_id' => 'r2_key_002',
            'secret_access_key' => '',
            'public_url' => 'https://media.fmmedia.in',
        ])->assertSessionHasNoErrors();

        $reloaded = app(\App\Services\Social\R2StorageManager::class)->getConfig();
        $this->assertSame('fmmedia-prod-v2', $reloaded['bucket']);
        $this->assertSame('r2_super_secret_xyz', $reloaded['secret_access_key']);

        // Connection test endpoint probes bucket read/write/delete cleanly without network calls
        $probeFake = \Illuminate\Support\Facades\Storage::fake('r2_probe');
        $mock = $this->partialMock(\App\Services\Social\R2StorageManager::class, function ($m) use ($probeFake) {
            $m->shouldAllowMockingProtectedMethods()
                ->shouldReceive('buildTransientDisk')
                ->once()
                ->andReturn($probeFake);
        });

        $this->actingAs($superAdmin)->postJson('/settings/storage/test', [
            'account_id' => 'cf9876543210abc',
            'bucket' => 'fmmedia-prod-v2',
            'access_key_id' => 'r2_key_002',
            'public_url' => 'https://media.fmmedia.in',
        ])->assertStatus(200)
          ->assertJson([
              'success' => true,
          ]);
    }

    public function test_approvals_desk_supports_super_admin_auto_approve_toggle_and_bulk_approval(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator1 = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $creator2 = User::where('email', 'aaliya.bhat@fmmedia.in')->firstOrFail();

        $this->assertFalse(SystemSetting::isAutoApproveEnabled());

        // Creators submit posts into manual review queue
        $this->actingAs($creator1)->post('/content', [
            'title' => 'Creator1 Pending Dispatch',
            'default_caption' => 'Queued dispatch from Towseef.',
            'target_platforms' => ['linkedin', 'twitter'],
            'action' => 'submit',
        ])->assertSessionHasNoErrors();

        $this->actingAs($creator2)->post('/content', [
            'title' => 'Creator2 Pending Dispatch',
            'default_caption' => 'Queued dispatch from Aaliya.',
            'target_platforms' => ['instagram', 'facebook'],
            'action' => 'submit',
        ])->assertSessionHasNoErrors();

        $post1 = \App\Models\Content::where('title', 'Creator1 Pending Dispatch')->firstOrFail();
        $post2 = \App\Models\Content::where('title', 'Creator2 Pending Dispatch')->firstOrFail();
        $this->assertSame('submitted', $post1->status);
        $this->assertSame('submitted', $post2->status);

        // Approvals page renders Auto-Approve publishing control & Bulk Approve controls for Super Admin
        $this->actingAs($superAdmin)->get('/approvals')
            ->assertStatus(200)
            ->assertSee('Auto-approve publishing:')
            ->assertSee('Enable auto-approve')
            ->assertSee('Approve &amp; publish all', false);

        // Non-Super-Admin cannot toggle Auto-Approve policy
        $this->actingAs($admin)->post('/approvals/toggle-auto-approve', [
            'auto_approve_creator_content' => '1',
        ])->assertStatus(403);
        $this->actingAs($creator1)->post('/approvals/toggle-auto-approve', [
            'auto_approve_creator_content' => '1',
        ])->assertStatus(403);

        // Batch-approve selected item (without needing to open individual review screen)
        $this->actingAs($superAdmin)->post('/approvals/bulk-approve', [
            'content_ids' => [$post1->id],
        ])->assertRedirect(route('approvals.index'));

        $this->assertSame('publishing', $post1->fresh()->status);
        $this->assertSame('submitted', $post2->fresh()->status);

        // Super Admin enables Auto-Approve directly on /approvals AND clears remaining pending submissions
        $this->actingAs($superAdmin)->post('/approvals/toggle-auto-approve', [
            'auto_approve_creator_content' => '1',
            'approve_pending' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(SystemSetting::isAutoApproveEnabled());
        $this->assertSame('publishing', $post2->fresh()->status);

        // Any future Creator post now publishes immediately without Super Admin review
        $this->actingAs($creator1)->post('/content', [
            'title' => 'Creator Direct Without Manual Approval',
            'default_caption' => 'Goes straight to publishing queue.',
            'target_platforms' => ['twitter'],
            'action' => 'publish_now',
        ])->assertRedirect(route('publishing.queue'));

        $post3 = \App\Models\Content::where('title', 'Creator Direct Without Manual Approval')->firstOrFail();
        $this->assertSame('publishing', $post3->status);
    }

    public function test_r2_quota_and_auto_purge_settings_and_manual_purge_endpoint(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        Storage::fake('r2');

        // Creator is forbidden from storage settings endpoints
        $this->actingAs($creator)->get('/settings/storage/usage')->assertStatus(403);
        $this->actingAs($creator)->post('/settings/storage/purge-published')->assertStatus(403);

        // Super Admin saves quota + auto-purge controls
        $this->actingAs($superAdmin)->post('/settings/storage', [
            'enabled' => '1',
            'account_id' => 'cf_acc_settings_test',
            'bucket' => 'fmmedia-prod',
            'access_key_id' => 'key_test',
            'secret_access_key' => 'secret_test',
            'public_url' => 'https://media.fmmedia.in',
            'quota_gb' => '9.5',
            'block_on_quota_exceeded' => '1',
            'auto_purge_published_media' => '0',
            'auto_purge_delay_hours' => '12',
        ])->assertSessionHasNoErrors();

        $this->actingAs($superAdmin)->get('/settings/storage')
            ->assertStatus(200)
            ->assertSee('Real-time R2 bucket quota')
            ->assertSee('9.50 GB');

        // Seed one finished social asset on R2 and manually purge via UI action
        Storage::disk('r2')->put('media/images/finished.jpg', 'binary-bytes');
        $asset = \App\Models\MediaAsset::create([
            'user_id' => $creator->id,
            'filename' => 'finished.jpg',
            'original_name' => 'finished.jpg',
            'disk' => 'r2',
            'path' => 'media/images/finished.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 5242880,
            'usage_count' => 1,
        ]);
        $post = \App\Models\Content::create([
            'user_id' => $creator->id,
            'title' => 'Completed Story',
            'default_caption' => 'Done',
            'status' => 'published',
            'published_at' => now(),
            'target_platforms' => ['twitter'],
        ]);
        $post->media()->attach($asset->id, ['sort_order' => 0]);
        $twitter = \App\Models\SocialAccount::where('platform_slug', 'twitter')->firstOrFail();
        \App\Models\PublishingJob::create([
            'content_id' => $post->id,
            'social_account_id' => $twitter->id,
            'platform_slug' => 'twitter',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($superAdmin)->postJson('/settings/storage/purge-published')
            ->assertStatus(200)
            ->assertJsonPath('result.purged_count', 1)
            ->assertJsonPath('result.freed_bytes', 5242880);

        Storage::disk('r2')->assertMissing('media/images/finished.jpg');
        $this->assertNotNull($asset->fresh()->purged_at);

        // Artisan CLI sweep executes cleanly
        $this->assertSame(0, Artisan::call('r2:purge-published', ['--force' => true]));
    }
}
