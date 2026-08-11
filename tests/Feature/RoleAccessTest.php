<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTES = [
        'users.index' => 'users.manage',
        'users.create' => 'users.manage',
        'classes.index' => 'classes.manage',
        'classes.create' => 'classes.manage',
        'subjects.index' => 'subjects.manage',
        'subjects.create' => 'subjects.manage',
        'students.index' => 'students.manage',
        'students.create' => 'students.manage',
        'teachers.index' => 'teachers.manage',
        'teachers.create' => 'teachers.manage',
        'enrollments.index' => 'enrollments.manage',
        'enrollments.create' => 'enrollments.manage',
    ];

    private function seedRoles(): void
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

    public function test_admin_can_access_all_management_pages(): void
    {
        $this->seedRoles();
        $admin = $this->userWithRole('admin');

        foreach (array_keys(self::ROUTES) as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_non_admin_roles_are_forbidden_from_management_pages(): void
    {
        $this->seedRoles();

        foreach (['accountant', 'teacher', 'student', 'parent'] as $role) {
            $user = $this->userWithRole($role);

            foreach (array_keys(self::ROUTES) as $route) {
                $this->actingAs($user)->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedRoles();

        foreach (array_keys(self::ROUTES) as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_admin_can_create_and_delete_a_user_with_role(): void
    {
        $this->seedRoles();
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'New Teacher',
                'email' => 'new.teacher@school.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'teacher',
            ])
            ->assertRedirect(route('users.index'));

        $created = User::where('email', 'new.teacher@school.test')->first();

        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('teacher'));

        $this->actingAs($admin)
            ->delete(route('users.destroy', $created->id))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $this->seedRoles();
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin->id))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
