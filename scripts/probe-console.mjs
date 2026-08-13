import { chromium } from '@playwright/test';

const BASE = 'http://127.0.0.1:8017';

const pages = ['/', '/about', '/programs', '/contact'];

const browser = await chromium.launch();
const context = await browser.newContext();
const page = await context.newPage();

const consoleErrors = [];
const failedRequests = [];
page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text().slice(0, 300));
});
page.on('requestfailed', (req) =>
    failedRequests.push(`${req.method()} ${req.url().slice(0, 120)} ${req.failure()?.errorText}`),
);
page.on('response', (res) => {
    if (res.status() >= 400) failedRequests.push(`${res.status()} ${res.url().slice(0, 120)}`);
});

for (const path of pages) {
    await page.goto(`${BASE}${path}`, { waitUntil: 'networkidle', timeout: 30000 }).catch(() => {});
    await page.waitForTimeout(300);
}
console.log('CONSOLE ERRORS:', JSON.stringify(consoleErrors, null, 1));
console.log('FAILED:', JSON.stringify(failedRequests, null, 1));

// Logged-in dashboard sweep.
await page.goto(`${BASE}/login`);
await page.fill('input[name="email"]', 'admin@school.test');
await page.fill('input[name="password"]', 'password');
await page.click('button[type="submit"]');
await page.waitForURL('**/dashboard');
for (const path of ['/dashboard', '/students', '/invoices', '/grades']) {
    await page.goto(`${BASE}${path}`, { waitUntil: 'networkidle', timeout: 30000 }).catch(() => {});
    await page.waitForTimeout(300);
}
console.log('AUTH CONSOLE ERRORS:', JSON.stringify(consoleErrors.slice(0, 15), null, 1));
console.log('AUTH FAILED:', JSON.stringify(failedRequests.slice(0, 15), null, 1));

await browser.close();
