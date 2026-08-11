<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use EncryptNationalIds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NationalIdEncryptionTest extends TestCase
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

    public function test_student_national_id_is_encrypted_at_rest(): void
    {
        $student = Student::create([
            'student_number' => 'STU-ENCR-1',
            'first_name' => 'Encrypted',
            'last_name' => 'Student',
            'national_id' => '1098765432',
        ]);

        $raw = DB::table('students')->where('id', $student->id)->value('national_id');

        $this->assertNotSame('1098765432', $raw);
        $this->assertStringNotContainsString('1098765432', (string) $raw);
        $this->assertSame('1098765432', Crypt::decryptString($raw));

        // The model transparently decrypts for display and editing.
        $this->assertSame('1098765432', $student->fresh()->national_id);
    }

    public function test_guardian_national_id_is_encrypted_at_rest(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('guardians.store'), [
                'first_name' => 'Salem',
                'last_name' => 'Al-Otaibi',
                'phone' => '+966500000001',
                'email' => 'salem@example.com',
                'national_id' => '1045123456',
            ])
            ->assertRedirect(route('guardians.index'));

        $guardian = Guardian::where('email', 'salem@example.com')->firstOrFail();

        $raw = DB::table('parents')->where('id', $guardian->id)->value('national_id');

        $this->assertNotSame('1045123456', $raw);
        $this->assertStringNotContainsString('1045123456', (string) $raw);
        $this->assertSame('1045123456', Crypt::decryptString($raw));
        $this->assertSame('1045123456', $guardian->fresh()->national_id);
    }

    public function test_null_national_id_serializes_without_error(): void
    {
        $student = Student::create([
            'student_number' => 'STU-ENCR-2',
            'first_name' => 'No',
            'last_name' => 'NationalId',
        ]);

        // Regression: the built-in "encrypted" cast throws on null during
        // serialization; the null-tolerant cast must not.
        $array = $student->fresh()->toArray();

        $this->assertNull($array['national_id']);
        $this->assertArrayHasKey('national_id', $array);
    }

    public function test_updated_national_id_is_encrypted_and_old_value_cleared(): void
    {
        $admin = $this->admin();

        $guardian = Guardian::create([
            'first_name' => 'Salem',
            'last_name' => 'Al-Otaibi',
            'email' => 'salem@example.com',
            'national_id' => '1045123456',
        ]);

        // Clearing the field stores NULL, not an undecryptable empty string.
        $this->actingAs($admin)
            ->patch(route('guardians.update', $guardian->id), [
                'first_name' => 'Salem',
                'last_name' => 'Al-Otaibi',
                'email' => 'salem@example.com',
                'national_id' => '',
            ])
            ->assertRedirect(route('guardians.index'));

        $this->assertNull($guardian->fresh()->national_id);
        $this->assertNull(DB::table('parents')->where('id', $guardian->id)->value('national_id'));
    }

    public function test_backfill_encrypts_existing_plaintext_rows(): void
    {
        // Simulate a pre-encryption database: plaintext IDs already stored.
        $studentId = DB::table('students')->insertGetId([
            'student_number' => 'STU-LEGACY-1',
            'first_name' => 'Legacy',
            'last_name' => 'Student',
            'national_id' => '1098765432',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $guardianId = DB::table('parents')->insertGetId([
            'first_name' => 'Legacy',
            'last_name' => 'Parent',
            'email' => 'legacy@example.com',
            'national_id' => '1045123456',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // A blank national_id should be normalized to NULL, not encrypted.
        DB::table('students')->insert([
            'student_number' => 'STU-LEGACY-2',
            'first_name' => 'Blank',
            'last_name' => 'Id',
            'national_id' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        (new EncryptNationalIds)->up();

        $studentRaw = DB::table('students')->where('id', $studentId)->value('national_id');
        $guardianRaw = DB::table('parents')->where('id', $guardianId)->value('national_id');

        $this->assertSame('1098765432', Crypt::decryptString($studentRaw));
        $this->assertSame('1045123456', Crypt::decryptString($guardianRaw));

        // The blank row became NULL and the models read everything back.
        $this->assertNull(DB::table('students')->where('student_number', 'STU-LEGACY-2')->value('national_id'));
        $this->assertSame('1098765432', Student::find($studentId)->national_id);
        $this->assertSame('1045123456', Guardian::find($guardianId)->national_id);
    }
}
