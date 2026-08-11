<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_seed_builds_the_full_demo_graph(): void
    {
        $this->seed();

        // Two academic years, four semesters, single current year + active semester.
        $this->assertSame(2, AcademicYear::count());
        $this->assertSame(4, Semester::count());
        $this->assertSame(1, AcademicYear::where('is_current', true)->count());
        $this->assertSame(1, Semester::where('is_active', true)->count());

        $current = AcademicYear::where('is_current', true)->firstOrFail();
        $this->assertSame('2025/2026', $current->name);
        $this->assertSame(2, $current->semesters()->count());
        $this->assertFalse(AcademicYear::where('name', '2024/2025')->firstOrFail()->is_current);

        // Staff, subjects, classes and the teaching map.
        $this->assertSame(4, Teacher::count());
        $this->assertSame(4, Subject::count());
        $this->assertSame(3, SchoolClass::count());

        // Every class takes every subject exactly once (unique map respected).
        $uniquePairs = ClassSubject::query()
            ->get(['school_class_id', 'subject_id'])
            ->unique(fn ($row) => $row->school_class_id.'-'.$row->subject_id)
            ->count();
        $this->assertSame(3 * 4, ClassSubject::count());
        $this->assertSame(ClassSubject::count(), $uniquePairs);
        $this->assertSame(
            ClassSubject::count(),
            ClassSubject::whereNotNull('teacher_id')->count(),
        );

        // Students + guardians with enrollments, attendance and a graded quiz.
        $this->assertSame(4, Student::count());
        $this->assertSame(2, Guardian::count());
        $this->assertSame(4, Enrollment::count());
        $this->assertSame(8, Attendance::count());
        $this->assertSame(4, Grade::count());

        // Admin account still seeded.
        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->hasRole('admin'));

        // One demo account per role, linked to the seeded records.
        foreach (['accountant', 'teacher', 'student', 'parent'] as $role) {
            $user = User::where('email', $role.'@school.test')->firstOrFail();
            $this->assertTrue($user->hasRole($role));
        }

        $this->assertNotNull(
            Teacher::where('employee_number', 'T-1001')->firstOrFail()->user_id,
        );
        $this->assertNotNull(
            Student::where('student_number', 'S-2025-001')->firstOrFail()->user_id,
        );
        $this->assertNotNull(
            Guardian::where('phone', '0550000001')->firstOrFail()->user_id,
        );

        // Every enrollment points at the active semester.
        $active = Semester::where('is_active', true)->firstOrFail();
        foreach (Enrollment::all() as $enrollment) {
            $this->assertSame($active->id, $enrollment->semester_id);
        }
    }

    public function test_seeding_twice_does_not_duplicate(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(2, AcademicYear::count());
        $this->assertSame(3, SchoolClass::count());
        $this->assertSame(12, ClassSubject::count());
        $this->assertSame(4, Student::count());
        $this->assertSame(5, User::count()); // admin + 4 demo roles
    }
}
