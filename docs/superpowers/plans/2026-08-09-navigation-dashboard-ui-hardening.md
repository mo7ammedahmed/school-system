# Navigation and Dashboard UI Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reduce authenticated data exposure and make the school workspace easier to navigate, scan, and operate across desktop and mobile.

**Architecture:** Keep the Laravel/Inertia modular monolith and the existing black/brass design language. Share an explicit authenticated-user DTO, add navigation metadata for module grouping, and refine the existing dashboard components without introducing dependencies or changing domain workflows.

**Tech Stack:** PHP 8.3, Laravel 13, Inertia 2, React 18, strict TypeScript, Tailwind CSS 3, Headless UI, PHPUnit 12, Vite 8.

## Global Constraints

- Preserve all existing payment-hardening, CI, documentation, and business-review changes in the working tree.
- Do not upgrade or add dependencies.
- Preserve role permissions and server-side authorization.
- Preserve Inertia routes, mutations, and validation behavior.
- Keep the existing theme-manager accent integration and dark workspace identity.
- Meet keyboard, focus-visible, semantic-heading, control-label, reduced-motion, and responsive requirements.
- Do not stage or commit changes unless the user explicitly asks.

---

### Task 1: Minimize authenticated shared props

**Files:**
- Create: `tests/Feature/SharedInertiaPropsTest.php`
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`

**Interfaces:**
- Consumes: the authenticated Laravel `User` and existing `PageProps.auth.user` contract.
- Produces: `auth.user` with only `id`, `name`, `email`, and `email_verified_at`.

- [x] **Step 1: Add the failing shared-props test**

```php
$user->forceFill(['two_factor_confirmed_at' => now()])->save();

$this->actingAs($user)
    ->get(route('dashboard'))
    ->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.id', $user->id)
        ->where('auth.user.name', $user->name)
        ->missing('auth.user.two_factor_confirmed_at')
        ->missing('auth.user.roles')
        ->missing('auth.user.created_at')
        ->missing('auth.user.updated_at'));
```

- [x] **Step 2: Run the test and confirm the unrestricted model fails it**

Run: `php artisan test tests/Feature/SharedInertiaPropsTest.php`

Expected: FAIL because timestamps, 2FA state, and the complete roles relation are currently serialized through `auth.user`.

- [x] **Step 3: Replace model serialization with an explicit array**

```php
'auth' => [
    'user' => $user ? [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'email_verified_at' => $user->email_verified_at?->toISOString(),
    ] : null,
],
```

- [x] **Step 4: Re-run the focused test**

Run: `php artisan test tests/Feature/SharedInertiaPropsTest.php`

Expected: PASS with the four-field browser contract.

### Task 2: Make global navigation structured and keyboard-safe

**Files:**
- Modify: `resources/js/Components/Nav.tsx`
- Modify: `resources/js/Layouts/AuthenticatedLayout.tsx`
- Modify: `resources/js/Components/Dropdown.tsx`
- Modify: `resources/css/app.css`

**Interfaces:**
- Consumes: existing `navItems`, permission props, route names, notification counts, and theme tokens.
- Produces: `NavItem.group`, `navGroups`, grouped sidebar sections, a skip link, an identified main landmark, and a semantic dropdown trigger.

- [x] **Step 1: Add typed navigation groups**

```ts
export type NavGroup = 'people' | 'academics' | 'finance' | 'communication' | 'insights' | 'website';

export const navGroups = [
    { id: 'people', label: 'People' },
    { id: 'academics', label: 'Academics' },
    { id: 'finance', label: 'Finance' },
    { id: 'communication', label: 'Communication' },
    { id: 'insights', label: 'Insights & Compliance' },
    { id: 'website', label: 'Website' },
] satisfies Array<{ id: NavGroup; label: string }>;
```

- [x] **Step 2: Render only non-empty permitted groups in the sidebar**

Build `groupedLinks` from the already permission-filtered items, retain all badges and active states, and keep the scrollable navigation region.

- [x] **Step 3: Add global navigation semantics**

Add a visible-on-focus “Skip to main content” link, `id="main-content"`, primary-navigation labels, a named logo link, an accessible logout button, dynamic mobile-menu naming, and `overscroll-contain` on the drawer.

- [x] **Step 4: Remove non-semantic dropdown click wrappers**

Clone the supplied button trigger to add `onClick`, `aria-expanded`, and `aria-haspopup="menu"`; use a button for the click-away layer and close the dropdown from each menu link.

- [x] **Step 5: Add a workspace-wide focus and touch baseline**

```css
.app-shell :where(a, button, input, select, textarea):focus-visible {
    outline: 2px solid var(--app-accent);
    outline-offset: 3px;
}

