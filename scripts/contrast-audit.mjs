#!/usr/bin/env node
/**
 * Rendered WCAG contrast audit.
 *
 * Walks every visible text element on a set of pages, computes the contrast
 * between its computed color and the effective painted background (walking
 * ancestors and blending alpha), and reports AA failures (4.5:1 normal text,
 * 3:1 large text). Elements over a non-solid background (hero video, gradient
 * washes) are skipped — their pairs are covered by the token math in
 * scripts/contrast-check.mjs.
 *
 * Usage:
 *   node scripts/contrast-audit.mjs [--base http://127.0.0.1:8017]
 * Requires the e2e server running (`node scripts/e2e-server.mjs`) or APP_URL.
 */

import { chromium } from '@playwright/test';

const base =
    process.env.APP_URL ??
    process.argv.find((a) => a.startsWith('--base='))?.split('=')[1] ??
    'http://127.0.0.1:8017';

/** Self-contained: Playwright serializes this function into the page. */
const auditFn = () => {
    const parseColor = (c) => {
        const m = c.match(/rgba?\((\d+), (\d+), (\d+)(?:, ([\d.]+))?\)/);
        if (!m) return null;
        return {
            r: Number(m[1]),
            g: Number(m[2]),
            b: Number(m[3]),
            a: m[4] === undefined ? 1 : Number(m[4]),
        };
    };

    const blend = (fg, bg) => {
        const a = fg.a;
        return {
            r: Math.round(fg.r * a + bg.r * (1 - a)),
            g: Math.round(fg.g * a + bg.g * (1 - a)),
            b: Math.round(fg.b * a + bg.b * (1 - a)),
            a: 1,
        };
    };

    const luminance = ({ r, g, b }) => {
        const lin = [r, g, b].map((v) => {
            const s = v / 255;
            return s <= 0.04045 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * lin[0] + 0.7152 * lin[1] + 0.0722 * lin[2];
    };

    const contrast = (fg, bg) => {
        const l1 = luminance(fg);
        const l2 = luminance(bg);
        const [hi, lo] = l1 > l2 ? [l1, l2] : [l2, l1];
        return (hi + 0.05) / (lo + 0.05);
    };

    const violations = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_ELEMENT);
    let node = walker.nextNode();
    const visited = new Set();

    while (node) {
        const el = node;
        node = walker.nextNode();
        if (visited.has(el)) continue;
        visited.add(el);
        if (el.closest('script, style, noscript, svg, [aria-hidden="true"]')) continue;

        const style = getComputedStyle(el);
        if (style.display === 'none' || style.visibility === 'hidden') continue;
        // Only audit elements that directly render text (their own text
        // nodes) — container elements inherit a color that children may
        // override, which produces false positives.
        const hasDirectText = [...el.childNodes].some(
            (n) => n.nodeType === Node.TEXT_NODE && (n.textContent ?? '').trim().length > 0,
        );
        if (!hasDirectText) continue;
        const text = (el.textContent ?? '').trim();
        if (!text) continue;

        // Effective background: walk ancestors, blending alpha; skip if any
        // layer uses an image/gradient we can't resolve.
        let bg = null;
        let skipped = false;
        for (let a = el; a && a !== document.body; a = a.parentElement) {
            const s = getComputedStyle(a);
            if (s.backgroundImage !== 'none') {
                skipped = true;
                break;
            }
            const c = parseColor(s.backgroundColor);
            if (c && c.a > 0) {
                bg = bg ? blend(c, bg) : (c.a < 1 ? c : { ...c });
                if (c.a >= 1) break;
            }
        }
        if (skipped || !bg) continue;

        const fg = parseColor(style.color);
        if (!fg) continue;
        const fgOpaque = fg.a >= 1 ? fg : blend(fg, bg);

        const size = parseFloat(style.fontSize);
        const weight = parseInt(style.fontWeight, 10);
        const isLarge = size >= 24 || (size >= 18.66 && weight >= 700);
        const threshold = isLarge ? 3 : 4.5;

        const ratio = contrast(fgOpaque, bg);
        if (ratio < threshold) {
            const parts = [el.tagName.toLowerCase()];
            if (el.id) parts.push(`#${el.id}`);
            if (typeof el.className === 'string' && el.className.trim()) {
                parts.push(`.${el.className.split(/\s+/).filter(Boolean).slice(0, 3).join('.')}`);
            }
            violations.push({
                el: parts.join(''),
                text: text.slice(0, 48),
                ratio: Number(ratio.toFixed(2)),
                need: threshold,
                fg: style.color,
                bg: `rgb(${bg.r}, ${bg.g}, ${bg.b})`,
                size: `${size}px/${weight}`,
            });
        }
    }
    return violations;
};

const publicPages = [
    '/',
    '/about',
    '/programs',
    '/programs/Grade%205',
    '/contact',
    '/login',
    '/register',
    '/forgot-password',
];

async function run() {
    const browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    let total = 0;

    for (const path of publicPages) {
        await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        const violations = await page.evaluate(auditFn);
        total += violations.length;
        if (violations.length) {
            console.log(`\n=== ${path} — ${violations.length} violation(s)`);
            for (const v of violations.slice(0, 12)) {
                console.log(
                    `  ${v.ratio} < ${v.need}  ${v.el}  "${v.text}"  (${v.fg} on ${v.bg}, ${v.size})`,
                );
            }
        }
    }

    // Log in as the seeded admin and audit the workspace pages.
    await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await page.waitForSelector('input[name="email"]');
    await page.fill('input[name="email"]', 'admin@school.test');
    await page.fill('input[name="password"]', 'password');
    await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type="submit"]')]);

    const hrefs = await page
        .locator('.app-shell nav a')
        .evaluateAll((anchors, origin) => [
            ...new Set(
                anchors
                    .map((a) => (a.getAttribute('href') ?? '').replace(origin, ''))
                    .filter((h) => h.startsWith('/')),
            ),
        ], base);

    for (const href of hrefs) {
        await page.goto(`${base}${href}`, { waitUntil: 'networkidle' });
        const violations = await page.evaluate(auditFn);
        total += violations.length;
        if (violations.length) {
            console.log(`\n=== ${href} — ${violations.length} violation(s)`);
            for (const v of violations.slice(0, 12)) {
                console.log(
                    `  ${v.ratio} < ${v.need}  ${v.el}  "${v.text}"  (${v.fg} on ${v.bg}, ${v.size})`,
                );
            }
        }
    }

    await browser.close();
    console.log(`\nTOTAL violations: ${total}`);
    process.exit(total > 0 ? 1 : 0);
}

run().catch((err) => {
    console.error(err);
    process.exit(2);
});
