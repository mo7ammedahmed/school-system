<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudFlowTest extends TestCase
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

    public function test_class_crud_flow(): void
    {
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);

        $this->actingAs($this->admin())
            ->post(route('classes.store'), [
                'academic_year_id' => $year->id,
                'name' => 'Grade 5-A',
                'grade_level' => 'Grade 5',
                'capacity' => 30,
            ])
            ->assertRedirect(route('classes.index'));

        $class = SchoolClass::where('name', 'Grade 5-A')->first();

        $this->assertNotNull($class);
        $this->assertEquals($year->id, $class->academic_year_id);

        $this->actingAs($this->admin())
            ->patch(route('classes.update', $class->id), [
                'academic_year_id' => $year->id,
                'name' => 'Grade 5-B',
                'capacity' => 25,
            ])
            ->assertRedirect(route('classes.index'));

        $this->assertSame('Grade 5-B', $class->fresh()->name);

        $this->actingAs($this->admin())
            ->delete(route('classes.destroy', $class->id))
            ->assertRedirect(route('classes.index'));

        $this->assertDatabaseMissing('school_classes', ['id' => $class->id]);
    }

    public function test_subject_crud_flow_and_unique_code(): void
    {
        $this->actingAs($this->admin())
            ->post(route('subjects.store'), [
                'code' => 'MATH101',
                'name' => 'Mathematics',
            ])
            ->assertRedirect(route('subjects.index'));

        // Duplicate code must fail validation.
        $this->actingAs($this->admin())
            ->post(route('subjects.store'), [
                'code' => 'MATH101',
                'name' => 'Duplicate',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('subjects', 1);
    }

    public function test_student_and_teacher_creation_with_linked_user(): void
    {
        $this->admin(); // seeds roles first

        $user = User::factory()->create();
        $user->assignRole('teacher');

        $this->actingAs($user->fresh())
            ->post(route('teachers.store'), [
                'employee_number' => 'T-2001',
                'first_name' => 'Mona',
                'last_name' => 'Hassan',
                'user_id' => $user->id,
            ])
            ->assertForbidden(); // teacher lacks teachers.manage

        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('teachers.store'), [
                'employee_number' => 'T-2001',
                'first_name' => 'Mona',
                'last_name' => 'Hassan',
                'user_id' => $user->id,
            ])
            ->assertRedirect(route('teachers.index'));

        $teacher = Teacher::where('employee_number', 'T-2001')->first();

        $this->assertNotNull($teacher);
        $this->assertEquals($user->id, $teacher->user_id);

        $this->actingAs($admin)
            ->post(route('students.store'), [
                'student_number' => 'S-2025-100',
                'first_name' => 'Lina',
                'last_name' => 'Hassan',
                'status' => 'active',
            ])
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('students', ['student_number' => 'S-2025-100']);
    }

    public function test_enrollment_flow_duplicate_reactivates_instead_of_error(): void
    {
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
        $class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'capacity' => 30,
        ]);
        $student = Student::create([
            'student_number' => 'S-2025-200',
            'first_name' => 'Noor',
            'last_name' => 'Ali',
            'status' => 'active',
        ]);

        $admin = $this->admin();

        // First enrollment.
        $this->actingAs($admin)
            ->post(route('enrollments.store'), [
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'semester_id' => $semester->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('enrollments.index'));

        // Duplicate student+semester POST: must NOT insert a second row —
        // the controller updates (reactivates) the existing enrollment.
        $this->actingAs($admin)
            ->post(route('enrollments.store'), [
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'semester_id' => $semester->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('enrollments.index'));

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_store_reactivates_existing_withdrawn_enrollment(): void
    {
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
        $class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'capacity' => 30,
        ]);
        $student = Student::create([
            'student_number' => 'S-2025-201',
            'first_name' => 'Rami',
            'last_name' => 'Ali',
            'status' => 'active',
        ]);

        $existing = Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'semester_id' => $semester->id,
            'status' => 'withdrawn',
        ]);

        // POST store with same student+semester should update (reactivate).
        $this->actingAs($this->admin())
            ->post(route('enrollments.store'), [
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'semester_id' => $semester->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('enrollments.index'));

        $this->assertSame('active', $existing->fresh()->status);
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_user_creation_requires_valid_role(): void
    {
        $this->actingAs($this->admin())
            ->post(route('users.store'), [
                'name' => 'Bad Role',
                'email' => 'bad@school.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'superadmin',
            ])
            ->assertSessionHasErrors('role');
    }
}
