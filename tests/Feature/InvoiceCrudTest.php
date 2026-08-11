<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceCrudTest extends TestCase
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

    private ?FeePlan $planFixture = null;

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

    private function plan(float $amount = 4500): FeePlan
    {
        return $this->planFixture ??= FeePlan::create([
            'name' => 'Annual Tuition',
            'amount' => $amount,
            'is_active' => true,
        ]);
    }

    private ?Student $studentFixture = null;

    private function student(): Student
    {
        // Cached so repeated calls inside one test (payload() is invoked
        // multiple times by the access test) never collide on the unique
        // student_number.
        return $this->studentFixture ??= Student::create([
            'student_number' => 'S-CRUD-1',
            'first_name' => 'CRUD',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
    }

    private function invoice(Student $student, string $status = Invoice::STATUS_PENDING): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'INV-CRUD-'.random_int(1000, 9999),
            'student_id' => $student->id,
            'fee_plan_id' => $this->plan()->id,
            'amount' => 4500,
            'status' => $status,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'student_id' => $this->student()->id,
            'fee_plan_id' => $this->plan()->id,
            'semester_id' => $this->semester()->id,
            'amount' => 4800,
            'due_date' => '2026-01-31',
            'notes' => 'Manual invoice',
        ], $overrides);
    }

    public function test_admin_can_open_the_create_form(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Create')
                ->has('students')
                ->has('feePlans')
                ->has('semesters'));
    }

    public function test_admin_can_create_an_invoice_with_a_generated_number(): void
    {
        $this->seedAll();

        $data = $this->payload();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('invoices.store'), $data)
            ->assertRedirect();

        $invoice = Invoice::firstOrFail();

        $this->assertSame($data['student_id'], $invoice->student_id);
        $this->assertSame((string) $data['fee_plan_id'], (string) $invoice->fee_plan_id);
        $this->assertSame((string) $data['semester_id'], (string) $invoice->semester_id);
        $this->assertSame('4800.00', $invoice->amount);
        $this->assertSame('2026-01-31', $invoice->due_date->toDateString());
        $this->assertSame('Manual invoice', $invoice->notes);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{4}$/', $invoice->invoice_number);
    }

    public function test_create_validates_required_fields(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('invoices.store'), [])
            ->assertSessionHasErrors(['student_id', 'amount', 'due_date']);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('invoices.store'), $this->payload(['amount' => 0]))
            ->assertSessionHasErrors('amount');
    }

    public function test_admin_can_open_the_edit_form(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Edit')
                ->where('invoice.invoice_number', $invoice->invoice_number)
                ->has('students')
                ->has('feePlans')
                ->has('semesters'));
    }

    public function test_admin_can_edit_an_invoice(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());
        $data = $this->payload([
            'amount' => 5200,
            'due_date' => '2026-03-15',
            'notes' => 'Corrected amount',
        ]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('invoices.update', $invoice), $data)
            ->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();

        $this->assertSame('5200.00', $invoice->amount);
        $this->assertSame('2026-03-15', $invoice->due_date->toDateString());
        $this->assertSame('Corrected amount', $invoice->notes);
    }

    public function test_edit_never_touches_status_or_payment_data(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student(), Invoice::STATUS_PAID);
        $invoice->markPaid('cash', 'ref-crud', 'Paid at the office');

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('invoices.update', $invoice), $this->payload(['amount' => 4900]))
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame('cash', $invoice->payment_method);
        $this->assertSame('ref-crud', $invoice->gateway_ref);
        $this->assertSame('4900.00', $invoice->amount);
    }

    public function test_accountant_and_teacher_cannot_create_or_edit(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        foreach (['accountant', 'teacher'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('invoices.create'))->assertForbidden();
            $this->actingAs($user)->post(route('invoices.store'), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('invoices.edit', $invoice))->assertForbidden();
            $this->actingAs($user)->put(route('invoices.update', $invoice), $this->payload())->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $this->get(route('invoices.create'))->assertRedirect(route('login'));
    }
}
