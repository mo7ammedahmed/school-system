<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReleasesTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_admin_can_view_release_notes(): void
    {
        $this->seedAll();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('releases.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Releases/Index')
            ->has('releases')
            ->where('releases.0.version', 'v1.70'));
    }

    public function test_release_notes_are_hidden_from_other_roles(): void
    {
        $this->seedAll();

        foreach (['accountant', 'teacher', 'student', 'parent'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('releases.index'))
                ->assertForbidden();
        }
    }
}
