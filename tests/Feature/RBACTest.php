<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RBACTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');

        $response = $this->get('/content');
        $response->assertRedirect('/login');

        $response = $this->get('/settings/general');
        $response->assertRedirect('/login');
    }

    public function test_super_admin_has_full_system_access(): void
    {
        $superAdmin = User::where('email', 'irfan.manzoor@fmmedia.in')->first();

        $this->actingAs($superAdmin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/settings/general')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/settings/integrations')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/team')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/activity-logs')->assertStatus(200);
    }

    public function test_creator_is_restricted_from_admin_and_settings_modules(): void
    {
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        // Creator cannot access general settings
        $this->actingAs($creator)->get('/settings/general')->assertStatus(403);

        // Creator cannot access integrations settings
        $this->actingAs($creator)->get('/settings/integrations')->assertStatus(403);

        // Creator cannot access approvals queue
        $this->actingAs($creator)->get('/approvals')->assertStatus(403);

        // Creator cannot access activity audit logs
        $this->actingAs($creator)->get('/activity-logs')->assertStatus(403);
    }

    public function test_admin_cannot_create_another_super_admin(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();

        $response = $this->actingAs($admin)->post('/team', [
            'name' => 'Illegitimate Admin',
            'email' => 'attacker@socialhub.internal',
            'role' => 'Admin',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(403);
    }
}
