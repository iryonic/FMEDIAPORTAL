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
            $response->assertSee('#673DE6', false);
            $response->assertDontSee('#4CBB17');
            $response->assertDontSee('#EFFAE9');
            $response->assertDontSee('#172019');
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
            '/settings/storage',
            '/settings/system',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($superAdmin)->get($uri);
            $response->assertStatus(200, "Failed rendering {$uri}");
            $response->assertDontSee('#4CBB17');
            $response->assertDontSee('#EFFAE9');
            $response->assertDontSee('#F8FAF7');
            $response->assertDontSee('#172019');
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
            $dash->assertDontSee('#4CBB17');
            $dash->assertDontSee('#EFFAE9');
            $dash->assertDontSee('#172019');
            $dash->assertDontSee('#D7F36A');
            $dash->assertDontSee('#172B4D');
            $dash->assertDontSee('#3478F6');

            $create = $this->actingAs($user)->get('/content/create');
            $create->assertStatus(200);
            $create->assertDontSee('#4CBB17');
            $create->assertDontSee('#EFFAE9');
            $create->assertDontSee('#D7F36A');
            $create->assertDontSee('#172B4D');
            $create->assertDontSee('#3478F6');
            $create->assertDontSee('btn-teal');
        }
    }

    public function test_sidebar_renders_fixed_cleanly_and_boots_theme_before_paint(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();
        $response = $this->actingAs($superAdmin)->get('/content');
        $response->assertStatus(200);

        $html = $response->getContent();
        $headEnd = strpos($html, '</head>');
        $this->assertNotFalse($headEnd);
        $head = substr($html, 0, $headEnd);

        $this->assertStringContainsString("localStorage.getItem('socialhub_theme')", $head);
        $this->assertStringContainsString("classList.toggle('dark', dark)", $head);

        $response->assertSee('app-theme-toggle-btn', false);
        $response->assertSee('app-sidebar-collapse-btn', false);
        $response->assertSee('sidebar-collapsed', false);
        $response->assertDontSee('href="team.index"', false);
        $response->assertDontSee('href="settings.profile"', false);
        $response->assertDontSee('href="dashboard"', false);
        $response->assertSee('href="'.route('team.index').'"', false);
        $response->assertSee('href="'.route('settings.profile').'"', false);

        // Verify sidebar active state has no glowing box-shadow, Dark Mode uses pure pitch black, and toggle squash avoids double translation
        $appCss = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('--color-background: #000000;', $appCss);
        $this->assertStringContainsString('box-shadow: none !important;', $appCss);
        $this->assertStringContainsString('overflow: hidden;', $appCss);
        $this->assertStringContainsString('ui-knob-squash-on', $appCss);
        $this->assertStringContainsString('transform-origin: right center;', $appCss);
        $this->assertStringNotContainsString('width: 22px;', $appCss);
        $this->assertStringNotContainsString('translateX(20px)', $appCss);

        $toggleBlade = file_get_contents(resource_path('views/components/ui/toggle.blade.php'));
        $this->assertStringContainsString('ui-toggle-track overflow-hidden', $toggleBlade);

        // Verify custom sidebar-panel, topbar-panel, and clean icon components are wired cleanly
        $iconBlade = file_get_contents(resource_path('views/components/ui/icon.blade.php'));
        $this->assertLessThan(60, substr_count($iconBlade, "\n"));
        $this->assertStringContainsString("'md' => 'w-[18px] h-[18px]'", $iconBlade);
        $this->assertFileExists(resource_path('views/components/ui/sidebar-panel.blade.php'));
        $this->assertFileExists(resource_path('views/components/ui/topbar-panel.blade.php'));
        $response->assertSee('app-topbar sticky top-0', false);
        $response->assertSee('app-sidebar hidden lg:flex', false);

        // Verify dashboards render live clock without trailing anchor arrows or noisy Pro/Live sidebar badges
        $dashHtml = $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Intl.DateTimeFormat', $dashHtml);
        $this->assertStringNotContainsString('&rarr;', $dashHtml);
        $this->assertStringNotContainsString('>Pro<', $dashHtml);
        $this->assertStringNotContainsString('>Live<', $dashHtml);

        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();
        $creatorHtml = $this->actingAs($creator)->get('/dashboard')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Idea Spark', $creatorHtml);
        $this->assertStringContainsString('Intl.DateTimeFormat', $creatorHtml);
        $this->assertStringNotContainsString('&rarr;', $creatorHtml);
    }

    public function test_custom_modal_teleports_to_body_and_centers_to_viewport(): void
    {
        $composerUser = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $html = $this->actingAs($composerUser)->get('/content/create')->assertStatus(200)->getContent();

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString('fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-6 overflow-y-auto', $html);
        $this->assertStringContainsString('sm:my-auto bg-white border border-[#E5E7F0] rounded-t-[16px] sm:rounded-[12px]', $html);

        $searchRes = $this->actingAs($composerUser)->getJson('/search?q=Fmmedia');
        $searchRes->assertStatus(200)->assertJsonStructure(['groups']);

        $appCss = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse(preg_match('/@keyframes sh-page-enter\s*\{[^}]*\}/s', $appCss, $m));
        $this->assertStringNotContainsString('transform:', $m[0]);
    }
}
