<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\SmsDelivery;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $parentUser;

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

        $this->parentUser = $this->userWithRole('parent');
        $guardian = Guardian::create([
            'user_id' => $this->parentUser->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'phone' => '+966500000000',
        ]);

        $this->student = Student::create([
            'parent_id' => $guardian->id,
            'student_number' => 'S-ALERT-1',
            'first_name' => 'Alert',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'grade_level' => '5',
            'capacity' => 30,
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

    public function test_marking_a_student_absent_notifies_the_parent_once(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'period' => 0,
                'attendance' => [[
                    'student_id' => $this->student->id,
                    'status' => 'absent',
                    'remark' => '',
                ]],
            ])
            ->assertRedirect();

        $this->assertSame(1, $this->parentUser->notifications()->count());
        $this->assertDatabaseHas('sms_deliveries', [
            'notifiable_id' => $this->parentUser->id,
            'phone' => '+966500000000',
            'status' => SmsDelivery::STATUS_DELIVERED,
        ]);
        $this->assertStringContainsString(
            'marked absent',
            (string) SmsDelivery::first()->message,
        );

        // Re-saving the same absent roster must not fire a second alert.
        $this->actingAs($admin)
            ->post(route('attendance.store'), [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'period' => 0,
                'attendance' => [[
                    'student_id' => $this->student->id,
                    'status' => 'absent',
                    'remark' => '',
                ]],
            ])
            ->assertRedirect();

        $this->assertSame(1, $this->parentUser->notifications()->count());
        $this->assertSame(1, SmsDelivery::count());
    }

    public function test_present_attendance_does_not_alert_the_parent(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('attendance.store'), [
                'school_class_id' => $this->class->id,
                'date' => '2026-01-10',
                'attendance' => [[
                    'student_id' => $this->student->id,
                    'status' => 'present',
                    'remark' => '',
                ]],
            ])
            ->assertRedirect();

        $this->assertSame(0, $this->parentUser->notifications()->count());
        $this->assertSame(0, SmsDelivery::count());
    }

    public function test_creating_an_invoice_notifies_the_parent(): void
    {
        $this->seedAll();

        Invoice::createWithNumber([
            'student_id' => $this->student->id,
            'amount' => 4500,
            'status' => Invoice::STATUS_PENDING,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->assertSame(1, $this->parentUser->notifications()->count());
        $this->assertStringContainsString(
            'Invoice INV-2026-',
            (string) SmsDelivery::first()->message,
        );
    }

    public function test_recording_a_grade_notifies_the_parent(): void
    {
        $this->seedAll();

        $subject = Subject::create(['code' => 'SCI', 'name' => 'Science']);
        $classSubject = ClassSubject::create([
            'school_class_id' => $this->class->id,
            'subject_id' => $subject->id,
        ]);

        Grade::create([
            'student_id' => $this->student->id,
            'class_subject_id' => $classSubject->id,
            'semester_id' => $this->semester->id,
            'grade_type' => 'exam',
            'title' => 'Midterm',
            'score' => 42,
            'max_score' => 50,
        ]);

        $this->assertSame(1, $this->parentUser->notifications()->count());
        $this->assertStringContainsString('42.00 / 50.00', (string) SmsDelivery::first()->message);
    }

    public function test_students_without_a_guardian_account_get_no_alerts(): void
    {
        $this->seedAll();

        $orphan = Student::create([
            'student_number' => 'S-ALERT-2',
            'first_name' => 'Orphan',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        Invoice::createWithNumber([
            'student_id' => $orphan->id,
            'amount' => 500,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $this->assertSame(0, $this->parentUser->notifications()->count());
        $this->assertSame(0, SmsDelivery::count());
    }

    public function test_publishing_an_announcement_reaches_every_parent(): void
    {
        $this->seedAll();
        $secondParent = $this->userWithRole('parent');

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('announcements.store'), [
                'title' => 'School trip',
                'body' => 'The annual school trip is on Friday.',
                'audience' => 'parents',
                'publish' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(1, $this->parentUser->notifications()->count());
        $this->assertSame(1, $secondParent->notifications()->count());

        $this->assertDatabaseHas('sms_deliveries', [
            'notifiable_id' => $this->parentUser->id,
            'status' => SmsDelivery::STATUS_DELIVERED,
        ]);
        $this->assertStringContainsString(
            'School trip',
            (string) SmsDelivery::where('notifiable_id', $this->parentUser->id)->first()->message,
        );
    }

    public function test_draft_announcements_do_not_alert_parents(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('announcements.store'), [
                'title' => 'Draft note',
                'body' => 'Not ready yet.',
                'audience' => 'parents',
            ])
            ->assertRedirect();

        $this->assertSame(0, $this->parentUser->notifications()->count());
    }
}
