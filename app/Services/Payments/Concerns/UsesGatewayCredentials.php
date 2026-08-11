<?php

namespace App\Services\Payments\Concerns;

use App\Models\GatewayCredential;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Resolves a provider's credentials from the active saved credential set
 * (gateway_credentials — the whole payload encrypted at rest), falling back to
 * the legacy per-key site_settings rows so existing installs and tests keep
 * working until sets are saved.
 */
trait UsesGatewayCredentials
{
    /**
     * The active saved credential set for this provider, if any.
     */
    protected function activeCredential(): ?GatewayCredential
    {
        return GatewayCredential::query()
            ->where('provider', $this->provider())
            ->where('is_active', true)
            ->first();
    }

    /**
     * Read one credential field: the active saved set first, then the legacy
     * settings key. Returns null when nothing decryptable is stored.
     *
     * @param  bool  $legacyPlaintext  legacy site_settings value is stored in
     *                                 plaintext (PayTabs profile id / region)
     *                                 rather than encrypted
     */
    protected function credentialField(string $field, ?string $legacyKey, bool $legacyPlaintext = false): ?string
    {
        $credential = $this->activeCredential();

        if ($credential !== null) {
            try {
                $payload = $credential->credentials;

                $value = $payload[$field] ?? null;

                if ($value !== null && $value !== '') {
                    return (string) $value;
                }
            } catch (\Throwable $e) {
                // Stored but unreadable (e.g. saved under a different app
                // key) — fall through to the legacy key so nothing breaks.
                Log::warning('Could not decrypt gateway credential set', [
                    'provider' => $this->provider(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($legacyKey !== null) {
            $stored = Setting::get($legacyKey);

            if ($stored !== null && $stored !== '') {
                $value = $legacyPlaintext ? (string) $stored : $this->decryptLegacy($legacyKey, (string) $stored);

                if ($value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Whether anything is stored for this provider — a saved credential set
     * or a legacy settings row — even if it no longer decrypts. Distinguishes
     * "not configured" from "stored but unreadable" in the self-check.
     */
    protected function hasStoredCredentials(): bool
    {
        if (GatewayCredential::query()->where('provider', $this->provider())->exists()) {
            return true;
        }

        return match ($this->provider()) {
            'stripe' => Setting::get('stripe_secret_key') !== null,
            'paytabs' => Setting::get('paytabs_profile_id') !== null || Setting::get('paytabs_server_key') !== null,
            'moyasar' => Setting::get('moyasar_secret_key') !== null,
            default => false,
        };
    }

    private function decryptLegacy(string $key, string $ciphertext): ?string
    {
        try {
            $value = Crypt::decryptString($ciphertext);

            return $value !== '' ? $value : null;
        } catch (\Throwable $e) {
            Log::warning("Could not decrypt {$key}", ['error' => $e->getMessage()]);

            return null;
        }
    }
}
