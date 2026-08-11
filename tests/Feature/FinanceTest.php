<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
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

    private function semester(): Semester
    {
        return Semester::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
    }

    private function plan(string $name = 'Annual Tuition', float $amount = 4500): FeePlan
    {
        return FeePlan::create([
            'name' => $name,
            'amount' => $amount,
            'is_active' => true,
        ]);
    }

    private function student(string $number = 'S-FIN-1'): Student
    {
        return Student::create([
            'student_number' => $number,
            'first_name' => 'Fee',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
    }

    // ---------- Fee plan CRUD ----------

    public function test_admin_can_create_update_and_delete_fee_plan(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->post(route('fee-plans.store'), [
                'name' => 'Annual Tuition',
                'amount' => 4500.00,
            ])
            ->assertRedirect(route('fee-plans.index'));

        $plan = FeePlan::where('name', 'Annual Tuition')->first();
        $this->assertNotNull($plan);
        $this->assertEquals('4500.00', $plan->amount);

        $this->actingAs($this->admin())
            ->put(route('fee-plans.update', $plan->id), [
                'name' => 'Annual Tuition Plus',
                'amount' => 5000.00,
            ])
            ->assertRedirect(route('fee-plans.index'));

        $this->assertSame('5000.00', $plan->fresh()->amount);

        $this->actingAs($this->admin())
            ->delete(route('fee-plans.destroy', $plan->id))
            ->assertRedirect(route('fee-plans.index'));

        $this->assertDatabaseMissing('fee_plans', ['id' => $plan->id]);
    }

    // ---------- Assignment creates an invoice ----------

    public function test_assignment_creates_a_pending_invoice(): void
    {
        $this->seedAll();

        $admin = $this->admin();
        $plan = $this->plan();
        $semester = $this->semester();
        $student = $this->student();

        $this->actingAs($admin)
            ->post(route('student-fee-plans.store'), [
                'student_id' => $student->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ])
            ->assertRedirect(route('student-fee-plans.index'));

        $invoice = Invoice::where('student_id', $student->id)->first();

        $this->assertNotNull($invoice);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertEquals('4500.00', $invoice->amount);
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);
    }

    public function test_reassigning_same_plan_does_not_duplicate_invoice(): void
    {
        $this->seedAll();

        $admin = $this->admin();
        $plan = $this->plan();
        $semester = $this->semester();
        $student = $this->student();

        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($admin)
                ->post(route('student-fee-plans.store'), [
                    'student_id' => $student->id,
                    'fee_plan_id' => $plan->id,
                    'semester_id' => $semester->id,
                ])
                ->assertRedirect(route('student-fee-plans.index'));
        }

        $this->assertDatabaseCount('student_fee_plan', 1);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_removing_assignment_voids_pending_invoice(): void
    {
        $this->seedAll();

        $admin = $this->admin();
        $plan = $this->plan();
        $semester = $this->semester();
        $student = $this->student();

        $this->actingAs($admin)
            ->post(route('student-fee-plans.store'), [
                'student_id' => $student->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ]);

        $assignment = $student->studentFeePlans()->first();
        $invoice = Invoice::where('student_id', $student->id)->first();

        $this->actingAs($admin)
            ->delete(route('student-fee-plans.destroy', $assignment->id))
            ->assertRedirect(route('student-fee-plans.index'));

        $this->assertSame(Invoice::STATUS_VOID, $invoice->fresh()->status);
    }

    // ---------- Student pay-now flow ----------

    public function test_manual_gateway_does_not_allow_student_to_mark_invoice_paid_by_default(): void
    {
        $this->seedAll();

        $student = $this->student();
        $user = $this->userWithRole('student');
        $student->update(['user_id' => $user->id]);

        $invoice = Invoice::createWithNumber([
            'student_id' => $student->id,
            'amount' => 500,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_student_pays_own_invoice_in_test_mode(): void
    {
        config()->set('payments.allow_manual_self_service', true);

        $this->seedAll();

        $plan = $this->plan();
        $semester = $this->semester();
        $student = $this->student();

        $user = $this->userWithRole('student');
        $student->update(['user_id' => $user->id]);

        // Open an invoice via assignment.
        $this->actingAs($this->admin())
            ->post(route('student-fee-plans.store'), [
                'student_id' => $student->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ]);

        $invoice = Invoice::where('student_id', $student->id)->first();

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect(route('payments.index'));

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('manual', $invoice->fresh()->payment_method);
    }

    public function test_student_cannot_pay_another_students_invoice(): void
    {
        $this->seedAll();

        $plan = $this->plan();
        $semester = $this->semester();
        $owner = $this->student('S-FIN-OWNER');
        $other = $this->student('S-FIN-OTHER');

        $this->actingAs($this->admin())
            ->post(route('student-fee-plans.store'), [
                'student_id' => $owner->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ]);

        $invoice = Invoice::where('student_id', $owner->id)->first();

        $attacker = $this->userWithRole('student');
        $other->update(['user_id' => $attacker->id]);

        $this->actingAs($attacker)
            ->post(route('payments.pay', $invoice->id))
            ->assertForbidden();

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_parent_pays_children_invoices_but_not_unrelated_ones(): void
    {
        config()->set('payments.allow_manual_self_service', true);

        $this->seedAll();

        $plan = $this->plan();
        $semester = $this->semester();
        $child = $this->student('S-FIN-CHILD');
        $stranger = $this->student('S-FIN-STRANGER');

        $guardian = Guardian::create([
            'first_name' => 'Parent',
            'last_name' => 'One',
        ]);
        $child->update(['parent_id' => $guardian->id]);

        $parentUser = $this->userWithRole('parent');
        $guardian->update(['user_id' => $parentUser->id]);

        $this->actingAs($this->admin())
            ->post(route('student-fee-plans.store'), [
                'student_id' => $child->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ]);
        $this->actingAs($this->admin())
            ->post(route('student-fee-plans.store'), [
                'student_id' => $stranger->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ]);

        $childInvoice = Invoice::where('student_id', $child->id)->first();
        $strangerInvoice = Invoice::where('student_id', $stranger->id)->first();

        // Can pay the child's invoice.
        $this->actingAs($parentUser)
            ->post(route('payments.pay', $childInvoice->id))
            ->assertRedirect(route('payments.index'));

        $this->assertSame(Invoice::STATUS_PAID, $childInvoice->fresh()->status);

        // Cannot pay a stranger's invoice.
        $this->actingAs($parentUser)
            ->post(route('payments.pay', $strangerInvoice->id))
            ->assertForbidden();

        $this->assertSame(Invoice::STATUS_PENDING, $strangerInvoice->fresh()->status);
    }

    // ---------- Accountant read-only ----------

    public function test_accountant_can_view_invoices_but_not_manage(): void
    {
        $this->seedAll();

        $accountant = $this->userWithRole('accountant');

        $this->actingAs($accountant)
            ->get(route('invoices.index'))
            ->assertOk();

        // Cannot mark payments.
        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-0001',
            'student_id' => $this->student('S-FIN-A1')->id,
            'amount' => 1000,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $this->actingAs($accountant)
            ->post(route('invoices.mark-paid', $invoice->id), [
                'payment_method' => 'cash',
            ])
            ->assertForbidden();

        // Cannot touch fee plans or gateway settings.
        $this->actingAs($accountant)
            ->get(route('fee-plans.index'))
            ->assertForbidden();

        $this->actingAs($accountant)
            ->get(route('gateway.edit'))
            ->assertForbidden();

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_teacher_has_no_finance_access(): void
    {
        $this->seedAll();

        $teacher = $this->userWithRole('teacher');

        $this->actingAs($teacher)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('fee-plans.index'))->assertForbidden();
    }

    // ---------- Admin offline marking ----------

    public function test_admin_marks_invoice_paid_offline(): void
    {
        $this->seedAll();

        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-0002',
            'student_id' => $this->student('S-FIN-B1')->id,
            'amount' => 2500,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin())
            ->post(route('invoices.mark-paid', $invoice->id), [
                'payment_method' => 'cash',
                'notes' => 'Paid at the front desk',
            ])
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame('cash', $invoice->payment_method);
        $this->assertNotNull($invoice->paid_at);
    }

    // ---------- Gateway settings ----------

    public function test_gateway_keys_are_stored_encrypted(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->put(route('gateway.update'), [
                'gateway_provider' => 'stripe',
                'stripe_secret_key' => 'sk_test_123456',
                'stripe_public_key' => 'pk_test_123456',
            ])
            ->assertRedirect(route('gateway.edit'));

        $stored = Setting::get('stripe_secret_key');

        $this->assertNotSame('sk_test_123456', $stored);
        $this->assertSame('sk_test_123456', Crypt::decryptString($stored));
        $this->assertSame('stripe', Setting::get('gateway_provider'));
    }

    public function test_admin_can_clear_stored_gateway_keys(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->put(route('gateway.update'), [
                'gateway_provider' => 'stripe',
                'stripe_secret_key' => 'sk_test_123456',
            ])
            ->assertRedirect(route('gateway.edit'));

        $this->assertNotNull(Setting::get('stripe_secret_key'));

        $this->actingAs($this->admin())
            ->delete(route('gateway.clear-keys'))
            ->assertRedirect(route('gateway.edit'));

        $this->assertNull(Setting::get('stripe_secret_key'));
    }

    public function test_invoice_numbers_are_unique_and_sequential(): void
    {
        $this->seedAll();

        $student = $this->student('S-FIN-NUM');

        $first = Invoice::createWithNumber([
            'student_id' => $student->id,
            'amount' => 100,
            'status' => 'pending',
        ]);
        $second = Invoice::createWithNumber([
            'student_id' => $student->id,
            'amount' => 200,
            'status' => 'pending',
        ]);

        $this->assertSame('INV-'.now()->format('Y').'-0001', $first->invoice_number);
        $this->assertSame('INV-'.now()->format('Y').'-0002', $second->invoice_number);
    }
}
