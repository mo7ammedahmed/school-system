<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase9AcademicSetupTest extends TestCase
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

    private ?AcademicYear $yearFixture = null;

    private function year(): AcademicYear
    {
        return $this->yearFixture ??= AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
    }

    private ?Semester $semesterFixture = null;

    private function semester(): Semester
    {
        return $this->semesterFixture ??= Semester::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
    }

    private ?SchoolClass $classFixture = null;

    private function schoolClass(): SchoolClass
    {
        return $this->classFixture ??= SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'Grade 6A',
            'grade_level' => 6,
            'capacity' => 25,
        ]);
    }

    private ?Student $studentFixture = null;

    private function student(): Student
    {
        return $this->studentFixture ??= Student::create([
            'student_number' => 'S-P9-'.random_int(1000, 9999),
            'first_name' => 'P9',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
    }

    private function subject(): Subject
    {
        return $this->subjectFixture ??= Subject::create([
            'code' => 'MATH101',
            'name' => 'Mathematics',
        ]);
    }

    // ------------------------------------------------------------------
    // Academic years
    // ------------------------------------------------------------------

    public function test_admin_can_view_the_academics_screen(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('academics.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('AcademicYears/Index'));
    }

    public function test_first_academic_year_becomes_current(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2025/2026',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertTrue(AcademicYear::sole()->is_current);
    }

    public function test_marking_a_year_current_clears_the_others(): void
    {
        $this->seedAll();

        $first = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => true,
        ]);
        $second = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => false,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $second), [
                'name' => $second->name,
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
                'is_current' => true,
            ])
            ->assertRedirect();

        $this->assertFalse($first->refresh()->is_current);
        $this->assertTrue($second->refresh()->is_current);
    }

    public function test_year_with_semesters_cannot_be_deleted(): void
    {
        $this->seedAll();

        $year = $this->year();
        Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('academics.years.destroy', $year))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('academic_years', ['id' => $year->id]);
    }

    // ------------------------------------------------------------------
    // Date validation
    // ------------------------------------------------------------------

    public function test_year_cannot_overlap_an_existing_year(): void
    {
        $this->seedAll();

        $this->year(); // 2025-09-01 → 2026-06-30

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2026/2027',
                'start_date' => '2026-06-01',
                'end_date' => '2027-06-30',
            ])
            ->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('academic_years', 1);
    }

    public function test_store_never_accepts_a_crafted_is_current(): void
    {
        $this->seedAll();

        $this->year(); // already current

        // A crafted store request cannot flip the single-current invariant.
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2026/2027',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'is_current' => true,
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertSame(1, AcademicYear::where('is_current', true)->count());
    }

    public function test_update_cannot_relocate_a_semester_to_another_year(): void
    {
        $this->seedAll();

        $year = $this->year();
        $this->semester(); // first, active
        $second = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        $otherYear = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
        ]);

        // A crafted academic_year_id must be ignored — the semester stays put.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.semesters.update', $second), [
                'name' => $second->name,
                'starts_at' => '2026-01-20',
                'ends_at' => '2026-06-30',
                'is_active' => false,
                'academic_year_id' => $otherYear->id,
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertSame($year->id, $second->refresh()->academic_year_id);
    }

    public function test_overlapping_year_allowed_when_flag_is_set(): void
    {
        $this->seedAll();

        $this->year(); // 2025-09-01 → 2026-06-30

        // University-style: a parallel calendar may overlap the existing one.
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => 'Engineering 2025/2026',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
                'allows_overlap' => true,
            ])
            ->assertRedirect(route('academics.index'));

        $overlap = AcademicYear::where('name', 'Engineering 2025/2026')->first();
        $this->assertNotNull($overlap);
        $this->assertTrue($overlap->allows_overlap);
    }

    public function test_update_can_mark_a_year_as_allowing_overlap(): void
    {
        $this->seedAll();

        $existing = $this->year(); // 2025-09-01 → 2026-06-30
        $other = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
            'allows_overlap' => false,
        ]);

        // Stretch into the existing year — rejected unless overlap is allowed.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $other), [
                'name' => $other->name,
                'start_date' => '2024-09-01',
                'end_date' => '2025-12-31',
                'is_current' => false,
                'allows_overlap' => false,
            ])
            ->assertSessionHasErrors('start_date');

        // Flipping the flag permits the same stretch.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $other), [
                'name' => $other->name,
                'start_date' => '2024-09-01',
                'end_date' => '2025-12-31',
                'is_current' => false,
                'allows_overlap' => true,
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertTrue($other->refresh()->allows_overlap);
    }

    public function test_multiple_overlapping_years_can_coexist(): void
    {
        $this->seedAll();

        $this->year(); // 2025-09-01 → 2026-06-30

        foreach (['Engineering 2025/2026', 'Medicine 2025/2026'] as $name) {
            $this->actingAs($this->userWithRole('admin'))
                ->post(route('academics.years.store'), [
                    'name' => $name,
                    'start_date' => '2025-09-01',
                    'end_date' => '2026-06-30',
                    'allows_overlap' => true,
                ])
                ->assertRedirect(route('academics.index'));
        }

        $this->assertSame(3, AcademicYear::count());
        $this->assertSame(
            3,
            AcademicYear::whereDate('start_date', '2025-09-01')
                ->whereDate('end_date', '2026-06-30')
                ->count(),
        );
    }

    public function test_turning_overlap_off_with_clean_dates_succeeds(): void
    {
        $this->seedAll();

        $existing = $this->year(); // 2025-09-01 → 2026-06-30
        $other = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
            'allows_overlap' => true,
        ]);

        // Un-checking overlap while the dates are non-overlapping must succeed
        // and clear the flag.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $other), [
                'name' => $other->name,
                'start_date' => '2024-09-01',
                'end_date' => '2025-06-30',
                'is_current' => false,
                'allows_overlap' => false,
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertFalse($other->refresh()->allows_overlap);
    }

    public function test_short_year_preset_never_creates_inverted_dates(): void
    {
        $this->seedAll();

        // A 2-day year with 3 terms: boundaries clamp so no term ends before
        // it starts (worst case is zero-length terms).
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2031/2032',
                'start_date' => '2031-09-01',
                'end_date' => '2031-09-02',
                'term_structure' => 'trimesters',
            ])
            ->assertRedirect(route('academics.index'));

        $year = AcademicYear::where('name', '2031/2032')->first();

        $this->assertNotNull($year);
        foreach ($year->semesters as $term) {
            $this->assertTrue(
                $term->ends_at->greaterThanOrEqualTo($term->starts_at),
                "{$term->name} ends before it starts",
            );
        }
    }

    public function test_dashboard_shortcut_preserves_the_overlap_setting(): void
    {
        $this->seedAll();

        $existing = $this->year();
        $other = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
            'allows_overlap' => true,
        ]);

        // The dashboard shortcut sends no overlap field — the stored value wins.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $other), [
                'name' => $other->name,
                'start_date' => '2024-09-01',
                'end_date' => '2025-12-31',
                'is_current' => true,
                'from' => 'dashboard',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue($other->refresh()->allows_overlap);
    }

    public function test_term_structure_preset_creates_the_terms(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2026/2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'term_structure' => 'trimesters',
            ])
            ->assertRedirect(route('academics.index'));

        $year = AcademicYear::where('name', '2026/2027')->first();

        $this->assertNotNull($year);
        $this->assertSame(
            ['First Term', 'Second Term', 'Third Term'],
            $year->semesters()->orderBy('starts_at')->pluck('name')->all(),
        );
        $this->assertSame('2026-09-01', substr((string) $year->semesters()->min('starts_at'), 0, 10));
        $this->assertSame('2027-06-30', substr((string) $year->semesters()->max('ends_at'), 0, 10));
    }

    public function test_quarters_preset_splits_into_four_terms(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2027/2028',
                'start_date' => '2027-09-01',
                'end_date' => '2028-06-30',
                'term_structure' => 'quarters',
            ])
            ->assertRedirect(route('academics.index'));

        $year = AcademicYear::where('name', '2027/2028')->first();

        $this->assertSame(4, $year->semesters()->count());
        $this->assertSame(
            ['Fall Term', 'Winter Term', 'Spring Term', 'Summer Term'],
            $year->semesters()->orderBy('starts_at')->pluck('name')->all(),
        );
    }

    public function test_no_preset_creates_no_terms(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2028/2029',
                'start_date' => '2028-09-01',
                'end_date' => '2029-06-30',
            ])
            ->assertRedirect(route('academics.index'));

        $year = AcademicYear::where('name', '2028/2029')->first();
        $this->assertNotNull($year);
        $this->assertSame(0, $year->semesters()->count());
    }

    public function test_invalid_term_structure_is_rejected(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2029/2030',
                'start_date' => '2029-09-01',
                'end_date' => '2030-06-30',
                'term_structure' => 'fortnights',
            ])
            ->assertSessionHasErrors('term_structure');

        $this->assertDatabaseMissing('academic_years', ['name' => '2029/2030']);
    }

    public function test_adjacent_year_is_allowed(): void
    {
        $this->seedAll();

        $this->year(); // ends 2026-06-30

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.years.store'), [
                'name' => '2026/2027',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertDatabaseCount('academic_years', 2);
    }

    public function test_year_update_cannot_overlap_another_year(): void
    {
        $this->seedAll();

        $existing = $this->year(); // 2025-09-01 → 2026-06-30
        $other = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
        ]);

        // Stretch the other year forward into the existing one.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $other), [
                'name' => $other->name,
                'start_date' => '2024-09-01',
                'end_date' => '2025-12-31',
                'is_current' => false,
            ])
            ->assertSessionHasErrors('start_date');
    }

    public function test_semester_must_fall_inside_its_academic_year(): void
    {
        $this->seedAll();

        $year = $this->year(); // 2025-09-01 → 2026-06-30

        // Starts before the year begins.
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.semesters.store'), [
                'academic_year_id' => $year->id,
                'name' => 'Summer',
                'starts_at' => '2026-07-01',
                'ends_at' => '2026-08-31',
            ])
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('semesters', 0);
    }

    public function test_semester_cannot_overlap_a_sibling_semester(): void
    {
        $this->seedAll();

        $year = $this->year();
        $first = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        // Starts 5 days before the first semester ends.
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.semesters.store'), [
                'academic_year_id' => $year->id,
                'name' => 'Second Semester',
                'starts_at' => '2026-01-10',
                'ends_at' => '2026-06-30',
            ])
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('semesters', 1);
    }

    public function test_adjacent_semester_is_allowed(): void
    {
        $this->seedAll();

        $year = $this->year();
        $this->semester(); // first semester ends 2026-01-15

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('academics.semesters.store'), [
                'academic_year_id' => $year->id,
                'name' => 'Second Semester',
                'starts_at' => '2026-01-16',
                'ends_at' => '2026-06-30',
            ])
            ->assertRedirect(route('academics.index'));

        $this->assertDatabaseCount('semesters', 2);
    }

    public function test_semester_update_cannot_overlap_its_sibling(): void
    {
        $this->seedAll();

        $year = $this->year();
        $this->semester(); // first, active
        $second = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        // Pull its start back into the first semester's range.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.semesters.update', $second), [
                'name' => $second->name,
                'starts_at' => '2026-01-01',
                'ends_at' => '2026-06-30',
                'is_active' => false,
            ])
            ->assertSessionHasErrors('starts_at');
    }

    public function test_semester_update_within_bounds_is_allowed(): void
    {
        $this->seedAll();

        $year = $this->year();
        $this->semester(); // first, active
        $second = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        // Same-day tweak, still inside the year and non-overlapping.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.semesters.update', $second), [
                'name' => $second->name,
                'starts_at' => '2026-01-20',
                'ends_at' => '2026-06-30',
                'is_active' => false,
            ])
            ->assertRedirect(route('academics.index'));
    }

    // ------------------------------------------------------------------
    // Semesters
    // ------------------------------------------------------------------

    public function test_activating_a_semester_clears_the_others(): void
    {
        $this->seedAll();

        $year = $this->year();
        $first = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
        $second = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.semesters.update', $second), [
                'name' => $second->name,
                'starts_at' => '2026-01-20',
                'ends_at' => '2026-06-30',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertFalse($first->refresh()->is_active);
        $this->assertTrue($second->refresh()->is_active);
    }

    public function test_active_semester_cannot_be_deleted(): void
    {
        $this->seedAll();

        $semester = $this->semester(); // is_active = true, unused

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('academics.semesters.destroy', $semester))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('semesters', ['id' => $semester->id]);
    }

    public function test_semester_in_use_by_records_cannot_be_deleted(): void
    {
        $this->seedAll();

        $semester = $this->semester();

        // An enrollment pins the semester.
        Enrollment::create([
            'student_id' => $this->student()->id,
            'semester_id' => $semester->id,
            'school_class_id' => $this->schoolClass()->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('academics.semesters.destroy', $semester))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('semesters', ['id' => $semester->id]);
    }

    // ------------------------------------------------------------------
    // Class ↔ Subject assignments
    // ------------------------------------------------------------------

    public function test_admin_can_view_assignments_with_filters(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('class-subjects.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ClassSubjects/Index')
                ->has('classes')
                ->has('subjects')
                ->has('teachers'));
    }

    public function test_admin_can_assign_a_subject_and_teacher(): void
    {
        $this->seedAll();

        $schoolClass = $this->schoolClass();
        $teacher = Teacher::create([
            'employee_number' => 'T-P9-'.random_int(1000, 9999),
            'first_name' => 'Aisha',
            'last_name' => 'Mohammed',
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('class-subjects.store'), [
                'school_class_id' => $schoolClass->id,
                'subject_id' => $this->subject()->id,
                'teacher_id' => $teacher->id,
            ])
            ->assertRedirect(route('class-subjects.index'));

        $this->assertDatabaseHas('class_subject', [
            'school_class_id' => $schoolClass->id,
            'subject_id' => $this->subject()->id,
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_duplicate_assignment_is_rejected(): void
    {
        $this->seedAll();

        $schoolClass = $this->schoolClass();
        ClassSubject::create([
            'school_class_id' => $schoolClass->id,
            'subject_id' => $this->subject()->id,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('class-subjects.store'), [
                'school_class_id' => $schoolClass->id,
                'subject_id' => $this->subject()->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('class_subject', 1);
    }

    public function test_duplicate_assignment_is_blocked_at_the_database(): void
    {
        $this->seedAll();

        $schoolClass = $this->schoolClass();

        ClassSubject::create([
            'school_class_id' => $schoolClass->id,
            'subject_id' => $this->subject()->id,
        ]);

        $this->expectException(QueryException::class);

        ClassSubject::create([
            'school_class_id' => $schoolClass->id,
            'subject_id' => $this->subject()->id,
        ]);
    }

    public function test_assignment_in_use_by_grades_cannot_be_removed(): void
    {
        $this->seedAll();

        $schoolClass = $this->schoolClass();
        $assignment = ClassSubject::create([
            'school_class_id' => $schoolClass->id,
            'subject_id' => $this->subject()->id,
        ]);

        // A grade pins the assignment.
        Grade::create([
            'student_id' => $this->student()->id,
            'class_subject_id' => $assignment->id,
            'semester_id' => $this->semester()->id,
            'score' => 85,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('class-subjects.destroy', $assignment))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('class_subject', ['id' => $assignment->id]);
    }

    // ------------------------------------------------------------------
    // Access
    // ------------------------------------------------------------------

    public function test_teacher_and_student_cannot_access_academics(): void
    {
        $this->seedAll();

        foreach (['teacher', 'student'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('academics.index'))->assertForbidden();
            $this->actingAs($user)->get(route('class-subjects.index'))->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $this->get(route('academics.index'))->assertRedirect(route('login'));
        $this->get(route('class-subjects.index'))->assertRedirect(route('login'));
    }
}
