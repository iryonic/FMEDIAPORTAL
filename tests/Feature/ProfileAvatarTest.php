<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_every_role_can_upload_replace_see_and_remove_profile_photo(): void
    {
        Storage::fake('public');

        foreach (['Super Admin', 'Admin', 'Creator'] as $roleName) {
            $user = User::factory()->create([
                'name' => "{$roleName} Tester",
                'status' => 'active',
            ]);
            $user->assignRole(Role::findByName($roleName, 'web'));

            // 1. Upload avatar via JSON endpoint (live uploader path)
            $firstFile = UploadedFile::fake()->image('portrait1.png', 256, 256);
            $res = $this->actingAs($user)
                ->postJson(route('settings.avatar.update'), ['avatar' => $firstFile]);

            $res->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('has_avatar', true);

            $user->refresh();
            $this->assertNotNull($user->avatar);
            Storage::disk('public')->assertExists($user->avatar);
            $this->assertTrue($user->hasAvatar());
            $this->assertStringContainsString('/storage/'.$user->avatar, (string) $user->local_avatar_url);
            $firstPath = $user->avatar;

            // 2. Rendered pages include the user's real avatar URL
            $accountRes = $this->actingAs($user)->get(route('settings.profile'));
            $accountRes->assertOk()->assertSee($user->avatar, false);

            $dashRes = $this->actingAs($user)->get(route('dashboard'));
            $dashRes->assertOk()->assertSee($user->avatar, false);

            if ($roleName === 'Super Admin') {
                $teamRes = $this->actingAs($user)->get(route('team.index'));
                $teamRes->assertOk()->assertSee($user->avatar, false);

                $activityRes = $this->actingAs($user)->get(route('activity.index'));
                $activityRes->assertOk()->assertSee($user->avatar, false);
            }

            if ($roleName === 'Creator') {
                $superAdmin = User::role('Super Admin')->firstOrFail();
                $creatorsRes = $this->actingAs($superAdmin)->get(route('team.creators'));
                $creatorsRes->assertOk()->assertSee($user->avatar, false);
            }

            // Ensure topbar trigger, account popover & mobile sidebar drawer include the live photo
            $dashRes->assertSee('src="'.asset('storage/'.$user->avatar), false);

            // Public homepage "Our Team" section shows the uploaded photo for active top members
            $publicHome = $this->get(route('public.home'));
            $publicHome->assertOk();
            if ($roleName === 'Super Admin') {
                // Ensure this newly created user is within top 4 active users by checking existing seeded user directly
                $user->forceFill(['status' => 'active'])->save();
                $firstSeeded = User::where('status', 'active')->orderBy('id')->firstOrFail();
                $firstSeeded->forceFill(['avatar' => $user->avatar])->save();
                $this->get(route('public.home'))
                    ->assertOk()
                    ->assertSee($user->avatar, false);
                $firstSeeded->forceFill(['avatar' => null])->save();
            }

            // 3. Replace avatar removes old file cleanly
            $secondFile = UploadedFile::fake()->image('portrait2.webp', 300, 300);
            $replaceRes = $this->actingAs($user)
                ->postJson(route('settings.avatar.update'), ['avatar' => $secondFile]);

            $replaceRes->assertOk()->assertJsonPath('success', true);
            $user->refresh();
            $this->assertNotEquals($firstPath, $user->avatar);
            Storage::disk('public')->assertMissing($firstPath);
            Storage::disk('public')->assertExists($user->avatar);
            $secondPath = $user->avatar;

            // 4. Remove avatar clears column and disk file
            $deleteRes = $this->actingAs($user)
                ->deleteJson(route('settings.avatar.destroy'));

            $deleteRes->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('has_avatar', false)
                ->assertJsonPath('avatar_url', null);

            $user->refresh();
            $this->assertNull($user->avatar);
            $this->assertFalse($user->hasAvatar());
            Storage::disk('public')->assertMissing($secondPath);
        }
    }

    public function test_avatar_upload_rejects_invalid_and_oversized_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole(Role::findByName('Creator', 'web'));

        $badFile = UploadedFile::fake()->create('script.txt', 20, 'text/plain');
        $this->actingAs($user)
            ->postJson(route('settings.avatar.update'), ['avatar' => $badFile])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['avatar']);

        $tooBig = UploadedFile::fake()->image('huge.jpg')->size(5000);
        $this->actingAs($user)
            ->postJson(route('settings.avatar.update'), ['avatar' => $tooBig])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['avatar']);
    }
}
