<?php

namespace App\Http\Controllers;

use App\Models\GatewayCredential;
use App\Models\Setting;
use App\Models\WebhookDelivery;
use App\Services\Payments\MoyasarGateway;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PayTabsGateway;
use App\Services\Payments\StripeGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class GatewayController extends Controller
{
    /**
     * Show the payment gateway settings screen.
     */
    public function edit(): Response
    {
        return Inertia::render('Gateway/Edit', [
            'provider' => Setting::get('gateway_provider', 'manual'),
            // Keys are stored encrypted; only expose whether one is usable.
            // Deliberately the same decrypt-aware isConfigured() the gateways
            // use, so the banner and the self-check can never disagree (a
            // stored key that no longer decrypts — e.g. a different app key —
            // must not read as "configured").
            'stripeConfigured' => app(StripeGateway::class)->isConfigured(),
            'paytabsConfigured' => app(PayTabsGateway::class)->isConfigured(),
            'moyasarConfigured' => app(MoyasarGateway::class)->isConfigured(),
            'moyasarWebhookConfigured' => app(MoyasarGateway::class)->hasWebhookSecret(),
            'paytabsRegion' => app(PayTabsGateway::class)->region(),
            // Saved credential sets — field names only (never values) plus
            // whether the stored payload still decrypts.
            'credentials' => GatewayCredential::query()
                ->orderBy('provider')
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->get()
                ->map(fn (GatewayCredential $credential) => [
                    'id' => $credential->id,
                    'provider' => $credential->provider,
                    'label' => (string) $credential->label,
                    'is_active' => $credential->is_active,
                    ...$this->credentialSummary($credential),
                ])
                ->values(),
            // Recent webhook hits (PayTabs + Moyasar) — troubleshooting,
            // newest first.
            'webhookDeliveries' => WebhookDelivery::query()
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'provider', 'tran_ref', 'cart_id', 'invoice_number', 'status', 'ip_address', 'created_at']),
        ]);
    }

    /**
     * Persist gateway settings. API keys are encrypted at rest — never
     * written to .env.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gateway_provider' => ['required', 'in:stripe,paytabs,moyasar,manual'],
            'stripe_secret_key' => ['nullable', 'string', 'max:255'],
            'stripe_public_key' => ['nullable', 'string', 'max:255'],
            'paytabs_profile_id' => ['nullable', 'string', 'max:20'],
            'paytabs_server_key' => ['nullable', 'string', 'max:255'],
            'paytabs_region' => ['nullable', 'in:sa,uae,egypt,oman,jordan,kuwait,iraq,morocco,qatar,global'],
            'moyasar_secret_key' => ['nullable', 'string', 'max:255'],
            'moyasar_webhook_secret' => ['nullable', 'string', 'max:255'],
        ]);

        Setting::set('gateway_provider', $validated['gateway_provider']);

        foreach (['stripe_secret_key', 'stripe_public_key'] as $key) {
            $value = $validated[$key] ?? null;

            if ($value === null || $value === '') {
                continue; // blank = leave the stored key untouched
            }

            Setting::set($key, Crypt::encryptString($value));
        }

        // The profile id is public (not a secret) so it is stored in
        // plaintext; the server key is encrypted like the Stripe keys.
        if (! empty($validated['paytabs_profile_id'])) {
            Setting::set('paytabs_profile_id', $validated['paytabs_profile_id']);
        }

        if (! empty($validated['paytabs_server_key'])) {
            Setting::set('paytabs_server_key', Crypt::encryptString($validated['paytabs_server_key']));
        }

        // The region is public (which host to talk to), not a secret.
        if (! empty($validated['paytabs_region'])) {
            Setting::set('paytabs_region', $validated['paytabs_region']);
        }

        if (! empty($validated['moyasar_secret_key'])) {
            Setting::set('moyasar_secret_key', Crypt::encryptString($validated['moyasar_secret_key']));
        }

        // The webhook shared secret is a second credential (dashboard →
        // Settings → Webhooks), encrypted like the API key.
        if (! empty($validated['moyasar_webhook_secret'])) {
            Setting::set('moyasar_webhook_secret', Crypt::encryptString($validated['moyasar_webhook_secret']));
        }

        return Redirect::route('gateway.edit')->with('success', 'Gateway settings updated.');
    }

    /**
     * A safe summary of a saved credential set for the screen: which fields
     * it holds (names only — never the values), and whether it still
     * decrypts.
     *
     * @return array{readable: bool, fields: string[]}
     */
    private function credentialSummary(GatewayCredential $credential): array
    {
        try {
            $fields = array_keys($credential->credentials ?? []);
        } catch (\Throwable) {
            return ['readable' => false, 'fields' => []];
        }

        return ['readable' => true, 'fields' => $fields];
    }

    /**
     * Save another credential set for a provider — the whole payload is
     * encrypted at rest via the model cast. The first set for a provider
     * becomes active automatically; later sets are saved inactive and toggled
     * active from the screen.
     */
    public function storeCredential(Request $request): RedirectResponse
    {
        $provider = (string) $request->input('provider');

        $rules = [
            'provider' => ['required', 'in:stripe,paytabs,moyasar'],
            'label' => ['nullable', 'string', 'max:80'],
            'make_active' => ['nullable', 'boolean'],
        ];

        $rules += match ($provider) {
            'stripe' => [
                'secret_key' => ['nullable', 'string', 'max:255'],
                'public_key' => ['nullable', 'string', 'max:255'],
            ],
            'paytabs' => [
                'profile_id' => ['nullable', 'string', 'max:20'],
                'server_key' => ['nullable', 'string', 'max:255'],
                'region' => ['nullable', 'in:sa,uae,egypt,oman,jordan,kuwait,iraq,morocco,qatar,global'],
            ],
            'moyasar' => [
                'secret_key' => ['nullable', 'string', 'max:255'],
                'webhook_secret' => ['nullable', 'string', 'max:255'],
            ],
            default => abort(422, 'Unsupported provider.'),
        };

        $validated = $request->validate($rules);

        $fields = match ($provider) {
            'stripe' => ['secret_key', 'public_key'],
            'paytabs' => ['profile_id', 'server_key', 'region'],
            'moyasar' => ['secret_key', 'webhook_secret'],
        };

        $payload = [];

        foreach ($fields as $field) {
            $value = $validated[$field] ?? null;

            if ($value !== null && $value !== '') {
                $payload[$field] = (string) $value;
            }
        }

        if ($payload === []) {
            return Redirect::back()->with('error', 'Enter at least one credential to save.');
        }

        $firstForProvider = ! GatewayCredential::query()->where('provider', $provider)->exists();

        $credential = GatewayCredential::create([
            'provider' => $provider,
            'label' => $validated['label'] ?? null ?: 'Credential set',
            'credentials' => $payload,
            'is_active' => false,
        ]);

        if ($firstForProvider || $request->boolean('make_active')) {
            $credential->activate();
        }

        return Redirect::back()->with('success', "Credential set “{$credential->label}” saved.");
    }

    /**
     * Toggle a saved credential set active (exactly one per provider).
     */
    public function activateCredential(GatewayCredential $credential): RedirectResponse
    {
        $credential->activate();

        return Redirect::back()->with('success', "“{$credential->label}” is now the active {$credential->provider} credential set.");
    }

    /**
     * Remove a saved credential set. Removing the active set promotes the
     * newest remaining one so the provider keeps working.
     */
    public function destroyCredential(GatewayCredential $credential): RedirectResponse
    {
        $wasActive = $credential->is_active;
        $provider = $credential->provider;

        $credential->delete();

        if ($wasActive) {
            GatewayCredential::query()
                ->where('provider', $provider)
                ->latest('id')
                ->first()?->update(['is_active' => true]);
        }

        return Redirect::back()->with('success', 'Credential set removed.');
    }

    /**
     * Live self-check of a provider's stored credentials. Makes a read-only
     * request to the provider (never creates a transaction) and reports
     * whether checkout can actually start.
     */
    public function testConnection(Request $request): JsonResponse
    {
        $provider = $request->input('provider');

        if (! in_array($provider, ['stripe', 'paytabs', 'moyasar'], true)) {
            return response()->json(['error' => 'Unsupported provider.'], 422);
        }

        $result = PaymentGatewayManager::make($provider)->testConnection();

        return response()->json($result);
    }

    /**
     * Remove stored gateway keys and all saved credential sets (e.g. when
     * rotating or abandoning a provider).
     */
    public function clearKeys(): RedirectResponse
    {
        Setting::query()
            ->whereIn('key', [
                'stripe_secret_key',
                'stripe_public_key',
                'paytabs_profile_id',
                'paytabs_server_key',
                'moyasar_secret_key',
                'moyasar_webhook_secret',
            ])
            ->delete();

        GatewayCredential::query()->delete();

        // The Setting helper caches all values; delete bypasses set() so we
        // must refresh the cache explicitly.
        Cache::forget(Setting::CACHE_KEY);

        return Redirect::route('gateway.edit')->with('success', 'Stored gateway keys and credential sets removed.');
    }
}
