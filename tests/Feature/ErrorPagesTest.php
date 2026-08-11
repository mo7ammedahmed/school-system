<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_renders_the_branded_error_page(): void
    {
        $this->seed(SettingSeeder::class);

        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found', false)
            ->assertSee('Al Noor School', false)
            ->assertSee('Back to home', false);
    }

    public function test_403_renders_the_branded_error_page(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('teacher'); // teachers cannot manage users

        $this->actingAs($user)
            ->get('/users')
            ->assertForbidden()
            ->assertSee('Access denied', false)
            ->assertSee('Back to dashboard', false);
    }

    public function test_403_redirects_guests_to_login_instead(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->get('/users')->assertRedirect(route('login'));
    }

    public function test_all_status_pages_render_through_the_branded_layout(): void
    {
        $this->seed(SettingSeeder::class);

        // CSRF is bypassed in unit tests, so a 419 cannot be provoked over
        // HTTP — instead render every status view and pin the shared layout.
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString((string) $code, $html, "errors/{$code} must show its status code");
            $this->assertStringContainsString('Al Noor School', $html, "errors/{$code} must carry the school branding");
            $this->assertStringContainsString('btn-primary', $html, "errors/{$code} must render the action buttons");
        }
    }
}
