<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Grade;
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

class ExamResultsTest extends TestCase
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

    private function schoolClass(): SchoolClass
    {
        return SchoolClass::firstOrCreate([
            'name' => 'Grade 5-A',
        ], [
            'academic_year_id' => $this->year()->id,
            'grade_level' => 5,
            'capacity' => 30,
        ]);
    }

    private ?Subject $subject = null;

    private function subject(): Subject
    {
        return $this->subject ??= Subject::firstOrCreate([
            'code' => 'MATH101',
        ], [
            'name' => 'Mathematics',
        ]);
    }

    private ?Teacher $teacher = null;

    private function teacher(): Teacher
    {
        return $this->teacher ??= Teacher::create([
            'employee_number' => 'T-RES-'.random_int(1000, 9999),
            'first_name' => 'Aisha',
            'last_name' => 'Mohammed',
        ]);
    }

    private function assignment(): ClassSubject
    {
        return ClassSubject::firstOrCreate([
            'school_class_id' => $this->schoolClass()->id,
            'subject_id' => $this->subject()->id,
        ], [
            'teacher_id' => $this->teacher()->id,
        ]);
    }

    private function exam(string $status = 'scheduled'): Exam
    {
        return Exam::create([
            'school_class_id' => $this->schoolClass()->id,
            'class_subject_id' => $this->assignment()->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Midterm — Algebra',
            'exam_type' => 'midterm',
            'exam_date' => '2025-12-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => 'Hall A',
            'status' => $status,
            'max_score' => 100,
        ]);
    }

    private function student(string $name = 'Omar'): Student
    {
        $student = Student::create([
            'student_number' => 'S-RES-'.random_int(1000, 9999),
            'first_name' => $name,
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'semester_id' => $this->semester()->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        return $student;
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    private function teacherUser(): User
    {
        $user = $this->userWithRole('teacher');
        $this->teacher()->update(['user_id' => $user->id]);

        return $user;
    }

    // ---------- status transitions ----------

    public function test_status_moves_forward_through_the_lifecycle(): void
    {
        $this->seedAll();

        $exam = $this->exam('scheduled');

        $this->actingAs($this->admin())
            ->post(route('exams.status', $exam->id), ['status' => 'in_progress'])
            ->assertRedirect();

        $this->assertDatabaseHas('exams', ['id' => $exam->id, 'status' => 'in_progress']);

        $this->actingAs($this->admin())
            ->post(route('exams.status', $exam->id), ['status' => 'completed'])
            ->assertRedirect();

        $this->assertDatabaseHas('exams', ['id' => $exam->id, 'status' => 'completed']);
    }

    public function test_backward_jumps_are_rejected_but_reopen_is_allowed(): void
    {
        $this->seedAll();

        $exam = $this->exam('completed');

        // completed → scheduled is a backward jump: blocked.
        $this->actingAs($this->admin())
            ->post(route('exams.status', $exam->id), ['status' => 'scheduled'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('exams', ['id' => $exam->id, 'status' => 'completed']);

        // completed → in progress (reopen to fix results): allowed.
        $this->actingAs($this->admin())
            ->post(route('exams.status', $exam->id), ['status' => 'in_progress'])
            ->assertRedirect();

        $this->assertDatabaseHas('exams', ['id' => $exam->id, 'status' => 'in_progress']);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->seedAll();

        $exam = $this->exam();

        $this->actingAs($this->admin())
            ->post(route('exams.status', $exam->id), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
    }

    public function test_only_the_owning_teacher_can_change_status(): void
    {
        $this->seedAll();

        $otherTeacher = Teacher::create([
            'employee_number' => 'T-RES-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Teacher',
        ]);
        $otherUser = $this->userWithRole('teacher');
        $otherTeacher->update(['user_id' => $otherUser->id]);

        $exam = $this->exam();

        $this->actingAs($otherUser)
            ->post(route('exams.status', $exam->id), ['status' => 'in_progress'])
            ->assertForbidden();

        $this->assertDatabaseHas('exams', ['id' => $exam->id, 'status' => 'scheduled']);
    }

    // ---------- results entry ----------

    public function test_results_are_locked_until_the_exam_starts(): void
    {
        $this->seedAll();

        $exam = $this->exam('scheduled');
        $student = $this->student();

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [[
                    'student_id' => $student->id,
                    'score' => 85,
                    'max_score' => 100,
                ]],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('exam_results', 0);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_teacher_bulk_saves_results_and_mirrors_them_into_grades(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student('Omar');
        $lina = $this->student('Lina');

        $this->actingAs($this->teacherUser())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [
                    ['student_id' => $omar->id, 'score' => 85, 'max_score' => 100, 'remark' => 'Good'],
                    ['student_id' => $lina->id, 'score' => 92, 'max_score' => 100, 'remark' => null],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('exam_results', 2);

        // Both results exist with the right scores.
        $this->assertDatabaseHas('exam_results', ['exam_id' => $exam->id, 'student_id' => $omar->id, 'score' => '85.00']);
        $this->assertDatabaseHas('exam_results', ['exam_id' => $exam->id, 'student_id' => $lina->id, 'score' => '92.00']);

        // Each result is mirrored into a grade row linked back by exam_result_id,
        // typed like the exam so the report card shows it as a midterm.
        foreach (ExamResult::all() as $result) {
            $this->assertDatabaseHas('grades', [
                'exam_result_id' => $result->id,
                'student_id' => $result->student_id,
                'class_subject_id' => $exam->class_subject_id,
                'semester_id' => $exam->semester_id,
                'grade_type' => 'midterm',
                'title' => 'Midterm — Algebra',
                'score' => $result->score,
            ]);
        }
    }

    public function test_resaving_a_result_updates_the_same_rows(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student();

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 80, 'max_score' => 100]],
            ]);

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 90, 'max_score' => 100, 'remark' => 'Improved']],
            ]);

        $this->assertDatabaseCount('exam_results', 1);
        $result = ExamResult::first();
        $this->assertEquals('90.00', $result->score);

        $this->assertDatabaseCount('grades', 1);
        $this->assertDatabaseHas('grades', [
            'exam_result_id' => $result->id,
            'score' => '90.00',
            'remark' => 'Improved',
        ]);
    }

    public function test_blank_rows_are_skipped_and_all_blank_is_rejected(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student('Omar');
        $lina = $this->student('Lina');

        // One filled, one blank → only the filled row saves.
        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [
                    ['student_id' => $omar->id, 'score' => 85, 'max_score' => 100],
                    ['student_id' => $lina->id, 'score' => '', 'max_score' => 100],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('exam_results', 1);

        // All blank → nothing to save.
        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [
                    ['student_id' => $omar->id, 'score' => '', 'max_score' => 100],
                ],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('exam_results', 1);
    }

    public function test_non_enrolled_student_is_rejected(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $outsider = Student::create([
            'student_number' => 'S-RES-'.random_int(1000, 9999),
            'first_name' => 'Outside',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $outsider->id, 'score' => 50, 'max_score' => 100]],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('exam_results', 0);
    }

    public function test_other_teacher_cannot_enter_results(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student();

        $otherTeacher = Teacher::create([
            'employee_number' => 'T-RES-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Teacher',
        ]);
        $otherUser = $this->userWithRole('teacher');
        $otherTeacher->update(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser)
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 50, 'max_score' => 100]],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('exam_results', 0);
    }

    public function test_removing_a_result_deletes_the_grade_mirror(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student();

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 75, 'max_score' => 100]],
            ]);

        $result = ExamResult::first();
        $this->assertDatabaseCount('grades', 1);

        $this->actingAs($this->admin())
            ->delete(route('exam-results.destroy', $result->id))
            ->assertRedirect();

        $this->assertDatabaseCount('exam_results', 0);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_deleting_an_exam_removes_its_results_and_mirrors(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student();

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 75, 'max_score' => 100]],
            ]);

        $this->assertDatabaseCount('exam_results', 1);
        $this->assertDatabaseCount('grades', 1);

        $this->actingAs($this->admin())
            ->delete(route('exams.destroy', $exam->id))
            ->assertRedirect();

        // The cascade cleans the results AND their grade mirrors — no stale
        // grades can outlive the exam that produced them.
        $this->assertDatabaseCount('exam_results', 0);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_score_cannot_exceed_the_exam_total(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student();

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 200, 'max_score' => 100]],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('exam_results', 0);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_results_screen_shows_the_roster_and_lock_state(): void
    {
        $this->seedAll();

        $exam = $this->exam('scheduled');
        $omar = $this->student();

        $this->actingAs($this->admin())
            ->get(route('exams.results', $exam->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exams/Results')
                ->where('entry_locked', true)
                ->where('exam.title', 'Midterm — Algebra')
                ->where('exam.status', 'scheduled')
                ->has('students', 1)
                ->where('students.0.student_id', $omar->id));
    }

    // ---------- report card feed ----------

    public function test_results_feed_the_report_card(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');
        $omar = $this->student();

        $this->actingAs($this->admin())
            ->post(route('exams.results.store', $exam->id), [
                'results' => [['student_id' => $omar->id, 'score' => 85, 'max_score' => 100]],
            ]);

        $this->actingAs($this->admin())
            ->get(route('grades.report-student', $omar->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Grades/Report')
                ->has('card.subjects', 1)
                ->where('card.subjects.0.grades.0.title', 'Midterm — Algebra')
                ->where('card.subjects.0.grades.0.grade_type', 'midterm')
                ->where('card.subjects.0.grades.0.percentage', 85)
                ->where('card.subjects.0.average_percent', 85)
                ->where('card.overall_average', 85));
    }

    // ---------- access ----------

    public function test_access_matrix_for_results(): void
    {
        $this->seedAll();

        $exam = $this->exam('in_progress');

        foreach (['accountant', 'student', 'parent'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('exams.results', $exam->id))
                ->assertForbidden();

            $this->actingAs($this->userWithRole($role))
                ->post(route('exams.results.store', $exam->id), ['results' => []])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('exam_results', 0);
    }
}
