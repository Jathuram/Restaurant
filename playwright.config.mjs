import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 90_000,
    expect: { timeout: 10_000 },
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list'], ['json', { outputFile: 'docs/playwright-results.json' }]],
    use: {
        baseURL: 'http://127.0.0.1:8000',
        channel: 'chrome',
        headless: true,
        screenshot: 'only-on-failure',
        trace: 'off',
        viewport: { width: 1280, height: 800 },
    },
});
