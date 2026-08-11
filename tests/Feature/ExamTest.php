<?php

namespace Tests\Feature;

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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExamTest extends TestCase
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
            'employee_number' => 'T-EXAM-'.random_int(1000, 9999),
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
        ], $overrides));
    }

    private function admin(): User
    {
        $user = $this->userWithRole('admin');

        return $user;
    }

    public function test_admin_can_view_the_calendar(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->get(route('exams.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exams/Index')
                ->has('exams')
                ->has('classes')
                ->has('course_options'));
    }

    public function test_admin_can_schedule_an_exam(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->post(route('exams.store'), [
                'school_class_id' => $this->schoolClass()->id,
                'class_subject_id' => $this->assignment()->id,
                'semester_id' => $this->semester()->id,
                'title' => 'Final — Algebra',
                'exam_type' => 'final',
                'exam_date' => '2026-01-10',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'room' => 'Hall B',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exams', [
            'title' => 'Final — Algebra',
            'exam_type' => 'final',
            'room' => 'Hall B',
        ]);
    }

    public function test_duplicate_slot_is_rejected(): void
    {
        $this->seedAll();

        $this->exam(); // 2025-12-10 09:00

        $this->actingAs($this->admin())
            ->post(route('exams.store'), [
                'school_class_id' => $this->schoolClass()->id,
                'class_subject_id' => $this->assignment()->id,
                'semester_id' => $this->semester()->id,
                'title' => 'Another exam',
                'exam_type' => 'quiz',
                'exam_date' => '2025-12-10',
                'start_time' => '09:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('exams', 1);
    }

    public function test_exam_must_belong_to_the_chosen_class(): void
    {
        $this->seedAll();

        $otherClass = SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Grade 6-A',
            'grade_level' => 6,
            'capacity' => 30,
        ]);

        $this->actingAs($this->admin())
            ->post(route('exams.store'), [
                'school_class_id' => $otherClass->id,
                'class_subject_id' => $this->assignment()->id, // belongs to Grade 5-A
                'semester_id' => $this->semester()->id,
                'title' => 'Wrong class',
                'exam_type' => 'quiz',
                'exam_date' => '2025-12-11',
                'start_time' => '10:00',
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('exams', 0);
    }

    public function test_teacher_only_sees_and_manages_their_own_classes(): void
    {
        $this->seedAll();

        $teacherUser = $this->userWithRole('teacher');
        $this->teacher()->update(['user_id' => $teacherUser->id]);

        $ownExam = $this->exam();

        // A different class (not taught by this teacher) with its own exam.
        $otherClass = SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Grade 6-A',
            'grade_level' => 6,
            'capacity' => 30,
        ]);
        $otherTeacher = Teacher::create([
            'employee_number' => 'T-EXAM-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Teacher',
        ]);
        $otherAssignment = ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $this->subject()->id,
            'teacher_id' => $otherTeacher->id,
        ]);
        $otherExam = Exam::create([
            'school_class_id' => $otherClass->id,
            'class_subject_id' => $otherAssignment->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Science midterm',
            'exam_type' => 'midterm',
            'exam_date' => '2025-12-12',
            'start_time' => '10:00',
        ]);

        // The teacher sees their own class's calendar — and nothing else.
        $this->actingAs($teacherUser)
            ->get(route('exams.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('exams', 1)
                ->where('exams.0.id', $ownExam->id)
                ->has('classes', 1));

        // Teacher cannot schedule for a class they don't teach.
        $this->actingAs($teacherUser)
            ->post(route('exams.store'), [
                'school_class_id' => $otherClass->id,
                'class_subject_id' => $otherAssignment->id,
                'semester_id' => $this->semester()->id,
                'title' => 'Intrusion',
                'exam_type' => 'quiz',
                'exam_date' => '2025-12-13',
                'start_time' => '10:00',
            ])
            ->assertForbidden();

        // Teacher cannot remove another class's exam.
        $this->actingAs($teacherUser)
            ->delete(route('exams.destroy', $otherExam->id))
            ->assertForbidden();

        $this->assertDatabaseHas('exams', ['id' => $otherExam->id]);
    }

    public function test_teacher_can_remove_their_own_exam(): void
    {
        $this->seedAll();

        $teacherUser = $this->userWithRole('teacher');
        $this->teacher()->update(['user_id' => $teacherUser->id]);
        $ownExam = $this->exam();

        $this->actingAs($teacherUser)
            ->delete(route('exams.destroy', $ownExam->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('exams', ['id' => $ownExam->id]);
    }

    public function test_end_time_must_come_after_start_time(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->post(route('exams.store'), [
                'school_class_id' => $this->schoolClass()->id,
                'class_subject_id' => $this->assignment()->id,
                'semester_id' => $this->semester()->id,
                'title' => 'Backwards',
                'exam_type' => 'quiz',
                'exam_date' => '2025-12-14',
                'start_time' => '11:00',
                'end_time' => '09:00',
            ])
            ->assertSessionHasErrors('end_time');

        $this->assertDatabaseCount('exams', 0);
    }

    public function test_same_day_without_times_is_a_duplicate_slot(): void
    {
        $this->seedAll();

        $this->exam(['start_time' => null, 'end_time' => null]);

        // Same class + date with no start time is treated as the same slot.
        $this->actingAs($this->admin())
            ->post(route('exams.store'), [
                'school_class_id' => $this->schoolClass()->id,
                'class_subject_id' => $this->assignment()->id,
                'semester_id' => $this->semester()->id,
                'title' => 'No time duplicate',
                'exam_type' => 'quiz',
                'exam_date' => '2025-12-10',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('exams', 1);
    }

    public function test_same_slot_in_a_different_semester_is_allowed(): void
    {
        $this->seedAll();

        $this->exam(); // semester 1, 2025-12-10 09:00

        $secondSemester = Semester::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        // Same class + date + time, but in a different semester — fine.
        $this->actingAs($this->admin())
            ->post(route('exams.store'), [
                'school_class_id' => $this->schoolClass()->id,
                'class_subject_id' => $this->assignment()->id,
                'semester_id' => $secondSemester->id,
                'title' => 'Next semester',
                'exam_type' => 'quiz',
                'exam_date' => '2025-12-10',
                'start_time' => '09:00',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('exams', 2);
    }

    public function test_parent_with_children_in_different_classes_sees_all(): void
    {
        $this->seedAll();

        $parentUser = $this->userWithRole('parent');
        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Guardian',
            'last_name' => 'Two',
        ]);

        $otherClass = SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Grade 6-A',
            'grade_level' => 6,
            'capacity' => 30,
        ]);
        $otherAssignment = ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $this->subject()->id,
            'teacher_id' => $this->teacher()->id,
        ]);

        foreach ([$this->schoolClass(), $otherClass] as $index => $class) {
            $student = Student::create([
                'student_number' => 'S-EXAM-'.random_int(1000, 9999),
                'first_name' => 'Child'.$index,
                'last_name' => 'One',
                'status' => 'active',
                'parent_id' => $guardian->id,
            ]);
            Enrollment::create([
                'student_id' => $student->id,
                'semester_id' => $this->semester()->id,
                'school_class_id' => $class->id,
                'status' => 'active',
            ]);
        }

        $assignment = $this->assignment(); // Grade 5-A course
        Exam::create([
            'school_class_id' => $this->schoolClass()->id,
            'class_subject_id' => $assignment->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Grade 5 exam',
            'exam_type' => 'quiz',
            'exam_date' => '2025-12-10',
            'start_time' => '09:00',
        ]);
        Exam::create([
            'school_class_id' => $otherClass->id,
            'class_subject_id' => $otherAssignment->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Grade 6 exam',
            'exam_type' => 'quiz',
            'exam_date' => '2025-12-11',
            'start_time' => '09:00',
        ]);

        $this->actingAs($parentUser)
            ->get(route('exams.my'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('exams', 2)
                ->where('class_names.0', 'Grade 5-A')
                ->where('class_names.1', 'Grade 6-A'));
    }

    public function test_teacher_sees_other_subjects_exams_but_cannot_remove_them(): void
    {
        $this->seedAll();

        $teacherUser = $this->userWithRole('teacher');
        $this->teacher()->update(['user_id' => $teacherUser->id]);
        $this->exam(); // their own course

        // Another subject in the SAME class, taught by someone else.
        $otherTeacher = Teacher::create([
            'employee_number' => 'T-EXAM-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Teacher',
        ]);
        $otherSubject = Subject::create(['code' => 'ENG101', 'name' => 'English']);
        $otherAssignment = ClassSubject::create([
            'school_class_id' => $this->schoolClass()->id,
            'subject_id' => $otherSubject->id,
            'teacher_id' => $otherTeacher->id,
        ]);
        $otherExam = Exam::create([
            'school_class_id' => $this->schoolClass()->id,
            'class_subject_id' => $otherAssignment->id,
            'semester_id' => $this->semester()->id,
            'title' => 'English exam',
            'exam_type' => 'final',
            'exam_date' => '2025-12-12',
            'start_time' => '10:00',
        ]);

        // Both exams are visible (the class calendar is shared)…
        $this->actingAs($teacherUser)
            ->get(route('exams.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('exams', 2)
                ->where('exams.0.can_delete', true)
                ->where('exams.1.can_delete', false));

        // …but the other teacher's exam cannot be removed.
        $this->actingAs($teacherUser)
            ->delete(route('exams.destroy', $otherExam->id))
            ->assertForbidden();

        $this->assertDatabaseHas('exams', ['id' => $otherExam->id]);
    }

    public function test_student_sees_only_their_enrolled_class_exams(): void
    {
        $this->seedAll();

        $studentUser = $this->userWithRole('student');
        $student = Student::create([
            'student_number' => 'S-EXAM-'.random_int(1000, 9999),
            'first_name' => 'Omar',
            'last_name' => 'Student',
            'status' => 'active',
            'user_id' => $studentUser->id,
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'semester_id' => $this->semester()->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        $theirExam = $this->exam();

        // Another class's exam must not leak.
        $otherClass = SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Grade 6-A',
            'grade_level' => 6,
            'capacity' => 30,
        ]);
        $otherAssignment = ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $this->subject()->id,
            'teacher_id' => $this->teacher()->id,
        ]);
        Exam::create([
            'school_class_id' => $otherClass->id,
            'class_subject_id' => $otherAssignment->id,
            'semester_id' => $this->semester()->id,
            'title' => 'Other class exam',
            'exam_type' => 'final',
            'exam_date' => '2025-12-15',
            'start_time' => '09:00',
        ]);

        $this->actingAs($studentUser)
            ->get(route('exams.my'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exams/My')
                ->has('exams', 1)
                ->where('exams.0.id', $theirExam->id)
                ->where('teacher_view', false));
    }

    public function test_parent_sees_linked_children_exams(): void
    {
        $this->seedAll();

        $parentUser = $this->userWithRole('parent');
        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
        ]);
        $student = Student::create([
            'student_number' => 'S-EXAM-'.random_int(1000, 9999),
            'first_name' => 'Child',
            'last_name' => 'One',
            'status' => 'active',
            'parent_id' => $guardian->id,
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'semester_id' => $this->semester()->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        $this->exam();

        $this->actingAs($parentUser)
            ->get(route('exams.my'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('exams', 1)
                ->where('exams.0.title', 'Midterm — Algebra'));
    }

    public function test_teacher_view_marks_teacher_mode_and_links_to_manage(): void
    {
        $this->seedAll();

        $teacherUser = $this->userWithRole('teacher');
        $this->teacher()->update(['user_id' => $teacherUser->id]);
        $this->exam();

        $this->actingAs($teacherUser)
            ->get(route('exams.my'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('teacher_view', true)
                ->has('exams', 1));
    }

    public function test_access_matrix(): void
    {
        $this->seedAll();

        foreach (['accountant'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('exams.index'))
                ->assertForbidden();
        }

        // Students/parents cannot manage.
        foreach (['student', 'parent'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('exams.index'))
                ->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $this->get(route('exams.index'))->assertRedirect(route('login'));
        $this->get(route('exams.my'))->assertRedirect(route('login'));
    }
}
