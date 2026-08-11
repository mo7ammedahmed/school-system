<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function guardian(array $overrides = []): Guardian
    {
        return Guardian::create(array_merge([
            'first_name' => 'Salem',
            'last_name' => 'Al-Otaibi',
            'phone' => '+966500000001',
            'email' => 'salem@example.com',
        ], $overrides));
    }

    public function test_admin_can_create_and_edit_a_guardian(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('guardians.store'), [
                'first_name' => 'Salem',
                'last_name' => 'Al-Otaibi',
                'phone' => '+966500000001',
                'email' => 'salem@example.com',
                'national_id' => '1045123456',
            ])
            ->assertRedirect(route('guardians.index'));

        $guardian = Guardian::where('email', 'salem@example.com')->first();

        $this->assertNotNull($guardian);
        $this->assertEquals('Salem Al-Otaibi', $guardian->full_name);
        $this->assertEquals('1045123456', $guardian->national_id);

        $this->actingAs($admin)
            ->patch(route('guardians.update', $guardian->id), [
                'first_name' => 'Salem',
                'last_name' => 'Al-Qahtani',
                'phone' => '+966500000002',
                'email' => 'salem@example.com',
                'national_id' => '1045123456',
            ])
            ->assertRedirect(route('guardians.index'));

        $this->assertEquals('Al-Qahtani', $guardian->fresh()->last_name);
    }

    public function test_guardian_validation_rejects_duplicate_email(): void
    {
        $this->guardian();

        $this->actingAs($this->admin())
            ->post(route('guardians.store'), [
                'first_name' => 'Another',
                'last_name' => 'Guardian',
                'email' => 'salem@example.com',
            ])
            ->assertSessionHasErrors('email');

        $this->assertEquals(1, Guardian::count());
    }

    public function test_user_account_link_must_be_unique_across_guardians(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('parent');

        $this->guardian(['user_id' => $user->id]);

        $this->actingAs($this->admin())
            ->post(route('guardians.store'), [
                'first_name' => 'Second',
                'last_name' => 'Guardian',
                'user_id' => $user->id,
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertEquals(1, Guardian::count());
    }

    public function test_linked_account_must_have_the_parent_role(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');

        $this->actingAs($admin)
            ->post(route('guardians.store'), [
                'first_name' => 'Bad',
                'last_name' => 'Link',
                'user_id' => $teacher->id,
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertEquals(0, Guardian::count());
    }

    public function test_admin_can_delete_a_guardian_without_children(): void
    {
        $guardian = $this->guardian();

        $this->actingAs($this->admin())
            ->delete(route('guardians.destroy', $guardian->id))
            ->assertRedirect(route('guardians.index'));

        $this->assertDatabaseMissing('parents', ['id' => $guardian->id]);
    }

    public function test_guardian_with_children_cannot_be_deleted(): void
    {
        $guardian = $this->guardian();
        $student = Student::create([
            'first_name' => 'Child',
            'last_name' => 'One',
            'student_number' => 'STU-9001',
            'parent_id' => $guardian->id,
        ]);

        $this->assertTrue($student->exists);

        $this->actingAs($this->admin())
            ->delete(route('guardians.destroy', $guardian->id))
            ->assertRedirect(route('guardians.index'));

        $this->assertDatabaseHas('parents', ['id' => $guardian->id]);
        $this->assertTrue(session()->has('error'));
    }

    public function test_index_lists_children_count_and_linked_account(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $guardian = $this->guardian(['user_id' => $user->id]);

        Student::create([
            'first_name' => 'Child',
            'last_name' => 'One',
            'student_number' => 'STU-9002',
            'parent_id' => $guardian->id,
        ]);

        $this->actingAs($admin)
            ->get(route('guardians.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Guardians/Index')
                ->has('guardians.data', 1)
                ->where('guardians.data.0.students_count', 1)
                ->where('guardians.data.0.user.name', $user->name)
            );
    }

    public function test_search_filters_guardians(): void
    {
        $this->guardian(['first_name' => 'Salem', 'email' => 'salem@example.com']);
        $this->guardian(['first_name' => 'Noura', 'email' => 'noura@example.com']);

        $this->actingAs($this->admin())
            ->get(route('guardians.index', ['search' => 'Salem']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('guardians.data', 1)
                ->where('guardians.data.0.first_name', 'Salem')
            );
    }

    public function test_access_matrix(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $guardian = $this->guardian();

        $roles = ['teacher', 'accountant', 'student', 'parent'];
        foreach ($roles as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('guardians.index'))
                ->assertForbidden();
        }

        $guest = User::factory()->create();
        $this->actingAs($guest)
            ->get(route('guardians.index'))
            ->assertForbidden();

        $this->actingAs($guest)
            ->post(route('guardians.store'), [
                'first_name' => 'Nope',
                'last_name' => 'Nope',
            ])
            ->assertForbidden();

        $this->actingAs($guest)
            ->delete(route('guardians.destroy', $guardian->id))
            ->assertForbidden();

        $this->assertDatabaseHas('parents', ['id' => $guardian->id]);
    }
}
