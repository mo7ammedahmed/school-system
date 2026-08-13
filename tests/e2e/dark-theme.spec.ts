import { expect, test, type Page } from '@playwright/test';

/**
 * Dark-theme smoke test.
 *
 * The workspace theme remaps the legacy light Tailwind classes (bg-white,
 * bg-gray-50, …) to dark glass inside .app-shell / .auth-shell (see
 * resources/css/app.css). This suite guards that remap: it visits every
 * shell page and asserts that no element computes to an opaque, near-white
 * background that would clash with the dark canvas.
 *
 * The one intentional white surface is the invoice document (.invoice-sheet,
 * a paper sheet on the dark canvas) — it is exempt, and it is exercised
 * below so the exemption is proven rather than assumed.
 */

/** Elements that are intentionally white and exempt from the check. */
const EXEMPT = '.invoice-sheet, .invoice-sheet *';

interface Violation {
    element: string;
    background: string;
}

/**
 * Walk every element inside the shell and report opaque near-white
 * backgrounds. Runs in the page context so it reads the real computed
 * styles of the rendered app.
 */
async function auditShell(page: Page): Promise<Violation[]> {
    return page.evaluate((exempt) => {
        const shell =
            document.querySelector('.app-shell') ??
            document.querySelector('.auth-shell');

        if (!shell) {
            throw new Error('No .app-shell or .auth-shell on this page.');
        }

        const describe = (el: HTMLElement): string => {
            const parts = [el.tagName.toLowerCase()];
            if (el.id) {
                parts.push(`#${el.id}`);
            }
            if (typeof el.className === 'string' && el.className.trim()) {
                const classes = el.className.split(/\s+/).filter(Boolean).slice(0, 4).join('.');
                parts.push(`.${classes}`);
            }
            const text = (el.textContent ?? '').trim().replace(/\s+/g, ' ').slice(0, 40);
            if (text) {
                parts.push(`"${text}"`);
            }

            return parts.join('');
        };

        const violations: Violation[] = [];
        const walker = document.createTreeWalker(shell, NodeFilter.SHOW_ELEMENT);
        let node: Node | null = walker.nextNode();

        while (node) {
            const el = node as HTMLElement;

            // The invoice paper sheet is white by design.
            if (el.matches(exempt)) {
                node = walker.nextSibling() ?? walker.nextNode();
                continue;
            }

            const match = getComputedStyle(el).backgroundColor.match(
                /rgba?\((\d+), (\d+), (\d+)(?:, ([\d.]+))?\)/,
            );

            if (match) {
                const [, r, g, b, aRaw] = match;
                const alpha = aRaw === undefined ? 1 : parseFloat(aRaw);

                if (
                    alpha >= 0.9 &&
                    Number(r) >= 248 &&
                    Number(g) >= 248 &&
                    Number(b) >= 248
                ) {
                    violations.push({
                        element: describe(el),
                        background: getComputedStyle(el).backgroundColor,
                    });
                }
            }

            node = walker.nextNode();
        }

        return violations;
    }, EXEMPT);
}

async function loginAsAdmin(page: Page): Promise<void> {
    await page.goto('/login');
    // Wait for the React-rendered email input to be available
    await page.waitForSelector('input[name="email"]');
    await page.fill('input[name="email"]', 'admin@school.test');
    await page.fill('input[name="password"]', 'password');
    await Promise.all([
        page.waitForURL('**/dashboard'),
        page.click('button[type="submit"]'),
    ]);
}

