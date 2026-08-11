<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Services\Payments\Concerns\UsesGatewayCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Live card payments via the Moyasar hosted invoice page.
 *
 * Moyasar is the Saudi payment platform (mada, Visa, Mastercard, Amex) and
 * its hosted invoice flow is a pure server-side redirect, exactly like the
 * PayTabs hosted page: createCheckout() POSTs /v1/invoices and returns the
 * checkout URL; the payer is redirected there and Moyasar sends them back to
 * the success_url; confirm() fetches the invoice and marks the payment paid
 * only when it genuinely is.
 *
 * Moyasar's page is used for credit/debit card payments. Apple Pay is handled
 * by PayTabs (Moyasar's Apple Pay needs a client-side token this app has no
 * place for), so the two providers coexist: PaymentGatewayManager routes
 * 'card' → Moyasar and 'applepay' → PayTabs.
 *
 * The secret key is stored in site_settings, encrypted at rest — never in
 * .env. Amounts are halalas (SAR × 100, the smallest currency unit).
 */
class MoyasarGateway implements PaymentGateway
{
    use UsesGatewayCredentials;

    private const ENDPOINT = 'https://api.moyasar.com';

    public function provider(): string
    {
        return 'moyasar';
    }

    public function isConfigured(): bool
    {
        return $this->secretKey() !== null;
    }

    /**
     * Create a hosted invoice and return its checkout URL.
     */
    public function createCheckout(Invoice $invoice): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $payload = [
            'amount' => $this->halalas($invoice),
            'currency' => 'SAR',
            'description' => $this->description($invoice),
            'success_url' => route('payments.success', $invoice),
            'back_url' => route('payments.index'),
        ];

        try {
            $data = Http::withBasicAuth($this->secretKey(), '')
                ->asJson()
                ->timeout(30)
                ->post(self::ENDPOINT.'/v1/invoices', $payload)
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::error('Moyasar checkout failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            throw PaymentGatewayException::fromFailure('Moyasar', $e);
        }

        $id = $data['id'] ?? null;
        $redirectUrl = $data['url'] ?? null;

        if (! $id || ! $redirectUrl) {
            Log::error('Moyasar checkout returned no redirect', [
                'invoice_id' => $invoice->id,
                'response' => $data,
            ]);

            throw PaymentGatewayException::unexpectedResponse('Moyasar');
        }

        $invoice->update([
            'gateway_ref' => (string) $id,
            'payment_method' => 'moyasar',
        ]);

        return $redirectUrl;
    }

    /**
     * Moyasar has no embedded surface — payments go through its hosted page.
     */
    public function createEmbeddedCheckout(Invoice $invoice): ?string
    {
        return null;
    }

    /**
     * Live self-check: list invoices with the stored key — read-only, never
     * creates a transaction. Any authenticated answer proves checkout can
     * start; a 4xx means the key is wrong.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => $this->hasStoredCredentials()
                ? 'A Moyasar key is stored but could not be read — re-enter it in the fields and save (it may have been saved under a different app key).'
                : 'Moyasar is not configured — add a secret key first.'];
        }

        try {
            Http::withBasicAuth($this->secretKey(), '')
                ->asJson()
                ->timeout(15)
                ->get(self::ENDPOINT.'/v1/invoices')
                ->throw();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => PaymentGatewayException::fromFailure('Moyasar', $e)->getMessage()];
        }

        return ['ok' => true, 'message' => 'Moyasar key accepted — checkout can start.'];
    }

    /**
     * Fetch the hosted invoice and mark the payment paid only when it is
     * genuinely paid, belongs to us, and covers the full amount.
     */
    public function confirm(Invoice $invoice): bool
    {
        if ($invoice->payment_method !== 'moyasar' || ! $invoice->gateway_ref) {
            return false;
        }

        try {
            $data = Http::withBasicAuth($this->secretKey(), '')
                ->asJson()
                ->timeout(30)
                ->get(self::ENDPOINT.'/v1/invoices/'.$invoice->gateway_ref)
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::error('Moyasar verification failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        // Hardening: the fetched invoice must be the one we created for this
        // payment (id match), on the right currency, for the right amount —
        // nothing else may settle it.
        if ((string) ($data['id'] ?? '') !== $invoice->gateway_ref) {
            return false;
        }

        if ((string) ($data['currency'] ?? '') !== 'SAR') {
            return false;
        }

        if ((int) ($data['amount'] ?? 0) !== $this->halalas($invoice)) {
            return false;
        }

        // The invoice flips to paid once its payment completes.
        if (($data['status'] ?? null) !== 'paid') {
            return false;
        }

        $invoice->markPaid('moyasar', $invoice->gateway_ref);

        return true;
    }

    /**
     * Verify a webhook payload against the configured webhook secret.
     *
     * Unlike PayTabs (which HMAC-signs the raw body in a Signature header),
     * Moyasar echoes the webhook's shared secret inside the payload itself
     * (`secret_token`); authenticity is a constant-time comparison against
     * the stored secret — exactly what Moyasar's own SDKs do. The raw body
     * is parsed here only to read that field, so a forged body can never
     * settle anything.
     */
    public function verifyWebhook(string $rawBody): bool
    {
        $secret = $this->webhookSecret();

        if ($secret === null || $rawBody === '') {
            return false;
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return false;
        }

        $token = (string) ($payload['secret_token'] ?? '');

        return $token !== '' && hash_equals($secret, $token);
    }

    /**
     * Short human description of what is being paid (shown on the hosted
     * invoice alongside the amount).
     */
    private function description(Invoice $invoice): string
    {
        $invoice->loadMissing('feePlan');

        $plan = $invoice->feePlan?->name ?? 'School fees';

        return "Tuition fee — {$plan} ({$invoice->invoice_number})";
    }

    /**
     * The amount in the smallest currency unit (SAR halalas).
     */
    private function halalas(Invoice $invoice): int
    {
        return (int) round((float) $invoice->amount * 100);
    }

    /**
     * The active set's secret key (legacy settings fallback).
     */
    private function secretKey(): ?string
    {
        return $this->credentialField('secret_key', 'moyasar_secret_key');
    }

    /**
     * The active set's webhook shared secret (legacy settings fallback) —
     * Moyasar dashboard → Settings → Webhooks.
     */
    private function webhookSecret(): ?string
    {
        return $this->credentialField('webhook_secret', 'moyasar_webhook_secret');
    }

    /**
     * Whether a webhook shared secret is stored and decryptable.
     */
    public function hasWebhookSecret(): bool
    {
        return $this->webhookSecret() !== null;
    }
}
