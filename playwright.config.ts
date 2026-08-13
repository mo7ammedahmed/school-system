import { defineConfig } from '@playwright/test';

/**
 * Dark-theme / public-site / school-operations browser tests (tests/e2e).
 *
 * The web server is self-contained: scripts/e2e-server.mjs rebuilds a
 * dedicated SQLite database (migrate:fresh --seed) and serves the app on a
 * dedicated port (default 8017) against it, pointing VITE_HOT_FILE at a
 * path that never exists so a stale `public/hot` can never break the tests.
 * The suite needs a current production build — `npm run test:e2e` builds
 * first; run `npx playwright test` directly only after `npm run build`.
 *
 * Override the port with E2E_PORT and the base URL with APP_URL if needed.
 */
const port = Number(process.env.E2E_PORT ?? 8017);

export default defineConfig({
    // The dark-theme shell audit does ~35 full page loads against the
    // single-threaded PHP dev server plus external font requests; 90s gives
    // it comfortable headroom (it typically runs in ~55–60s).
    testDir: './tests/e2e',
    timeout: 90_000,
    // One worker: the tests share the dev server and a seeded session.
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    use: {
        baseURL: process.env.APP_URL ?? `http://127.0.0.1:${port}`,
    },
    webServer: {
        command: 'node scripts/e2e-server.mjs',
        port,
        // Always start our own server — a stray process on the port (from a
        // different project or an old session) must never be reused.
        reuseExistingServer: false,
        timeout: 180_000,
    },
    reporter: [['list']],
});
