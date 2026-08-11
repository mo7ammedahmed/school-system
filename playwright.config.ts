import { defineConfig } from '@playwright/test';

/**
 * Dark-theme CSS smoke tests (tests/e2e).
 *
 * Expects the Laravel app to already be running on the base URL — e.g.
 * `php artisan serve` with `npm run dev` (or the production build), with a
 * migrated, seeded database (the tests sign in as the seeded admin
 * admin@school.test / password). Run with `npm run test:e2e`.
 */
export default defineConfig({
    testDir: './tests/e2e',
    timeout: 60_000,
    // One worker: the tests share the dev server and a seeded session.
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    use: {
        baseURL: process.env.APP_URL ?? 'http://127.0.0.1:8000',
    },
    reporter: [['list']],
});
