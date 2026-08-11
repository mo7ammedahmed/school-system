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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCoreTest extends TestCase
{
    use RefreshDatabase;

    private function seedAcademicGraph(): array
    {
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);

        $active = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        $teacher = Teacher::create([
            'employee_number' => 'T-1001',
            'first_name' => 'Ahmed',
            'last_name' => 'Al-Farsi',
        ]);

        $guardian = Guardian::create([
            'first_name' => 'Khalid',
            'last_name' => 'Al-Otaibi',
        ]);

        $student = Student::create([
            'student_number' => 'S-2025-001',
            'first_name' => 'Sara',
            'last_name' => 'Al-Otaibi',
            'gender' => 'female',
            'parent_id' => $guardian->id,
        ]);

        $class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'capacity' => 30,
        ]);

        $subject = Subject::create(['code' => 'MATH101', 'name' => 'Mathematics']);

        $assignment = ClassSubject::create([
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'semester_id' => $active->id,
            'status' => 'active',
        ]);

        Attendance::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'semester_id' => $active->id,
            'attendance_date' => '2025-09-15',
            'status' => 'present',
        ]);

        Grade::create([
            'student_id' => $student->id,
            'class_subject_id' => $assignment->id,
            'semester_id' => $active->id,
            'grade_type' => 'quiz',
            'score' => 18,
            'max_score' => 20,
        ]);

        return compact('year', 'active', 'teacher', 'guardian', 'student', 'class', 'subject', 'assignment');
    }

    public function test_active_semester_helper_returns_only_the_active_semester(): void
    {
        $this->seedAcademicGraph();

        $active = Semester::active();

        $this->assertNotNull($active);
        $this->assertTrue($active->is_active);
        $this->assertSame('First Semester', $active->name);
        $this->assertSame(1, Semester::query()->isActive()->count());
    }

    public function test_academic_year_current_helper(): void
    {
        $this->seedAcademicGraph();

        $this->assertSame('2025/2026', AcademicYear::current()->name);
    }

    public function test_teacher_teaches_subjects_through_class_subject_pivot(): void
    {
        $data = $this->seedAcademicGraph();

        $this->assertTrue($data['teacher']->classSubjects->contains('subject_id', $data['subject']->id));
        $this->assertSame('Mathematics', $data['teacher']->classSubjects->first()->subject->name);
    }

    public function test_student_links_to_guardian_and_class(): void
    {
        $data = $this->seedAcademicGraph();

        $student = $data['student']->load(['guardian', 'schoolClasses']);

        $this->assertSame('Khalid Al-Otaibi', $student->guardian->full_name);
        $this->assertTrue($student->schoolClasses->contains('id', $data['class']->id));
        $this->assertSame('Grade 5-A', $student->currentEnrollment()->schoolClass->name);
    }

    public function test_enrollment_attendance_grade_all_reference_active_semester(): void
    {
        $data = $this->seedAcademicGraph();

        $this->assertSame($data['active']->id, Enrollment::first()->semester_id);
        $this->assertSame($data['active']->id, Attendance::first()->semester_id);
        $this->assertSame($data['active']->id, Grade::first()->semester_id);
    }

    public function test_grade_percentage_helper(): void
    {
        $data = $this->seedAcademicGraph();

        $this->assertSame(90.0, $data['assignment']->grades->first()->percentage());
    }
}
