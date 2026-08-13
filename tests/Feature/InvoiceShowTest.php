<?php

namespace Tests\Feature;

use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceShowTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function plan(): FeePlan
    {
        return FeePlan::create([
            'name' => 'Annual Tuition',
            'amount' => 4500,
            'is_active' => true,
        ]);
    }

    private function student(string $number = 'S-SHOW-1', ?User $user = null, ?Guardian $guardian = null): Student
    {
        return Student::create([
            'user_id' => $user?->id,
            'parent_id' => $guardian?->id,
            'student_number' => $number,
            'first_name' => 'Show',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
    }

    private function invoice(Student $student, string $number = 'INV-SHOW-0001'): Invoice
    {
        return Invoice::create([
            'invoice_number' => $number,
            'student_id' => $student->id,
            'fee_plan_id' => $this->plan()->id,
            'amount' => 4500,
            'status' => Invoice::STATUS_PENDING,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function test_accountant_can_open_any_invoice_document(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $response = $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.show', $invoice));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Invoices/Show')
            ->where('invoice.invoice_number', 'INV-SHOW-0001')
            ->where('invoice.student.first_name', 'Show')
            ->where('invoice.amount', '4500.00')
            ->where('school.name', Setting::get('school_name'))
            ->where('canManage', false));
    }

    public function test_invoice_document_carries_school_contact_settings(): void
    {
        $this->seedAll();

        Setting::set('school_phone', '+966 55 000 0000');
        Setting::set('school_email', 'office@school.test');
        Setting::set('school_address', '123 Education St, Riyadh');

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Show')
                ->where('school.phone', '+966 55 000 0000')
                ->where('school.email', 'office@school.test')
                ->where('school.address', '123 Education St, Riyadh'));
    }

    public function test_admin_can_open_any_invoice_document(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Show')
                ->where('canManage', true));
    }

    public function test_invoice_document_omits_zatca_block_by_default(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('zatca', null));
    }

    public function test_invoice_document_includes_zatca_qr_when_configured(): void
    {
        $this->seedAll();

        Setting::set('school_name', 'Al Noor School');
        Setting::set('vat_registration_number', '300000000000003');
        Setting::set('vat_rate', '15');

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Show')
                ->where('zatca.registration_number', '300000000000003')
                ->where('zatca.vat_rate', 15)
                ->where('zatca.vat_amount', '586.96')
                ->where('zatca.total_with_vat', '4500.00')
                ->where('zatca.qr_svg', fn ($svg) => is_string($svg) && str_starts_with($svg, '<svg')));
    }

    public function test_student_can_open_their_own_invoice(): void
    {
        $this->seedAll();

        $user = $this->userWithRole('student');
        $invoice = $this->invoice($this->student('S-SHOW-2', $user));

        $this->actingAs($user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Show')
                ->where('invoice.invoice_number', 'INV-SHOW-0001'));
    }

    public function test_student_cannot_open_another_students_invoice(): void
    {
        $this->seedAll();

        $user = $this->userWithRole('student');
        $other = $this->invoice($this->student('S-SHOW-3'));

        $this->actingAs($user)
            ->get(route('invoices.show', $other))
            ->assertForbidden();
    }

    public function test_parent_can_open_their_childrens_invoice(): void
    {
        $this->seedAll();

        $parentUser = $this->userWithRole('parent');
        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
        ]);
        $invoice = $this->invoice($this->student('S-SHOW-4', null, $guardian));

        $this->actingAs($parentUser)
            ->get(route('invoices.show', $invoice))
            ->assertOk();
    }

    public function test_teacher_cannot_open_invoice_documents(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('teacher'))
            ->get(route('invoices.show', $invoice))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->get(route('invoices.show', $invoice))
            ->assertRedirect(route('login'));
    }
}
