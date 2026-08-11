<?php

namespace App\Services\Payments;

use App\Models\Invoice;

/**
 * Contract every payment provider must satisfy.
 *
 * Implementations: StripeGateway (live), PayTabsGateway (live — mada /
 * Apple Pay via the hosted page), ManualGateway (offline/test mode). A new
 * provider is added by writing a class here and resolving it from
 * PaymentGatewayManager.
 */
interface PaymentGateway
{
    /**
     * Machine name of the provider (e.g. "stripe", "manual").
     */
    public function provider(): string;

    /**
     * Whether the gateway is ready to accept real payments.
     */
    public function isConfigured(): bool;

    /**
     * Create a checkout for the given invoice.
     *
     * @return string|null Redirect URL for the hosted checkout, or null when
     *                     there is nothing to redirect to (offline/test flow).
     */
    public function createCheckout(Invoice $invoice): ?string;

    /**
     * Verify a payment that allegedly succeeded for this invoice and mark it
     * paid when confirmed.
     */
    public function confirm(Invoice $invoice): bool;

    /**
     * Create an embedded checkout (in-page payment form) for the invoice and
     * return its client secret — used by Stripe's embedded Checkout. Other
     * providers return null: they have no embedded surface.
     */
    public function createEmbeddedCheckout(Invoice $invoice): ?string;

    /**
     * Live self-check of the configured credentials, without creating a
     * transaction. Returns ['ok' => bool, 'message' => string] where the
     * message is safe to show in the Gateway settings screen.
     */
    public function testConnection(): array;
}
