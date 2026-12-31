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
}
