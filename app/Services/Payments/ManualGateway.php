<?php

namespace App\Services\Payments;

use App\Models\Invoice;

/**
 * Offline / test-mode gateway.
 *
 * Used when no live provider keys are configured: the "Pay Now" flow records
 * the payment directly (test mode) and admin can still mark offline payments
 * (cash / bank transfer) on invoices. This is also the default provider until
 * Stripe keys are entered.
 */
class ManualGateway implements PaymentGateway
{
    public function provider(): string
    {
        return 'manual';
    }

    /**
     * Always ready — the app itself records the payment (no external
     * processing is involved), so isConfigured is trivially true.
     */
    public function isConfigured(): bool
    {
        return true;
    }

    /**
     * Nothing to redirect to — the payment is recorded inline.
     */
    public function createCheckout(Invoice $invoice): ?string
    {
        return null;
    }

    /**
     * Manual gateway has no external verification step; payments are marked
     * by the app (student Pay Now in test mode, or admin offline marking).
     */
    public function confirm(Invoice $invoice): bool
    {
        return false;
    }

    /**
     * Manual mode has no embedded surface.
     */
    public function createEmbeddedCheckout(Invoice $invoice): ?string
    {
        return null;
    }

    /**
     * Offline/test mode has no external credentials to check.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        return ['ok' => true, 'message' => 'Offline / test mode — no external gateway to check.'];
    }
}
