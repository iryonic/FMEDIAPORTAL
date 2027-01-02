<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AccessControl;
use App\Support\AdminNav;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionSetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_super_admin_can_access_permission_sets_studio(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $this->actingAs($admin)->get('/team/permissions')->assertStatus(403);
        $this->actingAs($creator)->get('/team/permissions')->assertStatus(403);

        $this->actingAs($superAdmin)
            ->get('/team/permissions')
            ->assertStatus(200)
            ->assertSee('Permission sets')
            ->assertSee('Quick-fill role preset')
            ->assertSee('Navigation menu visibility')
            ->assertSee('ui-toggle-track', false);
    }

    public function test_super_admin_can_customize_user_permissions_and_nav_visibility_with_reset(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        // Creator initially has content.create = true and analytics.view = false
        $this->assertTrue($creator->can('content.create'));
        $this->assertFalse($creator->can('analytics.view'));

        // Super Admin revokes content.create, grants analytics.view, hides Content Studio, shows Analytics
        $permsPayload = AccessControl::effectivePermissions($creator);
        $permsPayload['content.create'] = false;
        $permsPayload['analytics.view'] = true;

        $navPayload = AccessControl::effectiveNav($creator);
        $navPayload['content.create'] = false;
        $navPayload['analytics.index'] = true;
        $navPayload['manage.blogs.index'] = false;

        $this->actingAs($superAdmin)
            ->putJson("/team/permissions/{$creator->id}", [
                'permissions' => $permsPayload,
                'nav' => $navPayload,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'has_overrides' => true]);

        $freshCreator = $creator->fresh();
        $this->assertFalse($freshCreator->can('content.create'));
        $this->assertFalse($freshCreator->hasPermissionTo('content.create'));
        $this->assertTrue($freshCreator->can('analytics.view'));
        $this->assertTrue($freshCreator->hasPermissionTo('analytics.view'));

        $routes = collect(AdminNav::sections($freshCreator, 0, 0, 0))
            ->flatMap(fn ($s) => collect($s['items'] ?? [])->pluck('route'))
            ->all();

        $this->assertNotContains('content.create', $routes);
        $this->assertNotContains('manage.blogs.index', $routes);
        $this->assertContains('analytics.index', $routes);

        // Cannot restrict a Super Admin account
        $this->actingAs($superAdmin)
            ->putJson("/team/permissions/{$superAdmin->id}", [
                'permissions' => ['content.create' => false],
                'nav' => ['dashboard' => false],
            ])
            ->assertStatus(422);

        // Reset restores default Creator role permissions & navigation
        $this->actingAs($superAdmin)
            ->deleteJson("/team/permissions/{$creator->id}/reset")
            ->assertStatus(200)
            ->assertJson(['success' => true, 'has_overrides' => false]);

        $restoredCreator = $creator->fresh();
        $this->assertTrue($restoredCreator->can('content.create'));
        $this->assertFalse($restoredCreator->can('analytics.view'));
    }

    public function test_super_admin_can_customize_per_user_blog_editor_options(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        // /team/permissions displays Blog Editor Options toggles
        $this->actingAs($superAdmin)
            ->get('/team/permissions')
            ->assertStatus(200)
            ->assertSee('Blog Editor Options')
            ->assertSee('Real-time spell &amp; grammar check', false);

        // Creator defaults: spell_check & media_upload ON; seo, extra_blocks, publish OFF
        $defaultHtml = $this->actingAs($creator)->get('/manage/blogs/create')->assertStatus(200)->getContent();
        $this->assertStringContainsString('::highlight(fm-spelling)', $defaultHtml);
        $this->assertStringContainsString('Check spelling', $defaultHtml);
        $this->assertStringContainsString('Add photo', $defaultHtml);
        $this->assertStringNotContainsString('SEO &amp; link', $defaultHtml);
        $this->assertStringNotContainsString('Extra blocks', $defaultHtml);

        // Super Admin enables SEO and disables spell_check & media_upload for this Creator
        $permsPayload = AccessControl::effectivePermissions($creator);
        $permsPayload['blog_editor.seo'] = true;
        $permsPayload['blog_editor.spell_check'] = false;
        $permsPayload['blog_editor.media_upload'] = false;
        $permsPayload['blog_editor.extra_blocks'] = false;

        $this->actingAs($superAdmin)
            ->putJson("/team/permissions/{$creator->id}", [
                'permissions' => $permsPayload,
                'nav' => AccessControl::effectiveNav($creator),
            ])
            ->assertStatus(200);

        $customHtml = $this->actingAs($creator->fresh())->get('/manage/blogs/create')->assertStatus(200)->getContent();
        $this->assertStringContainsString('SEO &amp; link', $customHtml);
        $this->assertStringContainsString('"spellCheckEnabled":false', $customHtml);
        $this->assertStringNotContainsString('Check spelling', $customHtml);
        $this->assertStringNotContainsString('Add photo', $customHtml);
        $this->assertStringNotContainsString('Extra blocks', $customHtml);

        // Backend strips disallowed extra_blocks & forces draft when publish is OFF
        $this->actingAs($creator->fresh())->post('/manage/blogs', [
            'title' => 'Creator Scoped Options Test Post',
            'body' => '<p>This is a clean paragraph written by the creator with enough characters.</p>',
            'status' => 'published',
            'content_sections_json' => json_encode([[
                'id' => 'blocked-sec',
                'type' => 'key_takeaways',
                'title' => 'Should Be Stripped',
                'placement' => 'after_body',
                'enabled' => true,
                'items' => ['Blocked item'],
            ]]),
            'seo_title' => 'Allowed SEO Title',
            'editor_customization_mounted' => '1',
        ])->assertRedirect(route('manage.blogs.index'));

        $post = \App\Models\BlogPost::where('title', 'Creator Scoped Options Test Post')->firstOrFail();
        $this->assertSame('draft', $post->status);
        $this->assertSame([], $post->content_sections ?? []);
        $this->assertSame('Allowed SEO Title', $post->seo_title);
    }

    public function test_sidebar_drawer_and_mobile_bottom_nav_stay_synced_with_permissions_and_hide_when_empty(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        // 1. Super Admin sees full 5-column mobile bottom bar and sidebar
        $saHtml = $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringContainsString('aria-label="Mobile quick navigation"', $saHtml);
        $this->assertStringContainsString('grid-cols-5', $saHtml);
        $this->assertStringContainsString('aria-label="Create content"', $saHtml);
        $this->assertStringContainsString('<span>More</span>', $saHtml);
        $this->assertStringContainsString('class="app-sidebar hidden lg:flex', $saHtml);

        // 2. Partial user: ONLY Dashboard + Blogs allowed; stale nav_permissions=true MUST NOT leak revoked permissions
        $allFalsePerms = array_fill_keys(AccessControl::allPermissionKeys(), false);
        $allFalsePerms['cms.blogs'] = true;

        $partialNav = array_fill_keys(AccessControl::allNavKeys(), false);
        $partialNav['dashboard'] = true;
        $partialNav['manage.blogs.index'] = true;
        // Intentionally leave stale nav overrides ON for revoked permissions:
        $partialNav['content.index'] = true;
        $partialNav['content.create'] = true;
        $partialNav['media.index'] = true;
        $partialNav['social.accounts'] = true;

        $creator->forceFill([
            'permission_overrides' => $allFalsePerms,
            'nav_permissions' => $partialNav,
        ])->save();

        $partialHtml = $this->actingAs($creator->fresh())->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringContainsString('aria-label="Mobile quick navigation"', $partialHtml);
        $this->assertStringContainsString('grid-cols-2', $partialHtml);
        $this->assertStringNotContainsString('aria-label="Create content"', $partialHtml);
        $this->assertStringNotContainsString('<span>Content</span>', $partialHtml);
        $this->assertStringNotContainsString('<span>Calendar</span>', $partialHtml);
        $this->assertStringNotContainsString('<span>More</span>', $partialHtml);
        $this->assertStringNotContainsString('Publishing Queue', $partialHtml);
        $this->assertStringNotContainsString('Media Library', $partialHtml);
        $this->assertStringNotContainsString('Connected channels', $partialHtml);
        $this->assertStringNotContainsString('Quick create options', $partialHtml);
        $this->assertStringNotContainsString('title="Notifications"', $partialHtml);
        $this->assertStringContainsString('Blogs', $partialHtml);
        $this->assertStringContainsString('Website CMS', $partialHtml);

        // Empty section headings must not render in desktop sidebar or mobile drawer
        $this->assertStringNotContainsString('aria-controls="sh-acc-publishing"', $partialHtml);
        $this->assertStringNotContainsString('aria-controls="sh-acc-channels_team"', $partialHtml);
        $this->assertStringNotContainsString('aria-controls="sh-acc-admin"', $partialHtml);

        // 3. Zero permissions + zero nav visibility: NO sidebar, NO mobile drawer, NO mobile bottom bar at all
        $creator->forceFill([
            'permission_overrides' => array_fill_keys(AccessControl::allPermissionKeys(), false),
            'nav_permissions' => array_fill_keys(AccessControl::allNavKeys(), false),
        ])->save();

        $zeroHtml = $this->actingAs($creator->fresh())->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('aria-label="Mobile quick navigation"', $zeroHtml);
        $this->assertStringNotContainsString('class="app-sidebar hidden lg:flex', $zeroHtml);
        $this->assertStringNotContainsString('aria-label="Mobile navigation drawer"', $zeroHtml);
        $this->assertStringNotContainsString('aria-label="Open navigation menu"', $zeroHtml);
        $this->assertStringNotContainsString('pb-mobile-nav', $zeroHtml);
        $this->assertStringNotContainsString('Quick create options', $zeroHtml);
        $this->assertStringNotContainsString('title="Notifications"', $zeroHtml);
        $this->assertStringContainsString('title="Sign out"', $zeroHtml);

        // 4. Admin with social.accounts hidden in nav_permissions must not see Channels footer widget
        $adminNav = AccessControl::effectiveNav($admin);
        $adminNav['social.accounts'] = false;
        $admin->forceFill(['nav_permissions' => $adminNav])->save();

        $adminHtml = $this->actingAs($admin->fresh())->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('sh-channel-status', $adminHtml);
        $this->assertStringNotContainsString('Connected channels', $adminHtml);
    }
}
