<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Services\Payments\Concerns\UsesGatewayCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;
use Stripe\Exception\ApiErrorException;

/**
 * Live payments via Stripe Checkout Sessions.
 *
 * Uses Laravel Cashier's bundled Stripe client with the API key read from
 * site_settings (encrypted at rest) — the key never lives in .env.
 */
class StripeGateway implements PaymentGateway
{
    use UsesGatewayCredentials;

    public function provider(): string
    {
        return 'stripe';
    }

    public function isConfigured(): bool
    {
        // Keys only — a gateway is usable whenever its own credentials exist.
        return $this->secretKey() !== null;
    }

    /**
     * Create a hosted Checkout Session and return its redirect URL.
     */
    public function createCheckout(Invoice $invoice): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $session = Cashier::stripe(['api_key' => $this->secretKey()])
                ->checkout->sessions
                ->create([
                    'mode' => 'payment',
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'sar',
                            // decimal:2 cast returns a string; coerce explicitly
                            // before scaling to minor units.
                            'unit_amount' => (int) round((float) $invoice->amount * 100),
                            'product_data' => ['name' => $invoice->invoice_number],
                        ],
                        'quantity' => 1,
                    ]],
                    'client_reference_id' => (string) $invoice->id,
                    'metadata' => ['invoice_id' => (string) $invoice->id],
                    'success_url' => route('payments.success', $invoice),
                    'cancel_url' => route('payments.index'),
                ]);
        } catch (ApiErrorException $e) {
            Log::error('Stripe checkout failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            throw PaymentGatewayException::fromFailure('Stripe', $e);
        }

        if (! $session->url) {
            Log::error('Stripe checkout returned no redirect', [
                'invoice_id' => $invoice->id,
                'session_id' => $session->id,
            ]);

            throw PaymentGatewayException::unexpectedResponse('Stripe');
        }

        $invoice->update([
            'gateway_ref' => $session->id,
            'payment_method' => 'stripe',
        ]);

        return $session->url;
    }

    /**
     * Create an embedded Checkout Session (ui_mode = embedded) and return its
     * client secret so the frontend can mount the in-page Payment Element
     * (docs.stripe.com/checkout/embedded/quickstart). After the customer
     * pays, Stripe redirects to return_url — the same payments.success route
     * the hosted flow uses — so settlement is unchanged.
     */
    public function createEmbeddedCheckout(Invoice $invoice): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $session = Cashier::stripe(['api_key' => $this->secretKey()])
                ->checkout->sessions
                ->create([
                    'mode' => 'payment',
                    'ui_mode' => 'embedded',
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'sar',
                            // decimal:2 cast returns a string; coerce explicitly
                            // before scaling to minor units.
                            'unit_amount' => (int) round((float) $invoice->amount * 100),
                            'product_data' => ['name' => $invoice->invoice_number],
                        ],
                        'quantity' => 1,
                    ]],
                    'client_reference_id' => (string) $invoice->id,
                    'metadata' => ['invoice_id' => (string) $invoice->id],
                    'return_url' => route('payments.success', $invoice),
                ]);
        } catch (ApiErrorException $e) {
            Log::error('Stripe embedded checkout failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            throw PaymentGatewayException::fromFailure('Stripe', $e);
        }

        if (! $session->client_secret) {
            Log::error('Stripe embedded checkout returned no client secret', [
                'invoice_id' => $invoice->id,
                'session_id' => $session->id,
            ]);

            throw PaymentGatewayException::unexpectedResponse('Stripe');
        }

        $invoice->update([
            'gateway_ref' => $session->id,
            'payment_method' => 'stripe',
        ]);

        return $session->client_secret;
    }

    /**
     * Live self-check: the read-only balance endpoint, the canonical way to
     * prove a Stripe secret key is valid without creating anything.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => $this->hasStoredCredentials()
                ? 'A Stripe key is stored but could not be read — re-enter it in the fields and save (it may have been saved under a different app key).'
                : 'Stripe is not configured — add a secret key first.'];
        }

        try {
            Http::withBasicAuth($this->secretKey(), '')
                ->asJson()
                ->timeout(15)
                ->get('https://api.stripe.com/v1/balance')
                ->throw();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => PaymentGatewayException::fromFailure('Stripe', $e)->getMessage()];
        }

        return ['ok' => true, 'message' => 'Stripe key accepted — checkout can start.'];
    }

    /**
     * Verify the Checkout Session was paid and mark the invoice.
     */
    public function confirm(Invoice $invoice): bool
    {
        if ($invoice->payment_method !== 'stripe' || ! $invoice->gateway_ref) {
            return false;
        }

        try {
            $session = Cashier::stripe(['api_key' => $this->secretKey()])
                ->checkout->sessions
                ->retrieve($invoice->gateway_ref);

            if ($session->payment_status !== 'paid') {
                return false;
            }
        } catch (ApiErrorException $e) {
            Log::error('Stripe verification failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        $invoice->markPaid('stripe', $invoice->gateway_ref);

        return true;
    }

    /**
     * The active credential set's secret key (legacy settings fallback).
     */
    private function secretKey(): ?string
    {
        return $this->credentialField('secret_key', 'stripe_secret_key');
    }

    /**
     * The publishable key — public by design (it only identifies the account
     * to the browser for embedded Checkout), still stored encrypted like the
     * rest of the set.
     */
    public function publicKey(): ?string
    {
        return $this->credentialField('public_key', 'stripe_public_key');
    }
}
