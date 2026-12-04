<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_auth_views_render_with_new_design_system(): void
    {
        foreach (['/login', '/forgot-password', '/reset-password/sample-token?email=zeeshan.khan@fmmedia.in'] as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);
            $response->assertDontSee('#D7F36A');
            $response->assertDontSee('#1D1B2B');
            $response->assertDontSee('#172B4D');
            $response->assertDontSee('#3478F6');
            $response->assertDontSee('#F5F7FA');
        }
    }

    public function test_all_super_admin_screens_render_without_errors_or_legacy_palette(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();
        $sampleContent = Content::first();
        $pendingContent = Content::where('status', 'submitted')->first() ?? $sampleContent;

        $routes = [
            '/dashboard',
            '/content',
            '/content/create',
            '/content/drafts',
            "/content/{$sampleContent->id}/edit",
            '/approvals',
            "/approvals/{$pendingContent->id}",
            '/publishing/queue',
            '/publishing/published',
            '/publishing/failed',
            '/calendar',
            '/media',
            '/social/accounts',
            '/social/integrations',
            '/analytics',
            '/team',
            '/team/creators',
            '/activity-logs',
            '/notifications',
            '/manage/portfolio',
            '/manage/videos',
            '/manage/blogs',
            '/manage/blogs/create',
            '/manage/site',
            '/manage/legal',
            '/settings/account',
            '/settings/general',
            '/settings/integrations',
            '/settings/content',
            '/settings/notifications',
            '/settings/system',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($superAdmin)->get($uri);
            $response->assertStatus(200, "Failed rendering {$uri}");
            $response->assertDontSee('#D7F36A');
            $response->assertDontSee('#1D1B2B');
            $response->assertDontSee('#EFF6D5');
            $response->assertDontSee('#172B4D');
            $response->assertDontSee('#3478F6');
            $response->assertDontSee('#F5F7FA');
            $response->assertDontSee('#F4F7FF');
            $response->assertDontSee('#EAF1FF');
            $response->assertDontSee('btn-teal');
        }
    }

    public function test_admin_and_creator_dashboards_render_cleanly(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        foreach ([$admin, $creator] as $user) {
            $dash = $this->actingAs($user)->get('/dashboard');
            $dash->assertStatus(200);
            $dash->assertDontSee('#D7F36A');
            $dash->assertDontSee('#172B4D');
            $dash->assertDontSee('#3478F6');

            $create = $this->actingAs($user)->get('/content/create');
            $create->assertStatus(200);
            $create->assertDontSee('#D7F36A');
            $create->assertDontSee('#172B4D');
            $create->assertDontSee('#3478F6');
            $create->assertDontSee('btn-teal');
        }
    }

    public function test_sidebar_renders_with_synchronous_prepaint_boot_and_no_fouc_classes(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();
        $response = $this->actingAs($superAdmin)->get('/content');
        $response->assertStatus(200);

        $html = $response->getContent();
        $headEnd = strpos($html, '</head>');
        $this->assertNotFalse($headEnd);
        $head = substr($html, 0, $headEnd);

        $this->assertStringContainsString("localStorage.getItem('socialhub_sidebar_collapsed')", $head);
        $this->assertStringContainsString("classList.add('sidebar-collapsed')", $head);

        $response->assertSee('app-sidebar-collapse-btn', false);
        $response->assertSee('app-topbar-toggle', false);
        $response->assertDontSee(":class=\"sidebarCollapsed ? 'lg:w-[72px]' : 'lg:w-[248px]'\"", false);
        $response->assertDontSee(":class=\"sidebarCollapsed ? 'lg:hidden' : ''\"", false);
    }

    public function test_custom_modal_teleports_to_body_and_centers_to_viewport(): void
    {
        $composerUser = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $html = $this->actingAs($composerUser)->get('/content/create')->assertStatus(200)->getContent();

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString('h-[100dvh] z-50 flex items-center justify-center', $html);
        $this->assertStringContainsString('my-auto bg-white border border-[#E4E4E7] rounded-[18px]', $html);

        $appCss = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse(preg_match('/@keyframes sh-page-enter\s*\{[^}]*\}/s', $appCss, $m));
        $this->assertStringNotContainsString('transform:', $m[0]);
    }
}
