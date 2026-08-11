<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Support\Privacy;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrivacyTest extends TestCase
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

    public function test_collection_is_enabled_by_default(): void
    {
        $this->assertTrue(Privacy::nationalIdCollectionEnabled());
        $this->assertSame(true, Setting::get('national_id_collection', true));
    }

    public function test_privacy_screen_shows_collection_state_and_stored_counts(): void
    {
        $admin = $this->admin();

        Student::create([
            'student_number' => 'PDPL-1',
            'first_name' => 'One',
            'last_name' => 'Student',
            'status' => 'active',
            'national_id' => '1010101010',
        ]);
        Student::create([
            'student_number' => 'PDPL-2',
            'first_name' => 'Two',
            'last_name' => 'Student',
            'status' => 'active',
            'national_id' => '2020202020',
        ]);
        Student::create([
            'student_number' => 'PDPL-3',
            'first_name' => 'Three',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        Guardian::create([
            'first_name' => 'G',
            'last_name' => 'Guardian',
            'national_id' => '3030303030',
        ]);

        $this->actingAs($admin)
            ->get(route('privacy.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Privacy/Edit')
                ->where('national_id_collection', true)
                ->where('stored.total', 3)
                ->where('stored.students', 2)
                ->where('stored.guardians', 1)
            );
    }

    public function test_privacy_screen_is_hidden_from_other_roles(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        foreach (['accountant', 'teacher', 'student', 'parent'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('privacy.edit'))
                ->assertForbidden();
        }
    }

    public function test_toggle_can_be_switched_off_and_back_on(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('privacy.update'), ['national_id_collection' => false])
            ->assertRedirect(route('privacy.edit'));

        $this->assertFalse(Privacy::nationalIdCollectionEnabled());

        $this->actingAs($admin)
            ->put(route('privacy.update'), ['national_id_collection' => true])
            ->assertRedirect(route('privacy.edit'));

        $this->assertTrue(Privacy::nationalIdCollectionEnabled());
    }

    public function test_collection_off_discards_national_id_on_student_create(): void
    {
        $admin = $this->admin();
        Setting::set('national_id_collection', false);

        $this->actingAs($admin)->post(route('students.store'), [
            'student_number' => 'PDPL-CREATE',
            'first_name' => 'No',
            'last_name' => 'Collect',
            'status' => 'active',
            'national_id' => '4040404040',
        ])->assertRedirect(route('students.index'));

        $stored = Student::where('student_number', 'PDPL-CREATE')->firstOrFail();
        $this->assertNull($stored->national_id);
        $this->assertSame(0, Privacy::storedNationalIds()['total']);
    }

    public function test_collection_off_preserves_stored_id_and_ignores_changes_on_student_update(): void
    {
        $admin = $this->admin();

        $student = Student::create([
            'student_number' => 'PDPL-KEEP',
            'first_name' => 'Keep',
            'last_name' => 'Mine',
            'status' => 'active',
            'national_id' => '5050505050',
        ]);

        Setting::set('national_id_collection', false);

        // A (crafted) edit attempts to swap the ID — it must be ignored, and
        // the stored value preserved rather than wiped.
        $this->actingAs($admin)->patch(route('students.update', $student->id), [
            'student_number' => 'PDPL-KEEP',
            'first_name' => 'Keep',
            'last_name' => 'Mine',
            'status' => 'active',
            'national_id' => '9999999999',
        ])->assertRedirect(route('students.index'));

        $student->refresh();
        $this->assertSame('5050505050', $student->national_id);
        $this->assertSame(1, Privacy::storedNationalIds()['total']);
    }

    public function test_collection_off_discards_national_id_on_guardian_create(): void
    {
        $admin = $this->admin();
        Setting::set('national_id_collection', false);

        $this->actingAs($admin)->post(route('guardians.store'), [
            'first_name' => 'No',
            'last_name' => 'Collect',
            'national_id' => '6060606060',
        ])->assertRedirect(route('guardians.index'));

        $stored = Guardian::where('first_name', 'No')->firstOrFail();
        $this->assertNull($stored->national_id);
    }

    public function test_dashboard_shows_pdpl_counts_for_admin(): void
    {
        $admin = $this->admin();

        Student::create([
            'student_number' => 'PDPL-DASH-1',
            'first_name' => 'Dash',
            'last_name' => 'Student',
            'status' => 'active',
            'national_id' => '7070707070',
        ]);
        Guardian::create([
            'first_name' => 'Dash',
            'last_name' => 'Guardian',
            'national_id' => '8080808080',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pdpl.collection_enabled', true)
                ->where('pdpl.total', 2)
                ->where('pdpl.students', 1)
                ->where('pdpl.guardians', 1)
            );
    }
}
