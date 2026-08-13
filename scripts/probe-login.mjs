// Probe: walk the full teacher sign-in flow, logging every HTTP status and the
// final rendered page (URL + key text), so we can see exactly where a 403 lands.
import { chromium } from 'playwright';

const base = process.env.PROBE_BASE ?? 'http://127.0.0.1:8017';

const browser = await chromium.launch();
const page = await browser.newPage();

const statuses = [];
page.on('response', (r) => {
    if (r.status() >= 400) statuses.push(`${r.status()} ${r.request().method()} ${r.url().replace(base, '')}`);
});

const goto = async (url, opts = {}) => {
    const resp = await page.goto(`${base}${url}`, { waitUntil: 'domcontentloaded', ...opts });
    console.log(`GET ${url} -> ${resp?.status()}`);
    await page.waitForTimeout(1200);
};

try {
    await goto('/login');
    console.log('login page title:', await page.title());
    console.log('login h2:', (await page.locator('h2').first().textContent()).trim());

    // Fill the form
    await page.fill('#email', 'teacher@school.test');
    await page.fill('#password', 'password');
    const [postResp] = await Promise.all([
        page.waitForResponse((r) => r.request().method() === 'POST' && r.url().includes('/login'), { timeout: 20000 }).catch(() => null),
        page.click('button[type="submit"]'),
    ]);
    console.log('POST /login ->', postResp ? postResp.status() : 'no response captured');
    await page.waitForTimeout(3000);

    console.log('final URL:', page.url().replace(base, ''));
    console.log('final title:', await page.title());
    const body = await page.evaluate(() => document.body.innerText.slice(0, 600));
    console.log('--- body preview ---');
    console.log(body);
    console.log('--- end ---');
} catch (e) {
    console.log('ERROR:', e.message?.slice(0, 300));
}

console.log('error-statuses:', statuses.length ? statuses : 'none');
await browser.close();
