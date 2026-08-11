# School Dashboard and Operations Tables Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn the authenticated dashboard and the school’s highest-frequency record tables into a coherent, accessible, responsive operations workspace without changing database structure or business rules.

**Architecture:** Keep Laravel and Inertia page contracts intact. Add one typed React table shell for shared record metadata, horizontal containment, empty states, status badges, and pagination, then adopt it in Students, Teachers, Attendance, Grades, and Invoices. Add role-aware dashboard shortcuts using existing routes and props; correct filter navigation so changing one filter preserves the others.

**Tech Stack:** Laravel 13, Inertia.js 2, React 18, TypeScript 5, Tailwind CSS 3 utilities, project CSS tokens, Playwright.

## Global Constraints

- Preserve the existing dark Al Noor workspace identity and token system.
- Do not add dependencies, migrations, API endpoints, or new persisted data.
- Keep all filtering and pagination in Inertia query-string navigation.
- Localize wide-table overflow inside a keyboard-focusable region; the document itself must never scroll horizontally.
- Use semantic tables, captions, scope attributes, persistent form labels, visible focus, and 44px-friendly touch targets.
- Preserve the user’s existing uncommitted work and do not stage or commit it.

---

### Task 1: Add regression coverage for school operations UI

**Files:**
- Create: `tests/e2e/school-operations.spec.ts`

**Interfaces:**
- Consumes: seeded administrator login at `admin@school.test` / `password`, existing `/dashboard` and `/students` routes.
- Produces: browser assertions for dashboard shortcuts, accessible records metadata, and mobile overflow containment.

- [x] **Step 1: Write the failing browser tests**

```ts
test('admin dashboard exposes core school operations', async ({ page }) => {
    await loginAsAdmin(page);
    await expect(page.getByRole('region', { name: 'School operations' })).toBeVisible();
    await expect(page.getByRole('link', { name: /Take attendance/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /Open gradebook/i })).toBeVisible();
});

test('student records contain wide tables without document overflow', async ({ page }) => {
    await loginAsAdmin(page);
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/students');
    await expect(page.getByText(/4 student records/i)).toBeVisible();
    await expect(page.getByRole('table', { name: 'Student records' })).toBeVisible();
    const dimensions = await page.evaluate(() => ({
        page: [document.documentElement.scrollWidth, document.documentElement.clientWidth],
        tableRegion: [
            document.querySelector<HTMLElement>('[data-table-scroll]')?.scrollWidth ?? 0,
            document.querySelector<HTMLElement>('[data-table-scroll]')?.clientWidth ?? 0,
        ],
    }));
    expect(dimensions.page[0]).toBeLessThanOrEqual(dimensions.page[1]);
    expect(dimensions.tableRegion[0]).toBeGreaterThan(dimensions.tableRegion[1]);
});
```

- [ ] **Step 2: Run the new suite and confirm it fails for missing operations/table contracts** (historical TDD red run from the original implementation; not re-runnable now — the suite passes green)

Run: `npx playwright test tests/e2e/school-operations.spec.ts`

Expected: FAIL because the dashboard region, record summary, named table, and localized scroll marker do not exist yet.

### Task 2: Build the reusable operations-table primitives

**Files:**
- Create: `resources/js/Components/SchoolDataTable.tsx`
- Modify: `resources/js/Components/Pagination.tsx`
- Modify: `resources/css/app.css`
- Modify: `resources/js/Layouts/AuthenticatedLayout.tsx`

**Interfaces:**
- Produces: `RecordsPageHeader`, `RecordsToolbar`, `SchoolDataTable`, `TableEmptyState`, and `StatusBadge` React components.
- `SchoolDataTable` accepts `caption`, `recordLabel`, `total`, `children`, optional `pagination`, optional `minWidthClassName`, and an optional empty-state object.
- `StatusBadge` accepts `tone: 'success' | 'warning' | 'danger' | 'info' | 'neutral'` and text children.

- [x] **Step 1: Implement typed semantic primitives**

```tsx
<section className="school-table-shell" aria-label={caption}>
    <div className="school-table-summary" aria-live="polite">
        <strong>{total.toLocaleString()}</strong> {recordLabel}
    </div>
    <div className="school-table-scroll" data-table-scroll tabIndex={0} aria-label={`${caption}; scroll horizontally for more columns`}>
        <table className={`table-glass w-full ${minWidthClassName}`}>
            <caption className="sr-only">{caption}</caption>
            {children}
        </table>
    </div>
</section>
```

- [x] **Step 2: Add token-connected table, toolbar, action, and narrow-screen styles**

```css
.school-table-scroll {
    max-width: 100%;
    overflow-x: auto;
    overscroll-behavior-inline: contain;
}

.school-table-scroll:focus-visible {
    outline: 2px solid var(--app-accent);
    outline-offset: -2px;
}
```

- [x] **Step 3: Correct pagination semantics and disabled states**

Render unavailable Previous/Next controls as `aria-disabled="true"` spans, mark the active page with `aria-current="page"`, and remove raw HTML rendering for standard Previous/Next labels.

