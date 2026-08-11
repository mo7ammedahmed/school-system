<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PendingCountsTest extends TestCase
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

    private ?AcademicYear $year = null;

    private function year(): AcademicYear
    {
        return $this->year ??= AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
    }

    private ?Semester $semester = null;

    private function semester(): Semester
    {
        return $this->semester ??= Semester::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
    }

    /**
     * A teacher user with a linked Teacher record teaching one class+subject.
     *
     * @return array{user: User, teacher: Teacher, class: SchoolClass, subject: Subject, assignment: ClassSubject}
     */
    private function teacherWorld(string $className): array
    {
        $user = $this->userWithRole('teacher');
        $teacher = Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'T-PEND-'.random_int(1000, 9999),
            'first_name' => 'Teach',
            'last_name' => 'One',
        ]);
        $class = SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => $className,
            'grade_level' => 5,
            'capacity' => 30,
        ]);
        $subject = Subject::create(['code' => 'SUB-'.random_int(1000, 9999), 'name' => 'Science']);
        $assignment = ClassSubject::create([
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        return compact('user', 'teacher', 'class', 'subject', 'assignment');
    }

    private function studentUser(): User
    {
        $user = $this->userWithRole('student');
        Student::create([
            'student_number' => 'S-PEND-'.random_int(1000, 9999),
            'first_name' => 'Omar',
            'last_name' => 'Student',
            'status' => 'active',
            'user_id' => $user->id,
        ]);

        return $user;
    }

    /**
     * @param  array{subject: Subject, class: SchoolClass, teacher: Teacher}  $world
     */
    private function quiz(array $world): Quiz
    {
        return Quiz::create([
            'title' => 'Photosynthesis quiz',
            'subject_id' => $world['subject']->id,
            'school_class_id' => $world['class']->id,
            'semester_id' => $this->semester()->id,
            'teacher_id' => $world['teacher']->id,
            'score_policy' => Quiz::SCORE_POLICY_LAST,
            'status' => Quiz::STATUS_PUBLISHED,
        ]);
    }

    private function submittedAttempt(Quiz $quiz, User $studentUser): QuizAttempt
    {
        $student = Student::where('user_id', $studentUser->id)->firstOrFail();

        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $studentUser->id,
            'student_id' => $student->id,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => QuizAttempt::STATUS_SUBMITTED,
        ]);
    }

    /**
     * @param  array{class: SchoolClass, assignment: ClassSubject}  $world
     */
    private function inProgressExam(array $world): Exam
    {
        return Exam::create([
            'school_class_id' => $world['class']->id,
            'class_subject_id' => $world['assignment']->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Science midterm',
            'exam_type' => 'midterm',
            'exam_date' => '2025-12-10',
            'start_time' => '09:00',
            'status' => 'in_progress',
        ]);
    }

    private function invoiceFor(Student $student, string $status): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'INV-PEND-'.random_int(1000, 9999),
            'student_id' => $student->id,
            'semester_id' => $this->semester()->id,
            'amount' => 1000,
            'status' => $status,
        ]);
    }

    public function test_admin_sees_every_pending_count(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        $world = $this->teacherWorld('Grade 5-A');
        $studentUser = $this->studentUser();
        $student = Student::where('user_id', $studentUser->id)->firstOrFail();

        $this->invoiceFor($student, Invoice::STATUS_OVERDUE);
        $this->invoiceFor($student, Invoice::STATUS_PAID);
        Lead::create(['name' => 'Fresh Lead', 'email' => 'fresh@example.com', 'phone' => '0550000000', 'status' => 'new']);
        Lead::create(['name' => 'Old Lead', 'email' => 'old@example.com', 'phone' => '0550000000', 'status' => 'contacted']);
        $this->submittedAttempt($this->quiz($world), $studentUser);
        $this->inProgressExam($world);

        $this->actingAs($admin)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('pending.invoices', 1)
            ->assertJsonPath('pending.leads', 1)
            ->assertJsonPath('pending.quizzes', 1)
            ->assertJsonPath('pending.materials', 0)
            ->assertJsonPath('pending.exams', 1);
    }

    public function test_teacher_sees_only_their_own_pending_items(): void
    {
        $this->seedAll();

        $mine = $this->teacherWorld('Grade 5-A');
        $theirs = $this->teacherWorld('Grade 6-A');
        $studentUser = $this->studentUser();

        $this->submittedAttempt($this->quiz($mine), $studentUser);
        $this->inProgressExam($mine);

        // Another teacher's pending items must never leak into the first's counts.
        $this->submittedAttempt($this->quiz($theirs), $studentUser);
        $this->inProgressExam($theirs);

        $this->actingAs($mine['user'])
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('pending.quizzes', 1)
            ->assertJsonPath('pending.exams', 1)
            ->assertJsonPath('pending.invoices', 0)
            ->assertJsonPath('pending.leads', 0);
    }

    public function test_student_and_accountant_see_only_their_scope(): void
    {
        $this->seedAll();

        $world = $this->teacherWorld('Grade 5-A');
        $studentUser = $this->studentUser();
        $student = Student::where('user_id', $studentUser->id)->firstOrFail();

        $this->invoiceFor($student, Invoice::STATUS_OVERDUE);
        $this->submittedAttempt($this->quiz($world), $studentUser);
        $this->inProgressExam($world);

        // Student: no management permissions — every badge stays dark.
        $this->actingAs($studentUser)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('pending.invoices', 0)
            ->assertJsonPath('pending.leads', 0)
            ->assertJsonPath('pending.quizzes', 0)
            ->assertJsonPath('pending.exams', 0);

        // Accountant: finance only — sees the overdue queue, nothing else.
        $accountant = $this->userWithRole('accountant');
        $this->actingAs($accountant)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('pending.invoices', 1)
            ->assertJsonPath('pending.leads', 0)
            ->assertJsonPath('pending.quizzes', 0)
            ->assertJsonPath('pending.exams', 0);
    }

    public function test_only_pending_states_count(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        $world = $this->teacherWorld('Grade 5-A');
        $studentUser = $this->studentUser();
        $student = Student::where('user_id', $studentUser->id)->firstOrFail();

        $quiz = $this->quiz($world);
        $this->submittedAttempt($quiz, $studentUser);

        // A graded attempt and a scheduled exam must NOT inflate the badges.
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $studentUser->id,
            'student_id' => $student->id,
            'started_at' => now()->subDay(),
            'submitted_at' => now()->subDay(),
            'score' => 10,
            'status' => QuizAttempt::STATUS_GRADED,
        ]);
        Exam::create([
            'school_class_id' => $world['class']->id,
            'class_subject_id' => $world['assignment']->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Scheduled only',
            'exam_type' => 'quiz',
            'exam_date' => '2026-01-05',
            'start_time' => '09:00',
            'status' => 'scheduled',
        ]);
        $this->inProgressExam($world);

        $this->actingAs($admin)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('pending.quizzes', 1)
            ->assertJsonPath('pending.exams', 1);
    }

    public function test_pending_counts_are_shared_on_every_page(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $world = $this->teacherWorld('Grade 5-A');
        $this->inProgressExam($world);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('bell.pending.exams', 1)
                ->where('bell.pending.invoices', 0));
    }
}
