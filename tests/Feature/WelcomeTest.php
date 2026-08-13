<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Lead;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomeTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }

    private function year(): AcademicYear
    {
        return AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
    }

    private function seedClasses(): void
    {
        $year = $this->year();
        SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'grade_level' => 'Grade 5',
            'capacity' => 30,
        ]);
        SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-B',
            'grade_level' => 'Grade 5',
            'capacity' => 30,
        ]);
        SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 6-A',
            'grade_level' => 'Grade 6',
            'capacity' => 30,
        ]);
    }

    public function test_welcome_page_renders_theme_and_live_stats(): void
    {
        $this->seedBase();
        $this->seedClasses();

        // One active student drives the live count in the hero stats.
        $this->student('S-2025-901');

        $this->get(route('welcome'))
            ->assertOk()
            ->assertSee('Al Noor School', false)
            ->assertSee('Light the', false)
            ->assertSee('Path to', false)
            ->assertSee('Learning', false)
            ->assertSee('+1', false);
    }

    public function test_welcome_uses_live_student_count(): void
    {
        $this->seedBase();

        $this->student('S-2025-911');
        $this->student('S-2025-912');
        $this->student('S-2025-913');

        // A withdrawn student must not be counted.
        $this->student('S-2025-W1', 'withdrawn');

        $this->get(route('welcome'))
            ->assertOk()
            ->assertSee('+3', false)
            ->assertDontSee('+1,200', false);
    }

    public function test_about_page_renders_the_school_story(): void
    {
        $this->seedBase();
        $this->seedClasses();

        $this->get(route('about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->has('theme')
                ->has('assetUrls'))
            ->assertSee('Al Noor School', false)
            ->assertSee('Shaping tomorrow, today', false);
    }

    public function test_programs_page_renders_grade_levels(): void
    {
        $this->seedBase();
        $this->seedClasses();

        $this->get(route('programs'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Programs')
                ->has('programs', 2))
            ->assertSee('Al Noor School', false)
            ->assertSee('Grade 5', false)
            ->assertSee('Grade 6', false);
    }

    public function test_program_detail_page_lists_classes_subjects_and_teachers(): void
    {
        $this->seedBase();
        $this->seedClasses();

        $subject = Subject::create([
            'code' => 'MATH',
            'name' => 'Mathematics',
            'description' => 'Algebra and geometry.',
        ]);
        $teacher = Teacher::create([
            'employee_number' => 'T-100',
            'first_name' => 'Sara',
            'last_name' => 'Alharbi',
        ]);
        $classA = SchoolClass::where('name', 'Grade 5-A')->firstOrFail();

        ClassSubject::create([
            'school_class_id' => $classA->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->get(route('programs.show', ['grade' => 'Grade 5']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/ProgramShow')
                ->where('grade', 'Grade 5')
                ->has('classes', 2)
                ->where('classes.0.name', 'Grade 5-A')
                ->has('classes.0.subjects', 1)
                ->where('classes.0.subjects.0.subject_name', 'Mathematics')
                ->where('classes.0.subjects.0.teacher_name', 'Sara Alharbi')
                ->has('subjects', 1)
                ->where('subjects.0.subject_name', 'Mathematics')
                ->where('subjects.0.teachers.0', 'Sara Alharbi')
                ->where('subjects.0.class_names.0', 'Grade 5-A'))
            ->assertSee('Grade 5-A', false)
            ->assertSee('Grade 5-B', false)
            ->assertSee('Mathematics', false)
            ->assertSee('Sara Alharbi', false);
    }

    public function test_program_detail_404_for_unknown_grade(): void
    {
        $this->seedBase();

        $this->get(route('programs.show', ['grade' => 'Grade 12']))
            ->assertNotFound()
            ->assertSee('Page not found', false);
    }

    public function test_contact_page_renders_the_lead_form(): void
    {
        $this->seedBase();
        $this->seedClasses();

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Contact')
                ->has('theme')
                ->has('programs', 2))
            ->assertSee('Al Noor School', false);
    }

    public function test_guest_can_submit_a_lead(): void
    {
        $this->seedBase();

        $this->post(route('leads.store'), [
            'name' => 'Sarah Ahmed',
            'email' => 'sarah@example.com',
            'phone' => '+966555123456',
            'grade_level' => 'Grade 5',
            'message' => 'Interested in enrolling my daughter.',
        ])->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'name' => 'Sarah Ahmed',
            'email' => 'sarah@example.com',
            'status' => 'new',
        ]);
    }

    public function test_lead_requires_valid_name_and_email(): void
    {
        $this->seedBase();

        $this->post(route('leads.store'), [
            'name' => '',
            'email' => 'not-an-email',
        ])->assertSessionHasErrors(['name', 'email']);

        $this->assertSame(0, Lead::count());
    }

    private function student(string $number, string $status = 'active'): Student
    {
        return Student::create([
            'student_number' => $number,
            'first_name' => 'Student',
            'last_name' => $number,
            'status' => $status,
        ]);
    }
}
