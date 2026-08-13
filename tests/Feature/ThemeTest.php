<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_setting_get_set_and_theme_merge(): void
    {
        Setting::set('school_name', 'Test Academy');

        $this->assertSame('Test Academy', Setting::get('school_name'));
        $this->assertSame('fallback', Setting::get('missing_key', 'fallback'));

        // theme() merges stored values over defaults.
        $theme = Setting::theme();

        $this->assertSame('Test Academy', $theme['school_name']);
        $this->assertArrayHasKey('primary_color', $theme);
    }

    public function test_theme_manager_accessible_by_admin_only(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('theme.edit'))->assertOk();

        // Teacher must be forbidden.
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)->get(route('theme.edit'))->assertForbidden();
    }

    public function test_admin_can_update_theme_colors(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), [
                'school_name' => 'Green Valley School',
                'primary_color' => '#123456',
                'secondary_color' => '#abcdef',
                'accent_color' => '#fedcba',
            ])
            ->assertRedirect(route('theme.edit'));

        $this->assertSame('Green Valley School', Setting::get('school_name'));
        $this->assertSame('#123456', Setting::get('primary_color'));
    }

    public function test_admin_can_update_school_contact_details(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + [
                'school_phone' => '+966 55 123 4567',
                'school_email' => 'office@school.test',
                'school_address' => '123 Education St, Riyadh',
            ])
            ->assertRedirect(route('theme.edit'));

        $this->assertSame('+966 55 123 4567', Setting::get('school_phone'));
        $this->assertSame('office@school.test', Setting::get('school_email'));
        $this->assertSame('123 Education St, Riyadh', Setting::get('school_address'));
    }

    public function test_blank_contact_fields_clear_previously_stored_values(): void
    {
        Setting::set('school_phone', '+966 55 123 4567');
        Setting::set('school_email', 'office@school.test');
        Setting::set('school_address', '123 Education St, Riyadh');

        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + [
                'school_phone' => '',
                'school_email' => '',
                'school_address' => '',
            ])
            ->assertRedirect(route('theme.edit'));

        $this->assertSame('', Setting::get('school_phone'));
        $this->assertSame('', Setting::get('school_email'));
        $this->assertSame('', Setting::get('school_address'));
    }

    public function test_admin_can_save_zatca_e_invoicing_settings(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + [
                'vat_registration_number' => '300000000000003',
                'vat_rate' => '15',
            ])
            ->assertRedirect(route('theme.edit'));

        $this->assertSame('300000000000003', Setting::get('vat_registration_number'));
        $this->assertSame('15', Setting::get('vat_rate'));
    }

    public function test_empty_vat_rate_keeps_the_previous_value(): void
    {
        Setting::set('vat_rate', '0');

        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + ['vat_rate' => ''])
            ->assertRedirect(route('theme.edit'));

        // An untouched rate must not silently flip from 0 back to the default.
        $this->assertSame('0', Setting::get('vat_rate'));
    }

    public function test_theme_update_rejects_out_of_range_vat_rate(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + ['vat_rate' => '150'])
            ->assertSessionHasErrors('vat_rate');
    }

    public function test_theme_update_rejects_invalid_school_email(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + ['school_email' => 'not-an-email'])
            ->assertSessionHasErrors('school_email');
    }

    public function test_theme_update_rejects_invalid_color(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), [
                'school_name' => 'X',
                'primary_color' => 'not-a-color',
                'secondary_color' => '#abcdef',
                'accent_color' => '#fedcba',
            ])
            ->assertSessionHasErrors('primary_color');
    }

    public function test_root_view_injects_theme_css_variables(): void
    {
        $this->admin();

        $this->get('/')
            ->assertOk()
            ->assertSee('--color-primary: #3b82f6', false)
            ->assertSee("--font-primary: 'Manrope'", false);
    }

    public function test_replacing_upload_deletes_the_previous_file(): void
    {
        $this->admin();

        Storage::fake('public');

        $first = UploadedFile::fake()->image('logo1.png', 64, 64);
        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + ['logo' => $first])
            ->assertRedirect(route('theme.edit'));

        $firstPath = Setting::get('logo_path');

        Storage::disk('public')->assertExists($firstPath);

        $second = UploadedFile::fake()->image('logo2.png', 64, 64);
        $this->actingAs($this->admin())
            ->put(route('theme.update'), $this->basePayload() + ['logo' => $second])
            ->assertRedirect(route('theme.edit'));

        $this->assertNotSame($firstPath, Setting::get('logo_path'));

        // Old file freed, new one present.
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists(Setting::get('logo_path'));
    }

    /**
     * Minimal valid payload for theme updates.
     *
     * @return array<string, string>
     */
    private function basePayload(): array
    {
        return [
            'school_name' => 'Green Valley School',
            'primary_color' => '#123456',
            'secondary_color' => '#abcdef',
            'accent_color' => '#fedcba',
        ];
    }
}
