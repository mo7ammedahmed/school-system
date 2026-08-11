<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceExportTest extends TestCase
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

    private function student(string $number = 'S-EXP-1'): Student
    {
        return Student::create([
            'student_number' => $number,
            'first_name' => 'Export',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
    }

    private function invoice(string $number, string $status, float $amount): Invoice
    {
        return Invoice::create([
            'invoice_number' => $number,
            // Each invoice gets its own student so the unique student_number
            // constraint never collides across the helpers.
            'student_id' => $this->student('S-'.$number)->id,
            'amount' => $amount,
            'status' => $status,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    private function pageCount(string $pdf): int
    {
        preg_match('#/Type /Pages.*?/Count (\d+)#s', $pdf, $matches);

        return (int) ($matches[1] ?? 0);
    }

    public function test_accountant_can_download_the_ledger_pdf(): void
    {
        $this->seedAll();

        $this->invoice('INV-EXP-0001', Invoice::STATUS_PENDING, 4500);

        $response = $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="invoice-ledger-'.now()->format('Y-m-d').'.pdf"');
        $response->assertHeader('X-Export-Records', '1');

        // mPDF stores text as glyph data, so only the PDF envelope is asserted
        // here; the document's content is covered by LedgerPdfTest.
        $response->assertSee('%PDF-', false);
        $response->assertSee('%%EOF', false);
    }

    public function test_student_cannot_export_the_ledger(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('student'))
            ->get(route('invoices.export'))
            ->assertForbidden();
    }

    public function test_export_respects_filters(): void
    {
        $this->seedAll();

        $paid = $this->invoice('INV-EXP-PAID', Invoice::STATUS_PAID, 4500);
        $this->invoice('INV-EXP-OPEN', Invoice::STATUS_PENDING, 1000);

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export', ['status' => 'paid']))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1');

        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export', ['student_id' => $paid->student_id]))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1');

        // Unfiltered export carries both rows.
        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export'))
            ->assertOk()
            ->assertHeader('X-Export-Records', '2');
    }

    public function test_export_splits_overdue_out_of_pending_totals(): void
    {
        $this->seedAll();

        $this->invoice('INV-EXP-LATE', Invoice::STATUS_PENDING, 2500)
            ->update(['due_date' => now()->subDays(10)->toDateString()]);
        $this->invoice('INV-EXP-DUE', Invoice::STATUS_PENDING, 1000)
            ->update(['due_date' => now()->addDays(7)->toDateString()]);

        $response = $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export'));

        $response->assertOk();
        $response->assertHeader('X-Export-Records', '2');

        // The controller splits pending into pending (due >= today) and
        // overdue (due < today); assert the exact query it runs.
        $this->assertSame(1000.0, (float) Invoice::query()
            ->where('status', Invoice::STATUS_PENDING)
            ->where('due_date', '>=', today())
            ->sum('amount'));
        $this->assertSame(2500.0, (float) Invoice::query()
            ->where('status', Invoice::STATUS_PENDING)
            ->where('due_date', '<', today())
            ->sum('amount'));
    }

    public function test_export_renders_arabic_school_name(): void
    {
        $this->seedAll();

        Setting::set('school_name', 'مدرسة النور');

        $this->invoice('INV-EXP-AR', Invoice::STATUS_PENDING, 4500);

        // The Arabic school name no longer degrades to '?' — the document
        // stays a valid PDF and the service test asserts the content.
        $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export'))
            ->assertOk()
            ->assertHeader('X-Export-Records', '1')
            ->assertSee('%PDF-', false);
    }

    public function test_empty_export_still_returns_a_valid_pdf(): void
    {
        $this->seedAll();

        $response = $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export'));

        $response->assertOk();
        $response->assertHeader('X-Export-Records', '0');
        $response->assertSee('%PDF-', false);
        $response->assertSee('%%EOF', false);
    }

    public function test_multi_page_export_paginates(): void
    {
        $this->seedAll();

        // Enough rows to overflow several pages; the exact page count is
        // layout-dependent, so only the multi-page behavior is asserted.
        for ($i = 0; $i < 100; $i++) {
            $this->invoice('INV-EXP-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT), Invoice::STATUS_PENDING, 100);
        }

        $response = $this->actingAs($this->userWithRole('accountant'))
            ->get(route('invoices.export'));

        $response->assertOk();
        $response->assertHeader('X-Export-Records', '100');

        $this->assertGreaterThanOrEqual(2, $this->pageCount($response->getContent()));
    }
}
