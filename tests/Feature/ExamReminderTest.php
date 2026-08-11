<?php

namespace Tests\Feature;

use App\Mail\ExamReminderMail;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Exam;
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
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExamReminderTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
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

    private function subject(): Subject
    {
        return Subject::firstOrCreate([
            'code' => 'MATH101',
        ], [
            'name' => 'Mathematics',
        ]);
    }

    private function teacher(): Teacher
    {
        return Teacher::create([
            'employee_number' => 'T-REM-'.random_int(1000, 9999),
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

    private function exam(int $daysFromNow): Exam
    {
        return Exam::create([
            'school_class_id' => $this->schoolClass()->id,
            'class_subject_id' => $this->assignment()->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Midterm — Algebra',
            'exam_type' => 'midterm',
            'exam_date' => now()->addDays($daysFromNow)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => 'Hall A',
            'status' => 'scheduled',
        ]);
    }

    /**
     * An enrolled student linked to a user account and a guardian user.
     */
    private function studentWithFamily(): array
    {
        $studentUser = $this->userWithRole('student', 'omar@example.com');
        $parentUser = $this->userWithRole('parent', 'parent@example.com');

        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
        ]);

        $student = Student::create([
            'student_number' => 'S-REM-'.random_int(1000, 9999),
            'first_name' => 'Omar',
            'last_name' => 'Student',
            'status' => 'active',
            'user_id' => $studentUser->id,
            'parent_id' => $guardian->id,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'semester_id' => $this->semester()->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        return ['student' => $student, 'guardian' => $guardian];
    }

    // ---------- the command ----------

    public function test_command_emails_student_and_parent_for_upcoming_exam(): void
    {
        $this->seedAll();
        Mail::fake();

        $this->exam(2); // within the 48h window
        $family = $this->studentWithFamily();

        $this->artisan('exams:send-reminders')->assertSuccessful();

        // One email to the student account + one to the parent account.
        Mail::assertSent(ExamReminderMail::class, 2);
        Mail::assertSent(ExamReminderMail::class, fn (ExamReminderMail $mail) => $mail->hasTo('omar@example.com'));
        Mail::assertSent(ExamReminderMail::class, fn (ExamReminderMail $mail) => $mail->hasTo('parent@example.com'));

        $this->assertDatabaseHas('exam_reminders', [
            'exam_id' => Exam::first()->id,
            'student_id' => $family['student']->id,
        ]);
    }

    public function test_command_does_not_resend_on_a_second_run(): void
    {
        $this->seedAll();
        Mail::fake();

        $this->exam(2);
        $this->studentWithFamily();

        $this->artisan('exams:send-reminders')->assertSuccessful();
        $this->artisan('exams:send-reminders')->assertSuccessful();

        Mail::assertSent(ExamReminderMail::class, 2);
        $this->assertDatabaseCount('exam_reminders', 1);
    }

    public function test_opted_out_student_is_not_emailed(): void
    {
        $this->seedAll();
        Mail::fake();

        $this->exam(2);
        $family = $this->studentWithFamily();
        $family['student']->update(['exam_reminders_enabled' => false]);

        $this->artisan('exams:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('exam_reminders', 0);
    }

    public function test_far_future_exam_is_not_reminded(): void
    {
        $this->seedAll();
        Mail::fake();

        $this->exam(10); // well outside the 48h window
        $this->studentWithFamily();

        $this->artisan('exams:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('exam_reminders', 0);
    }

    public function test_student_without_any_contact_does_not_crash(): void
    {
        $this->seedAll();
        Mail::fake();

        $this->exam(2);

        // Enrolled student with no linked user and no guardian.
        $student = Student::create([
            'student_number' => 'S-REM-'.random_int(1000, 9999),
            'first_name' => 'Alone',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'semester_id' => $this->semester()->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        $this->artisan('exams:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('exam_reminders', 0);
    }

    // ---------- the opt-out toggle ----------

    public function test_student_can_toggle_their_own_reminders(): void
    {
        $this->seedAll();

        $family = $this->studentWithFamily();
        $studentUser = $family['student']->user;

        $this->actingAs($studentUser)
            ->post(route('exams.reminders.toggle', $family['student']->id), ['enabled' => false])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $family['student']->id,
            'exam_reminders_enabled' => false,
        ]);

        // And back on.
        $this->actingAs($studentUser)
            ->post(route('exams.reminders.toggle', $family['student']->id), ['enabled' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $family['student']->id,
            'exam_reminders_enabled' => true,
        ]);
    }

    public function test_parent_can_toggle_their_child_but_not_someone_elses(): void
    {
        $this->seedAll();

        $family = $this->studentWithFamily();
        $parentUser = $family['guardian']->user;

        // Own child: allowed.
        $this->actingAs($parentUser)
            ->post(route('exams.reminders.toggle', $family['student']->id), ['enabled' => false])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $family['student']->id,
            'exam_reminders_enabled' => false,
        ]);

        // Someone else's child: forbidden.
        $other = Student::create([
            'student_number' => 'S-REM-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Child',
            'status' => 'active',
        ]);
        Enrollment::create([
            'student_id' => $other->id,
            'semester_id' => $this->semester()->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        $this->actingAs($parentUser)
            ->post(route('exams.reminders.toggle', $other->id), ['enabled' => false])
            ->assertForbidden();

        $this->assertDatabaseHas('students', ['id' => $other->id, 'exam_reminders_enabled' => true]);
    }

    public function test_toggle_requires_a_boolean(): void
    {
        $this->seedAll();

        $family = $this->studentWithFamily();

        $this->actingAs($family['student']->user)
            ->post(route('exams.reminders.toggle', $family['student']->id), ['enabled' => 'nope'])
            ->assertSessionHasErrors('enabled');

        $this->assertDatabaseHas('students', [
            'id' => $family['student']->id,
            'exam_reminders_enabled' => true,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $this->post(route('exams.reminders.toggle', 1), ['enabled' => false])
            ->assertRedirect(route('login'));
    }

    public function test_my_exams_payload_includes_reminder_students(): void
    {
        $this->seedAll();

        $family = $this->studentWithFamily();
        $this->exam(2);

        $this->actingAs($family['student']->user)
            ->get(route('exams.my'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exams/My')
                ->has('reminder_students', 1)
                ->where('reminder_students.0.student_id', $family['student']->id)
                ->where('reminder_students.0.reminders_enabled', true));
    }
}
