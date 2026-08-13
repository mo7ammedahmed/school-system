<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Student;
use App\Services\Zatca\ZatcaQrCode;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZatcaQrCodeTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }

    private function invoice(float $amount = 4500): Invoice
    {
        $student = Student::create([
            'student_number' => 'S-ZATCA-1',
            'first_name' => 'Zatca',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        return Invoice::create([
            'invoice_number' => 'INV-ZATCA-0001',
            'student_id' => $student->id,
            'amount' => $amount,
            'status' => Invoice::STATUS_PENDING,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    /**
     * Decode a ZATCA base64 TLV payload into tag => value pairs.
     *
     * @return array<int, string>
     */
    private function decodeTlv(string $base64): array
    {
        $tlv = base64_decode($base64, true);
        $this->assertNotFalse($tlv, 'Payload must be valid base64');

        $fields = [];
        $offset = 0;
        while ($offset < strlen($tlv)) {
            $tag = ord($tlv[$offset]);
            $length = ord($tlv[$offset + 1]);
            $fields[$tag] = substr($tlv, $offset + 2, $length);
            $offset += 2 + $length;
        }

        return $fields;
    }

    public function test_payload_encodes_the_five_zatca_tlv_fields_in_order(): void
    {
        $this->seedAll();

        $payload = ZatcaQrCode::payload(
            $this->invoice(),
            'Al Noor School',
            '300000000000003',
            15.0,
        );

        $fields = $this->decodeTlv($payload);

        $this->assertSame([1, 2, 3, 4, 5], array_keys($fields));
        $this->assertSame('Al Noor School', $fields[1]);
        $this->assertSame('300000000000003', $fields[2]);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $fields[3]);
        $this->assertSame('4500.00', $fields[4]);
        $this->assertSame('586.96', $fields[5]);
    }

    public function test_vat_amount_is_derived_from_the_vat_inclusive_total(): void
    {
        $this->assertSame(586.96, ZatcaQrCode::vatAmount(4500.0, 15.0));
        $this->assertSame(15.0, ZatcaQrCode::vatAmount(115.0, 15.0));
        $this->assertSame(4.76, ZatcaQrCode::vatAmount(100.0, 5.0));
        $this->assertSame(0.0, ZatcaQrCode::vatAmount(4500.0, 0.0));
    }

    public function test_arabic_seller_name_survives_the_tlv_round_trip(): void
    {
        $this->seedAll();

        $payload = ZatcaQrCode::payload($this->invoice(), 'مدرسة النور', '300000000000003', 15.0);

        $this->assertSame('مدرسة النور', $this->decodeTlv($payload)[1]);
    }

    public function test_for_invoice_returns_null_without_a_registration_number(): void
    {
        $this->seedAll();

        $invoice = $this->invoice();

        $this->assertNull(ZatcaQrCode::forInvoice($invoice));
        $this->assertNull(ZatcaQrCode::viewData($invoice));
        $this->assertNull(ZatcaQrCode::pdfData($invoice));
    }

    public function test_for_invoice_reads_settings_and_computes_the_facts(): void
    {
        $this->seedAll();

        Setting::set('school_name', 'Al Noor School');
        Setting::set('vat_registration_number', '300000000000003');
        Setting::set('vat_rate', '15');

        $invoice = $this->invoice();
        $data = ZatcaQrCode::forInvoice($invoice);

        $this->assertNotNull($data);
        $this->assertSame('Al Noor School', $data['seller']);
        $this->assertSame('300000000000003', $data['registration_number']);
        $this->assertSame(15.0, $data['vat_rate']);
        $this->assertSame('586.96', $data['vat_amount']);
        $this->assertSame('4500.00', $data['total_with_vat']);
        $this->assertSame(
            ZatcaQrCode::payload($invoice, 'Al Noor School', '300000000000003', 15.0),
            $data['payload'],
        );
    }

    public function test_svg_and_png_rendering_share_the_same_payload(): void
    {
        $this->seedAll();

        $payload = ZatcaQrCode::payload($this->invoice(), 'Al Noor School', '300000000000003', 15.0);

        $svg = ZatcaQrCode::svg($payload);
        $this->assertStringStartsWith('<svg', trim($svg));
        $this->assertStringContainsString('xmlns', $svg);

        $png = ZatcaQrCode::pngDataUri($payload);
        $this->assertStringStartsWith('data:image/png;base64,', $png);
        $decoded = base64_decode(substr($png, strlen('data:image/png;base64,')), true);
        $this->assertStringStartsWith("\x89PNG", $decoded);
    }

    public function test_vat_rate_defaults_and_clamps(): void
    {
        $this->seedAll();

        // Not stored → the 15% default applies.
        $this->assertSame(15.0, ZatcaQrCode::vatRate());

        Setting::set('vat_rate', '0');
        $this->assertSame(0.0, ZatcaQrCode::vatRate());

        Setting::set('vat_rate', '120');
        $this->assertSame(100.0, ZatcaQrCode::vatRate());
    }
}
