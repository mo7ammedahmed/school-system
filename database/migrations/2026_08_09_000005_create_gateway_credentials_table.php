<?php

use App\Models\GatewayCredential;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gateway_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->index();
            $table->string('label')->nullable();
            // The whole payload (secret key, publishable key, profile ID,
            // server key, region, webhook secret) — encrypted at rest by the
            // model's `encrypted:array` cast, one opaque column per set.
            $table->text('credentials');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        $this->backfillFromLegacySettings();
    }

    /**
     * Move the keys admins already saved in site_settings into an encrypted
     * credential set (one active "Default" set per provider), so the Gateway
     * screen can show them and future sets can be toggled against them.
     */
    private function backfillFromLegacySettings(): void
    {
        $rows = DB::table('site_settings')
            ->whereIn('key', [
                'stripe_secret_key', 'stripe_public_key',
                'paytabs_profile_id', 'paytabs_server_key', 'paytabs_region',
                'moyasar_secret_key', 'moyasar_webhook_secret',
            ])
            ->pluck('value', 'key');

        if ($rows->isEmpty()) {
            return;
        }

        // field => [legacy settings key, is the stored value encrypted?]
        // (profile id and region are public and were stored in plaintext.)
        $definitions = [
            'stripe' => [
                'secret_key' => ['stripe_secret_key', true],
                'public_key' => ['stripe_public_key', true],
            ],
            'paytabs' => [
                'profile_id' => ['paytabs_profile_id', false],
                'server_key' => ['paytabs_server_key', true],
                'region' => ['paytabs_region', false],
            ],
            'moyasar' => [
                'secret_key' => ['moyasar_secret_key', true],
                'webhook_secret' => ['moyasar_webhook_secret', true],
            ],
        ];

        foreach ($definitions as $provider => $fields) {
            $payload = [];

            foreach ($fields as $field => [$key, $encrypted]) {
                $raw = $rows[$key] ?? null;

                if ($raw === null || $raw === '') {
                    continue;
                }

                $value = $encrypted ? $this->decrypt($raw) : $raw;

                if ($value !== null && $value !== '') {
                    $payload[$field] = $value;
                }
            }

            if ($payload === [] || GatewayCredential::query()->where('provider', $provider)->exists()) {
                continue;
            }

            GatewayCredential::create([
                'provider' => $provider,
                'label' => 'Default',
                'credentials' => $payload,
                'is_active' => true,
            ]);
        }
    }

    private function decrypt(string $value): ?string
    {
        try {
            $decrypted = Crypt::decryptString($value);

            return $decrypted !== '' ? $decrypted : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gateway_credentials');
    }
};