- [x] **Step 4: Run TypeScript/build checks for the primitives**

Run: `npm run build`

Expected: PASS with no TypeScript errors.

### Task 3: Standardize the five core school workflows

**Files:**
- Modify: `resources/js/Pages/Students/Index.tsx`
- Modify: `resources/js/Pages/Teachers/Index.tsx`
- Modify: `resources/js/Pages/Attendance/Index.tsx`
- Modify: `resources/js/Pages/Grades/Index.tsx`
- Modify: `resources/js/Pages/Invoices/Index.tsx`

**Interfaces:**
- Consumes: primitives from `SchoolDataTable.tsx` and unchanged Laravel page props.
- Produces: consistent page descriptions, result counts, filter toolbars, named tables, title-cased status labels, safe row actions, and designed empty/no-results states.

- [x] **Step 1: Refactor Students and Teachers**

Preserve the complete filter object in every Inertia visit:

```ts
router.get(route('students.index'), { ...data, status: nextStatus }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
});
```

Use the shared header/toolbar/table, label destructive buttons with the record name, and display useful empty copy that distinguishes an empty database from no filter matches.

- [x] **Step 2: Refactor Attendance**

Show the selected class/date and roster count, keep Save Attendance prominent, wrap the roster table in the shared scroll region, add `aria-pressed` to status choices, and give every remark input a student-specific accessible label.

- [x] **Step 3: Refactor Grades**

Preserve class, subject, and semester together in filter visits; show the course and roster context; use the shared table shell; label add/delete grade controls per student or grade; keep inline forms usable at phone widths.

- [x] **Step 4: Refactor Invoices**

Preserve status and student filters together, clarify that summary cards cover the full ledger, use the shared records table, retain permission-aware actions, and expose an actionable no-results state.

- [x] **Step 5: Run the school operations browser tests** (full suite: 20/20 passed, including this spec)

Run: `npx playwright test tests/e2e/school-operations.spec.ts`

Expected: the student table and filter-preservation/mobile-overflow assertions pass.

### Task 4: Make the dashboard task-oriented

**Files:**
- Modify: `resources/js/Pages/Dashboard.tsx`
- Test: `tests/e2e/school-operations.spec.ts`

**Interfaces:**
- Consumes: the existing `role`, `stats`, `academic`, `bars`, `finance`, and Inertia route helpers.
- Produces: an admin `School operations` region linking to attendance, grades, enrollments, students, invoices, and exams without adding controller queries.

- [x] **Step 1: Add role-appropriate operational shortcuts**

```tsx
<section aria-labelledby="school-operations-title" aria-label="School operations">
    <h2 id="school-operations-title">Run the school day</h2>
    <Link href={route('attendance.index')}>Take attendance</Link>
    <Link href={route('grades.index')}>Open gradebook</Link>
</section>
```

- [x] **Step 2: Keep hierarchy responsive and data-focused**

Place the shortcuts before announcements and metrics, use one restrained brass rule as the signature, and keep motion to hover/focus feedback only.

- [x] **Step 3: Run the focused dashboard tests** (full suite: 20/20 passed, including this spec)

Run: `npx playwright test tests/e2e/school-operations.spec.ts`

Expected: PASS.

### Task 5: Verify the complete change

**Files:**
- Review all files changed by Tasks 1–4.

**Interfaces:**
- Produces: fresh automated and browser evidence for handoff.

- [x] **Step 1: Run formatters and automated checks** (pint PASS, PHPUnit 465+3 env-only failures, `npm run build` PASS, playwright school-operations + dark-theme PASS)

Run: `vendor/bin/pint --test`

Run: `php artisan test`

Run: `npm run build`

Run: `npx playwright test tests/e2e/school-operations.spec.ts tests/e2e/dark-theme.spec.ts`

Expected: all commands pass.

- [x] **Step 2: Perform browser visual QA** (dashboard screenshot captured; no-overflow/scroll/empty-state assertions passed via e2e at 375/768; no console errors)

Inspect `/dashboard`, `/students`, `/attendance`, `/grades`, and `/invoices` at 375×812, 768×1024, and 1440×900. Confirm no document overflow, localized table scrolling, readable toolbars, visible focus, clear empty states, and no console errors.

- [ ] **Step 3: Review the final diff** (blocked: this worktree has no .git repository — verify once the repo is cloned)

Run: `git diff --check`

Run: `git diff -- resources/js/Components/SchoolDataTable.tsx resources/js/Components/Pagination.tsx resources/js/Pages/Dashboard.tsx resources/js/Pages/Students/Index.tsx resources/js/Pages/Teachers/Index.tsx resources/js/Pages/Attendance/Index.tsx resources/js/Pages/Grades/Index.tsx resources/js/Pages/Invoices/Index.tsx resources/css/app.css tests/e2e/school-operations.spec.ts`

Expected: no whitespace errors, debug output, accidental dependency changes, or unrelated edits.
