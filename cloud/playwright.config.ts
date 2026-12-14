import { defineConfig, devices } from '@playwright/test';

// Runs against the local stack (make up) or any URL in LUMI_URL, e.g. the server after deployment.
const baseURL = process.env.LUMI_URL ?? 'http://127.0.0.1:8090';

export default defineConfig({
    testDir: 'tests/e2e',
    outputDir: 'tests/e2e/results',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list']],
    use: { baseURL, locale: 'pl-PL', timezoneId: 'Europe/Warsaw', trace: 'retain-on-failure' },
    projects: [
        { name: 'e2e', testMatch: /flows\/.*\.spec\.ts/, testIgnore: /mobile\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
        { name: 'e2e-mobile', testMatch: /flows\/mobile\.spec\.ts/, use: { ...devices['Pixel 7'] } },
        { name: 'crawl', testMatch: /crawl\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
        { name: 'a11y', testMatch: /a11y\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
        { name: 'shots', testMatch: /screenshots\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
    ],
});
