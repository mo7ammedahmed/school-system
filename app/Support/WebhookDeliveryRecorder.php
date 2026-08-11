<?php

namespace App\Support;

use App\Models\WebhookDelivery;
use Illuminate\Http\Request;

/**
 * Appends one troubleshooting row per webhook / IPN hit — shared by the
 * PayTabs and Moyasar endpoints so the Gateway screen's "Webhook
 * deliveries" panel can trace any delivery, accepted or rejected.
 */
class WebhookDeliveryRecorder
{
    public static function record(
        Request $request,
        string $provider,
        string $tranRef,
        ?string $cartId,
        ?string $invoiceNumber,
        string $status,
    ): void {
        WebhookDelivery::create([
            'provider' => $provider,
            'tran_ref' => $tranRef !== '' ? $tranRef : null,
            'cart_id' => $cartId !== null && $cartId !== '' ? $cartId : null,
            'invoice_number' => $invoiceNumber,
            'status' => $status,
            'ip_address' => $request->ip(),
        ]);
    }
}
