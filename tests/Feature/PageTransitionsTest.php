<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PageTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function generalPayload(array $overrides = []): array
    {
        return array_merge([
            'app_name' => 'Fmmedia',
            'company_name' => 'Fmmedia Network India Pvt. Ltd.',
            'company_email' => 'desk@fmmedia.in',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'login_max_attempts' => 5,
            'login_lockout_minutes' => 1,
            'page_transitions_present' => '1',
        ], $overrides);
    }

    public function test_super_admin_controls_page_transitions_visibility_style_and_scope(): void
    {
        $sa = User::where('email', 'irfan.manzoor@fmmedia.in')->firstOrFail();

        // Default ON across both Admin & Public
        $this->actingAs($sa)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sh-pt-root"', false)
            ->assertSee('data-style="curtain"', false);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('id="sh-pt-root"', false)
            ->assertSee('data-style="curtain"', false);

        // Turn OFF completely
        $this->actingAs($sa)->postJson(route('settings.general.update'), $this->generalPayload([
            'page_transitions_enabled' => 0,
            'page_transition_style' => 'fade',
            'page_transition_scope' => 'both',
        ]))->assertOk()
            ->assertJsonPath('page_transitions_enabled', false)
            ->assertJsonPath('page_transition_style', 'fade');

        Cache::forget('site_content_manager:all');

        $this->actingAs($sa)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('id="sh-pt-root"', false);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertDontSee('id="sh-pt-root"', false);

        // Settings page still mounts preview host so Super Admin can preview styles while OFF
        $this->actingAs($sa)->get(route('settings.general'))
            ->assertOk()
            ->assertSee('id="sh-pt-root"', false)
            ->assertSee('data-enabled="0"', false);

        // Public-only scope with Radial Iris
        $this->actingAs($sa)->postJson(route('settings.general.update'), $this->generalPayload([
            'page_transitions_enabled' => 1,
            'page_transition_style' => 'iris',
            'page_transition_scope' => 'public',
        ]))->assertOk()
            ->assertJsonPath('page_transitions_enabled', true)
            ->assertJsonPath('page_transition_style', 'iris')
            ->assertJsonPath('page_transition_scope', 'public');

        Cache::forget('site_content_manager:all');

        $this->actingAs($sa)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('id="sh-pt-root"', false);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('id="sh-pt-root"', false)
            ->assertSee('data-style="iris"', false);

        // Admin-only scope with Studio Shutters
        $this->actingAs($sa)->postJson(route('settings.general.update'), $this->generalPayload([
            'page_transitions_enabled' => 1,
            'page_transition_style' => 'layers',
            'page_transition_scope' => 'admin',
        ]))->assertOk();

        Cache::forget('site_content_manager:all');

        $this->actingAs($sa)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="sh-pt-root"', false)
            ->assertSee('data-style="layers"', false);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertDontSee('id="sh-pt-root"', false);
    }

    public function test_non_super_admin_cannot_change_page_transition_settings(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        $this->actingAs($admin)->postJson(route('settings.general.update'), $this->generalPayload([
            'page_transitions_enabled' => 0,
        ]))->assertStatus(403);

        $this->actingAs($creator)->postJson(route('settings.general.update'), $this->generalPayload([
            'page_transitions_enabled' => 0,
        ]))->assertStatus(403);
    }
}
