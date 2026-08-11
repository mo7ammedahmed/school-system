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
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceGradeExportTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private Teacher $teacher;

    private Student $omar;

    private Student $lina;

    private SchoolClass $classA;

    private Subject $subject;

    private ClassSubject $classSubject;

    private Semester $semester;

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

        $this->classA = SchoolClass::create([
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

        $this->subject = Subject::create(['code' => 'SCI', 'name' => 'Science']);
        $otherSubject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);

        $this->teacherUser = $this->userWithRole('teacher');
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'employee_number' => 'T-1',
            'first_name' => 'Demo',
            'last_name' => 'Teacher',
            'email' => 'demo@school.test',
        ]);

        // Teacher teaches Science in Grade 5-A only (not Grade 6-A, not Math).
        $this->classSubject = ClassSubject::create([
            'school_class_id' => $this->classA->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
        ]);

        // A Math class-subject nobody teaches (for the 403 tests).
        ClassSubject::create([
            'school_class_id' => $this->classA->id,
            'subject_id' => $otherSubject->id,
            'teacher_id' => null,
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

        // Omar is in Grade 5-A; Lina is not enrolled anywhere relevant.
        Enrollment::create([
            'student_id' => $this->omar->id,
            'school_class_id' => $this->classA->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        // A student enrolled in the *other* class, so the attendance screen
        // for Grade 5-A never shows her.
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

    // ---------- Attendance ----------

    public function test_teacher_sees_only_their_class_roster(): void
    {
        $response = $this->actingAs($this->teacherUser)
            ->get(route('attendance.index', ['school_class_id' => $this->classA->id]));

        $response->assertOk();

        $response->assertInertia(fn ($page) => $page
            ->component('Attendance/Index')
            ->where('filters.school_class_id', (string) $this->classA->id)
            ->has('roster', 1)
            ->where('roster.0.student_name', 'Omar Student'));
    }

    public function test_teacher_cannot_mark_a_class_they_do_not_teach(): void
    {
        $otherClass = SchoolClass::where('name', 'Grade 6-A')->firstOrFail();

        $this->actingAs($this->teacherUser)
            ->get(route('attendance.index', ['school_class_id' => $otherClass->id]))
            ->assertForbidden();

        $this->actingAs($this->teacherUser)
            ->post(route('attendance.store'), [
                'school_class_id' => $otherClass->id,
                'date' => '2026-01-10',
                'attendance' => [[
                    'student_id' => $this->lina->id,
                    'status' => 'present',
                ]],
            ])
            ->assertForbidden();
    }

    public function test_teacher_bulk_saves_attendance_and_upserts(): void
    {
        $date = '2026-01-10';

        $this->actingAs($this->teacherUser)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->classA->id,
                'date' => $date,
                'attendance' => [
                    ['student_id' => $this->omar->id, 'status' => 'late', 'remark' => 'Bus delay'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->omar->id,
            'school_class_id' => $this->classA->id,
            'attendance_date' => $date.' 00:00:00',
            'status' => 'late',
            'semester_id' => $this->semester->id,
        ]);

        // Second save on the same day upserts instead of duplicating.
        $this->actingAs($this->teacherUser)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->classA->id,
                'date' => $date,
                'attendance' => [
                    ['student_id' => $this->omar->id, 'status' => 'present', 'remark' => ''],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, Attendance::query()
            ->where('student_id', $this->omar->id)
            ->whereDate('attendance_date', $date)
            ->count());
        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->omar->id,
            'attendance_date' => $date.' 00:00:00',
            'status' => 'present',
        ]);
    }

    public function test_store_ignores_students_not_enrolled_in_the_class(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->classA->id,
                'date' => '2026-01-10',
                'attendance' => [
                    // Lina is enrolled in the other class.
                    ['student_id' => $this->lina->id, 'status' => 'absent'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $this->lina->id,
            'attendance_date' => '2026-01-10',
        ]);
    }

    public function test_student_sees_only_their_own_attendance(): void
    {
        Attendance::create([
            'student_id' => $this->omar->id,
            'school_class_id' => $this->classA->id,
            'semester_id' => $this->semester->id,
            'attendance_date' => '2026-01-10',
            'status' => 'absent',
        ]);

        $user = $this->studentUser($this->omar);
        $otherUser = $this->studentUser($this->lina);

        $response = $this->actingAs($user)
            ->get(route('attendance.my'));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Attendance/My')
                ->has('cards', 1)
                ->where('cards.0.student.full_name', 'Omar Student')
                ->where('cards.0.summary.absent', 1)
                ->where('cards.0.summary.attendance_rate', 0)
                ->has('cards.0.recent', 1));

        // Lina has no records — her card shows zeroes, and Omar's is absent.
        $this->actingAs($otherUser)
            ->get(route('attendance.my'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('cards', 1)
                ->where('cards.0.student.full_name', 'Lina Student'));
    }

    public function test_parent_sees_linked_children_attendance(): void
    {
        $parent = User::factory()->create();
        $parent->assignRole('parent');

        Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'email' => 'guardian@school.test',
        ]);

        // Omar is already enrolled in Grade 5-A; move Lina into the same
        // class (same semester, so it is an update not a duplicate) and link
        // both children to the parent so one screen shows both.
        $this->lina->update(['parent_id' => Guardian::first()->id]);
        $this->omar->update(['parent_id' => Guardian::first()->id]);
        Enrollment::query()
            ->where('student_id', $this->lina->id)
            ->where('semester_id', $this->semester->id)
            ->update(['school_class_id' => $this->classA->id]);

        Attendance::create([
            'student_id' => $this->lina->id,
            'school_class_id' => $this->classA->id,
            'semester_id' => $this->semester->id,
            'attendance_date' => '2026-01-10',
            'status' => 'present',
        ]);

        $this->actingAs($parent)
            ->get(route('attendance.my'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Attendance/My')
                ->has('cards', 2)
                ->where('cards.0.summary.present', 1));
    }

    public function test_parent_with_no_linked_children_sees_empty_state(): void
    {
        $parent = User::factory()->create();
        $parent->assignRole('parent');

        // No Guardian row exists for this user → no children.
        $this->actingAs($parent)
            ->get(route('attendance.my'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Attendance/My')
                ->has('cards', 0));

        $this->actingAs($parent)
            ->get(route('grades.report'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Grades/Report')
                ->where('card.subjects', []));
    }

    public function test_student_cannot_mark_attendance(): void
    {
        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->classA->id,
                'date' => '2026-01-10',
                'attendance' => [[
                    'student_id' => $this->omar->id,
                    'status' => 'present',
                ]],
            ])
            ->assertForbidden();
    }

    // ---------- Grades ----------

    public function test_teacher_sees_ledger_for_their_course_only(): void
    {
        $response = $this->actingAs($this->teacherUser)
            ->get(route('grades.index', [
                'school_class_id' => $this->classA->id,
                'subject_id' => $this->subject->id,
                'semester_id' => $this->semester->id,
            ]));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Grades/Index')
                ->where('course.subject_name', 'Science')
                ->has('roster', 1)
                ->where('roster.0.student_name', 'Omar Student'));
    }

    public function test_teacher_cannot_grade_a_course_they_do_not_teach(): void
    {
        $math = Subject::where('code', 'MATH')->firstOrFail();

        $this->actingAs($this->teacherUser)
            ->get(route('grades.index', [
                'school_class_id' => $this->classA->id,
                'subject_id' => $math->id,
                'semester_id' => $this->semester->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->teacherUser)
            ->post(route('grades.store'), [
                'class_subject_id' => ClassSubject::where('subject_id', $math->id)->value('id'),
                'semester_id' => $this->semester->id,
                'student_id' => $this->omar->id,
                'grade_type' => 'quiz',
                'score' => 45,
                'max_score' => 50,
            ])
            ->assertForbidden();
    }

    public function test_teacher_adds_and_deletes_grade_entries(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('grades.store'), [
                'class_subject_id' => $this->classSubject->id,
                'semester_id' => $this->semester->id,
                'student_id' => $this->omar->id,
                'grade_type' => 'quiz',
                'title' => 'Cells quiz',
                'score' => 45,
                'max_score' => 50,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('grades', [
            'student_id' => $this->omar->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'grade_type' => 'quiz',
            'score' => '45.00',
        ]);

        $grade = Grade::firstOrFail();

        $this->actingAs($this->teacherUser)
            ->delete(route('grades.destroy', $grade))
            ->assertRedirect();

        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
    }

    public function test_cannot_grade_a_student_not_in_the_class(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('grades.store'), [
                'class_subject_id' => $this->classSubject->id,
                'semester_id' => $this->semester->id,
                'student_id' => $this->lina->id, // enrolled in the other class
                'grade_type' => 'final',
                'score' => 90,
                'max_score' => 100,
            ])
            ->assertStatus(422);

        $this->assertDatabaseMissing('grades', ['student_id' => $this->lina->id]);
    }

    // ---------- Report cards ----------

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

    public function test_student_sees_their_own_report_card(): void
    {
        $this->seedGrades();

        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->get(route('grades.report'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Grades/Report')
                ->where('card.student.full_name', 'Omar Student')
                ->where('card.school_class_name', 'Grade 5-A')
                ->has('card.subjects', 1)
                ->where('card.subjects.0.subject_name', 'Science')
                ->where('card.subjects.0.average_percent', 87.5)
                ->where('card.overall_average', 87.5)
                ->where('card.letter_grade', 'B')
                ->where('card.attendance.present', 0));
    }

    public function test_student_cannot_view_another_students_report_card(): void
    {
        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->get(route('grades.report-student', $this->lina))
            ->assertForbidden();
    }

    public function test_teacher_can_view_any_report_card(): void
    {
        $this->seedGrades();

        $this->actingAs($this->teacherUser)
            ->get(route('grades.report-student', $this->omar))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Grades/Report')
                ->where('card.student.full_name', 'Omar Student')
                ->where('can_view_others', true));
    }

    // ---------- Exports ----------

    private function seedExportData(): void
    {
        Attendance::create([
            'student_id' => $this->omar->id,
            'school_class_id' => $this->classA->id,
            'semester_id' => $this->semester->id,
            'attendance_date' => '2026-01-10',
            'status' => 'absent',
        ]);
        Attendance::create([
            'student_id' => $this->omar->id,
            'school_class_id' => $this->classA->id,
            'semester_id' => $this->semester->id,
            'attendance_date' => '2026-01-11',
            'status' => 'present',
        ]);

        Grade::create([
            'student_id' => $this->omar->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'grade_type' => 'quiz',
            'score' => 45,
            'max_score' => 50,
        ]);
    }

    public function test_accountant_can_download_attendance_and_grade_exports(): void
    {
        $this->seedExportData();

        $accountant = $this->userWithRole('accountant');

        // CSV with a UTF-8 BOM and the expected header + rows.
        $csv = $this->actingAs($accountant)
            ->get(route('exports.attendance-csv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('X-Export-Records', '2')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Omar Student', $csv);
        $this->assertStringContainsString('absent', $csv);

        $gradesCsv = $this->actingAs($accountant)
            ->get(route('exports.grades-csv'))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1')
            ->streamedContent();

        $this->assertStringContainsString('Science', $gradesCsv);
        $this->assertStringContainsString('45.00', $gradesCsv);

        // PDFs render as valid PDFs with the record count header.
        $this->actingAs($accountant)
            ->get(route('exports.attendance-pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Export-Records', '2')
            ->assertSee('%PDF-', false);

        $this->actingAs($accountant)
            ->get(route('exports.grades-pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Export-Records', '1')
            ->assertSee('%PDF-', false);
    }

    public function test_exports_respect_filters(): void
    {
        $this->seedExportData();

        $accountant = $this->userWithRole('accountant');

        $this->actingAs($accountant)
            ->get(route('exports.attendance-csv', ['status' => 'absent']))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1');

        $this->actingAs($accountant)
            ->get(route('exports.grades-csv', ['subject_id' => $this->subject->id]))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1');

        // No grades for an empty subject filter → 0 rows.
        $math = Subject::where('code', 'MATH')->firstOrFail();
        $this->actingAs($accountant)
            ->get(route('exports.grades-csv', ['subject_id' => $math->id]))
            ->assertOk()
            ->assertHeader('X-Export-Records', '0');
    }

    public function test_student_cannot_access_the_export_center(): void
    {
        $user = $this->studentUser($this->omar);

        $this->actingAs($user)->get(route('exports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('exports.attendance-csv'))->assertForbidden();
        $this->actingAs($user)->get(route('exports.grades-pdf'))->assertForbidden();
    }

    public function test_admin_sees_audit_trail_cards_but_accountant_does_not(): void
    {
        $admin = $this->userWithRole('admin');
        $accountant = $this->userWithRole('accountant');

        // Admin: the Export Center offers the audit trail (audit.view).
        $this->actingAs($admin)
            ->get(route('exports.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exports/Index')
                ->where('can_view_audit', true));

        // Accountant reaches the Export Center (reports.view) but not the
        // admin-only audit cards.
        $this->actingAs($accountant)
            ->get(route('exports.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Exports/Index')
                ->where('can_view_audit', false));

        // Even a guessed URL is blocked — the export itself is admin-only.
        $this->actingAs($accountant)
            ->get(route('audit-logs.export', ['format' => 'csv']))
            ->assertForbidden();
    }

    public function test_malformed_export_dates_do_not_crash(): void
    {
        $this->seedExportData();

        $accountant = $this->userWithRole('accountant');

        // A garbage date param must not 500 (the label skips it, the query
        // degrades to an empty match instead of throwing).
        $this->actingAs($accountant)
            ->get(route('exports.attendance-pdf', ['from' => 'not-a-date']))
            ->assertOk()
            ->assertSee('%PDF-', false);

        // The malformed dates are ignored, so the export carries every row.
        $this->actingAs($accountant)
            ->get(route('exports.attendance-csv', ['from' => 'not-a-date', 'to' => 'also-bad']))
            ->assertOk()
            ->assertHeader('X-Export-Records', '2');
    }

    public function test_attendance_is_bucketed_into_the_dates_semester(): void
    {
        // A second, inactive semester in the past — marking a date inside it
        // must tag the record with it, not the active semester.
        $past = Semester::create([
            'academic_year_id' => $this->semester->academic_year_id,
            'name' => 'Previous Semester',
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-06-30',
            'is_active' => false,
        ]);

        $this->actingAs($this->teacherUser)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->classA->id,
                'date' => '2025-03-15',
                'attendance' => [
                    ['student_id' => $this->omar->id, 'status' => 'present'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->omar->id,
            'attendance_date' => '2025-03-15 00:00:00',
            'semester_id' => $past->id,
        ]);
    }
}
