<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Payments\PaymentGatewayManager;
use App\Support\PaymentNotifier;
use App\Support\WebhookDeliveryRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Moyasar webhook endpoint (server-to-server).
 *
 * Moyasar POSTs a signed event object to the configured webhook URL once a
 * payment ends. Unlike PayTabs — which HMAC-signs the raw body in a
 * `Signature` header — Moyasar echoes the webhook's shared secret inside
 * the payload itself (`secret_token`); the gateway verifies it with a
 * constant-time comparison, which is the scheme Moyasar's own SDKs use.
 *
 * Only a `payment_paid` event for the exact invoice we created settles it:
 * the payment must name our invoice id (the gateway_ref we stored at
 * checkout), on the right currency, for the full amount — mirroring the
 * hardening in MoyasarGateway::confirm(). Settlement is idempotent, so a
 * webhook + browser-return firing for the same payment settles once.
 *
 * Always answers 200 OK: Moyasar retries non-2xx responses up to five
 * times, and a forged or already-handled notification will never become
 * valid by retrying. Every hit is recorded in webhook_deliveries for the
 * Gateway screen's troubleshooting panel.
 */
class MoyasarWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();

        // Parsed leniently up front purely so the delivery record can carry
        // the payment / invoice ids even when the hit is rejected later —
        // settlement never trusts anything from an unverified body.
        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $data = $payload['data'] ?? null;
        $data = is_array($data) ? $data : [];
        $paymentId = (string) ($data['id'] ?? '');
        $invoiceId = (string) ($data['invoice_id'] ?? '');

        if ($payload === [] || $data === []) {
            Log::warning('Moyasar webhook body is not valid JSON.');
            WebhookDeliveryRecorder::record($request, 'moyasar', $paymentId, $invoiceId, null, 'invalid_body');

            return response()->json(['status' => 'ignored']);
        }

        $gateway = PaymentGatewayManager::make('moyasar');

        if (! $gateway->verifyWebhook($rawBody)) {
            Log::warning('Moyasar webhook secret verification failed.', [
                'ip' => $request->ip(),
            ]);
            WebhookDeliveryRecorder::record($request, 'moyasar', $paymentId, $invoiceId, null, 'invalid_secret');

            return response()->json(['status' => 'ignored']);
        }

        // Only a completed payment settles an invoice.
        if (($payload['type'] ?? null) !== 'payment_paid' || ($data['status'] ?? null) !== 'paid') {
            WebhookDeliveryRecorder::record($request, 'moyasar', $paymentId, $invoiceId, null, 'not_paid');

            return response()->json(['status' => 'not_paid']);
        }

        // The payment must name the invoice we created for it (the id we
        // stored as gateway_ref at checkout).
        $invoice = Invoice::query()
            ->where('payment_method', 'moyasar')
            ->where('gateway_ref', $invoiceId)
            ->first();

        if (! $invoice) {
            Log::warning('Moyasar webhook for an unknown invoice.', [
                'invoice_id' => $invoiceId,
            ]);
            WebhookDeliveryRecorder::record($request, 'moyasar', $paymentId, $invoiceId, null, 'unknown_transaction');

            return response()->json(['status' => 'ignored']);
        }

        // Same hardening as confirm(): right currency and the full amount.
        if ((string) ($data['currency'] ?? '') !== 'SAR'
            || (int) ($data['amount'] ?? 0) !== $this->halalas($invoice)) {
            Log::warning('Moyasar webhook amount or currency mismatch.', [
                'invoice_id' => $invoice->id,
            ]);
            WebhookDeliveryRecorder::record($request, 'moyasar', $paymentId, $invoiceId, $invoice->invoice_number, 'amount_mismatch');

            return response()->json(['status' => 'ignored']);
        }

        // Idempotent: if the browser-return flow already settled it, this
        // does nothing (markPaid guards the transition and we skip the bell).
        if ($invoice->status !== Invoice::STATUS_PAID) {
            $invoice->markPaid('moyasar', $invoice->gateway_ref);
            PaymentNotifier::settled($invoice);
        }

        WebhookDeliveryRecorder::record($request, 'moyasar', $paymentId, $invoiceId, $invoice->invoice_number, 'ok');

        return response()->json(['status' => 'ok']);
    }

    /**
     * The amount in the smallest currency unit (SAR halalas).
     */
    private function halalas(Invoice $invoice): int
    {
        return (int) round((float) $invoice->amount * 100);
    }
}
