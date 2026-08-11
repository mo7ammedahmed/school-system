<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Services\Payments\Concerns\UsesGatewayCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Live payments via the PayTabs Hosted Payment Page (PT2 REST API).
 *
 * PayTabs is a Saudi-born PSP whose hosted page accepts mada, Apple Pay and
 * credit/debit cards without any client-side SDK — the payer is redirected to
 * secure.paytabs.sa and PayTabs POSTs the browser back to the return URL.
 *
 * Flow mirrors StripeGateway: createCheckout() POSTs /payment/request and
 * stores the tran_ref; confirm() POSTs /payment/query and marks the invoice
 * paid only when the transaction is authorised (response_status = A).
 *
 * Profile ID and server key are stored in site_settings (server key encrypted
 * at rest, never in .env). The API host depends on the merchant account's
 * region — the admin picks it in the Gateway screen (paytabs_region), default
 * KSA.
 */
class PayTabsGateway implements PaymentGateway
{
    use UsesGatewayCredentials;

    /**
     * Region → API host. Each pairs with the profile + key of an account in
     * that region — using the wrong host for an account's region fails
     * authentication, which is exactly why the region is a setting.
     *
     * @var array<string, string>
     */
    private const REGIONS = [
        'sa' => 'https://secure.paytabs.sa',
        'uae' => 'https://secure.paytabs.com',
        'egypt' => 'https://secure-egypt.paytabs.com',
        'oman' => 'https://secure-oman.paytabs.com',
        'jordan' => 'https://secure-jordan.paytabs.com',
        'kuwait' => 'https://secure-kuwait.paytabs.com',
        'iraq' => 'https://secure-iraq.paytabs.com',
        'morocco' => 'https://secure-morocco.paytabs.com',
        'qatar' => 'https://secure-doha.paytabs.com',
        'global' => 'https://secure-global.paytabs.com',
    ];

    /**
     * The API host for the configured region (default KSA).
     */
    private function endpoint(): string
    {
        return self::REGIONS[$this->region()] ?? self::REGIONS['sa'];
    }

    /**
     * The active set's region (default KSA) — public like the profile ID, but
     * stored inside the encrypted set alongside the keys.
     */
    public function region(): string
    {
        return $this->credentialField('region', 'paytabs_region', true) ?? 'sa';
    }

    public function provider(): string
    {
        return 'paytabs';
    }

    public function isConfigured(): bool
    {
        // Keys only — since Moyasar and PayTabs coexist, a gateway is usable
        // whenever its own credentials exist, regardless of the legacy
        // single-provider setting.
        return $this->profileId() !== null && $this->serverKey() !== null;
    }

    /**
     * Create a hosted payment page and return its redirect URL.
     *
     * The page is restricted to the Saudi-relevant methods — mada, Apple Pay
     * and cards — so no setup beyond the keys is needed for those to work.
     */
    public function createCheckout(Invoice $invoice): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $payload = [
            'profile_id' => (int) $this->profileId(),
            'tran_type' => 'sale',
            'tran_class' => 'ecom',
            'cart_id' => $invoice->invoice_number, // unique per merchant, ≤64 chars
            'cart_description' => $this->description($invoice),
            'cart_currency' => 'SAR',
            'cart_amount' => (float) $invoice->amount,
            'return' => route('payments.success', $invoice),
            // Server-to-server IPN: PayTabs POSTs the full transaction here
            // (signed with the server key) so invoices settle even when the
            // payer closes the browser before returning.
            'callback' => route('payments.paytabs-webhook'),
            'payment_methods' => ['mada', 'applepay', 'creditcard'],
        ];

        $customer = $this->customerDetails($invoice);
        if ($customer !== []) {
            $payload['customer_details'] = $customer;
        }

        try {
            $data = Http::withHeaders(['Authorization' => $this->serverKey()])
                ->asJson()
                ->timeout(30)
                ->post($this->endpoint().'/payment/request', $payload)
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::error('PayTabs checkout failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            throw PaymentGatewayException::fromFailure('PayTabs', $e);
        }

        $tranRef = $data['tran_ref'] ?? null;
        $redirectUrl = $data['redirect_url'] ?? null;

        if (! $tranRef || ! $redirectUrl) {
            Log::error('PayTabs checkout returned no redirect', [
                'invoice_id' => $invoice->id,
                'response' => $data,
            ]);

            throw PaymentGatewayException::unexpectedResponse('PayTabs');
        }

        $invoice->update([
            'gateway_ref' => $tranRef,
            'payment_method' => 'paytabs',
        ]);

        return $redirectUrl;
    }

    /**
     * PayTabs has no embedded surface — payments go through its hosted page.
     */
    public function createEmbeddedCheckout(Invoice $invoice): ?string
    {
        return null;
    }

