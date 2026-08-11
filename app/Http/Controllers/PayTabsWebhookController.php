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
 * PayTabs IPN / callback endpoint (server-to-server).
 *
 * PayTabs POSTs the full transaction JSON here once the payment ends,
 * signing the entire raw body with HMAC-SHA256 (server key) in the
 * `Signature` header. A matching signature proves the notification is
 * genuine, so the invoice can be settled without any browser session —
 * which is what happens when the payer closes the tab before returning.
 *
 * Always answers 200 OK: PayTabs retries non-200 responses up to five
 * times, and a forged or already-handled notification will never become
 * valid by retrying. Failures are logged instead, and every hit (good or
 * bad) is recorded in webhook_deliveries for the Gateway screen's
 * troubleshooting panel.
 */
class PayTabsWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signature = (string) $request->header('Signature');

        // The payload is parsed leniently up front purely so the delivery
        // record can carry tran_ref / cart_id even when the hit is rejected
        // later — settlement never trusts anything from an unsigned body.
        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $tranRef = (string) ($payload['tran_ref'] ?? '');
        $cartId = (string) ($payload['cart_id'] ?? '');

        if ($signature === '') {
            Log::warning('PayTabs webhook received without a signature header.');
            WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, null, 'missing_signature');

            return response()->json(['status' => 'ignored']);
        }

        $gateway = PaymentGatewayManager::make('paytabs');

        if (! $gateway->verifySignature($rawBody, $signature)) {
            Log::warning('PayTabs webhook signature verification failed.', [
                'ip' => $request->ip(),
            ]);
            WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, null, 'invalid_signature');

            return response()->json(['status' => 'ignored']);
        }

        if ($payload === []) {
            Log::warning('PayTabs webhook body is not valid JSON.');
            WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, null, 'invalid_body');

            return response()->json(['status' => 'ignored']);
        }

        // The notification must refer to a checkout we actually created.
        $invoice = Invoice::query()
            ->where('payment_method', 'paytabs')
            ->where('gateway_ref', $tranRef)
            ->first();

        if (! $invoice) {
            Log::warning('PayTabs webhook for an unknown transaction.', [
                'tran_ref' => $tranRef,
            ]);
            WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, null, 'unknown_transaction');

            return response()->json(['status' => 'ignored']);
        }

        // Belt and suspenders: the cart id we sent at checkout is the invoice
        // number, so the notification must name the same invoice it found.
        if ($cartId !== $invoice->invoice_number) {
            Log::warning('PayTabs webhook cart_id does not match the invoice.', [
                'invoice_id' => $invoice->id,
            ]);
            WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, $invoice->invoice_number, 'cart_id_mismatch');

            return response()->json(['status' => 'ignored']);
        }

        // A = Authorised. D = Declined, C = Cancelled, P/H = pending.
        if (($payload['payment_result']['response_status'] ?? null) !== 'A') {
            WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, $invoice->invoice_number, 'not_authorised');

            return response()->json(['status' => 'not_authorised']);
        }

        // Idempotent: if the browser-return flow already settled it, this
        // does nothing (markPaid guards the transition and we skip the bell).
        if ($invoice->status !== Invoice::STATUS_PAID) {
            $invoice->markPaid('paytabs', $invoice->gateway_ref);
            PaymentNotifier::settled($invoice);
        }

        WebhookDeliveryRecorder::record($request, 'paytabs', $tranRef, $cartId, $invoice->invoice_number, 'ok');

        return response()->json(['status' => 'ok']);
    }
}
