<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\FeePlan;
use App\Models\GatewayCredential;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Services\Payments\MoyasarGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripeGateway;
use App\Support\PaymentNotifier;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Stand-in for the live Stripe integration. Mirrors StripeGateway's observable
 * behavior (records the session ref, hands back a hosted URL, verifies on
 * return) so the full controller lifecycle can be exercised offline.
 */
class FakeStripeGateway implements PaymentGateway
{
    public bool $shouldConfirm = true;

    public bool $configured = true;

    public function provider(): string
    {
        return 'stripe';
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function createCheckout(Invoice $invoice): ?string
    {
        $invoice->update([
            'gateway_ref' => 'cs_test_fake_123',
            'payment_method' => 'stripe',
        ]);

        return 'https://checkout.stripe.com/fake/cs_test_fake_123';
    }

    public function confirm(Invoice $invoice): bool
    {
        if (! $this->shouldConfirm) {
            return false;
        }

        // Mirror the real gateway: only a checkout we actually opened can be
        // confirmed — an invoice with no gateway_ref was never seen by Stripe.
        if ($invoice->payment_method !== 'stripe' || ! $invoice->gateway_ref) {
            return false;
        }

        $invoice->markPaid('stripe', $invoice->gateway_ref);

        return true;
    }

    public function createEmbeddedCheckout(Invoice $invoice): ?string
    {
        if (! $this->configured) {
            return null;
        }

        $invoice->update([
            'gateway_ref' => 'cs_embedded_fake_123',
            'payment_method' => 'stripe',
        ]);

        return 'cs_test_embedded_secret_123';
    }

    public function testConnection(): array
    {
        return ['ok' => $this->configured, 'message' => $this->configured ? 'Stripe key accepted — checkout can start.' : 'Stripe is not configured — add a secret key first.'];
    }

    public function publicKey(): ?string
    {
        return 'pk_test_fake';
    }
}

class PaymentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }

    private function enableStripe(): FakeStripeGateway
    {
        Setting::set('gateway_provider', 'stripe');
        Setting::set('stripe_secret_key', Crypt::encryptString('sk_test_fake'));
        Setting::set('stripe_public_key', Crypt::encryptString('pk_test_fake'));

        $fake = new FakeStripeGateway;
        $this->app->instance(StripeGateway::class, $fake);

        return $fake;
    }

    private function openInvoiceFor(User $user, string $studentNumber = 'S-LIFE-1'): Invoice
    {
        $student = Student::create([
            'student_number' => $studentNumber,
            'first_name' => 'Life',
            'last_name' => 'Cycle',
            'status' => 'active',
            'user_id' => $user->id,
        ]);

        $suffix = str_replace('S-LIFE-', '', $studentNumber);
        $year = AcademicYear::create([
            'name' => '2025/2026-'.$suffix,
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester '.$suffix,
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
        $plan = FeePlan::create([
            'name' => 'Annual Tuition '.$suffix,
            'amount' => 4500,
            'is_active' => true,
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('student-fee-plans.store'), [
                'student_id' => $student->id,
                'fee_plan_id' => $plan->id,
                'semester_id' => $semester->id,
            ]);

        return Invoice::where('student_id', $student->id)->firstOrFail();
    }

    private function student(): User
    {
        $user = User::factory()->create();
        $user->assignRole('student');

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_full_checkout_lifecycle_pays_the_invoice(): void
    {
        $this->seedAll();

        $fake = $this->enableStripe();
        $this->assertTrue($fake->isConfigured());

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // 1. Pay → redirected to the hosted checkout with the session recorded.
        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect('https://checkout.stripe.com/fake/cs_test_fake_123');

        $this->assertSame('cs_test_fake_123', $invoice->fresh()->gateway_ref);
        $this->assertSame('stripe', $invoice->fresh()->payment_method);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);

        // 2. Stripe returns the payer to the success URL → verified & settled.
        $this->actingAs($user)
            ->get(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('success');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('stripe', $invoice->fresh()->payment_method);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_stripe_embedded_checkout_returns_client_secret(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->postJson(route('payments.stripe-checkout', $invoice->id))
            ->assertOk()
            ->assertJsonPath('client_secret', 'cs_test_embedded_secret_123');

        $this->assertSame('cs_embedded_fake_123', $invoice->fresh()->gateway_ref);
        $this->assertSame('stripe', $invoice->fresh()->payment_method);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_stripe_embedded_checkout_enforces_ownership(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $owner = $this->student();
        $invoice = $this->openInvoiceFor($owner);
        $other = $this->student();

        $this->actingAs($other)
            ->postJson(route('payments.stripe-checkout', $invoice->id))
            ->assertForbidden();
    }

    public function test_stripe_embedded_checkout_blocks_paid_invoice(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);
        $invoice->markPaid('manual');

        $this->actingAs($user)
            ->postJson(route('payments.stripe-checkout', $invoice->id))
            ->assertStatus(422);
    }

    public function test_stripe_embedded_checkout_requires_configuration(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->postJson(route('payments.stripe-checkout', $invoice->id))
            ->assertStatus(422)
            ->assertJsonPath('error', 'Stripe is not configured.');
    }

    public function test_public_stripe_embedded_checkout_returns_client_secret(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->postJson($this->signedStripeCheckoutUrl($invoice))
            ->assertOk()
            ->assertJsonPath('client_secret', 'cs_test_embedded_secret_123');

        $this->assertSame('cs_embedded_fake_123', $invoice->fresh()->gateway_ref);
    }

    public function test_public_stripe_embedded_checkout_rejects_unsigned_request(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->postJson(route('payments.checkout-stripe', $invoice->id))
            ->assertForbidden();
    }

    public function test_checkout_page_exposes_publishable_key_when_stripe_configured(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->get($this->signedCheckoutUrl($invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Checkout')
                ->where('stripePublishableKey', 'pk_test_fake')
                ->where('paymentOptions.card.provider', 'stripe')
                ->where('stripeCheckoutUrl', fn (string $url) => str_contains($url, '/payments/checkout/'.$invoice->id.'/stripe')
                    && str_contains($url, 'signature='))
            );
    }

    public function test_unconfigured_stripe_gateway_blocks_payment(): void
    {
        $this->seedAll();

        $fake = $this->enableStripe();
        $fake->configured = false;

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_unconfirmed_checkout_leaves_invoice_pending(): void
    {
        $this->seedAll();

        $fake = $this->enableStripe();
        $fake->shouldConfirm = false;

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect('https://checkout.stripe.com/fake/cs_test_fake_123');

        $this->actingAs($user)
            ->get(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_stranger_cannot_settle_an_invoice_they_never_opened(): void
    {
        $this->seedAll();

        $this->enableStripe();

        $owner = $this->student();
        $invoice = $this->openInvoiceFor($owner);

        $attacker = $this->student();

        // The success route is public, but settling still requires the
        // gateway's server-side verification: this invoice was never opened
        // on Stripe (no gateway_ref), so the probe is redirected and the
        // invoice stays pending.
        $this->actingAs($attacker)
            ->get(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    // ----------------------------------------------------------------
    // PayTabs — the real gateway exercised against faked HTTP.
    // ----------------------------------------------------------------

    /**
     * Configure the PayTabs provider (encrypted server key) and fake the
     * two PayTabs endpoints the gateway calls. $queryResponse merges over
     * the default authorised query response so tests can simulate declines
     * or a mismatched transaction.
     */
    private function enablePayTabs(array $queryResponse = []): void
    {
        Setting::set('gateway_provider', 'paytabs');
        Setting::set('paytabs_profile_id', '123456');
        Setting::set('paytabs_server_key', Crypt::encryptString('SERVER_KEY_FAKE'));

        Http::fake([
            '*secure.paytabs.sa/payment/request*' => Http::response([
                'tran_ref' => 'TST1234567890',
                'tran_type' => 'Sale',
                'redirect_url' => 'https://secure.paytabs.sa/payment/page/FAKEPAGE123',
                'profileId' => '123456',
            ], 200),
            '*secure.paytabs.sa/payment/query*' => Http::response(array_merge([
                'tran_ref' => 'TST1234567890',
                'tran_type' => 'Sale',
                'cart_amount' => '4500.00',
                'profileId' => '123456',
                'payment_result' => [
                    'response_status' => 'A',
                    'response_message' => 'Authorised',
                ],
            ], $queryResponse), 200),
        ]);
    }

    public function test_paytabs_checkout_redirects_to_hosted_page_and_confirms_on_return(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // 1. Pay → redirected to the hosted payment page with the tran_ref recorded.
        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect('https://secure.paytabs.sa/payment/page/FAKEPAGE123');

        $this->assertSame('TST1234567890', $invoice->fresh()->gateway_ref);
        $this->assertSame('paytabs', $invoice->fresh()->payment_method);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);

        // 2. PayTabs POSTs the payer's browser back to the return URL
        //    (form-encoded, no CSRF token) → verified via the query API.
        $this->actingAs($user)
            ->post(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('success');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('paytabs', $invoice->fresh()->payment_method);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_paytabs_request_targets_mada_applepay_and_cards(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id));

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/payment/request')) {
                return false;
            }

            $payload = $request->data();

            return ($payload['tran_type'] ?? null) === 'sale'
                && ($payload['tran_class'] ?? null) === 'ecom'
                && ($payload['cart_currency'] ?? null) === 'SAR'
                && in_array('mada', $payload['payment_methods'] ?? [], true)
                && in_array('applepay', $payload['payment_methods'] ?? [], true)
                && in_array('creditcard', $payload['payment_methods'] ?? [], true)
                && ($payload['callback'] ?? null) === route('payments.paytabs-webhook');
        });
    }

    // ----------------------------------------------------------------
    // PayTabs IPN webhook — raw-body HMAC verification.
    // ----------------------------------------------------------------

    /**
     * Deliver a PayTabs IPN notification as PayTabs would: the exact raw JSON
     * body, signed with the server key, in the Signature header.
     *
     * @param  array<string, mixed>  $payload
     */
    private function deliverPayTabsWebhook(array $payload, bool $withSignature = true): TestResponse
    {
        $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $server = ['CONTENT_TYPE' => 'application/json'];

        if ($withSignature) {
            $server['HTTP_Signature'] = hash_hmac('sha256', $jsonBody, 'SERVER_KEY_FAKE');
        }

        return $this->call('POST', route('payments.paytabs-webhook'), [], [], [], $server, $jsonBody);
    }

    /**
     * Start a PayTabs checkout for a fresh invoice so the webhook has a
     * gateway_ref to match.
     */
    private function openedPayTabsInvoice(User $user): Invoice
    {
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id));

        return $invoice->fresh();
    }

    public function test_paytabs_webhook_settles_invoice_with_valid_signature(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);

        $response = $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $invoice->invoice_number,
            'payment_result' => [
                'response_status' => 'A',
                'response_message' => 'Authorised',
            ],
        ]);

        $response->assertOk();
        $this->assertSame('ok', $response->json('status'));
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('paytabs', $invoice->fresh()->payment_method);

        // One "paid" audit event — the webhook is the transition.
        $this->assertSame(1, AuditLog::where('event', 'paid')->where('auditable_type', Invoice::class)->count());
    }

    public function test_paytabs_webhook_with_invalid_signature_is_ignored(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);

        $jsonBody = json_encode([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $invoice->invoice_number,
            'payment_result' => ['response_status' => 'A'],
        ]);

        $this->call('POST', route('payments.paytabs-webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Signature' => 'forged-signature',
        ], $jsonBody)->assertOk();

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_paytabs_webhook_without_signature_is_ignored(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);

        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $invoice->invoice_number,
            'payment_result' => ['response_status' => 'A'],
        ], withSignature: false)->assertOk();

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_paytabs_webhook_declined_payment_is_not_settled(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);

        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $invoice->invoice_number,
            'payment_result' => ['response_status' => 'D'],
        ])->assertOk();

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_paytabs_webhook_for_unknown_transaction_is_ignored(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);

        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST9999999999',
            'cart_id' => 'INV-UNKNOWN',
            'payment_result' => ['response_status' => 'A'],
        ])->assertOk();

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_paytabs_webhook_does_not_double_settle_after_return_flow(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);

        // Webhook settles first (payer never returned to the browser flow).
        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $invoice->invoice_number,
            'payment_result' => ['response_status' => 'A'],
        ])->assertOk();
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        // The payer's browser then lands back on the return URL — the
        // gateway re-confirms, but nothing may be re-settled or re-announced.
        $this->actingAs($user)
            ->post(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'));

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(1, AuditLog::where('event', 'paid')->where('auditable_type', Invoice::class)->count());
    }

    public function test_every_webhook_delivery_is_recorded_with_its_outcome(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openedPayTabsInvoice($user);
        $number = $invoice->invoice_number;

        // 1. Valid, authorised → settled.
        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $number,
            'payment_result' => ['response_status' => 'A'],
        ])->assertOk();

        // 2. Forged signature → rejected, but still recorded.
        $jsonBody = json_encode([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $number,
            'payment_result' => ['response_status' => 'A'],
        ]);
        $this->call('POST', route('payments.paytabs-webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Signature' => 'forged-signature',
        ], $jsonBody)->assertOk();

        // 3. No signature header at all.
        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $number,
            'payment_result' => ['response_status' => 'A'],
        ], withSignature: false)->assertOk();

        // 4. Declined → not settled, recorded as not_authorised.
        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST1234567890',
            'cart_id' => $number,
            'payment_result' => ['response_status' => 'D'],
        ])->assertOk();

        // 5. A transaction we never created.
        $this->deliverPayTabsWebhook([
            'tran_ref' => 'TST9999999999',
            'cart_id' => 'INV-UNKNOWN',
            'payment_result' => ['response_status' => 'A'],
        ])->assertOk();

        $byStatus = fn (string $status): int => WebhookDelivery::where('status', $status)->count();
        $this->assertSame(1, $byStatus('ok'));
        $this->assertSame(1, $byStatus('invalid_signature'));
        $this->assertSame(1, $byStatus('missing_signature'));
        $this->assertSame(1, $byStatus('not_authorised'));
        $this->assertSame(1, $byStatus('unknown_transaction'));

        // The settled delivery carries the resolution details.
        $delivery = WebhookDelivery::where('status', 'ok')->firstOrFail();
        $this->assertSame('TST1234567890', $delivery->tran_ref);
        $this->assertSame($number, $delivery->cart_id);
        $this->assertSame($number, $delivery->invoice_number);
        $this->assertSame('paytabs', $delivery->provider);

        // Rejected deliveries keep the payload ids for matching but no invoice.
        $this->assertNull(WebhookDelivery::where('status', 'unknown_transaction')->firstOrFail()->invoice_number);
    }

    public function test_gateway_screen_lists_recent_webhook_deliveries(): void
    {
        $this->seedAll();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // created_at is not fillable, so the ordering is pinned afterwards.
        $old = WebhookDelivery::create([
            'provider' => 'paytabs',
            'tran_ref' => 'TST-OLD',
            'invoice_number' => 'INV-1',
            'status' => 'ok',
        ]);
        $old->created_at = now()->subHour();
        $old->save();

        $new = WebhookDelivery::create([
            'provider' => 'paytabs',
            'tran_ref' => 'TST-NEW',
            'invoice_number' => 'INV-2',
            'status' => 'invalid_signature',
        ]);
        $new->created_at = now();
        $new->save();

        // A Moyasar row — the panel shows both providers, newest first.
        WebhookDelivery::create([
            'provider' => 'moyasar',
            'tran_ref' => 'pay_fake_1',
            'invoice_number' => 'INV-3',
            'status' => 'ok',
        ]);

        $this->actingAs($admin)
            ->get(route('gateway.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gateway/Edit')
                ->has('webhookDeliveries', 3)
                ->where('webhookDeliveries.0.provider', 'moyasar')
                ->where('webhookDeliveries.0.status', 'ok')
                ->where('webhookDeliveries.0.invoice_number', 'INV-3')
                ->where('webhookDeliveries.1.provider', 'paytabs')
                ->where('webhookDeliveries.1.status', 'invalid_signature')
                ->where('webhookDeliveries.1.invoice_number', 'INV-2')
                ->where('webhookDeliveries.2.provider', 'paytabs')
                ->where('webhookDeliveries.2.status', 'ok')
                ->where('webhookDeliveries.2.invoice_number', 'INV-1')
            );
    }

    public function test_gateway_connection_check_accepts_valid_moyasar_key(): void
    {
        $this->seedAll();

        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_ok'));
        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response(['invoices' => []], 200),
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('gateway.test'), ['provider' => 'moyasar'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Moyasar key accepted — checkout can start.');
    }

    public function test_gateway_connection_check_reports_invalid_moyasar_key(): void
    {
        $this->seedAll();

        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_bad'));
        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('gateway.test'), ['provider' => 'moyasar'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Moyasar rejected the payment request (HTTP 401) — the API credentials in Gateway settings may be invalid.');
    }

    public function test_gateway_connection_check_accepts_valid_paytabs_key(): void
    {
        $this->seedAll();

        Setting::set('paytabs_profile_id', '123456');
        Setting::set('paytabs_server_key', Crypt::encryptString('PT_SERVER_KEY'));
        // A "transaction not found" style answer still proves the key
        // authenticated — PayTabs only answers that after auth succeeds.
        Http::fake([
            '*secure.paytabs.sa/payment/query' => Http::response(['code' => 3, 'message' => 'Transaction not found'], 404),
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('gateway.test'), ['provider' => 'paytabs'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'PayTabs key accepted — checkout can start.');
    }

    public function test_gateway_connection_check_reports_invalid_paytabs_key(): void
    {
        $this->seedAll();

        Setting::set('paytabs_profile_id', '123456');
        Setting::set('paytabs_server_key', Crypt::encryptString('PT_SERVER_KEY_BAD'));
        Http::fake([
            '*secure.paytabs.sa/payment/query' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('gateway.test'), ['provider' => 'paytabs'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'PayTabs rejected the credentials (HTTP 401) — the server key or profile ID in Gateway settings may be invalid.');
    }

    public function test_gateway_connection_check_reports_stored_but_unreadable_key(): void
    {
        $this->seedAll();

        // A row exists but the ciphertext cannot decrypt (e.g. it was saved
        // under a different app key) — the message must say so, not pretend
        // the key is simply missing.
        Setting::set('stripe_secret_key', 'not-ciphertext');

        $this->actingAs($this->admin())
            ->postJson(route('gateway.test'), ['provider' => 'stripe'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'A Stripe key is stored but could not be read — re-enter it in the fields and save (it may have been saved under a different app key).');
    }

    public function test_gateway_screen_flags_undecryptable_stored_key_as_not_configured(): void
    {
        $this->seedAll();

        Setting::set('stripe_secret_key', 'not-ciphertext');
        Setting::set('stripe_public_key', 'not-ciphertext');

        // The banner must agree with the self-check: an undecryptable stored
        // key is NOT "configured".
        $this->actingAs($this->admin())
            ->get(route('gateway.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gateway/Edit')
                ->where('stripeConfigured', false)
            );
    }

    public function test_gateway_connection_check_rejects_unknown_provider(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->postJson(route('gateway.test'), ['provider' => 'paypal'])
            ->assertStatus(422);
    }

    public function test_gateway_connection_check_is_admin_only(): void
    {
        $this->seedAll();

        $accountant = User::factory()->create();
        $accountant->assignRole('accountant');

        $this->actingAs($accountant)
            ->postJson(route('gateway.test'), ['provider' => 'moyasar'])
            ->assertForbidden();
    }

    public function test_gateway_credential_set_is_encrypted_at_rest_and_active(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())
            ->post(route('gateway.credentials.store'), [
                'provider' => 'stripe',
                'label' => 'Production',
                'secret_key' => 'sk_live_123',
                'public_key' => 'pk_live_123',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $set = GatewayCredential::query()->where('provider', 'stripe')->first();

        $this->assertNotNull($set);
        $this->assertTrue($set->is_active); // the first set becomes active
        $this->assertSame('Production', $set->label);

        // Encrypted at rest: the raw column must not contain the plaintext key.
        $raw = DB::table('gateway_credentials')->where('id', $set->id)->value('credentials');
        $this->assertIsString($raw);
        $this->assertStringNotContainsString('sk_live_123', $raw);
        $this->assertStringNotContainsString('pk_live_123', $raw);

        // The encrypted cast decrypts the payload back on read.
        $this->assertSame('sk_live_123', $set->credentials['secret_key']);
        $this->assertSame('pk_live_123', $set->credentials['public_key']);
    }

    public function test_gateway_credential_sets_toggle_active_by_button(): void
    {
        $this->seedAll();

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('gateway.credentials.store'), [
            'provider' => 'stripe', 'label' => 'First', 'secret_key' => 'sk_test_1',
        ]);
        $this->actingAs($admin)->post(route('gateway.credentials.store'), [
            'provider' => 'stripe', 'label' => 'Second', 'secret_key' => 'sk_test_2',
        ]);

        $first = GatewayCredential::query()->where('provider', 'stripe')->where('label', 'First')->first();
        $second = GatewayCredential::query()->where('provider', 'stripe')->where('label', 'Second')->first();

        // Exactly one set is active at a time.
        $this->assertTrue($first->is_active);
        $this->assertFalse($second->is_active);

        // Toggle the other set active from the screen.
        $this->actingAs($admin)
            ->post(route('gateway.credentials.activate', $second->id))
            ->assertSessionHas('success');

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_gateway_self_check_uses_active_credential_set(): void
    {
        $this->seedAll();

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('gateway.credentials.store'), [
            'provider' => 'stripe', 'label' => 'Set A', 'secret_key' => 'sk_test_a',
        ]);
        $this->actingAs($admin)->post(route('gateway.credentials.store'), [
            'provider' => 'stripe', 'label' => 'Set B', 'secret_key' => 'sk_test_b',
        ]);

        // Make Set B active — the self-check must authenticate with ITS key.
        $second = GatewayCredential::query()->where('provider', 'stripe')->where('label', 'Set B')->first();
        $this->actingAs($admin)->post(route('gateway.credentials.activate', $second->id));

        Http::fake([
            '*api.stripe.com/v1/balance' => Http::response(['livemode' => false], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('gateway.test'), ['provider' => 'stripe'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.stripe.com/v1/balance'
                && str_contains($request->header('Authorization')[0] ?? '', base64_encode('sk_test_b:'));
        });
    }

    public function test_gateway_webhook_secret_comes_from_active_set(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())->post(route('gateway.credentials.store'), [
            'provider' => 'moyasar', 'label' => 'Webhooks', 'webhook_secret' => 'WH_FROM_SET',
        ]);

        $gateway = app(MoyasarGateway::class);

        $this->assertTrue($gateway->verifyWebhook(json_encode(['secret_token' => 'WH_FROM_SET'])));
        $this->assertFalse($gateway->verifyWebhook(json_encode(['secret_token' => 'WH_OTHER'])));
    }

    public function test_gateway_removing_active_set_promotes_newest(): void
    {
        $this->seedAll();

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('gateway.credentials.store'), [
            'provider' => 'paytabs', 'label' => 'Old', 'profile_id' => '111', 'server_key' => 'K1',
        ]);
        $this->actingAs($admin)->post(route('gateway.credentials.store'), [
            'provider' => 'paytabs', 'label' => 'New', 'profile_id' => '222', 'server_key' => 'K2',
        ]);

        $old = GatewayCredential::query()->where('provider', 'paytabs')->where('label', 'Old')->first();
        $new = GatewayCredential::query()->where('provider', 'paytabs')->where('label', 'New')->first();

        // Old is the active (first) set. Removing it promotes New.
        $this->actingAs($admin)
            ->delete(route('gateway.credentials.destroy', $old->id))
            ->assertSessionHas('success');

        $this->assertNull($old->fresh());
        $this->assertTrue($new->fresh()->is_active);
    }

    public function test_gateway_edit_lists_saved_credential_sets_without_values(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())->post(route('gateway.credentials.store'), [
            'provider' => 'stripe', 'label' => 'Live', 'secret_key' => 'sk_live_sec', 'public_key' => 'pk_live_pub',
        ]);

        $this->actingAs($this->admin())
            ->get(route('gateway.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gateway/Edit')
                ->has('credentials', 1)
                ->where('credentials.0.provider', 'stripe')
                ->where('credentials.0.label', 'Live')
                ->where('credentials.0.is_active', true)
                ->where('credentials.0.readable', true)
                ->where('credentials.0.fields', ['secret_key', 'public_key'])
            );
    }

    public function test_gateway_clear_keys_removes_credential_sets_too(): void
    {
        $this->seedAll();

        $this->actingAs($this->admin())->post(route('gateway.credentials.store'), [
            'provider' => 'stripe', 'label' => 'Live', 'secret_key' => 'sk_live_sec',
        ]);
        Setting::set('stripe_secret_key', Crypt::encryptString('sk_legacy'));

        $this->actingAs($this->admin())
            ->delete(route('gateway.clear-keys'))
            ->assertSessionHas('success');

        $this->assertSame(0, GatewayCredential::count());
        $this->assertNull(Setting::get('stripe_secret_key'));
    }

    public function test_gateway_credential_routes_are_admin_only(): void
    {
        $this->seedAll();

        $accountant = User::factory()->create();
        $accountant->assignRole('accountant');

        $this->actingAs($accountant)
            ->post(route('gateway.credentials.store'), [
                'provider' => 'stripe', 'secret_key' => 'sk_test_x',
            ])
            ->assertForbidden();
    }

    /**
     * Start a Moyasar checkout (card) for a fresh invoice so the webhook has
     * a gateway_ref to match.
     */
    private function openedMoyasarInvoice(User $user): Invoice
    {
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'card']);

        return $invoice->fresh();
    }

    /**
     * Deliver a Moyasar webhook envelope as a raw POST (no CSRF — the
     * endpoint is public; authenticity rests on the in-body secret_token).
     *
     * @param  array<string, mixed>  $payload
     */
    private function deliverMoyasarWebhook(array $payload): TestResponse
    {
        return $this->call('POST', route('payments.moyasar-webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
    }

    public function test_moyasar_webhook_settles_invoice_with_valid_secret(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        Setting::set('moyasar_webhook_secret', Crypt::encryptString('WH_SECRET_FAKE'));

        $user = $this->student();
        $invoice = $this->openedMoyasarInvoice($user);

        $this->deliverMoyasarWebhook([
            'id' => 'wh_fake_1',
            'type' => 'payment_paid',
            'secret_token' => 'WH_SECRET_FAKE',
            'data' => [
                'id' => 'pay_fake_1',
                'status' => 'paid',
                'amount' => 450000,
                'currency' => 'SAR',
                'invoice_id' => $invoice->gateway_ref,
            ],
        ])
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('moyasar', $invoice->fresh()->payment_method);

        // One "paid" audit event — the webhook is the transition.
        $this->assertSame(1, AuditLog::where('event', 'paid')->where('auditable_type', Invoice::class)->count());

        // The delivery is recorded with the resolution details.
        $delivery = WebhookDelivery::where('status', 'ok')->where('provider', 'moyasar')->firstOrFail();
        $this->assertSame('pay_fake_1', $delivery->tran_ref);
        $this->assertSame($invoice->invoice_number, $delivery->invoice_number);
    }

    public function test_moyasar_webhook_with_wrong_secret_is_ignored(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        Setting::set('moyasar_webhook_secret', Crypt::encryptString('WH_SECRET_FAKE'));

        $user = $this->student();
        $invoice = $this->openedMoyasarInvoice($user);

        $this->deliverMoyasarWebhook([
            'id' => 'wh_fake_1',
            'type' => 'payment_paid',
            'secret_token' => 'WRONG_SECRET',
            'data' => [
                'id' => 'pay_fake_1',
                'status' => 'paid',
                'amount' => 450000,
                'currency' => 'SAR',
                'invoice_id' => $invoice->gateway_ref,
            ],
        ])
            ->assertOk()
            ->assertJson(['status' => 'ignored']);

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
        $this->assertSame(1, WebhookDelivery::where('status', 'invalid_secret')->where('provider', 'moyasar')->count());
    }

    public function test_moyasar_webhook_failed_payment_is_not_settled(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        Setting::set('moyasar_webhook_secret', Crypt::encryptString('WH_SECRET_FAKE'));

        $user = $this->student();
        $invoice = $this->openedMoyasarInvoice($user);

        $this->deliverMoyasarWebhook([
            'id' => 'wh_fake_1',
            'type' => 'payment_failed',
            'secret_token' => 'WH_SECRET_FAKE',
            'data' => [
                'id' => 'pay_fake_1',
                'status' => 'failed',
                'amount' => 450000,
                'currency' => 'SAR',
                'invoice_id' => $invoice->gateway_ref,
            ],
        ])
            ->assertOk()
            ->assertJson(['status' => 'not_paid']);

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
        $this->assertSame(1, WebhookDelivery::where('status', 'not_paid')->where('provider', 'moyasar')->count());
    }

    public function test_moyasar_webhook_for_unknown_invoice_is_ignored(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        Setting::set('moyasar_webhook_secret', Crypt::encryptString('WH_SECRET_FAKE'));

        $user = $this->student();
        $this->openedMoyasarInvoice($user);

        $this->deliverMoyasarWebhook([
            'id' => 'wh_fake_1',
            'type' => 'payment_paid',
            'secret_token' => 'WH_SECRET_FAKE',
            'data' => [
                'id' => 'pay_fake_1',
                'status' => 'paid',
                'amount' => 450000,
                'currency' => 'SAR',
                'invoice_id' => 'inv_nope',
            ],
        ])
            ->assertOk()
            ->assertJson(['status' => 'ignored']);

        $this->assertSame(1, WebhookDelivery::where('status', 'unknown_transaction')->where('provider', 'moyasar')->count());
    }

    public function test_moyasar_webhook_amount_mismatch_is_not_settled(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        Setting::set('moyasar_webhook_secret', Crypt::encryptString('WH_SECRET_FAKE'));

        $user = $this->student();
        $invoice = $this->openedMoyasarInvoice($user);

        $this->deliverMoyasarWebhook([
            'id' => 'wh_fake_1',
            'type' => 'payment_paid',
            'secret_token' => 'WH_SECRET_FAKE',
            'data' => [
                'id' => 'pay_fake_1',
                'status' => 'paid',
                'amount' => 1,
                'currency' => 'SAR',
                'invoice_id' => $invoice->gateway_ref,
            ],
        ])
            ->assertOk()
            ->assertJson(['status' => 'ignored']);

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
        $this->assertSame(1, WebhookDelivery::where('status', 'amount_mismatch')->where('provider', 'moyasar')->count());
    }

    public function test_moyasar_webhook_does_not_double_settle_after_return_flow(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        Setting::set('moyasar_webhook_secret', Crypt::encryptString('WH_SECRET_FAKE'));

        $user = $this->student();
        $invoice = $this->openedMoyasarInvoice($user);

        $payload = [
            'id' => 'wh_fake_1',
            'type' => 'payment_paid',
            'secret_token' => 'WH_SECRET_FAKE',
            'data' => [
                'id' => 'pay_fake_1',
                'status' => 'paid',
                'amount' => 450000,
                'currency' => 'SAR',
                'invoice_id' => $invoice->gateway_ref,
            ],
        ];

        // Webhook settles first (payer never returned to the browser flow).
        $this->deliverMoyasarWebhook($payload)->assertJson(['status' => 'ok']);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        // The payer's browser then lands back on the return URL — the
        // gateway re-confirms, but nothing may be re-settled or re-announced.
        $this->actingAs($user)
            ->get(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'));

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(1, AuditLog::where('event', 'paid')->where('auditable_type', Invoice::class)->count());
    }

    public function test_gateway_update_saves_moyasar_webhook_secret_encrypted(): void
    {
        $this->seedAll();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->put(route('gateway.update'), [
                'gateway_provider' => 'moyasar',
                'moyasar_secret_key' => 'sk_live_123',
                'moyasar_webhook_secret' => 'wh_secret_123',
            ])
            ->assertRedirect(route('gateway.edit'));

        $raw = DB::table('site_settings')->where('key', 'moyasar_webhook_secret')->value('value');
        $this->assertNotNull($raw);
        $this->assertNotSame('wh_secret_123', $raw); // encrypted at rest
        $this->assertSame('wh_secret_123', Crypt::decryptString($raw));

        // The screen reflects it as configured without exposing the value.
        $this->actingAs($admin)
            ->get(route('gateway.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gateway/Edit')
                ->where('moyasarWebhookConfigured', true)
            );
    }

    public function test_paytabs_declined_payment_leaves_invoice_pending(): void
    {
        $this->seedAll();
        $this->enablePayTabs([
            'payment_result' => [
                'response_status' => 'D',
                'response_message' => 'Declined',
            ],
        ]);

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id));

        $this->actingAs($user)
            ->post(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_paytabs_query_for_a_different_transaction_is_not_confirmed(): void
    {
        $this->seedAll();
        $this->enablePayTabs([
            'tran_ref' => 'TST9999999999',
            'profileId' => '123456',
        ]);

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id));

        $this->actingAs($user)
            ->post(route('payments.success', $invoice->id))
            ->assertSessionHas('error');

        // The queried tran_ref does not match what we stored — never settle.
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_unconfigured_paytabs_gateway_blocks_payment(): void
    {
        $this->seedAll();

        Setting::set('gateway_provider', 'paytabs');
        // No profile id / server key stored → not configured.

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    // ----------------------------------------------------------------
    // Moyasar — the real gateway exercised against faked HTTP.
    // ----------------------------------------------------------------

    /**
     * Configure the Moyasar provider (encrypted secret key) and fake both
     * Moyasar endpoints: POST /v1/invoices (create) and GET /v1/invoices/{id}
     * (verify). $fetchOverrides merges over the default paid invoice response
     * so tests can simulate unpaid or mismatched invoices.
     */
    private function enableMoyasar(array $fetchOverrides = []): void
    {
        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_moyasar'));

        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response([
                'id' => 'inv_fake_123',
                'status' => 'initiated',
                'amount' => 450000,
                'currency' => 'SAR',
                'url' => 'https://checkout.moyasar.com/invoices/inv_fake_123?lang=en',
            ], 201),
            '*api.moyasar.com/v1/invoices/*' => Http::response(array_merge([
                'id' => 'inv_fake_123',
                'status' => 'paid',
                'amount' => 450000,
                'currency' => 'SAR',
            ], $fetchOverrides), 200),
        ]);
    }

    public function test_moyasar_checkout_creates_hosted_invoice_and_confirms_on_return(): void
    {
        $this->seedAll();
        $this->enableMoyasar();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // 1. Pay by card → redirected to the hosted invoice with its id recorded.
        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'card'])
            ->assertRedirect('https://checkout.moyasar.com/invoices/inv_fake_123?lang=en');

        $this->assertSame('inv_fake_123', $invoice->fresh()->gateway_ref);
        $this->assertSame('moyasar', $invoice->fresh()->payment_method);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);

        // 2. Moyasar redirects the payer back to the success URL → fetched & settled.
        $this->actingAs($user)
            ->get(route('payments.success', $invoice->id))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('success');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('moyasar', $invoice->fresh()->payment_method);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_moyasar_create_payload_uses_halalas_and_success_url(): void
    {
        $this->seedAll();
        $this->enableMoyasar();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'card']);

        Http::assertSent(function ($request) {
            if ($request->method() !== 'POST' || ! str_contains($request->url(), '/v1/invoices')) {
                return false;
            }

            $payload = $request->data();

            return ($payload['amount'] ?? null) === 450000
                && ($payload['currency'] ?? null) === 'SAR'
                && str_contains((string) ($payload['success_url'] ?? ''), route('payments.success', 1));
        });
    }

    public function test_moyasar_unpaid_invoice_leaves_payment_pending(): void
    {
        $this->seedAll();
        $this->enableMoyasar(['status' => 'initiated']);

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'card']);

        $this->actingAs($user)
            ->get(route('payments.success', $invoice->id))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_moyasar_amount_mismatch_is_not_confirmed(): void
    {
        $this->seedAll();
        $this->enableMoyasar(['amount' => 450001]);

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'card']);

        $this->actingAs($user)
            ->get(route('payments.success', $invoice->id))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_unconfigured_moyasar_blocks_payment(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'card'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_unknown_payment_method_is_rejected(): void
    {
        $this->seedAll();
        $this->enableMoyasar();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id), ['method' => 'crypto'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_card_routes_to_moyasar_and_applepay_to_paytabs(): void
    {
        $this->seedAll();

        // Both providers configured + faked — card must go to Moyasar, Apple
        // Pay to PayTabs, on the same checkout screen.
        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_moyasar'));
        Setting::set('paytabs_profile_id', '123456');
        Setting::set('paytabs_server_key', Crypt::encryptString('SERVER_KEY_FAKE'));

        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response([
                'id' => 'inv_fake_123',
                'status' => 'initiated',
                'amount' => 450000,
                'currency' => 'SAR',
                'url' => 'https://checkout.moyasar.com/invoices/inv_fake_123',
            ], 201),
            '*api.moyasar.com/v1/invoices/*' => Http::response([
                'id' => 'inv_fake_123',
                'status' => 'paid',
                'amount' => 450000,
                'currency' => 'SAR',
            ], 200),
            '*secure.paytabs.sa/payment/request*' => Http::response([
                'tran_ref' => 'TST1234567890',
                'tran_type' => 'Sale',
                'redirect_url' => 'https://secure.paytabs.sa/payment/page/FAKEPAGE123',
                'profileId' => '123456',
            ], 200),
            '*secure.paytabs.sa/payment/query*' => Http::response([
                'tran_ref' => 'TST1234567890',
                'tran_type' => 'Sale',
                'cart_amount' => '4500.00',
                'profileId' => '123456',
                'payment_result' => [
                    'response_status' => 'A',
                    'response_message' => 'Authorised',
                ],
            ], 200),
        ]);

        // Card → Moyasar (owned by the first user).
        $cardUser = $this->student();
        $cardInvoice = $this->openInvoiceFor($cardUser);
        $this->actingAs($cardUser)
            ->post(route('payments.pay', $cardInvoice->id), ['method' => 'card'])
            ->assertRedirect('https://checkout.moyasar.com/invoices/inv_fake_123');
        $this->assertSame('moyasar', $cardInvoice->fresh()->payment_method);

        // Apple Pay → PayTabs (a second student, since one user owns one student).
        $appleUser = $this->student();
        $appleInvoice = $this->openInvoiceFor($appleUser, 'S-LIFE-2');
        $this->actingAs($appleUser)
            ->post(route('payments.pay', $appleInvoice->id), ['method' => 'applepay'])
            ->assertRedirect('https://secure.paytabs.sa/payment/page/FAKEPAGE123');
        $this->assertSame('paytabs', $appleInvoice->fresh()->payment_method);

        // Both settle via their own confirm paths.
        $this->actingAs($cardUser)->get(route('payments.success', $cardInvoice->id));
        $this->actingAs($appleUser)->post(route('payments.success', $appleInvoice->id));

        $this->assertSame(Invoice::STATUS_PAID, $cardInvoice->fresh()->status);
        $this->assertSame(Invoice::STATUS_PAID, $appleInvoice->fresh()->status);
    }

    public function test_paytabs_region_switches_the_api_host(): void
    {
        $this->seedAll();

        Setting::set('gateway_provider', 'paytabs');
        Setting::set('paytabs_profile_id', '123456');
        Setting::set('paytabs_server_key', Crypt::encryptString('SERVER_KEY_FAKE'));
        Setting::set('paytabs_region', 'egypt');

        Http::fake([
            '*secure-egypt.paytabs.com/payment/request*' => Http::response([
                'tran_ref' => 'TST1234567890',
                'tran_type' => 'Sale',
                'redirect_url' => 'https://secure-egypt.paytabs.com/payment/page/FAKEPAGE123',
                'profileId' => '123456',
            ], 200),
            '*secure-egypt.paytabs.com/payment/query*' => Http::response([
                'tran_ref' => 'TST1234567890',
                'tran_type' => 'Sale',
                'cart_amount' => '4500.00',
                'profileId' => '123456',
                'payment_result' => [
                    'response_status' => 'A',
                    'response_message' => 'Authorised',
                ],
            ], 200),
        ]);

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // Checkout and confirmation both talk to the region host.
        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect('https://secure-egypt.paytabs.com/payment/page/FAKEPAGE123');

        $this->actingAs($user)
            ->post(route('payments.success', $invoice->id))
            ->assertSessionHas('success');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'secure-egypt.paytabs.com/payment/request'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'secure-egypt.paytabs.com/payment/query'));
    }

    public function test_paytabs_region_defaults_to_ksa_host(): void
    {
        $this->seedAll();
        $this->enablePayTabs();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id));

        Http::assertSent(fn ($request) => str_contains($request->url(), 'secure.paytabs.sa/payment/request'));
    }

    public function test_payment_index_exposes_both_methods_when_configured(): void
    {
        $this->seedAll();
        $this->enableMoyasar();
        $this->enablePayTabs();

        $user = $this->student();
        $this->openInvoiceFor($user);

        // enablePayTabs ran last, replacing the fake stack — both gateways
        // are configured, so the index advertises card (Moyasar) + Apple Pay
        // (PayTabs) regardless of which Http fake is installed.
        $this->actingAs($user)
            ->get(route('payments.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('paymentOptions.card.provider', 'moyasar')
                ->where('paymentOptions.applepay.provider', 'paytabs')
            );
    }

    // ---------- Signed payment (checkout) links ----------

    private function signedCheckoutUrl(Invoice $invoice, ?\DateTimeInterface $expiresAt = null): string
    {
        return URL::temporarySignedRoute(
            'payments.checkout',
            $expiresAt ?? now()->addDays(7),
            ['invoice' => $invoice->id],
        );
    }

    private function signedStripeCheckoutUrl(Invoice $invoice): string
    {
        return URL::temporarySignedRoute(
            'payments.checkout-stripe',
            now()->addDays(7),
            ['invoice' => $invoice->id],
        );
    }

    public function test_owner_can_generate_a_payment_link(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->actingAs($user)
            ->postJson(route('payments.checkout-link', $invoice->id))
            ->assertOk()
            ->assertJson(fn (AssertableJson $json) => $json
                ->where('url', fn (string $link) => str_contains($link, '/payments/checkout/'.$invoice->id)
                    && str_contains($link, 'signature='))
            );
    }

    public function test_non_owner_cannot_generate_a_payment_link(): void
    {
        $this->seedAll();

        $owner = $this->student();
        $invoice = $this->openInvoiceFor($owner);
        $other = $this->student();

        $this->actingAs($other)
            ->post(route('payments.checkout-link', $invoice->id))
            ->assertForbidden();
    }

    public function test_public_checkout_page_renders_invoice_for_valid_link(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // Guest — no session, no CSRF token; the signature is the key.
        $this->get($this->signedCheckoutUrl($invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Checkout')
                ->where('invoice.invoice_number', $invoice->invoice_number)
                ->where('invoice.amount', 4500)
                ->where('invoice.due_date', $invoice->due_date?->format('d M Y'))
                ->where('status', 'pending')
            );
    }

    public function test_public_checkout_page_rejects_tampered_or_expired_links(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // Tampered signature.
        $tampered = $this->signedCheckoutUrl($invoice).'x';
        $this->get($tampered)->assertForbidden();

        // Expired link.
        $expired = $this->signedCheckoutUrl($invoice, now()->subMinute());
        $this->get($expired)->assertForbidden();
    }

    public function test_public_checkout_pay_starts_the_gateway_checkout(): void
    {
        $this->seedAll();
        $this->enableMoyasar();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        $this->post($this->signedCheckoutUrl($invoice), ['method' => 'card'])
            ->assertRedirect('https://checkout.moyasar.com/invoices/inv_fake_123?lang=en');

        $this->assertSame('inv_fake_123', $invoice->fresh()->gateway_ref);
        $this->assertSame('moyasar', $invoice->fresh()->payment_method);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_public_checkout_pay_blocks_test_mode(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // No gateway configured → manual provider must not record a payment
        // from an unsigned guest; the link page explains instead.
        $this->from($this->signedCheckoutUrl($invoice))
            ->post($this->signedCheckoutUrl($invoice))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_public_checkout_pay_blocks_paid_invoice(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);
        $invoice->markPaid('manual');

        $this->from($this->signedCheckoutUrl($invoice))
            ->post($this->signedCheckoutUrl($invoice), ['method' => 'card'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
    }

    public function test_public_checkout_page_shows_paid_state(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);
        $invoice->markPaid('manual');

        $this->get($this->signedCheckoutUrl($invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Checkout')
                ->where('status', 'paid')
            );
    }

    public function test_public_checkout_pay_surfaces_rejected_credentials(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_bad'));
        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->from($this->signedCheckoutUrl($invoice))
            ->post($this->signedCheckoutUrl($invoice), ['method' => 'card'])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Moyasar rejected the payment request (HTTP 401)')
                && str_contains($message, 'credentials'));

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_public_checkout_pay_surfaces_network_failure(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_bad'));
        Http::fake([
            '*api.moyasar.com/*' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $this->from($this->signedCheckoutUrl($invoice))
            ->post($this->signedCheckoutUrl($invoice), ['method' => 'card'])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Could not reach Moyasar'));

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_public_checkout_pay_surfaces_unexpected_response(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_bad'));
        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response(['id' => 'inv_fake_123'], 201),
        ]);

        $this->from($this->signedCheckoutUrl($invoice))
            ->post($this->signedCheckoutUrl($invoice), ['method' => 'card'])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Moyasar returned an unexpected response'));

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_authenticated_pay_surfaces_rejected_credentials(): void
    {
        $this->seedAll();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        Setting::set('moyasar_secret_key', Crypt::encryptString('sk_test_bad'));
        Http::fake([
            '*api.moyasar.com/v1/invoices' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->actingAs($user)
            ->from(route('payments.index'))
            ->post(route('payments.pay', $invoice->id), ['method' => 'card'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Moyasar rejected the payment request (HTTP 401)'));

        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
    }

    public function test_guest_return_settles_through_public_success(): void
    {
        $this->seedAll();
        $this->enableStripe();

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);

        // The guest paid via the signed link → the checkout was opened on the
        // gateway (gateway_ref recorded). Stripe then returns the *guest* to
        // the now-public success route: server-side confirm settles it and the
        // guest is sent back to the signed checkout page.
        $this->actingAs($user)
            ->post(route('payments.pay', $invoice->id))
            ->assertRedirect('https://checkout.stripe.com/fake/cs_test_fake_123');

        auth()->logout();

        $this->get(route('payments.success', $invoice->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame('stripe', $invoice->fresh()->payment_method);
    }

    public function test_deleting_an_invoice_prunes_its_payment_notifications(): void
    {
        $this->seedAll();

        $finance = User::factory()->create();
        $finance->assignRole('accountant'); // finance.view

        $user = $this->student();
        $invoice = $this->openInvoiceFor($user);
        $invoice->markPaid('moyasar');

        // Settling rings the finance bell once, linking to the invoice.
        PaymentNotifier::settled($invoice);
        $this->assertSame(1, $finance->notifications()->count());
        $this->assertStringContainsString(
            '/invoices/'.$invoice->id,
            (string) $finance->notifications()->first()->data['url'],
        );

        // Deleting the invoice prunes the now-dead notification so the bell
        // never links to a 404.
        $invoice->delete();
        $this->assertSame(0, $finance->notifications()->count());
    }
}