    /**
     * Live self-check: a read-only transaction query with a reference that
     * can never match a real order. PayTabs answers 401/403 when the server
     * key or profile ID is wrong; any other answer (including a 400
     * "transaction not found" style error) only happens after the key
     * authenticated, so it proves checkout can start.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => $this->hasStoredCredentials()
                ? 'A PayTabs key is stored but could not be read — re-enter it in the fields and save (it may have been saved under a different app key).'
                : 'PayTabs is not configured — add a profile ID and server key first.'];
        }

        try {
            $response = Http::withHeaders(['Authorization' => $this->serverKey()])
                ->asJson()
                ->timeout(15)
                ->post($this->endpoint().'/payment/query', [
                    'profile_id' => (int) $this->profileId(),
                    'tran_ref' => 'healthcheck-'.time(),
                ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => PaymentGatewayException::fromFailure('PayTabs', $e)->getMessage()];
        }

        if ($response->unauthorized() || $response->forbidden()) {
            return ['ok' => false, 'message' => 'PayTabs rejected the credentials (HTTP '.$response->status().') — the server key or profile ID in Gateway settings may be invalid.'];
        }

        if ($response->serverError()) {
            return ['ok' => false, 'message' => 'PayTabs is temporarily unavailable (HTTP '.$response->status().'). Please try again shortly.'];
        }

        return ['ok' => true, 'message' => 'PayTabs key accepted — checkout can start.'];
    }

    /**
     * Query PayTabs for the stored tran_ref and mark the invoice paid only
     * when the transaction is genuinely authorised and belongs to us.
     */
    public function confirm(Invoice $invoice): bool
    {
        if ($invoice->payment_method !== 'paytabs' || ! $invoice->gateway_ref) {
            return false;
        }

        try {
            $data = Http::withHeaders(['Authorization' => $this->serverKey()])
                ->asJson()
                ->timeout(30)
                ->post($this->endpoint().'/payment/query', [
                    'profile_id' => (int) $this->profileId(),
                    'tran_ref' => $invoice->gateway_ref,
                ])
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::error('PayTabs verification failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        // Hardening: the queried transaction must be the one we created for
        // this invoice, on our own profile. Nothing else may settle it.
        if ((string) ($data['tran_ref'] ?? '') !== $invoice->gateway_ref) {
            return false;
        }

        if ((string) ($data['profileId'] ?? '') !== (string) $this->profileId()) {
            return false;
        }

        // A = Authorised. D = Declined, C = Cancelled, P/H = pending.
        if (($data['payment_result']['response_status'] ?? null) !== 'A') {
            return false;
        }

        $invoice->markPaid('paytabs', $invoice->gateway_ref);

        return true;
    }

    /**
     * Verify a PayTabs callback / IPN notification.
     *
     * PayTabs signs the entire raw request body with HMAC-SHA256 keyed by the
     * profile's server key and sends it in the custom `Signature` header. A
     * matching signature proves the notification genuinely came from PayTabs
     * for this profile — nothing else needs to be trusted.
     */
    public function verifySignature(string $rawBody, string $signature): bool
    {
        $serverKey = $this->serverKey();

        if ($serverKey === null || $rawBody === '' || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha256', $rawBody, $serverKey);

        return hash_equals($computed, $signature);
    }

    /**
     * Short human description of what is being paid (≤128 chars, required).
     */
    private function description(Invoice $invoice): string
    {
        $invoice->loadMissing('feePlan');

        $plan = $invoice->feePlan?->name ?? 'School fees';

        return "Tuition fee — {$plan} ({$invoice->invoice_number})";
    }

    /**
     * Optional customer prefill for the hosted page. Only sent when we have a
     * valid name + email — PayTabs rejects individual fields that are
     * invalid, and an empty object is worse than none at all.
     *
     * @return array<string, string>
     */
    private function customerDetails(Invoice $invoice): array
    {
        $invoice->loadMissing('student.guardian');

        $student = $invoice->student;
        $guardian = $student?->guardian;

        $name = trim(($student?->first_name ?? '').' '.($student?->last_name ?? ''));
        if ($name === '') {
            $name = trim(($guardian?->first_name ?? '').' '.($guardian?->last_name ?? ''));
        }

        $email = (string) ($guardian?->email ?? '');
        if ($name === '' || $email === '') {
            return [];
        }

        $details = [
            'name' => $name,
            'email' => $email,
            'country' => 'SA',
        ];

        $phone = (string) ($guardian?->phone ?? $student?->guardian_phone ?? '');
        if ($phone !== '') {
            $details['phone'] = $phone;
        }

        return $details;
    }

    /**
     * The active set's server key (legacy settings fallback).
     */
    private function serverKey(): ?string
    {
        return $this->credentialField('server_key', 'paytabs_server_key');
    }

    /**
     * The merchant profile id — public, but stored inside the encrypted set
     * like the rest (legacy settings fallback stored it in plaintext).
     */
    private function profileId(): ?string
    {
        return $this->credentialField('profile_id', 'paytabs_profile_id', true);
    }
}
