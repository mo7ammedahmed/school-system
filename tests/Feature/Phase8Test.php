<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase8Test extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private Teacher $teacher;

    private Student $omar;

    private Student $lina;

    private SchoolClass $classA;

    private SchoolClass $otherClass;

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

        $this->otherClass = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 6-A',
            'grade_level' => '6',
            'capacity' => 30,
        ]);

        $this->subject = Subject::create(['code' => 'SCI', 'name' => 'Science']);

        $this->teacherUser = $this->userWithRole('teacher');
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'employee_number' => 'T-1',
            'first_name' => 'Demo',
            'last_name' => 'Teacher',
            'email' => 'demo@school.test',
        ]);

        $this->classSubject = ClassSubject::create([
            'school_class_id' => $this->classA->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id,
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

        Enrollment::create([
            'student_id' => $this->omar->id,
            'school_class_id' => $this->classA->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        Enrollment::create([
            'student_id' => $this->lina->id,
            'school_class_id' => $this->otherClass->id,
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

    // ---------- Leads ----------

    public function test_admin_can_view_and_manage_leads(): void
    {
        $lead = Lead::create([
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'phone' => '0555',
            'grade_level' => 'Grade 5',
            'message' => 'Interested in enrollment',
        ]);

        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Leads/Index')
                ->where('counts.total', 1)
                ->where('leads.data.0.name', 'Sara Ali')
                ->where('leads.data.0.status', 'new'));

        // Advance along the pipeline.
        $this->actingAs($admin)
            ->put(route('leads.update', $lead), ['status' => 'converted'])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', ['id' => $lead->id, 'status' => 'converted']);

        $this->actingAs($admin)
            ->delete(route('leads.destroy', $lead))
            ->assertRedirect();

        $this->assertDatabaseMissing('leads', ['id' => $lead->id]);
    }

    public function test_only_admin_can_manage_leads(): void
    {
        $lead = Lead::create(['name' => 'Sara', 'email' => 'sara@example.com']);

        foreach (['teacher', 'accountant', 'student'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('leads.index'))
                ->assertForbidden();
        }

        $this->actingAs($this->userWithRole('student'))
            ->put(route('leads.update', $lead), ['status' => 'contacted'])
            ->assertForbidden();
    }

    // ---------- Announcements ----------

    public function test_admin_publishes_and_deletes_announcements(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('announcements.store'), [
                'title' => 'Spring term starts soon',
                'body' => 'Classes begin on Sunday.',
                'audience' => 'all',
                'publish' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Spring term starts soon',
            'audience' => 'all',
            'author_id' => $admin->id,
        ]);

        $announcement = Announcement::firstOrFail();
        $this->assertNotNull($announcement->published_at);

        // A draft has no published_at and never surfaces on dashboards.
        $this->actingAs($admin)
            ->post(route('announcements.store'), [
                'title' => 'Draft note',
                'body' => 'Not ready yet',
                'audience' => 'teachers',
            ])
            ->assertRedirect();

        $draft = Announcement::where('title', 'Draft note')->firstOrFail();
        $this->assertNull($draft->published_at);

        $this->actingAs($admin)
            ->delete(route('announcements.destroy', $announcement))
            ->assertRedirect();

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_announcements_respect_audience_on_the_dashboard(): void
    {
        $admin = $this->userWithRole('admin');

        Announcement::create([
            'title' => 'For parents only',
            'body' => 'PTA meeting',
            'audience' => 'parents',
            'author_id' => $admin->id,
            'published_at' => now(),
        ]);

        // Students don't see parent-targeted announcements.
        $student = $this->studentUser($this->omar);
        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('announcements', []));

        // A parent does.
        $parent = $this->userWithRole('parent');
        $guardian = Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'email' => 'guardian@school.test',
        ]);
        $this->omar->update(['parent_id' => $guardian->id]);

        $this->actingAs($parent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('announcements', 1)
                ->where('announcements.0.title', 'For parents only'));
    }

    public function test_drafts_never_show_on_dashboards(): void
    {
        $admin = $this->userWithRole('admin');

        Announcement::create([
            'title' => 'Hidden draft',
            'body' => 'Not yet',
            'audience' => 'all',
            'author_id' => $admin->id,
            'published_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('announcements', []));
    }

    public function test_non_admins_cannot_manage_announcements(): void
    {
        $announcement = Announcement::create([
            'title' => 'T',
            'body' => 'B',
            'audience' => 'all',
            'author_id' => $this->userWithRole('admin')->id,
            'published_at' => now(),
        ]);

        $this->actingAs($this->userWithRole('teacher'))
            ->get(route('announcements.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('student'))
            ->post(route('announcements.store'), [
                'title' => 'X',
                'body' => 'Y',
                'audience' => 'all',
                'publish' => true,
            ])
            ->assertForbidden();

        $this->actingAs($this->userWithRole('parent'))
            ->delete(route('announcements.destroy', $announcement))
            ->assertForbidden();
    }

    // ---------- Timetable ----------

    public function test_admin_adds_and_removes_timetable_entries(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('timetable.store'), [
                'school_class_id' => $this->classA->id,
                'class_subject_id' => $this->classSubject->id,
                'semester_id' => $this->semester->id,
                'day_of_week' => 1,
                'period' => 2,
                'room' => 'Lab 2',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('timetable_entries', [
            'school_class_id' => $this->classA->id,
            'class_subject_id' => $this->classSubject->id,
            'day_of_week' => 1,
            'period' => 2,
            'room' => 'Lab 2',
        ]);

        // Same day + period is rejected.
        $this->actingAs($admin)
            ->post(route('timetable.store'), [
                'school_class_id' => $this->classA->id,
                'class_subject_id' => $this->classSubject->id,
                'semester_id' => $this->semester->id,
                'day_of_week' => 1,
                'period' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, TimetableEntry::count());

        $entry = TimetableEntry::firstOrFail();

        $this->actingAs($admin)
            ->delete(route('timetable.destroy', $entry))
            ->assertRedirect();

        $this->assertDatabaseMissing('timetable_entries', ['id' => $entry->id]);
    }

    public function test_admin_cannot_schedule_a_course_for_the_wrong_class(): void
    {
        $admin = $this->userWithRole('admin');

        // classSubject belongs to Grade 5-A, but we target Grade 6-A.
        $this->actingAs($admin)
            ->post(route('timetable.store'), [
                'school_class_id' => $this->otherClass->id,
                'class_subject_id' => $this->classSubject->id,
                'semester_id' => $this->semester->id,
                'day_of_week' => 3,
                'period' => 1,
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('timetable_entries', 0);
    }

    public function test_teacher_sees_only_their_own_timetable(): void
    {
        $admin = $this->userWithRole('admin');

        // A lesson for the teacher's class and one for another class.
        TimetableEntry::create([
            'school_class_id' => $this->classA->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'day_of_week' => 1,
            'period' => 1,
        ]);
        TimetableEntry::create([
            'school_class_id' => $this->otherClass->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'day_of_week' => 2,
            'period' => 1,
        ]);

        $this->actingAs($this->teacherUser)
            ->get(route('timetable.my'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Timetable/My')
                ->has('entries', 1)
                ->where('entries.0.class_name', 'Grade 5-A'));
    }

    public function test_student_sees_their_own_class_timetable(): void
    {
        $admin = $this->userWithRole('admin');

        TimetableEntry::create([
            'school_class_id' => $this->classA->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'day_of_week' => 1,
            'period' => 1,
        ]);
        TimetableEntry::create([
            'school_class_id' => $this->otherClass->id,
            'class_subject_id' => $this->classSubject->id,
            'semester_id' => $this->semester->id,
            'day_of_week' => 2,
            'period' => 1,
        ]);

        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->get(route('timetable.my'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Timetable/My')
                ->has('entries', 1)
                ->where('entries.0.class_name', 'Grade 5-A'));
    }

    public function test_accountant_cannot_access_timetable(): void
    {
        $accountant = $this->userWithRole('accountant');

        $this->actingAs($accountant)->get(route('timetable.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('timetable.my'))->assertForbidden();
        $this->actingAs($accountant)->post(route('timetable.store'), [])->assertForbidden();
    }

    // ---------- Dashboard ----------

    public function test_admin_dashboard_shows_finance_and_leads_stats(): void
    {
        $admin = $this->userWithRole('admin');

        Invoice::create([
            'invoice_number' => 'INV-8-1',
            'student_id' => $this->omar->id,
            'amount' => 4500,
            'status' => Invoice::STATUS_PAID,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
        Invoice::create([
            'invoice_number' => 'INV-8-2',
            'student_id' => $this->omar->id,
            'amount' => 1000,
            'status' => Invoice::STATUS_PENDING,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
        Lead::create(['name' => 'Sara', 'email' => 'sara@example.com']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'admin')
                ->has('stats')
                ->has('bars.invoice_statuses', 2)
                ->has('bars.class_sizes')
                ->where('finance.overdue', '0 SAR')
                ->where('finance.overdue_amount', 0));
    }

    public function test_teacher_dashboard_shows_class_stats(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'teacher')
                ->has('stats')
                ->has('bars.subject_averages')
                ->has('bars.attendance_today'));
    }

    public function test_student_dashboard_shows_their_card(): void
    {
        $user = $this->studentUser($this->omar);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'student')
                ->has('cards', 1)
                ->where('cards.0.student_name', 'Omar Student')
                ->where('cards.0.class_name', 'Grade 5-A'));
    }

    public function test_accountant_dashboard_shows_finance_snapshot(): void
    {
        Invoice::create([
            'invoice_number' => 'INV-8-3',
            'student_id' => $this->omar->id,
            'amount' => 4500,
            'status' => Invoice::STATUS_PAID,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'accountant')
                ->has('stats')
                ->has('bars.invoice_statuses')
                ->where('finance.overdue', '0 SAR')
                ->where('finance.overdue_amount', 0));
    }
}
