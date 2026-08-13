/**
 * Self-contained e2e app server for Playwright.
 *
 * Started by playwright.config.ts's webServer. It:
 *   1. Rebuilds a dedicated SQLite database (migrate:fresh --seed) so every
 *      run starts from the exact seeded state the specs expect (admin user,
 *      four students, demo classes, …) — the developer's MySQL data is never
 *      touched.
 *   2. Serves the app on a dedicated port (default 8017) against that SQLite
 *      database, with VITE_HOT_FILE pointed at a path that never exists so a
 *      stale `public/hot` left by `npm run dev` can never hijack the tests'
 *      asset URLs (the app then serves the production build from
 *      public/build — run `npm run test:e2e` which builds first).
 *
 * Run `node scripts/e2e-server.mjs` directly to bring the server up by hand.
 */
import { spawn } from 'node:child_process';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import process from 'node:process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const port = Number(process.env.E2E_PORT ?? 8017);
const dbDir = path.join(root, 'database');
const dbPath = path.join(dbDir, 'e2e.sqlite');
// A hot-file path that will never exist: the Vite helper falls back to the
// build manifest when its hot file is absent.
const hotFile = path.join(root, 'storage', 'framework', 'e2e-no-hot');

// Environment for every artisan command: the dedicated SQLite database plus
// sync queues so queued notifications run inline during tests.
const e2eEnv = {
    ...process.env,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: dbPath,
    VITE_HOT_FILE: hotFile,
    QUEUE_CONNECTION: 'sync',
};

function run(command, args, label) {
    console.log(`[e2e] ${label}…`);
    return new Promise((resolve, reject) => {
        const child = spawn(command, args, {
            cwd: root,
            env: e2eEnv,
            stdio: ['ignore', 'inherit', 'inherit'],
        });
        child.on('error', reject);
        child.on('exit', (code) => {
            if (code === 0) {
                resolve();
            } else {
                reject(new Error(`${label} exited with code ${code}`));
            }
        });
    });
}

mkdirSync(dbDir, { recursive: true });

// Fresh, deterministic seed on every run.
await run('php', ['artisan', 'migrate:fresh', '--seed', '--force', '--no-interaction'], 'migrate:fresh --seed (SQLite)');

// Serve with the PHP built-in server directly rather than `artisan serve`.
// On Windows, Laravel's ServeCommand strips every environment variable that
// is not on its allowlist (APP_ENV, …) from the spawned PHP child, so the
// DB_CONNECTION/DB_DATABASE/VITE_HOT_FILE overrides below would silently
// vanish and the app would boot against the developer's MySQL database. A
// direct `php -S` spawn keeps our full environment (node passes it through
// untouched) while using the exact same router and docroot as artisan serve.
const router = path.join(
    root,
    'vendor',
    'laravel',
    'framework',
    'src',
    'Illuminate',
    'Foundation',
    'resources',
    'server.php',
);

console.log(`[e2e] serving http://127.0.0.1:${port} (SQLite ${dbPath})`);
const server = spawn(
    'php',
    [
        '-d',
        'opcache.enable_cli=1',
        '-d',
        'opcache.jit_buffer_size=0',
        '-S',
        `127.0.0.1:${port}`,
        router,
    ],
    { cwd: path.join(root, 'public'), env: e2eEnv, stdio: 'inherit' },
);

const shutdown = () => {
    server.kill();
    process.exit(0);
};

server.on('error', (error) => {
    console.error('[e2e] failed to start the server:', error);
    process.exit(1);
});

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
