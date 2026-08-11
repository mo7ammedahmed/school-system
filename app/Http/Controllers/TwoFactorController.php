<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TwoFactor\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

/**
 * Self-service TOTP two-factor authentication for admin and accountant
 * accounts (the roles the system design designates).
 *
 * Flow: enable() stores a fresh secret (unconfirmed — never enforces a
 * challenge yet) and hands back the otpauth URI + QR for the authenticator
 * app; confirm() verifies the first code and activates the account, showing
 * the single-use recovery codes once; disable() clears everything after the
 * current password is confirmed.
 */
class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    /**
     * Start setup: generate and store a secret, return the QR + manual key.
     */
    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();

        $this->authorizeEligible($user);

        $secret = $this->twoFactor->generateSecret();
        $otpauthUrl = $this->twoFactor->otpauthUrl($user, $secret);

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
        ])->save();

        return Redirect::back()->with('two_factor_setup', [
            'secret' => $secret,
            'otpauth_url' => $otpauthUrl,
            'qr_svg' => $this->twoFactor->qrDataUrl($otpauthUrl),
        ]);
    }

    /**
     * Verify the first TOTP code and activate two-factor authentication.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();

        $this->authorizeEligible($user);

        if ($user->twoFactorEnabled()) {
            return Redirect::back()->with('success', 'Two-factor authentication is already enabled.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        if (! $this->twoFactor->verify($user, $validated['code'])) {
            return Redirect::back()->withErrors([
                'code' => 'The code is invalid or has expired. Try again.',
            ]);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
        ])->save();

        // Recovery codes are shown exactly once — flashed here, never stored
        // anywhere the profile can re-read them.
        return Redirect::back()
            ->with('two_factor_recovery_codes', $codes)
            ->with('success', 'Two-factor authentication enabled. Save your recovery codes.');
    }

    /**
     * Disable two-factor authentication (requires the current password).
     */
    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();

        $this->authorizeEligible($user);

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return Redirect::back()->with('success', 'Two-factor authentication disabled.');
    }

    /**
     * Replace the recovery codes with a fresh set.
     */
    public function regenerateCodes(Request $request): RedirectResponse
    {
        $user = $request->user();

        $this->authorizeEligible($user);

        if (! $user->twoFactorEnabled()) {
            return Redirect::back()->with('error', 'Two-factor authentication is not enabled.');
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return Redirect::back()
            ->with('two_factor_recovery_codes', $codes)
            ->with('success', 'New recovery codes generated. The previous codes no longer work.');
    }

    /**
     * Two-factor setup is reserved for the admin and accountant roles.
     */
    private function authorizeEligible(User $user): void
    {
        abort_unless($user->eligibleForTwoFactor(), 403, 'Two-factor authentication is available to admin and accountant accounts only.');
    }
}