test('every sidebar page has no white background in the shell', async ({ page }) => {
    await loginAsAdmin(page);

    // Enumerate the shell pages from the rendered sidebar — permission-aware
    // and future-proof: a new nav item is covered automatically. The links
    // carry absolute hrefs (Ziggy), so normalize to pathnames first.
    const hrefs = await page
        .locator('.app-shell nav a')
        .evaluateAll((anchors) => [
            ...new Set(
                anchors
                    .map((a) => {
                        const href =
                            (a as HTMLAnchorElement).getAttribute('href') ?? '';
                        try {
                            return new URL(href, window.location.href).pathname;
                        } catch {
                            return '';
                        }
                    })
                    .filter((href) => href.startsWith('/')),
            ),
        ]);

    expect(hrefs.length).toBeGreaterThan(5);

    const failures: string[] = [];

    for (const href of hrefs) {
        await page.goto(href);
        await page.waitForSelector('.app-shell');
        // A fixed settle rather than networkidle: the shell is rendered by
        // now, and waiting for a fully idle network just makes the test
        // hostage to external font CDN latency and the notification poll.
        // The audit below reads computed background colors, which never
        // depend on pending network work.
        await page.waitForTimeout(250);

        const violations = await auditShell(page);

        if (violations.length > 0) {
            failures.push(
                `${href}: ${violations
                    .slice(0, 6)
                    .map((v) => `${v.element} → ${v.background}`)
                    .join(', ')}`,
            );
        }
    }

    expect(
        failures,
        `Opaque white backgrounds found on shell pages:\n${failures.join('\n')}`,
    ).toEqual([]);
});

test('auth pages have no white background', async ({ page }) => {
    // Auth pages render inside GuestLayout, which carries .app-shell too.
    for (const href of ['/login', '/register', '/forgot-password']) {
        await page.goto(href);
        await page.waitForSelector('.app-shell');
        await page.waitForLoadState('networkidle').catch(() => {});

        const violations = await auditShell(page);

        expect(
            violations,
            `Opaque white backgrounds on ${href}`,
        ).toEqual([]);
    }
});

test('select options are opaque dark (native popup), never translucent or white', async ({ page }) => {
    await loginAsAdmin(page);

    for (const href of ['/gateway', '/invoices']) {
        await page.goto(href);
        await page.waitForSelector('.app-shell');

        const bad = await page.locator('.app-shell select option').evaluateAll((opts) =>
            opts
                .map((opt) => {
                    const el = opt as HTMLElement;
                    const bg = getComputedStyle(el).backgroundColor;
                    const m = bg.match(/rgba?\((\d+), (\d+), (\d+)(?:, ([\d.]+))?\)/);
                    if (!m) {
                        return null;
                    }
                    const alpha = m[4] === undefined ? 1 : parseFloat(m[4]);
                    const nearWhite =
                        Number(m[1]) >= 248 &&
                        Number(m[2]) >= 248 &&
                        Number(m[3]) >= 248;

                    if (alpha < 0.9 || nearWhite) {
                        return `${el.textContent ?? ''} → ${bg}`;
                    }

                    return null;
                })
                .filter((v): v is string => v !== null),
        );

        expect(bad, `Non-opaque or white select options on ${href}`).toEqual([]);
    }
});

test('the invoice document is the only white surface and is exempt', async ({ page }) => {
    await loginAsAdmin(page);

    await page.goto('/invoices');
    await page.waitForSelector('.app-shell');

    // The ledger may be empty on a fresh database — the check is then moot.
    // Skip the create/pdf buttons: only the invoice-number link points at the
    // show route.
    const invoiceLink = page
        .locator('tbody a[href*="/invoices/"]:not([href*="create"]):not([href*="pdf"])')
        .first();
    if ((await invoiceLink.count()) === 0) {
        test.skip(true, 'No invoices seeded — nothing to open.');
    }

    await invoiceLink.click();
    await page.waitForSelector('.invoice-sheet');

    // The white paper itself is present…
    const paper = await page
        .locator('.invoice-sheet')
        .evaluate((el) => getComputedStyle(el).backgroundColor);
    expect(paper).toMatch(/rgba?\(2(4[5-9]|[5-9][0-9])/);

    // …but the shell around it (toolbar, layout) stays dark.
    expect(await auditShell(page)).toEqual([]);
});
