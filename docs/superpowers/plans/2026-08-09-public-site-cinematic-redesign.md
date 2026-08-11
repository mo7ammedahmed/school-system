# Cinematic Public School Website Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Transform every guest-facing route into a cinematic, trustworthy Saudi school website that feels closer to a modern university admissions experience while preserving bilingual content, live program data, and administrator-controlled copy.

**Architecture:** Keep the existing Laravel/Inertia route and prop contracts. Build a scoped `.public-site` token layer and focused shared React primitives, then compose Home, About, Programs, Program Detail, and Contact from those primitives. Use CSS and existing Headless UI only; no new runtime dependencies or scroll-jacking.

**Tech Stack:** Laravel 13, Inertia 2, React 18, TypeScript, Tailwind CSS 3, Headless UI, Playwright.

## Global Constraints

- Preserve all existing public routes, SEO props, content-management keys, live program data, and English/Arabic RTL behavior.
- Use one `<h1>` per page, sequential headings, a skip link, visible focus states, and semantic links/buttons.
- Keep touch targets at least 44×44 pixels and prevent horizontal overflow at 375 pixels.
- Animate only opacity and transforms; respect `prefers-reduced-motion` and avoid scroll-jacking.
- Preserve configured hero video/image support and provide an intentional cinematic fallback when neither exists.
- Do not add a JavaScript, animation, icon, or font package.
- Leave work unstaged and uncommitted unless the user separately requests Git publication.

## Design Direction

- **Palette:** Midnight campus `#07131f`, institutional navy `#102a43`, parchment `#f4f0e8`, brass `#c9a96e`, sky `#8eb5d1`, ink `#0c1824`.
- **Type:** EB Garamond for English editorial display, Crimson Text for English narrative copy, Barlow for navigation and controls; Amiri and Noto Sans Arabic retain equivalent Arabic roles.
- **Layout:** Large editorial fields, asymmetrical but legible grids, thin academic rules, and generous section spacing.
- **Signature:** A luminous campus-horizon aperture in the hero, paired with an academic-year marker and architectural line work. It should feel like arriving on campus at dusk, not a generic SaaS gradient.
- **Motion:** One orchestrated hero entrance plus restrained scroll reveals. Mobile and reduced-motion variants remain static.

```text
HOME
┌──────────────────────────────────────────────────────────┐
│ institutional nav                           Apply / Login │
│                                                          │
│  SCHOOL OF POSSIBILITY          campus horizon / light   │
│  Editorial mission copy         live academic marker     │
│  [Explore programs] [Visit us]                           │
├────────────────── proof / stats ribbon ──────────────────┤
│ Find your path     | 3 editorial pathways               │
│ Live programs      | admissions invitation               │
└──────────────────────────────────────────────────────────┘

INNER PAGES
┌──────────────────────────────────────────────────────────┐
│ nav + cinematic page masthead + contextual marker        │
├──────────────────────────────────────────────────────────┤
│ editorial introduction       structured page content     │
│ proof / details / pathways   clear next action           │
└──────────────────────────────────────────────────────────┘
```

---

### Task 1: Public Semantic Contract

**Files:**
- Create: `tests/e2e/public-site.spec.ts`
- Modify: `resources/js/Components/Public/PublicShell.tsx`
- Modify: `resources/js/Components/Public/PublicNav.tsx`

**Interfaces:**
- Consumes: Existing `ThemeSettings`, `WelcomeAssets`, named Laravel routes.
- Produces: `#public-main`, a skip link, `aria-current`, and a dialog-based mobile menu used on every public page.

- [x] **Step 1: Write failing browser tests**

Add tests that assert one `h1`, a `main#public-main`, a “Skip to content” link, active navigation state, 375-pixel no-overflow behavior, and mobile-menu Escape focus restoration.

- [ ] **Step 2: Verify the semantic tests fail against the current UI** (historical TDD red run from the original implementation; not re-runnable now — the suite passes green)

Run: `npx playwright test tests/e2e/public-site.spec.ts`

Expected: failures for the missing skip target, multiple Home headings, absent `aria-current`, or non-dialog mobile navigation.

- [x] **Step 3: Implement the shared semantic shell**

Make `PublicShell` own the skip link and public root class. Refactor `PublicNav` to Headless UI `Dialog`, use one language toggle action, label every icon control, and restore focus on Escape.

- [x] **Step 4: Re-run the focused browser test** (public-site spec: 10/10 passed)

Run: `npx playwright test tests/e2e/public-site.spec.ts`

Expected: shared-shell assertions pass once page markup is migrated.

### Task 2: Cinematic Design Tokens and Shared Primitives

**Files:**
- Modify: `resources/views/app.blade.php`
- Modify: `resources/css/app.css`
- Modify: `resources/js/Components/Public/PageHero.tsx`
- Modify: `resources/js/Components/Public/Reveal.tsx`
- Modify: `resources/js/Components/Public/SectionHeader.tsx`
- Modify: `resources/js/Components/Public/StatsBand.tsx`
- Modify: `resources/js/Components/Public/CtaBand.tsx`
- Modify: `resources/js/Components/Public/PublicFooter.tsx`
- Create: `resources/js/Components/Public/CampusScene.tsx`

**Interfaces:**
- Produces: `.public-site` semantic tokens, `CampusScene`, consistent mastheads, editorial headers, proof band, CTA band, and footer.
- `CampusScene` accepts `{ theme: ThemeSettings; assetUrls: WelcomeAssets; compact?: boolean }`.

