import { chromium } from 'playwright';

const base = process.env.PROBE_BASE || 'http://127.0.0.1:8001';
const email = process.env.PROBE_EMAIL || 'teacher@school.test';
const password = process.env.PROBE_PASSWORD || 'password';

const browser = await chromium.launch();
const page = await browser.newPage();
const consoleErrors = [];
const failedRequests = [];
page.on('console', (m) => {
    if (m.type() === 'error') consoleErrors.push(m.text().slice(0, 300));
});
page.on('requestfailed', (r) =>
    failedRequests.push(`${r.method()} ${r.url()} :: ${r.failure()?.errorText}`),
);

try {
    await page.goto(`${base}/login`, { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.fill('#email', email);
    await page.fill('#password', password);
    await page.click('button[type="submit"]');
    // Wait for either redirect to dashboard or an error to appear
    await page.waitForTimeout(6000);

    const url = page.url();
    const bodyText = (await page.locator('body').innerText()).slice(0, 9000);
    const title = await page.title();

    console.log('=== URL:', url);
    console.log('=== TITLE:', title);
    console.log('=== BODY (first 2000 chars):\n' + bodyText);
    console.log('=== CONSOLE ERRORS:', JSON.stringify(consoleErrors, null, 2));
    console.log('=== FAILED REQUESTS:', JSON.stringify(failedRequests, null, 2));
} catch (e) {
    console.log('EXCEPTION:', e.message);
    console.log('URL at exception:', page.url());
    const bodyText = (await page.locator('body').innerText().catch(() => '')).slice(0, 1500);
    console.log('BODY:\n' + bodyText);
} finally {
    await browser.close();
}
