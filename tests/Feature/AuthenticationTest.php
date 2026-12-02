<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SocialHub');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $response = $this->post('/login', [
            'email' => 'irfan.manzoor@fmmedia.in',
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $this->post('/login', [
            'email' => 'irfan.manzoor@fmmedia.in',
            'password' => 'WrongPassword',
        ]);

        $this->assertGuest();
    }

    public function test_inactive_or_suspended_users_cannot_login(): void
    {
        $user = User::where('email', 'towseef.dar@fmmedia.in')->first();
        $user->status = 'suspended';
        $user->save();

        $this->post('/login', [
            'email' => 'towseef.dar@fmmedia.in',
            'password' => 'Password123!',
        ]);

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::where('email', 'zeeshan.khan@fmmedia.in')->first();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
