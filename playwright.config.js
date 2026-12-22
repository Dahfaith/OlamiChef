// Browser tests for layout and interaction (menus, swipe rows, overflow).
// They run against a local server only: `php artisan serve` on 127.0.0.1:8000,
// then `npm run test:browser`. Never point BASE_URL at production.
import { defineConfig } from '@playwright/test';

const baseURL = process.env.BASE_URL || 'http://127.0.0.1:8000';
if (!/^http:\/\/(127\.0\.0\.1|localhost)(:\d+)?$/.test(baseURL)) {
    throw new Error(`Browser tests only run against a local server, not ${baseURL}`);
}

export default defineConfig({
    testDir: 'tests/browser',
    timeout: 60_000,
    retries: 0,
    // php artisan serve handles one request at a time.
    workers: 1,
    reporter: 'list',
    use: {
        baseURL,
        // Uses the installed Microsoft Edge (or set BROWSER_CHANNEL=chrome).
        channel: process.env.BROWSER_CHANNEL || 'msedge',
        hasTouch: true,
        isMobile: false,
    },
});