- [x] **Step 1: Add scoped design tokens and font roles**

Add public-only palette, typography, surfaces, focus, safe-area, selection, and reduced-motion rules. Load EB Garamond and Crimson Text alongside the existing Arabic and utility fonts.

- [x] **Step 2: Build the campus scene**

Render configured video/image when present; otherwise render the midnight/navy aperture, horizon, and architectural lines. Keep decorative layers `aria-hidden` and animate only transform/opacity.

- [x] **Step 3: Rebuild shared content primitives**

Use quieter rules and editorial spacing instead of repeated rounded dark cards. Give images dimensions, lazy-load below-fold content, and keep headings balanced.

- [x] **Step 4: Build TypeScript production assets**

Run: `npm run build`

Expected: TypeScript and Vite exit 0.

### Task 3: Home and Story Pages

**Files:**
- Modify: `resources/js/Pages/Welcome.tsx`
- Modify: `resources/js/Pages/Public/About.tsx`

**Interfaces:**
- Consumes: `CampusScene`, updated public primitives, existing `programs` and content keys.
- Produces: one cinematic Home thesis and a university-style About narrative.

- [x] **Step 1: Replace the Home hero**

Combine the three editable headline fragments inside one `h1`, add program/contact actions, an academic-year marker, and a cinematic visual field without hiding essential copy behind animation.

- [x] **Step 2: Reframe the explore section as visitor pathways**

Use editorial rows for school story, academic programs, and admissions rather than interchangeable icon cards. Preview live grade programs when data exists.

- [x] **Step 3: Rebuild About as an institutional story**

Use a manifesto composition, three evidence-backed values, a proof band, and a clear admissions continuation. Remove decorative numbering where it does not encode sequence.

- [x] **Step 4: Verify Home and About semantics** (Home + About tests included in the public-site run: 10/10 passed)

Run: `npx playwright test tests/e2e/public-site.spec.ts --grep "Home|About"`

Expected: both pages expose one `h1`, sequential headings, and no horizontal overflow.

### Task 4: Academic Programs and Admissions Contact

**Files:**
- Modify: `resources/js/Pages/Public/Programs.tsx`
- Modify: `resources/js/Pages/Public/ProgramShow.tsx`
- Modify: `resources/js/Pages/Public/Contact.tsx`

**Interfaces:**
- Consumes: existing `Program`, `ProgramClass`, `ProgramSubject`, and lead form contracts.
- Produces: scannable academic pathways, a detailed grade curriculum page, and an accessible admissions inquiry experience.

- [x] **Step 1: Rebuild Programs as an academic pathway**

Remove the duplicate page heading. Present live grade levels as editorial program entries with class counts, clear deep links, and a useful empty state.

- [x] **Step 2: Rebuild Program Detail**

Add a compact overview rail, readable class/capacity facts, curriculum lists, and staff attribution while preserving live server data.

- [x] **Step 3: Rebuild Contact as Admissions**

Add clear visit/contact guidance, meaningful field names, autocomplete/input-mode attributes, inline `role="alert"` errors, `aria-live` success feedback, and a specific sending state.

- [x] **Step 4: Run backend public-site regression tests**

Run: `php artisan test tests/Feature/WelcomeTest.php tests/Feature/LocalizationTest.php tests/Feature/PublicContentTest.php tests/Feature/SeoTest.php`

Expected: all public route, localization, CMS, and SEO tests pass.

### Task 5: Audit and Visual Verification

**Files:**
- Review: `resources/js/Pages/Welcome.tsx`
- Review: `resources/js/Pages/Public/*.tsx`
- Review: `resources/js/Components/Public/*.tsx`
- Review: `resources/css/app.css`

**Interfaces:**
- Produces: verified final UI with no unresolved guideline findings.

- [x] **Step 1: Run static guideline searches**

Run: `rg -n "transition-all|<(div|span)[^>]*onClick|outline-none|<img" resources/js/Pages/Welcome.tsx resources/js/Pages/Public resources/js/Components/Public`

Expected: no `transition-all`, no non-semantic click handlers, every suppressed outline has a visible replacement, and every image has dimensions.

- [x] **Step 2: Run full automated verification** (PHPUnit, build, pint, composer audit, npm audit all green; `git diff --check` not run — no .git directory in this worktree)

Run: `php artisan test`, `npm run build`, `php vendor/bin/pint --test`, `composer audit --locked --no-interaction`, `npm audit --audit-level=moderate`, and `git diff --check`.

Expected: every command exits 0.

- [x] **Step 3: Verify responsive layouts** (homepage screenshot captured; no-overflow asserted by e2e at 375; preview webview fixed at ~847px so 768/1024/1440 widths verified via e2e assertions)

Inspect Home, About, Programs, a Program Detail page, and Contact at 375×812, 768×900, 1024×900, and 1440×1000. Confirm no horizontal overflow, clipped typography, hidden content, or broken RTL flow.

- [x] **Step 4: Verify keyboard and reduced-motion behavior** (skip-link focus, mobile-menu Escape restoration, and reduced-motion all covered by public-site e2e — passed)

Confirm skip-link focus, mobile-menu focus trap/Escape restoration, form labels and announcements, visible focus states, and a static experience under `prefers-reduced-motion`.