.app-shell :where(a, button) {
    touch-action: manipulation;
}
```

- [x] **Step 6: Type-check the navigation changes**

Run: `npm run build`

Expected: strict TypeScript and the production bundle pass.

### Task 3: Refine dashboard hierarchy, states, and data efficiency

**Files:**
- Modify: `app/Http/Controllers/DashboardController.php`
- Modify: `resources/js/Pages/Dashboard.tsx`
- Modify: `resources/css/app.css`
- Modify: `resources/views/app.blade.php`
- Modify: `tests/Feature/Phase8Test.php`

**Interfaces:**
- Consumes: role-aware dashboard stats, academic snapshot, finance totals, theme accent, and existing routes.
- Produces: `finance.overdue_amount: number`, one-query finance summaries, labeled academic selectors, one page `h1`, refined metric cards, and an accurate overdue/clear state.

- [x] **Step 1: Extend the existing finance dashboard test**

```php
->where('finance.overdue_amount', 0)
```

Set representative invoices in the existing dashboard test and assert the formatted stats remain unchanged.

- [x] **Step 2: Consolidate invoice summary queries**

Create `financeSummary(): array{invoiced: float, collected: float, outstanding: float, overdue: float}` using conditional SQL aggregates, then reuse it in admin and accountant payloads.

- [x] **Step 3: Correct dashboard document structure and controls**

Use “Dashboard” as the only `h1`, render the greeting as supporting text, promote section titles to `h2`, associate visible labels with both academic `<select>` controls, and add `name` plus `autoComplete="off"`.

- [x] **Step 4: Make metrics easier to scan**

Introduce a compact “Operating snapshot” section, use tabular numerals, preserve semantic status colors, reduce repeated glass treatment, and keep the 2-column phone / 5-column desktop grid.

- [x] **Step 5: Represent finance state truthfully**

Show an alert only when `overdue_amount > 0`; otherwise show a subdued success state reading “No overdue invoices”.

- [x] **Step 6: Remove duplicate font loading and set browser chrome color**

Remove the CSS `@import` that duplicates the existing Bunny Fonts `<link>` and add `<meta name="theme-color" content="#000000">`.

- [x] **Step 7: Run focused backend verification**

Run: `php artisan test tests/Feature/SharedInertiaPropsTest.php tests/Feature/DashboardAcademicTest.php tests/Feature/Phase8Test.php tests/Feature/PrivacyTest.php`

Expected: shared props, role dashboards, finance metrics, academic switching, and PDPL presentation all pass.

### Task 4: Visual and regression verification

**Files:**
- Review: all modified files and the complete working-tree diff.

**Interfaces:**
- Consumes: the final application and test/build commands.
- Produces: verified desktop/mobile screenshots and completion evidence.

- [x] **Step 1: Render the dashboard at representative widths** (desktop screenshot captured; mobile/tablet overflow verified by e2e at 375/768)

Use the in-app browser at `390×844`, `768×900`, and `1280×900`. Verify hierarchy, wrapping, overflow, grouped navigation, menu open/close, and console errors.

- [x] **Step 2: Verify keyboard and reduced-motion behavior** (skip link + Escape + reduced-motion covered by public-site e2e; workspace skip link verified in preview)

Tab to the skip link, enter main content, open the mobile navigation, close it with Escape, and confirm focus remains visible. Emulate reduced motion where supported or confirm the existing media rule covers new transitions.

- [x] **Step 3: Run all supported automated checks** (pint, PHPUnit, build, composer audit, npm audit all green; `git diff --check` not run — no .git directory in this worktree)

Run: `php artisan test`, `php vendor/bin/pint --test`, `npm run build`, `composer audit --locked`, `npm audit --omit=dev`, and `git diff --check`.

- [ ] **Step 4: Inspect the final diff** (blocked: this worktree has no .git repository — verify once the repo is cloned)

Confirm no unrelated user changes, secrets, debug output, dependency upgrades, generated screenshots, or build products are introduced.

## Self-Review

- Spec coverage: code exposure, query duplication, navigation structure, UI hierarchy, responsive behavior, accessibility, and final QA each have a concrete task.
- Placeholder scan: no TODO, TBD, deferred implementation, or unspecified error-handling step remains.
- Type consistency: `NavItem.group` uses `NavGroup`; `finance.overdue_amount` is numeric in PHP and TypeScript; `auth.user` matches the existing four fields consumed by the frontend.
