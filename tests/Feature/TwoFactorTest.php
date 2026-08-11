<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['email' => "{$role}@school.test"]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * A valid TOTP code for the user's current secret (same library the app
     * verifies with, so codes cross the whole window).
     */
    private function validCode(User $user): string
    {
        return (new Google2FA)->getCurrentOtp($user->two_factor_secret);
    }

    /**
     * Enable + confirm two-factor for a user and return the stored codes.
     *
     * @return list<string>
     */
    private function enableTwoFactor(User $user): array
    {
        $this->actingAs($user)
            ->post(route('profile.two-factor.enable'))
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('profile.two-factor.confirm'), ['code' => $this->validCode($user->fresh())])
            ->assertRedirect()
            ->assertSessionHas('two_factor_recovery_codes');

        return $user->fresh()->two_factor_recovery_codes;
    }

    public function test_admin_can_enable_and_confirm_two_factor(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        // 1. Enable → secret stored (encrypted at rest), not yet enforced.
        $this->actingAs($admin)
            ->post(route('profile.two-factor.enable'))
            ->assertRedirect();

        $this->assertNotNull($admin->fresh()->two_factor_secret);
        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
        $this->assertFalse($admin->fresh()->twoFactorEnabled());

        // The raw column must not contain the plaintext secret.
        $raw = DB::table('users')->where('id', $admin->id)->value('two_factor_secret');
        $this->assertNotSame($admin->fresh()->two_factor_secret, $raw);

        // The setup flash carries the QR and manual secret for display.
        $setup = session('two_factor_setup');
        $this->assertIsArray($setup);
        $this->assertStringStartsWith('otpauth://totp/', $setup['otpauth_url']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup['qr_svg']);

        // 2. Confirm with the current code → activated with 10 recovery codes.
        $this->actingAs($admin)
            ->post(route('profile.two-factor.confirm'), ['code' => $this->validCode($admin->fresh())])
            ->assertRedirect()
            ->assertSessionHas('two_factor_recovery_codes');

        $admin->refresh();
        $this->assertTrue($admin->twoFactorEnabled());
        $this->assertNotNull($admin->two_factor_confirmed_at);
        $this->assertCount(10, $admin->two_factor_recovery_codes);
    }

    public function test_confirm_with_wrong_code_fails(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('profile.two-factor.enable'));

        $this->actingAs($admin)
            ->post(route('profile.two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($admin->fresh()->twoFactorEnabled());
    }

    public function test_only_admin_and_accountant_can_enable(): void
    {
        $this->seedAll();

        foreach (['admin', 'accountant'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->post(route('profile.two-factor.enable'))
                ->assertRedirect();
        }

        foreach (['teacher', 'student', 'parent'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->post(route('profile.two-factor.enable'))
                ->assertForbidden();
        }
    }

    public function test_login_sends_two_factor_user_to_challenge(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $this->enableTwoFactor($admin);

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => 'admin@school.test',
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        // Password alone must not authenticate the account.
        $this->assertGuest();
        $this->assertTrue(session()->has('login.two_factor_user_id'));
    }

    public function test_challenge_with_valid_code_logs_in(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $this->enableTwoFactor($admin);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'admin@school.test',
            'password' => 'password',
        ]);

        $this->post(route('two-factor.challenge'), [
            'code' => $this->validCode($admin->fresh()),
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin->fresh());
        $this->assertFalse(session()->has('login.two_factor_user_id'));
    }

    public function test_challenge_with_invalid_code_fails(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $this->enableTwoFactor($admin);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'admin@school.test',
            'password' => 'password',
        ]);

        $this->post(route('two-factor.challenge'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_recovery_code_logs_in_and_is_consumed(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $codes = $this->enableTwoFactor($admin);

        $code = $codes[0];

        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'admin@school.test',
            'password' => 'password',
        ]);

        $this->post(route('two-factor.challenge'), [
            'code' => $code,
            'recovery' => true,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin->fresh());

        // The code is single-use: consumed and gone from the list.
        $remaining = $admin->fresh()->two_factor_recovery_codes;
        $this->assertCount(9, $remaining);
        $this->assertNotContains($code, $remaining);
    }

    public function test_reused_recovery_code_is_rejected(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $code = $this->enableTwoFactor($admin)[0];

        // First use succeeds.
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'admin@school.test', 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $code, 'recovery' => true]);

        // Second use of the same code fails.
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'admin@school.test', 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $code, 'recovery' => true])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_disable_requires_current_password_and_clears(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $this->enableTwoFactor($admin);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'admin@school.test', 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $this->validCode($admin->fresh())]);

        // Wrong password is rejected.
        $this->actingAs($admin)
            ->delete(route('profile.two-factor.disable'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($admin->fresh()->twoFactorEnabled());

        // Correct password disables and wipes everything.
        $this->actingAs($admin)
            ->delete(route('profile.two-factor.disable'), ['password' => 'password'])
            ->assertRedirect();

        $admin->refresh();
        $this->assertFalse($admin->twoFactorEnabled());
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_recovery_codes);
        $this->assertNull($admin->two_factor_confirmed_at);
    }

    public function test_account_without_two_factor_logs_in_normally(): void
    {
        $this->seedAll();
        $teacher = $this->userWithRole('teacher');

        $this->post(route('login'), [
            'email' => 'teacher@school.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($teacher);
    }
}
