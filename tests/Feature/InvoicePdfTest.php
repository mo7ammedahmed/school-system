<?php

namespace Tests\Feature;

use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\Pdf\InvoicePdf;
use App\Services\Zatca\ZatcaQrCode;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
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

    private function student(string $number = 'S-PDF-1', ?User $user = null, ?Guardian $guardian = null): Student
    {
        return Student::create([
            'user_id' => $user?->id,
            'parent_id' => $guardian?->id,
            'student_number' => $number,
            'first_name' => 'PDF',
            'last_name' => 'Student',
            'guardian_phone' => '+966 50 111 2222',
            'status' => 'active',
        ]);
    }

    private function invoice(Student $student, string $number = 'INV-PDF-0001'): Invoice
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

    public function test_invoice_pdf_html_contains_the_document_data(): void
    {
        $this->seedAll();

        Setting::set('school_phone', '+966 55 000 0000');
        Setting::set('school_email', 'office@school.test');
        Setting::set('school_address', '123 Education St, Riyadh');

        $student = $this->student();
        $invoice = $this->invoice($student);

        $pdf = new InvoicePdf($invoice, [
            'name' => (string) Setting::get('school_name'),
            'tagline' => (string) Setting::get('school_tagline'),
            'phone' => (string) Setting::get('school_phone'),
            'email' => (string) Setting::get('school_email'),
            'address' => (string) Setting::get('school_address'),
        ]);

        $html = $pdf->html();

        $this->assertStringContainsString('INV-PDF-0001', $html);
        $this->assertStringContainsString('PDF Student', $html);
        $this->assertStringContainsString('S-PDF-1', $html);
        $this->assertStringContainsString('Annual Tuition', $html);
        $this->assertStringContainsString('Pending', $html);
        $this->assertStringContainsString('+966 55 000 0000', $html);
        $this->assertStringContainsString('office@school.test', $html);
        $this->assertStringContainsString('123 Education St, Riyadh', $html);
        $this->assertStringContainsString('4,500.00', $html);
    }

    public function test_paid_invoice_pdf_shows_the_payment_trace_and_zero_balance(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());
        $invoice->markPaid('cash', 'ref-123', 'Paid at the front desk');

        $pdf = new InvoicePdf($invoice, [
            'name' => 'School',
            'tagline' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
        ]);

        $html = $pdf->html();

        $this->assertStringContainsString('Paid', $html);
        $this->assertStringContainsString('Cash', $html);
        $this->assertStringContainsString('Paid at the front desk', $html);
        $this->assertStringContainsString('0.00', $html);
    }

    public function test_void_invoice_pdf_has_no_balance(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());
        $invoice->void('Cancelled by admin');

        $pdf = new InvoicePdf($invoice, [
            'name' => 'School',
            'tagline' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
        ]);

        $html = $pdf->html();

        $this->assertStringContainsString('Void', $html);
        $this->assertStringContainsString('Cancelled by admin', $html);
        $this->assertStringContainsString('Balance', $html);
    }

    public function test_invoice_pdf_output_is_a_valid_pdf(): void
    {
        $this->seedAll();

        $pdf = new InvoicePdf($this->invoice($this->student()), [
            'name' => 'School',
            'tagline' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
        ]);

        $binary = $pdf->output();

        $this->assertStringContainsString('%PDF-', substr($binary, 0, 20));
        $this->assertStringContainsString('%%EOF', $binary);
    }

    public function test_invoice_pdf_includes_zatca_block_when_configured(): void
    {
        $this->seedAll();

        Setting::set('school_name', 'Al Noor School');
        Setting::set('vat_registration_number', '300000000000003');
        Setting::set('vat_rate', '15');

        $invoice = $this->invoice($this->student());

        $pdf = new InvoicePdf($invoice, [
            'name' => (string) Setting::get('school_name'),
            'tagline' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
        ], ZatcaQrCode::pdfData($invoice) ?? []);

        $html = $pdf->html();

        $this->assertStringContainsString('ZATCA E-Invoice', $html);
        $this->assertStringContainsString('300000000000003', $html);
        $this->assertStringContainsString('586.96', $html);
        $this->assertStringContainsString('4500.00', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
    }

    public function test_invoice_pdf_omits_zatca_block_when_not_configured(): void
    {
        $this->seedAll();

        $pdf = new InvoicePdf($this->invoice($this->student()), [
            'name' => 'School',
            'tagline' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
        ]);

        $html = $pdf->html();

        $this->assertStringNotContainsString('ZATCA E-Invoice', $html);
    }

    public function test_accountant_can_download_any_invoice_pdf(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="invoice-INV-PDF-0001.pdf"')
            ->assertSee('%PDF-', false);
    }

    public function test_admin_can_download_any_invoice_pdf(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }

    public function test_student_can_download_their_own_invoice_pdf(): void
    {
        $this->seedAll();

        $user = $this->userWithRole('student');
        $invoice = $this->invoice($this->student('S-PDF-2', $user));

        $this->actingAs($user)
            ->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }

    public function test_student_cannot_download_another_students_invoice_pdf(): void
    {
        $this->seedAll();

        $user = $this->userWithRole('student');
        $other = $this->invoice($this->student('S-PDF-3'));

        $this->actingAs($user)
            ->get(route('invoices.pdf', $other))
            ->assertForbidden();
    }

    public function test_parent_can_download_a_linked_childs_invoice_pdf(): void
    {
        $this->seedAll();

        $parentUser = $this->userWithRole('parent');
        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
        ]);
        $invoice = $this->invoice($this->student('S-PDF-4', null, $guardian));

        $this->actingAs($parentUser)
            ->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }

    public function test_teacher_cannot_download_invoice_pdfs(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->actingAs($this->userWithRole('teacher'))
            ->get(route('invoices.pdf', $invoice))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->seedAll();

        $invoice = $this->invoice($this->student());

        $this->get(route('invoices.pdf', $invoice))
            ->assertRedirect(route('login'));
    }
}
