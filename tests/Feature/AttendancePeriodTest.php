<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimetableEntry;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttendancePeriodTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private SchoolClass $class;

    private Semester $semester;

    private function seedAll(): void
    {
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

        $this->class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'grade_level' => '5',
            'capacity' => 30,
        ]);

        $this->student = Student::create([
            'student_number' => 'S-PERIOD-1',
            'first_name' => 'Period',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        Enrollment::create([
            'student_id' => $this->student->id,
            'school_class_id' => $this->class->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_period_records_are_scoped_to_their_period(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('attendance.store'), [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'period' => 3,
                'attendance' => [[
                    'student_id' => $this->student->id,
                    'status' => 'absent',
                    'remark' => 'Sick',
                ]],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->student->id,
            'school_class_id' => $this->class->id,
            'period' => 3,
            'status' => 'absent',
        ]);

        // The period-3 register shows the absent mark…
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('attendance.index', [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'period' => 3,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '3')
                ->where('roster.0.status', 'absent'));

        // …while the whole-day register (period 0) is untouched.
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('attendance.index', [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'period' => 0,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '0')
                ->where('roster.0.status', 'present'));
    }

    public function test_whole_day_and_period_records_can_coexist(): void
    {
        $this->seedAll();

        $post = fn (int $period, string $status) => $this->actingAs($this->userWithRole('admin'))
            ->post(route('attendance.store'), [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'period' => $period,
                'attendance' => [[
                    'student_id' => $this->student->id,
                    'status' => $status,
                    'remark' => '',
                ]],
            ])
            ->assertRedirect();

        $post(0, 'present');
        $post(2, 'late');

        $records = Attendance::whereDate('attendance_date', '2026-01-10')->get();
        $this->assertSame(2, $records->count());
        $this->assertSame('present', $records->firstWhere('period', 0)->status);
        $this->assertSame('late', $records->firstWhere('period', 2)->status);
    }

    public function test_period_selector_lists_the_classes_timetable_slots(): void
    {
        $this->seedAll();

        $subject = Subject::create(['code' => 'SCI', 'name' => 'Science']);
        $classSubject = ClassSubject::create([
            'school_class_id' => $this->class->id,
            'subject_id' => $subject->id,
        ]);

        // 2026-01-10 is a Saturday → day_of_week 7.
        TimetableEntry::create([
            'school_class_id' => $this->class->id,
            'class_subject_id' => $classSubject->id,
            'semester_id' => $this->semester->id,
            'day_of_week' => 7,
            'period' => 1,
        ]);
        TimetableEntry::create([
            'school_class_id' => $this->class->id,
            'class_subject_id' => $classSubject->id,
            'semester_id' => $this->semester->id,
            'day_of_week' => 7,
            'period' => 4,
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('attendance.index', [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods', [1, 4]));
    }
}
