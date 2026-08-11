<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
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
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCardPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private Teacher $teacher;

    private Student $omar;

    private Student $lina;

    private Semester $semester;

    private ClassSubject $classSubject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);

        $this->semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        $classA = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'grade_level' => '5',
            'capacity' => 30,
        ]);

        $otherClass = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 6-A',
            'grade_level' => '6',
            'capacity' => 30,
        ]);

        $subject = Subject::create(['code' => 'SCI', 'name' => 'Science']);

        $this->teacherUser = $this->userWithRole('teacher');
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'employee_number' => 'T-1',
            'first_name' => 'Demo',
            'last_name' => 'Teacher',
            'email' => 'demo@school.test',
        ]);

        $this->classSubject = ClassSubject::create([
            'school_class_id' => $classA->id,
            'subject_id' => $subject->id,
            'teacher_id' => $this->teacher->id,
        ]);

        $this->omar = Student::create([
            'student_number' => 'S-1001',
            'first_name' => 'Omar',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->lina = Student::create([
            'student_number' => 'S-1002',
            'first_name' => 'Lina',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        Enrollment::create([
            'student_id' => $this->omar->id,
            'school_class_id' => $classA->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        Enrollment::create([
            'student_id' => $this->lina->id,
            'school_class_id' => $otherClass->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function studentUser(Student $student, string $role = 'student'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $student->update(['user_id' => $user->id]);

        return $user;
    }

    private function seedGrades(): void
    {
        Grade::create([
            'student_id' => $this->omar->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'grade_type' => 'quiz',
            'score' => 40,
            'max_score' => 50,
        ]);
        Grade::create([
            'student_id' => $this->omar->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'grade_type' => 'final',
            'score' => 95,
            'max_score' => 100,
        ]);
    }

    public function test_student_can_download_their_own_report_card_pdf(): void
    {
        $this->seedGrades();

        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->get(route('grades.report-pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="report-card-S-1001.pdf"')
            ->assertSee('%PDF-', false);
    }

    public function test_student_cannot_download_another_students_report_card(): void
    {
        $this->seedGrades();

        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->get(route('grades.report-pdf-student', $this->lina))
            ->assertForbidden();
    }

    public function test_teacher_can_download_any_report_card(): void
    {
        $this->seedGrades();

        $this->actingAs($this->teacherUser)
            ->get(route('grades.report-pdf-student', $this->omar))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="report-card-S-1001.pdf"')
            ->assertSee('%PDF-', false);
    }

    public function test_parent_can_download_a_linked_childs_report_card(): void
    {
        $this->seedGrades();

        $parent = $this->userWithRole('parent');

        $guardian = Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'email' => 'guardian@school.test',
        ]);

        $this->omar->update(['parent_id' => $guardian->id]);

        $this->actingAs($parent)
            ->get(route('grades.report-pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }

    public function test_parent_with_no_linked_child_cannot_download(): void
    {
        $parent = $this->userWithRole('parent');

        // No Guardian row exists for this user → no children → 404, not a
        // crash or an empty PDF.
        $this->actingAs($parent)
            ->get(route('grades.report-pdf'))
            ->assertNotFound();
    }

    public function test_accountant_cannot_download_report_cards(): void
    {
        $this->seedGrades();

        $accountant = $this->userWithRole('accountant');

        $this->actingAs($accountant)
            ->get(route('grades.report-pdf'))
            ->assertForbidden();

        $this->actingAs($accountant)
            ->get(route('grades.report-pdf-student', $this->omar))
            ->assertForbidden();
    }

    public function test_teacher_and_admin_hit_404_on_the_self_route(): void
    {
        $this->seedGrades();

        // Teachers/admins have no linked student profile, so the self-service
        // route (no student param) must not silently render — it 404s and
        // pushes them to the explicit-student route instead.
        $this->actingAs($this->teacherUser)
            ->get(route('grades.report-pdf'))
            ->assertNotFound();

        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('grades.report-pdf'))
            ->assertNotFound();

        // The explicit-student route still works for them.
        $this->actingAs($admin)
            ->get(route('grades.report-pdf-student', $this->omar))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }
}
