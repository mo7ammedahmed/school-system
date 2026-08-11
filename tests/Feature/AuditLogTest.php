<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\ClassSubject;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function studentUser(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('student');

        return $user;
    }

    private function student(array $overrides = []): Student
    {
        return Student::create(array_merge([
            'student_number' => 'STU-AUDIT-1',
            'first_name' => 'Audited',
            'last_name' => 'Student',
            'status' => 'active',
        ], $overrides));
    }

    private function academicSetup(): array
    {
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
        $schoolClass = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5 A',
            'grade_level' => '5',
        ]);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathematics']);
        $classSubject = ClassSubject::create([
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
        ]);

        return compact('year', 'semester', 'schoolClass', 'subject', 'classSubject');
    }

    public function test_student_create_update_delete_are_logged(): void
    {
        $admin = $this->admin();

        // Create — acting as the admin so the actor is captured.
        $this->actingAs($admin);
        $student = $this->student();

        $created = AuditLog::where('event', 'created')
            ->where('auditable_type', Student::class)
            ->firstOrFail();

        $this->assertSame($admin->id, $created->user_id);
        $this->assertSame($admin->name, $created->user_name);
        $this->assertSame('Student Audited Student (STU-AUDIT-1) created', trim($created->description));
        $this->assertSame('active', $created->new_values['status']);

        // Update — status changes are captured with old → new values.
        $student->update(['status' => 'graduated', 'last_name' => 'Renamed']);

        $updated = AuditLog::where('event', 'updated')
            ->where('auditable_type', Student::class)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('graduated', $updated->new_values['status']);
        $this->assertSame('active', $updated->old_values['status']);
        $this->assertStringContainsString('status: active → graduated', $updated->description);

        // Delete — the pre-delete values are preserved.
        $student->delete();

        $deleted = AuditLog::where('event', 'deleted')
            ->where('auditable_type', Student::class)
            ->firstOrFail();

        // The delete follows the rename, so the label reflects the final name.
        $this->assertSame('Student Audited Renamed (STU-AUDIT-1) deleted', trim($deleted->description));
        $this->assertSame('graduated', $deleted->old_values['status']);
        $this->assertNull($deleted->new_values);
    }

    public function test_grade_create_and_delete_are_logged(): void
    {
        $this->admin();
        $setup = $this->academicSetup();
        $student = $this->student();

        $grade = Grade::create([
            'student_id' => $student->id,
            'class_subject_id' => $setup['classSubject']->id,
            'semester_id' => $setup['semester']->id,
            'grade_type' => 'midterm',
            'title' => 'Midterm Exam',
            'score' => 85,
            'max_score' => 100,
            'graded_at' => now(),
        ]);

        $created = AuditLog::where('event', 'created')
            ->where('auditable_type', Grade::class)
            ->firstOrFail();

        $this->assertSame((string) $grade->id, (string) $created->auditable_id);
        $this->assertSame(85, $created->new_values['score']);
        $this->assertStringContainsString('midterm', $created->description);

        $grade->delete();

        $deleted = AuditLog::where('event', 'deleted')
            ->where('auditable_type', Grade::class)
            ->firstOrFail();

        $this->assertSame(85, $deleted->old_values['score']);
    }

    public function test_invoice_create_and_admin_mark_paid_are_logged(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $invoice = Invoice::createWithNumber([
            'student_id' => $student->id,
            'amount' => 4500,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $created = AuditLog::where('event', 'created')
            ->where('auditable_type', Invoice::class)
            ->firstOrFail();

        $this->assertSame('Invoice '.$invoice->invoice_number.' created', trim($created->description));

        // Admin marks an offline payment → a dedicated "paid" event.
        $this->actingAs($admin)
            ->post(route('invoices.mark-paid', $invoice->id), [
                'payment_method' => 'cash',
            ])
            ->assertRedirect();

        $paid = AuditLog::where('event', 'paid')
            ->where('auditable_type', Invoice::class)
            ->firstOrFail();

        $this->assertSame($admin->id, $paid->user_id);
        $this->assertSame('cash', $paid->new_values['payment_method']);
        $this->assertSame('Invoice '.$invoice->invoice_number.' marked paid (cash)', trim($paid->description));
    }

    public function test_online_test_mode_payment_is_attributed_to_the_student(): void
    {
        config()->set('payments.allow_manual_self_service', true);

        $user = $this->studentUser();
        $student = $this->student(['user_id' => $user->id]);

        $invoice = Invoice::createWithNumber([
            'student_id' => $student->id,
            'amount' => 500,
            'status' => Invoice::STATUS_PENDING,
        ]);

        // Default gateway is manual → Pay Now records the payment directly.
        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect();

        $paid = AuditLog::where('event', 'paid')
            ->where('auditable_type', Invoice::class)
            ->firstOrFail();

        $this->assertSame($user->id, $paid->user_id);
        $this->assertSame($user->name, $paid->user_name);
        $this->assertSame('manual', $paid->new_values['payment_method']);
    }

    public function test_national_id_is_redacted_from_audit_values(): void
    {
        $this->admin();

        $this->student(['national_id' => '1098765432']);

        $created = AuditLog::where('event', 'created')
            ->where('auditable_type', Student::class)
            ->firstOrFail();

        $this->assertArrayNotHasKey('national_id', $created->new_values);
        $this->assertArrayNotHasKey('national_id', $created->old_values ?? []);
        $this->assertStringNotContainsString('1098765432', DB::table('audit_logs')->where('id', $created->id)->value('new_values'));
    }

    public function test_audit_entry_survives_the_actor_being_deleted(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->student(['first_name' => 'Snapshot', 'last_name' => 'Test']);

        $log = AuditLog::where('event', 'created')
            ->where('auditable_type', Student::class)
            ->firstOrFail();
        $this->assertSame($admin->name, $log->user_name);

        // Deleting the actor must not break the trail — user_name is a snapshot
        // and the entry stays fully readable.
        $admin->delete();

        $log->refresh();
        $this->assertSame($admin->name, $log->user_name);
        $this->assertNull($log->user);
        $this->assertSame('Student Snapshot Test (STU-AUDIT-1) created', trim($log->description));
    }

    public function test_admin_can_view_audit_logs_and_other_roles_cannot(): void
    {
        $admin = $this->admin();
        $this->student();

        $this->actingAs($admin)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('AuditLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.event', 'created')
            );

        foreach (['accountant', 'teacher', 'student', 'parent'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('audit-logs.index'))
                ->assertForbidden();
        }
    }

    public function test_csv_export_honors_filters_and_utf8_bom(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->student(['student_number' => 'STU-EXPORT-1', 'first_name' => 'Export', 'last_name' => 'One']);
        $this->student(['student_number' => 'STU-EXPORT-2', 'first_name' => 'Export', 'last_name' => 'Two']);

        // A non-student event, to prove the record-type filter applies.
        $this->actingAs($admin)
            ->post(route('invoices.mark-paid', Invoice::createWithNumber([
                'student_id' => Student::latest('id')->first()->id,
                'amount' => 100,
                'status' => Invoice::STATUS_PENDING,
            ])->id), ['payment_method' => 'cash']);

        $response = $this->actingAs($admin)
            ->get(route('audit-logs.export', ['format' => 'csv', 'type' => 'student']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('X-Export-Records', '2');

        $csv = $response->streamedContent();

        // BOM so Excel opens Arabic copy correctly.
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        // fputcsv quotes fields containing spaces.
        $this->assertStringContainsString('When,Who,Event,"What changed",IP,"Old values","New values"', $csv);
        $this->assertStringContainsString('Export One', $csv);
        $this->assertStringContainsString('Export Two', $csv);
        // The invoice 'paid' event must be excluded by the record-type filter.
        $this->assertStringNotContainsString('marked paid', $csv);
    }

    public function test_csv_export_event_filter(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $student = $this->student();
        $student->update(['last_name' => 'Renamed']);

        $response = $this->actingAs($admin)
            ->get(route('audit-logs.export', ['format' => 'csv', 'event' => 'updated']))
            ->assertHeader('X-Export-Records', '1');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('updated', $csv);
        $this->assertStringNotContainsString('created', $csv);
    }

    public function test_pdf_export_returns_pdf_and_honors_filters(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->student(['first_name' => 'Pdf', 'last_name' => 'Export']);

        $this->actingAs($admin)
            ->get(route('audit-logs.export', ['format' => 'pdf', 'search' => 'Pdf Export']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="audit-log-'.now()->format('Y-m-d').'.pdf"')
            ->assertHeader('X-Export-Records', '1');

        // An empty filtered export still yields a valid PDF (note row, no crash).
        $this->actingAs($admin)
            ->get(route('audit-logs.export', ['format' => 'pdf', 'search' => 'no-such-thing']))
            ->assertOk()
            ->assertHeader('X-Export-Records', '0')
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_export_requires_audit_view_permission(): void
    {
        $this->admin();
        $this->student();

        $user = User::factory()->create();
        $user->assignRole('teacher');

        $this->actingAs($user)
            ->get(route('audit-logs.export', ['format' => 'csv']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('audit-logs.export', ['format' => 'pdf']))
            ->assertForbidden();
    }

    /**
     * Direct rows with pinned timestamps — the observer records now(), so
     * date-filter assertions need controlled created_at values. created_at is
     * not fillable, so it is pinned after creation; auditable is a dummy
     * (no FK on the morph, and the index/export only read these columns).
     */
    private function fixtureLog(User $user, string $date, string $description): AuditLog
    {
        $log = AuditLog::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'auditable_type' => Student::class,
            'auditable_id' => 1,
            'event' => 'updated',
            'description' => $description,
        ]);

        $log->created_at = $date.' 12:00:00';
        $log->save();

        return $log;
    }

    public function test_date_range_filters_the_listing(): void
    {
        $admin = $this->admin();

        $jan = $this->fixtureLog($admin, '2026-01-10', 'January entry');
        $feb = $this->fixtureLog($admin, '2026-02-10', 'February entry');
        $this->fixtureLog($admin, '2026-03-10', 'March entry');

        $this->actingAs($admin)
            ->get(route('audit-logs.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('AuditLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.id', $feb->id)
                ->where('logs.data.0.description', 'February entry')
            );

        // Half-open range: only "from".
        $this->actingAs($admin)
            ->get(route('audit-logs.index', ['from' => '2026-02-01']))
            ->assertInertia(fn ($page) => $page->has('logs.data', 2));

        $this->assertTrue($jan->exists && $feb->exists);
    }

    public function test_date_range_honored_in_csv_export(): void
    {
        $admin = $this->admin();

        $this->fixtureLog($admin, '2026-01-10', 'January entry');
        $this->fixtureLog($admin, '2026-02-10', 'February entry');
        $this->fixtureLog($admin, '2026-03-10', 'March entry');

        $response = $this->actingAs($admin)
            ->get(route('audit-logs.export', [
                'format' => 'csv',
                'from' => '2026-02-01',
                'to' => '2026-02-28',
            ]))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('February entry', $csv);
        $this->assertStringNotContainsString('January entry', $csv);
        $this->assertStringNotContainsString('March entry', $csv);
    }

    public function test_malformed_date_filters_are_tolerated(): void
    {
        $admin = $this->admin();
        $this->fixtureLog($admin, '2026-01-10', 'January entry');

        // A garbage date must neither 500 the screen nor an export — it is
        // ignored, exactly like the Export Center's date filters.
        $this->actingAs($admin)
            ->get(route('audit-logs.index', ['from' => 'not-a-date', 'to' => '2026-01-31']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('logs.data', 1));

        $this->actingAs($admin)
            ->get(route('audit-logs.export', ['format' => 'csv', 'to' => 'yesterday-ish']))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1');
    }
}
