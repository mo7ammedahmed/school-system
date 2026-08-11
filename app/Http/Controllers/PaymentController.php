<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\StripeGateway;
use App\Support\PaymentNotifier;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    use ResolvesVisibleStudents;

    /**
     * Invoices visible to the current user (own invoices for students,
     * linked children's invoices for parents).
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Payments/Index', $this->indexPayload($request));
    }

    /**
     * The Payments page props (shared by the index and the checkout-link
     * action, which re-renders the page with the freshly signed URL).
     *
     * @return array<string, mixed>
     */
    private function indexPayload(Request $request): array
    {
        $studentIds = $this->visibleStudentIds();

        $invoices = Invoice::query()
            ->with([
                'student:id,first_name,last_name,student_number',
                'semester:id,name',
                'feePlan:id,name',
            ])
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $outstanding = Invoice::query()
            ->whereIn('student_id', $studentIds)
            ->where('status', Invoice::STATUS_PENDING)
            ->sum('amount');

        return [
            'invoices' => $invoices,
            'outstanding' => (float) $outstanding,
            'gatewayProvider' => PaymentGatewayManager::make()->provider(),
            'paymentOptions' => $this->paymentOptions(),
            'stripePublishableKey' => $this->stripePublishableKey(),
            'manualSelfServiceEnabled' => $this->manualSelfServiceEnabled(),
        ];
    }

    /**
     * Manual settlement is a developer/demo convenience only. Requiring both
     * an explicit flag and a non-production environment makes the flow fail
     * closed when a real gateway has not been configured.
     */
    private function manualSelfServiceEnabled(): bool
    {
        return (bool) config('payments.allow_manual_self_service', false)
            && app()->environment(['local', 'testing']);
    }

    /**
     * The Stripe publishable key is public by design (it only identifies the
     * account to the browser), so it is safe to hand to the payment pages for
     * embedded Checkout. Null when Stripe is not configured.
     */
    private function stripePublishableKey(): ?string
    {
        return app(StripeGateway::class)->publicKey();
    }

    /**
     * Generate a shareable, signed payment link for a pending invoice — a
     * guest (e.g. a parent on their phone) can open it and pay without an
     * account. The link is valid for 7 days; the signature is the
     * authorization, scoped to exactly this invoice.
     *
     * Available to the invoice's owner (student / linked parent) and to
     * finance staff (admin / accountant), who may generate links for any
     * invoice from the ledger or the invoice document.
     */
    public function checkoutLink(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $request->user();
        $isOwner = in_array($invoice->student_id, $this->visibleStudentIds(), true);
        $isFinance = $user->can('invoices.manage') || $user->can('finance.view');

        if (! $isOwner && ! $isFinance) {
            abort(403, 'You cannot generate a payment link for this invoice.');
        }

        if ($invoice->status !== Invoice::STATUS_PENDING) {
            return response()->json(['error' => 'This invoice is not payable.'], 422);
        }

        return response()->json([
            'url' => URL::temporarySignedRoute(
                'payments.checkout',
                now()->addDays(7),
                ['invoice' => $invoice->id],
            ),
        ]);
    }

    /**
     * Public payment page behind a signed link — no session needed. Shows
     * the invoice summary and the available payment methods.
     */
    public function checkout(Request $request, Invoice $invoice): Response
    {
        abort_unless($request->hasValidSignature(), 403);

        return Inertia::render('Payments/Checkout', [
            'invoice' => [
                'invoice_number' => $invoice->invoice_number,
                'amount' => (float) $invoice->amount,
                'due_date' => $invoice->due_date?->format('d M Y'),
                'student_name' => trim(
                    ($invoice->student?->first_name ?? '')
                    .' '.($invoice->student?->last_name ?? '')
                ),
            ],
            'status' => $invoice->status,
            'paymentOptions' => $this->paymentOptions(),
            'stripePublishableKey' => $this->stripePublishableKey(),
            // The public page signs its own embedded-checkout URL: the
            // signature on the checkout GET cannot be reused on a different
            // path, and a guest has no session to authorize otherwise.
            'stripeCheckoutUrl' => URL::temporarySignedRoute(
                'payments.checkout-stripe',
                now()->addDays(7),
                ['invoice' => $invoice->id],
            ),
        ]);
    }

    /**
     * Create an embedded Stripe Checkout session (auth flow) and hand its
     * client secret to the frontend, which mounts the in-page Payment
     * Element. The payers never leave the site; after the payment Stripe
     * redirects to the same success route as the hosted flow.
     */
    public function stripeCheckout(Request $request, Invoice $invoice): JsonResponse
    {
        if (! in_array($invoice->student_id, $this->visibleStudentIds(), true)) {
            abort(403, 'You do not own this invoice.');
        }

        if ($invoice->status !== Invoice::STATUS_PENDING) {
            return response()->json(['error' => 'This invoice is not payable.'], 422);
        }

        $gateway = PaymentGatewayManager::make('stripe');

        if (! $gateway->isConfigured()) {
            return response()->json(['error' => 'Stripe is not configured.'], 422);
        }

        try {
            $clientSecret = $gateway->createEmbeddedCheckout($invoice);
        } catch (PaymentGatewayException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        if ($clientSecret === null) {
            return response()->json(['error' => 'Embedded checkout is not available for this gateway.'], 422);
        }

        return response()->json(['client_secret' => $clientSecret]);
    }

    /**
     * Same as stripeCheckout but for the public payment link — the signed
     * URL is the authorization (mirrors checkoutPay).
     */
    public function checkoutStripe(Request $request, Invoice $invoice): JsonResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        if ($invoice->status !== Invoice::STATUS_PENDING) {
            return response()->json(['error' => 'This invoice is not payable.'], 422);
        }

        $gateway = PaymentGatewayManager::make('stripe');

        if (! $gateway->isConfigured()) {
            return response()->json(['error' => 'Stripe is not configured.'], 422);
        }

        try {
            $clientSecret = $gateway->createEmbeddedCheckout($invoice);
        } catch (PaymentGatewayException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        if ($clientSecret === null) {
            return response()->json(['error' => 'Embedded checkout is not available for this gateway.'], 422);
        }

        return response()->json(['client_secret' => $clientSecret]);
    }

    /**
     * Public POST from the payment page — starts the gateway checkout for
     * the signed invoice without any session. The signature carried in the
     * URL (validated above) is the authorization; test-mode (manual)
     * recording is deliberately not available on public links.
     */
    public function checkoutPay(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        if ($invoice->status !== Invoice::STATUS_PENDING) {
            return Redirect::back()->with('error', 'This invoice is not payable.');
        }

        $method = $request->input('method');
        $gateway = $method !== null
            ? PaymentGatewayManager::forMethod((string) $method)
            : PaymentGatewayManager::make();

        if ($gateway === null || $gateway->provider() === 'manual') {
            return Redirect::back()->with('error', 'Online payment is not available yet. Please contact the school.');
        }

        if (! $gateway->isConfigured()) {
            return Redirect::back()->with('error', 'Payment gateway is not configured yet.');
        }

        try {
            $checkoutUrl = $gateway->createCheckout($invoice);
        } catch (PaymentGatewayException $e) {
            return Redirect::back()->with('error', $e->getMessage());
        }

        if (! $checkoutUrl) {
            return Redirect::back()->with('error', 'Payment could not be started. Please try again.');
        }

        return Redirect::away($checkoutUrl);
    }

    /**
     * Kick off payment for an invoice (ownership-checked).
     */
    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        if (! in_array($invoice->student_id, $this->visibleStudentIds(), true)) {
            abort(403, 'You do not own this invoice.');
        }

        if ($invoice->status !== Invoice::STATUS_PENDING) {
            return Redirect::back()->with('error', 'This invoice is not payable.');
        }

        // Method-based routing: the payer picked card (Moyasar) or Apple Pay
        // (PayTabs). Without a method we keep the legacy active-provider flow
        // (offline/test mode and the default Pay Now button).
        $method = $request->input('method');
        $gateway = $method !== null
            ? PaymentGatewayManager::forMethod((string) $method)
            : PaymentGatewayManager::make();

        if ($gateway === null) {
            return Redirect::route('payments.index')->with('error', 'This payment method is not available.');
        }

        // Offline/test mode: record the payment immediately.
        if ($gateway->provider() === 'manual') {
            if (! $this->manualSelfServiceEnabled()) {
                return Redirect::route('payments.index')->with(
                    'error',
                    'Online payment is not configured. Please contact the school to pay.',
                );
            }

            $invoice->markPaid('manual', null, 'Paid in test mode (no gateway configured).');

            $this->notifyFinanceOfPayment($invoice);

            return Redirect::route('payments.index')->with('success', 'Payment received (test mode).');
        }

        if (! $gateway->isConfigured()) {
            return Redirect::route('payments.index')->with('error', 'Payment gateway is not configured yet.');
        }

        try {
            $checkoutUrl = $gateway->createCheckout($invoice);
        } catch (PaymentGatewayException $e) {
            return Redirect::route('payments.index')->with('error', $e->getMessage());
        }

        if (! $checkoutUrl) {
            return Redirect::route('payments.index')->with('error', 'Payment could not be started. Please try again.');
        }

        return Redirect::away($checkoutUrl);
    }

    /**
     * The gateway returns the payer here after checkout; verify and settle
     * the invoice using whichever provider created the checkout.
     *
     * Public by design: payers who came in through a signed payment link
     * have no session, and settlement is secured by the gateway's own
     * server-side confirm() plus idempotency — the same model as the
     * provider webhooks. Authenticated payers go back to their Payments
     * page; guests return to the (signed) checkout page.
     */
    public function success(Request $request, Invoice $invoice): RedirectResponse
    {
        // The webhook may already have settled this invoice server-to-server
        // (payer closed the browser) — only announce the settlement when this
        // call is the one that actually made the transition.
        $wasPaid = $invoice->status === Invoice::STATUS_PAID;

        PaymentGatewayManager::make($invoice->payment_method)->confirm($invoice);

        $isPaid = $invoice->fresh()->status === Invoice::STATUS_PAID;

        if ($isPaid && ! $wasPaid) {
            $this->notifyFinanceOfPayment($invoice);
        }

        if ($request->user() !== null) {
            return Redirect::route('payments.index')->with(
                $isPaid ? 'success' : 'error',
                $isPaid
                    ? 'Payment confirmed. Thank you!'
                    : 'Payment could not be confirmed. Please check with the school.',
            );
        }

        return Redirect::signedRoute('payments.checkout', ['invoice' => $invoice->id], now()->addDays(7))
            ->with(
                $isPaid ? 'success' : 'error',
                $isPaid
                    ? 'Payment confirmed. Thank you!'
                    : 'Payment could not be confirmed. Please check with the school.',
            );
    }

    /**
     * Which payment methods the payer can pick from right now. Each entry
     * names the provider that would process it, so the UI can offer card
     * (Moyasar) and Apple Pay (PayTabs) side by side. Empty when nothing is
     * configured (offline/test mode).
     *
     * @return array<string, array{provider: string, label: string}>
     */
    private function paymentOptions(): array
    {
        $options = [];

        foreach ([
            'card' => ['label' => 'Credit / debit card'],
            'applepay' => ['label' => 'Apple Pay'],
        ] as $method => $meta) {
            $gateway = PaymentGatewayManager::forMethod($method);

            if ($gateway?->isConfigured()) {
                $options[$method] = [
                    'provider' => $gateway->provider(),
                    'label' => $meta['label'],
                ];
            }
        }

        return $options;
    }

    /**
     * Ring the finance team's bell when an invoice settles.
     */
    private function notifyFinanceOfPayment(Invoice $invoice): void
    {
        PaymentNotifier::settled($invoice);
    }
}
