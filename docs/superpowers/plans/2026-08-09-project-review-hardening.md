# Project Review and Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Remove the unsafe manual self-payment path, add repeatable CI quality gates, and deliver an evidence-based business review of the application.

**Architecture:** Keep the existing Laravel/Inertia modular monolith. Put the developer-only manual payment capability behind an explicit configuration flag and a non-production environment check, expose that capability to the payment page, and retain finance-staff offline settlement through the existing invoice action. Add a single GitHub Actions workflow that mirrors the verified local PHP and frontend checks.

**Tech Stack:** PHP 8.3, Laravel 13, PHPUnit 12, React 18, TypeScript, Inertia 2, Vite 8, GitHub Actions, PowerPoint via `@oai/artifact-tool`.

## Global Constraints

- Preserve the existing modular-monolith architecture and payment-gateway abstractions.
- Manual self-service payment must default to disabled and must never operate in production.
- Finance staff must retain the existing `invoices.mark-paid` offline-payment flow.
- API latency target: p50 at most 100 ms, p95 at most 300 ms, p99 at most 750 ms.
- Frontend target on mobile 4G: LCP at most 2.5 s, INP at most 200 ms, CLS at most 0.1.
- Availability target: at least 99.9% monthly uptime.
- Preserve the Business Review reference deck's layouts, masters, typography, geometry, and recurring chrome.

---

### Task 1: Fail-closed manual self-payment

**Files:**
- Create: `config/payments.php`
- Modify: `.env.example`
- Modify: `app/Http/Controllers/PaymentController.php`
- Modify: `resources/js/Pages/Payments/Index.tsx`
- Modify: `tests/Feature/FinanceTest.php`
- Modify: `tests/Feature/AuditLogTest.php`

**Interfaces:**
- Consumes: `PaymentGatewayManager::make()->provider()` and Laravel's environment/config services.
- Produces: `PaymentController::manualSelfServiceEnabled(): bool` and the Inertia prop `manualSelfServiceEnabled: boolean`.

- [x] **Step 1: Write the failing production-safety test**

```php
public function test_manual_gateway_does_not_allow_student_to_mark_invoice_paid_by_default(): void
{
    $this->seedAll();
    $student = $this->student();
    $user = $this->userWithRole('student');
    $student->update(['user_id' => $user->id]);
    $invoice = Invoice::createWithNumber([
        'student_id' => $student->id,
        'amount' => 500,
        'status' => Invoice::STATUS_PENDING,
    ]);

    $this->actingAs($user)
        ->post(route('payments.pay', $invoice))
        ->assertRedirect(route('payments.index'))
        ->assertSessionHas('error');

    $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);
}
```

- [x] **Step 2: Run the focused test and verify the unsafe current behavior fails it**

Run: `php artisan test tests/Feature/FinanceTest.php --filter=manual_gateway_does_not_allow`

Expected: FAIL because the current controller marks the invoice paid.

- [x] **Step 3: Add explicit, production-safe configuration**

```php
<?php

return [
    'allow_manual_self_service' => env('PAYMENTS_ALLOW_MANUAL_SELF_SERVICE', false),
];
```

Add `PAYMENTS_ALLOW_MANUAL_SELF_SERVICE=false` to `.env.example` with a developer/demo-only warning.

- [x] **Step 4: Gate manual settlement and publish the UI capability**

```php
private function manualSelfServiceEnabled(): bool
{
    return (bool) config('payments.allow_manual_self_service', false)
        && app()->environment(['local', 'testing']);
}
```

Add `manualSelfServiceEnabled` to the payment-page props. In `pay()`, return an error without changing the invoice when the selected provider is `manual` and the helper is false.

- [x] **Step 5: Make the payment page fail closed**

Extend `IndexProps` with `manualSelfServiceEnabled: boolean`. Show the test-mode disclosure and `Pay Now` only when that prop is true; otherwise show “Online payment is not configured. Contact the school to pay.”

- [x] **Step 6: Preserve explicit test-mode coverage**

At the start of the two existing Finance tests and the Audit Log test that intentionally exercise direct manual self-payment, set:

```php
config()->set('payments.allow_manual_self_service', true);
```

- [x] **Step 7: Verify the payment slice**

Run: `php artisan test tests/Feature/FinanceTest.php tests/Feature/AuditLogTest.php tests/Feature/PaymentLifecycleTest.php`

Expected: all payment and audit tests pass, including the new default-deny test.

### Task 2: Add continuous integration quality gates

**Files:**
- Create: `.github/workflows/ci.yml`

**Interfaces:**
- Consumes: Composer lockfile, npm lockfile, PHPUnit configuration, Pint, and the existing `npm run build` script.
- Produces: a GitHub Actions `quality` job for pushes and pull requests.

- [x] **Step 1: Add the CI workflow**

```yaml
name: CI

on:
  push:
  pull_request:

jobs:
  quality:
    runs-on: ubuntu-latest
    timeout-minutes: 20
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          coverage: none
      - uses: actions/setup-node@v4
        with:
          node-version: '22'
          cache: npm
      - run: composer install --no-interaction --prefer-dist --no-progress
      - run: npm ci
      - run: cp .env.example .env && php artisan key:generate
      - run: vendor/bin/pint --test
      - run: php artisan test
      - run: npm run build
```

- [x] **Step 2: Validate the workflow definition locally**

Parse `.github/workflows/ci.yml` with the bundled YAML library and confirm the `quality` job contains style, PHP test, and frontend build steps.

- [x] **Step 3: Re-run the equivalent local gates**

Run: `php vendor/bin/pint --test`, `php artisan test`, and `npm run build`.

Expected: all commands exit successfully.

### Task 3: Produce the Business Review artifact

**Files:**
- Read unchanged: `C:/Users/moham/.codex/plugins/cache/openai-curated-remote/openai-templates/0.1.1/skills/artifact-template-business-review/assets/reference.pptx`
- Create: `artifacts/al-noor-project-business-review.pptx`

**Interfaces:**
- Consumes: verified repository metrics, audit findings, implemented diffs, test/build results, and the retained Business Review presentation.
- Produces: a rendered and verified PowerPoint review with source notes embedded in speaker notes.

- [x] **Step 1: Inspect and render every reference slide**

Use the presentation inspection and rendering helpers to capture layouts, masters, placeholders, typography, recurring chrome, and a contact sheet without changing the reference file.

- [x] **Step 2: Build the review narrative from verified facts**

Use a concise arc: executive summary; product/architecture profile; quality baseline; critical payment risk; improvements delivered; verification evidence; remaining priorities; operating targets and outlook. Do not invent revenue, user, adoption, or financial metrics.

- [x] **Step 3: Clone selected reference slides and edit inherited elements**

Create the deck with `@oai/artifact-tool`, preserving the reference masters/layouts and using only verified repository facts. Add `[Sources]` blocks to speaker notes for code/config/test evidence.

- [x] **Step 4: Render and visually inspect every final slide**

Run the slide renderer and overflow test, inspect every slide at full size, and correct unintended overlap, clipping, wrapping, unresolved placeholders, or inconsistent footers.

- [x] **Step 5: Deliver only the final deck**

Return the final PowerPoint together with the implementation summary and verification results; keep scratch files under the temporary build directory.

## Self-Review

- Spec coverage: the plan reviews code quality, fixes the highest-impact verified defect, adds prevention through CI, and supplies the requested Business Review artifact.
- Placeholder scan: no deferred implementation placeholders remain.
- Type consistency: `manualSelfServiceEnabled` is a boolean in both the controller payload and `IndexProps`; configuration uses the same `payments.allow_manual_self_service` key in implementation and tests.
