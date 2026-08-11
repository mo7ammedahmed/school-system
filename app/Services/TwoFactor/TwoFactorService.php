<?php

namespace App\Services\TwoFactor;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP two-factor authentication helpers.
 *
 * Wraps the pragmarx/google2fa TOTP implementation (RFC 6238, HMAC-SHA1,
 * 30-second periods) for secret generation and code verification, builds the
 * otpauth:// URI and renders the setup QR code server-side as an SVG data
 * URI (bacon/bacon-qr-code) — no frontend QR dependency, nothing to leak.
 *
 * The User model stores the secret and recovery codes encrypted (encrypted
 * casts) and hides both from serialization.
 */
class TwoFactorService
{
    public function __construct(private readonly Google2FA $google2fa) {}

    /**
     * Generate a fresh base32 TOTP secret.
     */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * The otpauth:// URI an authenticator app scans.
     */
    public function otpauthUrl(User $user, string $secret): string
    {
        $issuer = (string) (config('app.name'));
        $label = rawurlencode($issuer).':'.rawurlencode($user->email);

        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ]);

        return "otpauth://totp/{$label}?{$query}";
    }

    /**
     * Render the setup QR code as an SVG data URI for <img> display.
     */
    public function qrDataUrl(string $otpauthUrl): string
    {
        $renderer = new ImageRenderer(new RendererStyle(220), new SvgImageBackEnd);
        $writer = new Writer($renderer);

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($otpauthUrl));
    }

    /**
     * Verify a TOTP code against the user's secret (±1 period tolerance).
     */
    public function verify(User $user, string $code): bool
    {
        $secret = $user->two_factor_secret;

        if (! $secret) {
            return false;
        }

        return $this->google2fa->verifyKey($secret, trim($code), 1);
    }

    /**
     * Generate a fresh set of single-use recovery codes (10 × XXXXX-XXXXX).
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(): array
    {
        $codes = [];

        for ($i = 0; $i < 10; $i++) {
            $codes[] = strtoupper(Str::random(5)).'-'.strtoupper(Str::random(5));
        }

        return $codes;
    }

    /**
     * Validate a recovery code without consuming it.
     */
    public function recoveryCodeValid(User $user, string $code): bool
    {
        return in_array(strtoupper(trim($code)), $user->two_factor_recovery_codes ?? [], true);
    }

    /**
     * Consume a single-use recovery code. Returns false when the code is
     * unknown or already used.
     */
    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        $index = array_search(strtoupper(trim($code)), $codes, true);

        if ($index === false) {
            return false;
        }

        unset($codes[$index]);

        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }
}
