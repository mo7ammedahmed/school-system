<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeachingTest extends TestCase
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

    private ?Semester $semesterFixture = null;

    private function semester(): Semester
    {
        return $this->semesterFixture ??= Semester::create([
            'academic_year_id' => AcademicYear::create([
                'name' => '2025/2026',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
                'is_current' => true,
            ])->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
    }

    private function class(string $name): SchoolClass
    {
        return SchoolClass::create([
            'academic_year_id' => $this->semester()->academic_year_id,
            'name' => $name,
            'grade_level' => 'Grade 5',
            'room' => 'B-201',
            'capacity' => 30,
        ]);
    }

    private function subject(string $code): Subject
    {
        return Subject::create(['code' => $code, 'name' => $code.' Subject']);
    }

    /**
     * Teacher + a class with one assignment (and optionally a student + quiz).
     *
     * @return array{user: User, teacher: Teacher, class: SchoolClass, subject: Subject, assignment: ClassSubject}
     */
    private function teachingSetup(bool $withStudent = true): array
    {
        $user = $this->userWithRole('teacher');
        $teacher = Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'T-TEST-'.random_int(1000, 9999),
            'first_name' => 'Noura',
            'last_name' => 'Al-Zahrani',
        ]);

        $class = $this->class('Grade 5-A');
        $subject = $this->subject('SCI');
        $assignment = ClassSubject::create([
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        if ($withStudent) {
            $student = Student::create([
                'student_number' => 'S-T-'.random_int(1000, 9999),
                'first_name' => 'Sara',
                'last_name' => 'Al-Otaibi',
                'status' => 'active',
            ]);
            Enrollment::create([
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'semester_id' => $this->semester()->id,
                'status' => 'active',
            ]);
        }

        return compact('user', 'teacher', 'class', 'subject', 'assignment');
    }

    public function test_teacher_sees_only_their_own_assignments(): void
    {
        $this->seedAll();

        $own = $this->teachingSetup();
        $otherUser = $this->userWithRole('teacher');
        $otherTeacher = Teacher::create([
            'user_id' => $otherUser->id,
            'employee_number' => 'T-OTHER-'.random_int(1000, 9999),
            'first_name' => 'Other',
            'last_name' => 'Teacher',
        ]);
        $otherClass = $this->class('Grade 6-A');
        ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $this->subject('MATH')->id,
            'teacher_id' => $otherTeacher->id,
        ]);

        $this->actingAs($own['user'])
            ->get(route('teaching.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Teaching/Index')
                ->count('courses', 1)
                ->where('courses.0.class_name', 'Grade 5-A')
                ->where('courses.0.subject_code', 'SCI')
                ->where('courses.0.students', 1)
                ->where('courses.0.materials', 0)
                ->where('courses.0.quizzes', 0));
    }

    public function test_counts_reflect_materials_and_quizzes_for_the_pair(): void
    {
        $this->seedAll();

        $setup = $this->teachingSetup();
        Storage::fake('local');
        CourseMaterial::create([
            'title' => 'Ch.1 Slides',
            'file_path' => 'materials/demo.pdf',
            'file_name' => 'demo.pdf',
            'file_type' => 'pdf',
            'school_class_id' => $setup['class']->id,
            'subject_id' => $setup['subject']->id,
            'semester_id' => $this->semester()->id,
            'teacher_id' => $setup['teacher']->id,
        ]);
        Quiz::create([
            'title' => 'Quiz 1',
            'school_class_id' => $setup['class']->id,
            'subject_id' => $setup['subject']->id,
            'semester_id' => $this->semester()->id,
            'status' => 'published',
        ]);

        // A material for a DIFFERENT pair must not count.
        CourseMaterial::create([
            'title' => 'Other class file',
            'file_path' => 'materials/other.pdf',
            'file_name' => 'other.pdf',
            'file_type' => 'pdf',
            'school_class_id' => $this->class('Grade 6-A')->id,
            'subject_id' => $this->subject('MATH')->id,
            'semester_id' => $this->semester()->id,
            'teacher_id' => $setup['teacher']->id,
        ]);

        $this->actingAs($setup['user'])
            ->get(route('teaching.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->count('courses', 1)
                ->where('courses.0.materials', 1)
                ->where('courses.0.quizzes', 1));
    }

    public function test_teacher_with_no_assignments_sees_an_empty_list(): void
    {
        $this->seedAll();

        $user = $this->userWithRole('teacher');
        Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'T-NONE-'.random_int(1000, 9999),
            'first_name' => 'Idle',
            'last_name' => 'Teacher',
        ]);

        $this->actingAs($user)
            ->get(route('teaching.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Teaching/Index')
                ->count('courses', 0));
    }

    public function test_admin_sees_every_assignment(): void
    {
        $this->seedAll();

        $setup = $this->teachingSetup();
        $otherClass = $this->class('Grade 6-A');
        ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $this->subject('MATH')->id,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('teaching.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Teaching/Index')
                ->count('courses', 2)
                ->where('can.attendance', true)
                ->where('can.grades', true)
                ->where('can.materials', true)
                ->where('can.quizzes', true));
    }

    public function test_students_and_accountants_cannot_access(): void
    {
        $this->seedAll();

        foreach (['student', 'accountant'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('teaching.index'))
                ->assertForbidden();
        }
    }

    public function test_quiz_index_filters_by_class_and_subject(): void
    {
        $this->seedAll();

        $setup = $this->teachingSetup();
        $otherClass = $this->class('Grade 6-A');
        $otherSubject = $this->subject('MATH');
        ClassSubject::create([
            'school_class_id' => $otherClass->id,
            'subject_id' => $otherSubject->id,
            'teacher_id' => $setup['teacher']->id,
        ]);

        Quiz::create([
            'title' => 'Science Quiz',
            'school_class_id' => $setup['class']->id,
            'subject_id' => $setup['subject']->id,
            'semester_id' => $this->semester()->id,
            'status' => 'published',
        ]);
        Quiz::create([
            'title' => 'Math Quiz',
            'school_class_id' => $otherClass->id,
            'subject_id' => $otherSubject->id,
            'semester_id' => $this->semester()->id,
            'status' => 'published',
        ]);

        $this->actingAs($setup['user'])
            ->get(route('quizzes.index', [
                'school_class_id' => $setup['class']->id,
                'subject_id' => $setup['subject']->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Quizzes/Index')
                ->count('quizzes.data', 1)
                ->where('quizzes.data.0.title', 'Science Quiz'));
    }

    public function test_teacher_role_without_a_teacher_record_sees_no_quizzes_or_materials(): void
    {
        $this->seedAll();

        $setup = $this->teachingSetup();
        Storage::fake('local');
        CourseMaterial::create([
            'title' => 'Ch.1 Slides',
            'file_path' => 'materials/demo.pdf',
            'file_name' => 'demo.pdf',
            'file_type' => 'pdf',
            'school_class_id' => $setup['class']->id,
            'subject_id' => $setup['subject']->id,
            'semester_id' => $this->semester()->id,
            'teacher_id' => $setup['teacher']->id,
        ]);
        Quiz::create([
            'title' => 'Quiz 1',
            'school_class_id' => $setup['class']->id,
            'subject_id' => $setup['subject']->id,
            'semester_id' => $this->semester()->id,
            'status' => 'published',
        ]);

        // teacher role, but no Teacher row linked to this user.
        $orphan = $this->userWithRole('teacher');

        $this->actingAs($orphan)
            ->get(route('quizzes.index'))
            ->assertInertia(fn (Assert $page) => $page->count('quizzes.data', 0));

        $this->actingAs($orphan)
            ->get(route('materials.index'))
            ->assertInertia(fn (Assert $page) => $page->count('materials.data', 0));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $this->get(route('teaching.index'))->assertRedirect(route('login'));
    }
}
