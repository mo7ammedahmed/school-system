<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Pdf\ExamCalendarPdf;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamExportTest extends TestCase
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
            'employee_number' => 'T-EXP-'.random_int(1000, 9999),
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

    private function exam(array $overrides = []): Exam
    {
        return Exam::create(array_merge([
            'school_class_id' => $this->schoolClass()->id,
            'class_subject_id' => $this->assignment()->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Midterm — Algebra',
            'exam_type' => 'midterm',
            'exam_date' => '2025-12-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room' => 'Hall A',
            'status' => 'scheduled',
        ], $overrides));
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    // ---------- the endpoint ----------

    public function test_admin_can_download_the_calendar_pdf(): void
    {
        $this->seedAll();

        $this->exam(['status' => 'completed']);
        // A second exam in the same class but a different slot.
        $this->exam(['status' => 'in_progress', 'exam_date' => '2025-12-11']);

        $response = $this->actingAs($this->admin())
            ->get(route('exams.export', [
                'school_class_id' => $this->schoolClass()->id,
                'semester_id' => $this->semester()->id,
            ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="exams-calendar-Grade-5-A.pdf"');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_export_without_a_class_filter_names_the_file_for_all_classes(): void
    {
        $this->seedAll();

        $this->exam();

        $this->actingAs($this->admin())
            ->get(route('exams.export', ['semester_id' => $this->semester()->id]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="exams-calendar-All-classes.pdf"');
    }

    public function test_teacher_can_export_within_their_scope(): void
    {
        $this->seedAll();

        $teacherUser = $this->userWithRole('teacher');
        $this->teacher()->update(['user_id' => $teacherUser->id]);
        $this->exam();

        // Another class, taught by someone else, with its own exam.
        $otherClass = SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Grade 6-A',
            'grade_level' => 6,
            'capacity' => 30,
        ]);
        $otherTeacher = Teacher::create([
            'employee_number' => 'T-EXP-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Teacher',
        ]);
        $otherAssignment = ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $this->subject()->id,
            'teacher_id' => $otherTeacher->id,
        ]);
        Exam::create([
            'school_class_id' => $otherClass->id,
            'class_subject_id' => $otherAssignment->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Science exam',
            'exam_type' => 'final',
            'exam_date' => '2025-12-15',
            'start_time' => '10:00',
        ]);

        // The teacher's export is scoped to their own class.
        $this->actingAs($teacherUser)
            ->get(route('exams.export', ['semester_id' => $this->semester()->id]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="exams-calendar-All-classes.pdf"');

        $this->actingAs($teacherUser)
            ->get(route('exams.export', [
                'school_class_id' => $otherClass->id,
                'semester_id' => $this->semester()->id,
            ]))
            ->assertOk();
    }

    public function test_export_with_no_exams_still_renders(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->get(route('exams.export', ['semester_id' => $this->semester()->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_access_matrix_for_export(): void
    {
        $this->seedAll();

        foreach (['accountant', 'student', 'parent'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('exams.export'))
                ->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $this->get(route('exams.export'))->assertRedirect(route('login'));
    }

    // ---------- the document itself ----------

    public function test_calendar_pdf_html_keeps_unicode_and_rows(): void
    {
        $pdf = new ExamCalendarPdf(
            'Exams Calendar',
            'School — Generated 2026-08-06',
            'Class: Grade 5-A · Semester: First Semester',
            'Exams: 1 · Completed: 1',
        );

        $pdf->addRow([
            '10 Dec 2025',
            '09:00 — 11:00',
            'الرياضيات',
            'Midterm',
            'Hall A',
            'أ. عائشة',
            'Completed',
        ]);

        $html = $pdf->html();

        // The Arabic subject and teacher names survive HTML-escaped output
        // intact — the mPDF OTL pipeline renders them, not '?'.
        $this->assertStringContainsString('الرياضيات', $html);
        $this->assertStringContainsString('أ. عائشة', $html);
        $this->assertStringContainsString('09:00 — 11:00', $html);
        $this->assertStringContainsString('Completed', $html);

        // Outputs real PDF bytes.
        $this->assertStringStartsWith('%PDF', $pdf->output());
    }
}
